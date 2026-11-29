<?php

namespace App\Console\Commands;

use App\Services\ClickHouse\ClickHouseClient;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;

class ClickHouseDoctor extends Command
{
    protected $signature = 'clickhouse:doctor';

    protected $description = 'Diagnose ClickHouse connectivity, schema and the MySQL fallback tables';

    public function handle(ClickHouseClient $client): int
    {
        $enabled = (bool) config('clickhouse.enabled', false);
        $host = (string) config('clickhouse.host', '127.0.0.1');
        $port = (int) config('clickhouse.port', 8123);
        $database = (string) config('clickhouse.database', 'isp_logs');
        $scheme = config('clickhouse.ssl') ? 'https' : 'http';

        $this->line('ClickHouse');
        $this->line('  enabled : '.($enabled ? 'yes' : 'no'));
        $this->line('  endpoint: '.$scheme.'://'.$host.':'.$port);
        $this->line('  database: '.$database);

        $pingOk = false;
        try {
            $ping = Http::timeout(3)->get($scheme.'://'.$host.':'.$port.'/ping');
            $pingOk = $ping->successful() && trim($ping->body()) === 'Ok.';
            $this->line('  /ping   : '.($pingOk ? 'Ok.' : 'unexpected response '.$ping->status()));
        } catch (\Throwable $e) {
            $this->line('  /ping   : unreachable ('.$e->getMessage().')');
        }

        if ($enabled && $pingOk) {
            $this->line('  driver  : clickhouse');
            try {
                $tables = $client->select(
                    'SELECT name, total_rows FROM system.tables WHERE database = {db:String} ORDER BY name',
                    ['db' => [$database, 'String']]
                );

                if ($tables === []) {
                    $this->warn('  schema  : database exists but has no tables. Run: php artisan clickhouse:init');
                } else {
                    $this->line('  schema  :');
                    foreach ($tables as $table) {
                        $this->line(sprintf('    - %-22s %s rows', $table['name'] ?? '?', number_format((int) ($table['total_rows'] ?? 0))));
                    }
                }
            } catch (\Throwable $e) {
                $this->warn('  schema  : could not read system.tables ('.$e->getMessage().')');
            }
        } else {
            $this->line('  driver  : mysql fallback');
        }

        $this->newLine();
        $this->line('MySQL fallback / relational tables');
        foreach (['nat_logs', 'interface_traffic_samples', 'snmp_interfaces', 'device_health_samples', 'activity_logs', 'radacct'] as $table) {
            if (! Schema::hasTable($table)) {
                $this->line(sprintf('  %-28s MISSING', $table));

                continue;
            }

            $this->line(sprintf('  %-28s %s rows', $table, number_format(DB::table($table)->count())));
        }

        $this->newLine();
        $this->line('Collector / poller');
        $this->line('  syslog  : php artisan log:start  (UDP '.config('monitoring.syslog.port', 514).($this->tcpPort() ? ', TCP '.$this->tcpPort() : '').')');
        $this->line('  snmp    : php artisan snmp:poll --loop=30  (enabled: '.(config('monitoring.snmp.enabled', true) ? 'yes' : 'no').')');
        $this->line('  api     : '.(config('monitoring.api_token') ? 'token configured' : 'LOG_API_TOKEN missing'));

        return self::SUCCESS;
    }

    private function tcpPort(): int
    {
        return (int) config('monitoring.syslog.tcp_port', 0);
    }
}
