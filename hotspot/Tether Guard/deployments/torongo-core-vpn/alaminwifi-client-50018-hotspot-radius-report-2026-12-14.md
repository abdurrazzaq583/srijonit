# Alaminwifi (client 50018) - Hotspot + RADIUS Active/Disabled User বিশ্লেষণ রিপোর্ট

- তারিখ: 2026-12-14
- রাউটার: `vpn.torongo.app:50018` (client: Alaminwifi / 67--rb4011_Alamin--1158, RB450Gx4, RouterOS 7.23.7)
- ডাটা সোর্স (read-only, live API): `C:\Users\HJ\AppData\Local\Temp\opencode\ros\out-c50018-hs.txt`
- কাজের ধরন: **শুধু analyze/report, কোনো config change করা হয়নি।**
- নিরাপত্তা: কোনো password/credential/RADIUS secret এই রিপোর্টে দেওয়া হয়নি (RADIUS secret redact করা)।

## 1) Executive summary (কী দেখা গেছে)

- Hotspot server 2টি চলছে: `hotspot1` (VLAN-1012-Hotspot, 172.16.0.0/16) এবং `hs-ether4-hot-Router` (ether4-hot-Router, 192.168.80.0/24)। দুটোই running, disabled নয়।
- Hotspot profile-এ `use-radius=yes`, `login-by=mac,http-chap`, `mac-auth-mode=mac-as-username-and-password`, `radius-interim-update=10m` সেট আছে। অর্থাৎ MAC login হলে username/password হিসেবে MAC address-ই RADIUS-এ যায়।
- RADIUS server: `100.127.241.98` (service `ppp,hotspot`, auth port 3612, acct 3613, protocol UDP) — active/enabled।
- Local /ip hotspot user list-এ মোট 299 entry: **298টি disabled**, 1টি enabled (default-trial, default)। disabled local user-গুলোর name/password একই (MAC address) — এগুলো MAC-as-username-and-password প্যাটার্ন।
- Live active hotspot session মোট: **132টি** (সবগুলো login-by=mac, adius=true)। এর মধ্যে **125টি** session এমন user-এর যাদের local hotspot user entry আছে কিন্তু সেই local entry **disabled**; বাকি **7টি** session-এর কোনো local hotspot user entry নেই (শুধু RADIUS-side user)।
- তাই দেখা যাচ্ছে: local user disabled থাকা সত্ত্বেও user active আছে এবং net পাচ্ছে — কারণ auth/local-limit local DB দিয়ে হচ্ছে না, RADIUS দিয়ে হচ্ছে।

## 2) Hotspot/RADIUS কনফিগ (live evidence)

### 2.1 Hotspot servers (`/ip hotspot print detail`)
| name | interface | address-pool | profile | addresses-per-mac | login-timeout | proxy-status | disabled |
|---|---|---|---|---:|---:|---|---|
| hotspot1 | VLAN-1012-Hotspot | hs-pool-19 | hsprof1 | 2 | 5m | running | false |
| hs-ether4-hot-Router | ether4-hot-Router | hs-pool-4 | hsprof2 | 2 | 5m | running | false |

### 2.2 Hotspot server profiles (`/ip hotspot profile print detail`)
| profile | hotspot-address | login-by | mac-auth-mode | use-radius | radius-accounting | radius-interim-update | nas-port-type | mac-format |
|---|---|---|---|---|---|---:|---|---|
| hsprof1 | 172.16.0.1 | mac,http-chap | mac-as-username-and-password | yes | yes | 10m | wireless-802.11 | XX:XX:XX:XX:XX:XX |
| hsprof2 | 192.168.80.1 | mac,http-chap | mac-as-username-and-password | yes | yes | 10m | wireless-802.11 | XX:XX:XX:XX:XX:XX |
| default | 0.0.0.0 | mac,http-chap | mac-as-username-and-password | yes | yes | 10m | wireless-802.11 | XX:XX:XX:XX:XX:XX |

### 2.3 Hotspot user profile (`/ip hotspot user profile print detail`)
| name | idle-timeout | keepalive-timeout | shared-users | add-mac-cookie | address-list |
|---|---:|---:|---:|---|---|
| default | none | 5m | 2 | false | (empty) |

### 2.4 RADIUS (`/radius print detail`)
| address | service | auth-port | acct-port | protocol | timeout | disabled | secret |
|---|---|---:|---:|---|---:|---|---|
| 100.127.241.98 | ppp,hotspot | 3612 | 3613 | udp | 3s | false | `<REDACTED>` |

- `/radius incoming` accept=yes port=3799 (CoA/DM menerima করতে পারে, configured)।

## 3) কীভাবে disabled local hotspot user থাকা সত্ত্বেও active হয়ে net পাচ্ছে (মূল ব্যাখ্যা)

এটা এই কনফিগে স্বাভাবিক আচরণ (RADIUS-controlled MAC login)। ধাপভিত্তিকভাবে:

1. **MAC login চালু:** profile-এ `login-by=mac,http-chap` এবং `mac-auth-mode=mac-as-username-and-password`। ক্লায়েন্ট ডিভাইস Hotspot network-এ ঢুকলে MikroTik তার MAC address-কে username ও password হিসেবে ব্যবহার করে login চেষ্টা করে (MAC format `XX:XX:XX:XX:XX:XX`)।
2. **RADIUS auth করছে:** `use-radius=yes` এবং RADIUS server service-এ `hotspot` আছে। MikroTik MAC credentials RADIUS (`100.127.241.98`) -এ Access-Request পাঠায়। RADIUS যদি Access-Accept দেয়, তাহলে session authorize হয়।
3. **Local disabled user bypass হয়:** local `/ip hotspot user` entry disabled থাকলে সেটি local login-এর জন্য valid নয়; কিন্তু RADIUS Accept পেলে MikroTik RADIUS-authorized active session তৈরি করে। এই কারণেই একই MAC local DB-তে disabled থাকলেও active list-এ `radius=true` session দেখা যাচ্ছে। (Live প্রমাণ: 125টি active session-এর local entry disabled; 7টির local entry নেই — তবু সবাই active।)
4. **Session চালু থাকার সময় local disable-এর তাৎক্ষণিক असर নাও পড়তে পারে:** যে session আগে authorize হয়ে গেছে, সেটি চলতে থাকে যতক্ষণ না session-time-left/idle/keepalive/logout/CoA-Disconnect ঘটে। এখানকার active session-গুলো radius interim-update 10m সহ চলছে, তাই RADIUS accounting আপডেট হয়; কিন্তু local DB disable করলে চলমান RADIUS session নিজে থেকে সাথে সাথে না কাটাও সাধারণ।
5. **Local user list কেন আছে তাহলে:** এগুলো আগে local MAC-user হিসেবে তৈরি/সিঙ্ক করা হয়েছিল (name=password=MAC, profile=default)। এখন এগুলো disabled রাখা হয়েছে, সম্ভবত local auth বন্ধ রেখে RADIUS-only control রাখতে। (এটা router config থেকে দেখা যাচ্ছে; কে/কখন disable করেছে তা এই read-only snapshot-এ নিশ্চিত নয় — অনুমান নয়, শুধু পর্যবেক্ষণ।)

## 4) মেয়াদ (validity / session-time-left) কীভাবে সেট হচ্ছে

### 4.1 Live এ দেখা যাচ্ছে
- Active session-গুলোর `session-time-left` আছে (উদাহরণ: 4w1d..., 3w2d..., 6d..., 2h34m25s ইত্যাদি)।
- `login-by=mac`, `radius=true`। মানে session RADIUS-authorized।

### 4.2 এটা কোথা থেকে আসে
- **এই সেটআপে মেয়াদ মূলত RADIUS দিচ্ছে।** RADIUS Access-Accept এ সাধারণত `Session-Timeout` (এবং অনেক billing system-এ মোট validity/remaining time) attribute পাঠায়। MikroTik সেই সময়কে active session-এর `session-time-left` হিসেবে দেখায়/এনফোর্স করে।
- `radius-interim-update=10m` থাকায় প্রতি ~10 মিনিটে MikroTik RADIUS-এ interim accounting পাঠায়; billing/RADIUS পক্ষ সেখান থেকে সময়/স্ট্যাটাস আপডেট/রিফ্রেশ করতে পারে (RADIUS server policy অনুযায়ী)।
- Local hotspot user profile (`default`, idle-timeout=none, keepalive=5m, shared-users=2) থেকে এই per-user মেয়াদ আসছে না। Local user/profile সাধারণত limit-uptime/limit-bytes/shared-users এর মত local limit দেয়; এখানে active গুলো RADIUS-driven।

### 4.3 MikroTik-এ মেয়াদ কীভাবে সেট করা হয় (সাধারণ/প্রাসঙ্গিক উপায়)
- **RADIUS দিয়ে (এই router-এর বর্তমান পদ্ধতি):** RADIUS/billing সার্ভারে user/package validity সেট করুন; RADIUS Access-Accept-এ `Session-Timeout` (seconds) পাঠান। প্রয়োজনে `Idle-Timeout`, `Acct-Interim-Interval` ইত্যাদি attribute ও পাঠানো যায়। MikroTik-এ শুধু `use-radius=yes` + radius server ঠিক থাকলেই হবে।
- **Local MikroTik user দিয়ে (RADIUS না ব্যবহার করলে):** `/ip hotspot user` এ `limit-uptime` সেট করা যায় (যেমন 1d, 7d, 30d)। সেই সময় শেষ হলে local user আর login করতে পারবে না/limit পাবে। উদাহরণ: `/ip hotspot user add name=AA:BB:CC:DD:EE:FF password=AA:BB:CC:DD:EE:FF limit-uptime=30d`। (এটা শুধু উদাহরণ; এই রিপোর্টে কোনো পরিবর্তন করা হয়নি।)
- **User profile দিয়েও local limit:** `/ip hotspot user profile` বা `/ip hotspot user`-এর profile/limit ব্যবহার করা যায়; তবে RADIUS Accept attributes অনেক ক্ষেত্রে runtime limit নির্ধারণে প্রাধান্য পায়।

## 5) Active user list (live) — MAC + username + session info

নোট: Hotspot MAC-auth (`mac-as-username-and-password`) মোডে **username = MAC address**। Local DB-তে password-ও একই MAC ছিল (disabled entry)। Active session টেবিলে password দেখায় না; তাই "pass" কলামে local entry থাকলে `MAC-as-password (local entry)` দেখানো হলো, আর local entry না থাকলে `N/A (RADIUS session)`।

| # | Server | Username (Hotspot user) | MAC address | IP address | Login-by | Uptime | Session-time-left (মেয়াদ বাকি) | Local user অবস্থা | Pass (available source) |
|---:|---|---|---|---|---|---:|---:|---|---|
| 1 | hotspot1 | 00:08:22:EC:0E:FC | 00:08:22:EC:0E:FC | 172.16.13.140 | mac | 1h2m58s | 2w2d44m29s | local user DISABLED | MAC-as-password (local entry) |
| 2 | hotspot1 | 02:40:8E:BF:14:C3 | 02:40:8E:BF:14:C3 | 172.16.0.61 | mac | 46m41s | 2w6d3h45m55s | local user DISABLED | MAC-as-password (local entry) |
| 3 | hotspot1 | 06:E1:6B:B6:46:FC | 06:E1:6B:B6:46:FC | 172.16.13.247 | mac | 20h6m15s | 2w5d46m5s | local user DISABLED | MAC-as-password (local entry) |
| 4 | hotspot1 | 0A:9C:96:3F:58:57 | 0A:9C:96:3F:58:57 | 172.16.16.236 | mac | 9h9m33s | 3w23h58m14s | local user DISABLED | MAC-as-password (local entry) |
| 5 | hotspot1 | 0C:20:D3:14:32:8D | 0C:20:D3:14:32:8D | 172.16.18.15 | mac | 1h11s | 1w2d18h49m7s | local user DISABLED | MAC-as-password (local entry) |
| 6 | hotspot1 | 0C:C6:FD:E6:3F:62 | 0C:C6:FD:E6:3F:62 | 172.16.11.132 | mac | 1h6m5s | 3w2d3h25m47s | local user DISABLED | MAC-as-password (local entry) |
| 7 | hotspot1 | 12:B7:93:8E:6D:1F | 12:B7:93:8E:6D:1F | 172.16.14.24 | mac | 20h59m10s | 4d2h2m59s | local user DISABLED | MAC-as-password (local entry) |
| 8 | hotspot1 | 18:D6:1C:8A:FD:6C | 18:D6:1C:8A:FD:6C | 172.16.19.159 | mac | 1h42m33s | 4w1d20h32m41s | local-user নেই | N/A (RADIUS session) |
| 9 | hotspot1 | 18:D7:17:7D:45:81 | 18:D7:17:7D:45:81 | 172.16.13.50 | mac | 1d6h45m35s | 3w2d4h1m2s | local user DISABLED | MAC-as-password (local entry) |
| 10 | hotspot1 | 1A:2A:86:1E:82:25 | 1A:2A:86:1E:82:25 | 172.16.9.14 | mac | 2h1m53s | 2w4d4h25m5s | local user DISABLED | MAC-as-password (local entry) |
| 11 | hotspot1 | 1A:58:37:42:15:01 | 1A:58:37:42:15:01 | 172.16.19.226 | mac | 16m19s | 1h46m27s | local user DISABLED | MAC-as-password (local entry) |
| 12 | hotspot1 | 1A:C3:7D:9A:0D:1B | 1A:C3:7D:9A:0D:1B | 172.16.9.218 | mac | 1h2m57s | 1w2d22h41m27s | local user DISABLED | MAC-as-password (local entry) |
| 13 | hotspot1 | 1E:0E:B1:7A:DE:8E | 1E:0E:B1:7A:DE:8E | 172.16.2.18 | mac | 23h35m44s | 2h34m25s | local user DISABLED | MAC-as-password (local entry) |
| 14 | hotspot1 | 1E:23:66:17:E8:B1 | 1E:23:66:17:E8:B1 | 172.16.15.59 | mac | 1h47m35s | 2w2d21h56m51s | local user DISABLED | MAC-as-password (local entry) |
| 15 | hotspot1 | 1E:A3:55:4B:67:F9 | 1E:A3:55:4B:67:F9 | 172.16.19.122 | mac | 1m13s | 4w1d20h31m45s | local-user নেই | N/A (RADIUS session) |
| 16 | hotspot1 | 20:74:54:F0:5E:51 | 20:74:54:F0:5E:51 | 172.16.13.232 | mac | 1d8h30m58s | 2w1d18h2m1s | local user DISABLED | MAC-as-password (local entry) |
| 17 | hotspot1 | 22:2B:20:FC:3C:5B | 22:2B:20:FC:3C:5B | 172.16.15.159 | mac | 1d8h36m3s | 1d23h55m19s | local user DISABLED | MAC-as-password (local entry) |
| 18 | hotspot1 | 22:E8:AB:57:3A:52 | 22:E8:AB:57:3A:52 | 172.16.19.160 | mac | 1h41m56s | 2w3h12m24s | local user DISABLED | MAC-as-password (local entry) |
| 19 | hotspot1 | 26:50:D1:A0:B3:8A | 26:50:D1:A0:B3:8A | 172.16.19.40 | mac | 1h16m24s | 1w1d3h13m54s | local user DISABLED | MAC-as-password (local entry) |
| 20 | hotspot1 | 28:2A:87:34:78:66 | 28:2A:87:34:78:66 | 172.16.2.143 | mac | 20h8m50s | 3w1d2h36m51s | local user DISABLED | MAC-as-password (local entry) |
| 21 | hotspot1 | 28:3D:E8:01:BA:E7 | 28:3D:E8:01:BA:E7 | 172.16.222.118 | mac | 3h59m21s | 3d23h17m53s | local user DISABLED | MAC-as-password (local entry) |
| 22 | hotspot1 | 2A:F6:5E:91:2B:C7 | 2A:F6:5E:91:2B:C7 | 172.16.13.121 | mac | 1h5m28s | 3w2d2h58m44s | local user DISABLED | MAC-as-password (local entry) |
| 23 | hotspot1 | 32:97:EE:0E:89:1D | 32:97:EE:0E:89:1D | 172.16.19.84 | mac | 1h5m30s | 2w4d21h30m26s | local user DISABLED | MAC-as-password (local entry) |
| 24 | hotspot1 | 32:EA:8D:26:12:EE | 32:EA:8D:26:12:EE | 172.16.15.69 | mac | 2h7m6s | 4w3h27m28s | local user DISABLED | MAC-as-password (local entry) |
| 25 | hotspot1 | 34:B9:8D:81:6C:A4 | 34:B9:8D:81:6C:A4 | 172.16.18.246 | mac | 30m20s | 1w1d5h39m43s | local user DISABLED | MAC-as-password (local entry) |
| 26 | hotspot1 | 38:54:F5:C8:CB:5F | 38:54:F5:C8:CB:5F | 172.16.15.209 | mac | 6h35m27s | 2w2d1h27m43s | local user DISABLED | MAC-as-password (local entry) |
| 27 | hotspot1 | 3C:F0:11:7E:3F:10 | 3C:F0:11:7E:3F:10 | 172.16.19.81 | mac | 1h3m5s | 6d21h34m29s | local-user নেই | N/A (RADIUS session) |
| 28 | hotspot1 | 42:3D:83:CE:4A:6D | 42:3D:83:CE:4A:6D | 172.16.18.183 | mac | 3m57s | 1d19h47m48s | local user DISABLED | MAC-as-password (local entry) |
| 29 | hotspot1 | 42:5C:4B:02:A5:DE | 42:5C:4B:02:A5:DE | 172.16.189.174 | mac | 2d23h19m21s | 2w6d5h30m28s | local user DISABLED | MAC-as-password (local entry) |
| 30 | hotspot1 | 44:66:FC:B6:B1:15 | 44:66:FC:B6:B1:15 | 172.16.1.235 | mac | 1h5m52s | 2w5d4h8m13s | local user DISABLED | MAC-as-password (local entry) |
| 31 | hotspot1 | 46:17:96:B1:64:27 | 46:17:96:B1:64:27 | 172.16.17.110 | mac | 1d1h53m55s | 2w5d5h11m53s | local user DISABLED | MAC-as-password (local entry) |
| 32 | hotspot1 | 46:2B:9D:35:85:03 | 46:2B:9D:35:85:03 | 172.16.19.91 | mac | 30m26s | 3w5d22h42m9s | local user DISABLED | MAC-as-password (local entry) |
| 33 | hotspot1 | 46:F2:38:B5:13:80 | 46:F2:38:B5:13:80 | 172.16.0.158 | mac | 52m37s | 2w2d20h6m31s | local user DISABLED | MAC-as-password (local entry) |
| 34 | hotspot1 | 48:FD:A3:EA:AE:1C | 48:FD:A3:EA:AE:1C | 172.16.17.78 | mac | 1d3h22m20s | 3w3d4h26m48s | local user DISABLED | MAC-as-password (local entry) |
| 35 | hotspot1 | 4A:14:A4:0B:26:2F | 4A:14:A4:0B:26:2F | 172.16.0.176 | mac | 2h51m33s | 2d4h39m56s | local user DISABLED | MAC-as-password (local entry) |
| 36 | hotspot1 | 4C:E0:DB:F6:5B:8C | 4C:E0:DB:F6:5B:8C | 172.16.15.94 | mac | 1d8h37m23s | 3w6d20h50m31s | local user DISABLED | MAC-as-password (local entry) |
| 37 | hotspot1 | 4E:D5:C5:02:23:E8 | 4E:D5:C5:02:23:E8 | 172.16.13.234 | mac | 2h10m5s | 3w2d2h56m6s | local user DISABLED | MAC-as-password (local entry) |
| 38 | hotspot1 | 4E:F1:29:93:DD:DB | 4E:F1:29:93:DD:DB | 172.16.15.51 | mac | 5h13m11s | 3w4d38m55s | local user DISABLED | MAC-as-password (local entry) |
| 39 | hotspot1 | 52:01:34:23:B7:F6 | 52:01:34:23:B7:F6 | 172.16.8.56 | mac | 1h5m56s | 2w5d4h7m50s | local user DISABLED | MAC-as-password (local entry) |
| 40 | hotspot1 | 52:01:34:23:B7:F6 | 52:01:34:23:B7:F6 | 172.16.18.83 | mac | 13m40s | 2w5d4h7m50s | local user DISABLED | MAC-as-password (local entry) |
| 41 | hotspot1 | 52:04:F7:54:C4:94 | 52:04:F7:54:C4:94 | 172.16.0.192 | mac | 28m52s | 6d3h49m10s | local user DISABLED | MAC-as-password (local entry) |
| 42 | hotspot1 | 52:63:75:CD:7E:AF | 52:63:75:CD:7E:AF | 172.16.15.121 | mac | 7h55m29s | 3w23h22m45s | local user DISABLED | MAC-as-password (local entry) |
| 43 | hotspot1 | 54:01:1B:1A:5B:86 | 54:01:1B:1A:5B:86 | 172.16.19.28 | mac | 1h6m19s | 6d2h59m22s | local user DISABLED | MAC-as-password (local entry) |
| 44 | hotspot1 | 56:68:71:3F:92:B8 | 56:68:71:3F:92:B8 | 172.16.0.147 | mac | 3h44m46s | 3w3d2h56m42s | local user DISABLED | MAC-as-password (local entry) |
| 45 | hotspot1 | 56:AF:1E:21:F0:E0 | 56:AF:1E:21:F0:E0 | 172.16.0.164 | mac | 9h49m31s | 3w2d1h40m51s | local user DISABLED | MAC-as-password (local entry) |
| 46 | hotspot1 | 56:B7:0D:D6:91:82 | 56:B7:0D:D6:91:82 | 172.16.17.157 | mac | 3h52m33s | 3w23h42s | local user DISABLED | MAC-as-password (local entry) |
| 47 | hotspot1 | 5A:38:E2:40:56:0A | 5A:38:E2:40:56:0A | 172.16.15.202 | mac | 1d8h34m41s | 5h29m8s | local user DISABLED | MAC-as-password (local entry) |
| 48 | hotspot1 | 5A:46:0F:D7:FE:0D | 5A:46:0F:D7:FE:0D | 172.16.19.23 | mac | 1h4m51s | 2w5d4h9m24s | local user DISABLED | MAC-as-password (local entry) |
| 49 | hotspot1 | 5E:BB:3A:39:85:3F | 5E:BB:3A:39:85:3F | 172.16.11.208 | mac | 20h19m21s | 1w40m28s | local user DISABLED | MAC-as-password (local entry) |
| 50 | hotspot1 | 66:1D:38:83:80:FA | 66:1D:38:83:80:FA | 172.16.2.90 | mac | 1h4m17s | 3w5d19h10m23s | local user DISABLED | MAC-as-password (local entry) |
| 51 | hotspot1 | 66:C3:EA:81:A8:7B | 66:C3:EA:81:A8:7B | 172.16.19.67 | mac | 55m13s | 1d3h35m5s | local user DISABLED | MAC-as-password (local entry) |
| 52 | hotspot1 | 66:C8:4D:69:1E:0C | 66:C8:4D:69:1E:0C | 172.16.8.237 | mac | 2h47m34s | 1d1h57m32s | local user DISABLED | MAC-as-password (local entry) |
| 53 | hotspot1 | 66:DF:5D:F2:69:97 | 66:DF:5D:F2:69:97 | 172.16.19.154 | mac | 32m | 3w1d2h3m8s | local user DISABLED | MAC-as-password (local entry) |
| 54 | hotspot1 | 66:F0:0D:E4:38:C7 | 66:F0:0D:E4:38:C7 | 172.16.0.109 | mac | 1d2h34m22s | 2w2d20h18m8s | local user DISABLED | MAC-as-password (local entry) |
| 55 | hotspot1 | 68:8F:C9:F2:10:0E | 68:8F:C9:F2:10:0E | 172.16.10.71 | mac | 8h42m1s | 2w7h3m27s | local user DISABLED | MAC-as-password (local entry) |
| 56 | hotspot1 | 68:EC:C5:8C:32:05 | 68:EC:C5:8C:32:05 | 172.16.17.168 | mac | 2h6m14s | 6d45m41s | local user DISABLED | MAC-as-password (local entry) |
| 57 | hotspot1 | 6E:86:0A:DE:6B:9B | 6E:86:0A:DE:6B:9B | 172.16.6.82 | mac | 18h29m20s | 3w2d18h47m16s | local user DISABLED | MAC-as-password (local entry) |
| 58 | hotspot1 | 6E:A5:F4:AA:FC:05 | 6E:A5:F4:AA:FC:05 | 172.16.19.155 | mac | 3m13s | 1w1d22h25m42s | local user DISABLED | MAC-as-password (local entry) |
| 59 | hotspot1 | 70:B7:AA:D8:DA:03 | 70:B7:AA:D8:DA:03 | 172.16.11.204 | mac | 37m7s | 2w19h10m52s | local user DISABLED | MAC-as-password (local entry) |
| 60 | hotspot1 | 72:29:C8:AF:5D:93 | 72:29:C8:AF:5D:93 | 172.16.15.190 | mac | 21m33s | 3w3d6h29m58s | local user DISABLED | MAC-as-password (local entry) |
| 61 | hotspot1 | 76:69:B0:F0:1F:96 | 76:69:B0:F0:1F:96 | 172.16.18.172 | mac | 6h21m22s | 4w3h52m1s | local user DISABLED | MAC-as-password (local entry) |
| 62 | hotspot1 | 76:AA:18:6C:9E:1B | 76:AA:18:6C:9E:1B | 172.16.3.137 | mac | 1w11h38m35s | 3w1d2h4m15s | local user DISABLED | MAC-as-password (local entry) |
| 63 | hotspot1 | 7A:41:12:77:77:ED | 7A:41:12:77:77:ED | 172.16.19.63 | mac | 1h4m40s | 1w3d4h3m54s | local user DISABLED | MAC-as-password (local entry) |
| 64 | hotspot1 | 7A:C4:EA:95:3C:00 | 7A:C4:EA:95:3C:00 | 172.16.13.170 | mac | 23h40m22s | 2w6d2h25m6s | local user DISABLED | MAC-as-password (local entry) |
| 65 | hotspot1 | 7E:44:B3:EC:59:C7 | 7E:44:B3:EC:59:C7 | 172.16.15.204 | mac | 26m | 3w2d19h45m39s | local user DISABLED | MAC-as-password (local entry) |
| 66 | hotspot1 | 7E:47:97:7E:66:74 | 7E:47:97:7E:66:74 | 172.16.15.91 | mac | 2h22m9s | 4d2h3m25s | local user DISABLED | MAC-as-password (local entry) |
| 67 | hotspot1 | 7E:7C:30:42:27:19 | 7E:7C:30:42:27:19 | 172.16.0.172 | mac | 23h40m57s | 1w6d5h17m15s | local user DISABLED | MAC-as-password (local entry) |
| 68 | hotspot1 | 84:93:EC:9D:83:7C | 84:93:EC:9D:83:7C | 172.16.19.153 | mac | 1h47m13s | 3w6d21h13m43s | local user DISABLED | MAC-as-password (local entry) |
| 69 | hotspot1 | 84:E9:C1:A0:D1:51 | 84:E9:C1:A0:D1:51 | 172.16.14.130 | mac | 5h7m7s | 1d16h29m24s | local user DISABLED | MAC-as-password (local entry) |
| 70 | hotspot1 | 86:49:F4:DA:22:4E | 86:49:F4:DA:22:4E | 172.16.19.213 | mac | 7m22s | 4w6h11m21s | local user DISABLED | MAC-as-password (local entry) |
| 71 | hotspot1 | 86:7B:9E:68:36:4B | 86:7B:9E:68:36:4B | 172.16.19.144 | mac | 3m49s | 4h2m38s | local user DISABLED | MAC-as-password (local entry) |
| 72 | hotspot1 | 8A:0D:79:1E:62:7A | 8A:0D:79:1E:62:7A | 172.16.19.103 | mac | 3h3m35s | 1w1d2h3m54s | local user DISABLED | MAC-as-password (local entry) |
| 73 | hotspot1 | 8A:65:4C:A4:29:C8 | 8A:65:4C:A4:29:C8 | 172.16.10.200 | mac | 10h17m32s | 3w5d3h11m23s | local user DISABLED | MAC-as-password (local entry) |
| 74 | hotspot1 | 8A:6C:1D:4D:90:4C | 8A:6C:1D:4D:90:4C | 172.16.18.220 | mac | 1h41m16s | 4w1d17h56m57s | local-user নেই | N/A (RADIUS session) |
| 75 | hotspot1 | 94:2D:DC:0A:17:6A | 94:2D:DC:0A:17:6A | 172.16.0.148 | mac | 23h38m30s | 4d4h51m24s | local user DISABLED | MAC-as-password (local entry) |
| 76 | hotspot1 | 96:D7:DF:45:CA:97 | 96:D7:DF:45:CA:97 | 172.16.2.168 | mac | 18m26s | 3w2d3h32m19s | local user DISABLED | MAC-as-password (local entry) |
| 77 | hotspot1 | 96:E0:7E:46:10:23 | 96:E0:7E:46:10:23 | 172.16.18.227 | mac | 1h8m22s | 2w5d4h17m50s | local user DISABLED | MAC-as-password (local entry) |
| 78 | hotspot1 | 9A:1C:46:64:45:17 | 9A:1C:46:64:45:17 | 172.16.19.145 | mac | 1h5m59s | 2w6d2h44m35s | local user DISABLED | MAC-as-password (local entry) |
| 79 | hotspot1 | 9A:23:23:4B:D3:1F | 9A:23:23:4B:D3:1F | 172.16.19.241 | mac | 3m18s | 3w5d52m12s | local user DISABLED | MAC-as-password (local entry) |
| 80 | hotspot1 | 9A:71:05:5E:A4:E8 | 9A:71:05:5E:A4:E8 | 172.16.17.253 | mac | 6m12s | 1w2d2h52m17s | local user DISABLED | MAC-as-password (local entry) |
| 81 | hotspot1 | 9E:34:65:B5:11:A0 | 9E:34:65:B5:11:A0 | 172.16.15.117 | mac | 42s | 3w3d1h44m43s | local user DISABLED | MAC-as-password (local entry) |
| 82 | hotspot1 | 9E:66:63:AE:12:EE | 9E:66:63:AE:12:EE | 172.16.0.73 | mac | 24m46s | 3w4d2h7m42s | local user DISABLED | MAC-as-password (local entry) |
| 83 | hotspot1 | 9E:72:10:12:F5:CC | 9E:72:10:12:F5:CC | 172.16.13.221 | mac | 1d42m55s | 2w4d2h1m9s | local user DISABLED | MAC-as-password (local entry) |
| 84 | hotspot1 | 9E:E8:6C:48:26:6E | 9E:E8:6C:48:26:6E | 172.16.19.116 | mac | 17m42s | 2w3h19m57s | local user DISABLED | MAC-as-password (local entry) |
| 85 | hotspot1 | A2:48:4B:16:31:34 | A2:48:4B:16:31:34 | 172.16.8.32 | mac | 38m46s | 3w23h23m52s | local user DISABLED | MAC-as-password (local entry) |
| 86 | hotspot1 | A6:E0:24:CC:E7:1C | A6:E0:24:CC:E7:1C | 172.16.19.204 | mac | 56m46s | 2w20h53m19s | local user DISABLED | MAC-as-password (local entry) |
| 87 | hotspot1 | A6:F8:47:AB:3C:78 | A6:F8:47:AB:3C:78 | 172.16.19.212 | mac | 42m31s | 3w2d20h4m56s | local user DISABLED | MAC-as-password (local entry) |
| 88 | hotspot1 | AA:98:B1:CC:F4:FD | AA:98:B1:CC:F4:FD | 172.16.0.168 | mac | 1d6h43m13s | 3w2d4h30s | local user DISABLED | MAC-as-password (local entry) |
| 89 | hotspot1 | AA:B9:AE:49:05:2F | AA:B9:AE:49:05:2F | 172.16.15.143 | mac | 58m36s | 5d6h45m51s | local user DISABLED | MAC-as-password (local entry) |
| 90 | hotspot1 | AE:94:14:B9:9B:58 | AE:94:14:B9:9B:58 | 172.16.8.78 | mac | 3h56m33s | 3w2d3h5m28s | local user DISABLED | MAC-as-password (local entry) |
| 91 | hotspot1 | B2:83:31:92:63:D5 | B2:83:31:92:63:D5 | 172.16.5.189 | mac | 23h40m30s | 1w2d2h19m5s | local user DISABLED | MAC-as-password (local entry) |
| 92 | hotspot1 | B8:CC:5F:CE:0F:2C | B8:CC:5F:CE:0F:2C | 172.16.0.105 | mac | 1h6m29s | 1w1d4h55m54s | local user DISABLED | MAC-as-password (local entry) |
| 93 | hotspot1 | BA:F2:E7:85:81:52 | BA:F2:E7:85:81:52 | 172.16.12.81 | mac | 4h2m32s | 2w5d5h46m29s | local user DISABLED | MAC-as-password (local entry) |
| 94 | hotspot1 | BC:6A:D1:2B:44:B4 | BC:6A:D1:2B:44:B4 | 172.16.14.150 | mac | 2h18m15s | 2w6d5h31m19s | local user DISABLED | MAC-as-password (local entry) |
| 95 | hotspot1 | BC:AD:AE:41:75:17 | BC:AD:AE:41:75:17 | 172.16.11.176 | mac | 1h11m15s | 1w5d23h52m15s | local user DISABLED | MAC-as-password (local entry) |
| 96 | hotspot1 | C0:8A:CD:D6:3C:42 | C0:8A:CD:D6:3C:42 | 172.16.19.138 | mac | 2h13m36s | 1d33m51s | local user DISABLED | MAC-as-password (local entry) |
| 97 | hotspot1 | C2:4A:E4:5B:4A:82 | C2:4A:E4:5B:4A:82 | 172.16.19.86 | mac | 3h29m11s | 2w16h59m39s | local user DISABLED | MAC-as-password (local entry) |
| 98 | hotspot1 | C4:7D:9F:D1:C5:5D | C4:7D:9F:D1:C5:5D | 172.16.6.239 | mac | 20h19m37s | 3w2d45m54s | local user DISABLED | MAC-as-password (local entry) |
| 99 | hotspot1 | C6:05:38:BB:DE:94 | C6:05:38:BB:DE:94 | 172.16.19.166 | mac | 1h37m22s | 3w1d2h41m5s | local user DISABLED | MAC-as-password (local entry) |
| 100 | hotspot1 | C8:1E:C2:69:DA:5E | C8:1E:C2:69:DA:5E | 172.16.11.161 | mac | 1h4m41s | 3w5d51m46s | local user DISABLED | MAC-as-password (local entry) |
| 101 | hotspot1 | CA:73:BD:FB:43:FC | CA:73:BD:FB:43:FC | 172.16.18.232 | mac | 1h37m5s | 4w1d18h54s | local-user নেই | N/A (RADIUS session) |
| 102 | hotspot1 | CE:08:53:82:A8:06 | CE:08:53:82:A8:06 | 172.16.19.196 | mac | 1h4m44s | 20h32m31s | local user DISABLED | MAC-as-password (local entry) |
| 103 | hotspot1 | D2:44:F6:18:BF:3B | D2:44:F6:18:BF:3B | 172.16.19.133 | mac | 2h31m6s | 3w2d4h45s | local-user নেই | N/A (RADIUS session) |
| 104 | hotspot1 | D6:0C:C3:54:1E:69 | D6:0C:C3:54:1E:69 | 172.16.13.230 | mac | 4h53m7s | 3d58m4s | local user DISABLED | MAC-as-password (local entry) |
| 105 | hotspot1 | D6:81:89:80:4D:84 | D6:81:89:80:4D:84 | 172.16.11.89 | mac | 1h6m25s | 3w5d19h9m47s | local user DISABLED | MAC-as-password (local entry) |
| 106 | hotspot1 | D6:BF:A6:B1:66:67 | D6:BF:A6:B1:66:67 | 172.16.8.220 | mac | 2h6m19s | 1w3d4h51s | local user DISABLED | MAC-as-password (local entry) |
| 107 | hotspot1 | D8:A3:15:91:B4:AF | D8:A3:15:91:B4:AF | 172.16.6.73 | mac | 23h36m24s | 1w1d3h25s | local user DISABLED | MAC-as-password (local entry) |
| 108 | hotspot1 | DA:52:25:56:1D:9E | DA:52:25:56:1D:9E | 172.16.19.149 | mac | 1h51m55s | 2w1d2h1m15s | local user DISABLED | MAC-as-password (local entry) |
| 109 | hotspot1 | DA:D3:40:4C:61:8B | DA:D3:40:4C:61:8B | 172.16.5.192 | mac | 2m3s | 3w5h32m13s | local user DISABLED | MAC-as-password (local entry) |
| 110 | hotspot1 | E2:B0:3E:64:3E:6C | E2:B0:3E:64:3E:6C | 172.16.14.137 | mac | 3h54m22s | 1w1d22h28m31s | local user DISABLED | MAC-as-password (local entry) |
| 111 | hotspot1 | E2:F4:9F:D6:FD:39 | E2:F4:9F:D6:FD:39 | 172.16.11.206 | mac | 8h53m36s | 3w5d22h26m58s | local user DISABLED | MAC-as-password (local entry) |
| 112 | hotspot1 | E4:84:D3:82:82:A0 | E4:84:D3:82:82:A0 | 172.16.19.128 | mac | 17m13s | 3w5d5h39m39s | local user DISABLED | MAC-as-password (local entry) |
| 113 | hotspot1 | E6:04:EB:91:BD:94 | E6:04:EB:91:BD:94 | 172.16.0.153 | mac | 23h40m51s | 1w6d5h16m40s | local user DISABLED | MAC-as-password (local entry) |
| 114 | hotspot1 | E6:B8:91:92:92:24 | E6:B8:91:92:92:24 | 172.16.19.26 | mac | 4m48s | 2w1d2h20m48s | local user DISABLED | MAC-as-password (local entry) |
| 115 | hotspot1 | E6:CD:61:9C:77:AA | E6:CD:61:9C:77:AA | 172.16.4.189 | mac | 21h26m57s | 1w3d4h1m9s | local user DISABLED | MAC-as-password (local entry) |
| 116 | hotspot1 | E6:E7:58:6F:37:0E | E6:E7:58:6F:37:0E | 172.16.0.167 | mac | 23h40m55s | 1w6d5h16m56s | local user DISABLED | MAC-as-password (local entry) |
| 117 | hotspot1 | EE:7C:BC:D2:F0:B2 | EE:7C:BC:D2:F0:B2 | 172.16.19.93 | mac | 3h20m43s | 1d22h33m31s | local user DISABLED | MAC-as-password (local entry) |
| 118 | hotspot1 | F2:58:0C:9A:27:AA | F2:58:0C:9A:27:AA | 172.16.13.64 | mac | 1h6m17s | 3w5d19h48m7s | local user DISABLED | MAC-as-password (local entry) |
| 119 | hotspot1 | FA:F5:F2:FB:28:C0 | FA:F5:F2:FB:28:C0 | 172.16.19.219 | mac | 25m21s | 2w1d5h8m4s | local user DISABLED | MAC-as-password (local entry) |
| 120 | hs-ether4-hot-Router | 02:62:FD:60:B4:B3 | 02:62:FD:60:B4:B3 | 192.168.80.97 | mac | 1h57m21s | 4w1d21h35m53s | local-user নেই | N/A (RADIUS session) |
| 121 | hs-ether4-hot-Router | 0E:EA:CF:DF:3E:69 | 0E:EA:CF:DF:3E:69 | 192.168.80.167 | mac | 30m17s | 3w1d2h11m46s | local user DISABLED | MAC-as-password (local entry) |
| 122 | hs-ether4-hot-Router | 1E:80:F5:54:2E:19 | 1E:80:F5:54:2E:19 | 192.168.80.30 | mac | 2m47s | 3h17m10s | local user DISABLED | MAC-as-password (local entry) |
| 123 | hs-ether4-hot-Router | 4E:0A:67:F3:DA:55 | 4E:0A:67:F3:DA:55 | 192.168.80.153 | mac | 1h20m32s | 2w3d6h8m45s | local user DISABLED | MAC-as-password (local entry) |
| 124 | hs-ether4-hot-Router | 6E:E7:A3:C1:6E:BD | 6E:E7:A3:C1:6E:BD | 192.168.80.133 | mac | 1h8m21s | 2w3d58m15s | local user DISABLED | MAC-as-password (local entry) |
| 125 | hs-ether4-hot-Router | 88:1C:95:AC:79:CE | 88:1C:95:AC:79:CE | 192.168.80.139 | mac | 1h5m29s | 3w2d20h17m20s | local user DISABLED | MAC-as-password (local entry) |
| 126 | hs-ether4-hot-Router | A6:7B:F9:86:8C:C5 | A6:7B:F9:86:8C:C5 | 192.168.80.125 | mac | 1h18m59s | 3w1d4h26m25s | local user DISABLED | MAC-as-password (local entry) |
| 127 | hs-ether4-hot-Router | B2:68:FF:15:51:3C | B2:68:FF:15:51:3C | 192.168.80.124 | mac | 5h18m25s | 2w1d20h27m15s | local user DISABLED | MAC-as-password (local entry) |
| 128 | hs-ether4-hot-Router | BA:23:E6:B0:6E:C2 | BA:23:E6:B0:6E:C2 | 192.168.80.191 | mac | 5m28s | 3w3h9m11s | local user DISABLED | MAC-as-password (local entry) |
| 129 | hs-ether4-hot-Router | C6:3B:60:B1:91:BE | C6:3B:60:B1:91:BE | 192.168.80.37 | mac | 48m19s | 6d17h58m14s | local user DISABLED | MAC-as-password (local entry) |
| 130 | hs-ether4-hot-Router | CE:73:A3:16:0D:91 | CE:73:A3:16:0D:91 | 192.168.80.46 | mac | 6h47m26s | 2w1d3h52m15s | local user DISABLED | MAC-as-password (local entry) |
| 131 | hs-ether4-hot-Router | DA:D8:D1:9C:1D:A3 | DA:D8:D1:9C:1D:A3 | 192.168.80.109 | mac | 5h35m21s | 3w3d23h18m16s | local user DISABLED | MAC-as-password (local entry) |
| 132 | hs-ether4-hot-Router | FE:F0:EB:71:8A:49 | FE:F0:EB:71:8A:49 | 192.168.80.162 | mac | 6m46s | 3w2d33m16s | local user DISABLED | MAC-as-password (local entry) |

## 6) Active-এ নেই এমন local Hotspot user list (আলাদা)

নিচে local `/ip hotspot user` DB-এর সেই user-গুলো (সবগুলোই disabled) যাদের এখনকার active session তালিকায় দেখা যায়নি। (এগুলো local MAC-user entry; password = MAC-as-password প্যাটার্ন।)

| # | Server scope | Username | Password (local entry, MAC-as-password) | Profile | বর্তমানে active? |
|---:|---|---|---|---|---|
| 1 | all | 00:08:22:EC:0E:FC | 00:08:22:EC:0E:FC | default | YES (active now) |
| 2 | all | 00:1E:A6:20:06:AD | 00:1E:A6:20:06:AD | default | NO |
| 3 | all | 00:CB:B4:66:3B:DB | 00:CB:B4:66:3B:DB | default | NO |
| 4 | all | 00:CE:30:57:CB:4B | 00:CE:30:57:CB:4B | default | NO |
| 5 | all | 02:40:8E:BF:14:C3 | 02:40:8E:BF:14:C3 | default | YES (active now) |
| 6 | all | 02:4C:F5:DF:78:76 | 02:4C:F5:DF:78:76 | default | NO |
| 7 | all | 02:A4:AB:48:08:33 | 02:A4:AB:48:08:33 | default | NO |
| 8 | all | 02:E2:6E:0B:36:42 | 02:E2:6E:0B:36:42 | default | NO |
| 9 | all | 06:4F:47:51:B5:B3 | 06:4F:47:51:B5:B3 | default | NO |
| 10 | all | 06:E1:6B:B6:46:FC | 06:E1:6B:B6:46:FC | default | YES (active now) |
| 11 | all | 08:7F:98:02:DF:E9 | 08:7F:98:02:DF:E9 | default | NO |
| 12 | all | 0A:47:07:81:01:A6 | 0A:47:07:81:01:A6 | default | NO |
| 13 | all | 0A:67:51:68:65:2F | 0A:67:51:68:65:2F | default | NO |
| 14 | all | 0A:9C:96:3F:58:57 | 0A:9C:96:3F:58:57 | default | YES (active now) |
| 15 | all | 0A:E3:81:E2:3E:83 | 0A:E3:81:E2:3E:83 | default | NO |
| 16 | all | 0C:20:D3:14:32:8D | 0C:20:D3:14:32:8D | default | YES (active now) |
| 17 | all | 0C:BD:75:82:D9:7F | 0C:BD:75:82:D9:7F | default | NO |
| 18 | all | 0C:C6:FD:E6:3F:62 | 0C:C6:FD:E6:3F:62 | default | YES (active now) |
| 19 | all | 0C:F3:46:E8:03:37 | 0C:F3:46:E8:03:37 | default | NO |
| 20 | all | 0E:0D:42:18:12:11 | 0E:0D:42:18:12:11 | default | NO |
| 21 | all | 0E:B1:4C:07:02:81 | 0E:B1:4C:07:02:81 | default | NO |
| 22 | all | 0E:B5:E5:EF:25:DF | 0E:B5:E5:EF:25:DF | default | NO |
| 23 | all | 0E:EA:CF:DF:3E:69 | 0E:EA:CF:DF:3E:69 | default | YES (active now) |
| 24 | all | 12:97:BC:6D:99:38 | 12:97:BC:6D:99:38 | default | NO |
| 25 | all | 12:B2:17:EF:11:C9 | 12:B2:17:EF:11:C9 | default | NO |
| 26 | all | 12:B7:93:8E:6D:1F | 12:B7:93:8E:6D:1F | default | YES (active now) |
| 27 | all | 14:B2:E5:5E:E1:EA | 14:B2:E5:5E:E1:EA | default | NO |
| 28 | all | 16:EC:4B:C5:19:A8 | 16:EC:4B:C5:19:A8 | default | NO |
| 29 | all | 18:02:AE:C6:B6:49 | 18:02:AE:C6:B6:49 | default | NO |
| 30 | all | 18:D7:17:7D:45:81 | 18:D7:17:7D:45:81 | default | YES (active now) |
| 31 | all | 1A:2A:86:1E:82:25 | 1A:2A:86:1E:82:25 | default | YES (active now) |
| 32 | all | 1A:3D:E8:4D:A4:3B | 1A:3D:E8:4D:A4:3B | default | NO |
| 33 | all | 1A:58:37:42:15:01 | 1A:58:37:42:15:01 | default | YES (active now) |
| 34 | all | 1A:C3:7D:9A:0D:1B | 1A:C3:7D:9A:0D:1B | default | YES (active now) |
| 35 | all | 1E:0E:29:C7:62:30 | 1E:0E:29:C7:62:30 | default | NO |
| 36 | all | 1E:0E:B1:7A:DE:8E | 1E:0E:B1:7A:DE:8E | default | YES (active now) |
| 37 | all | 1E:23:66:17:E8:B1 | 1E:23:66:17:E8:B1 | default | YES (active now) |
| 38 | all | 1E:6E:D0:FA:74:A6 | 1E:6E:D0:FA:74:A6 | default | NO |
| 39 | all | 1E:80:F5:54:2E:19 | 1E:80:F5:54:2E:19 | default | YES (active now) |
| 40 | all | 1E:C3:BB:95:4D:98 | 1E:C3:BB:95:4D:98 | default | NO |
| 41 | all | 20:34:62:FF:38:5E | 20:34:62:FF:38:5E | default | NO |
| 42 | all | 20:74:54:F0:5E:51 | 20:74:54:F0:5E:51 | default | YES (active now) |
| 43 | all | 22:2B:20:FC:3C:5B | 22:2B:20:FC:3C:5B | default | YES (active now) |
| 44 | all | 22:2D:ED:F6:EA:4F | 22:2D:ED:F6:EA:4F | default | NO |
| 45 | all | 22:E8:AB:57:3A:52 | 22:E8:AB:57:3A:52 | default | YES (active now) |
| 46 | all | 22:E9:2A:6F:82:17 | 22:E9:2A:6F:82:17 | default | NO |
| 47 | all | 22:EE:13:B7:66:78 | 22:EE:13:B7:66:78 | default | NO |
| 48 | all | 24:23:61:82:34:73 | 24:23:61:82:34:73 | default | NO |
| 49 | all | 26:08:BC:B3:4B:A4 | 26:08:BC:B3:4B:A4 | default | NO |
| 50 | all | 26:39:5E:08:DB:C8 | 26:39:5E:08:DB:C8 | default | NO |
| 51 | all | 26:50:D1:A0:B3:8A | 26:50:D1:A0:B3:8A | default | YES (active now) |
| 52 | all | 26:DB:79:E4:10:D3 | 26:DB:79:E4:10:D3 | default | NO |
| 53 | all | 28:2A:87:34:78:66 | 28:2A:87:34:78:66 | default | YES (active now) |
| 54 | all | 28:3D:E8:01:BA:E7 | 28:3D:E8:01:BA:E7 | default | YES (active now) |
| 55 | all | 2A:41:36:8F:D2:6C | 2A:41:36:8F:D2:6C | default | NO |
| 56 | all | 2A:F6:5E:91:2B:C7 | 2A:F6:5E:91:2B:C7 | default | YES (active now) |
| 57 | all | 2E:7C:17:EB:F6:FB | 2E:7C:17:EB:F6:FB | default | NO |
| 58 | all | 32:25:50:80:02:5B | 32:25:50:80:02:5B | default | NO |
| 59 | all | 32:25:C0:B7:EF:49 | 32:25:C0:B7:EF:49 | default | NO |
| 60 | all | 32:58:E1:B1:AC:F4 | 32:58:E1:B1:AC:F4 | default | NO |
| 61 | all | 32:97:EE:0E:89:1D | 32:97:EE:0E:89:1D | default | YES (active now) |
| 62 | all | 32:EA:8D:26:12:EE | 32:EA:8D:26:12:EE | default | YES (active now) |
| 63 | all | 32:FC:38:71:A8:F1 | 32:FC:38:71:A8:F1 | default | NO |
| 64 | all | 34:B9:8D:81:6C:A4 | 34:B9:8D:81:6C:A4 | default | YES (active now) |
| 65 | all | 36:29:25:82:34:C5 | 36:29:25:82:34:C5 | default | NO |
| 66 | all | 36:BC:AC:25:45:AD | 36:BC:AC:25:45:AD | default | NO |
| 67 | all | 36:F4:81:FE:F2:13 | 36:F4:81:FE:F2:13 | default | NO |
| 68 | all | 38:54:F5:C8:CB:5F | 38:54:F5:C8:CB:5F | default | YES (active now) |
| 69 | all | 3A:0E:F8:88:78:66 | 3A:0E:F8:88:78:66 | default | NO |
| 70 | all | 3A:3E:F1:10:21:8E | 3A:3E:F1:10:21:8E | default | NO |
| 71 | all | 3C:7A:F0:1F:00:04 | 3C:7A:F0:1F:00:04 | default | NO |
| 72 | all | 3E:00:7F:BB:F7:A4 | 3E:00:7F:BB:F7:A4 | default | NO |
| 73 | all | 3E:3E:48:78:BB:62 | 3E:3E:48:78:BB:62 | default | NO |
| 74 | all | 3E:FD:BD:87:EE:FA | 3E:FD:BD:87:EE:FA | default | NO |
| 75 | all | 42:0E:15:CC:8E:D1 | 42:0E:15:CC:8E:D1 | default | NO |
| 76 | all | 42:2C:E0:47:85:B6 | 42:2C:E0:47:85:B6 | default | NO |
| 77 | all | 42:30:C1:40:74:8F | 42:30:C1:40:74:8F | default | NO |
| 78 | all | 42:3D:83:CE:4A:6D | 42:3D:83:CE:4A:6D | default | YES (active now) |
| 79 | all | 42:5C:4B:02:A5:DE | 42:5C:4B:02:A5:DE | default | YES (active now) |
| 80 | all | 42:98:82:55:5B:B5 | 42:98:82:55:5B:B5 | default | NO |
| 81 | all | 44:66:FC:B6:B1:15 | 44:66:FC:B6:B1:15 | default | YES (active now) |
| 82 | all | 46:17:96:B1:64:27 | 46:17:96:B1:64:27 | default | YES (active now) |
| 83 | all | 46:2B:9D:35:85:03 | 46:2B:9D:35:85:03 | default | YES (active now) |
| 84 | all | 46:50:58:04:F4:BC | 46:50:58:04:F4:BC | default | NO |
| 85 | all | 46:7E:24:42:C6:EB | 46:7E:24:42:C6:EB | default | NO |
| 86 | all | 46:81:3F:91:1F:8A | 46:81:3F:91:1F:8A | default | NO |
| 87 | all | 46:A7:15:D6:91:AE | 46:A7:15:D6:91:AE | default | NO |
| 88 | all | 46:F2:38:B5:13:80 | 46:F2:38:B5:13:80 | default | YES (active now) |
| 89 | all | 48:FD:A3:EA:AE:1C | 48:FD:A3:EA:AE:1C | default | YES (active now) |
| 90 | all | 4A:14:A4:0B:26:2F | 4A:14:A4:0B:26:2F | default | YES (active now) |
| 91 | all | 4A:19:79:59:56:AD | 4A:19:79:59:56:AD | default | NO |
| 92 | all | 4A:9F:56:E5:DC:77 | 4A:9F:56:E5:DC:77 | default | NO |
| 93 | all | 4C:E0:DB:F6:5B:8C | 4C:E0:DB:F6:5B:8C | default | YES (active now) |
| 94 | all | 4E:0A:67:F3:DA:55 | 4E:0A:67:F3:DA:55 | default | YES (active now) |
| 95 | all | 4E:30:5E:C6:B3:8D | 4E:30:5E:C6:B3:8D | default | NO |
| 96 | all | 4E:7A:D5:8B:88:8B | 4E:7A:D5:8B:88:8B | default | NO |
| 97 | all | 4E:D5:C5:02:23:E8 | 4E:D5:C5:02:23:E8 | default | YES (active now) |
| 98 | all | 4E:E6:2F:0C:90:6E | 4E:E6:2F:0C:90:6E | default | NO |
| 99 | all | 4E:F1:29:93:DD:DB | 4E:F1:29:93:DD:DB | default | YES (active now) |
| 100 | all | 4E:FB:5F:4B:09:84 | 4E:FB:5F:4B:09:84 | default | NO |
| 101 | all | 52:01:34:23:B7:F6 | 52:01:34:23:B7:F6 | default | YES (active now) |
| 102 | all | 52:04:F7:54:C4:94 | 52:04:F7:54:C4:94 | default | YES (active now) |
| 103 | all | 52:4C:7C:E9:70:70 | 52:4C:7C:E9:70:70 | default | NO |
| 104 | all | 52:59:01:EB:CF:7D | 52:59:01:EB:CF:7D | default | NO |
| 105 | all | 52:63:75:CD:7E:AF | 52:63:75:CD:7E:AF | default | YES (active now) |
| 106 | all | 54:01:1B:1A:5B:86 | 54:01:1B:1A:5B:86 | default | YES (active now) |
| 107 | all | 56:68:71:3F:92:B8 | 56:68:71:3F:92:B8 | default | YES (active now) |
| 108 | all | 56:81:4F:95:3B:EB | 56:81:4F:95:3B:EB | default | NO |
| 109 | all | 56:AF:1E:21:F0:E0 | 56:AF:1E:21:F0:E0 | default | YES (active now) |
| 110 | all | 56:B7:0D:D6:91:82 | 56:B7:0D:D6:91:82 | default | YES (active now) |
| 111 | all | 56:EE:74:4C:CD:92 | 56:EE:74:4C:CD:92 | default | NO |
| 112 | all | 56:FD:E4:13:23:AB | 56:FD:E4:13:23:AB | default | NO |
| 113 | all | 5A:38:E2:40:56:0A | 5A:38:E2:40:56:0A | default | YES (active now) |
| 114 | all | 5A:46:0F:D7:FE:0D | 5A:46:0F:D7:FE:0D | default | YES (active now) |
| 115 | all | 5A:46:DF:23:A3:C9 | 5A:46:DF:23:A3:C9 | default | NO |
| 116 | all | 5E:4E:9F:E8:ED:46 | 5E:4E:9F:E8:ED:46 | default | NO |
| 117 | all | 5E:BB:3A:39:85:3F | 5E:BB:3A:39:85:3F | default | YES (active now) |
| 118 | all | 66:1D:38:83:80:FA | 66:1D:38:83:80:FA | default | YES (active now) |
| 119 | all | 66:C3:EA:81:A8:7B | 66:C3:EA:81:A8:7B | default | YES (active now) |
| 120 | all | 66:C8:4D:69:1E:0C | 66:C8:4D:69:1E:0C | default | YES (active now) |
| 121 | all | 66:DF:5D:F2:69:97 | 66:DF:5D:F2:69:97 | default | YES (active now) |
| 122 | all | 66:F0:0D:E4:38:C7 | 66:F0:0D:E4:38:C7 | default | YES (active now) |
| 123 | all | 68:8F:C9:F2:10:0E | 68:8F:C9:F2:10:0E | default | YES (active now) |
| 124 | all | 68:EC:C5:8C:32:05 | 68:EC:C5:8C:32:05 | default | YES (active now) |
| 125 | all | 6A:20:2A:7E:F9:23 | 6A:20:2A:7E:F9:23 | default | NO |
| 126 | all | 6A:44:DD:D0:C5:0B | 6A:44:DD:D0:C5:0B | default | NO |
| 127 | all | 6A:C9:A0:8B:F3:1F | 6A:C9:A0:8B:F3:1F | default | NO |
| 128 | all | 6A:FF:5D:17:26:87 | 6A:FF:5D:17:26:87 | default | NO |
| 129 | all | 6E:0B:46:82:CC:19 | 6E:0B:46:82:CC:19 | default | NO |
| 130 | all | 6E:51:AD:EC:78:FF | 6E:51:AD:EC:78:FF | default | NO |
| 131 | all | 6E:7F:0F:14:D0:34 | 6E:7F:0F:14:D0:34 | default | NO |
| 132 | all | 6E:86:0A:DE:6B:9B | 6E:86:0A:DE:6B:9B | default | YES (active now) |
| 133 | all | 6E:A5:F4:AA:FC:05 | 6E:A5:F4:AA:FC:05 | default | YES (active now) |
| 134 | all | 6E:D5:DD:7C:85:EF | 6E:D5:DD:7C:85:EF | default | NO |
| 135 | all | 6E:E7:A3:C1:6E:BD | 6E:E7:A3:C1:6E:BD | default | YES (active now) |
| 136 | all | 6E:E8:2D:20:5E:62 | 6E:E8:2D:20:5E:62 | default | NO |
| 137 | all | 70:B7:AA:D8:DA:03 | 70:B7:AA:D8:DA:03 | default | YES (active now) |
| 138 | all | 72:28:68:D0:55:8C | 72:28:68:D0:55:8C | default | NO |
| 139 | all | 72:29:C8:AF:5D:93 | 72:29:C8:AF:5D:93 | default | YES (active now) |
| 140 | all | 72:6F:D9:A6:62:5A | 72:6F:D9:A6:62:5A | default | NO |
| 141 | all | 76:5F:92:0A:CC:E5 | 76:5F:92:0A:CC:E5 | default | NO |
| 142 | all | 76:69:B0:F0:1F:96 | 76:69:B0:F0:1F:96 | default | YES (active now) |
| 143 | all | 76:AA:18:6C:9E:1B | 76:AA:18:6C:9E:1B | default | YES (active now) |
| 144 | all | 7A:41:12:77:77:ED | 7A:41:12:77:77:ED | default | YES (active now) |
| 145 | all | 7A:4C:F8:9F:5D:5C | 7A:4C:F8:9F:5D:5C | default | NO |
| 146 | all | 7A:C4:EA:95:3C:00 | 7A:C4:EA:95:3C:00 | default | YES (active now) |
| 147 | all | 7C:B2:7D:79:88:C6 | 7C:B2:7D:79:88:C6 | default | NO |
| 148 | all | 7E:0D:69:2F:C3:57 | 7E:0D:69:2F:C3:57 | default | NO |
| 149 | all | 7E:20:83:E5:6C:35 | 7E:20:83:E5:6C:35 | default | NO |
| 150 | all | 7E:44:B3:EC:59:C7 | 7E:44:B3:EC:59:C7 | default | YES (active now) |
| 151 | all | 7E:47:97:7E:66:74 | 7E:47:97:7E:66:74 | default | YES (active now) |
| 152 | all | 7E:7C:30:42:27:19 | 7E:7C:30:42:27:19 | default | YES (active now) |
| 153 | all | 7E:9D:0D:69:20:C5 | 7E:9D:0D:69:20:C5 | default | NO |
| 154 | all | 82:45:16:B9:BB:3D | 82:45:16:B9:BB:3D | default | NO |
| 155 | all | 82:9A:F3:79:E0:DD | 82:9A:F3:79:E0:DD | default | NO |
| 156 | all | 82:FB:CA:8C:7E:F9 | 82:FB:CA:8C:7E:F9 | default | NO |
| 157 | all | 84:93:EC:9D:83:7C | 84:93:EC:9D:83:7C | default | YES (active now) |
| 158 | all | 84:E9:C1:A0:D1:51 | 84:E9:C1:A0:D1:51 | default | YES (active now) |
| 159 | all | 86:49:F4:DA:22:4E | 86:49:F4:DA:22:4E | default | YES (active now) |
| 160 | all | 86:53:66:A4:31:4E | 86:53:66:A4:31:4E | default | NO |
| 161 | all | 86:7B:9E:68:36:4B | 86:7B:9E:68:36:4B | default | YES (active now) |
| 162 | all | 86:E9:F3:26:8E:CB | 86:E9:F3:26:8E:CB | default | NO |
| 163 | all | 88:1C:95:AC:79:CE | 88:1C:95:AC:79:CE | default | YES (active now) |
| 164 | all | 88:DB:5B:B6:98:F3 | 88:DB:5B:B6:98:F3 | default | NO |
| 165 | all | 8A:0D:79:1E:62:7A | 8A:0D:79:1E:62:7A | default | YES (active now) |
| 166 | all | 8A:65:4C:A4:29:C8 | 8A:65:4C:A4:29:C8 | default | YES (active now) |
| 167 | all | 8A:6E:1A:68:63:2F | 8A:6E:1A:68:63:2F | default | NO |
| 168 | all | 90:18:7C:2D:F0:72 | 90:18:7C:2D:F0:72 | default | NO |
| 169 | all | 94:2D:DC:0A:17:6A | 94:2D:DC:0A:17:6A | default | YES (active now) |
| 170 | all | 96:08:55:E7:C4:9C | 96:08:55:E7:C4:9C | default | NO |
| 171 | all | 96:5E:22:EB:B8:B2 | 96:5E:22:EB:B8:B2 | default | NO |
| 172 | all | 96:D7:DF:45:CA:97 | 96:D7:DF:45:CA:97 | default | YES (active now) |
| 173 | all | 96:E0:7E:46:10:23 | 96:E0:7E:46:10:23 | default | YES (active now) |
| 174 | all | 96:F6:D4:2A:BD:27 | 96:F6:D4:2A:BD:27 | default | NO |
| 175 | all | 98:B7:1E:A0:AB:DB | 98:B7:1E:A0:AB:DB | default | NO |
| 176 | all | 9A:1C:46:64:45:17 | 9A:1C:46:64:45:17 | default | YES (active now) |
| 177 | all | 9A:23:23:4B:D3:1F | 9A:23:23:4B:D3:1F | default | YES (active now) |
| 178 | all | 9A:52:A5:51:72:60 | 9A:52:A5:51:72:60 | default | NO |
| 179 | all | 9A:66:66:28:6A:2A | 9A:66:66:28:6A:2A | default | NO |
| 180 | all | 9A:71:05:5E:A4:E8 | 9A:71:05:5E:A4:E8 | default | YES (active now) |
| 181 | all | 9A:F3:52:EC:2D:69 | 9A:F3:52:EC:2D:69 | default | NO |
| 182 | all | 9C:2E:A1:2A:4E:BB | 9C:2E:A1:2A:4E:BB | default | NO |
| 183 | all | 9C:5F:5A:89:94:97 | 9C:5F:5A:89:94:97 | default | NO |
| 184 | all | 9E:34:65:B5:11:A0 | 9E:34:65:B5:11:A0 | default | YES (active now) |
| 185 | all | 9E:66:63:AE:12:EE | 9E:66:63:AE:12:EE | default | YES (active now) |
| 186 | all | 9E:72:10:12:F5:CC | 9E:72:10:12:F5:CC | default | YES (active now) |
| 187 | all | 9E:9B:28:A4:E4:C8 | 9E:9B:28:A4:E4:C8 | default | NO |
| 188 | all | 9E:E8:6C:48:26:6E | 9E:E8:6C:48:26:6E | default | YES (active now) |
| 189 | all | 9E:F0:8A:0A:8F:46 | 9E:F0:8A:0A:8F:46 | default | NO |
| 190 | all | A0:6A:E6:75:37:73 | A0:6A:E6:75:37:73 | default | NO |
| 191 | all | A2:0E:16:A2:BD:72 | A2:0E:16:A2:BD:72 | default | NO |
| 192 | all | A2:23:43:50:DF:50 | A2:23:43:50:DF:50 | default | NO |
| 193 | all | A2:48:4B:16:31:34 | A2:48:4B:16:31:34 | default | YES (active now) |
| 194 | all | A2:A7:F2:D2:C4:FA | A2:A7:F2:D2:C4:FA | default | NO |
| 195 | all | A2:F4:AB:AB:E8:C0 | A2:F4:AB:AB:E8:C0 | default | NO |
| 196 | all | A4:D9:90:04:62:D1 | A4:D9:90:04:62:D1 | default | NO |
| 197 | all | A6:74:B0:36:49:AE | A6:74:B0:36:49:AE | default | NO |
| 198 | all | A6:7B:F9:86:8C:C5 | A6:7B:F9:86:8C:C5 | default | YES (active now) |
| 199 | all | A6:E0:24:CC:E7:1C | A6:E0:24:CC:E7:1C | default | YES (active now) |
| 200 | all | A6:F8:47:AB:3C:78 | A6:F8:47:AB:3C:78 | default | YES (active now) |
| 201 | all | AA:98:B1:CC:F4:FD | AA:98:B1:CC:F4:FD | default | YES (active now) |
| 202 | all | AA:B9:AE:49:05:2F | AA:B9:AE:49:05:2F | default | YES (active now) |
| 203 | all | AA:E5:ED:80:90:86 | AA:E5:ED:80:90:86 | default | NO |
| 204 | all | AE:16:26:DA:4D:B4 | AE:16:26:DA:4D:B4 | default | NO |
| 205 | all | AE:1D:A9:FD:85:C2 | AE:1D:A9:FD:85:C2 | default | NO |
| 206 | all | AE:94:14:B9:9B:58 | AE:94:14:B9:9B:58 | default | YES (active now) |
| 207 | all | B2:65:A5:62:D1:B9 | B2:65:A5:62:D1:B9 | default | NO |
| 208 | all | B2:68:FF:15:51:3C | B2:68:FF:15:51:3C | default | YES (active now) |
| 209 | all | B2:83:31:92:63:D5 | B2:83:31:92:63:D5 | default | YES (active now) |
| 210 | all | B2:83:C8:BE:76:E1 | B2:83:C8:BE:76:E1 | default | NO |
| 211 | all | B2:E1:CB:39:CD:97 | B2:E1:CB:39:CD:97 | default | NO |
| 212 | all | B4:2E:99:F3:CD:7C | B4:2E:99:F3:CD:7C | default | NO |
| 213 | all | B4:AD:A3:61:DF:15 | B4:AD:A3:61:DF:15 | default | NO |
| 214 | all | B6:4D:27:95:11:C7 | B6:4D:27:95:11:C7 | default | NO |
| 215 | all | B6:4F:BC:B1:3B:00 | B6:4F:BC:B1:3B:00 | default | NO |
| 216 | all | B6:A8:90:F9:A0:BA | B6:A8:90:F9:A0:BA | default | NO |
| 217 | all | B8:CC:5F:CE:0F:2C | B8:CC:5F:CE:0F:2C | default | YES (active now) |
| 218 | all | BA:23:E6:B0:6E:C2 | BA:23:E6:B0:6E:C2 | default | YES (active now) |
| 219 | all | BA:4B:6A:B1:43:0D | BA:4B:6A:B1:43:0D | default | NO |
| 220 | all | BA:C3:BF:3E:69:CD | BA:C3:BF:3E:69:CD | default | NO |
| 221 | all | BA:F2:E7:85:81:52 | BA:F2:E7:85:81:52 | default | YES (active now) |
| 222 | all | BA:FA:A3:EF:10:F7 | BA:FA:A3:EF:10:F7 | default | NO |
| 223 | all | BC:6A:D1:2B:44:B4 | BC:6A:D1:2B:44:B4 | default | YES (active now) |
| 224 | all | BC:AD:AE:41:75:17 | BC:AD:AE:41:75:17 | default | YES (active now) |
| 225 | all | C0:8A:CD:D6:3C:42 | C0:8A:CD:D6:3C:42 | default | YES (active now) |
| 226 | all | C2:2D:B8:0C:36:30 | C2:2D:B8:0C:36:30 | default | NO |
| 227 | all | C2:4A:E4:5B:4A:82 | C2:4A:E4:5B:4A:82 | default | YES (active now) |
| 228 | all | C2:BA:AC:08:C0:5B | C2:BA:AC:08:C0:5B | default | NO |
| 229 | all | C2:FD:E9:A1:36:1A | C2:FD:E9:A1:36:1A | default | NO |
| 230 | all | C4:7D:9F:D1:C5:5D | C4:7D:9F:D1:C5:5D | default | YES (active now) |
| 231 | all | C6:05:38:BB:DE:94 | C6:05:38:BB:DE:94 | default | YES (active now) |
| 232 | all | C6:3B:60:B1:91:BE | C6:3B:60:B1:91:BE | default | YES (active now) |
| 233 | all | C8:1E:C2:69:DA:5E | C8:1E:C2:69:DA:5E | default | YES (active now) |
| 234 | all | C8:38:70:5E:8F:35 | C8:38:70:5E:8F:35 | default | NO |
| 235 | all | CA:0E:D1:8D:18:55 | CA:0E:D1:8D:18:55 | default | NO |
| 236 | all | CA:38:C4:B5:AC:66 | CA:38:C4:B5:AC:66 | default | NO |
| 237 | all | CE:08:53:82:A8:06 | CE:08:53:82:A8:06 | default | YES (active now) |
| 238 | all | CE:73:A3:16:0D:91 | CE:73:A3:16:0D:91 | default | YES (active now) |
| 239 | all | CE:76:3D:C9:F2:7F | CE:76:3D:C9:F2:7F | default | NO |
| 240 | all | CE:A8:F0:4C:3E:36 | CE:A8:F0:4C:3E:36 | default | NO |
| 241 | all | CE:AB:38:60:B8:03 | CE:AB:38:60:B8:03 | default | NO |
| 242 | all | CE:C9:2C:C5:96:48 | CE:C9:2C:C5:96:48 | default | NO |
| 243 | all | CE:CE:5B:50:29:73 | CE:CE:5B:50:29:73 | default | NO |
| 244 | all | CE:EA:10:D9:41:21 | CE:EA:10:D9:41:21 | default | NO |
| 245 | all | D2:CA:33:50:67:3C | D2:CA:33:50:67:3C | default | NO |
| 246 | all | D6:0C:C3:54:1E:69 | D6:0C:C3:54:1E:69 | default | YES (active now) |
| 247 | all | D6:1F:6D:72:B8:B6 | D6:1F:6D:72:B8:B6 | default | NO |
| 248 | all | D6:81:89:80:4D:84 | D6:81:89:80:4D:84 | default | YES (active now) |
| 249 | all | D6:BF:A6:B1:66:67 | D6:BF:A6:B1:66:67 | default | YES (active now) |
| 250 | all | D8:A3:15:91:B4:AF | D8:A3:15:91:B4:AF | default | YES (active now) |
| 251 | all | DA:52:25:56:1D:9E | DA:52:25:56:1D:9E | default | YES (active now) |
| 252 | all | DA:57:24:45:C0:4E | DA:57:24:45:C0:4E | default | NO |
| 253 | all | DA:9D:45:42:23:7E | DA:9D:45:42:23:7E | default | NO |
| 254 | all | DA:D3:40:4C:61:8B | DA:D3:40:4C:61:8B | default | YES (active now) |
| 255 | all | DA:D8:D1:9C:1D:A3 | DA:D8:D1:9C:1D:A3 | default | YES (active now) |
| 256 | all | DE:2B:20:72:26:44 | DE:2B:20:72:26:44 | default | NO |
| 257 | all | DE:AF:80:B3:9C:F0 | DE:AF:80:B3:9C:F0 | default | NO |
| 258 | all | E2:40:5D:C6:BB:79 | E2:40:5D:C6:BB:79 | default | NO |
| 259 | all | E2:81:55:5F:1E:B1 | E2:81:55:5F:1E:B1 | default | NO |
| 260 | all | E2:A4:0F:D5:A3:09 | E2:A4:0F:D5:A3:09 | default | NO |
| 261 | all | E2:B0:3E:64:3E:6C | E2:B0:3E:64:3E:6C | default | YES (active now) |
| 262 | all | E2:B4:07:EF:F4:F9 | E2:B4:07:EF:F4:F9 | default | NO |
| 263 | all | E2:F4:9F:D6:FD:39 | E2:F4:9F:D6:FD:39 | default | YES (active now) |
| 264 | all | E4:6A:35:3B:26:11 | E4:6A:35:3B:26:11 | default | NO |
| 265 | all | E4:84:D3:82:82:A0 | E4:84:D3:82:82:A0 | default | YES (active now) |
| 266 | all | E6:01:DE:1E:70:70 | E6:01:DE:1E:70:70 | default | NO |
| 267 | all | E6:04:EB:91:BD:94 | E6:04:EB:91:BD:94 | default | YES (active now) |
| 268 | all | E6:22:32:F6:52:74 | E6:22:32:F6:52:74 | default | NO |
| 269 | all | E6:82:9F:02:23:07 | E6:82:9F:02:23:07 | default | NO |
| 270 | all | E6:A0:8A:FD:3A:9F | E6:A0:8A:FD:3A:9F | default | NO |
| 271 | all | E6:A9:DB:F4:D7:68 | E6:A9:DB:F4:D7:68 | default | NO |
| 272 | all | E6:B8:91:92:92:24 | E6:B8:91:92:92:24 | default | YES (active now) |
| 273 | all | E6:B8:BF:8A:AE:71 | E6:B8:BF:8A:AE:71 | default | NO |
| 274 | all | E6:CD:61:9C:77:AA | E6:CD:61:9C:77:AA | default | YES (active now) |
| 275 | all | E6:E7:58:6F:37:0E | E6:E7:58:6F:37:0E | default | YES (active now) |
| 276 | all | E8:5A:8B:2F:98:73 | E8:5A:8B:2F:98:73 | default | NO |
| 277 | all | EA:0A:33:09:71:23 | EA:0A:33:09:71:23 | default | NO |
| 278 | all | EA:44:89:73:CE:D5 | EA:44:89:73:CE:D5 | default | NO |
| 279 | all | EA:56:40:66:6D:3E | EA:56:40:66:6D:3E | default | NO |
| 280 | all | EC:7E:91:5C:EF:FF | EC:7E:91:5C:EF:FF | default | NO |
| 281 | all | EE:2A:30:7E:C8:95 | EE:2A:30:7E:C8:95 | default | NO |
| 282 | all | EE:7C:BC:D2:F0:B2 | EE:7C:BC:D2:F0:B2 | default | YES (active now) |
| 283 | all | F2:1D:A3:C1:B1:B2 | F2:1D:A3:C1:B1:B2 | default | NO |
| 284 | all | F2:24:8A:B7:FC:DD | F2:24:8A:B7:FC:DD | default | NO |
| 285 | all | F2:48:57:2E:C6:BA | F2:48:57:2E:C6:BA | default | NO |
| 286 | all | F2:58:0C:9A:27:AA | F2:58:0C:9A:27:AA | default | YES (active now) |
| 287 | all | F6:66:83:0D:D7:3F | F6:66:83:0D:D7:3F | default | NO |
| 288 | all | F6:6C:C8:62:EB:6B | F6:6C:C8:62:EB:6B | default | NO |
| 289 | all | F6:B0:AE:62:85:86 | F6:B0:AE:62:85:86 | default | NO |
| 290 | all | FA:1C:F6:A7:21:C2 | FA:1C:F6:A7:21:C2 | default | NO |
| 291 | all | FA:7C:E5:D5:57:76 | FA:7C:E5:D5:57:76 | default | NO |
| 292 | all | FA:CE:03:6C:EF:FB | FA:CE:03:6C:EF:FB | default | NO |
| 293 | all | FA:DB:26:19:29:51 | FA:DB:26:19:29:51 | default | NO |
| 294 | all | FA:F5:F2:FB:28:C0 | FA:F5:F2:FB:28:C0 | default | YES (active now) |
| 295 | all | FC:38:82:55:11:84 | FC:38:82:55:11:84 | default | NO |
| 296 | all | FC:D9:6B:C0:FC:05 | FC:D9:6B:C0:FC:05 | default | NO |
| 297 | all | FE:69:73:35:40:2F | FE:69:73:35:40:2F | default | NO |
| 298 | all | FE:F0:EB:71:8A:49 | FE:F0:EB:71:8A:49 | default | YES (active now) |

## 7) Local DB-তে enabled user (তথ্য فقط)

| # | Server scope | Username | Password | Profile | Disabled | Active now? | Comment |
|---:|---|---|---|---|---|---|---|
| 1 | all | default-trial |  |  | false | NO | counters and limits for trial users |

## 8) গুরুত্বপূর্ণ নোট / সীমাবদ্ধতা

- এই রিপোর্টে কোনো router config change করা হয়নি (read-only analysis only)।
- RADIUS secret রিপোর্টে redacted; কোনো credential MEGA/git ফাইলে সেভ করা হয়নি।
- Active session-এ plaintext password সংরক্ষিত/প্রদর্শিত হয় না; local MAC-user entry-র password একই MAC হওয়ায় সেটাই দেখানো হয়েছে। 7টি active session-এর local DB entry ছিল না—তাদের auth/password RADIUS-side।
- কে/কখন disable করেছে তা এই snapshot থেকে prove করা যায় না; বর্তমান অবস্থাই রিপোর্ট করা হয়েছে।
- `wifinet-10036` / `TNRVoice` এবং অন্য কোনো router স্পর্শ করা হয়নি।

