<?php

namespace App\Services;

use App\Models\PppoeUser;
use App\Models\PppProfile;
use App\Support\ConnectionMode;
use App\Support\CryptPassword;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Keeps the FreeRADIUS tables in step with the PPPoE users held in billing.
 *
 * PPPoE authenticates out of the same `radcheck` the hotspot side uses, so a
 * PPPoE line connects only because billing says so. What makes it different is
 * that a PPPoE Access-Accept also has to carry the reply items MikroTik's PPP
 * server acts on - the framed protocol, the profile's rate limit, and a static
 * address when one was allocated - which is why this is not RadiusSyncService
 * reused wholesale.
 */
class PppoeRadiusService
{
    /**
     * Group names are prefixed so a PPPoE profile can never collide with the
     * hotspot's `sub-<package id>` groups, and so orphaned rows can be pruned
     * by prefix alone.
     */
    public const GROUP_PREFIX = 'ppp-';

    public function isEnabled(): bool
    {
        return ConnectionMode::pppoeIsRadius();
    }

    public function groupPrefix(): string
    {
        return (string) config('radius.pppoe_group_prefix', self::GROUP_PREFIX);
    }

    /**
     * The RADIUS group a profile maps to. Named after the profile itself rather
     * than its id, because MikroTik addresses PPP profiles by name and an
     * operator reading the RADIUS tables should recognise the plan.
     */
    public function groupName(PppProfile $profile): string
    {
        return $this->groupPrefix().$profile->name;
    }

    /**
     * The group for a user, resolved from the profile name it will dial. The
     * `profile` string is what MikroTik actually matches on, so it wins over
     * the profile_id it was created with - the two can disagree after a rename.
     */
    public function groupForUser(PppoeUser $user): string
    {
        $name = trim((string) $user->profile);

        if ($name === '' && $user->profile_id) {
            $name = (string) (PppProfile::find($user->profile_id)?->name ?? '');
        }

        return $this->groupPrefix().($name !== '' ? $name : 'default');
    }

    /**
     * Make sure a profile's RADIUS group exists and carries the rate limit
     * typed on the profile. Called on profile create/update/sync so a new plan
     * is usable before any subscriber is provisioned into it.
     */
    public function ensureProfileGroup(PppProfile $profile): string
    {
        $group = $this->groupName($profile);

        if ($this->isEnabled()) {
            $this->writeGroupLimits($group, $profile->rate_limit);
        }

        return $group;
    }

    /**
     * Drop a profile's RADIUS group. Users still pointed at it keep working
     * with no rate limit, which is the same thing an empty profile means on
     * MikroTik; radius:sync-pppoe re-homes them on their next run.
     */
    public function removeProfileGroup(PppProfile $profile): void
    {
        if (! $this->isEnabled()) {
            return;
        }

        DB::table('radgroupreply')->where('groupname', $this->groupName($profile))->delete();
    }

    /**
     * Grant a PPPoE line at RADIUS: password check item, the reply items the
     * PPP server needs, and the profile group that carries the limits.
     *
     * Safe to call repeatedly - each row is upserted, so re-provisioning after
     * a password change or a profile move never duplicates anything.
     */
    public function provision(PppoeUser $user): bool
    {
        $username = trim((string) $user->username);

        if ($username === '' || ! $this->isEnabled()) {
            return false;
        }

        $password = $user->password;

        if (! CryptPassword::isRecoverable($password)) {
            Log::warning("PppoeRadius: no usable password for {$username}; cannot provision.");

            return false;
        }

        $group = $this->ensureGroupForUser($user);

        $this->writePassword($username, (string) $password);
        $this->writeReply($username, [
            'Framed-Protocol' => 'PPP',
            'Framed-IP-Address' => $user->allocated_ip,
        ]);
        $this->assignGroup($username, $group);

        return true;
    }

    /**
     * Drop a PPPoE line's RADIUS credentials entirely. Used on delete, where
     * billing no longer knows the subscriber at all.
     */
    public function deprovision(PppoeUser $user): bool
    {
        $username = trim((string) $user->username);

        if ($username === '') {
            return false;
        }

        $this->revokeUsername($username);

        return true;
    }

    /**
     * Apply a user's enabled flag at RADIUS. Disabling revokes rather than
     * blocks, because PPPoE is provisioned from the billing row on every
     * re-enable and the password is still recoverable there.
     */
    public function setEnabled(PppoeUser $user, bool $enabled): bool
    {
        if (! $this->isEnabled()) {
            return false;
        }

        return $enabled ? $this->provision($user) : $this->deprovision($user);
    }

    public function revokeUsername(string $username): bool
    {
        $username = trim($username);

        if ($username === '') {
            return false;
        }

        DB::table('radcheck')->where('username', $username)->delete();
        DB::table('radusergroup')->where('username', $username)->delete();
        DB::table('radreply')->where('username', $username)->delete();

        return true;
    }

    /**
     * What syncAll() would do to this user, without touching a table. Kept
     * beside the sync so the two can never disagree about the rules.
     */
    public function plannedAction(PppoeUser $user): string
    {
        if (trim((string) $user->username) === '') {
            return 'skip';
        }

        if ($user->is_disabled || ! $this->hasUsablePassword($user)) {
            return 'revoke';
        }

        return 'provision';
    }

    /**
     * Re-apply every PPPoE user's access state, and clear any PPPoE group rows
     * left over from a user who no longer exists in billing.
     *
     * Billing is the source of truth: a live, enabled user is provisioned, and
     * anything else is removed from RADIUS so it cannot keep connecting.
     *
     * @return array{provisioned:string[],revoked:string[],skipped:string[]}
     */
    public function syncAll(): array
    {
        $report = ['provisioned' => [], 'revoked' => [], 'skipped' => []];

        if (! $this->isEnabled()) {
            return $report;
        }

        PppoeUser::query()->where('is_demo', false)->orderBy('id')->chunkById(200, function ($users) use (&$report) {
            foreach ($users as $user) {
                $username = trim((string) $user->username);

                if ($this->plannedAction($user) !== 'provision') {
                    if ($username !== '') {
                        $this->revokeUsername($username);
                        $report['revoked'][] = $username;
                    } else {
                        $report['skipped'][] = 'id:'.$user->id;
                    }

                    continue;
                }

                $this->provision($user);
                $report['provisioned'][] = $username;
            }
        });

        $this->pruneOrphans();

        return $report;
    }

    /**
     * Drop RADIUS rows pointing at a PPPoE group for a username billing has
     * never heard of. Scoped to the `ppp-` prefix so the hotspot's `sub-`
     * groups are never touched.
     *
     * @return array<int,string> the usernames that were cleaned up
     */
    public function pruneOrphans(): array
    {
        $prefix = $this->groupPrefix();

        $orphans = DB::table('radusergroup')
            ->where('groupname', 'like', $prefix.'%')
            ->whereNotIn('username', function ($query) {
                $query->select('username')->from('pppoe_users')->whereNotNull('username');
            })
            ->pluck('username')
            ->unique()
            ->values();

        foreach ($orphans as $username) {
            $this->revokeUsername((string) $username);
        }

        return $orphans->all();
    }

    private function hasUsablePassword(PppoeUser $user): bool
    {
        return CryptPassword::isRecoverable($user->password);
    }

    /**
     * Make sure the group this user dials exists, carrying the rate limit from
     * the profile row that matches it.
     */
    private function ensureGroupForUser(PppoeUser $user): string
    {
        $group = $this->groupForUser($user);

        $name = trim((string) $user->profile);

        $profile = $name !== ''
            ? PppProfile::where('name', $name)->first()
            : null;

        $profile ??= $user->profile_id ? PppProfile::find($user->profile_id) : null;

        $this->writeGroupLimits($group, $profile?->rate_limit);

        return $group;
    }

    /**
     * Persist the password in the form the configured `radcheck` attribute
     * expects, and clear any row left under a different password attribute so
     * it cannot shadow the one just written.
     */
    private function writePassword(string $username, string $password): void
    {
        $attribute = (string) config('radius.password_attribute', 'Crypt-Password');

        $value = CryptPassword::encode($password, $attribute);

        $existing = DB::table('radcheck')
            ->where('username', $username)
            ->where('attribute', $attribute)
            ->first();

        if ($existing) {
            DB::table('radcheck')->where('id', $existing->id)->update(['value' => $value]);
        } else {
            DB::table('radcheck')->insert([
                'username' => $username,
                'attribute' => $attribute,
                // ":=" assigns the stored value. "==" is a comparison, so the
                // sql module refuses to build the pair and pap has no password.
                'op' => ':=',
                'value' => $value,
            ]);
        }

        DB::table('radcheck')
            ->where('username', $username)
            ->whereIn('attribute', CryptPassword::attributes())
            ->where('attribute', '!=', $attribute)
            ->delete();
    }

    /**
     * Write the reply items MikroTik's PPP server acts on for this user.
     *
     * These go in `radreply`, not `radcheck`: a framed protocol or a static
     * address is something the NAS is told in the Access-Accept, not a
     * condition the request has to match. Putting `Service-Type` in `radcheck`
     * would instead reject every request whose value differs.
     *
     * @param  array<string,mixed>  $pairs
     */
    private function writeReply(string $username, array $pairs): void
    {
        foreach ($pairs as $attribute => $value) {
            DB::table('radreply')
                ->where('username', $username)
                ->where('attribute', $attribute)
                ->delete();

            if (blank($value)) {
                continue;
            }

            DB::table('radreply')->insert([
                'username' => $username,
                'attribute' => $attribute,
                'op' => ':=',
                'value' => (string) $value,
            ]);
        }
    }

    /**
     * Rebuild a profile's RADIUS group from the rate limit typed on it.
     *
     * The rate limit goes in `radgroupreply`, not `radgroupcheck`: a limit is
     * told to the router in the Access-Accept, never a condition the subscriber
     * has to match. An empty rate limit simply leaves the group with no reply
     * items, which is a valid "no limit" group.
     */
    private function writeGroupLimits(string $group, ?string $rateLimit): void
    {
        DB::table('radgroupreply')->where('groupname', $group)->delete();

        if (blank($rateLimit)) {
            return;
        }

        DB::table('radgroupreply')->insert([
            'groupname' => $group,
            'attribute' => 'Mikrotik-Rate-Limit',
            'op' => ':=',
            'value' => (string) $rateLimit,
        ]);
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
}
