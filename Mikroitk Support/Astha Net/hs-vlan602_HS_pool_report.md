# Astha Net — `hs-vlan602_HS` IP Pool / Next Pool রিপোর্ট

**তারিখ/সময়:** 2026-11-29 ~15:47 (স্থানীয়, UTC+6)
**সংযোগ:** `vpn.torongo.app:50005` — RouterOS API (plain), লগইন সফল।
**ডিভাইস:** identity `Mikroitk-0382368c-...`, RouterOS `7.25.1`,_board_ `CCR1009-7G-1C-1S+`, apptime ~1d1h।

> ⚠️ **এই রিপোর্ট শুধু তথ্যের জন্য। কোনো IP pool, next pool, IP address বা রুল ডিলিট/পরিবর্তন করা হয়নি।** ডিলিট করার আগে আপনার অনুমোদন নেব।

---

## ১. Hotspot server: `hs-vlan602_HS`

| ফিল্ড | মান |
|---|---|
| নাম | `hs-vlan602_HS` (id `*2`) |
| Interface | `vlan602_HS` (running) |
| **Address pool** | **`hs-pool-13`** |
| Profile | `hs-vlan602_HS` |
| Idle / Keepalive / Login timeout | `1h` / `none` / `none` |
| Addresses per MAC | `2` |
| Proxy | running |
| HTTPS | false |
| Disabled | false |

**অর্থ:** এই সার্ভারের IP বরাদ্দ সম্পূর্ণরূপে `hs-pool-13`-এর ওপর নির্ভরশীল।

---

## ২. IP Pool তালিকা (মোট ২টি)

| Pool | Range(s) | Total | Used | Available | **Next Pool** | কে ব্যবহার করছে |
|---|---|---:|---:|---:|---|---|
| **`hs-pool-13`** (main) | `10.21.0.2-10.21.3.254`<br>`10.20.51.2-10.20.51.254`<br>`10.20.52.2-10.20.52.254` | 1527 | **159** | 1368 | **কিছু নেই** | Hotspot `hs-vlan602_HS` + DHCP server `dhcp2` |
| `hs-pool-8` | `10.10.50.2-10.10.50.254` | 253 | **0** | 253 | **কিছু নেই** | শুধু DHCP server `dhcp1` (ether5) — সার্ভারটি `invalid` (`Interface not running`) |

### Next Pool
- **কোনো pool-এই `next-pool` সেট করা নেই।** API তে `next-pool` attributes পাওয়া যায়নি (search count = 0)।
- অর্থাৎ main pool শেষ হলে fallback-এর জন্য কোনো দ্বিতীয় pool নেই — এখনো কোনো fallback কনফিগার করা হয়নি।

---

## ৩. `hs-vlan602_HS` সার্ভারের জন্য ব্যবহৃত IP

### Router-এর নিজস্ব IP (gateway)
| IP | Interface | মন্তব্য |
|---|---|---|
| `10.20.51.1/24` | vlan602_HS | hotspot network gateway |
| `10.20.52.1/24` | vlan602_HS | "hs-pool-13 2nd subnet (fix 2026-11-21)" |
| `10.21.0.1/22` | vlan602_HS | "602 extra /22 (expand 2026-11-22)" — **বর্তমানে বেশিরভাগ ক্লায়েন্ট এখানেই** |

### Pool range ও বর্তমান ব্যবহার
| Subnet | Pool range | RouterOS used | Active hotspot clients |
|---|---|---:|---:|
| `10.21.0.0/22` | `10.21.0.2 – 10.21.3.254` (1021 IP) | **157** | **32** |
| `10.20.51.0/24` | `10.20.51.2 – 10.20.51.254` (253 IP) | **2** | **1** |
| `10.20.52.0/24` | `10.20.52.2 – 10.20.52.254` (253 IP) | **0** | **0** |
| **মোট** | | **159** | **33** |

- `10.10.50.1/24` (ether5) ও তার pool `hs-pool-8` **এই hotspot সার্ভারের সাথে যুক্ত নয়** (ether5 down, DHCP `dhcp1` invalid)।
- Upstream: `172.28.30.6/30` on `VLN-2832_AIT`, default gateway `172.28.30.5`; VPN `10.10.0.6/32` via `Torongo-VPN` (SSTP)।
- Internet NAT: `srcnat → masquerade out-interface=VLN-2832_AIT` (সব subnet-এর জন্য)। এছাড়া `10.10.50/24`, `10.20.51/24`, `10.20.52/24`-এর জন্য আলাদা masquerade রুল আছে; `10.21.0.0/22` general rule-এর মাধ্যমে NAT হয়।
- Hotspot active sessions-এ `radius=true` — অর্থাৎ লগইন/বিলিং RADIUS-চালিত।

---

## ৪. কোন pool/IP ডিলিট করলে কী সমস্যা হবে

### A. `hs-pool-13` — **এটি main pool; ডিলিট করবেন না**
এটি ডিলিট করলে:

1. Hotspot server `hs-vlan602_HS`-এর `address-pool` খালি হয়ে যাবে → **নতুন ইউজার log in করতে পারবে না / IP পাবে না**; RADIUS অথেন্টিকেশন সফল হলেও ক্লায়েন্টকে IP দেওয়া যাবে না।
2. DHCP server `dhcp2` (vlan602_HS) pool হারাবে → **নতুন DHCP lease পাওয়া যাবে না**; বর্তমান 159টি lease-এর মধ্যে যেগুলোর lease renew হয়, সেগুলো বাতিল/অকার্যকর হতে পারে।
3. বর্তমান **33টি active ক্লায়েন্ট** পরের DHCP renewal/ hotspot re-auth-এ IP হারাতে পারে → ইন্টারনেট কেটে যাবে; RADIUS billing-এ session mismatch দেখা দিতে পারে।
4. `10.21.0.0/22`, `10.20.51.0/24`, `10.20.52.0/24` — এই তিন subnet-এর IP বরাদ্দ বন্ধ হয়ে যাবে; router-এ IP address/DHCP network/NAT রুল থাকলেও কেউ সেই IP ব্যবহার করতে পারবে না।
5. Pool-এ এখনো 159টি used address আছে — RouterOS সাধারণত সতর্ক করে ("pool has used addresses"); জোর করে ডিলিট করলে used lease-গুলো unpinned হয়ে যাবে।

### B. `hs-pool-8` — main নয়, তবে **referenced**
- Hotspot সার্ভার এটি ব্যবহার করে **না**; `used=0`।
- কিন্তু `dhcp1` (ether5)-এ `address-pool=hs-pool-8` রয়েছে। ইন্টারফেস down থাকায় সার্ভারটি এখন `invalid` — তাই **বর্তমানে live কোনো প্রভাব নেই**।
- ডিলিট করলে: `dhcp1`-এ pool-reference মুছে যাবে; ether5 আবার up হলে সেখানকার DHCP ক্লায়েন্টরা IP পাবে না (যদি dhcp1 আবার enable/invalid না হয়)। `10.10.50.0/24`-এর masquerade রুল থেকে যাবে (নিরীহ)।
- **নিরাপদ ধাপ:** প্রথমে `dhcp1` disable বা এর `address-pool=none` করুন → তারপর `hs-pool-8` ডিলিট করুন। এতে কোনো active session নষ্ট হবে না।

### C. Next Pool
- বর্তমানে next-pool নেই, তাই **ডিলিট করার মতো next pool নেই**।
- ভবিষ্যতে যদি next-pool যোগ করেন ও পরে মুছেন: main pool ফull হলে fallback না থাকায় নতুন ইউজার "no address available" পাবে — তখন pool capacity বাড়িয়ে/nat exception ঠিক করতে হবে।

### D. IP address / Gateway / DHCP network / NAT (এগুলো pool নয় — ডিলিট করবেন না)
| ডিলিট করলে | সমস্যা |
|---|---|
| `10.20.51.1/24`, `10.20.52.1/24`, `10.21.0.1/22` | সংশ্লিষ্ট subnet-এর gateway চলে যাবে; pool থাকলেও ক্লায়েন্টদের default gateway বাতিল → ইন্টারনেট বন্ধ; connected route মুছে যাবে; DHCP network-এ gateway mismatch হবে |
| `/ip/dhcp-server/network` এন্ট্রি (`10.20.51.0/24`, `10.20.52.0/24`, `10.21.0.0/22`) | DHCP lease-এ gateway/dns দেওয়া বন্ধ হবে; ক্লায়েন্ট IP পেলেও route পাবে না |
| `dhcp2` | vlan602_HS-এ DHCP/binding বন্ধ → hotspot clients IP পাবে না |
| `out-interface=VLN-2832_AIT` masquerade | সব hotspot ক্লায়েন্টের internet NAT বন্ধ → কেউ বাইরে যেতে পারবে না |
| HS-TTL mangle rules (`in-interface=vlan602_HS`) | TTL/lease-সম্পর্কিত filtering পরিবর্তন হয়ে DHCP বা ক্লায়েন্ট ট্রাফিক ব্যাহত হতে পারে |
| Hotspot server `hs-vlan602_HS` | পুরো hotspot সার্ভার বন্ধ → সব 33 active session বিচ্ছিন্ন |

---

## ৫. সুপারিশ (safe plan)

1. **প্রথমে export backup** নিন: `/export file=before-pool-cleanup` (RouterOS CLI) বা `system backup save`।
2. `hs-pool-13` **রাখুন** — এটি একমাত্র active pool; 1368 IP available আছে।
3. শুধু `hs-pool-8` অপসারণযোগ্য: আগে `dhcp1`-এর pool reference সরান/disable করুন, তারপর pool ডিলিট করুন। এতে কোনো live user প্রভাবিত হবে না।
4. `next-pool` এখন আছে না — যদি চান তবে main pool-এর পরে একটি backup pool সেট করা যায় (e.g. `10.20.52.x` আলাদা pool করে next-pool হিসেবে), কিন্তু সেটা নতুন কনফিগারেশন, ডিলিট নয়।
5. যেকোনো পরিবর্তনের পর দেখুন: `/ip/pool/used/print`, `/ip/hotspot/active/print`, `/ip/dhcp-server/lease/print`।

---

## ৬. পরবর্তী ধাপ

আপনি যদি বলেন **"hs-pool-8 ডিলিট করে দাও"**, আমি আগে `dhcp1`-এর reference সরিয়ে/nothing করে নিরাপদে ডিলিট করব এবং পরে verification রিপোর্ট দেব।
`hs-pool-13` বা কোনো gateway/NAT রুল ডিলিটের অনুরোধ এলে আমি আগে আপনাকে এই ঝুঁকিগুলো আবার মনে করিয়ে দেব — অনুমোদন ছাড়া ডিলিট করব না।

---

## ৭. ওই দুই range আলাদা করে বাদ দেওয়া যায় কি? (fresh live check)

| Range | Pool used | Active hotspot client | সিদ্ধান্ত |
|---|---:|---|---|
| `10.20.52.2-10.20.52.254` | **0** | **0** | **হ্যাঁ, এখনই বাদ দেওয়া নিরাপদ** |
| `10.20.51.2-10.20.51.254` | **1** (`10.20.51.184`, owner DHCP) | **1** (MAC `A4:C9:39:81:22:D1`, uptime ~49s, radius) | টেকনিক্যালি যায়, তবে ওই ক্লায়েন্টের session শেষ (logout) হওয়া পর্যন্ত বর্তমান IP থাকবে; পরের বার সে `10.21.x` পাবে |

অন্য চেক:
- `/ip/dhcp-server/lease/print` → **0টি static lease**; `/ip/hotspot/ip-binding/print` → **খালি**। অর্থাৎ কোনো হার্ডকোডেড IP ওই ranges-এ বাঁধা নেই।
- Router-এর নিজস্ব IP `10.20.51.1` / `10.20.52.1`, DHCP network entries এবং `masquerade` রুল **pool range-এর অংশ নয়** — এগুলো ডিলিট করবেন না; শুধু pool-এর range সম্পাদনা করলেই হবে।
- নিরাপদ কমান্ড (pool টি রেখে range সংকুচিত করা):  
  `/ip/pool/set [find name="hs-pool-13"] ranges=10.21.0.2-10.21.3.254`  
  ফলে total `1527 → 1021`, বর্তমান use `130` (সবগুলোই `10.21.0.0/22`-তে) — প্রচুর জায়গা অবশিষ্ট। আগে `/export file=before-range-cleanup` ব্যাকআপ নিন।
- মনে রাখবেন: **next-pool নেই**, তাই main pool শেষ হলে fallback নেই — তবে `/22`-তে এখন 892+ IP available।

---

## ৮. আপডেট — 2026-11-30 (single /19 + `address-pool=none` + roaming fix)

> উপরের পুরোনো সেকশনগুলো (১০.২০.৫১/৫২) ঐতিহাসিক; বর্তমান কনফিগ নিচের মতো।

### চূড়ান্ত কনফিগ
| আইটেম | মান |
|---|---|
| Hotspot server `hs-vlan602_HS` | `address-pool=none` (hotspot নিজে IP দেয় না), proxy running, invalid=false |
| DHCP `dhcp2` | pool `hs-pool-13`, **lease-time `1h`** (আগে `10m`) |
| Pool `hs-pool-13` | `10.21.0.2-10.21.31.254` (total `8189`) |
| Router IP / DHCP network | `10.21.0.1/19` / `10.21.0.0/19`, gateway `10.21.0.1` |
| User profile `default` | `add-mac-cookie=true`, `mac-cookie-timeout=3d`, **`shared-users=2`** (আগে `1`) |
| Server profile `hs-vlan602_HS` | **`hotspot-address=10.21.0.1`** (আগে ডেড `10.20.51.1`) |
| Login | `mac,cookie,http-chap,http-pap` |

### Roaming সমস্যার কারণ ও সমাধান
AP-to-AP roaming-এ বার বার লগইন চাওয়ার কারণ ছিল:
1. **`hotspot-address=10.20.51.1`** — পুরোনো ডিলিট হওয়া IP। captive-portal/DNS redirect ডেড IP-তে যাচ্ছিল (`found-by=...->10.20.51.1`)। → `10.21.0.1` সেট করা হয়েছে।
2. **DHCP lease `10m`** — খুব ছোট, roaming-এ IP churn। → `1h` করা হয়েছে।
3. **`shared-users=1`** — নতুন AP-তে নতুন সেশন পুরোনো সেশনের কারণে ব্লক হতো। → `2` করা হয়েছে।

`address-pool=none` অপরিবর্তিত রাখা হয়েছে। Apply-এর পর: active session ~82, hotspot valid/proxy running, কোনো mass disconnect হয়নি।

### যাচাই — নতুন IP-তেও অটো লগইন হবে কি?
- **RADIUS সক্রিয়:** `188.42.81.135` (service=hotspot), `/radius/incoming` CoA চলছে। সব active session-এ `radius=true`।
- **MAC login কাজ করছে:** ৯১টি active session-এর মধ্যে `mac=69`, `http-pap=9`, `http-chap=13` — অর্থাৎ বেশিরভাগ ক্লায়েন্ট MAC দিয়েই অটো-অথেনটিকেট হচ্ছে।
- **DHCP sticky:** ১১০টি dynamic lease, সবই `dhcp2`, প্রতি MAC-এ ঠিক ১টি lease, expiry ~১ ঘণ্টা। তাই ফিরে এলে সাধারণত **একই IP** ফেরত পায়; IP বদলালেও RADIUS-এ MAC-ভিত্তিক auto-login হবে — ম্যানুয়াল লগইন লাগবে না (যদি অ্যাকাউন্ট/MAC Torongo-তে বৈধ থাকে)।
- **MAC cookie:** ৩ দিন (`mac-cookie-timeout=3d`), ব্রাউজার ট্রাফিকেও ব্যাকআপ হিসেবে কাজ করে।

### বাকি (ঐচ্ছিক, ভবিষ্যতে)
- কয়েকটি AP/সেগমেন্টে `192.168.1.x` ক্লায়েন্ট দেখা যায় (যেমন MAC `30:07:5C:D7:ED:89`) — সেগুলো আলাদা NAT-করা AP; flat VLAN 602-তে না থাকলে ওই AP-তে গেলে লগইন লাগবেই। AP-গুলো bridge mode + একই VLAN 602-তে আছে কিনা যাচাই করা ভালো।
- পুরোনো `10.20.51.1` DNS ক্যাশ করা ক্লায়েন্ট ১টি লিজ রিনিউয়ের পর ঠিক হয়ে যাবে।

### Appendix — যে তথ্যগুলো চেক করা হয়েছে
`/system/identity/print`, `/system/resource/print`, `/ip/hotspot/print`, `/ip/hotspot/user/profile/print`, `/ip/hotspot/ip-binding/print`, `/ip/hotspot/active/print`, `/ip/pool/print`, `/ip/pool/used/print`, `/ip/address/print`, `/ip/dhcp-server/print`, `/ip/dhcp-server/network/print`, `/ip/firewall/nat/print`, `/ip/firewall/filter/print`, `/ip/firewall/mangle/print`, `/ip/firewall/address-list/print`, `/interface/print`, `/ip/route/print` — সবই read-only।

Raw snapshot (MEGA-র বাইরে, কোনো পাসওয়ার্ড নেই): `C:\Users\HJ\AppData\Local\opencode-runtime\mikroitk-support\raw.json`
