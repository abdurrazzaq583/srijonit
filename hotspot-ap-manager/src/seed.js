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
    // No demo routers are seeded any more: only real MikroTik devices added by
    // the operator (via the UI or API) are tracked. Previously this block
    // created three fake hotspots for exploration.
    console.log('[seed] no routers present — add your MikroTik from the dashboard');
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
