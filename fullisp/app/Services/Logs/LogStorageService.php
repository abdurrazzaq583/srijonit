<?php

namespace App\Services\Logs;

use App\Services\ClickHouse\ClickHouseClient;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * NAT / CGNAT log storage abstraction.
 *
 * Writes prefer ClickHouse and fall back to MySQL when it is disabled or
 * unreachable. Reads use the same preference, so the UI and API keep working
 * while ClickHouse is being provisioned.
 */
class LogStorageService
{
    public function __construct(private readonly ClickHouseClient $clickhouse) {}

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return array{stored:int, driver:string}
     */
    public function storeNatBatch(array $rows): array
    {
        $rows = array_values(array_filter($rows, fn ($row) => is_array($row) && ! empty($row['source_ip'])));

        if ($rows === []) {
            return ['stored' => 0, 'driver' => 'none'];
        }

        if ($this->clickhouse->available()) {
            try {
                $stored = $this->clickhouse->insert('nat_logs', array_map([$this, 'toClickHouseRow'], $rows));

                return ['stored' => $stored, 'driver' => 'clickhouse'];
            } catch (\Throwable $e) {
                Log::warning('ClickHouse NAT insert failed, falling back to MySQL: '.$e->getMessage());
            }
        }

        $stored = 0;
        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('nat_logs')->insert(array_map([$this, 'toMysqlRow'], $chunk));
            $stored += count($chunk);
        }

        return ['stored' => $stored, 'driver' => 'mysql'];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{data:array<int, array<string, mixed>>, total:int, page:int, per_page:int, driver:string}
     */
    public function search(array $filters, int $perPage = 50, int $page = 1): array
    {
        $perPage = max(1, min(500, $perPage));
        $page = max(1, $page);

        if ($this->clickhouse->available()) {
            try {
                return $this->searchClickHouse($filters, $perPage, $page);
            } catch (\Throwable $e) {
                Log::warning('ClickHouse NAT search failed, falling back to MySQL: '.$e->getMessage());
            }
        }

        return $this->searchMysql($filters, $perPage, $page);
    }

    /**
     * Active storage driver, for badges and API metadata.
     */
    public function driver(): string
    {
        return $this->clickhouse->available() ? 'clickhouse' : 'mysql';
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<int, array<string, mixed>>
     */
    public function topTalkers(array $filters, int $limit = 20): array
    {
        $limit = max(1, min(100, $limit));
        $from = $this->date($filters['from'] ?? null)?->startOfMinute() ?? now()->subDay();
        $to = $this->date($filters['to'] ?? null) ?? now();

        if ($this->clickhouse->available()) {
            try {
                return $this->clickhouse->select(
                    'SELECT toString(source_ip) AS source_ip,
                            any(username) AS username,
                            sum(bytes) AS bytes,
                            count() AS connections,
                            uniqExact(toString(dest_ip)) AS destinations
                     FROM '.$this->clickhouse->database().'.nat_logs
                     WHERE timestamp BETWEEN {from:DateTime64(3)} AND {to:DateTime64(3)}
                     GROUP BY source_ip
                     ORDER BY bytes DESC, connections DESC
                     LIMIT '.$limit,
                    [
                        'from' => [$from->format('Y-m-d H:i:s'), 'DateTime64(3)'],
                        'to' => [$to->format('Y-m-d H:i:s'), 'DateTime64(3)'],
                    ]
                );
            } catch (\Throwable $e) {
                Log::warning('ClickHouse top talkers failed, falling back to MySQL: '.$e->getMessage());
            }
        }

        return DB::table('nat_logs')
            ->selectRaw('source_ip, MAX(username) AS username, SUM(bytes) AS bytes, COUNT(*) AS connections, COUNT(DISTINCT dest_ip) AS destinations')
            ->whereBetween('logged_at', [$from, $to])
            ->when(! empty($filters['admin_id']), fn ($q) => $q->where('admin_id', $filters['admin_id']))
            ->whereNotNull('source_ip')
            ->groupBy('source_ip')
            ->orderByDesc('bytes')
            ->orderByDesc('connections')
            ->limit($limit)
            ->get()
            ->map(fn ($row) => [
                'source_ip' => $row->source_ip,
                'username' => $row->username,
                'bytes' => (int) $row->bytes,
                'connections' => (int) $row->connections,
                'destinations' => (int) $row->destinations,
            ])
            ->all();
    }

    /**
     * @return array{total_today:int, unique_sources:int, protocols:array<int, array<string, mixed>>, driver:string}
     */
    public function stats(?int $adminId = null): array
    {
        $start = now()->startOfDay();

        if ($this->clickhouse->available()) {
            try {
                $where = 'timestamp >= {from:DateTime64(3)}';
                $params = ['from' => [$start->format('Y-m-d H:i:s'), 'DateTime64(3)']];

                if ($adminId) {
                    $where .= ' AND admin_id = {admin:UInt32}';
                    $params['admin'] = [$adminId, 'UInt32'];
                }

                $total = $this->clickhouse->select('SELECT count() AS c, uniqExact(source_ip) AS u FROM '.$this->clickhouse->database().'.nat_logs WHERE '.$where, $params)[0] ?? [];
                $protocols = $this->clickhouse->select(
                    'SELECT protocol, count() AS c FROM '.$this->clickhouse->database().'.nat_logs WHERE '.$where.' GROUP BY protocol ORDER BY c DESC LIMIT 6',
                    $params
                );

                return [
                    'total_today' => (int) ($total['c'] ?? 0),
                    'unique_sources' => (int) ($total['u'] ?? 0),
                    'protocols' => $protocols,
                    'driver' => 'clickhouse',
                ];
            } catch (\Throwable) {
                // fall through to MySQL
            }
        }

        $base = DB::table('nat_logs')->where('logged_at', '>=', $start)
            ->when($adminId, fn ($q) => $q->where('admin_id', $adminId));

        $protocols = (clone $base)
            ->select('protocol', DB::raw('COUNT(*) AS c'))
            ->groupBy('protocol')
            ->orderByDesc('c')
            ->limit(6)
            ->get()
            ->map(fn ($row) => (array) $row)
            ->all();

        return [
            'total_today' => (clone $base)->count(),
            'unique_sources' => (clone $base)->distinct('source_ip')->count('source_ip'),
            'protocols' => $protocols,
            'driver' => 'mysql',
        ];
    }

    // ------------------------------------------------------------------ MySQL

    private function searchMysql(array $filters, int $perPage, int $page): array
    {
        $query = DB::table('nat_logs');

        $this->applyMysqlFilters($query, $filters);

        $total = (clone $query)->count();

        $data = $query->orderByDesc('logged_at')
            ->forPage($page, $perPage)
            ->get()
            ->map(fn ($row) => $this->normalizeRow((array) $row))
            ->all();

        return ['data' => $data, 'total' => $total, 'page' => $page, 'per_page' => $perPage, 'driver' => 'mysql'];
    }

    private function applyMysqlFilters($query, array $filters): void
    {
        if ($adminId = $filters['admin_id'] ?? null) {
            $query->where('admin_id', $adminId);
        }

        if ($from = $this->date($filters['from'] ?? null)) {
            $query->where('logged_at', '>=', $from);
        }

        if ($to = $this->date($filters['to'] ?? null)) {
            $query->where('logged_at', '<=', $to);
        }

        foreach (['source_ip', 'public_ip', 'dest_ip'] as $field) {
            if (! empty($filters[$field])) {
                $query->where($field, 'like', '%'.trim((string) $filters[$field]).'%');
            }
        }

        if (! empty($filters['username'])) {
            $query->where('username', 'like', '%'.trim((string) $filters['username']).'%');
        }

        if (! empty($filters['domain'])) {
            $query->where('domain', 'like', '%'.trim((string) $filters['domain']).'%');
        }

        foreach (['protocol', 'action', 'event_type'] as $field) {
            if (! empty($filters[$field])) {
                $query->where($field, $filters[$field]);
            }
        }

        if (! empty($filters['router_id'])) {
            $query->where('router_id', (int) $filters['router_id']);
        }
    }

    // ------------------------------------------------------------- ClickHouse

    private function searchClickHouse(array $filters, int $perPage, int $page): array
    {
        [$where, $params] = $this->clickHouseFilters($filters);

        $table = $this->clickhouse->database().'.nat_logs';

        $totalRow = $this->clickhouse->select('SELECT count() AS total FROM '.$table.$where, $params)[0] ?? [];
        $total = (int) ($totalRow['total'] ?? 0);

        $offset = ($page - 1) * $perPage;

        $data = $this->clickhouse->select(
            'SELECT timestamp, username, event_type, toString(source_ip) AS source_ip, source_port,
                    toString(public_ip) AS public_ip, public_port_start, public_port_end,
                    toString(dest_ip) AS dest_ip, dest_port, protocol, action, domain, bytes, raw_message
             FROM '.$table.$where.'
             ORDER BY timestamp DESC
             LIMIT '.$perPage.' OFFSET '.$offset,
            $params
        );

        return ['data' => $data, 'total' => $total, 'page' => $page, 'per_page' => $perPage, 'driver' => 'clickhouse'];
    }

    /**
     * @return array{0:string, 1:array<string, array{0:mixed,1:string}>}
     */
    private function clickHouseFilters(array $filters): array
    {
        $clauses = [];
        $params = [];

        if ($adminId = $filters['admin_id'] ?? null) {
            $clauses[] = 'admin_id = {admin:UInt32}';
            $params['admin'] = [(int) $adminId, 'UInt32'];
        }

        if ($from = $this->date($filters['from'] ?? null)) {
            $clauses[] = 'timestamp >= {from:DateTime64(3)}';
            $params['from'] = [$from->format('Y-m-d H:i:s'), 'DateTime64(3)'];
        }

        if ($to = $this->date($filters['to'] ?? null)) {
            $clauses[] = 'timestamp <= {to:DateTime64(3)}';
            $params['to'] = [$to->format('Y-m-d H:i:s'), 'DateTime64(3)'];
        }

        foreach (['source_ip' => 'source_ip', 'public_ip' => 'public_ip', 'dest_ip' => 'dest_ip'] as $field => $column) {
            if (! empty($filters[$field])) {
                $clauses[] = 'toString('.$column.') LIKE {'.$field.':String}';
                $params[$field] = ['%'.trim((string) $filters[$field]).'%', 'String'];
            }
        }

        foreach (['username', 'domain'] as $field) {
            if (! empty($filters[$field])) {
                $clauses[] = $field.' ILIKE {'.$field.':String}';
                $params[$field] = ['%'.trim((string) $filters[$field]).'%', 'String'];
            }
        }

        foreach (['protocol', 'action', 'event_type'] as $field) {
            if (! empty($filters[$field])) {
                $clauses[] = $field.' = {'.$field.':String}';
                $params[$field] = [(string) $filters[$field], 'String'];
            }
        }

        if (! empty($filters['router_id'])) {
            $clauses[] = 'router_id = {router:UInt32}';
            $params['router'] = [(int) $filters['router_id'], 'UInt32'];
        }

        return [$clauses ? ' WHERE '.implode(' AND ', $clauses) : '', $params];
    }

    // ---------------------------------------------------------------- mapping

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function toClickHouseRow(array $row): array
    {
        $loggedAt = $row['logged_at'] ?? now();

        return [
            'timestamp' => $loggedAt instanceof \DateTimeInterface ? $loggedAt->format('Y-m-d H:i:s.v') : (string) $loggedAt,
            'admin_id' => (int) ($row['admin_id'] ?? 0),
            'router_id' => isset($row['router_id']) ? (int) $row['router_id'] : null,
            'username' => (string) ($row['username'] ?? ''),
            'event_type' => (string) ($row['event_type'] ?? 'nat'),
            'source_ip' => $this->ip($row['source_ip'] ?? null),
            'source_port' => (int) ($row['source_port'] ?? 0),
            'public_ip' => $this->ip($row['public_ip'] ?? null),
            'public_port_start' => (int) ($row['public_port_start'] ?? 0),
            'public_port_end' => (int) ($row['public_port_end'] ?? 0),
            'dest_ip' => $this->ip($row['dest_ip'] ?? null),
            'dest_port' => (int) ($row['dest_port'] ?? 0),
            'protocol' => (string) ($row['protocol'] ?? ''),
            'action' => (string) ($row['action'] ?? ''),
            'domain' => (string) ($row['domain'] ?? ''),
            'bytes' => (int) ($row['bytes'] ?? 0),
            'raw_message' => mb_substr((string) ($row['raw_message'] ?? ''), 0, 8000),
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function toMysqlRow(array $row): array
    {
        return array_merge([
            'admin_id' => $row['admin_id'] ?? null,
            'router_id' => $row['router_id'] ?? null,
            'username' => $row['username'] ?? null,
            'event_type' => $row['event_type'] ?? 'nat',
            'logged_at' => $row['logged_at'] ?? now(),
            'source_ip' => $row['source_ip'] ?? null,
            'source_port' => $row['source_port'] ?? null,
            'public_ip' => $row['public_ip'] ?? null,
            'public_port_start' => $row['public_port_start'] ?? null,
            'public_port_end' => $row['public_port_end'] ?? null,
            'dest_ip' => $row['dest_ip'] ?? null,
            'dest_port' => $row['dest_port'] ?? null,
            'protocol' => $row['protocol'] ?? null,
            'action' => $row['action'] ?? null,
            'domain' => $row['domain'] ?? null,
            'bytes' => $row['bytes'] ?? 0,
            'raw_message' => $row['raw_message'] ?? null,
            'created_at' => now(),
            'updated_at' => now(),
        ], []);
    }

    /**
     * Give MySQL rows the same shape as ClickHouse rows: an ISO-8601
     * `timestamp` plus integer counters. The UI reads either, but the API and
     * Chart.js consumers get one consistent contract.
     *
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function normalizeRow(array $row): array
    {
        $loggedAt = $row['logged_at'] ?? null;

        if (! isset($row['timestamp']) && $loggedAt !== null) {
            try {
                $row['timestamp'] = Carbon::parse((string) $loggedAt)->toIso8601String();
            } catch (\Throwable) {
                $row['timestamp'] = (string) $loggedAt;
            }
        }

        foreach (['source_port', 'public_port_start', 'public_port_end', 'dest_port', 'bytes'] as $field) {
            if (array_key_exists($field, $row)) {
                $row[$field] = $row[$field] === null ? null : (int) $row[$field];
            }
        }

        return $row;
    }

    private function ip(?string $ip): string
    {
        return $ip !== null && filter_var($ip, FILTER_VALIDATE_IP) !== false ? $ip : '0.0.0.0';
    }

    private function date(mixed $value): ?Carbon
    {
        if (empty($value)) {
            return null;
        }

        try {
            return Carbon::parse((string) $value);
        } catch (\Throwable) {
            return null;
        }
    }
}
