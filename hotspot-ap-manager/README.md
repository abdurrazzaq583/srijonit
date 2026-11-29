# Hotspot Command Center

MikroTik Hotspot / Access Point monitoring, DHCP client tracking and billing-portal manager.
Node.js + SQLite, **zero npm dependencies** (only Node built-ins).

> Demo data is seeded on first start, so the dashboard works immediately without any
> router. Add your real MikroTik devices with **+ Add MikroTik**.

---

## What it does

| Requirement | How it is solved |
|---|---|
| AP online / offline without logging into MikroTik every time | Every router is polled over the RouterOS API on its own interval. Router and AP status, uptime, CPU and memory are stored and shown live. |
| AP location | `location` on each router and on each access point (manual or auto-discovered). |
| Which users are under which AP | DHCP leases + ARP + hotspot-host tables are joined per interface, so every client is attributed to the AP/port it is connected to. |
| DHCP clients (Static / Dynamic / Bound) | Full lease table with IP, MAC, hostname, device version, type, status, last seen, comment — filterable and searchable. |
| Which phone / device each user has | MAC OUI vendor lookup + hostname heuristics (`android-dhcp-*`, `MSFT 5.0`, `dslforum.org`, Redmi/realme/OPPO/HONOR/OnePlus/Infinix, iPhone, Sonos, ESP…). |
| Full tracking | Per-device session history: which AP, which IP, start/end time, roaming between APs, first seen / last seen, event log. |
| Auto sync / manual add | Sync engine with per-router interval (1–30 min), plus manual "Sync now"; APs can be auto-discovered or added manually. |
| Billing portal auto-offer | Packages + rules that decide which package the captive portal offers a device (trial → returning customer → default → popular), with an offer preview per MAC. |
| RADIUS mode | Router form stores RADIUS secret, server, auth/acct ports and CoA port (same fields as your existing portal). |

---

## Requirements

- **Node.js 22.5+** (24 LTS recommended) — `node:sqlite` is built in, no compiler needed.
- A MikroTik router with the API service enabled.

## Run

```powershell
cd "C:\Users\HJ\Documents\MEGA\HT Docs\hotspot-ap-manager"
node src/server.js
```

or simply double-click **`start.bat`** (it finds Node.js, starts the server and opens the browser).

Open <http://localhost:3000> — default login **admin / admin123** (change it in Settings).

Optional environment variables:

| Variable | Default | Meaning |
|---|---|---|
| `PORT` | `3000` | HTTP port |
| `HOST` | `0.0.0.0` | Bind address |
| `DATA_DIR` | `./data` | SQLite location |
| `ADMIN_USER` | `admin` | Seeded admin username |
| `ADMIN_PASSWORD` | `admin123` | Seeded admin password |
| `AUTH_DISABLED` | `0` | `1` disables the login screen (local use only) |

## MikroTik setup

On the router:

```routeros
/ip service enable api
# optional, for API-SSL:
/ip service enable api-ssl

/user group add name=api-read policy=read,api,test
/user add name=hsmon password=StrongPass group=api-read
```

Then in the app: **Dashboard → + Add MikroTik**

- Router type: Both (PPPoE & Hotspot) / Hotspot / PPPoE
- Router name, Location
- IP / host + API port (`8728` plain, `8729` with SSL ticked)
- Username / password
- RADIUS secret, RADIUS server, auth/acct ports, CoA port (stored for the billing side)
- Sync interval (1–30 minutes)

Press **Test connection** to verify before saving.

The sync is **read-only** — it only issues `print` commands
(`/system/resource`, `/ip/dhcp-server/lease`, `/ip/arp`, `/ip/hotspot/active`,
`/ip/hotspot/host`, `/interface`, `/interface/wireless/registration-table`).

## Data model

```
routers  ──< aps ──< devices ──< sessions
                 └──< hotspot_users
events   (connect / disconnect / AP up / AP down / router down / login / logout)
packages ──< orders
settings (branding, portal rules, admin credentials)
```

Database file: `data/app.db` (SQLite, WAL mode). Delete the folder to reset.
If you run the app 24/7 inside a cloud-synced folder, point `DATA_DIR` somewhere local
(e.g. `C:\Users\HJ\AppData\Local\hotspot-data`) so the sync client never copies an open
database.

## Tests

```powershell
node --test
```

Nine tests run without any hardware: a fake RouterOS server verifies the API protocol
(modern + legacy login, sentence parsing, errors), and the sync pipeline is exercised
end-to-end (AP discovery, lease → device → session persistence, offline detection).

## Project layout

```
src/server.js     HTTP API + static files + SSE live stream
src/routeros.js   RouterOS API protocol client (no dependencies)
src/sync.js       sync engine, persistence, scheduler
src/demo.js       realistic demo data source
src/classify.js   MAC OUI + hostname → device type / vendor
src/db.js         SQLite schema + helpers
src/seed.js       demo routers, packages, admin account
public/           SPA (index.html, app.js, styles.css)
```

## API (used by the UI, usable by your own portal)

| Endpoint | Description |
|---|---|
| `GET /api/overview` | totals, router stats, busiest APs, recent events |
| `GET/POST /api/routers`, `PUT/DELETE /api/routers/:id` | router CRUD |
| `POST /api/routers/:id/test` \| `/sync` | connection test / immediate sync |
| `GET/POST /api/aps`, `PUT/DELETE /api/aps/:id` | access points |
| `GET /api/clients?type=&online=&q=` | DHCP client table |
| `GET /api/clients/:mac` | device + sessions + events + orders |
| `GET /api/active` | live hotspot logins |
| `GET /api/events` | event log |
| `GET/POST /api/packages`, `PUT/DELETE /api/packages/:id` | packages |
| `GET /api/portal/offer?mac=` | what the portal would offer this device |
| `POST /api/orders` | activate a package for a MAC |
| `GET /api/export/clients.csv` | CSV export |
| `GET /api/stream` | SSE live updates |

## Notes / next phase

- The captive portal page itself is not included — `GET /api/portal/offer?mac=` already
  returns the decision, so the portal front-end (or your existing RADIUS login page) can
  consume it.
- RADIUS server / accounting listener is not implemented yet; the router-side RADIUS
  fields are stored and ready for it.
