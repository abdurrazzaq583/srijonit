# 50003 — PPPoE user ইন্টারনেট পাচ্ছে না (OLT port tag/untag-এর পর) — read-only diagnosis (2026-12-19)

- **রাউটার:** `vpn.torongo.app:50003` — identity `Mikroitk1_OLD-36ca1d7c-...`, hEX lite (RB750r2), RouterOS `7.24.8 (long-term)`, uptime `23h+`
- **রিপোর্ট সময়:** 2026-12-19 15:47–15:55 (Asia/Dhaka)
- **Method:** read-only API snapshot + log + 25 সেকেন্ডের `ether4` packet sniff (sniffer শেষে stop করা হয়েছে)।
  **কোনো config change/backup/reboot করা হয়নি।**
- **Credentials:** এই রিপোর্টে কোনো password/RADIUS secret নেই।

---

## ১) সংক্ষিপ্ত ফল

**রাউটারের PPPoE server/profile/pool/NAT সব ঠিক আছে, কিন্তু রাউটারে কোনো PPPoE ক্লায়েন্ট ট্রাফিকই পৌঁছাচ্ছে না।**

- `/ppp/active`: **0 session**; pool `pppoe-vlan102-pool` used **0/253**।
- `VLAN-102-PPPoE` (`vlan-id=102`, parent `ether4`): last link-up `2026-12-18 16:40:34` থেকে **`rx-byte=0`, `rx-packet=0`** — অর্থাৎ VLAN 102 ট্যাগসহ একটি ফ্রেমও রাউটারে আসেনি।
- `/log`-এ PPPoE server-এর কোনো login failed / PADI / discovery event **নেই** (শুধু WAN `pppoe-out1`-এর পুরনো log আছে)।
- `ether4`-এ 25s sniff-এ মোট 26টি ফ্রেম ধরা পড়েছে — একটিও PPPoE (EtherType `0x8863`/`0x8864`) নয়:
  - RX: শুধু **STP BPDU** (`4C:AE:1C:18:F7:C9 → 01:80:C2:00:00:00`, 60 bytes, প্রতি ~2 সেকেন্ডে)
  - RX: নিজের `ether3`-এর MAC (`E4:8D:8C:D9:92:D0`) থেকে আসা **untagged LLDP/CDP/MNDP** (switch/OLT untagged multicast reflect করছে)
  - TX: রাউটার নিজে `ether4` দিয়ে VLAN 102 **tagged** (`81 00 00 66`) LLDP/CDP/MNDP পাঠাচ্ছে, কিন্তু তার কোনো RX reply নেই।

### মানে
রাউটারের `ether4 → VLAN-102-PPPoE` পথ **tagged VLAN 102** আশা করে। OLT/switch থেকে ether4-এ হয়:
- VLAN 102 tagged ফ্রেম আসছে না (OLT trunk/uplink-এ VLAN 102 pass হচ্ছে না), **অথবা**
- OLT untagged পাঠাচ্ছে, কিন্তু রাউটারের VLAN-102 ইন্টারফেস untagged ধরছে না, **অথবা**
- OLT-এর subscriber port-এ VLAN 102 সঠিকভাবে tag/untag হচ্ছে না (client-এর untagged PADI OLT ট্যাগ করে uplink-এ পাঠাচ্ছে না)।

Sniff-এর সময় কোনো ক্লায়েন্ট dial করছিল না বলে untagged vs tagged কোনটা হচ্ছে তা এখনই নিশ্চিত নয় — একটি live dial attempt-এর সময় sniff করলেই নিশ্চিত হবে।

---

## ২) রাউটার-সাইড কনফিগ (সব ঠিক আছে)

| আইটেম | অবস্থা |
|---|---|
| `ether4` | `running=true`, link up since `2026-12-18 16:40:34`, link-downs `0`; downstream MAC `4C:AE:1C:18:F7:C9` (STP BPDU পাঠায়) |
| `VLAN-102-PPPoE` | `vlan-id=102`, parent `ether4`, `running=true`, `rx=0`, `tx` শুধু নিজের discovery |
| IP | `10.102.0.1/24` on `VLAN-102-PPPoE` |
| Pool | `pppoe-vlan102-pool` = `10.102.0.2-10.102.0.254` (used 0) |
| PPPoE server | `service-name=vlan102`, `interface=VLAN-102-PPPoE`, `default-profile=15Mbps`, `disabled=false`, `invalid=false` |
| Profiles | `5Mbps`…`50Mbps`; local-address `10.102.0.1`, remote pool, DNS `8.8.8.8, 1.1.1.1`, `change-tcp-mss=yes` |
| Local secrets | `2328adnan` (profile `15Mbps`, enabled), `Himel3`, `Himel4`, `Himel5` — সব `service=pppoe` |
| WAN / NAT | `pppoe-out1` over `ether1` running; default route `0.0.0.0/0` via `pppoe-out1` active; `srcnat masquerade out-interface=pppoe-out1` active |
| PCQ | 16টি mangle mark + 16টি queue-tree configured, সব counters `0` (কোনো PPPoE session না ওঠায়) |

- `/system/history`: শেষ পরিবর্তন `15:32`-এ WinBox user `himel` কর্তৃক `ppp secret 2328adnan` edit (enable, profile `15Mbps`)। PPPoE server/profile/pool-এ আজ কোনো পরিবর্তন নেই।
- **নোট (RADIUS):** `/radius` তিনটি entry-ই `service=hotspot`; `/ppp/aaa use-radius=true` হলেও RADIUS-এ `ppp` service নেই। তাই local secret-এ না থাকা RADIUS-only PPPoE user authenticate হবে না। এখনকার local secrets শুধু উপরের ৪টি।

---

## ৩) OLT-পাশে যা যাচাই করতে হবে

সাধারণ সঠিক কনফিগ (OLT uplink/hybrid):

| OLT port | VLAN 102 |
|---|---|
| Router `ether4`-এর দিকে যাওয়া uplink/trunk port | **Tagged** (VLAN 102 trunk member) |
| Subscriber/ONU port (client যে পোর্টে) | **Untagged / PVID 102** (client-এর untagged PPPoE ফ্রেম OLT tag করে uplink-এ পাঠাবে) |

- OLT-এ VLAN 102 create আছে কি? subscriber port ও router-facing port—দুই জায়গাতেই VLAN 102 member করা আছে কি?
- **সতর্কতা:** subnet/ONU পোর্টে "tag" দিলে client-এর untagged PPPoE ফ্রেম OLT গ্রহণ করবে না; আর router-facing পোর্টে "untag" দিলে রাউটারের `VLAN-102-PPPoE` (tag expect করে) সেটা দেখবে না।
- `ether4`-এ যেই OLT/switch port যুক্ত, সেখানে **STP BPDU আসছে** — মানে মাঝে একটি L2 switch/OLT আছে; ওই switch-এর trunk-এও VLAN 102 pass হচ্ছে কি না দেখতে হবে।

## ৩.১) OLT screenshot (Port VLAN) বিশ্লেষণ — 2026-12-19

User-provided screenshot from OLT web UI (`172.10.16.38` → Configuration → Port VLAN):

| Port | Mode | Native VLAN | Tag VLAN | Untag VLAN | Remarks |
|---|---|---|---|---|---|
| `ge 0/0/2` | Trunk | 1 | 55 | 1 | probably router `ether3` (HotSpot VLAN-55 tagged) |
| `ge 0/0/3` | Access | 55 | — | 55 | — |
| `ge 0/0/4` | Hybrid | 1 | **102** | 1 | probably router `ether4` — VLAN 102 tagged ✓ |
| `xge 0/0/1` | Trunk | 1 | 190-194 | 1 | — |
| `epon 0/1/1` | Hybrid | 191 | 50,55,190 | 1,191 | **no 102** |
| `epon 0/1/2` | Hybrid | 192 | 50,55,190 | 1,192 | **no 102** |
| `epon 0/1/3` | Hybrid | 193 | 50,55,190 | 1,193 | **no 102** |

- রাউটার-facing `ge 0/0/4`-এ **Hybrid + Tag VLAN 102** দেওয়া আছে — এটাই ঠিক আছে (router `ether4`-এর `VLAN-102-PPPoE` tagged 102 আশা করে)।
- **কিন্তু OLT-এর অন্য কোনো port/PON-এ VLAN 102 নেই** (EPON ports-এ আছে 50,55,190 + native 191/192/193)। অর্থাৎ subscriber/ONU দিক থেকে VLAN 102-এ কোনো ফ্রেম OLT switch-এ ঢুকছে না, তাই `ge 0/0/4` দিয়ে tagged 102 কিছু বেরও হচ্ছে না → router-এ `rx=0`।
- প্রয়োজন: PPPoE subscriber যে EPON/ONU/port-এ আছে (যেমন `epon 0/1/x` বা নির্দিষ্ট ONU-র LAN/VLAN config), সেখানে VLAN 102 add/map করতে হবে — subscriber/ONU দিকে untagged/native 102, আর EPON/OLT uplink-এর দিকে tagged 102, যাতে ফ্রেম VLAN 102 হয়ে `ge 0/0/4` → router `ether4`-এ পৌঁছায়। যদি OLT-এ ONU-level VLAN mapping আলাদা থাকে, সেই ONU/port-এ 102 mapping যাচাই করতে হবে।
- যদি subscriber-রা আসলে অন্য VLAN (55/191/192/193)-এ থাকে, তবে router-এর PPPoE server (VLAN 102) তাদের ফ্রেম পাবে না — হয় subscriber port-এ VLAN 102 দিতে হবে, নয়তো আলাদা করে সিদ্ধান্ত নিতে হবে কোন VLAN-এ PPPoE চলবে (router-side change লাগবে)।

## ৪) পরবর্তী ধাপ

1. subscriber/router থেকে PPPoE dialer **রিট্রাই চালু রাখুন** এবং exact error message জানান (যেমন `691`, `678`, timeout)।
2. রিট্রাই চলাকালীন রাউটারে ২০–৩০ সেকেন্ড sniff/log চেক করব — দেখা যাবে ফ্রেম **tagged 102** না **untagged** হিসেবে `ether4`-এ আসছে কি না এবং PADI আসছে কি না।
3. যদি OLT থেকে **untagged** আসে, তবে backup নিয়ে রাউটারে `ether4`-এর উপর second PPPoE server (raw ether4) যোগ করা যাবে (additive, VLAN 102 server অক্ষুণ্ণ থাকবে) — আগে অনুমোদন লাগবে।
4. যদি একেবারেই কোনো PADI না আসে, OLT/switch trunk/subscriber port-এ VLAN 102 membership ঠিক করতে হবে।

---

*তৈরি: 2026-12-19 15:5x (Asia/Dhaka) — live API + sniff থেকে; read-only, কোনো পরিবর্তন হয়নি।*
