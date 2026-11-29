# FreeRADIUS + MikroTik Hotspot বিলিং — ডেভেলপার হ্যান্ডওভার গাইড

> এই ডকুমেন্টটা সেটআপ থেকে এন্ড-টু-এন্ড পর্যন্ত পুরো ফ্লো (billing app → FreeRADIUS → MySQL → MikroTik → AP → login page → enforcement) স্টেপ-বাই-স্টেপ বর্ণনা করে। যে ডেভেলপার প্রজেক্টটা হাতে পাবে, ঠিক এই গাইড ধরে হুবহু একই সিস্টেম দাঁড় করাতে পারবে।

---

## সূচিপত্র

1. [সিস্টেম কী কী দিয়ে তৈরি](#1-সিস্টেম-কী-কী-দিয়ে-তৈরি)
2. [RADIUS আসলে কীভাবে কাজ করে](#2-radius-আসলে-কীভাবে-কাজ-করে)
3. [মূল ফাইল ও কনফিগ কোথায় থাকে](#3-মূল-ফাইল-ও-কনফিগ-কোথায়-থাকে)
4. [ধাপ ১ — Database ও Migration](#ধাপ-১--database-ও-migration)
5. [ধাপ ২ — Billing App এর .env সেটআপ](#ধাপ-২--billing-app-এর-env-সেটআপ)
6. [ধাপ ৩ — MySQL-এ radius ইউজার (grants)](#ধাপ-৩--mysql-এ-radius-ইউজার-grants)
7. [ধাপ ৪ — FreeRADIUS ইনস্টল ও কনফিগার](#ধাপ-৪--freeradius-ইনস্টল-ও-কনফিগার)
8. [ধাপ ৫ — নেটওয়ার্ক (same host / WSL / remote)](#ধাপ-৫--নেটওয়ার্ক-same-host--wsl--remote)
9. [ধাপ ৬ — Billing App-এ RADIUS Router যোগ করা](#ধাপ-৬--billing-app-এ-radius-router-যোগ-করা)
10. [ধাপ ৭ — MikroTik কনফিগারেশন](#ধাপ-৭--mikrotik-কনফিগারেশন)
11. [ধাপ ৮ — AP (Access Point) কনফিগারেশন](#ধাপ-৮--ap-access-point-কনফিগারেশন)
12. [ধাপ ৯ — Subscriber তৈরি ও Credential Issue](#ধাপ-৯--subscriber-তৈরি-ও-credential-issue)
13. [ধাপ ১০ — Login Page (Captive Portal)](#ধাপ-১০--login-page-captive-portal)
14. [ধাপ ১১ — Automation ও Enforcement](#ধাপ-১১--automation-ও-enforcement)
15. [ধাপ ১২ — Verification (ঠিক আছে কিনা যাচাই)](#ধাপ-১২--verification-ঠিক-আছে-কিনা-যাচাই)
16. [Troubleshooting](#troubleshooting)
17. [Handover Checklist](#handover-checklist)
18. [এই ডিপ্লয়ের বাস্তব উদাহরণ (রেফারেন্স)](#এই-ডিপ্লয়ের-বাস্তব-উদাহরণ-রেফারেন্স)

---

## 1. সিস্টেম কী কী দিয়ে তৈরি

```
  ┌────────────────────────┐        RADIUS (UDP 1812/1813)        ┌──────────────────────┐
  │  MikroTik Router (NAS) │ ───────────────────────────────────► │  FreeRADIUS daemon   │
  │  /ip hotspot + /radius │ ◄─────────────────────────────────── │  (Ubuntu / WSL2)     │
  └───────────┬────────────┘        Access-Accept / Reject        └───────────┬──────────┘
              │                                                                │ SQL
              │ hotspot: DHCP/pool/proxy-arp                                   │ (read radcheck,
              │                                                                │  write radacct)
      ┌───────▼────────┐                                            ┌──────────▼──────────┐
      │  AP (bridge)   │   Wi-Fi client ── captive portal ──►        │  MySQL Database     │
      │  (Wavlink etc) │   redirect to app /user-login              │  fullisp_platform   │
      └────────────────┘                                            └──────────▲──────────┘
                                                                               │ SQL (same DB)
                                                                    ┌──────────┴──────────┐
                                                                    │  Billing App        │
                                                                    │  (Laravel)          │
                                                                    │  - issues password  │
                                                                    │  - writes radcheck  │
                                                                    │  - kick/disable      │
                                                                    └─────────────────────┘
```

**কম্পোনেন্ট ও পোর্ট:**

| কম্পোনেন্ট | কাজ | ঠিকানা / পোর্ট |
|---|---|---|
| Billing App (Laravel) | ইউজার, প্যাকেজ, বিল, credential issue, রিপোর্ট | `APP_URL` (যেমন `https://fullisp.srijonit.com`) |
| MySQL / MariaDB | অ্যাপের DB + FreeRADIUS SQL tables একই DB-তে | `3306` |
| FreeRADIUS daemon | রাউটারের auth/acct request প্রসেস করে | auth `UDP 1812`, acct `UDP 1813` |
| MikroTik Router (NAS) | হটস্পট সার্ভ, রাউটার নিজেই RADIUS client | management API `22/8291/8728/কাস্টম`, RADIUS client → 1812/1813 |
| AP | ওয়াইফাই ব্রডকাস্ট, শুধু bridge | AP management IP (যেমন `192.168.10.1`) |
| Client device | মোবাইল/ল্যাপটপ, captive portal লগইন | hotspot pool থেকে IP |

**গুরুত্বপূর্ণ ধারণা:** অ্যাপ আর FreeRADIUS **একই MySQL ডেটাবেস** শেয়ার করে।
- অ্যাপ **লেখে** → `radcheck`, `radusergroup`, `radgroupreply` (কে লগইন করতে পারবে, কী স্পিড)
- FreeRADIUS **পড়ে** ওই same tables, আর **লিখে** `radacct`, `radpostauth` (সেশন ও লগ)

তাই ইউজারের পাসওয়ার্ড/স্ট্যাটাস বদলালে অ্যাপ সরাসরি `radcheck` আপডেট করে দেয় — রাউটারে আলাদা করে কিছু লিখতে হয় না।

---

## 2. RADIUS আসলে কীভাবে কাজ করে

### 2.1 Hotspot Login Flow (ধাপে ধাপে)

1. Client Wi-Fi-তে যুক্ত হয়ে কোনো সাইট খোলে → MikroTik hotspot তাকে captive portal-এ পাঠায়।
2. রাউটার captive portal থেকে লগইন ডেটা পায় → নিজে থেকে FreeRADIUS-এ **Access-Request** পাঠায় (UDP 1812), সাথে username + (PAP/CHAP) password + NAS-IP + NAS-Port ইত্যাদি।
   - রাউটারের `/radius` এন্ট্রিতে যে `address` আর `secret` দেওয়া, সেটাই এখানে ব্যবহার হয়।
   - FreeRADIUS-এর `clients.conf`-এ এই রাউটারের IP সেইম `secret` দিয়ে থাকতে **হুবহু** মিলতে হবে, নাহলে প্যাকেট DROP।
3. FreeRADIUS `rlm_sql` মডিউল অ্যাপের DB-তে কোয়েরি চালায়:
   - `radcheck` → username-এর password / Auth-Type আছে কি?
   - `radusergroup` → ইউজার কোন group-এ (যেমন `sub-4`)।
   - `radgroupcheck` / `radgroupreply` → ওই group-এর reply attributes (speed limit, total limit)।
4. ইউজার/পাস মিললে **Access-Accept** (সাথে rate-limit ইত্যাদি reply), নাহলে **Access-Reject**।
5. রাউটার ঐ reply মেনে client-কে NAT/ইন্টারনেট দেয়। লগইন সফল/বিফল `radpostauth`-এ লগ হয়।
6. `login-by=cookie` থাকলে রাউটার cookie রাখে, তাই আবার captive portal বারবার আসে না।

**অ্যাপের credential কোথায় লেখা হয় (কোড):**
`ClientCredentialService::issue($client, $plainPassword)` →
`RadiusSyncService::grant($subscription, $plainPassword)` →
- `radcheck`: attribute `Crypt-Password`, value = SHA-512 crypt (`$6$rounds=10000$salt$hash`)
- `radusergroup`: group = `<group_prefix>-<package_id>` (ডিফল্ট prefix `sub`)
- `radgroupreply`: `Mikrotik-Rate-Limit`, `Mikrotik-Total-Limit`

> `Crypt-Password` কেন? কারণ FreeRADIUS-এর `pap` মডিউল ক্লায়েন্ট থেকে আসা plaintext পাসওয়ার্ড হ্যাশ করে এই ভ্যালুর সাথে মেলায়, তাই DB-তে plaintext রাখতে হয় না। `SHA512-Password` নামে FreeRADIUS-এ কোনো attribute নেই — লিখলে sql মডিউল পুরো check-list ফেলে দেয় আর সব লগইন fail করে।

### 2.2 পুরো চক্র (সংক্ষেপে)

```
   Login Request          Access-Request             SQL Query            Access-Accept
  (client)  ─────────►   (MikroTik ──► FreeRADIUS) ──► (radcheck /     ──► (reply attrs
                                                  radusergroup /        rate-limit)
                                                  radgroupreply)
```

**Login/Auth (=Access-Request → Accept/Reject)**
- যা লাগবে: রাউটারের `/radius` ENTRY + FreeRADIUS-এর `clients.conf`-এ NAS client।
- কী চেক হয়: `radcheck`-এ username + password attribute। থাকলে Accept, না থাকলে Reject।

**Accounting (=Accounting-Request → radacct)**
- রাউটার লগইন শুরু/মাঝে/শেষে (Start / Interim-Update / Stop) প্যাকেট পাঠায়।
- FreeRADIUS `radacct` টেবিলে সেশন লিখ/আপডেট করে (কত ডেটা, কত সময়)।
- interim interval = রাউটার কতক্ষণ পরপর Interim-Update পাঠাবে।
- আজকের মোট ডেটা/সেশন ট্র্যাকিং এই টেবিলের উপরে দাঁড়ানো।

**Disconnect / Kick (সেশন কাটা)**
- MikroTik CoA (RFC 5176, port 3799) **support করে না**। তাই RADIUS দিয়ে জোর করে সেশন কাটা যায় না।
- সেশন/কুকি কাটার একমাত্র উপায়: **MikroTik API** দিয়ে connect করে
  - `/ip/hotspot/active` থেকে সেশন remove, cookie/host remove। এই কাজ করে `ClientDisconnectService`।

**অ্যাপের ভিতরের ফ্লো:**
```
ClientController::disable/inactive/expire  ─┐
HotspotService::checkExpiredUsers() // প্রতি মিনিটে ─┤──► ClientDisconnectService::disconnect()
ResellerClientController::disable                ┘         │
                                                           ├─ RadiusSyncService::block()  → radcheck-এ Auth-Type := Reject
                                                           │     (password মুছেনা, তাই unblock সহজ)
                                                           └─ MikroTikService::connect()
                                                                 clearHotspotUserState() / removeHotspotActiveByMac() ...
```

---

## 3. মূল ফাইল ও কনফিগ কোথায় থাকে

| জিনিস | পাথ (এই ডিপ্লয়ে) |
|---|---|
| RADIUS কনফিগ (env fallback) | `config/radius.php` |
| RADIUS কনফিগ রিডার (DB override সহ) | `app/Services/RadiusConfig.php` |
| RADIUS client (প্যাকেট তৈরি) | `app/Services/RadiusService.php` |
| RADIUS sync (radcheck লেখা) | `app/Services/RadiusSyncService.php` |
| Subscriber credential issue | `app/Services/ClientCredentialService.php` |
| Forced disconnect / kick | `app/Services/ClientDisconnectService.php` |
| MikroTik API | `app/Services/MikroTikService.php` |
| Expire watchdog | `app/Services/HotspotService.php` |
| Scheduler | `routes/console.php` |
| RADIUS test | `php artisan radius:test <user>` |
| RADIUS diagnostics | `php artisan radius:doctor` |
| RADIUS sync | `php artisan radius:sync` |
| FreeRADIUS deploy ফাইল | `deploy/freeradius/` |
| RADIUS tables migration | `database/migrations/2026_09_27_000002_create_freeradius_tables.php` |
| Upstream schema align | `database/migrations/2026_10_01_000001_align_freeradius_tables_with_upstream_schema.php` |

**FreeRADIUS-এর দিকের ফাইল (লিনাক্সে):**
- `/etc/freeradius/3.0/clients.conf` ← `deploy/freeradius/clients.conf` কপি
- `/etc/freeradius/3.0/mods-available/sql` ← `deploy/freeradius/mods-available/sql` কপি
- `mods-config/sql/main/mysql/queries.conf` ← stock, বদলাতে হয় না

---

## ধাপ ১ — Database ও Migration

1. অ্যাপের DB `fullisp_platform` MySQL-এ create করা:
   ```
   CREATE DATABASE fullisp_platform CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
2. `.env`-এ DB দেওয়া (পরের ধাপে)।
3. Migration চালাই — এতে FreeRADIUS টেবিলগুলো তৈরি হয়:
   ```
   php artisan migrate
   ```
4. rad টেবিল তৈরি হয়েছে কিনা দেখো:
   ```
   SHOW TABLES LIKE 'rad%';
   -- radacct radcheck radgroupcheck radgroupreply
   -- radpostauth radreply radrequest radusergroup
   ```

**টেবিল ম্যাপিং (কে কী করে):**

| টেবিল | কে লেখে | মানে |
|---|---|---|
| `radcheck` | অ্যাপ | ইউজারের password + `Auth-Type := Reject` (block) |
| `radusergroup` | অ্যাপ | ইউজার → group mapping |
| `radgroupcheck` | অ্যাপ | group-ভিত্তিক check (rate limit টা reply, check না) |
| `radgroupreply` | অ্যাপ | group-ভিত্তিক reply: `Mikrotik-Rate-Limit`, `Mikrotik-Total-Limit` |
| `radacct` | FreeRADIUS | প্রতি সেশনের Start/Interim/Stop (ডেটা, সময়) |
| `radpostauth` | FreeRADIUS | auth success/fail লগ |
| `radreply` | অ্যাপ | per-user reply (সাধারণত ফাঁকা) |
| `radrequest` | FreeRADIUS | কাঁচা request লগ (ডিবাগ) |
| `nas` | (ফাঁকা) | FreeRADIUS NAS table — এই ডিপ্লয়ে ব্যবহার হয়নি, `clients.conf` দিয়ে NAS define করা |

---

## ধাপ ২ — Billing App এর .env সেটআপ

`config/radius.php` যা পড়ে তার env (.env-এ যোগ করো):

```env
# RADIUS (FreeRADIUS + SQL backend)
RADIUS_ENABLED=true
RADIUS_SERVER=172.31.60.56        # FreeRADIUS যে হোস্টে, অ্যাপ থেকে reachable
RADIUS_AUTH_PORT=1812
RADIUS_ACCT_PORT=1813
RADIUS_SECRET=<একটা-শক্ত-৩২-বিট-সিক্রেট>   # clients.conf-এ একই হতে হবে
RADIUS_TIMEOUT=5
RADIUS_GROUP_PREFIX=sub
RADIUS_PASSWORD_ATTRIBUTE=Crypt-Password
RADIUS_PASSWORD_ROUNDS=10000
```

- `RADIUS_SECRET` placeholder (`change-me-radius-secret`, `secret`, `changeme`) হলে অ্যাপ কিছুই পাঠাবে না (`RadiusService::isConfigured()` false)।
- **Super Admin Settings** (`radius_host`, `radius_secret`/`radius_shared_secret`) থাকলে সেটা `.env`-কে override করে (দেখো `RadiusConfig`). একটাই সোর্স রেখো।
- password attribute সবসময় `Crypt-Password`; `Cleartext-Password` চাইলে plaintext DB-তে বসবে (সুপারিশ করি না)।

**.env-এ app URL ঠিক রাখো** — login page redirect এটার উপর নির্ভর করে:
```env
APP_URL=https://fullisp.srijonit.com
```

**PHP `sockets` extension চালু থাকতে হবে** (`php.ini`-এ `extension=sockets`)। নাহলে RADIUS প্যাকেট পাঠানোই যাবে না।

---

## ধাপ ৩ — MySQL-এ radius ইউজার (grants)

FreeRADIUS কে অ্যাপের DB পড়তে/লিখতে একটা আলাদা MySQL অ্যাকাউন্ট দাও (SELECT-only যায় password/group, write যায় accounting):

```
mysql -u root -p < deploy/freeradius/database-grants.sql
```

`deploy/freeradius/database-grants.sql` যা করে:
- `radius`@`localhost`, `127.0.0.1`, `172.31.%` (WSL gateway address) user বানায় — পাসওয়ার্ড বদলে নাও।
- `radcheck`, `radgroupcheck`, `radgroupreply`, `radusergroup`, `nas` → **SELECT**
- `radacct` → SELECT/INSERT/**UPDATE**/DELETE
- `radpostauth`, `radreply`, `radrequest` → SELECT/INSERT

> **UPDATE না দিলে**: Start দিয়ে row insert হবে, কিন্তু Interim/Stop আপডেট করতে গিয়ে `ERROR 1142 UPDATE denied` হয় → সেশন কখনো close হয় না, ডেটা/টাইম কাউন্টার হারায়। এজন্যই `radacct`-এ UPDATE বাধ্যতামূলক।

---

## ধাপ ৪ — FreeRADIUS ইনস্টল ও কনফিগার

> উদাহরণ Ubuntu 22.04 (WSL2 বা VM)। FreeRADIUS 3.0/3.2।

### ৪.১ ইনস্টল
```bash
sudo apt update
sudo apt install -y freeradius freeradius-mysql freeradius-utils
```

### ৪.২ sql মডিউল
`deploy/freeradius/mods-available/sql` ফাইলটা কপি করে এডিট করো:

```bash
sudo cp deploy/freeradius/mods-available/sql /etc/freeradius/3.0/mods-available/sql
sudo nano /etc/freeradius/3.0/mods-available/sql
```
যেগুলো অবশ্যই ঠিক করতে হবে:
- `dialect = "mysql"` এবং `driver = "rlm_sql_mysql"` (stock Debian-এ sqlite/null থাকে — ভুল হলে কোয়েরি শুধু লগ হয়)
- `server = "172.31.48.1"` (Windows host-এ MySQL হলে gateway IP; WSL-এ `localhost` কাজ করবে না)
- `login = "radius"`, `password = "<database-grants.sql-এর পাসওয়ার্ড>"`
- `radius_db = "fullisp_platform"` (**এই কী-টা `radius_db`; ভুল নাম দিলে sql মডিউল চুপচাপ default ডাকে**)

মডিউল enable + সিনট্যাক্স চেক:
```bash
sudo ln -s /etc/freeradius/3.0/mods-available/sql /etc/freeradius/3.0/mods-enabled/sql
sudo freeradius -CX          # config test; ভুল থাকলে এখানে ধরা পড়বে
```

### ৪.৩ clients.conf (কোন কোন ডিভাইস RADIUS বলতে পারবে)
`deploy/freeradius/clients.conf` কপি করে **প্রতিটি** NAS/অ্যাপ-হোস্টের জন্য একটা `client` block বানাও:

```bash
sudo cp deploy/freeradius/clients.conf /etc/freeradius/3.0/clients.conf
sudo nano /etc/freeradius/3.0/clients.conf
```

- অ্যাপ যে হোস্টে চলে সেটার জন্য একটা block (loopback বা WSL gateway)।
- **প্রতিটি MikroTik/AP** এর জন্য একটা block — `ipaddr` = FreeRADIUS যে-IP দেখে (NAT-এর পিছনে হলে পাবলিক/আপস্ট্রিম IP), `secret` = রাউটারের `/radius`-এ দেওয়া secret।
- `require_message_authenticator`: hotspot Access-Request-এ MikroTik Message-Authenticator পাঠায় না, তাই **off** (on করলে সব লগইন drop)।

`chown`/`chmod`:
```bash
sudo chown freerad:freerad /etc/freeradius/3.0/clients.conf
sudo chmod 640 /etc/freeradius/3.0/clients.conf
```

### ৪.৪ চালু ও টেস্ট
```bash
sudo systemctl restart freeradius
sudo systemctl status freeradius

# লাইভ ডিবাগ (খুব কাজে দেয়; শেষে Ctrl+C):
sudo freeradius -X
# অন্য টার্মিনালে:
radtest <user> <pass> 127.0.0.1 0 <secret>
```

---

## ধাপ ৫ — নেটওয়ার্ক (same host / WSL / remote)

তিনটা সাধারণ ধরন:

- **A) সব একই হোস্টে** (অ্যাপ + MySQL + FreeRADIUS এক মেশিনে): সহজ, `RADIUS_SERVER=127.0.0.1`, `clients.conf`-এ `localhost_ipv4`।
- **B) FreeRADIUS আলাদা VM/সার্ভারে**: `RADIUS_SERVER=<সার্ভার-IP>`; ওই সার্ভারে firewall UDP 1812/1813 খুলো; `clients.conf`-এ অ্যাপ + রাউটারের IP block দাও।
- **C) Windows-এ অ্যাপ, WSL2-তে FreeRADIUS** (এই ডিপ্লের ক্ষেত্রে): WSL2 আলাদা নেটওয়ার্ক namespace, তাই Windows থেকে `127.0.0.1` কাজ করবে না।
  - Windows থেকে WSL-এর IP (যেমন `172.31.60.56`) এ address করা হয়, **অথবা** Windows-এ একটা রিলে চালানো হয়:
    ```
    C:\Users\HJ\radius-relay.ps1   # 0.0.0.0:1812/1813 → WSL-এর 172.31.60.56 এ forward
    ```
  - Windows Firewall-এ inbound UDP 1812/1813 allow (netmask সহ):
    ```powershell
    New-NetFirewallRule -DisplayName 'RADIUS WSL (UDP 1812/1813)' `
      -Direction Inbound -Protocol UDP -LocalPort 1812,1813 `
      -RemoteAddress 172.31.48.0/20 -Action Allow
    ```
  - `wsl --shutdown` করার পর WSL IP বদলাতে পারে — `RADIUS_SERVER`, `clients.conf`, firewall আবার মিলিয়ে নাও।

**Router-এর RADIUS server address কোনটা দেবে?** রাউটার থেকে যেটা reachable:
- FreeRADIUS আলাদা পাবলিক সার্ভারে → সেটার পাবলিক IP।
- আমাদের ক্ষেত্রে (WSL private) → রাউটার সেটা সোজা পৌঁছাতে পারবে না, তাই রাউটারের `/radius`-এ দাও সেই host/relay IP যা রাউটার থেকে reachable (NAT/firewall মিলিয়ে)।

---

## ধাপ ৬ — Billing App-এ RADIUS Router যোগ করা

Admin panel → **Routers → Add Router**; **Auth Mode = RADIUS** সিলেক্ট। Form-এ যা যা আসে (নিচে ম্যাপিং):

| Form ফিল্ড | DB column | বাধ্যতামূলক? | মানে |
|---|---|---|---|
| Router Name | `name` | হ্যাঁ | FreeRADIUS-এ এই router NAS হিসাবে চেনে (clients.conf-এর `client <name>`) |
| Router Public IP | `ip_address` | হ্যাঁ | FreeRADIUS-এ যেভাবে দেখা যায় সেই ঠিকানা (NAT-এর পিছনে হলে পাবলিক IP) |
| Shared Secret | `radius_secret` | হ্যাঁ | MikroTik-এর `/radius` + clients.conf দুইজায়গায় **হুবহু** এক |
| Authentication Port | `radius_port` | হ্যাঁ | ডিফল্ট UDP 1812 |
| Accounting Port | `accounting_port` | হ্যাঁ | ডিফল্ট UDP 1813 |
| CoA / Disconnect Port | `coa_port` | না | 3799; MikroTik CoA শোনে না, তাই শুধু রেকর্ড |
| RADIUS Server Host / IP | `radius_server` | না | রাউটার কোন FreeRADIUS-এ পাঠাবে (রাউটারে `/radius` দেওয়ার সময় ব্যবহার) |
| Interim Accounting Interval | `interim_interval` | না | RouterOS ফরম্যাট `HH:MM:SS` (যেমন `00:05:00`) |

**লক্ষণীয় (RADIUS mode-এ):**
- RADIUS mode-এ auth-এর জন্য MikroTik API login লাগে না — শুধু `/radius` + hotspot।
- **কিন্তু session kick / disable / cookie clear করতে হলে API login (username/password/api_port) লাগবে**। তাই RADIUS mode-এও রাউটার যোগ করার সময় API login দিন (আমাদের `shry5th`-এ `admin/123`, api-port `55097`)। না দিলে expire/disable RADIUS-এ ব্লক হবে ঠিকই, কিন্তু চলতি সেশন সাথে সাথে কাটবে না।
- `RADIUS mode` আর `API mode` দুটো আলাদা আইটেম-সেট; top-bar-এর mode switch (session `app_mode`) অনুযায়ী list ফিল্টার হয়।

**Login page-এ দেখানো সেটিংস (উপরে সেট না করলে):** `RADIUS_SERVER`/`SECRET` `.env` থেকে আসবে।

যোগ করলে রাউটার `status=online` সেট হয়। RADIUS mode-এ "Check connection" একটা port-reachability probe চালায় (`api_port` বা 8728/8291/443/80/22)।

---

## ধাপ ৭ — MikroTik কনফিগারেশন

> RouterOS। ইন্টারফেস/পুলের নাম তোমার নেটওয়ার্ক অনুযায়ী বদলাও। উদাহরণে hotspot ইন্টারফেস `ether3`, সার্ভার নাম `server2`, পুল `10.20.20.0/24`।

### ৭.১ RADIUS client যোগ
```routeros
/radius
add service=hotspot \
    address=<FreeRADIUS-যে-IP-রাউটার-থেকে-reachable> \
    secret=<shared-secret> \
    authentication-port=1812 accounting-port=1813
/radius print
```
- `address`: রাউটার যেটাতে সোজা পৌঁছাতে পারে (FreeRADIUS host/relay)। `secret` অ্যাপের `radius_secret` + `clients.conf`-এর সাথে হুবহু।
- চাইলে `/radius incoming set accept=yes` (CoA) — MikroTik-এ সাধারণত দরকার নেই।

### ৭.২ Hotspot IP address + pool
```routeros
/ip address add address=10.20.20.1/24 interface=ether3
/ip pool   add name=e3-pool ranges=10.20.20.10-10.20.20.254
```

### ৭.৩ Hotspot profile (RADIUS ব্যবহার করে)
```routeros
/ip hotspot profile
add name=hsprof2 hotspot-address=10.20.20.1 dns-name=login.wifi \
    login-by=cookie,http-pap use-radius=yes
```
- `use-radius=yes` — auth/acct RADIUS-এ যাবে।
- `login-by=http-pap` — RADIUS PAP-এর সাথে মেলে (`pap` মডিউল `Crypt-Password` মেলায়)।
- `cookie` — একবার লগইনের পর cookie রাখে (বারবার portal আসে না)।

### ৭.৪ Hotspot server
```routeros
/ip hotspot
add name=server2 interface=ether3 address-pool=e3-pool profile=hsprof2
```

### ৭.৫ Walled-garden (portal/page-এর অনুমতি)
ক্লায়েন্ট যখন portal-এ, তখন বিলিং অ্যাপের ডোমেন/payment gateway reachable রাখতে হবে:
```routeros
/ip hotspot walled-garden
add dst-host=fullisp.srijonit.com action=allow
# প্রয়োজনে আপনার payment/SMS gateway ডোমেনও
```

### ৭.৬ DNS
```routeros
/ip dns set allow-remote-requests=yes servers=8.8.8.8,1.1.1.1
```
(অথবা ISP DNS। `dns-name=login.wifi` এর জন্য hotspot নিজেই DNS হ্যান্ডেল করে।)

### ৭.৭ Proxy-ARP (জরুরি — AP আলাদা subnet-এ হলে)
AP আর রাউটারের নেটওয়ার্ক আলাদা হলে hotspot ইন্টারফেসে proxy-arp:
```routeros
/ip settings set arp=proxy-arp     # অথবা নির্দিষ্ট ইন্টারফেসে
/interface ethernet set ether3 arp=proxy-arp
```
Wavlink AP-টা `192.168.10.0/24` ছড়ালে রাউটার `10.20.20.0/24`-কে proxy-arp দিয়ে পৌঁছাতে দেয়।

### ৭.৮ সারসংক্ষেপ
```
/radius  → auth/acct কোথায় যাবে
/ip hotspot profile (use-radius=yes, login-by=cookie,http-pap)
/ip hotspot (server2 on ether3, pool e3-pool)
/ip hotspot walled-garden → বিলিং আপ/পেমেন্ট
```

---

## ধাপ ৮ — AP (Access Point) কনফিগারেশন

AP = শুধু ওয়াইফাই ব্রডকাস্ট, না DHCP, না routing। ক্লায়েন্টকে যেন MikroTik hotspot-ই সব দেয়।

1. AP-তে লগইন (ওয়েব UI, যেমন `192.168.10.1`, ডিফল্ট admin/admin — বদলে নাও)।
2. **AP-এর নিজের LAN IP** সেট করো (management-এর জন্য): যেমন `192.168.10.1/24`।
3. **AP-এর DHCP server বন্ধ** করো (ক্লায়েন্ট IP পাবে MikroTik hotspot pool থেকে)।
4. AP-কে **bridge/AP mode** (রাউটার নয়) রেখে ওয়াইফাই SSID + পাসওয়ার্ড দাও।
5. **AP-এর LAN পোর্ট (যেমন LAN2) → MikroTik-এর hotspot ইন্টারফেস `ether3`** এ কেবল দাও।
6. MikroTik-এ hotspot ইন্টারফেসে **proxy-arp** অন রাখো (ধাপ ৭.৭) যাতে `192.168.10.0/24` আর hotspot pool একসাথে কাজ করে।
7. টেস্ট: মোবাইল AP-তে যুক্ত করে browse করলে captive portal আসবে, login দিলে নেট।

> একাধিক AP লাগলে: প্রতিটা AP ব্রিজে, সব MikroTik hotspot ইন্টারফেসে (একই broadcast domain) ল্যানে যুক্ত করো; অথবা আলাদা hotspot server/bridge বানাও।

---

## ধাপ ৯ — Subscriber তৈরি ও Credential Issue

### ৯.১ Admin UI দিয়ে
Admin → Clients → Add:
- username, password, full_name, phone, MAC, **router = RADIUS router**, **package**, **expire_at**।
- Package-এ rate limit / data cap / duration থাকলে সেটাই `radgroupreply`-এ বসবে।

কোডপথ: `ClientController::store()` → password auto-bcrypt (Client model), `ClientCredentialService::issue()` → `RadiusSyncService::grant()` → radcheck/radusergroup/radgroupreply।

### ৯.২ Radio/তারিখ বাল্ক (আমাদের ক্ষেত্রে)
প্রতিটি ক্লায়েন্টের জন্য:
- `clients` row (username, password hash, package_id, router_id, expire_at)
- `subscriptions` row (username, service_type=hotspot, package_id, router_id, status=active, is_active=1, expires_at)
- RADIUS row: `ClientCredentialService::issue($client, 'plainpassword')`

প্লেইন পাসওয়ার্ড হাতে থাকলে:
```php
$client->update(['password' => $plain]);           // bcrypt
$sub = $client->subscriptions()->first();
app(\App\Services\RadiusSyncService::class)->grant($sub, $plain);
```

### ৯.৩ কমান্ড দিয়ে sync
```bash
php artisan radius:sync                 # সব অ্যাকটিভ subscription reconcile
php artisan radius:sync --client=9      # একজন
php artisan radius:sync --revoke-only   # সব বন্ধ
php artisan radius:sync --dry-run       # কী বদলাবে দেখাবে, লিখবে না
```
> মনে রাখো: bulk sync bulkpassword লিখতে পারে না (DB-তে bcrypt hash)। তাই bulk সিনকের অনেক ইউজার "needs password" হয়ে যায় — credential issue আলাদা করে করতে হয়।

### ৯.৪ যাচাই
```bash
php artisan radius:test t1 --password=12345678
# Access-Accept হলে ঠিক; Reject হলে ধাপ ১২-এর verify.sql দেখো
```

---

## ধাপ ১০ — Login Page (Captive Portal)

দুটো স্তর আছে:

**A) MikroTik-এর captive portal** ক্লায়েন্টে প্রথম যা দেখায় — সেটা রাউটারের `login.html`। লগইনব্যাকগ্রাউন্ড দিতে:
Admin → **Settings → Login Page** (title/logo/color/carousel ইত্যাদি) সেট করে **Download files (zip)** ক্লিক করো।

`SettingController::downloadHotspotFiles()` যা বানায়:
- `login.html` (ভিউ `client.dynamic-login` থেকে render করা) — এই ফাইলটা সরাসরি অ্যাপের `APP_URL/user-login`-এ redirect করে।
- সাথে `public/hotspot-base/...` এর সহায়ক ফাইল (থাকলে)।

তারপর:
1. zip টা খুলে ফাইলগুলো MikroTik-এ (Files → `hotspot/` ডিরেক্টরি) আপলোড করো।
- রাউটার `/ip hotspot profile`-এর `html-directory` / server যেই dir ব্যবহার করে, ঠিক সেখানে।

**B) অ্যাপের লগইন পেজ** — `APP_URL/user-login` (রুট থাকে `client.login` view, `UserLoginController`):
- ইউজার username/password বা ফোন+PIN দিয়ে লগইন করে; অ্যাপে DB যাচাই হয়
- ফ্লো: `UserLoginController` → `HotspotService::handlePhonePinLogin()`/`handleLogin()` → `processHotspotLogin()` (MikroTik-এ user বসায়) বা RADIUS `use-radius` হলে সরাসরি daemon auth।
- Voucher login: `/voucher`, Phone+PIN: `/hotspot` phone-login route।
- `confirm`/`OTP` forgot-password ফ্লো আছে (SMS provider লাগে)।

**নেটওয়ার্কে login page দেখতে:** walled-garden-এ `fullisp.srijonit.com` allow রাখো; নাহলে portal-এ থাকা অবস্থায় ডোমেইন খুলবে না।

---

## ধাপ ১১ — Automation ও Enforcement

### ১১.১ Scheduler
`routes/console.php`:
```php
Schedule::call(fn () => app(HotspotService::class)->checkExpiredUsers())->everyMinute();
Schedule::command('radius:sync')->everyFiveMinutes()->withoutOverlapping(10);
```
Windows-এ cron নেই; এই ডিপ্লয়ে **Task Scheduler** দিয়ে প্রতি মিনিটে `php artisan schedule:run` চালানোর একটা টাস্ক ছিল (`LaravelScheduler` → `C:\Users\HJ\laravel-scheduler.ps1`)। লিনাক্সে হলে cron:
```
* * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1
```

> `withoutOverlapping(10)` — আগের run না শেষ হলে নতুন run আটকায় (stuck lock এড়াতে)।

### ১১.২ Enforcement — disable/expire/kick

`ClientDisconnectService` কেন্দ্রীয়ভাবে সব সামলায় (`file`: `app/Services/ClientDisconnectService.php`)। এটা:

1. **কতগুলো username block করতে হবে** বের করে: client-row username + subscription username + HotspotActive username (client-এ `123`, subscription-এ `hotspot1` — দুটো আলাদা হতে পারে)।
2. RADIUS-এ ব্লক করে: প্রতিটা username-এ `radcheck` এ `Auth-Type := Reject` বসায় (পাসওয়ার্ড মোছে না, তাই re-enable সহজ)।
3. যেসব router-এ সেশন থাকতে পারে (client.router_id + subscription.router_id + HotspotActive.router_id) — সেগুলোতে API দিয়ে connect করে সেশন/cookie/host/ip-binding clear করে।
4. যে router-এ API login নেই (username NULL) সেটা বাদ দেয় (`dialable()`) — আগে এখানে `TypeError` হয়ে disable চুপচাপ fail করত।

কোন কাজে কী:
| Action | RADIUS block? | live session/cookie kick? |
|---|---|---|
| disable / inactive / expire | হ্যাঁ | হ্যাঁ |
| kick / MAC "fresh reset" | না | হ্যাঁ |
| delete | revoke (radcheck+radusergroup মোছে) | হ্যাঁ |

`HotspotService::checkExpiredUsers()` প্রতি মিনিটে চলে:
- `clients.status='active'` এবং (`expire_at < now()`) → expired ধরে block+kick।
- **এছাড়াও** যাদের নিজের `expire_at` নেই কিন্তু অ্যাকটিভ subscription-এর `expires_at` পার হয়ে গেছে (এবং অন্য কোনো চলতি subscription নেই) — তাদেরও expired ধরে block+kick।

আর `radius:sync` যখন কোনো subscription revoke করে (delete/strip), তখন password-row সরে যায়।

### ১১.৩ RADIUS block কেন sync-এ আবার খুলে যায় না
`grant()` ক্লায়েন্টের bcrypt hash দিয়ে পাসওয়ার্ড রিকভার করতে পারে না → grant fail (কিছুই লেখে না)। আবার `writePassword()` শুধু password-attribute row-গুলো (Cleartext/Crypt/...) রিপ্লেস করে, `Auth-Type` নয় — তাই block টিকে থাকে।

---

## ধাপ ১২ — Verification (ঠিক আছে কিনা যাচাই)

ক্রমে চালাও:

1. **Pre-flight:**
   ```bash
   php artisan radius:doctor
   ```
   sockets, কনফিগ, DB টেবিল, password storage — কোনটা ভাঙা বলবে।

2. **SQL-লেভেল চেক:**
   ```
   mysql -u root -p fullisp_platform < deploy/freeradius/verify.sql
   ```
   - `radcheck`-এ password `$6$` (SHA-512) কিনা, attribute `Crypt-Password` কিনা
   - প্রতিটা ইউজার কোনো group-এ আছে কিনা
   - `radacct`-এ populate হচ্ছে কিনা

3. **End-to-end auth:** `php artisan radius:test <user> --password=<pass>`

4. **FreeRADIUS লাইভ ডিবাগ:** `sudo freeradius -X` চালিয়ে রাউটার থেকে লগইন করাও; radcheck কোয়েরি আর Accept/Reject চোখের সামনে দেখবে।

5. **রাউটার লেভেল:**
   ```routeros
   /radius print
   /ip hotspot active print
   /log print where topics~"radius"
   ```

6. **বিলিং চেক:** disable করলে `radcheck`-এ `Auth-Type := Reject` বসে + সেশন চলে যায়; enable করলে Reject সরে যায় (password অটুট)।

---

## Troubleshooting

| লক্ষণ | সম্ভাব্য কারণ | সমाधান |
|---|---|---|
| সব লগইন Reject | `radcheck` value-তে bcrypt (`$2y$...`) | `Crypt-Password` + `$6$` হতে হবে; credential re-issue |
| | `SHA512-Password` নাম ব্যবহার | `Crypt-Password` করো (attribute নেই) |
| | password attribute ভুল | `RADIUS_PASSWORD_ATTRIBUTE=Crypt-Password` |
| FreeRADIUS-এ প্যাকেটই পৌঁছায় না | secret দুইজায়গায় mismatch | রাউটার `/radius secret` == clients.conf `secret` |
| | NAS IP clients.conf-এ নেই | রাউটারের source IP অনুযায়ী client block |
| `radius:test` timeout | UDP 1812/1813 আটকা / ভিন্ন হোস্ট | firewall, `RADIUS_SERVER`, `clients.conf` IP |
| WSL-এสิ่ง وصل না | WSL2 আলাদা namespace | relay + Windows firewall, বা WSL IP ঠিকানা |
| Auth-এ `no Route` / reply pair error | `radgroupreply` SELECT grant নেই | database-grants.sql পুনরায় চালাও |
| Stop record লিপছে না / সেশন রয়ে গেছে | `radacct`-এ UPDATE grant নেই | grant যোগ |
| Interim update আসছে না | interim interval সেট নেই | hotspot/RADIUS-এ `interim-update` দাও |
| MikroTik Drop করে (BlastRADIUS) | Accounting-এ Message-Authenticator নেই | অ্যাপ নিজেই sign করে (`RadiusService`); কিছু করতে হবে না |
| login page আসে না | walled-garden-এ অ্যাপ ডোমাইন নেই | `/ip hotspot walled-garden add dst-host=...` |
| disable করলে সেশন যায় না | রাউটারে API login নেই | RADIUS router-কে API credential দাও |

**debug কমান্ড একসাথে:**
```bash
php artisan radius:doctor
php artisan radius:test <user> --password=<pass>
php artisan radius:sync --dry-run
sudo freeradius -X
mysql -u root -p fullisp_platform < deploy/freeradius/verify.sql
```

---

## Handover Checklist

- [ ] PHP-তে `sockets` extension enabled
- [ ] `.env`-এ RADIUS_* দেওয়া, `RADIUS_SECRET` শক্ত আর non-placeholder
- [ ] `php artisan migrate` → rad টেবিল আছে
- [ ] `database-grants.sql` চালানো (radacct UPDATE সহ)
- [ ] FreeRADIUS-এ `rlm_sql_mysql` + `radius_db=fullisp_platform` + SQL মডিউল
- [ ] `clients.conf`-এ অ্যাপ-হোস্ট + প্রতিটা রাউটারের client block, secret মিল
- [ ] WSL/remote হলে network + firewall + relay
- [ ] MikroTik: `/radius` + `/ip hotspot` + `use-radius=yes login-by=cookie,http-pap` + walled-garden + proxy-arp
- [ ] AP: bridge, DHCP off, router-এর hotspot ইন্টারফেসে LAN
- [ ] Billing App-এ RADIUS router যোগ (API login সহ, so kick কাজ করবে)
- [ ] Subscriber create → credential issue → `radius:test` Accept
- [ ] Login page সেটিংস + zip আপলোড
- [ ] Scheduler চলছে (প্রতি মিনিট schedule:run)
- [ ] disable/expire/kick লাইভ টেস্ট করা
- [ ] শেষে `radius:doctor` আর `verify.sql` সব green

---

## এই ডিপ্লয়ের বাস্তব উদাহরণ (রেফারেন্স)

| জিনিস | মান |
|---|---|
| App | `https://fullisp.srijonit.com` (Laravel, DB `fullisp_platform`) |
| অ্যাপ হোস্ট | Windows (XAMPP), PHP `C:\xampp\php\php.exe` |
| FreeRADIUS | WSL2 Ubuntu, IP `172.31.60.56`, ports 1812/1813 |
| Shared secret | ৩২-অক্ষরের শক্ত string (`.env` + clients.conf; এখানে গোপন রাখা হলো) |
| MySQL | Windows `127.0.0.1:3306`, DB `fullisp_platform`, radius ইউজার `172.31.%` |
| Relay (ঐচ্ছিক) | `C:\Users\HJ\radius-relay.ps1` → `0.0.0.0:1812/1813` থেকে `172.31.60.56` |
| Scheduler | Windows Task `LaravelScheduler` → `laravel-scheduler.ps1` (প্রতি মিনিট) |
| RADIUS router | `shry5th` (`serverbd.mhmsoftvpn.com`, API port `55097`, RADIUS mode) |
| RADIUS server host | `172.31.60.56` (রাউটার-থেকে reachable সঠিক ঠিকানা ব্যবহার করতে হবে) |
| Hotspot | server `server2`, pool `e3-pool` `10.20.20.10-254`, `login-by=cookie,http-pap`, `use-radius=yes` |
| AP | Wavlink `192.168.10.1`, DHCP off, LAN2 → MikroTik `ether3` |
| Proxy-ARP | মিক্রোটিক hotspot ইন্টারফেসে `192.168.10.0/24` শেখানোর জন্য |
| উদাহরণ ইউজার | `t1`–`t10`, pass `12345678`, package 4, router 6 (shry5th) |

**উদাহরণ: একজন ইউজারের RADIUS রো (ঠিক যেমন দেখা উচিত)**
```
radcheck:      username=t1     attribute=Crypt-Password  op=:=  value=$6$rounds=10000$...$...
radusergroup:  username=t1     groupname=sub-4
radgroupreply: groupname=sub-4  attribute=Mikrotik-Rate-Limit   value=8M/2M
radgroupreply: groupname=sub-4  attribute=Mikrotik-Total-Limit  value=<bytes>
```

**disable করলে `radcheck`-এ যোগ হয়:**
```
username=t1   attribute=Auth-Type   op=:=   value=Reject
```
enable করলে এই রো-টা মুছে যায়, `Crypt-Password` রো অটুট থাকে।

---

### একটা কথা মনে রাখা ভালো
RADIUS mode-এ auth/accounting/expire সব RADIUS-ARC দিয়ে চলে, **কিন্তু live session জোর করে কাটা যায় MikroTik API দিয়েই** (CoA নেই)। তাই `RADIUS router` যোগ করার সময় **API credential দিতেই হবে**, নাহলে disable/expire সরাসরি নেট বন্ধ করবে না।
