<?php

namespace App\Console\Commands;

use App\Models\Client;
use App\Services\RadiusSyncService;
use Illuminate\Console\Command;

class SyncRadiusCommand extends Command
{
    protected $signature = 'radius:sync
        {--client= : Sync a single client by id}
        {--revoke-only : Strip access from everything, granting nothing}
        {--dry-run : Report what would change without writing}';

    protected $description = 'Reconcile the FreeRADIUS tables with active subscriptions';

    public function handle(RadiusSyncService $radius): int
    {
        if (! $radius->isEnabled()) {
            $this->components->error('RADIUS is disabled. Set RADIUS_ENABLED=true to run this command.');

            return self::FAILURE;
        }

        $revokeOnly = (bool) $this->option('revoke-only');
        $dryRun = (bool) $this->option('dry-run');

        $query = Client::query()->whereHas('subscriptions')->with('subscriptions');

        if ($clientId = $this->option('client')) {
            $query->whereKey($clientId);
        }

        $query->chunkById(200, function ($clients) use ($radius, $revokeOnly, $dryRun) {
            foreach ($clients as $client) {
                if ($revokeOnly) {
                    foreach ($client->subscriptions as $subscription) {
                        $username = $subscription->username ?: $client->username;

                        if ($username) {
                            $this->show($username, 'revoke', $dryRun, fn () => $radius->revoke($subscription));
                        }
                    }

                    continue;
                }

                // The client row only holds a bcrypt hash, so a bulk run can
                // revoke reliably but cannot rewrite a stored password. Active
                // subscribers therefore come back as "needs password" and must
                // be resynced individually once their credential is known.
                if ($dryRun) {
                    $plan = $radius->plan($client);

                    foreach ($plan['grant'] as $item) {
                        $this->show($item['username'], $item['password'] ? 'grant' : 'needs password', true, fn () => null);
                    }

                    foreach ($plan['revoke'] as $item) {
                        $this->show($item['username'], 'revoke', true, fn () => null);
                    }

                    continue;
                }

                $report = $radius->syncClient($client);

                foreach ($report['granted'] as $username) {
                    $this->show($username, 'grant', false, fn () => null);
                }

                foreach ($report['revoked'] as $username) {
                    $this->show($username, 'revoke', false, fn () => null);
                }

                foreach ($report['skipped'] as $username) {
                    $this->show($username, 'needs password', false, fn () => null);
                }
            }
        });

        // Fix clients live only in the billing tables (no Subscription row), so
        // the query above would never see them. They are never written here
        // either: billing is the only place they are created, and their RADIUS
        // row appears at first login once billing says yes (see
        // RadiusOnDemandService). What this loop still owns is taking the row
        // away again the moment billing says no - expired, suspended, deleted.
        $billingQuery = Client::query()
            ->where('registered_by', 'admin')
            ->whereDoesntHave('subscriptions')
            ->with('package');

        if ($clientId = $this->option('client')) {
            $billingQuery->whereKey($clientId);
        }

        $billingQuery->chunkById(200, function ($clients) use ($radius, $dryRun) {
            foreach ($clients as $client) {
                $entitled = $radius->billingEntitled($client);

                if ($entitled) {
                    $this->show($client->username, $dryRun ? 'keep' : 'kept', $dryRun, fn () => null);

                    continue;
                }

                $this->show($client->username, 'revoke', $dryRun, fn () => $radius->revokeBillingClient($client));
            }
        });

        if ($dryRun) {
            $this->newLine();
            $this->components->info('Dry run finished; nothing was written.');
        }

        return self::SUCCESS;
    }

    private function show(string $username, string $action, bool $dryRun, callable $apply): void
    {
        if (! $dryRun) {
            $apply();
        }

        $this->components->twoColumnDetail($username, $dryRun ? "would $action" : $action);
    }
}
