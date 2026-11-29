<?php

namespace App\Console\Commands;

use App\Services\NetworkMonitorService;
use Illuminate\Console\Command;

class MonitorNetworkCommand extends Command
{
    protected $signature = 'network:monitor
        {--import : Re-import routers, OLTs and access points before checking}
        {--no-sessions : Skip the PPPoE session sync/ping (devices and links only)}
        {--prune=30 : Delete Telegram alert history older than this many days}';

    protected $description = 'Ping monitored devices, recompute topology links and push UP/DOWN alerts';

    public function handle(NetworkMonitorService $monitor): int
    {
        if ($this->option('import')) {
            $import = $monitor->importInfrastructure();

            $this->info(sprintf(
                'Imported %d routers / %d OLTs / %d APs — %d devices, %d new links.',
                $import['routers'],
                $import['olts'],
                $import['aps'],
                $import['devices'],
                $import['links']
            ));
        }

        $result = $monitor->checkAll(! $this->option('no-sessions'));

        $this->line(sprintf(
            'Devices: %d checked, %d up, %d down (%d alerts)',
            $result['devices']['checked'],
            $result['devices']['up'],
            $result['devices']['down'],
            $result['devices']['alerts']
        ));

        $this->line(sprintf(
            'Links:   %d checked, %d up, %d down (%d alerts)',
            $result['links']['checked'],
            $result['links']['up'],
            $result['links']['down'],
            $result['links']['alerts']
        ));

        if (! $this->option('no-sessions')) {
            $this->line(sprintf(
                'PPPoE:   %d sessions on %d routers, %d reachable, %d router connection failures',
                $result['sessions']['synced'],
                $result['sessions']['routers'],
                $result['sessions']['reachable'],
                $result['sessions']['failed']
            ));
        }

        $days = max(1, (int) $this->option('prune'));

        if ($days > 0) {
            $pruned = $monitor->pruneAlerts($days);

            if ($pruned > 0) {
                $this->line('Pruned '.$pruned.' old alerts.');
            }
        }

        return self::SUCCESS;
    }
}
