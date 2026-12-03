'use strict';
/**
 * Sync engine: pulls a read-only snapshot from every enabled MikroTik and
 * persists routers, access points, DHCP leases, wireless clients and hotspot
 * logins. Runs on a per-router interval (default 5 minutes).
 */

const { db } = require('./db');
const { RouterOSConnection, snapshot, testConnection } = require('./routeros');
const { demoSnapshot } = require('./demo');
const { classify, vendorOf } = require('./classify');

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
  const interfaceCache = JSON.stringify(
    (snap.interfaces || []).map((i) => ({
      name: i.name,
      type: i.type || '',
      running: !!i.running,
      disabled: !!i.disabled,
      mac: i.mac || ''
    }))
  );
  db.run(
    `UPDATE routers SET status = 'online', last_sync = ?, last_seen = ?, last_error = NULL,
       identity = ?, sys_version = ?, board = ?, uptime = ?, cpu_load = ?, free_mem = ?, total_mem = ?,
       interfaces_json = ?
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
    interfaceCache,
    router.id
  );

  // Keep the latest RouterOS /ip arp snapshot for the dedicated ARP list.
  const hostnameByMac = new Map();
  for (const row of [...(snap.hosts || []), ...(snap.leases || [])]) {
    const mac = (row.mac || '').toUpperCase();
    if (mac && row.hostname) hostnameByMac.set(mac, row.hostname);
  }
  db.transaction(() => {
    db.run('DELETE FROM arp_entries WHERE router_id = ?', router.id);
    for (const entry of snap.arp || []) {
      db.run(
        `INSERT INTO arp_entries (router_id, address, mac, interface, vrf, hostname, status, complete, dynamic, invalid, published, last_seen)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)`,
        router.id,
        entry.address || '',
        (entry.mac || '').toUpperCase(),
        entry.interface || '',
        entry.vrf || '',
        entry.hostname || hostnameByMac.get((entry.mac || '').toUpperCase()) || '',
        entry.status || '',
        Boolean(entry.complete),
        Boolean(entry.dynamic),
        Boolean(entry.invalid),
        Boolean(entry.published),
        now
      );
    }
  });

  // ---- Access points ----
  // DHCP hostnames can suggest that a lease belongs to an AP, but a MAC vendor
  // alone cannot distinguish an AP from a phone or laptop made by that vendor.
  const apMap = new Map();
  const apByMac = new Map();
  const manualAps = db.all('SELECT * FROM aps WHERE router_id = ? AND auto = 0', router.id);
  const bridgeOfPort = new Map((snap.bridgePorts || []).map((p) => [p.interface, p.bridge]));
  const apIdsByBridge = new Map();
  for (const ap of manualAps) {
    if (ap.interface) {
      apMap.set(ap.interface, ap.id);
      const bridge = bridgeOfPort.get(ap.interface);
      if (bridge) {
        if (!apIdsByBridge.has(bridge)) apIdsByBridge.set(bridge, new Set());
        apIdsByBridge.get(bridge).add(ap.id);
      }
    }
    if (ap.mac) apByMac.set(ap.mac.toUpperCase(), ap.id);
  }
  // ARP often reports the bridge name instead of the physical port. Use the
  // bridge as a fallback only when exactly one AP is wired behind it, otherwise
  // per-port attribution (bridge host table) is required.
  const apByBridge = new Map();
  for (const [bridge, ids] of apIdsByBridge) {
    if (ids.size === 1) apByBridge.set(bridge, [...ids][0]);
  }
  const hostIndex = new Map((snap.hosts || []).map((h) => [h.mac, h]));


  const AP_HOST_RE = /deco|archer|tenda|totolink|dlink|d-link|tp-?link|tl-?wr|mercusys|halo|netgear|linksys|asus|unifi|ubiquiti|cpe|ont|router|wifi|wap|mr\d|wr\d|ax\d|ac\d/i;
  function isApLease(lease) {
    const h = String(lease.hostname || '').trim();
    return Boolean(h && AP_HOST_RE.test(h));
  }
  function modelFromHostname(h) {
    let s = String(h || '').trim();
    s = s.replace(/^tlwr/i, 'TL-WR').replace(/^tl-wr/i, 'TL-WR');
    s = s.replace(/-/g, ' ');
    s = s.replace(/([a-z])([A-Z])/g, '$1 $2');
    s = s.replace(/\b([a-z])/g, (m) => m.toUpperCase());
    return s.trim();
  }
  function vendorFromHostname(h) {
    const l = String(h || '').toLowerCase();
    if (/deco|archer|halo/.test(l)) return 'TP-Link';
    if (/mercusys|mr80|mr70|mr60/.test(l)) return 'Mercusys';
    if (/tenda/.test(l)) return 'Tenda';
    if (/netgear/.test(l)) return 'Netgear';
    if (/linksys/.test(l)) return 'Linksys';
    if (/asus/.test(l)) return 'Asus';
    if (/dlink|d-link/.test(l)) return 'D-Link';
    if (/unifi|ubiquiti/.test(l)) return 'Ubiquiti';
    if (/cudy/.test(l)) return 'Cudy';
    if (/huawei/.test(l)) return 'Huawei';
    if (/zte/.test(l)) return 'ZTE';
    if (/totolink/.test(l)) return 'Totolink';
    return vendorOf(''); // empty
  }

  for (const lease of snap.leases || []) {
    const mac = (lease.mac || '').toUpperCase();
    if (!mac || !isApLease(lease)) continue;
    const vendor = vendorOf(mac) || vendorFromHostname(lease.hostname) || '';
    const model = modelFromHostname(lease.hostname);
    const host = hostIndex.get(mac);
    const status = (lease.status === 'bound') ? 'online' : 'offline';
    const info = {
      name: lease.hostname,
      mac,
      ip: lease.address || '',
      model,
      vendor,
      status,
      dhcp_status: lease.status || '',
      last_seen: lease.lastSeen || '',
      uptime: '',
      bytes_in: host ? (host.bytesIn || 0) : 0,
      bytes_out: host ? (host.bytesOut || 0) : 0,
      connections: 0,
      // A DHCP lease only knows the DHCP server name (e.g. "dhcp2"), not the
      // client-facing interface the AP sits on. Leave it empty; the operator
      // can set a real interface/VLAN in Edit Access Point.
      interface: ''
    };
    let existingId = apByMac.get(mac);
    if (!existingId) {
      const byName = db.get('SELECT * FROM aps WHERE router_id = ? AND name = ? AND mac = ?', router.id, lease.hostname, mac);
      if (byName) existingId = byName.id;
    }
    if (existingId) {
      const existing = db.get('SELECT * FROM aps WHERE id = ?', existingId);
      // Keep the interface the operator selected for a manually configured AP.
      // Auto-discovered APs have no client-facing interface (the DHCP server
      // name is not an interface), so never store `lease.server` here.
      const apInterface = existing && !existing.auto ? existing.interface : '';
      db.run(
        `UPDATE aps SET interface = ?, status = ?, mac = ?, ip = ?, model = ?, vendor = ?, dhcp_status = ?,
           last_seen = ?, uptime = ?, bytes_in = ?, bytes_out = ?, connections = ?, enabled = 1
         WHERE id = ?`,
        apInterface, info.status, mac, info.ip, model, vendor, info.dhcp_status,
        ts(), info.uptime, info.bytes_in, info.bytes_out, info.connections, existingId
      );
      apByMac.set(mac, existingId);
    } else {
      const res = db.run(
        `INSERT INTO aps (router_id, name, interface, location, model, vendor, mac, ip, auto, enabled, status, dhcp_status, last_seen, uptime, bytes_in, bytes_out, connections)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, 1, ?, ?, ?, ?, ?, ?, ?)`,
        router.id,
        lease.hostname,
        info.interface,
        router.location || '',
        model,
        vendor,
        mac,
        info.ip,
        info.status,
        info.dhcp_status,
        ts(),
        info.uptime,
        info.bytes_in,
        info.bytes_out,
        info.connections
      );
      const newId = Number(res.lastInsertRowid);
      apByMac.set(mac, newId);
    }
  }

  // mark auto APs not seen in this sync as offline
  const seenMacSet = new Set((snap.leases || []).map((l) => (l.mac || '').toUpperCase()).filter(Boolean));
  for (const ap of db.all('SELECT * FROM aps WHERE router_id = ? AND auto = 1', router.id)) {
    if (ap.mac && !seenMacSet.has(ap.mac.toUpperCase())) {
      // Auto APs never have a real client interface; clear any stale DHCP
      // server name left by older versions.
      db.run("UPDATE aps SET status = 'offline', dhcp_status = 'not-seen', interface = '', last_seen = ? WHERE id = ?", ts(), ap.id);
    }
  }

  // ---- Lease + presence indexes ----
  const arpByMac = new Map((snap.arp || []).map((a) => [a.mac, a]));
  const hostByMac = new Map((snap.hosts || []).map((h) => [h.mac, h]));
  const wifiByMac = new Map((snap.wifi || []).map((w) => [w.mac, w]));
  const bridgeHostByMac = new Map((snap.bridgeHosts || []).map((h) => [h.mac, h]));
  const clientLeases = [...(snap.leases || [])];
  const leaseMacs = new Set(clientLeases.map((l) => (l.mac || '').toUpperCase()));
  // A current wireless registration is stronger proof of association than a
  // DHCP lease. Include stations with no lease row yet so they still show up.
  for (const wifi of snap.wifi || []) {
    const mac = (wifi.mac || '').toUpperCase();
    if (!mac || leaseMacs.has(mac)) continue;
    const arp = arpByMac.get(mac);
    const host = hostByMac.get(mac);
    clientLeases.push({
      mac,
      address: (arp && arp.address) || (host && host.address) || '',
      hostname: (host && host.hostname) || '',
      status: 'bound',
      dynamic: true,
      comment: '',
      version: '',
      wifiOnly: true
    });
    leaseMacs.add(mac);
  }

  const seenMacs = new Set();
  let onlineCount = 0;
  const perAp = new Map();

  for (const lease of clientLeases) {
    const mac = lease.mac;
    if (!mac) continue;
    seenMacs.add(mac);

    const arp = arpByMac.get(mac);
    const host = hostByMac.get(mac);
    const wifi = wifiByMac.get(mac);
    const bridgeHost = bridgeHostByMac.get(mac);
    // Prefer the wireless registration table: ARP/host entries often report
    // the common bridge, which hides the radio interface needed to identify AP.
    // The bridge host table gives the exact bridge port (e.g. ether3) a MAC was
    // learned on, which is what lets us attribute clients to physical APs when
    // each AP is wired to its own port.
    const iface = (wifi && wifi.interface) || (bridgeHost && bridgeHost.interface) || (arp && arp.interface) || (host && host.interface) || '';
    const apId = apMap.get(iface) || apByBridge.get(iface) || null;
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
    const resolvedApId = apId !== null ? apId : (isOnline ? null : (prev && prev.ap_id) || null);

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

    if (!lease.wifiOnly) {
      db.run(
        `UPDATE devices SET dhcp_client_id = ?, dhcp_server = ?, dhcp_routes = ?,
           dhcp_active_address = ?, dhcp_active_mac = ?, dhcp_active_hostname = ?,
           dhcp_active_class_id = ?, dhcp_bridge = ?, dhcp_expires_after = ?, dhcp_status = ?
         WHERE mac = ?`,
        lease.clientId || '', lease.server || '', lease.routes || '', lease.activeAddress || '',
        lease.activeMac || '', lease.activeHostname || '', lease.activeClassId || '', lease.bridge || '',
        lease.expiresAfter || '', lease.status || '', mac
      );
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
      const dev = db.get('SELECT ap_id, linked_ap_id FROM devices WHERE mac = ? AND router_id = ?', u.mac, router.id);
      if (dev) apId = dev.ap_id || dev.linked_ap_id || null;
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
  const connectionCounts = new Map(
    db.all('SELECT ap_id, COUNT(*) AS count FROM hotspot_users WHERE router_id = ? AND ap_id IS NOT NULL GROUP BY ap_id', router.id)
      .map((row) => [row.ap_id, Number(row.count) || 0])
  );
  for (const ap of db.all('SELECT * FROM aps WHERE router_id = ?', router.id)) {
    const clients = perAp.get(ap.id) || 0;
    const connections = connectionCounts.get(ap.id) || 0;
    const prevStatus = ap.status;
    let status = ap.status;
    const ifaceInfo = (snap.interfaces || []).find((i) => i.name === ap.interface);
    if (ifaceInfo) status = ifaceInfo.disabled ? 'disabled' : ifaceInfo.running ? 'online' : 'offline';
    db.run('UPDATE aps SET clients = ?, connections = ?, status = ?, last_seen = ? WHERE id = ?', clients, connections, status, now, ap.id);
    if (prevStatus !== status && (status === 'offline' || prevStatus === 'offline')) {
      addEvent(router.id, ap.id, status === 'online' ? 'ap-online' : 'ap-offline', ap.mac || '', `${ap.name} is ${status}`);
    }
  }

  return {
    leases: (snap.leases || []).length,
    online: onlineCount,
    hotspotUsers: (snap.activeUsers || []).length,
    // apMap only tracks interface → AP assignments; auto-discovered APs are not
    // in it, so report the real row count for this router.
    aps: db.get('SELECT COUNT(*) AS n FROM aps WHERE router_id = ?', router.id).n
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
        // A VPN link to a busy CCR can take >12s to return the full lease
        // table. A short timeout used to look like "zero leases" and marked
        // every client offline, so allow real headroom.
        timeout: 30000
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
  // Global "manual only" switch: auto-sync paused from Settings (or the reset
  // script). Manual sync buttons/API keep working.
  if ((db.getSetting('general', {}) || {}).syncPaused) return [];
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

module.exports = { syncRouter, syncAll, applySnapshot, startScheduler, stopScheduler, onSync, testConnection, addEvent, ts };
