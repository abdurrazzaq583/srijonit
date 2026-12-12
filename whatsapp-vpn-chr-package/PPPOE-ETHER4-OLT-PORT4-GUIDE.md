# PPPoE আলাদা পোর্টে: OLT port-4 → MikroTik ether4 (VLAN 700)

তারিখ: ২০২৬-১২-১২ · রাউটার: RB1100AHx2, RouterOS 6.49.24 (`vpn.torongo.app:50014`)
সিদ্ধান্ত: **hotspot আপলিংক (OLT port-3 → ether3, VLAN 99+600) একেবারে অপরিবর্তিত।**
PPPoE যাবে **OLT port-4 → ether4** দিয়ে, আলাদা VLAN 700-এ। এটি আগের প্ল্যানের চেয়ে **বেশি নিরাপদ**, কারণ port-3-এ হাতই দিতে হবে না।

```
OLT port-3 ──── ether3 ── VLAN 99 (192.168.99.1/24)  ← OLT mgmt      (আছে, ছোঁব না)
                        └─ VLAN 600 (10.5.61.1/22)   ← hotspot1       (আছে, ছোঁব না)

OLT port-4 ──── ether4 ── VLAN 700 (10.6.0.1/22)     ← PPPoE server    (নতুন)
                          pool 10.6.0.10 – 10.6.3.254
```

---

## ০. আগে ৩টা জিনিস নিশ্চিত করুন (নাহলে কাজ হবে না)

| # | চেক | কেন |
|---|---|---|
| ১ | OLT-এর "4 নম্বর পোর্ট" আসলে **GE/uplink পোর্ট** (ফাইবার PON পোর্ট নয়) | PON পোর্টে ইন্টারনেট কেবল লাগে না, SC ফাইবার লাগে |
| ২ | ওই পোর্টটা এখন **অন্য কিছুতে ব্যবহার হচ্ছে না** (ক্যাসকেড/ম্যানেজমেন্ট) | ব্যবহৃত হলে বাদ দিতে হবে |
| ৩ | OLT-এ port-3 আর port-4 **LAG/bond-এ যুক্ত নয়** | LAG হলে আলাদা VLAN চলবে না |

> ✅ether4 এখন সম্পূর্ণ খালি: down, IP নেই, VLAN নেই, bridge নেই → কোনো কনফ্লিক্ট নেই।

---

## ১. কেবল
- OLT-এর **GE port-4** → MikroTik-এর **ether4** (সোজা ইথারনেট কেবল)
- কেবল লাগানোর পর Winbox → Interfaces-এ `ether4` **R (running)** ও `1Gbps` হওয়া চেক করুন

---

## ২. OLT-এ যা করবেন (port-3 ছুঁবেন না ❌)

1. `VLAN Config → Add` → **VLAN ID 700**, Name `PPPOE`
2. **Port VLAN membership → port-4**:
   - VLAN `700` = **Tagged**
   - ⚠️ port-4-এ **99 বা 600 যোগ করবেন না** (করলে hotspot VLAN লিক/লুপের ঝুঁকি)
   - PVID = 1 (বা খালি) — 700 কে untagged/PVID করবেন না
3. **PPPoE-র ONU-গুলো** (PON পোর্টে):
   - ONU মোড = **Bridge / Transparent** (Router/NAT হলে PPPoE যাবে না ❌)
   - UNI পোর্ট Service VLAN = `700`, Translation = **700 → untagged**
4. Apply → ONU অনলাইন + port-4-এ TX কাউন্টার বাড়ছে কি না দেখুন
5. (যদি OLT-এ STP চালু থাকে) port-4-এ STP **off/edge** রাখুন — দুই পোর্ট একই রাউটারে যাচ্ছে, ভুল করে block হতে পারে

> 🔵 **সুবিধা:** port-3-এর VLAN 99/600-এর ট্যাগে হাত না দেওয়ায় hotspot হারানোর ঝুঁকি **শূন্য**।

---

## ৩. MikroTik — Winbox-এ ৮ ধাপ (সবই additive)

### ধাপ ১ — VLAN
`Interfaces → VLAN → ➕`
| ফিল্ড | মান |
|---|---|
| Name | `pppoe_vlan700` |
| VLAN ID | `700` |
| Interface | **`ether4`** |
| ARP | `enabled` |

### ধাপ ২ — IP
`IP → Addresses → ➕` → Address **`10.6.0.1/22`**, Interface `pppoe_vlan700`, Comment `PPPoE users`

### ধাপ ৩ — Pool
`IP → Pool → ➕` → Name `pppoe-pool`, Ranges **`10.6.0.10-10.6.3.254`**

### ধাপ ৪ — Profile (প্রতি প্যাকেজে আলাদা)
`PPP → Profiles → ➕`
| ফিল্ড | মান |
|---|---|
| Name | `pkg-10m` (`pkg-20m`, `pkg-30m`…) |
| Local Address | `10.6.0.1` |
| Remote Address | `pppoe-pool` |
| DNS Server | `1.1.1.1,8.8.8.8` |
| Change TCP MSS | `yes` ✅ |
| Only One | `yes` ✅ |
| Rate Limit | `10M/10M` |

> rate-limit = **upload/download**। ১০ ডাউন + ৫ আপ প্যাকেজ → `5M/10M`।

### ধাপ ৫ — PPPoE Server
`PPP → PPPoE Servers → ➕`
| ফিল্ড | মান |
|---|---|
| Interface | `pppoe_vlan700` |
| Service Name | `Torongo-PPPoE` |
| Default Profile | `pkg-10m` |
| Authentication | `pap,chap,mschap1,mschap2` |
| Max MTU / MRU | `1480` |
| Keepalive | `10` |
| One Session Per Host | `yes` ✅ |

### ধাপ ৬ — ইউজার
`PPP → Secrets → ➕` → Name `user1`, Password `pass1`, Service `pppoe`, Profile `pkg-10m`

### ধাপ ৭ — NAT (না করলে লগইন হবে, নেট চলবে না)
`IP → Firewall → NAT → ➕` → Chain `srcnat`, Src `10.6.0.0/22`, Out `pppoe-out1`, Action `masquerade`, Comment `PPPoE ether4`

### ধাপ ৮ — PPP AAA
`PPP → AAA` → **use-radius = no**, **accounting = no**
(এখন `yes` আছে — লোকাল ইউজারে প্রতিবার ৫ সেকেন্ড RADIUS দেরি হবে। Hotspot-এর RADIUS আলাদা, ঠিক থাকবে।)

---

## ৪. টেস্ট (এই ক্রমে)

| # | কোথায় | প্রত্যাশা |
|---|---|---|
| ১ | Winbox → Interfaces | `ether4` R, `pppoe_vlan700` R |
| ২ | OLT → port-4 counters | RX/TX বাড়ছে |
| ৩ | টেস্ট ONU-র পেছনে PC/রাউটার | PPPoE ডায়াল `user1/pass1` → IP `10.6.0.x` |
| ৪ | ক্লায়েন্ট | `ping 8.8.8.8` OK |
| ৫ | Winbox → PPP → Active | session দেখা যাচ্ছে |
| ৬ | hotspot1 | আগের মতোই active (অপরিবর্তিত) |
| ৭ | `https://vpn.torongo.app:30014` | 302 (OLT ঠিক) |

---

## ৫. এই ডিজাইনের সুবিধা / সীমা

| দিক | ফল |
|---|---|
| Hotspot ঝুঁকি | **শূন্য** — port-3/VLAN 99/600 স্পর্শই হচ্ছে না |
| ব্যান্ডউইথ | PPPoE-র জন্য **আলাদা ১ Gbps** (ether4), hotspot-এর ১ Gbps (ether3) আলাদা |
| L2 আইসোলেশন | PPPoE ও hotspot গ্রাহক একে অন্যকে দেখতে পাবে না ✅ |
| IP conflict | নেই — `10.6.0.0/22` বনাম `10.5.60.0/22` |
| শেয়ার্ড থাকছে | রাউটারের **WAN (pppoe-out1)** ও **CPU/queue** — দুটোই এক |
| OLT ব্যাকপ্লেন | PON পোর্ট ও OLT-এর মোট ক্যাপাসিটি এখনো শেয়ার্ড |

⚠️ **একটা সতর্কতা:** ether3 আর ether4 দুটোই একই OLT-তে যাচ্ছে। MikroTik-এ **bridge বানাবেন না** (এখন bridge নেই — এভাবেই রাখুন), নাহলে লুপ হবে।

---

## ৬. ভুল হলে ফিরিয়ে নেওয়া (rollback)

```
/ip firewall filter remove [find comment="PPPoE: block router admin"]
/ip firewall nat remove [find comment="PPPoE users (ether4)"]
/ppp secret remove [find name="user1"]
/interface pppoe-server server remove [find service-name="Torongo-PPPoE"]
/ppp profile remove [find name~"pkg-"]
/ip pool remove [find name="pppoe-pool"]
/ip address remove [find address="10.6.0.1/22"]
/interface vlan remove [find name="pppoe_vlan700"]
/ppp aaa set use-radius=yes accounting=yes
```

> নোট: RouterOS 6.49-এ PPPoE সার্ভারের আসল পাথ `/interface pppoe-server server` (একক `/interface pppoe-server` হলো ক্লায়েন্ট-ধরনের ইন্টারফেস)। `comment` প্রপার্টি এই মেনুতে নেই — যোগ করলে `unknown parameter` এরর দেয়।
VLAN 99 / 600 / hotspot1 — এতে কিছুই লাগবে না, কারণ ওগুলো স্পর্শই করা হয়নি।

---

## ৭. করার ক্রম (এক নজরে)

```
১. OLT port-4 = GE কিনা মিলিয়ে নিন          → না হলে থামুন
২. OLT-এ VLAN 700 বানান, port-4 = Tagged    → 99/600 এ হাত নয়
৩. কেবল: OLT port-4 → ether4
৪. MikroTik: VLAN 700 → IP → Pool → Profile → PPPoE Server → Secret → NAT → AAA
৫. টেস্ট ONU + টেস্ট ইউজার
৬. hotspot1 ও OLT:30014 আগের মতোই আছে কি না দেখুন
```

---

## ৮. ✅ MikroTik-এ প্রয়োগ করা হয়েছে (২০২৬-১২-১২, ~১৭:১৫ রাউটার সময়)

`ether4`-এ কেবল আগেই লাগানো ছিল (`ether4` running, `pppoe_vlan700` running)। সব ধাপ API দিয়ে বসানো হয়েছে — **কেবল additive**, hotspot/VLAN 600/VLAN 99/WAN/SSTP স্পর্শ করা হয়নি।

### ৮.১ যা তৈরি হলো

| # | আইটেম | মান | স্টেটাস |
|---|---|---|---|
| ১ | VLAN `pppoe_vlan700` | id 700 @ **ether4** | ✅ running |
| ২ | IP | **10.6.0.1/22** @ pppoe_vlan700 | ✅ |
| ৩ | Pool `pppoe-pool` | **10.6.0.10-10.6.3.254** | ✅ |
| ৪ | Profile `pkg-10m` | rate 10M/10M, remote pppoe-pool, dns 1.1.1.1,8.8.8.8, change-tcp-mss=yes, only-one=yes | ✅ |
| ৫ | Profile `pkg-20m` | 20M/20M (একই সেটিং) | ✅ |
| ৬ | Profile `pkg-30m` | 30M/30M (একই সেটিং) | ✅ |
| ৭ | PPPoE Server `Torongo-PPPoE` | @ pppoe_vlan700, default-profile pkg-10m, auth pap,chap,mschap1,mschap2, MTU/MRU 1480, keepalive 10, one-session-per-host=yes | ✅ enabled |
| ৮ | NAT | srcnat 10.6.0.0/22 → pppoe-out1 → masquerade | ✅ |
| ৯ | PPP AAA | **use-radius=no, accounting=no** | ✅ |
| ১০ | Input protect | drop tcp 22,23,80,443,2355,8291,8728,8729,56321,56325 from 10.6.0.0/22 | ✅ |

### ৮.২ প্রয়োগের পর লাইভ যাচাই

| পরীক্ষা | ফল |
|---|---|
| `ether1` (WAN) | ✅ RUNNING |
| `ether3` (OLT hotspot uplink) | ✅ RUNNING |
| `ether4` (OLT GE4 → PPPoE) | ✅ RUNNING |
| `pppoe_vlan700` | ✅ RUNNING |
| `hs_vlan600` | ✅ RUNNING |
| `vlan99-olt` | ✅ RUNNING |
| `pppoe-out1` | ✅ RUNNING |
| `Torongo-Remote-VPN` (SSTP) | ✅ RUNNING |
| default route | ✅ via pppoe-out1, active |
| `hotspot1` | ✅ @ hs_vlan600, proxy running |
| hotspot active users | ✅ ৩ (স্বাভাবিক) |
| DHCP leases | ✅ ২৫ |
| ping `8.8.8.8` | ✅ 3/3, 0% loss, 29–32 ms |
| ping OLT `192.168.99.2` | ✅ 2/2, 0% loss, 0 ms |
| error/warning লগ | ✅ ০টি |
| CPU / RAM | 10% / 1486 MB free |

### ৮.৩ এখন বাকি শুধু আপনার দিকের কাজ (OLT + ইউজার)

1. **OLT:** GE4-তে VLAN 700 = Tag, GE6-এ VLAN 700 = Forbidden (99/600 অপরিবর্তিত) — `OLT-GE4-PPPOE-VLAN700-STEPS.md` দেখুন
2. **ONU:** Bridge মোড, Service VLAN 700, translation 700 → untagged
3. **MikroTik-এ ইউজার যোগ করুন** (`PPP → Secrets`): name / password / service `pppoe` / profile `pkg-10m|pkg-20m|pkg-30m`

> ✅ টেস্টের জন্য একটা **disabled** সিক্রেট বানিয়ে রাখা হয়েছে: `test1 / test@123` (profile `pkg-10m`)।
> টেস্টের সময় `PPP → Secrets → test1 → Disable` টিক তুলে দিন, টেস্ট শেষে আবার disable বা ডিলিট করুন।

### ৮.৪ Caps-Man/সতর্কতা

- `PPP → AAA → use-radius=no` শুধু **PPP**-এর জন্য; hotspot-এর RADIUS `/ip hotspot profile`-এ আছে — **অপরিবর্তিত**।
- ether3 + ether4 একই OLT-তে যাচ্ছে — MikroTik-এ **bridge বানাবেন না** (এখন নেই)।
- PPPoE ক্লায়েন্ট এখন রাউটারের admin পোর্টে ঢুকতে পারবে না (রুল ১০), কিন্তু `/tool` বা Winbox অন্য IP থেকে স্বাভাবিক।
- ব্যাকআপ: `C:\Users\HJ\AppData\Local\opencode-runtime\torongo-audit\pppoe-applied.json`
