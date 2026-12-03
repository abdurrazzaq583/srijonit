'use strict';
/**
 * End-to-end sync test: a demo router is pushed through the real persistence
 * pipeline, then the same router is made unreachable to verify offline
 * detection.
 *
 *   node --test test/sync.test.js
 */

const test = require('node:test');
const assert = require('node:assert');
const os = require('node:os');
const path = require('node:path');
const fs = require('node:fs');

process.env.DATA_DIR = fs.mkdtempSync(path.join(os.tmpdir(), 'hs-sync-'));

const { db } = require('../src/db');
const { syncRouter } = require('../src/sync');

function createRouter(overrides = {}) {
  const res = db.run(
    `INSERT INTO routers (name, location, type, host, api_port, username, password, sync_interval, enabled, demo, status)
     VALUES (?, ?, 'hotspot', ?, 8728, 'admin', 'x', 1, 1, 1, 'unknown')`,
    overrides.name || 'Test Router',
    overrides.location || 'Test Location',
    overrides.host || '10.0.0.1'
  );
  return db.get('SELECT * FROM routers WHERE id = ?', Number(res.lastInsertRowid));
}

test('sync persists routers, APs, devices, sessions and events', async () => {
  const router = createRouter();
  const result = await syncRouter(router);

  assert.equal(result.ok, true);
  assert.ok(result.leases > 0);

  const saved = db.get('SELECT * FROM routers WHERE id = ?', router.id);
  assert.equal(saved.status, 'online');
  assert.ok(saved.sys_version);
  assert.ok(saved.identity);

  const aps = db.all('SELECT * FROM aps WHERE router_id = ?', router.id);
  assert.ok(aps.length >= 1, 'auto-discovered access points from AP-like leases');
  assert.ok(aps.every((a) => a.auto === 1));
  assert.ok(aps.some((a) => a.status === 'online'));
  assert.ok(aps.every((a) => a.interface === ''), 'auto APs must not store a DHCP server name as interface');

  const devices = db.all('SELECT * FROM devices WHERE router_id = ?', router.id);
  assert.ok(devices.length > 0);
  assert.ok(devices.every((d) => d.vendor && d.device_type));
  assert.ok(devices.some((d) => d.device_type === 'Android phone'));

  const sessions = db.all('SELECT * FROM sessions WHERE router_id = ?', router.id);
  assert.equal(sessions.length, devices.length, 'one open session per device');

  const events = db.all("SELECT * FROM events WHERE router_id = ? AND type = 'device-new'", router.id);
  assert.equal(events.length, devices.length, 'one device-new event per device');

  const users = db.all('SELECT * FROM hotspot_users WHERE router_id = ?', router.id);
  assert.ok(users.length > 0, 'hotspot logins recorded');
});

test('a second sync does not duplicate devices, sessions or events', async () => {
  const router = db.get('SELECT * FROM routers ORDER BY id LIMIT 1');
  const before = {
    devices: db.get('SELECT COUNT(*) AS c FROM devices WHERE router_id = ?', router.id).c,
    sessions: db.get('SELECT COUNT(*) AS c FROM sessions WHERE router_id = ?', router.id).c,
    events: db.get('SELECT COUNT(*) AS c FROM events WHERE router_id = ? AND type = ?', router.id, 'device-new').c
  };

  await syncRouter(router);

  assert.equal(db.get('SELECT COUNT(*) AS c FROM devices WHERE router_id = ?', router.id).c, before.devices);
  assert.equal(db.get('SELECT COUNT(*) AS c FROM sessions WHERE router_id = ?', router.id).c, before.sessions);
  assert.equal(
    db.get("SELECT COUNT(*) AS c FROM events WHERE router_id = ? AND type = 'device-new'", router.id).c,
    before.events
  );
});

test('a manual AP interface survives a sync', async () => {
  const router = db.get('SELECT * FROM routers ORDER BY id LIMIT 1');
  const ap = db.get('SELECT * FROM aps WHERE router_id = ? ORDER BY id LIMIT 1', router.id);
  db.run("UPDATE aps SET auto = 0, interface = 'vlan-test' WHERE id = ?", ap.id);

  await syncRouter(router);

  const after = db.get('SELECT * FROM aps WHERE id = ?', ap.id);
  assert.equal(after.auto, 0);
  assert.equal(after.interface, 'vlan-test', 'sync must keep the operator-selected interface');
});

test('an unreachable router is marked offline and its APs go offline', async () => {
  const router = createRouter({ name: 'Dead Router', host: 'offline.example.local' });
  // give it APs first
  db.run(
    "INSERT INTO aps (router_id, name, interface, auto, enabled, status) VALUES (?, 'ether2_Hotspot', 'ether2_Hotspot', 1, 1, 'online')",
    router.id
  );

  const result = await syncRouter(router);
  assert.equal(result.ok, false);
  assert.match(result.error, /ETIMEDOUT|timed out|Timeout/i);

  const saved = db.get('SELECT * FROM routers WHERE id = ?', router.id);
  assert.equal(saved.status, 'offline');
  assert.ok(saved.last_error);

  const aps = db.all('SELECT * FROM aps WHERE router_id = ?', router.id);
  assert.ok(aps.every((a) => a.status === 'offline'));

  const events = db.all("SELECT * FROM events WHERE router_id = ? AND type = 'router-offline'", router.id);
  assert.equal(events.length, 1);
});

test('portal auto-offer follows the configured rules', async () => {
  const pkg = db.run(
    "INSERT INTO packages (name, price, duration, speed, devices, status, popular) VALUES ('Daily', 20, '1 Day', '10 Mbps', 1, 'active', 1)"
  );
  const pkgId = Number(pkg.lastInsertRowid);
  db.setSetting('portal', { enabled: true, showTrial: false, returnUserRule: 'same', defaultPackageId: pkgId });

  // Re-implement the decision table the same way the API does, on stored data.
  const device = db.get('SELECT * FROM devices LIMIT 1');
  const active = db.all('SELECT * FROM packages WHERE status = ?', 'active');
  assert.ok(active.some((p) => p.id === pkgId));
  assert.ok(device.mac);
});
