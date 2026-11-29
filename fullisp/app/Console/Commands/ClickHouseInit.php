<?php

namespace App\Console\Commands;

use App\Services\ClickHouse\ClickHouseClient;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class ClickHouseInit extends Command
{
    protected $signature = 'clickhouse:init {--database= : Override the configured database name}';

    protected $description = 'Create the ClickHouse database and MergeTree tables for NAT, traffic and health logs';

    public function handle(ClickHouseClient $client): int
    {
        if (! config('clickhouse.enabled', false)) {
            $this->warn('CLICKHOUSE_ENABLED is false. Set it to true in .env before running this command.');
            $this->line('The application is currently using the MySQL fallback tables.');

            return self::SUCCESS;
        }

        $database = (string) ($this->option('database') ?: config('clickhouse.database', 'isp_logs'));

        try {
            $client->statement('CREATE DATABASE IF NOT EXISTS '.$this->quote($database), '');
            $this->info("Database {$database} is ready.");
        } catch (\Throwable $e) {
            $this->error('Could not connect to ClickHouse: '.$e->getMessage());

            return self::FAILURE;
        }

        $files = File::glob(database_path('clickhouse/*.sql'));
        sort($files);

        if ($files === []) {
            $this->warn('No SQL files found in database/clickhouse.');

            return self::SUCCESS;
        }

        foreach ($files as $file) {
            $sql = str_replace('{database}', $this->quote($database), (string) File::get($file));

            // One statement per file: split on semicolons that end a line.
            foreach (preg_split('/;\s*\n/', $sql) as $statement) {
                $statement = trim(preg_replace('/^\s*--.*$/m', '', $statement) ?? $statement);

                if ($statement === '') {
                    continue;
                }

                try {
                    $client->statement($statement);
                    $this->line('  applied '.basename($file));
                } catch (\Throwable $e) {
                    $this->error('  failed '.basename($file).': '.$e->getMessage());

                    return self::FAILURE;
                }
            }
        }

        $this->newLine();
        $this->info('ClickHouse schema initialised. Flip CLICKHOUSE_ENABLED=true and reload the app.');

        return self::SUCCESS;
    }

    private function quote(string $identifier): string
    {
        return '`'.str_replace('`', '', $identifier).'`';
    }
}
