# 50013 — Manual Fix: Login Page ছাড়া Auto-Connect (MAC Cookie)

- **Router:** `vpn.torongo.app:50013` (`STC1-f977d25d…`, RB5009, ROS 7.20.7)
- **উদ্দেশ্য:** HotSpot user ১২ ঘণ্টা পর ফিরে এলে login page না আসিয়ে auto-connect
- **পদ্ধতি:** MAC Cookie (RADIUS-এ কোনো পরিবর্তন নয়)
- **ধরন:** manual — নিচের ধাপগুলো Winbox/WebFig-এ নিজে করুন
- **তারিখ:** 2026-12-20

---

## কেন এটাই সমাধান

Session ডিভাইস চলে গেলে শেষ হয়ে যায় (keepalive 5m) — timeout বাড়িয়ে ১২ ঘণ্টা রাখা সম্ভব নয়। MAC cookie প্রথম login-এর পর ডিভাইসের MAC-এ সংরক্ষিত থাকে; ফিরে এলে router **নিজেই** ওই cookie দিয়ে login করায় → login page আসে না, RADIUS auth-ও লাগে না।

⚠️ সীমা: cookie-র lifetime (সাধারণত ~৩ দিন) শেষ হলে বা ডিভাইসের MAC বদলালে (randomized MAC) আবার একবার login লাগবে।

---

## Winbox-এ ধাপ (সহজ)

### ১) Server Profile-এ MAC Cookie চালু
`IP → Hotspot → Server Profiles` → `default` ডাবল-ক্লিক → **Login By**-তে টিক দিন:
- ✅ MAC
- ✅ HTTP PAP
- ✅ **MAC Cookie**  ← নতুন

→ Apply / OK

### ২) User Profile-এ cookie তৈরি চালু
`IP → Hotspot → User Profiles` → `default` ডাবল-ক্লিক → **MAC Cookie** (Add MAC Cookie) টিক দিন → Apply / OK

### ৩) (ঐচ্ছিক) ঘুমন্ত ডিভাইস বারবার না কাটার জন্য
`IP → Hotspot → User Profiles → default` → `Keepalive Timeout` = **1h** (আগে 5m)
> ১২ ঘণ্টা দূরের সমস্যার মূল সমাধান নয়, শুধু কম কাটার জন্য।

### ৪) Bashir-কে একবার normal login করতে দিন
প্রথম login সফল হলেই cookie তৈরি হবে। এরপর থেকে ফিরে এলে auto-connect।

---

## CLI দিয়ে করতে চাইলে (Terminal/New Terminal)

```routeros
/ip/hotspot/profile/set [find default=yes] login-by=mac,http-pap,mac-cookie
/ip/hotspot/user/profile/set [find default=yes] add-mac-cookie=yes
```
ঐচ্ছিক:
```routeros
/ip/hotspot/user/profile/set [find default=yes] keepalive-timeout=1h
```

---

## যাচাই (Bashir login করার পর)

```routeros
/ip/hotspot/cookie/print
```
→ তাঁর ডিভাইসের MAC ও `expires-in` দেখা যাবে।

```routeros
/ip/hotspot/active/print detail
```
→ ফিরে আসার পর session-এ `login-by=mac-cookie` (বা `cookie`) দেখাবে, login page ছাড়াই।

```routeros
/log/print
```
→ `logged in by mac-cookie` টাইপ লগ।

---

## Rollback (সমস্যা হলে)

```routeros
/ip/hotspot/profile/set [find default=yes] login-by=mac,http-pap
/ip/hotspot/user/profile/set [find default=yes] add-mac-cookie=no
/ip/hotspot/cookie/remove [find]
```

---

## মনে রাখবেন

1. **Torongo sync** (`10.10.0.1` থেকে Winbox/API) মাঝে মাঝে `login-by` ও `add-mac-cookie` আবার আগের মানে set করে (21:16:56-এ এমন হয়েছে)। Guard না বসালে sync-এর পর মাঝে মাঝে চেক করে আবার চালু করতে হবে, অথবা Torongo template-এও বদলাতে হবে।
2. **RADIUS স্পর্শ করা হচ্ছে না** — আপনার সিদ্ধান্ত অনুযায়ী। মনে রাখুন, `35.154.245.13` unreachable থাকায় MAC-username ভিত্তিক auto-login ব্যর্থ হচ্ছে; MAC cookie এতে প্রভাবিত হয় না।
3. **Billing সতর্কতা:** cookie-login লোকাল — cookie বৈধ থাকা পর্যন্ত RADIUS আবার জিজ্ঞেস না-ও করতে পারে; blocked/expired account-ও ওই সময়ের মধ্যে ঢুকতে পারে। কড়া billing-control দরকার হলে পরে Option B (username = ডিভাইস MAC) করা যায়।
4. ডিভাইসে **randomized MAC** ঘন ঘন বদলালে cookie মিলবে না — ওই ক্ষেত্রে ডিভাইস সেটিংসে "Use device MAC" রাখুন।
5. PPPoE, HS-TTL, IPv6, WAN/NAT — কিছুই স্পর্শ করা হচ্ছে না।
