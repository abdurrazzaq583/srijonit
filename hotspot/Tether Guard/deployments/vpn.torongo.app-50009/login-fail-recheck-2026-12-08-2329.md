# `vpn.torongo.app:50009` — "no more sessions" পুনরায় চেক (2026-12-08 23:29, রাউটার সময়)

> **Read-only চেক — রাউটারে কোনো পরিবর্তন করা হয়নি।**

- **Router:** `Mikroitk1-05b71e65-ddf5-449d-a86e-634cf0849557` · CCR1009-7G-1C-1S+ · RouterOS **7.24.6 long-term**
- **Uptime:** 2w 3d 12h (কোনো reboot হয়নি)
- **Time zone:** Asia/Riyadh (+03:00) · রাউটার সময় **2026-12-08 23:29**
- **আগের চেক:** 22:47:48 → **এই চেক: 23:29:38** (প্রায় **৪২ মিনিট**)
- **ডেটা সোর্স:** memory log (বাফার 22:43:29 → 23:25:00) **+ disk log** `log.0.txt` / `log.1.txt` (22:39:46 → 23:29:38)

---

## ১. সরাসরি উত্তর

> **শেষ চেকের পর ৪২ মিনিটে "no more sessions are allowed for user" — একটিও নেই (০)।**
> একজনও এই কারণে login fail করেনি।

| উইন্ডো | ডেটা সোর্স | **no more sessions** | login failed (সব) | সফল login |
|---|---|---|---|---|
| 22:47:48 → 23:29:38 (**৪২ মিনিট**) | memory + disk | **০** ✅ | ৬৪ | ২৪৯ |
| 22:39:46 → 22:57:46 | `log.1.txt` | **০** ✅ | ৩১৪ | ১১৬ |
| 22:57:47 → 23:29:38 | `log.0.txt` | **০** ✅ | ৬৪ | ২০৮ |

> মোট কভারেজ **৫০ মিনিট**, তাতেও একটিও নেই।

---

## ২. ⚠️ কিন্তু কেন ০ — আসল কারণটা গুরুত্বপূর্ণ

**কারণ: `shared-users` এখন `1` নয়, `unlimited`।**

| প্রপার্টি | ডকুমেন্টে "applied" (আমাদের পরিবর্তন) | **এখন রাউটারে** | অবস্থা |
|---|---|---|---|
| `shared-users` (default profile) | `1` | **`unlimited`** | ❌ ফিরে গেছে |
| `addresses-per-mac` (৬টি server) | `3` | **`20`** | ❌ ফিরে গেছে |
| `mac-cookie-timeout` | `2w` | **`3d`** | ❌ ফিরে গেছে |
| `keepalive-timeout` | `2m` | `2m` | ✅ আছে |
| user profiles | `default` + `TNR` + `Unlimited-Hossain` | **শুধু `default`** | ❌ TNR/Unlimited নেই |
| local hotspot user | ৪৬৫ | **১** | ❌ কমে গেছে |

**অর্থ:** `shared-users=unlimited` থাকলে RouterOS কখনোই `no more sessions are allowed` দেবে না — সীমাটাই নেই। তাই **০ মানে "সমস্যা সমাধান হয়েছে" নয়, বরং "সীমা সরিয়ে ফেলা হয়েছে"।**

**প্রমাণ — এখন ২৪ জন user-এর একসাথে ২টি session:**

```
62:B4:C3:09:CC:D7  10.101.2.11  (4h21m, mac)   +  10.101.1.149 (47m, mac)
46:FA:E0:5F:E9:A7  10.103.4.18  (26m, mac-cookie) + 10.103.4.177 (14s, mac)
9A:E8:CB:72:38:14  10.105.1.29  (2h9m, mac)   +  10.105.3.210 (41m, mac)
FA:EC:86:19:02:E7  10.105.1.34  (11h55m, mac) +  10.105.7.180 (20m, mac)
C2:A8:0E:F9:89:74  10.103.5.34  (14h37m, mac-cookie) + 10.103.4.137 (46m, mac)
299067655432       10.101.6.46  (1d1h38m, mac-cookie) + 10.101.1.153 (50m, cookie)
… মোট ২৪ জন (২২টি MAC-identity, ২টি phone/user)
```

> `shared-users=1` থাকলে এগুলো দ্বিতীয় session-এ আটকে যেত এবং `no more sessions` লগ হতো।

---

## ৩. তাহলে এই ৪২ মিনিটে যে ৬৪টি login failure হয়েছে — কী কী?

| কারণ | সংখ্যা (৪২ মিনিট) | ব্যাখ্যা |
|---|---|---|
| `User "…" was not found or is unauthorized` | **৫৯–৬৩** | সবই **randomized/private MAC** (৪১টি আলাদা MAC), phone/user আইডি না থাকায় RADIUS-এ user নেই — **স্বাভাবিক**, এরপর login page আসে |
| `already authorizing, retry later` | **৩** | দুটি ডিভাইস দুইবার একসাথে auth পাঠিয়েছে — **১ সেকেন্ড পরই সফল login** ✅ |
| `mac auth is already in progress` | **১–২** | একই ডিভাইসের দ্বিগুণ MAC-auth attempt |
| `no more sessions are allowed` | **০** | — |

### `already authorizing` — প্রমাণ যে ক্ষতিকর নয়

```
23:05:39 | 276423072347 (10.102.3.208): trying to log in by http-pap
23:05:39 | 276423072347 (10.102.3.208): login failed: already authorizing, retry later
23:05:40 | 276423072347 (10.102.3.208): logged in          ← ১ সেকেন্ড পরেই সফল
```

### `not found` করা MAC-গুলো আসলে কারা?

| যাচাই | ফল |
|---|---|
| distinct MAC | **৪০–৪২** (সবই locally-administered = **randomized MAC**) |
| DHCP lease আছে | **৩৭ / ৪২** → ডিভাইস সংযুক্ত আছে, শুধু registered নয় |
| এখন active (নিজ MAC দিয়ে) | ২টি |
| পরে **অন্য username-এ** (voucher/phone) login করেছে | **হ্যাঁ** — যেমন `5E:A6:35:CE:3D:6C` → `128613713349` হিসেবে active |

> অর্থাৎ এরা ব্যর্থ গ্রাহক নয় — **randomized MAC নিয়ে আসা ডিভাইস**, MAC-auth-এ match না পেয়ে login page-এ গিয়ে voucher/phone দিয়ে ঢুকছে। এটাই স্বাভাবিক ফ্লো।

---

## ৪. আগের MAC-storm এখন শান্ত

| আইটেম | আগের চেক (22:47) | **এখন (23:29)** |
|---|---|---|
| MAC `6E:2B:38:02:F8:2B` events | ৫৫৭ (৪৬ সেকেন্ডে ২৭২ ফেইল) | **৪টি** (৪১ মিনিটে) |
| ওই MAC-এর active session | ৩ | **১** |
| লগ বাফার কভারেজ | ৮ মিনিট | **৪২–৫০ মিনিট** ✅ |
| লগ ফাইল | — | **disk log চালু** (`log.0.txt`, `log.1.txt`) ✅ |

→ লগ আর ভরে যাচ্ছে না, ইতিহাসও এখন disk-এ রাখা হচ্ছে (ভালো দিক)।

---

## ৫. logout-এর কারণ (৪২ মিনিট)

| কারণ | সংখ্যা | মন্তব্য |
|---|---|---|
| `keepalive timeout` | ১৪৬ | স্বাভাবিক (keepalive=2m) |
| `host removed: mac roaming to other hotspot server` | **১১৭** | ⚠️ AP/server বদল — roaming এখনো ঘন (পুরনো session মরে না) |
| `idle timeout` | ৬ | স্বাভাবিক |
| `host removed: dhcp entry overrides dynamic one` | ৪ | DHCP/hotspot দ্বন্দ্ব — মাঝেমধ্যে |

---

## ৬. সার্ভিস অবস্থা

| আইটেম | মান |
|---|---|
| Active session | **৫৪৩** (radius ৪২৬ · local ১১৭) |
| সফল login (৪২ মিনিট) | **২৪৯** (≈৬/মিনিট) |
| login-by বিতরণ | mac-cookie **৩২৮** · mac **১৪৫** · http-pap **৫৯** · cookie **১১** |
| Multi-session user | **২৪** (shared-users=unlimited হওয়ায়) |
| সার্ভারে `addresses-per-mac` | **২০** (সব ৬টি) |
| profile-এ `addresses-per-mac` | সেট নেই (`unset`) |
| local hotspot user | **১** |
| DHCP server/bad | dhcp1–5 ঠিক · **dhcp6 `invalid=true`** (ether6 link down) — পুরনো সমস্যা |

---

## ৭. সিদ্ধান্ত

| প্রশ্ন | উত্তর |
|---|---|
| শেষ চেকের পর কেউ "no more sessions"-এ fail করেছে? | ❌ **না — ০ (৪২ মিনিট, disk log সহ ৫০ মিনিট)** |
| তাহলে সমস্যা কি শেষ? | ⚠️ **প্রমাণ নয়** — `shared-users` এখন `unlimited`, তাই ওই error আসাই সম্ভব না। ২৪ জনের ২টি করে session চলছে |
| অন্য কোনো failure? | হ্যাঁ — ৬৩টি `user not found` (randomized MAC, স্বাভাবিক), ৩টি `already authorizing` (১ সেকেন্ডে সফল), ১–২টি mac-auth-in-progress |
| গ্রাহক কি ভুগছেন? | না — ৫৪৩ active, ৪২ মিনিটে ২৪৯ সফল login |
| ⚠️ নতুন সমস্যা? | **policy ভ্যালু ফিরে গেছে** — `shared-users` 1→unlimited, `addresses-per-mac` 3→20, `mac-cookie` 2w→3d, profile `TNR`/`Unlimited-Hossain` নেই, local user ৪৬৫→১ |

### ৭.১ কেন ফিরে গেল — সম্ভাব্য কারণ

1. **কনফিগ restore/import** — `/file`-এ `Last Backup.backup` (659,045 B) আছে, যেটি আমাদের `before-policy-2026-12-08.backup` (642,636 B)-এর চেয়ে **বড়** → অন্য একটি ব্যাকআপ থেকে restore হয়ে থাকতে পারে।
2. **Panel/TNRSOFT sync** — `TNRSOFT_Remote LT2P` টানেল সক্রিয়; panel যদি hotspot profile/user push করে, আমাদের হাতের value overwrite হতে পারে।
3. **ম্যানুয়াল পরিবর্তন** (Winbox/api)।
4. **প্রমাণের সীমা:** disk log মাত্র ৫০ মিনিট রাখে (`disk-lines-per-file` ছোট), তাই "কে, কখন" — লগে নেই। `/log`-এ কোনো `changed by`/`added by` লাইন নেই।

### ৭.২ করণীয় (আপনি বললে)

| # | কাজ | কেন |
|---|---|---|
| ১ | সময় অঞ্চল ও কনফিগ কে বদলাল — নিশ্চিত করা (restore করেছিলেন কি?) | ভবিষ্যতে যাতে আবার না হয় |
| ২ | চাইলে `shared-users=1`, `addresses-per-mac=3`, `mac-cookie=2w` **আবার apply** | single-device নীতি ফিরবে |
| ৩ | ⚠️ apply করার আগে **backup** (`before-repolicy-2026-12-08`) | rollback সহজ হবে |
| ৪ | logging বাড়ানো: `memory-lines=3000`, `disk-lines-per-file=5000` | "কে বদলাল" ধরা যাবে |
| ৫ | `dhcp6 invalid=true` দেখা (ether6) | অকারণ error এড়াতে |

> **সতর্কতা:** `shared-users=1` ফিরিয়ে দিলে, ২৪ জন multi-session user-এর দ্বিতীয় session আটকে **আবার `no more sessions` লগ আসতে পারে** — তবে `keepalive=2m` থাকায় ghost session দ্রুত মরবে, তাই সংখ্যা আগের ৫৬/ঘণ্টার চেয়ে অনেক কম হওয়ার কথা।

---

## ৮. রেফারেন্স

- স্ক্রিপ্ট: `recheck-nms-50009.js`, `detail-fails-50009.js`, `detail2-fails-50009.js`, `multi-session-50009.js`, `verify-policy-50009.js`, `state-50009.js`, `disklog2-50009.js`
- ডেটা: memory log + `/file/read` দিয়ে `log.0.txt` / `log.1.txt` (মোট ১,৭৭২ লাইন, ২২:39:46 → ২৩:২৯:38)
- আগের চেক: `no-more-sessions-check-2026-12-08-2237.md`, `login-fail-check-2026-12-08-2247.md`
- প্রয়োগ-রেকর্ড: `policy-change-2026-12-08.md`, `policy-audit-and-actions.md` (§ hard-equality vs বর্তমান)
- **রাউটারে কোনো পরিবর্তন করা হয়নি।**
