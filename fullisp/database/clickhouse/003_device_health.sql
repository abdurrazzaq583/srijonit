-- Device CPU / memory / uptime health samples.
CREATE TABLE IF NOT EXISTS {database}.device_health
(
    timestamp       DateTime('Asia/Dhaka'),
    admin_id        UInt32,
    device_type     LowCardinality(String),
    device_id       UInt32,
    cpu_percent     Float32,
    memory_percent  Float32,
    uptime_seconds  UInt64,
    temperature     Float32 DEFAULT 0
)
ENGINE = MergeTree
PARTITION BY toYYYYMM(timestamp)
ORDER BY (device_type, device_id, timestamp)
TTL timestamp + INTERVAL 365 DAY
SETTINGS index_granularity = 8192;
