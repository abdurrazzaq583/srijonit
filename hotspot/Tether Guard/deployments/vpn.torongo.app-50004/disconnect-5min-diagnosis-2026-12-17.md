# 50004 — ৫–৬ মিনিট পরপর HotSpot disconnect/রিকানেক্ট: Read-only Diagnosis Report

- **রাউটার:** `vpn.torongo.app:50004` — MikroTik CCR2116-12G-4S+ (`Aurenet-3844a321-cc2f-4395-9108-429c1954fa5f`), RouterOS `7.25.3` (build `2026-12-07`), arm64 16 CPU
- **Snapshots (Asia/Dhaka, RouterOS clock):** `2026-12-17 16:01:10` এবং `16:04:22`
- **ধরন:** প্রথমে read-only তদন্ত; পরে আপনার নিশ্চিতকরণের ভিত্তিতে named backup নিয়ে own AP whitelist (৬টি MAC, ১৬:৩৮) ও স্থায়ী DHCP নাম + অতিরিক্ত TP-Link AP whitelist (১৭:০৭–১৭:১০) প্রয়োগ করা হয়েছে (§2.9, §2.11)।
- **গোপনীয়তা:** RADIUS secret/পাসওয়ার্ড এই রিপোর্টে বা MEGA/Git ফাইলে নেই।

---

## ১. সংক্ষিপ্ত সারসংক্ষেপ

Live RouterOS ডেটায় **৫–৬ মিনিট পরপর নিয়মিত HotSpot logout-এর কোনো প্রমাণ পাওয়া যায়নি**। লগ উইন্ডো `15:08:49–16:04:22`-এ একমাত্র বড় logout burst হলো **`15:55:59`-এ ৩৩২টি সেশন `admin reset`** — যা ওই সময়ে Winbox/API থেকে কুকি/হোস্ট পরিষ্কার করার (operator manual action) সাথে মিলে যায়, কোনো periodic RouterOS timeout নয়।

তবু ইউজারদের "auto-disconnect/reconnect" অভিজ্ঞতার জন্য **৩টি বাস্তব suspect** আছে, যেগুলো live ডেটায় সমর্থিত:

1. **HS-TTL guard (সবচেয়ে বড় suspect):** সক্রিয় এবং `2,313,300` packets / `579,550,893` bytes drop করেছে। TTL 1/64/128/255 ছাড়া অন্য TTL-এর ক্লায়েন্ট IP `HS-TTL-BLOCKED` list-এ ১ মিনিটের জন্য block হয় (filter forward drop)। **Follow-up যাচাইয়ে দেখা গেছে, একই ৬টি IP প্রতি ~৬০ সেকেন্ডে পুনরায় block হচ্ছে এবং এগুলো Ruijie/TP-Link MAC-এর router/AP-সদৃশ host (`authorized=false`, `found-by=ICMP redirect/echo`) — বিস্তারিত §2.8।** এরা নিজেদের AP/রিপিটার হলে এটি false-positive ও বড় কারণ; কাস্টমারের sharing router হলে block-ই উদ্দেশ্য।
2. **DHCP conflict/churn:** লিজ টেবিলে `532` এন্ট্রির মধ্যে `134` conflict; দুটি MAC (`B8:94:E7:1D:40:C7` — 50 conflict, `F8:AD:CB:15:B7:A4` — 45 conflict) অস্বাভাবিকভাবে অনেক IP/subnet জুড়ে conflict তৈরি করছে; ARP-এ একই MAC-এর `52`/`46` এন্ট্রি। লগে `lost dhcp lease` logout এবং repeated deassign/assign আছে; follow-up লগে একই ফোনের ২–৩ সেকেন্ডের মধ্যে deassign → assign → re-login দেখা গেছে (§2.8)।
3. **WiFi/AP/client-side reconnect বা roaming:** RouterOS-এর বাইরে AP/switch লগ ছাড়া নিশ্চিত করা যাবে না; তবে DHCP-তে একই ডিভাইসের ঘন ঘন deassign/assign এই সম্ভাবনাকে সমর্থন করে।

`keepalive-timeout=5m` এবং RADIUS `radius-interim-update=5m` চোখে পড়ার মতো 5-মিনিটের সেটিং হলেও **এগুলো নিজে থেকে ৫ মিনিটে সেশন logout করে না** (নিচে ব্যাখ্যা দেখুন)।

---

## ২. যা Live RouterOS থেকে নিশ্চিত (Confirmed)

### 2.1 সিস্টেম ও হার্ডওয়্যার

| আইটেম | মান |
|---|---|
| Uptime | `3d6h24m37s` (16:04:22) — এই সময়ে কোনো reboot/crash নেই |
| CPU load | `0%`, CPU temp `43°C`, SFP `51°C`, switch/board `34–36°C` |
| Free memory | `16,385,449,984` বাইট (~16.38 GB) |
| PSU | **PSU1 `ok`, PSU2 `fail`** (গুরুত্বপূর্ণ warning) |
| NTP client | `disabled` / `status=stopped` (লগ টাইম correlate করা কঠিন করে) |
| HDD free | ~`108.5 MB` |

PSU2 fail একটি গুরুত্বপূর্ণ হার্ডওয়্যার ওয়ার্নিং, তবে uptime ৩ দিনের বেশি ও PSU1 ok থাকায় ৫–৬ মিনিটের disconnect-এর সরাসরি কারণ হিসেবে এটি প্রমাণিত নয়। NTP বন্ধ থাকায় টাইমস্ট্যাম্পে সামান্য হেরফের থাকতে পারে।

### 2.2 HotSpot বর্তমান কনফিগ

- Server: `hotspot1` on `HOTSPOT`, pool `hs-pool-21`, profile `hsprof1`
- `idle-timeout=30m`, **`keepalive-timeout=5m`**, `login-timeout=none`, `addresses-per-mac=unlimited`
- `hsprof1`: `login-by=mac,http-pap`, `mac-auth-mode=mac-as-username`, `use-radius=true`, `radius-accounting=true`, **`radius-interim-update=5m`**, `nas-port-type=wireless-802.11`, `dns-name=mamun.wifi`, `html-directory=AURENET`
- User profile `default`: `add-mac-cookie=no`, `shared-users=unlimited`, `transparent-proxy=no`, `address-lists=""`
- RADIUS: primary `192.46.212.67` (auth `2812`, accounting `2813`), backup `188.42.81.135`, timeout `3s`, `login,hotspot` service, message-auth required (secret রিপোর্টে নেই)

**অপারেটরের সাম্প্রতিক পরিবর্তন (লগ/অ্যাক্টিভ ডেটা অনুযায়ী):** `15:51–15:53`-এ Torongo/FBSupport `addresses-per-mac` → unlimited, `idle-timeout` 20m → 30m, `keepalive-timeout` 30m → 5m, `add-mac-cookie=no`, `shared-users=unlimited`, DNS এডিট, disabled queue-tree rules; `15:55:47`-এ Winbox থেকে অনেক hotspot cookie সরানো হয়; `15:55:59`-এ ব্যাপক `admin reset`।

### 2.3 Active session (16:04 ও follow-up snapshot)

- **সংশোধন:** আগের খসড়ায় "112 active session" লেখা হয়েছিল; প্রকৃতপক্ষে `112` হলো `/ip/hotspot/host` এন্ট্রি। Active session ছিল `56`টি (unique MAC 55)। 16:04 snapshot-এ active uptime বিন্যাস: `<1m`=4, `1–4m`=3, `5–9m`=49 (সবই `15:55:59`-এর mass `admin reset`-এর পর পুনরায় login)।
- Follow-up snapshot-এ active সেশন স্থিতিশীল: `16:18:21`-এ `61`টি (unique MAC 59; `<1m`=1, `1–4m`=5, `5–9m`=4, `10–29m`=51), `16:19:46`-এ `62`টি (unique MAC 60; `<1m`=2, `1–4m`=3, `5–9m`=6, `10–29m`=51)।
- `10–29m` ক্লাস্টারটি `15:55:59`-এর mass `admin reset`-এর পর `15:56`-এর দিকে পুনরায় login হওয়া সেশন — অর্থাৎ ৫–৬ মিনিটের কোনো নিয়মিত logout নয়।

### 2.4 Log (15:08:49–16:04:22, শেষ 1000 এন্ট্রি)

Logout কারণের হিসাব:

| কারণ | সংখ্যা |
|---|---|
| `admin reset` | **332** (সবই `15:55:59`-এ) |
| `lost dhcp lease` | 21 |
| `keepalive timeout` | 3 (`16:01:55`, `16:02:36`, `16:03:11`) |
| `session timeout` | 1 |
| `host removed: limiting addresses per mac` | 1 (পুরনো লিমিট সক্রিয় থাকার সময়ের) |
| `host removed: dhcp entry overrides dynamic one` | 1 |

- `15:55:59`-এ ৩৩২ সেশন `admin reset` — এটিই লগে একমাত্র বড় burst; `15:55:47`-এ অপারেটরের cookie remove-এর সাথে সরাসরি মেলে।
- **`keepalive timeout` মাত্র ৩টি**, এবং সেগুলো `16:01:55–16:03:11`-এর মধ্যে ছড়ানো, কোনো periodic 5-minute burst নয়।
- RADIUS/লগিন ব্যর্থতা: `User "<MAC>" was not found or is unauthorized.` (অস্বীকৃত/না-নিবন্ধিত ডিভাইস) এবং `Account subscription has expired.` (৪টি) — এগুলো অননুমোদিত/না-নিবন্ধিত ক্লায়েন্টের স্বাভাবিক rejection; কানেক্টেড সেশন disconnect করার প্রমাণ নয়।
- **Follow-up (লগ বাফার 15:19–16:19):** মোট `keepalive timeout` ১৪টি (16:01:55–16:18:03; এর মধ্যে 16:05-এর পরে ১১টি) — প্রায় প্রতি ১–২ মিনিটে একটি করে ভিন্ন ভিন্ন ডিভাইসে, কোনো mass burst নয়; মোট `lost dhcp lease` ১২টি, `host removed: dhcp entry overrides dynamic one` ২টি; নতুন `admin reset` নেই। `Allow Torongo RADIUS PoD` rule-এর counter পুরো uptime-এ মাত্র `1` packet — অর্থাৎ RADIUS PoD দিয়ে নিয়মিত disconnect হচ্ছে না।

### 2.5 HS-TTL guard — সক্রিয় ও বড় পরিমাণ ট্রাফিক drop করছে

- Mangle prerouting jump `HS-TTL-CHECK` on `in-interface=HOTSPOT`; DHCP `67/68` এবং TTL `1/64/128/255` return-allow; অন্য TTL হলে source IP `HS-TTL-BLOCKED` address-list-এ ১ মিনিটের জন্য যোগ হয়; filter forward সেই source-list drop করে।
- Snapshot-এ কাউন্টার: mangle মার্কার প্রায় `339,876` packets / `~89.8 MB`; **drop rule `2,304,230` packets / `577,297,244` bytes**; dynamic blocked entriesও উপস্থিত ছিল (একটিতে ~`52s` বাকি)।
- অর্থ: অনেক ট্রাফিক (সম্ভবত tethering-এর উদ্দেশ্যেই ধরা পড়ছে, কিন্তু false-positive হলেও) এই path-এ যাচ্ছে। কোনো বৈধ ফোন/ক্লায়েন্টের TTL ৬৩/১২৭ ইত্যাদি হয়ে block হলে সেই ডিভাইসের নেটওয়ার্ক ১ মিনিটের জন্য আটকে যাবে, অথচ HotSpot সেশন logout নাও হতে পারে।

### 2.6 DHCP ও ARP — conflict/churn

- DHCP server `dhcp1` on `HOTSPOT`, pool `hs-pool-21`, **`lease-time=3d`**, `use-radius=no`
- Lease টেবিল snapshot (`532` এন্ট্রি):
  - `398 bound`, **`133 conflict`**, `1 offered`
  - Conflict-এর শীর্ষ `src-mac-address`:
    - `B8:94:E7:1D:40:C7` — **50 conflicts**
    - `F8:AD:CB:15:B7:A4` — **45 conflicts**
    - `90:F0:52:DE:7F:DC` — 11 conflicts
    - অন্যান্য: `FC:A9:F5:19:45:EE` (6), `68:C4:4C:23:D2:A6` (4), `B4:A5:AC:42:3B:2B` (4), `FC:5B:8C:D2:30:B1` (4) ...
- ARP টেবিল: `691` এন্ট্রি; `B8:94:E7:1D:40:C7`-এর জন্য **52টি** ARP এন্ট্রি, `F8:AD:CB:15:B7:A4`-এর জন্য **46টি**; একই MAC একাধিক subnet (`10.5.48`–`10.5.51`) জুড়ে conflict/ARP-এ দেখা যাচ্ছে।
- লগে `11`টি `Detected conflict by ARP response`; `36`টি ভিন্ন MAC-এর repeated `dhcp1 deassigned` — যেমন `90:F0:52:DE:7F:DC` 14 বার, `C4:49:3E:C6:47:26` 11 বার, `4E:55:D3:4C:49:FE` 7 বার, `88:BF:E4:BB:A4:7B` 6 বার, `E0:4C:12:1E:A5:13` 5 বার, `E4:8C:73:0E:9A:07` 5 বার।
- `B8:94:E7:1D:40:C7` (POCO-M3 / Xiaomi vendor) এবং `F8:AD:CB:15:B7:A4`-এর অস্বাভাবিক conflict প্যাটার্নই সবচেয়ে বড় DHCP-সংশ্লিষ্ট সমস্যা।

### 2.7 আগের 50004 রিপোর্টের সাথে মিল

- 2026-12-12-এর রিপোর্টেও একই DHCP churn/conflict, power-outage reboot, এবং `keepalive-timeout` পরিবর্তনের (none → 5m) উল্লেখ আছে। অর্থাৎ DHCP churn ও TTL-সংশ্লিষ্ট সমস্যা নতুন নয়।

### 2.8 Follow-up যাচাই (16:18:21 ও 16:19:46, read-only)

**HS-TTL-BLOCKED পুনরাবৃত্তি ও host ম্যাপিং**

- দুটি snapshot-এই একই ৬টি IP প্রায় প্রতি ৬০ সেকেন্ডে পুনরায় list-এ ঢুকছে: `10.5.48.4`, `10.5.48.72`, `10.5.48.170`, `10.5.49.81`, `10.5.49.137`, `10.5.51.244` (16:19:10-এ creation-time, timeout 1m; 16:17:40-এও একই সেট ছিল)। এদের সাথে মাঝে মাঝে `10.5.49.65` ছিল।
- `/ip/hotspot/host` অনুযায়ী এই IP-গুলো `to-address` হিসেবে আছে এমন host এন্ট্রি `authorized=false`, `address=10.5.50.1`, uptime ১–৩ দিন, `found-by=ICMP type<5> code<1> to ...` (ICMP redirect) বা `ICMP echo to ...`, এবং DHCP lease-এ ওই MAC-গুলোর IP ভিন্ন:

| blocked IP (`to-address`) | host MAC | MAC vendor | DHCP lease (আলাদা IP) |
|---|---|---|---|
| `10.5.48.4` | `70:85:6C:6D:13:F1` | Ruijie Networks | `10.5.48.8` (status `conflict`) |
| `10.5.51.244` | `70:85:6C:6D:32:46` | Ruijie Networks | `10.5.48.9` (bound) |
| `10.5.48.170` | `70:85:6C:6D:37:3C` | Ruijie Networks | `10.5.48.28` (bound) |
| `10.5.49.81` | `70:85:6C:7D:E7:17` | Ruijie Networks | `10.5.48.12` (bound) |
| `10.5.49.137` | `C0:3A:55:CA:FC:92` | TP-Link Systems | `10.5.49.16` (bound) |
| `10.5.48.72` | `4C:49:68:6D:C1:28` | Ruijie Networks | `10.5.50.61` (bound) |
| `10.5.49.65` | `60:15:6F:B9:37:CC` | (অজানা) | `10.5.49.65` (bound, last-seen 14h+) |

- অর্থাৎ periodic HS-TTL block-গুলো সাধারণ ফোনের নয় — **Ruijie/TP-Link নেটওয়ার্ক ডিভাইসের (router/AP/repeater)` MAC-এর সাথে যুক্ত host**, যেগুলো ICMP redirect পাঠায় ও `authorized=false` থাকে। এরা যদি ISP/নেটওয়ার্কের নিজেদের AP বা বৈধ repeater হয়, তবে HS-TTL guard ভুলভাবে তাদের ট্রাফিক প্রতি মিনিটে block করছে → পেছনের সব ব্যবহারকারীর নেটওয়ার্ক ৬০ সেকেন্ড বন্ধ/রিকানেক্ট হতে পারে। আর এগুলো কাস্টমারের sharing/tethering router হলে block হওয়াই guard-এর উদ্দেশ্য।

**Counter ও অন্যান্য follow-up**

- Filter drop rule (`HS-TTL: drop tethered`): `2,313,300` packets / `579,549,905` bytes (16:18) → `2,313,313` packets / `579,550,893` bytes (16:19)।
- Mangle `HS-TTL-CHECK` jump: `578,112,430` packets / `159,116,233,747` bytes (16:18) → `578,476,896` packets / `159,422,493,670` bytes (16:19); TTL `64` return ≈ `573,072,177` packets — অর্থাৎ প্রায় সব ট্রাফিক স্বাভাবিক TTL 64-এ যাচ্ছে, non-standard TTL-এর পরিমাণ কম কিন্তু ধারাবাহিক।
- Lease table স্থিতিশীল: `399 bound`, `134 conflict` (উভয় snapshot); নতুন conflict log: `16:04:19` (`B8:94:E7:1D:40:C7`) ও `16:06:18` (`90:F0:52:DE:7F:DC`)।
- **DHCP churn দৃশ্যমান:** 16:18:54–16:19:56-এ অনেক ফোনের (realme-Note-50, Infinix-NOTE-Edge, V2317, OnePlus-Nord-N20-SE, REDMI-17, `90:F0:52:DE:7F:DC`) ২–৪ সেকেন্ডের মধ্যে `dhcp1 deassigned` → `dhcp1 assigned` (একই IP) → `trying to log in by mac` → `logged in`। `90:F0:52:DE:7F:DC` ক্ষেত্রে `16:19:49 lost dhcp lease` → `16:19:51 reassign` → `16:19:51 logged in`।
- `keepalive timeout` মোট ১৪টি (16:01:55–16:18:03; এর মধ্যে `B8:94:E7:1D:40:C7` দুইবার, `90:F0:52:DE:7F:DC`, `C4:49:3E:C6:47:26`-ও আছে) — অর্থাৎ একই conflict-প্রবণ ডিভাইসগুলো unstable; তবে কোনো mass/periodic burst নয়।
- System: uptime `3d6h38m36s`, CPU load `1%`, তাপমাত্রা অপরিবর্তিত, PSU2 `fail`, NTP disabled।

### 2.9 প্রয়োগ ও যাচাই — own AP MAC whitelist (16:38–16:39)

আপনি নিশ্চিত করেছেন উপরের Ruijie/TP-Link MAC-গুলো আপনার নিজেদের AP/নেটওয়ার্ক ডিভাইস। তাই:

- **Named backup:** `/system backup save name=before-hsttl-whitelist-50004-2026-12-17` — তৈরি ফাইল: `Aurenet-3844a321-cc2f-4395-9108-20261217-1638.backup` (`223,160` bytes, `2026-12-17 16:38:04`)।
- **Additive change:** `/ip/firewall/mangle` chain `HS-TTL-CHECK`-এর শুরুতে (DHCP/TTL allow-এর আগে) ৬টি `action=return` rule যোগ করা হয়েছে, প্রতিটি নির্দিষ্ট `src-mac-address`-এর জন্য, comment `HS-TTL: allow own AP <MAC>`:
  - `.id=*16` `70:85:6C:6D:13:F1`
  - `.id=*17` `70:85:6C:6D:32:46`
  - `.id=*18` `70:85:6C:6D:37:3C`
  - `.id=*19` `70:85:6C:7D:E7:17`
  - `.id=*1A` `4C:49:68:6D:C1:28`
  - `.id=*1B` `C0:3A:55:CA:FC:92`
- **যাচাই (16:39:54):** নতুন ৬টি rule-এই counter বাড়ছে — packets/bytes: `70:85:…13:F1` 53/5,570; `70:85:…32:46` 23/1,636; `70:85:…37:3C` 28/2,232; `70:85:…E7:17` 11/848; `4C:49:…C1:28` 82/10,668; `C0:3A:…FC:92` 52/3,602। আগের ছয়টি blocked IP (`10.5.48.4`, `10.5.48.72`, `10.5.48.170`, `10.5.49.81`, `10.5.49.137`, `10.5.51.244`) `HS-TTL-BLOCKED`-এ আর পুনরায় ঢুকছে না (whitelist-এর পর snapshot-এ অনুপস্থিত)।
- **তবুও HS-TTL-BLOCKED-এ অন্য ডিভাইসের ট্রাফিক পড়ছে:** 16:39:54-এ `10.5.51.253`, `10.5.48.202`, `10.5.48.212`, `10.5.48.172`, `10.5.49.190` (16:38:56–59-এ created) এবং 16:37:15–30-এ আরও কয়েকটি IP (যেমন `10.5.49.63`, `10.5.48.59`, `10.5.48.213`, `10.5.48.66`, `10.5.49.44`, `10.5.49.16`, `10.5.48.178`, `10.5.49.18`) ব্লক হয়েছে। এগুলোর প্রায় সবই অতিরিক্ত **TP-Link MAC** (host table-এ `authorized=false`, uptime প্রায় `3d6h59m`, NTP/DNS traffic): `A8:29:DC:*` (১১টি host MAC), `EC:B9:31:*` (১০টি), `B8:FB:B3:A4:E3:98` (১টি), `60:15:6F:B9:76:81` (১টি) — এগুলোও একই ধরনের own AP/নেটওয়ার্ক ডিভাইস হতে পারে; একটি `84:A1:B7:9B:19:60` (Honor) host-ও একটি blocked IP-তে ছিল (সম্ভবত ক্লায়েন্ট/tethering — যাচাই দরকার)। এদের ownership নিশ্চিত হলে একইভাবে backup/verification-সহ whitelist করা উচিত; নিশ্চিত না হয়ে কাস্টমার ডিভাইস whitelist করা যাবে না।
- **অন্যান্য:** active session `67` (16:39:54-এ, বাড়ছে); 16:37–16:39-এ কোনো `admin reset` নেই, প্রতি মিনিটে ১টি করে `keepalive timeout` (স্বাভাবিক cleanup); total mangle jump `581,060,598` packets / `160,881,510,101` bytes; drop rule `2,318,925` packets / `580,312,703` bytes; mark-tethered `342,943` packets / `90,701,104` bytes।

### 2.10 Own AP-গুলোর নাম/আইপি ম্যাপ (16:44:56 snapshot, software-এ AP হিসেবে যোগ করার জন্য)

RouterOS-এ এই ৬টি ডিভাইসের DHCP lease comment/hostname খালি; তাই প্রস্তাবিত label সহ vendor, MAC ও বর্তমান reachable IP:

| প্রস্তাবিত নাম (software label) | Vendor | MAC | বর্তমান IP (lease bound + ARP reachable) |
|---|---|---|---|
| Ruijie-AP-13F1 | Ruijie Networks | `70:85:6C:6D:13:F1` | `10.5.50.38` |
| Ruijie-AP-3246 | Ruijie Networks | `70:85:6C:6D:32:46` | `10.5.48.9` |
| Ruijie-AP-373C | Ruijie Networks | `70:85:6C:6D:37:3C` | `10.5.48.28` |
| Ruijie-AP-E717 | Ruijie Networks | `70:85:6C:7D:E7:17` | `10.5.48.12` |
| Ruijie-AP-C128 | Ruijie Networks | `4C:49:68:6D:C1:28` | `10.5.50.61` |
| TP-Link-AP-FC92 | TP-Link Systems | `C0:3A:55:CA:FC:92` | `10.5.49.16` |

- নোট: host table-এ দেখা যাওয়া `10.5.50.1` হলো HotSpot gateway-সম্পর্কিত host entry, AP-এর IP নয়। DHCP history-তে পুরনো conflict/stale IP থাকতে পারে (যেমন `70:85:6C:6D:13:F1`-এর পুরনো `10.5.48.8`), সেগুলো ব্যবহার করবেন না।
- `70:85:6C:6D:13:F1`-এর বর্তমান lease `10.5.50.38` (`last-seen=4h16m3s`, ARP `reachable`); `C0:3A:55:CA:FC:92`-এর lease `10.5.49.16` (`client-id=1:c0:3a:55:ca:fc:92`)।
- নাম স্থায়ী করা হয়েছে এবং TP-Link Archer C54 AP-গুলো whitelist করা হয়েছে (§2.11)।

### 2.11 নাম স্থায়ী + TP-Link Archer C54 AP whitelist (17:06–17:10)

- **Hostname যাচাই:** অতিরিক্ত blocked MAC-গুলোর DHCP lease `host-name` সবই `ArcherC54`; MAC vendor TP-Link (`A8:29:DC`, `EC:B9:31`, `B8:FB:B3`, `60:15:6F`); host entries `authorized=false`, uptime প্রায় `3d7h26m` (`60:15:6F:B9:37:CC` প্রায় `2d3h`), DNS/NTP traffic — অর্থাৎ own AP/নেটওয়ার্ক ডিভাইস হিসেবে নিশ্চিত।
- **Named backup:** `Aurenet-3844a321-cc2f-4395-9108-20261217-1707.backup` (`225,097` bytes, `2026-12-17 17:07:07`) — `/system backup save name=before-apstatic-whitelist-50004-2026-12-17`।
- **স্থায়ী DHCP নাম (static lease + comment):** আগের ৬টি own AP ও ২৪টি TP-Link Archer C54 — মোট ৩০টি AP-এর bound dynamic lease `/ip/dhcp-server/lease/make-static` করে comment-এ স্থায়ী নাম দেওয়া হয়েছে (সবগুলো `bound`, `dynamic=false`, IP অপরিবর্তিত):

| স্থায়ী নাম (lease comment) | MAC | IP |
|---|---|---|
| Ruijie-AP-13F1 | `70:85:6C:6D:13:F1` | `10.5.50.38` |
| Ruijie-AP-3246 | `70:85:6C:6D:32:46` | `10.5.48.9` |
| Ruijie-AP-373C | `70:85:6C:6D:37:3C` | `10.5.48.28` |
| Ruijie-AP-E717 | `70:85:6C:7D:E7:17` | `10.5.48.12` |
| Ruijie-AP-C128 | `4C:49:68:6D:C1:28` | `10.5.50.61` |
| TP-Link-AP-FC92 | `C0:3A:55:CA:FC:92` | `10.5.49.16` |
| TP-Link-AP-9F27 | `A8:29:DC:02:9F:27` | `10.5.48.41` |
| TP-Link-AP-9F3F | `A8:29:DC:02:9F:3F` | `10.5.49.44` |
| TP-Link-AP-9FF6 | `A8:29:DC:02:9F:F6` | `10.5.48.203` |
| TP-Link-AP-A00B | `A8:29:DC:02:A0:0B` | `10.5.48.173` |
| TP-Link-AP-C50D | `A8:29:DC:02:C5:0D` | `10.5.49.18` |
| TP-Link-AP-1FF3 | `A8:29:DC:04:1F:F3` | `10.5.48.172` |
| TP-Link-AP-21A3 | `A8:29:DC:04:21:A3` | `10.5.51.253` |
| TP-Link-AP-20E8 | `A8:29:DC:0D:20:E8` | `10.5.49.61` |
| TP-Link-AP-F6C7 | `A8:29:DC:62:F6:C7` | `10.5.48.192` |
| TP-Link-AP-44DF | `A8:29:DC:63:44:DF` | `10.5.48.231` |
| TP-Link-AP-7881 | `A8:29:DC:63:78:81` | `10.5.48.123` |
| TP-Link-AP-74B5 | `EC:B9:31:32:74:B5` | `10.5.49.190` |
| TP-Link-AP-74EE | `EC:B9:31:32:74:EE` | `10.5.48.155` |
| TP-Link-AP-75B7 | `EC:B9:31:32:75:B7` | `10.5.48.224` |
| TP-Link-AP-7785 | `EC:B9:31:32:77:85` | `10.5.51.251` |
| TP-Link-AP-7794 | `EC:B9:31:32:77:94` | `10.5.49.63` |
| TP-Link-AP-A683 | `EC:B9:31:32:A6:83` | `10.5.49.58` |
| TP-Link-AP-24C7 | `EC:B9:31:34:24:C7` | `10.5.48.212` |
| TP-Link-AP-25A8 | `EC:B9:31:34:25:A8` | `10.5.48.202` |
| TP-Link-AP-25FF | `EC:B9:31:34:25:FF` | `10.5.48.59` |
| TP-Link-AP-A860 | `EC:B9:31:9A:A8:60` | `10.5.48.54` |
| TP-Link-AP-E398 | `B8:FB:B3:A4:E3:98` | `10.5.48.213` |
| TP-Link-AP-7681 | `60:15:6F:B9:76:81` | `10.5.48.178` |
| TP-Link-AP-37CC | `60:15:6F:B9:37:CC` | `10.5.49.65` |

- **Mangle whitelist (additive):** নতুন ২৪টি TP-Link Archer C54 MAC-এর জন্য `HS-TTL-CHECK` chain-এ `action=return` rule যোগ (.id `*1C`–`*33`, comment `HS-TTL: allow own AP <MAC>`), আগের ৬টি (`*16`–`*1B`) ও DHCP allow (`*10`)-এর আগে; মোট ৩০টি own AP MAC whitelist।
- **যাচাই (17:10:25):** ৩০টি rule-এরই counter বাড়ছে (নতুন ২৪টির প্রতিটিতে ~`57–66` packets / ~`4.2–4.7 KB`; আগের ৬টিতে `334–1,217` packets); `HS-TTL-BLOCKED` list **খালি (`0`)**; static AP lease `30`টি `bound` (`nonbound=0`); active session `64`; 17:08-এর পর কোনো `admin reset` নেই (`2 keepalive timeout`, `1 lost dhcp lease`)। Counters: jump `584,310,456` packets / `161,716,383,096` bytes; mark-tethered `345,954` packets / `92,096,101` bytes; filter drop `2,343,179` packets / `588,587,494` bytes।
- **Batch-এর সময় সংক্ষিপ্ত block:** 17:08:28-এ `10.5.48.41` (`TP-Link-AP-9F27`) একবার list-এ পড়েছিল; ১ মিনিটে expire হয়েছে এবং rule সক্রিয় হওয়ার পর পুনরায় পড়ছে না।
- **এখনো whitelist না করা own-সদৃশ ডিভাইস (বর্তমানে blocked নয়):** অতিরিক্ত Ruijie MAC — RAP2260G `70:85:6C:6D:13:F6`, `34:3F`, `36:2E`, `36:F1`, `37:05` এবং switch `4C:49:68:F9:4A:3C` (RG-ES228GS-LP); এগুলো 17:06–17:10 snapshot-এ block হচ্ছে না। চাইলে এগুলোর জন্যও static name + whitelist করা যাবে। `2E:01:19:8E:B1:4B` (locally administered MAC) ক্লায়েন্ট/random MAC হওয়ায় whitelist করা হয়নি।

---

## ৩. বিশ্লেষণ — কেন "প্রতি ৫–৬ মিনিটে disconnect" মনে হতে পারে

### নিশ্চিত (Confirmed)
- Live log-এ নিয়মিত ৫–৬ মিনিট পরপর logout burst **নেই**; একমাত্র mass logout `15:55:59`-এ manual `admin reset` (৩৩২ সেশন)। Active সেশন 16:04-এ 56 → 16:19-এ 62 (স্থিতিশীল)।
- HS-TTL guard সক্রিয় ও প্রচুর ট্রাফিক drop করছে; block-এর মেয়াদ ৬০ সেকেন্ড।
- DHCP conflict ও repeated deassign/assign বাস্তবে ঘটছে; `lost dhcp lease` logout ২১টি।
- `keepalive-timeout=5m`, `radius-interim-update=5m` কনফিগে আছে।
- PSU2 `fail`, NTP disabled।

### সম্ভাব্য কারণ (Hypotheses — নিশ্চিত নয়)

1. **HS-TTL guard false-positive / intermittent block (priority 1)**
   - বৈধ ডিভাইসের TTL যদি ৬৪/১২৮ না হয়ে ৬৩/১২৭ বা অন্য হয় (যেমন কোনো AP/router-এর পথে decrement, বা ভিন্ন OS), তবে সেই ডিভাইসের সমস্ত forwarded ট্রাফিক ৬০ সেকেন্ড drop হবে → ভিডিও/স্ট্রিম আটকে যাবে, অ্যাপ রিকানেক্ট করবে; কিন্তু HotSpot সেশন logout log নাও হতে পারে। এরপর block শেষ হলে আবার স্বাভাবিক — ইউজারের কাছে "auto disconnect/reconnect" মনে হবে।
   - যাচাই: আক্রান্ত ডিভাইসের IP `HS-TTL-BLOCKED` list-এ আছে কি না এবং ওই সময়ে filter drop counter বাড়ছে কি না।
2. **DHCP conflict/churn (priority 2)**
   - `B8:94:E7:1D:40:C7` ও `F8:AD:CB:15:B7:A4`-এর মতো ডিভাইস(গুলো) একাধিক IP/subnet-এ conflict তৈরি করছে — হতে পারে রগ (rogue) DHCP server, duplicate/static IP, AP/switch loop, বা MAC randomization/ভুল কনফিগ। এতে অন্য ক্লায়েন্টের IP সংঘর্ষ, `lost dhcp lease` logout, নতুন IP-তে re-login → "disconnect/reconnect"।
   - যাচাই: ওই দুই MAC-এর ভৌত ডিভাইস শনাক্ত করে আইসোলেট করা; switch/AP/client সোর্স খোঁজা; `Detected conflict by ARP response`-এর সময়ের সাথে ইউজার কমপ্লেইন মিলানো।
3. **WiFi/AP/roaming/client-side reconnect (priority 3)**
   - DHCP deassign/assign একই ডিভাইসের জন্য ঘন ঘন হচ্ছে (আগের স্ন্যাপশটে `10.5.48.142` ইত্যাদির জন্য ৩০–৯০ সেকেন্ডে reassign); AP/switch লগ ছাড়া নিশ্চিত করা যাবে না। AP-তে deauth/roaming/channel-change/সিগন্যাল ড্রপ থাকলে HotSpot সেশনও মাঝে মাঝে `lost dhcp lease`/নতুন login দেখাতে পারে।
4. **Hardware/time (secondary)**
   - PSU2 fail ও NTP disabled — ৫ মিনিটের প্যাটার্নের সরাসরি কারণ নয়, তবে স্থিতিশীলতা ও লগ-টাইম correlate-এর জন্য ঠিক করা উচিত।

### কেন `keepalive-timeout=5m` / RADIUS interim 5m মূল কারণ নয় (ব্যাখ্যা)

- **`keepalive-timeout=5m`**: এটি RouterOS-এর ARP keepalive probe-এর interval (host-dead-time ~5s); সেশন ৫ মিনিটে শেষ করে না। কেবল host সাড়া না দিলে `logged out: keepalive timeout` হয় — লগে মাত্র ৩টি, তা-ও `16:01:55–16:03:11`-এ। নিয়মিত ৫–৬ মিনিটের burst নেই।
- **`radius-interim-update=5m`**: এটি শুধু interim accounting পাঠায় (accounting update); নিজে থেকে সেশন logout করে না। RADIUS-server থেকে CoA/Disconnect-Request এলে আলাদা কথা — live লগে RADIUS-CoA-জনিত logout-এর কোনো প্রমাণ নেই (তবে RADIUS সার্ভারের লগ আলাদাভাবে দেখা দরকার)।
- **`idle-timeout=30m`**: নিষ্ক্রিয় ৩০ মিনিটে logout; ৫–৬ মিনিটের কারণ নয়।
- **`session-timeout`**: লগে মাত্র ১টি `session timeout`; periodic burst নয়।

---

## ৪. সুপারিশ (কোনো পরিবর্তন এখনো প্রয়োগ করা হয়নি)

### A. Read-only যাচাই (আগে এগুলো করলে root cause নিশ্চিত হবে)

1. **Ruijie/TP-Link MAC-গুলো কার?!** `70:85:6C:6D:13:F1`, `70:85:6C:6D:32:46`, `70:85:6C:6D:37:3C`, `70:85:6C:7D:E7:17`, `4C:49:68:6D:C1:28` (Ruijie) ও `C0:3A:55:CA:FC:92` (TP-Link) — এগুলো নিজেদের AP/repeater/switching gear হলে HS-TTL whitelist দরকার; কাস্টমারের sharing router হলে ব্লকই থাকা উচিত। ভৌত অবস্থান/switch port মিলিয়ে নিশ্চিত করুন।
2. **ঘটনার সময় টাইমস্ট্যাম্প নোট করুন** (ডিভাইস IP + ঘড়ির সময়)। তারপর capture করুন:
   - `/log/print` (ওই ±২ মিনিট)
   - `/ip/firewall/address-list/print detail where list=HS-TTL-BLOCKED`
   - `/ip/firewall/filter/print stats` (HS-TTL drop counter)
   - `/ip/hotspot/active/print detail`
   - আক্রান্ত ডিভাইসের IP উপরের `HS-TTL-BLOCKED`-এ আছে কি না দেখুন — থাকলে HS-TTL false-positive প্রায় নিশ্চিত।
2. **DHCP conflict-এর উৎস খুঁজুন:** `B8:94:E7:1D:40:C7` (50 conflicts) ও `F8:AD:CB:15:B7:A4` (45 conflicts) — কোন ডিভাইস/AP/switch/ক্লায়েন্ট তা শনাক্ত করুন। এগুলো যদি রগ DHCP/ডুপ্লিকেট static IP/loop হয়, নেটওয়ার্ক থেকে আলাদা করলে বাকি ক্লায়েন্টের `lost dhcp lease`/conflict কমে যাবে।
3. **AP/switch লগ** (deauth/roaming/drop) ও **RADIUS সার্ভার লগ** (CoA/Disconnect-Request, interim accounting) পরীক্ষা করুন।
4. **NTP চালু** ও **PSU2** পরীক্ষা/প্রতিস্থাপনের ব্যবস্থা নিন (আলাদা অনুমোদন সাপেক্ষে)।

### B. সম্ভাব্য Fix (আপনার স্পষ্ট অনুমোদনের পর; আগে named backup নিতে হবে)

- **Backup:** `/system backup save name=before-<change>-50004-2026-12-17` (প্রয়োজনে `/export` — secrets সংরক্ষণে সতর্কতা)।
- **সম্পন্ন হয়েছে (16:38):** ৬টি নিশ্চিত own AP MAC (`70:85:6C:6D:13:F1`, `70:85:6C:6D:32:46`, `70:85:6C:6D:37:3C`, `70:85:6C:7D:E7:17`, `4C:49:68:6D:C1:28`, `C0:3A:55:CA:FC:92`)-এর জন্য `HS-TTL-CHECK`-এ `return` whitelist rule যোগ করা হয়েছে; backup `Aurenet-3844a321-cc2f-4395-9108-20261217-1638.backup`; যাচাই §2.9।
- **সম্পন্ন হয়েছে (17:07–17:10):** ৩০টি own AP (৬টি Ruijie/TP-Link + ২৪টি TP-Link Archer C54)-এর জন্য static DHCP lease + comment-এ স্থায়ী নাম এবং `HS-TTL-CHECK`-এ whitelist rule যোগ ও যাচাই; backup `Aurenet-3844a321-cc2f-4395-9108-20261217-1707.backup` (§2.11)।
- **ঐচ্ছিক:** অতিরিক্ত Ruijie RAP2260G/switch MAC (বর্তমানে blocked নয়) চাইলে একইভাবে static name + whitelist করা যাবে (§2.11)।
- **যদি HS-TTL false-positive প্রমাণিত হয়:** বৈধ ক্লায়েন্ট/OS-এর জন্য TTL allow-list পরিমার্জন (যেমন নির্দিষ্ট ডিভাইস/সোর্সের জন্য ৬৩/১২৭ allow) বা আক্রান্ত ক্লায়েন্টের জন্য সীমিত whitelist; সম্পূর্ণ HS-TTL বন্ধ করা বা tether-block দুর্বল করা সুপারিশ নয়।
- **DHCP conflict:** দোষী ডিভাইস আইসোলেট/ঠিক করা; stale conflict lease পরিষ্কার করা (আলাদা অনুমোদন ছাড়া delete নয়)।
- **`keepalive-timeout`:** ৫m থেকে ৩০m/none-এ ফেরানো শুধু পরীক্ষামূলকভাবে, তবে উপরের ডেটায় এটি মূল কারণ নয়।
- **PSU2 / NTP:** হার্ডওয়্যার ও টাইম-সিঙ্ক ঠিক করা।

---

## ৫. সীমাবদ্ধতা

- `50004`-এ এই তদন্তে ৩০টি own AP MAC-এর জন্য additive whitelist rule, static DHCP lease + নাম comment যোগ করা হয়েছে (§2.9, §2.11); এর বাইরে কোনো পরিবর্তন হয়নি।
- RouterOS `/log` বাফার শেষ ১০০০ এন্ট্রি ধরে; দ্রুত flush হওয়ায় ঘটনার সময় সাথে সাথে capture করা জরুরি।
- ফিজিক্যাল ক্লায়েন্ট/ফোন টেস্ট ও AP/switch/RADIUS সার্ভার লগ API থেকে দেখা যায় না; সেগুলো ছাড়া HS-TTL vs DHCP vs WiFi-এর চূড়ান্ত কারণ নিশ্চিত করা যাবে না।
- PSU2 fail ও NTP disabled নিশ্চিত, কিন্তু ৫–৬ মিনিটের disconnect-এর সাথে তাদের সরাসরি সম্পর্ক প্রমাণিত নয়।

---

*প্রস্তুত: 2026-12-17 (Asia/Dhaka) — Live read-only ডেটার ভিত্তিতে; কোনো credential বা RADIUS secret এই ডকুমেন্টে নেই।*
