# MikroTik 50013 — HotSpot "12 ঘণ্টা পর লগইন পেজ" ডায়াগনোসিস (Read-Only)

- **Target:** `vpn.torongo.app:50013` (API user `albashir`)
- **Device identity:** `STC1-f977d25d-9690-4a01-a852-a241120a08e0`
- **Board / ROS:** RB5009UG+S+ (arm64), RouterOS **7.20.7 (long-term)**, uptime 4d6h
- **Router clock:** `2026-12-19 21:19` (Asia/Riyadh, UTC+3), NTP client disabled
- **Audit date:** 2026-12-20 — **read-only, কোনো কনফিগারেশন পরিবর্তন করা হয়নি**
- **অভিযোগ:** HotSpot user (Bashir Khan) সকালে অফিসে যায়, ১২ ঘণ্টা পর ফিরে এলে আবার login page আসে — auto connect হয় না।

---

## 1. সারসংক্ষেপ (Root cause)

তিনটি কারণ একসাথে কাজ করছে:

1. **Session শেষ হয়ে যায়:** HotSpot server-গুলোতে `keepalive-timeout=5m` ও `idle-timeout=30m`। ফোন/ডিভাইস বাসা ছেড়ে গেলে (WiFi disconnect) session ৫ মিনিটেই kill হয় — ১২ ঘণ্টা পর ফিরে আসার সময় পুরনো session আর থাকে না। এটাই স্বাভাবিক, এবং timeout বাড়িয়ে ১২ ঘণ্টা "জীবিত" রাখা সম্ভব নয় (ডিভাইস তো সংযুক্তই থাকে না)।
2. **Return-এ auto-login নেই:** `login-by=mac,http-pap` আছে, কিন্তু **`add-mac-cookie=false`** এবং কোনো cookie নেই। তাই যে account গুলো phone-number username দিয়ে RADIUS-এ তৈরি (Bashir-এর account সম্ভবত এমন), তারা ফিরে এসে **MAC দিয়ে auto-login করতে পারে না** → captive portal login page দেখায়।
3. **MAC auto-login-ও অনির্ভরযোগ্য:** যেসব ডিভাইস MAC-login চেষ্টা করছে (F2:EC:94:8E:0C:71, 6A:5A:77:9E:CA:9A, 2A:E0:2C:1C:7D:4D, 82:04:D8:65:0D:E5) তাদের বারবার `login failed: RADIUS server is not responding` হচ্ছে। RADIUS-এ ৩টি সার্ভার আছে, তার মধ্যে **35.154.245.13 (Backup 2) সম্পূর্ণ unreachable (ping 100% loss)**।

অর্থাৎ: session মরে → ফিরে এসে cookie নেই → MAC auto-login হয় না (RADIUS timeout) → login page।

---

## 2. বর্তমান কনফিগারেশন

### 2.1 HotSpot সার্ভার (৪টি)

| Server | Interface | Profile | idle-timeout | keepalive-timeout |
|---|---|---|---|---|
| hotspot3 | ether3 (down) | default | 30m | 5m |
| hotspot4 | ether4 (active) | default | 30m | 5m |
| hotspot5 | ether5 (down) | default | 30m | 5m |
| hotspot6 | ether6 (down) | default | 30m | 5m |

### 2.2 HotSpot profile `default`

- `login-by=mac,http-pap`
- `mac-auth-mode=mac-as-username`
- `use-radius=yes`, `radius-accounting=yes`, `radius-interim-update=5m`

### 2.3 HotSpot user profile `default`

- `idle-timeout=30m`, `keepalive-timeout=5m`
- **`add-mac-cookie=false`**
- `shared-users=unlimited`

### 2.4 RADIUS (service=hotspot)

| # | Address | Comment | Timeout | Ping |
|---|---|---|---|---|
| *7 | 192.46.212.67 | Torongo RADIUS Cloud | 3s | OK ~190ms |
| *8 | 188.42.81.135 | Torongo RADIUS Backup 1 | 5s | OK ~180ms |
| *9 | 35.154.245.13 | Torongo RADIUS Backup 2 | 5s | **100% loss** |

### 2.5 Cookie

- `/ip/hotspot/cookie` — **সম্পূর্ণ খালি** (`add-mac-cookie=false` হওয়ায় কোনো cookie তৈরি হয়নি)।

### 2.6 HS-TTL (প্রসঙ্গ)

- 50013-এ পূর্ণ canonical HS-TTL আগেই আছে: `prerouting in-interface-list=HS-TTL-HOTSPOT` → `jump HS-TTL-CHECK`; DHCP + TTL 1/64/128/255 return; `HS-TTL-BLOCKED` address-list; `filter forward drop src-address-list=HS-TTL-BLOCKED`।
- এই ইস্যুর সাথে সম্পর্ক নেই; স্পর্শ করা হবে না।

---

## 3. লগ প্রমাণ (2026-12-19)

- `20:53:20` — `9424207012 (10.50.63.182): logged out: keepalive timeout`
- `20:46–21:17` — `F2:EC:94:8E:0C:71 (10.11.48.234): login failed: RADIUS server is not responding` (প্রতি ~৬০ সেকেন্ডে পুনরাবৃত্তি)
- একইভাবে `6A:5A:77:9E:CA:9A`, `2A:E0:2C:1C:7D:4D`, `82:04:D8:65:0D:E5` — MAC login ব্যর্থ
- সফল MAC auto-login উদাহরণ: `08:25:25:DE:E9:4E` (username = MAC, `login-by=mac`, uptime 4h) — অর্থাৎ MAC-username account থাকলে কাজ করে
- `21:16:56` — `albashir` (Winbox, `10.10.0.1`) থেকে RADIUS client গুলো remove+re-add এবং profile/HotSpot timeout পুনরায় set করা হয়েছে (Torongo provisioning/sync-এর মতো) — **এই মানগুলো বাইরে থেকে overwrite হতে পারে**

সক্রিয় session গুলোতে `idle-timeout=30m keepalive-timeout=5m` এবং বেশিরভাগ `login-by=http-pap` (phone-number username)।

---

## 4. কেন শুধু timeout বাড়ালে হবে না

- ডিভাইস বাসা ছেড়ে গেলে WiFi থেকে disconnect হয় → keepalive ৫ মিনিটেই session শেষ, timeout ১২ ঘণ্টা করলেও লাভ নেই (keepalive তখনো প্যাকেট পাবে না)।
- `keepalive-timeout=0s` করলে stale session চিরকাল থাকবে — ভুল billing/accounting ও address-pool দখলের ঝুঁকি।
- তাই ফিরে আসার পর **ব্যবহারকারীর ইন্টারঅ্যাকশন ছাড়া auto-auth** দরকার: MAC cookie, MAC-username account, অথবা bypass binding।

---

## 5. সমাধানের অপশন

### Option A — MAC Cookie (global, recommended)

- `/ip/hotspot/profile set [find default=yes] login-by=mac,http-pap,mac-cookie`
- `/ip/hotspot/user/profile set [find default=yes] add-mac-cookie=yes`
- ফল: প্রথমবার login-এর পর router ডিভাইসের MAC-এ cookie রাখে; ফিরে এলে **login page ছাড়াই auto-login**।
- সুবিধা: সব user-এর জন্য কাজ করে, per-user config লাগে না।
- সতর্কতা: MAC-cookie auto-login লোকাল (cookie বৈধ থাকা পর্যন্ত RADIUS re-auth ছাড়া); blocked/expired account-ও cookie lifetime পর্যন্ত ঢুকতে পারে। Torongo sync `add-mac-cookie=false` ও `login-by` overwrite করতে পারে → **Torongo template-এও বদলানো দরকার**, নাহলে scheduler-guard লাগবে।
- Cookie lifetime: router-এ আলাদা ফিল্ড না থাকলে default (সাধারণত ৩ দিন) — ১২ ঘণ্টার জন্য যথেষ্ট; apply-এর সময় যাচাই করা হবে।

### Option B — Bashir-এর account MAC-username করা (billing-safe)

- Torongo panel-এ ওই ডিভাইসের **MAC-কে username** করে account তৈরি/কনভার্ট করা (login-by=mac আগেই চালু)।
- ফল: ফিরে এলে MAC দিয়ে RADIUS auth হবে — **প্রতিবার RADIUS চেক হয়, billing অক্ষত**, login page নেই।
- শর্ত: RADIUS অবশ্যই সাড়া দিতে হবে (নিচের D ঠিক করা লাগবে) এবং ডিভাইসের MAC stable হতে হবে।

### Option C — নির্দিষ্ট ডিভাইসের জন্য IP-binding bypass

- `/ip/hotspot/ip-binding add mac-address=<MAC> type=bypassed comment="Bashir auto"`
- ফল: ওই ডিভাইসে **কখনো login page আসে না**, সরাসরি ইন্টারনেট।
- সতর্কতা: RADIUS/billing সম্পূর্ণ bypass — শুধু নিজের/trusted ডিভাইস হলে ঠিক।

### Option D — RADIUS cleanup + timeout সমন্বয় (সব অপশনের সাথে দরকার)

- Unreachable `35.154.245.13` disable/remove (অথবা সবার শেষে রাখা) — নাহলে MAC/cookie auth timeout খাবে।
- `keepalive-timeout=5m → 1h` (ঘুমন্ত কিন্তু সংযুক্ত ডিভাইস বারবার না কাটার জন্য) — ১২ ঘণ্টার সমস্যা একা সমাধান করে না।
- `idle-timeout=30m` রাখা যায় বা ১–২ ঘণ্টা করা যায়।

---

## 6. প্রস্তাবিত প্যাকেজ

1. **Option A** (mac-cookie) + **Option D** (dead RADIUS disable + keepalive 1h) — সবচেয়ে দ্রুত, সব user-এর উপকার।
2. অথবা billing-safe চাইলে **Option B** (Bashir-এর MAC account) + D।
3. Torongo sync overwrite ঠেকাতে হয় template আপডেট, নাহলে একটি হালকা scheduler-guard (শুধু মান ভিন্ন হলে re-apply)।

**Backup (apply-এর আগে):** `/system/backup/save name=before-login-fix-2026-12-20`

**Rollback:**
- A: `login-by=mac,http-pap`, `add-mac-cookie=no` — cookie থাকলে `/ip/hotspot/cookie remove [find]`
- C: সংশ্লিষ্ট ip-binding remove
- D: RADIUS entry পুনরায় enable, timeout আগের মানে

**কখনো স্পর্শ করা হবে না:** PPPoE server/profile/secret/active, HS-TTL রুল, IPv6, WAN/NAT।

---

## 7. উত্তর দরকার

1. Bashir Khan-এর ডিভাইসের **MAC অথবা hotspot username (phone number)** কী? (active list-এ নাম নেই, সব RADIUS username)
2. উনি **পেইড customer** না নিজের/অফিস ডিভাইস? (Option C bypass হলে billing যাবে)
3. কোন অপশন অনুমোদন: **A (recommended)**, **B**, **C**, নাকি **A+B**?
4. Unreachable RADIUS Backup 2 (`35.154.245.13`) disable/remove করার অনুমতি আছে?
5. Torongo sync overwrite ঠেকাতে template বদলাতে পারবেন, নাকি router-এ scheduler-guard বসাব?

---

*Read-only snapshot: 30+ API jobs, 0 failures. Credentials এই ফাইলে নেই।*

---

## 8. Update — 2026-12-20 01:18 BD (router 2026-12-19 22:18, UTC+3)

### Operator কর্তৃক manual পরিবর্তন (22:06:53–22:07:19 router time / 01:06–01:07 BD)
- `/ip/hotspot/user/profile default`: **`add-mac-cookie=yes`**, `mac-cookie-timeout=3d`
- `/ip/hotspot/profile default`: **`login-by=mac,http-pap,mac-cookie`**, `mac-auth-mode=mac-as-username-and-password` (আগে ছিল `mac-as-username`)
  - ⚠️ `mac-auth-mode` পরিবর্তনটি খেয়াল রাখুন — MAC-username অ্যাকাউন্টগুলোতে RADIUS এখন password হিসেবেও MAC পাঠাবে।
- ফল: `22:07:26`-এ `7E:57:1A:27:28:46` MAC-login সফল; `/ip/hotspot/cookie` এ প্রথম cookie তৈরি (`expires-in≈2d23h48m`, `mac-cookie=true`)।

### "RADIUS server is not responding" টাইমলাইন (log buffer ~25h40m, 965 entry)
- মোট **231** বার (18 Dec 20:39:31 → 19 Dec 22:06:25 router time = 18 Dec 23:39 → 20 Dec 01:06 BD)।
- শেষবার: snapshot-এর **~12 মিনিট আগে** (22:06:25 router / 01:06 BD)।
- ঘণ্টাভিত্তিক:`17:00–22:00` router (20:00–01:00 BD) ও `09:00–11:00` router (12:00–14:00 BD)-এ burst সবচেয়ে বেশি।
- 22:07-এ প্রোফাইল পরিবর্তনের পর 12 মিনিটে নতুন `not responding` নেই; RADIUS auth সফল হচ্ছে (22:07:26 login)।

### RADIUS reachability (এখন, ping 4 packet)
| Server | Comment | Result |
|---|---|---|
| 192.46.212.67 | Torongo RADIUS Cloud | ✅ alive — 0% loss, ~189 ms |
| 188.42.81.135 | Torongo RADIUS Backup 1 | ✅ alive — 0% loss, ~163 ms |
| 35.154.245.13 | Torongo RADIUS Backup 2 | ❌ **down — 4/4 timeout, 100% loss** |

নোট: ping শুধু ICMP যাচাই করে (RADIUS auth UDP 2812, accounting UDP 2813); লগে কোন সার্ভার timeout করেছে তা লেখা থাকে না। Routeros Cloud → Backup1 → Backup2 ক্রমে চেষ্টা করে; dead Backup2 প্রতি ব্যর্থতায় অতিরিক্ত ~5s যোগ করে।
