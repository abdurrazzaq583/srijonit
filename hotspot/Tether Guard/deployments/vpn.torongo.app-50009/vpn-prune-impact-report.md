# VPN interface ছাঁটাই — প্রভাব বিশ্লেষণ (`vpn.torongo.app:50009`)

- **Router:** `Mikroitk1-05b71e65-ddf5-449d-a86e-634cf0849557` · CCR1009-7G-1C-1S+ · RouterOS **7.24.6 long-term**
- **সময়:** 2026-12-09 00:55 (Asia/Riyadh) · uptime 2w3d
- **পরিকল্পনা (আপনার নির্দেশ):** `Torongo-VPN` + `TNRVoice` রাখা → **বাকি সব VPN interface বাদ**
- **স্ট্যাটাস:** এই রিপোর্ট **read-only** — এখনো কিছু বাদ দেওয়া হয়নি।

---

## ১. "বাকি সব" মানে ঠিক কী — বাস্তব তালিকা

| # | Interface | Type | Running | Disabled | Comment | সিদ্ধান্ত |
|---|---|---|---|---|---|---|
| ১ | `Torongo-VPN` | sstp-out | ✅ **up** (06:03) | false | Torongo Live Line | **রাখা** |
| ২ | `TNRVoice` | l2tp-out | ✅ **up** (06:03) | false | — | **রাখা** |
| ৩ | `TNRSOFT_Remote LT2P` | l2tp-out | ✅ **up** (05:04) | false | — | ⚠️ **এটি "বাকি"-এর মধ্যে পড়ছে — কিন্তু এটি চালু ও ব্যবহৃত** |
| ৪ | `TNRSOFT_Remote` | ovpn-out | ❌ down | **true** | TNRSOFT_01971789282 | বাদ দেওয়া নিরাপদ |
| ৫ | `TNRSOFT_Remote_b_L2TP` | l2tp-out | ❌ down | **true** | — | বাদ দেওয়া নিরাপদ |
| ৬ | `l2tp-out1` | l2tp-out | ❌ down | **true** | — | বাদ দেওয়া নিরাপদ |
| ৭ | `sstp-out1` | sstp-out | ❌ down | **true** | — | বাদ দেওয়া নিরাপদ |
| ৮ | `pptp-out1` | pptp-out | ❌ down | **true** | — | বাদ দেওয়া নিরাপদ |

> অর্থাৎ ৮টির মধ্যে **৩টি চালু** (Torongo-VPN, TNRVoice, TNRSOFT_Remote LT2P), **৫টি আগেই disabled**।
> "আর গুলা বাদ" = ওই **৫টি disabled** — এগুলো বাদ দিলে **শূন্য প্রভাব**।

---

## ২. প্রমাণ — disabled ৫টির কোনো reference নেই

পুরো কনফিগে (`/ip route`, `/ip route rule`, `/ip firewall nat`, `/ip firewall mangle`, `/ip firewall filter`, `/ip address`, `/ip dns static`, `/ip hotspot profile`, `/ip hotspot walled-garden`) এই ৫টি নামের কোনো ব্যবহার পাওয়া যায়নি।

- ❌ কোনো **route** নেই (active বা inactive) — `l2tp-out1`, `sstp-out1`, `pptp-out1`, `TNRSOFT_Remote`, `TNRSOFT_Remote_b_L2TP` নামে কোনো gateway নেই
- ❌ কোনো **NAT/mangle/filter** rule নেই
- ❌ কোনো **IP address** নেই (interface down, dynamic address নেই)
- ✅ একমাত্র VPN-interface reference: `srcnat action=masquerade out-interface=TNRVoice` (এটা রাখার tunnel)

উপরন্তু এখনকার **সব enabled mangle mark-routing কেবল `VoiceRoute` টেবিলে** যায়:

```
*75  prerouting  mark-routing  VoiceRoute  tcp 4244,5222,5223,5228,5242,50318,59234,3478,3479,5060,5061
*76  prerouting  mark-routing  VoiceRoute  udp 3478,45395,50318,59234
*35  prerouting  mark-routing  VoiceRoute  dst-address-list=IMO
```

**কোনো mark-routing `vpnX` বা অন্য কোনো টানেলে যাচ্ছে না।**

### ডেড কনফিগ (আলাদা করে বাদ দেওয়া যাবে)

| আইটেম | অবস্থা |
|---|---|
| routing table **`vpnX`** + `0.0.0.0/0 via 10.172.1.1` | **inactive** — 10.172.1.1 কোথাও নেই, কোনো interface-এ ওই subnet নেই |
| address-list **`vpnX`** (৮ entry, 2021) | কোনো rule-এ ব্যবহৃত নয় |
| disabled mangle (`!IMO` variants) | চলছে না |

---

## ৩. ⚠️ একমাত্র ঝুঁকি: `TNRSOFT_Remote LT2P` (panel tunnel)

এটি "বাকি" তালিকায় পড়ছে, কিন্তু এটি **চালু ও সক্রিয়ভাবে ব্যবহৃত**:

| প্রমাণ | মান |
|---|---|
| Status | running, last up `2026-12-08 05:04:06` |
| Tunnel IP | `10.255.9.24/32` ↔ `10.255.0.1` (dynamic) |
| Route | `10.255.0.1/32 via TNRSOFT_Remote LT2P` — active |
| Server | `server5.tnrsoft.com` (`149.104.94.69`), user `TNR8637019117` |
| Panel API | user `tnrsoftApi-hNj` (full group) বারবার `10.255.0.1` থেকে API login করে |
| Local hotspot user | **৪৬৫ জন** (panel sync করা) |
| Local-auth active session | **১৭৪** (`radius=false`), RADIUS session ৩৮৩ (`radius=true`) |

### এই টানেল বন্ধ/মুছে ফেললে যা হবে

| প্রভাব | হবে? | ব্যাখ্যা |
|---|---|---|
| চলমান গ্রাহকের ইন্টারনেট বন্ধ | ❌ না | active session চলতে থাকবে; RADIUS (383) তো WAN দিয়ে সরাসরি |
| নতুন গ্রাহক login | ⚠️ আংশিক | RADIUS user (383) ঠিকই login করবে; **লোকাল ৪৬৫ user** নতুন login করতে পারবে শুধু যদি তারা রাউটারে আগেই থাকে — panel নতুন user push করতে পারবে না |
| Panel → router sync (user add/delete/disable/প্যাকেজ বদল) | ❌ **বন্ধ** | `tnrsoftApi-hNj` আর ঢুকতে পারবে না |
| Panel-এ online/usage/status দেখা | ❌ **বন্ধ** | panel API সংযোগ হারাবে |
| Hotspot login page / RADIUS accounting | ❌ না | আলাদা পথ |
| TNRVoice / WhatsApp / IMO | ❌ না | সম্পূর্ণ আলাদা টানেল |
| রিকভারি পথ | ⚠️ **একটি কমে যাবে** | এই টানেলই ছিল Torongo-VPN-এর বিকল্প পথ |

> **সারকথা:** এটি বাদ দিলে **ইন্টারনেট বা VoIP কিছুই ভাঙবে না** — কিন্তু **billing panel থেকে রাউটার নিয়ন্ত্রণ পুরোপুরি বন্ধ** হয়ে যাবে। panel দিয়ে কাজ করেন বলে মনে হয় → **এটি রাখাই উচিত**।

---

## ৪. উত্তর: WhatsApp/IMO টানেল ও আপনার access-এ প্রভাব

| প্রশ্ন | উত্তর |
|---|---|
| **WhatsApp / IMO / VoIP টানেলে সমস্যা হবে?** | ✅ **না, শূন্য প্রভাব।** `TNRVoice` রাখা হচ্ছে; `VoiceRoute` টেবিল, ৩টি mangle rule, `srcnat masquerade out-interface=TNRVoice` — সবই `TNRVoice`-নির্ভর, বাদ দেওয়া ৫টি interface-এর সাথে কোনো সম্পর্ক নেই |
| **আমার (Torongo-VPN) access-এ সমস্যা হবে?** | ✅ **না।** `Torongo-VPN` রাখা হচ্ছে — `10.10.0.10`, winbox/API session অটুট |
| **কী বদলাবে?** | শুধু অপ্রয়োজনীয় ৫টি disabled interface ও ডেড `vpnX` কনফিগ মুছে যাবে — কনফিগ হালকা ও পরিষ্কার হবে |
| **নেটওয়ার্ক ডাউনটাইম?** | ✅ **শূন্য** — disabled interface ডাউন হয় না, active session প্রভাবিত হয় না |

---

## ৫. নিরাপদ execution plan

### ধাপ ০ — ব্যাকআপ (বাধ্যতামূলক)
```
/system backup save name=before-vpn-prune-2026-12-09
/export file=before-vpn-prune-2026-12-09
```

### ধাপ ১ — ৫টি disabled tunnel মুছে ফেলা (নিরাপদ)
```
/interface ovpn-client remove [find name="TNRSOFT_Remote"]
/interface l2tp-client remove [find name="TNRSOFT_Remote_b_L2TP"]
/interface l2tp-client remove [find name="l2tp-out1"]
/interface sstp-client remove [find name="sstp-out1"]
/interface pptp-client remove [find name="pptp-out1"]
```
> আগে `disable` করা আছে — `remove` করলেও আগের ব্যাকআপ থেকে ফেরানো যাবে।

### ধাপ ২ — ডেড `vpnX` পরিষ্কার (নিরাপদ)
```
/ip route remove [find routing-table=vpnX]
/routing table remove [find name=vpnX]
/ip firewall address-list remove [find list=vpnX]
```

### ধাপ ৩ — যা **করবেন না** ❌
```
# এগুলো স্পর্শ করবেন না
TNRSOFT_Remote LT2P      ← panel sync চালু রাখতে
TNRVoice                 ← WhatsApp/IMO
Torongo-VPN              ← আপনার access
/ip firewall nat *44 (masquerade out-interface=TNRVoice)  ← 0 packets, কিন্তু ক্ষতিকর নয়
```

### ধাপ ৪ — আলাদা বিষয় (Tunnel নয়, তাই "বাদ" তালিকায় নেই)
- **PPTP server (inbound) enabled** — `/ppp secret` শূন্য, অব্যবহৃত → `disable` করা ভালো (নিরাপত্তা)
- panel sync রাখতে চাইলে `TNRSOFT_Remote LT2P`-এ `use-ipsec` বিবেচনা করুন (বর্তমানে `false`)

---

## ৬. এক নজরে চূড়ান্ত ছবি

```
KEEP (৩টি, চালু):
  Torongo-VPN            sstp-out  10.10.0.10     → আপনার winbox/API access
  TNRVoice               l2tp-out  10.254.15.90   → WhatsApp/IMO/VoIP (VoiceRoute)
  TNRSOFT_Remote LT2P    l2tp-out  10.255.9.24    → panel sync (tnrsoftApi-hNj)

REMOVE (৫টি, সবই আগে থেকে disabled):
  TNRSOFT_Remote (ovpn) · TNRSOFT_Remote_b_L2TP · l2tp-out1 · sstp-out1 · pptp-out1

REMOVE (dead config):
  routing-table vpnX + 0/0 via 10.172.1.1 (inactive) · address-list vpnX (৮) · disabled !IMO mangle
```

> **উত্তর এক লাইনে:** হ্যাঁ, বাদ দিতে পারেন — কিন্তু "বাকি সব" থেকে **`TNRSOFT_Remote LT2P`-কে বাদ দেবেন না** (সেটি panel sync টানেল, চালু আছে)। শুধু **৫টি disabled tunnel + ডেড `vpnX`** মুছলে WhatsApp/IMO টানেল ও আপনার access — দুটোই **১০০% অপরিবর্তিত** থাকবে।

---

## ৭. হালনাগাদ সিদ্ধান্ত (2026-12-09 01:10): `TNRSOFT_Remote LT2P`-ও disable করা হবে

**আপনার সিদ্ধান্ত:** শুধু `Torongo-VPN` + `TNRVoice` চালু থাকবে; `TNRSOFT_Remote LT2P` (panel user-push tunnel) disable/remove করা হবে।
**প্রশ্ন:** এতে `TNRVoice` (WhatsApp/IMO)-এর ওপর কোনো প্রভাব পড়বে?

### ✅ উত্তর: **না — শূন্য প্রভাব।** দুটি সম্পূর্ণ বিচ্ছিন্ন টানেল

| যাচাই | ফলাফল |
|---|---|
| `VoiceRoute` টেবিলের gateway | **`TNRVoice`** একমাত্র — panel tunnel নয় |
| mangle `*75` / `*76` / `*35` (mark-routing) | সবই `VoiceRoute` — panel tunnel-এর কোনো mention নেই |
| `srcnat masquerade out-interface=TNRVoice` | শুধু `TNRVoice` |
| route overlap | panel tunnel-এর একমাত্র route = `10.255.0.1/32` (connected); TNRVoice traffic `10.254.x` / marked traffic — **কোনো ওভারল্যাপ নেই** |
| Interface traffic | `TNRSOFT_Remote LT2P` ≈ **456 bps rx / 488 bps tx** (শুধু control/API) — VoIP ট্রাফিক এখানে যায় না |
| netwatch / script / scheduler | **০টি** — কোনো জায়গায় এই টানেল monitor/নির্ভর করা নেই |
| RADIUS | `188.42.81.135` **reachable সরাসরি WAN দিয়ে** (ping 2/2), pool tunnel-নিরপেক্ষ |
| hotspot auth | `use-radius=true` (৯ profile), interim 5m → RADIUS cloud WAN দিয়ে, টানেল-নিরপেক্ষ |

**তাই:** WhatsApp/IMO/VoIP, hotspot login, DNS, RADIUS accounting — সবই আগের মতোই চলবে।

### ⚠️ যা সত্যিই বন্ধ হবে (TNRVoice-এর সাথে সম্পর্কহীন)

| প্রভাব | বিস্তারিত |
|---|---|
| Panel → router **user push** বন্ধ | `tnrsoftApi-hNj` আর `10.255.0.1` থেকে API-তে ঢুকতে পারবে না → নতুন user/প্যাকেজ/disable panel থেকে রাউটারে আসবে না |
| Panel-এ router **online/usage** দেখা | বন্ধ (রাউটার offline দেখাবে) |
| রাউটারে থাকা **৪৬৫ local user** | জমে থাকবে, আর আপডেট হবে না — পুরনো/expired user-ও লোকাল login করতে পারবে (revenue leak-এর ঝুঁকি) |
| **১৭৪ local-auth active session** | চলতে থাকবে, নতুন login-ও হবে (user যতক্ষণ লোকালে আছে) |
| **৩৮৩ RADIUS session** | ✅ অপরিবর্তিত (panel RADIUS দিয়েই নিয়ন্ত্রিত) |
| RADIUS **PoD / disconnect** | ✅ অপরিবর্তিত (PoD WAN দিয়ে আলাদা পথে আসে) |
| **রিকভারি পথ** | ⚠️ একটি কমবে — শুধু `Torongo-VPN` + onsite থাকবে |
| CPU/RAM | সামান্য কমবে (একটি tunnel বন্ধ) |

### পরামর্শ (নিরাপদ ক্রম)

```
# ১) ব্যাকআপ (এটি ছাড়া কিছুই করবেন না)
/system backup save name=before-panel-tunnel-off-2026-12-09
/export file=before-panel-tunnel-off-2026-12-09

# ২) প্রথমে remove নয় — disable (ফিরিয়ে আনা এক কমান্ডে)
/interface l2tp-client disable [find name="TNRSOFT_Remote LT2P"]

# ৩) ২৪–৪৮ ঘণ্টা দেখুন: WhatsApp/IMO, hotspot login, RADIUS OK কি না
# ৪) সমস্যা হলে সাথে সাথে ফেরান:
/interface l2tp-client enable [find name="TNRSOFT_Remote LT2P"]

# ৫) সব ঠিক থাকলে পরে remove করতে পারেন
/interface l2tp-client remove [find name="TNRSOFT_Remote LT2P"]
```

> **আগে ঠিক করুন:** বন্ধ করার আগে panel-এ "router offline" হলে panel কোনো user auto-disable/expire করে কি না — জেনে নিন। আর রাউটারের ৪৬৫ local user নিয়ে সিদ্ধান্ত নিন (রাখবেন নাকি মুছবেন) — কারণ sync বন্ধ হলে এরা স্থায়ী হয়ে যাবে।

### ৭.১ চূড়ান্ত টার্গেট কনফিগ

```
Torongo-VPN     sstp-out  → আপনার winbox/API access          ✅ চালু
TNRVoice        l2tp-out  → WhatsApp/IMO/VoIP (VoiceRoute)   ✅ চালু

TNRSOFT_Remote LT2P  → disable (panel user-push)             ⛔ বন্ধ
TNRSOFT_Remote / _b_L2TP / l2tp-out1 / sstp-out1 / pptp-out1 ⛔ মুছে ফেলা
routing-table vpnX + address-list vpnX                        ⛔ ডেড কনফিগ, মুছে ফেলা
PPTP server (inbound, secret ০)                               ⛔ বন্ধ করা ভালো
```
