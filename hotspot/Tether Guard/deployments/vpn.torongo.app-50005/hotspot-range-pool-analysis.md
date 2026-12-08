# `vpn.torongo.app:50005` — Hotspot IP range বড় করা ও pool=none — প্রভাব বিশ্লেষণ

> **শুধু রিপোর্ট — রাউটারে কোনো পরিবর্তন করা হয়নি (সম্পূর্ণ read-only audit)।**

- **Router:** `Mikroitk-0382368c-6151-4c63-b213-de0079b00ed2` · **CCR1009-7G-1C-1S+** · RouterOS **7.25.1**
- **Uptime:** 3d 23h · CPU 9-core tilegx @1.2GHz · RAM 2 GB (free 1.69 GB) · CPU load 0%
- **Time zone:** `America/Chicago` (−06:00) ⚠️ (বাংলাদেশের জন্য ভুল — নিচে দেখুন)
- **WAN:** `VLN-2832_AIT` (VLAN 2832) `172.28.30.6/30` → gateway `172.28.30.5`
- **Management:** `Torongo-VPN` (sstp-out) `10.10.0.6` ↔ `10.10.0.1`
- **Audit সময়:** রাউটার সময় `2026-12-08 13:57` · active session 27 · DHCP lease 563

---

## ১. বর্তমান Hotspot আর্কিটেকচার (এক নজরে)

```
sfp-sfpplus1
 ├── VLAN 2832 (VLN-2832_AIT)  172.28.30.6/30   → WAN / default route
 └── VLAN 602  (vlan602_HS)    10.21.0.1/19     → Hotspot zone

Hotspot server : hs-vlan602_HS   (interface = vlan602_HS)
Profile        : hs-vlan602_HS   hotspot-address=10.21.0.1, dns-name=""(খালি),
                 html-directory="602 Update", login-by=mac,cookie,http-chap,http-pap,
                 use-radius=yes, accounting=yes, interim=5m, mac-auth-mode=mac-as-username-and-password
Server settings: addresses-per-mac=2, keepalive-timeout=2h, idle-timeout=none
User profile    : default  shared-users=1, mac-cookie-timeout=3d, keepalive=2h, install queue=n/a

DHCP            : dhcp2 @ vlan602_HS, lease-time 1d
DHCP pool       : hs-pool-13 = 10.21.0.2 – 10.21.31.254  (total 8189, used 563, available 7626)
DHCP network    : 10.21.0.0/19  gateway 10.21.0.1
Leases          : 563  (bound 555 + conflict 8)
ARP entries     : 795 (সব dynamic)
Active session  : 27 (সব radius=true → Torongo RADIUS Cloud 188.42.81.135)
Local users     : 6 · ip-bindings 0 · address-lists 0
```

**সর্বোচ্চ গুরুত্বপূর্ণ তথ্য:** Hotspot server-এ **`address-pool` সেট করা নেই — অর্থাৎ ইতিমধ্যেই `none`**। IP বিতরণ সম্পূর্ণভাবে **DHCP server `dhcp2`** করছে (pool used 563 = lease 563, একটিও বেশি নয় → প্রমাণ)।

---

## ২. প্রশ্ন ১: `pool = none` করলে কী হবে?

### ✅ উত্তর: **কিছুই হবে না — এটি এখনই `none` অবস্থায় আছে।**

| যাচাই | ফল |
|---|---|
| `/ip hotspot print` → `address-pool` field | **অনুপস্থিত = `none`** |
| DHCP lease 563 vs DHCP pool used 563 | **১০০% মিল** → ঠিকানা দিচ্ছে DHCP, hotspot নয় |
| Hotspot host 95টি, সবই `10.21.x.x` | DHCP-প্রদত্ত |
| দ্বৈত বিতরণের কোনো লক্ষণ | নেই |

> **ব্যাখ্যা:** RouterOS-এ hotspot-এর `address-pool` দুইভাবে কাজ করে —
> - **pool সেট করা থাকলে** hotspot নিজেই client-কে IP দেয় (hotspot-এর নিজস্ব DHCP-সদৃশ কাজ)
> - **`none` হলে** IP দেয় interface-এর **আলাদা DHCP server**; hotspot শুধু auth/redirect করে
>
> এখানে দ্বিতীয়টি চলছে — যা **সঠিক ও সুপারিশকৃত** পদ্ধতি (double-assignment conflict হয় না)।

**⚠️ শুধু একটি শর্ত:** `pool=none` তখনই নিরাপদ যখন ওই interface-এ **কাজ করা DHCP server থাকে**। এখানে `dhcp2` আছে → নিরাপদ। DHCP server না থাকলে `pool=none` করলে গ্রাহক IP-ই পাবে না, login page খুলবে না।

---

## ৩. প্রশ্ন ২: Hotspot IP range বড় করলে কী হবে?

### ৩.১ এখনকার capacity

| আইটেম | মান |
|---|---|
| Subnet | `10.21.0.0/19` → মোট 8192, ব্যবহারযোগ্য 8190 |
| Pool | 8189 |
| ব্যবহৃত lease | 563 (**৬.৯%**) |
| খালি | **৭৬২৬** |
| Active session | 27 (কিন্তু 563 device онлайн/lease-এ) |

**অর্থাৎ এখনই ~৭,৬০০ device-এর হেডরুম আছে।** তাৎক্ষণিকভাবে বড় করার প্রয়োজন নেই।

### ৩.২ বড় করলে কী কী লাভ/ক্ষতি

| দিক | প্রভাব |
|---|---|
| ✅ DHCP pool-এর সীমা বাড়বে | ৮ হাজারের বেশি concurrent device ধরতে পারবে |
| ✅ IP exhaustion বন্ধ হবে | বর্তমানে pool প্রায় subnet-এর সমান (8189/8190), তাই **pool বাড়াতে হলে subnet-ও বড় করতেই হবে** |
| ⚠️ **Hotspot restart** | interface IP mask বদলালে hotspot proxy/redirect rebind হয় → **সাময়িক outage (কয়েক সেকেন্ড–১ মিনিট), ২৭টি session ড্রপ** |
| ⚠️ **সব client DHCP renew** | নতুন mask-এ network বদলায় → অনেকে reconnect করবে (mac-cookie থাকায় অধিকাংশ auto-login) |
| ⚠️ **Broadcast/ARP বাড়বে** | একই L2 domain-এ বেশি device = বেশি broadcast/ARP/mDNS। বর্তমানে ARP 795, tx ~16 Mbps |
| ⚠️ **Rogue DHCP-এর ঝুঁকি বাড়ে** | বড় subnet-এ ভুল DHCP/দ্বিতীয় DHCP সার্ভার থাকলে conflict দ্রুত ছড়ায়। **এখনই ৮টি `conflict` lease আছে** ⚠️ |
| ⚠️ **Client-to-client exposure** | বড় subnet = বেশি client একই L2-তে (AP-level isolation না থাকলে) |
| ⚠️ **Log/host table আকার** | hotspot host, ARP, DHCP lease — সব রৈখিকভাবে বাড়ে (RAM 2 GB, এখন ১.৬৯ GB খালি — সমস্যা নেই) |

### ৩.৩ কত বড় করলে কী হবে (গণনা)

| Mask | মোট ঠিকানা | ব্যবহারযোগ্য | সম্ভাব্য pool range | মন্তব্য |
|---|---|---|---|---|
| **/19 (এখন)** | 8,192 | 8,190 | 10.21.0.2–10.21.31.254 | এখনকার অবস্থা, ৬.৯% ব্যবহৃত |
| /18 | 16,384 | 16,382 | 10.21.0.2–10.21.63.254 | ✅ নিরাপদ, দ্বিগুণ |
| /17 | 32,768 | 32,766 | 10.21.0.2–10.21.127.254 | ⚠️ এক VLAN-এ বড়, সাবধান |
| /16 | 65,536 | 65,534 | 10.21.0.2–10.21.255.254 | ❌ এক Wi-Fi VLAN-এর জন্য বেশি বড় — broadcast/ARP ঝুঁকি |

> **বাস্তব সুপারিশ:** এক VLAN-এ **/18-এর বেশি না যাওয়া** ভালো। ২,০০০+ concurrent device প্রত্যাশিত হলে **একটি বিশাল /16 নয় — বরং VLAN 603/604 যোগ করে আলাদা hotspot server** (৫০০০৯-এ যেমন ৬টি server) করা বেশি নিরাপদ ও Troubleshooting-বান্ধব।

### ৩.৪ ⚠️ গুরুত্বপূর্ণ: `pool=none` + বড় range — সম্পর্ক

- `pool=none` থাকলে hotspot নিজে IP দেয় না → **capacity পুরোপুরি DHCP pool-এর উপর নির্ভর**
- তাই "range বড় করা" মানে **তিনটি জিনিস একসাথে বদলানো**:
  1. interface IP mask (`10.21.0.1/19` → `/18`)
  2. DHCP network (`10.21.0.0/19` → `/18`)
  3. DHCP pool range (`hs-pool-13` → `10.21.0.2–10.21.63.254`)
- **শুধু subnet বড় করে pool না বাড়ালে কোনো লাভ নেই**; আর **শুধু pool বাড়িয়ে subnet না বড়ালে lease হবে কিন্তু route হবে না** (fatal)।

---

## ৪. করলে ঠিক কী কী বদলাতে হবে (চেকলিস্ট)

| # | আইটেম | বর্তমান | নতুন (/18 উদাহরণ) |
|---|---|---|---|
| ১ | `/ip address` on `vlan602_HS` | `10.21.0.1/19` | `10.21.0.1/18` |
| ২ | `/ip dhcp-server network` | `10.21.0.0/19` gw `10.21.0.1` | `10.21.0.0/18` gw `10.21.0.1` |
| ৩ | `/ip pool` `hs-pool-13` | `10.21.0.2-10.21.31.254` | `10.21.0.2-10.21.63.254` |
| ৪ | Hotspot server `address-pool` | `none` | `none` (অপরিবর্তিত) |
| ৫ | Hotspot profile `hotspot-address` | `10.21.0.1` | `10.21.0.1` (অপরিবর্তিত) |
| ৬ | NAT masquerade | `out=VLN-2832_AIT` | অপরিবর্তিত (subnet-specific নয়) |
| ৭ | Firewall `hs-unauth` rules | subnet-নির্ভর নয় | অপরিবর্তিত |
| ৮ | Static DNS `wifi.login` | `10.20.51.1` | অপরিবর্তিত, তবে **ডেড/ভুল** (§৬) |

> ✅ সুবিধা: এই রাউটারে **কোনো address-list, ip-binding বা subnet-ভিত্তিক firewall rule নেই** — তাই বড় করা তুলনামূলক সহজ।

### নিরাপদ ক্রম (করলে)

```
# ০) ব্যাকআপ — বাধ্যতামূলক
/system backup save name=before-hs-expand-2026-12-09
/export file=before-hs-expand-2026-12-09

# ১) pool আগে বড় করুন (একই কমান্ডে range replace)
/ip pool set [find name=hs-pool-13] ranges=10.21.0.2-10.21.63.254

# ২) DHCP network mask
/ip dhcp-server network set [find address="10.21.0.0/19"] address=10.21.0.0/18

# ৩) interface mask (এখানেই hotspot সাময়িক restart হবে)
/ip address set [find interface=vlan602_HS] address=10.21.0.1/18

# ৪) যাচাই
/ip hotspot active print count-only
/ip dhcp-server lease print count-only
# একটি টেস্ট ডিভাইসে login page + internet
```

**Rollback (এক কমান্ড):**
```
/system backup load name=before-hs-expand-2026-12-09
```
অথবা মানগুলো উল্টো করে set করা।

---

## ৫. যা ভাঙবে না (নিশ্চিত)

- `Torongo-VPN` management access (`10.10.0.6`)
- WAN/default route (`172.28.30.5`)
- RADIUS auth/accounting (`188.42.81.135`, interim 5m)
- MFS/payment gateway bypass rules (bKash/Nagad/Rocket/Upay — IP-ভিত্তিক, subnet-ভিত্তিক নয়)
- `mac-auth-mode=mac-as-username-and-password` ও mac-cookie (3d)
- Simple queues (dynamic per-user)

## ৬. যা ভাঙতে পারে / সতর্কতা

| # | ঝুঁকি | বিস্তারিত |
|---|---|---|
| ১ | **সাময়িক outage** | interface mask বদলানোর মুহূর্তে ২৭টি active session ড্রপ; mac-cookie থাকায় অধিকাংশ নিজে থেকে ফিরবে |
| ২ | **DHCP conflict বাড়া** | এখনই **৮টি `conflict`** lease — L2-তে অন্য DHCP/ভুল static IP আছে কি না খুঁজে বের করা দরকার। বড় subnet-এ এটি বাড়বে |
| ৩ | **pool vs subnet mismatch** | তিনটি জিনিস একসাথে না বদলালে client IP পেয়েও internet পাবে না |
| ৪ | **Broadcast domain** | এক VLAN-এ ৮ হাজারের বেশি device চাপ দিলে Wi-Fi/AP-এর উপর বাড়তি লোড |
| ৫ | **Login page URL** | `dns-name` খালি → login page আসে `hotspot-address` (`10.21.0.1`) দিয়ে। IP না বদলালে সমস্যা নেই |

---

## ৭. রিপোর্ট-অনলি পর্যবেক্ষণ (এই রাউটারে যা ঝুঁকি/অপ্রয়োজনীয়)

| # | আইটেম | অবস্থা | মন্তব্য |
|---|---|---|---|
| ১ | **Time zone = America/Chicago (−06:00)** | ⚠️ ভুল | log, RADIUS accounting ও voucher expiry-র সময় গুলিয়ে যাবে → `Asia/Dhaka` করা উচিত |
| ২ | **8টি DHCP `conflict` lease** | ⚠️ | একই L2-তে দ্বিতীয় DHCP সার্ভার বা duplicate static IP |
| ৩ | `ether5 10.10.50.1/24` + `dhcp1` (invalid) + `hs-pool-8` + masquerade `10.10.50.0/24` (0 pkt) | 🟢 dead config | পুরনো hotspot-এর অবশিষ্ট; মুছে ফেলা যায় |
| ৪ | `DNS static wifi.login → 10.20.51.1` | 🟢 dead | এই subnet-এ 10.20.51.0/24 নেই; profile-এ dns-name খালি, তাই অব্যবহৃত |
| ৫ | **`keepalive-timeout=2h`, `shared-users=1`, `addresses-per-mac=2`**, `mac-cookie=3d` | 🟡 নীতি-অসামঞ্জস্য | ৫০০০৯-এ এখন `keepalive=2m`, `addresses-per-mac=3`, `mac-cookie=2w`; দুই রাউটারে ভিন্ন নীতি → গ্রাহক অভিজ্ঞতা আলাদা |
| ৬ | RouterOS **7.25.1** কিন্তু `current-firmware 7.9.1` | 🟡 | RouterBOOT firmware upgrade হয়নি → `/system routerboard upgrade` বিবেচনা |
| ৭ | Radius timeout 5s | 🟢 | ঠিক আছে (৫০০০৯-এ 3s) |
| ৮ | hotspot-এর `dns-name` খালি | 🟢 | IP-ভিত্তিক login page চলছে; চাইলে `wifi.login`-এর মতো নাম সেট করা যায় (DNS static ঠিক করতে হবে) |
| ৯ | কোনো TTL guard / address-list নেই | 🟢 | ৫০০০৯-এ Tether Guard আছে; এখানে নেই (ইচ্ছাকৃত হলে ঠিক) |

---

## ৮. চূড়ান্ত সিদ্ধান্ত

| প্রশ্ন | উত্তর |
|---|---|
| **`pool=none` করলে কী হবে?** | ✅ **কিছুই না — এখনই `none`**। IP দিচ্ছে `dhcp2` (pool `hs-pool-13`)। এটি সঠিক পদ্ধতি। |
| **IP range বড় করলে ভালো হবে?** | ⚠️ **দরকার হলে হ্যাঁ, তবে এখন দরকার নেই।** ৮,১৮৯-এর মধ্যে ৫৬৩ ব্যবহৃত (৬.৯%), খালি ৭,৬২৬। |
| **কত বড় করা উচিত?** | সর্বোচ্চ **/18** (16,382)। এর বেশি (/16) এক VLAN-এ সুপারিশ করি না — VLAN বাড়ানো ভালো। |
| **বড় করলে গ্রাহক সমস্যা?** | সাময়িক (কয়েক সেকেন্ড–১ মিনিট) session ড্রপ; mac-cookie-তে অধিকাংশ auto re-login। |
| **RADIUS/billing প্রভাব?** | ❌ নেই — IP-ভিত্তিক, subnet-ভিত্তিক নয়। |
| **Torongo-VPN access প্রভাব?** | ❌ নেই। |
| **আগে কী করা উচিত?** | (১) সময় অঞ্চল ঠিক করা, (২) ৮টি DHCP conflict তদন্ত, (৩) dead `10.10.50.0/24` কনফিগ পরিষ্কার, (৪) চাইলে `keepalive/addresses-per-mac` ৫০০০৯-এর সাথে মিলিয়ে নেওয়া। |

> **এক লাইনে:** `pool=none` ইতিমধ্যেই আছে — কিছু বদলাবে না। IP range বড় করা **সম্ভব ও নিরাপদ (/18 পর্যন্ত)**, তবে এখন **প্রয়োজন নেই** (৬.৯% ব্যবহৃত); করলে interface IP + DHCP network + pool — **তিনটি একসাথে** বদলাতে হবে এবং সাময়িক session ড্রপ হবে। আসল ঝুঁকি range নয় — **ভুল time zone, ৮টি DHCP conflict, ও two-router policy অসামঞ্জস্য**।

---

## ৯. রেফারেন্স

- স্ক্রিপ্ট: `C:\Users\HJ\AppData\Local\opencode-runtime\ttlguard\audit-50005-hotspot.js`, `detail-50005-hs.js`
- Raw output: `out-50005-hotspot.txt`
- তুলনা: `deployments/vpn.torongo.app-50009/policy-change-2026-12-08.md`, `policy-audit-and-actions.md`
- **কোনো পরিবর্তন করা হয়নি — সম্পূর্ণ read-only।**

