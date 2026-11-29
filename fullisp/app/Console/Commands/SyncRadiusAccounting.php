<?php

namespace App\Console\Commands;

use App\Services\Radius\RadiusAccountingService;
use Illuminate\Console\Command;

class SyncRadiusAccounting extends Command
{
    protected $signature = 'radius:accounting-sync {--admin= : Restrict to one admin id}';

    protected $description = 'Mirror live radacct sessions into pppoe_actives (octets, IP, session id)';

    public function handle(RadiusAccountingService $service): int
    {
        $adminId = $this->option('admin') !== null ? (int) $this->option('admin') : null;

        $result = $service->syncActiveSessions($adminId);

        $this->info(sprintf(
            'RADIUS accounting: %d active sessions seen, %d rows updated, %d skipped.',
            $result['seen'],
            $result['updated'],
            $result['skipped']
        ));

        return self::SUCCESS;
    }
}
