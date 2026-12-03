'use strict';

const test = require('node:test');
const assert = require('node:assert');
const { apRouterOsSupport } = require('../src/classify');

test('MikroTik APs are reboot-capable', () => {
  assert.equal(apRouterOsSupport({ vendor: 'MikroTik', model: 'hAP ac lite' }).reboot_supported, true);
  assert.equal(apRouterOsSupport({ name: 'Roof cAP', model: 'cAP ac' }).reboot_supported, true);
  assert.equal(apRouterOsSupport({ model: 'RB750Gr3' }).reboot_supported, true);
  assert.equal(apRouterOsSupport({ vendor: 'MikroTik' }).reboot_supported, true);
});

test('consumer AP brands are blocked before a 30s timeout', () => {
  const deco = apRouterOsSupport({ name: 'Black ap', model: 'deco-M4R / TL-WR840N' });
  assert.equal(deco.reboot_supported, false);
  assert.match(deco.reboot_reason, /TP-Link|deco/i);

  for (const ap of [
    { vendor: 'TP-Link', model: 'Archer C6' },
    { vendor: 'Mercusys', model: 'Halo H30G' },
    { vendor: 'Ubiquiti', model: 'UniFi U6' },
    { vendor: 'Huawei', model: 'HG8245' },
    { name: 'android-35bac011d1983bfa', model: 'Android 35bac011d1983bfa' }
  ]) {
    assert.equal(apRouterOsSupport(ap).reboot_supported, false, JSON.stringify(ap));
  }
});

test('MikroTik evidence wins over a generic name', () => {
  assert.equal(apRouterOsSupport({ name: 'Archer office', vendor: 'MikroTik', model: 'hAP ac²' }).reboot_supported, true);
});

test('unknown APs stay allowed so the API can report the real error', () => {
  const unknown = apRouterOsSupport({ name: 'AP 1', model: '', vendor: '' });
  assert.equal(unknown.reboot_supported, true);
  assert.equal(unknown.reboot_reason, '');
});
