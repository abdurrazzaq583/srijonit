-- SNMP interface throughput history (one row per interface per poll).
CREATE TABLE IF NOT EXISTS {database}.interface_traffic
(
    timestamp    DateTime('Asia/Dhaka'),
    admin_id     UInt32,
    device_type  LowCardinality(String),
    device_id    UInt32,
    if_index     UInt32,
    if_name      String,
    in_octets    UInt64,
    out_octets   UInt64,
    in_bps       UInt64,
    out_bps      UInt64,
    utilization  Float32
)
ENGINE = MergeTree
PARTITION BY toYYYYMM(timestamp)
ORDER BY (device_type, device_id, if_index, timestamp)
TTL timestamp + INTERVAL 365 DAY
SETTINGS index_granularity = 8192;
