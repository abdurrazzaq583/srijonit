<?php

namespace App\Console\Commands;

use App\Services\BtrcLogStorage;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class BackupBtrcLogs extends Command
{
    protected $signature = 'btrc:backup {--from= : Start date YYYY-MM-DD} {--to= : End date YYYY-MM-DD}';

    protected $description = 'Backup BTRC activity logs and raw syslogs to CSV files';

    public function handle(BtrcLogStorage $storage): int
    {
        $storage->ensureSchema();

        $stamp = now()->format('Ymd-His');
        $dir = "btrc-backups/{$stamp}";
        $btrcPath = storage_path("app/{$dir}/btrc_activity_logs.csv");
        $rawPath = storage_path("app/{$dir}/raw_syslogs.csv");
        File::ensureDirectoryExists(dirname($btrcPath));

        $this->writeBtrcCsv($btrcPath);
        $this->writeRawCsv($rawPath);

        $this->info('Backup created:');
        $this->line($btrcPath);
        $this->line($rawPath);

        return self::SUCCESS;
    }

    private function writeBtrcCsv(string $path): void
    {
        $out = fopen($path, 'w');
        fputcsv($out, [
            'logged_at',
            'user_id',
            'router_id',
            'router_name',
            'router_ip',
            'subscriber_username',
            'subscriber_ip',
            'subscriber_mac',
            'event_type',
            'status',
            'protocol',
            'source_ip',
            'source_port',
            'destination_ip',
            'destination_port',
            'domain',
            'url',
            'raw_message',
        ]);

        $query = DB::table('btrc_activity_logs')->orderBy('logged_at');
        $this->applyDateFilter($query, 'logged_at');

        $query->chunk(1000, function ($rows) use ($out) {
            foreach ($rows as $row) {
                fputcsv($out, [
                    $row->logged_at,
                    $row->user_id,
                    $row->router_id,
                    $row->router_name,
                    $row->router_ip,
                    $row->subscriber_username,
                    $row->subscriber_ip,
                    $row->subscriber_mac,
                    $row->event_type,
                    $row->status,
                    $row->protocol,
                    $row->source_ip,
                    $row->source_port,
                    $row->destination_ip,
                    $row->destination_port,
                    $row->domain,
                    $row->url,
                    $row->raw_message,
                ]);
            }
        });

        fclose($out);
    }

    private function writeRawCsv(string $path): void
    {
        $out = fopen($path, 'w');
        fputcsv($out, ['created_at', 'user_id', 'router_ip', 'severity', 'message']);

        $query = DB::table('logs')->orderBy('created_at');
        $this->applyDateFilter($query, 'created_at');

        $query->chunk(1000, function ($rows) use ($out) {
            foreach ($rows as $row) {
                fputcsv($out, [
                    $row->created_at,
                    $row->user_id ?? null,
                    $row->router_ip,
                    $row->severity,
                    $row->message,
                ]);
            }
        });

        fclose($out);
    }

    private function applyDateFilter($query, string $column): void
    {
        if ($this->option('from')) {
            $query->where($column, '>=', $this->option('from').' 00:00:00');
        }

        if ($this->option('to')) {
            $query->where($column, '<=', $this->option('to').' 23:59:59');
        }
    }
}
