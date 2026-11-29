<?php

namespace App\Services\Traffic;

use App\Services\ClickHouse\ClickHouseClient;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Interface-traffic and device-health time-series storage.
 *
 * Writes go to ClickHouse when available, otherwise to the MySQL tables from
 * the log-ingestion migration. Reads follow the same preference so the graphs
 * keep working in either mode.
 */
class TrafficStorageService
{
    public function __construct(private readonly ClickHouseClient $clickhouse) {}

    /**
     * @param  array<int, array<string, mixed>>  $samples
     */
    public function storeInterfaceSamples(array $samples): int
    {
        $samples = array_values(array_filter($samples, fn ($row) => isset($row['device_id'], $row['if_index'])));

        if ($samples === []) {
            return 0;
        }

        if ($this->clickhouse->available()) {
            try {
                return $this->clickhouse->insert(
                    'interface_traffic',
                    array_map(fn (array $row) => [
                        'timestamp' => $this->format($row['sampled_at'] ?? now()),
                        'admin_id' => (int) ($row['admin_id'] ?? 0),
                        'device_type' => (string) ($row['device_type'] ?? 'network_device'),
                        'device_id' => (int) $row['device_id'],
                        'if_index' => (int) $row['if_index'],
                        'if_name' => (string) ($row['if_name'] ?? ''),
                        'in_octets' => (int) ($row['in_octets'] ?? 0),
                        'out_octets' => (int) ($row['out_octets'] ?? 0),
                        'in_bps' => (int) ($row['in_bps'] ?? 0),
                        'out_bps' => (int) ($row['out_bps'] ?? 0),
                        'utilization' => (float) ($row['utilization'] ?? 0),
                    ], $samples)
                );
            } catch (\Throwable $e) {
                Log::warning('ClickHouse traffic insert failed, using MySQL: '.$e->getMessage());
            }
        }

        $stored = 0;
        foreach (array_chunk($samples, 500) as $chunk) {
            DB::table('interface_traffic_samples')->insert(array_map(fn (array $row) => [
                'admin_id' => $row['admin_id'] ?? null,
                'device_type' => $row['device_type'] ?? 'network_device',
                'device_id' => $row['device_id'],
                'if_index' => $row['if_index'],
                'sampled_at' => $row['sampled_at'] ?? now(),
                'in_octets' => $row['in_octets'] ?? 0,
                'out_octets' => $row['out_octets'] ?? 0,
                'in_bps' => $row['in_bps'] ?? 0,
                'out_bps' => $row['out_bps'] ?? 0,
                'utilization' => $row['utilization'] ?? 0,
            ], $chunk));
            $stored += count($chunk);
        }

        return $stored;
    }

    /**
     * @param  array<int, array<string, mixed>>  $samples
     */
    public function storeHealthSamples(array $samples): int
    {
        $samples = array_values(array_filter($samples, fn ($row) => isset($row['device_id'])));

        if ($samples === []) {
            return 0;
        }

        if ($this->clickhouse->available()) {
            try {
                return $this->clickhouse->insert(
                    'device_health',
                    array_map(fn (array $row) => [
                        'timestamp' => $this->format($row['sampled_at'] ?? now()),
                        'admin_id' => (int) ($row['admin_id'] ?? 0),
                        'device_type' => (string) ($row['device_type'] ?? 'network_device'),
                        'device_id' => (int) $row['device_id'],
                        'cpu_percent' => (float) ($row['cpu_percent'] ?? 0),
                        'memory_percent' => (float) ($row['memory_percent'] ?? 0),
                        'uptime_seconds' => (int) ($row['uptime_seconds'] ?? 0),
                        'temperature' => (float) ($row['temperature'] ?? 0),
                    ], $samples)
                );
            } catch (\Throwable $e) {
                Log::warning('ClickHouse health insert failed, using MySQL: '.$e->getMessage());
            }
        }

        $stored = 0;
        foreach (array_chunk($samples, 500) as $chunk) {
            DB::table('device_health_samples')->insert(array_map(fn (array $row) => [
                'admin_id' => $row['admin_id'] ?? null,
                'device_type' => $row['device_type'] ?? 'network_device',
                'device_id' => $row['device_id'],
                'sampled_at' => $row['sampled_at'] ?? now(),
                'cpu_percent' => $row['cpu_percent'] ?? null,
                'memory_percent' => $row['memory_percent'] ?? null,
                'uptime_seconds' => $row['uptime_seconds'] ?? null,
                'temperature' => $row['temperature'] ?? null,
                'raw' => isset($row['raw']) ? json_encode($row['raw']) : null,
            ], $chunk));
            $stored += count($chunk);
        }

        return $stored;
    }

    /**
     * Interface throughput series ready for Chart.js / ApexCharts.
     *
     * @param  array{device_type?:string, device_id?:int, if_index?:int, from?:mixed, to?:mixed, bucket?:int, admin_id?:int}  $filters
     * @return array{labels:array<int,string>, in_bps:array<int,int>, out_bps:array<int,int>, utilization:array<int,float>, driver:string}
     */
    public function trafficSeries(array $filters): array
    {
        $bucket = max(10, (int) ($filters['bucket'] ?? 300));
        [$from, $to] = $this->range($filters['from'] ?? null, $filters['to'] ?? null);
        $deviceType = (string) ($filters['device_type'] ?? 'network_device');
        $deviceId = (int) ($filters['device_id'] ?? 0);
        $ifIndex = (int) ($filters['if_index'] ?? 0);

        if ($this->clickhouse->available()) {
            try {
                $clauses = [
                    'device_type = {device_type:String}',
                    'device_id = {device_id:UInt32}',
                    'timestamp BETWEEN {from:DateTime} AND {to:DateTime}',
                ];
                $params = [
                    'device_type' => [$deviceType, 'String'],
                    'device_id' => [$deviceId, 'UInt32'],
                    'from' => [$this->format($from), 'DateTime'],
                    'to' => [$this->format($to), 'DateTime'],
                ];

                if ($ifIndex > 0) {
                    $clauses[] = 'if_index = {if_index:UInt32}';
                    $params['if_index'] = [$ifIndex, 'UInt32'];
                }

                $rows = $this->clickhouse->select(
                    'SELECT toStartOfInterval(timestamp, INTERVAL '.$bucket.' SECOND) AS ts,
                            toUInt64(avg(in_bps)) AS in_bps,
                            toUInt64(avg(out_bps)) AS out_bps,
                            round(avg(utilization), 2) AS utilization
                     FROM '.$this->clickhouse->database().'.interface_traffic
                     WHERE '.implode(' AND ', $clauses).'
                     GROUP BY ts ORDER BY ts',
                    $params
                );

                return $this->shapeSeries($rows, 'ts', 'in_bps', 'out_bps', 'utilization', 'clickhouse');
            } catch (\Throwable $e) {
                Log::warning('ClickHouse traffic series failed, using MySQL: '.$e->getMessage());
            }
        }

        $rows = DB::table('interface_traffic_samples')
            ->selectRaw(
                'FROM_UNIXTIME(FLOOR(UNIX_TIMESTAMP(sampled_at) / ?) * ?) AS ts, '
                .'AVG(in_bps) AS in_bps, AVG(out_bps) AS out_bps, AVG(utilization) AS utilization',
                [$bucket, $bucket]
            )
            ->where('device_type', $deviceType)
            ->where('device_id', $deviceId)
            ->when($ifIndex > 0, fn ($q) => $q->where('if_index', $ifIndex))
            ->when(! empty($filters['admin_id']), fn ($q) => $q->where('admin_id', $filters['admin_id']))
            ->whereBetween('sampled_at', [$from, $to])
            ->groupBy('ts')
            ->orderBy('ts')
            ->get()
            ->map(fn ($row) => (array) $row)
            ->all();

        return $this->shapeSeries($rows, 'ts', 'in_bps', 'out_bps', 'utilization', 'mysql');
    }

    /**
     * CPU / memory / uptime series.
     *
     * @param  array{device_type?:string, device_id?:int, from?:mixed, to?:mixed, bucket?:int, admin_id?:int}  $filters
     * @return array{labels:array<int,string>, cpu:array<int,?float>, memory:array<int,?float>, uptime:array<int,int>, driver:string}
     */
    public function healthSeries(array $filters): array
    {
        $bucket = max(10, (int) ($filters['bucket'] ?? 300));
        [$from, $to] = $this->range($filters['from'] ?? null, $filters['to'] ?? null);
        $deviceType = (string) ($filters['device_type'] ?? 'network_device');
        $deviceId = (int) ($filters['device_id'] ?? 0);

        if ($this->clickhouse->available()) {
            try {
                $rows = $this->clickhouse->select(
                    'SELECT toStartOfInterval(timestamp, INTERVAL '.$bucket.' SECOND) AS ts,
                            round(avg(cpu_percent), 2) AS cpu_percent,
                            round(avg(memory_percent), 2) AS memory_percent,
                            toUInt64(max(uptime_seconds)) AS uptime_seconds
                     FROM '.$this->clickhouse->database().'.device_health
                     WHERE device_type = {device_type:String}
                       AND device_id = {device_id:UInt32}
                       AND timestamp BETWEEN {from:DateTime} AND {to:DateTime}
                     GROUP BY ts ORDER BY ts',
                    [
                        'device_type' => [$deviceType, 'String'],
                        'device_id' => [$deviceId, 'UInt32'],
                        'from' => [$this->format($from), 'DateTime'],
                        'to' => [$this->format($to), 'DateTime'],
                    ]
                );

                return $this->shapeHealth($rows, 'ts', 'clickhouse');
            } catch (\Throwable $e) {
                Log::warning('ClickHouse health series failed, using MySQL: '.$e->getMessage());
            }
        }

        $rows = DB::table('device_health_samples')
            ->selectRaw(
                'FROM_UNIXTIME(FLOOR(UNIX_TIMESTAMP(sampled_at) / ?) * ?) AS ts, '
                .'AVG(cpu_percent) AS cpu_percent, AVG(memory_percent) AS memory_percent, MAX(uptime_seconds) AS uptime_seconds',
                [$bucket, $bucket]
            )
            ->where('device_type', $deviceType)
            ->where('device_id', $deviceId)
            ->when(! empty($filters['admin_id']), fn ($q) => $q->where('admin_id', $filters['admin_id']))
            ->whereBetween('sampled_at', [$from, $to])
            ->groupBy('ts')
            ->orderBy('ts')
            ->get()
            ->map(fn ($row) => (array) $row)
            ->all();

        return $this->shapeHealth($rows, 'ts', 'mysql');
    }

    /**
     * Latest sample per interface, used by the dashboard table.
     *
     * @return array<int, array<string, mixed>>
     */
    public function latestInterfaces(?int $adminId = null, int $limit = 60): array
    {
        $ifNameFallback = DB::connection()->getDriverName() === 'sqlite'
            ? "'if' || s.if_index"
            : "CONCAT('if', s.if_index)";

        return DB::table('interface_traffic_samples as s')
            ->leftJoin('snmp_interfaces as i', function ($join) {
                $join->on('i.device_id', '=', 's.device_id')
                    ->on('i.device_type', '=', 's.device_type')
                    ->on('i.if_index', '=', 's.if_index');
            })
            ->select(
                's.device_id', 's.device_type', 's.if_index',
                DB::raw("COALESCE(i.if_name, {$ifNameFallback}) AS if_name"),
                'i.if_alias', 'i.if_speed', 'i.oper_status',
                's.sampled_at', 's.in_bps', 's.out_bps', 's.utilization'
            )
            ->when($adminId, fn ($q) => $q->where('s.admin_id', $adminId))
            ->whereIn('s.id', function ($query) use ($adminId) {
                $query->selectRaw('MAX(id)')
                    ->from('interface_traffic_samples')
                    ->when($adminId, fn ($q) => $q->where('admin_id', $adminId))
                    ->groupBy('device_type', 'device_id', 'if_index');
            })
            ->orderByDesc('s.utilization')
            ->limit($limit)
            ->get()
            ->map(fn ($row) => (array) $row)
            ->all();
    }

    /**
     * Latest health sample for each device.
     *
     * @return array<int, array<string, mixed>>
     */
    public function latestHealth(?int $adminId = null, int $limit = 60): array
    {
        return DB::table('device_health_samples')
            ->when($adminId, fn ($q) => $q->where('admin_id', $adminId))
            ->whereIn('id', function ($query) use ($adminId) {
                $query->selectRaw('MAX(id)')
                    ->from('device_health_samples')
                    ->when($adminId, fn ($q) => $q->where('admin_id', $adminId))
                    ->groupBy('device_type', 'device_id');
            })
            ->orderByDesc('sampled_at')
            ->limit($limit)
            ->get()
            ->map(fn ($row) => (array) $row)
            ->all();
    }

    public function driver(): string
    {
        return $this->clickhouse->available() ? 'clickhouse' : 'mysql';
    }

    /**
     * @return array{0:Carbon, 1:Carbon}
     */
    private function range(mixed $from, mixed $to): array
    {
        try {
            $start = $from ? Carbon::parse((string) $from) : now()->subDay();
        } catch (\Throwable) {
            $start = now()->subDay();
        }

        try {
            $end = $to ? Carbon::parse((string) $to) : now();
        } catch (\Throwable) {
            $end = now();
        }

        if ($end->lessThanOrEqualTo($start)) {
            $end = $start->copy()->addHour();
        }

        return [$start, $end];
    }

    private function format(mixed $value): string
    {
        if ($value instanceof CarbonInterface) {
            return $value->format('Y-m-d H:i:s');
        }

        try {
            return Carbon::parse((string) $value)->format('Y-m-d H:i:s');
        } catch (\Throwable) {
            return now()->format('Y-m-d H:i:s');
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return array{labels:array<int,string>, in_bps:array<int,int>, out_bps:array<int,int>, utilization:array<int,float>, driver:string}
     */
    private function shapeSeries(array $rows, string $timeKey, string $inKey, string $outKey, string $utilKey, string $driver): array
    {
        $labels = $in = $out = $util = [];

        foreach ($rows as $row) {
            $labels[] = $this->label($row[$timeKey] ?? null);
            $in[] = (int) round((float) ($row[$inKey] ?? 0));
            $out[] = (int) round((float) ($row[$outKey] ?? 0));
            $util[] = round((float) ($row[$utilKey] ?? 0), 2);
        }

        return ['labels' => $labels, 'in_bps' => $in, 'out_bps' => $out, 'utilization' => $util, 'driver' => $driver];
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return array{labels:array<int,string>, cpu:array<int,?float>, memory:array<int,?float>, uptime:array<int,int>, driver:string}
     */
    private function shapeHealth(array $rows, string $timeKey, string $driver): array
    {
        $labels = $cpu = $memory = $uptime = [];

        foreach ($rows as $row) {
            $labels[] = $this->label($row[$timeKey] ?? null);
            $cpu[] = isset($row['cpu_percent']) ? round((float) $row['cpu_percent'], 2) : null;
            $memory[] = isset($row['memory_percent']) ? round((float) $row['memory_percent'], 2) : null;
            $uptime[] = (int) ($row['uptime_seconds'] ?? 0);
        }

        return ['labels' => $labels, 'cpu' => $cpu, 'memory' => $memory, 'uptime' => $uptime, 'driver' => $driver];
    }

    private function label(mixed $value): string
    {
        try {
            return Carbon::parse((string) $value)->toIso8601String();
        } catch (\Throwable) {
            return (string) $value;
        }
    }
}
