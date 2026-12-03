'use strict';
/* Hotspot Command Center — single page app (vanilla JS, no build step) */

const App = (() => {
  const state = {
    page: 'dashboard',
    user: null,
    routers: [],
    aps: [],
    olts: [],
    onus: [],
    clients: [],
    arpRows: [],
    active: [],
    packages: [],
    settings: null,
    clientFilter: { tab: 'all', q: '', router: '', ap: '' },
    apFilterName: '',
    apQuery: '',
    apFilter: 'all',
    oltQuery: '',
    onuQuery: '',
    onuOltFilter: '',
    arpQuery: '',
    arpRouter: '',
    trackQuery: '',
    eventType: '',
    editingRouter: null,
    editingAp: null,
    editingOlt: null,
    editingOnu: null,
    editingPkg: null,
    confirmAction: null,
    lastSync: null
  };

  // ------------------------------------------------------------- utilities

  const $ = (id) => document.getElementById(id);
  const esc = (v) =>
    String(v === null || v === undefined ? '' : v).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

  function parseTs(value) {
    if (!value) return null;
    const s = String(value);
    if (/^\d{4}-\d{2}-\d{2}T/.test(s)) return Date.parse(s);
    return Date.parse(s.replace(' ', 'T') + 'Z');
  }

  function ago(value) {
    const t = parseTs(value);
    if (!t) return '—';
    const diff = Date.now() - t;
    if (diff < 0) return 'just now';
    const s = Math.floor(diff / 1000);
    if (s < 60) return `${s}s ago`;
    const m = Math.floor(s / 60);
    if (m < 60) return `${m}m ago`;
    const h = Math.floor(m / 60);
    if (h < 24) return `${h}h ${m % 60}m ago`;
    const d = Math.floor(h / 24);
    return `${d}d ${h % 24}h ago`;
  }

  function fmtBytes(n) {
    n = Number(n) || 0;
    if (n < 1024) return `${n} B`;
    const units = ['KB', 'MB', 'GB', 'TB'];
    let i = -1;
    do {
      n /= 1024;
      i += 1;
    } while (n >= 1024 && i < units.length - 1);
    return `${n.toFixed(n >= 100 ? 0 : 1)} ${units[i]}`;
  }

  function fmtNum(n) {
    return Number(n || 0).toLocaleString();
  }

  function apAdminUrl(value) {
    const host = String(value || '').trim();
    const parts = host.split('.');
    if (parts.length !== 4 || !parts.every((part) => /^\d{1,3}$/.test(part) && Number(part) <= 255)) return '';
    const [a, b] = parts.map(Number);
    const privateAddress = a === 10 || (a === 172 && b >= 16 && b <= 31) || (a === 192 && b === 168);
    return privateAddress ? `http://${host}/` : '';
  }

  function apAlerts(ap) {
    const alerts = [];
    const status = String(ap.status || '').toLowerCase();
    const dhcp = String(ap.dhcp_status || '').toLowerCase();
    if (status === 'offline' || status === 'disabled') alerts.push(status === 'offline' ? 'Offline' : 'Disabled');
    if (dhcp && dhcp !== 'bound') alerts.push('DHCP issue');
    if (!ap.interface) alerts.push('No client interface');
    if ((Number(ap.bytes_in) || 0) + (Number(ap.bytes_out) || 0) === 0) alerts.push('No traffic data');
    if (!(Number(ap.monthly_fee) > 0)) alerts.push('Billing missing');
    return alerts;
  }

  function phoneFromHotspot(username) {
    const match = String(username || '').match(/(?:\+?88)?01[3-9]\d{8}/);
    return match ? match[0] : '';
  }

  function statusBadge(status) {
    const s = String(status || 'unknown').toLowerCase();
    const label = s === 'online' ? 'Online' : s === 'offline' ? 'Offline' : s === 'disabled' ? 'Disabled' : 'Unknown';
    return `<span class="badge ${s}"><span class="dot ${s}"></span>${label}</span>`;
  }

  function toast(message, kind = 'ok') {
    const div = document.createElement('div');
    div.className = `toast ${kind}`;
    div.textContent = message;
    $('toasts').appendChild(div);
    setTimeout(() => div.remove(), 4200);
  }

  // API origins. Same origin by default; the single-file build can point at a
  // server on another port with window.HS_API_BASE, ?api=..., or the LAN
  // fallback the build script injects. When opened straight from disk the
  // default is localhost, and a LAN address is tried if that does not answer.
  const API_BASES = (() => {
    const list = [];
    const add = (value) => {
      const base = String(value || '').replace(/\/+$/, '');
      if (!list.includes(base)) list.push(base);
    };
    const configured = (typeof window !== 'undefined' && window.HS_API_BASE) || '';
    let fromQuery = '';
    try {
      fromQuery = new URLSearchParams(location.search).get('api') || '';
    } catch {
      /* ignore malformed location */
    }
    if (configured) add(configured);
    else if (fromQuery) add(fromQuery);
    else if (typeof location !== 'undefined' && !/^https?:$/.test(location.protocol)) add('http://localhost:3000');
    add('');
    const fallbacks = (typeof window !== 'undefined' && window.HS_API_FALLBACKS) || [];
    (Array.isArray(fallbacks) ? fallbacks : [fallbacks]).forEach(add);
    return list;
  })();
  let activeBase = 0;

  const TOKEN_KEY = 'hs_token';
  function readToken() {
    try {
      return localStorage.getItem(TOKEN_KEY) || '';
    } catch {
      return '';
    }
  }
  function writeToken(token) {
    try {
      if (token) localStorage.setItem(TOKEN_KEY, token);
      else localStorage.removeItem(TOKEN_KEY);
    } catch {
      /* storage unavailable — cookie session still works on same origin */
    }
  }

  function apiBase() {
    return API_BASES[activeBase] || '';
  }

  async function apiFetch(path, options) {
    const token = readToken();
    const headers = { 'Content-Type': 'application/json', ...(options.headers || {}) };
    if (token) headers.Authorization = `Bearer ${token}`;
    let lastError = null;
    for (let i = 0; i < API_BASES.length; i += 1) {
      const index = (activeBase + i) % API_BASES.length;
      try {
        const res = await fetch(`${API_BASES[index]}${path}`, {
          credentials: 'include',
          ...options,
          headers,
          body: options.body ? JSON.stringify(options.body) : undefined
        });
        activeBase = index;
        return res;
      } catch (err) {
        lastError = err;
      }
    }
    throw lastError || new Error('Network error');
  }

  async function api(path, options = {}) {
    const res = await apiFetch(path, options);
    if (res.status === 401) {
      showLogin();
      throw new Error('Not authenticated');
    }
    const text = await res.text();
    let data = null;
    try {
      data = text ? JSON.parse(text) : null;
    } catch {
      data = text;
    }
    if (!res.ok) throw new Error((data && data.error) || `Request failed (${res.status})`);
    return data;
  }

  // ------------------------------------------------------------ navigation

  const PAGE_META = {
    dashboard: ['Dashboard', 'Network overview — routers, access points and live clients'],
    aps: ['Access Points', 'Every AP under every MikroTik, with online/offline state and client counts'],
    olts: ['OLTs & PON', 'GPON/EPON OLTs, ONU mapping and MAC-table attribution'],
    clients: ['DHCP Clients', 'MikroTik-style lease details combined with Hotspot users, device details and phone numbers'],
    arp: ['IP / ARP List', 'MikroTik IP → ARP table with Hotspot usernames'],
    active: ['Active Users', 'Hotspot logins currently online, with traffic counters'],
    tracking: ['Device Tracking', 'Full history: which device used which AP, and when'],
    billing: ['Billing & Portal', 'Packages, automatic portal offers and activations'],
    events: ['Events', 'Connect / disconnect / AP status timeline'],
    settings: ['Settings', 'Branding, portal rules, credentials and system info']
  };

  function navigate(page, opts = {}) {
    if (opts.clientFilter) Object.assign(state.clientFilter, opts.clientFilter);
    state.page = page;
    document.querySelectorAll('.nav-item').forEach((n) => n.classList.toggle('active', n.dataset.page === page));
    document.querySelectorAll('.content > section').forEach((s) => s.classList.add('hidden'));
    const section = $(`page-${page}`);
    if (section) section.classList.remove('hidden');
    const [title, sub] = PAGE_META[page] || ['', ''];
    $('pageTitle').textContent = title;
    $('pageSub').textContent = sub;
    $('sidebar').classList.remove('open');
    requestAnimationFrame(syncClientStickyScroll);
    requestAnimationFrame(syncApStickyScroll);
    requestAnimationFrame(syncStickyTableHead);
    if (page === 'dashboard') loadDashboard();
    if (page === 'aps') loadAps();
    if (page === 'olts') loadOlts();
    if (page === 'clients') loadClients();
    if (page === 'arp') loadArp();
    if (page === 'active') loadActive();
    if (page === 'tracking') loadTracking();
    if (page === 'billing') loadBilling();
    if (page === 'events') loadEvents();
    if (page === 'settings') loadSettings();
  }

  function syncStickyTableHead() {
    let holder = $('stickyTableHead');
    if (!holder) {
      holder = document.createElement('div');
      holder.id = 'stickyTableHead';
      holder.className = 'sticky-table-head';
      holder.innerHTML = '<div class="sticky-table-head-scroll"><table><thead></thead></table></div>';
      document.querySelector('.main').appendChild(holder);
    }
    const page = state.page;
    const section = $(`page-${page}`);
    const tools = section && section.querySelector('.page-sticky-tools');
    const wrap = section && section.querySelector('.table-wrap');
    const table = wrap && wrap.querySelector('table');
    const head = table && table.querySelector('thead');
    if (!section || section.classList.contains('hidden') || !tools || !wrap || !table || !head) {
      holder.classList.remove('visible');
      return;
    }
    if (!wrap.dataset.stickyHeadBound) {
      wrap.addEventListener('scroll', () => requestAnimationFrame(syncStickyTableHead), { passive: true });
      wrap.dataset.stickyHeadBound = '1';
    }
    const toolsRect = tools.getBoundingClientRect();
    const wrapRect = wrap.getBoundingClientRect();
    const headRect = head.getBoundingClientRect();
    const headerHeight = Math.ceil(headRect.height || 36);
    if (headRect.top >= toolsRect.bottom - 1 || headRect.bottom <= toolsRect.bottom || wrapRect.bottom <= toolsRect.bottom + headerHeight) {
      holder.classList.remove('visible');
      return;
    }
    const cloneTable = holder.querySelector('table');
    const cloneHead = holder.querySelector('thead');
    cloneHead.innerHTML = head.innerHTML;
    cloneTable.style.width = `${table.scrollWidth}px`;
    cloneTable.style.transform = `translateX(-${wrap.scrollLeft}px)`;
    [...head.querySelectorAll('th')].forEach((th, index) => {
      const clone = cloneHead.querySelectorAll('th')[index];
      if (clone) clone.style.width = `${th.getBoundingClientRect().width}px`;
    });
    holder.style.left = `${wrapRect.left}px`;
    holder.style.top = `${toolsRect.bottom}px`;
    holder.style.width = `${wrap.clientWidth}px`;
    holder.style.height = `${headerHeight}px`;
    holder.classList.add('visible');
  }

  // -------------------------------------------------------------- dashboard

  async function loadDashboard() {
    const data = await api('/api/overview');
    state.routers = data.routers;
    renderStats(data.totals);
    renderRouterCards(data.routers);
    renderTopAps(data.topAps);
    renderEvents(data.events, $('recentEvents'));
    $('eventChip').textContent = `${data.totals.devices_online} devices online`;
    $('navAps').textContent = data.totals.aps;
    $('navOlts').textContent = data.totals.olts || 0;
    $('navClients').textContent = data.totals.devices;
    $('navActive').textContent = data.totals.hotspot_users;
    state.lastSync = data.serverTime;
  }

  function renderStats(t) {
    const cards = [
      { label: 'MikroTik routers', value: t.routers, foot: `${t.routers_online} of ${t.routers} online, ${t.routers_offline} offline`, color: 'var(--accent)', icon: 'i-ap' },
      { label: 'Access points', value: t.aps, foot: `${t.aps_online} of ${t.aps} online, ${t.aps_offline} offline`, color: 'var(--violet)', icon: 'i-wifi' },
      { label: 'Devices online', value: t.devices_online, foot: `${t.devices} devices tracked in total`, color: 'var(--green)', icon: 'i-device' },
      { label: 'Hotspot users', value: t.hotspot_users, foot: 'currently logged in users', color: 'var(--amber)', icon: 'i-users' },
      { label: 'APs offline', value: t.aps_offline, foot: t.aps_offline ? 'needs attention now' : 'all access points healthy', color: 'var(--red)', icon: 'i-bell' },
      { label: 'Routers offline', value: t.routers_offline, foot: t.routers_offline ? 'check power / link' : 'all routers reachable', color: 'var(--accent-2)', icon: 'i-bolt' }
    ];
    $('statCards').innerHTML = cards
      .map(
        (c) => `<div class="card stat">
          <div class="stat-ico" style="color:${c.color}"><svg><use href="#${c.icon}"/></svg></div>
          <div class="stat-label">${c.label}</div>
          <div class="stat-value" style="color:${c.color}">${fmtNum(c.value)}</div>
          <div class="stat-foot">${esc(c.foot)}</div>
        </div>`
      )
      .join('');
  }

  function renderRouterCards(routers) {
    if (!routers.length) {
      $('routerCards').innerHTML = `<div class="card empty"><strong>No routers yet</strong>Add your first MikroTik to start syncing DHCP leases.</div>`;
      return;
    }
    $('routerCards').innerHTML = routers
      .map(
        (r) => `<div class="card router-card">
        <div class="rc-head">
          <span class="dot ${r.status}"></span>
          <div style="min-width:0">
            <div class="rc-name truncate">${esc(r.name)}</div>
            <div class="rc-loc">${esc(r.location || 'No location')}</div>
          </div>
          <div style="margin-left:auto">${statusBadge(r.status)}</div>
        </div>
        ${r.demo ? '<div class="chip" style="align-self:flex-start">demo data</div>' : ''}
        <div class="rc-metrics">
          <div class="rc-metric"><div class="k">APs</div><div class="v">${r.ap_online}/${r.ap_total}</div></div>
          <div class="rc-metric"><div class="k">Clients</div><div class="v">${r.clients_online}</div></div>
          <div class="rc-metric"><div class="k">Hotspot</div><div class="v">${r.hotspot_users}</div></div>
        </div>
        <div class="small dim">
          <span class="mono">${esc(r.host)}:${esc(r.api_port)}</span>
          ${r.sys_version ? ` · RouterOS ${esc(r.sys_version)}` : ''}
          ${r.uptime ? ` · up ${esc(r.uptime)}` : ''}
        </div>
        ${r.last_error ? `<div class="small" style="color:var(--red)">${esc(r.last_error)}</div>` : ''}
        <div class="rc-actions">
          <button class="btn btn-sm" onclick="App.syncRouter(${r.id})"><svg><use href="#i-refresh"/></svg> Sync</button>
          <button class="btn btn-sm" onclick="App.viewRouterClients(${r.id})"><svg><use href="#i-eye"/></svg> Clients</button>
          <button class="btn btn-sm" onclick="App.openRouterForm(${r.id})"><svg><use href="#i-edit"/></svg> Edit</button>
          <button class="btn btn-sm btn-danger" onclick="App.deleteRouter(${r.id})"><svg><use href="#i-trash"/></svg></button>
        </div>
      </div>`
      )
      .join('');
  }

  function renderTopAps(aps) {
    if (!aps.length) {
      $('topAps').innerHTML = `<div class="empty">No access points reported yet.</div>`;
      return;
    }
    const max = Math.max(...aps.map((a) => a.clients || 0), 1);
    $('topAps').innerHTML = aps
      .map(
        (a) => `<div style="padding:8px 0;cursor:pointer" onclick="App.viewApClients(${a.id})">
          <div class="flex items-center gap-2">
            <span class="dot online"></span>
            <div style="font-weight:600;font-size:12.5px" class="truncate">${esc(a.name)}</div>
            <div class="dim small truncate" style="margin-left:auto">${esc(a.router_name)}</div>
            <div class="mono" style="font-size:12px;min-width:34px;text-align:right">${a.clients}</div>
          </div>
          <div class="progress" style="margin-top:6px"><i style="width:${Math.round((a.clients / max) * 100)}%"></i></div>
        </div>`
      )
      .join('');
  }

  const EVENT_ICON = {
    'device-new': ['violet', 'New device'],
    'device-online': ['green', 'Connected'],
    'device-offline': ['red', 'Disconnected'],
    'router-offline': ['red', 'Router offline'],
    'ap-offline': ['amber', 'AP offline'],
    'ap-online': ['green', 'AP online'],
    login: ['green', 'Hotspot login'],
    logout: ['amber', 'Hotspot logout']
  };

  function renderEvents(events, container) {
    if (!container) return;
    if (!events.length) {
      container.innerHTML = `<div class="empty">No events yet.</div>`;
      return;
    }
    container.innerHTML = events
      .map((e) => {
        const [color, label] = EVENT_ICON[e.type] || ['', e.type];
        return `<div class="tl-item">
          <span class="tl-dot ${color}"></span>
          <div class="tl-body">
            <div class="tl-title">${esc(e.message || label)}</div>
            <div class="tl-meta">${esc(label)} · ${esc(e.router_name || '')}${e.ap_name ? ' · ' + esc(e.ap_name) : ''} · ${ago(e.ts)}</div>
          </div>
        </div>`;
      })
      .join('');
  }

  // ------------------------------------------------------------------ APs

  async function loadAps() {
    const rows = await api('/api/aps');
    state.aps = rows;
    const q = state.apQuery.toLowerCase();
    document.querySelectorAll('#apFilters .tab').forEach((tab) => tab.classList.toggle('active', tab.dataset.apFilter === state.apFilter));
    const filtered = rows.filter((a) => {
      const textMatch = !q || `${a.name} ${a.location} ${a.router_name} ${a.interface} ${a.mac} ${a.ip} ${a.model} ${a.vendor} ${a.ssid}`.toLowerCase().includes(q);
      if (!textMatch) return false;
      const alerts = apAlerts(a);
      if (state.apFilter === 'offline') return String(a.status).toLowerCase() === 'offline';
      if (state.apFilter === 'dhcp') return Boolean(a.dhcp_status) && String(a.dhcp_status).toLowerCase() !== 'bound';
      if (state.apFilter === 'silent') return alerts.includes('No traffic data');
      if (state.apFilter === 'billing') return alerts.includes('Billing missing');
      if (state.apFilter === 'alert') return alerts.length > 0;
      return true;
    });
    $('apTable').innerHTML = filtered.length
      ? filtered
          .map((a) => {
            const linkedOnline = Number(a.linked_online_clients || 0);
            const connected = Number(a.clients || 0) + linkedOnline;
            const countHelp = !a.interface
              ? 'No client-facing interface/VLAN set. APs that share one OLT VLAN (for example vlan602_HS) cannot be told apart by MikroTik — give this AP its own VLAN interface in Edit Access Point.'
              : `${Number(a.clients || 0)} detected by MikroTik; ${linkedOnline} online device${linkedOnline === 1 ? '' : 's'} manually linked`;
            const adminUrl = apAdminUrl(a.ip);
            const ipCell = a.ip
              ? `${adminUrl ? `<a href="${esc(adminUrl)}" target="_blank" rel="noopener noreferrer" title="Open AP admin page (reachable only on the same network or VPN)">${esc(a.ip)} ↗</a>` : `<span class="mono small">${esc(a.ip)}</span>`}<div class="small dim mono">${esc(a.mac || '—')}</div>`
              : `<span class="dim">—</span><div class="small dim mono">${esc(a.mac || '—')}</div>`;
            const alerts = apAlerts(a);
            const alertCell = alerts.length
              ? alerts.map((label) => `<span class="badge ${label === 'Offline' || label === 'Disabled' ? 'offline' : 'offered'}">${esc(label)}</span>`).join(' ')
              : '<span class="dim">—</span>';
            const canReboot = a.reboot_supported !== false;
            const rebootTitle = !canReboot
              ? a.reboot_reason || 'Reboot works only on MikroTik RouterOS APs.'
              : a.ip
                ? `Reboot ${a.name} via MikroTik API (${a.ip})`
                : 'Set the management IP to enable reboot';
            return `<tr>
        <td><div style="font-weight:600">${esc(a.name)}</div></td>
        <td><div class="cell-name">${esc(a.router_name)}</div></td>
        <td><span class="chip">${a.auto ? 'Auto · DHCP' : 'Manual'}</span></td>
        <td>${ipCell}</td>
        <td><div class="small">${esc(a.model || '—')}</div><div class="small dim">${esc(a.ssid ? `SSID: ${a.ssid}` : (a.vendor || ''))}</div></td>
        <td class="small">${a.olt_name ? `<div>${esc(a.olt_name)}</div><div class="small dim mono">${esc(a.pon_port || '')}${a.onu_serial ? ' · ' + esc(a.onu_serial) : ''}</div>` : '<span class="dim">—</span>'}</td>
        <td>${statusBadge(a.status)}</td>
        <td><span class="badge ${a.dhcp_status === 'bound' ? 'online' : 'offline'}">${esc(a.dhcp_status || '—')}</span><div class="small dim" style="margin-top:2px">${a.last_seen ? ago(a.last_seen) : '—'}</div></td>
        <td class="mono small">${esc(a.uptime || '—')}</td>
        <td class="right mono small">${fmtBytes(a.bytes_out)}<div class="small dim">in ${fmtBytes(a.bytes_in)}</div></td>
        <td class="right mono small">${fmtNum(a.connections || 0)}</td>
        <td class="right"><button class="btn btn-sm ${connected ? 'btn-primary' : ''}" ${connected ? '' : 'disabled'} title="${esc(countHelp)}" onclick="App.viewApClients(${a.id})">${fmtNum(connected)}</button></td>
        <td class="small">${esc(a.location || a.router_location || '—')}</td>
        <td>${alertCell}</td>
        <td class="right mono small">${Number(a.monthly_fee) > 0 ? `৳${fmtNum(a.monthly_fee)}` : '—'}</td>
        <td class="right nowrap">
          <button class="btn btn-sm" onclick="App.viewApClients(${a.id})">Details</button>
          <button class="btn btn-sm" title="${esc(rebootTitle)}" ${canReboot && a.ip ? '' : 'disabled'} onclick="App.rebootAp(${a.id})"><svg><use href="#i-power"/></svg></button>
          <button class="btn btn-sm" onclick="App.openApForm(${a.id})"><svg><use href="#i-edit"/></svg></button>
          <button class="btn btn-sm btn-danger" onclick="App.deleteAp(${a.id})"><svg><use href="#i-trash"/></svg></button>
        </td>
      </tr>`;
          })
          .join('')
      : `<tr><td colspan="16" class="empty">No access points match.</td></tr>`;
    requestAnimationFrame(syncApStickyScroll);
    requestAnimationFrame(syncStickyTableHead);
  }

  // --------------------------------------------------------------- OLTs

  function oltBrandCommands(brand) {
    const map = {
      Huawei: { onu: 'display ont info summary 0/1', mac: 'display mac-address all' },
      ZTE: { onu: 'show gpon onu state', mac: 'show mac' },
      VSOL: { onu: 'show onu all', mac: 'show mac all' },
      BDCOM: { onu: 'show onu info', mac: 'show mac' }
    };
    return map[brand] || map.ZTE;
  }

  async function loadOlts() {
    const [rows, aps] = await Promise.all([api('/api/olts'), api('/api/aps')]);
    state.olts = rows;
    state.aps = aps;
    $('navOlts').textContent = fmtNum(rows.length);
    const q = state.oltQuery.toLowerCase();
    const filtered = rows.filter((o) => !q || `${o.name} ${o.brand} ${o.model} ${o.host} ${o.router_name} ${o.location} ${o.uplink_interface} ${o.vlan} ${o.notes}`.toLowerCase().includes(q));
    const onus = rows.reduce((n, o) => n + Number(o.onus || 0), 0);
    const onusOnline = rows.reduce((n, o) => n + Number(o.onus_online || 0), 0);
    const linked = rows.reduce((n, o) => n + Number(o.aps_linked || 0), 0);
    $('oltStats').innerHTML = [
      ['OLTs', fmtNum(rows.length), 'var(--violet)'],
      ['OLTs online', fmtNum(rows.filter((o) => o.status === 'online').length), 'var(--green)'],
      ['ONUs online', `${fmtNum(onusOnline)} / ${fmtNum(onus)}`, 'var(--accent)'],
      ['APs linked to PON', fmtNum(linked), 'var(--amber)']
    ]
      .map(
        ([label, value, color]) => `<div class="card" style="padding:14px 16px">
          <div class="stat-label">${esc(label)}</div>
          <div class="stat-value" style="color:${color};font-size:24px">${value}</div>
        </div>`
      )
      .join('');
    $('oltCards').innerHTML = filtered.length
      ? filtered
          .map(
            (o) => `<div class="card router-card">
        <div class="rc-head">
          <span class="dot ${esc(o.status || 'unknown')}"></span>
          <div style="min-width:0">
            <div class="rc-name truncate">${esc(o.name)}</div>
            <div class="rc-loc">${esc(o.brand || 'OLT')}${o.model ? ' · ' + esc(o.model) : ''}${o.location ? ' · ' + esc(o.location) : ''}</div>
          </div>
          <div style="margin-left:auto">${statusBadge(o.status)}</div>
        </div>
        <div class="rc-metrics">
          <div class="rc-metric"><div class="k">ONUs</div><div class="v">${Number(o.onus_online || 0)}/${Number(o.onus || 0)}</div></div>
          <div class="rc-metric"><div class="k">APs linked</div><div class="v">${Number(o.aps_linked || 0)}</div></div>
          <div class="rc-metric"><div class="k">MACs</div><div class="v">${Number(o.macs || 0)}</div></div>
        </div>
        <div class="small dim">
          <span class="mono">${esc(o.host || '—')}:${esc(o.port || '')}</span>
          · ${esc(String(o.protocol || '').toUpperCase() || '—')}
          ${o.router_name ? ` · under ${esc(o.router_name)}` : ''}
          ${o.uplink_interface ? ` · ${esc(o.uplink_interface)}` : ''}${o.vlan ? ` VLAN ${esc(o.vlan)}` : ''}
        </div>
        <div class="small dim">${o.last_sync ? `Last sync ${ago(o.last_sync)}` : 'Never synced'}${o.sys_descr ? ` · ${esc(o.sys_descr.slice(0, 90))}` : ''}</div>
        ${o.last_error ? `<div class="small" style="color:var(--red)">${esc(o.last_error)}</div>` : ''}
        <div class="rc-actions">
          <button class="btn btn-sm" onclick="App.syncOlt(${o.id})"><svg><use href="#i-refresh"/></svg> Sync</button>
          <button class="btn btn-sm" onclick="App.filterOnus(${o.id})"><svg><use href="#i-eye"/></svg> ONUs</button>
          <button class="btn btn-sm" onclick="App.openOltForm(${o.id})"><svg><use href="#i-edit"/></svg> Edit</button>
          <button class="btn btn-sm btn-danger" onclick="App.deleteOlt(${o.id})"><svg><use href="#i-trash"/></svg></button>
        </div>
      </div>`
          )
          .join('')
      : `<div class="card empty"><strong>No OLT added yet</strong>Add the OLT that feeds your APs, then sync it over Telnet or SNMP to import ONUs and map them to APs.</div>`;
    const filter = $('onuOltFilter');
    filter.innerHTML = '<option value="">All OLTs</option>' + rows.map((o) => `<option value="${o.id}">${esc(o.name)}</option>`).join('');
    filter.value = state.onuOltFilter;
    await loadOnus();
  }

  async function loadOnus() {
    if (!state.olts.length && !$('oltCards').innerHTML) return;
    const targets = state.onuOltFilter ? state.olts.filter((o) => String(o.id) === String(state.onuOltFilter)) : state.olts;
    let rows = [];
    if (targets.length) {
      const results = await Promise.all(targets.map((o) => api(`/api/olts/${o.id}/onus`).catch(() => ({ rows: [] }))));
      rows = results.flatMap((r) => r.rows || []);
    }
    state.onus = rows;
    const q = state.onuQuery.toLowerCase();
    if (q) rows = rows.filter((r) => `${r.pon_port} ${r.onu_index} ${r.serial} ${r.mac} ${r.name} ${r.status} ${r.ap_name} ${r.vlan}`.toLowerCase().includes(q));
    const oltName = new Map(state.olts.map((o) => [o.id, o.name]));
    $('onuCount').textContent = `${fmtNum(rows.length)} ONUs${state.onuOltFilter ? ' on selected OLT' : ''}`;
    $('onuTable').innerHTML = rows.length
      ? rows
          .map((r) => {
            const options = ['<option value="">— unlinked —</option>']
              .concat(state.aps.map((a) => `<option value="${a.id}" ${a.id === r.ap_id ? 'selected' : ''}>${esc(a.name)}${a.ip ? ' · ' + esc(a.ip) : ''}</option>`))
              .join('');
            return `<tr>
              <td class="small">${esc(oltName.get(r.olt_id) || '—')}</td>
              <td class="mono small">${esc(r.pon_port || '—')}</td>
              <td class="mono small">${esc(r.onu_index || '—')}</td>
              <td class="mono small">${esc(r.serial || '—')}</td>
              <td class="mono small">${esc(r.mac || '—')}</td>
              <td class="small">${esc(r.name || '—')}</td>
              <td>${statusBadge(r.status || 'unknown')}</td>
              <td class="mono small">${esc(r.rx_power ? r.rx_power + ' dBm' : '—')}</td>
              <td class="mono small">${esc(r.distance || '—')}</td>
              <td class="mono small">${esc(r.vlan || '—')}</td>
              <td><select style="min-width:180px" onchange="App.assignOnu(${r.id}, this.value)">${options}</select></td>
              <td class="right nowrap">
                <button class="btn btn-sm" onclick="App.openOnuForm(${r.id})"><svg><use href="#i-edit"/></svg></button>
                <button class="btn btn-sm btn-danger" onclick="App.deleteOnu(${r.id})"><svg><use href="#i-trash"/></svg></button>
              </td>
            </tr>`;
          })
          .join('')
      : `<tr><td colspan="12" class="empty">${state.olts.length ? 'No ONUs match. Sync the OLT or add an ONU manually.' : 'Add an OLT first.'}</td></tr>`;
    requestAnimationFrame(syncStickyTableHead);
  }

  function filterOnus(oltId) {
    state.onuOltFilter = String(oltId);
    const filter = $('onuOltFilter');
    if (filter) filter.value = state.onuOltFilter;
    loadOnus();
  }

  async function openOltForm(id) {
    state.editingOlt = id || null;
    if (!state.routers.length) state.routers = await api('/api/routers');
    if (!state.olts.length) state.olts = await api('/api/olts');
    $('of_router').innerHTML = '<option value="">— none —</option>' + state.routers.map((r) => `<option value="${r.id}">${esc(r.name)}</option>`).join('');
    $('oltModalTitle').textContent = id ? 'Edit OLT' : 'Add OLT';
    const o = id ? state.olts.find((x) => x.id === id) : null;
    $('of_name').value = o ? o.name : '';
    $('of_brand').value = o && o.brand ? o.brand : 'Huawei';
    $('of_model').value = o ? o.model : '';
    $('of_router').value = o && o.router_id ? o.router_id : '';
    $('of_location').value = o ? o.location : '';
    $('of_host').value = o ? o.host : '';
    $('of_protocol').value = o && o.protocol ? o.protocol : 'telnet';
    $('of_port').value = o && o.port ? o.port : 23;
    $('of_username').value = o ? o.username : '';
    $('of_password').value = '';
    $('of_password').placeholder = o && o.password_set ? '•••••• saved — leave blank to keep' : 'OLT password';
    $('of_password_clear').checked = false;
    $('of_password_clear_wrap').style.display = o && o.password_set ? '' : 'none';
    $('of_community').value = o ? o.community || 'public' : 'public';
    $('of_snmp_port').value = o && o.snmp_port ? o.snmp_port : 161;
    $('of_uplink_interface').value = o ? o.uplink_interface : '';
    $('of_vlan').value = o ? o.vlan : '';
    $('of_onu_command').value = o ? o.onu_command : '';
    $('of_mac_command').value = o ? o.mac_command : '';
    $('of_sync_interval').value = String(o && o.sync_interval ? o.sync_interval : 30);
    $('of_enabled').checked = o ? Boolean(o.enabled) : true;
    $('of_notes').value = o ? o.notes : '';
    $('oltSyncBtn').style.display = id ? '' : 'none';
    $('oltTestResult').innerHTML = '';
    const cmd = oltBrandCommands($('of_brand').value);
    $('of_onu_command').placeholder = cmd.onu;
    $('of_mac_command').placeholder = cmd.mac;
    openModal('oltModal');
  }

  function oltFormData() {
    return {
      name: $('of_name').value.trim(),
      brand: $('of_brand').value,
      model: $('of_model').value.trim(),
      router_id: $('of_router').value ? Number($('of_router').value) : null,
      location: $('of_location').value.trim(),
      host: $('of_host').value.trim(),
      protocol: $('of_protocol').value,
      port: Number($('of_port').value) || 23,
      username: $('of_username').value.trim(),
      password: $('of_password').value,
      clear_password: $('of_password_clear').checked,
      community: $('of_community').value.trim() || 'public',
      snmp_port: Number($('of_snmp_port').value) || 161,
      uplink_interface: $('of_uplink_interface').value.trim(),
      vlan: $('of_vlan').value.trim(),
      onu_command: $('of_onu_command').value.trim(),
      mac_command: $('of_mac_command').value.trim(),
      sync_interval: Number($('of_sync_interval').value) || 30,
      enabled: $('of_enabled').checked,
      notes: $('of_notes').value.trim()
    };
  }

  async function syncOlt(id) {
    const olt = state.olts.find((o) => o.id === id);
    toast(`Syncing ${olt ? olt.name : 'OLT'}…`);
    try {
      const res = await api(`/api/olts/${id}/sync`, { method: 'POST' });
      if (res.ok === false) toast(res.error || 'OLT sync failed', 'err');
      else toast(`Synced: ${res.onus} ONUs, ${res.macs} MAC entries, ${res.linked} APs linked`);
      loadOlts();
    } catch (err) {
      toast(err.message, 'err');
    }
  }

  async function syncAllOlts() {
    if (!state.olts.length) return toast('Add an OLT first', 'err');
    toast('Syncing all OLTs…');
    const results = await Promise.all(state.olts.map((o) => api(`/api/olts/${o.id}/sync`, { method: 'POST' }).catch((e) => ({ ok: false, error: e.message }))));
    const failed = results.filter((r) => r && r.ok === false).length;
    toast(failed ? `${failed} OLT(s) failed — open the card for details` : 'All OLTs synced', failed ? 'err' : '');
    loadOlts();
  }

  async function deleteOlt(id) {
    confirmDialog('Delete this OLT, its ONU list and MAC table? APs stay, but their OLT/PON links are cleared.', async () => {
      await api(`/api/olts/${id}`, { method: 'DELETE' });
      toast('OLT deleted');
      loadOlts();
    });
  }

  async function assignOnu(onuId, apId) {
    try {
      const onu = state.onus.find((o) => o.id === onuId);
      await api(`/api/olts/${onu.olt_id}/onus/${onuId}`, { method: 'PUT', body: { ap_id: apId ? Number(apId) : null } });
      toast(apId ? 'ONU linked to AP' : 'ONU unlinked');
      loadOlts();
    } catch (err) {
      toast(err.message, 'err');
    }
  }

  async function openOnuForm(id) {
    if (!state.olts.length) {
      toast('Add an OLT first', 'err');
      return openOltForm();
    }
    if (!state.aps.length) state.aps = await api('/api/aps');
    state.editingOnu = id || null;
    const onu = id ? state.onus.find((o) => o.id === id) : null;
    $('onuModalTitle').textContent = id ? 'Edit ONU' : 'Add ONU manually';
    $('nf_olt').innerHTML = state.olts.map((o) => `<option value="${o.id}">${esc(o.name)}</option>`).join('');
    $('nf_olt').value = onu ? onu.olt_id : state.onuOltFilter || state.olts[0].id;
    $('nf_ap').innerHTML = '<option value="">— unlinked —</option>' + state.aps.map((a) => `<option value="${a.id}">${esc(a.name)}</option>`).join('');
    $('nf_ap').value = onu && onu.ap_id ? onu.ap_id : '';
    $('nf_pon_port').value = onu ? onu.pon_port : '';
    $('nf_onu_index').value = onu ? onu.onu_index : '';
    $('nf_serial').value = onu ? onu.serial : '';
    $('nf_mac').value = onu ? onu.mac : '';
    $('nf_name').value = onu ? onu.name : '';
    $('nf_status').value = onu ? onu.status || '' : '';
    $('nf_rx_power').value = onu ? onu.rx_power : '';
    $('nf_distance').value = onu ? onu.distance : '';
    $('nf_vlan').value = onu ? onu.vlan : '';
    $('nf_ip').value = onu ? onu.ip : '';
    openModal('onuModal');
  }

  async function deleteOnu(id) {
    const onu = state.onus.find((o) => o.id === id);
    if (!onu) return;
    confirmDialog('Delete this ONU row? The AP link is cleared but the AP itself stays.', async () => {
      await api(`/api/olts/${onu.olt_id}/onus/${id}`, { method: 'DELETE' });
      toast('ONU deleted');
      loadOlts();
    });
  }

  // --------------------------------------------------------------- clients

  async function loadArp() {
    if (!state.routers.length) state.routers = await api('/api/routers');
    const routerSelect = $('arpRouterFilter');
    if (routerSelect.options.length <= 1 && state.routers.length) {
      routerSelect.innerHTML = '<option value="">All MikroTik routers</option>' +
        state.routers.map((r) => `<option value="${r.id}">${esc(r.name)}</option>`).join('');
    }
    routerSelect.value = state.arpRouter;
    const params = new URLSearchParams();
    if (state.arpQuery) params.set('q', state.arpQuery);
    if (state.arpRouter) params.set('router_id', state.arpRouter);
    const rows = await api(`/api/arp?${params.toString()}`);
    state.arpRows = rows;
    $('navArp').textContent = fmtNum(rows.length);
    $('arpCount').textContent = `${fmtNum(rows.length)} ARP entries`;
    $('arpTable').innerHTML = rows.length
      ? rows.map((r) => {
          const flags = [r.dynamic ? 'D' : '', r.published ? 'P' : '', r.invalid ? 'I' : ''].filter(Boolean).join('');
          const status = String(r.status || '').trim() || (r.invalid ? 'Invalid' : !r.mac ? 'Incomplete' : r.complete ? 'Reachable' : r.dynamic ? 'Dynamic' : 'Static');
          const statusKey = status.toLowerCase();
          const statusClass = r.invalid || /invalid|incomplete|failed|unreachable/.test(statusKey)
            ? 'offline'
            : r.dynamic || r.complete || /reachable|complete|bound/.test(statusKey)
              ? 'online'
              : statusKey === 'static' ? 'static' : 'waiting';
          return `<tr>
            <td class="mono"><span class="chip">${esc(flags || '—')}</span></td>
            <td class="mono">${esc(r.address || '—')}</td>
            <td class="mono">${esc(r.mac || '—')}</td>
            <td class="mono small">${esc(r.interface || '—')}</td>
            <td class="mono small">${esc(r.vrf || '—')}</td>
            <td>${esc(r.resolved_hostname || r.hostname || '—')}</td>
            <td><span class="badge ${statusClass}">${esc(status)}</span></td>
            <td>${esc(r.hotspot_username || '—')}</td>
            <td><div class="small">${esc(r.router_name)}</div>${r.router_status !== 'online' ? '<div class="small dim">Router offline · showing last sync</div>' : ''}</td>
            <td class="small muted nowrap">${r.last_seen ? ago(r.last_seen) : ago(r.last_sync)}</td>
          </tr>`;
        }).join('')
      : '<tr><td colspan="10" class="empty">No ARP entries yet. Sync a MikroTik router to load its IP → ARP list.</td></tr>';
    requestAnimationFrame(syncStickyTableHead);
  }

  function syncClientStickyScroll() {
    const sticky = $('clientStickyScroll');
    const inner = $('clientStickyScrollInner');
    const wrap = document.querySelector('#page-clients .table-wrap');
    const table = wrap && wrap.querySelector('table');
    if (!sticky || !inner || !wrap || !table) return;

    const active = state.page === 'clients' && !$('page-clients').classList.contains('hidden');
    const overflow = table.scrollWidth > wrap.clientWidth + 2;
    if (!active || !overflow) {
      sticky.classList.remove('visible');
      return;
    }

    const rect = wrap.getBoundingClientRect();
    sticky.style.left = `${Math.max(0, rect.left)}px`;
    sticky.style.width = `${Math.max(0, rect.width)}px`;
    inner.style.width = `${table.scrollWidth}px`;
    sticky.classList.add('visible');
    if (Math.abs(sticky.scrollLeft - wrap.scrollLeft) > 1) sticky.scrollLeft = wrap.scrollLeft;

    if (!sticky.dataset.scrollBound) {
      sticky.addEventListener('scroll', () => {
        const currentWrap = document.querySelector('#page-clients .table-wrap');
        if (currentWrap && Math.abs(currentWrap.scrollLeft - sticky.scrollLeft) > 1) currentWrap.scrollLeft = sticky.scrollLeft;
      }, { passive: true });
      sticky.dataset.scrollBound = '1';
    }
    if (!wrap.dataset.stickyScrollBound) {
      wrap.addEventListener('scroll', () => {
        if (Math.abs(sticky.scrollLeft - wrap.scrollLeft) > 1) sticky.scrollLeft = wrap.scrollLeft;
      }, { passive: true });
      wrap.dataset.stickyScrollBound = '1';
    }
  }

  function syncApStickyScroll() {
    const sticky = $('apStickyScroll');
    const inner = $('apStickyScrollInner');
    const wrap = document.querySelector('#page-aps .table-wrap');
    const table = wrap && wrap.querySelector('table');
    if (!sticky || !inner || !wrap || !table) return;

    const active = state.page === 'aps' && !$('page-aps').classList.contains('hidden');
    const overflow = table.scrollWidth > wrap.clientWidth + 2;
    if (!active || !overflow) {
      sticky.classList.remove('visible');
      return;
    }

    const rect = wrap.getBoundingClientRect();
    sticky.style.left = `${Math.max(0, rect.left)}px`;
    sticky.style.width = `${Math.max(0, rect.width)}px`;
    inner.style.width = `${table.scrollWidth}px`;
    sticky.classList.add('visible');
    if (Math.abs(sticky.scrollLeft - wrap.scrollLeft) > 1) sticky.scrollLeft = wrap.scrollLeft;

    if (!sticky.dataset.scrollBound) {
      sticky.addEventListener('scroll', () => {
        const currentWrap = document.querySelector('#page-aps .table-wrap');
        if (currentWrap && Math.abs(currentWrap.scrollLeft - sticky.scrollLeft) > 1) currentWrap.scrollLeft = sticky.scrollLeft;
      }, { passive: true });
      sticky.dataset.scrollBound = '1';
    }
    if (!wrap.dataset.stickyScrollBound) {
      wrap.addEventListener('scroll', () => {
        if (Math.abs(sticky.scrollLeft - wrap.scrollLeft) > 1) sticky.scrollLeft = wrap.scrollLeft;
      }, { passive: true });
      wrap.dataset.stickyScrollBound = '1';
    }
  }

  async function loadClients() {
    const f = state.clientFilter;
    const params = new URLSearchParams();
    if (f.router) params.set('router_id', f.router);
    if (f.ap) params.set('ap_id', f.ap);
    if (f.q) params.set('q', f.q);
    if (f.tab === 'static' || f.tab === 'dynamic') params.set('type', f.tab);
    if (f.tab === 'bound') params.set('online', '1');
    const data = await api(`/api/clients?${params.toString()}`);
    state.clients = data.rows;
    renderClients(data);
  }

  function renderClients(data) {
    $('clientCount').textContent = `${data.rows.length} of ${data.total} leases shown`;
    const chip = $('apFilterChip');
    if (state.clientFilter.ap) {
      chip.textContent = `AP: ${state.apFilterName || data.rows[0]?.ap_name || 'filtered'} ✕`;
      chip.classList.remove('hidden');
    } else {
      chip.classList.add('hidden');
    }
    const routerFilter = $('clientRouterFilter');
    if (routerFilter.options.length <= 1 && state.routers.length) {
      routerFilter.innerHTML =
        '<option value="">All routers</option>' +
        state.routers.map((r) => `<option value="${r.id}">${esc(r.name)}</option>`).join('');
    }
    routerFilter.value = state.clientFilter.router || '';
    document.querySelectorAll('#clientTabs .tab').forEach((tab) => tab.classList.toggle('active', tab.dataset.filter === state.clientFilter.tab));
    if (!data.rows.length) {
      $('clientTable').innerHTML = `<tr><td colspan="22" class="empty">No clients match this filter.</td></tr>`;
      requestAnimationFrame(syncClientStickyScroll);
      requestAnimationFrame(syncStickyTableHead);
      return;
    }
    $('clientTable').innerHTML = data.rows
      .map((c) => {
        const leaseState = c.online ? 'bound' : 'waiting';
        const phone = c.phone || phoneFromHotspot(c.hotspot_username);
        return `<tr style="cursor:pointer" onclick="App.openDevice('${esc(c.mac)}')">
        <td class="mono">${esc(c.ip || '—')}</td>
        <td class="mono">${esc(c.mac)}</td>
        <td class="mono small">${esc(c.dhcp_client_id || '—')}</td>
        <td class="mono small">${esc(c.dhcp_server || '—')}</td>
        <td class="mono small">${esc(c.dhcp_routes || '—')}</td>
        <td class="mono">${esc(c.dhcp_active_address || '—')}</td>
        <td class="mono small">${esc(c.dhcp_active_mac || '—')}</td>
        <td><div class="cell-name" style="font-weight:600">${esc(c.hostname || c.label || '—')}</div>${c.label && c.hostname ? `<div class="small dim">${esc(c.label)}</div>` : ''}</td>
        <td class="small">${esc(c.dhcp_active_hostname || '—')}</td>
        <td class="mono small">${esc(c.dhcp_active_class_id || '—')}</td>
        <td class="mono small">${esc(c.dhcp_bridge || '—')}</td>
        <td class="small">${esc(c.hotspot_username || '—')}</td>
        <td class="mono small">${esc(phone || '—')}</td>
        <td class="small"><div class="cell-name">${esc(c.router_name || '—')}</div><div class="dim">${esc(c.linked_ap_name || c.ap_name || '—')}${c.linked_ap_name ? ' · manual link' : ''}</div></td>
        <td><span class="badge ${c.lease_type === 'static' ? 'static' : 'dynamic'}">${c.lease_type === 'static' ? 'Static' : 'Dynamic'}</span></td>
        <td><span class="badge ${leaseState}">${esc(c.dhcp_status || leaseState)}</span></td>
        <td class="mono small">${esc(c.dhcp_expires_after || '—')}</td>
        <td class="small muted nowrap">${c.last_seen ? ago(c.last_seen) : '—'}</td>
        <td class="small"><span class="chip">${esc(c.device_type || 'Unknown')}</span><div class="dim">${esc(c.os || '')}</div></td>
        <td class="mono small dim hide-md">${esc(c.device_version || '—')}</td>
        <td class="small truncate" style="max-width:160px">${esc(c.comment || '')}</td>
        <td class="right"><button class="btn btn-sm btn-ghost"><svg><use href="#i-eye"/></svg></button></td>
      </tr>`;
      })
      .join('');
    requestAnimationFrame(syncClientStickyScroll);
    requestAnimationFrame(syncStickyTableHead);
  }

  // ---------------------------------------------------------- active users

  async function loadActive() {
    const rows = await api('/api/active');
    state.active = rows;
    const down = rows.reduce((a, r) => a + Number(r.bytes_out || 0), 0);
    const up = rows.reduce((a, r) => a + Number(r.bytes_in || 0), 0);
    const routers = new Set(rows.map((r) => r.router_id)).size;
    const aps = new Set(rows.map((r) => r.ap_id)).size;
    $('activeStats').innerHTML = [
      ['Active logins', rows.length, 'var(--green)'],
      ['Downloaded', fmtBytes(down), 'var(--accent)'],
      ['Uploaded', fmtBytes(up), 'var(--violet)'],
      ['Spread over', `${aps} APs / ${routers} routers`, 'var(--amber)']
    ]
      .map(
        ([label, value, color]) => `<div class="card stat"><div class="stat-label">${label}</div><div class="stat-value" style="color:${color};font-size:${String(value).length > 10 ? '17px' : '24px'}">${esc(value)}</div></div>`
      )
      .join('');

    $('activeTable').innerHTML = rows.length
      ? rows
          .map(
            (u) => `<tr>
          <td style="font-weight:600">${esc(u.username || '—')}</td>
          <td class="mono">${esc(u.address || '—')}</td>
          <td class="mono small">${esc(u.mac || '—')}</td>
          <td>${esc(u.ap_name || '—')}</td>
          <td class="small">${esc(u.router_name || '—')}</td>
          <td class="mono small">${esc(u.uptime || '—')}</td>
          <td class="right mono small">${fmtBytes(u.bytes_out)}</td>
          <td class="right mono small">${fmtBytes(u.bytes_in)}</td>
          <td class="small"><span class="chip">${esc(u.login_by || '—')}</span></td>
        </tr>`
          )
          .join('')
      : `<tr><td colspan="9" class="empty">No active hotspot logins right now.</td></tr>`;
    requestAnimationFrame(syncStickyTableHead);
  }

  // ------------------------------------------------------------- tracking

  async function loadTracking() {
    const data = await api('/api/clients?limit=2000');
    const q = state.trackQuery.toLowerCase();
    let rows = data.rows;
    if (q) rows = rows.filter((r) => `${r.mac} ${r.ip} ${r.hostname} ${r.vendor} ${r.device_type} ${r.ap_name}`.toLowerCase().includes(q));
    const online = rows.filter((r) => r.online).length;
    const totalSessions = rows.reduce((a, r) => a + Number(r.sessions || 0), 0);
    const vendors = new Set(rows.map((r) => r.vendor).filter(Boolean)).size;
    $('trackStats').innerHTML = [
      ['Tracked devices', fmtNum(rows.length), 'var(--accent)'],
      ['Online now', fmtNum(online), 'var(--green)'],
      ['Recorded sessions', fmtNum(totalSessions), 'var(--violet)'],
      ['Vendors seen', fmtNum(vendors), 'var(--amber)']
    ]
      .map(([l, v, c]) => `<div class="card stat"><div class="stat-label">${l}</div><div class="stat-value" style="color:${c}">${v}</div></div>`)
      .join('');

    $('trackTable').innerHTML = rows.length
      ? rows
          .map(
            (d) => `<tr style="cursor:pointer" onclick="App.openDevice('${esc(d.mac)}')">
          <td><div style="font-weight:600">${esc(d.hostname || d.label || '—')}</div><div class="small dim mono">${esc(d.ip || '')}</div></td>
          <td class="mono small">${esc(d.mac)}</td>
          <td class="small"><span class="chip">${esc(d.device_type || 'Unknown')}</span><div class="small dim" style="margin-top:2px">${esc(d.vendor || '—')}</div></td>
          <td class="small cell-name">${esc(d.ap_name || '—')}</td>
          <td class="right mono">${d.sessions}</td>
          <td class="small muted">${d.first_seen ? ago(d.first_seen) : '—'}</td>
          <td class="small muted">${d.last_seen ? ago(d.last_seen) : '—'}</td>
          <td>${d.online ? statusBadge('online') : statusBadge('offline')}</td>
        </tr>`
          )
          .join('')
      : `<tr><td colspan="8" class="empty">No devices tracked yet.</td></tr>`;
    requestAnimationFrame(syncStickyTableHead);
  }

  // -------------------------------------------------------------- billing

  async function loadBilling() {
    const [packages, orders, portal] = await Promise.all([
      api('/api/packages'),
      api('/api/orders'),
      api('/api/portal/config')
    ]);
    state.packages = packages;
    state.portal = portal;

    $('pkgGrid').innerHTML = packages.length
      ? packages
          .map(
            (p) => `<div class="card pkg" style="background:rgba(255,255,255,0.02)">
          <div class="flex items-center gap-2">
            <div style="min-width:0">
              <div style="font-weight:700">${esc(p.name)}</div>
              <div class="small dim">${esc(p.description || '')}</div>
            </div>
            ${p.popular ? '<span class="ribbon" style="position:static;margin-left:auto">Popular</span>' : ''}
          </div>
          <div class="price">৳${fmtNum(p.price)} <small>/ ${esc(p.duration)}</small></div>
          <div class="flex gap-2" style="flex-wrap:wrap">
            <span class="chip">${esc(p.speed || '—')}</span>
            <span class="chip">${p.devices} device${p.devices > 1 ? 's' : ''}</span>
            <span class="badge ${p.status === 'active' ? 'online' : 'offline'}">${esc(p.status)}</span>
          </div>
          <div class="flex gap-2">
            <button class="btn btn-sm" onclick="App.openPkgForm(${p.id})"><svg><use href="#i-edit"/></svg> Edit</button>
            <button class="btn btn-sm btn-danger" onclick="App.deletePkg(${p.id})"><svg><use href="#i-trash"/></svg></button>
          </div>
        </div>`
          )
          .join('')
      : `<div class="empty">No packages yet.</div>`;

    $('orderTable').innerHTML = orders.length
      ? orders
          .map(
            (o) => `<tr>
          <td><div style="font-weight:600">${esc(o.hostname || o.mac)}</div><div class="small dim mono">${esc(o.mac)}</div></td>
          <td>${esc(o.package_name || '—')}</td>
          <td class="right mono">৳${fmtNum(o.price)}</td>
          <td class="small muted">${o.created_at ? ago(o.created_at) : '—'}</td>
          <td class="small muted">${o.expires_at ? new Date(parseTs(o.expires_at)).toLocaleString() : '—'}</td>
          <td><span class="badge ${parseTs(o.expires_at) > Date.now() ? 'online' : 'offline'}">${parseTs(o.expires_at) > Date.now() ? 'active' : 'expired'}</span></td>
        </tr>`
          )
          .join('')
      : `<tr><td colspan="6" class="empty">No activations yet.</td></tr>`;

    renderPortalPreview();
    refreshOffer();
  }

  function renderPortalPreview() {
    const p = state.portal || {};
    const pkgs = state.packages.slice(0, 4);
    $('portalPreview').innerHTML = `
      <div class="pp-head">
        <div class="flex items-center gap-2">
          <div class="brand-mark" style="width:32px;height:32px;font-size:13px">${esc((p.brand || 'HS').slice(0, 2).toUpperCase())}</div>
          <div>
            <div style="font-weight:700">${esc(p.brand || 'Hotspot Portal')}</div>
            <div class="small dim">${esc(p.headline || 'Choose a package to get online')}</div>
          </div>
        </div>
      </div>
      <div class="pp-body">
        ${pkgs
          .map(
            (k) => `<div class="pp-plan ${k.popular ? 'best' : ''}">
              <div>
                <div style="font-weight:700;font-size:12.5px">${esc(k.name)}</div>
                <div class="small dim">${esc(k.speed)} · ${esc(k.duration)}</div>
              </div>
              <div style="margin-left:auto;font-weight:800">৳${fmtNum(k.price)}</div>
            </div>`
          )
          .join('')}
        <div class="small dim" style="text-align:center">${p.enabled ? 'Auto-offer enabled' : 'Auto-offer disabled'}</div>
      </div>`;
  }

  async function refreshOffer() {
    const mac = ($('offerMac') && $('offerMac').value.trim()) || '';
    const box = $('offerResult');
    if (!box) return;
    if (!mac) {
      box.innerHTML = '<span class="dim">Enter a MAC to preview the portal offer.</span>';
      return;
    }
    try {
      const data = await api(`/api/portal/offer?mac=${encodeURIComponent(mac)}`);
      const reasonText = {
        'active-subscription': 'Device already has an active package',
        'returning-customer': 'Returning customer — same package as last time',
        'new-device-trial': 'New device — free trial is offered first',
        'portal-default': 'Portal default package',
        'most-popular': 'Most popular package',
        'no-packages': 'No packages configured'
      }[data.reason] || data.reason;
      box.innerHTML = data.offer
        ? `<div class="card" style="background:rgba(34,211,238,0.06);border-color:rgba(34,211,238,0.3);padding:12px">
            <div style="font-weight:700">${esc(data.offer.name)} — ৳${fmtNum(data.offer.price)}</div>
            <div class="small dim">${esc(data.offer.speed)} · ${esc(data.offer.duration)}</div>
            <div class="small" style="margin-top:6px;color:var(--accent)">${esc(reasonText)}</div>
            ${data.device ? `<div class="small dim" style="margin-top:6px">Device: ${esc(data.device.hostname || 'unknown')} · ${esc(data.device.device_type || '')}</div>` : '<div class="small dim" style="margin-top:6px">Device not seen on the network yet</div>'}
          </div>`
        : '<span class="dim">No package available.</span>';
    } catch (err) {
      box.innerHTML = `<span style="color:var(--red)">${esc(err.message)}</span>`;
    }
  }

  // --------------------------------------------------------------- events

  async function loadEvents() {
    const rows = await api('/api/events?limit=300');
    const filtered = state.eventType ? rows.filter((r) => r.type === state.eventType) : rows;
    renderEvents(filtered, $('eventList'));
  }

  // ------------------------------------------------------------- settings

  async function loadSettings() {
    const [s, sys, packages] = await Promise.all([api('/api/settings'), api('/api/system'), api('/api/packages')]);
    state.settings = s;
    $('setCompany').value = s.general.company || '';
    $('setPhone').value = s.general.supportPhone || '';
    $('setCurrency').value = s.general.currency || 'BDT';
    $('setInterval').value = s.general.defaultSyncInterval || 5;
    $('setSyncPaused').checked = Boolean(s.general.syncPaused);
    $('setHeadline').value = s.portal.headline || '';
    $('setShowTrial').checked = Boolean(s.portal.showTrial);
    $('setPortalEnabled').checked = Boolean(s.portal.enabled);
    $('setDefaultPkg').innerHTML =
      '<option value="">Auto (popular package)</option>' +
      packages.map((p) => `<option value="${p.id}" ${s.portal.defaultPackageId === p.id ? 'selected' : ''}>${esc(p.name)}</option>`).join('');
    $('sysInfo').innerHTML = `
      <div class="k">Version</div><div class="v">${esc(sys.version)}</div>
      <div class="k">Node.js</div><div class="v mono">${esc(sys.node)}</div>
      <div class="k">Database</div><div class="v mono small">${esc(sys.db)}</div>
      <div class="k">Uptime</div><div class="v">${Math.floor(sys.uptime / 60)} min</div>
      <div class="k">Routers</div><div class="v">${sys.routers} (${sys.demoRouters} demo)</div>
      <div class="k">Memory</div><div class="v">${fmtBytes(sys.memory)}</div>`;
  }

  // --------------------------------------------------------- router modal

  async function openRouterForm(id) {
    state.editingRouter = id || null;
    const r = id ? (await api(`/api/routers/${id}`)) : null;
    $('routerModalTitle').textContent = r ? 'Edit Router' : 'Add MikroTik';
    $('rf_type').value = r ? r.type : 'both';
    $('rf_name').value = r ? r.name : '';
    $('rf_location').value = r ? r.location : '';
    $('rf_host').value = r ? r.host : '';
    $('rf_port').value = r ? r.api_port : 8728;
    $('rf_user').value = r ? r.username : 'admin';
    $('rf_pass').value = '';
    $('rf_pass').placeholder = r && r.has_password ? '•••••• (unchanged)' : 'Router password';
    $('rf_rsecret').value = '';
    $('rf_rsecret').placeholder = r && r.has_radius_secret ? '•••••• (unchanged)' : 'RADIUS secret';
    $('rf_rsrv').value = r ? r.radius_server : '';
    $('rf_rauth').value = r ? `${r.radius_auth_port} / ${r.radius_acct_port}` : '2812 / 2813';
    $('rf_coa').value = r ? r.coa_port : 4799;
    $('rf_interval').value = r ? String(r.sync_interval) : '5';
    $('rf_ssl').checked = Boolean(r && r.api_ssl);
    $('routerTestResult').innerHTML = '';
    openModal('routerModal');
  }

  function routerFormData() {
    const auth = ($('rf_rauth').value || '2812 / 2813').split('/');
    return {
      type: $('rf_type').value,
      name: $('rf_name').value.trim(),
      location: $('rf_location').value.trim(),
      host: $('rf_host').value.trim(),
      api_port: Number($('rf_port').value) || 8728,
      api_ssl: $('rf_ssl').checked,
      username: $('rf_user').value.trim() || 'admin',
      password: $('rf_pass').value,
      radius_secret: $('rf_rsecret').value,
      radius_server: $('rf_rsrv').value.trim(),
      radius_auth_port: Number((auth[0] || '2812').trim()) || 2812,
      radius_acct_port: Number((auth[1] || '2813').trim()) || 2813,
      coa_port: Number($('rf_coa').value) || 4799,
      sync_interval: Number($('rf_interval').value) || 5
    };
  }

  // ------------------------------------------------------------- AP modal

  async function loadApInterfaces(routerId, selected) {
    const sel = $('af_interface');
    const custom = $('af_interface_custom');
    sel.innerHTML = '<option value="">Loading…</option>';
    custom.style.display = 'none';
    let ifaces = [];
    try {
      const res = await api(`/api/routers/${routerId}/interfaces`);
      ifaces = res.interfaces || [];
    } catch (e) {
      ifaces = [];
    }
    const opts = ifaces.map((i) => `<option value="${esc(i.name)}">${esc(i.name)}${i.type ? ' · ' + esc(i.type) : ''}${i.running ? '' : ' (down)'}</option>`).join('');
    sel.innerHTML = '<option value="">— select interface —</option>' +
      (ifaces.length ? opts : '<option value="" disabled>No interfaces reported</option>') +
      '<option value="__custom__">— type manually —</option>';
    if (selected && ifaces.some((i) => i.name === selected)) {
      sel.value = selected;
      custom.style.display = 'none';
    } else if (selected) {
      sel.value = '__custom__';
      custom.style.display = '';
      custom.value = selected;
    } else {
      sel.value = '';
      custom.style.display = 'none';
      custom.value = '';
    }
  }

  async function openApForm(id) {
    state.editingAp = id || null;
    state.editingApInterface = '';
    const routers = state.routers.length ? state.routers : await api('/api/routers');
    state.routers = routers;
    if (!state.olts.length) state.olts = await api('/api/olts');
    $('af_router').innerHTML = routers.map((r) => `<option value="${r.id}">${esc(r.name)}</option>`).join('');
    $('af_olt').innerHTML = '<option value="">— none —</option>' + state.olts.map((o) => `<option value="${o.id}">${esc(o.name)}${o.host ? ' · ' + esc(o.host) : ''}</option>`).join('');
    $('apModalTitle').textContent = id ? 'Edit Access Point' : 'Add Access Point';
    $('af_mgmt_user').value = 'admin';
    $('af_mgmt_password').value = '';
    $('af_mgmt_port').value = 8728;
    $('af_mgmt_ssl').checked = false;
    $('af_mgmt_clear').checked = false;
    $('af_mgmt_clear_wrap').style.display = 'none';
    $('af_olt').value = '';
    $('af_pon_port').value = '';
    $('af_onu_serial').value = '';
    $('af_onu_index').value = '';
    $('apModalTools').style.display = id ? 'flex' : 'none';
    if (id) {
      const all = await api('/api/aps');
      const ap = all.find((a) => a.id === id);
      if (ap) {
        applyApRebootSupport(ap);
        $('af_router').value = ap.router_id;
        $('af_name').value = ap.name;
        state.editingApInterface = ap.interface || '';
        $('af_interface').innerHTML = '<option value="">Loading…</option>';
        $('af_interface_custom').style.display = 'none';
        $('af_location').value = ap.location;
        $('af_model').value = ap.model;
        $('af_mac').value = ap.mac;
        $('af_ip').value = ap.ip;
        $('af_ssid').value = ap.ssid;
        $('af_monthly_fee').value = Number(ap.monthly_fee) || 0;
        $('af_mgmt_user').value = ap.mgmt_user || 'admin';
        $('af_mgmt_password').placeholder = ap.mgmt_password_set ? '•••••• saved — leave blank to keep' : 'AP admin password';
        $('af_mgmt_port').value = Number(ap.mgmt_port) || 8728;
        $('af_mgmt_ssl').checked = Boolean(ap.mgmt_ssl);
        $('af_mgmt_clear_wrap').style.display = ap.mgmt_password_set ? '' : 'none';
        $('af_olt').value = ap.olt_id || '';
        $('af_pon_port').value = ap.pon_port || '';
        $('af_onu_serial').value = ap.onu_serial || '';
        $('af_onu_index').value = ap.onu_index || '';
        openModal('apModal');
        await loadApInterfaces(ap.router_id, ap.interface);
        return;
      }
    }
    ['af_name', 'af_location', 'af_model', 'af_mac', 'af_ip', 'af_ssid'].forEach((k) => ($(k).value = ''));
    $('af_monthly_fee').value = 0;
    $('af_mgmt_password').placeholder = 'AP admin password';
    const firstRouter = routers[0] ? routers[0].id : null;
    if (firstRouter) $('af_router').value = firstRouter;
    applyApRebootSupport(null);
    openModal('apModal');
    if (firstRouter) await loadApInterfaces(firstRouter, '');
  }

  // ---------------------------------------------------------- package modal

  async function openPkgForm(id) {
    state.editingPkg = id || null;
    const p = id ? (await api('/api/packages')).find((x) => x.id === id) : null;
    $('pkgModalTitle').textContent = p ? 'Edit package' : 'New package';
    $('pf_name').value = p ? p.name : '';
    $('pf_price').value = p ? p.price : 0;
    $('pf_duration').value = p ? p.duration : '1 Day';
    $('pf_speed').value = p ? p.speed : '';
    $('pf_devices').value = p ? p.devices : 1;
    $('pf_desc').value = p ? p.description : '';
    $('pf_popular').checked = Boolean(p && p.popular);
    openModal('pkgModal');
  }

  // -------------------------------------------------------------- actions

  async function syncRouter(id) {
    toast('Syncing router…');
    try {
      const res = await api(`/api/routers/${id}/sync`, { method: 'POST' });
      if (res.ok === false) toast(res.error || 'Sync failed', 'err');
      else toast(`Synced: ${res.leases} leases, ${res.online} online, ${res.hotspotUsers} hotspot users`);
      if (state.page === 'dashboard') loadDashboard();
      if (state.page === 'aps') loadAps();
      if (state.page === 'clients') loadClients();
    } catch (err) {
      toast(err.message, 'err');
    }
  }

  async function syncAll() {
    toast('Syncing all routers…');
    try {
      await api('/api/routers', { method: 'GET' });
      const routers = await api('/api/routers');
      await Promise.all(routers.filter((r) => r.enabled).map((r) => api(`/api/routers/${r.id}/sync`, { method: 'POST' })));
      toast('All routers synced');
      navigate(state.page);
    } catch (err) {
      toast(err.message, 'err');
    }
  }

  async function deleteRouter(id) {
    confirmDialog('Delete this router and all of its access points?', async () => {
      await api(`/api/routers/${id}`, { method: 'DELETE' });
      toast('Router deleted');
      loadDashboard();
    });
  }

  async function deleteAp(id) {
    confirmDialog('Delete this access point?', async () => {
      await api(`/api/aps/${id}`, { method: 'DELETE' });
      toast('Access point deleted');
      loadAps();
    });
  }

  // -------------------------------------------------- AP reboot (MikroTik API)

  function applyApRebootSupport(ap) {
    const supported = !ap || ap.reboot_supported !== false;
    const testBtn = $('apTestBtn');
    const rebootBtn = $('apRebootBtn');
    const hint = $('apMgmtHint');
    if (testBtn) testBtn.disabled = !supported;
    if (rebootBtn) rebootBtn.disabled = !supported;
    if (hint) {
      hint.textContent = supported ? '' : ap.reboot_reason || 'Reboot works only on MikroTik RouterOS APs.';
      hint.style.display = supported ? 'none' : '';
    }
  }

  function apRebootBlocked(ap) {
    if (ap && ap.reboot_supported === false) {
      toast(ap.reboot_reason || 'Reboot works only on MikroTik RouterOS APs.', 'err');
      return true;
    }
    return false;
  }

  function apMgmtOverrides() {
    return {
      mgmt_host: $('af_ip').value.trim(),
      mgmt_user: $('af_mgmt_user').value.trim() || 'admin',
      mgmt_password: $('af_mgmt_password').value,
      mgmt_port: Number($('af_mgmt_port').value) || 8728,
      mgmt_ssl: $('af_mgmt_ssl').checked
    };
  }

  async function rebootAp(id, overrides = null) {
    let ap = (state.aps || []).find((a) => a.id === id);
    if (!ap) ap = (await api('/api/aps')).find((a) => a.id === id);
    if (!ap) return toast('Access point not found', 'err');
    if (apRebootBlocked(ap)) return;
    const host = (overrides && overrides.mgmt_host) || ap.ip;
    if (!host) return toast('Set the AP management IP first', 'err');
    confirmDialog(
      `Reboot "${ap.name}" (${host})? Only MikroTik/RouterOS APs support this. The AP restarts and its clients disconnect for about a minute.`,
      async () => {
        toast(`Rebooting ${ap.name}…`);
        try {
          const res = await api(`/api/aps/${id}/reboot`, { method: 'POST', body: overrides || {} });
          toast(`${res.identity || ap.name} is rebooting (MikroTik API)`);
          if (state.page === 'aps') loadAps();
        } catch (err) {
          toast(err.message, 'err');
        }
      }
    );
  }

  function rebootEditingAp() {
    if (!state.editingAp) return toast('Save the AP first', 'err');
    rebootAp(state.editingAp, apMgmtOverrides());
  }

  async function testEditingAp() {
    if (!state.editingAp) return toast('Save the AP first', 'err');
    const ap = (state.aps || []).find((a) => a.id === state.editingAp);
    if (apRebootBlocked(ap)) return;
    if (!$('af_ip').value.trim()) return toast('Set the management IP first', 'err');
    toast('Testing MikroTik API…');
    try {
      const res = await api(`/api/aps/${state.editingAp}/test`, { method: 'POST', body: apMgmtOverrides() });
      toast(`Connected: ${res.identity || 'MikroTik'} · RouterOS ${res.version || '?'} · ${res.latency} ms`);
    } catch (err) {
      toast(err.message, 'err');
    }
  }

  async function deletePkg(id) {
    confirmDialog('Delete this package?', async () => {
      await api(`/api/packages/${id}`, { method: 'DELETE' });
      toast('Package deleted');
      loadBilling();
    });
  }

  function viewRouterClients(id) {
    navigate('clients', { clientFilter: { router: String(id), ap: '', q: '', tab: 'all' } });
  }

  async function viewApClients(id) {
    let ap = state.aps.find((a) => a.id === id);
    if (!ap) {
      const all = await api('/api/aps');
      state.aps = all;
      ap = all.find((a) => a.id === id);
    }
    state.apFilterName = ap ? ap.name : '';
    navigate('clients', { clientFilter: { router: '', ap: String(id), q: '', tab: 'bound' } });
  }

  function clearApFilter() {
    state.clientFilter.ap = '';
    state.apFilterName = '';
    loadClients();
  }

  // ------------------------------------------------------- device drawer

  async function openDevice(mac) {
    const data = await api(`/api/clients/${encodeURIComponent(mac)}`);
    if (!state.aps.length) state.aps = await api('/api/aps');
    const d = data.device;
    $('drawerTitle').textContent = d.hostname || d.label || d.mac;
    $('drawerSub').textContent = `${d.mac} · ${d.device_type || 'Unknown device'}`;
    const pkgOptions = state.packages.length ? state.packages : await api('/api/packages');
    state.packages = pkgOptions;
    $('drawerBody').innerHTML = `
      <div class="flex items-center gap-2 mb-3">
        ${d.online ? statusBadge('online') : statusBadge('offline')}
        <span class="chip">${esc(d.device_type || 'Unknown')}</span>
        <span class="chip">${esc(d.vendor || 'Unknown vendor')}</span>
        ${d.os ? `<span class="chip">${esc(d.os)}</span>` : ''}
      </div>
      <div class="kv">
        <div class="k">IP address</div><div class="v mono">${esc(d.ip || '—')}</div>
        <div class="k">Hostname</div><div class="v">${esc(d.hostname || '—')}</div>
        <div class="k">Device version</div><div class="v mono small">${esc(d.device_version || '—')}</div>
        <div class="k">Router</div><div class="v">${esc(d.router_name || '—')}</div>
        <div class="k">Access point</div><div class="v">${esc(d.linked_ap_name || d.ap_name || '—')}</div>
        <div class="k">Lease type</div><div class="v">${esc(d.lease_type || '—')}</div>
        <div class="k">Comment</div><div class="v">${esc(d.comment || '—')}</div>
        <div class="k">First seen</div><div class="v">${d.first_seen ? new Date(parseTs(d.first_seen)).toLocaleString() : '—'}</div>
        <div class="k">Last seen</div><div class="v">${d.last_seen ? new Date(parseTs(d.last_seen)).toLocaleString() : '—'}</div>
        <div class="k">Sessions</div><div class="v">${d.sessions}</div>
      </div>

      <div class="card mt-3" style="background:rgba(255,255,255,0.02)">
        <div class="small" style="font-weight:700;margin-bottom:8px">Phone number</div>
        <div class="flex gap-2">
          <input id="drawerPhone" class="mono" value="${esc(d.phone || phoneFromHotspot(d.hotspot_username))}" placeholder="01XXXXXXXXX" />
          <button class="btn btn-primary btn-sm" onclick="App.savePhone('${esc(d.mac)}')">Save phone</button>
        </div>
        <div class="small dim" style="margin-top:6px">Auto-filled only when the Hotspot username looks like a Bangladesh mobile number; otherwise enter it manually.</div>
      </div>

      <div class="card mt-3" style="background:rgba(255,255,255,0.02)">
        <div class="small" style="font-weight:700;margin-bottom:8px">Link to Access Point (manual)</div>
        <div class="flex gap-2">
          <select id="drawerLinkedAp">
            <option value="">— none —</option>
            ${(state.aps.length ? state.aps : []).filter((a) => a.router_id === d.router_id).map((a) => `<option value="${a.id}" ${a.id === d.linked_ap_id ? 'selected' : ''}>${esc(a.name)}${a.ip ? ' · ' + esc(a.ip) : ''}</option>`).join('')}
          </select>
          <button class="btn btn-primary btn-sm" onclick="App.saveLinkedAp('${esc(d.mac)}')">Save link</button>
        </div>
        <div class="small dim" style="margin-top:6px">Flat L2 bridge: MikroTik cannot auto-detect which AP a client used. Assign manually to track per-AP counts.</div>
      </div>

      <div class="card mt-3" style="background:rgba(255,255,255,0.02)">
        <div class="small" style="font-weight:700;margin-bottom:8px">Activate a package</div>
        <div class="flex gap-2">
          <select id="drawerPkg">${pkgOptions.map((p) => `<option value="${p.id}">${esc(p.name)} — ৳${p.price}</option>`).join('')}</select>
          <button class="btn btn-primary btn-sm" onclick="App.activatePackage('${esc(d.mac)}')">Activate</button>
        </div>
      </div>

      <div class="mt-3">
        <div class="small" style="font-weight:700;margin-bottom:8px">Connection history</div>
        <div class="timeline">
          ${data.sessions
            .map(
              (s) => `<div class="tl-item">
              <span class="tl-dot ${s.ended_at ? '' : 'green'}"></span>
              <div class="tl-body">
                <div class="tl-title">${esc(s.ap_name || 'Unknown AP')} · ${esc(s.ip || '')}</div>
                <div class="tl-meta">${new Date(parseTs(s.started_at)).toLocaleString()} → ${s.ended_at ? new Date(parseTs(s.ended_at)).toLocaleString() : 'still connected'} · ${fmtBytes(s.bytes_out)} down</div>
              </div>
            </div>`
            )
            .join('') || '<div class="small dim">No sessions recorded.</div>'}
        </div>
      </div>

      ${data.orders.length ? `<div class="mt-3"><div class="small" style="font-weight:700;margin-bottom:8px">Packages</div>${data.orders.map((o) => `<div class="small">${esc(o.package_name)} — ${o.expires_at ? 'expires ' + new Date(parseTs(o.expires_at)).toLocaleString() : ''}</div>`).join('')}</div>` : ''}

      <div class="mt-3">
        <div class="small" style="font-weight:700;margin-bottom:8px">Events</div>
        <div class="timeline">
          ${data.events
            .slice(0, 20)
            .map((e) => `<div class="tl-item"><span class="tl-dot ${e.type.includes('offline') ? 'red' : 'green'}"></span><div class="tl-body"><div class="tl-title">${esc(e.message)}</div><div class="tl-meta">${ago(e.ts)}</div></div></div>`)
            .join('') || '<div class="small dim">No events.</div>'}
        </div>
      </div>`;
    $('drawer').classList.add('open');
    $('drawerBackdrop').classList.add('open');
  }

  function closeDrawer() {
    $('drawer').classList.remove('open');
    $('drawerBackdrop').classList.remove('open');
  }

  async function saveLinkedAp(mac) {
    try {
      if (!state.aps.length) state.aps = await api('/api/aps');
      const linked = $('drawerLinkedAp').value;
      await api(`/api/clients/${encodeURIComponent(mac)}`, { method: 'PUT', body: { linked_ap_id: linked ? Number(linked) : null } });
      toast('AP link saved');
      openDevice(mac);
      if (state.page === 'aps') loadAps();
      if (state.page === 'clients') loadClients();
    } catch (err) {
      toast(err.message, 'err');
    }
  }

  async function savePhone(mac) {
    try {
      const phone = $('drawerPhone').value.trim();
      await api(`/api/clients/${encodeURIComponent(mac)}`, { method: 'PUT', body: { phone } });
      toast('Phone number saved');
      await openDevice(mac);
      if (state.page === 'clients') loadClients();
    } catch (err) {
      toast(err.message, 'err');
    }
  }

  async function activatePackage(mac) {
    const packageId = Number($('drawerPkg').value);
    if (!packageId) return toast('Create a package first', 'err');
    try {
      await api('/api/orders', { method: 'POST', body: { mac, package_id: packageId } });
      toast('Package activated');
      closeDrawer();
    } catch (err) {
      toast(err.message, 'err');
    }
  }

  // ---------------------------------------------------------------- modal

  function openModal(id) {
    $(id).classList.add('open');
  }
  function closeModal(id) {
    $(id).classList.remove('open');
  }
  function confirmDialog(text, action) {
    $('confirmText').textContent = text;
    state.confirmAction = action;
    openModal('confirmModal');
  }

  // ----------------------------------------------------------------- auth

  function showLogin() {
    $('appView').classList.add('hidden');
    $('loginView').classList.remove('hidden');
  }

  function applyTheme(theme) {
    const t = theme === 'light' ? 'light' : 'dark';
    if (t === 'light') document.documentElement.setAttribute('data-theme', 'light');
    else document.documentElement.removeAttribute('data-theme');
    localStorage.setItem('hs_theme', t);
    const icon = t === 'light' ? 'i-sun' : 'i-moon';
    const btn = document.getElementById('themeToggleBtn');
    if (btn) btn.innerHTML = `<svg><use href="#${icon}"/></svg>`;
    if (btn) btn.title = t === 'light' ? 'Switch to dark mode' : 'Switch to light mode';
  }

  async function boot() {
    try {
      const me = await api('/api/me');
      state.user = me.user;
      $('loginView').classList.add('hidden');
      $('appView').classList.remove('hidden');
      $('sideUser').textContent = `Signed in as ${me.user}`;
      await loadDashboard();
      connectStream();
    } catch {
      showLogin();
    }
  }

  let refreshTimer = null;
  function connectStream() {
    try {
      const token = readToken();
      const streamUrl = `${apiBase()}/api/stream${token ? `?token=${encodeURIComponent(token)}` : ''}`;
      const es = new EventSource(streamUrl);
      es.addEventListener('update', () => {
        clearTimeout(refreshTimer);
        refreshTimer = setTimeout(() => {
          if (state.page === 'dashboard') loadDashboard();
          if (state.page === 'aps') loadAps();
          if (state.page === 'arp') loadArp();
          if (state.page === 'active') loadActive();
        }, 900);
      });
    } catch {
      /* SSE unsupported */
    }
  }

  // ----------------------------------------------------------------- bind

  function bind() {
    document.querySelectorAll('.nav-item').forEach((item) => {
      item.addEventListener('click', () => navigate(item.dataset.page));
    });

    document.querySelectorAll('[data-close]').forEach((btn) => {
      btn.addEventListener('click', () => closeModal(btn.dataset.close));
    });

    document.querySelectorAll('.modal-backdrop').forEach((bd) => {
      bd.addEventListener('click', (e) => {
        if (e.target === bd) bd.classList.remove('open');
      });
    });

    $('drawerClose').addEventListener('click', closeDrawer);
    $('drawerBackdrop').addEventListener('click', closeDrawer);

    $('menuBtn').addEventListener('click', () => $('sidebar').classList.toggle('open'));
    $('syncAllBtn').addEventListener('click', syncAll);
    $('themeToggleBtn').addEventListener('click', () => {
      const cur = document.documentElement.getAttribute('data-theme') === 'light' ? 'light' : 'dark';
      applyTheme(cur === 'light' ? 'dark' : 'light');
    });
    const afRouter = $('af_router');
    if (afRouter) {
      afRouter.addEventListener('change', () => loadApInterfaces(afRouter.value, ''));
    }
    const afIface = $('af_interface');
    if (afIface) {
      afIface.addEventListener('change', () => {
        const custom = $('af_interface_custom');
        custom.style.display = afIface.value === '__custom__' ? '' : 'none';
      });
    }

    let oltSearchTimer = null;
    $('oltSearch').addEventListener('input', (e) => {
      clearTimeout(oltSearchTimer);
      oltSearchTimer = setTimeout(() => {
        state.oltQuery = e.target.value.trim();
        loadOlts();
      }, 250);
    });
    $('onuSearch').addEventListener('input', (e) => {
      state.onuQuery = e.target.value.trim();
      loadOnus();
    });
    $('onuOltFilter').addEventListener('change', (e) => {
      state.onuOltFilter = e.target.value;
      loadOnus();
    });
    $('of_brand').addEventListener('change', (e) => {
      const cmd = oltBrandCommands(e.target.value);
      $('of_onu_command').placeholder = cmd.onu;
      $('of_mac_command').placeholder = cmd.mac;
    });
    $('of_protocol').addEventListener('change', (e) => {
      const protocol = e.target.value;
      if (protocol === 'snmp') {
        if (Number($('of_port').value) === 23) $('of_port').value = 161;
      } else if (protocol === 'telnet' && Number($('of_port').value) === 161) {
        $('of_port').value = 23;
      } else if (protocol === 'ssh') {
        $('of_port').value = 22;
      } else if (protocol === 'http') {
        $('of_port').value = 80;
      }
    });
    $('logoutBtn').addEventListener('click', async () => {
      try {
        await api('/api/logout', { method: 'POST' });
      } finally {
        writeToken('');
        location.reload();
      }
    });

    $('loginForm').addEventListener('submit', async (e) => {
      e.preventDefault();
      $('loginError').textContent = '';
      try {
        const result = await api('/api/login', {
          method: 'POST',
          body: { username: $('loginUser').value.trim(), password: $('loginPass').value }
        });
        // Remember the bearer token so the single-file build keeps working
        // even when cookies are unavailable (file:// or another origin).
        if (result && result.token) writeToken(result.token);
        boot();
      } catch (err) {
        $('loginError').textContent = err.message;
      }
    });

    $('globalSearch').addEventListener('keydown', (e) => {
      if (e.key !== 'Enter') return;
      navigate('clients', { clientFilter: { q: e.target.value.trim(), tab: 'all', router: '', ap: '' } });
      state.apFilterName = '';
      $('clientSearch').value = e.target.value.trim();
    });

    $('clientTabs').addEventListener('click', (e) => {
      const tab = e.target.closest('.tab');
      if (!tab) return;
      document.querySelectorAll('#clientTabs .tab').forEach((t) => t.classList.toggle('active', t === tab));
      state.clientFilter.tab = tab.dataset.filter;
      loadClients();
    });

    let searchTimer = null;
    $('clientSearch').addEventListener('input', (e) => {
      clearTimeout(searchTimer);
      searchTimer = setTimeout(() => {
        state.clientFilter.q = e.target.value.trim();
        loadClients();
      }, 300);
    });

    $('clientRouterFilter').addEventListener('change', (e) => {
      state.clientFilter.router = e.target.value;
      state.clientFilter.ap = '';
      state.apFilterName = '';
      loadClients();
    });

    $('apFilterChip').addEventListener('click', clearApFilter);

    $('clientRefresh').addEventListener('click', loadClients);

    let arpSearchTimer = null;
    $('arpSearch').addEventListener('input', (e) => {
      clearTimeout(arpSearchTimer);
      arpSearchTimer = setTimeout(() => {
        state.arpQuery = e.target.value.trim();
        loadArp();
      }, 250);
    });
    $('arpRouterFilter').addEventListener('change', (e) => {
      state.arpRouter = e.target.value;
      loadArp();
    });

    $('apSearch').addEventListener('input', (e) => {
      state.apQuery = e.target.value;
      loadAps();
    });

    $('apFilters').addEventListener('click', (e) => {
      const tab = e.target.closest('[data-ap-filter]');
      if (!tab) return;
      state.apFilter = tab.dataset.apFilter;
      loadAps();
    });

    $('trackSearch').addEventListener('input', (e) => {
      state.trackQuery = e.target.value;
      loadTracking();
    });

    $('eventTypeFilter').addEventListener('change', (e) => {
      state.eventType = e.target.value;
      loadEvents();
    });

    $('offerBtn').addEventListener('click', refreshOffer);
    $('offerMac').addEventListener('keydown', (e) => {
      if (e.key === 'Enter') refreshOffer();
    });

    // router form
    $('routerForm').addEventListener('submit', async (e) => {      e.preventDefault();
      const data = routerFormData();
      if (!data.name || !data.host) return toast('Name and host are required', 'err');
      try {
        if (state.editingRouter) await api(`/api/routers/${state.editingRouter}`, { method: 'PUT', body: data });
        else await api('/api/routers', { method: 'POST', body: data });
        toast(state.editingRouter ? 'Router updated' : 'Router added');
        closeModal('routerModal');
        loadDashboard();
      } catch (err) {
        toast(err.message, 'err');
      }
    });

    $('routerTestBtn').addEventListener('click', async () => {
      const data = routerFormData();
      const box = $('routerTestResult');
      box.innerHTML = '<span class="dim">Testing…</span>';
      if (!data.host) return (box.innerHTML = '<span style="color:var(--red)">Enter an IP/host first</span>');
      try {
        let result;
        if (state.editingRouter) {
          result = await api(`/api/routers/${state.editingRouter}/test`, { method: 'POST' });
        } else {
          result = await api('/api/routers/test', { method: 'POST', body: data });
        }
        box.innerHTML = result.ok
          ? `<span style="color:var(--green)">✓ Connected — ${esc(result.identity || 'router')} · RouterOS ${esc(result.version || '?')} · ${result.latency} ms</span>`
          : `<span style="color:var(--red)">✗ ${esc(result.error || 'Connection failed')}</span>`;
      } catch (err) {
        box.innerHTML = `<span style="color:var(--red)">✗ ${esc(err.message)}</span>`;
      }
    });

    // AP management API: keep the port in sync with the SSL toggle.
    $('af_mgmt_ssl').addEventListener('change', (e) => {
      const port = Number($('af_mgmt_port').value);
      if (e.target.checked && port === 8728) $('af_mgmt_port').value = 8729;
      if (!e.target.checked && port === 8729) $('af_mgmt_port').value = 8728;
    });

    // ap form
    $('apForm').addEventListener('submit', async (e) => {
      e.preventDefault();
      const body = {
        router_id: Number($('af_router').value),
        name: $('af_name').value.trim(),
        interface: ($('af_interface').value === '__custom__'
          ? $('af_interface_custom').value
          : $('af_interface').value || (state.editingAp ? state.editingApInterface || '' : '')
        ).trim(),
        location: $('af_location').value.trim(),
        model: $('af_model').value.trim(),
        mac: $('af_mac').value.trim(),
        ip: $('af_ip').value.trim(),
        ssid: $('af_ssid').value.trim(),
        olt_id: $('af_olt').value ? Number($('af_olt').value) : null,
        pon_port: $('af_pon_port').value.trim(),
        onu_serial: $('af_onu_serial').value.trim(),
        onu_index: $('af_onu_index').value.trim(),
        monthly_fee: Number($('af_monthly_fee').value) || 0,
        mgmt_user: $('af_mgmt_user').value.trim() || 'admin',
        mgmt_password: $('af_mgmt_password').value,
        clear_mgmt_password: $('af_mgmt_clear').checked,
        mgmt_port: Number($('af_mgmt_port').value) || 8728,
        mgmt_ssl: $('af_mgmt_ssl').checked
      };
      if (!body.name) return toast('AP name is required', 'err');
      try {
        if (state.editingAp) await api(`/api/aps/${state.editingAp}`, { method: 'PUT', body });
        else await api('/api/aps', { method: 'POST', body });
        toast(state.editingAp ? 'Access point updated' : 'Access point added');
        closeModal('apModal');
        if (state.page === 'aps') loadAps();
        if (state.page === 'dashboard') loadDashboard();
      } catch (err) {
        toast(err.message, 'err');
      }
    });

    // OLT form
    $('oltForm').addEventListener('submit', async (e) => {
      e.preventDefault();
      const body = oltFormData();
      if (!body.name || !body.host) return toast('OLT name and management IP are required', 'err');
      try {
        if (state.editingOlt) await api(`/api/olts/${state.editingOlt}`, { method: 'PUT', body });
        else await api('/api/olts', { method: 'POST', body });
        toast(state.editingOlt ? 'OLT updated' : 'OLT added');
        closeModal('oltModal');
        loadOlts();
      } catch (err) {
        toast(err.message, 'err');
      }
    });

    $('oltTestBtn').addEventListener('click', async () => {
      const body = oltFormData();
      const box = $('oltTestResult');
      box.innerHTML = '<span class="dim">Testing…</span>';
      if (!body.host) return (box.innerHTML = '<span style="color:var(--red)">Enter the OLT management IP first</span>');
      try {
        const result = state.editingOlt
          ? await api(`/api/olts/${state.editingOlt}/test`, { method: 'POST', body })
          : await api('/api/olts/test', { method: 'POST', body });
        box.innerHTML = `<span style="color:var(--green)">✓ ${esc(String(result.protocol || '').toUpperCase())} connected · ${result.latency} ms</span>${result.sys_descr ? `<div class="small dim mono" style="margin-top:6px">${esc(result.sys_descr)}</div>` : ''}`;
      } catch (err) {
        box.innerHTML = `<span style="color:var(--red)">✗ ${esc(err.message)}</span>`;
      }
    });

    $('oltSyncBtn').addEventListener('click', async () => {
      if (!state.editingOlt) return;
      const id = state.editingOlt;
      closeModal('oltModal');
      await syncOlt(id);
    });

    $('onuForm').addEventListener('submit', async (e) => {
      e.preventDefault();
      const oltId = Number($('nf_olt').value);
      const body = {
        ap_id: $('nf_ap').value ? Number($('nf_ap').value) : null,
        pon_port: $('nf_pon_port').value.trim(),
        onu_index: $('nf_onu_index').value.trim(),
        serial: $('nf_serial').value.trim(),
        mac: $('nf_mac').value.trim(),
        name: $('nf_name').value.trim(),
        status: $('nf_status').value,
        rx_power: $('nf_rx_power').value.trim(),
        distance: $('nf_distance').value.trim(),
        vlan: $('nf_vlan').value.trim(),
        ip: $('nf_ip').value.trim()
      };
      if (!body.pon_port && !body.serial) return toast('PON port or ONU serial is required', 'err');
      try {
        if (state.editingOnu) await api(`/api/olts/${oltId}/onus/${state.editingOnu}`, { method: 'PUT', body });
        else await api(`/api/olts/${oltId}/onus`, { method: 'POST', body });
        toast('ONU saved');
        closeModal('onuModal');
        loadOlts();
      } catch (err) {
        toast(err.message, 'err');
      }
    });

    // package form
    $('pkgForm').addEventListener('submit', async (e) => {
      e.preventDefault();
      const body = {
        name: $('pf_name').value.trim(),
        price: Number($('pf_price').value) || 0,
        duration: $('pf_duration').value.trim() || '1 Day',
        speed: $('pf_speed').value.trim(),
        devices: Number($('pf_devices').value) || 1,
        description: $('pf_desc').value.trim(),
        popular: $('pf_popular').checked
      };
      if (!body.name) return toast('Package name is required', 'err');
      try {
        if (state.editingPkg) await api(`/api/packages/${state.editingPkg}`, { method: 'PUT', body });
        else await api('/api/packages', { method: 'POST', body });
        toast('Package saved');
        closeModal('pkgModal');
        loadBilling();
      } catch (err) {
        toast(err.message, 'err');
      }
    });

    $('confirmYes').addEventListener('click', async () => {
      const action = state.confirmAction;
      closeModal('confirmModal');
      if (action) {
        try {
          await action();
        } catch (err) {
          toast(err.message, 'err');
        }
      }
    });

    // settings
    $('saveGeneral').addEventListener('click', async () => {
      await api('/api/settings', {
        method: 'PUT',
        body: { general: { company: $('setCompany').value, supportPhone: $('setPhone').value, currency: $('setCurrency').value, defaultSyncInterval: Number($('setInterval').value), syncPaused: $('setSyncPaused').checked } }
      });
      toast('General settings saved');
    });

    $('savePortal').addEventListener('click', async () => {
      await api('/api/portal/config', {
        method: 'PUT',
        body: {
          headline: $('setHeadline').value,
          defaultPackageId: Number($('setDefaultPkg').value) || null,
          showTrial: $('setShowTrial').checked,
          enabled: $('setPortalEnabled').checked
        }
      });
      toast('Portal settings saved');
    });

    $('savePw').addEventListener('click', async () => {
      try {
        await api('/api/settings/password', {
          method: 'POST',
          body: { current: $('pwCurrent').value, next: $('pwNext').value }
        });
        toast('Password updated');
        $('pwCurrent').value = '';
        $('pwNext').value = '';
      } catch (err) {
        toast(err.message, 'err');
      }
    });

    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') {
        document.querySelectorAll('.modal-backdrop.open').forEach((m) => m.classList.remove('open'));
        closeDrawer();
      }
    });

    if (window.innerWidth <= 980) $('menuBtn').style.display = 'inline-flex';
  }

  document.addEventListener('DOMContentLoaded', () => {
    applyTheme(localStorage.getItem('hs_theme') || 'dark');
    bind();
    window.addEventListener('resize', syncClientStickyScroll);
    window.addEventListener('resize', syncApStickyScroll);
    window.addEventListener('resize', () => requestAnimationFrame(syncStickyTableHead));
    window.addEventListener('scroll', () => requestAnimationFrame(syncStickyTableHead), { passive: true });
    boot();
  });

  return {
    openRouterForm,
    openApForm,
    openPkgForm,
    syncRouter,
    syncAll,
    deleteRouter,
    deleteAp,
    openOltForm,
    syncOlt,
    syncAllOlts,
    deleteOlt,
    filterOnus,
    assignOnu,
    openOnuForm,
    deleteOnu,
    rebootAp,
    rebootEditingAp,
    testEditingAp,
    deletePkg,
    viewRouterClients,
    viewApClients,
    clearApFilter,
    saveLinkedAp,
    savePhone,
    openDevice,
    activatePackage,
    navigate
  };
})();
