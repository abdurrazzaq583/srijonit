# WinBox ধীর — দুই নতুন রাউটার (`Awfi` ও `Mikrotik1`) ডায়াগনসিস রিপোর্ট

**তারিখ:** ২০২৬-১২-২৩
**রিপোর্ট ধরন:** read-only diagnosis — **কোনো কনফিগ পরিবর্তন করা হয়নি**।
**রেফারেন্স:** `2026-12-23-winbox-slow-haraj-client-report.md` (haraj ক্লায়েন্টের রিপোর্ট)

**যে দুই রাউটার যাচাই করা হয়েছে:**
| রাউটার | Identity | মডেল / OS | API প্রবেশ (relay) |
|---|---|---|---|
| **Awfi** | `Awfi-02dacd24-4b5f-4dcd-bacd-d0d8d1a5cbdb` | CCR1009-7G-1C-1S+, RouterOS 7.23.7 (long-term), uptime 1w2d5h | `vpn.torongo.app:50025` |
| **Mikrotik1** | `Mikroitk1-05b71e65-ddf5-449d-a86e-634cf0849557` | CCR1009-7G-1C-1S+, RouterOS 7.24.6 (long-term), uptime 1w2d2h | `vpn.torongo.app:50009` |

---

## মূল সিদ্ধান্ত (সংক্ষেপ)

**দুই রাউটারেই haraj-এর মতো "একই সমস্যা" নেই।** haraj-এর দুটি মুখ্য কারণ —
(১) conntrack টেবিল সম্পূর্ণ ভরতি (20000/20000) এবং
(২) Telegram notification script-এর 429-flood —
এই দুই রাউটারে **একটিও পাওয়া যায়নি**।

- দুই রাউটারেই **কোনো script নেই** (`/system/script/print` = 0) → Telegram fetch/429 নেই।
- conntrack ব্যবহার: Awfi **32,554 / 1,048,576 (3.1%)**, Mikrotik1 **16,156 / 1,048,576 (1.5%)** — সম্পূর্ণ স্বাভাবিক।
- CPU: Awfi **4%**, Mikrotik1 **6%**; RAM দুটোতেই ~1.62 GB ফাঁকা (মোট 2 GB)।
- API logইন (router-side handshake) দুটোতেই দ্রুত: Awfi **875–1199 ms**, Mikrotik1 **831–937 ms** (৩ বার করে)।

তবে দুই রাউটারে haraj-এর সাথে **কিছু মিল আছে** (PSU fail, tunnel tx-drop, খোলা management service) এবং
Mikrotik1-এ একটি **আলাদা ধরনের hotspot flapping** (MAC roaming) দেখা গেছে। নিচে বিস্তারিত।

---

## তুলনা টেবিল: Haraj vs Awfi vs Mikrotik1

| নির্দেশক | Haraj (`:50028`) | **Awfi (`:50025`)** | **Mikrotik1 (`:50009`)** |
|---|---|---|---|
| Conntrack (total / max) | **20000 / 20000 (100% — ভরতি)** | 32,554 / 1,048,576 (3.1%) ✅ | 16,156 / 1,048,576 (1.5%) ✅ |
| Telegram script / 429 flood | **তীব্র (প্রতি সেকেন্ডে ২–৫ fetch)** | নেই (script count = 0) ✅ | নেই (script count = 0) ✅ |
| Hotspot flapping | `limiting addresses per mac` (unlimited সেটিং-এও) | নেই; `addresses-per-mac=unlimited`, শুধু ৭টি keepalive timeout | **MAC roaming** — ৬টি hotspot server-এর মধ্যে; 80 লগ-লাইনে 24টি roaming logout |
| সক্রিয় hotspot server | একাধিক subnet | ১টি (`hotspot1`, ether6_Hotspot) | ৬টি (ether1–ether6, subnet 10.101–10.105) |
| PSU | **PSU1 fail**, PSU2 ok | PSU1 ok, **PSU2 fail** ⚠️ | PSU1 ok, **PSU2 fail** ⚠️ |
| wg-torongo tx-drop | 378,357 | **1,250,908** ⚠️ | 170,380 ⚠️ |
| wg-torongo-sg tx-drop | — | 2,663 | 2,735 |
| sstp `Torongo-VPN` tx-queue-drop | 2,440 | 102 | 3,088 ⚠️ |
| Ethernet interface tx-drop | 0 | সব ০ | সব ০ |
| CPU load | ~8% | 4% | 6% |
| Simple queue সংখ্যা | — | 13 | **293** (অনেকগুলোতে drop counter > 0) |
| Open mgmt service | ssh/telnet/ftp disabled | **ftp/ssh/telnet/www/snmp/api/winbox সব open, কোনো address restriction নেই** ⚠️ | ssh/telnet/ftp disabled ✅; **www/api/winbox open, restriction নেই** ⚠️; cloud enabled |
| Failed login / brute-force | (hub-side flooded) | log-এ কোনো failed login নেই | log-এ কোনো failed login নেই |

---

## ১. Awfi (`vpn.torongo.app:50025`) — বিস্তারিত

### যেটা স্বাভাবিক ✅
- **Resource:** CPU 4% (tilegx 9-core), free RAM 1,633 MB / 2,048 MB, uptime 1 সপ্তাহ+, CPU temp 55°C।
- **Conntrack:** 32,554 / 1,048,576 — কোনো চাপ নেই।
- **Script:** `/system/script/print` = 0 → Telegram/notification script নেই, 429 নেই।
- **Hotspot:** একটাই server, `addresses-per-mac=unlimited`; log-এ "limiting addresses per mac" নেই;
  শুধু স্বাভাবিক keepalive timeout (৭টি) ও login/logout।
- **Ethernet:** ether1/2/3 WAN + ether5-Radio + ether6_Hotspot — সবগুলোতে `tx-drop=0`, `tx-queue-drop=0`।
- **WireGuard DNS scheduler:** প্রতি ২ মিনিটে ২টি entry (`wg-torongo-dns`, `wg-torongo-sg-dns`) — শুধু log noise, স্বাভাবিক।
- **API login:** ৩ বারই OK, 875–1199 ms (relay হয়ে)।

### যেটা সমস্যা/নজরে আসছে ⚠️
1. **PSU2 fail** (`psu1=ok`, `psu2=fail`) — একটাই PSU কাজ করছে, redundancy নেই। WinBox slowdown-এর সরাসরি কারণ নয়, কিন্তু hardware ঝুঁকি।
2. **`wg-torongo` tx-drop = 1,250,908** (rx 132 GB / tx 113 GB এর বিপরীতে) — haraj-এর 378,357-এর চেয়েও বেশি।
   এই ড্রপগুলো high-throughput Radio backhaul (`ether5-Radio` tx 47.7 TB) বা MTU/queue সমস্যার ইঙ্গিত।
   WinBox/API যদি এই tunnel/backhaul পথ দিয়ে আসে, প্যাকেট ড্রপ latency বাড়াতে পারে।
   (তবে `Torongo-VPN` sstp-এ tx-queue-drop মাত্র 102।)
3. **Management service সব খোলা:** `ftp(21)`, `ssh(22)`, `telnet(23)`, `www(80)`, `snmp(161)`,
   `winbox(8291)`, `api(8728)`, `api-ssl(8729)` — কোনো `address=` restriction নেই।
   `/ip service` তালিকায় `api` ও `wproxy(64874/64875)` ডুপ্লিকেট এন্ট্রি দেখা যাচ্ছে।
4. **Simple queue:** ১৩টি, `max-limit=100M/100M`; কয়েকটিতে drop counter (সর্বোচ্চ 16,878) আছে,
   তবে active rate খুব কম (সর্বোচ্চ ~0.6 Mbps)। বড় সমস্যা নয়।
5. `udp-timeout=30s` (অন্যদের 10s-এর তুলনায় বেশি) — ছোট পার্থক্য, সমস্যা নয়।

**শেষ কথা (Awfi):** haraj-এর মূল দুই কারণ এখানে অনুপস্থিত। WinBox ধীর লাগার কারণ সম্ভবত
**management path/network latency বা `wg-torongo` tx-drop**, রাউটারের CPU/conntrack নয়।

---

## ২. Mikrotik1 (`vpn.torongo.app:50009`) — বিস্তারিত

### যেটা স্বাভাবিক ✅
- **Resource:** CPU 6% (tilegx 9-core), free RAM 1,624 MB / 2,048 MB, uptime 1 সপ্তাহ+, CPU temp 57°C।
- **Conntrack:** 16,156 / 1,048,576 — কোনো চাপ নেই।
- **Script:** `/system/script/print` = 0 → Telegram/429 নেই।
- **Services:** `ftp`, `ssh`, `telnet` disabled ✅; `api-ssl` disabled; `www-ssl` disabled।
- **Ethernet:** ether1–ether5 (hotspot LAN) ও ether7-WAN (rx 14.85 TB) — সব `tx-drop=0`।
- **API login:** ৩ বারই OK, 831–937 ms (relay হয়ে)।

### যেটা সমস্যা/নজরে আসছে ⚠️
1. **Hotspot MAC roaming churn (haraj-এর থেকে আলাদা ধরনের flapping):**
   ```
   logged out: host removed: mac roaming to other hotspot server
   ... সাথে সাথে অন্য subnet-এ আবার logged in ...
   ```
   শেষ ৮০টি ফিল্টার করা লগ-লাইনে **২৪টি roaming logout** (প্রায় ৪ মিনিটের উইন্ডোতে), একই MAC
   কয়েক সেকেন্ডের মধ্যে `10.101.x` → `10.102.x` → `10.104.x` এভাবে ঘুরছে; সাথে ১০টি keepalive timeout ও
   ২টি idle timeout। ৬টি hotspot server আলাদা subnet-এ (`hs-pool-14` থেকে `19`)।
   - এর মধ্যে ৫টিতে `addresses-per-mac=20`, শুধু `hs-ether2-saleh`-এ `unlimited`।
   - তবে log-এ "limiting addresses per mac" নেই — কারণটা **MAC roaming** (wireless/wave sector overlap বা
     একই MAC একাধিক hotspot interface-এ দেখা যাচ্ছে), per-MAC limit নয়।
   - CPU এখনো মাত্র 6%, তাই এটি একা WinBox ধীর করার মতো ভারী নয়; তবে log/queue churn বাড়ায়।
2. **PSU2 fail** (`psu1=ok`, `psu2=fail`) — Awfi-র মতোই redundancy নেই।
3. **Tunnel drops:** `wg-torongo` tx-drop = **170,380**; `wg-torongo-sg` = 2,735;
   `Torongo-VPN` sstp tx-queue-drop = **3,088** (haraj-এর 2,440-এর চেয়ে বেশি), tx-drop = 0।
4. **293টি simple queue** — অনেক queue-তে drop counter বড় (যেমন 208,725 / 71,121 / 64,570 / 63,605)।
   Active rate সর্বোচ্চ ~14.7 Mbps, max-limit 100M; অর্থাৎ drop গুলো জমে থাকা counter, তবু এত queue
   management/CPU-তে সামান্য চাপ দিতে পারে (বর্তমানে CPU 6%)।
5. **Management service খোলা:** `www(80)`, `winbox(8291)`, `api(8728)` — কোনো address restriction নেই;
   `cloud(47001)` enabled; `reverse-proxy(443)`, `ppp(1723)`, `radius(4799)`, `btest(2000)` open।
   `/ip service`-এ `api` ২বার, `wproxy 64874` ২বার, `wproxy 64875` ১৬বার ডুপ্লিকেট দেখাচ্ছে।
6. `ether6` hotspot server enabled কিন্তু interface link down — অব্যবহৃত।

**শেষ কথা (Mikrotik1):** haraj-এর conntrack/Telegram সমস্যা এখানেও নেই। একমাত্র উল্লেখযোগ্য
hotspot-চাপ হলো MAC roaming churn (২৪টি logout/৪ মিনিট), কিন্তু CPU 6% — WinBox ধীর হওয়ার
মূল কারণ এটি নয়; সম্ভবত tunnel/queue-drop ও management path।

---

## ৩. Haraj-এর সাথে মিল ও অমিল

### মেলে (দুই নতুন রাউটার + haraj)
- **PSU fail:** haraj-এ PSU1, নতুন দুইটায় PSU2 — একই CCR1009 hardware-এ PSU দুর্বলতা। (Swap/repair দরকার)
- **`wg-torongo` tx-drop** তিন জায়গাতেই উল্লেখযোগ্য।
- **sstp `Torongo-VPN` tx-queue-drop** তিন জায়গাতেই আছে।
- **WinBox/API public-এ unrestricted** (কোনো address-list/restriction নেই)।
- প্রতি ২ মিনিটে WireGuard endpoint DNS scheduler-এর লগ (স্বাভাবিক)।

### মেলে না
- **Conntrack saturation:** haraj 100% ভরতি; নতুন দুইটা 1.5–3.1%।
- **Telegram 429 script flood:** haraj-এ তীব্র; নতুন দুইটায় script শূন্য।
- **Hotspot "limiting addresses per mac":** haraj-এ ছিল; নতুন দুইটায় নেই (Mikrotik1-এ ভিন্ন কারণ — MAC roaming)।
- **CPU/RAM:** তিন জায়গাতেই CPU কম; haraj-এ RAM বেশি (16 GB CCR2116), নতুন দুইটায় 2 GB CCR1009 তবুও ~1.6 GB free।

### Hub-side (আগের রিপোর্ট থেকে অপরিবর্তিত)
`Torongo-Core-VPN` (`38.60.235.19`)-এ API (8728)/WinBox (8291) ইন্টারনেট থেকে খোলা, brute-force
failed-login flood এবং খোলা wproxy/socks পোর্ট — এটি সব ক্লায়েন্টের জন্যই প্রযোজ্য। এই দুই নতুন
রাউটার থেকে hub-এ কোনো failed login-এর প্রমাণ এই snapshot-এ নেই, তবে hub-side audit আগের রিপোর্ট
অনুযায়ীই করণীয়।

---

## ৪. করণীয় (কোনো পরিবর্তন করা হয়নি — সুপারিশ মাত্র)

### Awfi (`:50025`)
1. **PSU2 fail** — PSU প্রতিস্থাপন/সার্ভিস; ব্যাকআপ পাওয়ার নিশ্চিত করুন।
2. **`wg-torongo` tx-drop 1.25M তদন্ত** — WireGuard MTU/MSS, ether5-Radio লিংক কনজেশন/এরর কাউন্টার,
   এবং queue/buffer সেটিংস পরীক্ষা করুন।
3. **Management সীমিত করুন:** ftp/telnet/ssh/www/snmp/api/winbox হয় disable, নয়তো নির্দিষ্ট
   management IP-তে `address=` restriction দিন; ডুপ্লিকেট `api`/`wproxy` service এন্ট্রি যাচাই করুন।
4. WinBox ধীরത്വ শুধু এই রাউটারের resource নয় — **management path-এর latency** (relay/ISP/WG) মেপে দেখুন।

### Mikrotik1 (`:50009`)
1. **Hotspot MAC roaming কমান:** ৬টি hotspot server-এর subnet/interface কনফিগ ও wireless/wave sector
   overlap যাচাই করুন; দরকার হলে hotspot server একীভূত করুন বা roaming-prone interface আলাদা করুন।
   (`addresses-per-mac=20` লিমিটের সমস্যা নয়, তবু যাচাই করে নিন।)
2. **PSU2 fail** — প্রতিস্থাপন।
3. **Tunnel drop:** `Torongo-VPN` sstp tx-queue-drop 3,088 ও `wg-torongo` tx-drop 170,380 — MTU/MSS ও লিংক কনজেশন দেখুন।
4. **293 simple queue** — অপ্রয়োজনীয়/পুরনো hotspot queue পরিষ্কার করুন (drop counter-heavy গুলো সহ);
   `ether6` অব্যবহৃত hotspot server disable করা যায় কি না বিবেচনা করুন।
5. **Management সীমিত করুন:** www/api/winbox-এ address restriction; অপ্রয়োজনীয় cloud/reverse-proxy/
   btest/radius/ppp service যাচাই করুন; ডুপ্লিকেট `api`/`wproxy 64875` এন্ট্রি পরিষ্কার করুন।

### Hub (`Torongo-Core-VPN`) — আগের রিপোর্ট অনুযায়ী
1. API (8728) ও WinBox (8291) ইন্টারনেট থেকে IP-restrict করুন।
2. Brute-force source IP ব্লক/rate-limit; `admin` username পরিবর্তন; অপ্রয়োজনীয় user audit।
3. খোলা `wproxy`/socks পোর্ট বন্ধ করুন।

---

## ৫. সীমাবদ্ধতা
- snapshot মাত্র (read-only API), কোনো কনফিগ বদলানো হয়নি।
- WinBox GUI দিয়ে ব্যবহারকারীর নেটওয়ার্ক থেকে সরাসরি latency টেস্ট করা হয়নি; শুধু API relay
  handshake time মাপা হয়েছে (দুই রাউটারেই ~1 সেকেন্ডের কম)।
- লগ বিশ্লেষণ শেষ ৮০টি ফিল্টার করা লাইন (telegram/429/limiting/login/system) ভিত্তিতে।
- পূর্ণ `/ip/firewall/connection/print` ডাম্প করা হয়নি (ধীর); conntrack counters `/ip/firewall/connection/tracking/print` থেকে নেওয়া।

*সব তথ্য লাইভ API (`vpn.torongo.app:50025` ও `:50009`) থেকে read-only ভাবে সংগৃহীত। কোনো password এই ফাইলে নেই।*
