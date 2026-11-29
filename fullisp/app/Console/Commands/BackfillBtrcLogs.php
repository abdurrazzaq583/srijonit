<?php

namespace App\Console\Commands;

use App\Services\BtrcLogParser;
use App\Services\BtrcLogStorage;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class BackfillBtrcLogs extends Command
{
    protected $signature = 'btrc:backfill {--limit=5000 : Maximum raw syslog rows to import}';

    protected $description = 'Import existing raw syslog rows into the BTRC report table';

    public function handle(BtrcLogParser $parser, BtrcLogStorage $storage): int
    {
        $storage->ensureSchema();
        $limit = max(1, (int) $this->option('limit'));
        $count = 0;

        DB::table('logs')
            ->orderBy('id')
            ->limit($limit)
            ->chunk(500, function ($logs) use ($parser, &$count) {
                foreach ($logs as $log) {
                    $router = DB::table('routers')->where('ip_address', $log->router_ip)->first();
                    $parsed = $parser->parse((string) $log->message);
                    $userId = $log->user_id ?: ($router?->user_id);
                    if (! $userId) {
                        continue;
                    }

                    DB::table('btrc_activity_logs')->insert(array_merge([
                        'user_id' => $userId,
                        'router_id' => $router?->id,
                        'router_name' => $router?->name,
                        'router_ip' => $log->router_ip,
                        'logged_at' => $log->created_at ?? now(),
                    ], $parsed));

                    $count++;
                }
            });

        $this->info("Imported {$count} raw logs into BTRC activity logs.");

        return self::SUCCESS;
    }
}
