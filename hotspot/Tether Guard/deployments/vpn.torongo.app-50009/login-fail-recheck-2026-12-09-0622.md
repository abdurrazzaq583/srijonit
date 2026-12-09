# `vpn.torongo.app:50009` — আবার চেক: "no more sessions" (2026-12-09 06:22 রাউটার সময়)

> **Read-only চেক — রাউটারে কোনো পরিবর্তন করা হয়নি।**

- **Router:** `Mikroitk1-05b71e65-ddf5-449d-a86e-634cf0849557` · CCR1009-7G-1C-1S+ · RouterOS **7.24.6 long-term**
- **Uptime:** 2w 3d (reboot হয়নি) · Time zone Asia/Riyadh (+03:00)
- **চেক সময়:** **2026-12-09 06:22:00**
- **আগের রিপোর্ট:** 2026-12-08 23:29:38 → **পার্থক্য ৪১১ মিনিট (≈৬ ঘ ৫১ মি)**
- ⚠️ **লগ কভারেজ:** disk log rotate হওয়ায় বর্তমানে শুধু **05:09:53 → 06:22:08 (৭২ মিনিট)** পাওয়া গেছে। ২৩:২৯ → ০৫:০৯-এর মধ্যবর্তী সময়ের লগ আর নেই।

---

## ১. সরাসরি উত্তর

> ## ❌ "no more sessions are allowed for user" — **পাওয়া যায়নি, ০ (শূন্য)**
> ৭২ মিনিটের ১,৮৪১টি unique লগ ইভেন্টে **একটিও নেই**। শেষ ১০ / ৩০ / ৬০ মিনিটেও **০**।

| উইন্ডো | unique lines | **no more sessions** | login failed | সফল login |
|---|---|---|---|---|
| শেষ ১০ মিনিট | ৫৫৯ | **০** ✅ | ২২ | ১২৮ |
| শেষ ৩০ মিনিট | ১,২৪৭ | **০** ✅ | ৫২ | ২৮৭ |
| শেষ ৬০ মিনিট | ১,৭২৫ | **০** ✅ | ৯১ | ৪১৮ |
| **পুরো কভারেজ (৭২ মি)** | **১,৮৪১** | **০** ✅ | ৯৯ | ৪৫৪ |

---

## ২. এই ৭২ মিনিটে যে ৯৯টি login failure হয়েছে

| কারণ | সংখ্যা | ব্যাখ্যা |
|---|---|---|
| `User "…" was not found or is unauthorized` | **৯৩** | **৪৯টি আলাদা identifier** — ৪৮টি randomized/private MAC + ১টি phone (`565432777855`)। MAC-auth-এ RADIUS-এ user নেই → login page আসে (স্বাভাবিক ফ্লো) |
| **`Account subscription has expired`** | **৫** | ⚠️ **আসল গ্রাহক-সমস্যা** — panel-পাশে প্যাকেজের মেয়াদ শেষ (নিচে §৩) |
| `mac auth is already in progress` | **১** | একই ডিভাইসের দ্বিগুণ MAC-auth attempt (`F2:86:02:07:2D:CF`) |

### সবচেয়ে বেশি `not found` হওয়া MAC

```
8x D6:C3:55:6E:35:88     7x 16:68:38:50:89:D0     5x FE:BD:C1:A3:44:8F
5x 3A:D5:B9:1F:99:3D     4x 3A:FF:CE:95:E6:5F     4x CE:26:21:C7:23:02
```
সবই **locally-administered (randomized) MAC** → ফোন/ল্যাপটপের "Private Wi-Fi Address"। এগুলো ব্যর্থ গ্রাহক নয়; MAC-identity মিলে না গেলে login page-এ গিয়ে voucher/phone দিয়ে ঢোকে (৪৫৪টি সফল login-ই তার প্রমাণ)।

---

## ৩. ⚠️ নতুন ও গুরুত্বপূর্ণ: `Account subscription has expired` (৫ বার, ২ জন)

| সময় | User | IP | Server |
|---|---|---|---|
| 06:13:54 | `623051243345` | 10.103.5.36 | hs-ether3-jahrany |
| 06:14:46 | `143313157187` | 10.101.1.61 | hotspot1 |
| 06:18:15 | `143313157187` | 10.101.1.61 | hotspot1 |
| 06:18:29 | `143313157187` | 10.101.1.61 | hotspot1 |
| 06:18:32 | `143313157187` | 10.101.1.61 | hotspot1 |

- এটি **RADIUS/panel থেকে আসা reply** — অর্থাৎ মেয়াদ শেষ হয়েছে; MikroTik ঠিকভাবে আটকে দিচ্ছে ✅
- `143313157187` **৪ মিনিটে ৪ বার** চেষ্টা করেছে → গ্রাহক বারবার login page-এ ফিরছে, সম্ভবত মেয়াদ শেষ বুঝতে পারছে না।
- **করণীয়:** panel (TNR Soft) থেকে ওই ২টি account-এর মেয়াদ/প্যাকেজ যাচাই — রিনিউ করলে ঠিক হয়ে যাবে। রাউটারে কিছু করার নেই।

---

## ৪. "no more sessions" না আসার কারণ আগের মতোই — সীমা নেই

| প্রপার্টি | ডকুমেন্টে applied | **এখন** |
|---|---|---|
| `shared-users` | `1` | **`unlimited`** |
| `addresses-per-mac` (৬ server) | `3` | **`20`** |
| `mac-cookie-timeout` | `2w` | **`3d`** |
| `keepalive-timeout` | `2m` | `2m` ✅ |
| local hotspot user | ৪৬৫ | **১** |

**এখন ৪৮৯টি active session, তার মধ্যে ৩৯ জন user-এর ২টি করে session** (`1A:B1:B6:0E:65:B5`, `62:B4:C3:09:CC:D7`, `E2:69:71:22:C2:DB`, …)।

> `shared-users=unlimited` থাকায় দ্বিতীয় session ব্লক হয় না → `no more sessions` error **আসাই সম্ভব না**। অর্থাৎ ০ ফলাফল **"ঠিক হয়েছে"-এর প্রমাণ নয়**, বরং **সীমা সরানো আছে**।

---

## ৫. logout ও লোড

| কারণ | সংখ্যা (৭২ মি) | মন্তব্য |
|---|---|---|
| `keepalive timeout` | **২৫৩** | স্বাভাবিক (keepalive=2m) |
| `host removed: mac roaming to other hotspot server` | **১৯৪** | ⚠️ roam ঘন — এক AP থেকে অন্য AP-তে গেলে পুরনো session মরে |
| `idle timeout` | ৯ | স্বাভাবিক |
| `dhcp entry overrides dynamic one` | ১ | মাঝেমধ্যে |

| আইটেম | মান |
|---|---|
| Active session | **৪৮৯** (radius ৪৫৫ · local ৩৩) |
| সফল login (৭২ মি) | **৪৫৪** (≈৬.৩/মিনিট) |
| সার্ভার | ৬টি, `addresses-per-mac=20` |
| local hotspot user | ১ |

---

## ৬. সিদ্ধান্ত

| প্রশ্ন | উত্তর |
|---|---|
| "no more sessions" পাওয়া গেছে? | ❌ **না — ০** (৭২ মিনিট, ১,৮৪১ লাইন; শেষ ১০/৩০/৬০ মিনিটেও ০) |
| পুরো ৬ ঘ ৫১ মিনিট যাচাই হয়েছে? | ⚠️ না — log rotate হওয়ায় শুধু শেষ **৭২ মিনিট** |
| তাহলে সমস্যা নেই? | ⚠️ **প্রমাণ নয়** — `shared-users=unlimited`, ৩৯ জনের ২ session চলছে |
| গ্রাহক-সমস্যা আছে? | **হ্যাঁ, ছোট পরিসরে** — ২ জনের **মেয়াদ শেষ** (`Account subscription has expired`), panel থেকে রিনিউ দরকার |
| রাউটারে কিছু করতে হবে? | এই মুহূর্তে না; চাইলে single-device নীতি ফেরানো যায় (নিচে) |
| roam সমস্যা? | এখনো ঘন (৭২ মিনিটে ১৯৪টি roaming logout) |

### করণীয়

1. **Panel:** `623051243345`, `143313157187` — মেয়াদ/প্যাকেজ চেক করে রিনিউ।
2. **ঐচ্ছিক (single-device নীতি ফেরাতে):**
   ```
   /system backup save name=before-repolicy-2026-12-09
   /ip hotspot user profile set [find name=default] shared-users=1 addresses-per-mac=3 mac-cookie-timeout=2w
   /ip hotspot set [find] addresses-per-mac=3
   ```
   ⚠️ এরপর ৩৯ জন multi-session user-এর দ্বিতীয় session আটকে **আবার `no more sessions` লগ আসতে পারে** (তবে `keepalive=2m` থাকায় কম)।
3. **লগ রাখার সময় বাড়ান** (নাহলে ৭২ মিনিট পরেই ইতিহাস হারায়):
   ```
   /system logging action set [find name=memory] memory-lines=3000
   /system logging action set [find name=disk] disk-lines-per-file=5000 disk-file-count=5
   ```

---

## ৭. রেফারেন্স

- স্ক্রিপ্ট: `nowcheck-nms-50009.js`, `unique-fails-50009.js`, `disklog2-50009.js`
- সোর্স: memory log (05:49:46 → 06:22:08) + `log.0.txt` (549 লাইন) + `log.1.txt` (1,000 লাইন) → dedupe করে **১,৮৪১ unique**
- আগের রিপোর্ট: `login-fail-recheck-2026-12-08-2329.md`, `login-fail-check-2026-12-08-2247.md`, `no-more-sessions-check-2026-12-08-2237.md`
- **রাউটারে কোনো পরিবর্তন করা হয়নি।**
