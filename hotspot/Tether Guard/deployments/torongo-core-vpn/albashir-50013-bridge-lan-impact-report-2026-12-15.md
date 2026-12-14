# Albashir `50013` — `bridge-lan` কী করে / মুছলে কী ক্ষতি হতে পারে

Router: `vpn.torongo.app:50013` · RB5009UG+S+ · RouterOS `7.20.7 (long-term)` · API user `albashir`।
এই রিপোর্টটি **read-only** চেকের ভিত্তিতে। কোনো bridge/firewall/DHCP পরিবর্তন করা হয়নি।

## ১. Bridge-টি আসলে কী?

`bridge-lan` (`*.id=*C`, MAC `D0:EA:11:38:58:28`) একটি RouterOS software bridge:

- `protocol-mode=rstp`, `fast-forward=true`
- `vlan-filtering=false`, `dhcp-snooping=false`
- Member ports: `ether7`, `ether8`, `sfp-sfpplus1` — তিনটিই `hw-offload=true`, কিন্তু বর্তমানে `status=inactive` / `inactive=true` (লিংক ডাউন)।
  - `ether7`: শেষ link-up `2026-12-14 20:38:44`, link-down `21:23:45`; আগে ~1.1 GB RX ট্রাফিক দেখিয়েছে।
  - `ether8`: শেষ link-down `21:11:15`, link-downs=5।
  - `sfp-sfpplus1`: কখনো ট্রাফিক নেই (`rx-byte=0`, `tx-byte=0`)।

Bridge-এর নিজস্ব RX/TX কাউন্টার আছে (`rx-byte=484,446,831`, `tx-byte=2,115,759,819`) — অর্থাৎ ইতিহাসে এটি ব্যবহৃত হয়েছে, বর্তমানেmember পোর্টগুলো ডাউন থাকলেও।

## ২. বর্তমানে কোথায় ব্যবহৃত হচ্ছে (কনফার্মড)

| জায়গা | ব্যবহার |
|---|---|
| `/ip/address` | `192.168.88.1/24` bridge-lan-এ আছে (`invalid=false`, সক্রিয়) |
| `/ip/route` | `192.168.88.0/24 → bridge-lan`, `active=true`, `local-address=192.168.88.1%bridge-lan` |
| `/ip/dhcp-server` | `dhcp-lan` bridge-lan-এ চলছে, pool `pool-lan` (`192.168.88.10–254`) |
| `/ip/dhcp-server/lease` | **15টি bound lease**, অনেকগুলো `active-address` সহ, `last-seen` ~27–90 মিনিট আগে |
| `/interface/list/member` | `LAN` interface list-এ **একমাত্র member** = `bridge-lan` |
| `/ip/firewall/filter` | `*E` `Allow LAN to router` (input, in-interface-list=LAN), `*11` `Allow LAN to WAN` (forward, in-interface-list=LAN) — দুটোই LAN list-এর ওপর নির্ভরশীল |
| `/interface/bridge/host` | bridge নিজের local MAC entry (`D0:EA:11:38:58:28`) দেখাচ্ছে |

লগে `dhcp-lan assigned/deassigned 192.168.88.x` ইভেন্ট以及 `21:24:35`-এ `DE:3B:BA:C4:7A:82 (192.168.88.241): trying to log in by mac` — অর্থাৎ bridge-র IP রেঞ্জ ব্যবহারকারী ক্লায়েন্ট সম্প্রতিও দেখা গেছে। একই MAC-এর কয়েকটি `10.50.63.x` HotSpot lease-ও আছে; তাই bridge-টি সম্পূর্ণ "unused" বলা যাচ্ছে **না**।

## ৩. SSTP remote VPN / global online — কি নির্ভর করছে?

**কনফার্মড: SSTP-র সাথে bridge-lan-এর কোনো linkage নেই।**

- `Torongo-VPN` হলো `sstp-out` client → `vpn.torongo.app:443`, `running=true`, `add-default-route=false`।
- SSTP tunnelের route: `10.10.0.1/32 → Torongo-VPN`, local `10.10.0.14%Torongo-VPN`।
- Default route: `0.0.0.0/0 → 192.168.8.1%ether2` (DHCP, distance 2) — **bridge-lan নয়**।
- Wan NAT: `out-interface-list=WAN` (ether1/ether2) — bridge-lan নয়।
- HotSpot internet fix: নতুন rule `*38` `in-interface-list=HS-TTL-HOTSPOT` (ether3–6) → `out-interface-list=WAN` — bridge-lan নয়।
- **সবচেয়ে বড় প্রমাণ:** বর্তমান API কনেকশনটি `/ip/service/print`-এ দেখা যাচ্ছে `local=10.10.0.14`, `remote=10.10.0.1:51224` — অর্থাৎ আমি এখন যে API দিয়ে রাউটারে ঢুকেছি, সেটি **SSTP tunnel-এর ভেতর দিয়ে**। bridge-lan মুছলে এই পথ অপ্রভাবিত থাকবে।

মনে রাখবেন: SSTP server এখানে নেই; hub-এ আছে। তাই bridge deletion SSTP remote access-এ কোনো khoti করবে **না**।

## ৪. bridge মুছলে কী ক্ষতি হতে পারে

### SSTP / global online / HotSpot fix
- কোনো ক্ষতি হবে **না** (উপরের প্রমাণ)।

### যা ভাঙবে
1. `192.168.88.1/24` gateway চলে যাবে — `192.168.88.x` ডিভাইসের router management (Winbox/API/HTTP) বন্ধ হবে।
2. `dhcp-lan` সার্ভার ও 15টি lease অদৃশ্য/অকার্যকর হবে; ক্লায়েন্টরা `192.168.88.x` IP পাবে না।
3. `LAN` interface list খালি হয়ে যাবে → `*E` (`Allow LAN to router`) ও `*11` (`Allow LAN to WAN`) কোনো ট্রাফিকই ম্যাচ করবে না। ভবিষ্যতে ether7/8/sfp-এ কেবল লাগালে LAN হিসেবে কাজ করবে না।
4. `192.168.88.0/24` connected route স্বয়ংক্রিয়ভাবে চলে যাবে।
5. bridge ports-এর hardware offload / RSTP switching বন্ধ হবে — ether7↔ether8↔sfp-এর মধ্যে L2 switching আর থাকবে না যখন লিংক আসবে।
6. বর্তমানে bridge-র সাথে থাকা established connections (যদি কোনো 192.168.88.x ক্লায়েন্ট থাকে) তৎক্ষণাৎ বিচ্ছিন্ন হবে।

## ৫. সুপারিশ

**এখন bridge-lan মুছবেন না।** কারণ:

- SSTP-র কোনো ঝুঁকি না থাকলেও bridge-এ 15টি DHCP lease, gateway IP, LAN firewall rules এবং সম্প্রতি ব্যবহৃত DHCP/hotspot log আছে।
- HotSpot ইন্টারনেট সমস্যা আগের additive rule `*38` দিয়েই সমাধান হয়েছে; bridge-র সাথে তার কোনো সম্পর্ক নেই।

যদি পরে নিশ্চিত হন যে `192.168.88.x` কোনো ক্লায়েন্ট ব্যবহার করছে না, তখনই নিচের নিয়ন্ত্রিত ধাপে মুছা যাবে (প্রতিটি ধাপের পর যাচাই সহ):

```routeros
/system backup/save name=before-bridge-lan-remove-50013
/ip dhcp-server/print where interface=bridge-lan        -- ক্লায়েন্ট আছে কি না দেখুন
/ip dhcp-server/lease/print where server=dhcp-lan       -- 15টি lease আছে, এখানে থামুন
```

তারপর (শুধু স্পষ্ট অনুমোদনে):

```routeros
/ip dhcp-server/remove [find name=dhcp-lan]
/ip address/remove [find interface=bridge-lan]
/interface list member/remove [find list=LAN interface=bridge-lan]
/interface bridge port/remove [find bridge=bridge-lan]
/interface bridge/remove bridge-lan
```

**Rollback:** backup `before-bridge-lan-remove-50013` restore করুন, অথবা উপরের বিপরীত ক্রমে পুনরায় যোগ করুন।

## ৬. অস্বীকৃতি / সীমা

- Bridge member পোর্টগুলো বর্তমানে link-down; তাই "এই মুহূর্তে live L2 forwarding" কনফার্ম করা যায়নি। তবেlease/log/firewall/IP নির্ভরতা কনফার্মড।
- কোনো bridge, DHCP, address, route, firewall বা SSTP পরিবর্তন **করা হয়নি** — শুধু রিপোর্ট।
- RADIUS secret ও SSTP password এখানে লেখা হয়নি (temp/chat-এই রাখা হয়েছে)।
