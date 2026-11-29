<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Log / traffic API access
    |--------------------------------------------------------------------------
    | LOG_API_TOKEN protects /api/v1/logs/*, /api/v1/traffic/* and the other
    | read-only monitoring endpoints. LOG_API_ADMIN_ID scopes the token to a
    | single tenant; 0 disables API access until an admin id is configured.
    */
    'api_token' => env('LOG_API_TOKEN'),

    'api_admin_id' => (int) env('LOG_API_ADMIN_ID', 0),

    /*
    |--------------------------------------------------------------------------
    | SNMP polling
    |--------------------------------------------------------------------------
    | PHP's snmp extension is not required: a raw-socket SNMP v2c client is
    | used, matching the existing access-point implementation.
    |
    | CPU / memory OIDs are tried in order and the first numeric answer wins,
    | so a mixed MikroTik / Cisco / Huawei estate can be polled with one set
    | of defaults. Override the arrays if your vendors return different OIDs.
    */
    'snmp' => [
        'enabled' => (bool) env('SNMP_POLL_ENABLED', true),

        'community' => env('SNMP_COMMUNITY', 'public'),

        'timeout' => (int) env('SNMP_TIMEOUT', 1),

        'cpu_oids' => [
            '1.3.6.1.4.1.14988.1.1.3.1.0',  // MikroTik mtxrHlProcessorLoad
            '1.3.6.1.2.1.25.3.3.1.2',       // HOST-RESOURCES hrProcessorLoad
            '1.3.6.1.4.1.9.2.1.56.0',       // Cisco avgBusy5
        ],

        'memory_free_oids' => [
            '1.3.6.1.4.1.14988.1.1.3.6.0',  // MikroTik mtxrHlFreeMemory
        ],

        'memory_total_oids' => [
            '1.3.6.1.4.1.14988.1.1.3.7.0',  // MikroTik mtxrHlTotalMemory
            '1.3.6.1.2.1.25.2.2.0',         // hrMemorySize (KB)
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Syslog ingestion
    |--------------------------------------------------------------------------
    | The listener buffers NAT rows and flushes them in batches. A batch of 200
    | rows or a 2 second age, whichever comes first, keeps ClickHouse inserts
    | efficient without making the UI feel stale.
    */
    'syslog' => [
        'port' => (int) env('MIKROTIK_SYSLOG_PORT', 514),

        'tcp_port' => (int) env('MIKROTIK_SYSLOG_TCP_PORT', 0),

        'batch_size' => (int) env('SYSLOG_BATCH_SIZE', 200),

        'flush_seconds' => (int) env('SYSLOG_FLUSH_SECONDS', 2),
    ],

    /*
    |--------------------------------------------------------------------------
    | Retention windows
    |--------------------------------------------------------------------------
    */
    'retention' => [
        'nat_days' => (int) env('NAT_LOG_RETENTION_DAYS', 180),
        'traffic_days' => (int) env('TRAFFIC_RETENTION_DAYS', 365),
    ],
];
