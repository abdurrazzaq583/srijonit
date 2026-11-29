-- BTRC / CGNAT NAT & web activity log
-- High volume, append-only, optimised for date-range + IP lookups.
CREATE TABLE IF NOT EXISTS {database}.nat_logs
(
    timestamp         DateTime64(3, 'Asia/Dhaka'),
    admin_id          UInt32,
    router_id         Nullable(UInt32),
    username          LowCardinality(String),
    event_type        LowCardinality(String),
    source_ip         IPv4,
    source_port       UInt16,
    public_ip         IPv4,
    public_port_start UInt16,
    public_port_end   UInt16,
    dest_ip           IPv4,
    dest_port         UInt16,
    protocol          LowCardinality(String),
    action            LowCardinality(String),
    domain            String,
    bytes             UInt64 DEFAULT 0,
    raw_message       String,
    INDEX idx_domain domain TYPE tokenbf_v1(8192, 3, 0) GRANULARITY 4,
    INDEX idx_public public_ip TYPE set(0) GRANULARITY 4
)
ENGINE = MergeTree
PARTITION BY toYYYYMM(timestamp)
ORDER BY (timestamp, source_ip, dest_ip)
TTL timestamp + INTERVAL 180 DAY
SETTINGS index_granularity = 8192;
