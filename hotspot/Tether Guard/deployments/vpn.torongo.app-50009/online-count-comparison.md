# Online সংখ্যা তুলনা — Panel 442 vs MikroTik Active 484

- **Router:** `vpn.torongo.app:50009` · `Mikroitk1-05b71e65…` · CCR1009 · RouterOS 7.24.6 long-term
- **Captured:** 2026-12-08 · **read-only — কোনো পরিবর্তন করা হয়নি**

---

## ১. প্রশ্নের সরাসরি উত্তর

**না — panel-এর 442 জন মানে 442 জন সক্রিয়ভাবে internet ব্যবহার করছে না।**

Router-এর লাইভ measurement:

| শ্রেণি | সংখ্যা |
|---|---|
| `/ip/hotspot/active` মোট session | **484** |
| শেষ ১ মিনিটে traffic করেছে | **303** (63%) |
| ৩০ মিনিটের বেশি idle | **128** |
| ১৫ মিনিটের বেশি idle (server idle-timeout=15m হওয়া সত্ত্বেও) | **136** |
| মোট traffic < 10 KB | **37** |
| Upload (bytes-out) = 0 | **12** |

অর্থাৎ বাস্তবে সক্রিয় client ≈ **৩০০–৩৩০**, বাকিরা "logged in কিন্তু নিষ্ক্রিয়" বা ghost session।

---

## ২. ৪৮৪ কেন — এবং ৪৪২ কেন কম

### যা যাচাই করে বাদ দেওয়া হয়েছে

| সন্দেহ | ফলাফল |
|---|---|
| একই user একাধিকবার login (double session) | ❌ **নেই** — ৪৮৪ session = ৪৮৪ distinct user, duplicate 0 |
| `addresses-per-mac=2` এর কারণে ডাবল এন্ট্রি | ❌ প্রভাব নেই (duplicate 0) |
| Session-এ traffic একেবারেই নেই | ❌ নেই — সব session-এ কোনো না কোনো byte আছে |

### ৪৮৪-এর গঠন

| ভাগ | সংখ্যা |
|---|---|
| RADIUS-authenticated (`radius=true`) | **309** |
| Local-user authenticated (`radius=false`) | **175** |
| Login method: `mac-cookie` | 339 |
| Login method: `mac` | 90 |
| Login method: `http-pap` | 49 |
| Login method: `cookie` | 5 |
| Login method: `admin` | 1 |
| Username = MAC address | 241 |
| Username = ফোন নম্বর | 240 |

### Idle বিতরণ (idle-time)

| Idle সময় | Session |
|---|---|
| < 15 মিনিট | 348 |
| 15 মিনিট – ১ ঘণ্টা | 17 |
| ১ – ৩ ঘণ্টা | 45 |
| ৩ – ১২ ঘণ্টা | 56 |
| > ১২ ঘণ্টা | 18 |

**সবচেয়ে বেশি idle:** `D6:B0:CF:B2:EB:B5` — 1 দিন 3 ঘণ্টা idle, মোট traffic মাত্র 40 byte, তবু `active`-এ আছে।

---

## ৩. মূল কারণ (evidence-ভিত্তিক)

### কারণ ১ — Router মৃত session ছাড়ছে না (`keepalive-timeout=none`)

সব ৬টি HotSpot server-এ:

```
idle-timeout     = 15m
keepalive-timeout = none
addresses-per-mac = 2
```

`keepalive-timeout=none` মানে client সত্যিই আছে কি না তা router যাচাই করে না। ফলে ডিভাইস চলে গেলেও session রয়ে যায়। প্রমাণ:

- ১৫ মিনিটের বেশি idle হওয়া সত্ত্বেও **১৩৬টি session টিকে আছে** (idle-timeout=15m থাকার পরেও)।
- এর মধ্যে **১২৬টি `mac` / `mac-cookie` login** — অর্থাৎ device নিজে থেকে MAC দিয়ে auto-login হয়েছিল, পরে আর traffic দেয়নি।
- এই ১৩৬টির **সবগুলোই** `radius=true`।

### কারণ ২ — Panel তার নিজের হিসাব রাখে (RADIUS accounting)

- Profile-এ `radius-accounting=true`, `interim-update=5m`।
- Panel সাধারণত RADIUS interim/stop হিসাব ধরে "online" দেখায়। যে session interim পাঠায় না বা panel তার নিজের timeout-এ বন্ধ করে দেয়, সেটি panel-এ offline হয়ে যায় — কিন্তু router-এ থেকে যায়।
- Measured: router-এ ১ ঘণ্টার বেশি idle session = ১১৯টি; ৬ ঘণ্টার বেশি = ৩৬টি। Panel ৪৪২ দেখাচ্ছে (অর্থাৎ ৪২টি কম) — এটি এই ghost session-গুলোর একটি অংশের সাথে সঙ্গতিপূর্ণ।

### কারণ ৩ — Snapshot timing / sync lag

- ১৫ মিনিটের মধ্যে router-এর count নিজেই বদলেছে: **491 → 482 → 484**।
- Panel যদি কয়েক মিনিট পরপর sync করে, তাহলে তার সংখ্যা সর্বদা কিছুটা পুরনো — ৪০-এর কম-বেশি স্বাভাবিক।

---

## ৪. কোন সংখ্যাটি "সত্যি"?

| দৃষ্টিকোণ | সংখ্যা | অর্থ |
|---|---|---|
| Panel "Online" | 442 | panel-এর হিসাব: RADIUS session / subscriber online |
| Router `/ip hotspot active` | 484 | router-এ logged-in session (মৃতসহ) |
| সত্যিকারের সক্রিয় (≤1m traffic) | **303** | এই মুহূর্তে internet ব্যবহার করছে |
| ≤5m traffic | 333 | প্রায় সক্রিয় |

> **সিদ্ধান্ত:** কোনোটিই "কতজন client internet পাচ্ছে" এর নিখুঁত উত্তর নয়। সবচেয়ে বাস্তব চিত্র **~৩০০–৩৩০**।

---

## ৫. কেন এতে সমস্যা (ও সমাধানের দিক)

| প্রভাব | ব্যাখ্যা |
|---|---|
| Panel-এ online সংখ্যা বাড়তি/কমতি দেখায় | ghost session panel-এ গণ্য হয় না, router-এ থাকে |
| একই user আবার login করতে গেলে `no more sessions are allowed` | `shared-users=1`, আর পুরনো ghost session এখনো active — log-এ এই error পাওয়া গেছে |
| RADIUS accounting-এ session দীর্ঘ সময় খোলা থাকে | interim/stop-এ সময় ভুল দেখাতে পারে |

### সম্ভাব্য সমাধান (এখন কিছু করা হয়নি)

1. **`keepalive-timeout` সেট করা** (যেমন `2m`–`5m`) — মৃত ডিভাইস দ্রুত বাদ যাবে; তবে খুব কম সময় দিলে idle-but-connected client-ও logout হতে পারে।
2. **`idle-timeout` কমানো** (১৫মি → ৫মি) — ghost session কমবে।
3. **অপ্রয়োজনীয় `mac` login বন্ধ করা** (`login-by=http-pap,cookie`) — ২৪১টি MAC-username session-এর মূল উৎস; তবে auto-login সুবিধা কমে যাবে।
4. **পুরনো ghost session ম্যানুয়ালি সরানো** (`/ip hotspot active remove`) — তাৎক্ষণিক সমাধান, device ফিরলে আবার login হবে।

---

## ৬. উপসংহার

| প্রশ্ন | উত্তর |
|---|---|
| Panel 442 = সবাই internet পাচ্ছে? | **না** — প্রকৃত সক্রিয় ≈ ৩০০–৩৩০ |
| Router-এ 484 কেন? | logged-in session-এর মোট সংখ্যা; ১৩৬টি ১৫ মিনিটের বেশি idle ghost session |
| ৪২-এর পার্থক্য কেন? | ghost/mac session panel-এ ইতিমধ্যে offline + panel-এর sync timing |
| Duplicate session? | **নেই** (484 = 484 distinct user) |
| কোনো পরিবর্তন করা হয়েছে? | **না — read-only** |

> প্রয়োজন হলে ৪৮৪টি active session-এর পূর্ণ তালিকা (username, MAC, IP, idle, bytes) CSV আকারে বের করে দিতে পারি — panel-এর ৪৪২ তালিকার সাথে মিলিয়ে ঠিক কোন ৪২টি আলাদা তা ধরা যাবে।
