'use strict';
/**
 * SQLite persistence layer (node:sqlite — no native build step required).
 */

const fs = require('node:fs');
const path = require('node:path');
const { DatabaseSync } = require('node:sqlite');

const DATA_DIR = process.env.DATA_DIR || path.join(__dirname, '..', 'data');
if (!fs.existsSync(DATA_DIR)) fs.mkdirSync(DATA_DIR, { recursive: true });

const DB_PATH = process.env.DB_PATH || path.join(DATA_DIR, 'app.db');
const db = new DatabaseSync(DB_PATH);

db.exec('PRAGMA journal_mode = WAL;');
db.exec('PRAGMA foreign_keys = ON;');

const SCHEMA = `
CREATE TABLE IF NOT EXISTS routers (
  id            INTEGER PRIMARY KEY AUTOINCREMENT,
  name          TEXT NOT NULL,
  location      TEXT DEFAULT '',
  type          TEXT DEFAULT 'both',
  host          TEXT NOT NULL,
  api_port      INTEGER DEFAULT 8728,
  api_ssl       INTEGER DEFAULT 0,
  username      TEXT DEFAULT 'admin',
  password      TEXT DEFAULT '',
  radius_secret TEXT DEFAULT '',
  radius_server TEXT DEFAULT '',
  radius_auth_port INTEGER DEFAULT 2812,
  radius_acct_port INTEGER DEFAULT 2813,
  coa_port      INTEGER DEFAULT 4799,
  sync_interval INTEGER DEFAULT 5,
  enabled       INTEGER DEFAULT 1,
  demo          INTEGER DEFAULT 0,
  status        TEXT DEFAULT 'unknown',
  last_sync     TEXT,
  last_seen     TEXT,
  last_error    TEXT,
  identity      TEXT DEFAULT '',
  sys_version   TEXT DEFAULT '',
  board         TEXT DEFAULT '',
  uptime        TEXT DEFAULT '',
  cpu_load      INTEGER DEFAULT 0,
  free_mem      INTEGER DEFAULT 0,
  total_mem     INTEGER DEFAULT 0,
  created_at    TEXT DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS aps (
  id        INTEGER PRIMARY KEY AUTOINCREMENT,
  router_id INTEGER NOT NULL,
  name      TEXT NOT NULL,
  interface TEXT DEFAULT '',
  location  TEXT DEFAULT '',
  model     TEXT DEFAULT '',
  vendor    TEXT DEFAULT '',
  mac       TEXT DEFAULT '',
  ip        TEXT DEFAULT '',
  ssid      TEXT DEFAULT '',
  auto      INTEGER DEFAULT 1,
  enabled   INTEGER DEFAULT 1,
  status    TEXT DEFAULT 'unknown',
  dhcp_status TEXT DEFAULT '',
  clients   INTEGER DEFAULT 0,
  last_seen TEXT,
  uptime    TEXT DEFAULT '',
  bytes_in  INTEGER DEFAULT 0,
  bytes_out INTEGER DEFAULT 0,
  connections INTEGER DEFAULT 0,
  monthly_fee REAL DEFAULT 0,
  hotspot_user TEXT DEFAULT '',
  mgmt_user TEXT DEFAULT 'admin',
  mgmt_password TEXT DEFAULT '',
  mgmt_port INTEGER DEFAULT 8728,
  mgmt_ssl INTEGER DEFAULT 0,
  last_reboot TEXT DEFAULT '',
  notes     TEXT DEFAULT '',
  created_at TEXT DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS olts (
  id               INTEGER PRIMARY KEY AUTOINCREMENT,
  name             TEXT NOT NULL,
  brand            TEXT DEFAULT '',
  model            TEXT DEFAULT '',
  router_id        INTEGER,
  location         TEXT DEFAULT '',
  host             TEXT DEFAULT '',
  protocol         TEXT DEFAULT 'telnet',
  port             INTEGER DEFAULT 23,
  username         TEXT DEFAULT '',
  password         TEXT DEFAULT '',
  community        TEXT DEFAULT 'public',
  snmp_port        INTEGER DEFAULT 161,
  uplink_interface TEXT DEFAULT '',
  vlan             TEXT DEFAULT '',
  onu_command      TEXT DEFAULT '',
  mac_command      TEXT DEFAULT '',
  sync_interval    INTEGER DEFAULT 30,
  enabled          INTEGER DEFAULT 1,
  status           TEXT DEFAULT 'unknown',
  last_sync        TEXT,
  last_error       TEXT,
  sys_descr        TEXT DEFAULT '',
  notes            TEXT DEFAULT '',
  created_at       TEXT DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS olt_onus (
  id         INTEGER PRIMARY KEY AUTOINCREMENT,
  olt_id     INTEGER NOT NULL,
  pon_port   TEXT DEFAULT '',
  onu_index  TEXT DEFAULT '',
  serial     TEXT DEFAULT '',
  mac        TEXT DEFAULT '',
  name       TEXT DEFAULT '',
  model      TEXT DEFAULT '',
  status     TEXT DEFAULT '',
  rx_power   TEXT DEFAULT '',
  distance   TEXT DEFAULT '',
  vlan       TEXT DEFAULT '',
  ap_id      INTEGER,
  ip         TEXT DEFAULT '',
  last_seen  TEXT,
  raw        TEXT DEFAULT '',
  created_at TEXT DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS olt_macs (
  id        INTEGER PRIMARY KEY AUTOINCREMENT,
  olt_id    INTEGER NOT NULL,
  mac       TEXT DEFAULT '',
  interface TEXT DEFAULT '',
  vlan      TEXT DEFAULT '',
  last_seen TEXT
);

CREATE TABLE IF NOT EXISTS devices (
  mac         TEXT PRIMARY KEY,
  hostname    TEXT DEFAULT '',
  device_version TEXT DEFAULT '',
  vendor      TEXT DEFAULT '',
  device_type TEXT DEFAULT '',
  os          TEXT DEFAULT '',
  ip          TEXT DEFAULT '',
  router_id   INTEGER,
  ap_id       INTEGER,
  online      INTEGER DEFAULT 0,
  lease_type  TEXT DEFAULT '',
  comment     TEXT DEFAULT '',
  label       TEXT DEFAULT '',
  phone       TEXT DEFAULT '',
  dhcp_client_id TEXT DEFAULT '',
  dhcp_server TEXT DEFAULT '',
  dhcp_routes TEXT DEFAULT '',
  dhcp_active_address TEXT DEFAULT '',
  dhcp_active_mac TEXT DEFAULT '',
  dhcp_active_hostname TEXT DEFAULT '',
  dhcp_active_class_id TEXT DEFAULT '',
  dhcp_bridge TEXT DEFAULT '',
  dhcp_expires_after TEXT DEFAULT '',
  dhcp_status TEXT DEFAULT '',
  first_seen  TEXT,
  last_seen   TEXT,
  sessions    INTEGER DEFAULT 0,
  bytes_in    INTEGER DEFAULT 0,
  bytes_out   INTEGER DEFAULT 0
);

CREATE TABLE IF NOT EXISTS sessions (
  id         INTEGER PRIMARY KEY AUTOINCREMENT,
  mac        TEXT NOT NULL,
  router_id  INTEGER,
  ap_id      INTEGER,
  ip         TEXT DEFAULT '',
  started_at TEXT,
  last_seen  TEXT,
  ended_at   TEXT,
  bytes_in   INTEGER DEFAULT 0,
  bytes_out  INTEGER DEFAULT 0,
  source     TEXT DEFAULT 'dhcp'
);

CREATE TABLE IF NOT EXISTS arp_entries (
  id        INTEGER PRIMARY KEY AUTOINCREMENT,
  router_id INTEGER NOT NULL,
  address   TEXT DEFAULT '',
  mac       TEXT DEFAULT '',
  interface TEXT DEFAULT '',
  vrf       TEXT DEFAULT '',
  hostname  TEXT DEFAULT '',
  status    TEXT DEFAULT '',
  complete  INTEGER DEFAULT 0,
  dynamic   INTEGER DEFAULT 0,
  invalid   INTEGER DEFAULT 0,
  published INTEGER DEFAULT 0,
  last_seen TEXT
);

CREATE TABLE IF NOT EXISTS hotspot_users (
  id         INTEGER PRIMARY KEY AUTOINCREMENT,
  router_id  INTEGER,
  ap_id      INTEGER,
  username   TEXT,
  mac        TEXT,
  address    TEXT,
  uptime     TEXT,
  bytes_in   INTEGER DEFAULT 0,
  bytes_out  INTEGER DEFAULT 0,
  login_by   TEXT,
  started_at TEXT,
  updated_at TEXT
);

CREATE TABLE IF NOT EXISTS events (
  id        INTEGER PRIMARY KEY AUTOINCREMENT,
  ts        TEXT DEFAULT (datetime('now')),
  router_id INTEGER,
  ap_id     INTEGER,
  type      TEXT,
  mac       TEXT,
  message   TEXT
);

CREATE TABLE IF NOT EXISTS packages (
  id          INTEGER PRIMARY KEY AUTOINCREMENT,
  name        TEXT NOT NULL,
  price       REAL DEFAULT 0,
  duration    TEXT DEFAULT '1 Day',
  speed       TEXT DEFAULT '',
  devices     INTEGER DEFAULT 1,
  status      TEXT DEFAULT 'active',
  popular     INTEGER DEFAULT 0,
  description TEXT DEFAULT ''
);

CREATE TABLE IF NOT EXISTS orders (
  id         INTEGER PRIMARY KEY AUTOINCREMENT,
  mac        TEXT,
  package_id INTEGER,
  username   TEXT,
  price      REAL DEFAULT 0,
  status     TEXT DEFAULT 'active',
  created_at TEXT DEFAULT (datetime('now')),
  expires_at TEXT
);

CREATE TABLE IF NOT EXISTS web_sessions (
  token    TEXT PRIMARY KEY,
  username TEXT NOT NULL,
  expires  INTEGER NOT NULL,
  created  TEXT DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS settings (
  key   TEXT PRIMARY KEY,
  value TEXT
);

CREATE INDEX IF NOT EXISTS idx_devices_router ON devices(router_id);
CREATE INDEX IF NOT EXISTS idx_devices_ap ON devices(ap_id);
CREATE INDEX IF NOT EXISTS idx_sessions_mac ON sessions(mac);
CREATE INDEX IF NOT EXISTS idx_arp_router ON arp_entries(router_id);
CREATE INDEX IF NOT EXISTS idx_events_ts ON events(ts DESC);
CREATE INDEX IF NOT EXISTS idx_hotspot_router ON hotspot_users(router_id);
CREATE INDEX IF NOT EXISTS idx_aps_router ON aps(router_id);
CREATE INDEX IF NOT EXISTS idx_olts_router ON olts(router_id);
CREATE INDEX IF NOT EXISTS idx_onus_olt ON olt_onus(olt_id);
CREATE INDEX IF NOT EXISTS idx_onus_serial ON olt_onus(serial);
CREATE INDEX IF NOT EXISTS idx_macs_olt ON olt_macs(olt_id);
`;

db.exec(SCHEMA);

/** Rebuild aps table if it still has the old UNIQUE(router_id, name) constraint. */
(function rebuildApsIfNeeded() {
  const row = db.prepare("SELECT sql FROM sqlite_master WHERE type='table' AND name='aps'").get();
  if (!row || !row.sql || !row.sql.includes('UNIQUE(router_id, name)')) return;
  db.exec('BEGIN');
  db.exec(`CREATE TABLE aps_new (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    router_id INTEGER NOT NULL,
    name TEXT NOT NULL,
    interface TEXT DEFAULT '',
    location TEXT DEFAULT '',
    model TEXT DEFAULT '',
    vendor TEXT DEFAULT '',
    mac TEXT DEFAULT '',
    ip TEXT DEFAULT '',
    ssid TEXT DEFAULT '',
    auto INTEGER DEFAULT 1,
    enabled INTEGER DEFAULT 1,
    status TEXT DEFAULT 'unknown',
    dhcp_status TEXT DEFAULT '',
    clients INTEGER DEFAULT 0,
    last_seen TEXT,
    uptime TEXT DEFAULT '',
    bytes_in INTEGER DEFAULT 0,
    bytes_out INTEGER DEFAULT 0,
    connections INTEGER DEFAULT 0,
    monthly_fee REAL DEFAULT 0,
    hotspot_user TEXT DEFAULT '',
    notes TEXT DEFAULT '',
    created_at TEXT DEFAULT (datetime('now'))
  )`);
  db.exec(`INSERT INTO aps_new (id, router_id, name, interface, location, model, mac, ip, ssid, auto, enabled, status, clients, last_seen, notes, created_at)
           SELECT id, router_id, name, interface, location, model, mac, ip, ssid, auto, enabled, status, clients, last_seen, notes, created_at FROM aps`);
  db.exec('DROP TABLE aps');
  db.exec('ALTER TABLE aps_new RENAME TO aps');
  db.exec('COMMIT');
  db.exec('CREATE INDEX IF NOT EXISTS idx_aps_router ON aps(router_id)');
})();
function ensureColumn(table, column, definition) {
  const cols = db.prepare(`PRAGMA table_info(${table})`).all();
  if (!cols.some((c) => c.name === column)) {
    db.exec(`ALTER TABLE ${table} ADD COLUMN ${column} ${definition}`);
  }
}
ensureColumn('devices', 'device_version', "TEXT DEFAULT ''");
ensureColumn('devices', 'linked_ap_id', "INTEGER");
ensureColumn('devices', 'phone', "TEXT DEFAULT ''");
ensureColumn('devices', 'dhcp_client_id', "TEXT DEFAULT ''");
ensureColumn('devices', 'dhcp_server', "TEXT DEFAULT ''");
ensureColumn('devices', 'dhcp_routes', "TEXT DEFAULT ''");
ensureColumn('devices', 'dhcp_active_address', "TEXT DEFAULT ''");
ensureColumn('devices', 'dhcp_active_mac', "TEXT DEFAULT ''");
ensureColumn('devices', 'dhcp_active_hostname', "TEXT DEFAULT ''");
ensureColumn('devices', 'dhcp_active_class_id', "TEXT DEFAULT ''");
ensureColumn('devices', 'dhcp_bridge', "TEXT DEFAULT ''");
ensureColumn('devices', 'dhcp_expires_after', "TEXT DEFAULT ''");
ensureColumn('devices', 'dhcp_status', "TEXT DEFAULT ''");
ensureColumn('arp_entries', 'vrf', "TEXT DEFAULT ''");
ensureColumn('arp_entries', 'hostname', "TEXT DEFAULT ''");
ensureColumn('arp_entries', 'status', "TEXT DEFAULT ''");
ensureColumn('arp_entries', 'complete', 'INTEGER DEFAULT 0');
ensureColumn('aps', 'vendor', "TEXT DEFAULT ''");
ensureColumn('aps', 'dhcp_status', "TEXT DEFAULT ''");
ensureColumn('aps', 'uptime', "TEXT DEFAULT ''");
ensureColumn('aps', 'bytes_in', "INTEGER DEFAULT 0");
ensureColumn('aps', 'bytes_out', "INTEGER DEFAULT 0");
ensureColumn('aps', 'connections', "INTEGER DEFAULT 0");
ensureColumn('aps', 'monthly_fee', 'REAL DEFAULT 0');
ensureColumn('aps', 'hotspot_user', "TEXT DEFAULT ''");
ensureColumn('aps', 'mgmt_user', "TEXT DEFAULT 'admin'");
ensureColumn('aps', 'mgmt_password', "TEXT DEFAULT ''");
ensureColumn('aps', 'mgmt_port', 'INTEGER DEFAULT 8728');
ensureColumn('aps', 'mgmt_ssl', 'INTEGER DEFAULT 0');
ensureColumn('aps', 'last_reboot', "TEXT DEFAULT ''");
ensureColumn('aps', 'olt_id', 'INTEGER');
ensureColumn('aps', 'pon_port', "TEXT DEFAULT ''");
ensureColumn('aps', 'onu_serial', "TEXT DEFAULT ''");
ensureColumn('aps', 'onu_index', "TEXT DEFAULT ''");
ensureColumn('routers', 'interfaces_json', "TEXT DEFAULT ''");

function clean(value) {
  if (value === undefined) return null;
  if (typeof value === 'boolean') return value ? 1 : 0;
  return value;
}

function cleanParams(params) {
  return params.map(clean);
}

const api = {
  raw: db,
  get(sql, ...params) {
    return db.prepare(sql).get(...cleanParams(params));
  },
  all(sql, ...params) {
    return db.prepare(sql).all(...cleanParams(params));
  },
  run(sql, ...params) {
    return db.prepare(sql).run(...cleanParams(params));
  },
  exec(sql) {
    return db.exec(sql);
  },
  transaction(fn) {
    db.exec('BEGIN');
    try {
      const out = fn();
      db.exec('COMMIT');
      return out;
    } catch (err) {
      db.exec('ROLLBACK');
      throw err;
    }
  },
  getSetting(key, fallback = null) {
    const row = api.get('SELECT value FROM settings WHERE key = ?', key);
    if (!row) return fallback;
    try {
      return JSON.parse(row.value);
    } catch {
      return row.value;
    }
  },
  setSetting(key, value) {
    api.run(
      'INSERT INTO settings (key, value) VALUES (?, ?) ON CONFLICT(key) DO UPDATE SET value = excluded.value',
      key,
      JSON.stringify(value)
    );
    return value;
  },
  now() {
    return new Date().toISOString().replace('T', ' ').slice(0, 19);
  }
};

module.exports = { db: api, DB_PATH, DATA_DIR };
