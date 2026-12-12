# Zim রাউটার (`vpn.torongo.app:50014`) — Hotspot কনফিগ অডিট

তারিখ: ২০২৬-১২-১২, ১৫:০৯–১৫:১৫ (রাউটার সময়)
টার্গেট: `vpn.torongo.app:50014` → RB1100AHx2, RouterOS **6.49.24 (long-term)**, uptime ২২ মিনিট
পদ্ধতি: RouterOS API (edge-forward `50014`) দিয়ে **শুধু পড়া হয়েছে** — একটি কনফিগ লাইনও বদলানো হয়নি। (লগে দেখা গেছে কানেকশন আসছে `10.10.0.1` থেকে, অর্থাৎ এজ হয়ে।)
কাঁচা ডেটা: `C:\Users\HJ\AppData\Local\opencode-runtime\torongo-audit\dump*.json`

---

## ১. এক নজরে (TL;DR)

| প্রশ্ন | উত্তর |
|---|---|
| Hotspot server/profile ঠিক আছে? | ✅ **হ্যাঁ** — portal ঠিকঠাক সার্ভ হচ্ছে, লগে ৩টি ফোন সফলভাবে লগইন করেছে |
| DHCP ঠিক আছে? | ✅ **হ্যাঁ** — `dhcp-ether3` → `hs_vlan600`, pool `ether3-hs-pool` |
| Address/IP ঠিক আছে? | ⚠️ **প্রায়** — hotspot নেটওয়ার্ক ঠিক, কিন্তু `ether1`-এ `192.168.88.1/24` বাড়তি ও ঝুঁকিপূর্ণ |
| IP conflict হবে? | ⚠️ **এখন নেই, তবে ৩ জায়গায় ঝুঁকি আছে** (§৫) |
| "Hotspot server pool রাখব না" | ✅ **ঠিক সিদ্ধান্ত, তবে ভুল জায়গায়** — hotspot-এ pool নেই, DHCP-তে আছে; ওটা মুছলে সব বন্ধ (§৬) |
| Mobile-এ login page আসে না কেন? | §৭ — মূল কারণ ২টি: DHCP option 114 নেই + ফোনের Private DNS / Samsung auto-switch |

**সবচেয়ে জরুরি:** এই মুহূর্তে hotspot **কাজ করছে** — ১৫:০৫, ১৫:০৭ ও ১৫:০৮-এ তিনটি ডিভাইস (Samsung M14 সহ) portal দিয়ে `http-pap` লগইন করেছে এবং ইন্টারনেট চালাচ্ছে। অর্থাৎ ১৪:৫২-এর রিবুটের পর নতুন কনফিগ ঠিকই বসেছে।

> ✅ **আপডেট (১৫:২৫):** নিচের §১২ অনুযায়ী ৫টি নিরাপদ ফিক্স লাইভ প্রয়োগ করা হয়েছে — DHCP option 114 সহ। VLAN 99/OLT, ether1 upstream, VLAN 600/hotspot1, SSTP — সবকিছু অপরিবর্তিত ও যাচাইকৃত।

---

## ২. টপোলজি (যা লাইভ দেখা গেছে)

```
ISP ──PPPoE(V818@Shorif)── ether1 ─┐
                                    │  RB1100AHx2  (6.49.24)
ether3 ── VLAN 600 (hs_vlan600) ────┤  10.5.61.1/22  ← hotspot1 (portal + DHCP)
       └─ VLAN 99  (vlan99-olt) ────┤  192.168.99.1/24 → OLT 192.168.99.2
                                    │
SSTP-out Torongo-Remote-VPN ────────┘  10.10.0.15/32  (38.60.235.19:443)
```

| আইটেম | মান |
|---|---|
| WAN | `pppoe-out1` over `ether1`, লোকাল `10.100.61.30/32`, dist 1 |
| টানেল | `Torongo-Remote-VPN` SSTP → `38.60.235.19:443`, `10.10.0.15/32` |
| ডিফল্ট রুট | `pppoe-out1` (distance 1) + ফলব্যাক `172.30.30.9` (unreachable, distance 10/20) |
| active ইন্টারফেস | `ether1` (WAN), `ether3` (VLAN600+99), `pppoe-out1`, `Torongo-Remote-VPN` |
| বন্ধ ইন্টারফেস | ether2, ether4…ether13 — সব `running=false` |

> `ether2` / `ether4`-এর জন্য যে NAT/mangle রুলগুলো আছে (`10.5.62.0/24`, `10.5.63.0/24`) — সেগুলো **কখনো চলবে না**, কারণ ওই পোর্ট দুটোই ডাউন এবং ওখানে কোনো hotspot server নেই।

---

## ৩. যা যা কনফিগার করা আছে — আইটেম ধরে যাচাই

### ৩.১ Hotspot server

| প্রপার্টি | মান | রায় |
|---|---|---|
| name / interface | `hotspot1` / `hs_vlan600` (VLAN 600 on ether3) | ✅ |
| profile | `default` | ✅ |
| addresses-per-mac | `2` | ✅ |
| HTTPS | `false` | ⚠️ নিচে দেখুন |
| proxy-status | `running` | ✅ |
| idle / keepalive / login timeout | 5m / none / none | ⚠️ profile-এর সাথে মেলে না |
| **address-pool** | **সেট করা নেই** | ✅ **এটাই ঠিক** |

### ৩.২ Hotspot profile `default`

| প্রপার্টি | মান | রায় |
|---|---|---|
| html-directory | `hasan-wi-fi-zone-offline-portal-2026-12-12` | ✅ ফোল্ডার + সব ফাইল আছে |
| login-by | `mac,cookie,http-pap,mac-cookie` | ⚠️ `mac` প্রথমে থাকায় প্রতিবার অকারণে MAC-লগইন চেষ্টা হয় |
| use-radius / accounting | `true` / `true` | ✅ |
| radius interim | 5m | ✅ |
| mac-auth-mode | `mac-as-username` | ✅ |
| dns-name | *(খালি)* | ✅ (portal IP দিয়েই খোলে) |
| hotspot-address | `0.0.0.0` (auto → 10.5.61.1) | ✅ |
| http-cookie-lifetime | 4w2d | ✅ |

**Portal ফাইল যাচাই (লাইভ `/file`):**

```
login.html 60,141 B · alogin.html 1,232 B · status.html 2,739 B
logout.html 904 B · error.html 1,029 B · redirect.html / rlogin.html 115 B
md5.js 3,388 B · img/logo.jpg + promo1-2 + fastzone1-3
```
→ কোনো ফাইল মিসিং নেই। ✅

### ৩.৩ DHCP

| প্রপার্টি | মান | রায় |
|---|---|---|
| server | `dhcp-ether3` → `hs_vlan600` | ✅ |
| address-pool | `ether3-hs-pool` = `10.5.61.2-10.5.63.254` | ✅ (কিন্তু §৫ দেখুন) |
| network | `10.5.60.0/22`, gw `10.5.61.1`, dns `10.5.61.1` | ✅ |
| lease-time | 1h | ✅ |
| authoritative | yes | ✅ |
| use-radius | no (hotspot করে) | ✅ |
| লাইভ লিজ | ১৯টি bound, কোনো ডুপ্লিকেট IP নেই | ✅ |

### ৩.৪ IP / রাউটিং / NAT / Mangle

| আইটেম | মান | রায় |
|---|---|---|
| `hs_vlan600` | `10.5.61.1/22` (10.5.60.0–10.5.63.255) | ✅ |
| `vlan99-olt` | `192.168.99.1/24` | ✅ |
| `ether1` | **`192.168.88.1/24` (defconf)** | ❌ বাড়তি + ঝুঁকি |
| masquerade | `10.5.60.0/22` — **একই রুল দুইবার** (`*2D`, `*41`) | ⚠️ ডুপ্লিকেট |
| masquerade | `10.5.62.0/24`, `10.5.63.0/24` (ether2/ether4) | ⚠️ মৃত রুল |
| mangle mark | `in-interface=ether3` (হবে `hs_vlan600`) | ❌ কখনো ম্যাচ করে না (০ প্যাকেট) |
| MSS clamp | out/in `pppoe-out1` → 1400 | ✅ PPPoE-র জন্য জরুরি |
| DNS | `allow-remote-requests=yes`, 1.1.1.1/8.8.8.8 | ✅ |
| RADIUS | 192.46.212.67 + 188.42.81.135, 2812/2813, XX:XX ফরম্যাট | ✅ |
| Firewall filter | ১৬টি রুল — **সবই hotspot-এর dynamic** + ১টি static (TTL block) | ❌ input-এ কোনো সুরক্ষা নেই |

---

## ৪. লাইভ প্রমাণ (এই মুহূর্তের অবস্থা)

**Hotspot active:**

| user | IP | uptime | login-by |
|---|---|---|---|
| 01904498231 | 10.5.61.157 | 5m54s | http-pap |
| 01797580074 | 10.5.61.158 | 4m41s | http-pap |
| 01779059510 | 10.5.61.163 | 9m17s | http-pap |

**লগ (portal কাজ করার প্রমাণ):**
```
15:05:58  01797580074 (10.5.61.158): trying to log in by http-pap → logged in
15:07:16  019044982031 → login failed: user not found        ← ভুল ইউজারনেম
15:07:21  01904498231  → logged in                           ← ঠিক করে আবার
15:08:06  DE:39:BB:F0:0B:9C: trying to log in by mac → failed  ← MAC RADIUS-এ নেই (স্বাভাবিক)
15:08:34  01797580074 → logged in by http-pap
```

**ইন্টারনেট ফ্লো:** conntrack-এ `10.5.61.157/158/163 → 142.251.x.x:443`, `104.16.80.73:443`, QUIC (udp/443) — অর্থাৎ NAT + routing + PPPoE ঠিক।

**RADIUS:** `received Accounting-Response ... from 192.46.212.67` — ক্লাউড RADIUS সংযোগ ঠিক, interim update ৫ মিনিটে যাচ্ছে।

**একটি অস্বাভাবিক জিনিস:** Samsung M14 (`DE:39:BB:F0:0B:9C`, `android-dhcp-14`) লগইনের আগে **প্রতি ~৮৫ সেকেন্ডে নতুন করে DHCP** চাচ্ছিল (`ciaddr=0.0.0.0`, একই IP `10.5.61.158` বারবার) — অর্থাৎ ফোনটা বারবার Wi-Fi ছেড়ে-ধরছিল। §৭-এর কারণগুলোর সাথে এটা সরাসরি সম্পর্কিত।

---

## ৫. IP conflict হবে কি না? — বিস্তারিত উত্তর

### এখন যা আছে — কোনো conflict নেই ✅
- `/ip/address`-এ ডুপ্লিকেট সাবনেট নেই; `10.5.60.0/22` শুধু `hs_vlan600`-এ।
- DHCP লিজে একই IP দুইবার নেই।
- ARP টেবিল পরিষ্কার: `.157`, `.158`, `.163` (লগইন করা ফোন) + `.141` (নতুন ডিভাইস)।
- একই ইন্টারফেসে **দুইটা DHCP server নেই** (`dhcp-ether3` একটাই) — তাই "দুই DHCP" conflict নেই।
- `10.10.0.15/32` ও `10.100.61.30/32` আলাদা নেটওয়ার্ক — পরস্পরের সাথে মেলেনা।

### ঝুঁকি ১ — `ether1`-এ `192.168.88.1/24` ❌ (সবচেয়ে বড়)
`ether1` হলো PPPoE WAN, অথচ ওখানে MikroTik-এর ডিফল্ট `192.168.88.1/24` পড়ে আছে।
- উপরের মডেম/ONU বা অন্য MikroTik যদি `192.168.88.0/24` ব্যবহার করে (খুবই সাধারণ) → **সরাসরি সাবনেট ওভারল্যাপ**।
- রাউটারটা ISP-সাইড থেকে `192.168.88.1`-এ ধরা পড়ে → অপ্রয়োজনীয় এক্সপোজার।
- **সমাধান:** মুছে ফেলুন (PPPoE সংযোগের জন্য ওখানে IP লাগে না)।

### ঝুঁকি ২ — pool পুরো `/22` জুড়ে, অথচ `10.5.62/63` ভবিষ্যতে ether2/ether4-এর জন্য ✅⚠️
`ether3-hs-pool = 10.5.61.2 – 10.5.63.254`। রুলে `10.5.62.0/24` (ether2) আর `10.5.63.0/24` (ether4) আলাদা নেটওয়ার্ক হিসেবে ধরা হয়েছে — কিন্তু ওই দুই `/24` এখন **hotspot pool-এর ভেতরে**।
- আজ সমস্যা নেই (ether2/ether4 ডাউন)।
- কাল ওই পোর্টে `10.5.62.1/24` বা `10.5.63.1/24` বসালেই → **gateway IP ইতিমধ্যে lease হয়ে যেতে পারে** = conflict।
- **সমাধান:** হয় pool ছোট করে `10.5.61.2-10.5.61.254` করুন, নয় ether2/ether4-এর পুরোনো `/24` প্ল্যান বাতিল করুন। একটাই বেছে নিন।

### ঝুঁকি ৩ — pool-এর ভেতরে static IP ⚠️
ARP-এ `10.5.61.141` (`1A:AE:B2:DD:41:33`) পাওয়া গেল, কিন্তু DHCP লিজে ওই IP **নেই** — অর্থাৎ কোনো ডিভাইস হাতে IP বসিয়েছে বা DHCP bypass করছে। pool-এর ভেতরে static বসালে পরে ওই IP আবার lease হয়ে conflict হয়।
- **নিয়ম:** সব static ডিভাইস (AP/প্রিন্টার/NVR) pool-এর **বাইরে** রাখুন, যেমন `10.5.60.2-10.5.60.254`, আর pool রাখুন `10.5.61.2+`।

### conflict হবে না যা নিয়ে ভয় পাচ্ছেন
- Hotspot + DHCP একই ইন্টারফেসে → **স্বাভাবিক**, conflict নয়।
- Hotspot server-এ `address-pool` না থাকা → **ভালো** (§৬)।
- `10.10.0.15` বনাম `10.10.0.10` (50009) → আলাদা `/32`, ওভারল্যাপ নেই।
- একই সাবনেটে `10.5.61.1` ছাড়া আর কোনো গেটওয়ে নেই → দ্বিতীয় DHCP/gateway নেই।

---

## ৬. "Hotspot server pool রাখব না" — সঠিক উত্তর

RouterOS-এ "pool" তিন জায়গায় থাকতে পারে, গুলিয়ে ফেলবেন না:

| # | জায়গা | এখন অবস্থা | রাখবেন/মুছবেন |
|---|---|---|---|
| ১ | `/ip hotspot` (server) → `address-pool` | **খালি (নেই)** | ✅ **খালিই রাখুন** — এটাই আপনার সিদ্ধান্ত, ঠিক আছে |
| ২ | `/ip pool` → `ether3-hs-pool` | আছে, DHCP ব্যবহার করছে | ❌ **মুছবেন না — মুছলে কেউ IP পাবে না, পুরো hotspot বন্ধ** |
| ৩ | `/ip dhcp-server/network` (gw + dns) | আছে | ❌ মুছবেন না |

কেন: IP বিতরণ করে **DHCP server**, hotspot শুধু auth + redirect করে। Hotspot server-এ আলাদা pool বসালে ওই ইন্টারফেসে কার্যত **দ্বিতীয় DHCP** হয়ে যায় — তখনই আসল conflict হয়। আপনি যেটা করেননি, সেটাই ঠিক। 👉 **করার মতো কিছু নেই, শুধু ওই ফিল্ডটা খালি রাখুন।**

---

## ৭. "Mobile auto-connect হয়, login page আসে না, no internet" — কারণ ও সমাধান

### ৭.১ আগে নিশ্চিত হোন — সিস্টেম ঠিক আছে
১৫:০৮-এ Samsung M14 portal দিয়ে লগইন করেছে, অর্থাৎ **portal page নিজে ঠিক আছে**। তাই সমস্যাটা page-এ নয়, **page-টা ফোনের সামনে আসছে না** — এটাই আসল।

### ৭.২ কারণ ১ — DHCP option 114 (Captive Portal URI) নেই ← প্রধান কারণ
Android ১১+ ফোন DHCP-তে option 114 খোঁজে। না পেলে সে `connectivitycheck.gstatic.com/generate_204` HTTP probe-এর ওপর ভরসা করে। ওই probe HTTPS-এ গেলেই (বা DNS ব্যর্থ হলে) ফোন "Connected, no internet" দেখিয়ে portal **খোলে না**।
লগে দেখা গেছে DHCP ACK-তে ক্লায়েন্ট `Captive-Portal` option **চেয়েছে**, রাউটার **দেয়নি**।

**সমাধান (রাউটার, ২ লাইন, নির্দিষ্ট পোর্ট/সার্ভিস বন্ধ হয় না):**
```
/ip dhcp-server option add name=captive-portal code=114 value="'http://10.5.61.1/login'"
/ip dhcp-server network set [find address=10.5.60.0/22] dhcp-option=captive-portal
```
এরপর ফোন DHCP নিলেই নিজে থেকে "Sign in to network" খুলবে — probe-এর সফল-ব্যর্থতার ওপর নির্ভর করবে না।

### ৭.৩ কারণ ২ — ফোনের Private DNS (DoT) 🔥
ARP/host লগে ধরা পড়েছে একটা ডিভাইস `10.5.61.1:853`-এ **DNS-over-TLS** করতে চেয়েছিল (`found-by TCP :48906 -> 10.5.61.1:853`)। RouterOS 6.49 DoT সার্ভার নয়, আর `hs-unauth`-এর শেষ রুল TCP-কে `tcp-reset` দেয় → ওই ফোনের **সব DNS ব্যর্থ** → "no internet", portal-ও আসে না।
**সমাধান (ফোনে):** Settings → Network → Private DNS → **Off** (বা Automatic)। যেসব গ্রাহক ফোনে এটা Strict করে রেখেছে, তাদের ক্ষেত্রে রাউটার থেকে ১০০% ঠিক করা যায় না — এটাই সবচেয়ে সাধারণ কারণ।

### ৭.৪ কারণ ৩ — Samsung-এর "Switch to mobile data" 🔥
যে ফোনটা বারবার ৮৫ সেকেন্ডে DHCP চাচ্ছিল (Samsung M14) — Samsung-এ ডিফল্টে "Switch to mobile data when Wi-Fi is unstable" চালু থাকে। Wi-Fi-তে ইন্টারনেট "নেই" দেখলেই ফোন মোবাইল ডেটায় চলে যায়, আবার ফিরে আসে → portal লোড হওয়ার আগেই সরে যায়, আর প্রতি ফিরলে নতুন DHCP।
**সমাধান (ফোনে):** Wi-Fi → ⋮ → Advanced → **Switch to mobile data = Off**।

### ৭.৫ কারণ ৪ — `hs-unauth`-এ 443 → 64875 redirect, অথচ `HTTPS=false` ⚠️
nat-এ একটা live রুল আছে: `hs-unauth, tcp dport 443 → redirect to 64875` (৩,১১৪ প্যাকেট হিট)। কিন্তু hotspot server-এ `HTTPS=false`।
- যদি 64875-এ HTTPS portal সত্যিই সার্ভ হয় → ব্রাউজারে **self-signed সার্টিফিকেট ওয়ার্নিং**, ব্যবহারকারী "no internet" ভাবেন।
- না হলে → সব HTTPS কানেকশন RST/হ্যাং, portal কখনো আসে না।
**যাচাই:** কোনো লগইন-না-করা ফোন দিয়ে `http://10.5.61.1/login` খুলুন (কাজ করবে), তারপর `https://google.com` খুলুন — সার্ট ওয়ার্নিং এলে 64875 জীবন্ত, সাদা পেজ/RST হলে মৃত।
**সিদ্ধান্ত:** হটস্পট HTTPS দরকার নেই (Android/iOS দুটোই HTTP-তে portal ধরে)। তাই রুলটা সরিয়ে দেওয়াই পরিষ্কার — অথবা HTTPS পুরোপুরি চালু করে সার্টিফিকেট বসান; ঝুলন্ত অবস্থায় রাখবেন না।

### ৭.৬ কারণ ৫ — `login-by`-তে `mac` প্রথমে
লগে `trying to log in by mac → failed` বারবার হচ্ছে। MAC RADIUS-এ ইউজার হিসেবে না থাকলে এটা সবসময় ব্যর্থ হয় (স্বাভাবিক), কিন্তু কিছু ফোন এতে delay পায়।
**পরামর্শ:** `login-by=cookie,http-pap,mac-cookie` (mac বাদ) — অথবা RADIUS-এ ম্যাক-ইউজার তৈরি করুন যদি MAC-অটো-লগইন চান।

### ৭.৭ RADIUS একমাত্র পথ — ফলব্যাক নেই
`use-radius=true`, লোকাল ইউজার মাত্র `admin/123` (hotspot user)। ক্লাউড RADIUS ডাউন হলে **কেউ লগইন করতে পারবে না** এবং গ্রাহক "no internet" দেখবে।
**পরামর্শ:** জরুরি ভাউচার/ফ্রি-ট্রায়াল লোকাল প্রোফাইল + ইউজার রাখুন।

---

## ৮. এখনই ঠিক করা উচিত — অগ্রাধিকার তালিকা

| # | সমস্যা | ঝুঁকি | প্রভাব |
|---|---|---|---|
| ১ | DHCP option 114 নেই | কম | ফোনে portal অটো-খোলে না (§৭.২) |
| ২ | `ether1`-এ `192.168.88.1/24` | মাঝারি | সাবনেট conflict + এক্সপোজার |
| ৩ | pool পুরো `/22` (ভবিষ্যৎ ether2/4-এর সাথে ওভারল্যাপ) | মাঝারি | ভবিষ্যতে IP conflict |
| ৪ | 443→64875 redirect vs `HTTPS=false` | মাঝারি | HTTPS-এ portal আসে না |
| ৫ | duplicate masquerade + মৃত mangle (`in-interface=ether3`) | কম | কনফিউশন, ০-হিট রুল |
| ৬ | input-এ কোনো firewall নেই; api/winbox/ssh সব `address=""` | **উচ্চ (নিরাপত্তা)** | hotspot client-ও রাউটার API-তে ঢুকতে পারে |
| ৭ | pool-এর ভেতরে static IP (`.141`) | কম | ভবিষ্যতে conflict |
| ৮ | `login-by`-তে `mac` প্রথমে | কম | অপ্রয়োজনীয় ব্যর্থ লগইন |

---

## ৯. Paste-ready ফিক্স (আমি এখনো কিছু বদলাইনি)

```rsc
# ১) Android captive portal option (সবচেয়ে জরুরি)
/ip dhcp-server option add name=captive-portal code=114 value="'http://10.5.61.1/login'"
/ip dhcp-server network set [find address=10.5.60.0/22] dhcp-option=captive-portal

# ২) WAN-এর বাড়তি ডিফল্ট IP সরান
/ip address remove [find address="192.168.88.1/24"]

# ৩) pool-এর ভেতরে static না রেখে pool ছোট করুন (etch2/4 প্ল্যান বাতিল করলে)
/ip pool set [find name=ether3-hs-pool] ranges=10.5.61.2-10.5.61.254

# ৪) ডুপ্লিকেট + মৃত NAT/mangle পরিষ্কার
/ip firewall nat remove [find chain=srcnat src-address=10.5.60.0/22 action=masquerade and comment="masquerade hotspot network"]
/ip firewall nat remove [find chain=srcnat src-address=10.5.62.0/24]
/ip firewall nat remove [find chain=srcnat src-address=10.5.63.0/24]
/ip firewall mangle remove [find comment~"ether2 hotspot via PPPoE"]
/ip firewall mangle remove [find comment~"ether4 hotspot via PPPoE"]
/ip firewall mangle set [find comment="ether3 hotspot via PPPoE (50014)"] in-interface=hs_vlan600

# ৫) সার্ভিস শুধু এজ/টানেল নেটওয়ার্কে সীমিত করুন (নিরাপত্তা)
/ip service set [find name=api]       address=10.10.0.0/24
/ip service set [find name=winbox]    address=10.10.0.0/24
/ip service set [find name=ssh]       address=10.10.0.0/24
/ip service set [find name=api-ssl]   address=10.10.0.0/24
/ip service set [find name=www]       address=10.10.0.0/24

# ৬) mac লগইন বাদ (ঐচ্ছিক)
/ip hotspot profile set [find name=default] login-by=cookie,http-pap
```

> ⚠️ #৪-এর 443→64875 রুলটা ইচ্ছাকৃতভাবে বাদ দিয়েছি — আগে §৭.৫ অনুযায়ী যাচাই করুন, তারপর সিদ্ধান্ত।
> ⚠️ #৫ করার আগে নিশ্চিত হোন যে আপনার অ্যাক্সেস `10.10.0.0/24` থেকেই আসছে — লগ বলছে হ্যাঁ (`logged in from 10.10.0.1 via api`)।

---

## ১০. এই সেশনে যা করা হয়নি

- রাউটারে **একটিও কনফিগ লাইন লেখা হয়নি**, কোনো রিবুট/ডিসকানেক্ট করা হয়নি।
- `wifinet-10036`, `50009`, `m-vpn` — কিছুই স্পর্শ করা হয়নি।
- V-SOL OLT ও AP-গুলো এখনো দেখা হয়নি (আগের ডকুমেন্টের সীমাবদ্ধতা অপরিবর্তিত)।

---

## ১১. পরের ধাপ (আপনার সিদ্ধান্ত দরকার)

1. **আমি কি §৯-এর ১, ২, ৩, ৪, ৫, ৬ প্রয়োগ করব?** বললে API দিয়েই করে দেব, তারপর আবার যাচাই করে রিপোর্ট দেব।
2. **যে ফোনে সমস্যা হচ্ছে** সেটার MAC/IP বলুন — আমি hotspot host/active-এ ধরে লাইভ ট্রেস করব (unauthorized হয়ে বসে আছে কি না, RADIUS reject হচ্ছে কি না)।
3. **ether2/ether4-তে hotspot চালাবেন কি?** চাইলে ওই দুটোর full config (address + VLAN + dhcp + hotspot + NAT + mangle) একসাথে ঠিক করে দেব — এখন ওই রুলগুলো অর্ধেক-সম্পূর্ণ অবস্থায় পড়ে আছে।

---

## ১২. ✅ প্রয়োগ করা হয়েছে (২০২৬-১২-১২, ১৫:২৫ রাউটার সময়)

নীতিঃ **শুধু additive বা মৃত/ডুপ্লিকেট রুল অপসারণ।** VLAN 99/OLT, ether1 upstream, VLAN 600/hotspot1, SSTP, pool, DHCP server, portal — একটাও স্পর্শ করা হয়নি।

### ১২.১ যা বদলানো হলো

| # | কাজ | ধরন | ঝুঁকি |
|---|---|---|---|
| ১ | `/ip dhcp-server option add name=captive-portal code=114 value="'http://10.5.61.1/login'"` | additive | ০ |
| ২ | `dhcp-option=captive-portal` → network `10.5.60.0/22` | additive | ০ |
| ৩ | `192.168.88.1/24` (ether1 defconf) অপসারণ | বাড়তি IP সরানো | ০ (PPPoE L2-তে চলে) |
| ৪ | ডুপ্লিকেট masquerade `*41` অপসারণ (একই রুল `*2D` আছে) | duplicate | ০ |
| ৫ | মৃত masquerade `10.5.62.0/24` (`*2F`) ও `10.5.63.0/24` (`*30`) অপসারণ | dead | ০ |
| ৬ | মৃত mangle ether2/ether4 (`*C`, `*D`) অপসারণ | dead | ০ |

### ১২.২ প্রয়োগের পর লাইভ যাচাই (১৫:২৭)

| পরীক্ষা | ফল |
|---|---|
| PPPoE `pppoe-out1` | ✅ running |
| SSTP `Torongo-Remote-VPN` | ✅ running (`10.10.0.15`) |
| default route | ✅ `pppoe-out1` distance 1 (active) |
| `hotspot1@hs_vlan600` | ✅ running, proxy running |
| hotspot active user | ✅ **৫ জন** (আগে ৩) |
| DHCP bound lease | ✅ ২৪টি (আগে ১৯) |
| ping `8.8.8.8` | ✅ 4/4, 0% loss, 29 ms |
| ping OLT `192.168.99.2` | ✅ 3/3, 0% loss, 0 ms |
| `https://vpn.torongo.app:30014` (OLT) | ✅ HTTP 302 (V-SOL login redirect) |
| error/warning লগ | ✅ কোনোটি নেই |
| **DHCP ACK-এ option 114** | ✅ `15:25:27 Captive-Portal = "http://10.5.61.1/login"` |

অর্থাৎ ফোন এখন DHCP থেকেই portal URL পাচ্ছে — Android ১১+ নিজে থেকে "Sign in to network" খুলবে, DNS/probe-এর ওপর নির্ভর না করে।

### ১২.৩ যেসব ডিভাইস এখনো আটকে আছে (গুরুত্বপূর্ণ পর্যবেক্ষণ)

এই মুহূর্তে ১০টি hotspot host-এর মধ্যে **৫টি unauthorized**। এদের `found-by` দেখুন:

```
82:CA:67:46:FF:12  TCP :60316 -> 10.5.61.1:853     ← DoT (Private DNS)
5E:2E:2A:A6:EE:25  TCP :39798 -> 10.5.61.1:853     ← DoT
16:48:35:45:92:F5  TCP :51011 -> 10.5.61.1:7       ← odd probe
6C:4C:BC:76:37:42  UDP :59366 -> 10.5.61.1:53      ← শুধু DNS, HTTP probe নেই (১১ মিনিট আটকে)
```

এটি §৭.৩-এর প্রমাণ: **একাধিক ফোন Private DNS (DoT) চালু রেখেছে**। এদের অনেকের লিজ পুরোনো (option 114 পায়নি) — **ফোনে Wi-Fi একবার off/on করলেই** নতুন লিজে option 114 পাবে এবং portal খুলবে।

### ১২.৪ রোলব্যাক (যদি কখনো দরকার হয়)

```rsc
/ip dhcp-server network set [find address="10.5.60.0/22"] dhcp-option=""
/ip dhcp-server option remove [find name="captive-portal"]
/ip address add address=192.168.88.1/24 interface=ether1 comment=defconf
/ip firewall nat add chain=srcnat action=masquerade src-address=10.5.60.0/22 comment="masquerade hotspot network"
/ip firewall nat add chain=srcnat action=masquerade src-address=10.5.62.0/24 comment="ether2 hotspot masquerade (50014)"
/ip firewall nat add chain=srcnat action=masquerade src-address=10.5.63.0/24 comment="ether4 hotspot masquerade (50014)"
/ip firewall mangle add chain=prerouting action=mark-routing new-routing-mark=hs-pppoe passthrough=no src-address=10.5.62.0/24 dst-address-list=!LOCAL-NETS in-interface=ether2 comment="ether2 hotspot via PPPoE (50014)"
/ip firewall mangle add chain=prerouting action=mark-routing new-routing-mark=hs-pppoe passthrough=no src-address=10.5.63.0/24 dst-address-list=!LOCAL-NETS in-interface=ether4 comment="ether4 hotspot via PPPoE (50014)"
```

### ১২.৫ ইচ্ছাকৃতভাবে যা করা হয়নি (আপনার "০ ক্ষতি" শর্তের কারণে)

| আইটেম | কেন করা হয়নি |
|---|---|
| সার্ভিস (`api`/`winbox`/`ssh`) address-এ সীমিত করা | Winbox যদি অন্য কোনো সোর্স IP দিয়ে আসে → লকআউটের ঝুঁকি। বর্তমানে API+Winbox দুটোই `10.10.0.1` থেকে আসছে (conntrack-এ প্রমাণ) — বললে নিরাপদে সীমিত করে দেব |
| pool `10.5.61.2-10.5.63.254` ছোট করা | এখন কোনো ক্লায়েন্ট `10.5.62/63`-এ নেই, কিন্তু ভবিষ্যৎ প্ল্যান না জেনে ক্যাপাসিটি কমানো ঠিক না |
| `443 → 64875` redirect সরানো | 64875 আসলে সার্ভ করছে কি না লাইভ ফোন দিয়ে যাচাই করা দরকার |
| `login-by` থেকে `mac` বাদ | RADIUS-এ যাদের MAC রেজিস্টার্ড আছে, তাদের অটো-লগইন ভেঙে যাবে |
| `hs-unauth` chain-এর reject রুল | এগুলোই তো গ্রাহক আটকে রাখে — না থাকলে hotspot অর্থহীন |

> ব্যাকআপ: পরিবর্তনের আগের/পরে সম্পূর্ণ ডাম্প `C:\Users\HJ\AppData\Local\opencode-runtime\torongo-audit\before-apply.json` ও `after-apply.json`-এ আছে।
