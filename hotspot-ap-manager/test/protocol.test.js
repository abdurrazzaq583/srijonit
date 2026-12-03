'use strict';
/**
 * Protocol tests for the dependency-free RouterOS client.
 *
 * A tiny in-process fake router speaks the RouterOS API wire protocol, so the
 * client's login (modern + legacy challenge), sentence parsing and error
 * handling are verified without any hardware.
 *
 *   node --test test/
 */

const test = require('node:test');
const assert = require('node:assert');
const net = require('node:net');
const crypto = require('node:crypto');

const { RouterOSConnection, snapshot, rebootDevice } = require('../src/routeros');

// ---------------------------------------------------------------- encoding

function encLen(len) {
  if (len < 0x80) return Buffer.from([len]);
  if (len < 0x4000) {
    const v = len | 0x8000;
    return Buffer.from([(v >> 8) & 0xff, v & 0xff]);
  }
  if (len < 0x200000) {
    const v = len | 0xc00000;
    return Buffer.from([(v >> 16) & 0xff, (v >> 8) & 0xff, v & 0xff]);
  }
  const v = len | 0xe0000000;
  return Buffer.from([(v >>> 24) & 0xff, (v >> 16) & 0xff, (v >> 8) & 0xff, v & 0xff]);
}

function encode(words) {
  const parts = words.map((w) => {
    const b = Buffer.from(String(w), 'utf8');
    return Buffer.concat([encLen(b.length), b]);
  });
  parts.push(Buffer.from([0]));
  return Buffer.concat(parts);
}

function decodeBuffer(buffer) {
  const sentences = [];
  let offset = 0;
  for (;;) {
    const words = [];
    let complete = false;
    for (;;) {
      if (offset >= buffer.length) return { sentences, rest: buffer.subarray(offset) };
      const b = buffer[offset];
      let len;
      let bytes;
      if ((b & 0x80) === 0) {
        len = b;
        bytes = 1;
      } else if ((b & 0xc0) === 0x80) {
        len = ((b & 0x3f) << 8) + buffer[offset + 1];
        bytes = 2;
      } else if ((b & 0xe0) === 0xc0) {
        len = ((b & 0x1f) << 16) + (buffer[offset + 1] << 8) + buffer[offset + 2];
        bytes = 3;
      } else {
        len = ((b & 0x0f) << 24) + (buffer[offset + 1] << 16) + (buffer[offset + 2] << 8) + buffer[offset + 3];
        bytes = 4;
      }
      offset += bytes;
      if (len === 0) {
        complete = true;
        break;
      }
      words.push(buffer.subarray(offset, offset + len).toString('utf8'));
      offset += len;
    }
    if (!complete) return { sentences, rest: buffer.subarray(offset) };
    sentences.push(words);
  }
}

// -------------------------------------------------------------- fake router

function startFakeRouter({ legacy = false, failLease = false } = {}) {
  const state = { commands: [], legacyStep: 0, rebooted: false };
  const password = 'secret123';
  const challenge = Buffer.from('0123456789abcdef0123456789abcdef', 'hex');

  const server = net.createServer((socket) => {
    let buffer = Buffer.alloc(0);
    const reply = (words) => {
      if (socket.destroyed) return;
      try {
        socket.write(encode(words));
      } catch {
        /* client already closed the socket */
      }
    };
    socket.on('error', () => {});

    socket.on('data', (chunk) => {
      buffer = Buffer.concat([buffer, chunk]);
      const { sentences, rest } = decodeBuffer(buffer);
      buffer = rest;
      for (const words of sentences) {
        state.commands.push(words[0]);
        const cmd = words[0];
        if (cmd === '/login') {
          if (legacy && state.legacyStep === 0) {
            state.legacyStep = 1;
            return reply(['!done', '=ret=' + challenge.toString('hex')]);
          }
          if (legacy) {
            const md5 = crypto.createHash('md5');
            md5.update(Buffer.concat([Buffer.from([0]), Buffer.from(password, 'utf8'), challenge]));
            const expected = '00' + md5.digest('hex');
            const got = words.find((w) => w.startsWith('=password='));
            if (got !== '=password=' + expected) {
              return reply(['!trap', '=message=cannot log in']);
            }
          }
          return reply(['!done']);
        }
        if (cmd === '/system/resource/print') {
          reply(['!re', '=version=7.15.3', '=board-name=RB4011iGS+', '=uptime=1w2d3h', '=cpu-load=12', '=free-memory=1000000', '=total-memory=2000000']);
          return reply(['!done']);
        }
        if (cmd === '/system/identity/print') {
          reply(['!re', '=name=TestRouter']);
          return reply(['!done']);
        }
        if (cmd === '/system/reboot') {
          // A real AP drops the API socket while rebooting, usually with no reply.
          state.rebooted = true;
          socket.destroy();
          return;
        }
        if (cmd === '/ip/dhcp-server/lease/print') {
          if (failLease) return reply(['!trap', '=message=timeout']);
          reply(['!re', '=address=162.10.10.132', '=mac-address=90:B1:44:7A:F4:A5', '=host-name=S-M-Faruk-s-M3I', '=server=dhcp1', '=status=bound', '=dynamic=true', '=last-seen=1m20s']);
          reply(['!re', '=address=162.10.10.4', '=mac-address=EC:75:0C:DE:26:3C', '=host-name=TL-WR840N', '=server=dhcp1', '=status=bound', '=dynamic=false', '=comment=Shapla 301']);
          return reply(['!done']);
        }
        if (cmd === '/ip/arp/print') {
          reply(['!re', '=address=162.10.10.132', '=mac-address=90:B1:44:7A:F4:A5', '=interface=ether3_Hotspot', '=dynamic=true']);
          return reply(['!done']);
        }
        if (cmd === '/ip/hotspot/active/print') {
          reply(['!re', '=user=sm-faruk-30d', '=address=162.10.10.132', '=mac-address=90:B1:44:7A:F4:A5', '=uptime=1h2m', '=bytes-in=1024', '=bytes-out=2048', '=login-by=mac']);
          return reply(['!done']);
        }
        if (cmd === '/interface/print') {
          reply(['!re', '=name=ether3_Hotspot', '=type=ether', '=running=true', '=disabled=false', '=mac-address=2C:C8:1B:00:00:01']);
          return reply(['!done']);
        }
        if (cmd === '/ip/hotspot/print') {
          reply(['!re', '=name=hs-ether3', '=interface=ether3_Hotspot', '=profile=hsprof1']);
          return reply(['!done']);
        }
        if (cmd === '/ip/hotspot/host/print') {
          reply(['!re', '=mac-address=90:B1:44:7A:F4:A5', '=address=162.10.10.132', '=interface=ether3_Hotspot', '=bytes-in=1024', '=bytes-out=2048']);
          return reply(['!done']);
        }
        if (cmd === '/interface/wireless/registration-table/print') {
          return reply(['!done']);
        }
        if (cmd === '/interface/wifi/registration-table/print') {
          return reply(['!done']);
        }
        return reply(['!trap', '=message=no such command']);
      }
    });
  });

  return new Promise((resolve) => {
    server.listen(0, '127.0.0.1', () => {
      const { port } = server.address();
      resolve({
        port,
        state,
        close: () => new Promise((r) => server.close(r))
      });
    });
  });
}

// ------------------------------------------------------------------- tests

test('modern login and print parsing', async () => {
  const fake = await startFakeRouter();
  const conn = await RouterOSConnection.connect({
    host: '127.0.0.1',
    port: fake.port,
    username: 'admin',
    password: 'secret123'
  });
  const rows = await conn.print('/ip/dhcp-server/lease');
  conn.close();
  await fake.close();

  assert.equal(rows.length, 2);
  assert.equal(rows[0].address, '162.10.10.132');
  assert.equal(rows[0]['mac-address'], '90:B1:44:7A:F4:A5');
  assert.equal(rows[1].comment, 'Shapla 301');
  assert.ok(fake.state.commands.includes('/login'));
});

test('legacy challenge login (RouterOS < 6.43)', async () => {
  const fake = await startFakeRouter({ legacy: true });
  const conn = await RouterOSConnection.connect({
    host: '127.0.0.1',
    port: fake.port,
    username: 'admin',
    password: 'secret123'
  });
  const rows = await conn.print('/system/resource');
  conn.close();
  await fake.close();

  assert.equal(rows[0].version, '7.15.3');
  assert.equal(fake.state.legacyStep, 1);
});

test('wrong password surfaces a router trap', async () => {
  const fake = await startFakeRouter({ legacy: true });
  await assert.rejects(
    RouterOSConnection.connect({ host: '127.0.0.1', port: fake.port, username: 'admin', password: 'nope' }),
    /cannot log in/
  );
  await fake.close();
});

test('snapshot() assembles the full monitoring payload', async () => {
  const fake = await startFakeRouter();
  const conn = await RouterOSConnection.connect({ host: '127.0.0.1', port: fake.port, username: 'admin', password: 'secret123' });
  const snap = await snapshot(conn);
  conn.close();
  await fake.close();

  assert.equal(snap.identity, 'TestRouter');
  assert.equal(snap.version, '7.15.3');
  assert.equal(snap.leases.length, 2);
  assert.equal(snap.leases[0].mac, '90:B1:44:7A:F4:A5');
  assert.equal(snap.arp[0].interface, 'ether3_Hotspot');
  assert.equal(snap.activeUsers[0].user, 'sm-faruk-30d');
  assert.equal(snap.activeUsers[0].bytesOut, 2048);
  assert.equal(snap.interfaces[0].running, true);
  assert.equal(snap.hotspotServers[0].interface, 'ether3_Hotspot');
  assert.equal(snap.cpuLoad, 12);
});

test('missing optional tables do not break the snapshot', async () => {
  const fake = await startFakeRouter();
  // wifi + wireless registration tables answer with !done only (empty)
  const conn = await RouterOSConnection.connect({ host: '127.0.0.1', port: fake.port, username: 'admin', password: 'secret123' });
  const snap = await snapshot(conn);
  conn.close();
  await fake.close();
  assert.deepEqual(snap.wifi, []);
});

test('a failed lease read aborts the snapshot instead of wiping devices', async () => {
  const fake = await startFakeRouter({ failLease: true });
  const conn = await RouterOSConnection.connect({ host: '127.0.0.1', port: fake.port, username: 'admin', password: 'secret123' });
  await assert.rejects(snapshot(conn), /Could not read \/ip\/dhcp-server\/lease/);
  conn.close();
  await fake.close();
});

test('rebootDevice reboots a MikroTik AP even when the socket drops', async () => {
  const fake = await startFakeRouter();
  const result = await rebootDevice({
    host: '127.0.0.1',
    port: fake.port,
    username: 'admin',
    password: 'secret123'
  });
  assert.equal(result.ok, true);
  assert.equal(result.identity, 'TestRouter');
  assert.ok(fake.state.commands.includes('/system/reboot'));
  assert.equal(fake.state.rebooted, true);
  await fake.close();
});
