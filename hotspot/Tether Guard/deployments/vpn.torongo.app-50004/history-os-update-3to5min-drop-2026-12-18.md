# 50004 — ৩–৫ মিনিট পর নেট droop / বাইরে থেকে ফিরে আবার login: history + live check (2026-12-18 17:18)

- **Router:** `vpn.torongo.app:50004` — CCR2116-12G-4S+, RouterOS `7.25.3` (build `2026-12-07`), uptime `18h20m56s`
- **Method:** read-only API snapshot + existing report history. **এই turn-এ কোনো config change/reboot/backups করা হয়নি।**
- **গোপনীয়তা:** কোনো credential/RADIUS secret এখানে নেই।

---

## ১) History: OS version ও অভিযোগের সময়রেখা

| তারিখ | RouterOS | সেই দিন 50004-এ যা হয়েছে/বলা হয়েছে |
|---|---|---|
| 11/30 | 7.24.4 stable | HS-TTL Tether Guard deploy (6 mangle rule) |
| 12/01 | 7.24.4 | `host removed: limiting addresses per mac` → messenger logout; single-session fix (`addresses-per-mac=2`) |
| 12/02 14:07 | 7.24.4 | user `01327999079` login failure — RADIUS reject |
| 12/02 রাত ~22:29 | **7.25.2** ( reboot ) | **প্রথম OS update**: 7.24.4 → 7.25.2; uptime 1h27m |
| 12/03–12/11 | — | **আমাকে 50004 নিয়ে কোনো অভিযোগ দেওয়া হয়নি** |
| 12/12 | 7.25.2 | power-outage reboot (~12:02), PSU2 fail; `keepalive-timeout` none → **5m** (15:12); disconnect/DHCP-churn diagnosis; 158 session `admin reset` (15:19) |
| 12/13 | — | কোনো 50004 report/অভিযোগ নেই |
| 12/14 | — | শুধু Walled Garden / bKash payment issue (disconnect নয়) |
| 12/15–12/16 | — | আমি অন্য router (50018) নিয়ে কাজ করেছি; 50004 অভিযোগ নেই |
| 12/17 | **7.25.3** | **দ্বিতীয় OS update** (build 12/07); ৫–৬ মিনিট disconnect diagnosis; HS-TTL full-IP block; ১৬:৩৮ own-AP whitelist; ২১:১৩ per-conn guard; ২১:৫৫ DHCP conflict cleanup → ২২:৫৫ quarantine rollback |
| 12/18 | 7.25.3 | ০৮–০৯টা: `*35` disable + `*16/*41` per-conn guard restore; ১৬:২২ Winbox থেকে ১৫১টি lease remove; ১৬:৫০ user profile change |

**অর্থাৎ:** "OS update-এর পর থেকে" বলা দুটি আসল update — 12/02 রাত (7.25.2) ও 12/12–12/17-এর মধ্যে (7.25.3)। কিন্তু ৩–৫ মিনিটের ড্রপের বর্ণনা আগে 12/12 (7.25.2) ও 12/17 (7.25.3) রিপোর্টে আছে; 7.24.4-এ একই ধরনের অভিযোগ ছিল না। তবে update নিজে কোনো bug প্রমাণিত নয় — update-এর পরের **config/policy পরিবর্তন**-গুলোই lar।

### আপনি আমাকে না বলা দিনগুলো (অভিযোগ ছিল না)
- **12/03 → 12/11** (৯ দিন), **12/13**, **12/14** (disconnect নয়; শুধু bKash payment), **12/15**, **12/16** — এই দিনগুলোতে 50004-এর কোনো "নেট কাটে / re-login" অভিযোগ আমার কাছে আসেনি। (অর্থাț "অভিযোগ নেই", এটা live-ভাবে "সব ঠিক" প্রমাণ নয় — সেই দিনগুলোর log এখন router-এ নেই।)

---

## ২) এখনকার live অবস্থা (17:18:07, read-only)

| আইটেম | মান |
|---|---|
| Uptime / CPU / RAM | 18h20m56s / **0%** / ~16.4 GB free — হার্ডওয়্যার সুস্থ |
| Temp / PSU | CPU 41°C, SFP 49°C; PSU1 `ok`, **PSU2 `fail`** (পুরনো সমস্যা) |
| Active session | **224** — এর মধ্যে **217টির uptime > 1 ঘণ্টা**, ৭টি ১–৪ মিনিট, **৫–৯ মিনিট = 0** |
| Log window | 16:22:54 → 17:18:11 (联轴 ~৫৫ মিনিট) |
| HS-TTL filter `*41` (per-conn drop) | **789 packets / 289,737 bytes** — কম |
| HS-TTL filter `*35` (full-IP drop) | **disabled=true** (counter frozen 330,719 pkts) |
| `HS-TTL-BLOCKED` list | ১১টি entry (AP MAC + `10.5.50.154` V2317), কিন্তু `*35` disabled হওয়ায় এদের সব ট্রাফিক কাটছে না |
| Pool `hs-pool-21` | used **132 / 1021** (16:22-এ অপারেটর ১৫১টি lease remove করার পর) |

**এখনকার স্ন্যাপশটে ৩–৫ মিনিটের mass logout দেখা যাচ্ছে না।** ২১৭টি সেশন ১ ঘণ্টার বেশি চলছে।

---

## ৩) কেন এই লক্ষণ দেখা যাচ্ছে — নিশ্চিত ও সম্ভাব্য কারণ

### A. "WiFi connected, No data connection; forget করে log in করলে কয়েক মিনিট চলে" — আগের HS-TTL full-IP block (আজ ঠিক করা হয়েছে)
- 12/17 রিপোর্টে confirms: পুরনো `*35` (`src-address-list=HS-TTL-BLOCKED` drop) যেকোনো IP-কে **৬০ সেকেন্ডের জন্য সম্পূর্ণ** কেটে দিত, এমনকি authorized ফোনকেও (TTL ৬৩ হলে) → ফোনে `No data connection`।
- Forget → নতুন login → নতুন session/IP → কিছুক্ষণ চলে → আবার block → আবার drop। এটাই আপনার বর্ণনার সাথে মিলে যায়।
- **আজ `*35` disabled** এবং `*16/*41` per-conn guard restore; live-এ `*41` মাত্র 789 packets drop করেছে → এখন আর পুরো ফোনের ট্রাফিক কাটা উচিত নয়।

### B. "বাইরে গিয়ে ফিরে এলে আবার login লাগে" — `keepalive-timeout=5m` + `add-mac-cookie=no`
- 12/12 15:12-এ অপারেটর `keepalive-timeout` কে `none` → **5m** করেছেন (রিপোর্টে লগ আছে)।
- **আজ 16:50:58** আবার Winbox থেকে user profile `default` পরিবর্তন: `add-mac-cookie=no`, `idle-timeout=none`, `keepalive-timeout=5m`, `shared-users=unlimited`।
- ৫ মিনিটের বেশি ডিভাইস সাড়া না দিলে host entry মুছে যায়; MAC-cookie না থাকায় ফিরে এলে silent auto-login হয় না → portal-এ আবার login করতে হয়।Log-এ ৫৫ মিনিটে **২৪টি `logged out: keepalive timeout`** আছে।

### C. "অটো-লগইনusers-কে forget + MAC binding করতে হয়" — RADIUS/billing policy (MikroTik-এর দোষ নয়)
- ৫৫ মিনিটে **৫৭টি `login failed`**:
  - `User "<MAC>" was not found or is unauthorized.` → MAC RADIUS-এ регистার নেই
  - `Device MAC (...) not registered. Device limit (1) reached. Use MAC Fresh on portal to switch device.` → **billing-এ device limit = 1**
  - `RADIUS accounting request not sent: no response` (৩২টি) → RADIUS server response সমস্যা
- এগুলো router config দিয়ে ঠিক করা যাবে না; RADIUS/billing-এ user/MAC/device-limit ঠিক করতে হবে।

### D. **নতুন confirmed: ether12 link flapping**
- 17:05–17:13-এ `ether12` **৯ বার link down / link up** (100M, full duplex)।
- যদি ether12-এ কোনো AP/switch/uplink থাকে, তবে সেই port-এর পেছনের সব client-এর net কিছুক্ষণের জন্য কেটে যাবে — ৩–৫ মিনিটের অভিযোগের সাথে মিলতে পারে।**এখনো নিশ্চিত নয় ether12-এ কী আছে** — port/AP ম্যাপ জানালে নিশ্চিত করা যাবে।

### E. DHCP churn (আগের থেকেই আছে)
- ৫৫ মিনিটে `180 deassigned` / `156 assigned`; ১৬:২২:৫৪-এ অপারেটর Winbox থেকে **১৫১টি lease remove** করেছেন (এটি manual action, RouterOS-এর স্বয়ংক্রিয় logout নয়)।
- কয়েকটি ডিভাইসে (যেমন `FE:41:C7:9A:C5:59`, `4E:55:D3:4C:49:FE`, `A4:CC:B9:53:74:73`) একাধারে deassign/assign + keepalive timeout দেখা গেছে —AP-side/WiFi-side instability-র ইঙ্গিত।

---

## ৪) সরাসরি উত্তর: "MikroTik-এ কি কোনো সমস্যা আছে?"

**না — হার্ডওয়্যার বা RouterOS-এর ত্রুটি প্রমাণিত নয়।** CPU 0%, RAM 16 GB free, uptime 18h+, তাপমাত্রা স্বাভাবিক, WAN/PPPoE চলছে, ২১৭টি সেশন ১ ঘণ্টার বেশি স্থিতিশীল।

তবুযে সমস্যা দেখা যাচ্ছে তার উৎস:
1. HS-TTL guard (আজ `*35` disabled করে ঠিক করা হয়েছে)
2. আজ ১৬:৫০-এ করা `add-mac-cookie=no` + ১২/১২-এ করা `keepalive-timeout=5m` → ফিরে এলে re-login
3. RADIUS-এ device limit 1 / unregistered MAC → "MAC Fresh" ঝামেলা
4. `ether12` link flap → সম্ভাব্য AP uplink-এর সমস্যা
5. PSU2 fail (হার্ডওয়্যার redundancy, কিন্তু এই ৫-মিনিট প্যাটার্নের কারণ নয়)

**OS update নিজে দোষী বলে প্রমাণ নেই; update-এর পরের policy/config পরিবর্তন + RADIUS + AP/link-এই কারণ।**

---

## ৫) পরবর্তী পদক্ষেপ (এখন কিছু বদলাইনি)

1. **ether12-এ কী আছে?** সেই port-এর AP/switch কি? link flap কেন হচ্ছে (cable/SFP/port/AP) — এটা সবচেয়ে নতুন ও দ্রুত যাচাইযোগ্য suspect।
2. আপনি যে ৩–৫ মিনিটের drop দেখেছেন, তার **ঠিক সময় + ফোনের MAC/IP** দিন — সেই সময় log/HS-TTL-BLOCKED/active মিলিয়ে নিশ্চিত করব।
3. চাইলে (backup + অনুমোদন সহ) পরীক্ষামূলকভাবে `add-mac-cookie` ও `keepalive-timeout` আগের মতো করে auto-login ফেরানো যাবে; RADIUS device-limit সার্ভার-সাইডে ঠিক করতে হবে।

*প্রস্তুত: 2026-12-18 17:2x (Asia/Dhaka) — live read-only ডেটা + আগের রিপোর্ট থেকে।*
