'use strict';
/**
 * OLT adapter (zero dependencies).
 *
 * Supports the two management paths most GPON/EPON OLTs expose:
 *   • Telnet/CLI  — vendor command profiles for Huawei, ZTE, VSOL and BDCOM.
 *   • SNMP v2c    — sysDescr + bridge/forwarding MIB (dot1qTpFdbPort,
 *                   dot1dBasePortIfIndex, ifDescr) for MAC → PON/ONU mapping.
 *
 * The Telnet output of OLT firmware differs a lot, so the parser is
 * deliberately tolerant: it looks for PON (x/y/z), ONU index (:n), serial,
 * MAC, status, RX power and distance tokens instead of fixed columns. When a
 * firmware uses a different layout, the operator can override the ONU / MAC
 * commands in the OLT form and the same tolerant parser is applied.
 */

const dgram = require('node:dgram');
const net = require('node:net');

const { db } = require('./db');

// ------------------------------------------------------------------ helpers

function nowTs() {
  return new Date().toISOString().replace('T', ' ').slice(0, 19);
}

function normMac(value) {
  const hex = String(value || '').toLowerCase().replace(/[^0-9a-f]/g, '');
  if (hex.length !== 12) return '';
  return hex.match(/.{2}/g).join(':').toUpperCase();
}

function firstMatch(text, regexes) {
  for (const re of regexes) {
    const m = String(text || '').match(re);
    if (m) return m[1] !== undefined ? m[1] : m[0];
  }
  return '';
}

// -------------------------------------------------------------------- SNMP

function encodeLength(len) {
  if (len < 0x80) return Buffer.from([len]);
  const bytes = [];
  let value = len;
  while (value > 0) {
    bytes.unshift(value & 0xff);
    value >>= 8;
  }
  return Buffer.from([0x80 | bytes.length, ...bytes]);
}

function tlv(tag, value) {
  return Buffer.concat([Buffer.from([tag]), encodeLength(value.length), value]);
}

function encodeInt(value) {
  let n = Math.trunc(Number(value) || 0);
  if (n === 0) return tlv(0x02, Buffer.from([0]));
  const negative = n < 0;
  if (negative) n = -n;
  const bytes = [];
  while (n > 0) {
    bytes.unshift(n & 0xff);
    n = Math.floor(n / 256);
  }
  if (bytes[0] & 0x80) bytes.unshift(0);
  if (negative) {
    // two's complement
    for (let i = 0; i < bytes.length; i += 1) bytes[i] = ~bytes[i] & 0xff;
    let carry = 1;
    for (let i = bytes.length - 1; i >= 0; i -= 1) {
      const sum = bytes[i] + carry;
      bytes[i] = sum & 0xff;
      carry = sum >> 8;
    }
  }
  return tlv(0x02, Buffer.from(bytes));
}

function encodeOid(oid) {
  const parts = String(oid)
    .split('.')
    .filter(Boolean)
    .map((p) => Number(p));
  if (parts.length < 2 || parts.some((p) => !Number.isFinite(p) || p < 0)) {
    throw new Error(`Invalid OID: ${oid}`);
  }
  const values = [40 * parts[0] + parts[1], ...parts.slice(2)];
  const bytes = [];
  for (const value of values) {
    if (value < 0x80) {
      bytes.push(value);
      continue;
    }
    const chunk = [];
    let n = value;
    while (n > 0) {
      chunk.unshift(n & 0x7f);
      n = Math.floor(n / 128);
    }
    for (let i = 0; i < chunk.length - 1; i += 1) chunk[i] |= 0x80;
    bytes.push(...chunk);
  }
  return tlv(0x06, Buffer.from(bytes));
}

function readTlv(buffer, offset) {
  if (offset >= buffer.length) return null;
  const tag = buffer[offset];
  let cursor = offset + 1;
  if (cursor >= buffer.length) return null;
  let len = buffer[cursor++];
  if (len & 0x80) {
    const count = len & 0x7f;
    if (!count || cursor + count > buffer.length) return null;
    len = 0;
    for (let i = 0; i < count; i += 1) len = len * 256 + buffer[cursor++];
  }
  if (cursor + len > buffer.length) return null;
  return { tag, value: buffer.subarray(cursor, cursor + len), next: cursor + len };
}

function decodeOid(value) {
  if (!value.length) return '';
  const first = value[0];
  let firstPart;
  let secondPart;
  if (first < 40) {
    firstPart = 0;
    secondPart = first;
  } else if (first < 80) {
    firstPart = 1;
    secondPart = first - 40;
  } else {
    firstPart = 2;
    secondPart = first - 80;
  }
  const parts = [firstPart, secondPart];
  let current = 0;
  for (let i = 1; i < value.length; i += 1) {
    current = current * 128 + (value[i] & 0x7f);
    if (!(value[i] & 0x80)) {
      parts.push(current);
      current = 0;
    }
  }
  return parts.join('.');
}

function decodeValue(tag, value) {
  if (tag === 0x05) return '';
  if (tag === 0x06) return decodeOid(value);
  if (tag === 0x02) {
    if (!value.length) return 0;
    let n = value[0] & 0x80 ? value[0] - 256 : value[0];
    for (let i = 1; i < value.length; i += 1) n = n * 256 + value[i];
    return n;
  }
  if ([0x40, 0x41, 0x42, 0x43, 0x46].includes(tag)) {
    let n = 0;
    for (const byte of value) n = n * 256 + byte;
    return n;
  }
  if (tag === 0x04 || tag === 0x80 || tag === 0x81 || tag === 0x82) {
    if (!value.length) return '';
    const printable = [...value].every((b) => b === 9 || b === 10 || b === 13 || (b >= 32 && b < 127));
    if (!printable) return Buffer.from(value).toString('hex');
    return Buffer.from(value).toString('utf8').replace(/\0+$/g, '');
  }
  return Buffer.from(value).toString('hex');
}

function decodeSnmpResponse(buffer) {
  const outer = readTlv(buffer, 0);
  if (!outer || outer.tag !== 0x30) throw new Error('Malformed SNMP response');
  let offset = 0;
  const fields = [];
  while (offset < outer.value.length) {
    const field = readTlv(outer.value, offset);
    if (!field) break;
    fields.push(field);
    offset = field.next;
  }
  if (fields.length < 3) throw new Error('Malformed SNMP response');
  const pdu = fields[2];
  if (pdu.tag !== 0xa2) throw new Error('Unexpected SNMP PDU');
  offset = 0;
  const pduFields = [];
  while (offset < pdu.value.length) {
    const field = readTlv(pdu.value, offset);
    if (!field) break;
    pduFields.push(field);
    offset = field.next;
  }
  if (pduFields.length < 4) throw new Error('Malformed SNMP PDU');
  const requestId = decodeValue(pduFields[0].tag, pduFields[0].value);
  const errorStatus = decodeValue(pduFields[1].tag, pduFields[1].value);
  const errorIndex = decodeValue(pduFields[2].tag, pduFields[2].value);
  const varbindList = pduFields[3];
  const varbinds = [];
  offset = 0;
  while (offset < varbindList.value.length) {
    const vb = readTlv(varbindList.value, offset);
    if (!vb) break;
    offset = vb.next;
    if (vb.tag !== 0x30) continue;
    const oidField = readTlv(vb.value, 0);
    if (!oidField) continue;
    const valField = readTlv(vb.value, oidField.next);
    varbinds.push({
      oid: decodeOid(oidField.value),
      type: valField ? valField.tag : 0x05,
      value: valField ? decodeValue(valField.tag, valField.value) : ''
    });
  }
  return { requestId, errorStatus, errorIndex, varbinds };
}

function buildSnmpPacket(community, pduTag, requestId, oids) {
  const varbinds = Buffer.concat(
    oids.map((oid) => tlv(0x30, Buffer.concat([encodeOid(oid), tlv(0x05, Buffer.alloc(0))])))
  );
  const pdu = tlv(
    pduTag,
    Buffer.concat([encodeInt(requestId), encodeInt(0), encodeInt(0), tlv(0x30, varbinds)])
  );
  return tlv(0x30, Buffer.concat([encodeInt(1), tlv(0x04, Buffer.from(community || 'public')), pdu]));
}

function snmpRequest(host, community, oids, options = {}) {
  const port = Number(options.port) || 161;
  const timeout = Number(options.timeout) || 2500;
  const pduTag = options.pduTag || 0xa0;
  const requestId = options.requestId || Math.floor(Math.random() * 0x7fffffff);
  return new Promise((resolve, reject) => {
    const socket = dgram.createSocket('udp4');
    let settled = false;
    const finish = (err, value) => {
      if (settled) return;
      settled = true;
      clearTimeout(timer);
      try {
        socket.close();
      } catch {
        /* already closed */
      }
      if (err) reject(err);
      else resolve(value);
    };
    const timer = setTimeout(() => finish(new Error(`SNMP timeout from ${host}:${port}`)), timeout);
    socket.on('error', (err) => finish(err));
    socket.on('message', (message) => {
      try {
        const parsed = decodeSnmpResponse(message);
        if (parsed.requestId !== requestId) return;
        finish(null, parsed);
      } catch {
        /* ignore unrelated datagrams */
      }
    });
    const packet = buildSnmpPacket(community, pduTag, requestId, oids);
    socket.send(packet, port, host, (err) => {
      if (err) finish(err);
    });
  });
}

async function snmpGet(host, community, oids, options = {}) {
  const response = await snmpRequest(host, community, oids, options);
  if (response.errorStatus) throw new Error(`SNMP error status ${response.errorStatus}`);
  return response.varbinds;
}

async function snmpWalk(host, community, baseOid, options = {}) {
  const maxRows = Math.min(Number(options.maxRows) || 2000, 5000);
  const rows = [];
  let current = baseOid;
  for (let i = 0; i < maxRows; i += 1) {
    const response = await snmpRequest(host, community, [current], { ...options, pduTag: 0xa1 });
    if (response.errorStatus) throw new Error(`SNMP walk error status ${response.errorStatus}`);
    const vb = response.varbinds[0];
    if (!vb) break;
    if (vb.type === 0x82) break; // endOfMibView
    if (vb.type === 0x80 || vb.type === 0x81) break; // noSuchObject / noSuchInstance
    if (vb.oid !== baseOid && !vb.oid.startsWith(`${baseOid}.`)) break;
    rows.push(vb);
    current = vb.oid;
  }
  return rows;
}

async function snmpMacTable(olt) {
  const options = { port: Number(olt.snmp_port) || 161, timeout: 3000 };
  const fdbRows = await snmpWalk(olt.host, olt.community, '1.3.6.1.2.1.17.7.1.2.2.1.2', options);
  if (!fdbRows.length) return [];
  let portIf = [];
  let ifNames = [];
  try {
    portIf = await snmpWalk(olt.host, olt.community, '1.3.6.1.2.1.17.1.4.1.2', options);
  } catch {
    portIf = [];
  }
  try {
    ifNames = await snmpWalk(olt.host, olt.community, '1.3.6.1.2.1.2.2.1.2', options);
  } catch {
    ifNames = [];
  }
  const ifByPort = new Map();
  for (const row of portIf) {
    const bridgePort = Number(row.oid.slice('1.3.6.1.2.1.17.1.4.1.2.'.length));
    if (bridgePort) ifByPort.set(bridgePort, Number(row.value));
  }
  const nameByIf = new Map();
  for (const row of ifNames) {
    const index = row.oid.slice('1.3.6.1.2.1.2.2.1.2.'.length);
    nameByIf.set(Number(index), String(row.value || ''));
  }
  const macs = [];
  for (const row of fdbRows) {
    const suffix = row.oid.slice('1.3.6.1.2.1.17.7.1.2.2.1.2.'.length).split('.').map(Number);
    if (suffix.length < 7) continue;
    const macBytes = suffix.slice(-6);
    const mac = macBytes.map((b) => b.toString(16).padStart(2, '0')).join(':').toUpperCase();
    const vlan = suffix.slice(0, -6).join('.');
    const ifIndex = ifByPort.get(Number(row.value));
    const iface = (ifIndex && nameByIf.get(ifIndex)) || `bridge-port-${row.value}`;
    macs.push({ mac, interface: iface, vlan });
  }
  return macs;
}

// ------------------------------------------------------------------ telnet

class TelnetSession {
  constructor(socket) {
    this.socket = socket;
    this.buffer = '';
    this.closed = false;
    this.waiters = new Set();
    socket.setEncoding('utf8');
    socket.on('data', (chunk) => this._onData(chunk));
    socket.on('close', () => {
      this.closed = true;
      this._flushWaiters(new Error('Telnet connection closed'));
    });
    socket.on('error', (err) => this._flushWaiters(err));
  }

  static connect({ host, port = 23, timeout = 8000 }) {
    return new Promise((resolve, reject) => {
      const socket = net.createConnection({ host, port });
      const timer = setTimeout(() => {
        socket.destroy();
        reject(new Error(`Telnet timeout connecting to ${host}:${port}`));
      }, timeout);
      socket.once('connect', () => {
        clearTimeout(timer);
        socket.setNoDelay(true);
        resolve(new TelnetSession(socket));
      });
      socket.once('error', (err) => {
        clearTimeout(timer);
        reject(new Error(`Telnet ${host}:${port}: ${err.message}`));
      });
    });
  }

  _onData(chunk) {
    // Strip Telnet IAC negotiation (0xFF ...) so prompts stay readable.
    let text = String(chunk).replace(/\xff[\xfb-\xfe]./g, '').replace(/\xff[\xf0-\xfa]/g, '');
    this.buffer += text;
    if (/---+\s*More\s*---+/i.test(this.buffer.slice(-120)) || /--More--/i.test(this.buffer.slice(-80))) {
      this.write(' ');
    }
    for (const waiter of [...this.waiters]) {
      if (waiter.regex.test(this.buffer)) {
        const match = this.buffer.match(waiter.regex);
        this.waiters.delete(waiter);
        clearTimeout(waiter.timer);
        waiter.resolve(match);
      }
    }
  }

  _flushWaiters(err) {
    for (const waiter of this.waiters) {
      clearTimeout(waiter.timer);
      waiter.reject(err);
    }
    this.waiters.clear();
  }

  waitFor(regex, timeout = 6000) {
    if (regex.test(this.buffer)) return Promise.resolve(this.buffer.match(regex));
    return new Promise((resolve, reject) => {
      const waiter = { regex, resolve, reject, timer: null };
      waiter.timer = setTimeout(() => {
        this.waiters.delete(waiter);
        reject(new Error(`Telnet prompt timeout (${regex})`));
      }, timeout);
      this.waiters.add(waiter);
    });
  }

  waitIdle(idle = 900, max = 12000) {
    return new Promise((resolve) => {
      const started = Date.now();
      let lastLength = -1;
      let stableSince = Date.now();
      const tick = () => {
        if (this.closed) return resolve(this.buffer);
        if (this.buffer.length !== lastLength) {
          lastLength = this.buffer.length;
          stableSince = Date.now();
        }
        if (Date.now() - stableSince >= idle || Date.now() - started >= max) {
          const text = this.buffer;
          this.buffer = '';
          return resolve(text);
        }
        setTimeout(tick, 80);
      };
      setTimeout(tick, idle);
    });
  }

  write(data) {
    if (!this.closed) this.socket.write(data);
  }

  sendLine(line = '') {
    this.write(`${line}\r\n`);
  }

  clear() {
    this.buffer = '';
  }

  async login({ username = '', password = '' } = {}) {
    const authError = /incorrect|invalid|denied|failed|authentication/i;
    const shellPrompt = /[>#]\s*$/;
    const userPrompt = /(?:login|username|user\s*name|user)\s*[:：]\s*$/im;
    const passwordPrompt = /(?:password|passwd)\s*[:：]\s*$/im;

    // waitIdle() consumes the buffer, so keep a transcript and test that
    // instead of this.buffer (which is empty after every wait).
    let transcript = await this.waitIdle(450, 4500);
    if (authError.test(transcript) && !shellPrompt.test(transcript)) {
      throw new Error(transcript.trim().split(/\r?\n/).filter(Boolean).slice(-1)[0] || 'OLT login failed');
    }
    const loggedIn = shellPrompt.test(transcript) && !userPrompt.test(transcript) && !passwordPrompt.test(transcript);
    if (loggedIn) {
      this.clear();
      return transcript;
    }

    if (userPrompt.test(transcript)) {
      this.sendLine(username);
      const answer = await this.waitIdle(350, 3500);
      transcript += answer;
    }
    if (passwordPrompt.test(transcript)) {
      this.sendLine(password);
      const answer = await this.waitIdle(550, 6000);
      transcript += answer;
      if (authError.test(answer)) {
        throw new Error('OLT rejected the username or password');
      }
    } else if (!shellPrompt.test(transcript)) {
      // No prompt was seen (rare firmware). Try a newline once and continue.
      this.sendLine('');
      const answer = await this.waitIdle(450, 3000);
      transcript += answer;
    }

    if (authError.test(transcript) && !shellPrompt.test(transcript)) {
      throw new Error(transcript.trim().split(/\r?\n/).filter(Boolean).slice(-1)[0] || 'OLT login failed');
    }

    // Disable paging where the vendor supports it; ignore errors.
    for (const cmd of ['terminal length 0', 'screen-length 0 temporary']) {
      this.sendLine(cmd);
      await this.waitIdle(180, 1200);
    }
    this.clear();
    return transcript;
  }

  async run(command, idle = 1000, max = 15000) {
    this.clear();
    this.sendLine(command);
    const output = await this.waitIdle(idle, max);
    return output;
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

const VENDOR_PROFILES = {
  Huawei: {
    onu: 'display ont info summary 0/1',
    mac: 'display mac-address all',
    version: 'display version'
  },
  ZTE: {
    onu: 'show gpon onu state',
    mac: 'show mac',
    version: 'show version'
  },
  VSOL: {
    onu: 'show onu all',
    mac: 'show mac all',
    version: 'show version'
  },
  BDCOM: {
    onu: 'show onu info',
    mac: 'show mac',
    version: 'show version'
  }
};

function profileFor(brand) {
  const key = Object.keys(VENDOR_PROFILES).find((k) => String(brand || '').toLowerCase().includes(k.toLowerCase()));
  return VENDOR_PROFILES[key] || VENDOR_PROFILES.ZTE;
}

function stripAnsi(text) {
  return String(text || '').replace(/\x1b\[[0-9;?]*[A-Za-z]/g, '').replace(/\r/g, '');
}

/**
 * Parse an OLT ONU table. Tolerant of Huawei/ZTE/VSOL/BDCOM column layouts.
 * Returns { pon_port, onu_index, serial, mac, name, status, rx_power, distance }.
 */
function parseOnuTable(text) {
  const lines = stripAnsi(text).split('\n');
  const rows = [];
  const seen = new Set();
  let currentPon = '';
  for (const raw of lines) {
    const line = raw.replace(/\s+$/, '');
    if (!line.trim()) continue;
    if (/^(?:-+|=+|total|index|ont|onu|pon|port|serial|sn|mac|state|status|name)\b/i.test(line.trim())) {
      const ponHeader = line.match(/(?:gpon|epon|pon)[\s_-]*(\d+\/\d+(?:\/\d+)?)/i);
      if (ponHeader) currentPon = ponHeader[1];
      continue;
    }
    // Match both plain "0/1/1" columns and interface names like
    // "gpon-onu_1/1/2:5" (where \\b does not fire after the underscore).
    const ponMatch =
      line.match(/(?:gpon|epon|pon)[\s_-]*(?:onu[\s_-]*)?(\d+\/\d+\/\d+)/i) ||
      line.match(/(\d+\/\d+\/\d+)(?::\d+)?/);
    const ponPort = (ponMatch && ponMatch[1]) || currentPon;
    if (ponMatch) currentPon = ponPort;

    const macTokens = [...line.matchAll(/\b([0-9a-f]{2}(?:[:\-]?[0-9a-f]{2}){5})\b/gi)]
      .map((m) => normMac(m[1]))
      .filter(Boolean);
    const serialMatch = line.match(/(?:SN|S\/N|Serial(?:\s*(?:No|Number))?)\s*[:=]?\s*([A-Z0-9]{8,24})/i);
    let serial = serialMatch ? serialMatch[1].toUpperCase() : '';
    if (!serial) {
      serial = firstMatch(line, [
        /\b((?:ZTEG|HWTC|ALCL|GIGA|VSOL|BDCM|FHTT|GPON)[0-9A-F]{6,20})\b/i,
        /\b([0-9A-F]{16})\b/i
      ]);
      serial = String(serial || '').toUpperCase();
    }
    const idxAfterColon = line.match(/\d+\/\d+\/\d+:(\d+)/);
    const idxLabel = line.match(/(?:ONU\s*(?:ID|Index|No\.?|Number)|ONT\s*(?:ID|Index|No\.?|Number))\s*[:=]?\s*(\d+)/i);
    let onuIndex = (idxAfterColon && idxAfterColon[1]) || (idxLabel && idxLabel[1]) || '';
    if (!onuIndex && (ponPort || serial || macTokens.length)) {
      // Most CLI tables put the ONU index in its own column right after the
      // PON port. Strip the tokens we already understand, then take the first
      // small integer that remains.
      const cleaned = line
        .replace(/\d+\/\d+\/\d+(?::\d+)?/g, ' ')
        .replace(/\b[0-9a-f]{2}(?:[:\-]?[0-9a-f]{2}){5}\b/gi, ' ')
        .replace(serial || '\u0000', ' ')
        .replace(/-?\d+(?:\.\d+)?\s*dBm/gi, ' ')
        .replace(/\b\d{2,6}\s*m\b/gi, ' ');
      const plain = cleaned.match(/\b(\d{1,4})\b/);
      if (plain) onuIndex = plain[1];
    }
    // Skip menu/prompt/echo lines: they inherit currentPon but carry no ONU
    // identity of their own.
    if (!serial && !macTokens.length && !onuIndex && !ponMatch) continue;
    if (!ponPort && !serial && !macTokens.length) continue;

    const lower = line.toLowerCase();
    const status = /offline|down|los|inactive|dying|fail/i.test(lower)
      ? 'offline'
      : /online|up|active|working|normal|success/i.test(lower)
        ? 'online'
        : '';
    const rx = firstMatch(line, [/(-?\d+(?:\.\d+)?)\s*dBm/i]);
    const distance = firstMatch(line, [/\b(\d{2,6})\s*m\b/i]);
    const quoted = line.match(/"([^"]{2,40})"/);
    const name = quoted ? quoted[1].trim() : '';

    for (const mac of macTokens.length ? macTokens : ['']) {
      const key = `${ponPort}|${onuIndex}|${serial}|${mac}`;
      if (seen.has(key)) continue;
      seen.add(key);
      rows.push({
        pon_port: ponPort,
        onu_index: onuIndex,
        serial,
        mac,
        name,
        status,
        rx_power: rx,
        distance
      });
      if (!macTokens.length) break;
    }
  }
  // A summary line without PON/index/serial is not an ONU.
  return rows.filter((r) => r.pon_port || r.serial || r.mac);
}

/**
 * Parse a MAC/forwarding table. Returns { mac, interface, vlan }.
 */
function parseMacTable(text) {
  const rows = [];
  const seen = new Set();
  for (const raw of stripAnsi(text).split('\n')) {
    const line = raw.trim();
    if (!line) continue;
    const macMatch = line.match(/\b([0-9a-f]{2}(?:[:\-]?[0-9a-f]{2}){5})\b/i);
    if (!macMatch) continue;
    const mac = normMac(macMatch[1]);
    if (!mac) continue;
    const ifaceMatch =
      line.match(/\b(gpon-onu[_-]?\S+|epon-onu[_-]?\S+)\b/i) ||
      line.match(/\b((?:gpon|epon)\s*\d+\/\d+\/\d+(?::\d+)?)\b/i) ||
      line.match(/\b(\d+\/\d+\/\d+(?::\d+)?)\b/);
    const iface = ifaceMatch ? ifaceMatch[1].replace(/\s+/g, '') : '';
    if (!iface) continue;
    const vlanMatch =
      line.match(/\b(?:vlan|svlan|cvlan)\s*[:=]?\s*(\d{1,4})\b/i) ||
      line.slice(0, macMatch.index).match(/\b(\d{1,4})\b/);
    const vlan = vlanMatch ? vlanMatch[1] : '';
    const key = `${mac}|${iface}`;
    if (seen.has(key)) continue;
    seen.add(key);
    rows.push({ mac, interface: iface, vlan });
  }
  return rows;
}

function ifaceToPon(iface) {
  const match = String(iface || '').match(/(\d+\/\d+\/\d+)(?::(\d+))?/);
  if (!match) return { pon_port: '', onu_index: '' };
  return { pon_port: match[1], onu_index: match[2] || '' };
}

// ------------------------------------------------------------------- sync

const inFlight = new Set();

async function testOlt(olt) {
  const started = Date.now();
  if (!olt.host) throw new Error('OLT management IP is required');
  const protocol = String(olt.protocol || 'telnet').toLowerCase();
  if (protocol === 'snmp') {
    const varbinds = await snmpGet(olt.host, olt.community || 'public', ['1.3.6.1.2.1.1.1.0'], {
      port: Number(olt.snmp_port) || 161,
      timeout: 4000
    });
    return {
      ok: true,
      protocol: 'snmp',
      host: olt.host,
      port: Number(olt.snmp_port) || 161,
      sys_descr: String(varbinds[0] && varbinds[0].value ? varbinds[0].value : ''),
      latency: Date.now() - started
    };
  }
  if (protocol === 'telnet') {
    const session = await TelnetSession.connect({
      host: olt.host,
      port: Number(olt.port) || 23,
      timeout: 8000
    });
    try {
      const banner = await session.login({ username: olt.username || '', password: olt.password || '' });
      const version = await session.run(profileFor(olt.brand).version, 900, 6000);
      return {
        ok: true,
        protocol: 'telnet',
        host: olt.host,
        port: Number(olt.port) || 23,
        sys_descr: (version || banner || '').trim().split('\n').filter(Boolean).slice(0, 3).join(' · '),
        latency: Date.now() - started
      };
    } finally {
      session.close();
    }
  }
  throw new Error(`Protocol "${protocol}" is not implemented. Choose Telnet or SNMP. SSH/HTTP OLTs can still be inventoried manually.`);
}

async function readTelnet(olt) {
  const profile = profileFor(olt.brand);
  const session = await TelnetSession.connect({
    host: olt.host,
    port: Number(olt.port) || 23,
    timeout: 8000
  });
  try {
    const banner = await session.login({ username: olt.username || '', password: olt.password || '' });
    const version = await session.run(profile.version, 900, 6000);
    let onuOutput = '';
    let macOutput = '';
    const onuCommand = String(olt.onu_command || '').trim() || profile.onu;
    const macCommand = String(olt.mac_command || '').trim() || profile.mac;
    if (onuCommand) onuOutput = await session.run(onuCommand, 1200, 25000);
    if (macCommand) {
      try {
        macOutput = await session.run(macCommand, 1200, 25000);
      } catch {
        macOutput = '';
      }
    }
    return {
      sys_descr: (version || banner || '').trim().split('\n').filter(Boolean).slice(0, 3).join(' · '),
      onus: parseOnuTable(onuOutput),
      macs: parseMacTable(macOutput)
    };
  } finally {
    session.close();
  }
}

async function readSnmp(olt) {
  const varbinds = await snmpGet(olt.host, olt.community || 'public', ['1.3.6.1.2.1.1.1.0'], {
    port: Number(olt.snmp_port) || 161,
    timeout: 4000
  });
  const sysDescr = String(varbinds[0] && varbinds[0].value ? varbinds[0].value : '');
  let macs = [];
  try {
    macs = await snmpMacTable(olt);
  } catch {
    macs = [];
  }
  return { sys_descr: sysDescr, onus: [], macs };
}

function apForOnu(oltId, onu, apRows) {
  const serial = String(onu.serial || '').toUpperCase();
  const pon = String(onu.pon_port || '');
  const index = String(onu.onu_index || '');
  for (const ap of apRows) {
    if (serial && String(ap.onu_serial || '').toUpperCase() === serial) return ap.id;
  }
  if (!pon) return null;
  const onPon = apRows.filter((ap) => String(ap.pon_port || '') === pon);
  for (const ap of onPon) {
    if (index && String(ap.onu_index || '') === index) return ap.id;
  }
  // A single AP on a PON can be linked without an ONU index; with several
  // ONUs on the same PON only the serial or exact index is safe.
  if (onPon.length === 1 && (!index || !onPon[0].onu_index)) return onPon[0].id;
  return null;
}

function saveOltData(olt, data) {
  const now = nowTs();
  const apRows = db.all('SELECT * FROM aps WHERE olt_id = ?', olt.id);
  const existing = db.all('SELECT * FROM olt_onus WHERE olt_id = ?', olt.id);
  const oldByKey = new Map();
  for (const row of existing) {
    if (row.ap_id) oldByKey.set(`${row.pon_port}|${row.onu_index}`, row.ap_id);
    if (row.ap_id && row.serial) oldByKey.set(`serial:${String(row.serial).toUpperCase()}`, row.ap_id);
  }
  // SNMP has no ONU list, and a failed/empty CLI read must not wipe manually
  // linked ONUs. Only replace the table when the OLT actually returned ONUs.
  const replaceOnus = Array.isArray(data.onus) && data.onus.length > 0;

  db.transaction(() => {
    if (replaceOnus) db.run('DELETE FROM olt_onus WHERE olt_id = ?', olt.id);
    for (const onu of replaceOnus ? data.onus : []) {
      const apId =
        oldByKey.get(`${onu.pon_port}|${onu.onu_index}`) ||
        (onu.serial && oldByKey.get(`serial:${String(onu.serial).toUpperCase()}`)) ||
        apForOnu(olt.id, onu, apRows) ||
        null;
      db.run(
        `INSERT INTO olt_onus (olt_id, pon_port, onu_index, serial, mac, name, model, status, rx_power, distance, vlan, ap_id, ip, last_seen, raw)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)`,
        olt.id,
        onu.pon_port || '',
        onu.onu_index || '',
        onu.serial || '',
        onu.mac || '',
        onu.name || '',
        onu.model || '',
        onu.status || '',
        onu.rx_power || '',
        onu.distance || '',
        onu.vlan || '',
        apId,
        onu.ip || '',
        now,
        JSON.stringify(onu)
      );
    }
    db.run('DELETE FROM olt_macs WHERE olt_id = ?', olt.id);
    for (const mac of data.macs || []) {
      if (!mac.mac) continue;
      db.run(
        'INSERT INTO olt_macs (olt_id, mac, interface, vlan, last_seen) VALUES (?, ?, ?, ?, ?)',
        olt.id,
        mac.mac,
        mac.interface || '',
        mac.vlan || '',
        now
      );
    }
  });

  // Link ONUs to APs and use the OLT MAC table as a second attribution source
  // when the MikroTik can only see one flat VLAN.
  const linkedAps = new Set();
  const onus = db.all('SELECT * FROM olt_onus WHERE olt_id = ?', olt.id);
  const onuByPon = new Map();
  for (const onu of onus) {
    if (onu.ap_id) {
      linkedAps.add(onu.ap_id);
      db.run('UPDATE aps SET olt_id = ?, pon_port = ?, onu_serial = ?, onu_index = ? WHERE id = ?',
        olt.id, onu.pon_port || '', onu.serial || '', onu.onu_index || '', onu.ap_id);
    }
    if (onu.pon_port) {
      const key = `${onu.pon_port}:${onu.onu_index || ''}`;
      onuByPon.set(key, onu);
      onuByPon.set(onu.pon_port, onuByPon.get(onu.pon_port) || onu);
    }
    if (onu.serial) onuByPon.set(`serial:${String(onu.serial).toUpperCase()}`, onu);
  }
  let attributed = 0;
  if (olt.router_id) {
    for (const entry of data.macs || []) {
      const pos = ifaceToPon(entry.interface);
      const onu =
        (entry.interface && onuByPon.get(entry.interface)) ||
        (pos.pon_port && onuByPon.get(`${pos.pon_port}:${pos.onu_index}`)) ||
        (pos.pon_port && onuByPon.get(pos.pon_port));
      if (!onu || !onu.ap_id) continue;
      const result = db.run(
        'UPDATE devices SET ap_id = ? WHERE mac = ? AND router_id = ? AND (ap_id IS NULL OR ap_id != ?)',
        onu.ap_id,
        entry.mac,
        olt.router_id,
        onu.ap_id
      );
      attributed += Number(result.changes) || 0;
    }
    for (const ap of db.all('SELECT * FROM aps WHERE olt_id = ?', olt.id)) {
      db.run(
        'UPDATE aps SET clients = (SELECT COUNT(*) FROM devices WHERE ap_id = ? AND online = 1) WHERE id = ?',
        ap.id,
        ap.id
      );
    }
  }

  db.run(
    "UPDATE olts SET status = 'online', last_sync = ?, last_error = NULL, sys_descr = ? WHERE id = ?",
    now,
    data.sys_descr || '',
    olt.id
  );
  const linked = linkedAps.size;
  db.run(
    'INSERT INTO events (ts, router_id, ap_id, type, mac, message) VALUES (?, ?, NULL, ?, ?, ?)',
    now,
    olt.router_id || null,
    'olt-sync',
    olt.id,
    `${olt.name}: ${onus.length} ONUs, ${(data.macs || []).length} MAC entries, ${linked} APs linked`
  );
  return { onus: onus.length, macs: (data.macs || []).length, linked, attributed };
}

async function syncOlt(oltOrId) {
  const olt = typeof oltOrId === 'object' ? oltOrId : db.get('SELECT * FROM olts WHERE id = ?', Number(oltOrId));
  if (!olt) throw new Error('OLT not found');
  if (inFlight.has(olt.id)) return { ok: false, error: 'Sync already running' };
  inFlight.add(olt.id);
  const started = Date.now();
  try {
    const protocol = String(olt.protocol || 'telnet').toLowerCase();
    const data = protocol === 'snmp' ? await readSnmp(olt) : await readTelnet(olt);
    const summary = saveOltData(olt, data);
    return { ok: true, ...summary, protocol, ms: Date.now() - started, sys_descr: data.sys_descr || '' };
  } catch (err) {
    const message = err && err.message ? err.message : String(err);
    db.run("UPDATE olts SET status = 'offline', last_error = ?, last_sync = ? WHERE id = ?", message, nowTs(), olt.id);
    db.run(
      'INSERT INTO events (ts, router_id, ap_id, type, mac, message) VALUES (?, ?, NULL, ?, ?, ?)',
      nowTs(),
      olt.router_id || null,
      'olt-offline',
      olt.id,
      `${olt.name} unreachable: ${message}`
    );
    return { ok: false, error: message, ms: Date.now() - started };
  } finally {
    inFlight.delete(olt.id);
  }
}

function dueOlts(now = Date.now()) {
  if ((db.getSetting('general', {}) || {}).syncPaused) return [];
  return db
    .all('SELECT * FROM olts WHERE enabled = 1')
    .filter((olt) => {
      if (inFlight.has(olt.id)) return false;
      if (!olt.last_sync) return true;
      const last = Date.parse(olt.last_sync.replace(' ', 'T') + 'Z');
      if (Number.isNaN(last)) return true;
      return now - last >= Math.max(1, Number(olt.sync_interval) || 30) * 60 * 1000;
    });
}

let timer = null;

function startOltScheduler() {
  if (timer) return;
  const tick = async () => {
    for (const olt of dueOlts()) syncOlt(olt).catch(() => {});
  };
  timer = setInterval(tick, 20000);
  setTimeout(tick, 2500);
}

function stopOltScheduler() {
  if (timer) clearInterval(timer);
  timer = null;
}

module.exports = {
  TelnetSession,
  testOlt,
  syncOlt,
  startOltScheduler,
  stopOltScheduler,
  parseOnuTable,
  parseMacTable,
  ifaceToPon,
  snmpGet,
  snmpWalk,
  encodeOid,
  decodeOid,
  buildSnmpPacket,
  decodeSnmpResponse,
  normMac
};
