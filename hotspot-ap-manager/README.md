# Hotspot Command Center

MikroTik Hotspot / Access Point monitoring, DHCP client tracking and billing-portal manager.
Node.js + SQLite, **zero npm dependencies** (only Node built-ins).

> Demo data is seeded on first start, so the dashboard works immediately without any
> router. Add your real MikroTik devices with **+ Add MikroTik**.

Developer handoff: see [`docs/DEVELOPER_GUIDE_BN.md`](docs/DEVELOPER_GUIDE_BN.md) for the menu-to-API map, data model, sync behavior and AP client visibility limits. A standalone HTML/CSS/JavaScript UI reference is in [`docs/frontend-reference/`](docs/frontend-reference/).

---

## What it does

| Requirement | How it is solved |
|---|---|
| AP online / offline without logging into MikroTik every time | Every router is polled over the RouterOS API on its own interval. Router and AP status, uptime, CPU and memory are stored and shown live. |
| AP location | `location` on each router and on each access point (manual or auto-discovered). |
| Which users are under which AP | Connected counts and client lists are shown when RouterOS can identify the AP-facing interface (for example, a MikroTik wireless registration-table interface or a dedicated port). A shared bridge/uplink cannot identify which external Wi-Fi AP serves each client. |
| OLT / PON inventory | Add GPON/EPON OLTs, test and sync over Telnet or SNMP v2c, list ONUs with PON/index/serial/RX, and map ONU ↔ AP so clients behind a flat OLT VLAN can still be attributed to the right access point. |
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

### Auto-restart / public 502

Two scheduled tasks keep the public URL alive:

- `HotspotAPManager` — at logon, runs `start-services.bat`.
- `HotspotAPManagerWatch` — every 5 minutes, runs `ensure-services.ps1` hidden via
  `wscript.exe run-hidden.vbs` (no console window flashes).

The watchdog checks both ports (3000 for the UI, 8080 for the Cloudflare Tunnel
origin) and restarts the app with `LOCAL_NO_AUTH=1` if either is gone; it also starts
the `cloudflared` service if it stopped. It never touches unrelated processes.
Logs: `%TEMP%\hs-watchdog.log`, `hs-out.log`, `hs-err.log`.

If `https://acc.srijonit.com` shows **502**, run this on the PC (no admin needed):

```powershell
powershell -ExecutionPolicy Bypass -File "C:\Users\HJ\Documents\MEGA\HT Docs\hotspot-ap-manager\ensure-services.ps1"
```

### Reset synced data (keep routers)

```powershell
node scripts/reset-synced-data.js          # add --keep-orders to keep billing orders
```

Backs up the database to `data/backups/` first, then wipes APs, devices, sessions,
ARP, active Hotspot users, events and orders. **Routers, packages, settings and the
admin login stay.** Automatic sync is paused afterwards so the tables stay empty;
press **Sync** on a router for a fresh manual import, then uncheck
Settings → *Pause automatic sync* when you want the scheduler back.

Optional environment variables:

| Variable | Default | Meaning |
|---|---|---|
| `PORT` | `3000` | HTTP port |
| `HOST` | `0.0.0.0` | Bind address |
| `EXTRA_PORT` | `8080` | second listener on the same app (the tunnel origin); `0` disables it |
| `DATA_DIR` | `./data` | SQLite location |
| `ADMIN_USER` | `admin` | Seeded admin username |
| `ADMIN_PASSWORD` | `admin123` | Seeded admin password |
| `AUTH_DISABLED` | `0` | `1` disables the login screen (local use only) |
| `LOCAL_NO_AUTH` | `0` | `1` skips login for direct localhost/LAN requests; tunnel/proxied traffic still logs in |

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
`/ip/hotspot/host`, `/interface`, `/interface/bridge/host`, `/interface/bridge/port`,
`/interface/wireless/registration-table`).

## OLT / ONU setup

Open **OLTs → + Add OLT** and fill in:

- **Name, brand, model, location** — Huawei / ZTE / VSOL / BDCOM profiles are built in.
- **Parent MikroTik** — the router that carries the OLT uplink (for example the
  Torongo CCR1009).
- **Management IP** and **protocol**:
  - **Telnet / CLI** — logs in, runs the vendor's version/ONU/MAC commands and
    imports the ONU list plus the forwarding table.
  - **SNMP v2c** — reads `sysDescr` and the standard BRIDGE-MIB forwarding table
    (`dot1qTpFdbPort`, `dot1dBasePortIfIndex`, `ifDescr`) for MAC → bridge-port
    mapping.
  - **SSH / HTTP** — stored for inventory only; no sync adapter yet.
- **Ports and credentials** — CLI port, username/password, SNMP community/port.
- **Uplink interface / VLAN** — for your own reference, e.g. `sfp-sfpplus1`, `602`.
- **ONU / MAC commands** (optional) — override the built-in vendor command when
  the firmware output differs.

Press **Test connection** before saving. Enable **auto-sync** to poll the OLT on
its own interval (default 30 minutes), or press **Sync** / **Sync all OLTs**.

After a sync, the **ONU / AP mapping** table shows every ONU with PON port, ONU
index, serial, MAC, state, RX power and distance. Link it to an AP from the
**Linked AP** dropdown, or set the same fields in **Edit Access Point**. During
the next sync the panel links that ONU row to the AP, and when the OLT MAC table
is available it sets each device's `ap_id` to the AP behind the matching
PON/ONU — even when MikroTik only sees one shared VLAN.

Some notes:

- The OLT management IP must be reachable from this PC (LAN, VPN or routed
  network).
- Telnet output differs between firmware versions; the parser is tolerant and
  the per-OLT custom commands are the escape hatch.
- Some OLTs expose ONUs on SNMP vendor MIBs only. For those, use Telnet for the
  ONU list and MAC table; SNMP still works for reachability / `sysDescr`.
- OLT passwords stay in the local SQLite database and are never returned by the
  API.

## Single-file UI

The whole interface (HTML + CSS + JavaScript) can be emitted as **one `.html` file**:

```powershell
node scripts/build-standalone.js        # or: npm run build:standalone
```

Output: `public/standalone.html` — no external CSS/JS, no build tools, no npm packages.
Open it two ways:

- **Served by the app:** <http://localhost:3000/standalone.html> (same origin, cookie login).
- **Straight from disk:** double-click the file. It calls `http://localhost:3000` first,
  then the LAN address of the machine that built it (injected as `HS_API_FALLBACKS`),
  so a copy opened on another PC on the same network finds the server automatically.
  To use another server open it as
  `standalone.html?api=http://192.168.0.10:3000` (the page stores its bearer token in
  `localStorage`, so cross-origin/file use still authenticates).

With `LOCAL_NO_AUTH=1` (set in `start-services.bat`) the file opens straight to the
dashboard from this PC and from other PCs on the same private LAN — no login form.
Requests through the Cloudflare Tunnel or any reverse proxy still require the normal
login, so the public site stays protected. Set `LOCAL_NO_AUTH=0` to require the password
everywhere; anyone who can reach the LAN address gets admin access while it is on.

Edit `public/index.html`, `public/styles.css` or `public/app.js`, then re-run the build —
`standalone.html` is generated, so hand edits to it are overwritten.

## Data model

```
routers ──< aps ──< devices ──< sessions
    │          └──< hotspot_users
    └──< olts ──< olt_onus ──> aps (PON port / ONU serial / index)
                 └──< olt_macs (MAC → PON/ONU interface)
events   (connect / disconnect / AP up / AP down / router down / OLT sync / login / logout)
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

The suite runs without any hardware: fake RouterOS and OLT Telnet servers verify the
protocols (modern + legacy login, sentence parsing, errors, ONU/MAC parsing), and the
sync pipelines are exercised end-to-end (AP discovery, lease → device → session
persistence, offline detection, OLT ONU → AP attribution).

## Project layout

```
src/server.js     HTTP API + static files + SSE live stream
src/routeros.js   RouterOS API protocol client (no dependencies)
src/olt.js        OLT Telnet/SNMP adapter, vendor profiles, ONU/MAC parsers
src/sync.js       sync engine, persistence, scheduler
src/demo.js       realistic demo data source
src/classify.js   MAC OUI + hostname → device type / vendor
src/db.js         SQLite schema + helpers
src/seed.js       demo routers, packages, admin account
ensure-services.ps1  watchdog script (5-minute scheduled task)
run-hidden.vbs       hidden launcher for the watchdog (no window flash)
start-services.bat   logon starter for the scheduled task
public/           SPA (index.html, app.js, styles.css) + generated standalone.html
scripts/          build-standalone.js, reset-synced-data.js
test/             protocol, sync, OLT, portal and standalone-build tests
```

## API (used by the UI, usable by your own portal)

| Endpoint | Description |
|---|---|
| `GET /api/overview` | totals, router stats, busiest APs, recent events |
| `GET/POST /api/routers`, `PUT/DELETE /api/routers/:id` | router CRUD |
| `POST /api/routers/:id/test` \| `/sync` | connection test / immediate sync |
| `GET/POST /api/aps`, `PUT/DELETE /api/aps/:id` | access points |
| `POST /api/aps/:id/reboot` \| `/test` | reboot a MikroTik AP / test its management API login |
| `GET/POST /api/olts`, `PUT/DELETE /api/olts/:id` | OLT inventory |
| `POST /api/olts/test`, `/api/olts/:id/test` \| `/sync` | test an OLT / sync ONUs and MAC table |
| `GET/POST /api/olts/:id/onus`, `PUT/DELETE /api/olts/:id/onus/:onuId` | ONU list / AP mapping |
| `GET /api/olts/:id/macs?q=` | OLT forwarding/MAC table |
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

### AP client visibility

Open **Access Points** and click an AP's **Connected devices** count to see the online
devices attributed to it, including MAC, IP, device name and any active Hotspot username.
The AP's **MikroTik AP client interface** field must match the interface reported for its
stations. The sync prefers the wireless registration table's radio interface over the
bridge interface reported by ARP/Hotspot, which allows MikroTik wireless stations to be
counted by radio.

For a separate AP from another vendor connected to a shared bridge, MikroTik only sees
the common bridge and cannot tell which AP each wireless client joined. Add that AP's
vendor controller/API integration (or use a dedicated MikroTik-facing interface) to get
its station list. OLT/ONU tracking is useful when several APs share one OLT VLAN: map
each AP to its PON/ONU and the OLT MAC table can attribute the devices that the parent
MikroTik already sees. AP auto-discovery uses device hostnames, since a vendor MAC
prefix alone is not enough to tell an AP from a phone.

### Why only one AP shows clients (shared OLT VLAN)

If every AP is behind a single VLAN (Torongo: `vlan602_HS` on `sfp-sfpplus1`,
coming from the OLT), the router sees one flat L2 segment. All ARP, DHCP and
Hotspot entries land on that same interface, so MikroTik cannot know which AP a
client joined. That is why a manually added AP with its own port (Black AP on
`ether3`) shows clients while the OLT APs show 0.

Options, best first:

1. **One VLAN per AP (recommended).** In the OLT, put each AP/ONU service port
   in its own VLAN (602, 603, 604, …). On the CCR1009 add a VLAN interface on
   `sfp-sfpplus1`, plus an IP address, DHCP server and hotspot for each VLAN.
   Then set that interface in **Edit Access Point**. Changing the interface
   marks the auto-discovered AP as manual, so sync keeps it, and its clients
   are counted automatically.
2. **OLT MAC-table integration.** If the OLT lists the MACs learned per ONU/PON
   port, the panel maps MAC → ONU → AP. Add the OLT on the **OLTs** page with its
   vendor/model, management IP, Telnet/SNMP credentials and parent MikroTik, then
   enter each AP's PON port + ONU serial/index in **Edit Access Point** (or link
   the ONU row from **ONUs**). Telnet mode reads the vendor ONU/MAC commands;
   SNMP mode reads the standard bridge MIB. This only attributes clients the
   parent MikroTik already knows about.
3. **AP vendor controller/API.** Deco/Omada/Halo controllers know their own
   client lists, but every vendor needs a separate adapter and credentials.
4. **Manual linking (works today).** Open a device and choose **Linked AP**;
   the AP's client count then includes it. Fine for a few devices, not 300+.

One interface/VLAN can only belong to one AP — the API rejects duplicates, and
auto-discovered APs are stored without a client interface until you assign one.

**One AP per router port (single AP on a link).** When a third-party AP (Deco, Archer,
Tenda, Halo…) is the only AP behind a physical router port, attribution works without
VLANs: create the AP manually with **Interface / port** set to that port (for example
`ether3`). Sync reads `/interface/bridge/host` to learn which bridge port each MAC is on,
and ARP fallback maps the bridge itself to the AP when only one AP sits behind it. The
AP's **Connected devices** count then shows live clients automatically. With several APs
behind the same port/switch you still need one VLAN (or one port) per AP.

### Reboot an AP from the panel

The **Edit Access Point** form stores a management login for the AP itself:

| Field | Meaning |
|---|---|
| `Management IP` | the AP's own IP (already used for the admin link) |
| `Management login` / `password` | RouterOS user on the AP (default `admin`); password is never sent back to the browser |
| `API port` | `8728` (plain) or `8729` (API-SSL) |
| `Use API-SSL` | enables TLS and switches the port to `8729` |

On the AP enable the API: `/ip service enable api` (and `/ip service set api address=…`
to restrict who may connect). Then use the power button in the AP table or **Reboot now**
in the edit dialog. **Test connection** logs in and reports identity/RouterOS version
before you reboot.

This only works when the AP itself runs MikroTik RouterOS. The panel detects known
consumer brands (TP-Link/Deco/Archer, Mercusys/Halo, Ubiquiti/UniFi, Huawei, ZTE, …)
and disables the power button with the reason in its tooltip, so a wrong click no
longer waits for a 30-second timeout. TP-Link/Deco/Mercusys/Halo APs have their own
vendor APIs and must be power-cycled another way (smart plug, PoE switch port, or
vendor controller). The parent router cannot cut power because the CCR1009 and
RB450G have no PoE-out ports; disabling a shared bridge/port would drop every AP
behind it.

Reboot requests are written to the event log as `ap-reboot`, and the last reboot time is
kept on the AP row (`last_reboot`). The management password stays in the local SQLite
database (gitignored) and is never returned by the API — the browser only sees whether a
password is saved.

- The captive portal page itself is not included — `GET /api/portal/offer?mac=` already
  returns the decision, so the portal front-end (or your existing RADIUS login page) can
  consume it.
- RADIUS server / accounting listener is not implemented yet; the router-side RADIUS
  fields are stored and ready for it.
