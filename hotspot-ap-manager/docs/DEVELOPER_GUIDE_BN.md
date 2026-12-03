# Hotspot Command — Developer Guide

এই নথিতে বর্তমান Hotspot Command project-এর menu, frontend, backend API, database ও MikroTik sync flow ব্যাখ্যা করা হয়েছে। নতুন developer যেন একই architecture ধরে কাজ শুরু করতে পারে, সে জন্য আলাদা একটি static HTML/CSS/JavaScript reference frontend-ও দেওয়া হয়েছে: [`frontend-reference/`](frontend-reference/).

> Reference frontend-টি demo/mock data ব্যবহার করে। এটি বর্তমান backend-এ login বা API request করে না। এটি screen layout, menu navigation, search ও table interaction-এর নমুনা।

## ১. Project কী করে

- MikroTik RouterOS API-তে read-only সংযোগ করে Router, DHCP lease, ARP, hotspot active user, host এবং wireless registration তথ্য সংগ্রহ করে।
- Router অনুযায়ী AP inventory, DHCP client list, IP/ARP list, live hotspot user, device history, events এবং billing package/order দেখায়।
- Sync করা snapshot SQLite-এ রাখে; UI-তে API endpoints থেকে JSON আকারে পাঠায়।
- Router poll interval সাধারণত ৫ মিনিট; router form থেকে ১–৩০ মিনিট সেট করা যায়, সঙ্গে manual sync আছে।

## ২. চালানো ও folder layout

প্রয়োজন: Node.js 22.5 বা তার পরের সংস্করণ। Project-এর runtime dependency নেই; Node built-in `node:sqlite` ব্যবহার করে।

```powershell
cd "C:\Users\HJ\Documents\MEGA\HT Docs\hotspot-ap-manager"
node src/server.js
```

তারপর `http://localhost:3000` খুলুন। Local app-এর default login README-তে দেওয়া; কাজের পরে Settings থেকে password পরিবর্তন করুন। Environment override: `PORT`, `HOST`, `DATA_DIR`, `ADMIN_USER`, `ADMIN_PASSWORD`, `AUTH_DISABLED`.

| Path | দায়িত্ব |
|---|---|
| `public/index.html` | SPA shell, menu, page markup, modal/drawer |
| `public/styles.css` | dark/light theme, responsive layout, tables, sticky toolbar/header |
| `public/app.js` | navigation, rendering, forms, search, API calls, SSE |
| `src/server.js` | Node HTTP server, authentication, JSON API, static files, SSE |
| `src/routeros.js` | RouterOS API protocol, login, snapshot command ও parser |
| `src/sync.js` | scheduled/manual polling, snapshot-to-database mapping, events/history |
| `src/db.js` | SQLite schema, migrations ও query helpers |
| `src/classify.js` | MAC vendor / hostname heuristic দিয়ে device class নির্ধারণ |
| `src/demo.js`, `src/seed.js` | demo snapshot ও প্রথমবারের seed data |
| `data/app.db` | local SQLite database (default) |
| `docs/frontend-reference/` | standalone static UI reference |

## ৩. Menu অনুযায়ী frontend/backend

| Menu | UI-তে কী দেখায় | Backend/data source | Auto বনাম manual |
|---|---|---|---|
| Dashboard | Router/AP/device/user totals, busiest AP, recent events | `GET /api/overview`; routers, aps, devices, hotspot_users, events থেকে aggregate | সব synced data auto; demo mode-এ demo snapshot |
| Access Points | AP inventory, parent router, discovery type, IP/MAC, model/SSID, status, DHCP/last seen, uptime, traffic, connections, clients, location/alerts/fee; AP client drawer | `GET /api/aps`; AP create/update/delete; `GET /api/clients?ap_id=…` দিয়ে client rows | Router DHCP hostname দিয়ে AP auto-discovery সম্ভব; interface, location, model, SSID, fee ইত্যাদি AP form-এ manual edit করা যায়। AP-specific Wi-Fi station দরকার হলে RouterOS wireless registration interface match বা vendor controller/API দরকার। |
| OLTs | OLT inventory (brand/model/IP/protocol/parent MikroTik), ONU list (PON port, index, serial, MAC, state, RX, distance, VLAN) এবং ONU ↔ AP mapping | `GET/POST /api/olts`, `PUT/DELETE /api/olts/:id`; `POST /api/olts/test`, `/api/olts/:id/sync`; `/api/olts/:id/onus`, `/api/olts/:id/macs` | Telnet/CLI OLT থেকে ONU ও MAC table auto sync হয়; SNMP v2c sysDescr ও standard bridge MIB পড়ে; ONU-এর সাথে AP link manual (অথবা AP form-এ PON/serial দিয়ে)। |
| DHCP Clients | MikroTik DHCP lease-এর columns, hostname, active lease fields, Hotspot username, phone, router/AP, lease/status, expiry, device/OS, comment; CSV | `GET /api/clients`; `GET /api/export/clients.csv`; `PUT /api/clients/:mac` | Lease/active lease fields RouterOS থেকে auto। Hotspot username active session-এর MAC/IP match থেকে। Phone number username-এ ফোন format থাকলে অনুমান করা হয়, অন্যথায় device edit-এ manual। Device label/AP link-ও manual edit করা যায়। |
| IP / ARP List | Flags, address, MAC, interface, VRF, hostname, status, Hotspot user, router, last updated | `GET /api/arp` (optional `router_id`, `q`) | ARP, interface, VRF/status RouterOS থেকে। Hostname DHCP/host lookup দিয়ে resolve হয়; username live hotspot MAC/IP match থেকে। |
| Active Users | বর্তমানে login করা Hotspot username, IP, MAC, AP, router, uptime, download/upload, login method এবং summary cards | `GET /api/active` | RouterOS `/ip/hotspot/active` থেকে auto। AP attribution interface match বা device-এর learned/manual AP link-এর উপর নির্ভর করে। |
| Device Tracking | Device identity/vendor/type, last AP, session count, first/last seen, online/offline; device detail-এ history/events/orders | `GET /api/clients?limit=2000`; `GET /api/clients/:mac` | DHCP/ARP/host/wireless snapshot থেকে device/session auto। `label`, `phone`, `linked_ap_id` manual edit করা যায়। |
| Billing & Portal | Package CRUD, recent orders, MAC offer preview/config | `/api/packages`, `/api/orders`, `/api/portal/offer`, `/api/portal/config` | Package/order/config app-এ সংরক্ষিত। বর্তমান project offer decision ও order record করে; নিজে থেকে RouterOS user তৈরি বা RADIUS accounting চালু করে না। |
| Events | Connect/disconnect, login/logout, router/AP status ইত্যাদির timeline | `GET /api/events?limit=&router_id=` এবং sync event records | sync pipeline event তৈরি করে। |
| Settings | Company/general/portal config, password, system/database health, router management | `/api/settings`, `/api/settings/password`, `/api/system`, `/api/routers` | App settings manual; router sync থেকে health counters auto। |

## ৪. AP-তে connected device count কেন ০ হতে পারে

একটি DHCP lease বা ARP entry থেকে সাধারণত বোঝা যায় device network-এ আছে; কিন্তু কোন আলাদা Wi-Fi AP-তে যুক্ত, তা সবসময় বোঝা যায় না। Project AP attribution এভাবে কাজ করে:

1. RouterOS snapshot-এ DHCP lease, ARP, Hotspot host এবং wireless registration সংগ্রহ হয়।
2. MAC address দিয়ে একই device-এর তথ্য মেলানো হয়।
3. MikroTik wireless registration-table থাকলে তার radio/interface নামকে অগ্রাধিকার দেওয়া হয়; তারপর ARP/host interface দেখা হয়।
4. Interface নাম configured AP-এর `interface` field-এর সঙ্গে মিললে `ap_id` সেট হয় এবং count বাড়ে.
5. Manual AP link থাকলে external AP-র device list/count-এ যোগ হতে পারে.

তাই UI-তে device overall Online হলেও `AP = —` বা AP count ০ থাকা সম্ভব—বিশেষ করে TP-Link/Deco/Mercusys-এর মতো external AP-গুলো একই MikroTik bridge-এ থাকলে। MikroTik সাধারণত shared bridge-এ কোন radio AP-তে client যুক্ত সেটি জানে না। এই ক্ষেত্রে:

- AP vendor-এর controller/API থেকে station list integrate করতে হবে; অথবা
- AP-গুলো আলাদা MikroTik-facing interface/VLAN-এ সাজাতে হবে; অথবা
- MAC দেখে device-কে AP-তে manual link করতে হবে।

Wi-Fi association তালিকার জন্য OLT/ONU tracking বাধ্যতামূলক নয়। OLT/ONU subscriber/fiber path ও ONU inventory-এর জন্য কাজে লাগে, কিন্তু Wi-Fi client কোন radio AP-তে যুক্ত—সেটি দেখায় না।

## ৫. API contract

JSON API-তে login session cookie ব্যবহৃত হয়। `/api/login` public; অন্য `/api/*` routes-এর জন্য authenticated `hs_session` cookie প্রয়োজন। Frontend-এর `api()` helper JSON encode/decode করে এবং 401 হলে login state-এ ফেরে।

| Method + path | কাজ |
|---|---|
| `POST /api/login`, `POST /api/logout`, `GET /api/me` | Sign in/out ও session identity |
| `GET /api/system`, `GET /api/overview` | System info ও dashboard aggregate |
| `GET/POST /api/routers`, `GET/PUT/DELETE /api/routers/:id` | Router inventory CRUD |
| `POST /api/routers/test`, `POST /api/routers/:id/test`, `POST /api/routers/:id/sync` | Connection test ও immediate sync |
| `GET /api/routers/:id/interfaces` | AP form-এর interface picker |
| `GET/POST /api/aps`, `PUT/DELETE /api/aps/:id` | AP inventory CRUD |
| `GET /api/arp?router_id=&q=` | ARP table/filter |
| `GET /api/clients?router_id=&ap_id=&type=&online=&q=&limit=` | DHCP/device list; `type=static/dynamic`, `online=1`, max 2000 |
| `GET/PUT /api/clients/:mac` | Device detail/history; editable label, AP link, phone |
| `GET /api/active`, `GET /api/events?limit=&router_id=` | Active Hotspot login ও event list |
| `GET /api/export/clients.csv` | DHCP/device CSV export |
| `GET/POST /api/packages`, `PUT/DELETE /api/packages/:id` | Package CRUD |
| `GET /api/portal/offer?mac=`, `GET/PUT /api/portal/config` | Offer preview/config |
| `GET/POST /api/orders` | Order list ও package activation record |
| `GET/PUT /api/settings`, `POST /api/settings/password` | Settings/password |
| `GET /api/stream` | Server-Sent Events (live sync/event notification) |

Create/update request body এবং validation-এর source of truth হলো `src/server.js`; কোনো নতুন UI field যোগ করার আগে সংশ্লিষ্ট API body ও `src/db.js` schema মিলিয়ে নিতে হবে।

### উদাহরণ: client list

```js
const params = new URLSearchParams({ q: searchText, type: 'all' });
const result = await fetch(`/api/clients?${params}`, { credentials: 'same-origin' })
  .then(async response => {
    if (!response.ok) throw new Error((await response.json()).error || 'Request failed');
    return response.json();
  });
// result = { total, rows: [...] }
```

## ৬. Data model (সংক্ষিপ্ত)

- `routers`: connection settings, sync interval/status, RouterOS identity/resource.
- `aps`: router-এর অধীন AP; interface/IP/MAC/model/location/status/traffic/client count; `auto=1` auto-discovered.
- `devices`: MAC primary key, hostname/type/vendor/IP, router/AP link, online/DHCP fields, manual label/phone, session counters.
- `sessions`: MAC, router/AP, IP, start/last/end, bytes ও source; AP/router পরিবর্তন হলে নতুন roaming session.
- `arp_entries`: router-এর latest ARP snapshot; sync-এর সময় router-এর পুরোনো rows replace হয়.
- `hotspot_users`: বর্তমানে active Hotspot sessions; প্রতিটি sync-এ router-এর current snapshot দিয়ে replace হয়.
- `events`: connect/disconnect/login/logout ও status timeline.
- `packages`, `orders`: portal offer/billing domain.
- `settings`, `web_sessions`: app config ও login session.

Database: `data/app.db`, SQLite WAL mode; `DATA_DIR` দিয়ে আলাদা local path দিন। Live SQLite database MEGA/cloud-sync folder-এ রাখলে sync conflict হতে পারে, তাই long-running use-এ local non-synced folder ভালো।

## ৭. Sync pipeline

`src/sync.js` RouterOS API থেকে snapshot নিয়ে `applySnapshot()`-এ persist করে। `src/routeros.js`-এ read-only query/parse; sync code-এ router config change করার command নেই। Router offline/error হলে last known rows থাকে এবং status/error field আপডেট হয়। Client online state বোঝাতে current ARP, Hotspot host বা wireless registration presence ব্যবহৃত হয়; DHCP lease একাই active association নয়।

পরীক্ষার জন্য fake RouterOS server ও sync pipeline test আছে:

```powershell
node --test
```

## ৮. নতুন developer-এর কাজের ধাপ

1. `README.md`, এই guide, `src/db.js` এবং `src/server.js` পড়ুন।
2. UI পরিবর্তন: `public/index.html` + `public/styles.css` + `public/app.js`। Page navigation `data-page` এবং `page-*` section দিয়ে হয়।
3. Data contract পরিবর্তন: API handler (`src/server.js`), DB/migration (`src/db.js`), sync mapper (`src/sync.js`) একসাথে যাচাই করুন।
4. RouterOS field নতুন হলে `snapshot()` parser (`src/routeros.js`) এবং fake router tests আপডেট করুন।
5. User-provided text HTML-এ বসালে escape করুন; credentials/password response-এ প্রকাশ করবেন না।
6. Hardware ছাড়া fake/demo data দিয়ে sync tests চালান; real router sync read-only রাখুন।

## ৯. Production-এ যাওয়ার আগে

Local demo account/password বদলান, secret-সহ `.env`/DB public repo-তে দেবেন না, HTTPS/reverse proxy এবং restricted network access দিন। Router credentials database-এ সংরক্ষিত হয়—production-এ at-rest encryption, backup/restore, role-based access, audit log, CSRF/rate-limit এবং RADIUS accounting প্রয়োজন কি না আলাদা করে design/review করুন। বর্তমান code-কে production security audit সম্পন্ন ধরে নেওয়া যাবে না।

---

## English quick handoff

This is a dependency-free Node.js 22.5+ SPA backed by built-in SQLite. `public/app.js` calls the authenticated JSON API in `src/server.js`; `src/sync.js` polls MikroTik read-only through `src/routeros.js`, maps snapshots into `routers/aps/devices/sessions/arp_entries/hotspot_users/events`, and the UI receives live notifications from `/api/stream`. AP-level client attribution requires a matching RouterOS wireless/interface signal or an AP controller integration. OLT/ONU data is not required to identify Wi-Fi association. See the API table and schema sections above before changing contracts.
