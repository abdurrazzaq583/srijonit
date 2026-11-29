<?php

namespace App\Console\Commands;

use App\Models\Admin;
use App\Models\PppoeUser;
use App\Services\PppoeRadiusService;
use App\Support\ConnectionMode;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Auth;

class SyncPppoeRadiusCommand extends Command
{
    protected $signature = 'radius:sync-pppoe
        {--username= : Sync a single PPPoE username}
        {--revoke-only : Strip access from everything, granting nothing}
        {--dry-run : Report what would change without writing}';

    protected $description = 'Reconcile the FreeRADIUS tables with the PPPoE users held in billing';

    public function handle(PppoeRadiusService $radius): int
    {
        $revokeOnly = (bool) $this->option('revoke-only');
        $dryRun = (bool) $this->option('dry-run');
        $username = (string) ($this->option('username') ?? '');

        $counts = ['provisioned' => 0, 'revoked' => 0, 'skipped' => 0];

        // The connection mode is granted per-ISP, so a scheduled run has to walk
        // the admins rather than asking the guard - there is nobody authenticated
        // in a console, and the fallback would hide the Super Admin's grant.
        // Binding each admin into the guard is also what scopes the PPPoE query
        // to that ISP's own users.
        foreach (Admin::query()->orderBy('id')->get() as $admin) {
            Auth::guard('admin')->setUser($admin);

            // An ISP still on API mode must end up with no PPPoE rows in
            // RADIUS, otherwise revoking the grant would not actually take
            // their subscribers offline.
            $enabled = ConnectionMode::pppoeIsRadius() && ! $revokeOnly;

            $this->components->twoColumnDetail(
                sprintf('admin #%d %s', $admin->id, $admin->username),
                $enabled ? 'PPPoE RADIUS' : 'PPPoE API (nothing in RADIUS)'
            );

            $this->syncAdmin($radius, $enabled, $dryRun, $username ?: null, $counts);
        }

        Auth::guard('admin')->forgetUser();

        // Orphaned rows are matched by username against the whole table, so they
        // are cleaned up once, after every admin has been processed.
        if (! $revokeOnly) {
            $orphans = $dryRun ? [] : $radius->pruneOrphans();

            $counts['revoked'] += count($orphans);

            $this->components->twoColumnDetail(
                'orphaned PPPoE rows',
                $dryRun ? 'would prune' : 'pruned '.count($orphans)
            );
        }

        $this->newLine();
        $this->components->info(sprintf(
            'provisioned %d, revoked %d, skipped %d%s',
            $counts['provisioned'],
            $counts['revoked'],
            $counts['skipped'],
            $dryRun ? ' (dry run - nothing was written)' : ''
        ));

        return self::SUCCESS;
    }

    /**
     * @param  array{provisioned:int,revoked:int,skipped:int}  $counts
     */
    private function syncAdmin(
        PppoeRadiusService $radius,
        bool $enabled,
        bool $dryRun,
        ?string $username,
        array &$counts,
    ): void {
        $query = PppoeUser::query()->where('is_demo', false)->orderBy('id');

        if ($username !== null) {
            $query->where('username', $username);
        }

        $query->chunkById(200, function ($users) use ($radius, $enabled, $dryRun, &$counts) {
            foreach ($users as $user) {
                $name = trim((string) $user->username);

                if ($name === '') {
                    $counts['skipped']++;
                    $this->components->twoColumnDetail('id:'.$user->id, $dryRun ? 'would skip' : 'skipped');

                    continue;
                }

                $action = $enabled ? $radius->plannedAction($user) : 'revoke';

                if ($action === 'skip') {
                    $counts['skipped']++;
                    $this->components->twoColumnDetail($name, $dryRun ? 'would skip' : 'skipped');

                    continue;
                }

                if ($action === 'revoke') {
                    $counts['revoked']++;
                    $this->components->twoColumnDetail($name, $dryRun ? 'would revoke' : 'revoked');

                    if (! $dryRun) {
                        $radius->revokeUsername($name);
                    }

                    continue;
                }

                $counts['provisioned']++;
                $this->components->twoColumnDetail($name, $dryRun ? 'would provision' : 'provisioned');

                if (! $dryRun) {
                    $radius->provision($user);
                }
            }
        });
    }
}
