'use strict';
/**
 * Demo data source.
 *
 * Routers flagged `demo = 1` never touch the network. The sync engine calls
 * `demoSnapshot(router)` and receives a payload shaped exactly like the one
 * produced by `routeros.snapshot()`, so every screen works without hardware.
 *
 * The device pool below mirrors a real MikroTik hotspot (same hostnames, MACs,
 * ports and comments as a live DHCP lease table) so the UI looks realistic.
 */

const state = new Map();

function rnd(min, max) {
  return Math.floor(Math.random() * (max - min + 1)) + min;
}

function pick(arr) {
  return arr[rnd(0, arr.length - 1)];
}

function uptimeString(minutes) {
  const d = Math.floor(minutes / 1440);
  const h = Math.floor((minutes % 1440) / 60);
  const m = minutes % 60;
  if (d > 0) return `${d}d${String(h).padStart(2, '0')}:${String(m).padStart(2, '0')}:00`;
  return `${String(h).padStart(2, '0')}:${String(m).padStart(2, '0')}:${String(rnd(0, 59)).padStart(2, '0')}`;
}

const POOL_MAIN = [
  { ip: '162.10.10.4', mac: 'EC:75:0C:DE:26:3C', host: 'TL-WR840N', version: 'MSFT 5.0', port: 'ether3_Hotspot', type: 'static', comment: 'Shapla 301' },
  { ip: '162.10.10.11', mac: '98:03:8E:EF:39:34', host: 'deco-M4R', version: 'dslforum.org', port: 'ether2_Hotspot', type: 'static', comment: 'Main Bar' },
  { ip: '162.10.10.246', mac: '28:87:BA:3D:94:50', host: 'deco-M4R', version: 'udhcp1.22.1', port: 'ether5_Hotspot', type: 'static', comment: '2 No Bar' },
  { ip: '162.10.10.29', mac: '8C:90:2D:74:DD:54', host: 'deco-M4R', version: 'dslforum.org', port: 'ether4_Hotspot', type: 'static', comment: '3 No Bar' },
  { ip: '162.10.10.13', mac: '98:25:4A:85:42:B6', host: 'TL-WR840N', version: 'MSFT 5.0', port: 'ether3_Hotspot', type: 'static', comment: 'Adv. Komol' },
  { ip: '162.10.10.132', mac: '90:B1:44:7A:F4:A5', host: 'S-M-Faruk-s-M3I', version: 'android-dhcp-12', port: 'ether3_Hotspot', type: 'dynamic', comment: '' },
  { ip: '162.10.10.135', mac: 'DE:83:85:1F:C0:B2', host: 'Advocate-Omar', version: 'android-dhcp-14', port: 'ether3_Hotspot', type: 'dynamic', comment: '' },
  { ip: '162.10.10.202', mac: 'AA:E9:CE:B0:99:77', host: '', version: 'android-dhcp-12', port: 'ether2_Hotspot', type: 'dynamic', comment: '' },
  { ip: '162.10.10.208', mac: 'FC:F8:AE:DA:D6:57', host: 'USER-PC', version: 'MSFT 5.0', port: 'ether3_Hotspot', type: 'dynamic', comment: '' },
  { ip: '162.10.10.215', mac: 'F6:04:29:C3:E1:69', host: 'Infinix-SMART-6', version: 'android-dhcp-11', port: 'ether2_Hotspot', type: 'dynamic', comment: '' },
  { ip: '162.10.10.220', mac: '2A:45:4A:60:6E:11', host: 'OnePlus-Nord-CE-2-Lite-5G', version: 'android-dhcp-14', port: 'ether4_Hotspot', type: 'dynamic', comment: '' },
  { ip: '162.10.10.187', mac: '26:62:71:B8:90:A3', host: 'Redmi-Note-11', version: 'android-dhcp-13', port: 'ether2_Hotspot', type: 'dynamic', comment: '' },
  { ip: '162.10.10.221', mac: 'A6:9E:12:E7:D8:EB', host: 'realme-C21Y', version: 'android-dhcp-11', port: 'ether3_Hotspot', type: 'dynamic', comment: '' },
  { ip: '162.10.10.223', mac: '72:47:B7:4F:86:D0', host: 'HONOR-90', version: 'android-dhcp-15', port: 'ether3_Hotspot', type: 'dynamic', comment: '' },
  { ip: '162.10.10.178', mac: 'E2:7C:27:6C:24:92', host: 'OPPO-F9-Pro', version: 'android-dhcp-10', port: 'ether4_Hotspot', type: 'dynamic', comment: '' },
  { ip: '162.10.10.189', mac: '22:EE:2F:C5:32:0C', host: 'realme-C35', version: 'android-dhcp-13', port: 'ether4_Hotspot', type: 'dynamic', comment: '' },
  { ip: '162.10.10.196', mac: 'B8:27:EB:4A:11:02', host: 'RaspberryPi-Reception', version: 'dhcpcd-9.4.1', port: 'ether2_Hotspot', type: 'dynamic', comment: '' },
  { ip: '162.10.10.41', mac: '0C:0E:A6:33:19:7B', host: 'Samsung-Galaxy-A14', version: 'android-dhcp-13', port: 'wlan1', type: 'dynamic', comment: '' }
];

const POOL_ANNEX = [
  { ip: '162.20.4.12', mac: '3C:5A:B4:11:22:33', host: 'DESKTOP-9F3K2', version: 'MSFT 5.0', port: 'ether2_Hotspot', type: 'static', comment: 'Annex Office PC' },
  { ip: '162.20.4.18', mac: 'F4:F5:D8:77:01:AA', host: 'Android-TV-Annex', version: 'dslforum.org', port: 'ether3_Hotspot', type: 'dynamic', comment: '' },
  { ip: '162.20.4.25', mac: 'D8:3A:DD:0B:44:19', host: 'Sonoff-Bar', version: 'ESP-12F', port: 'ether3_Hotspot', type: 'dynamic', comment: '' },
  { ip: '162.20.4.31', mac: '64:B4:73:1C:8E:50', host: 'Xiaomi-13T', version: 'android-dhcp-13', port: 'ether2_Hotspot', type: 'dynamic', comment: '' },
  { ip: '162.20.4.44', mac: '9C:3A:AF:22:65:8B', host: 'Galaxy-S23', version: 'android-dhcp-14', port: 'ether2_Hotspot', type: 'dynamic', comment: '' },
  { ip: '162.20.4.52', mac: '50:02:91:AB:31:7F', host: 'iPhone-14', version: 'iPhone-OS', port: 'wlan1', type: 'dynamic', comment: '' },
  { ip: '162.20.4.60', mac: '44:65:0D:9F:20:12', host: 'Echo-Dot-Annex', version: 'Amazon', port: 'ether3_Hotspot', type: 'dynamic', comment: '' }
];

const POOLS = { 1: POOL_MAIN, 2: POOL_ANNEX, 3: POOL_ANNEX };

const INTERFACES = {
  1: ['ether2_Hotspot', 'ether3_Hotspot', 'ether4_Hotspot', 'ether5_Hotspot', 'wlan1'],
  2: ['ether2_Hotspot', 'ether3_Hotspot', 'wlan1'],
  3: ['ether2_Hotspot', 'ether3_Hotspot']
};

const HOTSPOT_USERNAMES = ['sm-faruk-30d', 'adv-omar-7d', 'user-pc-1d', 'realme-c21y-1d', 'honor-90-30d', 'guest-1h'];

function poolFor(router) {
  return POOLS[router.id] || POOL_MAIN;
}

function getState(router) {
  if (!state.has(router.id)) {
    const pool = poolFor(router);
    state.set(router.id, {
      devices: pool.map((d, idx) => ({
        ...d,
        user: idx < 5 ? HOTSPOT_USERNAMES[idx % HOTSPOT_USERNAMES.length] : '',
        online: Math.random() > 0.15,
        since: rnd(1, 400),
        bytesIn: rnd(1000, 900000),
        bytesOut: rnd(5000, 4000000),
        signal: -rnd(38, 82),
        leaseState: Math.random() > 0.9 ? 'offered' : 'bound'
      })),
      tick: 0
    });
  }
  return state.get(router.id);
}

function demoSnapshot(router) {
  // A router whose host starts with "offline." simulates an unreachable device
  // so the offline detection / alerting path can be demonstrated.
  if (/^offline\./i.test(router.host || '')) {
    throw new Error('connect ETIMEDOUT ' + router.host + ':' + router.api_port);
  }
  const st = getState(router);
  st.tick += 1;

  // Gentle churn: a device flips online/offline now and then.
  if (st.tick % 3 === 0) {
    const d = pick(st.devices);
    if (d.online && Math.random() > 0.6) d.online = false;
    else if (!d.online && Math.random() > 0.5) d.online = true;
  }

  const ifaces = INTERFACES[router.id] || INTERFACES[1];
  // Hotspot subscribers are logged in, therefore always online in the demo.
  for (const d of st.devices) if (d.user) d.online = true;
  const online = st.devices.filter((d) => d.online);

  const arp = online.map((d) => ({ address: d.ip, mac: d.mac, interface: d.port, dynamic: d.type === 'dynamic', invalid: false, published: false }));

  const leases = st.devices.map((d) => ({
    address: d.ip,
    mac: d.mac,
    hostname: d.host || '',
    version: d.version || '',
    server: 'dhcp1',
    status: d.online ? d.leaseState : 'waiting',
    dynamic: d.type === 'dynamic',
    blocked: false,
    comment: d.comment || '',
    lastSeen: `${rnd(1, 4)}m${rnd(1, 59)}s`,
    expiresAfter: d.type === 'static' ? `${rnd(1, 4)}m${rnd(1, 59)}s` : `${rnd(5, 59)}m${rnd(1, 59)}s`
  }));

  const activeUsers = online
    .filter((d) => d.user)
    .map((d) => ({
      user: d.user,
      address: d.ip,
      mac: d.mac,
      uptime: uptimeString(rnd(2, 300)),
      bytesIn: rnd(50000, 90000000),
      bytesOut: rnd(500000, 400000000),
      loginBy: pick(['mac', 'http-chap', 'trial']),
      server: 'hotspot1',
      interface: d.port
    }));

  const wifi = online
    .filter((d) => d.port === 'wlan1')
    .map((d) => ({
      mac: d.mac,
      interface: 'wlan1',
      signal: `${d.signal}dBm`,
      txRate: `${rnd(24, 300)}Mbps`,
      rxRate: `${rnd(24, 300)}Mbps`,
      uptime: uptimeString(d.since)
    }));

  const now = new Date();
  const bootMinutes = 60 * 24 * rnd(2, 20) + rnd(0, 1440);

  return {
    identity: router.identity || router.name.replace(/[^A-Za-z0-9]/g, '-'),
    version: pick(['7.15.3', '7.16.1', '6.49.13']),
    board: pick(['CCR1009-7G-1C-1S+', 'RB4011iGS+', 'hEX S', 'CRS328-24P-4S+']),
    uptime: uptimeString(bootMinutes),
    cpuLoad: rnd(3, 38),
    freeMem: rnd(300, 1200) * 1024 * 1024,
    totalMem: 2048 * 1024 * 1024,
    interfaces: ifaces.map((name, idx) => ({
      name,
      type: name.startsWith('wlan') ? 'wlan' : 'ether',
      running: idx === ifaces.length - 1 ? Math.random() > 0.25 : true,
      disabled: false,
      mac: `2C:C8:1B:${String(10 + idx).padStart(2, '0')}:${String(rnd(10, 99))}:${String(rnd(10, 99))}`,
      comment: name.startsWith('wlan') ? 'Rooftop AP' : 'Hotspot port'
    })),
    hotspotServers: ifaces.map((name) => ({ name: `hs-${name}`, interface: name, profile: 'hsprof1', disabled: false })),
    leases,
    arp,
    activeUsers,
    hosts: online.map((d) => ({
      mac: d.mac,
      address: d.ip,
      interface: d.port,
      uptime: uptimeString(d.since),
      bytesIn: d.bytesIn,
      bytesOut: d.bytesOut,
      hostname: d.host || ''
    })),
    wifi,
    _demo: true,
    _at: now.toISOString()
  };
}

module.exports = { demoSnapshot };
