<?php

namespace App\Services;

use App\Models\Client;
use App\Models\RadiusUser;
use App\Models\Subscription;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Persistent device (MAC) logins.
 *
 * A subscriber who has logged in once with their username and password should
 * not have to type it again on that device for the life of the subscription -
 * across every router and AP that shares this RADIUS server. The hotspot is set
 * to `login-by=mac`, which makes it send the device MAC as both the User-Name
 * and the User-Password. So a working device login is just a `radcheck` user
 * named after the MAC whose password is that same MAC.
 *
 * This service keeps those MAC users in step with the billing lifecycle:
 *   - it remembers the first MAC a subscriber logs in from (from accounting),
 *   - writes a RADIUS login for that MAC while the client is still entitled,
 *   - deletes it the moment the entitlement lapses or the operator does a
 *     "MAC fresh" reset, which releases the lock so another device can log in.
 *
 * It never touches the subscriber's own username/password rows, which are owned
 * by RadiusSyncService.
 */
class RadiusDeviceService
{
    public function __construct(private RadiusSyncService $sync) {}

    public function isEnabled(): bool
    {
        return (bool) config('radius.enabled', false);
    }

    /**
     * @return array{bound:int,granted:int,revoked:int}
     */
    public function reconcile(): array
    {
        $report = ['bound' => 0, 'granted' => 0, 'revoked' => 0];

        if (! $this->isEnabled()) {
            return $report;
        }

        $report['bound'] = $this->bindDevicesFromAccounting();

        Client::query()
            ->whereNotNull('mac_address')
            ->where('mac_address', '!=', '')
            ->with(['subscriptions', 'package'])
            ->chunkById(200, function ($clients) use (&$report) {
                foreach ($clients as $client) {
                    $mac = $this->normalizeMac((string) $client->mac_address);

                    if (! $mac) {
                        continue;
                    }

                    $grant = $this->entitlement($client);

                    if ($grant) {
                        $this->grantMac($mac, $grant['group']);
                        $this->mirrorRadiusUser($client, $mac, $grant['expiration']);
                        $report['granted']++;
                    } else {
                        $this->revokeMac($mac);
                        $this->mirrorRadiusUser($client, $mac, null);
                        $report['revoked']++;
                    }
                }
            });

        return $report;
    }

    /**
     * Should this client hold a device (MAC) login right now, and with which
     * RADIUS group and expiry?
     *
     * A normal client answers through its subscription. A billing-managed "Fix"
     * client has no subscription and answers through the billing row instead
     * (registered_by=admin, active, on a package, not expired).
     *
     * @return array{group:string,expiration:Carbon|null}|null
     */
    private function entitlement(Client $client): ?array
    {
        if ($subscription = $this->activeSubscription($client)) {
            return [
                'group' => $this->sync->ensureGroup($subscription),
                'expiration' => $subscription->expires_at,
            ];
        }

        if ($this->sync->billingEntitled($client)) {
            return [
                'group' => $this->sync->clientGroupName($client) ?? config('radius.group_prefix', 'sub').'-default',
                'expiration' => $client->expire_at,
            ];
        }

        return null;
    }

    /**
     * Write a device (MAC) login the moment its own Access-Request arrives.
     *
     * radius:sync-macs reconciles bound devices every minute, but the request
     * that prompted this call has no rows yet, so waiting for the sweep would
     * turn the first MAC sign-in after a bind into a portal redirect. Same
     * entitlement test as reconcile(): if billing says no, nothing is written.
     */
    public function grantMacLogin(Client $client, string $mac): bool
    {
        if (! $this->isEnabled()) {
            return false;
        }

        $grant = $this->entitlement($client);

        if (! $grant) {
            return false;
        }

        $this->grantMac($mac, $grant['group']);
        $this->mirrorRadiusUser($client, $mac, $grant['expiration']);

        return true;
    }

    /**
     * Pin the device a subscriber just signed in from, so their next
     * association is a MAC sign-in rather than a password one.
     *
     * Only the first device is taken: a client already bound keeps the MAC it
     * was bound to, and a client that never becomes entitled is never pinned.
     * This is the same bind bindDevicesFromAccounting() takes from the session
     * this login is about to open, only a moment sooner.
     */
    public function bindDeviceFromLogin(Client $client, ?string $callingStationId): void
    {
        if (! $this->isEnabled() || filled($client->mac_address)) {
            return;
        }

        $mac = $this->normalizeMac((string) $callingStationId);

        if (! $mac) {
            return;
        }

        $grant = $this->entitlement($client);

        if (! $grant) {
            return;
        }

        $client->forceFill(['mac_address' => $mac])->saveQuietly();

        $this->grantMac($mac, $grant['group']);
        $this->mirrorRadiusUser($client, $mac, $grant['expiration']);
    }

    /**
     * Release the device lock for a client so the next login can come from any
     * device: forget the bound MAC everywhere.
     *
     * Removes the RADIUS grant for that MAC, drops the billing mirror row,
     * closes the live accounting sessions (so it stops showing online in RADIUS)
     * and clears clients.mac_address on the billing side. The mac_reset_at stamp
     * stops the periodic sync from re-binding the same MAC out of the stale
     * accounting rows it was recorded on.
     *
     * @return array{macs:int,sessions:int}
     */
    public function unbind(Client $client): array
    {
        $report = ['macs' => 0, 'sessions' => 0];

        if (! $this->isEnabled()) {
            $this->forgetDevice($client);

            return $report;
        }

        $macs = $this->boundMacs($client);

        foreach ($macs as $mac) {
            DB::table('radcheck')->where('username', $mac)->delete();
            DB::table('radusergroup')->where('username', $mac)->delete();
            $report['macs']++;
        }

        RadiusUser::where('client_id', $client->id)->delete();

        $names = array_values(array_unique(array_filter(array_merge(
            [$client->username],
            $client->subscriptions()->pluck('username')->all(),
            $macs,
        ))));

        $report['sessions'] = DB::table('radacct')
            ->whereIn('username', $names)
            ->whereNull('acctstoptime')
            ->update(['acctstoptime' => now(), 'acctterminatecause' => 'Admin-Reset']);

        $this->forgetDevice($client);

        return $report;
    }

    /**
     * Every MAC this client is currently known by: the one on the billing row
     * plus anything filed in the radius_users mirror.
     *
     * @return string[]
     */
    private function boundMacs(Client $client): array
    {
        $macs = [$this->normalizeMac((string) $client->mac_address)];

        foreach (RadiusUser::where('client_id', $client->id)->get() as $mirror) {
            $macs[] = $this->normalizeMac((string) $mirror->mac_address);
            $macs[] = $this->normalizeMac((string) $mirror->username);
        }

        return array_values(array_unique(array_filter($macs)));
    }

    /**
     * Forget the bound device on the billing side, stamped so the next MAC bind
     * only considers sessions started after this reset.
     */
    private function forgetDevice(Client $client): void
    {
        $client->forceFill([
            'mac_address' => null,
            'mac_reset_at' => now(),
        ])->saveQuietly();
    }

    /**
     * Remember the device a subscriber first logged in from. The MAC shows up
     * as Calling-Station-Id on the accounting records written by the real
     * username login; a device that only ever logged in by MAC has the MAC as
     * its username, so those rows are ignored.
     */
    private function bindDevicesFromAccounting(): int
    {
        $bound = 0;

        $usernames = DB::table('radacct')
            ->whereNotNull('callingstationid')
            ->where('callingstationid', '<>', '')
            ->where('username', 'not like', '%:%')
            ->where('acctstarttime', '>=', now()->subDays(30))
            ->distinct()
            ->pluck('username');

        foreach ($usernames as $username) {
            $client = Client::query()->where('username', $username)->with('subscriptions')->first();

            if (! $client || filled($client->mac_address)) {
                continue;
            }

            // After a "MAC fresh" reset only sessions started since then may
            // bind a device; otherwise the old MAC would come straight back.
            $mac = $this->normalizeMac((string) DB::table('radacct')
                ->where('username', $username)
                ->whereNotNull('callingstationid')
                ->where('callingstationid', '<>', '')
                ->where('username', 'not like', '%:%')
                ->when($client->mac_reset_at, fn ($q) => $q->where('acctstarttime', '>=', $client->mac_reset_at))
                ->orderByDesc('acctstarttime')
                ->value('callingstationid'));

            if (! $mac) {
                continue;
            }

            $client->forceFill(['mac_address' => $mac])->saveQuietly();
            $bound++;
        }

        return $bound;
    }

    private function activeSubscription(Client $client): ?Subscription
    {
        return $client->subscriptions
            ->first(fn (Subscription $s) => $s->isHotspot() && $s->isRunning() && ! $s->isExpired());
    }

    /**
     * Write the MAC login the hotspot uses for automatic sign-in.
     *
     * The hotspot sends the device MAC as both the User-Name and the
     * User-Password, but the case it uses does not always match the stored
     * value, and FreeRADIUS compares passwords exactly while matching the
     * username case-insensitively. Checking a password would therefore fail on
     * a case mismatch, so a bound MAC is authorised with an `Auth-Type :=
     * Accept` check item instead: possession of a bound MAC is the credential,
     * exactly as it is for any MAC login.
     */
    private function grantMac(string $mac, string $group): void
    {
        DB::table('radcheck')->updateOrInsert(
            ['username' => $mac, 'attribute' => 'Auth-Type'],
            ['op' => ':=', 'value' => 'Accept']
        );

        // Any password/other item left on the MAC user would conflict with the
        // accept (for example a Cleartext-Password written before this change).
        DB::table('radcheck')
            ->where('username', $mac)
            ->where('attribute', '!=', 'Auth-Type')
            ->delete();

        DB::table('radusergroup')->updateOrInsert(
            ['username' => $mac],
            ['groupname' => $group, 'priority' => 1]
        );
    }

    private function revokeMac(string $mac): void
    {
        DB::table('radcheck')->where('username', $mac)->delete();
        DB::table('radusergroup')->where('username', $mac)->delete();
    }

    private function mirrorRadiusUser(Client $client, string $mac, ?Carbon $expiration): void
    {
        // Match on `username`, which carries the table's unique index. Matching
        // on `client_id` would insert a second row whenever two clients share a
        // device MAC and blow up on radius_users_username_unique.
        RadiusUser::updateOrCreate(
            ['username' => $mac],
            [
                'client_id' => $client->id,
                'password' => $mac,
                'mac_address' => $mac,
                'service_type' => 'hotspot',
                'expiration' => $expiration,
                'status' => $expiration ? 1 : 0,
            ]
        );
    }

    public function validMac(string $mac): bool
    {
        return (bool) preg_match('/^([0-9a-fA-F]{2}[:-]){5}[0-9a-fA-F]{2}$/', $mac);
    }

    public function normalizeMac(string $mac): ?string
    {
        $mac = strtoupper(str_replace('-', ':', trim($mac)));

        return $this->validMac($mac) ? $mac : null;
    }
}
