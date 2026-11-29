'use strict';
/**
 * Seeds the demo environment: three MikroTik hotspots (two live, one offline),
 * hotspot packages and default settings. Safe to run repeatedly.
 */

const crypto = require('node:crypto');
const { db } = require('./db');

function hashPassword(password, salt = crypto.randomBytes(16).toString('hex')) {
  const hash = crypto.scryptSync(password, salt, 64).toString('hex');
  return { salt, hash };
}

function seed() {
  const routerCount = db.get('SELECT COUNT(*) AS c FROM routers').c;
  if (routerCount === 0) {
    const routers = [
      {
        name: 'Blac Radius1 Branch',
        location: 'Blac Radius1 Branch',
        type: 'both',
        host: 'vpn.torongo.app',
        api_port: 50001,
        username: 'black',
        password: 'demo-password',
        radius_secret: 'torongo@secret',
        radius_server: '188.42.81.135',
        sync_interval: 1
      },
      {
        name: 'Main Branch Hotspot',
        location: 'Main Bar, Dhaka',
        type: 'hotspot',
        host: '10.10.0.1',
        api_port: 8728,
        username: 'apiuser',
        password: 'demo-password',
        radius_secret: 'mainsecret',
        radius_server: '188.42.81.135',
        sync_interval: 1
      },
      {
        name: 'Annex Rooftop AP',
        location: 'Annex Building — 2 No Bar',
        type: 'hotspot',
        host: 'offline.annex-ap.local',
        api_port: 8728,
        username: 'apiuser',
        password: 'demo-password',
        radius_secret: 'annessecret',
        radius_server: '188.42.81.135',
        sync_interval: 5
      }
    ];

    for (const r of routers) {
      const res = db.run(
        `INSERT INTO routers (name, location, type, host, api_port, api_ssl, username, password,
           radius_secret, radius_server, radius_auth_port, radius_acct_port, coa_port, sync_interval, enabled, demo, status)
         VALUES (?, ?, ?, ?, ?, 0, ?, ?, ?, ?, 2812, 2813, 4799, ?, 1, 1, 'unknown')`,
        r.name,
        r.location,
        r.type,
        r.host,
        r.api_port,
        r.username,
        r.password,
        r.radius_secret,
        r.radius_server,
        r.sync_interval
      );
      const id = Number(res.lastInsertRowid);
      // Manually added APs on the unreachable site, so offline APs are visible.
      if (r.name === 'Annex Rooftop AP') {
        db.run(
          "INSERT INTO aps (router_id, name, interface, location, model, mac, auto, enabled, status, clients) VALUES (?, 'Annex-Ground-Floor', 'ether2_Hotspot', 'Annex — ground floor', 'TL-WR840N', 'EC:75:0C:AA:11:02', 0, 1, 'offline', 0)"
          , id
        );
        db.run(
          "INSERT INTO aps (router_id, name, interface, location, model, mac, auto, enabled, status, clients) VALUES (?, 'Annex-Rooftop', 'wlan1', 'Annex — rooftop', 'deco-M4R', '28:87:BA:3D:94:51', 0, 1, 'offline', 0)"
          , id
        );
      }
    }
    console.log('[seed] 3 demo routers created');
  }

  const pkgCount = db.get('SELECT COUNT(*) AS c FROM packages').c;
  if (pkgCount === 0) {
    const packages = [
      ['1 Hour Trial', 0, '1 Hour', '3 Mbps', 1, 0, 'Free trial for new devices'],
      ['Daily 10Mbps', 20, '1 Day', '10 Mbps', 1, 1, '24 hour unlimited'],
      ['Weekly 15Mbps', 100, '7 Days', '15 Mbps', 2, 0, '7 days, 2 devices'],
      ['Monthly 20Mbps', 350, '30 Days', '20 Mbps', 3, 0, 'Best value monthly pack'],
      ['Monthly 30Mbps', 600, '30 Days', '30 Mbps', 4, 0, 'Premium monthly pack']
    ];
    for (const [name, price, duration, speed, devices, popular, description] of packages) {
      db.run(
        'INSERT INTO packages (name, price, duration, speed, devices, popular, description) VALUES (?, ?, ?, ?, ?, ?, ?)',
        name,
        price,
        duration,
        speed,
        devices,
        popular,
        description
      );
    }
    console.log('[seed] 5 hotspot packages created');
  }

  if (!db.getSetting('auth')) {
    const admin = process.env.ADMIN_USER || 'admin';
    const pass = process.env.ADMIN_PASSWORD || 'admin123';
    const { salt, hash } = hashPassword(pass);
    db.setSetting('auth', { username: admin, salt, hash });
    console.log(`[seed] admin account: ${admin} / ${pass}`);
  }

  if (!db.getSetting('portal')) {
    db.setSetting('portal', {
      enabled: true,
      brand: 'Smart Link WiFi',
      headline: 'Welcome! Choose a package to get online.',
      defaultPackageId: null,
      returnUserRule: 'same',
      showTrial: true
    });
  }

  if (!db.getSetting('general')) {
    db.setSetting('general', {
      company: 'Smart Link WiFi',
      supportPhone: '+880 1700-000000',
      currency: 'BDT',
      defaultSyncInterval: 5,
      retentionDays: 90
    });
  }
}

if (require.main === module) {
  seed();
  console.log('[seed] done');
}

module.exports = { seed, hashPassword };
