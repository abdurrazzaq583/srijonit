# `login-by` flags — MAC / MAC Cookie / Cookie : dependency রিপোর্ট

- **Router:** `vpn.torongo.app:50009` · `Mikroitk1-05b71e65…` · CCR1009 · RouterOS 7.24.6 long-term
- **Captured:** 2026-12-08 · **read-only — কোনো পরিবর্তন করা হয়নি**

---

## ১. সংক্ষিপ্ত উত্তর (দুই প্রশ্নের সরাসরি জবাব)

### প্রশ্ন ১ — `MAC` + `MAC Cookie` দুটো select করা থাকলে কি আলাদা করে `Cookie` select দিতে হয়?

> **না, দিতে হয় না।** `cookie`, `mac`, `mac-cookie` — এই তিনটি **স্বতন্ত্র (independent) flag**।
> `mac-cookie` নিজেই cookie-ভিত্তিক auto-login-এর কাজ করে, শুধু cookie-টা client-এর MAC-এর সাথে বাঁধা থাকে।
> আলাদা `cookie` select করলে শুধু **MAC-বাঁধনহীন** cookie login-ও খুলে যায় — এটি বাড়তি সুবিধা নয়, **নিরাপত্তা ঝুঁকি**।

### প্রশ্ন ২ — `MAC Cookie` বাদ দিলে কি `MAC` আলাদা করে দিতে হয়?

> **না — `MAC` ও `MAC Cookie` পরস্পর-নির্ভর নয়।** একটি বাদ দিলে অন্যটি দিতে হয় না, দুটোই স্বাধীনভাবে কাজ করে।
> তবে **কাজটা আলাদা**:
> - শুধু `mac` → যে ডিভাইসের MAC RADIUS/local-এ user হিসেবে আছে, শুধু সে-ই silent auto-login পাবে (cookie লাগে না)।
> - শুধু `mac-cookie` → যে ডিভাইস একবার username/password দিয়ে login করেছে, সে পরেরবার cookie দিয়ে auto-login পাবে।

---

## ২. তিনটি flag আসলে কী করে

| Flag | কী authenticate করে | Cookie লাগে? | RADIUS-এ কী দরকার |
|---|---|---|---|
| `mac` | client-এর **MAC address**-কে username/password হিসেবে | ❌ না | RADIUS-এ `XX:XX:XX:XX:XX:XX` ফরম্যাটে **MAC-নামের user** |
| `mac-cookie` | আগের login-এর **cookie**, যা MAC-এর সাথে বাঁধা | ✅ হ্যাঁ (MAC-bound) | নতুন কিছু না — আগের username-টাই replay হয় |
| `cookie` | **plain HTTP cookie** (MAC-এর সাথে বাঁধা নয়) | ✅ হ্যাঁ (unbound) | নতুন কিছু না |

### নির্ভরশীলতার ম্যাট্রিক্স

| `login-by` | কাজ করবে? | মন্তব্য |
|---|---|---|
| `mac` একা | ✅ | MAC-রেজিস্টার্ড ডিভাইস silent login; cookie নেই |
| `mac-cookie` একা | ✅ | প্রথম login (http-pap) সফল হলে তারপর auto-login |
| `cookie` একা | ✅ | cookie যে ডিভাইসেই থাকুক চলবে — **MAC যাচাই হয় না** |
| `mac,mac-cookie` | ✅ | একে অপরের জন্য **কোনোটা দরকার নেই** |
| `mac,mac-cookie,cookie` | ✅ | কিন্তু `cookie` বাড়তি ঝুঁকি ছাড়া কিছু দেয় না |

> **মূল কথা:** তিনটি আলাদা login *method*। কোনোটি অন্যটির prerequisite নয়।

---

## ৩. লাইভ প্রমাণ (এই রাউটার, 2026-12-08)

### বর্তমান সেটিং (৯টি profile-এ একই)

```
login-by        = mac,cookie,http-pap,mac-cookie
mac-auth-mode   = mac-as-username-and-password
radius-mac-format = XX:XX:XX:XX:XX:XX
http-cookie-lifetime = 3d
```

### `/ip/hotspot/cookie` — ৬৬০টি cookie

| ধরন | সংখ্যা | Username গঠন |
|---|---|---|
| `mac-cookie=true` (MAC-bound) | **440** | phone-user 327 · MAC-user 113 |
| `mac-cookie=false` (plain) | **220** | phone-user 217 · other 3 |

### `/ip/hotspot/active` — ৪৮২ session, cross-tab

| Login method | Username | RADIUS | Session |
|---|---|---|---|
| `mac-cookie` | MAC | true | **156** |
| `mac-cookie` | phone | false (local) | **149** |
| `mac` | MAC | true | **90** |
| `http-pap` | phone | true | 31 |
| `mac-cookie` | phone | true | 31 |
| `http-pap` | phone | false | 16 |
| `cookie` (plain) | phone | false | **5** |
| `http-pap` | other | true | 3 |
| `admin` | phone | false | 1 |

### এই ডেটা থেকে যা প্রমাণিত

1. **`mac` login সম্পূর্ণ RADIUS-নির্ভর** — ৯০টি `mac` session-এর **সবগুলোই** `radius=true` এবং **সবগুলোর username = MAC**। local user-এ MAC-নামের user **০টি**। অর্থাৎ `mac` চালু রাখতে RADIUS-এ MAC-নামের user লাগবেই।
2. **`mac-cookie` RADIUS ও local — দুটোতেই কাজ করে** — ১৮৭টি `radius=true`, ১৪৯টি `radius=false`। অর্থাৎ cookie আগের username-টাই replay করে (MAC বা ফোন নম্বর, দুটোই)।
3. **`mac-cookie`-ই প্রধান method** — ৩৩৬/৪৮২ (৭০%)। `mac` ৯০ (১৯%), `http-pap` ৫০, plain `cookie` মাত্র **৫**।
4. **plain `cookie` কার্যত অব্যবহৃত** — মাত্র ৫টি session। ২২০টি `mac-cookie=false` cookie পড়ে আছে, কিন্তু সেগুলো ব্যবহার করে login করছে মাত্র ৫টি।

---

## ৪. RADIUS-এর দিকে কী প্রভাব

| প্রশ্ন | উত্তর |
|---|---|
| `mac` বাদ দিলে RADIUS-এ MAC-user লাগবে? | **না** — MAC-auth বন্ধ হলে MAC-user entry অপ্রয়োজনীয় |
| `mac` রাখলে RADIUS-এ কী লাগবে? | হ্যাঁ — প্রতিটি ডিভাইসের MAC (`radius-mac-format` অনুযায়ী) username হিসেবে user entry + plan |
| `mac-cookie` রাখলে RADIUS-এ বাড়তি কী লাগবে? | **না** — cookie আগের credential replay করে; RADIUS-এ নতুন attribute/entry লাগে না |
| `mac-cookie`-এর RADIUS attribute? | নির্দিষ্ট কোনো attribute নেই; সাধারণ auth/accounting-ই চলে |
| `cookie` বাদ দিলে RADIUS-এ প্রভাব? | **নেই** — RADIUS-এর সাথে সম্পর্কহীন |

---

## ৫. সুপারিশ (কিছু করা হয়নি)

### প্রস্তাবিত সেটিং

```
login-by = mac,mac-cookie,http-pap
```

**কেন `cookie` বাদ:**

| কারণ | ব্যাখ্যা |
|---|---|
| বাড়তি সুবিধা নেই | `mac-cookie` ইতিমধ্যে cookie auto-login দিচ্ছে (৩৩৬ session) |
| নিরাপত্তা ঝুঁকি | plain cookie MAC-এর সাথে বাঁধা নয় → একই cookie অন্য ডিভাইসে replay করা সম্ভব |
| কার্যত অব্যবহৃত | মাত্র ৫টি session |

**কী কী অপরিবর্তিত থাকবে:**

- `mac` → RADIUS-এর ৯০টি MAC-ভিত্তিক silent login আগের মতোই চলবে
- `mac-cookie` → ৩৩৬টি cookie auto-login আগের মতোই চলবে (MAC + local দুটোই)
- `http-pap` → login page-এ username/password আগের মতোই

### প্রভাব

| পরিবর্তন | তাৎক্ষণিক প্রভাব | কাদের প্রভাব পড়বে |
|---|---|---|
| `cookie` বাদ | ৫টি চলমান session শেষ হলে ওই ডিভাইসগুলোকে একবার login করতে হবে | খুবই কম (৫ session) |
| `mac-cookie` বাদ দিলে (যদি কখনো) | নতুন auto-login বন্ধ; চলমান session শেষ হলে ১৮৭টি phone-user session-এ প্রতিবার username/password লাগবে | বড় (৩৩৬ session) |
| `mac` বাদ দিলে (যদি কখনো) | ৯০টি MAC-silent login বন্ধ; তবে ওদের cookie থাকলে `mac-cookie` দিয়ে চলবে | মাঝারি |

---

## ৬. উপসংহার

| প্রশ্ন | উত্তর |
|---|---|
| `mac`+`mac-cookie` থাকলে আলাদা `cookie` লাগে? | **না** — স্বতন্ত্র flag; `cookie` বাড়তি ঝুঁকি ছাড়া কিছু দেয় না |
| `mac-cookie` বাদ দিলে `mac` দিতে হয়? | **না** — দুটোই স্বাধীন; একটির জন্য অন্যটি শর্ত নয় |
| দুটোর পার্থক্য? | `mac` = MAC-ই credential (RADIUS/local-এ MAC-user দরকার); `mac-cookie` = আগের login-এর cookie replay (MAC-bound) |
| কোনটা বেশি ব্যবহৃত? | `mac-cookie` — ৩৩৬/৪৮২ (৭০%) |
| পরিবর্তন করা হয়েছে? | **না — read-only** |

> সংক্ষেপে: **`mac` আর `mac-cookie` আলাদা দরজা — একটার জন্য অন্যটা খুলতে হয় না। আর `cookie` তৃতীয় আরেকটি দরজা, যেটা আপনার নেটওয়ার্কে প্রায় কেউ ব্যবহারই করছে না (৫ জন), কিন্তু দরজাটা খোলা — তাই বন্ধ করাই ভালো।**
