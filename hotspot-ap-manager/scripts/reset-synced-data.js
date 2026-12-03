'use strict';
/**
 * Wipe all synced/operational data but KEEP the MikroTik routers.
 *
 * Clears: access points, devices, sessions, ARP entries, active Hotspot users,
 * events and billing orders. Keeps: routers (credentials/settings), packages,
 * app settings and the admin login. Automatic sync is paused afterwards so the
 * tables stay empty until you press Sync manually.
 *
 * A consistent snapshot of the database is written to data/backups/ first.
 *
 * Usage:  node scripts/reset-synced-data.js
 *         node scripts/reset-synced-data.js --keep-orders   (billing orders stay)
 *
 * Stop the app first, or expect it to keep serving stale numbers until restart.
 */
const fs = require('node:fs');
const path = require('node:path');
const { db } = require('../src/db');

const keepOrders = process.argv.includes('--keep-orders');
const BACKUP_DIR = path.join(__dirname, '..', 'data', 'backups');
fs.mkdirSync(BACKUP_DIR, { recursive: true });

const tables = ['sessions', 'devices', 'arp_entries', 'hotspot_users', 'events', 'aps'];
if (!keepOrders) tables.push('orders');

const count = (table) => db.get(`SELECT COUNT(*) AS c FROM ${table}`).c;
const before = Object.fromEntries(['routers', ...tables].map((t) => [t, count(t)]));

const stamp = new Date().toISOString().replace(/[:.]/g, '-').slice(0, 19);
const backupPath = path.join(BACKUP_DIR, `app-before-reset-${stamp}.db`);
db.exec(`VACUUM INTO '${backupPath.replace(/'/g, "''")}'`);

db.exec('BEGIN');
try {
  for (const table of tables) db.run(`DELETE FROM ${table}`);
  // Restart auto-increment ids from 1 for the emptied tables.
  for (const table of tables) db.run('DELETE FROM sqlite_sequence WHERE name = ?', table);

  // Forget the last sync result so a fresh sync reports the router cleanly.
  db.run(
    `UPDATE routers SET status = 'unknown', last_sync = NULL, last_seen = NULL,
       last_error = NULL, identity = '', sys_version = '', board = '', uptime = '',
       cpu_load = 0, free_mem = 0, total_mem = 0, interfaces_json = ''`
  );

  // Keep the tables empty until the user syncs manually.
  const general = db.getSetting('general', {}) || {};
  db.setSetting('general', { ...general, syncPaused: true });

  db.exec('COMMIT');
} catch (err) {
  db.exec('ROLLBACK');
  throw err;
}
db.exec('VACUUM');

const after = Object.fromEntries(['routers', ...tables].map((t) => [t, count(t)]));
const routers = db.all('SELECT id, name, host, api_port FROM routers ORDER BY id');

console.log('');
console.log(`backup : ${path.relative(process.cwd(), backupPath)}`);
console.log('wiped  :', tables.join(', '));
console.log('before :', before);
console.log('after  :', after);
console.log('auto-sync: PAUSED (Settings → "Pause automatic sync")');
console.log('');
console.log('kept routers:');
for (const r of routers) console.log(`  #${r.id}  ${r.name}  (${r.host}:${r.api_port})`);
console.log('');
db.raw.close();
