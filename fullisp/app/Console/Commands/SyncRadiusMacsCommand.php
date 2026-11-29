<?php

namespace App\Console\Commands;

use App\Services\RadiusDeviceService;
use Illuminate\Console\Command;

class SyncRadiusMacsCommand extends Command
{
    protected $signature = 'radius:sync-macs
        {--dry-run : Report what would change without writing}';

    protected $description = 'Keep RADIUS device (MAC) logins in step with active subscriptions';

    public function handle(RadiusDeviceService $devices): int
    {
        if (! $devices->isEnabled()) {
            $this->components->error('RADIUS is disabled. Set RADIUS_ENABLED=true to run this command.');

            return self::FAILURE;
        }

        if ($this->option('dry-run')) {
            $this->components->info('Dry run: device logins are only reconciled when this runs for real.');

            return self::SUCCESS;
        }

        $report = $devices->reconcile();

        $this->components->twoColumnDetail('devices bound', (string) $report['bound']);
        $this->components->twoColumnDetail('MAC logins granted', (string) $report['granted']);
        $this->components->twoColumnDetail('MAC logins revoked', (string) $report['revoked']);

        return self::SUCCESS;
    }
}
