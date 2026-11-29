<?php

namespace App\Console\Commands;

use App\Services\BtrcLogStorage;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PruneBtrcLogs extends Command
{
    protected $signature = 'btrc:retention {--days= : Keep this many days} {--backup : Run btrc:backup before delete}';

    protected $description = 'Delete old BTRC and raw syslog rows after the retention period';

    public function handle(BtrcLogStorage $storage): int
    {
        $storage->ensureSchema();

        $days = (int) ($this->option('days') ?: config('mikrotik.log_retention_days', 365));
        $days = max(1, $days);
        $cutoff = now()->subDays($days)->toDateTimeString();

        if ($this->option('backup')) {
            $this->call('btrc:backup', ['--to' => now()->subDays($days)->format('Y-m-d')]);
        }

        $btrc = DB::table('btrc_activity_logs')->where('logged_at', '<', $cutoff)->delete();
        $raw = DB::table('logs')->where('created_at', '<', $cutoff)->delete();
        $sessions = DB::table('isp_connection_logs')->where('created_at', '<', $cutoff)->delete();

        $this->info("Retention complete. Kept last {$days} days.");
        $this->line("Deleted BTRC rows: {$btrc}");
        $this->line("Deleted raw syslog rows: {$raw}");
        $this->line("Deleted PPPoE session rows: {$sessions}");

        return self::SUCCESS;
    }
}
