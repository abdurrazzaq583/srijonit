# `vpn.torongo.app:50009` — RADIUS reachability/latency চেক + "auto-connect হয়নি" কারণ

- **Router:** `Mikroitk1-05b71e65-ddf5-449d-a86e-634cf0849557` · CCR1009-7G-1C-1S+ · RouterOS 7.24.6
- **চেক সময়:** 2026-12-09 12:35 (+03 Asia/Riyadh) · Read-only
- **ঘটনার user:** `582083891251` · MAC `2A:CF:29:26:78:F7` (Redmi Note 13 Pro) · IP `10.101.2.30` (hotspot1)

---

## ১. ঘটনা (লগ-প্রমাণ)

| সময় | ঘটনা |
|---|---|
| 12:04:57 | MAC অন্য server-এ roam → `logged out: host removed: mac roaming to other hotspot server` |
| 12:05:06 | mac-cookie auto-login চেষ্টা → ❌ **`RADIUS server is not responding`** |
| 12:07:44 | আবার mac-cookie auto-login চেষ্টা → ❌ **`RADIUS server is not responding`** |
| 12:15:54 | cookie দিয়ে চেষ্টা → ❌ **RADIUS server is not responding** (12:16:03) |
| 12:16:21 | http-pap (ম্যানুয়াল Connect) → ✅ **`logged in`** (এই মুহূর্তে RADIUS সাড়া দিয়েছে) |
| 12:21:30 | `RADIUS accounting request not sent: no response` |
| 12:21:55 | `logged out: admin reset` |
| 12:22:07–12:22:54 | আবার auto-login চেষ্টা → ❌ RADIUS not responding |
| 12:23:22 | MAC হিসেবে চেষ্টা → `User ... was not found` (MAC-identity registered নয় — স্বাভাবিক) |

**ফল:** ফোন Wi-Fi-তে জুড়লেই auto-login চেষ্টা করেছে, কিন্তু RADIUS সাড়া না দেওয়ায় authorize হয়নি → ফোন captive portal ("Sign in to WI-FI.NET") দেখিয়েছে। ম্যানুয়াল Connect তখনই কাজ করেছে যখন RADIUS সাড়া দিয়েছে। **এটি "no more sessions" নয়।**

---

## ২. এখনকার reachability / latency (রাউটার থেকে)

| টার্গেট | ফল | মানে |
|---|---|---|
| `172.16.32.1` (gateway) | ✅ 5/5 reply, **1.8–2.1 ms** | রাউটার ↔ uplink ঠিক |
| `8.8.8.8` (internet baseline) | ✅ 5/5 reply, **54–56 ms** | রাউটারের internet ঠিক |
| `188.42.81.135` (RADIUS, ICMP ping) | ❌ **0/20, 100% timeout** | ICMP block থাকতে পারে, কিন্তু নিচের RADIUS প্রমাণ দেখুন |

> ICMP blocked থাকলেও RADIUS (UDP 2812/2813) আলাদা। তাই শুধু ping দিয়ে সিদ্ধান্ত নয় — নিচের RADIUS লগ-ই আসল প্রমাণ।

---

## ৩. RADIUS-এর আসল অবস্থা (প্রমাণ)

### কনফিগ
- `188.42.81.135` (Torongo RADIUS Cloud) service=`login,hotspot` auth=`2812` acct=`2813` **timeout=`3s`** disabled=`false`

### RADIUS monitor (12:35)
| মেট্রিক | মান |
|---|---|
| requests | 285,779 |
| accepts | 276,542 |
| rejects | 6,340 |
| **resends** | **9,116** |
| **timeouts** | **2,895** |
| bad-replies | 0 |
| **pending (এখন)** | **2** (কিছুক্ষণ আগে ছিল 12) |
| last-request-rtt | **150 ms** (যখন সাড়া দিয়েছে) |

### শেষ ১৫ মিনিটের লগ
- **`RADIUS server is not responding` (login fail): ১১৮ বার** (12:20:16 → 12:35:19, এখনো চলছে)
- **`RADIUS accounting request not sent: no response`: ৫৪০ বার**
- **`RADIUS accounting stop request not sent: no response`: ৫৪ বার**
- মোট RADIUS-সম্পর্কিত লাইন: **৭১৪**

**মানে:** RADIUS সার্ভার পুরোপুরি ডাউন নয় — মাঝেমধ্যে সাড়া দেয় (last-rtt 150ms, কিছু login সফলও হয়েছে)। কিন্তু **বারবার timeout/না-সাড়া দিচ্ছে**। এটাকেই intermittent outage/overload বলে।

---

## ৪. "কত হলে এই সমস্যা হবে না" — লক্ষ্যমান

| মেট্রিক | এখন | লক্ষ্য (স্বাভাবিক) | মন্তব্য |
|---|---|---|---|
| RADIUS auth response time | 150ms (যখন চলে) / **timeout** (যখন চলে না) | **< 200–500 ms স্থির** | 500ms-এর নিচে হলে user অনুভব করবে না |
| MikroTik RADIUS timeout | **3s** | 3s যুক্তিসঙ্গত; কিন্তু সার্ভারকেই 3s-এর মধ্যে উত্তর দিতে হবে | সার্ভার 3s-এর বেশি নিলে MikroTik "not responding" ধরে |
| pending requests | 2–12 (ঘোরে) | **0–1** | pending বাড়া মানে সার্ভার backlog/slow |
| timeout / resend | 2,895 / 9,116 (ক্রমবর্ধমান) | **প্রায় 0** | বাড়তেই থাকা = চলমান সমস্যা |
| "not responding" login fail | ১১৮ / ১৫ মিনিট | **0** | এটিই গ্রাহকের login page দেখার কারণ |
| packet loss to RADIUS | (RADIUS UDP) কার্যত fail হচ্ছে | **0%** | UDP 2812/2813 অবশ্যই খোলা ও স্থিতিশীল থাকতে হবে |
| accounting interim | 5m | 5m ঠিক আছে | কিন্তু সার্ভার সাড়া না দিলে accounting pile-up হবে (৫৪০ warning/১৫মি) |

**এক লাইনে:** RADIUS সার্ভারকে **সব সময় UDP 2812/2813-এ ৩ সেকেন্ডের মধ্যে (আদর্শ < 500ms) সাড়া দিতে হবে, timeout প্রায় শূন্য রাখতে হবে**। এখন সেটা হচ্ছে না।

---

## ৫. এটা শুধু আপনার না

শেষ ১৫ মিনিটে **১১৮টি login fail** (ভিন্ন ভিন্ন user/MAC) শুধু `RADIUS server is not responding` কারণে। accounting-ও জমছে (৫৪০+৫৪)। তাই সমস্যাটা **RADIUS cloud সার্ভার/নেটওয়ার্কের**, আপনার ফোনের বা রাউটারের না।

---

## ৬. করণীয় (অগ্রাধিকার)

1. **Panel/RADIUS provider (TNR Soft / Torongo RADIUS Cloud, `188.42.81.135`)** — সার্ভার load, UDP 2812/2813 reachability, firewall/rate-limit, DB slow query চেক। এটা তাদের সাইডের ফিক্স।
2. রাউটার থেকে প্রমাণ দিতে: এই রিপোর্ট + `last 15m = 118 not responding, 540 acct no-response, pending 2-12, timeouts 2895`।
3. রাউটারে এখনই কিছু বদলানোর দরকার নেই; `timeout=3s` ঠিক আছে। (timeout বাড়ালে user শুধু বেশি অপেক্ষা করবে, সার্ভার ডাউন থাকলে ফল একই।)
4. RADIUS সার্ভার ঠিক হলে auto-reconnect/mac-cookie আবার স্বাভাবিক হবে — গ্রাহককে কিছু করতে হবে না।

**সারসংক্ষেপ:** আপনার ফোন ঠিকই auto-connect চেষ্টা করেছিল; কিন্তু **RADIUS (`188.42.81.135`) সাড়া না দেওয়ায়** authorize হয়নি, তাই captive portal এসেছে। রাউটার ও internet ঠিক (GW 2ms, 8.8.8.8 55ms)। সমাধান: RADIUS সার্ভারকে স্থিতিশীলভাবে <500ms/ <3s-এ সাড়া দিতে হবে।
