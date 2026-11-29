<?php

namespace App\Services;

use App\Models\Client;
use App\Models\Package;
use App\Models\Subscription;
use App\Support\CryptPassword;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Keeps the FreeRADIUS SQL tables in step with subscriber subscriptions.
 *
 * FreeRADIUS authenticates out of `radcheck`, so a subscriber that is not
 * present there simply cannot log in, and one that is still present after they
 * should have been cut off keeps logging in. Both directions are handled here
 * and driven from the subscription lifecycle.
 */
class RadiusSyncService
{
    public function isEnabled(): bool
    {
        return (bool) config('radius.enabled', false);
    }

    /**
     * Grant a subscriber access: write the password and the group that carries
     * their package's rate limits.
     *
     * Called when a subscription goes live. Safe to call repeatedly - the
     * password row is upserted, so a renewal or re-provision never duplicates it.
     */
    public function grant(Subscription $subscription, ?string $plainPassword = null): bool
    {
        if (! $this->isEnabled()) {
            return false;
        }

        $client = $subscription->client;
        $username = $subscription->username ?: $client?->username;

        if (! $username) {
            return false;
        }

        $password = $plainPassword ?: $this->recoverPassword($client, $username);

        if (! $password) {
            Log::warning("RadiusSync: no usable password for {$username}; cannot grant access.");

            return false;
        }

        $group = $this->groupName($subscription);

        $this->writePassword($username, $password);
        $this->assignGroup($username, $group);
        $this->writeGroupLimits($group, $subscription->package);

        $subscription->forceFill(['last_synced_at' => now()])->saveQuietly();

        return true;
    }

    /**
     * Revoke a subscriber's access. Used when a service is switched away or a
     * subscription expires, so the old credentials stop working immediately.
     */
    public function revoke(Subscription $subscription): bool
    {
        if (! $this->isEnabled()) {
            return false;
        }

        $username = $subscription->username ?: $subscription->client?->username;

        if (! $username) {
            return false;
        }

        return $this->revokeUsername($username);
    }

    /**
     * Drop a username's RADIUS credentials entirely. Used on delete and by the
     * subscription lifecycle; use block() instead when access only needs to be
     * suspended, because deleting loses the stored password.
     */
    public function revokeUsername(string $username): bool
    {
        if (! $this->isEnabled()) {
            return false;
        }

        DB::table('radcheck')->where('username', $username)->delete();
        DB::table('radusergroup')->where('username', $username)->delete();

        return true;
    }

    /**
     * Cut a username off at RADIUS without discarding the stored password, so
     * re-enabling never needs the original plaintext. A check item of
     * `Auth-Type := Reject` makes FreeRADIUS refuse the request before any
     * password is compared.
     */
    public function block(string $username): bool
    {
        if (! $this->isEnabled()) {
            return false;
        }

        $exists = DB::table('radcheck')
            ->where('username', $username)
            ->where('attribute', 'Auth-Type')
            ->where('value', 'Reject')
            ->exists();

        if (! $exists) {
            DB::table('radcheck')->insert([
                'username' => $username,
                'attribute' => 'Auth-Type',
                'op' => ':=',
                'value' => 'Reject',
            ]);
        }

        return true;
    }

    /**
     * Lift a block() so the retained credentials work again. The password row
     * written by grant() is never touched here, so a re-enable needs no
     * re-issue.
     */
    public function unblock(string $username): bool
    {
        DB::table('radcheck')
            ->where('username', $username)
            ->where('attribute', 'Auth-Type')
            ->where('value', 'Reject')
            ->delete();

        return true;
    }

    /**
     * Re-apply the whole subscriber's access state. Used by the sync command
     * and after a bulk import, so the tables converge on the database.
     *
     * Revocation always works. Granting needs a password RADIUS can compare,
     * and the client row only ever stores a bcrypt hash, so callers that know
     * the current credentials must pass them in as $plainPasswords, keyed by
     * username. Subscriptions without a usable password are reported under
     * `skipped` rather than being left half-provisioned.
     *
     * @param  array<string,string>  $plainPasswords
     * @return array{granted:string[],revoked:string[],skipped:string[]}
     */
    public function syncClient(Client $client, array $plainPasswords = []): array
    {
        $report = $this->emptyReport();

        if (! $this->isEnabled()) {
            return $report;
        }

        $plan = $this->plan($client, $plainPasswords);

        foreach ($plan['grant'] as $item) {
            $granted = $this->grant($item['subscription'], $item['password']);

            $report[$granted ? 'granted' : 'skipped'][] = $item['username'];
        }

        foreach ($plan['revoke'] as $item) {
            $this->revoke($item['subscription']);
            $report['revoked'][] = $item['username'];
        }

        return $report;
    }

    /**
     * Work out what syncClient() would change, without touching a table.
     *
     * Callers that present the result to an operator (the command's --dry-run)
     * use this, so a "report only" mode cannot accidentally write.
     *
     * @param  array<string,string>  $plainPasswords
     * @return array{grant:array<int,array{subscription:Subscription,username:string,password:?string}>,revoke:array<int,array{subscription:Subscription,username:string}>}
     */
    public function plan(Client $client, array $plainPasswords = []): array
    {
        $plan = ['grant' => [], 'revoke' => []];

        foreach ($client->subscriptions as $subscription) {
            $username = $subscription->username ?: $client->username;

            if (! $username) {
                continue;
            }

            if ($subscription->isRunning() && ! $subscription->isExpired()) {
                $plan['grant'][] = [
                    'subscription' => $subscription,
                    'username' => $username,
                    'password' => $plainPasswords[$username] ?? $this->recoverPassword($client, $username),
                ];

                continue;
            }

            $plan['revoke'][] = [
                'subscription' => $subscription,
                'username' => $username,
            ];
        }

        return $plan;
    }

    private function emptyReport(): array
    {
        return ['granted' => [], 'revoked' => [], 'skipped' => []];
    }

    /**
     * Make sure the RADIUS group that carries a subscription's rate limits
     * exists, without rewriting it when it is already there. Used by device
     * (MAC) logins, which join the same group as the subscriber's own login.
     */
    public function ensureGroup(Subscription $subscription): string
    {
        $group = $this->groupName($subscription);

        if (! DB::table('radgroupreply')->where('groupname', $group)->exists()) {
            $this->writeGroupLimits($group, $subscription->package);
        }

        return $group;
    }

    /**
     * Write the RADIUS rate-limit group for a base Package straight from the
     * package row, so a plan is usable by every router the moment it is created
     * or edited - no subscription has to be granted first.
     */
    public function syncPackageGroup(Package $package): string
    {
        $group = $this->packageGroupName($package);

        if ($this->isEnabled()) {
            $this->writeGroupLimits($group, $package);
        }

        return $group;
    }

    /**
     * The RADIUS group name a base Package maps to. Kept separate from
     * groupName() so a package can be synced without a subscription in hand.
     */
    public function packageGroupName(Package $package): string
    {
        return $this->packageGroupForId((int) $package->id);
    }

    /**
     * The RADIUS group name for a package id alone, for callers (a Fix client)
     * that knows the id but has no loaded Package row.
     */
    public function packageGroupForId(int $packageId): string
    {
        $prefix = config('radius.group_prefix', 'sub');

        return $prefix.'-'.$packageId;
    }

    public function groupName(Subscription $subscription): string
    {
        $prefix = config('radius.group_prefix', 'sub');

        $package = $subscription->package ?: $subscription->client?->package_id;

        $packageId = $package instanceof Package ? $package->id : $package;

        if ($packageId) {
            return $prefix.'-'.$packageId;
        }

        return $prefix.'-'.($subscription->service_type ?: 'default');
    }

    /**
     * Is a billing-managed "Fix" client (registered_by=admin) entitled to a
     * line right now? These clients have no Subscription row, so the billing
     * row itself is the source of truth: active, on a package, not expired.
     *
     * This is the "billing says yes" answer; radius:sync turns it into a RADIUS
     * grant, and a "no" (suspended/expired/deleted) revokes it.
     */
    public function billingEntitled(Client $client): bool
    {
        return $client->registered_by === 'admin'
            && $client->status === 'active'
            && (bool) $client->package_id
            && ! $client->isExpired();
    }

    /**
     * RADIUS group for a client with no Subscription to derive one from.
     */
    public function clientGroupName(Client $client): ?string
    {
        return $client->package_id
            ? $this->packageGroupForId((int) $client->package_id)
            : null;
    }

    /**
     * Provision a subscription-less Fix client at RADIUS: password + package
     * group. The billing rule for these clients is "user and pass are the
     * same", so the plaintext credential is the username itself - known here,
     * unlike the bcrypt hash on the client row that bulk resync cannot use.
     */
    public function grantBillingClient(Client $client): bool
    {
        if (! $this->isEnabled() || blank($client->username) || ! $client->package_id) {
            return false;
        }

        $group = $this->clientGroupName($client);
        $package = Package::find($client->package_id);

        // FreeRADIUS compares this in cleartext against what the portal sends.
        $this->writePassword($client->username, $client->username);
        $this->assignGroup($client->username, $group);

        if ($package) {
            $this->writeGroupLimits($group, $package);
        }

        return true;
    }

    /**
     * Grant a client whose plaintext password is known but who has no running
     * Subscription to grant from.
     *
     * grantBillingClient() assumes the billing rule "username and password are
     * the same"; the hotspot HTTP API receives the real password from the
     * client, so it must be stored as typed or the RADIUS comparison fails.
     */
    public function grantClientPassword(Client $client, string $plainPassword): bool
    {
        if (! $this->isEnabled() || blank($client->username) || $plainPassword === '') {
            return false;
        }

        $group = $this->clientGroupName($client);

        $this->writePassword($client->username, $plainPassword);

        if ($group) {
            $this->assignGroup($client->username, $group);
        }

        $package = $client->package_id ? Package::find($client->package_id) : null;

        if ($package && $group) {
            $this->writeGroupLimits($group, $package);
        }

        return true;
    }

    /**
     * Drop a subscription-less Fix client's RADIUS login: the billing answer is
     * now "no", so the line must stop being usable.
     */
    public function revokeBillingClient(Client $client): bool
    {
        if (! $this->isEnabled() || blank($client->username)) {
            return false;
        }

        return $this->revokeUsername($client->username);
    }

    /**
     * Persist the password in the form the configured `radcheck` attribute
     * expects.
     *
     * FreeRADIUS compares each attribute differently, so the value has to match
     * the attribute: `Crypt-Password` takes a crypt SHA-512 hash, while
     * `Cleartext-Password` is compared literally. Writing a bcrypt hash under
     * either of them produces a subscriber who can never log in.
     */
    private function writePassword(string $username, string $password): void
    {
        $attribute = (string) config('radius.password_attribute', 'Crypt-Password');

        $value = CryptPassword::encode($password, $attribute);

        $existing = DB::table('radcheck')->where('username', $username)->where('attribute', $attribute)->first();

        if ($existing) {
            DB::table('radcheck')->where('id', $existing->id)->update(['value' => $value]);
        } else {
            DB::table('radcheck')->insert([
                'username' => $username,
                'attribute' => $attribute,
                // ":=" assigns the stored value as the attribute. "==" is a
                // comparison, so the sql module refuses to build the pair and
                // logs "check items do not match", leaving no password for pap.
                'op' => ':=',
                'value' => $value,
            ]);
        }

        // A password row left behind under a different attribute would shadow
        // the one just written - for example a bcrypt value under
        // `Cleartext-Password` from before the attribute was configurable.
        DB::table('radcheck')
            ->where('username', $username)
            ->whereIn('attribute', CryptPassword::attributes())
            ->where('attribute', '!=', $attribute)
            ->delete();
    }

    private function assignGroup(string $username, string $group): void
    {
        $existing = DB::table('radusergroup')->where('username', $username)->first();

        if ($existing) {
            if ($existing->groupname !== $group) {
                DB::table('radusergroup')->where('id', $existing->id)->update(['groupname' => $group]);
            }

            return;
        }

        DB::table('radusergroup')->insert([
            'username' => $username,
            'groupname' => $group,
            'priority' => 1,
        ]);
    }

    /**
     * Translate the package's MikroTik-style speed limits into RADIUS reply
     * attributes, so one RADIUS group serves every router on the platform.
     *
     * These go in `radgroupreply`, not `radgroupcheck`: a rate limit is
     * something the router is told in the Access-Accept, not a condition the
     * subscriber has to match. The names are also spelled exactly as the
     * daemon's dictionary defines them - FreeRADIUS ships no "Max-Download"
     * attribute, and an unknown name makes the sql module abandon the group
     * and fail the whole authorization.
     */
    private function writeGroupLimits(string $group, ?Package $package): void
    {
        $limits = [
            'Mikrotik-Rate-Limit' => $this->rateLimitPair(
                $package?->rate_limit_down ?: $package?->speed_down,
                $package?->rate_limit_up ?: $package?->speed_up,
            ),
            'Mikrotik-Total-Limit' => $package?->data_cap,
        ];

        DB::table('radgroupreply')->where('groupname', $group)->delete();

        foreach ($limits as $attribute => $value) {
            if ($value === null || $value === '') {
                continue;
            }

            DB::table('radgroupreply')->insert([
                'groupname' => $group,
                'attribute' => $attribute,
                'op' => ':=',
                'value' => (string) $value,
            ]);
        }
    }

    /**
     * MikroTik's Rate-Limit carries both directions in one value, as
     * "download/upload" with the units already attached, e.g. "8M/2M".
     */
    private function rateLimitPair($down, $up): ?string
    {
        if (($down === null || $down === '') && ($up === null || $up === '')) {
            return null;
        }

        return trim(($down ?? '').'/'.($up ?? ''), '/');
    }

    /**
     * The client row stores a bcrypt hash, which cannot be replayed to RADIUS.
     * Resync therefore needs a password the operator still knows.
     */
    private function recoverPassword(?Client $client, string $username): ?string
    {
        if (! $client) {
            return null;
        }

        if ($client->password && ! str_starts_with($client->password, '$2y$') && ! str_starts_with($client->password, '$2a$')) {
            return $client->password;
        }

        return null;
    }
}
