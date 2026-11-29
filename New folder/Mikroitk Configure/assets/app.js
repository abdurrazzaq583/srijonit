const csrf = document.querySelector('meta[name="csrf-token"]').content;
const state = { module: 'hotspot', discovery: null, completed: {}, values: {}, pppoeValues: {}, radiusValues: {} };
const $ = (selector, root = document) => root.querySelector(selector);
const $$ = (selector, root = document) => [...root.querySelectorAll(selector)];

async function api(action, payload = {}) {
    const response = await fetch('api.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify({ action, csrf, ...payload }),
    });
    const data = await response.json().catch(() => ({ ok: false, message: 'Server থেকে invalid response এসেছে।' }));
    if (!response.ok || !data.ok) throw new Error(data.message || 'Request ব্যর্থ হয়েছে।');
    return data;
}

function formData(form) {
    const result = Object.fromEntries(new FormData(form));
    $$('input[type="checkbox"]', form).forEach(input => {
        if (input.name === 'loginBy[]') return;
        result[input.name] = input.checked;
    });
    return result;
}

function setBusy(button, busy, label = 'Working...') {
    if (busy) {
        button.dataset.label = button.textContent;
        button.textContent = label;
        button.disabled = true;
    } else {
        button.textContent = button.dataset.label || button.textContent;
        button.disabled = button.dataset.analysisValid === 'false';
    }
}

function toast(message) {
    const node = $('#toast');
    node.textContent = message;
    node.classList.add('show');
    setTimeout(() => node.classList.remove('show'), 2800);
}

function message(target, text, type = 'error') {
    target.innerHTML = text ? `<div class="message ${type}">${escapeHtml(text)}</div>` : '';
}

function escapeHtml(value) {
    return String(value ?? '').replace(/[&<>'"]/g, char => ({ '&':'&amp;', '<':'&lt;', '>':'&gt;', "'":'&#39;', '"':'&quot;' })[char]);
}

function showAnalysis(form, report) {
    const box = $('.analysis-box', form);
    const items = [...(report.errors || []), ...(report.warnings || [])];
    const type = !report.valid ? 'error' : report.warnings?.length ? 'warning' : 'good';
    const heading = !report.valid ? 'Conflict পাওয়া গেছে। আগে ঠিক করুন:' : report.warnings?.length ? 'Save করা যাবে, তবে লক্ষ্য করুন:' : 'কোনো conflict পাওয়া যায়নি। Save করা নিরাপদ।';
    box.className = `analysis-box ${type}`;
    box.innerHTML = `<strong>${heading}</strong>${items.length ? `<ul>${items.map(item => `<li>${escapeHtml(item)}</li>`).join('')}</ul>` : ''}`;
    const applyButton = $('.apply, .pppoe-apply, .radius-apply', form);
    if (applyButton) {
        applyButton.dataset.analysisValid = String(report.valid);
        applyButton.disabled = !report.valid;
    }
    if (report.suggestions && form.dataset.form) applySuggestions(form.dataset.form, report.suggestions);
}

function applySuggestions(step, suggestions) {
    if (step !== 'interface') return;
    const pool = $('[data-form="pool"]');
    const server = $('[data-form="server"]');
    pool.elements.gateway.value = suggestions.gateway || '';
    pool.elements.cidr.value = `${suggestions.gateway}/${String(suggestions.network || '').split('/')[1] || '24'}`;
    pool.elements.range.value = suggestions.pool || '';
    server.elements.gateway.value = suggestions.gateway || '';
    server.elements.network.value = suggestions.network || '';
}

function renderDiscovery(data) {
    state.discovery = data;
    $('#router-overview').innerHTML = [
        ['IDENTITY', data.router.identity], ['MODEL', data.router.model], ['ROUTEROS', data.router.version],
        ['FREE ETHER PORTS', data.interfaces.filter(item => item.free).length],
    ].map(([label, value]) => `<div class="metric"><small>${label}</small><strong>${escapeHtml(value)}</strong></div>`).join('');

    $('#router-chip').classList.add('online');
    $('#router-chip strong').textContent = data.router.identity;
    $('#interface-options').innerHTML = data.interfaces.map(item => {
        const selected = item.name === data.suggestedInterface ? 'checked' : '';
        const detail = item.free ? 'কোনো service পাওয়া যায়নি' : item.uses.join(', ');
        return `<label class="interface-card ${item.free ? '' : 'busy'}"><input type="radio" name="interface" value="${escapeHtml(item.name)}" ${selected} required><strong>${escapeHtml(item.name)}</strong><small>${escapeHtml(detail)}</small><span class="port-state">${item.running ? 'LINK UP' : 'NO LINK'} · ${item.free ? 'FREE' : 'IN USE'}</span></label>`;
    }).join('');
    const interfaceForm = $('[data-form="interface"]');
    const addressSelect = interfaceForm.elements.address;
    const suggestions = data.subnetSuggestions?.length ? data.subnetSuggestions : [{ value: data.suggestedSubnet, label: data.suggestedSubnet }];
    const buckets = {};
    suggestions.forEach(option => {
        const capacity = Number(option.capacity) || 250;
        const group = capacity <= 253 ? 'ছোট ছোট (14–253 client)' : capacity <= 1021 ? 'মাঝারি (254–1000 client)' : 'বড় (2K–65K client)';
        (buckets[group] = buckets[group] || []).push(option);
    });
    addressSelect.innerHTML = Object.entries(buckets).map(([group, options]) =>
        `<optgroup label="${escapeHtml(group)}">${options.map(option =>
            `<option value="${escapeHtml(option.value)}" ${option.value === data.suggestedSubnet ? 'selected' : ''}>${escapeHtml(option.label)}</option>`
        ).join('')}</optgroup>`
    ).join('');
    $('#subnet-suggestion').textContent = `Suggested conflict-free subnet: ${data.suggestedSubnet}`;
    $('#existing-pools').innerHTML = data.pools.length ? data.pools.map(pool => `<span class="pool-tag">${escapeHtml(pool.name)} · ${escapeHtml(pool.ranges)}</span>`).join('') : '<small>কোনো existing pool নেই।</small>';
}

function hydrateState(result) {
    state.completed = result.completed || {};
    state.values = {};
    Object.entries(state.completed).forEach(([step, entry]) => {
        if (entry && entry.data && typeof entry.data === 'object') state.values[step] = entry.data;
    });
}

function goTo(step) {
    $$('#wizard-view .step-panel').forEach(panel => panel.classList.toggle('hidden', panel.dataset.form !== step));
    $$('#steps li').forEach(item => item.classList.toggle('active', item.dataset.step === step));
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function nextStep(current) {
    const order = ['interface', 'pool', 'server', 'profile', 'user', 'serverProfile', 'finish'];
    return order[order.indexOf(current) + 1];
}

function markComplete(step) {
    const item = $(`#steps [data-step="${step}"]`);
    if (item) item.classList.add('done');
}

function wireDependentValues(step, values) {
    if (step === 'interface') {
        $('[data-form="server"]').elements.interface.value = values.interface;
    }
    if (step === 'pool') {
        $('[data-form="server"]').elements.pool.value = values.name;
    }
    if (step === 'server') {
        $('[data-form="user"]').elements.server.value = values.serverName;
    }
    if (step === 'profile') {
        $('[data-form="user"]').elements.profile.value = values.name;
    }
    if (step === 'server') {
        const sp = $('[data-form="serverProfile"]');
        if (sp) {
            sp.elements.profileName.value = values.profileName;
            sp.elements.dnsName.value = values.dnsName;
            sp.elements.gateway.value = values.gateway;
        }
    }
}

const WIZARD_ORDER = ['interface', 'pool', 'server', 'profile', 'user', 'serverProfile', 'finish'];

function furthestReached() {
    let max = 0;
    Object.keys(state.completed).forEach(step => {
        const index = WIZARD_ORDER.indexOf(step);
        if (index > max) max = index;
    });
    return max;
}

function cidrHost(cidr) {
    return String(cidr || '').split('/')[0] || '';
}

function updateSubnetSuggestion(cidr) {
    const select = $('[data-form="interface"]').elements.address;
    const option = [...select.options].find(opt => opt.value === cidr);
    $('#subnet-suggestion').textContent = option ? `নির্বাচিত: ${option.textContent}` : `নির্বাচিত: ${cidr}`;
}

async function applyDependentSubnet() {
    const address = $('[data-form="interface"]').elements.address.value;
    if (!address) return;
    const gateway = cidrHost(address);
    const poolForm = $('[data-form="pool"]');
    const serverForm = $('[data-form="server"]');
    poolForm.elements.gateway.value = gateway;
    poolForm.elements.cidr.value = address;
    serverForm.elements.gateway.value = gateway;
    serverForm.elements.network.value = address;
    await refreshPoolSuggestions();
}

async function refreshPoolSuggestions() {
    const poolForm = $('[data-form="pool"]');
    const select = $('#pool-range-suggest');
    const note = $('#pool-suggest-note');
    const address = poolForm.elements.cidr.value || $('[data-form="interface"]').elements.address.value;
    const clients = Math.max(1, parseInt(poolForm.elements.clients.value, 10) || 250);
    if (!address) {
        select.innerHTML = '<option value="">আগে Step 01 save করুন</option>';
        note.textContent = 'Step 01 থেকে subnet নির্বাচন করুন।';
        return;
    }
    select.innerHTML = '<option value="">Loading...</option>';
    try {
        const result = await api('suggest', { data: { network: address, clients } });
        const data = result.data;
        select.innerHTML = data.options.map(option =>
            `<option value="${escapeHtml(option.range)}">${escapeHtml(option.label)}</option>`
        ).join('');
        if (!data.fits) {
            note.textContent = `আপনার ${clients}টি IP-এর জন্য বর্তমান subnet ছোট (সর্বোচ্চ ${data.capacity})। Step 01-এ গিয়ে বড় subnet বেছে নিন।`;
        } else {
            note.textContent = `Subnet-এ মোট ${data.capacity}টি client ধরে।`;
        }
        const best = data.fits ? data.options[0] : null;
        const rangeInput = poolForm.elements.range;
        if (!rangeInput.value) rangeInput.value = (best ? best.range : data.full) || '';
    } catch (error) {
        select.innerHTML = '<option value=""></option>';
        note.textContent = error.message;
    }
}

function restoreStepValues(step) {
    const saved = state.values[step];
    const form = $(`[data-form="${step}"]`);
    if (!saved || !form) return;
    Object.entries(saved).forEach(([name, value]) => {
        const field = form.elements[name];
        if (!field) return;
        if (field.type === 'checkbox') {
            field.checked = !!value;
        } else if (field.type === 'radio') {
            [...field].forEach(radio => { radio.checked = radio.value === String(value); });
        } else {
            field.value = value ?? '';
        }
    });
    const applyButton = $('.apply', form);
    if (applyButton) applyButton.disabled = false;
    if (step === 'serverProfile' && Array.isArray(saved.loginBy)) {
        $$('input[name="loginBy[]"]', form).forEach(box => {
            box.checked = saved.loginBy.includes(box.value);
        });
    }
    if (step === 'interface' && form.elements.address.value) {
        updateSubnetSuggestion(form.elements.address.value);
        applyDependentSubnet();
    }
    if (step === 'pool') refreshPoolSuggestions();
}

function goToStep(step) {
    const index = WIZARD_ORDER.indexOf(step);
    if (index > furthestReached() + 1) {
        toast('আগে কার সম্পন্ন ধাপগুলো save করুন।');
        return;
    }
    restoreStepValues(step);
    if (step === 'pool') refreshPoolSuggestions();
    if (step === 'serverProfile') {
        syncServerProfileFields();
        updateLoginBySuggestion();
        updateMacModeSuggestion();
    }
    if (step === 'finish') renderSummary();
    goTo(step);
}

$$('#steps li').forEach(item => item.addEventListener('click', () => goToStep(item.dataset.step)));

$('[data-form="interface"]').elements.address.addEventListener('change', e => {
    updateSubnetSuggestion(e.target.value);
    applyDependentSubnet();
});

const poolForm = $('[data-form="pool"]');
poolForm.elements.clients.addEventListener('input', refreshPoolSuggestions);
poolForm.elements.suggestedRange.addEventListener('change', e => {
    poolForm.elements.range.value = e.target.value;
});

function renderSummary() {
    const values = state.values;
    const sp = values.serverProfile || {};
    const loginBy = Array.isArray(sp.loginBy) ? sp.loginBy.join(', ') : (sp.loginBy || '—');
    const macMode = { 'mac-as-username': 'MAC as username (default)', 'mac-as-username-and-password': 'MAC as user+password' }[sp.macAuthMode] || sp.macAuthMode || '—';
    const rows = [
        ['OUTPUT PORT', values.interface?.interface], ['GATEWAY', values.interface?.address],
        ['CLIENT POOL', values.pool?.range], ['LOGIN DOMAIN', sp.dnsName],
        ['PACKAGE', values.profile?.name], ['TEST USER', values.user?.name],
        ['LOGIN METHODS', loginBy], ['MAC AUTO-LOGIN', macMode],
        ['PORTAL DIRECTORY', sp.htmlDirectory || 'default login page'],
        ['PORTAL FILES', sp.uploaded ? `${sp.uploaded} file(s)` : 'not uploaded'],
    ];
    $('#finish-summary').innerHTML = rows.map(([label, value]) => `<div><small>${label}</small><strong>${escapeHtml(value || 'Configured')}</strong></div>`).join('');
}

/* ---------- Step 06: server profile, suggestions & portal upload ---------- */

const spForm = $('[data-form="serverProfile"]');
const spFileInput = $('#portal-files');
let spFiles = [];           // { path, contents(base64) }
let spUploading = false;

/** Copy the values Step 03 already produced into this step. */
function syncServerProfileFields() {
    if (!spForm) return;
    if (!spForm.elements.profileName.value) spForm.elements.profileName.value = state.values.server?.profileName || 'hsprof1';
    if (!spForm.elements.gateway.value) spForm.elements.gateway.value = state.values.server?.gateway || '';
}

const LOGINBY_HELP = {
    mac: 'MAC auto-login চালু — client কোনো password ছাড়াই login করতে পারে (নিচের MAC mode দেখুন)।',
    cookie: 'Cookie auto-login — একবার login করলে browser-এ cookie সেভ হয়, পরে password চাইবে না।',
    'mac-cookie': 'MAC + cookie একসাথে — ক্লায়েন্ট hotspot page এলে সবচেয়ে দ্রুত login হয়।',
    'http-chap': 'MikroTik CHAP — captive portal ও router-এর hotspot login।',
    'http-pap': 'সাধারণ HTTP form login (user name + password)।',
    https: 'HTTPS/TLS — certificate প্রয়োজন।',
};

function selectedLoginBy() {
    if (!spForm) return [];
    return $$('input[name="loginBy[]"]:checked', spForm).map(i => i.value);
}

function updateLoginBySuggestion() {
    const node = $('#loginby-suggestion');
    if (!node) return;
    const picked = selectedLoginBy();
    if (!picked.length) {
        node.textContent = '⚠ কোনো login method নির্বাচন নেই — কোনো client login করতে পারবে না। কমপক্ষে একটি নির্বাচন করুন।';
        node.classList.add('warn');
        return;
    }
    node.classList.remove('warn');
    const lines = picked.map(m => `• ${m} — ${LOGINBY_HELP[m] || ''}`);
    if (picked.includes('mac') && !picked.some(m => ['cookie', 'http-chap', 'http-pap'].includes(m))) {
        lines.push('→ শুধু MAC রাখলে web login পাওয়া যাবে না; MAC দিয়ে সরাসরি login ছাড়া আর কোনো উপায় থাকবে না।');
    }
    node.innerHTML = lines.join('<br>');
}

const MACMODE_HELP = {
    'mac-as-username': '✅ Recommended (RouterOS default) — RouterOS client-এর MAC address কে hotspot user-এর `mac-address` field-এর সাথে মেলায়। যে user-এর MAC বাঁধা, সে password ছাড়াই auto-login হবে। User name সাধারণ voucher-ই থাকতে পারে।',
    'mac-as-username-and-password': 'MAC user name হবে এবং নির্দিষ্ট `mac-auth-password` ছাড়া login হবে না। সাধারণত প্রয়োজন হয় না।',
};

const MACMODE_WARN = {
    'mac-as-username': '⚠ MAC auto-login চালু, কিন্তু কোনো user-এর MAC এখনো বাঁধা নেই। Step 05 বা billing panel থেকে user-এর MAC বাঁধলে password ছাড়াই auto-login হবে।',
    'mac-as-username-and-password': '⚠ এই mode-এ `mac-auth-password` খালি রাখলে login করা যাবে না। একটি password দিন।',
};

function updateMacModeSuggestion() {
    const node = $('#macmode-suggestion');
    if (!node || !spForm) return;
    const mode = spForm.elements.macAuthMode.value;
    const macOn = selectedLoginBy().includes('mac') || selectedLoginBy().includes('mac-cookie');
    const hasPass = !!spForm.elements.macAuthPassword.value.trim();
    if (!macOn) {
        node.textContent = `ℹ MAC login নির্বাচন করা হয়নি, তাই এই mode (${mode}) এখন কাজ করবে না।`;
        node.classList.remove('warn');
        return;
    }
    if (mode === 'mac-as-username-and-password' && !hasPass) {
        node.textContent = MACMODE_WARN[mode];
        node.classList.add('warn');
        return;
    }
    node.textContent = MACMODE_HELP[mode] || MACMODE_WARN[mode] || '';
    node.classList.add('warn');
}

function updateHtmlDirSuggestion() {
    const node = $('#htmldir-suggestion');
    if (!node || !spForm) return;
    const typed = spForm.elements.htmlDirectory.value.trim();
    const fromUpload = spFiles.length ? spFiles[0].path.split('/')[0] : '';
    if (typed && fromUpload && typed !== fromUpload) {
        node.textContent = `⚠ আপলোড হবে "${fromUpload}" ফোল্ডারে, কিন্তু HTML directory name "${typed}" লেখা আছে। RouterOS-এ portal পাওয়া যাবে না — দুটো এক করুন।`;
        node.classList.add('warn');
    } else if (fromUpload) {
        node.textContent = `"${fromUpload}" ফোল্ডারের ${spFiles.length}টি ফাইল router-এ আপলোড হবে, তারপর html-directory ওই নামে সেট হবে।`;
        node.classList.remove('warn');
    } else {
        node.textContent = typed
            ? `RouterOS-এ "${typed}" নামের directory খুঁজবে। ফাইল না থাকলে login page দেখাবে না — নিচ থেকে ফোল্ডার আপলোড করুন।`
            : 'ফাইল আপলোড না করলে MikroTik-এর default login page ব্যবহৃত হবে।';
        node.classList.remove('warn');
    }
}

function renderUploadList() {
    const list = $('#upload-list');
    if (!list) return;
    if (!spFiles.length) {
        list.innerHTML = '<p class="muted">কোনো ফাইল সিলেক্ট করা হয়নি।</p>';
        return;
    }
    const total = spFiles.reduce((sum, f) => sum + f.size, 0);
    const rows = spFiles.slice(0, 200).map(f =>
        `<tr><td>${escapeHtml(f.path)}</td><td>${(f.size / 1024).toFixed(1)} KB</td></tr>`
    ).join('');
    const more = spFiles.length > 200 ? `<tr><td colspan="2">… আরও ${spFiles.length - 200}টি ফাইল</td></tr>` : '';
    list.innerHTML = `<table class="manager-table"><thead><tr><th>Router path</th><th>Size</th></tr></thead><tbody>${rows}${more}</tbody></table>`;
    const note = document.createElement('p');
    note.className = 'muted';
    note.textContent = `মোট ${spFiles.length}টি ফাইল, ${(total / 1024).toFixed(1)} KB`;
    list.appendChild(note);
}

function readFileAsBase64(file) {
    return new Promise((resolve, reject) => {
        const reader = new FileReader();
        reader.onload = () => {
            const result = String(reader.result || '');
            const comma = result.indexOf(',');
            resolve(comma >= 0 ? result.slice(comma + 1) : result);
        };
        reader.onerror = () => reject(new Error(`${file.name} পড়া যায়নি।`));
        reader.readAsDataURL(file);
    });
}

// Keep these in sync with HotspotConfigurator::MAX_UPLOAD_* so the user gets
// instant feedback in the browser instead of only a server round-trip error.
const MAX_UPLOAD_FILES = 50;
const MAX_UPLOAD_BYTES = 512 * 1024;
const MAX_UPLOAD_TOTAL_BYTES = 4 * 1024 * 1024;

async function collectPortalFiles() {
    if (!spFileInput || !spFileInput.files.length) return [];
    const picked = Array.from(spFileInput.files);
    if (picked.length > MAX_UPLOAD_FILES) {
        throw new Error(`একসাথে সর্বোচ্চ ${MAX_UPLOAD_FILES}টি ফাইল — আপনি ${picked.length}টি দিয়েছেন।`);
    }
    const out = [];
    let total = 0;
    for (const file of picked) {
        // webkitRelativePath keeps the picked folder name, which becomes the router directory.
        const rel = (file.webkitRelativePath || file.name).replace(/\\/g, '/');
        if (!rel || rel.includes('..')) {
            throw new Error(`অবৈধ ফাইল path: ${rel || file.name}`);
        }
        if (file.size > MAX_UPLOAD_BYTES) {
            throw new Error(`"${rel}" সর্বোচ্চ ${(MAX_UPLOAD_BYTES / 1024).toFixed(0)} KB লম্বা হতে পারে, আপনারটি ${(file.size / 1024).toFixed(1)} KB।`);
        }
        total += file.size;
        if (total > MAX_UPLOAD_TOTAL_BYTES) {
            throw new Error(`সব ফাইল মিলিয়ে সর্বোচ্চ ${(MAX_UPLOAD_TOTAL_BYTES / 1024 / 1024).toFixed(0)} MB হতে পারে।`);
        }
        const contents = await readFileAsBase64(file);
        out.push({ path: rel, contents, size: file.size });
    }
    return out;
}

if (spFileInput) {
    spFileInput.addEventListener('change', async event => {
        const files = event.target.files;
        if (!files || !files.length) { spFiles = []; renderUploadList(); return; }
        try {
            spFiles = await collectPortalFiles();
        } catch (error) {
            toast(error.message);
            spFiles = [];
        }
        if (spFiles.length && !spForm.elements.htmlDirectory.value.trim()) {
            spForm.elements.htmlDirectory.value = spFiles[0].path.split('/')[0];
        }
        renderUploadList();
        updateHtmlDirSuggestion();
    });
}

if (spForm) {
    spForm.addEventListener('change', () => {
        updateLoginBySuggestion();
        updateMacModeSuggestion();
        updateHtmlDirSuggestion();
    });
    spForm.addEventListener('input', updateHtmlDirSuggestion);
    $$('input[name="loginBy[]"]', spForm).forEach(i => i.addEventListener('change', () => {
        updateLoginBySuggestion();
        updateMacModeSuggestion();
    }));
    spForm.elements.macAuthMode.addEventListener('change', updateMacModeSuggestion);
    spForm.elements.macAuthPassword.addEventListener('input', updateMacModeSuggestion);
    updateLoginBySuggestion();
    updateMacModeSuggestion();
    updateHtmlDirSuggestion();
}

/* ---------- Step 04: repeatable speed packages ---------- */

const profileRowsBox = $('#profile-rows');
const profileRowTemplate = $('#profile-row-template');

function readProfiles() {
    return $$('#profile-rows .profile-row').map(row => ({
        name: ($('[data-role="name"]', row)?.value || '').trim(),
        sharedUsers: ($('[data-role="sharedUsers"]', row)?.value || '1').trim(),
        rateLimit: ($('[data-role="rateLimit"]', row)?.value || '').trim(),
    }));
}

function refreshProfileRemoveButtons() {
    const rows = $$('#profile-rows .profile-row');
    rows.forEach(row => {
        const button = $('.profile-remove', row);
        if (button) button.disabled = rows.length < 2;
    });
}

function addProfileRow(values = {}) {
    if (!profileRowsBox || !profileRowTemplate) return null;
    const row = profileRowTemplate.content.firstElementChild.cloneNode(true);
    $('[data-role="name"]', row).value = values.name || '';
    $('[data-role="sharedUsers"]', row).value = values.sharedUsers || '1';
    $('[data-role="rateLimit"]', row).value = values.rateLimit || '';
    profileRowsBox.appendChild(row);
    refreshProfileRemoveButtons();
    return row;
}

// Keeps the legacy single-package keys populated (Step 05 autofill + summary
// read values.name) while sending the full list as `profiles`.
function withProfiles(values) {
    const list = readProfiles();
    if (!list.length) return values;
    values.profiles = list;
    values.name = list[0].name;
    values.sharedUsers = list[0].sharedUsers;
    values.rateLimit = list[0].rateLimit;
    return values;
}

if (profileRowsBox && profileRowTemplate) {
    // Adding/removing a row must invalidate any previous Analyze, exactly like
    // typing in a field does, so Apply never runs on a stale report.
    const invalidateProfileAnalysis = () =>
        profileRowsBox.dispatchEvent(new Event('input', { bubbles: true }));

    $('#profile-add').addEventListener('click', () => {
        const row = addProfileRow();
        $('[data-role="name"]', row)?.focus();
        invalidateProfileAnalysis();
    });
    profileRowsBox.addEventListener('click', event => {
        const button = event.target.closest('.profile-remove');
        if (!button || button.disabled) return;
        button.closest('.profile-row').remove();
        refreshProfileRemoveButtons();
        invalidateProfileAnalysis();
    });
    const saved = state.values?.profile?.profiles;
    if (Array.isArray(saved) && saved.length) {
        saved.forEach(addProfileRow);
    } else {
        addProfileRow({ name: '5Mbps-Pack', sharedUsers: '1', rateLimit: '2M/5M' });
    }
}

$('#connect-form').addEventListener('submit', async event => {
    event.preventDefault();
    const form = event.currentTarget;
    const button = $('button[type="submit"]', form);
    message($('#connect-message'), '');
    setBusy(button, true, 'Connecting & scanning...');
    try {
        const result = await api('connect', { ...formData(form), module: state.module });
        if (state.module === 'script') {
            if (window.presetScript) window.presetScript.load(result.data);
        } else if (state.module === 'pppoe') renderPppoeDiscovery(result.data);
        else if (state.module === 'radius') renderRadiusDiscovery(result.data);
        else if (state.module === 'guard') renderGuardDiscovery(result.data);
        else renderDiscovery(result.data);
        $('#connect-view').classList.add('hidden');
        showModuleView(state.module);
        $('#disconnect-button').classList.remove('hidden');
        toast(result.message);
    } catch (error) {
        message($('#connect-message'), error.message);
    } finally {
        setBusy(button, false);
    }
});

$$('#wizard-view form.step-panel').forEach(form => {
    form.addEventListener('input', () => {
        $('.apply', form).disabled = true;
        const box = $('.analysis-box', form);
        box.className = 'analysis-box';
        box.innerHTML = '';
    });

    $('.analyze', form).addEventListener('click', async event => {
        const button = event.currentTarget;
        setBusy(button, true, 'Analyzing...');
        try {
            const values = formData(form);
            // FormData collapses loginBy[] into a single value; restore the real array.
            if (form.dataset.form === 'serverProfile') {
                values.loginBy = selectedLoginBy();
                // Send only path+size here, never the base64 bodies.
                values.uploadsPending = spFiles.map(({ path, size }) => ({ path, size }));
            }
            if (form.dataset.form === 'profile') withProfiles(values);
            const result = await api('analyze', { step: form.dataset.form, data: values });
            showAnalysis(form, result.analysis);
        } catch (error) {
            showAnalysis(form, { valid: false, errors: [error.message], warnings: [] });
        } finally {
            setBusy(button, false);
        }
    });

    $('.apply', form).addEventListener('click', async event => {
        const button = event.currentTarget;
        const step = form.dataset.form;
        const values = formData(form);
        // FormData collapses loginBy[] into one value; restore the real array.
        if (step === 'serverProfile') values.loginBy = selectedLoginBy();
        if (step === 'profile') withProfiles(values);
        setBusy(button, true, 'Applying to router...');
        try {
            if (step === 'serverProfile' && spFiles.length) {
                // Only the real apply carries base64 payloads; Analyze stays cheap.
                values.uploads = spFiles.map(({ path, contents }) => ({ path, contents }));
                setBusy(button, true, `Uploading ${spFiles.length} file(s)...`);
            }
            const result = await api('apply', { step, data: values });
            showAnalysis(form, result.analysis);
            if (!result.analysis.applied) return;
            if (step === 'profile') {
                // New packages must show up in the manager's Package dropdown.
                delete optionCache.userProfiles;
            }
            if (step === 'serverProfile') {
                values.uploaded = result.analysis.result?.uploaded || 0;
                values.htmlDirectory = result.analysis.result?.htmlDirectory || values.htmlDirectory;
                spFiles = [];
                if (spFileInput) spFileInput.value = '';
                renderUploadList();
                updateHtmlDirSuggestion();
            }
            state.values[step] = values;
            state.completed = result.completed;
            wireDependentValues(step, values);
            markComplete(step);
            const next = nextStep(step);
            if (next === 'finish') renderSummary();
            restoreStepValues(next);
            goTo(next);
            toast(result.analysis.result?.message || 'Step save হয়েছে।');
        } catch (error) {
            showAnalysis(form, { valid: false, errors: [error.message], warnings: [] });
        } finally {
            setBusy(button, false);
        }
    });
});

$('#disconnect-button').addEventListener('click', async () => {
    try { await api('disconnect'); } catch (_) {}
    location.reload();
});

$('#refresh-button').addEventListener('click', async event => {
    setBusy(event.currentTarget, true, 'Scanning...');
    try {
        const result = await api('discover');
        renderDiscovery(result.data);
        toast('Live configuration refresh হয়েছে।');
    } catch (error) { toast(error.message); }
    finally { setBusy(event.currentTarget, false); }
});

function showModuleView(module) {
    $('#wizard-view').classList.toggle('hidden', module !== 'hotspot');
    $('#pppoe-view').classList.toggle('hidden', module !== 'pppoe');
    $('#manage-view').classList.toggle('hidden', module !== 'manage');
    $('#preset-view').classList.toggle('hidden', module !== 'preset');
    $('#radius-view').classList.toggle('hidden', module !== 'radius');
    $('#guard-view').classList.toggle('hidden', module !== 'guard');
    $('#script-view').classList.toggle('hidden', module !== 'script');
    $$('.nav-item').forEach(item => item.classList.toggle('active', item.dataset.menu === module));
    const titles = {
        hotspot: 'Hotspot Setup Wizard',
        pppoe: 'PPPoE Server Setup Wizard',
        manage: 'Hotspot & System Manager',
        preset: 'WinBox Setup Guide',
        radius: 'MikroTik Radius Configure',
        guard: 'Hotspot Tether Guard',
        script: 'Preset Script — WAN / LAN',
    };
    $('.topbar h1').textContent = titles[module] || titles.hotspot;
}

function renderPppoeDiscovery(data) {
    state.discovery = data;
    $('#pppoe-router-overview').innerHTML = [
        ['IDENTITY', data.router.identity], ['MODEL', data.router.model], ['ROUTEROS', data.router.version],
        ['ACTIVE CLIENTS', data.active.length],
    ].map(([label, value]) => `<div class="metric"><small>${label}</small><strong>${escapeHtml(value)}</strong></div>`).join('');
    $('#router-chip').classList.add('online');
    $('#router-chip strong').textContent = data.router.identity;

    const wan = $('[data-pppoe-form="wan"]');
    wan.elements.interface.innerHTML = data.interfaces.map(item => `<option value="${escapeHtml(item.name)}" ${item.name === data.suggestedWan ? 'selected' : ''}>${escapeHtml(item.name)} · ${item.uses.length ? escapeHtml(item.uses.join(', ')) : 'FREE'}</option>`).join('');
    $('#pppoe-interface-options').innerHTML = data.interfaces.map(item => {
        const selected = item.name === data.suggestedOutput ? 'checked' : '';
        const detail = item.free ? 'কোনো service পাওয়া যায়নি' : item.uses.join(', ');
        return `<label class="interface-card ${item.free ? '' : 'busy'}"><input type="radio" name="interface" value="${escapeHtml(item.name)}" ${selected} required><strong>${escapeHtml(item.name)}</strong><small>${escapeHtml(detail)}</small><span class="port-state">${item.running ? 'LINK UP' : 'NO LINK'} · ${item.free ? 'FREE' : 'IN USE'}</span></label>`;
    }).join('');
    const pool = $('[data-pppoe-form="pool"]');
    pool.elements.localAddress.value = data.suggestedPool.localAddress;
    pool.elements.range.value = data.suggestedPool.range;
    $('#pppoe-existing-pools').innerHTML = data.pools.length
        ? data.pools.map(item => `<span class="pool-tag">${escapeHtml(item.name)} · ${escapeHtml(item.ranges)}</span>`).join('')
        : '<small>কোনো existing pool নেই।</small>';
}

function goToPppoe(step) {
    $$('#pppoe-view .step-panel').forEach(panel => panel.classList.toggle('hidden', panel.dataset.pppoeForm !== step));
    $$('#pppoe-steps li').forEach(item => item.classList.toggle('active', item.dataset.pppoeStep === step));
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function markPppoeComplete(step) {
    const item = $(`#pppoe-steps [data-pppoe-step="${step}"]`);
    if (item) item.classList.add('done');
}

function wirePppoeValues(step, values) {
    if (step === 'pool') {
        const profile = $('[data-pppoe-form="profile"]');
        profile.elements.localAddress.value = values.localAddress;
        profile.elements.remoteAddress.value = values.name;
    }
    if (step === 'profile') {
        $('[data-pppoe-form="server"]').elements.defaultProfile.value = values.name;
        $('[data-pppoe-form="secret"]').elements.profile.value = values.name;
    }
}

function renderPppoeSummary() {
    const values = state.pppoeValues;
    const rows = [
        ['WAN', `${values.wan?.interface || ''} · ${values.wan?.type || ''}`],
        ['OUTPUT PORT', values.server?.interface], ['REMOTE POOL', values.pool?.range],
        ['LOCAL ADDRESS', values.pool?.localAddress], ['PACKAGE', values.profile?.name],
        ['TEST USER', values.secret?.name],
    ];
    $('#pppoe-finish-summary').innerHTML = rows.map(([label, value]) => `<div><small>${label}</small><strong>${escapeHtml(value || 'Configured')}</strong></div>`).join('');
}

/* ------------------------------------------------------------------
   Radius Configure: Hotspot RADIUS against an API billing server
   ------------------------------------------------------------------ */

const RADIUS_ORDER = ['server', 'profile', 'attributes', 'coa', 'firewall', 'finish'];

function furthestRadiusStep() {
    let max = -1;
    Object.keys(state.radiusValues).forEach(step => {
        const index = RADIUS_ORDER.indexOf(step);
        if (index > max) max = index;
    });
    return RADIUS_ORDER[max + 1] ?? 'finish';
}

/** Re-fills a Radius step form from the values already saved on the router. */
function restoreRadiusValues(step, values) {
    Object.entries(values).forEach(([key, value]) => {
        const field = $(`[data-radius-form="${step}"] [name="${key}"]`);
        if (!field) return;
        if (field.type === 'checkbox') field.checked = value === true || value === 'true' || value === 'on';
        else field.value = value ?? '';
    });
}

/**
 * Re-apply the Radius wizard from the session: the server keeps every applied
 * step, so switching modules must not lose the done markers or the summary.
 */
function hydrateRadiusState() {
    state.radiusValues = {};
    Object.entries(state.completed).forEach(([step, entry]) => {
        if (!RADIUS_ORDER.includes(step)) return;
        const data = entry && entry.data && typeof entry.data === 'object' ? entry.data : null;
        state.radiusValues[step] = data ?? {};
        markRadiusComplete(step);
    });
    Object.entries(state.radiusValues).forEach(([step, data]) => restoreRadiusValues(step, data));
    wireRadiusValues('server', state.radiusValues.server ?? {});
    const step = furthestRadiusStep();
    goToRadius(step);
    if (step === 'finish') renderRadiusSummary();
}

function renderRadiusDiscovery(data) {
    state.discovery = data;
    $('#radius-router-overview').innerHTML = [
        ['IDENTITY', data.router.identity], ['MODEL', data.router.model], ['ROUTEROS', data.router.version],
        ['RADIUS SERVERS', data.servers.length], ['ACTIVE LOGINS', data.activeUsers],
    ].map(([label, value]) => `<div class="metric"><small>${label}</small><strong>${escapeHtml(value)}</strong></div>`).join('');
    $('#router-chip').classList.add('online');
    $('#router-chip strong').textContent = data.router.identity;

    $('#radius-existing-servers').innerHTML = data.servers.length
        ? data.servers.map(item => `<span class="pool-tag">${escapeHtml(item.address)} · ${escapeHtml(item.service)} · secret ${escapeHtml(item.secret)} · ${escapeHtml(item['authentication-port'])}/${escapeHtml(item['accounting-port'])}</span>`).join('')
        : '<small>কোনো Radius server নেই।</small>';

    $('#radius-user-profiles').innerHTML = data.userProfiles.length
        ? data.userProfiles.map(name => `<span class="pool-tag">${escapeHtml(name)}</span>`).join('')
        : '<small>কোনো Hotspot user profile নেই।</small>';

    $('#radius-server-profiles').innerHTML = data.profiles.length
        ? data.profiles.map(item => `<span class="pool-tag">${escapeHtml(item.name)} · radius ${item['use-radius'] === 'yes' ? 'ON' : 'OFF'} · accounting ${item['radius-accounting'] === 'yes' ? 'ON' : 'OFF'}</span>`).join('')
        : '<small>RouterOS-এ কোনো Hotspot profile নেই।</small>';

    $('#radius-firewall-rules').innerHTML = data.firewallRules.length
        ? data.firewallRules.map(rule => `<span class="pool-tag">${escapeHtml(rule['src-address'] || 'any')} → ${escapeHtml(rule['dst-port'])}${rule.comment ? ' · ' + escapeHtml(rule.comment) : ''}</span>`).join('')
        : '<small>Radius port-এর জন্য কোনো firewall rule নেই।</small>';

    const profile = $('[data-radius-form="profile"]');
    if (profile) {
        fillRadiusProfiles(profile, data);
        const server = data.servers[0];
        const address = server?.address || '';
        profile.elements.serverAddress.value = address;
        $('[data-radius-form="firewall"]').elements.serverAddress.value = address;
    }

    const incoming = $('[data-radius-form="coa"]');
    if (incoming) incoming.elements.incomingPort.value = data.incoming?.port || '1700';
}

/** Fills the profile dropdown from the router and keeps a valid selection. */
function fillRadiusProfiles(form, data) {
    const select = form.elements.profileName;
    const current = select.value;
    select.innerHTML = data.profiles.length
        ? data.profiles.map(item => {
            const radius = item['use-radius'] === 'yes' ? 'radius ON' : 'radius OFF';
            const accounting = item['radius-accounting'] === 'yes' ? 'accounting ON' : 'accounting OFF';
            return `<option value="${escapeHtml(item.name)}">${escapeHtml(item.name)} · ${radius}, ${accounting}</option>`;
        }).join('')
        : '<option value="">কোনো Hotspot profile নেই</option>';
    const names = data.profiles.map(item => item.name);
    select.value = names.includes(current) ? current
        : names.includes(data.suggestedProfile) ? data.suggestedProfile
            : names[0] || '';
    applyRadiusProfileDefaults(form, data);
}

/** Shows the selected profile's current RADIUS values so nothing is guessed. */
function applyRadiusProfileDefaults(form, data) {
    const name = form.elements.profileName.value;
    const found = data.profiles.find(item => item.name === name);
    if (!found) return;
    form.elements.interimUpdate.value = found['radius-interim-update'] || '5m';
    form.elements.nasPortType.value = found['nas-port-type'] || 'wireless-802.11';
    form.elements.macFormat.value = found['radius-mac-format'] || 'XX:XX:XX:XX:XX:XX';
    form.elements.defaultDomain.value = found['radius-default-domain'] || '';
    form.elements.locationName.value = found['radius-location-name'] || '';
    form.elements.useRadius.checked = true;
    form.elements.radiusAccounting.checked = found['radius-accounting'] !== 'no';
}

function goToRadius(step) {
    $$('#radius-view .step-panel').forEach(panel => panel.classList.toggle('hidden', panel.dataset.radiusForm !== step));
    $$('#radius-steps li').forEach(item => item.classList.toggle('active', item.dataset.radiusStep === step));
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function markRadiusComplete(step) {
    const item = $(`#radius-steps [data-radius-step="${step}"]`);
    if (item) item.classList.add('done');
}

function wireRadiusValues(step, values) {
    if (step !== 'server') return;
    const address = values.address || '';
    const profile = $('[data-radius-form="profile"]');
    profile.elements.serverAddress.value = address;
    $('[data-radius-form="firewall"]').elements.serverAddress.value = address;
}

function renderRadiusSummary() {
    const values = state.radiusValues;
    const rows = [
        ['RADIUS SERVER', values.server?.address],
        ['SECRET', values.server?.secret ? 'Set' : ''],
        ['PORTS', `${values.server?.authenticationPort || 1812}/${values.server?.accountingPort || 1813}`],
        ['HOTSPOT PROFILE', values.profile?.profileName],
        ['USE RADIUS', values.profile?.useRadius ? 'yes' : 'no'],
        ['ACCOUNTING', values.profile?.radiusAccounting ? 'yes' : 'no'],
        ['INTERIM UPDATE', values.profile?.interimUpdate],
        ['USER GROUP', values.attributes?.groupName],
        ['COA / DM', values.coa?.accept ? `accept :${values.coa?.incomingPort || 1700}` : 'off'],
        ['FIREWALL', values.firewall?.serverAddress ? `UDP 1700,1812,1813 ← ${values.firewall.serverAddress}` : ''],
    ];
    $('#radius-finish-summary').innerHTML = rows.map(([label, value]) =>
        `<div><small>${label}</small><strong>${escapeHtml(value || 'Configured')}</strong></div>`).join('');
}

$$('form[data-radius-form]').forEach(form => {
    form.addEventListener('input', () => {
        const applyButton = $('.radius-apply', form);
        applyButton.dataset.analysisValid = 'false';
        applyButton.disabled = true;
        const box = $('.analysis-box', form);
        box.className = 'analysis-box';
        box.innerHTML = '';
    });

    // Picking a different profile must load that profile's live values.
    if (form.dataset.radiusForm === 'profile') {
        form.elements.profileName.addEventListener('change', () => {
            applyRadiusProfileDefaults(form, state.discovery || { profiles: [] });
        });
    }

    $('.radius-analyze', form).addEventListener('click', async event => {
        const button = event.currentTarget;
        setBusy(button, true, 'Analyzing...');
        try {
            const values = formData(form);
            const result = await api('analyze', { module: 'radius', step: form.dataset.radiusForm, data: values });
            showAnalysis(form, result.analysis);
        } catch (error) {
            showAnalysis(form, { valid: false, errors: [error.message], warnings: [] });
        } finally { setBusy(button, false); }
    });

    $('.radius-apply', form).addEventListener('click', async event => {
        const button = event.currentTarget;
        const step = form.dataset.radiusForm;
        const values = formData(form);
        setBusy(button, true, 'Applying to router...');
        try {
            const result = await api('apply', { module: 'radius', step, data: values });
            showAnalysis(form, result.analysis);
            if (!result.analysis.applied) return;
            state.radiusValues[step] = values;
            state.completed = result.completed;
            wireRadiusValues(step, values);
            markRadiusComplete(step);
            const next = RADIUS_ORDER[RADIUS_ORDER.indexOf(step) + 1];
            if (next === 'finish') renderRadiusSummary();
            goToRadius(next);
            toast(result.analysis.result?.message || 'Step save হয়েছে।');
        } catch (error) {
            showAnalysis(form, { valid: false, errors: [error.message], warnings: [] });
        } finally { setBusy(button, false); }
    });
});

$('#radius-refresh-button').addEventListener('click', async event => {
    setBusy(event.currentTarget, true, 'Scanning...');
    try {
        const result = await api('discover', { module: 'radius' });
        renderRadiusDiscovery(result.data);
        toast('Radius configuration refresh হয়েছে।');
    } catch (error) { toast(error.message); }
    finally { setBusy(event.currentTarget, false); }
});

function updateWanFields() {
    const type = $('[data-pppoe-form="wan"] input[name="type"]:checked').value;
    $$('.wan-fields').forEach(group => group.classList.toggle('hidden', group.dataset.wanFields !== type));
}

$$('[data-pppoe-form="wan"] input[name="type"]').forEach(input => input.addEventListener('change', updateWanFields));

$$('form[data-pppoe-form]').forEach(form => {
    form.addEventListener('input', () => {
        const applyButton = $('.pppoe-apply', form);
        applyButton.dataset.analysisValid = 'false';
        applyButton.disabled = true;
        const box = $('.analysis-box', form);
        box.className = 'analysis-box';
        box.innerHTML = '';
    });

    $('.pppoe-analyze', form).addEventListener('click', async event => {
        const button = event.currentTarget;
        setBusy(button, true, 'Analyzing...');
        try {
            const result = await api('analyze', { module: 'pppoe', step: form.dataset.pppoeForm, data: formData(form) });
            showAnalysis(form, result.analysis);
        } catch (error) {
            showAnalysis(form, { valid: false, errors: [error.message], warnings: [] });
        } finally { setBusy(button, false); }
    });

    $('.pppoe-apply', form).addEventListener('click', async event => {
        const button = event.currentTarget;
        const step = form.dataset.pppoeForm;
        const values = formData(form);
        setBusy(button, true, 'Applying to router...');
        try {
            const result = await api('apply', { module: 'pppoe', step, data: values });
            showAnalysis(form, result.analysis);
            if (!result.analysis.applied) return;
            state.pppoeValues[step] = values;
            wirePppoeValues(step, values);
            markPppoeComplete(step);
            const order = ['wan', 'pool', 'profile', 'server', 'secret', 'finish'];
            const next = order[order.indexOf(step) + 1];
            if (next === 'finish') renderPppoeSummary();
            goToPppoe(next);
            toast(result.analysis.result?.message || 'Step save হয়েছে।');
        } catch (error) {
            showAnalysis(form, { valid: false, errors: [error.message], warnings: [] });
        } finally { setBusy(button, false); }
    });
});

/* ------------------------------------------------------------------
   Hotspot Tether Guard
   Blocks tethering/secondary devices on an existing hotspot by keeping an
   IPv4 TTL allow-list in /ip/firewall/mangle (comment prefix "HS-TTL:").
   ------------------------------------------------------------------ */

const GUARD = { data: null, analysis: null, initialised: false };

function guardPayload() {
    return {
        interface: $('#guard-interface').value,
        killV6: $('#guard-killv6').checked,
        forceSharedUsers: $('#guard-shared').checked,
    };
}

function guardRuleRows(guard) {
    const rules = guard.rules || [];
    const byComment = comment => rules.find(rule => rule.comment === comment) || null;
    const dhcp = byComment('HS-TTL: DHCP allow') || rules.find(rule => rule.action === 'accept' && !rule.ttl) || null;
    return [
        { label: 'DHCP', title: 'DHCP allow (udp 67,68)', rule: dhcp, present: !!guard.dhcp, kind: 'accept' },
        { label: 'ALLOW', title: 'TTL 64 — Android / iPhone / Mac / Linux', rule: byComment('HS-TTL: ttl64 allow'), present: !!guard.ttl64, kind: 'accept' },
        { label: 'ALLOW', title: 'TTL 128 — Windows', rule: byComment('HS-TTL: ttl128 allow'), present: !!guard.ttl128, kind: 'accept' },
        { label: 'DROP', title: 'টিথার্ড / সেকেন্ডারি ডিভাইস', rule: byComment('HS-TTL: block tethered'), present: !!guard.drop, kind: 'drop' },
    ];
}

function renderGuardRules(guard) {
    const rows = guardRuleRows(guard);
    $('#guard-rules').innerHTML = rows.map(row => {
        const present = row.present && row.rule;
        const packets = present ? Number(row.rule.packets || 0) : 0;
        const bytes = present ? Number(row.rule.bytes || 0) : 0;
        const detail = present
            ? (row.rule.ttl ? `ttl=${escapeHtml(row.rule.ttl)}` : 'match-all') + ` · ${Math.round(bytes / 1024)} KB`
            : 'rule নেই';
        return `<div class="guard-rule ${row.kind} ${present ? '' : 'missing'}">
            <span class="guard-pill">${present ? row.label : '—'}</span>
            <div class="guard-rule-text"><strong>${escapeHtml(row.title)}</strong><small>${detail}</small></div>
            <div class="guard-count"><b>${packets.toLocaleString()}</b>packets</div>
        </div>`;
    }).join('');

    const state = guard.state || 'off';
    const note = $('#guard-test-note');
    if (state === 'active') {
        note.innerHTML = 'চালু আছে। টেস্ট: primary ডিভাইসের হটস্পট থেকে অন্য ডিভাইস দিয়ে ব্রাউজ করুন — DROP counter বাড়বে, আর সেই ডিভাইসে ইন্টারনেট থাকবে না।';
    } else if (state === 'broken') {
        note.innerHTML = 'TTL accept rule নেই, তাই drop সব আটকাচ্ছে — এখনই Enable protection চাপুন।';
    } else if (state === 'partial') {
        note.innerHTML = 'Rule সেট অসম্পূর্ণ। Apply করলে পুরো সেট নতুন করে বসবে।';
    } else {
        note.innerHTML = 'এখনো চালু করা হয়নি — Analyze করে Enable protection চাপুন।';
    }
}

function renderGuardStatus(guard) {
    const badge = $('#guard-badge');
    const state = guard.state || 'off';
    const labels = { active: 'ACTIVE', off: 'OFF', broken: 'BROKEN', partial: 'PARTIAL' };
    badge.className = 'guard-badge' + (state === 'off' ? '' : ' ' + state);
    badge.textContent = labels[state] || '—';

    const messages = {
        active: ['good', 'Tether Guard চালু আছে — primary ডিভাইস ছাড়া অন্য কোনো ডিভাইস ইন্টারনেট পাবে না।'],
        off: ['info', 'Tether Guard এখনো চালু করা হয়নি। Interface বেছে Analyze করুন, তারপর Enable protection চাপুন।'],
        broken: ['error', '⚠ গুরুতর: drop rule আছে কিন্তু TTL accept rule নেই — এই মুহূর্তে হটস্পটের সব ট্রাফিক ব্লক হচ্ছে। এখনই "Enable protection" চাপুন।'],
        partial: ['warning', 'Rule অসম্পূর্ণ — কিছু নিয়ম আছে কিন্তু পুরো সেট নয়। Apply করলে ঠিক হয়ে যাবে।'],
    };
    const [type, text] = messages[state] || messages.off;
    let html = `<div class="message ${type}">${escapeHtml(text)}</div>`;

    if (guard.drop && !guard.orderOk && state !== 'off') {
        html += '<div class="message warning">Rule-গুলোর ক্রম ঠিক নেই। সঠিক ক্রম: DHCP → TTL 64 → TTL 128 → DROP।</div>';
    }
    if (guard.foreignDrop) {
        html += `<div class="message warning">এই interface-এ বাইরের একটি drop rule আছে (${escapeHtml(guard.foreignDrop)}) — এটি এই অ্যাপ তৈরি করেনি, তাই মুছবে না। প্রয়োজনে WinBox থেকে দেখুন।</div>`;
    }
    $('#guard-status').innerHTML = html;
}

function renderGuardPlan(report) {
    const box = $('#guard-plan');
    if (!report) {
        box.innerHTML = '<p class="guard-plan-empty">Interface বেছে <strong>Analyze</strong> চাপলে এখানে দেখাবে কী কী পরিবর্তন হবে — Apply করার আগে।</p>';
        return;
    }
    const errors = report.errors || [];
    const warnings = report.warnings || [];
    const plan = report.plan || [];
    let html = '';
    if (errors.length) {
        html += `<ul class="guard-plan-list guard-plan-errors">${errors.map(item => `<li>${escapeHtml(item)}</li>`).join('')}</ul>`;
    }
    if (warnings.length) {
        html += `<ul class="guard-plan-list guard-plan-warnings">${warnings.map(item => `<li>${escapeHtml(item)}</li>`).join('')}</ul>`;
    }
    if (plan.length) {
        html += `<ul class="guard-plan-list">${plan.map(item => `<li>${escapeHtml(item)}</li>`).join('')}</ul>`;
    }
    if (!html) html = '<p class="guard-plan-empty">কোনো সমস্যা পাওয়া যায়নি।</p>';
    box.innerHTML = html;
}

function renderGuardUsers(data) {
    const users = data.users || [];
    const select = $('#guard-user');
    const previous = select.value;
    select.innerHTML = users.length
        ? users.map(user => `<option value="${escapeHtml(user.name)}">${escapeHtml(user.name)}${user.mac ? '' : ' — MAC বাঁধা নেই'}</option>`).join('')
        : '<option value="">কোনো user নেই</option>';
    if (previous && users.some(user => user.name === previous)) select.value = previous;

    const box = $('#guard-users');
    box.innerHTML = users.length
        ? users.map(user => `<span class="guard-user-tag ${user.mac ? '' : 'unbound'}"><b>${escapeHtml(user.name)}</b><small>${user.mac ? escapeHtml(user.mac) : 'MAC pending'}</small></span>`).join('')
        : '<small>কোনো hotspot user পাওয়া যায়নি।</small>';

    const current = users.find(user => user.name === select.value);
    $('#guard-mac').value = current && current.mac ? current.mac : '';
}

function renderGuardActive(data) {
    const rows = data.active || [];
    const table = $('#guard-active');
    if (!rows.length) {
        table.innerHTML = '<tbody><tr><td>এখন কোনো active hotspot session নেই।</td></tr></tbody>';
        return;
    }
    table.innerHTML = `<thead><tr><th>User</th><th>Address</th><th>MAC</th><th>Server</th><th>Uptime</th></tr></thead><tbody>${
        rows.map(row => `<tr><td>${escapeHtml(row.user)}</td><td>${escapeHtml(row.address)}</td><td>${escapeHtml(row.mac)}</td><td>${escapeHtml(row.server)}</td><td>${escapeHtml(row.uptime)}</td></tr>`).join('')
    }</tbody>`;
}

function renderGuardDiscovery(data) {
    GUARD.data = data;
    const router = data.router || {};
    const guard = data.guard || {};
    const iface = data.hotspotInterface || guard.interface || '';

    $('#guard-overview').innerHTML = [
        ['IDENTITY', router.identity || '—'],
        ['MODEL', router.model || '—'],
        ['ROUTEROS', router.version || '—'],
        ['HOTSPOT INTERFACE', iface || '—'],
    ].map(([label, value]) => `<div class="metric"><small>${label}</small><strong>${escapeHtml(value)}</strong></div>`).join('');

    $('#router-chip').classList.add('online');
    $('#router-chip strong').textContent = router.identity || 'Router';

    const select = $('#guard-interface');
    select.innerHTML = (data.interfaces || []).map(item => {
        const state = item.disabled ? 'DISABLED' : item.running ? 'LINK UP' : 'NO LINK';
        const bridge = item.bridge ? ` · bridge: ${item.bridge}` : '';
        return `<option value="${escapeHtml(item.name)}" ${item.name === iface ? 'selected' : ''}>${escapeHtml(item.name)} · ${escapeHtml(item.type || 'interface')} · ${state}${escapeHtml(bridge)}</option>`;
    }).join('') || '<option value="">কোনো interface পাওয়া যায়নি</option>';

    const server = data.hotspotServer;
    $('#guard-interface-note').textContent = server
        ? `সক্রিয় hotspot server "${server.name}" এই interface-এ চলছে।`
        : 'এই interface-এ সক্রিয় hotspot server পাওয়া যায়নি — নিজে সঠিক port বেছে নিন।';

    if (!GUARD.initialised) {
        if (data.ipv6 && data.ipv6.supported) {
            $('#guard-killv6').checked = !!data.ipv6.disabled;
        }
        GUARD.initialised = true;
    }

    $('#guard-enable').disabled = true;
    renderGuardStatus(guard);
    renderGuardRules(guard);
    renderGuardUsers(data);
    renderGuardActive(data);
}

function guardActionMessages(result) {
    const actions = result.actions || [];
    if (!actions.length) return '';
    const kindClass = { add: 'good', remove: 'warning', keep: 'info', extra: 'good', warn: 'warning' };
    return actions.map(action => {
        const type = kindClass[action.kind] || 'info';
        return `<div class="message ${type}">${escapeHtml(action.text)}</div>`;
    }).join('');
}

async function guardRefresh(silent = false) {
    const result = await api('guard_verify', { module: 'guard' });
    renderGuardDiscovery(result.data);
    if (!silent) toast('লাইভ অবস্থা refresh হয়েছে।');
}

$('#guard-analyze').addEventListener('click', async event => {
    const button = event.currentTarget;
    setBusy(button, true, 'Analyzing...');
    message($('#guard-message'), '');
    try {
        const result = await api('guard_analyze', { module: 'guard', data: guardPayload() });
        GUARD.analysis = result.analysis;
        renderGuardPlan(result.analysis);
        $('#guard-enable').disabled = !result.analysis.valid;
        message($('#guard-message'), result.analysis.valid
            ? 'Analyze ঠিক আছে — Enable protection চাপলে rule বসবে।'
            : 'Conflict পাওয়া গেছে — আগে ঠিক করুন।', result.analysis.valid ? 'good' : 'error');
    } catch (error) {
        message($('#guard-message'), error.message);
    } finally {
        setBusy(button, false);
    }
});

$('#guard-enable').addEventListener('click', async event => {
    const payload = guardPayload();
    const label = $('#guard-interface').selectedOptions[0]?.textContent || payload.interface;
    if (!confirm(`Router-এর "${payload.interface}" interface-এ Tether Guard rule বসানো হবে।\n\n${label}\n\nচালিয়ে যাবেন?`)) return;
    const button = event.currentTarget;
    setBusy(button, true, 'Applying...');
    message($('#guard-message'), '');
    try {
        const result = await api('guard_apply', { module: 'guard', data: payload });
        renderGuardDiscovery(result.result.data);
        renderGuardPlan(null);
        $('#guard-message').innerHTML = guardActionMessages(result.result) || `<div class="message good">${escapeHtml(result.result.message)}</div>`;
        toast(result.result.message);
    } catch (error) {
        message($('#guard-message'), error.message);
        try { await guardRefresh(true); } catch (_) {}
    } finally {
        setBusy(button, false);
    }
});

$('#guard-remove').addEventListener('click', async event => {
    const interfaceName = $('#guard-interface').value;
    if (!confirm(`"${interfaceName}" interface-এর সব HS-TTL rule মুছে ফেলা হবে — এরপর টিথারিং আবার কাজ করবে।\n\nঅন্য interface-এর rule অপরিবর্তিত থাকবে।\n\nচালিয়ে যাবেন?`)) return;
    const button = event.currentTarget;
    setBusy(button, true, 'Removing...');
    message($('#guard-message'), '');
    try {
        const result = await api('guard_remove', { module: 'guard', interface: interfaceName });
        renderGuardDiscovery(result.result.data);
        renderGuardPlan(null);
        message($('#guard-message'), result.result.message, 'warning');
        toast(result.result.message);
    } catch (error) {
        message($('#guard-message'), error.message);
    } finally {
        setBusy(button, false);
    }
});

$('#guard-refresh').addEventListener('click', async event => {
    const button = event.currentTarget;
    setBusy(button, true, 'Refreshing...');
    try {
        await guardRefresh();
    } catch (error) {
        toast(error.message);
    } finally {
        setBusy(button, false);
    }
});

$('#guard-bind').addEventListener('click', async event => {
    const button = event.currentTarget;
    setBusy(button, true, 'Binding...');
    message($('#guard-bind-message'), '');
    try {
        const result = await api('guard_bind', {
            module: 'guard',
            user: $('#guard-user').value,
            mac: $('#guard-mac').value,
        });
        renderGuardDiscovery(result.result.data);
        message($('#guard-bind-message'), result.result.message, 'good');
        toast(result.result.message);
    } catch (error) {
        message($('#guard-bind-message'), error.message);
    } finally {
        setBusy(button, false);
    }
});

$('#guard-user').addEventListener('change', () => {
    const users = (GUARD.data && GUARD.data.users) || [];
    const current = users.find(user => user.name === $('#guard-user').value);
    $('#guard-mac').value = current && current.mac ? current.mac : '';
});

$('#guard-interface').addEventListener('change', () => {
    $('#guard-enable').disabled = true;
    renderGuardPlan(null);
});

['#guard-killv6', '#guard-shared'].forEach(selector => {
    $(selector).addEventListener('change', () => {
        $('#guard-enable').disabled = true;
        renderGuardPlan(null);
    });
});

async function switchModule(module) {
    state.module = module;
    showModuleView(module);
    if (module === 'preset') return;
    if (module === 'script') {
        if (window.presetScript) window.presetScript.show();
        return;
    }
    if (!$('#router-chip').classList.contains('online')) {
        if (module === 'manage') toast('Router connect না করে Manage করা যাবে না।');
        if (module === 'radius') toast('Router connect না করে Radius configure করা যাবে না।');
        if (module === 'guard') {
            $('#connect-view').classList.remove('hidden');
            toast('আগে router connect করুন — তারপর Hotspot Guard চলবে।');
        }
        return;
    }
    if (module === 'manage') {
        renderManagerOverview();
        renderManagerTabs();
        await renderManagerTable();
        return;
    }
    try {
        const result = await api('discover', { module });
        hydrateState(result);
        if (module === 'pppoe') {
            renderPppoeDiscovery(result.data);
            Object.keys(state.completed).forEach(markPppoeComplete);
        } else if (module === 'radius') {
            renderRadiusDiscovery(result.data);
            hydrateRadiusState();
        } else if (module === 'guard') {
            renderGuardDiscovery(result.data);
        } else {
            renderDiscovery(result.data);
            Object.keys(state.completed).forEach(markComplete);
        }
    } catch (error) { toast(error.message); }
}

$$('.nav-item:not(.locked)').forEach(item => item.addEventListener('click', () => switchModule(item.dataset.menu)));
$$('.nav-item.locked').forEach(item => item.addEventListener('click', () => toast('এই module পরের phase-এ তৈরি হবে।')));

$('#pppoe-refresh-button').addEventListener('click', async event => {
    setBusy(event.currentTarget, true, 'Scanning...');
    try {
        const result = await api('discover', { module: 'pppoe' });
        renderPppoeDiscovery(result.data);
        toast('PPPoE configuration refresh হয়েছে।');
    } catch (error) { toast(error.message); }
    finally { setBusy(event.currentTarget, false); }
});

/* ------------------------------------------------------------------
   Live Manager: CRUD + Diagnose/Auto-fix
   ------------------------------------------------------------------ */

const MANAGER = {
    servers: {
        heading: 'Hotspot Servers',
        columns: [['name', 'Name'], ['interface', 'Interface'], ['address-pool', 'Pool'], ['profile', 'Profile'], ['addresses-per-mac', 'MACs'], ['idle-timeout', 'Idle'], ['HTTPS', 'HTTPS'], ['disabled', 'Off']],
        createable: true,
        form: [
            { name: 'name', label: 'Server name', required: true },
            { name: 'interface', label: 'Interface', type: 'select', optSource: 'interfaces', required: true },
            { name: 'address-pool', label: 'Address pool', type: 'select', optSource: 'pools' },
            { name: 'profile', label: 'Server profile', type: 'select', optSource: 'serverProfiles' },
            { name: 'addresses-per-mac', label: 'Addresses per MAC', type: 'number', def: '1' },
            { name: 'idle-timeout', label: 'Idle timeout', type: 'select', options: ['none', '1m', '5m', '10m', '30m', '1h', '6h'], def: 'none' },
            { name: 'keepalive-timeout', label: 'Keepalive timeout', type: 'select', options: ['none', '1m', '5m', '10m', '30m'], def: 'none' },
            { name: 'login-timeout', label: 'Login timeout', type: 'select', options: ['none', '1m', '5m', '30m', '1h'], def: 'none' },
            { name: 'HTTPS', label: 'Serve HTTPS login page', type: 'checkbox' },
            { name: 'disabled', label: 'Disabled', type: 'checkbox' },
        ],
    },
    serverProfiles: {
        heading: 'Server Profiles (login policy)',
        columns: [['name', 'Name'], ['hotspot-address', 'Hotspot IP'], ['dns-name', 'DNS name'], ['html-directory', 'Login dir'], ['login-by', 'Login by'], ['use-radius', 'RADIUS']],
        createable: true,
        form: [
            { name: 'name', label: 'Profile name', required: true },
            { name: 'hotspot-address', label: 'Hotspot IP (gateway)', required: true },
            { name: 'dns-name', label: 'Login DNS name' },
            { name: 'html-directory', label: 'Login page directory' },
            { name: 'login-by', label: 'Login methods', type: 'checkgroup', def: ['mac', 'cookie', 'http-chap', 'http-pap'], options: [['mac', 'MAC auto-login'], ['cookie', 'HTTP cookie'], ['http-chap', 'HTTP CHAP'], ['http-pap', 'HTTP PAP'], ['trial', 'Trial username'], ['mac-cookie', 'MAC cookie']] },
            { name: 'use-radius', label: 'Use RADIUS', type: 'checkbox' },
        ],
    },
    userProfiles: {
        heading: 'User Profiles / Speed Packages',
        columns: [['name', 'Name'], ['shared-users', 'Shared'], ['rate-limit', 'Rate limit'], ['add-mac-cookie', 'MAC cookie'], ['idle-timeout', 'Idle']],
        createable: true,
        form: [
            { name: 'name', label: 'Package name', required: true },
            { name: 'shared-users', label: 'Shared users', type: 'number', def: '1' },
            { name: 'rate-limit', label: 'Rate limit (upload/download)', placeholder: '2M/5M' },
            { name: 'add-mac-cookie', label: 'Add MAC cookie (auto-login)', type: 'checkbox', def: true },
            { name: 'idle-timeout', label: 'Idle timeout', type: 'select', options: ['none', '1m', '5m', '10m', '30m', '1h'], def: 'none' },
        ],
        bulk: {
            order: ['name', 'shared-users', 'rate-limit', 'add-mac-cookie', 'idle-timeout'],
            hint: 'প্রতি সারিতে একটি package লিখুন। কলাম `|` দিয়ে আলাদা করুন: file name | shared-users | rate-limit | add-mac-cookie(1/0) | idle-timeout',
            defaults: { 'shared-users': '1', 'add-mac-cookie': '1', 'idle-timeout': 'none' },
        },
    },
    users: {
        heading: 'Hotspot Users',
        columns: [['name', 'User'], ['profile', 'Package'], ['server', 'Server'], ['limit-uptime', 'Time limit'], ['limit-bytes-total', 'Data limit'], ['disabled', 'Off']],
        createable: true,
        form: [
            { name: 'name', label: 'Username', required: true },
            { name: 'password', label: 'Password' },
            { name: 'profile', label: 'Package', type: 'select', optSource: 'userProfiles' },
            { name: 'server', label: 'Server (empty = all)' },
            { name: 'limit-uptime', label: 'Time limit (e.g. 7d, 1w)' },
            { name: 'limit-bytes-total', label: 'Data limit (e.g. 100M, 5G)' },
            { name: 'comment', label: 'Comment' },
        ],
    },
    pools: {
        heading: 'Address Pools',
        columns: [['name', 'Name'], ['ranges', 'Range'], ['used', 'Used'], ['total', 'Total']],
        createable: true,
        form: [
            { name: 'name', label: 'Pool name', required: true },
            { name: 'ranges', label: 'Range (start-end)', required: true },
        ],
    },
    dhcpNetworks: {
        heading: 'DHCP Networks',
        columns: [['address', 'Subnet'], ['gateway', 'Gateway'], ['dns-server', 'DNS']],
        createable: true,
        form: [
            { name: 'address', label: 'Subnet (CIDR)', required: true },
            { name: 'gateway', label: 'Gateway', required: true },
            { name: 'dns-server', label: 'DNS server' },
        ],
    },
    walledGarden: {
        heading: 'Walled Garden (pre-login access)',
        columns: [['dst-host', 'Host'], ['dst-port', 'Port'], ['action', 'Action'], ['comment', 'Comment']],
        createable: true,
        form: [
            { name: 'dst-host', label: 'Host/domain (e.g. *torongo.app)', def: '*torongo.app', required: true },
            { name: 'dst-port', label: 'Port (80, 443 or empty = all)', type: 'number' },
            { name: 'action', label: 'Action', type: 'select', options: ['allow', 'block'], def: 'allow' },
            { name: 'comment', label: 'Comment' },
        ],
        bulk: {
            order: ['dst-host', 'dst-port', 'action', 'comment'],
            hint: 'প্রতি সারিতে একটি host লিখুন। কলাম `|` দিয়ে আলাদা করুন: host | port | action(allow/block) | comment',
            defaults: { 'action': 'allow' },
        },
    },
    dns: {
        heading: 'DNS Settings',
        single: true,
        columns: [['servers', 'DNS servers'], ['allow-remote-requests', 'Remote requests']],
        createable: false,
        deletable: false,
        form: [
            { name: 'servers', label: 'DNS servers (comma separated)' },
            { name: 'allow-remote-requests', label: 'Allow remote requests (needed for hotspot)', type: 'checkbox' },
        ],
    },
    actives: {
        heading: 'Active Sessions',
        columns: [['user', 'User'], ['address', 'IP'], ['mac-address', 'MAC'], ['uptime', 'Uptime'], ['bytes-in', 'In'], ['bytes-out', 'Out']],
        createable: false,
        deletable: true,
        removeLabel: 'Disconnect',
    },
    hosts: {
        heading: 'Hotspot Hosts (discovered clients)',
        columns: [['mac-address', 'MAC'], ['address', 'IP'], ['server', 'Server'], ['authorized', 'Auth'], ['uptime', 'Uptime']],
        createable: false,
        deletable: true,
        removeLabel: 'Remove',
    },
};
const MANAGER_ORDER = ['servers', 'serverProfiles', 'userProfiles', 'users', 'pools', 'dhcpNetworks', 'walledGarden', 'dns', 'actives', 'hosts'];

let managerType = 'servers';
let managerRows = [];
let modalRow = null;
const optionCache = {};

async function loadOptions(source) {
    if (optionCache[source]) return optionCache[source];
    const result = await api('list', { type: source });
    optionCache[source] = (Array.isArray(result.data) ? result.data : []).map(row => row.name).filter(Boolean);
    return optionCache[source];
}

function fmt(value) {
    if (value === null || value === undefined || value === '') return '';
    let text = String(value);
    if (text === 'true') text = 'yes';
    else if (text === 'false') text = 'no';
    return escapeHtml(text);
}

function renderManagerOverview() {
    const data = state.discovery;
    $('#manage-overview').innerHTML = data && data.router ? [
        ['IDENTITY', data.router.identity], ['MODEL', data.router.model], ['ROUTEROS', data.router.version],
        ['HOTSPOT SERVERS', (data.hotspots || []).length],
    ].map(([label, value]) => `<div class="metric"><small>${label}</small><strong>${escapeHtml(String(value ?? ''))}</strong></div>`).join('')
        : '<div class="metric"><small>STATUS</small><strong>Connected</strong></div>';
}

function renderManagerTabs() {
    $('#manager-tabs').innerHTML = MANAGER_ORDER.map(type =>
        `<button class="manager-tab ${type === managerType ? 'active' : ''}" data-type="${type}">${escapeHtml(MANAGER[type].heading)}</button>`
    ).join('');
    $$('#manager-tabs .manager-tab').forEach(button => button.addEventListener('click', async () => {
        managerType = button.dataset.type;
        renderManagerTabs();
        await renderManagerTable();
    }));
}

async function renderManagerTable() {
    const cfg = MANAGER[managerType];
    $('#manager-title').textContent = cfg.heading;
    $('#manager-add').classList.toggle('hidden', !cfg.createable);
    let rows;
    try {
        const result = await api('list', { type: managerType });
        rows = Array.isArray(result.data) ? result.data : (result.data && typeof result.data === 'object' ? [result.data] : []);
    } catch (error) {
        $('#manager-table').innerHTML = `<tr><td><div class="message error">${escapeHtml(error.message)}</div></td></tr>`;
        return;
    }
    managerRows = rows;
    const head = `<tr>${cfg.columns.map(col => `<th>${escapeHtml(col[1])}</th>`).join('')}<th></th></tr>`;
    const body = rows.map((row, index) => {
        const cells = cfg.columns.map(col => `<td>${fmt(row[col[0]])}</td>`).join('');
        const actions = [];
        if (cfg.form) actions.push(`<button class="table-action" data-index="${index}" data-act="edit">Edit</button>`);
        if (cfg.deletable !== false) actions.push(`<button class="table-action danger" data-index="${index}" data-act="remove">${escapeHtml(cfg.removeLabel || 'Delete')}</button>`);
        return `<tr>${cells}<td class="actions">${actions.join('')}</td></tr>`;
    }).join('');
    $('#manager-table').innerHTML = `<thead>${head}</thead><tbody>${body}</tbody>`;
}

$('#manager-table').addEventListener('click', async event => {
    const button = event.target.closest('button[data-act]');
    if (!button || button.dataset.index === undefined) return;
    const row = managerRows[Number(button.dataset.index)];
    if (!row) return;
    if (button.dataset.act === 'edit') {
        await openManagerModal(row);
    } else {
        if (!confirm('সত্যিই remove করবেন?')) return;
        try {
            await api('remove', { type: managerType, id: row['.id'] || String(row.name) });
            toast('Remove হয়েছে।');
            await renderManagerTable();
        } catch (error) { toast(error.message); }
    }
});

$('#manager-add').addEventListener('click', () => openManagerModal(null));
$('#modal-close').addEventListener('click', closeManagerModal);
$('#modal-backdrop').addEventListener('click', event => { if (event.target === event.currentTarget) closeManagerModal(); });

function isTrue(value) {
    if (value === true || value === 1) return true;
    return ['yes', 'true', '1', 'on'].includes(String(value).toLowerCase());
}

function modalFields(cfg, row) {
    return (cfg.form || []).map(field => {
        const value = row ? row[field.name] : (field.def !== undefined ? field.def : '');
        let control = '';
        if (field.type === 'checkbox') {
            const checked = field.def === true && !row ? true : (row ? isTrue(value) : false);
            control = `<input type="checkbox" name="${field.name}" data-single="1" ${checked ? 'checked' : ''}>`;
        } else if (field.type === 'checkgroup') {
            const current = row ? String(value || '').split(',').map(item => item.trim()).filter(Boolean) : (field.def || []);
            control = `<div class="check-group">${field.options.map(([optValue, optLabel]) =>
                `<label class="check-inline"><input type="checkbox" name="${field.name}" value="${escapeHtml(optValue)}" data-group="1" ${current.includes(optValue) ? 'checked' : ''}> ${escapeHtml(optLabel)}</label>`
            ).join('')}</div>`;
        } else if (field.type === 'select') {
            if (field.options) {
                control = `<select name="${field.name}" class="input-select">${field.options.map(option =>
                    `<option value="${escapeHtml(option)}" ${String(value) === option ? 'selected' : ''}>${escapeHtml(option)}</option>`
                ).join('')}</select>`;
            } else {
                control = `<select name="${field.name}" class="input-select" data-options="${escapeHtml(field.optSource)}"><option>Loading...</option></select>`;
            }
        } else {
            control = `<input name="${field.name}" type="${field.type === 'number' ? 'number' : 'text'}" value="${escapeHtml(String(value ?? ''))}" placeholder="${escapeHtml(field.placeholder || '')}" ${field.required ? 'required' : ''}>`;
        }
        return `<label>${escapeHtml(field.label)}${control}</label>`;
    }).join('') + modalBulkBlock(cfg, row);
}

function modalBulkBlock(cfg, row) {
    if (!cfg.bulk || row) return '';
    const order = cfg.bulk.order.map((name, index) => `${index + 1}. ${escapeHtml(name)}`).join('  |  ');
    return `<div class="bulk-block">
        <label class="bulk-toggle"><input type="checkbox" name="__bulk" id="manager-bulk-toggle"> একাধিক একসাথে যোগ করুন (bulk)</label>
        <div id="manager-bulk-area" class="hidden">
            <div class="bulk-hint">${escapeHtml(cfg.bulk.hint || '')}</div>
            <p class="bulk-order-line"><small>নিচের order-এ `|` দিয়ে আলাদা করে লিখুন: ${order}</small></p>
            <textarea name="__bulk-data" rows="6" placeholder="প্রতি সারিতে একটি"></textarea>
        </div>
    </div>`;
}

async function fillDynamicSelects(form, row) {
    for (const select of $$('[data-options]', form)) {
        const source = select.dataset.options;
        const current = row ? row[select.name] : '';
        try {
            const options = await loadOptions(source);
            select.innerHTML = options.map(option =>
                `<option value="${escapeHtml(option)}" ${String(current) === option ? 'selected' : ''}>${escapeHtml(option)}</option>`
            ).join('');
            if (current && ![...select.options].some(option => option.value === current)) {
                select.insertAdjacentHTML('afterbegin', `<option value="${escapeHtml(current)}" selected>${escapeHtml(current)}</option>`);
            }
        } catch (error) {
            select.innerHTML = `<option value="">${escapeHtml(error.message)}</option>`;
        }
    }
}

async function openManagerModal(row) {
    modalRow = row || null;
    const cfg = MANAGER[managerType];
    $('#modal-title').textContent = (row ? 'Edit ' : 'Add ') + cfg.heading;
    const form = $('#modal-form');
    form.innerHTML = modalFields(cfg, row);
    await fillDynamicSelects(form, row);
    $('#modal-backdrop').classList.remove('hidden');
}

function closeManagerModal() {
    $('#modal-backdrop').classList.add('hidden');
    modalRow = null;
}

$('#modal-form').addEventListener('submit', async event => {
    event.preventDefault();
    const form = event.currentTarget;
    const cfg = MANAGER[managerType];
    const bulkToggle = $('[name="__bulk"]', form);
    const bulkArea = $('#manager-bulk-area', form);
    const values = {};
    try {
        if (bulkToggle && bulkToggle.checked && modalRow === null) {
            const raw = String($('[name="__bulk-data"]', form).value || '');
            const items = parseBulkLines(raw, cfg.bulk);
            if (items.length === 0) throw new Error('Bulk data-তে কোনো valid সারি নেই।');
            const result = await api('bulk', { type: managerType, items });
            const created = (result.results || []).filter(item => item.status === 'created').length;
            const duplicate = (result.results || []).filter(item => item.status === 'duplicate').length;
            const failed = (result.results || []).filter(item => item.status === 'error').length;
            closeManagerModal();
            toast(`বulk যোগ: ${created}টি তৈরি, ${duplicate}টি duplicate, ${failed}টি ব্যর্থ।`);
            await renderManagerTable();
            return;
        }
        $$('input[type="text"], input[type="number"], input[type="password"], select', form).forEach(input => {
            if (input.name) values[input.name] = input.value;
        });
        $$('input[type="checkbox"][data-single]', form).forEach(box => { values[box.name] = box.checked ? 'yes' : 'no'; });
        const groups = new Set([...$$('input[type="checkbox"][data-group]', form)].map(box => box.name));
        groups.forEach(group => {
            values[group] = [...$$(`input[type="checkbox"][name="${group}"]:checked`, form)].map(box => box.value).join(',');
        });
        if (modalRow && modalRow['.id']) values['.id'] = modalRow['.id'];
        await api('save', { type: managerType, data: values });
        closeManagerModal();
        toast('সংরক্ষিত হয়েছে।');
        await renderManagerTable();
    } catch (error) { toast(error.message); }
});

$('#modal-form').addEventListener('change', event => {
    if (event.target.name !== '__bulk') return;
    $('#manager-bulk-area', event.currentTarget).classList.toggle('hidden', !event.target.checked);
});

function parseBulkLines(raw, bulk) {
    const defaults = bulk.defaults || {};
    return String(raw || '').split('\n').map(line => line.trim()).filter(Boolean).map(line => {
        const parts = line.split('|').map(part => part.trim());
        const item = {};
        bulk.order.forEach((name, index) => {
            const value = parts[index];
            item[name] = (value && value !== '') ? value : (defaults[name] !== undefined ? defaults[name] : '');
        });
        return item;
    });
}

async function runDiagnose() {
    const box = $('#diagnose-box');
    box.classList.remove('hidden');
    box.innerHTML = '<div class="message info">Router scan হচ্ছে...</div>';
    try {
        const result = await api('diagnose');
        renderDiagnose(result.data);
    } catch (error) {
        box.innerHTML = `<div class="message error">${escapeHtml(error.message)}</div>`;
    }
}

function renderDiagnose(data) {
    const checks = (data && data.checks) || [];
    const fail = checks.filter(check => check.status === 'fail').length;
    const warn = checks.filter(check => check.status === 'warn').length;
    const ok = checks.length - fail - warn;
    const lines = checks.map(check => {
        const fix = check.fix
            ? `<button class="table-action fix" data-fix="${escapeHtml(check.fix)}" data-data="${encodeURIComponent(JSON.stringify(check.fixData || {}))}">Auto-fix →</button>`
            : '';
        return `<div class="diag-line ${check.status}"><span class="diag-badge">${check.status === 'ok' ? 'OK' : check.status === 'warn' ? 'WARN' : 'FAIL'}</span><div class="diag-text"><strong>${escapeHtml(check.label)}</strong><p>${escapeHtml(check.detail || '')}</p></div>${fix}</div>`;
    }).join('');
    box.innerHTML = `<div class="diag-summary"><span class="diag-ok">${ok} OK</span><span class="diag-warn">${warn} Warn</span><span class="diag-fail">${fail} Problem</span></div>${lines}`;
    $$('.fix-button, .table-action.fix', box).forEach(button => button.addEventListener('click', async () => {
        try {
            const fix = button.dataset.fix;
            const data = JSON.parse(decodeURIComponent(button.dataset.data) || '{}');
            await api('fix', { fix, data });
            toast('Auto-fix প্রয়োগ হয়েছে।');
            await runDiagnose();
        } catch (error) { toast(error.message); }
    }));
}

$('#diagnose-button').addEventListener('click', runDiagnose);

(async function resumeSession() {
    try {
        const result = await api('discover', { module: state.module });
        hydrateState(result);
        renderDiscovery(result.data);
        Object.keys(state.completed).forEach(markComplete);
        $('#connect-view').classList.add('hidden');
        showModuleView('hotspot');
        $('#disconnect-button').classList.remove('hidden');
    } catch (_) {
        // A missing/expired router session is the normal first-load state.
    }
})();
