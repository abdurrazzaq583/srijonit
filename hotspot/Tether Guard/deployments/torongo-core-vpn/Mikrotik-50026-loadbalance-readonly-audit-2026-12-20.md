# MikroTik 50026 — Load Balance Read-Only Audit (`ether3` ও ৩টি PPPoE লাইন)

- **Target:** `vpn.torongo.app:50026` (রিড-অনলি API snapshot)
- **Device identity:** `CORE-ROUTER`
- **Board / ROS:** RB450Gx4 (arm), RouterOS **7.25.3**
- **Uptime:** 6d 23h 2m
- **Router clock:** `2026-12-13 17:42:33` (Asia/Dhaka, UTC+6) — অডিট মেশিনের সময় `2026-12-20 14:59–15:03` (UTC+6); রাউটারের ঘড়ি প্রায় ৭ দিন পিছিয়ে। নিচের log-এর সময় রাউটারের ঘড়ি অনুযায়ী।
- **Audit date:** 2026-12-20
- **Mode:** সম্পূর্ণ **read-only** — কোনো configuration change, enable/disable, reboot, backup বা script পরিবর্তন করা হয়নি।

---

## 1. সরাসরি উত্তর

### ১.১ `ether3` দিয়ে বর্তমানে load balance হচ্ছে কি?

**না।** `ether3`-এর physical link **up**, কিন্তু ether3-এর সাথে যুক্ত একমাত্র WAN candidate **`pppoe-out4` disabled ও not running**। ether3-এ কোনো IP address, bridge-port, VLAN, route, mangle rule বা queue নেই; কোনো policy route বা mangle rule `pppoe-out4`/`ether3`-কে reference করে না।

- `pppoe-out4`: `interface=ether3`, `user=edc_pbhs_1000255`, `ac-name=4--EDC_ROUTER--23`, `comment="WAN4 EDC ISP"`, **`disabled=true`, `running=false`**।
- ether3-এর counter মাত্র **43.87 MB rx / 35.27 MB tx** (practically শুধু link/background traffic); অন্যদিকে active তিনটি WAN-এর প্রতিটিতে **2.56–2.68 TB rx**।
- রাউটারের পুরনো log-এ (router clock `2026-12-13 14:41–14:43`) pppoe-out4 কয়েকবার enable ও authentication চেষ্টায় `failed to authenticate ourselves to peer` হয়েছে এবং শেষে interface disabled অবস্থায় আছে।

### ১.২ PPPoE-এর ৩টি লাইন (`sahin@guyagati`, `alamin1`, `naem`) দিয়ে বর্তমানে load balance করা আছে কি?

**হ্যাঁ।** এই তিনটিই বর্তমানে **upstream WAN PPPoE client** এবং তিনটি সক্রিয়ভাবে 3-way PCC load balancing-এ আছে:

| Logical interface | PPPoE username | Physical parent | Status | Comment |
|---|---|---|---|---|
| `pppoe-out1` | `sahin@guyagati` | `ether1` | **running=true, disabled=false** | — |
| `pppoe-out2` | `alamin1` | `ether1` | **running=true, disabled=false** | — |
| `pppoe-out3` | `naem` | `ether1` | **running=true, disabled=false** | `AUTO-LB` (interface list WAN member) |
| `pppoe-out4` | `edc_pbhs_1000255` | `ether3` | **running=false, disabled=true** | `WAN4 EDC ISP` — LB-এ নেই |

**কভারেজের সীমাবদ্ধতা:**

- বর্তমানে **95টি active PPPoE user session** আছে। এর মধ্যে **90টি** session-এর remote IP `LB-USERS` address-list-এর subnet-এ (`10.13.80.0/24`, `10.15.60.0/24`) পড়ে এবং 3-way PCC পায়।
- **5টি** active session-এর remote IP `100.65.111.227`, `.228`, `.232`, `.248`, `.254` — এরা `LB-USERS`-এ নেই, তাই এরা 3-way PCC পায় না; main routing table-এর default অনুযায়ী শুধু `pppoe-out1` দিয়ে যাবে।
- `LB-USERS`-এ `172.16.17.0/24` আছে, কিন্তু snapshot-এ এই subnet-এ কোনো active PPPoE session দেখা যায়নি।
- `bridge-lan` (office LAN `192.168.10.0/24`)-এর জন্য আলাদা একটি পুরোনো **2-way PCC** আছে, যেটি শুধু `pppoe-out1` ও `pppoe-out2` ব্যবহার করে; এতে `pppoe-out3` বা `ether3` নেই (নিচে বিস্তারিত)।

---

## 2. বর্তমান WAN interface ও counter

| Interface | Parent | Status | RX bytes | TX bytes | Router clock link-up |
|---|---|---|---:|---:|---|
| `pppoe-out1` | `ether1` | running, enabled | 2,684,596,288,485 (≈2.68 TB) | 330,709,938,083 (≈330.71 GB) | 2026-12-13 14:02:42 |
| `pppoe-out2` | `ether1` | running, enabled | 2,563,583,919,262 (≈2.56 TB) | 293,874,051,300 (≈293.87 GB) | 2026-12-13 14:02:42 |
| `pppoe-out3` | `ether1` | running, enabled | 2,582,084,868,101 (≈2.58 TB) | 277,745,916,472 (≈277.75 GB) | 2026-12-13 14:02:41 |
| `pppoe-out4` | `ether3` | **disabled, not running** | 0 | 0 | — |

- তিনটি active WAN-এর interface address: `pppoe-out1` → `10.50.3.2/32`, `pppoe-out2` → `10.50.3.1/32`, `pppoe-out3` → `10.50.3.3/32` (gateway `10.50.2.1`)।
- তিনটি PPPoE client-ই `add-default-route=false`, `use-peer-dns=false`, `keepalive-timeout=10`, `profile=default`।
- Interface list: `WAN` = `pppoe-out1`, `pppoe-out2`, `pppoe-out3`, `pppoe-out4` (disabled সদস্য); `LAN` = `bridge-lan`, `VPN-Domain`। `ether3` নিজে কোনো interface list-এর সদস্য নয়।

---

## 3. বর্তমান load balance-এর গঠন

### 3.1 Mangle — 3-way PCC (PPPoE users)

`IP → Firewall → Mangle`-এ `AUTO-LB` comment-সহ নিয়মগুলো:

| Rule ID | Chain | শর্ত | Action / Result |
|---|---|---|---|
| `*A` | prerouting | `src-address-list=LB-USERS`, `dst-address-type=!local`, `dst-address-list=!LB-PRIVATE`, `connection-mark=no-mark`, `per-connection-classifier=both-addresses:3/0` | `mark-connection` → `wan1-conn` |
| `*B` | prerouting | একই শর্ত, `both-addresses:3/1` | `mark-connection` → `wan2-conn` |
| `*C` | prerouting | একই শর্ত, `both-addresses:3/2` | `mark-connection` → `wan3-conn` |
| `*D` | prerouting | `src-address-list=LB-USERS`, `connection-mark=wan1-conn` | `mark-routing` → routing table `to-wan1` |
| `*E` | prerouting | `src-address-list=LB-USERS`, `connection-mark=wan2-conn` | `mark-routing` → routing table `to-wan2` |
| `*F` | prerouting | `src-address-list=LB-USERS`, `connection-mark=wan3-conn` | `mark-routing` → routing table `to-wan3` |
| `*9` | prerouting | `in-interface=pppoe-out3`, `connection-mark=no-mark` | `mark-connection` → `wan3-conn` (`AUTO-LB`) |
| `*10` | output | `connection-mark=wan3-conn` | `mark-routing` → `to-wan3` (`AUTO-LB`) |

সম্পূরক নিয়ম: `*1` (`in-interface=pppoe-out1` → `wan1-conn`), `*2` (`in-interface=pppoe-out2` → `wan2-conn`), `*7`/`*8` (router-এর নিজের output traffic → `to-wan1`/`to-wan2`)।

**Counter প্রমাণ (snapshot-এ):**

| Rule | Packets | Bytes |
|---|---:|---:|
| `*A` (3/0 → wan1) | 10,080,543 | 2,608,183,242 (≈2.61 GB) |
| `*B` (3/1 → wan2) | 11,822,384 | 2,739,789,773 (≈2.74 GB) |
| `*C` (3/2 → wan3) | 9,817,845 | 2,569,940,002 (≈2.57 GB) |
| `*D` (mark-routing to-wan1) | 1,274,405,863 | 297,734,849,081 (≈297.73 GB) |
| `*E` (mark-routing to-wan2) | 1,278,458,741 | 290,459,926,644 (≈290.46 GB) |
| `*F` (mark-routing to-wan3) | 1,269,015,589 | 277,227,971,609 (≈277.23 GB) |

PCC buckets তিনটির connection packet count প্রায় সমান (≈10.1M / 11.8M / 9.8M) এবং routing-mark packet count প্রায় সমান (≈1.27B / 1.28B / 1.27B)। অর্থাৎ `LB-USERS`-এর traffic বাস্তবেই তিনটি লাইনে ভাগ হচ্ছে।

**`LB-USERS` address-list:** `10.13.80.0/24`, `10.15.60.0/24`, `172.16.17.0/24`।  
**`LB-PRIVATE` address-list:** `10.0.0.0/8`, `172.16.0.0/12`, `192.168.0.0/16`, `100.64.0.0/10` (শুধু internal destination বাদ দিতে ব্যবহৃত)।

### 3.2 Routing table ও default route

| Routing table | Primary (active) | Backup routes (higher distance) | Comment |
|---|---|---|---|
| `main` | `pppoe-out1` (distance 1) | `pppoe-out2` (distance 2), `pppoe-out3` (distance 3) | `pppoe-out3` route-এ `AUTO-LB` |
| `to-wan1` | `pppoe-out1` (distance 1) | `pppoe-out2` (distance 2), `pppoe-out3` (distance 3) | `AUTO-LB` route copy-সহ |
| `to-wan2` | `pppoe-out2` (distance 1) | `pppoe-out1`/`pppoe-out3` (distance 2), `pppoe-out1` (distance 3) | `AUTO-LB` route copy-সহ |
| `to-wan3` | `pppoe-out3` (distance 1) | `pppoe-out1` (distance 2), `pppoe-out2` (distance 3) | `AUTO-LB` |

- PCC-তে bucket-1 (`wan1-conn`) → `to-wan1` → primary `pppoe-out1`; bucket-2 → `to-wan2` → primary `pppoe-out2`; bucket-3 → `to-wan3` → primary `pppoe-out3`। ফলে তিনটি লাইনই primary হিসেবে traffic পায় এবং প্রতিটি table-এ বাকি লাইনগুলো distance-ভিত্তিক backup।
- **Failover:** শুধু static route distance দিয়ে করা; `check-gateway`, `netwatch`, scheduler বা custom script নেই (script/scheduler/netwatch list খালি)।
- **পর্যবেক্ষণ:** `to-wan1`-এ `pppoe-out1` distance 1 gateway-এর দুটি identical route (পুরোনো ও `AUTO-LB` copy) এবং `to-wan2`-এ `pppoe-out2` distance 1-এর দুটি identical route আছে; দুটোতেই `ecmp=true` দেখায়। একই gateway হওয়ায় এটি বাস্তবে বাড়তি কোনো WAN-এ traffic পাঠায় না, তবে duplicate route configuration আছে। `to-wan3`-এ এমন duplicate নেই।

### 3.3 Bridge-LAN-এর পুরোনো 2-way PCC (আলাদা layer)

| Rule ID | Chain | শর্ত | Action |
|---|---|---|---|
| `*3` | prerouting | `in-interface=bridge-lan`, `dst-address-type=!local`, `connection-mark=no-mark`, `both-addresses:2/0` | `mark-connection` → `wan1-conn` |
| `*4` | prerouting | একই শর্ত, `both-addresses:2/1` | `mark-connection` → `wan2-conn` |
| `*5` | prerouting | `in-interface=bridge-lan`, `connection-mark=wan1-conn` | `mark-routing` → `to-wan1` |
| `*6` | prerouting | `in-interface=bridge-lan`, `connection-mark=wan2-conn` | `mark-routing` → `to-wan2` |

- Counter: `*3` 133,393 packets / 30.24 MB; `*4` 166,990 packets / 35.65 MB; `*5` 11,802,875 packets / 2.36 GB; `*6` 13,866,035 packets / 2.79 GB — অর্থাৎ এই layer-ও সক্রিয়, কিন্তু শুধু `pppoe-out1` ও `pppoe-out2`-তে, `pppoe-out3` বা `ether3`-তে নয়।
- এই নিয়মগুলো `bridge-lan`-এ আসা traffic-এর জন্য (`192.168.10.0/24`); PPPoE user traffic আসে dynamic `<pppoe-...>` interface-এ, তাই সেটি উপরের 3-way `LB-USERS` নিয়মেই যায়।

---

## 4. `ether3` ও WAN4-এর বিস্তারিত অবস্থা

- `ether3`: link **running=true**, enabled; auto-negotiation advertise-এ 1G আছে; router clock অনুযায়ী last link-up `2026-12-13 14:57:45`; counter **43,870,935 bytes rx / 35,269,165 bytes tx**।
- `pppoe-out4`: `interface=ether3`, `user=edc_pbhs_1000255`, `ac-name=4--EDC_ROUTER--23`, `profile=default`, `add-default-route=false`, `comment="WAN4 EDC ISP"`, **`disabled=true`, `running=false`**।
- `ether3` / `pppoe-out4`-এর জন্য:
  - `/ip/address`-এ কোনো address নেই।
  - `/ip/route`-এ কোনো route নেই।
  - `/ip/firewall/mangle`-এ কোনো rule নেই।
  - `/ip/firewall/nat` বা `/ip/firewall/filter`-এ direct reference নেই (শুধু interface-list `WAN`-এ `pppoe-out4` disabled সদস্য হিসেবে আছে)।
  - `/interface/bridge/port`-এ `ether3` নেই (bridge-এ আছে শুধু `ether2` ও `ether4`)।
  - কোনো queue tree/simple queue নেই।
- Log-এ (router clock `2026-12-13 14:41:45`–`14:43:26`) pppoe-out4 বারবার enable/challenge করার চেষ্টায় `pppoe-out4: terminating... - failed to authenticate ourselves to peer` হয়েছে; শেষে `pppoe-out4: disabled`। এরপর আর কোনো সফল WAN4 session-এর প্রমাণ নেই।
- অতএব "অন্য কোম্পানির লাইন" হিসেবে `ether3`-এ physical link থাকলেও সেটি **বর্তমানে PPPoE/IP layer-এ উঠেনি এবং load balance-এর অংশ নয়**।

---

## 5. বর্ণিত পোর্ট-টপোলজির সাথে বাস্তব RouterOS configuration-এর তুলনা

| আপনি যেভাবে বলেছেন | RouterOS-এ বাস্তবে যা আছে |
|---|---|
| পোর্ট ১ — ভিতরে আসা নেট PPPoE user | `ether1` হলো **upstream WAN side**: এর উপরই `pppoe-out1/2/3` (৩টি ISP লাইন) এবং একটি VLAN subinterface `102` (vlan-id 102, parent `ether1`) আছে। PPPoE **server** `ether1`-এ নেই। |
| পোর্ট ২ — বাইরে যাওয়া PPPoE line out, VLAN 102 enabled | `ether2` হলো `bridge-lan`-এর সদস্য (কোনো আলাদা WAN/client নয়)। `vlan102-olt` নামের VLAN 102 আছে `bridge-lan`-এর উপর, comment `OLT PPPoE VLAN 102`; এতে `service-vlan102` নামের **downstream PPPoE server** চলে। upstream PPPoE client-গুলো VLAN 102-এর মধ্যে নয়, `ether1`-এ untagged। |
| পোর্ট ৩ — অন্য কোম্পানির MikroTik, load balance-এর জন্য | `ether3`-এ `pppoe-out4` (WAN4 EDC ISP) configured কিন্তু **disabled**; LB-এ নেই। `ether3`-এ কোনো IP/route/mangle নেই। |
| পোর্ট ৪ — সরাসরি office switch/router | `ether4` হলো `bridge-lan`-এর সদস্য, `ether2`-এর সাথে একই bridge; `bridge-lan`-এ `192.168.10.1/24`, DHCP server `dhcp-lan`, এবং `service-lan` PPPoE server আছে। আলাদা কোনো WAN লাইন নয়। |

**Downstream PPPoE server (user session-এর দিক):**

- `service-vlan102`: interface `vlan102-olt`, authentication `pap,chap,mschap1,mschap2`, `default-profile=default`, `keepalive-timeout=10`, enabled।
- `service-lan`: interface `bridge-lan`, একই authentication/profile, enabled।
- Active PPPoE user session-গুলো dynamic `<pppoe-...>` interface-এ থাকে (বর্তমানে 95টি active)।
- `ether5`: link **not running** (router clock last link-down `2026-12-13 14:27:00`), `poe-out=auto-on`, enabled; কোনো IP/bridge/WAN/LAN সদস্যপদ নেই।

**নামের দ্বৈততা:** `sahin@guyagati` নামটি একইসাথে upstream `pppoe-out1`-এর PPPoE client username এবং local `/ppp/secret`-এ একটি downstream customer account (active session: `10.15.60.234`, caller MAC `CC:2D:21:57:F7:40`) হিসেবে আছে। `alamin1` ও `naem` নামে local PPPoE secret নেই; এরা শুধু upstream `pppoe-out2/3`-এর username।

---

## 6. কী করা হয়নি ও সীমাবদ্ধতা

- শুধু read-only `/print` API calls চালানো হয়েছে; **কোনো `set/add/remove/enable/disable`, reset, backup, reboot বা scheduler/script change করা হয়নি**। কোনো active PPPoE user session বা live traffic interrupt করা হয়নি।
- এটি configuration ও runtime snapshot-ভিত্তিক রিপোর্ট; আলাদা data-plane throughput test বা failover test করা হয়নি।
- রাউটারের clock প্রায় ৭ দিন পিছিয়ে থাকায় এখানে উল্লেখিত router log/link-up সময়গুলো router clock অনুযায়ী; snapshot নিজে 2026-12-20-এ নেওয়া (interface/mangle counters তখন live)।
- Credential/password রিপোর্টে রাখা হয়নি; শুধু line-শনাক্তকরণের জন্য PPPoE username ও interface নাম দেওয়া হয়েছে।
