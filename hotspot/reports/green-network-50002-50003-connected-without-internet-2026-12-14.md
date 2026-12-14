# Green Network — `vpn.torongo.app:50002` ও `:50003` লাইভ অডিট
## “Connected without internet / Not secured” কেন দেখায় — প্রমাণসহ কারণ

- **তারিখ:** ২০২৬-১২-১৪, ~১১:১৫–১১:২০ (router time Asia/Dhaka)
- **পদ্ধতি:** read-only RouterOS API (`/print`), কোনো কনফিগ পরিবর্তন করা হয়নি, reboot হয়নি
- **এই ফাইলে কোনো password/secret নেই** (RADIUS secret বাদ); ফোন নম্বর মাস্ক করা (`019****7404`)

---

## ০. সংক্ষেপে উত্তর (৩টি স্তর)

> হটস্পট ইউজারের ফোনে **দুটো আলাদা জিনিস** দেখাচ্ছে — এদের কারণ আলাদা:

| ফোনে যা দেখায় | আসল কারণ | কোথায় ঠিক করতে হবে |
|---|---|---|
| **“Not secured”** | AP-এর SSID **open** (WPA2 নেই)। এই দুই MikroTik (`hEX lite`) — **এদের কোনো wireless রেডিওই নেই**, তাই এটা রাউটারের সেটিং নয় | **AP / ONT-এর WiFi সেটিং** |
| **“Connected without internet”** | ফোন WiFi-তে যুক্ত কিন্তু hotspot-এ **authorized নয়** → traffic drop/reject হচ্ছে | ৪টি বাস্তব কারণ নিচে (§২–§৫) |

**সবচেয়ে বড় কারণ (live log-এ প্রমাণিত):** hotspot-এ `login-by=mac` আগে চলে, কিন্তু RADIUS-এ ওই MAC নেই → `login failed: User "<MAC>" was not found or is unauthorized.` — গত ~২ দিনে **৩১৮ বার (50002)** ও **১৭৯ বার (50003)** এই ব্যর্থতা। ফোন authorized না হওয়া পর্যন্ত Android “Connected without internet” দেখায়, আর ফোন নিজে থেকে portal খোলে না — ইউজার ব্রাউজার খুলে **মোবাইল নম্বর দিয়ে লগইন না করলে ইন্টারনেট পাবে না**।

---

## ১. দুই রাউটারের বর্তমান অবস্থা (live)

| | **50002** | **50003** |
|---|---|---|
| Identity | `Mikroitk1_OLD-36ca1d7c…` | `Mikrotik2_New-764e67f3…` |
| Board / RAM | hEX lite, 64 MB (free 24 MB) | hEX lite, 64 MB (free 37 MB) |
| RouterOS | **7.25.3** | **6.49.24 (long-term)** |
| Uptime | 2h 47m | 4d 2h 29m |
| WAN | `pppoe-out1` 172.25.11.248, running | `pppoe-out1` 172.25.7.132, running |
| Default route | active ✅ | active ✅ (distance 20) |
| SSTP (Torongo) | `Torongo Vpn` 10.10.0.3 ✅ | `Torongo VPN` 10.10.0.4 ✅ |
| Hotspot server | `hotspot1` on `VLAN_55_HOTSPORT`, **10.5.50.1/22** | `hotspot` on `VLAN-55-Hotspot`, **10.55.0.1/24** |
| Profile | `hsprof1` (`dns-name=green-net.login`) | `torongo` (**`dns-name=` খালি**) |
| Pool | `hs-pool-9` = 1021 IP | `vlan55-pool` = 253 IP |
| এখন active session | 5 | 5 |
| DHCP lease | 11 (bound 10, **conflict 1**) | 18 (bound) |
| `/ping 8.8.8.8` | **0% loss, 36 ms** ✅ | **0% loss, 34 ms** ✅ |
| DNS (`google.com` resolve) | ✅ | ✅ |
| RADIUS primary 192.46.212.67 | **0% loss, 42 ms** ✅ | **0% loss, 42 ms** ✅ |

**⇒ ইন্টারনেট লাইন, DNS, RADIUS — তিনটাই সুস্থ।** সমস্যা লাইনে নয়, **authentication/অনুমতিতে**।

---

## ২. মূল কারণ — MAC দিয়ে auto-login ব্যর্থ হচ্ছে (প্রমাণ)

### লগ থেকে হুবহু (৫০০০৩, ১১:১৯:২১)
```
04:5E:A4:37:96:3C (10.55.0.94): trying to log in by mac
04:5E:A4:37:96:3C (10.55.0.94): login failed: User "04:5E:A4:37:96:3C" was not found or is unauthorized.
```

### হিসাব (রাউটারের log buffer)
| | 50002 (1452 log entry, 12-12 → 12-14) | 50003 (1009 entry) |
|---|---|---|
| `trying to log in by mac` | **387** | **204** |
| `login failed` | **318** | **179** |
| `logged in` | 156 | 46 |
| `logged out` | 153 | 43 |
| `trying to log in by mac-cookie` | 81 | 20 |
| `http-pap / http-chap` | 6 | 1 |
| ব্যর্থ unique MAC | **92** | **39** |
| এর মধ্যে **randomized MAC** (locally-administered bit) | **67 (74%)** | **27 (69%)** |

### সবচেয়ে বেশি ব্যর্থ ডিভাইস (এখনও unauth অবস্থায় আছে)
| রাউটার | MAC | ব্যর্থবার | বর্তমান অবস্থা |
|---|---|---|---|
| 50002 | `2A:67:43:39:EA:71` (ZTE-Blade-A54) | **৩৪** | host-এ `authorized=false` |
| 50002 | `30:16:9D:8F:92:DC` (MW306R — রাউটার!) | **২০** | `authorized=false` |
| 50003 | `1C:02:19:E4:7D:35` (OPPO-A5s) | **৪৪** | `authorized=false` |
| 50003 | `2A:6F:74:F3:F8:1E` | **৩০** | — |

### কারণ ব্যাখ্যা
1. এই hotspot-এ **`login-by=mac,http-pap`** (দুটোতেই) এবং **`mac-auth-mode=mac-as-username`** — অর্থাৎ প্রথমে MAC-কেই username বানিয়ে RADIUS-এ পাঠায়।
2. RADIUS-এর ইউজারবেস মূলত **মোবাইল নম্বর** (`01404165561`, `01644539981`, …)। ওই সব MAC RADIUS-এ নেই → **reject**।
3. ফলে ফোন **unauthorized** থাকে; `forward` চেইনে `hs-unauth → reject` (icmp-net-prohibited / tcp-reset) চলছে — কোনো ইন্টারনেট নেই।
4. **Android-এর MAC randomization** চালু (উপরের ৭০–৭৪% randomized) → প্রতিবার reconnect-এ MAC বদলায় → আগেরবার panel-এ bind হওয়া MAC-ও আর মেলে না।

### বর্তমানে কতজন আটকে আছে (hotspot host)
| রাউটার | মোট host | `authorized=true` | **`authorized=false`** |
|---|---|---|---|
| 50002 | 8 | 4 | **4** |
| 50003 | 10 | 6 | **4** |

⇒ **প্রায় অর্ধেক connected ডিভাইসের এই মুহূর্তে ইন্টারনেট নেই** — এটাই ইউজারের অভিযোগের সরাসরি কারণ।

---

## ৩. দ্বিতীয় কারণ — সেশন ২ মিনিটে কেটে যাচ্ছে

| | 50002 | 50003 |
|---|---|---|
| hotspot server-এ `keepalive-timeout` | `none` | `none` |
| কিন্তু **active session-এ** | **`keepalive-timeout=2m`** | **`keepalive-timeout=2m`** |
| `logged out: keepalive timeout` | **128 বার** | **42 বার** |
| মোট login-এর কত % | **৮২%** | **৯১%** |

`keepalive-timeout` রাউটারের নয় — **RADIUS/panel থেকে আসছে** (`Idle-Timeout` attribute)। ফোন screen-off করে ২ মিনিট চুপ থাকলেই সেশন কাটে। এরপর ফোন আবার MAC-login চেষ্টা করে → §২-এর কারণে fail → ইউজার ফোন হাতে নিয়ে দেখে “Connected without internet”।

---

## ৪. তৃতীয় কারণ — Tether Guard (HS-TTL) নিজেই কিছু ইউজারকে কাটছে

### 50002 — আজ ১০:৫৬:০৪-এ API দিয়ে বসানো হয়েছে
```
2026-12-14 10:56:04  filter rule removed by api:torongo@10.10.0.1  (*25 … *29)
2026-12-14 10:56:05  mangle rule added  (*2  HS-TTL: jump, in-interface=VLAN_55_HOTSPORT)
2026-12-14 10:56:05  filter rule added  (*35 HS-TTL: drop tethered)
```
(+ `*3` DHCP allow, `*4` ttl64, `*5` ttl128, `*6` ttl1, `*7` ttl255, `*8` mark → `HS-TTL-BLOCKED`, timeout **1m**)

এছাড়া **আগের একটি নিয়ম** (২.২৯ মিলিয়ন packet):
```
*1  postrouting  action=change-ttl  new-ttl=set:1  out-interface=VLAN_55_HOTSPORT
```
⇒ hotspot ক্লায়েন্টের দিকে **সব packet-এর TTL=1** করে দেওয়া হয়। **যে কাস্টমার নিজের WiFi রাউটার (NAT) দিয়ে যুক্ত, তার প্রতিটি packet এক hop-এ মরে যায়** → তার পেছনের সব ফোনে “Connected without internet”।

**প্রমাণ:** 50002-এর hotspot-এ দুটো **কনজিউমার রাউটার** DHCP লিজ নিয়ে বসে আছে —
`40:ED:00:7D:E2:3E` → host-name **`ArcherC54`** (10.5.48.2), এবং `30:16:9D:8F:92:DC` → **`MW306R`** (10.5.48.1) — **দুটোই `authorized=false`**, কখনো লগইন করতে পারেনি। এদের পেছনে যুক্ত ফোন কখনো ইন্টারনেট পাবে না।

### 50003 — সক্রিয়ভাবে ইউজার কাটছে
```
*30 jump HS-TTL-CHECK        → 40,087,711 packets
*31 already blocked return   →     74,396 packets
*36 mark HS-TTL-BLOCKED (5m) →         18 packets
*2D filter forward drop      → 36,588 packets / 11.4 MB  ← এতগুলো packet ফেলা হয়েছে
```
এই মুহূর্তে blocked: **`10.55.0.71` (timeout 4m39s)** — অথচ ওই ডিভাইস `96:77:4C:FC:54:77` (`realme-9-Pro-5G`) **`authorized=true`**, অর্থাৎ লগইন করা সত্ত্বেও ৫ মিনিটের জন্য ইন্টারনেট বন্ধ। এটা **false positive**।

**নিয়ম:** TTL `64/128/1/255` ছাড়া বাকি সব → “tethered” ধরে ১–৫ মিনিট block। কিন্তু **AP/রাউটারের পেছনের বৈধ ডিভাইসের TTL 63** হয় → ভুল করে block পড়ে। (50003-এ timeout ৫ মিনিট — বেশি ক্ষতিকর।)

---

## ৫. চতুর্থ কারণ — নেটওয়ার্কে অতিরিক্ত DHCP/NAT রাউটার ও IP conflict

- **50002:** DHCP লিজে `10.5.48.3` = **`status=conflict`** (`src-mac 30:16:9D:8F:92:DC`)। ওই একই MAC আবার `10.5.48.1`-ও নিয়েছে।
  ⇒ hotspot LAN-এ **আরেকটি DHCP সার্ভার/রাউটার** থাকার লক্ষণ (TP-Link-এর নিজের DHCP) → ফোন ভুল gateway/DNS পেয়ে “connected but no internet” হয়।
- **50002-এ ২টি রাউটার** hotspot-এ client হিসেবে বসানো (`ArcherC54`, `MW306R`) — এদের **bridge/AP mode**-এ আনা দরকার।
- **50003:** `ether2` = **“Mikroitk Configure - Hotspot LAN”** (`10.10.10.1/21`) — **`running=false` (কেবল নেই)**, তাই `hotspot-dhcp` **`invalid=true`** ও `10.10.8.0/21` route **inactive**। যদি কোনো AP এই পোর্টে ঝুলে থাকে, সেই SSID-তে ফোন উঠলেও **DHCP-ই পাবে না** → ঠিক “Connected without internet”।

---

## ৬. “Not secured” — কেন এবং কোথায় ঠিক হবে

| প্রমাণ | ব্যাখ্যা |
|---|---|
| `board-name=hEX lite` (দুটোই) | এই মডেলে **wireless রেডিও নেই** |
| `/interface/print`-এ কোনো `wlan*` নেই | SSID এই রাউটার দিচ্ছে না |
| তাই SSID/security = **AP বা ONT-এর সেটিং** | “Not secured” = **open SSID**, WPA2/WPA3 নেই |

**সমাধান (AP-তে, রাউটারে নয়):** AP/ONT-এ **WPA2-PSK (AES)** চালু করুন — MikroTik hotspot WPA2-এর সাথে স্বাভাবিকভাবে কাজ করে (hotspot লগইন তার উপরেই চলে)। শুধু খেয়াল: **AP-কে bridge/AP mode-এ** রাখতে হবে, NAT/DHCP বন্ধ।

---

## ৭. নিশ্চিত বনাম অনুমান

| বিষয় | অবস্থা |
|---|---|
| ইন্টারনেট/WAN/DNS/RADIUS সুস্থ | ✅ **নিশ্চিত** (ping 0% loss, resolve OK) |
| MAC-login ব্যর্থ হচ্ছে (৩১৮ / ১৭৯) | ✅ **নিশ্চিত** (log + exact message) |
| বর্তমানে ~অর্ধেক ডিভাইস unauth | ✅ **নিশ্চিত** (hotspot host) |
| সেশন ২ মিনিটে কাটছে (RADIUS-প্রদত্ত) | ✅ **নিশ্চিত** (active session field + log count) |
| TTL guard ইউজার block করছে | ✅ **নিশ্চিত** (50003 blocked list + 36k drop packet) |
| কেন MAC RADIUS-এ নেই (randomization + panel bind না হওয়া) | ✅ **প্রায় নিশ্চিত** (৭০–৭৪% randomized) |
| `ArcherC54`/`MW306R`-এর পেছনের ইউজাররাই সমস্যায় | 🔶 **অনুমান** (host list-এ প্রমাণ, কিন্তু ওই দুই রাউটারের পেছনে কতজন তা রাউটার দেখে না) |
| “Not secured” = AP open SSID | 🔶 **প্রায় নিশ্চিত** (রাউটারে রেডিও নেই — তাই AP-তেই) |
| 50003-এর `ether2`-এ AP ঝুলে আছে | 🔶 **অনুমান** (পোর্ট down, DHCP invalid) |

---

## ৮. করণীয় — অগ্রাধিকার অনুযায়ী (আপনার অনুমোদন সাপেক্ষে)

### ধাপ ১ — এখনই, কোনো কনফিগ ছাড়া (সবচেয়ে বড় লাভ)
1. ইউজারকে বলুন: WiFi-তে যুক্ত হওয়ার পর **ব্রাউজারে খুলুন**
   - 50002 → `http://green-net.login` (অথবা `http://10.5.50.1`)
   - 50003 → `http://10.55.0.1`
   তারপর **মোবাইল নম্বর** দিয়ে লগইন।
2. ফোনে **“Randomized MAC” বন্ধ** করুন (WiFi → নেটওয়ার্ক → Privacy → *Use device MAC*), নাহলে প্রতিবার লগইন চাইবে।

### ধাপ ২ — রাউটারে ছোট, additive পরিবর্তন (অনুমোদন লাগবে)
| # | রাউটার | কমান্ড | কেন |
|---|---|---|---|
| 1 | 50003 | `/ip hotspot profile set torongo dns-name=green-net.login` | 50003-এ `dns-name` খালি → portal URL মনে রাখা কঠিন |
| 2 | 50003 | `HS-TTL: mark tethered` rule-এ `address-list-timeout=5m` → **`1m`** | false-positive-এ ৫ মিনিট নয়, ১ মিনিট |
| 3 | 50003 | `/ip hotspot profile print` → `login-by` যাচাই (mac+http-pap ঠিক আছে) | — |

> দুই পরিবর্তনই **আগে `/system backup save`** নিয়ে, পরে verify করে করা হবে। PPPoE/secret/active/profile-এ হাত দেওয়া হবে না।

### ধাপ ৩ — Panel/RADIUS (আপনার/প্যানেল অ্যাডমিনের কাজ)
- `keepalive-timeout`/`Idle-Timeout` **২ মিনিট → ১০ মিনিট** করুন (এতে ৮২–৯১% session-drop বন্ধ হবে)।
- প্রথম লগইনের পর গ্রাহকের **MAC panel-এ bind** রাখুন, অথবা `login-by` থেকে `mac` বাদ দিন (`mac,http-pap` → `http-pap`) — তাহলে কেউ “অর্ধেক লগইন” অবস্থায় ঝুলে থাকবে না।

### ধাপ ৪ — নেটওয়ার্ক পরিষ্কার (সবচেয়ে জরুরি অপারেশনাল কাজ)
- `ArcherC54` (10.5.48.2) ও `MW306R` (10.5.48.1) → **bridge/AP mode**, নিজের DHCP বন্ধ (এরা এখনো কখনো লগইন করেনি)।
- 50002-এর `10.5.48.3` conflict-এর উৎস (রোগ DHCP) খুঁজে বন্ধ করা।
- 50003-এর `ether2` (“Hotspot LAN”) — কেবল লাগানো আছে কিনা দেখুন; না লাগালে ওই নেটওয়ার্কের AP-গুলো অন্ধ।
- **AP-গুলোতে WPA2** চালু করুন → “Not secured” যাবে।

---

## ৯. যা করা হয়নি (নিরাপত্তা)
- কোথাও কোনো কনফিগ **পরিবর্তন/ডিলিট করা হয়নি**, **reboot করা হয়নি**, PPPoE/secret/active/profile-এ হাত দেওয়া হয়নি — শুধু `/print`
- কোনো `.backup`/`.rsc` ফাইল তৈরি বা ডাউনলোড করা হয়নি
- RADIUS secret, password — এই ফাইলে নেই (API-র raw output-এ `secret=` এসেছিল, এখানে বাদ দেওয়া হয়েছে)

---

*সোর্স: live RouterOS API `/system/resource`, `/interface`, `/ip/address|route|dns`, `/ip/firewall/nat|filter|mangle`, `/ip/hotspot`, `/ip/hotspot/profile|active|host|cookie|ip-binding|walled-garden`, `/ip/pool`, `/ip/dhcp-server|lease`, `/ip/firewall/address-list`, `/ip/service`, `/radius`, `/file`, `/ping`, `/log` — দুই রাউটারে।*
