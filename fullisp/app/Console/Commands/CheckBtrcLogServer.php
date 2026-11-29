<?php

namespace App\Console\Commands;

use App\Services\BtrcLogStorage;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CheckBtrcLogServer extends Command
{
    protected $signature = 'btrc:doctor';

    protected $description = 'Check BTRC log server readiness';

    public function handle(BtrcLogStorage $storage): int
    {
        $storage->ensureSchema();

        $routerCount = DB::table('routers')->count();
        $rawCount = DB::table('logs')->count();
        $btrcCount = DB::table('btrc_activity_logs')->count();
        $sessionCount = DB::table('isp_connection_logs')->count();
        $latestRaw = DB::table('logs')->orderByDesc('created_at')->first();
        $latestBtrc = DB::table('btrc_activity_logs')->orderByDesc('logged_at')->first();

        $this->info('BTRC log server readiness');
        $this->line('Tables: ready');
        $this->line('Configured routers: '.$routerCount);
        $this->line('Syslog UDP port: '.config('mikrotik.syslog_port', 514));
        $this->line('APP_URL: '.config('app.url'));
        $this->line('Raw syslog rows: '.$rawCount);
        $this->line('BTRC report rows: '.$btrcCount);
        $this->line('PPPoE session rows: '.$sessionCount);
        $this->line('Latest raw syslog: '.($latestRaw?->created_at ?: 'none'));
        $this->line('Latest BTRC row: '.($latestBtrc?->logged_at ?: 'none'));

        if ($routerCount === 0) {
            $this->warn('Add at least one router first.');
        }

        if (! $latestRaw) {
            $this->warn('No real syslog received yet. Run: php artisan log:start');
        }

        $this->line('');
        $this->line('Required always-running command: php artisan log:start');
        $this->line('Optional port: php artisan log:start --port='.config('mikrotik.syslog_port', 514));
        $this->line('Scheduler command: php artisan schedule:work');

        return self::SUCCESS;
    }
}
