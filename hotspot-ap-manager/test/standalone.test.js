'use strict';
const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');

const PUBLIC = path.join(__dirname, '..', 'public');
const read = (f) => fs.readFileSync(path.join(PUBLIC, f), 'utf8');

test('single-file build inlines the current CSS and JS', () => {
  const html = read('standalone.html');
  const css = read('styles.css');
  const js = read('app.js');

  assert.ok(html.includes(css.trim()), 'standalone.html has stale/missing CSS — run npm run build:standalone');
  assert.ok(html.includes(js.trim()), 'standalone.html has stale/missing JS — run npm run build:standalone');
});

test('single-file build loads no external app assets', () => {
  const html = read('standalone.html');
  assert.ok(!/href="\/styles\.css"/.test(html), 'stylesheet link left in standalone.html');
  assert.ok(!/src="\/app\.js"/.test(html), 'script src left in standalone.html');
  assert.equal((html.match(/<style>/g) || []).length, 1);
});

test('single-file build keeps the inline theme boot script', () => {
  const html = read('standalone.html');
  assert.ok(html.includes("localStorage.getItem('hs_theme')"), 'theme boot script missing');
});
