'use strict';
/**
 * HTTP server: JSON API + static SPA + live event stream.
 * Zero external dependencies (node:http only).
 */

const http = require('node:http');
const fs = require('node:fs');
const path = require('node:path');
const crypto = require('node:crypto');
const { URL } = require('node:url');

const { db, DB_PATH } = require('./db');
const { seed, hashPassword } = require('./seed');
const { syncRouter, syncAll, startScheduler, onSync, addEvent } = require('./sync');
const { RouterOSConnection, snapshot, testConnection, rebootDevice } = require('./routeros');
const { testOlt, syncOlt, startOltScheduler } = require('./olt');
const { apRouterOsSupport } = require('./classify');
const { demoSnapshot } = require('./demo');

const PORT = Number(process.env.PORT) || 3000;
const HOST = process.env.HOST || '0.0.0.0';
const PUBLIC_DIR = path.join(__dirname, '..', 'public');
const AUTH_DISABLED = process.env.AUTH_DISABLED === '1';
// Skip the login screen for direct localhost requests only (the tunnel and any
// reverse proxy still require a real session). Handy for the single-file build.
const LOCAL_NO_AUTH = process.env.LOCAL_NO_AUTH === '1';

seed();

// ---------------------------------------------------------------- utilities

const MIME = {
  '.html': 'text/html; charset=utf-8',
  '.js': 'text/javascript; charset=utf-8',
  '.css': 'text/css; charset=utf-8',
  '.json': 'application/json; charset=utf-8',
  '.svg': 'image/svg+xml',
  '.png': 'image/png',
  '.jpg': 'image/jpeg',
  '.ico': 'image/x-icon',
  '.woff2': 'font/woff2'
};

function send(res, status, body, headers = {}) {
  const data = typeof body === 'string' || Buffer.isBuffer(body) ? body : JSON.stringify(body);
  res.writeHead(status, {
    'Content-Type': 'application/json; charset=utf-8',
    'Cache-Control': 'no-store',
    ...headers
  });
  res.end(data);
}

function readJson(req) {
  return new Promise((resolve, reject) => {
    let raw = '';
    req.on('data', (chunk) => {
      raw += chunk;
      if (raw.length > 1_000_000) {
        reject(new Error('Payload too large'));
        req.destroy();
      }
    });
    req.on('end', () => {
      if (!raw) return resolve({});
      try {
        resolve(JSON.parse(raw));
      } catch {
        reject(new Error('Invalid JSON body'));
      }
    });
    req.on('error', reject);
  });
}

function parseCookies(req) {
  const header = req.headers.cookie || '';
  const out = {};
  for (const part of header.split(';')) {
    const idx = part.indexOf('=');
    if (idx < 0) continue;
    out[part.slice(0, idx).trim()] = decodeURIComponent(part.slice(idx + 1).trim());
  }
  return out;
}

// ------------------------------------------------------------------- auth

const SESSION_TTL = 7 * 24 * 60 * 60 * 1000;
const loginAttempts = new Map();

// Sessions survive restarts: only the hash of the cookie token is stored.
function hashToken(token) {
  return crypto.createHash('sha256').update(token).digest('hex');
}

function createSession(username) {
  const token = crypto.randomBytes(32).toString('hex');
  db.run('INSERT INTO web_sessions (token, username, expires) VALUES (?, ?, ?)', hashToken(token), username, Date.now() + SESSION_TTL);
  return token;
}

function readSession(token) {
  if (!token) return null;
  const row = db.get('SELECT * FROM web_sessions WHERE token = ?', hashToken(token));
  if (!row) return null;
  if (row.expires < Date.now()) {
    db.run('DELETE FROM web_sessions WHERE token = ?', row.token);
    return null;
  }
  return row.username;
}

function destroySession(token) {
  if (token) db.run('DELETE FROM web_sessions WHERE token = ?', hashToken(token));
}

db.run('DELETE FROM web_sessions WHERE expires < ?', Date.now());

function verifyPassword(username, password) {
  const auth = db.getSetting('auth');
  if (!auth) return false;
  if (username !== auth.username) return false;
  const candidate = crypto.scryptSync(password, auth.salt, 64);
  const expected = Buffer.from(auth.hash, 'hex');
  if (candidate.length !== expected.length) return false;
  return crypto.timingSafeEqual(candidate, expected);
}

function bearerToken(req) {
  const header = req.headers.authorization || '';
  const match = /^Bearer\s+(.+)$/i.exec(header.trim());
  return match ? match[1].trim() : null;
}

/**
 * True only when the request reached this process directly, from this machine
 * or the same private LAN. Requests arriving through the Cloudflare Tunnel or
 * a reverse proxy carry forwarding headers, so they are never trusted here.
 */
function isTrustedNetworkRequest(req) {
  let addr = req.socket.remoteAddress || '';
  if (addr.startsWith('::ffff:')) addr = addr.slice(7);
  const loopback = addr === '127.0.0.1' || addr === '::1';
  const privateLan = /^10\./.test(addr) ||
    /^192\.168\./.test(addr) ||
    /^172\.(1[6-9]|2\d|3[01])\./.test(addr);
  if (!loopback && !privateLan) return false;
  const h = req.headers;
  if (h['cf-connecting-ip'] || h['cf-ray'] || h['x-forwarded-for'] || h['x-real-ip'] || h.forwarded) {
    return false;
  }
  return true;
}

function currentUser(req) {
  if (AUTH_DISABLED) return 'admin';
  if (LOCAL_NO_AUTH && isTrustedNetworkRequest(req)) return 'admin';
  let token = parseCookies(req).hs_session || bearerToken(req);
  if (!token) {
    // EventSource cannot send an Authorization header, so the live stream (and
    // the single-file build on another origin) may pass ?token=.
    try {
      token = new URL(req.url, 'http://localhost').searchParams.get('token');
    } catch {
      token = null;
    }
  }
  if (!token) return null;
  return readSession(token);
}

// ------------------------------------------------------------------ helpers

function maskRouter(row) {
  if (!row) return row;
  const { password, radius_secret, ...rest } = row;
  return {
    ...rest,
    has_password: Boolean(password),
    has_radius_secret: Boolean(radius_secret)
  };
}

/** Never send an AP's management password to the browser. */
function maskAp(row) {
  if (!row) return row;
  const { mgmt_password, ...rest } = row;
  return {
    ...rest,
    mgmt_password_set: Boolean(mgmt_password),
    mgmt_password: ''
  };
}

/** AP row plus the reboot capability flags the UI uses. */
function apJson(row) {
  if (!row) return row;
  return { ...maskAp(row), ...apRouterOsSupport(row) };
}

/** Never send an OLT management password to the browser. */
function maskOlt(row) {
  if (!row) return row;
  const { password, ...rest } = row;
  return {
    ...rest,
    password_set: Boolean(password),
    password: ''
  };
}

/**
 * One interface/VLAN can only identify one manual AP. Auto-discovered rows are
 * ignored: their old `dhcp2`-style values are not client interfaces.
 */
function apInterfaceClash(routerId, iface, excludeId = 0) {
  if (!iface) return null;
  return db.get(
    'SELECT id, name FROM aps WHERE router_id = ? AND auto = 0 AND interface = ? AND id <> ?',
    routerId,
    iface,
    excludeId
  );
}

function parseDurationToMs(text) {
  const m = String(text || '').match(/(\d+)\s*(hour|day|week|month|minute)/i);
  if (!m) return 24 * 60 * 60 * 1000;
  const n = Number(m[1]);
  const unit = m[2].toLowerCase();
  const hour = 3600 * 1000;
  if (unit === 'minute') return n * 60 * 1000;
  if (unit === 'hour') return n * hour;
  if (unit === 'day') return n * 24 * hour;
  if (unit === 'week') return n * 7 * 24 * hour;
  return n * 30 * 24 * hour;
}

function parseTs(value) {
  if (!value) return null;
  return Date.parse(String(value).replace(' ', 'T') + (String(value).includes('Z') ? '' : 'Z'));
}

function computeOffer(macRaw) {
  const mac = String(macRaw || '').toUpperCase();
  const portal = db.getSetting('portal', {});
  const packages = db.all("SELECT * FROM packages WHERE status = 'active' ORDER BY price ASC");
  const device = mac ? db.get('SELECT * FROM devices WHERE mac = ?', mac) : null;
  const orders = mac
    ? db.all('SELECT o.*, p.name AS package_name FROM orders o LEFT JOIN packages p ON p.id = o.package_id WHERE o.mac = ? ORDER BY o.id DESC', mac)
    : [];
  const now = Date.now();
  const activeOrder = orders.find((o) => !o.expires_at || parseTs(o.expires_at) > now);
  const findPkg = (id) => packages.find((p) => p.id === id);

  let offer = null;
  let reason = '';

  if (activeOrder) {
    offer = findPkg(activeOrder.package_id) || null;
    reason = 'active-subscription';
  }
  if (!offer && orders.length && portal.returnUserRule !== 'default') {
    offer = findPkg(orders[0].package_id) || null;
    reason = 'returning-customer';
  }
  if (!offer && !orders.length && portal.showTrial) {
    offer = packages.find((p) => Number(p.price) === 0) || null;
    reason = 'new-device-trial';
  }
  if (!offer && portal.defaultPackageId) {
    offer = findPkg(portal.defaultPackageId);
    reason = 'portal-default';
  }
  if (!offer) {
    offer = packages.find((p) => p.popular) || packages[0] || null;
    reason = packages.length ? 'most-popular' : 'no-packages';
  }

  return {
    mac: mac || null,
    device,
    activeOrder: activeOrder || null,
    reason,
    offer,
    packages,
    portal
  };
}

// ------------------------------------------------------------------- routes

async function handleRequest(req, res) {
  const url = new URL(req.url, `http://${req.headers.host || 'localhost'}`);
  const pathname = decodeURIComponent(url.pathname);
  const method = req.method || 'GET';

  // ---- CORS (lets the single-file build run from disk or another origin) ----
  const origin = req.headers.origin;
  if (origin) {
    res.setHeader('Access-Control-Allow-Origin', origin);
    res.setHeader('Vary', 'Origin');
    res.setHeader('Access-Control-Allow-Credentials', 'true');
  } else {
    res.setHeader('Access-Control-Allow-Origin', '*');
  }
  res.setHeader('Access-Control-Allow-Methods', 'GET, POST, PUT, PATCH, DELETE, OPTIONS');
  res.setHeader('Access-Control-Allow-Headers', 'Content-Type, Authorization');
  res.setHeader('Access-Control-Max-Age', '600');
  if (method === 'OPTIONS') {
    res.writeHead(204);
    return res.end();
  }

  // ---- static files ----
  if (method === 'GET' && (pathname === '/' || pathname === '/login' || pathname === '/standalone.html' || pathname.startsWith('/assets/'))) {
    const isLoginPage = pathname === '/login';
    const isStandalone = pathname === '/standalone.html';
    if (!isLoginPage && !isStandalone && !AUTH_DISABLED && !currentUser(req)) {
      res.writeHead(302, { Location: '/login' });
      return res.end();
    }
    const file = pathname === '/' || pathname === '/login'
      ? 'index.html'
      : isStandalone
        ? 'standalone.html'
        : pathname.replace('/assets/', '');
    return serveStatic(res, file);
  }
  if (method === 'GET' && /\.(css|js|svg|png|ico|woff2|html)$/.test(pathname)) {
    return serveStatic(res, pathname.slice(1));
  }

  // ---- public auth endpoints ----
  if (pathname === '/api/login' && method === 'POST') {
    try {
      const body = await readJson(req);
      const clientIp = req.headers['cf-connecting-ip'] || req.socket.remoteAddress || 'unknown';
      const key = `${clientIp}|${body.username}`;
      const attempt = loginAttempts.get(key) || { count: 0, until: 0 };
      if (attempt.count >= 8 && Date.now() < attempt.until) {
        return send(res, 429, { error: 'Too many attempts. Try again in a few minutes.' });
      }
      if (!verifyPassword(body.username, body.password || '')) {
        attempt.count += 1;
        attempt.until = Date.now() + 5 * 60 * 1000;
        loginAttempts.set(key, attempt);
        return send(res, 401, { error: 'Invalid username or password' });
      }
      loginAttempts.delete(key);
      const token = createSession(body.username);
      return send(res, 200, { ok: true, user: body.username, token }, {
        'Set-Cookie': `hs_session=${token}; HttpOnly; Path=/; Max-Age=${SESSION_TTL / 1000}; SameSite=Lax`
      });
    } catch (err) {
      return send(res, 400, { error: err.message });
    }
  }

  if (pathname === '/api/logout' && method === 'POST') {
    const token = parseCookies(req).hs_session || bearerToken(req);
    destroySession(token);
    return send(res, 200, { ok: true }, { 'Set-Cookie': 'hs_session=; HttpOnly; Path=/; Max-Age=0' });
  }

  // ---- everything below requires a session ----
  const user = currentUser(req);
  if (!user) return send(res, 401, { error: 'Not authenticated' });

  try {
    // ---------- session / meta ----------
    if (pathname === '/api/me') return send(res, 200, { user, authDisabled: AUTH_DISABLED });

    if (pathname === '/api/system' && method === 'GET') {
      return send(res, 200, {
        version: '1.0.0',
        node: process.version,
        db: DB_PATH,
        uptime: process.uptime(),
        routers: db.get('SELECT COUNT(*) AS c FROM routers').c,
        olts: db.get('SELECT COUNT(*) AS c FROM olts').c,
        demoRouters: db.get('SELECT COUNT(*) AS c FROM routers WHERE demo = 1').c,
        memory: process.memoryUsage().rss
      });
    }

    // ---------- overview ----------
    if (pathname === '/api/overview' && method === 'GET') {
      const routers = db.all('SELECT * FROM routers ORDER BY id');
      const aps = db.all('SELECT * FROM aps');
      const deviceCounts = db.get('SELECT COUNT(*) AS total, SUM(online) AS online FROM devices');
      const activeUsers = db.get('SELECT COUNT(*) AS c FROM hotspot_users').c;
      const olts = db.all('SELECT * FROM olts');
      const events = db.all('SELECT e.*, r.name AS router_name, a.name AS ap_name FROM events e LEFT JOIN routers r ON r.id = e.router_id LEFT JOIN aps a ON a.id = e.ap_id ORDER BY e.id DESC LIMIT 12');
      const topAps = db.all(
        `SELECT a.*, r.name AS router_name FROM aps a JOIN routers r ON r.id = a.router_id
         WHERE a.status = 'online' ORDER BY a.clients DESC LIMIT 6`
      );
      const routerStats = routers.map((r) => ({
        ...maskRouter(r),
        ap_total: db.get('SELECT COUNT(*) AS c FROM aps WHERE router_id = ?', r.id).c,
        ap_online: db.get("SELECT COUNT(*) AS c FROM aps WHERE router_id = ? AND status = 'online'", r.id).c,
        clients_online: db.get('SELECT COUNT(*) AS c FROM devices WHERE router_id = ? AND online = 1', r.id).c,
        clients_total: db.get('SELECT COUNT(*) AS c FROM devices WHERE router_id = ?', r.id).c,
        hotspot_users: db.get('SELECT COUNT(*) AS c FROM hotspot_users WHERE router_id = ?', r.id).c
      }));

      return send(res, 200, {
        totals: {
          routers: routers.length,
          routers_online: routers.filter((r) => r.status === 'online').length,
          routers_offline: routers.filter((r) => r.status === 'offline').length,
          aps: aps.length,
          aps_online: aps.filter((a) => a.status === 'online').length,
          aps_offline: aps.filter((a) => a.status === 'offline').length,
          devices: deviceCounts.total || 0,
          devices_online: deviceCounts.online || 0,
          hotspot_users: activeUsers,
          olts: olts.length,
          olts_online: olts.filter((o) => o.status === 'online').length
        },
        routers: routerStats,
        topAps: topAps.map(apJson),
        events,
        serverTime: new Date().toISOString()
      });
    }

    // ---------- routers ----------
    if (pathname === '/api/routers' && method === 'GET') {
      const rows = db.all('SELECT * FROM routers ORDER BY id');
      return send(res, 200, rows.map((r) => ({
        ...maskRouter(r),
        aps: db.get('SELECT COUNT(*) AS c FROM aps WHERE router_id = ?', r.id).c,
        aps_online: db.get("SELECT COUNT(*) AS c FROM aps WHERE router_id = ? AND status = 'online'", r.id).c,
        clients: db.get('SELECT COUNT(*) AS c FROM devices WHERE router_id = ? AND online = 1', r.id).c
      })));
    }

    if (pathname === '/api/routers' && method === 'POST') {
      const body = await readJson(req);
      if (!body.name || !body.host) return send(res, 400, { error: 'Router name and IP/host are required' });
      const res2 = db.run(
        `INSERT INTO routers (name, location, type, host, api_port, api_ssl, username, password,
           radius_secret, radius_server, radius_auth_port, radius_acct_port, coa_port, sync_interval, enabled, demo, status)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, 0, 'unknown')`,
        body.name,
        body.location || '',
        body.type || 'both',
        body.host,
        Number(body.api_port) || 8728,
        body.api_ssl ? 1 : 0,
        body.username || 'admin',
        body.password || '',
        body.radius_secret || '',
        body.radius_server || '',
        Number(body.radius_auth_port) || 2812,
        Number(body.radius_acct_port) || 2813,
        Number(body.coa_port) || 4799,
        Number(body.sync_interval) || 5
      );
      const id = Number(res2.lastInsertRowid);
      const created = db.get('SELECT * FROM routers WHERE id = ?', id);
      if (body.sync_now !== false) {
        syncRouter(created).catch(() => {});
      }
      return send(res, 201, maskRouter(created));
    }

    const ifaceMatch = pathname.match(/^\/api\/routers\/(\d+)\/interfaces$/);
    if (ifaceMatch && method === 'GET') {
      const id = Number(ifaceMatch[1]);
      const router = db.get('SELECT * FROM routers WHERE id = ?', id);
      if (!router) return send(res, 404, { error: 'Router not found' });
      let cached = [];
      try {
        cached = JSON.parse(router.interfaces_json || '[]');
      } catch {
        cached = [];
      }
      // Serve the interface list cached by the last sync instantly so the AP
      // form opens fast. Pass ?live=1 to force a fresh read from the router.
      if (cached.length && url.searchParams.get('live') !== '1') {
        return send(res, 200, { router_id: id, interfaces: cached, cached: true, last_sync: router.last_sync });
      }
      try {
        let list;
        if (router.demo) {
          const snap = demoSnapshot(router);
          list = (snap.interfaces || []).map((i) => ({ name: i.name, type: i.type, running: !!i.running, disabled: !!i.disabled, mac: i.mac || '' }));
        } else {
          const conn = await RouterOSConnection.connect({
            host: router.host, port: router.api_port, username: router.username,
            password: router.password, ssl: !!router.api_ssl, timeout: 8000
          });
          try {
            const snap = await snapshot(conn);
            list = (snap.interfaces || []).map((i) => ({ name: i.name, type: i.type, running: !!i.running, disabled: !!i.disabled, mac: i.mac || '' }));
          } finally {
            conn.close();
          }
        }
        if (list.length) db.run('UPDATE routers SET interfaces_json = ? WHERE id = ?', JSON.stringify(list), id);
        return send(res, 200, { router_id: id, interfaces: list });
      } catch (err) {
        return send(res, 200, { router_id: id, interfaces: cached, error: err.message, cached: cached.length > 0 });
      }
    }

    const routerMatch = pathname.match(/^\/api\/routers\/(\d+)$/);
    if (routerMatch && method === 'GET') {
      const row = db.get('SELECT * FROM routers WHERE id = ?', Number(routerMatch[1]));
      if (!row) return send(res, 404, { error: 'Router not found' });
      const aps = db.all('SELECT * FROM aps WHERE router_id = ? ORDER BY name', row.id);
      return send(res, 200, {
        ...maskRouter(row),
        aps,
        clients: db.get('SELECT COUNT(*) AS c FROM devices WHERE router_id = ?', row.id).c,
        clients_online: db.get('SELECT COUNT(*) AS c FROM devices WHERE router_id = ? AND online = 1', row.id).c
      });
    }

    if (routerMatch && method === 'PUT') {
      const id = Number(routerMatch[1]);
      const row = db.get('SELECT * FROM routers WHERE id = ?', id);
      if (!row) return send(res, 404, { error: 'Router not found' });
      const body = await readJson(req);
      db.run(
        `UPDATE routers SET name = ?, location = ?, type = ?, host = ?, api_port = ?, api_ssl = ?,
           username = ?, password = ?, radius_secret = ?, radius_server = ?,
           radius_auth_port = ?, radius_acct_port = ?, coa_port = ?, sync_interval = ?, enabled = ?
         WHERE id = ?`,
        body.name ?? row.name,
        body.location ?? row.location,
        body.type ?? row.type,
        body.host ?? row.host,
        Number(body.api_port) || row.api_port,
        body.api_ssl === undefined ? row.api_ssl : body.api_ssl ? 1 : 0,
        body.username ?? row.username,
        body.password ? body.password : row.password,
        body.radius_secret ? body.radius_secret : row.radius_secret,
        body.radius_server ?? row.radius_server,
        Number(body.radius_auth_port) || row.radius_auth_port,
        Number(body.radius_acct_port) || row.radius_acct_port,
        Number(body.coa_port) || row.coa_port,
        Number(body.sync_interval) || row.sync_interval,
        body.enabled === undefined ? row.enabled : body.enabled ? 1 : 0,
        id
      );
      return send(res, 200, maskRouter(db.get('SELECT * FROM routers WHERE id = ?', id)));
    }

    if (routerMatch && method === 'DELETE') {
      const id = Number(routerMatch[1]);
      db.run('DELETE FROM routers WHERE id = ?', id);
      db.run('DELETE FROM aps WHERE router_id = ?', id);
      db.run('DELETE FROM hotspot_users WHERE router_id = ?', id);
      db.run('UPDATE devices SET online = 0 WHERE router_id = ?', id);
      return send(res, 200, { ok: true });
    }

    // Test an unsaved router configuration (no side effects).
    if (pathname === '/api/routers/test' && method === 'POST') {
      const body = await readJson(req);
      if (!body.host) return send(res, 400, { ok: false, error: 'IP/host is required' });
      if (/^offline\./i.test(body.host)) {
        return send(res, 200, { ok: false, error: 'connect ETIMEDOUT ' + body.host });
      }
      try {
        return send(res, 200, await testConnection(body));
      } catch (err) {
        return send(res, 200, { ok: false, error: err.message });
      }
    }

    const routerAction = pathname.match(/^\/api\/routers\/(\d+)\/(test|sync)$/);    if (routerAction) {
      const id = Number(routerAction[1]);
      const row = db.get('SELECT * FROM routers WHERE id = ?', id);
      if (!row) return send(res, 404, { error: 'Router not found' });
      if (routerAction[2] === 'test') {
        if (row.demo) {
          return send(res, 200, { ok: true, demo: true, identity: row.identity || row.name, version: '7.15.3 (demo)', latency: 12 });
        }
        try {
          const result = await testConnection(row);
          return send(res, 200, result);
        } catch (err) {
          return send(res, 200, { ok: false, error: err.message });
        }
      }
      const result = await syncRouter(row);
      return send(res, 200, result);
    }

    // ---------- OLTs (GPON/EPON) ----------
    if (pathname === '/api/olts' && method === 'GET') {
      const rows = db.all('SELECT * FROM olts ORDER BY name');
      return send(res, 200, rows.map((o) => ({
        ...maskOlt(o),
        router_name: (db.get('SELECT name FROM routers WHERE id = ?', o.router_id) || {}).name || '',
        onus: db.get('SELECT COUNT(*) AS c FROM olt_onus WHERE olt_id = ?', o.id).c,
        onus_online: db.get("SELECT COUNT(*) AS c FROM olt_onus WHERE olt_id = ? AND status = 'online'", o.id).c,
        aps_linked: db.get('SELECT COUNT(DISTINCT ap_id) AS c FROM olt_onus WHERE olt_id = ? AND ap_id IS NOT NULL', o.id).c,
        macs: db.get('SELECT COUNT(*) AS c FROM olt_macs WHERE olt_id = ?', o.id).c
      })));
    }

    if (pathname === '/api/olts' && method === 'POST') {
      const body = await readJson(req);
      if (!body.name || !body.host) return send(res, 400, { error: 'OLT name and management IP are required' });
      const protocol = String(body.protocol || 'telnet').toLowerCase();
      try {
        const r = db.run(
          `INSERT INTO olts (name, brand, model, router_id, location, host, protocol, port, username, password,
             community, snmp_port, uplink_interface, vlan, onu_command, mac_command, sync_interval, enabled, notes)
           VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)`,
          body.name,
          body.brand || '',
          body.model || '',
          body.router_id ? Number(body.router_id) : null,
          body.location || '',
          String(body.host).trim(),
          protocol,
          Number(body.port) || (protocol === 'snmp' ? 161 : protocol === 'ssh' ? 22 : protocol === 'http' ? 80 : 23),
          body.username || '',
          body.password || '',
          body.community || 'public',
          Number(body.snmp_port) || 161,
          body.uplink_interface || '',
          body.vlan || '',
          body.onu_command || '',
          body.mac_command || '',
          Number(body.sync_interval) || 30,
          body.enabled === false ? 0 : 1,
          body.notes || ''
        );
        return send(res, 201, maskOlt(db.get('SELECT * FROM olts WHERE id = ?', Number(r.lastInsertRowid))));
      } catch (err) {
        return send(res, 400, { error: err.message });
      }
    }

    // Test an unsaved OLT configuration (no side effects).
    if (pathname === '/api/olts/test' && method === 'POST') {
      const body = await readJson(req).catch(() => ({}));
      if (!body.host) return send(res, 400, { ok: false, error: 'OLT management IP is required' });
      try {
        return send(res, 200, await testOlt(body));
      } catch (err) {
        const protocol = String(body.protocol || 'telnet').toLowerCase();
        const port = Number(body.port) || (protocol === 'snmp' ? Number(body.snmp_port) || 161 : 23);
        return send(res, 400, {
          ok: false,
          error: `OLT test failed at ${body.host}:${port}: ${err.message}`
        });
      }
    }

    const oltMatch = pathname.match(/^\/api\/olts\/(\d+)$/);
    if (oltMatch && method === 'PUT') {
      const id = Number(oltMatch[1]);
      const row = db.get('SELECT * FROM olts WHERE id = ?', id);
      if (!row) return send(res, 404, { error: 'OLT not found' });
      const body = await readJson(req);
      const protocol = String(body.protocol ?? row.protocol ?? 'telnet').toLowerCase();
      const password = body.clear_password ? '' : body.password ? body.password : row.password;
      db.run(
        `UPDATE olts SET name = ?, brand = ?, model = ?, router_id = ?, location = ?, host = ?, protocol = ?,
           port = ?, username = ?, password = ?, community = ?, snmp_port = ?, uplink_interface = ?, vlan = ?,
           onu_command = ?, mac_command = ?, sync_interval = ?, enabled = ?, notes = ?
         WHERE id = ?`,
        body.name ?? row.name,
        body.brand ?? row.brand,
        body.model ?? row.model,
        body.router_id === undefined ? row.router_id : body.router_id ? Number(body.router_id) : null,
        body.location ?? row.location,
        body.host ?? row.host,
        protocol,
        body.port === undefined ? row.port : Number(body.port) || row.port,
        body.username ?? row.username,
        password,
        body.community ?? row.community,
        body.snmp_port === undefined ? row.snmp_port : Number(body.snmp_port) || 161,
        body.uplink_interface ?? row.uplink_interface,
        body.vlan ?? row.vlan,
        body.onu_command ?? row.onu_command,
        body.mac_command ?? row.mac_command,
        body.sync_interval === undefined ? row.sync_interval : Number(body.sync_interval) || 30,
        body.enabled === undefined ? row.enabled : body.enabled ? 1 : 0,
        body.notes ?? row.notes,
        id
      );
      return send(res, 200, maskOlt(db.get('SELECT * FROM olts WHERE id = ?', id)));
    }

    if (oltMatch && method === 'DELETE') {
      const id = Number(oltMatch[1]);
      db.run('DELETE FROM olt_onus WHERE olt_id = ?', id);
      db.run('DELETE FROM olt_macs WHERE olt_id = ?', id);
      db.run("UPDATE aps SET olt_id = NULL, pon_port = '', onu_serial = '', onu_index = '' WHERE olt_id = ?", id);
      db.run('DELETE FROM olts WHERE id = ?', id);
      return send(res, 200, { ok: true });
    }

    const oltAction = pathname.match(/^\/api\/olts\/(\d+)\/(test|sync)$/);
    if (oltAction && method === 'POST') {
      const id = Number(oltAction[1]);
      const row = db.get('SELECT * FROM olts WHERE id = ?', id);
      if (!row) return send(res, 404, { error: 'OLT not found' });
      if (oltAction[2] === 'test') {
        const body = await readJson(req).catch(() => ({}));
        const cfg = {
          ...row,
          ...body,
          password: body.password ? body.password : row.password,
          host: String(body.host || row.host).trim(),
          protocol: String(body.protocol || row.protocol || 'telnet').toLowerCase()
        };
        try {
          return send(res, 200, await testOlt(cfg));
        } catch (err) {
          const port = Number(cfg.port) || (cfg.protocol === 'snmp' ? Number(cfg.snmp_port) || 161 : 23);
          return send(res, 400, { ok: false, error: `OLT test failed at ${cfg.host}:${port}: ${err.message}` });
        }
      }
      const result = await syncOlt(id);
      return send(res, 200, result);
    }

    const onuListMatch = pathname.match(/^\/api\/olts\/(\d+)\/onus$/);
    if (onuListMatch && method === 'GET') {
      const oltId = Number(onuListMatch[1]);
      const olt = db.get('SELECT * FROM olts WHERE id = ?', oltId);
      if (!olt) return send(res, 404, { error: 'OLT not found' });
      const q = (url.searchParams.get('q') || '').toLowerCase();
      let rows = db.all(
        `SELECT o.*, a.name AS ap_name, a.ip AS ap_ip, a.clients AS ap_clients
         FROM olt_onus o LEFT JOIN aps a ON a.id = o.ap_id WHERE o.olt_id = ?
         ORDER BY o.pon_port, CAST(o.onu_index AS INTEGER), o.serial`,
        oltId
      );
      if (q) rows = rows.filter((r) => `${r.pon_port} ${r.onu_index} ${r.serial} ${r.mac} ${r.name} ${r.status} ${r.ap_name}`.toLowerCase().includes(q));
      return send(res, 200, { olt: maskOlt(olt), rows });
    }

    if (onuListMatch && method === 'POST') {
      const oltId = Number(onuListMatch[1]);
      const olt = db.get('SELECT * FROM olts WHERE id = ?', oltId);
      if (!olt) return send(res, 404, { error: 'OLT not found' });
      const body = await readJson(req);
      if (!body.pon_port && !body.serial) return send(res, 400, { error: 'PON port or ONU serial is required' });
      const apId = body.ap_id ? Number(body.ap_id) : null;
      const r = db.run(
        `INSERT INTO olt_onus (olt_id, pon_port, onu_index, serial, mac, name, model, status, rx_power, distance, vlan, ap_id, ip, last_seen)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)`,
        oltId,
        body.pon_port || '',
        body.onu_index || '',
        body.serial || '',
        body.mac || '',
        body.name || '',
        body.model || '',
        body.status || '',
        body.rx_power || '',
        body.distance || '',
        body.vlan || '',
        apId,
        body.ip || '',
        db.now()
      );
      const onu = db.get('SELECT * FROM olt_onus WHERE id = ?', Number(r.lastInsertRowid));
      if (apId) {
        db.run(
          'UPDATE aps SET olt_id = ?, pon_port = ?, onu_serial = ?, onu_index = ? WHERE id = ?',
          oltId, onu.pon_port || '', onu.serial || '', onu.onu_index || '', apId
        );
      }
      return send(res, 201, onu);
    }

    const onuMatch = pathname.match(/^\/api\/olts\/(\d+)\/onus\/(\d+)$/);
    if (onuMatch && method === 'PUT') {
      const oltId = Number(onuMatch[1]);
      const onuId = Number(onuMatch[2]);
      const onu = db.get('SELECT * FROM olt_onus WHERE id = ? AND olt_id = ?', onuId, oltId);
      if (!onu) return send(res, 404, { error: 'ONU not found' });
      const body = await readJson(req);
      const apId = body.ap_id === undefined ? onu.ap_id : body.ap_id ? Number(body.ap_id) : null;
      const nextApId = body.ap_id === undefined ? onu.ap_id : apId;
      db.run(
        `UPDATE olt_onus SET pon_port = ?, onu_index = ?, serial = ?, mac = ?, name = ?, model = ?, status = ?,
           rx_power = ?, distance = ?, vlan = ?, ap_id = ?, ip = ?
         WHERE id = ?`,
        body.pon_port ?? onu.pon_port,
        body.onu_index ?? onu.onu_index,
        body.serial ?? onu.serial,
        body.mac ?? onu.mac,
        body.name ?? onu.name,
        body.model ?? onu.model,
        body.status ?? onu.status,
        body.rx_power ?? onu.rx_power,
        body.distance ?? onu.distance,
        body.vlan ?? onu.vlan,
        nextApId,
        body.ip ?? onu.ip,
        onuId
      );
      if (body.ap_id !== undefined) {
        if (onu.ap_id && onu.ap_id !== nextApId) {
          db.run("UPDATE aps SET olt_id = NULL, pon_port = '', onu_serial = '', onu_index = '' WHERE id = ?", onu.ap_id);
        }
        if (nextApId) {
          db.run(
            'UPDATE aps SET olt_id = ?, pon_port = ?, onu_serial = ?, onu_index = ? WHERE id = ?',
            oltId, body.pon_port ?? onu.pon_port, body.serial ?? onu.serial, body.onu_index ?? onu.onu_index, nextApId
          );
        }
      }
      return send(res, 200, db.get('SELECT * FROM olt_onus WHERE id = ?', onuId));
    }

    if (onuMatch && method === 'DELETE') {
      const oltId = Number(onuMatch[1]);
      const onuId = Number(onuMatch[2]);
      const onu = db.get('SELECT * FROM olt_onus WHERE id = ? AND olt_id = ?', onuId, oltId);
      if (onu && onu.ap_id) {
        db.run("UPDATE aps SET olt_id = NULL, pon_port = '', onu_serial = '', onu_index = '' WHERE id = ?", onu.ap_id);
      }
      db.run('DELETE FROM olt_onus WHERE id = ? AND olt_id = ?', onuId, oltId);
      return send(res, 200, { ok: true });
    }

    const oltMacMatch = pathname.match(/^\/api\/olts\/(\d+)\/macs$/);
    if (oltMacMatch && method === 'GET') {
      const oltId = Number(oltMacMatch[1]);
      let rows = db.all('SELECT * FROM olt_macs WHERE olt_id = ? ORDER BY mac', oltId);
      const q = (url.searchParams.get('q') || '').toLowerCase();
      if (q) rows = rows.filter((r) => `${r.mac} ${r.interface} ${r.vlan}`.toLowerCase().includes(q));
      return send(res, 200, { rows });
    }

    // ---------- access points ----------
    if (pathname === '/api/aps' && method === 'GET') {
      const routerId = url.searchParams.get('router_id');
      const q = (url.searchParams.get('q') || '').toLowerCase();
      let rows = db.all(
        `SELECT a.*, r.name AS router_name, r.location AS router_location, r.status AS router_status,
                o.name AS olt_name, o.brand AS olt_brand,
                (SELECT COUNT(*) FROM devices d WHERE d.linked_ap_id = a.id) AS linked_clients,
                (SELECT COUNT(*) FROM devices d WHERE d.linked_ap_id = a.id AND d.online = 1
                 AND (d.ap_id IS NULL OR d.ap_id != a.id)) AS linked_online_clients
         FROM aps a JOIN routers r ON r.id = a.router_id
         LEFT JOIN olts o ON o.id = a.olt_id
         ORDER BY a.status = 'online' DESC, a.name`
      );
      if (routerId) rows = rows.filter((r) => String(r.router_id) === String(routerId));
      if (q) rows = rows.filter((r) => `${r.name} ${r.location} ${r.ip} ${r.mac} ${r.router_name} ${r.olt_name} ${r.pon_port} ${r.onu_serial}`.toLowerCase().includes(q));
      return send(res, 200, rows.map(apJson));
    }

    if (pathname === '/api/aps' && method === 'POST') {
      const body = await readJson(req);
      if (!body.router_id || !body.name) return send(res, 400, { error: 'Router and AP name are required' });
      try {
        const iface = String(body.interface || '').trim();
        const clash = apInterfaceClash(Number(body.router_id), iface);
        if (clash) {
          return send(res, 400, {
            error: `Interface "${iface}" is already used by ${clash.name}. One interface/VLAN can only belong to one AP; give this AP its own VLAN.`
          });
        }
        const r = db.run(
          `INSERT INTO aps (router_id, name, interface, location, model, mac, ip, ssid, monthly_fee,
                            mgmt_user, mgmt_password, mgmt_port, mgmt_ssl, auto, enabled, status, notes,
                            olt_id, pon_port, onu_serial, onu_index)
           VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, 1, 'unknown', ?, ?, ?, ?, ?)`,
          Number(body.router_id),
          body.name,
          iface,
          body.location || '',
          body.model || '',
          body.mac || '',
          body.ip || '',
          body.ssid || '',
          Math.max(0, Number(body.monthly_fee) || 0),
          body.mgmt_user || 'admin',
          body.mgmt_password || '',
          Number(body.mgmt_port) || 8728,
          body.mgmt_ssl ? 1 : 0,
          body.notes || '',
          body.olt_id ? Number(body.olt_id) : null,
          body.pon_port || '',
          body.onu_serial || '',
          body.onu_index || ''
        );
        return send(res, 201, apJson(db.get('SELECT * FROM aps WHERE id = ?', Number(r.lastInsertRowid))));
      } catch (err) {
        return send(res, 400, { error: err.message });
      }
    }

    const apMatch = pathname.match(/^\/api\/aps\/(\d+)$/);
    if (apMatch && method === 'PUT') {
      const id = Number(apMatch[1]);
      const row = db.get('SELECT * FROM aps WHERE id = ?', id);
      if (!row) return send(res, 404, { error: 'AP not found' });
      const body = await readJson(req);
      const nextPassword = body.clear_mgmt_password
        ? ''
        : body.mgmt_password
          ? body.mgmt_password
          : row.mgmt_password;
      const nextInterface = body.interface === undefined ? row.interface : String(body.interface).trim();
      if (nextInterface !== String(row.interface || '')) {
        const clash = apInterfaceClash(row.router_id, nextInterface, id);
        if (clash) {
          return send(res, 400, {
            error: `Interface "${nextInterface}" is already used by ${clash.name}. One interface/VLAN can only belong to one AP; give this AP its own VLAN.`
          });
        }
      }
      // Assigning an interface/VLAN means the operator wants a stable client
      // mapping, so stop auto-sync from clearing it: mark the AP as manual.
      const nextAuto =
        body.interface !== undefined && nextInterface !== String(row.interface || '') ? 0 : row.auto;
      db.run(
        `UPDATE aps SET name = ?, interface = ?, location = ?, model = ?, mac = ?, ip = ?, ssid = ?,
           notes = ?, enabled = ?, monthly_fee = ?, mgmt_user = ?, mgmt_password = ?, mgmt_port = ?, mgmt_ssl = ?,
           auto = ?, olt_id = ?, pon_port = ?, onu_serial = ?, onu_index = ?
         WHERE id = ?`,
        body.name ?? row.name,
        nextInterface,
        body.location ?? row.location,
        body.model ?? row.model,
        body.mac ?? row.mac,
        body.ip ?? row.ip,
        body.ssid ?? row.ssid,
        body.notes ?? row.notes,
        body.enabled === undefined ? row.enabled : body.enabled ? 1 : 0,
        body.monthly_fee === undefined ? row.monthly_fee : Math.max(0, Number(body.monthly_fee) || 0),
        body.mgmt_user ?? row.mgmt_user,
        nextPassword,
        body.mgmt_port === undefined ? row.mgmt_port : Number(body.mgmt_port) || 8728,
        body.mgmt_ssl === undefined ? row.mgmt_ssl : body.mgmt_ssl ? 1 : 0,
        nextAuto,
        body.olt_id === undefined ? row.olt_id : body.olt_id ? Number(body.olt_id) : null,
        body.pon_port === undefined ? row.pon_port : body.pon_port,
        body.onu_serial === undefined ? row.onu_serial : body.onu_serial,
        body.onu_index === undefined ? row.onu_index : body.onu_index,
        id
      );
      return send(res, 200, apJson(db.get('SELECT * FROM aps WHERE id = ?', id)));
    }

    // Reboot / connection-test an AP that itself runs MikroTik RouterOS.
    const apActionMatch = pathname.match(/^\/api\/aps\/(\d+)\/(reboot|test)$/);
    if (apActionMatch && method === 'POST') {
      const id = Number(apActionMatch[1]);
      const action = apActionMatch[2];
      const ap = db.get('SELECT * FROM aps WHERE id = ?', id);
      if (!ap) return send(res, 404, { error: 'AP not found' });
      if (!ap.ip) return send(res, 400, { error: 'Set the AP management IP first' });
      const body = await readJson(req).catch(() => ({}));
      const support = apRouterOsSupport(ap);
      // Known consumer APs (TP-Link/Deco/Halo/Mercusys...) cannot answer the
      // RouterOS API. Fail immediately with the real reason instead of waiting
      // for a 30s connect timeout. `force_routeros` is an explicit API escape.
      if (!support.reboot_supported && !body.force_routeros) {
        return send(res, 400, {
          error: `${ap.name}: ${support.reboot_reason}`,
          reboot_supported: false
        });
      }
      const cfg = {
        host: String(body.mgmt_host || ap.ip).trim(),
        api_port: Number(body.mgmt_port ?? ap.mgmt_port) || 8728,
        username: body.mgmt_user ?? (ap.mgmt_user || 'admin'),
        password: body.mgmt_password ? body.mgmt_password : ap.mgmt_password || '',
        api_ssl: body.mgmt_ssl ?? ap.mgmt_ssl
      };
      try {
        if (action === 'test') {
          const info = await testConnection(cfg);
          return send(res, 200, { ...info, host: cfg.host, port: cfg.api_port });
        }
        const result = await rebootDevice(cfg);
        db.run('UPDATE aps SET last_reboot = ? WHERE id = ?', db.now(), id);
        addEvent(ap.router_id, id, 'ap-reboot', '', `${ap.name} rebooted via MikroTik API (${cfg.host})`);
        return send(res, 200, { ...result, host: cfg.host, port: cfg.api_port });
      } catch (err) {
        // 502 is an HTTP gateway error and Cloudflare replaces its body with
        // its own "error code: 502" page, hiding the useful reason. This is an
        // application-level failure (wrong IP / credentials / not RouterOS),
        // so answer with 400 and keep the JSON message intact.
        const message = (err && err.message) || String(err);
        const actionLabel = action === 'test' ? 'AP management API test' : 'AP reboot';
        return send(res, 400, {
          error:
            `${actionLabel} failed at ${cfg.host}:${cfg.api_port}: ${message}. ` +
            'This works only on a MikroTik RouterOS device with /ip service api enabled and the correct login.'
        });
      }
    }

    if (apMatch && method === 'DELETE') {
      db.run('DELETE FROM aps WHERE id = ?', Number(apMatch[1]));
      return send(res, 200, { ok: true });
    }

    // ---------- MikroTik ARP list ----------
    if (pathname === '/api/arp' && method === 'GET') {
      const routerId = url.searchParams.get('router_id');
      const q = (url.searchParams.get('q') || '').toLowerCase().trim();
      let rows = db.all(
        `SELECT a.*, r.name AS router_name, r.status AS router_status, r.last_sync,
                COALESCE(NULLIF(a.hostname, ''),
                  (SELECT d.hostname FROM devices d WHERE d.router_id = a.router_id
                   AND (d.mac = a.mac OR d.ip = a.address) ORDER BY d.online DESC LIMIT 1), '') AS resolved_hostname,
                (SELECT GROUP_CONCAT(DISTINCT h.username) FROM hotspot_users h
                 WHERE h.router_id = a.router_id AND (h.mac = a.mac OR h.address = a.address)) AS hotspot_username
         FROM arp_entries a JOIN routers r ON r.id = a.router_id
         ORDER BY r.name, a.address`
      );
      if (routerId) rows = rows.filter((r) => String(r.router_id) === String(routerId));
      if (q) rows = rows.filter((r) => `${r.address} ${r.mac} ${r.interface} ${r.vrf} ${r.resolved_hostname} ${r.status} ${r.router_name} ${r.hotspot_username}`.toLowerCase().includes(q));
      rows.sort((a, b) => a.router_name.localeCompare(b.router_name) || a.address.localeCompare(b.address, undefined, { numeric: true }));
      return send(res, 200, rows);
    }

    // ---------- DHCP clients / devices ----------
    if (pathname === '/api/clients' && method === 'GET') {
      const routerId = url.searchParams.get('router_id');
      const apId = url.searchParams.get('ap_id');
      const type = url.searchParams.get('type') || 'all';
      const status = url.searchParams.get('status') || 'all';
      const q = (url.searchParams.get('q') || '').toLowerCase().trim();
      const onlineOnly = url.searchParams.get('online') === '1';
      const limit = Math.min(Number(url.searchParams.get('limit')) || 500, 2000);

      let rows = db.all(
        `SELECT d.*, r.name AS router_name, r.location AS router_location,
                a.name AS ap_name, a.interface AS ap_interface, a.location AS ap_location, la.name AS linked_ap_name,
                (SELECT GROUP_CONCAT(DISTINCT hu.username) FROM hotspot_users hu
                 WHERE hu.router_id = d.router_id AND (hu.mac = d.mac OR hu.address = d.ip)) AS hotspot_username
         FROM devices d
         LEFT JOIN routers r ON r.id = d.router_id
         LEFT JOIN aps a ON a.id = d.ap_id
          LEFT JOIN aps la ON la.id = d.linked_ap_id`
      );
      if (routerId) rows = rows.filter((r) => String(r.router_id) === routerId);
      if (apId) rows = rows.filter((r) => String(r.ap_id) === apId || String(r.linked_ap_id) === apId);
      if (type !== 'all') rows = rows.filter((r) => r.lease_type === type);
      if (onlineOnly) rows = rows.filter((r) => r.online === 1);
      if (q) {
        rows = rows.filter((r) =>
          `${r.ip} ${r.mac} ${r.hostname} ${r.comment} ${r.label} ${r.device_type} ${r.vendor} ${r.ap_name} ${r.router_name} ${r.hotspot_username} ${r.phone} ${r.dhcp_client_id} ${r.dhcp_server}`
            .toLowerCase()
            .includes(q)
        );
      }
      rows.sort((a, b) => b.online - a.online || a.ip.localeCompare(b.ip, undefined, { numeric: true }));
      return send(res, 200, { total: rows.length, rows: rows.slice(0, limit) });
    }

    const clientMatch = pathname.match(/^\/api\/clients\/([0-9A-Fa-f:.-]+)$/);
    if (clientMatch && method === 'GET') {
      const mac = clientMatch[1].toUpperCase().replace(/-/g, ':');
      const device = db.get(
        `SELECT d.*, r.name AS router_name, a.name AS ap_name,
                (SELECT GROUP_CONCAT(DISTINCT hu.username) FROM hotspot_users hu
                 WHERE hu.router_id = d.router_id AND (hu.mac = d.mac OR hu.address = d.ip)) AS hotspot_username
         FROM devices d LEFT JOIN routers r ON r.id = d.router_id LEFT JOIN aps a ON a.id = d.ap_id
         WHERE d.mac = ?`,
        mac
      );
      if (!device) return send(res, 404, { error: 'Device not found' });
      const sessions = db.all(
        `SELECT s.*, a.name AS ap_name, r.name AS router_name FROM sessions s
         LEFT JOIN aps a ON a.id = s.ap_id LEFT JOIN routers r ON r.id = s.router_id
         WHERE s.mac = ? ORDER BY s.id DESC LIMIT 100`,
        mac
      );
      const events = db.all('SELECT * FROM events WHERE mac = ? ORDER BY id DESC LIMIT 100', mac);
      const orders = db.all('SELECT o.*, p.name AS package_name FROM orders o LEFT JOIN packages p ON p.id = o.package_id WHERE o.mac = ? ORDER BY o.id DESC', mac);
      return send(res, 200, { device, sessions, events, orders });
    }

    if (clientMatch && method === 'PUT') {
      const mac = clientMatch[1].toUpperCase().replace(/-/g, ':');
      const body = await readJson(req);
      const row = db.get('SELECT * FROM devices WHERE mac = ?', mac);
      if (!row) return send(res, 404, { error: 'Device not found' });
      const label = body.label === undefined ? row.label : (body.label || '');
      const linked = body.linked_ap_id === undefined ? row.linked_ap_id : (body.linked_ap_id ? Number(body.linked_ap_id) : null);
      const phone = body.phone === undefined ? row.phone : String(body.phone || '').trim();
      db.run('UPDATE devices SET label = ?, linked_ap_id = ?, phone = ? WHERE mac = ?', label, linked, phone, mac);
      return send(res, 200, db.get('SELECT * FROM devices WHERE mac = ?', mac));
    }

    // ---------- hotspot active users ----------
    if (pathname === '/api/active' && method === 'GET') {
      const rows = db.all(
        `SELECT h.*, r.name AS router_name, a.name AS ap_name FROM hotspot_users h
         LEFT JOIN routers r ON r.id = h.router_id LEFT JOIN aps a ON a.id = h.ap_id
         ORDER BY h.router_id, h.username`
      );
      return send(res, 200, rows);
    }

    // ---------- events ----------
    if (pathname === '/api/events' && method === 'GET') {
      const limit = Math.min(Number(url.searchParams.get('limit')) || 100, 500);
      const routerId = url.searchParams.get('router_id');
      const rows = db.all(
        `SELECT e.*, r.name AS router_name, a.name AS ap_name FROM events e
         LEFT JOIN routers r ON r.id = e.router_id LEFT JOIN aps a ON a.id = e.ap_id
         ${routerId ? 'WHERE e.router_id = ?' : ''} ORDER BY e.id DESC LIMIT ?`,
        ...(routerId ? [Number(routerId), limit] : [limit])
      );
      return send(res, 200, rows);
    }

    // ---------- packages ----------
    if (pathname === '/api/packages' && method === 'GET') {
      return send(res, 200, db.all('SELECT * FROM packages ORDER BY price ASC'));
    }
    if (pathname === '/api/packages' && method === 'POST') {
      const b = await readJson(req);
      if (!b.name) return send(res, 400, { error: 'Package name is required' });
      const r = db.run(
        'INSERT INTO packages (name, price, duration, speed, devices, status, popular, description) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
        b.name,
        Number(b.price) || 0,
        b.duration || '1 Day',
        b.speed || '',
        Number(b.devices) || 1,
        b.status || 'active',
        b.popular ? 1 : 0,
        b.description || ''
      );
      return send(res, 201, db.get('SELECT * FROM packages WHERE id = ?', Number(r.lastInsertRowid)));
    }
    const pkgMatch = pathname.match(/^\/api\/packages\/(\d+)$/);
    if (pkgMatch && method === 'PUT') {
      const id = Number(pkgMatch[1]);
      const row = db.get('SELECT * FROM packages WHERE id = ?', id);
      if (!row) return send(res, 404, { error: 'Package not found' });
      const b = await readJson(req);
      db.run(
        'UPDATE packages SET name = ?, price = ?, duration = ?, speed = ?, devices = ?, status = ?, popular = ?, description = ? WHERE id = ?',
        b.name ?? row.name,
        b.price === undefined ? row.price : Number(b.price),
        b.duration ?? row.duration,
        b.speed ?? row.speed,
        b.devices === undefined ? row.devices : Number(b.devices),
        b.status ?? row.status,
        b.popular === undefined ? row.popular : b.popular ? 1 : 0,
        b.description ?? row.description,
        id
      );
      return send(res, 200, db.get('SELECT * FROM packages WHERE id = ?', id));
    }
    if (pkgMatch && method === 'DELETE') {
      db.run('DELETE FROM packages WHERE id = ?', Number(pkgMatch[1]));
      return send(res, 200, { ok: true });
    }

    // ---------- portal auto-offer ----------
    if (pathname === '/api/portal/offer' && method === 'GET') {
      return send(res, 200, computeOffer(url.searchParams.get('mac') || ''));
    }
    if (pathname === '/api/portal/config' && method === 'GET') {
      return send(res, 200, db.getSetting('portal', {}));
    }
    if (pathname === '/api/portal/config' && method === 'PUT') {
      const body = await readJson(req);
      const current = db.getSetting('portal', {});
      const next = { ...current, ...body };
      db.setSetting('portal', next);
      return send(res, 200, next);
    }

    // ---------- orders (package activation) ----------
    if (pathname === '/api/orders' && method === 'GET') {
      return send(res, 200, db.all(
        'SELECT o.*, p.name AS package_name, d.hostname FROM orders o LEFT JOIN packages p ON p.id = o.package_id LEFT JOIN devices d ON d.mac = o.mac ORDER BY o.id DESC LIMIT 200'
      ));
    }
    if (pathname === '/api/orders' && method === 'POST') {
      const b = await readJson(req);
      if (!b.mac || !b.package_id) return send(res, 400, { error: 'MAC and package are required' });
      const pkg = db.get('SELECT * FROM packages WHERE id = ?', Number(b.package_id));
      if (!pkg) return send(res, 404, { error: 'Package not found' });
      const mac = String(b.mac).toUpperCase().replace(/-/g, ':');
      const expires = new Date(Date.now() + parseDurationToMs(pkg.duration));
      const r = db.run(
        'INSERT INTO orders (mac, package_id, username, price, status, created_at, expires_at) VALUES (?, ?, ?, ?, ?, ?, ?)',
        mac,
        pkg.id,
        b.username || '',
        pkg.price,
        'active',
        new Date().toISOString().replace('T', ' ').slice(0, 19),
        expires.toISOString().replace('T', ' ').slice(0, 19)
      );
      return send(res, 201, db.get('SELECT * FROM orders WHERE id = ?', Number(r.lastInsertRowid)));
    }

    // ---------- settings ----------
    if (pathname === '/api/settings' && method === 'GET') {
      return send(res, 200, {
        general: db.getSetting('general', {}),
        portal: db.getSetting('portal', {}),
        auth: { username: (db.getSetting('auth') || {}).username || 'admin' }
      });
    }
    if (pathname === '/api/settings' && method === 'PUT') {
      const body = await readJson(req);
      if (body.general) db.setSetting('general', { ...db.getSetting('general', {}), ...body.general });
      if (body.portal) db.setSetting('portal', { ...db.getSetting('portal', {}), ...body.portal });
      return send(res, 200, { ok: true });
    }
    if (pathname === '/api/settings/password' && method === 'POST') {
      const body = await readJson(req);
      const auth = db.getSetting('auth');
      if (!verifyPassword(auth.username, body.current || '')) {
        return send(res, 400, { error: 'Current password is incorrect' });
      }
      if (!body.next || String(body.next).length < 6) {
        return send(res, 400, { error: 'New password must be at least 6 characters' });
      }
      const { salt, hash } = hashPassword(body.next);
      db.setSetting('auth', { username: auth.username, salt, hash });
      return send(res, 200, { ok: true });
    }

    // ---------- CSV export ----------
    if (pathname === '/api/export/clients.csv' && method === 'GET') {
      const rows = db.all(
        `SELECT d.ip, d.mac, d.hostname, d.dhcp_client_id, d.dhcp_server, d.dhcp_routes,
                d.dhcp_active_address, d.dhcp_active_mac, d.dhcp_active_hostname,
                d.dhcp_active_class_id, d.dhcp_bridge, d.dhcp_expires_after, d.dhcp_status,
                d.phone, d.device_type, d.os, d.vendor, d.lease_type, d.comment,
                r.name AS router, COALESCE(la.name, a.name) AS ap, d.online, d.first_seen, d.last_seen, d.sessions,
                (SELECT GROUP_CONCAT(DISTINCT hu.username) FROM hotspot_users hu
                 WHERE hu.router_id = d.router_id AND (hu.mac = d.mac OR hu.address = d.ip)) AS hotspot_username
         FROM devices d LEFT JOIN routers r ON r.id = d.router_id LEFT JOIN aps a ON a.id = d.ap_id
         LEFT JOIN aps la ON la.id = d.linked_ap_id
         ORDER BY r.name, a.name, d.ip`
      );
      const header = 'Address,MAC,Client ID,Server,Routes,Active Address,Active MAC,Active Host Name,Active Class ID,Bridge Port,Hotspot Username,Phone Number,Router,Access Point,Lease Type,DHCP Status,Expires After,Device Name,Device Type,OS,Vendor,Comment,Online,First Seen,Last Seen,Sessions';
      const csv = [header]
        .concat(rows.map((r) => [
          r.ip, r.mac, r.dhcp_client_id, r.dhcp_server, r.dhcp_routes, r.dhcp_active_address,
          r.dhcp_active_mac, r.dhcp_active_hostname, r.dhcp_active_class_id, r.dhcp_bridge,
          r.hotspot_username, r.phone, r.router, r.ap, r.lease_type, r.dhcp_status, r.dhcp_expires_after,
          r.hostname, r.device_type, r.os, r.vendor, (r.comment || '').replace(/,/g, ' '), r.online ? 'yes' : 'no',
          r.first_seen, r.last_seen, r.sessions
        ].join(',')))
        .join('\n');
      return send(res, 200, csv, {
        'Content-Type': 'text/csv; charset=utf-8',
        'Content-Disposition': 'attachment; filename="dhcp-clients.csv"'
      });
    }

    // ---------- live events (SSE) ----------
    if (pathname === '/api/stream' && method === 'GET') {
      res.writeHead(200, {
        'Content-Type': 'text/event-stream',
        'Cache-Control': 'no-cache',
        Connection: 'keep-alive'
      });
      res.write(`event: hello\ndata: ${JSON.stringify({ at: Date.now() })}\n\n`);
      const unsubscribe = onSync((payload) => {
        res.write(`event: update\ndata: ${JSON.stringify(payload)}\n\n`);
      });
      const ping = setInterval(() => res.write(': ping\n\n'), 25000);
      req.on('close', () => {
        clearInterval(ping);
        unsubscribe();
      });
      return;
    }

    return send(res, 404, { error: 'Not found' });
  } catch (err) {
    console.error('[api]', pathname, err);
    return send(res, 500, { error: err.message || 'Internal error' });
  }
}

const server = http.createServer(handleRequest);

function serveStatic(res, file) {
  const full = path.join(PUBLIC_DIR, file);
  if (!full.startsWith(PUBLIC_DIR) || !fs.existsSync(full) || fs.statSync(full).isDirectory()) {
    return send(res, 404, 'Not found', { 'Content-Type': 'text/plain' });
  }
  const ext = path.extname(full).toLowerCase();
  res.writeHead(200, { 'Content-Type': MIME[ext] || 'application/octet-stream', 'Cache-Control': 'no-cache' });
  fs.createReadStream(full).pipe(res);
}

// Optional second listener (default 8080) so the Cloudflare Tunnel origin can
// stay fixed even when the app is started via start.bat instead of the task.
// Set EXTRA_PORT=0 to disable it.
const EXTRA_PORT = process.env.EXTRA_PORT === undefined ? 8080 : Number(process.env.EXTRA_PORT) || 0;

server.listen(PORT, HOST, () => {
  console.log('');
  console.log('  Hotspot AP Manager');
  console.log(`  → http://localhost:${PORT}`);
  console.log(`  → database: ${DB_PATH}`);
  console.log(`  → auth: ${AUTH_DISABLED ? 'disabled' : 'enabled'}`);
  if (EXTRA_PORT && EXTRA_PORT !== PORT) console.log(`  → also http://localhost:${EXTRA_PORT}`);
  console.log('');
  startScheduler();
  startOltScheduler();
});

// Optional second listener (e.g. EXTRA_PORT=8080) so a tunnel or reverse proxy
// can target a fixed port without an extra local proxy process to babysit.
if (EXTRA_PORT && EXTRA_PORT !== PORT) {
  const extraServer = http.createServer(handleRequest);
  extraServer.on('error', (err) => console.error(`[extra] port ${EXTRA_PORT}:`, err.message));
  extraServer.listen(EXTRA_PORT, HOST);
}

process.on('SIGINT', () => {
  console.log('\nShutting down…');
  process.exit(0);
});

module.exports = server;
