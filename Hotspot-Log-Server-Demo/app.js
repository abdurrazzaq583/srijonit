/* Hotspot Log Server Demo - dummy data + client-side filtering */
const logs = [
  { activityTime:"2026-05-01 10:05:12", loginTime:"2026-05-01 10:04:55", logoutTime:"2026-05-01 10:42:10", user:"01711000001", mobile:"01711000001", name:"Rahim Uddin", nid:"NID-1001", mac:"2C:6F:C9:11:22:33", deviceType:"Mobile", hostname:"rahim-android", privateIp:"10.10.20.11", natIp:"182.16.7.60", natPort:"45120", domain:"google.com", destIp:"142.250.199.132", destPort:"443", protocol:"HTTPS", router:"MikroTik-HS-01", ap:"AP-Cafe-01 (Ground Floor)", sessionId:"HS-20260501-0001", bytesUp:124000, bytesDown:980000 },
  { activityTime:"2026-05-01 10:08:44", loginTime:"2026-05-01 10:04:55", logoutTime:"2026-05-01 10:42:10", user:"01711000001", mobile:"01711000001", name:"Rahim Uddin", nid:"NID-1001", mac:"2C:6F:C9:11:22:33", deviceType:"Mobile", hostname:"rahim-android", privateIp:"10.10.20.11", natIp:"182.16.7.60", natPort:"45120", domain:"facebook.com", destIp:"57.144.160.1", destPort:"443", protocol:"HTTPS", router:"MikroTik-HS-01", ap:"AP-Cafe-01 (Ground Floor)", sessionId:"HS-20260501-0001", bytesUp:98000, bytesDown:1540000 },
  { activityTime:"2026-05-01 10:15:03", loginTime:"2026-05-01 10:04:55", logoutTime:"2026-05-01 10:42:10", user:"01711000001", mobile:"01711000001", name:"Rahim Uddin", nid:"NID-1001", mac:"2C:6F:C9:11:22:33", deviceType:"Mobile", hostname:"rahim-android", privateIp:"10.10.20.11", natIp:"182.16.7.60", natPort:"45120", domain:"youtube.com", destIp:"142.250.190.46", destPort:"443", protocol:"HTTPS", router:"MikroTik-HS-01", ap:"AP-Cafe-01 (Ground Floor)", sessionId:"HS-20260501-0001", bytesUp:220000, bytesDown:8450000 },

  { activityTime:"2026-05-01 10:20:30", loginTime:"2026-05-01 10:18:02", logoutTime:"2026-05-01 11:05:40", user:"01712000002", mobile:"01712000002", name:"Mitu Akter", nid:"NID-1002", mac:"A4:5E:60:9B:44:10", deviceType:"Laptop", hostname:"mitu-laptop", privateIp:"10.10.20.25", natIp:"182.16.7.61", natPort:"46210", domain:"mail.google.com", destIp:"142.250.193.69", destPort:"443", protocol:"HTTPS", router:"MikroTik-HS-01", ap:"AP-Cafe-01 (Ground Floor)", sessionId:"HS-20260501-0002", bytesUp:45000, bytesDown:220000 },
  { activityTime:"2026-05-01 10:33:18", loginTime:"2026-05-01 10:18:02", logoutTime:"2026-05-01 11:05:40", user:"01712000002", mobile:"01712000002", name:"Mitu Akter", nid:"NID-1002", mac:"A4:5E:60:9B:44:10", deviceType:"Laptop", hostname:"mitu-laptop", privateIp:"10.10.20.25", natIp:"182.16.7.61", natPort:"46210", domain:"wikipedia.org", destIp:"103.102.166.224", destPort:"443", protocol:"HTTPS", router:"MikroTik-HS-01", ap:"AP-Cafe-01 (Ground Floor)", sessionId:"HS-20260501-0002", bytesUp:18000, bytesDown:380000 },
  { activityTime:"2026-05-01 10:55:05", loginTime:"2026-05-01 10:18:02", logoutTime:"2026-05-01 11:05:40", user:"01712000002", mobile:"01712000002", name:"Mitu Akter", nid:"NID-1002", mac:"A4:5E:60:9B:44:10", deviceType:"Laptop", hostname:"mitu-laptop", privateIp:"10.10.20.25", natIp:"182.16.7.61", natPort:"46210", domain:"github.com", destIp:"20.201.28.151", destPort:"443", protocol:"HTTPS", router:"MikroTik-HS-01", ap:"AP-Cafe-01 (Ground Floor)", sessionId:"HS-20260501-0002", bytesUp:64000, bytesDown:860000 },

  { activityTime:"2026-05-01 11:10:09", loginTime:"2026-05-01 11:09:40", logoutTime:"2026-05-01 12:00:12", user:"01813000003", mobile:"01813000003", name:"Sajid Hasan", nid:"NID-1003", mac:"B8:27:EB:77:88:01", deviceType:"Mobile", hostname:"sajid-phone", privateIp:"10.10.30.5", natIp:"182.16.7.62", natPort:"50331", domain:"messenger.com", destIp:"57.144.160.34", destPort:"443", protocol:"HTTPS", router:"MikroTik-HS-02", ap:"AP-Lobby-02 (1st Floor)", sessionId:"HS-20260501-0003", bytesUp:52000, bytesDown:340000 },
  { activityTime:"2026-05-01 11:26:47", loginTime:"2026-05-01 11:09:40", logoutTime:"2026-05-01 12:00:12", user:"01813000003", mobile:"01813000003", name:"Sajid Hasan", nid:"NID-1003", mac:"B8:27:EB:77:88:01", deviceType:"Mobile", hostname:"sajid-phone", privateIp:"10.10.30.5", natIp:"182.16.7.62", natPort:"50331", domain:"instagram.com", destIp:"57.144.160.192", destPort:"443", protocol:"HTTPS", router:"MikroTik-HS-02", ap:"AP-Lobby-02 (1st Floor)", sessionId:"HS-20260501-0003", bytesUp:110000, bytesDown:2210000 },
  { activityTime:"2026-05-01 11:48:20", loginTime:"2026-05-01 11:09:40", logoutTime:"2026-05-01 12:00:12", user:"01813000003", mobile:"01813000003", name:"Sajid Hasan", nid:"NID-1003", mac:"B8:27:EB:77:88:01", deviceType:"Mobile", hostname:"sajid-phone", privateIp:"10.10.30.5", natIp:"182.16.7.62", natPort:"50331", domain:"tiktok.com", destIp:"23.45.67.89", destPort:"443", protocol:"HTTPS", router:"MikroTik-HS-02", ap:"AP-Lobby-02 (1st Floor)", sessionId:"HS-20260501-0003", bytesUp:240000, bytesDown:9300000 },

  { activityTime:"2026-05-01 12:05:01", loginTime:"2026-05-01 12:01:15", logoutTime:"2026-05-01 13:10:00", user:"01914000004", mobile:"01914000004", name:"Nadia Islam", nid:"NID-1004", mac:"3C:52:82:AA:10:9C", deviceType:"Tablet", hostname:"nadia-tab", privateIp:"10.10.30.22", natIp:"182.16.7.63", natPort:"51402", domain:"google.com", destIp:"142.250.199.110", destPort:"443", protocol:"HTTPS", router:"MikroTik-HS-02", ap:"AP-Lobby-02 (1st Floor)", sessionId:"HS-20260501-0004", bytesUp:32000, bytesDown:280000 },
  { activityTime:"2026-05-01 12:22:33", loginTime:"2026-05-01 12:01:15", logoutTime:"2026-05-01 13:10:00", user:"01914000004", mobile:"01914000004", name:"Nadia Islam", nid:"NID-1004", mac:"3C:52:82:AA:10:9C", deviceType:"Tablet", hostname:"nadia-tab", privateIp:"10.10.30.22", natIp:"182.16.7.63", natPort:"51402", domain:"whatsapp.com", destIp:"157.240.10.52", destPort:"443", protocol:"HTTPS", router:"MikroTik-HS-02", ap:"AP-Lobby-02 (1st Floor)", sessionId:"HS-20260501-0004", bytesUp:76000, bytesDown:190000 },
  { activityTime:"2026-05-01 12:49:58", loginTime:"2026-05-01 12:01:15", logoutTime:"2026-05-01 13:10:00", user:"01914000004", mobile:"01914000004", name:"Nadia Islam", nid:"NID-1004", mac:"3C:52:82:AA:10:9C", deviceType:"Tablet", hostname:"nadia-tab", privateIp:"10.10.30.22", natIp:"182.16.7.63", natPort:"51402", domain:"prothomalo.com", destIp:"104.18.22.10", destPort:"443", protocol:"HTTPS", router:"MikroTik-HS-02", ap:"AP-Lobby-02 (1st Floor)", sessionId:"HS-20260501-0004", bytesUp:21000, bytesDown:620000 },

  { activityTime:"2026-05-01 13:15:22", loginTime:"2026-05-01 13:14:50", logoutTime:"2026-05-01 14:02:05", user:"01615000005", mobile:"01615000005", name:"Kamal Hossain", nid:"NID-1005", mac:"F0:9F:C2:31:AB:55", deviceType:"Mobile", hostname:"kamal-android", privateIp:"10.10.40.8", natIp:"182.16.7.60", natPort:"52510", domain:"bkash.com", destIp:"103.69.149.10", destPort:"443", protocol:"HTTPS", router:"MikroTik-HS-03", ap:"AP-Restaurant (2nd Floor)", sessionId:"HS-20260501-0005", bytesUp:18000, bytesDown:96000 },
  { activityTime:"2026-05-01 13:28:41", loginTime:"2026-05-01 13:14:50", logoutTime:"2026-05-01 14:02:05", user:"01615000005", mobile:"01615000005", name:"Kamal Hossain", nid:"NID-1005", mac:"F0:9F:C2:31:AB:55", deviceType:"Mobile", hostname:"kamal-android", privateIp:"10.10.40.8", natIp:"182.16.7.60", natPort:"52510", domain:"facebook.com", destIp:"57.144.160.1", destPort:"443", protocol:"HTTPS", router:"MikroTik-HS-03", ap:"AP-Restaurant (2nd Floor)", sessionId:"HS-20260501-0005", bytesUp:87000, bytesDown:1320000 },
  { activityTime:"2026-05-01 13:51:09", loginTime:"2026-05-01 13:14:50", logoutTime:"2026-05-01 14:02:05", user:"01615000005", mobile:"01615000005", name:"Kamal Hossain", nid:"NID-1005", mac:"F0:9F:C2:31:AB:55", deviceType:"Mobile", hostname:"kamal-android", privateIp:"10.10.40.8", natIp:"182.16.7.60", natPort:"52510", domain:"daraz.com.bd", destIp:"47.246.12.34", destPort:"443", protocol:"HTTPS", router:"MikroTik-HS-03", ap:"AP-Restaurant (2nd Floor)", sessionId:"HS-20260501-0005", bytesUp:54000, bytesDown:740000 },

  { activityTime:"2026-05-01 14:10:44", loginTime:"2026-05-01 14:09:10", logoutTime:"2026-05-01 15:30:00", user:"01516000006", mobile:"01516000006", name:"Shila Begum", nid:"NID-1006", mac:"D0:37:45:66:21:90", deviceType:"Laptop", hostname:"shila-pc", privateIp:"10.10.40.30", natIp:"182.16.7.61", natPort:"53301", domain:"zoom.us", destIp:"170.114.52.2", destPort:"443", protocol:"HTTPS", router:"MikroTik-HS-03", ap:"AP-Restaurant (2nd Floor)", sessionId:"HS-20260501-0006", bytesUp:2300000, bytesDown:5100000 },
  { activityTime:"2026-05-01 14:40:17", loginTime:"2026-05-01 14:09:10", logoutTime:"2026-05-01 15:30:00", user:"01516000006", mobile:"01516000006", name:"Shila Begum", nid:"NID-1006", mac:"D0:37:45:66:21:90", deviceType:"Laptop", hostname:"shila-pc", privateIp:"10.10.40.30", natIp:"182.16.7.61", natPort:"53301", domain:"docs.google.com", destIp:"142.250.180.14", destPort:"443", protocol:"HTTPS", router:"MikroTik-HS-03", ap:"AP-Restaurant (2nd Floor)", sessionId:"HS-20260501-0006", bytesUp:160000, bytesDown:420000 },
  { activityTime:"2026-05-01 15:05:55", loginTime:"2026-05-01 14:09:10", logoutTime:"2026-05-01 15:30:00", user:"01516000006", mobile:"01516000006", name:"Shila Begum", nid:"NID-1006", mac:"D0:37:45:66:21:90", deviceType:"Laptop", hostname:"shila-pc", privateIp:"10.10.40.30", natIp:"182.16.7.61", natPort:"53301", domain:"youtube.com", destIp:"142.250.190.78", destPort:"443", protocol:"HTTPS", router:"MikroTik-HS-03", ap:"AP-Restaurant (2nd Floor)", sessionId:"HS-20260501-0006", bytesUp:120000, bytesDown:12500000 },

  { activityTime:"2026-05-01 16:02:11", loginTime:"2026-05-01 16:01:40", logoutTime:"2026-05-01 16:45:30", user:"01717000007", mobile:"01717000007", name:"Imran Ali", nid:"NID-1007", mac:"6C:4B:90:12:CC:01", deviceType:"Mobile", hostname:"imran-mobile", privateIp:"10.10.50.12", natIp:"182.16.7.62", natPort:"54011", domain:"x.com", destIp:"104.244.42.1", destPort:"443", protocol:"HTTPS", router:"MikroTik-HS-01", ap:"AP-Cafe-01 (Ground Floor)", sessionId:"HS-20260501-0007", bytesUp:56000, bytesDown:770000 },
  { activityTime:"2026-05-01 16:18:39", loginTime:"2026-05-01 16:01:40", logoutTime:"2026-05-01 16:45:30", user:"01717000007", mobile:"01717000007", name:"Imran Ali", nid:"NID-1007", mac:"6C:4B:90:12:CC:01", deviceType:"Mobile", hostname:"imran-mobile", privateIp:"10.10.50.12", natIp:"182.16.7.62", natPort:"54011", domain:"openai.com", destIp:"104.18.33.45", destPort:"443", protocol:"HTTPS", router:"MikroTik-HS-01", ap:"AP-Cafe-01 (Ground Floor)", sessionId:"HS-20260501-0007", bytesUp:43000, bytesDown:560000 },
  { activityTime:"2026-05-01 16:35:02", loginTime:"2026-05-01 16:01:40", logoutTime:"2026-05-01 16:45:30", user:"01717000007", mobile:"01717000007", name:"Imran Ali", nid:"NID-1007", mac:"6C:4B:90:12:CC:01", deviceType:"Mobile", hostname:"imran-mobile", privateIp:"10.10.50.12", natIp:"182.16.7.62", natPort:"54011", domain:"dns.google", destIp:"8.8.8.8", destPort:"53", protocol:"DNS", router:"MikroTik-HS-01", ap:"AP-Cafe-01 (Ground Floor)", sessionId:"HS-20260501-0007", bytesUp:2000, bytesDown:4000 },

  { activityTime:"2026-05-01 17:10:05", loginTime:"2026-05-01 17:08:12", logoutTime:"", user:"01318000008", mobile:"01318000008", name:"Guest User", nid:"", mac:"9A:BC:11:22:33:44", deviceType:"Mobile", hostname:"guest-device", privateIp:"10.10.60.7", natIp:"182.16.7.63", natPort:"55210", domain:"facebook.com", destIp:"57.144.160.1", destPort:"443", protocol:"HTTPS", router:"MikroTik-HS-02", ap:"AP-Waiting-Zone", sessionId:"HS-20260501-0008", bytesUp:34000, bytesDown:410000 },
  { activityTime:"2026-05-01 17:22:49", loginTime:"2026-05-01 17:08:12", logoutTime:"", user:"01318000008", mobile:"01318000008", name:"Guest User", nid:"", mac:"9A:BC:11:22:33:44", deviceType:"Mobile", hostname:"guest-device", privateIp:"10.10.60.7", natIp:"182.16.7.63", natPort:"55210", domain:"youtube.com", destIp:"142.250.181.206", destPort:"443", protocol:"HTTPS", router:"MikroTik-HS-02", ap:"AP-Waiting-Zone", sessionId:"HS-20260501-0008", bytesUp:89000, bytesDown:5600000 },
  { activityTime:"2026-05-01 17:45:31", loginTime:"2026-05-01 17:08:12", logoutTime:"", user:"01318000008", mobile:"01318000008", name:"Guest User", nid:"", mac:"9A:BC:11:22:33:44", deviceType:"Mobile", hostname:"guest-device", privateIp:"10.10.60.7", natIp:"182.16.7.63", natPort:"55210", domain:"imo.im", destIp:"169.136.76.10", destPort:"443", protocol:"HTTPS", router:"MikroTik-HS-02", ap:"AP-Waiting-Zone", sessionId:"HS-20260501-0008", bytesUp:66000, bytesDown:480000 }
];

let filtered = [...logs];
let currentPage = 1;

const els = {
  fromDate: document.getElementById('fromDate'),
  toDate: document.getElementById('toDate'),
  userFilter: document.getElementById('userFilter'),
  macFilter: document.getElementById('macFilter'),
  privateIpFilter: document.getElementById('privateIpFilter'),
  natIpFilter: document.getElementById('natIpFilter'),
  domainFilter: document.getElementById('domainFilter'),
  destIpFilter: document.getElementById('destIpFilter'),
  routerFilter: document.getElementById('routerFilter'),
  apFilter: document.getElementById('apFilter'),
  protocolFilter: document.getElementById('protocolFilter'),
  quickSearch: document.getElementById('quickSearch'),
  pageSize: document.getElementById('pageSize'),
  tbody: document.getElementById('logTableBody'),
  tableInfo: document.getElementById('tableInfo'),
  pageIndicator: document.getElementById('pageIndicator'),
  prevPage: document.getElementById('prevPage'),
  nextPage: document.getElementById('nextPage'),
  resetBtn: document.getElementById('resetBtn'),
  exportBtn: document.getElementById('exportBtn'),
  statTotal: document.getElementById('statTotal'),
  statUsers: document.getElementById('statUsers'),
  statDevices: document.getElementById('statDevices'),
  statSites: document.getElementById('statSites'),
  resultBadge: document.getElementById('resultBadge')
};

function pad(n){ return String(n).padStart(2,'0'); }
function toLocalInputValue(dateStr){
  // "YYYY-MM-DD HH:MM:SS" -> "YYYY-MM-DDTHH:MM"
  return dateStr.replace(' ', 'T').slice(0,16);
}
function parseLocalInput(val){
  if(!val) return null;
  // treat as local time
  return new Date(val);
}
function parseLogTime(str){
  // "YYYY-MM-DD HH:MM:SS" as local
  return new Date(str.replace(' ', 'T'));
}
function fmtBytes(bytes){
  if(bytes >= 1048576) return (bytes/1048576).toFixed(2) + ' MB';
  if(bytes >= 1024) return (bytes/1024).toFixed(1) + ' KB';
  return bytes + ' B';
}
function escapeHtml(s){
  return String(s ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
}
function unique(values){ return [...new Set(values.filter(Boolean))]; }

function populateSelects(){
  const routers = unique(logs.map(l => l.router)).sort();
  const aps = unique(logs.map(l => l.ap)).sort();
  routers.forEach(r => { const o=document.createElement('option'); o.value=r; o.textContent=r; els.routerFilter.appendChild(o); });
  aps.forEach(a => { const o=document.createElement('option'); o.value=a; o.textContent=a; els.apFilter.appendChild(o); });
}

function setDefaultDates(){
  const times = logs.map(l => parseLogTime(l.activityTime).getTime());
  const min = new Date(Math.min(...times));
  const max = new Date(Math.max(...times));
  min.setMinutes(min.getMinutes()-10);
  max.setMinutes(max.getMinutes()+10);
  const toVal = d => `${d.getFullYear()}-${pad(d.getMonth()+1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`;
  els.fromDate.value = toVal(min);
  els.toDate.value = toVal(max);
}

function applyFilters(){
  const from = parseLocalInput(els.fromDate.value);
  const to = parseLocalInput(els.toDate.value);
  const userQ = els.userFilter.value.trim().toLowerCase();
  const macQ = els.macFilter.value.trim().toLowerCase();
  const privQ = els.privateIpFilter.value.trim().toLowerCase();
  const natQ = els.natIpFilter.value.trim().toLowerCase();
  const domQ = els.domainFilter.value.trim().toLowerCase();
  const destQ = els.destIpFilter.value.trim().toLowerCase();
  const router = els.routerFilter.value;
  const ap = els.apFilter.value;
  const proto = els.protocolFilter.value;
  const quick = els.quickSearch.value.trim().toLowerCase();

  filtered = logs.filter(row => {
    const t = parseLogTime(row.activityTime);
    if(from && t < from) return false;
    if(to && t > to) return false;
    if(userQ && !(row.user.toLowerCase().includes(userQ) || row.mobile.toLowerCase().includes(userQ) || row.name.toLowerCase().includes(userQ))) return false;
    if(macQ && !row.mac.toLowerCase().includes(macQ)) return false;
    if(privQ && !row.privateIp.toLowerCase().includes(privQ)) return false;
    if(natQ && !row.natIp.toLowerCase().includes(natQ)) return false;
    if(domQ && !row.domain.toLowerCase().includes(domQ)) return false;
    if(destQ && !row.destIp.toLowerCase().includes(destQ)) return false;
    if(router && row.router !== router) return false;
    if(ap && row.ap !== ap) return false;
    if(proto && row.protocol !== proto) return false;
    if(quick){
      const hay = [row.activityTime,row.user,row.mobile,row.name,row.nid,row.mac,row.deviceType,row.hostname,row.privateIp,row.natIp,row.natPort,row.domain,row.destIp,row.destPort,row.protocol,row.router,row.ap,row.sessionId,row.loginTime,row.logoutTime].join(' ').toLowerCase();
      if(!hay.includes(quick)) return false;
    }
    return true;
  });

  currentPage = 1;
  render();
}

function renderStats(){
  els.statTotal.textContent = filtered.length;
  els.statUsers.textContent = unique(filtered.map(r => r.user)).length;
  els.statDevices.textContent = unique(filtered.map(r => r.mac)).length;
  els.statSites.textContent = unique(filtered.map(r => r.domain || r.destIp)).length;
  els.resultBadge.textContent = filtered.length + ' rows';
}

function renderTable(){
  const pageSize = parseInt(els.pageSize.value, 10) || 20;
  const totalPages = Math.max(1, Math.ceil(filtered.length / pageSize));
  if(currentPage > totalPages) currentPage = totalPages;
  const start = (currentPage - 1) * pageSize;
  const pageRows = filtered.slice(start, start + pageSize);

  if(pageRows.length === 0){
    els.tbody.innerHTML = '<tr class="empty-row"><td colspan="11">No log found for selected filter.</td></tr>';
  } else {
    els.tbody.innerHTML = pageRows.map(r => `
      <tr>
        <td><span class="mono">${escapeHtml(r.activityTime)}</span><span class="sub">${escapeHtml(r.sessionId)}</span></td>
        <td><strong>${escapeHtml(r.user)}</strong><span class="sub">${escapeHtml(r.nid || 'No NID')}</span></td>
        <td>${escapeHtml(r.mobile)}<span class="sub">${escapeHtml(r.name)}</span></td>
        <td><span class="mono">${escapeHtml(r.mac)}</span><span class="sub">${escapeHtml(r.deviceType)} / ${escapeHtml(r.hostname)}</span></td>
        <td><span class="mono">${escapeHtml(r.privateIp)}</span></td>
        <td><span class="mono">${escapeHtml(r.natIp)}:${escapeHtml(r.natPort)}</span></td>
        <td class="domain-cell">${escapeHtml(r.domain)}<span class="sub">Up ${fmtBytes(r.bytesUp)} / Down ${fmtBytes(r.bytesDown)}</span></td>
        <td><span class="mono">${escapeHtml(r.destIp)}:${escapeHtml(r.destPort)}</span></td>
        <td>${escapeHtml(r.router)}<span class="sub">${escapeHtml(r.ap)}</span></td>
        <td><span class="mono">${escapeHtml(r.loginTime)}</span><span class="sub">${r.logoutTime ? escapeHtml(r.logoutTime) : '<span class="pill pill-green">Active</span>'}</span></td>
        <td><span class="pill ${r.protocol==='DNS' ? 'pill-amber' : 'pill-blue'}">${escapeHtml(r.protocol)}</span></td>
      </tr>
    `).join('');
  }

  const from = filtered.length === 0 ? 0 : start + 1;
  const to = Math.min(start + pageSize, filtered.length);
  els.tableInfo.textContent = `Showing ${from} to ${to} of ${filtered.length} entries`;
  els.pageIndicator.textContent = `Page ${currentPage} / ${totalPages}`;
  els.prevPage.disabled = currentPage <= 1;
  els.nextPage.disabled = currentPage >= totalPages;
}

function render(){
  renderStats();
  renderTable();
}

function resetFilters(){
  setDefaultDates();
  ['userFilter','macFilter','privateIpFilter','natIpFilter','domainFilter','destIpFilter','quickSearch'].forEach(id => els[id].value='');
  ['routerFilter','apFilter','protocolFilter'].forEach(id => els[id].value='');
  els.pageSize.value = '20';
  applyFilters();
}

function exportCSV(){
  const headers = ['activity_time','session_id','hotspot_user','mobile','name','nid','device_mac','device_type','hostname','assigned_private_ip','public_nat_ip','public_nat_port','visited_domain','destination_ip','destination_port','protocol','router','ap','login_time','logout_time','upload_bytes','download_bytes'];
  const rows = filtered.map(r => [r.activityTime,r.sessionId,r.user,r.mobile,r.name,r.nid,r.mac,r.deviceType,r.hostname,r.privateIp,r.natIp,r.natPort,r.domain,r.destIp,r.destPort,r.protocol,r.router,r.ap,r.loginTime,r.logoutTime,r.bytesUp,r.bytesDown]);
  const csv = [headers, ...rows].map(row => row.map(v => {
    const s = String(v ?? '');
    return /[",\n]/.test(s) ? '"' + s.replace(/"/g,'""') + '"' : s;
  }).join(',')).join('\n');
  const blob = new Blob([csv], {type:'text/csv;charset=utf-8;'});
  const url = URL.createObjectURL(blob);
  const a = document.createElement('a');
  a.href = url;
  a.download = 'hotspot_log_filtered_report.csv';
  document.body.appendChild(a); a.click(); a.remove();
  URL.revokeObjectURL(url);
}

function wireEvents(){
  const inputs = ['fromDate','toDate','userFilter','macFilter','privateIpFilter','natIpFilter','domainFilter','destIpFilter','routerFilter','apFilter','protocolFilter','quickSearch'];
  inputs.forEach(id => {
    const el = els[id];
    const ev = (el.tagName === 'SELECT' || el.type === 'datetime-local') ? 'change' : 'input';
    el.addEventListener(ev, applyFilters);
  });
  els.pageSize.addEventListener('change', () => { currentPage = 1; renderTable(); renderStats(); });
  els.prevPage.addEventListener('click', () => { if(currentPage>1){ currentPage--; renderTable(); } });
  els.nextPage.addEventListener('click', () => { const totalPages = Math.max(1, Math.ceil(filtered.length / (parseInt(els.pageSize.value,10)||20))); if(currentPage<totalPages){ currentPage++; renderTable(); } });
  els.resetBtn.addEventListener('click', resetFilters);
  els.exportBtn.addEventListener('click', exportCSV);
}

function init(){
  populateSelects();
  setDefaultDates();
  wireEvents();
  applyFilters();
}

document.addEventListener('DOMContentLoaded', init);