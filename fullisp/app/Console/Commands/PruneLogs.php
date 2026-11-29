<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PruneLogs extends Command
{
    protected $signature = 'logs:prune {--dry-run : Only report how many rows would be removed}';

    protected $description = 'Prune NAT, traffic and health rows older than the configured retention windows';

    public function handle(): int
    {
        $natDays = max(7, (int) config('monitoring.retention.nat_days', 180));
        $trafficDays = max(7, (int) config('monitoring.retention.traffic_days', 365));
        $dry = (bool) $this->option('dry-run');

        $targets = [
            ['nat_logs', 'logged_at', now()->subDays($natDays)],
            ['interface_traffic_samples', 'sampled_at', now()->subDays($trafficDays)],
            ['device_health_samples', 'sampled_at', now()->subDays($trafficDays)],
        ];

        $this->line('Retention: NAT '.$natDays.' days, traffic/health '.$trafficDays.' days'.($dry ? ' (dry run)' : ''));

        foreach ($targets as [$table, $column, $cutoff]) {
            $query = DB::table($table)->where($column, '<', $cutoff);
            $count = (clone $query)->count();

            if (! $dry && $count > 0) {
                // Delete in chunks so a large backlog does not lock the table.
                do {
                    $deleted = DB::table($table)->where($column, '<', $cutoff)->limit(5000)->delete();
                } while ($deleted > 0 && $count > 5000);
            }

            $this->line(sprintf('  %-28s %s rows', $table, number_format($count)));
        }

        if (! $dry) {
            $this->info('Prune complete.');
        }

        return self::SUCCESS;
    }
}
