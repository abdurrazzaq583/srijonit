# MikroTik 50018 — 2.4 GHz user-net ঠিক, 5 GHz user-net নেই: diagnosis report

- **Router:** `vpn.torongo.app:50018` (RB450Gx4, RouterOS `7.23.7` long-term, Asia/Dhaka)
- **Identity:** `Mikroitk-8c681125-38e2-4034-8bd2-d8dd1b8bc58a`
- **Checked:** 2026-12-18 16:19–16:22 Dhaka, live RouterOS API — **read-only; কোনো config পরিবর্তন করা হয়নি, কোনো reboot হয়নি**
- **Scope note:** "এই MikroTik" ধরে 50018 (alaminwifi) চেক করা হয়েছে। অন্য router (যেমন 50004) বুঝিয়ে থাকলে port নম্বর জানাতে হবে।

---

## ১) সরাসরি উত্তর

**MikroTik হার্ডওয়্যার বা RouterOS-এ কোনো technical ত্রুটি দেখা যায়নि। কিন্তু router-এর একটি firewall policy আছে যা নির্দিষ্ট কিছু client-এর ট্রাফিক কেটে দিচ্ছে — এটাই "5g user net পাচ্ছে না"-র প্রধান suspect।**

এই router-এ 2026-12-17 14:48–14:57-এ `HS-TTL Tether Guard` deploy করা হয়েছিল (backup: `before-ttlguard-50018-2026-12-17`)。 সেটি **এখনো active** আছে এবং ব্যাপক পরিমাণে প্যাকেট drop করছে।

### নিশ্চিত তথ্য (live counter)

| Sample | Filter `*3B` drop packets | Drop bytes |
|---|---|---|
| 16:19:28 | 3,125,661 | 2,505,318,728 |
| 16:21:53 | 3,126,819 | 2,505,833,736 |

→ **~2.5 মিনিটে ~1,158 প্যাকেট drop হয়েছে** — অর্থাৎ drop এখনো জীবন্ত আছে।

| Rule | Config | Counter (16:21:53) |
|---|---|---|
| mangle `*4` | prerouting `accept`, `ttl=equal:64`, `in-interface-list=HS-TTL-HOTSPOT` | 294,047,052 pk |
| mangle `*5` | accept `ttl=equal:128` | 1,494,750 pk |
| mangle `*6` | accept `ttl=equal:1` | 63,937 pk |
| mangle `*7` | accept `ttl=equal:255` | 188,563 pk |
| mangle `*8` | `mark-connection new-connection-mark=hs-tether`, `passthrough=no` | 1,561,199 pk |
| filter `*3B` | forward `drop` `connection-mark=hs-tether` | 3,126,819 pk / 2.5 GB |

`HS-TTL-HOTSPOT` interface-list-এ আছে শুধু দুটি HotSpot interface: `VLAN-1012-Hotspot` (hotspot1) ও `ether4-hot-Router` (hotspot2)। PPPoE/WAN/sSTP কিছুই এর মধ্যে নেই — তাই WAN-এ কোনো effect নেই।

**Live connection table-এ `connection-mark=hs-tether` পড়া গেছে 20+ client-এ**, যেমন `192.168.82.96`, `192.168.80.83`, `172.16.0.153`, `172.16.0.167`, `192.168.81.58`, `192.168.82.129` ইত্যাদি (সবই port 443/TCP, অর্থাৎ সাধারণ browsing traffic)।

---

## ২) কেন 2.4 GHz চলে, 5 GHz চলে না — সম্ভাব্য ব্যাখ্যা (অনুমান, নিশ্চিত নয়)

Router WiFi band দেখতে পায় না; router কেবল TTL দেখে। তাই নিচের mecanism-টি সবচেয়ে যুক্তিসঙ্গত:

1. **2.4 GHz AP bridge mode-এ আছে** → client-এর packet router-এ `TTL 64` নিয়ে পৌঁছায় → mangle `*4` accept করে → net চলে।
2. **5 GHz AP router/NAT (WISP/CPE) mode-এ আছে** → AP নিজের NAT-এ TTL 1 কমিয়ে দেয় → router-এ `TTL 63` পৌঁছায় → `*4`–`*7` কোনোটিই match করে না → `*8` connection-এ `hs-tether` mark করে → `*3B` forward-এ drop করে → client-এর HotSpot login/DHCP ঠিক থাকলেও **browsing/chat যায় না**।

এই ধরনের আচরণের সাথে আপনার রিপোর্ট ("2.4g ভালো net, 5g net পাচ্ছে না") ঠিক মিলে যায়। তবে **এটি এখনো অনুমান** — কোন AP/SSID কোন mode-এ আছে তা router API থেকে নিশ্চিত করা যায় না।

**বিকল্প/সহায়ক কারণ (ও দেখা গেছে):**
- HotSpot log-এ অনেক client-এর login fail হচ্ছে: `User "..." was not found or is unauthorized` এবং `Account subscription has expired` — এটা RADIUS/billing-এর ইস্যু, network-এর নয়। 126 host-এর মধ্যে 27টি `authorized=false`।
- Log-এ `mac roaming to other hotspot server` ও দেখা গেছে — দুই HotSpot server-এর মধ্যে client roaming হচ্ছে; এও session drop আনতে পারে।

---

## ৩) MikroTik-এ কি problem আছে?

| বিষয় | Status |
|---|---|
| Hardware / RouterOS | **ঠিক আছে** — RB450Gx4, ROS 7.23.7, uptime 1d2h, CPU ~10%, reboot নেই |
| PPPoE / WAN / SSTP / routing | **ঠিক আছে** — `PPPoE Client-1` running, gateway `10.50.8.255`, marked connections-এ reply-dst ঠিক আছে |
| DHCP / pool | **ঠিক আছে** — `hs-pool-19` 818/65,533 used; `hs-pool-4` 838/1,021 used (183 available) |
| HotSpot servers | **চলছে** — `hotspot1` (VLAN-1012-Hotspot, 172.16.x) ও `hs-ether4-hot-Router` (192.168.80–83.x); ~97 active session |
| **Firewall policy** | **এখানেই সমস্যা** — HS-TTL guard বর্তমান নেটওয়ার্কে অনেক legitimate client কে "tethered" ভেবে drop করছে (2.5 GB+) |
| RADIUS / billing | আলাদা ইস্যু — বেশ কয়েকটি MAC unauthorized/expired |

**সংক্ষেপ:** MikroTik আটকে যায়নি; MikroTik-এর **নীতি (policy)** আটকাচ্ছে। Plus AP mode/RADIUS — এই দুটো মিলে "5g user net নেই" দেখা যাচ্ছে।

---

## ৪) পরবর্তী পদক্ষেপ (এখন কোনো change করা হয়নি)

### Read-only verification (প্রথমে)
1. আপনি যে 5 GHz client-এর net নেই বলছেন, তার **MAC/IP** আর কোন SSID/AP-এ সেconnect করেছে তা দিন।
2. সেই MAC-এর জন্য `/ip/firewall/connection/print detail where src-address=<IP>` দেখে `connection-mark=hs-tether` কি না নিশ্চিত করা যাবে।
3. AP-এর মডেল/মোড (bridge না router/NAT) চেক করুন — 5 GHz AP-কে bridge/AP mode-এ রাখাই মূল সমাধান।

### Minimal fix (আপনার অনুমোদন + backup ছাড়া করা হবে না)
- **Option A (সবচেয়ে নিরাপদ):** 5 GHz AP-এর MAC/IP-কে HS-TTL মার্কিংয়ের আগে whitelist/passthrough দেওয়া (mangle `*8`-র আগে accept rule) — তখন ওই AP-র client-দের TTL 63 হলেও drop হবে না।
- **Option B:** 5 GHz AP-কে bridge mode-এ নেওয়া (AP-side fix; MikroTik-এ কিছু বদলাতে হবে না)।
- **Option C:** এই site-এ tether guard দরকার না হলে filter `*3B` disable করা (50004-এ `*35`-এর সাথে যেভাবে করা হয়েছিল) — এটা policy change, তাই স্পষ্ট অনুমোদন চাই।

### RADIUS/billing
- যেসব MAC `not found or is unauthorized` / `subscription expired`, তাদের RADIUS user/package চেক করতে হবে — router config দিয়ে ঠিক করা যাবে না।

---

## ৫) এই turn-এ কিছু change করা হয়নি

সব কমান্ড ছিল `print` / read-only। কোনো backup save, rule add/remove/disable, reboot বা service restart হয়নি। চাইলে Option A/C-এর জন্য আগে `/system backup save` নিয়ে minimal change করে verify করে দিব।
