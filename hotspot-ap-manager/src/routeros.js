'use strict';
/**
 * Minimal, dependency-free MikroTik RouterOS API (v6.x / v7.x) client.
 *
 * Implements the RouterOS "API" wire protocol:
 *   - length encoded words
 *   - sentences terminated by an empty word
 *   - plain login (RouterOS >= 6.43) and MD5 challenge login (older)
 *
 * Usage:
 *   const conn = await RouterOS.connect({ host, port, username, password, ssl, timeout });
 *   const rows = await conn.print('/ip/dhcp-server/lease');
 *   await conn.close();
 */

const net = require('node:net');
const tls = require('node:tls');
const crypto = require('node:crypto');
const { EventEmitter } = require('node:events');

function encodeLength(len) {
  if (len < 0x80) return Buffer.from([len]);
  if (len < 0x4000) {
    len |= 0x8000;
    return Buffer.from([(len >> 8) & 0xff, len & 0xff]);
  }
  if (len < 0x200000) {
    len |= 0xc00000;
    return Buffer.from([(len >> 16) & 0xff, (len >> 8) & 0xff, len & 0xff]);
  }
  if (len < 0x10000000) {
    len |= 0xe0000000;
    return Buffer.from([(len >> 24) & 0xff, (len >> 16) & 0xff, (len >> 8) & 0xff, len & 0xff]);
  }
  const buf = Buffer.alloc(5);
  buf[0] = 0xf0;
  buf.writeUInt32BE(len, 1);
  return buf;
}

function encodeWord(str) {
  const data = Buffer.from(String(str), 'utf8');
  return Buffer.concat([encodeLength(data.length), data]);
}

function encodeSentence(words) {
  const parts = words.map(encodeWord);
  parts.push(Buffer.from([0]));
  return Buffer.concat(parts);
}

function decodeLength(buf, offset) {
  const b = buf[offset];
  if ((b & 0x80) === 0x00) return { length: b, bytes: 1 };
  if ((b & 0xc0) === 0x80) return { length: ((b & 0x3f) << 8) + buf[offset + 1], bytes: 2 };
  if ((b & 0xe0) === 0xc0) return { length: ((b & 0x1f) << 16) + (buf[offset + 1] << 8) + buf[offset + 2], bytes: 3 };
  if ((b & 0xf0) === 0xe0) return { length: ((b & 0x0f) << 24) + (buf[offset + 1] << 16) + (buf[offset + 2] << 8) + buf[offset + 3], bytes: 4 };
  if ((b & 0xf8) === 0xf0) return { length: buf.readUInt32BE(offset + 1), bytes: 5 };
  throw new Error('RouterOS protocol error: bad length header');
}

class RouterOSConnection extends EventEmitter {
  constructor(socket, options) {
    super();
    this.socket = socket;
    this.options = options;
    this.buffer = Buffer.alloc(0);
    this.pending = null;
    this.closed = false;
    this.queue = Promise.resolve();

    socket.on('data', (chunk) => this._onData(chunk));
    socket.on('error', (err) => this._fail(err));
    socket.on('close', () => {
      this.closed = true;
      this._fail(new Error('Connection closed by router'));
    });
  }

  static connect(options = {}) {
    const opts = {
      host: options.host,
      port: Number(options.port) || (options.ssl ? 8729 : 8728),
      username: options.username || 'admin',
      password: options.password || '',
      ssl: Boolean(options.ssl),
      timeout: Number(options.timeout) || 8000,
      rejectUnauthorized: options.rejectUnauthorized === true
    };
    return new Promise((resolve, reject) => {
      let socket;
      const onError = (err) => {
        cleanup();
        reject(err);
      };
      const cleanup = () => {
        socket.removeListener('error', onError);
      };
      try {
        if (opts.ssl) {
          socket = tls.connect({ host: opts.host, port: opts.port, rejectUnauthorized: opts.rejectUnauthorized });
        } else {
          socket = net.connect({ host: opts.host, port: opts.port });
        }
      } catch (err) {
        return reject(err);
      }
      const timer = setTimeout(() => {
        cleanup();
        socket.destroy();
        reject(new Error(`Timeout connecting to ${opts.host}:${opts.port}`));
      }, opts.timeout);

      const onReady = () => {
        clearTimeout(timer);
        cleanup();
        const conn = new RouterOSConnection(socket, opts);
        conn.login().then(() => resolve(conn)).catch((err) => {
          socket.destroy();
          reject(err);
        });
      };

      socket.once('error', onError);
      if (opts.ssl) socket.once('secureConnect', onReady);
      else socket.once('connect', onReady);
    });
  }

  _onData(chunk) {
    this.buffer = Buffer.concat([this.buffer, chunk]);
    for (;;) {
      const words = [];
      let offset = 0;
      let complete = false;
      for (;;) {
        if (offset >= this.buffer.length) break;
        const { length, bytes } = decodeLength(this.buffer, offset);
        offset += bytes;
        if (length === 0) {
          complete = true;
          break;
        }
        if (offset + length > this.buffer.length) {
          // incomplete word, rewind
          offset -= bytes;
          complete = false;
          break;
        }
        words.push(this.buffer.subarray(offset, offset + length).toString('utf8'));
        offset += length;
      }
      if (!complete) break;
      this.buffer = this.buffer.subarray(offset);
      this._dispatch(words);
    }
  }

  _dispatch(words) {
    const pending = this.pending;
    if (!pending) return;
    const reply = words[0];
    if (reply === '!re') {
      const row = {};
      for (const w of words.slice(1)) {
        if (w.startsWith('=')) {
          const idx = w.indexOf('=', 1);
          if (idx > 0) row[w.slice(1, idx)] = w.slice(idx + 1);
        }
      }
      pending.rows.push(row);
    } else if (reply === '!done') {
      pending.resolve({ rows: pending.rows, done: words });
      this.pending = null;
    } else if (reply === '!trap' || reply === '!fatal') {
      const msg = words.find((w) => w.startsWith('=message=')) || 'unknown router error';
      const err = new Error(msg.replace('=message=', ''));
      err.routeros = words;
      pending.reject(err);
      this.pending = null;
    }
  }

  _fail(err) {
    const pending = this.pending;
    this.pending = null;
    if (pending) pending.reject(err);
  }

  /**
   * Queue a command. RouterOS allows only one outstanding command per
   * connection, so calls are serialised — callers may still use Promise.all.
   */
  send(words) {
    const run = () =>
      new Promise((resolve, reject) => {
        if (this.closed) return reject(new Error('Connection is closed'));
        if (this.pending) return reject(new Error('RouterOS client is busy'));
        const timer = setTimeout(() => {
          this.pending = null;
          reject(new Error('Timeout waiting for router reply'));
        }, this.options.timeout);
        this.pending = {
          rows: [],
          resolve: (value) => {
            clearTimeout(timer);
            resolve(value);
          },
          reject: (err) => {
            clearTimeout(timer);
            reject(err);
          }
        };
        try {
          this.socket.write(encodeSentence(words));
        } catch (err) {
          clearTimeout(timer);
          this.pending = null;
          reject(err);
        }
      });
    const next = this.queue.then(run, run);
    this.queue = next.then(
      () => undefined,
      () => undefined
    );
    return next;
  }

  async login() {
    const { username, password } = this.options;
    const res = await this.send(['/login', `=name=${username}`, `=password=${password}`]);
    const ret = res.done.find((w) => w.startsWith('=ret='));
    if (!ret) return true;

    // Legacy challenge-response login (RouterOS < 6.43)
    const challenge = Buffer.from(ret.slice(5), 'hex');
    const md5 = crypto.createHash('md5');
    md5.update(Buffer.concat([Buffer.from([0]), Buffer.from(password, 'utf8'), challenge]));
    const hashed = '00' + md5.digest('hex');
    await this.send(['/login', `=name=${username}`, `=password=${hashed}`]);
    return true;
  }

  async print(path) {
    const res = await this.send([`${path}/print`]);
    return res.rows;
  }

  async talk(words) {
    const res = await this.send(words);
    return res.rows;
  }

  close() {
    this.closed = true;
    try {
      this.socket.end();
      this.socket.destroy();
    } catch {
      /* ignore */
    }
  }
}

/** Read-only helpers used by the sync engine. */
const READ_PATHS = {
  resource: '/system/resource',
  identity: '/system/identity',
  interfaces: '/interface',
  ethernet: '/interface/ethernet',
  hotspotServers: '/ip/hotspot',
  hotspotActive: '/ip/hotspot/active',
  hotspotHosts: '/ip/hotspot/host',
  hotspotUsers: '/ip/hotspot/user',
  leases: '/ip/dhcp-server/lease',
  arp: '/ip/arp',
  bridgeHosts: '/interface/bridge/host',
  bridgePorts: '/interface/bridge/port',
  wireless: '/interface/wireless/registration-table',
  wifi: '/interface/wifi/registration-table'
};

async function readOptional(conn, path) {
  try {
    return await conn.print(path);
  } catch {
    return [];
  }
}

/**
 * Read a table whose content the sync cannot safely guess. A timeout or trap
 * here must abort the sync: treating it as "empty" used to mark every client
 * offline and wipe per-AP counts on a slow VPN link.
 */
async function readRequired(conn, path) {
  try {
    return await conn.print(path);
  } catch (err) {
    const message = (err && err.message) || String(err);
    throw new Error(`Could not read ${path}: ${message}`);
  }
}

function routerBool(value) {
  return value === true || ['true', 'yes', '1'].includes(String(value || '').toLowerCase());
}

/**
 * Collect a full, read-only snapshot of a router.
 */
async function snapshot(conn) {
  const [resource, identity, interfaces, leases, arp, active, hosts, hotspotServers, bridgeHosts, bridgePorts] = await Promise.all([
    readOptional(conn, READ_PATHS.resource),
    readOptional(conn, READ_PATHS.identity),
    readRequired(conn, READ_PATHS.interfaces),
    readRequired(conn, READ_PATHS.leases),
    readOptional(conn, READ_PATHS.arp),
    readOptional(conn, READ_PATHS.hotspotActive),
    readOptional(conn, READ_PATHS.hotspotHosts),
    readOptional(conn, READ_PATHS.hotspotServers),
    readOptional(conn, READ_PATHS.bridgeHosts),
    readOptional(conn, READ_PATHS.bridgePorts)
  ]);

  let wifi = await readOptional(conn, READ_PATHS.wireless);
  if (!wifi.length) wifi = await readOptional(conn, READ_PATHS.wifi);

  const res = resource[0] || {};
  return {
    identity: (identity[0] && identity[0].name) || '',
    version: res.version || '',
    board: res['board-name'] || res.board || '',
    uptime: res.uptime || '',
    cpuLoad: Number(res['cpu-load'] || 0),
    freeMem: Number(res['free-memory'] || 0),
    totalMem: Number(res['total-memory'] || 0),
    interfaces: interfaces.map((i) => ({
      name: i.name,
      type: i.type || '',
      running: i.running === 'true',
      disabled: i.disabled === 'true',
      mac: i['mac-address'] || '',
      comment: i.comment || ''
    })),
    hotspotServers: hotspotServers.map((s) => ({
      name: s.name,
      interface: s.interface || '',
      profile: s.profile || '',
      disabled: s.disabled === 'true'
    })),
    leases: leases.map((l) => ({
      address: l.address || '',
      mac: (l['mac-address'] || '').toUpperCase(),
      clientId: l['client-id'] || '',
      routes: l.routes || '',
      activeAddress: l['active-address'] || '',
      activeMac: (l['active-mac-address'] || '').toUpperCase(),
      activeHostname: l['active-host-name'] || '',
      activeClassId: l['active-class-id'] || '',
      bridge: l['bridge-port'] || l.bridge || '',
      hostname: l['host-name'] || l.comment || '',
      version: '',
      server: l.server || '',
      status: l.status || '',
      dynamic: l.dynamic === 'true',
      blocked: l.blocked === 'true',
      comment: l.comment || '',
      lastSeen: l['last-seen'] || '',
      expiresAfter: l['expires-after'] || ''
    })),
    arp: arp.map((a) => ({
      address: a.address || '',
      mac: (a['mac-address'] || '').toUpperCase(),
      interface: a.interface || '',
      vrf: a.vrf || a['routing-table'] || a['routing-table-name'] || '',
      hostname: a['host-name'] || a.hostname || '',
      status: a.status || '',
      complete: routerBool(a.complete),
      dynamic: routerBool(a.dynamic),
      invalid: routerBool(a.invalid),
      published: routerBool(a.published)
    })),
    activeUsers: active.map((u) => ({
      user: u.user || '',
      address: u.address || '',
      mac: (u['mac-address'] || '').toUpperCase(),
      uptime: u.uptime || '',
      bytesIn: Number(u['bytes-in'] || 0),
      bytesOut: Number(u['bytes-out'] || 0),
      loginBy: u['login-by'] || '',
      server: u.server || '',
      interface: u.interface || ''
    })),
    hosts: hosts.map((h) => ({
      mac: (h['mac-address'] || '').toUpperCase(),
      address: h.address || '',
      interface: h.interface || '',
      uptime: h.uptime || '',
      bytesIn: Number(h['bytes-in'] || 0),
      bytesOut: Number(h['bytes-out'] || 0),
      hostname: h['host-name'] || ''
    })),
    wifi: wifi.map((w) => ({
      mac: (w['mac-address'] || '').toUpperCase(),
      interface: w.interface || '',
      signal: w.signal || '',
      txRate: w['tx-rate'] || '',
      rxRate: w['rx-rate'] || '',
      uptime: w.uptime || ''
    })),
    bridgeHosts: bridgeHosts.map((h) => ({
      mac: (h['mac-address'] || '').toUpperCase(),
      interface: h.interface || '',
      bridge: h.bridge || '',
      local: routerBool(h.local)
    })),
    bridgePorts: bridgePorts.map((p) => ({
      interface: p.interface || '',
      bridge: p.bridge || '',
      disabled: routerBool(p.disabled)
    }))
  };
}

async function testConnection(cfg) {
  const started = Date.now();
  const conn = await RouterOSConnection.connect({
    host: cfg.host,
    port: cfg.api_port || cfg.port,
    username: cfg.username,
    password: cfg.password,
    ssl: cfg.api_ssl === 1 || cfg.api_ssl === true || Number(cfg.api_port) === 8729,
    timeout: 8000
  });
  try {
    const res = await conn.print('/system/resource');
    const ident = await readOptional(conn, '/system/identity');
    return {
      ok: true,
      latency: Date.now() - started,
      identity: (ident[0] && ident[0].name) || '',
      version: (res[0] && res[0].version) || '',
      board: (res[0] && (res[0]['board-name'] || res[0].board)) || '',
      uptime: (res[0] && res[0].uptime) || ''
    };
  } finally {
    conn.close();
  }
}

/**
 * Reboot a MikroTik device (an AP that itself runs RouterOS) through its own
 * API. The device usually drops the API connection while rebooting, so a
 * closed connection or timeout right after `/system/reboot` counts as success;
 * login/authentication and `!trap` errors are still reported.
 */
async function rebootDevice(cfg) {
  const started = Date.now();
  const conn = await RouterOSConnection.connect({
    host: cfg.host,
    port: cfg.api_port || cfg.port || 8728,
    username: cfg.username || 'admin',
    password: cfg.password || '',
    ssl: cfg.api_ssl === 1 || cfg.api_ssl === true || Number(cfg.api_port) === 8729,
    timeout: 8000
  });
  try {
    const ident = await readOptional(conn, '/system/identity');
    const identity = (ident[0] && ident[0].name) || '';
    let note = '';
    try {
      await conn.talk(['/system/reboot']);
    } catch (err) {
      const msg = String((err && err.message) || err);
      // Expected: the AP reboots and closes the socket before replying.
      if (!/closed|timeout|reset|socket hang up/i.test(msg)) throw err;
      note = 'connection closed by the device while rebooting';
    }
    return { ok: true, identity, note, latency: Date.now() - started };
  } finally {
    conn.close();
  }
}

module.exports = { RouterOSConnection, snapshot, testConnection, rebootDevice, READ_PATHS };
