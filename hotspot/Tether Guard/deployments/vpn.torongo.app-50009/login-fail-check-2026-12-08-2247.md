# LAST 7 / 10 মিনিট — login failed চেক (2026-12-08 22:47, রাউটার সময়)

- **Router:** `vpn.torongo.app:50009` · RouterOS 7.24.6 · Asia/Riyadh (+03:00)
- **চেক সময়:** `22:39:38 → 22:47:48`
- **লগ বাফার:** unique **৮০৭** entry, কিন্তু কভারেজ মাত্র **৮ মিনিট** ⚠️ (নিচে কারণ)
- **বর্তমান active session:** ৫৫৪
- Read-only চেক — কিছু বদলানো হয়নি।

---

## ১. সরাসরি উত্তর

> **শেষ ৭ মিনিটেও নয়, শেষ ১০ মিনিটেও নয় — "no more sessions are allowed for user" = ০ (শূন্য)**
> বাফারে এখন **একটিও** নেই (`no more sessions` count = ০)।

| উইন্ডো | total log | **no more sessions** | login failed (সব) | successful login |
|---|---|---|---|---|
| **শেষ ৭ মিনিট** | ৭৯৮ | **০** ✅ | ৩০৩ | ৪৫ |
| **শেষ ১০ মিনিট** | ৭৯৮ | **০** ✅ | ৩০৩ | ৪৫ |
| শেষ ১৫ মিনিট | ৭৯৮ | **০** ✅ | ৩০৩ | ৪৫ |

> নোট: বাফার ৮ মিনিটের বেশি পুরনো রাখছে না, তাই ৭ ও ১০ মিনিট একই ডেটা দেখাচ্ছে।

---

## ২. তাহলে ওই সময়ে login failed হয়েছিল কী কারণে?

| কারণ (message) | সংখ্যা | ব্যাখ্যা |
|---|---|---|
| `mac auth is already in progress` | **২৭৬** | ⚠️ একটি ডিভাইসের storm — নিচে §৩ |
| `User "…" was not found or is unauthorized` | ১৪ | MAC-identity — লোকাল/RADIUS-এ user নেই (স্বাভাবিক) |
| `host is removed` | ৭ | roam/keepalive-এ host সরে যাওয়া |
| `Device MAC (2A:27:AE:57:8D:EE) not registered. Device limit (1) reached` | **১** | ✅ **panel-পাশের device-lock কাজ করছে** (`512672304964`, 10.101.1.147) |

**শেষ ৫ মিনিটে (22:42:48–22:47:48):** মাত্র **১১টি** failure (সবই "user not found") এবং **৩১টি সফল login** → পরিস্থিতি স্বাভাবিক।

---

## ৩. ⚠️ একমাত্র অস্বাভাবিক ঘটনা — MAC storm (একটি ডিভাইস)

| প্রপার্টি | মান |
|---|---|
| MAC | **`6E:2B:38:02:F8:2B`** (locally-administered / **randomized MAC**) |
| Server | `hs-ether5-wave bansar` |
| ঘটনা | **২৭২টি** `mac auth is already in progress` |
| সময় | `22:39:38 → 22:40:24` (**৪৬ সেকেন্ড**) |
| IP বৈচিত্র্য | **~২৪০টি ভিন্ন IP** একই MAC-এ, ওই ৪৬ সেকেন্ডে |
| Hotspot host entry | **২০টি** (একই MAC) |
| Active session এখন | **৩টি** (10.105.1.147 · 10.105.7.170 · 10.105.3.207) |
| সবচেয়ে বড় session | `10.105.7.170` — **uptime 1d 38m**, out **৫.৯৮ GB** |

### লক্ষণীয়

1. `logged out: **host removed: limiting addresses per mac**` — অর্থাৎ আমাদের `addresses-per-mac=3` সীমা কাজ করছে, কিন্তু ডিভাইসটি বারবার নতুন IP নিয়ে ফিরে আসছে।
2. Hotspot host-এ এই MAC-এর সাথে **পাবলিক IP** (`101.x`, `102.x`) ও `10.13x.x` ঠিকানা দেখা যাচ্ছে — সাধারণ ক্লায়েন্ট আচরণ নয়।
3. ফল: প্রতি সেকেন্ডে ৫–৬টি log line → **লগ বাফার ভরে যাওয়া** (৮ মিনিটে ৮০৭ entry ≈ ১০০+/মিনিট)। এ কারণেই আগের "no more sessions" ইতিহাস বাফার থেকে মুছে গেছে।

> **এটি "no more sessions" নয়** — ভিন্ন error, এবং ভিন্ন ডিভাইস। তবে এটিই এখন সবচেয়ে বড় log-noise ও সম্ভাব্য sharing/spoofing সন্দেহের জায়গা।

---

## ৪. সিদ্ধান্ত

| প্রশ্ন | উত্তর |
|---|---|
| শেষ ৭ মিনিটে কারো "no more sessions"-এ login fail? | ❌ **না — ০** |
| শেষ ১০ মিনিটে? | ❌ **না — ০** |
| অন্য কোনো login failure? | হ্যাঁ — ২৭৬টি "mac auth in progress" (একটি ডিভাইস), ১৪টি user-not-found, ৭টি host-removed, ১টি panel device-lock |
| গ্রাহক সেবা ব্যাহত? | না — ৫৫৪ active session, ৫ মিনিটে ৩১টি সফল login |
| এখন কিছু বদলানো দরকার? | "no more sessions"-এর জন্য নয়। তবে §৩ ডিভাইসটি দেখা দরকার |

### প্রস্তাবিত পরবর্তী ধাপ (ঐচ্ছিক)

1. `6E:2B:38:02:F8:2B`-এর মালিক শনাক্ত করুন (AP `hs-ether5-wave bansar`, ঠিকানা 10.105.7.170-এ ৬ GB ব্যবহার) — সম্ভবত একটি ফোন/রাউটার যেটি private MAC ব্যবহার করছে ও দ্রুত reconnect করছে।
2. দরকার হলে ওই MAC-কে ব্লক/`ip-binding type=blocked` — log storm বন্ধ হবে, বাফারও স্বাভাবিক হবে।
3. log buffer-এর জন্য `/system logging` থেকে `hotspot,debug` বাদ দেওয়া যায় (তাহলে ইতিহাস বেশি দিন থাকবে) — তবে ডায়াগনস্টিক detail কমে যাবে।

---

## ৫. রেফারেন্স

- স্ক্রিপ্ট: `check-nms-7-10min-50009.js`, `analyze-fails-50009.js`, `analyze-macauth-50009.js`, `check-macstorm-50009.js`
- আগের চেক: `no-more-sessions-check-2026-12-08-2237.md` (তখন ৩ মিনিটে ০, ৬০ মিনিটে ৫৬)
- **রাউটারে কোনো পরিবর্তন হয়নি।**
