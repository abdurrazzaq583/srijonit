/* Preset Script (menu 08)
 * Builds a paste-ready RouterOS terminal script from live router state.
 * Depends on app.js globals: api, $, $$, escapeHtml, formData, setBusy, message, toast.
 */
(function () {
    const form = document.getElementById('script-form');
    if (!form) return;

    const el = {
        wan: document.getElementById('script-wan'),
        lan: document.getElementById('script-lan'),
        wanNote: document.getElementById('script-wan-note'),
        lanNote: document.getElementById('script-lan-note'),
        wanMode: document.getElementById('script-wan-mode'),
        pppoeFields: document.getElementById('script-pppoe-fields'),
        staticFields: document.getElementById('script-static-fields'),
        sstpToggle: document.getElementById('script-sstp-toggle'),
        sstpFields: document.getElementById('script-sstp-fields'),
        lanIp: document.getElementById('script-lan-ip'),
        cidr: document.getElementById('script-cidr'),
        pool: document.getElementById('script-pool'),
        poolName: document.getElementById('script-pool-name'),
        dns: document.getElementById('script-dns'),
        badge: document.getElementById('script-badge'),
        output: document.getElementById('script-output'),
        warnings: document.getElementById('script-warnings'),
        inventory: document.getElementById('script-inventory'),
        message: document.getElementById('script-message'),
        generate: document.getElementById('script-generate'),
        scan: document.getElementById('script-scan'),
        copy: document.getElementById('script-copy'),
        download: document.getElementById('script-download'),
    };

    const FALLBACK_PORTS = ['ether1', 'ether2', 'ether3', 'ether4', 'ether5'];
    let discovery = null;
    let poolTouched = false;
    let dirty = false;

    function online() {
        const chip = document.getElementById('router-chip');
        return !!chip && chip.classList.contains('online');
    }

    /* ---------- address helpers ---------- */
    function ipToLong(ip) {
        const parts = String(ip || '').trim().split('.');
        if (parts.length !== 4) return null;
        const nums = parts.map(part => (/^\d{1,3}$/.test(part) ? Number(part) : NaN));
        if (nums.some(n => Number.isNaN(n) || n < 0 || n > 255)) return null;
        return (((nums[0] << 24) | (nums[1] << 16) | (nums[2] << 8) | nums[3]) >>> 0);
    }

    function longToIp(value) {
        const v = value >>> 0;
        return [(v >>> 24) & 255, (v >>> 16) & 255, (v >>> 8) & 255, v & 255].join('.');
    }

    function suggestPool(ip, cidr) {
        const long = ipToLong(ip);
        const bits = Number(cidr);
        if (long === null || !(bits >= 8 && bits <= 30)) return '';
        const mask = bits === 0 ? 0 : ((0xFFFFFFFF << (32 - bits)) >>> 0);
        const network = (long & mask) >>> 0;
        const broadcast = (network | (~mask >>> 0)) >>> 0;
        const start = (network + 2) >>> 0;
        const end = Math.min(broadcast - 1, network + 254) >>> 0;
        if (start > end) return '';
        return `${longToIp(start)}-${longToIp(end)}`;
    }

    /* ---------- port rendering ---------- */
    function interfaceLabel(item) {
        const link = item.running ? 'LINK UP' : 'NO LINK';
        const uses = item.uses && item.uses.length ? item.uses.join(', ') : 'FREE';
        return `${item.name} · ${link} · ${uses}`;
    }

    function renderPorts(data) {
        const list = (data && data.interfaces && data.interfaces.length)
            ? data.interfaces
            : FALLBACK_PORTS.map(name => ({ name, running: false, uses: [], addresses: [], free: true }));

        const suggest = (data && data.suggest) || {};
        const wanSelected = suggest.wanInterface || 'ether1';
        const lanSelected = (suggest.lanPorts && suggest.lanPorts[0]) || 'ether2';

        el.wan.innerHTML = list.map(item => {
            const rules = [item.recommended === 'wan' ? 'WAN suggest' : '', item.recommended === 'lan' ? 'LAN suggest' : '']
                .filter(Boolean).join(' · ');
            return `<option value="${escapeHtml(item.name)}" ${item.name === wanSelected ? 'selected' : ''}>${escapeHtml(interfaceLabel(item))}${rules ? ' · ' + rules : ''}</option>`;
        }).join('');

        el.lan.innerHTML = list.map(item => {
            const selected = item.name === lanSelected ? 'selected' : '';
            return `<option value="${escapeHtml(item.name)}" ${selected}>${escapeHtml(interfaceLabel(item))}</option>`;
        }).join('');
    }

    function describePort(name, asLan) {
        if (!discovery || !discovery.interfaces) return '';
        const item = discovery.interfaces.find(entry => entry.name === name);
        if (!item) return '';
        const bits = [];
        if (item.addresses && item.addresses.length) bits.push('IP ' + item.addresses.join(', '));
        if (item.uses && item.uses.length) bits.push(item.uses.join(', '));
        if (!item.running) bits.push('কোনো cable/link পাওয়া যাচ্ছে না');
        if (!bits.length) bits.push(asLan ? 'খালি port — LAN-এর জন্য উপযুক্ত' : 'খালি port — ISP line লাগালে IP পাবে');
        return bits.join(' · ');
    }

    /* ---------- form state ---------- */
    function syncModeFields() {
        el.pppoeFields.classList.toggle('hidden', el.wanMode.value !== 'pppoe');
        el.staticFields.classList.toggle('hidden', el.wanMode.value !== 'static');
        if (el.wanMode.value === 'none' && !el.wanNote.dataset.manual) {
            el.wanNote.textContent = 'WAN আগে থেকেই কনফিগার করা ধরা হবে — script WAN-এ কিছু যোগ করবে না।';
        }
    }

    function syncSstpFields() {
        el.sstpFields.classList.toggle('hidden', !el.sstpToggle.checked);
    }

    function syncPortNotes() {
        const wan = describePort(el.wan.value, false);
        const lanNames = [...el.lan.selectedOptions].map(option => option.value);
        const lan = lanNames.length > 1
            ? `Bridge তৈরি হবে: ${lanNames.join(' + ')}`
            : describePort(lanNames[0] || '', true);
        el.wanNote.textContent = wan;
        el.lanNote.textContent = lan;
    }

    function autoPool(force) {
        if (!force && poolTouched) return;
        const suggestion = suggestPool(el.lanIp.value, el.cidr.value);
        if (suggestion) el.pool.value = suggestion;
    }

    /* ---------- payload ---------- */
    function payload() {
        const f = form.elements;
        return {
            wanInterface: f.wanInterface.value.trim(),
            wanMode: f.wanMode.value,
            lanPorts: [...el.lan.selectedOptions].map(option => option.value),
            lanAddress: f.lanAddress.value.trim(),
            lanCidr: Number(f.lanCidr.value),
            poolName: f.poolName.value.trim(),
            poolRange: f.poolRange.value.trim(),
            dnsServers: f.dnsServers.value.trim(),
            dhcp: f.dhcp.checked,
            nat: f.nat.checked,
            dnsResolver: f.dnsResolver.checked,
            sstp: f.sstp.checked,
            pppoeUser: f.pppoeUser.value.trim(),
            pppoePassword: f.pppoePassword.value,
            wanAddress: f.wanAddress.value.trim(),
            wanGateway: f.wanGateway.value.trim(),
            sstpHost: f.sstpHost.value.trim(),
            sstpUser: f.sstpUser.value.trim(),
            sstpPassword: f.sstpPassword.value,
        };
    }

    /* ---------- discovery rendering ---------- */
    function fillForm(data) {
        const suggest = data.suggest || {};
        form.elements.wanInterface.value = suggest.wanInterface || 'ether1';
        form.elements.wanMode.value = suggest.wanMode || 'dhcp';
        form.elements.pppoeUser.value = suggest.pppoeUser || '';

        const lanPorts = suggest.lanPorts && suggest.lanPorts.length ? suggest.lanPorts : ['ether2'];
        [...el.lan.options].forEach(option => {
            option.selected = lanPorts.includes(option.value);
        });

        el.lanIp.value = suggest.lanAddress || '192.168.88.1';
        const cidrValue = String(suggest.lanCidr || 24);
        if (![...el.cidr.options].some(option => option.value === cidrValue)) {
            const option = document.createElement('option');
            option.value = cidrValue;
            option.textContent = `/${cidrValue} — live subnet`;
            el.cidr.appendChild(option);
        }
        el.cidr.value = cidrValue;
        el.poolName.value = suggest.poolName || 'lan-pool';
        el.pool.value = suggest.poolRange || suggestPool(el.lanIp.value, el.cidr.value);
        el.dns.value = suggest.dnsServers || '1.1.1.1,8.8.8.8';
        form.elements.dhcp.checked = suggest.dhcp !== false;
        form.elements.nat.checked = suggest.nat !== false;
        form.elements.dnsResolver.checked = suggest.dnsResolver !== false;
        poolTouched = false;
        syncModeFields();
        syncPortNotes();
    }

    const INVENTORY_LABELS = {
        dhcpClients: 'DHCP client',
        pppoeClients: 'PPPoE',
        sstpClients: 'SSTP',
        addresses: 'IP address',
        dhcpServers: 'DHCP server',
        dhcpNetworks: 'DHCP network',
        pools: 'Pool',
        nat: 'NAT',
        hotspots: 'Hotspot',
        bridges: 'Bridge',
        bridgePorts: 'Bridge port',
    };

    function inventoryRow(key, item) {
        switch (key) {
            case 'dhcpClients':
                return `${item.interface || '?'}${item['add-default-route'] === 'true' ? ' · default route' : ''}`;
            case 'pppoeClients':
                return `${item.name || '?'} @ ${item.interface || '?'}${item.user ? ' · ' + item.user : ''}`;
            case 'sstpClients':
                return `${item.name || '?'} → ${item['connect-to'] || '?'}`;
            case 'addresses':
                return `${item.address || '?'} @ ${item.interface || '?'}`;
            case 'dhcpServers':
                return `${item.name || '?'} @ ${item.interface || '?'}${item['address-pool'] ? ' · ' + item['address-pool'] : ''}`;
            case 'dhcpNetworks':
                return `${item.address || '?'} · gw ${item.gateway || '-'}`;
            case 'pools':
                return `${item.name || '?'} · ${item.ranges || '?'}`;
            case 'nat':
                return `${item.chain || '?'}/${item.action || '?'}${item['out-interface'] ? ' · out ' + item['out-interface'] : ''}${item['src-address'] ? ' · ' + item['src-address'] : ''}`;
            case 'hotspots':
                return `${item.name || '?'} @ ${item.interface || '?'}`;
            case 'bridges':
                return `${item.name || '?'}`;
            case 'bridgePorts':
                return `${item.interface || '?'} → ${item.bridge || '?'}`;
            default:
                return Object.values(item).join(' · ');
        }
    }

    function renderInventory(data) {
        const inventory = data.inventory || {};
        const groups = [];
        Object.keys(INVENTORY_LABELS).forEach(key => {
            const rows = Array.isArray(inventory[key]) ? inventory[key] : [];
            if (!rows.length) return;
            const tags = rows.map(item => `<span class="sc-tag">${escapeHtml(inventoryRow(key, item))}</span>`).join('');
            groups.push(`<div style="margin-bottom:10px"><small style="display:block;font:9px Consolas,monospace;letter-spacing:1.2px;color:#64736f;margin-bottom:6px">${escapeHtml(INVENTORY_LABELS[key].toUpperCase())}</small><div class="sc-inventory-tags">${tags}</div></div>`);
        });

        const route = data.defaultRoute || {};
        const routeLine = route.gateway
            ? `<div style="margin-bottom:10px"><small style="display:block;font:9px Consolas,monospace;letter-spacing:1.2px;color:#64736f;margin-bottom:6px">DEFAULT ROUTE</small><span class="sc-tag">gateway ${escapeHtml(route.gateway)}${route.distance ? ' · distance ' + escapeHtml(route.distance) : ''}${route.dynamic ? ' · dynamic' : ''}</span></div>`
            : '';

        el.inventory.innerHTML = groups.length || routeLine
            ? routeLine + groups.join('')
            : '<small>রাউটারে উল্লেখ করার মতো কনফিগ পাওয়া যায়নি — নতুন সেটআপ।</small>';
    }

    function render(data) {
        discovery = data;
        el.badge.textContent = 'ONLINE';
        el.badge.classList.add('online');
        renderPorts(data);
        fillForm(data);
        renderInventory(data);
        dirty = false;
    }

    function renderFallback() {
        discovery = null;
        el.badge.textContent = 'OFFLINE';
        el.badge.classList.remove('online');
        renderPorts(null);
        if (!el.lanIp.value) el.lanIp.value = '192.168.88.1';
        if (!el.pool.value) autoPool(true);
        if (!el.dns.value) el.dns.value = '1.1.1.1,8.8.8.8';
        syncModeFields();
        syncPortNotes();
    }

    /* ---------- result rendering ---------- */
    function summaryHtml(summary) {
        const rows = [
            ['WAN (in/out)', summary.wanInterface + (summary.wanMode === 'pppoe' ? ' → pppoe-wan' : '')],
            ['NAT out-interface', summary.wanOut],
            ['LAN', summary.lanInterface],
            ['LAN IP', summary.lanAddress],
            ['DHCP pool', `${summary.poolName} · ${summary.poolRange}`],
            ['DNS', summary.dnsServers.join(', ')],
        ];
        if (summary.sstp) rows.push(['SSTP', 'tunnel যোগ হবে (default route নয়)']);
        return `<div class="sc-summary">${rows.map(([label, value]) =>
            `<div><small>${escapeHtml(label)}</small><strong>${escapeHtml(value)}</strong></div>`).join('')}</div>`;
    }

    function renderResult(data) {
        if (data.errors && data.errors.length) {
            el.output.textContent = '# Script তৈরি হয়নি — নিচের সমস্যাগুলো ঠিক করুন।';
            el.warnings.innerHTML = `<div class="sc-warnings">${data.errors.map(error =>
                `<div class="sc-warn" style="border-left-color:#b83232;background:#fff0ec;color:#852d2d"><b>ERROR</b>${escapeHtml(error)}</div>`).join('')}</div>`;
            message(el.message, data.errors[0], 'error');
            return;
        }

        el.output.textContent = data.script || '';
        const parts = [];
        if (data.summary && Object.keys(data.summary).length) parts.push(summaryHtml(data.summary));
        if (data.notes && data.notes.length) {
            parts.push(`<div class="sc-notes">${data.notes.map(note => `<span>${escapeHtml(note)}</span>`).join('')}</div>`);
        }
        if (data.warnings && data.warnings.length) {
            parts.push(`<div class="sc-warnings">${data.warnings.map(warning =>
                `<div class="sc-warn"><b>লক্ষ্য করুন</b>${escapeHtml(warning)}</div>`).join('')}</div>`);
        }
        el.warnings.innerHTML = parts.join('');
        message(el.message, '');
        dirty = true;
    }

    /* ---------- api calls ---------- */
    async function loadFromRouter() {
        if (!online()) {
            renderFallback();
            toast('রাউটার connect করা নেই — Connect card থেকে API access দিন।');
            return;
        }
        el.badge.textContent = 'SCANNING…';
        try {
            const result = await api('discover', { module: 'script' });
            render(result.data);
            toast('Live configuration পড়া হয়েছে।');
        } catch (error) {
            el.badge.textContent = 'OFFLINE';
            el.badge.classList.remove('online');
            message(el.message, error.message);
        }
    }

    async function generate(event) {
        if (event) event.preventDefault();
        message(el.message, '');
        setBusy(el.generate, true, 'Generating…');
        try {
            if (!online()) {
                throw new Error('Script তৈরি করতে আগে রাউটার connect করুন (উপরের Router Access কার্ড)।');
            }
            const result = await api('script_build', { module: 'script', data: payload() });
            renderResult(result.data);
        } catch (error) {
            message(el.message, error.message, 'error');
            el.output.textContent = '# Script তৈরি হয়নি।\n# ' + error.message;
        } finally {
            setBusy(el.generate, false);
        }
    }

    /* ---------- wiring ---------- */
    form.addEventListener('submit', generate);
    form.addEventListener('input', event => {
        const target = event.target;
        if (target === el.pool) poolTouched = true;
        if (target === el.lanIp || target === el.cidr) autoPool(false);
    });
    form.addEventListener('change', event => {
        if (event.target === el.wanMode) syncModeFields();
        if (event.target === el.sstpToggle) syncSstpFields();
        if (event.target === el.wan || event.target === el.lan) syncPortNotes();
        if (event.target === el.lanIp || event.target === el.cidr) autoPool(false);
    });

    el.scan.addEventListener('click', async () => {
        setBusy(el.scan, true, 'Scanning…');
        try { await loadFromRouter(); }
        finally { setBusy(el.scan, false); }
    });

    el.copy.addEventListener('click', async () => {
        const text = el.output.textContent || '';
        if (!text.trim()) return toast('আগে script তৈরি করুন।');
        try {
            await navigator.clipboard.writeText(text);
            toast('Script কপি হয়েছে — WinBox terminal-এ paste করুন।');
        } catch (_) {
            const area = document.createElement('textarea');
            area.value = text;
            document.body.appendChild(area);
            area.select();
            document.execCommand('copy');
            area.remove();
            toast('Script কপি হয়েছে।');
        }
    });

    el.download.addEventListener('click', () => {
        const text = el.output.textContent || '';
        if (!text.trim()) return toast('আগে script তৈরি করুন।');
        const stamp = new Date().toISOString().slice(0, 16).replace(/[-:T]/g, '');
        const blob = new Blob([text], { type: 'text/plain;charset=utf-8' });
        const link = document.createElement('a');
        link.href = URL.createObjectURL(blob);
        link.download = `mikrotik-preset-${stamp}.rsc`;
        document.body.appendChild(link);
        link.click();
        link.remove();
        setTimeout(() => URL.revokeObjectURL(link.href), 1500);
    });

    syncModeFields();
    syncSstpFields();
    renderFallback();

    window.presetScript = {
        show() {
            if (online()) loadFromRouter();
            else renderFallback();
        },
        load(data) {
            if (data && data.interfaces) render(data);
            else loadFromRouter();
        },
        isDirty() { return dirty; },
    };
})();
