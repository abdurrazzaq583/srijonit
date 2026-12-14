# `vpn.torongo.app:50004` — Aurenet / Mirsarai (CCR2116)
## কেন Hotspot ইউজার “লাইন” পাচ্ছে কিন্তু PPPoE ইউজার পাচ্ছে না

- **তারিখ:** ২০২৬-১২-১৪, ~১২:০০–১২:২০ (router time Asia/Dhaka)
- **পদ্ধতি:** read-only RouterOS API (`/print`, `/ping`, counter sampling) — **কোনো কনফিগ পরিবর্তন/reboot হয়নি**
- **এই ফাইলে password/secret নেই**

> ✅ **আপডেট (১২:২৩–১২:৩৫):** নিচের প্রস্তাবিত fix ব্যবহারকারীর অনুমোদনে **apply করা হয়েছে** — বিস্তারিত ও verify: `hotspot\reports\mirsorai-aurenet-50004-pppoe-nat-dns-applied-2026-12-14.md`. (hotspot/SSTP/RADIUS অপরিবর্তিত, reboot নেই।)

---

## ০. এক লাইনে উত্তর

> **PPPoE ডায়াল ও authentication ঠিকই হচ্ছে** (৩টি সেশন online, local secret দিয়ে), কিন্তু **`192.168.120.0/24` সাবনেটের জন্য কোনো NAT / masquerade নেই**। তাই PPPoE ক্লায়েন্টের packet private IP নিয়ে WAN-এ বের হয় → upstream সেগুলো ফেলে দেয় → reply ফেরে না → ইউজার “connected but no internet”।
>
> **Hotspot কাজ করছে কারণ hotspot সাবনেটের জন্য masquerade আছে** — `10.5.48.0/22`। PPPoE সাবনেটের NAT rule-টি **disabled** অবস্থায় পড়ে আছে।

---

## ১. রাউটার (live)

| | |
|---|---|
| Identity | `Aurenet-3844a321-cc2f-4395-9108-429c1954fa5f` |
| Board | **CCR2116-12G-4S+** (ARM64, 16 core, 16 GB RAM) |
| RouterOS | **7.25.3** (build 2026-12-07) |
| Uptime | ~2h 30m (12:16 router time-এ 2h36m; power outage-এর পর ~09:39-এ boot) |
| Clock/NTP | Asia/Dhaka, +06:00 |
| `/ip settings` | `ip-forward=true`, `rp-filter=no` ✅ |

### WAN / রুট
| Interface | IP | Gateway | Distance | ট্রাফিক |
|---|---|---|---|---|
| **1st WAN** (VLAN 179 on `sfp-sfpplus1`) | 10.10.124.26/30 | 10.10.124.25 | **1 (active)** | 34.7 GB rx |
| `ether1` (2nd WAN) | 10.10.124.22/30 | 10.10.124.21 | 2 | 26 MB rx |
| `Torongo-VPN` (SSTP) | 10.10.0.5/32 | 10.10.0.1 | — | running ✅ |
| `LoopBack` bridge | 103.186.218.141/32 (public) | — | — | — |

### দুইটি আলাদা client-নেটওয়ার্ক
| | Hotspot | PPPoE |
|---|---|---|
| Interface | `HOTSPOT` bridge (`sfp-sfpplus4`) | `PPPoE` bridge (`ether2` = “PPPoE LAN”, `ether3`, `ether12`) |
| Subnet | **10.5.50.1/22** (10.5.48.0/22) | **192.168.120.1/24** |
| DHCP | `dhcp1` pool `hs-pool-21` (1021, used 471) | pool `dhcp_pool2` 192.168.120.2–254 (used 3) |
| Active session | ~২৪৭–২৫০ DHCP lease | **৩ PPPoE session** |
| Internet | ✅ চলছে | ❌ **চলছে না** |

---

## ২. মূল কারণ — PPPoE সাবনেটের NAT নেই (প্রমাণ)

### ২.১ NAT টেবিলে যা আছে (`/ip/firewall/nat`)

| Rule | Chain | Action | শর্ত | Packets | অবস্থা |
|---|---|---|---|---|---|
| **`*2`** | srcnat | **masquerade** | `src-address=10.5.48.0/22` | **151,003** | enabled ✅ (hotspot) |
| `*4`–`*12` | dstnat/hotspot | jump/redirect | hotspot dynamic | ~9.6 lakh | enabled (hotspot) |
| **`*1`** | srcnat | **src-nat** `to-addresses=103.186.218.141` | (কোনো src-address নেই) | 1,551 | **`disabled=true`** ❌ |

👉 **192.168.120.0/24-এর জন্য একটি সক্রিয় srcnat rule-ও নেই।** একমাত্র পুরোনো PPPoE NAT rule (`*1`, public IP `103.186.218.141`-এ src-nat) **disabled** করে রাখা হয়েছে, আর তার বদলে নতুন কিছু যোগ করা হয়নি।

> ⚠️ একই অবস্থা `ether11`-এর নতুন সাবনেট `192.168.130.0/24`-এর ক্ষেত্রেও — এটিও কোনো masquerade-এ কভার হয় না (§২.৫ দ্রষ্টব্য)।

### ২.২ রাউটার নিজেই দুটি source দিয়ে ping — পার্থক্যটাই প্রমাণ

| টেস্ট | ফল |
|---|---|
| `/ping 8.8.8.8 src-address=10.5.50.1` (hotspot source) | **0% loss, 29–34 ms** ✅ |
| `/ping 8.8.8.8 src-address=192.168.120.1` (PPPoE source) | **100% loss (timeout)** ❌ |
| `/ping 8.8.8.8 interface=PPPoE` | **100% loss** ❌ |

দুটোই একই default route (1st WAN) দিয়ে যায়। পার্থক্য শুধু একটাই — **hotspot source-টি masquerade হয়, PPPoE source-টি হয় না**।

### ২.৩ Connection table — PPPoE-র ৪৩টি connection-এ reply শূন্য

`/ip/firewall/connection`-এ মোট ৫,৪৩০ entry: hotspot ৫,২১১ · PPPoE ৪৭ · other ১৭২।

| PPPoE-র connection | সংখ্যা |
|---|---|
| **`repl-bytes=0` (কোনো reply আসেনি)** | **৪৩ / ৪৭** |
| reply এসেছে | ৪ |

যেগুলোতে reply এসেছে সেগুলো ইন্টারনেট নয় —
- `192.168.120.253 → 192.168.120.1` (রাউটার নিজেই, ICMP) ✅
- `192.168.120.251 → 103.186.218.141:63259` (রাউটারের নিজের public IP, 282 KB) ✅
- `192.168.120.254/253 → 47.86.33.45:9095` (upstream-side host — একমাত্র বাইরের গন্তব্য যেটি reply দিয়েছে; সম্ভবত ISP-সাইডে `192.168.120.0/24`-এর ফেরার রুট আছে, অথবা ওই হোস্টটি একটি proxy/service)

> নোট: এই ৪টির বাইরে **Internet-bound সব connection-এ reply ০** — অর্থাৎ শুধু বিশেষ কিছু গন্তব্য (রাউটার নিজে / ISP-সাইড) পৌঁছায়, সাধারণ ইন্টারনেট পৌঁছায় না।

আর যেগুলোতে reply শূন্য সেগুলোই আসল ইন্টারনেট ট্রাফিক —
`8.8.8.8:53`, `8.8.4.4:53` (DNS), `8.8.8.8`/`8.8.4.4` (ICMP), NTP (`129.6.15.28`, `212.47.249.141`, …) — **orig বাইট গেছে, reply বাইট ০**।

### ২.৪ ৬০ সেকেন্ডের counter ডেল্টা (live) — সবচেয়ে পরিষ্কার প্রমাণ

| Interface | rx + (60s) | **tx + (60s)** |
|---|---|---|
| `HOTSPOT` | 36,122,550 B | **515,832,563 B** ✅ (hotspot ইউজার আসলে ডাউনলোড করছে) |
| `1st WAN` | 516,741,044 B | 35,759,829 B |
| `<pppoe-123>` | 5,858 B | **40 B** ❌ |
| `<pppoe-1234>` | 6,748 B | **84 B** ❌ |
| `<pppoe-4321>` | 6,036 B | **168 B** ❌ |

👉 PPPoE ক্লায়েন্ট শুধু request পাঠাচ্ছে (rx কিছু বাড়ছে), কিন্তু **রাউটার থেকে reply যাচ্ছে কার্যত শূন্য (tx = 40–168 bytes/minute)** — অর্থাৎ ইন্টারনেট reply কোথাও আটকে যাচ্ছে।

### ২.৫ `/log`-এ troubleshooting-এর টাইমলাইন (কে কী করেছে)

| সময় (router) | কী হয়েছে | কে |
|---|---|---|
| 09:39:45 | power outage-এর পর boot | — |
| 09:41:18 | NAT `*1` **enable** (`disabled=no`) — PPPoE-কে public IP-তে src-nat করার চেষ্টা | `FBSupport` (winbox, 103.158.158.106) |
| 09:42:26 / 09:42:32 | NAT rule **move** (অর্ডার বদল) | `FBSupport` |
| **09:49:12** | NAT `*1` আবার **disable** — অর্থাৎ চেষ্টাটি ফিরিয়ে নেওয়া হয়েছে, PPPoE তখন থেকেই NAT-হীন | `FBSupport` |
| 10:56:05–06 | পুরোনো HS-TTL filter `*25–*29` সরিয়ে নতুন `HS-TTL-CHECK` + `*35` drop বসানো | `api:Torongo@10.10.0.1` (আমাদের deploy) |
| **11:51:10** | `ether11`-এ নতুন address `192.168.130.1/24` যোগ (11:51:29-এ link up) | `FBSupport` (winbox, **192.168.120.5** = একটি PPPoE ক্লায়েন্ট) |
| 11:11 / 11:54 / 11:55 | `123` বারবার disconnect/reconnect | CPE নিজেই |

দুটি গুরুত্বপূর্ণ পর্যবেক্ষণ:
1. **কেউ ইতিমধ্যেই PPPoE NAT চালু করে আবার বন্ধ করেছে** — তাই সমাধানটা ঠিক direction-এই ছিল, কিন্তু সঠিক নিয়মে করা হয়নি (`*1` শুধু `to-addresses=103.186.218.141`, কোনো `src-address` নেই → পুরো রাউটারের সব ট্রাফিক public IP-তে নেওয়ার চেষ্টা করে, যা ভুল/বিপজ্জনক; সঠিক নিয়ম `src-address=192.168.120.0/24` masquerade)।
2. `192.168.130.0/24` (`ether11`) — নতুন যোগ করা হয়েছে, কিন্তু এখানে **NAT নেই এবং DHCP server-ও নেই** (`/ip/dhcp-server`-এ শুধু `dhcp1` hotspot-এর জন্য)। ether11-এ কোনো ইউজার লাগালে একই “no internet” সমস্যা হবে।

### ২.৬ PPPoE নিজে সুস্থ — সমস্যা শুধু forwarding/NAT

`/ppp/active` (router time 12:16):

| User | IP | Uptime | RADIUS |
|---|---|---|---|
| `1234` | 192.168.120.254 | **2h 36m** (boot থেকেই connected) | no (local secret) |
| `4321` | 192.168.120.253 | **2h 36m** (boot থেকেই connected) | no (local secret) |
| `123` | 192.168.120.251 | 20m (11:55:54-এ reconnect) | no (local secret) |

```
09:40  <pppoe-1234> / <pppoe-4321>: authenticated / connected   (link-up, এখনো চলছে)
11:11 123 logged in, 192.168.120.251 ... hung up / peer is not responding
11:54 123 logged in, 192.168.120.251
11:55 123 logged in, 192.168.120.251   (বর্তমানে active)
```

- `/interface/pppoe-server/server`: `service-name=PPPoE Service`, `interface=PPPoE`, `authentication=pap,chap,mschap1,mschap2`, `max-sessions=unlimited`, `default-profile=default` → **server চলছে**
- PPPoE interface MTU 1480/1492, `rx-drop=0`, `tx-error=0`
- লগে কোনো `authentication failed` নেই; ৯৩টি “user not found” সবই **hotspot** টপিকের (PPPoE নয়) — অর্থাৎ auth-এ PPPoE ইউজার আটকাচ্ছে না
- 🔶 শুধু একটি ক্লায়েন্ট (`123`, MAC `08:40:F3:97:2E:37`) মাঝে মাঝে নিজেই disconnect/reconnect করছে (`hungup`, `peer is not responding`) — এটা ওই CPE-র ডায়ালার/লাইন ইস্যু, NAT-এর সাথে সম্পর্কহীন

---

## ৩. দ্বিতীয় সমস্যা — DNS (NAT ঠিক হলেও লাগবে)

| সেটিং | মান | ফল |
|---|---|---|
| `/ip/dns` | `servers=8.8.8.8,8.8.4.4`, **`allow-remote-requests=false`** | PPPoE ক্লায়েন্ট রাউটারকে DNS সার্ভার হিসেবে ব্যবহার করতে পারবে না |
| `/ppp/profile 20M` | `dns-server=` **খালি** | IPCP-তে ক্লায়েন্টকে কোনো DNS দেওয়া হচ্ছে না |
| `/ppp/profile default` | `dns-server=` **খালি** | PPPoE server-এর `default-profile=default`; secret-এ profile না থাকলে এই profile-ই ব্যবহৃত হয় |
| connection table | PPPoE ক্লায়েন্ট নিজেই `8.8.8.8:53`-এ query করছে | reply আসছে না (NAT নেই) |

👉 Hotspot-এ DNS চলে hotspot-এর নিজের **DNS proxy** (port 64872 redirect) দিয়ে — PPPoE-র জন্য এমন কিছু নেই। তাই PPPoE profile-এ `dns-server` দেওয়া দরকার।

---

## ৪. তৃতীয় সমস্যা — PPP authentication শুধু local secret

| | |
|---|---|
| `/ppp/aaa` | **`use-radius=false`**, `accounting=true` |
| `/ppp/secret` | মাত্র **৫টি** — `1234`, `4321`, `123` (pppoe) + `saidul`, `noc` (pptp) |
| `/radius` | 192.46.212.67 (primary) + 188.42.81.135 — কিন্তু `service=login,hotspot`, **PPP-এর জন্য ব্যবহৃত হচ্ছে না** |

👉 প্যানেল/RADIUS-এ নতুন PPPoE ইউজার তৈরি হলে সে **লগইনই করতে পারবে না** — local secret-এ না থাকলে। “PPPoE ইউজার লাইন পাচ্ছে না” অভিযোগের একটি অংশ এটাও হতে পারে (নতুন/পুরোনো subscriber যারা local list-এ নেই)। বর্তমানে যারা connected, তাদের সমস্যা §২-এর NAT।

---

## ৫. চতুর্থ বিষয় — profile/queue সেটিং

| আইটেম | মান | মন্তব্য |
|---|---|---|
| `/ppp/profile 20M` | `rate-limit=` **খালি** | নাম “20M” হলেও **কোনো speed limit নেই** |
| | `change-tcp-mss=default` | PPPoE MTU 1480 → `yes` করা ভালো (MSS clamp) |
| | `remote-address=dhcp_pool2` | ঠিক আছে |
| PPPoE server | `keepalive-timeout=10` | `default-profile=default` — secret-এ `profile=20M` থাকায় active session-এ 20M প্রযোজ্য |
| Password | `123`, `1234`, `4321`, `saidul`, `noc` | **অত্যন্ত দুর্বল** — security ঝুঁকি |

---

## ৫.১ HS-TTL — PPPoE-এর সাথে সম্পর্ক নেই (তবু জেনে রাখুন)

| | |
|---|---|
| mangle | `HS-TTL: jump` (chain=prerouting, `in-interface=HOTSPOT`) → target `HS-TTL-CHECK`; ভিতরে TTL 1/64/128/255 allow |
| filter `*35` | `chain=forward action=drop src-address-list=HS-TTL-BLOCKED in-interface=HOTSPOT` — **56,660 packets / 16.7 MB dropped** |
| address-list | `HS-TTL-BLOCKED`-এ **১৩টি dynamic entry** (সব `10.5.48.x`/`10.5.49.x`/`10.5.51.x`) |
| deploy সময় | আজ 10:56:06 (api:Torongo@10.10.0.1) — অর্থাৎ এইমাত্র deploy করা হয়েছে |

👉 এই drop-এর শর্তে **`in-interface=HOTSPOT`** আছে, তাই **PPPoE-র `PPPoE` bridge-এর ট্রাফিক এতে আটকায় না**। PPPoE-র সমস্যা সম্পূর্ণ আলাদা (§২)। তবে খেয়াল রাখুন: কিছু hotspot ইউজার (যেমন `10.5.48.231`, `10.5.51.251`) বারবার blocked হচ্ছে — এরা হয় TTL বদলানো রাউটার/মোবাইল tether ব্যবহার করছে, নয়তো legitimate ডিভাইস (কিছু Android/CPE TTL 63/127 পাঠায়) — 50003-তে ঠিক এমন **false positive** (36k packet drop) পাওয়া গিয়েছিল।

## ৬. নিশ্চিত বনাম অনুমান

| বিষয় | অবস্থা |
|---|---|
| PPPoE session হয়, authenticate হয়, ২h+ stable | ✅ **নিশ্চিত** (log + `/ppp/active`) |
| PPPoE সাবনেটে সক্রিয় NAT নেই | ✅ **নিশ্চিত** (`/ip/firewall/nat`-এ শুধু hotspot masquerade; PPPoE rule disabled) |
| PPPoE reply আসছে না | ✅ **নিশ্চিত** (43/47 conn `repl-bytes=0`; tx 40–168 B/min) |
| Hotspot একই WAN দিয়ে কাজ করছে | ✅ **নিশ্চিত** (`src=10.5.50.1` ping 0% loss; tx 515 MB/min) |
| WAN-এ move করার সময় PPPoE NAT বাদ পড়েছে | 🔶 **প্রায় নিশ্চিত** (পুরোনো `*1` src-nat public IP-তে disabled) |
| RADIUS-এ থাকা PPPoE ইউজার auth fail করছে | 🔶 **সম্ভাব্য** (`use-radius=false` — লগে এই মুহূর্তে এমন attempt নেই) |
| Upstream reply drop করছে (NAT ছাড়া private source) | ✅ **প্রায় নিশ্চিত** (router-নিজের ping-ও 100% loss) |
| অন্য কোনো policy-routing/intercept নেই | ✅ **নিশ্চিত** (`/routing/rule` খালি; `/ip/route`-এ শুধু ২টি default + connected + PPPoE `/32` route; `192.168.120.0/24 → PPPoE` সঠিকভাবে বসে আছে) |

---

## ৭. করণীয় — অনুমোদন সাপেক্ষে (additive, reboot নয়, PPPoE secret স্পর্শ নয়)

### ধাপ ০ — backup (বাধ্যতামূলক)
```
/system backup save name=pre-pppoe-nat-2026-12-14
```

### ধাপ ১ — PPPoE-র জন্য masquerade (মূল সমাধান)
```
/ip firewall nat add chain=srcnat action=masquerade src-address=192.168.120.0/24 \
    out-interface="1st WAN" comment="masquerade pppoe via 1st WAN"
/ip firewall nat add chain=srcnat action=masquerade src-address=192.168.120.0/24 \
    out-interface=ether1 comment="masquerade pppoe via 2nd WAN"
```
> দুটি rule — primary (`1st WAN`) ও backup (`ether1`) uplink দুটোই cover করবে। চাইলে একটি rule-ই যথেষ্ট: `src-address=192.168.120.0/24` (out-interface ছাড়া)।
>
> 💡 বিকল্প (দ্রুত পরীক্ষা): শুধু পুরোনো `*1` enable করা (`/ip firewall nat enable 1`)। কিন্তু `*1`-এ `src-address` নেই, তাই এটি **সব** outgoing ট্রাফিক (router-নিজের, SSTP/VPN, management) public IP `103.186.218.141`-এ src-nat করবে — 09:41–09:49-এ ঠিক এটাই করা হয়েছিল এবং ৮ মিনিট পরই ফিরিয়ে নেওয়া হয়। নিরাপদ ও নির্দিষ্ট সমাধান হলো উপরের `src-address`-ভিত্তিক masquerade।

**Verify:** PPPoE ইউজারের ডিভাইস থেকে ping 8.8.8.8 / browse; রাউটারে `tx` counter বাড়া দেখুন; connection table-এ `repl-bytes` > 0 আসা দেখুন।

### ধাপ ২ — DNS
```
/ppp profile set 20M dns-server=8.8.8.8,1.1.1.1
/ppp profile set 20M change-tcp-mss=yes
/ppp profile set default dns-server=8.8.8.8,1.1.1.1
```
(তিনটি rule: active secret-গুলো `20M` ব্যবহার করছে; ভবিষ্যতের secret কোথাও profile না দিলে `default` পাবে। `change-tcp-mss=yes` না করলে PPPoE MTU 1480-এ বড় packet আটকে যেতে পারে।)
(`/ip dns allow-remote-requests=yes` করা যাবে, কিন্তু তখন WAN থেকে port 53 বন্ধ রাখতে firewall rule লাগবে — তাই আপাতত profile-এ public DNS দেওয়াই নিরাপদ।)

### ধাপ ৩ — নতুন PPPoE ইউজার RADIUS দিয়ে চাইলে
```
/ppp aaa set use-radius=yes
```
> এটি করার আগে RADIUS-এ PPP-এর জন্য user/secret ঠিক আছে কিনা যাচাই করতে হবে; ভুল হলে বর্তমান ৩ জনও কাটবে। **আলাদা অনুমোদন + পরীক্ষা আবশ্যক।**

### ধাপ ৪ — পরিষ্কার করা
- পুরোনো disabled `*1` (src-nat to `103.186.218.141`) রেখে দেওয়া বা সরানো — সিদ্ধান্ত আপনার; এটি এখন অপ্রয়োজনীয়।
- `/ppp/profile 20M`-এ `rate-limit=20M/20M` (চাইলে) — নামের সাথে মিলবে।
- দুর্বল PPP password (`123`, `1234`, `4321`) বদলানো।

---

## ৮. যা করা হয়নি

- কোনো কনফিগ **পরিবর্তন/ডিলিট/disable** করা হয়নি, **reboot** হয়নি
- PPPoE secret/active/profile-এ হাত দেওয়া হয়নি, backup ফাইল তৈরি করা হয়নি
- শুধু `/print`, `/ping`, counter sampling (read-only)

---

*সোর্স: live RouterOS API — `/system/resource|clock`, `/interface(/bridge|vlan|pppoe-server)`, `/ip/address|route|dns|settings`, `/ip/firewall/nat|filter|connection|address-list`, `/ppp/aaa|secret|active|profile`, `/ip/pool`, `/ip/dhcp-server|lease`, `/radius`, `/log`, `/ping`, `/tool/traceroute`, 60s interface counter delta.*
