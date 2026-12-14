# AlaminWifi (client router) — Full Router Report (read-only)

- **তারিখ:** 2026-12-14 (router clock: 2026-12-14 15:11:11 Asia/Dhaka, +06:00)
- **Access (এই রিপোর্টের জন্য):** `vpn.torongo.app:50018` → API (`alaminhossan`) দিয়ে read-only data নেওয়া (কোনো config change করা হয়নি)।
- **Public DDNS/IP (router cloud):** `103.130.174.117` (ddns-enabled=auto)
- **উদ্দেশ্য:** আগে access না থাকায় যে রিপোর্ট চাওয়া হয়েছিল — সেই full router অবস্থা রিপোর্ট + 50018 global-login সমস্যার সাথে এর সম্পর্ক।

> নোট: কোনো password/secret এই রিপোর্টে রাখা হয়নি।

---

## 1) সারাংশ (এক নজরে)

| বিষয় | অবস্থা |
|---|---|
| Router | **67--rb4011_Alamin--1158** (RB450Gx4, arm) — নামের ভেতরে rb4011 লেখা থাকলেও board/model RB450Gx4 |
| RouterOS | **7.23.7 (long-term)**, uptime 1w1d20h50m32s, CPU load 29%, free mem ~962MB / 1024MB |
| WAN | PPPoE (`PPPoE Client-1`, ether1) **running**, IP `10.50.8.255/32` (gw `10.50.8.1`), default route distance 1 |
| Torongo VPN (hub tunnel) | `Torongo-VPN` (SSTP) **running** → `vpn.torongo.app:443` user `Alaminwifi`, addr `10.0.0.1/32` (remote `10.10.0.1`) |
| Services (management) | `www:80` on, `winbox:8080` on, `api:8728` on; `ssh/ftp/telnet/www-ssl/api-ssl` off |
| Hotspot | চালু (VLAN-1012-Hotspot + ether4-hot-Router), DHCP/pool active; log-এ mac-login fail ("User Not Found"/expired) স্বাভাবিক দেখা যাচ্ছে |
| 50018 সমস্যার মূল client-side কারণ | Torongo-VPN profile-এ **local-address fixed = `10.0.0.1`** (`default-encryption`), তাই ক্লায়েন্ট hub-assigned `10.10.0.19` না নিয়ে `10.0.0.1` ব্যবহার করেছে |

---

## 2) System / Resource

- **Identity:** `67--rb4011_Alamin--1158`
- **Model/Board:** MikroTik **RB450Gx4** (serial `B8D00C0C3DC3`, firmware current 6.45.8, upgrade-firmware 7.23.7)
- **RouterOS:** 7.23.7 (long-term), build 2026-09-16 12:19:15; factory 6.45.3
- **Resource:** uptime 1w1d20h50m32s; CPU ARM 4 core 672MHz; load 29%; free-mem 961,777,664 / total 1,073,741,824; free-hdd ~438MB / 537MB; bad-blocks 0
- **Clock:** 2026-12-14 15:11:11, Asia/Dhaka (+06:00), dst off

---

## 3) Interfaces (সংক্ষিপ্ত)

| Interface | Type | Status | Comment/নোট |
|---|---|---:|---|
| ether1 | ether | running | WAN physical (PPPoE bearer) |
| Ether2-LAN-PPPOE | ether | not running | — |
| ether3-WAN | ether | not running | — |
| ether4-hot-Router | ether | running | Hotspot LAN (192.168.80.0/24) |
| ether5-OLT-HOTSPOT | ether | running (slave) | — |
| VLAN-1012-Hotspot | vlan | running | Hotspot (172.16.0.0/16) |
| PPPoE Client-1 | pppoe-out | running | WAN uplink |
| Torongo-VPN | sstp-out | running | Torongo hub tunnel (Live Line) |
| sstp-2397 | sstp-out | running | vpn6.blackradius.net tunnel (vpn-client-1729205883) |

(অন্যান্য bridge/vlan/bond উপস্থিত; disable নয় এমনগুলোই মূলত উপরে দেখানো হলো।)

---

## 4) IP Address / Route

**Addresses (মূল):**
- `172.16.0.1/16` on `VLAN-1012-Hotspot`
- `192.168.80.1/24` on `ether4-hot-Router`
- `10.50.8.255/32` on `PPPoE Client-1` (network 10.50.8.1) — WAN
- `100.127.224.228/32` on `sstp-2397` (network 100.127.224.1)
- `10.0.0.1/32` on `Torongo-VPN` (network 10.10.0.1) — **Torongo tunnel local address (fixed)**

**Routes (active মূল):**
- `0.0.0.0/0` via `PPPoE Client-1` distance 1 (main) — default
- `10.10.0.1/32` via `Torongo-VPN` distance 0 (main)
- `100.127.224.1/32` via `sstp-2397` distance 0
- connected routes for 10.50.8.1/32, 172.16.0.0/16, 192.168.80.0/24

> কোনো `10.0.0.1/32` static route আলাদা করে দেখা যায়নি; address নিজেই Torongo-VPN interface-এ বসানো।

---

## 5) VPN / PPP (গুরুত্বপূর্ণ — 50018 সমস্যার সাথে সম্পর্কিত)

### 5.1 SSTP client: Torongo-VPN (সমস্যার সাথে সরাসরি সম্পর্কিত)
- `name=Torongo-VPN` type `sstp-out` **running**, comment `Torongo Live Line`
- `connect-to=vpn.torongo.app:443`, `user=Alaminwifi`
- `profile=default-encryption`, `add-default-route=no`, `tls-version=any`, `verify-server-certificate=no`
- interface address: **`10.0.0.1/32` network `10.10.0.1`**

### 5.2 PPP profiles (client-side)
- `default` : `local-address=10.0.0.1`, `change-tcp-mss=yes`, use-encryption=default
- `default-encryption` : `local-address=10.0.0.1`, `change-tcp-mss=yes`, `use-encryption=yes`

**এটাই 50018 global-login fail-এর client-side root cause (প্রমাণিত config):**
- Hub (`vpn.torongo.app`) এই user-এর জন্য tunnel IP দেয় `10.10.0.19` (slot 18)।
- কিন্তু client router তার SSTP profile (`default-encryption`, Torongo-VPN-এ ব্যবহৃত) এ **local-address `10.0.0.1` fixed** রেখেছে এবং interface-এ `10.0.0.1/32` বসেছে।
- ফলে hub যখন `10.10.0.19`-এ packet পাঠাত, client সেটাকে নিজের না ভেবে forward করে দিত → hub থেকে ping/TCP fail; global API/Winbox/Web (50018/60018/30018) কাজ করছিল না।
- Hub-side এ 50015-স্টাইল workaround (route `10.0.0.1/32` via `10.10.0.19` + NAT remap + srcnat) apply করায় relay কাজ করছে; কিন্তু **স্থায়ী সমাধান client-side**।

**স্থায়ী সমাধান (client-side, অনুমোদন নিয়ে পরে করুন):**
- `/ppp profile` এ `default-encryption` (বা Torongo-VPN যে profile ব্যবহার করবে) থেকে fixed `local-address` সরিয়ে hub-assigned address নিতে দিন (profile-এ `local-address` ফাঁকা/উপযুক্ত করুন), তারপর `Torongo-VPN` disable/enable। (এটা config change — এই রিপোর্টে করা হয়নি।)
- লক্ষ্য: Torongo-VPN interface যেন hub-এর দেয়া `10.10.0.19` পায়; তারপর hub-side workaround undo করে NAT আবার `10.10.0.19`-এ ফেরানো যাবে।

### 5.3 অন্য VPN
- `sstp-2397` (sstp-out) running → `vpn6.blackradius.net:443` (vpn-client-1729205883), addr `100.127.224.228/32`। (আলাদা tunnel; এই রিপোর্টের scope-বাহির, পরিবর্তন হয়নি।)

---

## 6) IP Services (management ports)

| Service | Port | Enabled | নোট |
|---|---:|:---:|---|
| api | 8728 | yes | hub 50018 → 8728 mapping-এর সাথে মিলে |
| winbox | 8080 | yes | **default 8291 নয়**; hub 60018 → 8080 mapping তাই কাজ করছে |
| www | 80 | yes | hub 30018 → 80 OK |
| ssh | 22 | no | — |
| ftp | 21 | no | — |
| telnet | 23 | no | — |
| www-ssl | 443 | no | — |
| api-ssl | 8729 | no | — |
| reverse-proxy | 443 | enabled (service listed) | — |

**নোট:** Winbox port 8080 (8291 নয়) — এটা জেনে hub-side mapping 8080 রাখা হয়েছে; ভবিষ্যতে client-side port বদলালে hub NAT-ও মিলিয়ে বদলাতে হবে।

---

## 7) Hotspot / DHCP / Pool

- DHCP: `dhcp1` on `VLAN-1012-Hotspot`, pool `hs-pool-19` (`172.16.0.2-172.16.255.254`), lease 30m. `dhcp2` on `ether4-hot-Router`, pool `hs-pool-4` (`192.168.80.2-192.168.80.254`), lease 30m.
- Hotspot NAT/redirect rules উপস্থিত (hs-unauth redirect, walled-garden returns e.g. CENTRAL_RADIUS_SERVER `100.127.241.98`, NAT_OUTSIDE_IP `103.17.150.124`, bKash)।
- Log (সাম্প্রতিক): প্রচুর `trying to log in by mac` / `login failed: User Not Found` / `Account has expired` এবং কিছু successful mac login — সাধারণ hotspot ব্যবহার প্যাটার্ন; এটি router fault নির্দেশ করে না।

---

## 8) Firewall (সংক্ষিপ্ত পর্যবেক্ষণ)

- NAT: srcnat masquerade (general `*3A`) + specific masquerades (hotspot networks 172.16.0.0/16, 192.168.80.0/24; sstp-2397 `100.127.240.0/20` dst)। hs redirect/jump chain গুলো active; কিছু payment-reminder rule disabled।
- Filter: input/forward jump + hs chains; `Allow-VPN` (*1C, in-interface *19) ও `Allow-VPN-Domain` (*D) **disabled**; input-এ tcp drop rule (*20) আছে (hs chain context)। Payment-reminder forward rules disabled। (full hardening audit এই রিপোর্টের scope নয়; পরিবর্তন কিছু করা হয়নি।)

---

## 9) ঝুঁকি / সুপারিশ (read-only observation)

1. **(মূল) Torongo-VPN local-address fixed `10.0.0.1`** — hub-assigned IP নেয় না; এটাই 50018 সমস্যার কারণ। স্থায়ীভাবে profile/local-address ঠিক করুন (উপরে ধাপ), তারপর hub workaround সরান।
2. **Winbox port 8080 (non-default)** — সচেতন থাকতে হবে; hub mapping-এর সাথে মিল রেখে চলতে হবে।
3. **SSH/Winbox/API exposure scope** পরিষ্কার রাখুন (address-list/binding) — বর্তমানে ssh off, api/www/winbox on।
4. **RouterOS/firmware** 7.23.7 (long-term) — আপডেট নীতিমালা অনুযায়ী যাচাই করুন (এই রিপোর্টে upgrade করা হয়নি)।
5. **Identity নাম** `67--rb4011_Alamin--1158` কিন্তু আসল model RB450Gx4 — নাম বিভ্রান্তিকর; সুবিধামতো ঠিক করতে পারেন (cosmetic)।
6. **Duplicate/stale hub slot 17** (`AlaminWifi`/10.10.0.18, 50017/60017/30017) hub-এ রয়ে গেছে — অনুমোদন পেলে hub-side পরিষ্কার করা উচিত (এই রিপোর্টের সময় করা হয়নি)।

---

## 10) 50018 কেসের সাথে সম্পর্ক (সংক্ষেপ)

- hub দেখেছিল client `10.10.0.19` নেয়নি, আসলে `10.0.0.1` ব্যবহার করছে। এই router-এর config তা নিশ্চিত করে: `Torongo-VPN` = `10.0.0.1/32` to `vpn.torongo.app` (user `Alaminwifi`), এবং `default-encryption` profile-এ `local-address=10.0.0.1` fixed।
- তাই global login fail ছিল client-side address mismatch-এর জন্য; hub workaround-এ এখন relay চলছে। স্থায়ী সমাধান = client profile ঠিক করা + hub workaround undo।

*রিপোর্ট প্রস্তুত: live RouterOS API read (vpn.torongo.app:50018) থেকে সংগৃহীত ডেটার ভিত্তিতে। কোনো পরিবর্তন করা হয়নি।*