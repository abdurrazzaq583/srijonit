<?php

return [
    /*
    |--------------------------------------------------------------------------
    | ClickHouse (primary NAT / flow / time-series storage)
    |--------------------------------------------------------------------------
    | ClickHouse is optional. When CLICKHOUSE_ENABLED=false the application
    | transparently falls back to the MySQL tables created by the
    | 2026_11_03_000001_create_log_ingestion_tables migration. Everything
    | keeps working, only at lower write throughput.
    */
    'enabled' => (bool) env('CLICKHOUSE_ENABLED', false),

    'host' => env('CLICKHOUSE_HOST', '127.0.0.1'),

    'port' => (int) env('CLICKHOUSE_PORT', 8123),

    'database' => env('CLICKHOUSE_DATABASE', 'isp_logs'),

    'username' => env('CLICKHOUSE_USER', 'default'),

    'password' => env('CLICKHOUSE_PASSWORD', ''),

    'ssl' => (bool) env('CLICKHOUSE_SSL', false),

    'timeout' => (int) env('CLICKHOUSE_TIMEOUT', 5),

    /*
    | Cache the health probe so a busy dashboard does not open a connection
    | per widget. Seconds.
    */
    'health_cache_ttl' => (int) env('CLICKHOUSE_HEALTH_TTL', 30),
];
