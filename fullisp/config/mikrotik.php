<?php

return [
    'push_secret' => env('MIKROTIK_PUSH_SECRET', 'change-this-secret-key'),
    'syslog_port' => (int) env('MIKROTIK_SYSLOG_PORT', 514),
    'log_retention_days' => (int) env('BTRC_LOG_RETENTION_DAYS', 365),
];
