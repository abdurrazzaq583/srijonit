# `vpn.torongo.app:50005` — “কানেক্ট থাকে কিন্তু No Internet Access” — কারণ বিশ্লেষণ

> **আপডেট (2026-12-12 20:53):** ব্যবহারকারীর অনুমোদনে ধাপ ১ (keepalive 1h / idle 2h), ধাপ ৫ (NTP + `Asia/Dhaka` + netwatch 8.8.8.8) ও ধাপ ২ (`install-hotspot-queue=yes`) **প্রয়োগ করা হয়েছে** — ফলাফল ও rollback: `fix-2026-12-12-hotspot-queue-ntp.md`। নিচের অংশটি মূল read-only বিশ্লেষণ (apply-এর আগের অবস্থা)।
>
> **Read-only diagnosis** — এই রিপোর্ট লেখার জন্য রাউটারে **কোনো config change করা হয়নি**। সব তথ্য লাইভ RouterOS API snapshot (resource/clock/health/interface/route/DNS/firewall/NAT/DHCP/hotspot/active/host/cookie/lease/RADIUS/log + ping test) থেকে নেওয়া। Credential কোথাও লেখা হয়নি।

- **Router:** `Mikroitk-0382368c-6151-4c63-b213-de0079b00ed2` · **CCR1009-7G-1C-1S+** · RouterOS **7.25.1**
- **Snapshot সময়:** 2026-12-12 **08:21–08:33** (রাউটার clock `America/Chicago`) = **20:21–20:33 ঢাকা সময়**
- **Uptime:** 1 সপ্তাহ 18 ঘণ্টা (গত ৮ দিনে reboot হয়নি)
- **WAN (একমাত্র আপলিংক):** `VLN-2832_AIT` (VLAN 2832) `172.28.30.6/30` → gateway `172.28.30.5`, public IP `151.158.17.245` (AIT)
- **Management:** `Torongo-VPN` (sstp-out) `10.10.0.6` → `10.10.0.1` (`add-default-route=false`, অর্থাৎ ক্লায়েন্টের ইন্টারনেট এটা দিয়ে যায় না)
- **Hotspot zone:** `vlan602_HS` `10.21.0.1/19`, POOL `10.21.0.2–10.21.31.254` (8189)

---

## ১. এক লাইনে উত্তর

**ডিভাইসগুলো Wi-Fi-তে “কানেক্টেড” থাকে কিন্তু অনেকগুলোর hotspot session তৈরি হয় না, বা হয়ে কেটে যায় — তাই রাউটার তাদের ইন্টারনেট ব্লক করে রাখে, ফোনে দেখায় “Connected, no internet”। আর রাউটারে কোনো bandwidth limit না থাকায় peak-এ কয়েকজন ভারী ইউজার পুরো লাইন ভরিয়ে দিলে সবাই একসাথে “no internet” দেখে; নেট ফিরলে mac-cookie auto-login হয়ে আবার কানেক্ট হয়ে যায়।**

এটা একটামাত্র কারণ নয় — নিচে প্রমাণসহ ৩টা প্রধান কারণ ও কয়েকটা অবদানকারী ঝুঁকি দেওয়া হলো।

---

## ২. লাইভ স্ন্যাপশট (সংখ্যায়)

| বিষয় | মান (snapshot) | মন্তব্য |
|---|---|---|
| Hotspot active session | **43** | ৩৩টি `mac-cookie`, ৬টি `mac`, ৩টি `http-pap` — সব `radius=true` |
| Hotspot host (দেখা যাচ্ছে এমন ডিভাইস) | **106** | এর মধ্যে **authorized = 42, unauthorized = 64** |
| **Unauthorized কিন্তু এখনই ট্রাফিক পাঠাচ্ছে (idle < 10s)** | **39** | এরা বর্তমানে লাইভ “no internet” অবস্থায় |
| Cookie | 154 (৮৭ mac-cookie + ৬৭ browser) | ১৪০টির মেয়াদ সপ্তাহের পরেও |
| DHCP lease | 504 (bound 501 + **conflict 3**) | pool 8189 → IP শেষ হয়নি |
| DHCP “offering … without success” (৭২ মিনিটে) | 65 | ২০টি একটি ডিভাইসের (`30:07:5C:D7:ED:89`) |
| Log window | 72 মিনিট (07:09→08:21) | 1000 লাইন |
| Session logout | **35 keepalive timeout** + 2 session timeout | কোনো mass reset নেই, ছড়িয়ে ছিটিয়ে |
| Login fail | 155 “User not found” · **13 inactive/suspended** · 1 expired · 8 “already authorizing” | 112টি আলাদা MAC |
| CPU / free RAM | 2% / 1.6 GB | রিসোর্স সমস্যা নেই |
| PSU | PSU1 **ok**, **PSU2 fail** | power redundancy নেই |
| routerboot firmware | current **7.9.1** vs ROS **7.25.1** | পুরোনো |

---

## ৩. সবচেয়ে গুরুত্বপূর্ণ আবিষ্কার — ৬৪/১০৬ ডিভাইসের session নেই

Snapshot-এ **৬৪টি ডিভাইস** এমন অবস্থায় ছিল যাদের DHCP IP আছে, ARP/host-এ দেখা যাচ্ছে, ট্রাফিক পাঠাচ্ছে — কিন্তু **hotspot session নেই (unauthorized)**। এর মধ্যে **৩৯টি গত ১০ সেকেন্ডেও প্যাকেট পাঠিয়েছে** (DNS/ICMP → `10.21.0.1`, `8.8.8.8`)। এটাই Android-এর “no internet” state-এর signature — ফোন কানেক্টেড, কিন্তু internet reachability check ফেল করছে, তাই বারবার check পাঠাচ্ছে।

গুরুত্বপূর্ণ: **এই ৬৪টির মধ্যে মাত্র ১টির mac-cookie আছে।** অর্থাৎ বাকি ৬৩টি ডিভাইস auto-login করতে পারবে না — এদের প্রতিবার **হাতে (portal-এ) login** করতে হবে, আর অনেকগুলোর ক্ষেত্রে সেটাও fail হচ্ছে (নিচে)।

---

## ৪. কেন “connected কিন্তু no internet” — মেকানিজম

### কারণ A — Session তৈরি হয় না / কেটে যায় (সরাসরি প্রমাণিত)  ⭐ সবচেয়ে বেশি
- ৭২ মিনিটে **৩৫টি session “keepalive timeout”-এ কাটা পড়েছে** (`logged out: keepalive timeout`)।
- একই সময়ে **৬৪টি host unauthorized**। unauthorized মানে: IP আছে, কিন্তু hotspot তাকে শুধু walled-garden (Nagad/bKash/CDN/portal) ছাড়া কিছুতে যেতে দেয় না → ফোনে “no internet”।
- যাদের mac-cookie আছে (৩৩/৪৩ active), session কাটার পরও ফোন ব্যবহার করলেই **auto-login** হয়ে যায় — এটাই তোমার বলা “যখনই নেট আসে, তখনই আবার কানেক্ট হয়ে যায়”।
- যাদের cookie নেই বা অ্যাকাউন্ট সমস্যা, তারা “Sign in to network”/login page-এ আটকে থাকে বা “no internet” দেখায়।

**কেন এত session কাটছে:** গত ১২-০৮-এ এই রাউটারের `keepalive-timeout` ছিল **2h**, এখন **5m**। ফোন screen-off/deep-sleep-এ ARP-এ সাড়া না দিলে ৫ মিনিটেই session কেটে যায়। আগে ২ ঘণ্টায় কাটত, তাই সমস্যা কম দেখা যেত। **এটাই সবচেয়ে বড় পরিবর্তন যা লক্ষণ বাড়িয়েছে।**

### কারণ B — কোনো bandwidth control নেই → peak-এ সবাই একসাথে আটকে যায় (প্রমাণিত সেটিং)  ⭐ “সব/ম্যাক্সিমাম ফোন একসাথে”
- `/queue simple`, `/queue tree`, `/queue interface`, `/ip firewall mangle` — **সব ফাঁকা**।
- Hotspot profile-এ `install-hotspot-queue=**false**` → প্রতি ইউজারের জন্য dynamic queue তৈরি হচ্ছে না।
- মানে একটাও rate-limit নেই। snapshot-এ top ইউজাররা: **৬.৯ GB, ৩.৯ GB, ৩.৯ GB, ৩.৩ GB** (একেকজনের ৪–১৫ ঘণ্টায়)।
- peak hours-এ (সন্ধ্যা ৮টা = এখন) কয়েকজন HD স্ট্রিম/ডাউনলোড করলে একমাত্র WAN লাইন saturate হয় → সবার latency/loss বেড়ে যায় → **একসাথে সবার** connectivity check ফেল → “no internet”, চাপ কমলে ফিরে আসে। এটা “চলতে চলতে হঠাৎ সব ফোন no internet” — এর সঙ্গে পুরোপুরি মেলে।

### কারণ C — RADIUS/অ্যাকাউন্ট state (প্রমাণিত)
- **১৩টি “Account is inactive or suspended”**, **১টি “subscription expired”** — এই গ্রাহকরা portal-এ login দিলেও ঢুকতে পারছে না → “no internet”।
- ১৫৫টি “User not found” — বেশিরভাগই `login-by=mac` আগে try করার সময় অজানা MAC-এর জন্য (noise), কিন্তু ১১২টি আলাদা MAC মানে অনেক নতুন/আনরেজিস্টার্ড ডিভাইস।
- ৮টি “already authorizing, retry later” → একই ইউজারের জন্য একসাথে অনেক auth request জমছে (RADIUS slow)।
- RADIUS Cloud সার্ভার `188.42.81.135`-এ latency **~260 ms** (Primary Linode `192.46.212.67` ~48 ms)। কোনো ডিভাইস Cloud-এ গেলে login ধীর/সময়সাপেক্ষ হয়।

---

## ৫. ১২-০৮ বনাম ১২-১২ — কোন কনফিগ বদলেছে (গুরুত্বপূর্ণ)

পুরোনো রিপোর্ট (`hotspot-range-pool-analysis.md`, 2026-12-08) এবং এখনকার লাইভ তুলনা:

| সেটিং | 12-08 | 12-12 (এখন) | প্রভাব |
|---|---|---|---|
| `keepalive-timeout` | **2h** | **5m** | ⚠️ session অনেক বেশি কাটছে (35/72m) |
| `idle-timeout` | none | **30m** | idle ফোন ৩০ মিনিটে logout |
| `addresses-per-mac` | 2 | **unlimited** | hardening হ্রাস (এক MAC অসীম IP) |
| `shared-users` (profile) | 1 | **unlimited** | RADIUS যেহেতু MAC নিয়ন্ত্রণ করে, ঠিক আছে |
| `mac-cookie-timeout` | 3d | **12w6d** | ভালো — auto-login বেশিদিন টেকে |
| `login-by` | `mac,cookie,http-chap,http-pap` | `mac,cookie,http-pap,mac-cookie` | mac-cookie যোগ হয়েছে (ভালো) |
| uptime | 3d23h | 1w18h | মাঝে reboot হয়নি |

**সারকথা:** যে পরিবর্তনগুলো হয়েছিল তার মধ্যে `keepalive-timeout 2h→5m` এবং `idle-timeout none→30m` — এই দুটোই session drop বাড়িয়ে “no internet” লক্ষণ বাড়ায়। `addresses-per-mac=unlimited` নিরাপত্তার জন্য খারাপ।

---

## ৬. WAN / uplink পরীক্ষার ফল

| টেস্ট | ফল |
|---|---|
| `sfp-sfpplus1` ও `VLN-2832_AIT` | `link-downs = 0` — গত ৮ দিনে **ফিজিক্যাল লিংক কখনো ড্রপ করেনি** |
| ping gateway `172.28.30.5` (60 packets) | **0% loss**, ~4.9 ms |
| ping `8.8.8.8` (60 packets) | **~1.7% loss** (১টি প্যাকেট হারানো), ~28 ms, একটা 32 ms স্পাইক |
| ping RADIUS `192.46.212.67` | 0% loss, 48 ms |
| ping RADIUS `188.42.81.135` | 0% loss, **260 ms** |
| `Torongo-VPN` (SSTP) | **link-downs = 30** (শেষ 2026-12-11 17:25→17:26), এখন up |

- ফিজিক্যাল লিংক স্থির, কিন্তু **ইন্টারনেটে হালকা packet loss আছে** এবং **SSTP ৩০ বার কেটেছে** — এগুলো ISP (AIT)-এর দিকের ক্ষণিক ক্ষতির ইঙ্গিত। WAN-এ ক্ষণিক blip হলে সবার একসাথে “no internet” হয় — কিন্তু এই ৭২ মিনিটের log-এ বড় কোনো outage ধরা পড়েনি।
- এই কারণে **WAN-এর দোষ নিশ্চিত করার জন্য দীর্ঘমেয়াদি monitor দরকার** (নিচে ৯ নম্বরে)।

---

## ৭. Rogue / non-NAT রাউটার ও DHCP churn

- তিনটি MAC দেখা গেছে **`192.168.1.x`** source IP নিয়ে hotspot-এ request পাঠাতে:
  - `30:07:5C:D7:ED:89` — ২০ বার `10.21.4.11` offer পেয়েও নেয়নি
  - `30:07:5C:76:57:3F` — DHCP class-id **`NC21/CUSTOMER`** (গ্রাহকের রাউটার), নিজে `10.21.2.30` lease পেলেও ভেতরের ক্লায়েন্টদের `192.168.1.x` নিয়ে (NAT ছাড়া) পাঠাচ্ছে
  - `00:EB:D8:22:87:7C` — host-name `halo-H30G` (ফোন)
- অর্থাৎ **এক/একাধিক গ্রাহক রাউটার NAT বন্ধ / “Router mode”-এর বদলে bridge করে লাগানো**, যার পেছনের ডিভাইস `192.168.1.x` পেয়ে কখনো auth হতে পারে না → ওই ডিভাইসগুলোর জন্য স্থায়ী “no internet”, আর main DHCP-তে offer-fail/conflict তৈরি করে।
- DHCP conflict lease ৩টি: `6C:48:3F:D6:5B:02`, `60:D4:AF:1D:02:29`, `14:5E:69:44:AD:25`।

---

## ৮. অন্য ঝুঁকি (লক্ষণে অবদান রাখতে পারে)

- **NTP বন্ধ** (`enabled=false`) + **time zone `America/Chicago`** (বাংলাদেশের জন্য ভুল)। ঘড়ি drift হলে **TLS/SSTP ও RADIUS**-এ সমস্যা হতে পারে; log-এর সময়ও ভুল দেখায়।
- **PSU2 fail** — পাওয়ার redundancy নেই; PSU1-এ একবার গোলযোগ হলে পুরো রাউটার ডাউন = সবার নেট যায়।
- **routerboot 7.9.1**, ROS 7.25.1 — firmware মেলানো দরকার।
- `/ip service`: `ftp`, `telnet`, `www`, `api`, `api-ssl`, `winbox`, `ssh` চালু, `available-from` খালি (address restriction নেই) — নিরাপত্তা ঝুঁকি।
- `addresses-per-mac=unlimited` — একটা MAC অসীম IP নিতে পারে; 2–5 এ সীমিত করা ভালো।
- ৩৩টি management API login/logout (`10.10.0.1`, Torongo platform) — 07:25-এ ২৪ সেকেন্ডে ১৮ বার; এটা প্ল্যাটফর্মের polling/reconnect, ক্লায়েন্টের নেটের কারণ নয়, তবে প্ল্যাটফর্ম দলে জিজ্ঞেস করা যায়।

---

## ৯. Root-cause র‍্যাংকিং (confidence সহ)

| # | কারণ | Confidence | প্রমাণ |
|---|---|---|---|
| **P1** | Hotspot session তৈরি না হওয়া / keepalive-timeout-এ কাটা → per-device “connected but no internet” | **উচ্চ (সরাসরি মাপা)** | 64/106 unauthorized · 39 active-but-no-session · 35 keepalive logout/72m · keepalive 2h→5m · 13 inactive account |
| **P2** | কোনো bandwidth limit নেই → peak-এ WAN saturate → সবার একসাথে “no internet” | **উচ্চ (সেটিং প্রমাণিত)** | queue/mangle সব ফাঁকা · `install-hotspot-queue=false` · ৬.৯/৩.৯/৩.৯ GB ভারী ইউজার · একমাত্র WAN |
| **P3** | ISP (AIT) দিকের ক্ষণিক packet loss / blip | **মাঝারি** | `8.8.8.8` ~1.7% loss · SSTP `link-downs=30` · ফিজিক্যাল লিংক অক্ষত |
| **P4** | Rogue non-NAT গ্রাহক রাউটার → `192.168.1.x` ভুল subnet | **মাঝারি** | ৩টি MAC 192.168.1.x · 65 DHCP offer-fail · class-id `NC21/CUSTOMER` |
| **P5** | RADIUS/অ্যাকাউন্ট state (inactive/expired) + Cloud RADIUS 260ms | **মাঝারি** | 13 inactive · 1 expired · 8 already-authorizing · 260ms |
| — | NTP বন্ধ/TZ ভুল, PSU2 fail, routerboot পুরোনো, খোলা service | নিম্ন (ঝুঁকি) | উপরের ৮ নম্বর |

> **“সব রাউটারে হচ্ছে” বলার প্রসঙ্গ:** যদি একই লক্ষণ অন্য সব Torongo রাউটারেও হয়, তাহলে common denominator সাধারণত **(ক) RADIUS প্ল্যাটফর্ম** (account state, MAC registration, session-timeout policy) অথবা **(খ) একই upstream/ISP**। 50005-এর একা ডেটা দিয়ে cross-router কারণ নিশ্চিত করা যায় না — তুলনার জন্য আরেকটা রাউটারের snapshot দরকার।

---

## ১০. প্রস্তাবিত সমাধান (paste-ready — **এখনো apply করা হয়নি, অনুমতি চাই**)

নিচের কোনো কমান্ড আমি চালাইনি। তোমার অনুমতি পেলে ধাপে ধাপে (আগে backup) করব।

### ধাপ ১ — সবচেয়ে নিরাপদ ও বড় প্রভাব (session drop কমানো)
```rsc
# keepalive/idle আগের মতো সহনশীল করা (session কাটা কমবে)
/ip hotspot set [find name=hs-vlan602_HS] keepalive-timeout=30m idle-timeout=1h
```
- কারণ: 5m খুব তাড়াতাড়ি কাটছে; 30m করলে idle ফোনও session ধরে রাখবে, mac-cookie auto-login-এর উপর চাপ কমবে।
- বিকল্প: পুরোনো `2h`-এ ফিরিয়ে নেওয়া (`keepalive-timeout=2h idle-timeout=none`)। 

### ধাপ ২ — সবাই একসাথে আটকানো বন্ধ (bandwidth limit)
```rsc
# প্রতি-ইউজার dynamic queue চালু (RADIUS Mikrotik-Rate-Limit পাঠালে কাজ করবে)
/ip hotspot profile set [find name=hs-vlan602_HS] install-hotspot-queue=yes
```
- RADIUS rate-limit না পাঠালে বিকল্প: মোট WAN-এর ~৮০% ছাদের একটি simple queue, অথবা প্রতি-ডিভাইস সীমা। কোনটা চাও বলো, আমি হিসাব করে দেব।
- এই ধাপের আগে ১–২ দিনের traffic peak দেখা ভালো।

### ধাপ ৩ — Rogue non-NAT রাউটার চিহ্নিত/সংশোধন
- `30:07:5C:76:57:3F` (class-id `NC21/CUSTOMER`) ও `30:07:5C:D7:ED:89` — গ্রাহককে বলতে হবে রাউটার **“Router/NAT mode”**-এ চালাতে (bridge/AP নয়), নয়তো ওই ডিভাইসগুলো কখনো নেট পাবে না।
- প্রয়োজনে অস্থায়ীভাবে block করা যায় (তবে এটা গ্রাহক-প্রভাব, তাই অনুমতি ছাড়া নয়)।

### ধাপ ৪ — RADIUS/প্ল্যাটফর্ম চেক
- ১৩ inactive + ১ expired অ্যাকাউন্টের তালিকা Torongo প্ল্যাটফর্ম টিমকে দেওয়া (billing/renewal sync)।
- `mac-auth-mode=mac-as-username-and-password`-এ অজানা MAC-এর জন্য “User not found” স্বাভাবিক; চাইলে শুধু `cookie,http-pap` রাখা যায় (কিন্তু MAC-auto-login হারাবে)।

### ধাপ ৫ — WAN নিশ্চিত করা (monitor) ও অবকাঠামো
```rsc
# NTP + সঠিক সময় অঞ্চল
/system ntp client set enabled=yes servers=pool.ntp.org,time.google.com
/system clock set time-zone-name=Asia/Dhaka

# WAN নজরদারি (down/up লগ হবে)
/tool netwatch add host=8.8.8.8 interval=20s type=icmp \
  down-script=":log warning \"WAN DOWN 8.8.8.8\"" \
  up-script=":log info \"WAN UP 8.8.8.8\""
```
- ১–২ দিন log জমলে ISP-কে (AIT) প্রমাণসহ বলা যাবে WAN কতবার/কখন কাটছে।
- **PSU2** প্রতিস্থাপন; **routerboot** 7.9.1 → 7.25.1 (reboot লাগবে, তাই আলাদা schedule)।
- **Security:** `telnet`, `ftp`, `www` বন্ধ; `api/winbox/ssh` শুধু `10.10.0.0/23` (VPN) ও `10.21.0.0/19`-এ সীমিত করা।

---

## ১১. পরবর্তী করণীয় (তোমার সিদ্ধান্ত)

1. **ধাপ ১ (keepalive 5m→30m)** — সবচেয়ে কম ঝুঁকি, সবচেয়ে বড় উপকার। এটা দিয়ে শুরু করার পরামর্শ।
2. **ধাপ ৫-এর NTP + netwatch** — ক্ষতি নেই, WAN-এর প্রমাণ জমবে।
3. **ধাপ ২ (queue)** — peak traffic দেখে হিসাব করে।
4. **ধাপ ৩/৪** — গ্রাহক/প্ল্যাটফর্ম-নির্ভর।

কোনটা অনুমোদন করছো বলো — **backup নিয়ে** শুধু সেটাই apply করব, বাকি সব read-only থাকবে।

---

## ১২. সীমাবদ্ধতা

- log মাত্র **৭২ মিনিট** (memory 1000 লাইন) — তাই দীর্ঘমেয়াদি WAN flap-এর পূর্ণ চিত্র নেই; এই কারণে netwatch/monitor প্রস্তাব করা হয়েছে।
- “সব রাউটারে একই সমস্যা” দাবিটি এই রাউটারের ডেটা দিয়ে যাচাই করা যায় না; comparison snapshot দরকার।
- এই রিপোর্টে কোনো credential, RADIUS secret বা password নেই।

---

## ১৩. এই কাজে তৈরি/ব্যবহৃত ফাইল

- **তৈরি:** `hotspot\Tether Guard\deployments\vpn.torongo.app-50005\no-internet-diagnosis-2026-12-12.md` (এই রিপোর্ট)
- **ব্যবহৃত (temp, MEGA-র বাইরে):** `C:\Users\HJ\AppData\Local\Temp\opencode\` — `ros-do.ps1`, `r5-read*.txt/json`, `r5-live.txt`, `r5-sections\*`
- **আগের রিপোর্ট (তুলনার জন্য):** `...\vpn.torongo.app-50005\hotspot-range-pool-analysis.md`, `user-list-authorship-report.md`; `...\vpn.torongo.app-50004\*`
