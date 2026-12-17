# MikroTik 50018 — Read-only Health Check (2026-12-17)

- **Target:** `vpn.torongo.app:50018` — RB450Gx4, RouterOS `7.23.7` (long-term, build `2026-09-16`), Asia/Dhaka
- **Snapshots:** `2026-12-17 17:38:47` ও `17:41:39` (live RouterOS API, পাসওয়ার্ড/secret রিপোর্টে নেই)
- **ধরন:** সম্পূর্ণ read-only — এই check-এ রাউটারে কোনো পরিবর্তন করা হয়নি।
- **প্রশ্ন:** 50004-এর মতো ৫–৬ মিনিটে disconnect / DHCP conflict / own AP bar-bar block-এর সমস্যা এখানেও আছে কি না।

## ১. সংক্ষিপ্ত উত্তর

**না — 50004-এর মতো বড় সমস্যা 50018-এ দেখা যায়নি।**

- ৫–৬ মিনিট পরপর logout burst **নেই**; active session দুই snapshot-এই `111` (স্থিতিশীল), ৮৭টি সেশন (`78%`) ৩০+ মিনিট ধরে connected।
- DHCP lease conflict মাত্র `1`টি (50004-এ ছিল `134`); ARP conflict `0`।
- 50004-এর মতো একই own AP বারবার block হওয়ার কোনো প্রমাণ নেই; এখানে guard ভিন্নভাবে (`connection-mark` + filter drop) কাজ করে, আলাদা `HS-TTL-BLOCKED` address-list নেই।
- তবে কয়েকটি **লক্ষ্যণীয় ছোট বিষয়** আছে: একটি নির্দিষ্ট ডিভাইস প্রতি ৩০ মিনিটে `admin reset` খাচ্ছে, NTP বন্ধ, HS-TTL উল্লেখযোগ্য পরিমাণ ট্রাফিক drop করছে, এবং log window মাত্র ~৮০ মিনিট।

---

## ২. System ও resource

| আইটেম | মান |
|---|---|
| Uptime | `3h30m45s` (17:38:47) — অর্থাৎ boot ~`14:08` (আগের known reboot) |
| CPU load | `20%` (RB450Gx4; আগের baseline-ও ~20%) |
| Memory | free `960,319,488` / `1,073,741,824` bytes (~89% free) |
| Storage | free `435,470,336` bytes |
| Temperature / Voltage | `23°C` / `23.7V` |
| NTP client | **`enabled=false`, `status=stopped`** |
| Scheduler / Script | কোনো scheduler বা script কনফিগার করা নেই |

- Uptime অনুযায়ী আজ ~14:08-এ reboot হয়েছে (আগের 14:48–14:57 রিপোর্টের সাথে মেলে); এর পর নতুন কোনো reboot/crash নেই।
- NTP বন্ধ — log time correlate করতে সমস্যা হতে পারে (50004-এর মতোই), তবে disconnect-এর কারণ নয়।

## ৩. HotSpot কনফিগ ও সেশন

- HotSpot servers: `hotspot1` on `VLAN-1012-Hotspot` (`172.16.x`, `dhcp1`), `hs-ether4-hot-Router` on `ether4-hot-Router` (`192.168.x`, `dhcp2`); উভয়ের lease `3d`।
- Server profile `default`: `login-by=mac,http-pap`, `use-radius=true`, `radius-accounting=true`, `radius-interim-update=5m`, `dns-name=alaminwifi.login`।
- User profile `default`: `shared-users=unlimited`, `add-mac-cookie=false`, `idle-timeout=30m`, **`keepalive-timeout=5m`**, `status-autorefresh=1m`; `hs-ttl-noslow` profile: `shared-users=1` (previous TTL-guard deployment-এর অংশ)।
- Active session `111`, host entries `158`; uptime বিন্যাস: `<1m`=1, `1–4m`=5, `4–9m`=6, `9–30m`=12, `≥30m`=87।
- দুই snapshot-এ (`17:38:47` → `17:41:39`) active session `111` → `111` (স্থিতিশীল)।
- `keepalive-timeout=5m` / `radius-interim-update=5m` আগের মতোই আছে, কিন্তু ৫ মিনিটে mass logout burst নেই।

## ৪. Log বিশ্লেষণ (শেষ 1000 এন্ট্রি, `16:20:08–17:39:28` ≈ ৮০ মিনিট)

| Logout কারণ | সংখ্যা |
|---|---|
| `keepalive timeout` | `77` (প্রায় ১/মিনিট, ভিন্ন ভিন্ন ডিভাইসে ছড়ানো) |
| `host removed: mac roaming to other hotspot server` | `10` |
| `admin reset` | `3` |
| `lost dhcp lease` | `3` |
| `session timeout` | `1` |

- কোনো mass `admin reset` burst নেই; ৫–৬ মিনিটের periodic logout প্যাটার্ন নেই।
- **একটি নির্দিষ্ট ডিভাইস প্রতি ৩০ মিনিটে reset হচ্ছে:** MAC `00:08:22:EC:0E:FC` (`172.16.13.140`, MAC-login) —
  - `16:30:38`, `17:00:38`, `17:30:37` — প্রতিবার `logged out: admin reset`, এরপর `1–4` সেকেন্ডে আবার MAC-login সফল।
  - রাউটারে কোনো scheduler/script নেই, তাই এটি **বাইরের** trigger (RADIUS Disconnect/CoA, portal/backend বা operator tool) থেকে আসছে। শুধু এই ডিভাইসের মালিক complain করলে এটাই কারণ; পুরো নেটওয়ার্কের সমস্যা নয়।
- Login ব্যর্থতা: `214` "User … was not found or is unauthorized", `23` "Account subscription has expired", `4` "Device limit (1) reached" — এগুলো RADIUS-এর স্বাভাবিক reject (unregistered/expired/limit); connected সেশন disconnect করার প্রমাণ নয়। একই উইন্ডোতে `107`টি সফল login হয়েছে।

## ৫. DHCP ও ARP

- Lease টেবিল: মোট `1,569` — **`1568 bound`, `1 conflict`** (conflict MAC `4C:63:71:49:8C:4D`)। 50004-এর `134 conflict`-এর মতো কোনো conflict storm নেই।
- ARP: `517–522` এন্ট্রি; status বিন্যাস `stale 410`, `reachable 84`, `delay 16`, `failed 12`, **`conflict 0`**।
- Log-এ `87`টি `dhcp deassigned`, `125`টি `assigned`; এর মধ্যে `84`টি deassign-এর পর একই MAC-এ আবার assign হয়েছে এবং `74`টি `5` সেকেন্ডের মধ্যে (বিভিন্ন ফোনে ছড়ানো, প্রতি MAC-এ সর্বোচ্চ ৪ বার) — মৃদু churn, বড় conflict নয়।

## ৬. HS-TTL Tether Guard (সক্রিয়)

- 14:53-এ প্রয়োগ করা guard এখনো সক্রিয়: mangle `prerouting` (`in-interface-list=HS-TTL-HOTSPOT` — শুধু `VLAN-1012-Hotspot` ও `ether4-hot-Router`), rules `*3`–`*8` (DHCP/TTL 1/64/128/255 accept, অন্যগুলো `mark-connection hs-tether`), filter `*3B` (`connection-mark=hs-tether` drop)।
- Counter (`17:38:47` → `17:41:39`, ~২ মিনিট ৫২ সেকেন্ড):
  - TTL 64 accept: `33,185,067` → `34,203,492` packets (`+1,018,425`)
  - TTL 128: `0` packets
  - mark-tethered: `274,684` → `277,288` packets / `73.2 MB` → `73.9 MB`
  - filter drop (`*3B`): `523,056` → `525,394` packets / `406.4 MB` → `408.3 MB` (`+2,338` pkts / `+1.9 MB`)
- অর্থাৎ guard কাজ করছে ও non-standard TTL ট্রাফিক (sharing/tethering) drop করছে — এটাই এর উদ্দেশ্য। 50004-এর মতো source-IP-ভিত্তিক ১ মিনিটের repeated block pattern এখানে নেই।
- **সতর্কতা:** কোনো own AP/router যদি routed (NAT) মোডে থাকে, তার পেছনের ট্রাফিকের TTL কমে guard-এ drop হতে পারে। 50018-এর lease-এ মাত্র একটি router-সদৃশ hostname পাওয়া গেছে: `ArcherC80` (`E0:D3:62:26:0D:75`, `192.168.81.172`, bound, `ether4-hot-Router` subnet)। এটি own device হলে ও পেছনের ক্লায়েন্ট ব্যবহার করলে যাচাই করা দরকার; বাকি কোনো Ruijie/TP-Link AP-ফ্লিট 50018-এ দেখা যায়নি।
- আগের `tethertest` local user/profile এখনো আছে; এর physical test ফলাফল এখনো পাওয়া যায়নি।

## ৭. সুপারিশ

1. `00:08:22:EC:0E:FC` (`172.16.13.140`) কার ডিভাইস শনাক্ত করুন; RADIUS/portal/backend-এ ৩০ মিনিটের disconnect/CoA সেটিং আছে কি না দেখুন (রাউটারে কিছু নেই)।
2. NTP চালু করা যেতে পারে (আলাদা অনুমোদন সাপেক্ষে) — log time correlate সহজ হবে।
3. `ArcherC80` (এবং অন্য কোনো routed AP/router) থাকলে সরাসরি phone-এ টেস্ট করে দেখুন HS-TTL guard তার ট্রাফিক drop করছে কি না।
4. `Account subscription has expired` — ২৩টি ক্ষেত্রে RADIUS/billing-এ ওই ইউজারদের subscription নবায়ন দরকার; এটা router-এর fault নয়।
5. ভবিষ্যতে কেউ ৫–৬ মিনিটে disconnect-এর অভিযোগ করলে event time + device IP/MAC নিয়ে `/log/print`, `/ip/hotspot/active/print detail`, `/ip/firewall/filter/print stats` দেখে নিশ্চিত হওয়া যাবে; log window ছোট (~৮০ মিনিট), তাই সময়মতো capture দরকার।

---

*প্রস্তুত: 2026-12-17 (Asia/Dhaka) — live read-only ডেটার ভিত্তিতে; কোনো credential বা RADIUS secret এই ডকুমেন্টে নেই।*
