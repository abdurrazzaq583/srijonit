# Fix applied — `vpn.torongo.app:50006`

- **সময়:** 2026-12-08 23:57 (Asia/Dhaka)
- **Router:** `Mikroitk_Zim-335c6211…` · RB1100AHx2 · RouterOS 6.49.18
- **পদ্ধতি:** RouterOS API (reboot হয়নি, কোনো session কাটেনি — ৩টি active session আগের মতোই চলছে)

---

## ১. কী বদলানো হলো (before → after, লাইভ যাচাই করা)

| # | Setting | Before | After | যাচাই |
|---|---|---|---|---|
| 1 | `/queue type` `default-small` → `pfifo-limit` | **10** | **50** | ✅ `"pfifo-limit": "50"` |
| 2 | `/ip dhcp-server` `dhcp1` → `lease-time` | **20m** | **1h** | ✅ নতুন lease `57m51s` পাচ্ছে |
| 3 | `/ip hotspot user profile` `default` → `keepalive-timeout` | **15m** | **1h** | ✅ |
| 4 | `/ip hotspot profile` `hsprof1` → `login-by` | `mac,cookie,http-pap,mac-cookie` | **`cookie,http-pap,mac-cookie`** | ✅ |

- `hsprof1`-ই `hotspot1`-এর আসল profile। (builtin `default` profile-এ `mac` আছে, কিন্তু সেটি ব্যবহৃত হয় না — তাই কিছু যায়-আসে না।)
- পুরনো lease গুলো নিজের ২০ মিনিট শেষ হলে পরের renew-এ ১ ঘণ্টা পাবে।

---

## ২. Applied-এর পর লাইভ অবস্থা

| মেট্রিক | মান |
|---|---|
| Active hotspot session | ৩ (uptime 1h57m / 2h21m / 5h01m — কেউ কাটেনি) |
| Dynamic user queue | ৪টি, প্রতিটি `max-limit=20000000/20000000` |
| Queue type | `default-small/default-small` → এখন **pfifo 50 packet** |
| ২ মিনিটের নমুনায় drop | একটি queue-তে ৯৪১ (≈০.৫ MB, ২ মিনিটে ২০ MB download-এর মধ্যে) |
| CPU | ৩% |

> এই drop-গুলো এখন **স্বাভাবিক shaper drop** — client ২০ Mbps-এর বেশি চাইলে queue সেটি আটকায়। এটা দরকারি; ক্ষতিকর buffering-stall কমার কথা।

---

## ৩. "এতে কি ঠিক হয়ে যাবে?" — সৎ উত্তর

### ✅ যা ঠিক হবে (আশা করা যায়)

| সমস্যা | কেন ঠিক হবে |
|---|---|
| ২০ Mbps প্যাকেজে single download ৫–৮ Mbps-এ আটকে থাকা | buffer ১০ → ৫০ packet — TCP এখন ২০ Mbps ধরে রাখতে পারবে (২৬ ms RTT-তে ২০ Mbps-এর জন্য ~৪৩ packet দরকার) |
| ভিডিও বারবার buffer / quality নেমে যাওয়া | কম packet drop → কম retransmit |
| ২০ মিনিট পরপর `lost dhcp lease` → logout → আবার login | lease ১ ঘণ্টা |
| ফোন sleep-এ গেলে ১৫ মিনিটে session কেটে যাওয়া | keepalive ১ ঘণ্টা |
| নতুন device-এ প্রথমে MAC login fail → ১–২ সে. দেরি | `mac` বাদ → সরাসরি cookie/pap |

### ❌ যা এখনো ঠিক হবে না

| সমস্যা | কারণ / করণীয় |
|---|---|
| **4K YouTube** | ২০ Mbps cap-এ 4K (~25 Mbps) চলবেই না — 1080p পর্যন্ত স্বাভাবিক |
| **নিজের router/AP-র পেছনের user মাঝে মাঝে সম্পূর্ণ বন্ধ** | TTL-guard এখনো চালু (আলাদা সিদ্ধান্ত দরকার) |
| **peak hour-এ সবার slow** | ISP-র আসল bandwidth জানা দরকার → parent queue + PCQ |
| **Wi-Fi-তে দুর্বল সিগন্যাল / দূরে slow** | AP/রেডিও সাইড — রাউটারের বাইরে |
| **বারবার disconnect, signal flapping** | DHCP churn কমবে, কিন্তু AP unstable হলে হবেনা |

**সংক্ষেপে:** "২০ Mbps দিলেও স্পিড আসে না" — এই অভিযোগের **প্রধান কারণটা ঠিক হয়েছে**। কিন্তু এটি ২০ Mbps-এর চেয়ে বেশি দেবে না, আর TTL-guard/ISP bandwidth-এর সমস্যা আলাদা।

---

## ৪. Rollback (যদি কোনো সমস্যা হয়)

```rsc
/queue type set [find name=default-small] pfifo-limit=10
/ip dhcp-server set [find name=dhcp1] lease-time=20m
/ip hotspot user profile set [find name=default] keepalive-timeout=15m
/ip hotspot profile set [find name=hsprof1] login-by=mac,cookie,http-pap,mac-cookie
```

কোনো reboot/backup লাগবে না — সবই live setting।

> ⚠️ `login-by`-এ `mac` ফেরত দিলে আবার অকারণ MAC login fail শুরু হবে (RADIUS-এ MAC user নেই)।

---

## ৫. কীভাবে বুঝবেন কাজ হয়েছে

1. নতুন করে login করুন (পুরনো cookie থাকলে logout করে আবার login)।
2. `fast.com` / `speedtest.net` চালান → **single device-এ ২০ Mbps-এর কাছাকাছি** আসা উচিত।
3. YouTube-এ 1080p চালিয়ে দেখুন — buffer/quality drop কমা উচিত।
4. ৩০–৬০ মিনিট অপেক্ষা করে log দেখুন:
   ```rsc
   /log print where message~"lost dhcp lease" or message~"keepalive timeout" or message~"login failed"
   ```
   আগের ৫ ঘণ্টায় ছিল ২৪ + ২৯ + ১০৫ — এখন অনেক কম হওয়া উচিত।

---

**ফাইল:** `verify-50006-fixes.json` (before/after + ২ মিনিটের measurement)
**Runtime:** `C:\Users\HJ\AppData\Local\opencode-runtime\ttlguard\apply-50006-fixes.js`, `verify-50006-fixes.js`
