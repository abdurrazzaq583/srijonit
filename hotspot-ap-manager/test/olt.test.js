'use strict';
/**
 * OLT adapter tests: vendor-tolerant parsers, SNMP BER encoding/decoding and
 * a fake Telnet OLT for the login/command session.
 */

const test = require('node:test');
const assert = require('node:assert');
const net = require('node:net');
const os = require('node:os');
const path = require('node:path');
const fs = require('node:fs');

// Keep the OLT sync test out of the live data/app.db.
process.env.DATA_DIR = fs.mkdtempSync(path.join(os.tmpdir(), 'hs-olt-'));

const { db } = require('../src/db');
const {
  TelnetSession,
  testOlt,
  syncOlt,
  parseOnuTable,
  parseMacTable,
  ifaceToPon,
  encodeOid,
  decodeOid,
  buildSnmpPacket,
  decodeSnmpResponse
} = require('../src/olt');

// --------------------------------------------------------------- SNMP BER

function berLength(len) {
  if (len < 0x80) return Buffer.from([len]);
  const bytes = [];
  let n = len;
  while (n > 0) {
    bytes.unshift(n & 0xff);
    n >>= 8;
  }
  return Buffer.from([0x80 | bytes.length, ...bytes]);
}

function tlv(tag, value) {
  return Buffer.concat([Buffer.from([tag]), berLength(value.length), value]);
}

function berInt(value) {
  return tlv(0x02, Buffer.from([value]));
}

test('SNMP OID encode/decode round-trips standard and long OIDs', () => {
  for (const oid of ['1.3.6.1.2.1.1.1.0', '1.3.6.1.2.1.17.7.1.2.2.1.2.602.236.117.12.222.38.60']) {
    assert.equal(decodeOid(encodeOid(oid).subarray(2)), oid);
  }
});

test('SNMP response decoder extracts request id and varbind values', () => {
  const varbind = tlv(
    0x30,
    Buffer.concat([
      encodeOid('1.3.6.1.2.1.1.1.0'),
      tlv(0x04, Buffer.from('Huawei MA5608T GPON OLT'))
    ])
  );
  const pdu = tlv(
    0xa2,
    Buffer.concat([berInt(42), berInt(0), berInt(0), tlv(0x30, varbind)])
  );
  const packet = tlv(0x30, Buffer.concat([berInt(1), tlv(0x04, Buffer.from('public')), pdu]));
  const decoded = decodeSnmpResponse(packet);
  assert.equal(decoded.requestId, 42);
  assert.equal(decoded.errorStatus, 0);
  assert.equal(decoded.varbinds[0].oid, '1.3.6.1.2.1.1.1.0');
  assert.match(decoded.varbinds[0].value, /MA5608T/);
});

test('SNMP request packet carries the community and OID', () => {
  const packet = buildSnmpPacket('secret', 0xa0, 7, ['1.3.6.1.2.1.1.1.0']);
  assert.ok(packet.length > 20);
  assert.ok(packet.includes(Buffer.from('secret')));
  assert.ok(packet.includes(encodeOid('1.3.6.1.2.1.1.1.0')));
});

// ----------------------------------------------------------------- parsers

test('ONU parser handles Huawei-style columns (PON, index, serial, state, RX)', () => {
  const text = `
  PON port    ONU ID   SN                State     Rx power
  0/1/1       1        48575443A1B2C3D4  online    -19.4 dBm
  0/1/1       2        ZTEGC1A2B3C4      offline   -
  gpon-onu_1/1/2:5    ALCLB2C3D4E5F6    online    850m
  `;
  const rows = parseOnuTable(text);
  assert.ok(rows.length >= 3);
  const first = rows.find((r) => r.serial === '48575443A1B2C3D4');
  assert.ok(first);
  assert.equal(first.pon_port, '0/1/1');
  assert.equal(first.onu_index, '1');
  assert.equal(first.status, 'online');
  assert.equal(first.rx_power, '-19.4');
  assert.equal(rows.find((r) => r.serial === 'ZTEGC1A2B3C4').status, 'offline');
  const third = rows.find((r) => r.serial === 'ALCLB2C3D4E5F6');
  assert.ok(third);
  assert.equal(third.pon_port, '1/1/2');
  assert.equal(third.onu_index, '5');
});

test('MAC table parser maps MAC, VLAN and PON/ONU interface', () => {
  const text = `
  VLAN  MAC                TYPE     PORT
  602   EC:75:0C:DE:26:3C  DYNAMIC  gpon-onu_1/1/1:1
  602   54:8C:A0:D8:52:01  STATIC   gpon-onu_1/1/2:5
  `;
  const rows = parseMacTable(text);
  assert.equal(rows.length, 2);
  assert.equal(rows[0].mac, 'EC:75:0C:DE:26:3C');
  assert.equal(rows[0].vlan, '602');
  assert.equal(rows[0].interface, 'gpon-onu_1/1/1:1');
});

test('ifaceToPon extracts PON port and ONU index', () => {
  assert.deepEqual(ifaceToPon('gpon-onu_1/1/2:5'), { pon_port: '1/1/2', onu_index: '5' });
  assert.deepEqual(ifaceToPon('0/1/1'), { pon_port: '0/1/1', onu_index: '' });
  assert.deepEqual(ifaceToPon(''), { pon_port: '', onu_index: '' });
});

// ------------------------------------------------------------------ telnet

test('OLT sync stores ONUs/MACs and attributes clients to the linked AP', async () => {
  const server = net.createServer((socket) => {
    let stage = 'user';
    let pending = '';
    socket.write('Login:');
    socket.on('data', (chunk) => {
      pending += chunk.toString('utf8');
      const lines = pending.split(/\r?\n/);
      pending = lines.pop();
      for (const line of lines) {
        if (stage === 'user') {
          stage = 'pass';
          socket.write('Password:');
        } else if (stage === 'pass') {
          stage = 'shell';
          socket.write('OLT#');
        } else if (/show version/i.test(line)) {
          socket.write('ZTE C320 GPON OLT\r\nOLT#');
        } else if (/show gpon onu state/i.test(line)) {
          socket.write(
            'PON 1/1/1\r\n  1  ZTEGC1A2B3C4  online  -18.2 dBm  820m\r\nOLT#'
          );
        } else if (/show mac/i.test(line)) {
          socket.write(
            'VLAN 602  EC:75:0C:DE:26:3C  DYNAMIC  gpon-onu_1/1/1:1\r\nOLT#'
          );
        } else {
          socket.write('OLT#');
        }
      }
    });
    socket.on('error', () => {});
  });
  await new Promise((resolve) => server.listen(0, '127.0.0.1', resolve));
  const port = server.address().port;

  try {
    const routerId = Number(
      db.run(
        `INSERT INTO routers (name, host, api_port, username, password, enabled, status)
         VALUES ('OLT test router', '10.0.0.1', 8728, 'admin', 'x', 1, 'online')`
      ).lastInsertRowid
    );
    const oltId = Number(
      db.run(
        `INSERT INTO olts (name, brand, model, router_id, host, protocol, port, username, password,
           community, snmp_port, onu_command, mac_command, sync_interval, enabled, status)
         VALUES ('OLT test', 'ZTE', 'C320', ?, '127.0.0.1', 'telnet', ?, 'admin', 'secret',
           'public', 161, 'show gpon onu state', 'show mac', 30, 1, 'unknown')`,
        routerId,
        port
      ).lastInsertRowid
    );
    const apId = Number(
      db.run(
        `INSERT INTO aps (router_id, name, interface, ip, auto, enabled, status, olt_id, pon_port, onu_serial, onu_index)
         VALUES (?, 'AP at PON 1', 'vlan602-test', '10.21.0.20', 0, 1, 'online', ?, '1/1/1', 'ZTEGC1A2B3C4', '1')`,
        routerId,
        oltId
      ).lastInsertRowid
    );
    db.run(
      `INSERT INTO devices (mac, hostname, ip, router_id, online, last_seen)
       VALUES ('EC:75:0C:DE:26:3C', 'test-phone', '10.21.0.30', ?, 1, ?)`,
      routerId,
      db.now()
    );

    const result = await syncOlt(oltId);
    assert.equal(result.ok, true, result.error);
    assert.equal(result.onus, 1);
    assert.equal(result.macs, 1);
    assert.equal(result.linked, 1);
    assert.equal(result.attributed, 1);

    const olt = db.get('SELECT * FROM olts WHERE id = ?', oltId);
    assert.equal(olt.status, 'online');
    assert.match(olt.sys_descr, /ZTE/);

    const onu = db.get('SELECT * FROM olt_onus WHERE olt_id = ?', oltId);
    assert.equal(onu.ap_id, apId);
    assert.equal(onu.serial, 'ZTEGC1A2B3C4');
    assert.equal(onu.status, 'online');

    const ap = db.get('SELECT * FROM aps WHERE id = ?', apId);
    assert.equal(ap.clients, 1);
    const device = db.get("SELECT * FROM devices WHERE mac = 'EC:75:0C:DE:26:3C'");
    assert.equal(device.ap_id, apId);

    await syncOlt(oltId);
    assert.equal(db.get('SELECT COUNT(*) AS c FROM olt_onus WHERE olt_id = ?', oltId).c, 1);
    assert.equal(db.get('SELECT COUNT(*) AS c FROM olt_macs WHERE olt_id = ?', oltId).c, 1);
    assert.ok(db.get("SELECT COUNT(*) AS c FROM events WHERE type = 'olt-sync'").c >= 2);
  } finally {
    server.close();
  }
});

test('Telnet session logs in and runs an OLT command', async () => {
  const server = net.createServer((socket) => {
    let stage = 'user';
    let pending = '';
    socket.write('Login:');
    socket.on('data', (chunk) => {
      pending += chunk.toString('utf8');
      const lines = pending.split(/\r?\n/);
      pending = lines.pop();
      for (const line of lines) {
        if (stage === 'user') {
          stage = 'pass';
          socket.write('Password:');
        } else if (stage === 'pass') {
          stage = 'shell';
          socket.write('OLT#');
        } else if (/show gpon onu state/i.test(line)) {
          socket.write(
            'PON 0/1/1\n  1  ZTEGC1A2B3C4  online  -18.2 dBm  820m\nOLT#'
          );
        } else {
          socket.write('OLT#');
        }
      }
    });
    socket.on('error', () => {});
  });
  await new Promise((resolve) => server.listen(0, '127.0.0.1', resolve));
  const port = server.address().port;
  const session = await TelnetSession.connect({ host: '127.0.0.1', port, timeout: 4000 });
  try {
    await session.login({ username: 'admin', password: 'secret' });
    const output = await session.run('show gpon onu state', 250, 4000);
    assert.match(output, /ZTEGC1A2B3C4/);
    const rows = parseOnuTable(output);
    assert.ok(rows.some((r) => r.serial === 'ZTEGC1A2B3C4' && r.status === 'online'));
  } finally {
    session.close();
    server.close();
  }
});
