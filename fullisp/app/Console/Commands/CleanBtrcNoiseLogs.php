<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CleanBtrcNoiseLogs extends Command
{
    protected $signature = 'btrc:clean-noise {--api-admin : Remove API admin login/logout noise}';

    protected $description = 'Clean noisy rows from BTRC reports';

    public function handle(): int
    {
        $deleted = 0;

        if ($this->option('api-admin')) {
            $deleted += DB::table('btrc_activity_logs')
                ->where('raw_message', 'like', '% via api%')
                ->where('raw_message', 'like', 'system,info,account%')
                ->delete();

            DB::table('isp_connection_logs')
                ->where('username', 'admin')
                ->where('ip', '10.149.149.1')
                ->delete();
        }

        $this->info("Cleaned {$deleted} BTRC rows.");

        return self::SUCCESS;
    }
}
