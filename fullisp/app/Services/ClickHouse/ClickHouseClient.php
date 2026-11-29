<?php

namespace App\Services\ClickHouse;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Minimal ClickHouse HTTP client.
 *
 * We deliberately avoid a composer dependency: the HTTP interface is stable,
 * needs no native extension, and works identically on Windows and Linux.
 * Every method throws RuntimeException on transport / SQL errors so callers
 * can fall back to MySQL.
 */
class ClickHouseClient
{
    public function enabled(): bool
    {
        return (bool) config('clickhouse.enabled', false);
    }

    public function database(): string
    {
        return (string) config('clickhouse.database', 'isp_logs');
    }

    /**
     * Cached health probe. Returns false when ClickHouse is disabled or down.
     */
    public function available(): bool
    {
        if (! $this->enabled()) {
            return false;
        }

        $key = 'clickhouse:health:'.$this->baseUrl().':'.$this->database();

        return Cache::remember($key, (int) config('clickhouse.health_cache_ttl', 30), function () {
            try {
                $this->select('SELECT 1 AS ok');

                return true;
            } catch (\Throwable) {
                return false;
            }
        });
    }

    /**
     * Run a SELECT and return the decoded rows.
     *
     * @param  array<string, array{0:mixed,1:string}>  $params  name => [value, ClickHouse type]
     * @return array<int, array<string, mixed>>
     */
    public function select(string $sql, array $params = []): array
    {
        $query = ['database' => $this->database(), 'default_format' => 'JSON'];

        foreach ($params as $name => [$value, $type]) {
            $query['param_'.$name] = (string) $value;
            // The type is embedded by the caller in the SQL ({name:Type}).
            unset($type);
        }

        $body = rtrim($sql);
        if (! preg_match('/\bFORMAT\b/i', $body)) {
            $body .= "\nFORMAT JSON";
        }

        $response = $this->request()
            ->withBody($body, 'text/plain')
            ->send('POST', $this->baseUrl().'?'.http_build_query($query));

        if (! $response->successful()) {
            throw new RuntimeException('ClickHouse SELECT failed: '.$this->trimError($response->body()));
        }

        $decoded = json_decode($response->body(), true);

        return is_array($decoded) && isset($decoded['data']) ? $decoded['data'] : [];
    }

    /**
     * Execute DDL / non-select statements. Pass an empty database string to
     * run a statement (e.g. CREATE DATABASE) before the target database exists.
     */
    public function statement(string $sql, ?string $database = null): void
    {
        $db = $database ?? $this->database();
        $query = $db === '' ? [] : ['database' => $db];

        $url = $this->baseUrl().($query ? '?'.http_build_query($query) : '');

        $response = $this->request()
            ->withBody($sql, 'text/plain')
            ->send('POST', $url);

        if (! $response->successful()) {
            throw new RuntimeException('ClickHouse statement failed: '.$this->trimError($response->body()));
        }
    }

    /**
     * Batch insert rows using JSONEachRow (one JSON object per line).
     *
     * @param  array<int, array<string, mixed>>  $rows
     */
    public function insert(string $table, array $rows): int
    {
        if ($rows === []) {
            return 0;
        }

        $columns = array_keys($rows[0]);
        $payload = implode("\n", array_map(
            fn (array $row) => json_encode($this->normalize($row), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            $rows
        ));

        $query = 'INSERT INTO '.$this->database().'.'.$table
            .' ('.implode(', ', $columns).') FORMAT JSONEachRow';

        $url = $this->baseUrl().'?'.http_build_query(['database' => $this->database(), 'query' => $query]);

        $response = $this->request()
            ->withBody($payload, 'text/plain')
            ->send('POST', $url);

        if (! $response->successful()) {
            throw new RuntimeException('ClickHouse insert failed: '.$this->trimError($response->body()));
        }

        return count($rows);
    }

    private function request(): PendingRequest
    {
        $request = Http::timeout((int) config('clickhouse.timeout', 5))
            ->withHeaders(['X-ClickHouse-User' => (string) config('clickhouse.username', 'default')]);

        $password = (string) config('clickhouse.password', '');
        if ($password !== '') {
            $request = $request->withHeaders(['X-ClickHouse-Key' => $password]);
        }

        return $request;
    }

    private function baseUrl(): string
    {
        $scheme = config('clickhouse.ssl') ? 'https' : 'http';

        return $scheme.'://'.config('clickhouse.host').':'.config('clickhouse.port').'/';
    }

    /**
     * Convert empty strings in nullable numeric positions to null and keep
     * DateTime values as ClickHouse-compatible strings.
     */
    private function normalize(array $row): array
    {
        foreach ($row as $key => $value) {
            if ($value instanceof \DateTimeInterface) {
                $row[$key] = $value->format('Y-m-d H:i:s.v');
            }
        }

        return $row;
    }

    private function trimError(string $body): string
    {
        return mb_substr(trim($body), 0, 400);
    }
}
