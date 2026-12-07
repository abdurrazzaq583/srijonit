# প্রস্তাব: `login-by = http-pap, mac-cookie` — প্রথমবার id/pass, পরে auto-login

- **Router:** `vpn.torongo.app:50009` · `Mikroitk1-05b71e65…` · CCR1009 · RouterOS 7.24.6 long-term
- **Captured:** 2026-12-08 · **read-only — কোনো পরিবর্তন করা হয়নি**

---

## ১. সংক্ষিপ্ত উত্তর

> **হ্যাঁ, বলতে পারেন — কিন্তু শর্তসহ।**
> `http-pap` + `mac-cookie` দিয়ে ঠিক এই pattern-ই হয়: **প্রথমবার login page-এ username/password → তারপর cookie-ভিত্তিক auto-login।**
> এটা তত্ত্ব নয় — এই রাউটারে **এখনই ৩৩৩টি session ঠিক এভাবেই চলছে**।

তবে ৩টি শর্ত আছে, না মিললে উত্তরটা "হ্যাঁ" থেকে "আংশিক" হয়ে যাবে:

| # | শর্ত | বর্তমান অবস্থা |
|---|---|---|
| ১ | RADIUS-এ user-এর **আসল password** থাকতে হবে (MAC-নামের user হলে http-pap কাজ করবে না) | ✅ ফোন-নম্বর user-দের আছে (৩৪টি প্রমাণ) · ❌ MAC-নামের user-দের নেই |
| ২ | cookie-র মেয়াদ শেষ হলে আবার একবার manual login | ⚠️ mac-cookie আয়ু **~১৫ দিন** (measured) |
| ৩ | `mac` বাদ দিলে cookie-হীন MAC-session-গুলো হারাবে | ⚠️ ৯০টির মধ্যে **৩৩টির কোনো cookie নেই** |

---

## ২. কীভাবে কাজ করে (flow)

```
১ম বার:
  Client → HotSpot login page
        → username + password (http-pap)
        → RADIUS Access-Request → Accept
        → Router MAC-bound cookie তৈরি করে  (mac-cookie=true)
        → Internet চালু

২য় বার onward:
  Client → HotSpot
        → Browser cookie পাঠায় (MAC-এর সাথে মিলিয়ে)
        → mac-cookie login → RADIUS-এ আবার auth (stored username) → Accept
        → Login page ছাড়াই Internet
```

**গুরুত্বপূর্ণ:** auto-login-টা RADIUS-কে bypass করে না — cookie-তে থাকা username দিয়েই RADIUS-এ auth হয় (তাই live-এ `radius=true` দেখায়)।

---

## ৩. লাইভ প্রমাণ (2026-12-08)

| মেট্রিক | মান |
|---|---|
| `/ip/hotspot/cookie` মোট | **658** |
| `mac-cookie=true` (MAC-bound) | **438** |
| `mac-cookie=false` (plain) | 220 |
| Active session | **480** |
| `login-by=mac-cookie` | **333** |
| `login-by=mac` | 90 |
| `login-by=http-pap` | 50 |
| `login-by=cookie` (plain) | 5 |

### Cookie থেকে username replay — প্রমাণ

| মেট্রিক | মান |
|---|---|
| `mac-cookie` session-এর cookie entry পাওয়া গেছে | **304 / 333** |
| cookie-র username = session-এর username | **258** |
| username আলাদা (cookie নতুন login-এ replace হয়েছে) | 46 |

অর্থাৎ cookie সত্যিই **আগের username ধরে রেখে** আবার auth করছে — শুধু MAC মিলিয়ে দিচ্ছে।

### http-pap-এ RADIUS auth কাজ করছে — প্রমাণ

| Login | RADIUS | Session |
|---|---|---|
| `http-pap` | ✅ true | **34** |
| `http-pap` | false (local user) | 16 |

৩৪টি session দেখায় username+password দিয়ে RADIUS auth সফল হচ্ছে — অর্থাৎ ফোন-নম্বর user-দের password RADIUS-এ আছে।

---

## ৪. শর্ত ১ — RADIUS-এ password থাকা (সবচেয়ে জরুরি)

| User-এর ধরন | http-pap দিয়ে login সম্ভব? | কারণ |
|---|---|---|
| ফোন নম্বর / username (২৪০ session) | ✅ **হ্যাঁ** | RADIUS-এ username+password আছে (34টি live প্রমাণ) |
| username = MAC address (২৪১ session) | ⚠️ **Practically না** | password = MAC নিজেই (`mac-auth-mode=mac-as-username-and-password`); user জানে না |
| local user (৪৮৮টি, MAC-নামে ০টি) | ✅ হ্যাঁ | local password আছে |

> **সতর্কতা:** MAC-নামের যে subscriber-গুলো এখন `mac` login-এ silent ঢুকছে, তারা `mac` বাদ দেওয়ার পর login page-এ গিয়ে **username/password জানবে না** — যদি না RADIUS-এ তাদের আসল username/password দেওয়া হয় অথবা তাদের cookie থেকে যায়।

---

## ৫. শর্ত ২ — cookie কতদিন টিকবে (measured)

`/ip/hotspot/cookie`-র `expires-in` থেকে মাপা:

| Cookie ধরন | সর্বনিম্ন | সর্বোচ্চ | অর্থ |
|---|---|---|---|
| `mac-cookie=true` | 65,065s (~০.৭৫ দিন) | **1,295,992s (~১৫.০ দিন)** | MAC-cookie আয়ু ≈ **১৫ দিন** |
| `mac-cookie=false` | 145,893s (~১.৭ দিন) | 259,074s (~৩.০ দিন) | plain cookie = `http-cookie-lifetime=3d` |

### বিতরণ (`mac-cookie=true`)

| বাকি সময় | Cookie |
|---|---|
| ≤ ১ দিন | 1 |
| ১–৩ দিন | 156 |
| ৩–৭ দিন | 0 |
| ৭–১৪ দিন | 37 |
| > ১৪ দিন | 244 |

**ব্যাখ্যা:** সব mac-cookie ১৫ দিনের ভেতরে তৈরি, বাকিটা ০–১৫ দিন — অর্থাৎ `http-cookie-lifetime=3d` শুধু **plain cookie**-এ প্রযোজ্য; **mac-cookie-র আয়ু ~১৫ দিন**, আলাদা।

> **ফল:** ব্যবহারকারী যদি ১৫ দিনের মধ্যে ফিরে আসে → auto-login। ১৫ দিন+ অনুপস্থিত থাকলে → আবার একবার login page।
> cookie প্রতিবার auto-login-এ নবায়ন হয় কি না তা read-only API দিয়ে নিশ্চিত করা যায়নি; **worst case ধরে নিন প্রতি ~১৫ দিনে একবার manual login**।

---

## ৬. শর্ত ৩ — `mac` বাদ দিলে কী হারাবে

বর্তমান ৯০টি `mac` session-এর মধ্যে:

| অবস্থা | Session | `mac` বাদ দিলে |
|---|---|---|
| এই MAC-এর cookie আছে | **57** | ✅ `mac-cookie` দিয়ে চলবে |
| কোনো cookie নেই | **33** | ❌ পরের reconnect-এ login page দেখবে |

নমুনা (cookie-হীন):

| Server | MAC | Uptime | Idle |
|---|---|---|---|
| hs-ether3-jahrany | 0E:C1:BF:19:DE:D1 | 1d 2h | 1d 2h |
| hs-ether3-jahrany | D2:28:07:A4:57:F6 | 23h 45m | 23h 45m |
| hs-ether2-saleh | 26:DC:76:B9:53:FE | 6h 34m | 1s |
| hs-ether4-olt sehzad | D6:B0:CF:B2:EB:B5 | 1d 3h | 1d 3h |
| hotspot1 | F2:FC:4A:0E:BC:A7 | 1d 52m | 1d 49m |

**কিন্তু:** এই ৩৩টি ডিভাইস যদি RADIUS-এ MAC-নামে user হয়, তাহলে `mac` বাদ দেওয়ার সাথে সাথেই তারা **আর কখনো নিজে থেকে ঢুকতে পারবে না** (password জানবে না)। এদের জন্য হয় cookie তৈরি হতে হবে, নয়তো ip-binding bypass, নয়তো RADIUS-এ আসল credential।

---

## ৭. অন্য ঝুঁকি ও সীমাবদ্ধতা

| # | ঝুঁকি | ব্যাখ্যা | তীব্রতা |
|---|---|---|---|
| ১ | **http-pap cleartext** | Login page HTTP-তে; password plain-text-এ যায়। `https` login চালু নেই | 🔴 উচ্চ (নিরাপত্তা) |
| ২ | Cookie মুছে ফেলা / incognito / browser পরিবর্তন | auto-login বন্ধ → manual login | 🟡 মাঝারি |
| ৩ | **MAC randomization** (ফোনে) | একই SSID-তে সাধারণত স্থির থাকে, তবে OS reset/নেটওয়ার্ক forget করলে MAC বদলায় → cookie মেলেনা | 🟡 মাঝারি |
| ৪ | `shared-users=1` + ghost session | পুরনো session active থাকলে `no more sessions are allowed` — log-এ পাওয়া গেছে | 🟡 মাঝারি |
| ৫ | cookie-হীন ডিভাইস (TV/camera/IoT) | browser নেই → cookie রাখতে পারে না; এরা ip-binding `bypassed` (৫২টি) দিয়ে চলছে | 🟢 কম (আলাদা ব্যবস্থা আছে) |
| ৬ | http-pap radius=false (১৬ session) | local user-এ চলছে → cloud accounting নেই | 🟡 মাঝারি |
| ৭ | `session-time-left=none` | ৩৩৩টির মধ্যে **১৪৮টি** mac-cookie session-এ কোনো session limit নেই | 🟢 তথ্যগত |

---

## ৮. তুলনা: বর্তমান vs প্রস্তাবিত

| দিক | বর্তমান `mac,cookie,http-pap,mac-cookie` | প্রস্তাবিত `http-pap,mac-cookie` |
|---|---|---|
| ১ম বার login | login page | login page (অপরিবর্তিত) |
| পরের বার auto-login | MAC-cookie ✅ / MAC-silent ✅ | MAC-cookie ✅ / MAC-silent ❌ |
| MAC-নামের subscriber (৯০) | silent auto-login | ৫৭ cookie-তে চলবে, ৩৩ হারাবে* |
| Plain cookie ঝুঁকি | আছে (৫ session) | নেই ✅ |
| RADIUS MAC-auth | চালু | বন্ধ |
| RADIUS accounting | চালু | চালু ✅ |
| http-pap cleartext | আছে | আছে (অপরিবর্তিত) |
| auth method সংখ্যা | ৪ | ২ |

\* যদি ওই ৩৩টি ডিভাইসের জন্য RADIUS-এ আসল username/password না থাকে।

---

## ৯. সুপারিশ (কিছু করা হয়নি)

### যদি এই plan-ই চান — নিরাপদ rollout

1. **আগে যাচাই করুন:** RADIUS cloud-এ প্রতিটি subscriber-এর (বিশেষত MAC-নামের ২৪১ জনের) আসল username/password আছে কি না। না থাকলে `mac` বাদ দিলে ওরা আটকে যাবে।
2. **প্রথমে এক পোর্টে** (কম-ব্যবহৃত `ether4-olt sehzad` বা `ether6`) `login-by=http-pap,mac-cookie` দিয়ে ১–২ দিন observe করুন।
3. **cookie warm-up:** পুরো রাউটারে প্রয়োগের আগে যত বেশি client একবার http-pap-এ login করবে, তত কম disruption। (বর্তমানে ৪৩৮টি mac-cookie ইতিমধ্যে তৈরি।)
4. **একই সাথে** `keepalive-timeout=2m–5m` দিলে ghost session কমবে ও `shared-users=1` এর session-conflict কমবে।
5. **http-pap-এর cleartext ঝুঁকি কমাতে** `https` login যোগ করার কথা ভাবুন (সঠিক certificate লাগবে; self-signed হলে browser warning)।
6. প্রয়োজনে `ip-binding` bypass ব্যবহার করুন ওই ডিভাইসগুলোর জন্য যাদের cookie রাখার browser নেই।

### যদি ঝুঁকি নিতে না চান

`login-by=mac,mac-cookie,http-pap` রাখুন (শুধু plain `cookie` বাদ) — auto-login ১০০% অপরিবর্তিত থাকবে, শুধু MAC-বাঁধনহীন cookie ঝুঁকি যাবে।

---

## ১০. উপসংহার

| প্রশ্ন | উত্তর |
|---|---|
| `http-pap` + `mac-cookie` দিলে ১ম বার id/pass, পরে auto-login? | **হ্যাঁ — এভাবেই কাজ করে**, ৩৩৩টি live session প্রমাণ |
| সব subscriber-এর জন্য কাজ করবে? | **না** — MAC-নামের user-দের আসল password RADIUS-এ না থাকলে ওরা আটকে যাবে |
| auto-login কতদিন? | **~১৫ দিন** (mac-cookie আয়ু); তারপর একবার manual login |
| `mac` বাদ দিলে ক্ষতি? | ৯০টির মধ্যে **৩৩টি** cookie-হীন session প্রভাবিত |
| RADIUS auth/accounting বন্ধ হবে? | **না** — cookie-login-ও RADIUS-এ auth হয় |
| কোনো পরিবর্তন করা হয়েছে? | **না — read-only** |

> **এক লাইনে:** হ্যাঁ, `http-pap + mac-cookie` = "প্রথমবার id/pass, পরে auto-login" — এটাই সঠিক গঠন। শুধু নিশ্চিত করুন RADIUS-এ সবার আসল password আছে এবং ~১৫ দিনে একবার cookie নবায়নের হিসাব রাখুন।
