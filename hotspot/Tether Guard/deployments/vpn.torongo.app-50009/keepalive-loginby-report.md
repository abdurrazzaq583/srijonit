# keepalive-timeout ও login-by — RADIUS dependency রিপোর্ট

- **Router:** `vpn.torongo.app:50009` · CCR1009 · RouterOS 7.24.6 long-term
- **Captured:** 2026-12-08 · **read-only — কোনো পরিবর্তন করা হয়নি**

---

## ১. সংক্ষিপ্ত উত্তর

| প্রশ্ন | উত্তর |
|---|---|
| `keepalive-timeout=none` RADIUS-এর উপর depend করে? | **না** — এটি সম্পূর্ণ লোকাল hotspot server সেটিং; RADIUS attribute-এর সাথে সরাসরি সম্পর্ক নেই |
| RADIUS-এ প্রভাব আছে? | **পরোক্ষভাবে** — session কখন শেষ হবে তা নির্ধারণ করে, ফলে **Accounting-Stop-এর সময়** ও panel-এর online সংখ্যা বদলায় |
| `login-by=http-pap,cookie` করলে RADIUS-এ কী কী লাগবে না? | `mac-auth-mode`, `radius-mac-format`, RADIUS-এ MAC-ভিত্তিক user/plan, `mac-cookie` — এগুলো অপ্রয়োজনীয় হয়ে যাবে |
| বড় ঝুঁকি? | এখন **৪২৬/৪৮১ session (৮৮%)** MAC-ভিত্তিক auto-login-এ চলছে — বন্ধ করলে ওরা পরেরবার username/password দিয়ে login করতে হবে |

---

## ২. `keepalive-timeout` আসলে কী করে

`keepalive-timeout` হলো HotSpot server-এর নিজের সেটিং — client সত্যিই জীবিত আছে কি না (ARP/ICMP দিয়ে) router যাচাই করবে কি না।

```
idle-timeout      = 15m     → নির্দিষ্ট সময় traffic না হলে logout
keepalive-timeout = none    → client জীবিত কিনা যাচাই করে না
```

### RADIUS-এর সাথে সম্পর্ক

| দিক | state |
|---|---|
| RADIUS authentication (Access-Request) | ❌ সম্পূর্ণ স্বাধীন — keepalive কোনো ভূমিকা রাখে না |
| RADIUS accounting (Start/Interim/Stop) | ⚠️ **পরোক্ষ** — session কখন শেষ হবে সেটা নির্ভর করে |
| RADIUS attribute দিয়ে override | ✅ সম্ভব (নিচে) |
| Message-Authenticator / secret / port | ❌ কোনো সম্পর্ক নেই |

### RADIUS থেকে আসা যে attribute-গুলো একই কাজ নিয়ন্ত্রণ করে

| Attribute | কাজ | বর্তমান প্রভাব |
|---|---|---|
| **Session-Timeout (27)** | সর্বোচ্চ session সময় | RADIUS পাঠালে router মানে |
| **Idle-Timeout (28)** | কতক্ষণ নিষ্ক্রিয় থাকলে logout | RADIUS পাঠালে router মানে |
| **Acct-Interim-Interval (85)** | কত সময় পরপর interim | profile-এ `radius-interim-update=5m` **fixed** — তাই RADIUS-এর মান ব্যবহার হচ্ছে না |

> **গুরুত্বপূর্ণ:** `radius-interim-update` এখন `5m` (fixed)। যদি চান RADIUS-ই interim interval ঠিক করুক, তাহলে মান `received` করতে হয়।

### `none` রাখলে যা হয় (measured)

- ১৩৬টি session ১৫ মিনিটের বেশি idle হয়েও টিকে আছে (`idle-timeout=15m` সত্ত্বেও)।
- এর ১২৬টি `mac` / `mac-cookie` login; সবগুলো `radius=true`।
- ফল: router-এ ৪৮১–৪৮৪ active, panel-এ ৪৪২ → ঘোষিত পার্থক্যের একটি বড় কারণ।

**সিদ্ধান্ত:** keepalive RADIUS-নিরপেক্ষ, কিন্তু accounting 정확도 ও panel-এর online হিসাব ঠিক রাখতে `2m–5m` দেওয়া যুক্তিযুক্ত (তবে idle-but-connected client logout হতে পারে)।

---

## ৩. বর্তমান auth সেটিং (সব ৯টি profile-এ একই)

| সেটিং | মান |
|---|---|
| `login-by` | `mac,cookie,http-pap,mac-cookie` |
| `mac-auth-mode` | `mac-as-username-and-password` |
| `radius-mac-format` | `XX:XX:XX:XX:XX:XX` |
| `http-cookie-lifetime` | `3d` |
| `use-radius` | `true` |
| `radius-accounting` | `true` |
| `radius-interim-update` | `5m` |
| `nas-port-type` | `wireless-802.11` |
| `split-user-domain` / `radius-default-domain` | `false` / (খালি) |

RADIUS server: `188.42.81.135:2812/2813` (চালু), `require-message-auth=yes-for-request-resp`, CoA/PoD UDP 4799।

---

## ৪. `login-by=http-pap,cookie` করলে কী কী **দরকার নেই**

| আইটেম | কেন দরকার নেই |
|---|---|
| `mac-auth-mode` (`mac-as-username-and-password`) | MAC-login বন্ধ হলে এটি আর ব্যবহৃত হয় না |
| `radius-mac-format` | MAC ফরম্যাট শুধু MAC auth/user-lookup-এ লাগে |
| RADIUS-এ **MAC username** ভিত্তিক user/plan | MAC দিয়ে কেউ login করবে না, তাই MAC user entry অপ্রয়োজনীয় |
| `mac-cookie` (login-by থেকে বাদ) | MAC-বাঁধা cookie auto-login বন্ধ → RADIUS-এ MAC-cookie handling লাগবে না |
| local user-এ MAC নাম | বর্তমানে **০টি** আছে, তাই ক্ষতি নেই |
| `split-user-domain` (আগেই false) | username-এ domain নেই, অপ্রয়োজনীয় |
| `radius-default-domain` (খালি) | ব্যবহৃত হচ্ছে না |
| পুরনো বন্ধ RADIUS entry `192.168.1.2` | disabled ও অপ্রয়োজনীয় (মুছে ফেলা যেতে পারে) |

### যা **এখনো দরকার**

| আইটেম | কারণ |
|---|---|
| `use-radius=true` + `radius-accounting=true` | RADIUS auth/accounting চালু রাখতে |
| `http-cookie-lifetime=3d` | `cookie` login রাখছেন, তাই cookie-র আয়ু দরকার |
| `http-pap` | login page-এ username/password |
| RADIUS-এ **ফোন নম্বর/username** ভিত্তিক user | বাস্তব user-রা এই ভাবে login করে |
| `nas-port-type`, `Calling-Station-Id` | RADIUS request-এ স্বয়ংক্রিয়ভাবে যায়, রাখতে হয় |
| CoA/PoD (UDP 4799) + Message-Authenticator | cloud থেকে logout/limit চালাতে |
| `ip-binding` (bypassed) | ক্যামেরা/TV/printer ইত্যাদি login ছাড়াই চলবে — এগুলো login method-এর সাথে সম্পর্কহীন |

---

## ৫. লাইভ প্রভাব (৪৮১ session, measured)

| Login method | Session | `login-by` বদলালে কী হবে |
|---|---|---|
| `mac-cookie` | **337** | ❌ auto re-login বন্ধ — পরেরবার login page-এ username/password দিতে হবে |
| `mac` | **89** | ❌ MAC auto-login বন্ধ — সবাইকে manual login |
| `http-pap` | 49 | ✅ অপরিবর্তিত |
| `cookie` | 5 | ✅ অপরিবর্তিত (cookie lifetime 3d) |
| `admin` | 1 | — |

> **মোট ৪২৬টি session (৮৮%) এখন MAC-ভিত্তিক auto-login-এ চলছে।** শুধু `http-pap,cookie` করলে এই সব client-কে একবার করে নতুন করে login করতে হবে।

### IP-binding (bypass) — আলাদা বিষয়

| ধরন | সংখ্যা |
|---|---|
| `bypassed` (MAC-based) | 52 |
| `regular` (MAC ছাড়া) | 12 |
| মোট | 64 |

- এই ৫২টি ডিভাইস (ক্যামেরা, TV, printer, computer) **login-ই করে না** — RADIUS-ও বাইপাস করে, accounting-ও হয় না।
- এগুলো `login-by` পরিবর্তনে প্রভাবিত হবে না।

---

## ৬. RADIUS ব্যবহার করলে অতিরিক্ত যা "লাগে না"

| আইটেম | মন্তব্য |
|---|---|
| Local hotspot user (৪৮৯টি) | **শুধু তখনই** বাদ দেওয়া যাবে, যখন সব user cloud-এ থাকবে। এখন ১৭৫টি session local user-এ চলছে — তাই এখনো দরকার |
| Local user profile `TNR`, `Unlimited-Hossain` | উপরের মতোই — local user থাকলে দরকার |
| MAC-ভিত্তিক RADIUS user | `login-by` থেকে `mac` বাদ দিলে লাগবে না |
| `trial` login | বর্তমানে ব্যবহৃতই হচ্ছে না |
| বন্ধ RADIUS server entry | অপ্রয়োজনীয় |

---

## ৭. সুপারিশ (কোনো পরিবর্তন করা হয়নি)

**যদি MAC auto-login বন্ধ করতে চান:**

1. আগে RADIUS cloud-এ সব user ফোন নম্বর/username দিয়ে আছে কি না নিশ্চিত করুন (local ৪৮৯ জনের হিসাব মিলিয়ে নিন)।
2. কারণ ৪২৬টি চলমান session-এর client পরেরবার login page দেখবে — support/নোটিশ দরকার।
3. ধাপে ধাপে করুন: আগে এক পোর্টে (যেমন ether6 বা কম-ব্যবহৃত ether4) `login-by=http-pap,cookie` দিয়ে ১–২ দিন observe, তারপর সব পোর্টে।
4. একই সাথে `keepalive-timeout=5m` দিলে ghost session ও panel-vs-router পার্থক্য কমবে।
5. `mac-auth-mode`/`radius-mac-format` ডিফল্টে ফেলে দেওয়া যাবে (তাড়াহুড়ো নেই, ক্ষতিকরও নয়)।

**যদি MAC auto-login রেখে দিতে চান:** কিছুই করতে হবে না — বর্তমান সেটিং কাজ করছে; শুধু ghost session-এর জন্য `keepalive-timeout` ও `idle-timeout` টিউন করুন।

---

## ৮. উপসংহার

| প্রশ্ন | উত্তর |
|---|---|
| keepalive-timeout RADIUS-নির্ভর? | **না** — লোকাল সেটিং; শুধু accounting/session সময়কে প্রভাবিত করে |
| RADIUS থেকে নিয়ন্ত্রণ করা যায়? | হ্যাঁ — `Session-Timeout (27)`, `Idle-Timeout (28)`; interim চাইলে `radius-interim-update=received` |
| `login-by=http-pap,cookie` করলে RADIUS-এ কী লাগবে না? | `mac-auth-mode`, `radius-mac-format`, MAC-user entry, `mac-cookie` |
| বড় প্রভাব? | ৪২৬/৪৮১ session-এর auto-login বন্ধ হবে |
| পরিবর্তন করা হয়েছে? | **না** |
