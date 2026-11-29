'use strict';
/**
 * Sync engine: pulls a read-only snapshot from every enabled MikroTik and
 * persists routers, access points, DHCP leases, wireless clients and hotspot
 * logins. Runs on a per-router interval (default 5 minutes).
 */

const { db } = require('./db');
const { RouterOSConnection, snapshot, testConnection } = require('./routeros');
const { demoSnapshot } = require('./demo');
const { classify } = require('./classify');

const inFlight = new Set();
const listeners = new Set();

function ts() {
  return new Date().toISOString().replace('T', ' ').slice(0, 19);
}

function onSync(fn) {
  listeners.add(fn);
  return () => listeners.delete(fn);
}

function emit(event) {
  for (const fn of listeners) {
    try {
      fn(event);
    } catch {
      /* ignore listener errors */
    }
  }
}

function addEvent(routerId, apId, type, mac, message) {
  db.run('INSERT INTO events (ts, router_id, ap_id, type, mac, message) VALUES (?, ?, ?, ?, ?, ?)', ts(), routerId, apId, type, mac, message);
  emit({ type: 'event', routerId, apId, eventType: type, mac, message });
}

function apName(iface, routerName) {
  return iface || `${routerName} AP`;
}

function upsertAp(router, iface, info) {
  const existing = db.get('SELECT * FROM aps WHERE router_id = ? AND name = ?', router.id, apName(iface, router.name));
  if (existing) {
    db.run(
      'UPDATE aps SET interface = ?, status = ?, mac = COALESCE(NULLIF(?, \'\'), mac), last_seen = ?, enabled = 1 WHERE id = ?',
      iface,
      info.status,
      info.mac || '',
      ts(),
      existing.id
    );
    return existing.id;
  }
  const res = db.run(
    'INSERT INTO aps (router_id, name, interface, location, model, mac, auto, enabled, status, last_seen) VALUES (?, ?, ?, ?, ?, ?, 1, 1, ?, ?)',
    router.id,
    apName(iface, router.name),
    iface,
    router.location || '',
    info.model || '',
    info.mac || '',
    info.status,
    ts()
  );
  return Number(res.lastInsertRowid);
}

/**
 * Persist a snapshot coming either from a real router or the demo generator.
 */
function applySnapshot(router, snap) {
  const now = ts();
  db.run(
    `UPDATE routers SET status = 'online', last_sync = ?, last_seen = ?, last_error = NULL,
       identity = ?, sys_version = ?, board = ?, uptime = ?, cpu_load = ?, free_mem = ?, total_mem = ?
     WHERE id = ?`,
    now,
    now,
    snap.identity || '',
    snap.version || '',
    snap.board || '',
    snap.uptime || '',
    Number(snap.cpuLoad) || 0,
    Number(snap.freeMem) || 0,
    Number(snap.totalMem) || 0,
    router.id
  );

  // ---- Access points (auto discovered from hotspot ports / wifi interfaces) ----
  const hotspotIfaces = new Set((snap.hotspotServers || []).map((s) => s.interface).filter(Boolean));
  const apMap = new Map();
  for (const i of snap.interfaces || []) {
    const interesting = hotspotIfaces.has(i.name) || /hotspot|wlan|wifi|_ap$|ap-/i.test(i.name);
    if (!interesting) continue;
    const status = i.disabled ? 'disabled' : i.running ? 'online' : 'offline';
    const id = upsertAp(router, i.name, { status, mac: i.mac, model: i.comment || '' });
    apMap.set(i.name, id);
  }
  // manually added APs keep working too
  for (const ap of db.all('SELECT * FROM aps WHERE router_id = ? AND auto = 0', router.id)) {
    if (ap.interface) apMap.set(ap.interface, ap.id);
  }

  // ---- Lease + presence indexes ----
  const arpByMac = new Map((snap.arp || []).map((a) => [a.mac, a]));
  const hostByMac = new Map((snap.hosts || []).map((h) => [h.mac, h]));
  const wifiByMac = new Map((snap.wifi || []).map((w) => [w.mac, w]));

  const seenMacs = new Set();
  let onlineCount = 0;
  const perAp = new Map();

  for (const lease of snap.leases || []) {
    const mac = lease.mac;
    if (!mac) continue;
    seenMacs.add(mac);

    const arp = arpByMac.get(mac);
    const host = hostByMac.get(mac);
    const wifi = wifiByMac.get(mac);
    const iface = (arp && arp.interface) || (host && host.interface) || (wifi && wifi.interface) || '';
    const apId = apMap.get(iface) || null;
    const isOnline = Boolean(arp || host || wifi);
    if (isOnline) {
      onlineCount += 1;
      if (apId) perAp.set(apId, (perAp.get(apId) || 0) + 1);
    }

    const hostname = lease.hostname || (host && host.hostname) || '';
    const deviceVersion = lease.version || '';
    const info = classify(hostname, mac, deviceVersion);

    const prev = db.get('SELECT * FROM devices WHERE mac = ?', mac);
    const mergedHostname = hostname || (prev && prev.hostname) || '';
    const mergedVersion = deviceVersion || (prev && prev.device_version) || '';
    const mergedInfo = hostname || deviceVersion ? info : prev ? { device_type: prev.device_type, os: prev.os, vendor: prev.vendor } : info;
    const resolvedApId = apId || (prev && prev.ap_id) || null;

    if (!prev) {
      db.run(
        `INSERT INTO devices (mac, hostname, device_version, vendor, device_type, os, ip, router_id, ap_id, online, lease_type, comment, first_seen, last_seen, sessions, bytes_in, bytes_out)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, 0, 0)`,
        mac,
        mergedHostname,
        mergedVersion,
        mergedInfo.vendor || 'Unknown vendor',
        mergedInfo.device_type || 'Unknown device',
        mergedInfo.os || '',
        lease.address,
        router.id,
        resolvedApId,
        isOnline ? 1 : 0,
        lease.dynamic ? 'dynamic' : 'static',
        lease.comment || '',
        now,
        now
      );
      addEvent(router.id, resolvedApId, 'device-new', mac, `New device ${mergedHostname || mac} (${lease.address})`);
    } else {
      db.run(
        `UPDATE devices SET hostname = ?, device_version = ?, vendor = ?, device_type = ?, os = ?, ip = ?, router_id = ?, ap_id = ?, online = ?, lease_type = ?, comment = ?, last_seen = ?
         WHERE mac = ?`,
        mergedHostname,
        mergedVersion,
        mergedInfo.vendor || prev.vendor,
        mergedInfo.device_type || prev.device_type,
        mergedInfo.os || prev.os,
        lease.address,
        router.id,
        resolvedApId,
        isOnline ? 1 : 0,
        lease.dynamic ? 'dynamic' : 'static',
        lease.comment || prev.comment,
        now,
        mac
      );
      if (!prev.online && isOnline) {
        addEvent(router.id, resolvedApId, 'device-online', mac, `${mergedHostname || mac} connected on ${iface || 'unknown port'}`);
      } else if (prev.online && !isOnline) {
        addEvent(router.id, resolvedApId, 'device-offline', mac, `${mergedHostname || mac} left ${iface || 'network'}`);
      }
    }

    // ---- Session tracking ----
    const open = db.get('SELECT * FROM sessions WHERE mac = ? AND ended_at IS NULL ORDER BY id DESC LIMIT 1', mac);
    const bytesIn = (host && host.bytesIn) || 0;
    const bytesOut = (host && host.bytesOut) || 0;
    if (!open) {
      db.run(
        'INSERT INTO sessions (mac, router_id, ap_id, ip, started_at, last_seen, ended_at, bytes_in, bytes_out, source) VALUES (?, ?, ?, ?, ?, ?, NULL, ?, ?, ?)',
        mac,
        router.id,
        resolvedApId,
        lease.address,
        now,
        now,
        bytesIn,
        bytesOut,
        isOnline ? 'live' : 'lease'
      );
      db.run('UPDATE devices SET sessions = sessions + 1 WHERE mac = ?', mac);
    } else if (open.ap_id !== resolvedApId || open.router_id !== router.id) {
      db.run('UPDATE sessions SET ended_at = ?, last_seen = ? WHERE id = ?', now, now, open.id);
      db.run(
        'INSERT INTO sessions (mac, router_id, ap_id, ip, started_at, last_seen, ended_at, bytes_in, bytes_out, source) VALUES (?, ?, ?, ?, ?, ?, NULL, ?, ?, ?)',
        mac,
        router.id,
        resolvedApId,
        lease.address,
        now,
        now,
        bytesIn,
        bytesOut,
        'roam'
      );
      db.run('UPDATE devices SET sessions = sessions + 1 WHERE mac = ?', mac);
    } else {
      db.run('UPDATE sessions SET last_seen = ?, ip = ?, bytes_in = MAX(bytes_in, ?), bytes_out = MAX(bytes_out, ?) WHERE id = ?', now, lease.address, bytesIn, bytesOut, open.id);
    }
  }

  // Devices of this router that vanished from every table
  for (const dev of db.all('SELECT * FROM devices WHERE router_id = ? AND online = 1', router.id)) {
    if (!seenMacs.has(dev.mac)) {
      db.run('UPDATE devices SET online = 0 WHERE mac = ?', dev.mac);
      db.run('UPDATE sessions SET ended_at = ?, last_seen = ? WHERE mac = ? AND ended_at IS NULL', now, now, dev.mac);
      addEvent(router.id, dev.ap_id, 'device-offline', dev.mac, `${dev.hostname || dev.mac} disconnected`);
    }
  }

  // ---- Hotspot logins ----
  const before = db.all('SELECT username, mac FROM hotspot_users WHERE router_id = ?', router.id);
  const beforeKeys = new Set(before.map((u) => `${u.username}|${u.mac}`));
  db.run('DELETE FROM hotspot_users WHERE router_id = ?', router.id);
  const afterKeys = new Set();
  for (const u of snap.activeUsers || []) {
    let apId = apMap.get(u.interface) || null;
    if (!apId && u.mac) {
      const dev = db.get('SELECT ap_id FROM devices WHERE mac = ? AND router_id = ?', u.mac, router.id);
      if (dev && dev.ap_id) apId = dev.ap_id;
    }
    if (!apId && apMap.size === 1) {
      apId = [...apMap.values()][0];
    }
    db.run(
      `INSERT INTO hotspot_users (router_id, ap_id, username, mac, address, uptime, bytes_in, bytes_out, login_by, started_at, updated_at)
       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)`,
      router.id,
      apId,
      u.user,
      u.mac,
      u.address,
      u.uptime,
      u.bytesIn,
      u.bytesOut,
      u.loginBy,
      now,
      now
    );
    const key = `${u.user}|${u.mac}`;
    afterKeys.add(key);
    if (!beforeKeys.has(key)) addEvent(router.id, apId, 'login', u.mac, `${u.user} logged in from ${u.address}`);
  }
  for (const key of beforeKeys) {
    if (!afterKeys.has(key)) {
      const [username, mac] = key.split('|');
      addEvent(router.id, null, 'logout', mac, `${username} session ended`);
    }
  }

  // ---- AP client counters / status ----
  for (const ap of db.all('SELECT * FROM aps WHERE router_id = ?', router.id)) {
    const clients = perAp.get(ap.id) || 0;
    const prevStatus = ap.status;
    let status = ap.status;
    const ifaceInfo = (snap.interfaces || []).find((i) => i.name === ap.interface);
    if (ifaceInfo) status = ifaceInfo.disabled ? 'disabled' : ifaceInfo.running ? 'online' : 'offline';
    db.run('UPDATE aps SET clients = ?, status = ?, last_seen = ? WHERE id = ?', clients, status, now, ap.id);
    if (prevStatus !== status && (status === 'offline' || prevStatus === 'offline')) {
      addEvent(router.id, ap.id, status === 'online' ? 'ap-online' : 'ap-offline', ap.mac || '', `${ap.name} is ${status}`);
    }
  }

  return {
    leases: (snap.leases || []).length,
    online: onlineCount,
    hotspotUsers: (snap.activeUsers || []).length,
    aps: apMap.size
  };
}

async function syncRouter(router) {
  if (inFlight.has(router.id)) return { skipped: true };
  inFlight.add(router.id);
  const started = Date.now();
  try {
    let snap;
    if (router.demo) {
      snap = demoSnapshot(router);
      await new Promise((r) => setTimeout(r, 40));
    } else {
      const conn = await RouterOSConnection.connect({
        host: router.host,
        port: router.api_port,
        username: router.username,
        password: router.password,
        ssl: Boolean(router.api_ssl),
        timeout: 12000
      });
      try {
        snap = await snapshot(conn);
      } finally {
        conn.close();
      }
    }
    const summary = applySnapshot(router, snap);
    emit({ type: 'sync', routerId: router.id, ok: true, summary, ms: Date.now() - started });
    return { ok: true, ...summary, ms: Date.now() - started };
  } catch (err) {
    const message = err && err.message ? err.message : String(err);
    const wasOnline = router.status === 'online';
    db.run("UPDATE routers SET status = 'offline', last_error = ?, last_sync = ? WHERE id = ?", message, ts(), router.id);
    if (wasOnline || router.status !== 'offline') {
      addEvent(router.id, null, 'router-offline', '', `${router.name} unreachable: ${message}`);
    }
    db.run("UPDATE aps SET status = 'offline' WHERE router_id = ? AND auto = 1", router.id);
    emit({ type: 'sync', routerId: router.id, ok: false, error: message });
    return { ok: false, error: message };
  } finally {
    inFlight.delete(router.id);
  }
}

function dueRouters(now = Date.now()) {
  const rows = db.all('SELECT * FROM routers WHERE enabled = 1');
  return rows.filter((r) => {
    if (inFlight.has(r.id)) return false;
    if (!r.last_sync) return true;
    const last = Date.parse(r.last_sync.replace(' ', 'T') + 'Z');
    if (Number.isNaN(last)) return true;
    const interval = Math.max(1, Number(r.sync_interval) || 5) * 60 * 1000;
    return now - last >= interval;
  });
}

let timer = null;

function startScheduler() {
  if (timer) return;
  const tick = async () => {
    const due = dueRouters();
    for (const router of due) {
      syncRouter(router).catch(() => {});
    }
  };
  timer = setInterval(tick, 10000);
  setTimeout(tick, 800);
  emit({ type: 'scheduler', started: true });
}

function stopScheduler() {
  if (timer) clearInterval(timer);
  timer = null;
}

async function syncAll() {
  const routers = db.all('SELECT * FROM routers WHERE enabled = 1');
  return Promise.all(routers.map((r) => syncRouter(r)));
}

module.exports = { syncRouter, syncAll, applySnapshot, startScheduler, stopScheduler, onSync, testConnection, ts };
