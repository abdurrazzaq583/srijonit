/* Hotspot Log Server Demo - dummy data + client-side filtering + views */
const logs = [
  { activityTime:"2026-05-01 10:05:12", loginTime:"2026-05-01 10:04:55", logoutTime:"2026-05-01 10:42:10", user:"01711000001", mobile:"01711000001", name:"Rahim Uddin", nid:"NID-1001", mac:"2C:6F:C9:11:22:33", deviceType:"Mobile", hostname:"rahim-android", privateIp:"10.10.20.11", natIp:"182.16.7.60", natPort:"45120", domain:"google.com", destIp:"142.250.199.132", destPort:"443", protocol:"HTTPS", router:"MikroTik-HS-01", ap:"AP-Cafe-01 (Ground Floor)", sessionId:"HS-20260501-0001", bytesUp:124000, bytesDown:980000, status:"Logged Out" },
  { activityTime:"2026-05-01 10:08:44", loginTime:"2026-05-01 10:04:55", logoutTime:"2026-05-01 10:42:10", user:"01711000001", mobile:"01711000001", name:"Rahim Uddin", nid:"NID-1001", mac:"2C:6F:C9:11:22:33", deviceType:"Mobile", hostname:"rahim-android", privateIp:"10.10.20.11", natIp:"182.16.7.60", natPort:"45120", domain:"facebook.com", destIp:"57.144.160.1", destPort:"443", protocol:"HTTPS", router:"MikroTik-HS-01", ap:"AP-Cafe-01 (Ground Floor)", sessionId:"HS-20260501-0001", bytesUp:98000, bytesDown:1540000, status:"Logged Out" },
  { activityTime:"2026-05-01 10:15:03", loginTime:"2026-05-01 10:04:55", logoutTime:"2026-05-01 10:42:10", user:"01711000001", mobile:"01711000001", name:"Rahim Uddin", nid:"NID-1001", mac:"2C:6F:C9:11:22:33", deviceType:"Mobile", hostname:"rahim-android", privateIp:"10.10.20.11", natIp:"182.16.7.60", natPort:"45120", domain:"youtube.com", destIp:"142.250.190.46", destPort:"443", protocol:"HTTPS", router:"MikroTik-HS-01", ap:"AP-Cafe-01 (Ground Floor)", sessionId:"HS-20260501-0001", bytesUp:220000, bytesDown:8450000, status:"Logged Out" },
  { activityTime:"2026-05-01 10:20:30", loginTime:"2026-05-01 10:18:02", logoutTime:"2026-05-01 11:05:40", user:"01712000002", mobile:"01712000002", name:"Mitu Akter", nid:"NID-1002", mac:"A4:5E:60:9B:44:10", deviceType:"Laptop", hostname:"mitu-laptop", privateIp:"10.10.20.25", natIp:"182.16.7.61", natPort:"46210", domain:"mail.google.com", destIp:"142.250.193.69", destPort:"443", protocol:"HTTPS", router:"MikroTik-HS-01", ap:"AP-Cafe-01 (Ground Floor)", sessionId:"HS-20260501-0002", bytesUp:45000, bytesDown:220000, status:"Logged Out" },
  { activityTime:"2026-05-01 10:33:18", loginTime:"2026-05-01 10:18:02", logoutTime:"2026-05-01 11:05:40", user:"01712000002", mobile:"01712000002", name:"Mitu Akter", nid:"NID-1002", mac:"A4:5E:60:9B:44:10", deviceType:"Laptop", hostname:"mitu-laptop", privateIp:"10.10.20.25", natIp:"182.16.7.61", natPort:"46210", domain:"wikipedia.org", destIp:"103.102.166.224", destPort:"443", protocol:"HTTPS", router:"MikroTik-HS-01", ap:"AP-Cafe-01 (Ground Floor)", sessionId:"HS-20260501-0002", bytesUp:18000, bytesDown:380000, status:"Logged Out" },
  { activityTime:"2026-05-01 10:55:05", loginTime:"2026-05-01 10:18:02", logoutTime:"2026-05-01 11:05:40", user:"01712000002", mobile:"01712000002", name:"Mitu Akter", nid:"NID-1002", mac:"A4:5E:60:9B:44:10", deviceType:"Laptop", hostname:"mitu-laptop", privateIp:"10.10.20.25", natIp:"182.16.7.61", natPort:"46210", domain:"github.com", destIp:"20.201.28.151", destPort:"443", protocol:"HTTPS", router:"MikroTik-HS-01", ap:"AP-Cafe-01 (Ground Floor)", sessionId:"HS-20260501-0002", bytesUp:64000, bytesDown:860000, status:"Logged Out" },
  { activityTime:"2026-05-01 11:10:09", loginTime:"2026-05-01 11:09:40", logoutTime:"2026-05-01 12:00:12", user:"01813000003", mobile:"01813000003", name:"Sajid Hasan", nid:"NID-1003", mac:"B8:27:EB:77:88:01", deviceType:"Mobile", hostname:"sajid-phone", privateIp:"10.10.30.5", natIp:"182.16.7.62", natPort:"50331", domain:"messenger.com", destIp:"57.144.160.34", destPort:"443", protocol:"HTTPS", router:"MikroTik-HS-02", ap:"AP-Lobby-02 (1st Floor)", sessionId:"HS-20260501-0003", bytesUp:52000, bytesDown:340000, status:"Logged Out" },
  { activityTime:"2026-05-01 11:26:47", loginTime:"2026-05-01 11:09:40", logoutTime:"2026-05-01 12:00:12", user:"01813000003", mobile:"01813000003", name:"Sajid Hasan", nid:"NID-1003", mac:"B8:27:EB:77:88:01", deviceType:"Mobile", hostname:"sajid-phone", privateIp:"10.10.30.5", natIp:"182.16.7.62", natPort:"50331", domain:"instagram.com", destIp:"57.144.160.192", destPort:"443", protocol:"HTTPS", router:"MikroTik-HS-02", ap:"AP-Lobby-02 (1st Floor)", sessionId:"HS-20260501-0003", bytesUp:110000, bytesDown:2210000, status:"Logged Out" },
  { activityTime:"2026-05-01 11:48:20", loginTime:"2026-05-01 11:09:40", logoutTime:"2026-05-01 12:00:12", user:"01813000003", mobile:"01813000003", name:"Sajid Hasan", nid:"NID-1003", mac:"B8:27:EB:77:88:01", deviceType:"Mobile", hostname:"sajid-phone", privateIp:"10.10.30.5", natIp:"182.16.7.62", natPort:"50331", domain:"tiktok.com", destIp:"23.45.67.89", destPort:"443", protocol:"HTTPS", router:"MikroTik-HS-02", ap:"AP-Lobby-02 (1st Floor)", sessionId:"HS-20260501-0003", bytesUp:240000, bytesDown:9300000, status:"Logged Out" },
  { activityTime:"2026-05-01 12:05:01", loginTime:"2026-05-01 12:01:15", logoutTime:"2026-05-01 13:10:00", user:"01914000004", mobile:"01914000004", name:"Nadia Islam", nid:"NID-1004", mac:"3C:52:82:AA:10:9C", deviceType:"Tablet", hostname:"nadia-tab", privateIp:"10.10.30.22", natIp:"182.16.7.63", natPort:"51402", domain:"google.com", destIp:"142.250.199.110", destPort:"443", protocol:"HTTPS", router:"MikroTik-HS-02", ap:"AP-Lobby-02 (1st Floor)", sessionId:"HS-20260501-0004", bytesUp:32000, bytesDown:280000, status:"Logged Out" },
  { activityTime:"2026-05-01 12:22:33", loginTime:"2026-05-01 12:01:15", logoutTime:"2026-05-01 13:10:00", user:"01914000004", mobile:"01914000004", name:"Nadia Islam", nid:"NID-1004", mac:"3C:52:82:AA:10:9C", deviceType:"Tablet", hostname:"nadia-tab", privateIp:"10.10.30.22", natIp:"182.16.7.63", natPort:"51402", domain:"whatsapp.com", destIp:"157.240.10.52", destPort:"443", protocol:"HTTPS", router:"MikroTik-HS-02", ap:"AP-Lobby-02 (1st Floor)", sessionId:"HS-20260501-0004", bytesUp:76000, bytesDown:190000, status:"Logged Out" },
  { activityTime:"2026-05-01 12:49:58", loginTime:"2026-05-01 12:01:15", logoutTime:"2026-05-01 13:10:00", user:"01914000004", mobile:"01914000004", name:"Nadia Islam", nid:"NID-1004", mac:"3C:52:82:AA:10:9C", deviceType:"Tablet", hostname:"nadia-tab", privateIp:"10.10.30.22", natIp:"182.16.7.63", natPort:"51402", domain:"prothomalo.com", destIp:"104.18.22.10", destPort:"443", protocol:"HTTPS", router:"MikroTik-HS-02", ap:"AP-Lobby-02 (1st Floor)", sessionId:"HS-20260501-0004", bytesUp:21000, bytesDown:620000, status:"Logged Out" },
  { activityTime:"2026-05-01 13:15:22", loginTime:"2026-05-01 13:14:50", logoutTime:"2026-05-01 14:02:05", user:"01615000005", mobile:"01615000005", name:"Kamal Hossain", nid:"NID-1005", mac:"F0:9F:C2:31:AB:55", deviceType:"Mobile", hostname:"kamal-android", privateIp:"10.10.40.8", natIp:"182.16.7.60", natPort:"52510", domain:"bkash.com", destIp:"103.69.149.10", destPort:"443", protocol:"HTTPS", router:"MikroTik-HS-03", ap:"AP-Restaurant (2nd Floor)", sessionId:"HS-20260501-0005", bytesUp:18000, bytesDown:96000, status:"Logged Out" },
  { activityTime:"2026-05-01 13:28:41", loginTime:"2026-05-01 13:14:50", logoutTime:"2026-05-01 14:02:05", user:"01615000005", mobile:"01615000005", name:"Kamal Hossain", nid:"NID-1005", mac:"F0:9F:C2:31:AB:55", deviceType:"Mobile", hostname:"kamal-android", privateIp:"10.10.40.8", natIp:"182.16.7.60", natPort:"52510", domain:"facebook.com", destIp:"57.144.160.1", destPort:"443", protocol:"HTTPS", router:"MikroTik-HS-03", ap:"AP-Restaurant (2nd Floor)", sessionId:"HS-20260501-0005", bytesUp:87000, bytesDown:1320000, status:"Logged Out" },
  { activityTime:"2026-05-01 13:51:09", loginTime:"2026-05-01 13:14:50", logoutTime:"2026-05-01 14:02:05", user:"01615000005", mobile:"01615000005", name:"Kamal Hossain", nid:"NID-1005", mac:"F0:9F:C2:31:AB:55", deviceType:"Mobile", hostname:"kamal-android", privateIp:"10.10.40.8", natIp:"182.16.7.60", natPort:"52510", domain:"daraz.com.bd", destIp:"47.246.12.34", destPort:"443", protocol:"HTTPS", router:"MikroTik-HS-03", ap:"AP-Restaurant (2nd Floor)", sessionId:"HS-20260501-0005", bytesUp:54000, bytesDown:740000, status:"Logged Out" },
  { activityTime:"2026-05-01 14:10:44", loginTime:"2026-05-01 14:09:10", logoutTime:"2026-05-01 15:30:00", user:"01516000006", mobile:"01516000006", name:"Shila Begum", nid:"NID-1006", mac:"D0:37:45:66:21:90", deviceType:"Laptop", hostname:"shila-pc", privateIp:"10.10.40.30", natIp:"182.16.7.61", natPort:"53301", domain:"zoom.us", destIp:"170.114.52.2", destPort:"443", protocol:"HTTPS", router:"MikroTik-HS-03", ap:"AP-Restaurant (2nd Floor)", sessionId:"HS-20260501-0006", bytesUp:2300000, bytesDown:5100000, status:"Logged Out" },
  { activityTime:"2026-05-01 14:40:17", loginTime:"2026-05-01 14:09:10", logoutTime:"2026-05-01 15:30:00", user:"01516000006", mobile:"01516000006", name:"Shila Begum", nid:"NID-1006", mac:"D0:37:45:66:21:90", deviceType:"Laptop", hostname:"shila-pc", privateIp:"10.10.40.30", natIp:"182.16.7.61", natPort:"53301", domain:"docs.google.com", destIp:"142.250.180.14", destPort:"443", protocol:"HTTPS", router:"MikroTik-HS-03", ap:"AP-Restaurant (2nd Floor)", sessionId:"HS-20260501-0006", bytesUp:160000, bytesDown:420000, status:"Logged Out" },
  { activityTime:"2026-05-01 15:05:55", loginTime:"2026-05-01 14:09:10", logoutTime:"2026-05-01 15:30:00", user:"01516000006", mobile:"01516000006", name:"Shila Begum", nid:"NID-1006", mac:"D0:37:45:66:21:90", deviceType:"Laptop", hostname:"shila-pc", privateIp:"10.10.40.30", natIp:"182.16.7.61", natPort:"53301", domain:"youtube.com", destIp:"142.250.190.78", destPort:"443", protocol:"HTTPS", router:"MikroTik-HS-03", ap:"AP-Restaurant (2nd Floor)", sessionId:"HS-20260501-0006", bytesUp:120000, bytesDown:12500000, status:"Logged Out" },
  { activityTime:"2026-05-01 16:02:11", loginTime:"2026-05-01 16:01:40", logoutTime:"2026-05-01 16:45:30", user:"01717000007", mobile:"01717000007", name:"Imran Ali", nid:"NID-1007", mac:"6C:4B:90:12:CC:01", deviceType:"Mobile", hostname:"imran-mobile", privateIp:"10.10.50.12", natIp:"182.16.7.62", natPort:"54011", domain:"x.com", destIp:"104.244.42.1", destPort:"443", protocol:"HTTPS", router:"MikroTik-HS-01", ap:"AP-Cafe-01 (Ground Floor)", sessionId:"HS-20260501-0007", bytesUp:56000, bytesDown:770000, status:"Logged Out" },
  { activityTime:"2026-05-01 16:18:39", loginTime:"2026-05-01 16:01:40", logoutTime:"2026-05-01 16:45:30", user:"01717000007", mobile:"01717000007", name:"Imran Ali", nid:"NID-1007", mac:"6C:4B:90:12:CC:01", deviceType:"Mobile", hostname:"imran-mobile", privateIp:"10.10.50.12", natIp:"182.16.7.62", natPort:"54011", domain:"openai.com", destIp:"104.18.33.45", destPort:"443", protocol:"HTTPS", router:"MikroTik-HS-01", ap:"AP-Cafe-01 (Ground Floor)", sessionId:"HS-20260501-0007", bytesUp:43000, bytesDown:560000, status:"Logged Out" },
  { activityTime:"2026-05-01 16:35:02", loginTime:"2026-05-01 16:01:40", logoutTime:"2026-05-01 16:45:30", user:"01717000007", mobile:"01717000007", name:"Imran Ali", nid:"NID-1007", mac:"6C:4B:90:12:CC:01", deviceType:"Mobile", hostname:"imran-mobile", privateIp:"10.10.50.12", natIp:"182.16.7.62", natPort:"54011", domain:"dns.google", destIp:"8.8.8.8", destPort:"53", protocol:"DNS", router:"MikroTik-HS-01", ap:"AP-Cafe-01 (Ground Floor)", sessionId:"HS-20260501-0007", bytesUp:2000, bytesDown:4000, status:"Logged Out" },
  { activityTime:"2026-05-01 17:10:05", loginTime:"2026-05-01 17:08:12", logoutTime:"", user:"01318000008", mobile:"01318000008", name:"Guest User", nid:"", mac:"9A:BC:11:22:33:44", deviceType:"Mobile", hostname:"guest-device", privateIp:"10.10.60.7", natIp:"182.16.7.63", natPort:"55210", domain:"facebook.com", destIp:"57.144.160.1", destPort:"443", protocol:"HTTPS", router:"MikroTik-HS-02", ap:"AP-Waiting-Zone", sessionId:"HS-20260501-0008", bytesUp:34000, bytesDown:410000, status:"Active" },
  { activityTime:"2026-05-01 17:22:49", loginTime:"2026-05-01 17:08:12", logoutTime:"", user:"01318000008", mobile:"01318000008", name:"Guest User", nid:"", mac:"9A:BC:11:22:33:44", deviceType:"Mobile", hostname:"guest-device", privateIp:"10.10.60.7", natIp:"182.16.7.63", natPort:"55210", domain:"youtube.com", destIp:"142.250.181.206", destPort:"443", protocol:"HTTPS", router:"MikroTik-HS-02", ap:"AP-Waiting-Zone", sessionId:"HS-20260501-0008", bytesUp:89000, bytesDown:5600000, status:"Active" },
  { activityTime:"2026-05-01 17:45:31", loginTime:"2026-05-01 17:08:12", logoutTime:"", user:"01318000008", mobile:"01318000008", name:"Guest User", nid:"", mac:"9A:BC:11:22:33:44", deviceType:"Mobile", hostname:"guest-device", privateIp:"10.10.60.7", natIp:"182.16.7.63", natPort:"55210", domain:"imo.im", destIp:"169.136.76.10", destPort:"443", protocol:"HTTPS", router:"MikroTik-HS-02", ap:"AP-Waiting-Zone", sessionId:"HS-20260501-0008", bytesUp:66000, bytesDown:480000, status:"Active" }
];
let filtered = [...logs];
let currentPage = 1;
let currentView = 'dashboard';

const viewConfig = {
  dashboard: { title:'Dashboard', subtitle:'সব লগ একসাথে — user, device, time, NAT, visited site/IP দেখতে filter করুন।', tableTitle:'All Log Details (Dashboard)', tableSubtitle:'প্রতিটি row-তে user, device, সময়, NAT IP, visited site/IP দেখা যাচ্ছে।', columns:['Activity Time','Hotspot User','Mobile / Name','Device (MAC / Type)','Private IP','Public NAT IP:Port','Visited Site / Domain','Destination IP:Port','Router / AP','Login / Logout','Protocol'] },
  sessions: { title:'User Session Log', subtitle:'Hotspot user কখন login/logout করেছে, কোন session/MAC/IP ব্যবহার করেছে।', tableTitle:'User Session Log', tableSubtitle:'User-wise session history (login/logout, session, MAC, IP, router/AP).', columns:['Session ID','Hotspot User','Mobile / Name','MAC Address','Private IP','NAT IP','Router / AP','Login Time','Logout Time','Status'] },
  devices: { title:'Device / MAC Log', subtitle:'কোন device (MAC/hostname/type) কোন user/IP দিয়ে কখন ব্যবহার হয়েছে।', tableTitle:'Device / MAC Log', tableSubtitle:'Device identity + assigned IP + user mapping.', columns:['MAC Address','Device Type / Hostname','Hotspot User','Mobile / Name','Assigned Private IP','Public NAT IP','Router / AP','First/Last Seen','Status'] },
  browsing: { title:'Browsing / NAT Log', subtitle:'কোন user/device কোন সময়ে কোন site/IP visit করেছে এবং কোন NAT IP:Port ব্যবহার করেছে।', tableTitle:'Browsing / NAT Log', tableSubtitle:'BTRC/LEA trace view: user + device + time + NAT + destination site/IP.', columns:['Activity Time','Hotspot User','Device MAC','Private IP','Public NAT IP:Port','Visited Domain/Site','Destination IP:Port','Protocol','Router / NAS','Session ID'] },
  export: { title:'Export Report', subtitle:'Filter করা লগ CSV হিসেবে export করুন (BTRC রিপোর্টের জন্য).', tableTitle:'Export Preview (Filtered Rows)', tableSubtitle:'নিচের data-টাই CSV export হবে।', columns:['Activity Time','Hotspot User','Mobile','MAC Address','Private IP','Public NAT IP:Port','Visited Domain','Destination IP:Port','Login Time','Logout Time','Router'] }
};

const els = {
  fromDate: document.getElementById('fromDate'), toDate: document.getElementById('toDate'), userFilter: document.getElementById('userFilter'), macFilter: document.getElementById('macFilter'), privateIpFilter: document.getElementById('privateIpFilter'), natIpFilter: document.getElementById('natIpFilter'), domainFilter: document.getElementById('domainFilter'), destIpFilter: document.getElementById('destIpFilter'), routerFilter: document.getElementById('routerFilter'), apFilter: document.getElementById('apFilter'), protocolFilter: document.getElementById('protocolFilter'), quickSearch: document.getElementById('quickSearch'), pageSize: document.getElementById('pageSize'), tbody: document.getElementById('logTableBody'), tableInfo: document.getElementById('tableInfo'), pageIndicator: document.getElementById('pageIndicator'), prevPage: document.getElementById('prevPage'), nextPage: document.getElementById('nextPage'), resetBtn: document.getElementById('resetBtn'), exportBtn: document.getElementById('exportBtn'), exportBtn2: document.getElementById('exportBtn2'), statTotal: document.getElementById('statTotal'), statUsers: document.getElementById('statUsers'), statDevices: document.getElementById('statDevices'), statSites: document.getElementById('statSites'), resultBadge: document.getElementById('resultBadge'), pageTitle: document.getElementById('pageTitle'), pageSubtitle: document.getElementById('pageSubtitle'), tableTitle: document.getElementById('tableTitle'), tableSubtitle: document.getElementById('tableSubtitle'), tableHeadRow: document.getElementById('tableHeadRow'), exportPanel: document.getElementById('exportPanel'), exportSummary: document.getElementById('exportSummary'), navItems: Array.from(document.querySelectorAll('.nav-item[data-view]'))
};

function pad(n){ return String(n).padStart(2,'0'); }
function parseLocalInput(val){ return val ? new Date(val) : null; }
function parseLogTime(str){ return new Date(str.replace(' ', 'T')); }
function fmtBytes(bytes){ if (bytes >= 1048576) return (bytes/1048576).toFixed(2) + ' MB'; if (bytes >= 1024) return (bytes/1024).toFixed(1) + ' KB'; return bytes + ' B'; }
function escapeHtml(s){ return String(s ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m])); }
function unique(values){ return [...new Set(values.filter(Boolean))]; }
function populateSelects(){ unique(logs.map(l => l.router)).sort().forEach(r => { const o=document.createElement('option'); o.value=r; o.textContent=r; els.routerFilter.appendChild(o); }); unique(logs.map(l => l.ap)).sort().forEach(a => { const o=document.createElement('option'); o.value=a; o.textContent=a; els.apFilter.appendChild(o); }); }
function setDefaultDates(){ const times = logs.map(l => parseLogTime(l.activityTime).getTime()); const min = new Date(Math.min(...times)); const max = new Date(Math.max(...times)); min.setMinutes(min.getMinutes()-10); max.setMinutes(max.getMinutes()+10); const toVal = d => `${d.getFullYear()}-${pad(d.getMonth()+1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`; els.fromDate.value = toVal(min); els.toDate.value = toVal(max); }

function applyFilters(){
  const from = parseLocalInput(els.fromDate.value); const to = parseLocalInput(els.toDate.value);
  const userQ = els.userFilter.value.trim().toLowerCase(); const macQ = els.macFilter.value.trim().toLowerCase();
  const privQ = els.privateIpFilter.value.trim().toLowerCase(); const natQ = els.natIpFilter.value.trim().toLowerCase();
  const domQ = els.domainFilter.value.trim().toLowerCase(); const destQ = els.destIpFilter.value.trim().toLowerCase();
  const router = els.routerFilter.value; const ap = els.apFilter.value; const proto = els.protocolFilter.value; const quick = els.quickSearch.value.trim().toLowerCase();
  filtered = logs.filter(row => {
    const t = parseLogTime(row.activityTime);
    if (from && t < from) return false; if (to && t > to) return false;
    if (userQ && !(row.user.toLowerCase().includes(userQ) || row.mobile.toLowerCase().includes(userQ) || row.name.toLowerCase().includes(userQ))) return false;
    if (macQ && !row.mac.toLowerCase().includes(macQ)) return false;
    if (privQ && !row.privateIp.toLowerCase().includes(privQ)) return false;
    if (natQ && !row.natIp.toLowerCase().includes(natQ)) return false;
    if (domQ && !row.domain.toLowerCase().includes(domQ)) return false;
    if (destQ && !row.destIp.toLowerCase().includes(destQ)) return false;
    if (router && row.router !== router) return false; if (ap && row.ap !== ap) return false; if (proto && row.protocol !== proto) return false;
    if (quick){ const hay = [row.activityTime,row.user,row.mobile,row.name,row.nid,row.mac,row.deviceType,row.hostname,row.privateIp,row.natIp,row.natPort,row.domain,row.destIp,row.destPort,row.protocol,row.router,row.ap,row.sessionId,row.loginTime,row.logoutTime,row.status].join(' ').toLowerCase(); if (!hay.includes(quick)) return false; }
    return true;
  });
  currentPage = 1; render();
}

function getViewRows(){
  if (currentView === 'sessions') {
    const map = new Map();
    filtered.forEach(r => { const key = r.sessionId; if (!map.has(key)) map.set(key, { ...r, firstSeen:r.activityTime, lastSeen:r.activityTime, totalUp:r.bytesUp, totalDown:r.bytesDown }); else { const s = map.get(key); if (r.activityTime < s.firstSeen) s.firstSeen = r.activityTime; if (r.activityTime > s.lastSeen) s.lastSeen = r.activityTime; s.totalUp += r.bytesUp; s.totalDown += r.bytesDown; if (!s.logoutTime && r.logoutTime) s.logoutTime = r.logoutTime; if (r.status === 'Active') s.status = 'Active'; } });
    return [...map.values()].sort((a,b)=> a.loginTime.localeCompare(b.loginTime));
  }
  if (currentView === 'devices') {
    const map = new Map();
    filtered.forEach(r => { const key = r.mac; if (!map.has(key)) map.set(key, { ...r, firstSeen:r.activityTime, lastSeen:r.activityTime }); else { const d = map.get(key); if (r.activityTime < d.firstSeen) d.firstSeen = r.activityTime; if (r.activityTime > d.lastSeen) d.lastSeen = r.activityTime; d.user=r.user; d.name=r.name; d.mobile=r.mobile; d.privateIp=r.privateIp; d.natIp=r.natIp; d.status=r.status; d.logoutTime=r.logoutTime; d.loginTime=r.loginTime; d.ap=r.ap; d.router=r.router; } });
    return [...map.values()].sort((a,b)=> a.mac.localeCompare(b.mac));
  }
  return [...filtered].sort((a,b)=> a.activityTime.localeCompare(b.activityTime));
}

function renderStats(){ const rows = getViewRows(); els.statTotal.textContent = rows.length; els.statUsers.textContent = unique(filtered.map(r => r.user)).length; els.statDevices.textContent = unique(filtered.map(r => r.mac)).length; els.statSites.textContent = unique(filtered.map(r => r.domain || r.destIp)).length; els.resultBadge.textContent = rows.length + ' rows'; const meta = {dashboard:'Filtered activity rows', sessions:'Unique sessions', devices:'Unique devices (MAC)', browsing:'Browsing/NAT rows', export:'Rows to export'}[currentView] || 'Filtered result'; document.getElementById('statTotalMeta').textContent = meta; }
function statusPill(status){ const active = String(status).toLowerCase() === 'active'; return `<span class="pill ${active ? 'pill-green':'pill-gray'}">${escapeHtml(status || 'Unknown')}</span>`; }
function renderHead(){ const cols = viewConfig[currentView].columns; els.tableHeadRow.innerHTML = cols.map(c => `<th>${escapeHtml(c)}</th>`).join(''); }

function renderRow(r){
  if (currentView === 'sessions') return `<tr>
    <td><span class="mono">${escapeHtml(r.sessionId)}</span></td>
    <td><strong>${escapeHtml(r.user)}</strong><span class="sub">${escapeHtml(r.nid || 'No NID')}</span></td>
    <td>${escapeHtml(r.mobile)}<span class="sub">${escapeHtml(r.name)}</span></td>
    <td><span class="mono">${escapeHtml(r.mac)}</span></td>
    <td><span class="mono">${escapeHtml(r.privateIp)}</span></td>
    <td><span class="mono">${escapeHtml(r.natIp)}</span></td>
    <td>${escapeHtml(r.router)}<span class="sub">${escapeHtml(r.ap)}</span></td>
    <td><span class="mono">${escapeHtml(r.loginTime)}</span></td>
    <td>${r.logoutTime ? `<span class="mono">${escapeHtml(r.logoutTime)}</span>` : '<span class="pill pill-green">Active</span>'}</td>
    <td>${statusPill(r.status)}</td></tr>`;
  if (currentView === 'devices') return `<tr>
    <td><span class="mono">${escapeHtml(r.mac)}</span></td>
    <td>${escapeHtml(r.deviceType)}<span class="sub">${escapeHtml(r.hostname)}</span></td>
    <td><strong>${escapeHtml(r.user)}</strong></td>
    <td>${escapeHtml(r.mobile)}<span class="sub">${escapeHtml(r.name)}</span></td>
    <td><span class="mono">${escapeHtml(r.privateIp)}</span></td>
    <td><span class="mono">${escapeHtml(r.natIp)}</span></td>
    <td>${escapeHtml(r.router)}<span class="sub">${escapeHtml(r.ap)}</span></td>
    <td><span class="mono">${escapeHtml(r.firstSeen)}</span><span class="sub">${escapeHtml(r.lastSeen)}</span></td>
    <td>${statusPill(r.status)}</td></tr>`;
  if (currentView === 'browsing') return `<tr>
    <td><span class="mono">${escapeHtml(r.activityTime)}</span></td>
    <td><strong>${escapeHtml(r.user)}</strong><span class="sub">${escapeHtml(r.name)}</span></td>
    <td><span class="mono">${escapeHtml(r.mac)}</span><span class="sub">${escapeHtml(r.deviceType)}</span></td>
    <td><span class="mono">${escapeHtml(r.privateIp)}</span></td>
    <td><span class="mono">${escapeHtml(r.natIp)}:${escapeHtml(r.natPort)}</span></td>
    <td class="domain-cell">${escapeHtml(r.domain)}</td>
    <td><span class="mono">${escapeHtml(r.destIp)}:${escapeHtml(r.destPort)}</span></td>
    <td><span class="pill ${r.protocol==='DNS' ? 'pill-amber' : 'pill-blue'}">${escapeHtml(r.protocol)}</span></td>
    <td>${escapeHtml(r.router)}<span class="sub">${escapeHtml(r.ap)}</span></td>
    <td><span class="mono">${escapeHtml(r.sessionId)}</span></td></tr>`;
  if (currentView === 'export') return `<tr>
    <td><span class="mono">${escapeHtml(r.activityTime)}</span></td>
    <td><strong>${escapeHtml(r.user)}</strong></td>
    <td>${escapeHtml(r.mobile)}</td>
    <td><span class="mono">${escapeHtml(r.mac)}</span></td>
    <td><span class="mono">${escapeHtml(r.privateIp)}</span></td>
    <td><span class="mono">${escapeHtml(r.natIp)}:${escapeHtml(r.natPort)}</span></td>
    <td class="domain-cell">${escapeHtml(r.domain)}</td>
    <td><span class="mono">${escapeHtml(r.destIp)}:${escapeHtml(r.destPort)}</span></td>
    <td><span class="mono">${escapeHtml(r.loginTime)}</span></td>
    <td><span class="mono">${escapeHtml(r.logoutTime || 'ACTIVE')}</span></td>
    <td>${escapeHtml(r.router)}</td></tr>`;
  return `<tr>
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
    <td><span class="pill ${r.protocol==='DNS' ? 'pill-amber' : 'pill-blue'}">${escapeHtml(r.protocol)}</span></td></tr>`;
}

function renderTable(){
  const rows = getViewRows(); const pageSize = parseInt(els.pageSize.value, 10) || 20; const totalPages = Math.max(1, Math.ceil(rows.length / pageSize));
  if (currentPage > totalPages) currentPage = totalPages; const start = (currentPage - 1) * pageSize; const pageRows = rows.slice(start, start + pageSize);
  renderHead(); const colCount = viewConfig[currentView].columns.length;
  els.tbody.innerHTML = pageRows.length ? pageRows.map(renderRow).join('') : `<tr class="empty-row"><td colspan="${colCount}">No log found for selected filter.</td></tr>`;
  const from = rows.length === 0 ? 0 : start + 1; const to = Math.min(start + pageSize, rows.length);
  els.tableInfo.textContent = `Showing ${from} to ${to} of ${rows.length} entries`; els.pageIndicator.textContent = `Page ${currentPage} / ${totalPages}`;
  els.prevPage.disabled = currentPage <= 1; els.nextPage.disabled = currentPage >= totalPages;
}
function renderExportSummary(){ const rows = getViewRows(); const from = els.fromDate.value ? els.fromDate.value.replace('T',' ') : '-'; const to = els.toDate.value ? els.toDate.value.replace('T',' ') : '-'; const lines = [['Report View', viewConfig[currentView].title],['Period From', from],['Period To', to],['Rows Ready', String(rows.length)],['Unique Users', String(unique(filtered.map(r=>r.user)).length)],['Unique MACs', String(unique(filtered.map(r=>r.mac)).length)],['Unique Destinations', String(unique(filtered.map(r=>r.domain||r.destIp)).length)]]; els.exportSummary.innerHTML = lines.map(([k,v]) => `<div class="summary-row"><span>${escapeHtml(k)}</span><strong>${escapeHtml(v)}</strong></div>`).join(''); }
function render(){ const cfg = viewConfig[currentView]; els.pageTitle.textContent = cfg.title; els.pageSubtitle.textContent = cfg.subtitle; els.tableTitle.textContent = cfg.tableTitle; els.tableSubtitle.textContent = cfg.tableSubtitle; els.exportPanel.style.display = currentView === 'export' ? 'block' : 'none'; renderStats(); renderTable(); renderExportSummary(); }
function setView(view){ currentView = view; els.navItems.forEach(btn => btn.classList.toggle('active', btn.dataset.view === view)); currentPage = 1; render(); }
function resetFilters(){ setDefaultDates(); ['userFilter','macFilter','privateIpFilter','natIpFilter','domainFilter','destIpFilter','quickSearch'].forEach(id => els[id].value=''); ['routerFilter','apFilter','protocolFilter'].forEach(id => els[id].value=''); els.pageSize.value = '20'; applyFilters(); }
function exportCSV(){
  const rows = getViewRows(); let headers, data;
  if (currentView === 'sessions') { headers = ['session_id','hotspot_user','mobile','name','nid','mac_address','private_ip','nat_ip','router','ap_location','login_time','logout_time','status','total_upload_bytes','total_download_bytes']; data = rows.map(r => [r.sessionId,r.user,r.mobile,r.name,r.nid,r.mac,r.privateIp,r.natIp,r.router,r.ap,r.loginTime,r.logoutTime||'',r.status,r.totalUp||r.bytesUp,r.totalDown||r.bytesDown]); }
  else if (currentView === 'devices') { headers = ['mac_address','device_type','hostname','hotspot_user','mobile','name','private_ip','nat_ip','router','ap_location','first_seen','last_seen','status']; data = rows.map(r => [r.mac,r.deviceType,r.hostname,r.user,r.mobile,r.name,r.privateIp,r.natIp,r.router,r.ap,r.firstSeen,r.lastSeen,r.status]); }
  else { headers = ['activity_time','session_id','hotspot_user','mobile','name','nid','device_mac','device_type','hostname','assigned_private_ip','public_nat_ip','public_nat_port','visited_domain','destination_ip','destination_port','protocol','router','ap','login_time','logout_time','upload_bytes','download_bytes','status']; data = rows.map(r => [r.activityTime,r.sessionId,r.user,r.mobile,r.name,r.nid,r.mac,r.deviceType,r.hostname,r.privateIp,r.natIp,r.natPort,r.domain,r.destIp,r.destPort,r.protocol,r.router,r.ap,r.loginTime,r.logoutTime||'',r.bytesUp,r.bytesDown,r.status]); }
  const csv = [headers, ...data].map(row => row.map(v => { const s = String(v ?? ''); return /[",\n]/.test(s) ? '"' + s.replace(/"/g,'""') + '"' : s; }).join(',')).join('\n');
  const blob = new Blob([csv], {type:'text/csv;charset=utf-8;'}); const url = URL.createObjectURL(blob); const a = document.createElement('a'); a.href = url; a.download = `hotspot_${currentView}_report.csv`; document.body.appendChild(a); a.click(); a.remove(); URL.revokeObjectURL(url);
}
function wireEvents(){
  const inputs = ['fromDate','toDate','userFilter','macFilter','privateIpFilter','natIpFilter','domainFilter','destIpFilter','routerFilter','apFilter','protocolFilter','quickSearch'];
  inputs.forEach(id => { const el = els[id]; const ev = (el.tagName === 'SELECT' || el.type === 'datetime-local') ? 'change' : 'input'; el.addEventListener(ev, applyFilters); });
  els.pageSize.addEventListener('change', () => { currentPage = 1; renderTable(); renderStats(); });
  els.prevPage.addEventListener('click', () => { if(currentPage>1){ currentPage--; renderTable(); } });
  els.nextPage.addEventListener('click', () => { const rows = getViewRows(); const totalPages = Math.max(1, Math.ceil(rows.length / (parseInt(els.pageSize.value,10)||20))); if(currentPage<totalPages){ currentPage++; renderTable(); } });
  els.resetBtn.addEventListener('click', resetFilters); els.exportBtn.addEventListener('click', exportCSV); els.exportBtn2.addEventListener('click', exportCSV);
  els.navItems.forEach(btn => btn.addEventListener('click', () => setView(btn.dataset.view)));
}
function init(){ populateSelects(); setDefaultDates(); wireEvents(); applyFilters(); }
document.addEventListener('DOMContentLoaded', init);
