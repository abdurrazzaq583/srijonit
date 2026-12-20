# MikroTik 50026 — 4-Way Load Balance Apply Report (`pppoe-out4` / `ether3` সক্রিয়করণ)

- **Target:** `vpn.torongo.app:50026`
- **Device identity:** `CORE-ROUTER`
- **Board / ROS:** RB450Gx4 (arm), RouterOS **7.25.3**
- **Audit/apply date:** 2026-12-20 (real time UTC+6 ~15:36–16:00)
- **Router clock:** `2026-12-13 18:19–18:43` — রাউটারের ঘড়ি প্রায় ৭ দিন পিছিয়ে; log/route-এর সময় রাউটারের ঘড়ি অনুযায়ী।
- **Pre-change backup:** `before-50026-4way-lb-20261220.backup` (83,355 bytes)
- **Request:** `pppoe-out1/2/3` (`sahin@guyagati`, `alamin1`, `naem`) অপরিবর্তিত রেখে `pppoe-out4` (user `edc_pbhs_1000255`, `ether3`) সক্রিয় করে পুরো নেটওয়ার্কের জন্য 4-WAN load balance করা।

---

## 1. ফলাফল সংক্ষেপে

**সম্পন্ন হয়েছে।** `pppoe-out4` সক্রিয় ও connected হয়েছে এবং বর্তমানে **4টি WAN** (`pppoe-out1`, `pppoe-out2`, `pppoe-out3`, `pppoe-out4`) মিলে **4-way PCC load balance** চলছে। পুরো নেটওয়ার্কের সব user subnet এখন LB-তে আছে:

- আগের `LB-USERS`: `10.13.80.0/24`, `10.15.60.0/24`, `172.16.17.0/24`
- নতুন যোগ হয়েছে: `192.168.10.0/24` (office LAN `bridge-lan`), `100.65.111.0/24` (আগে LB-এর বাইরে থাকা ৫টি active session)

সক্রিয় PPPoE user session আগের মতোই **95টি** আছে; কোনো session disconnect বা reboot করা হয়নি। `pppoe-out4` দিয়ে traffic যাচ্ছে ও ফিরে আসছে:

| Interface | Parent | Address | Status | RX bytes (snapshot) | TX bytes (snapshot) |
|---|---|---|---|---|---:|---:|
| `pppoe-out1` | `ether1` | `10.50.3.2/32` | running, enabled | 2,702,055,692,945 (≈2.70 TB) | 333,913,663,528 (≈333.91 GB) |
| `pppoe-out2` | `ether1` | `10.50.3.1/32` | running, enabled | 2,580,585,130,477 (≈2.58 TB) | 295,438,229,207 (≈295.44 GB) |
| `pppoe-out3` | `ether1` | `10.50.3.3/32` | running, enabled | 2,599,434,621,122 (≈2.60 TB) | 279,360,302,452 (≈279.36 GB) |
| `pppoe-out4` | `ether3` | `10.195.16.217/32` (gw `10.195.16.1`) | **running, enabled** | 199,629,581 (≈199.6 MB) | 46,302,395 (≈46.3 MB) |

- `pppoe-out4` link-downs=0; router clock অনুযায়ী last-link-up `2026-12-13 18:19:07`; log-এ `pppoe-out4: authenticated` ও `pppoe-out4: connected` (`2026-12-13 18:19:07`)।
- `ether3`-এর counter এখন **249,841,549 rx / 85,985,234 tx** (আগের snapshot-এ ছিল 43.87 MB / 35.27 MB) — অর্থাৎ WAN4 দিয়ে বাস্তব traffic যাচ্ছে।

---

## 2. ব্যাকআপ

- পরিবর্তনের আগে নেওয়া হয়েছে: `/system/backup/save name=before-50026-4way-lb-20261220`
- File: `before-50026-4way-lb-20261220.backup`, size **83,355 bytes** (router clock `2026-12-13 18:18:58`), `/file`-এ বিদ্যমান।
- credential/password কোনো রিপোর্টে লেখা হয়নি।

---

## 3. করা পরিবর্তনসমূহ

### 3.1 `pppoe-out4` সক্রিয়করণ

- `/interface/pppoe-client/set .id=*F disabled=no`
- Configuration (password বাদে): `name=pppoe-out4`, `interface=ether3`, `user=edc_pbhs_1000255`, `ac-name=4--EDC_ROUTER--23`, `profile=default`, `keepalive-timeout=10`, `add-default-route=false`, `use-peer-dns=false`, `comment="WAN4 EDC ISP"`.
- Enable-এর পর PPPoE authentication সফল হয়ে dynamic address `10.195.16.217/32`, network/gateway `10.195.16.1` পাওয়া গেছে; `running=true`, `disabled=false`, `link-downs=0`।

### 3.2 Address-list (`LB-USERS`)

`/ip/firewall/address-list`-এ comment `AUTO-LB-4WAY` সহ যোগ করা হয়েছে:

| Address | উদ্দেশ্য |
|---|---|
| `192.168.10.0/24` | `bridge-lan` / office LAN-এর client-রা যাতে 4-way LB পায় |
| `100.65.111.0/24` | আগে LB-এর বাইরে থাকা ৫টি active PPPoE session (`100.65.111.227/.228/.232/.248/.254`) এখন 4-way LB-তে |

বর্তমান `LB-USERS`: `10.13.80.0/24`, `10.15.60.0/24`, `172.16.17.0/24`, `192.168.10.0/24`, `100.65.111.0/24`।
`LB-PRIVATE` (destination exclusion) অপরিবর্তিত: `10.0.0.0/8`, `172.16.0.0/12`, `192.168.0.0/16`, `100.64.0.0/10`।

### 3.3 Routing table ও routes

- নতুন routing table: `to-wan4` (comment `AUTO-LB-4WAY`), `fib=yes` সেট করা হয়েছে।
- `/ip/route`-এ যোগ করা default routes (comment `AUTO-LB-4WAY`, scope=30, target-scope=10):

| Routing table | Distance 1 | Distance 2 | Distance 3 | Distance 4 | Active primary |
|---|---|---|---|---|---|
| `to-wan4` | `pppoe-out4` | `pppoe-out1` | `pppoe-out2` | `pppoe-out3` | **`pppoe-out4`** |
| `to-wan1` | (আগের `pppoe-out1`) | (আগের `pppoe-out2`) | (আগের `pppoe-out3`) | **`pppoe-out4`** (নতুন backup) | `pppoe-out1` (অপরিবর্তিত) |
| `to-wan2` | (আগের `pppoe-out2`) | (আগের `pppoe-out3`/`out1`) | (আগের `pppoe-out1`) | **`pppoe-out4`** (নতুন backup) | `pppoe-out2` (অপরিবর্তিত) |
| `to-wan3` | (আগের `pppoe-out3`) | (আগের `pppoe-out1`) | (আগের `pppoe-out2`) | **`pppoe-out4`** (নতুন backup) | `pppoe-out3` (অপরিবর্তিত) |
| `main` | (আগের `pppoe-out1`) | (আগের `pppoe-out2`) | (আগের `pppoe-out3`) | **`pppoe-out4`** (নতুন backup) | `pppoe-out1` (অপরিবর্তিত) |

- যাচাই snapshot-এ প্রতিটি table-এর distance-1 route `active=true`; backup route-গুলো higher distance-এ inactive।
- Failover আগের মতোই শুধু static route distance দিয়ে; `check-gateway`, `netwatch`, scheduler বা script নেই।

### 3.4 Mangle — 4-way PCC

`/ip/firewall/mangle`-এ comment `AUTO-LB-4WAY` সহ নতুন নিয়ম এবং পুরোনো 3-way rule-গুলোর classifier পরিবর্তন:

| Rule ID | Chain | শর্ত | Action | Comment |
|---|---|---|---|---|
| `*A` | prerouting | `src-address-list=LB-USERS`, `dst-address-type=!local`, `dst-address-list=!LB-PRIVATE`, `connection-mark=no-mark`, `per-connection-classifier=both-addresses-and-ports:4/0` | `mark-connection` → `wan1-conn` (passthrough=true) | `AUTO-LB` (আগে `both-addresses:3/0`) |
| `*B` | prerouting | একই শর্ত, `both-addresses-and-ports:4/1` | `mark-connection` → `wan2-conn` | `AUTO-LB` (আগে `both-addresses:3/1`) |
| `*C` | prerouting | একই শর্ত, `both-addresses-and-ports:4/2` | `mark-connection` → `wan3-conn` | `AUTO-LB` (আগে `both-addresses:3/2`) |
| `*11` | prerouting | একই শর্ত, `both-addresses-and-ports:4/3` | `mark-connection` → `wan4-conn` | `AUTO-LB-4WAY` |
| `*12` | prerouting | `in-interface=pppoe-out4`, `connection-mark=no-mark` | `mark-connection` → `wan4-conn` (passthrough=true) | `AUTO-LB-4WAY` |
| `*D` | prerouting | `src-address-list=LB-USERS`, `connection-mark=wan1-conn` | `mark-routing` → `to-wan1` (passthrough=false) | `AUTO-LB` |
| `*E` | prerouting | `src-address-list=LB-USERS`, `connection-mark=wan2-conn` | `mark-routing` → `to-wan2` (passthrough=false) | `AUTO-LB` |
| `*F` | prerouting | `src-address-list=LB-USERS`, `connection-mark=wan3-conn` | `mark-routing` → `to-wan3` (passthrough=false) | `AUTO-LB` |
| `*13` | prerouting | `src-address-list=LB-USERS`, `connection-mark=wan4-conn` | `mark-routing` → `to-wan4` (passthrough=false) | `AUTO-LB-4WAY` |
| `*14` | output | `connection-mark=wan4-conn` | `mark-routing` → `to-wan4` (passthrough=false) | `AUTO-LB-4WAY` |

- পুরোনো `bridge-lan`-এর 2-way PCC rule `*3`, `*4`, `*5`, `*6` **disable (`disabled=yes`)** করা হয়েছে; কারণ `192.168.10.0/24` এখন `LB-USERS`-এ আছে এবং `*3-*6` সক্রিয় থাকলে LAN traffic প্রথমে 2-way নিয়মে mark হয়ে out3/out4 বাদ পড়ত। এগুলো এখন `AUTO-LB`/`AUTO-LB-4WAY` 4-way নিয়মেই চলে।

### 3.5 যা পরিবর্তন করা হয়নি

- `pppoe-out1/2/3`-এর user/config/counters অপরিবর্তিত (`sahin@guyagati`, `alamin1`, `naem`)।
- `/ip/firewall/filter`, `/ip/firewall/nat`, `/queue`, RADIUS, DHCP, IPv6, DNS সেটিংসে কোনো পরিবর্তন নেই।
- কোনো reboot, reset, user disconnect বা conntrack flush করা হয়নি।

---

## 4. যাচাই ফলাফল

### 4.1 Mangle counter (final snapshot, real time ~16:00)

| Rule | Packets | Bytes | Notes |
|---|---:|---:|---|
| `*A` (4/0 → wan1) | 10,143,363 | 2,623,701,372 | নতুন connection bucket 0 (cumulative) |
| `*B` (4/1 → wan2) | 11,889,658 | 2,755,172,610 | bucket 1 |
| `*C` (4/2 → wan3) | 9,875,423 | 2,585,061,413 | bucket 2 |
| `*11` (4/3 → wan4) | 32,924 | 6,030,949 | bucket 3 |
| `*D` (to-wan1) | 1,282,860,038 | 300,601,660,958 | total packets routed via to-wan1 |
| `*E` (to-wan2) | 1,286,160,416 | 291,989,752,391 | total packets routed via to-wan2 |
| `*F` (to-wan3) | 1,277,106,301 | 278,824,938,066 | total packets routed via to-wan3 |
| `*13` (to-wan4) | 169,265 | 47,048,626 | total packets routed via to-wan4 |
| `*14` (output to-wan4) | 68 | 7,406 | router-originated traffic |
| `*3-*6` (পুরোনো bridge 2-way) | — | — | `disabled=true` |

### 4.2 নতুন connection-এর distribution (both-addresses-and-ports PCC)

`both-addresses` classifier-এ 4/3 bucket আগে অসমভাবে বেশি (~40–46%) যাচ্ছিল, তাই 4টি rule-ই **`both-addresses-and-ports:4/x`**-এ পরিবর্তন করা হয়েছে। এরপর পরপর দুই measurement window-এ নতুন connection-এর first-packet counter:

| Window | `*A` (wan1, 4/0) | `*B` (wan2, 4/1) | `*C` (wan3, 4/2) | `*11` (wan4, 4/3) | Total |
|---|---:|---:|---:|---:|---:|
| 60s (15:56:58→15:57:58) | 984 (23.3%) | 983 (23.2%) | 939 (22.2%) | 1,325 (31.3%) | 4,231 |
| ~105s (15:58:20→16:00:00) | 1,509 (22.7%) | 1,500 (22.5%) | 1,607 (24.1%) | 2,043 (30.7%) | 6,659 |

- চারটি bucket-ই সক্রিয়ভাবে traffic পাচ্ছে; WAN1–3 প্রায় সমান (~22–24%), WAN4 সামান্য বেশি (~31%)। এটি PCC hash bucket-এর observed distribution; নতুন connection-এর জন্য প্রযোজ্য।
- দ্বিতীয় window-এ `pppoe-out4`-এর traffic বেড়েছে: RX +33.8 MB, TX +3.83 MB; total `pppoe-out4` RX ≈199.6 MB, TX ≈46.3 MB।
- পুরোনো long-lived connection-গুলো conntrack-এ আগের mark (`wan1/2/3-conn`) নিয়েই থাকে; connection renew/reconnect হলে নতুন 4-way bucket পাবে (conntrack flush করে user disrupt করা হয়নি)।

### 4.3 অন্যান্য যাচাই

- `/ppp/active`: 95টি active PPPoE session — আগের সংখ্যার সমান, কোনো bulk disconnect হয়নি।
- 4টি `pppoe-out`-ই `running=true`, `disabled=false`; `pppoe-out4` link-downs=0।
- `to-wan4` table `fib=yes` সহ তৈরি এবং এর distance-1 route (`pppoe-out4`) `active=true`; `pppoe-out1/2/3`-এর নিজ নিজ table-এর primary route আগের মতোই active।
- Router log-এ (router clock): `18:19:06–18:19:07` pppoe-out4 enable/authenticated/connected; `18:20:49–18:22:01` address-list/table/mangle/routes যোগ; `18:22:47–18:22:48` পুরোনো *3–*6 disable; `18:28:16–18:28:17` classifier `both-addresses-and-ports`-এ update।

---

## 5. সীমাবদ্ধতা ও নোট

- **PPPoE user credential/password** কোথাও রিপোর্টে রাখা হয়নি; শুধু username/interface নাম দেওয়া হয়েছে।
- **Load balancing connection-ভিত্তিক (PCC)**, bandwidth-guaranteed shaping নয়; প্রতিটি নতুন connection একটি bucket-এ পড়ে। Bucket 4/3 গড়ে ~31% new connection পাচ্ছে (অন্য তিনটি ~23–24%) — promised equal 25% নয়, তবে চারটি লাইনই সক্রিয়ভাবে ব্যবহৃত হচ্ছে এবং WAN4 যোগ হওয়ায় মোট available WAN capacity বেড়েছে।
- Failover স্বয়ংক্রিয় নয় (কোনো netwatch/check-gateway/script নেই); static distance backup।
- রাউটারের clock প্রায় ৭ দিন পিছিয়ে থাকায় এখানে উল্লেখিত router log/link-up সময় রাউটার clock অনুযায়ী; audit snapshot/measurement সময় real UTC+6 অনুযায়ী।
- এটি configuration ও runtime snapshot-ভিত্তিক যাচাই; আলাদা throughput/iperf বা failover drill করা হয়নি।

---

## 6. ফাইল ও push

- রিপোর্ট: `hotspot/Tether Guard/deployments/torongo-core-vpn/Mikrotik-50026-4way-loadbalance-apply-2026-12-20.md`
- Temp API command/output: `C:\Users\HJ\AppData\Local\Temp\opencode\ros\` (MEGA/Git sync-এর বাইরে)।
- RouterOS-এ তৈরি ব্যাকআপ: `/file/before-50026-4way-lb-20261220.backup` (router-এ, Git-এ নয়)।
