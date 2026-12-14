# `50015` (Mikroitk1) — Tether Guard (HS-TTL) **Step 1: Read-only report**

Router: `vpn.torongo.app:50015` · identity `Mikroitk1-5864758e-514b-4b63-9acd-bd90bbd20b2b` · clock `2026-12-14 23:01` Asia/Riyadh · **API user `123`**।

> **এই router-এ HS-TTL/Tether Guard এখনো deployment করা হয়নি।** কোনো পরিবর্তন করা হয়নি — শুধু read-only যাচাই।

## ১. RouterOS / platform
- `/system/resource/print`: **RouterOS `7.25.3`** (build 2026-12-07), board `RB2011UiAS`, arch `mipsbe`, uptime `1d23h42m`।
- অতএব **ROS 7 path** প্রযোজ্য: mangle prerouting accept/drop (ROS 6-এর `HS-TTL-CHECK` jump/`HS-TTL-BLOCKED` forward-drop মডেল নয়)।

## ২. HotSpot interfaces (auto-detect)
HotSpot server ৭টি, সব enabled, profile `default`, `hotspot-address=10.5.50.1`, `addresses-per-mac=20`:

| Server | Interface |
|---|---|
| hotspot4 | ether4 |
| hotspot5 | ether5 |
| hotspot6 | ether6 |
| hotspot7 | ether7 |
| hotspot8 | ether8 |
| hotspot9 | ether9 |
| hotspot10 | ether10 |

অন্য interface: `ether1` (WAN list), `ether2`/`ether3` (LAN list), `sfp1` (LAN list), `Torongo-VPN`, `lo`।

## ৩. HS-TTL অবস্থা — **অনুপস্থিত**
| চেক | ফলাফল |
|---|---|
| `/ip/firewall/mangle/print` | **0 rule** — কোনো HS-TTL/TTL mangle নেই |
| `/ip/firewall/filter/print` | 15 rule, সব HotSpot dynamic + `*11` PoD accept + `*4` disabled + `*3`/`*1` invalid — **কোনো `HS-TTL:` comment নেই** |
| `/ip/firewall/address-list ?list=HS-TTL-BLOCKED` | **খালি** |
| `/interface/list` | শুধু built-in (`all`,`none`,`dynamic`,`static`) + `WAN` (ether1) + `LAN` (ether2–ether10, sfp1) — **`HS-TTL-HOTSPOT` list নেই** |
| শব্দ অনুসন্ধান (`HS-TTL`, `Tether`) | কোনো hit নেই (`?list=HS-TTL-BLOCKED` query ছাড়া) |

## ৪. PPPoE — zero-change নিশ্চিত
- `/interface/pppoe-server/print` → **খালি** (এই router-এ PPPoE server নেই)।
- `/ppp/secret/print` → শুধু `vpn` (`service=any`, profile `default`) — কোনো PPPoE secret নেই।
- `/ppp/active/print` → **খালি**।
- অতএব PPPoE server/profile/secret/session/firewall/mangle/NAT/queue — **কিছুই স্পর্শ করার প্রয়োজন নেই, করা হয়নি**।

## ৫. IPv6
- `/ipv6/settings/print`: `disable-ipv6=false`, `forward=true` — **IPv6 চলছে**।
- `/ipv6/firewall/filter/print` → **খালি** (কোনো IPv6 rule নেই)।
- সতর্কতা: IPv4 mangle HS-TTL দিলে IPv6 ট্রাফিক bypass করতে পারে; চাইলে পরে আলাদা IPv6 rule যোগ করতে হবে (অনুমোদন ছাড়া করব না)।

## ৬. বিদ্যমান firewall (conflict/ordering)
- Filter: `*5` hs-unauth jump, `*6` hs-unauth-to jump, `*7` hs-input jump, `*8` drop, `*9`/`*A`/`*B`/`*C` hs-input, `*D`/`*E`/`*F` reject, `*4` disabled, `*11` `4799/udp` PoD accept, `*3`/`*1` invalid।
- NAT: 17 dynamic HotSpot redirect/jump + 8 static masquerade (`10.5.50.0/23` hotspot, `192.168.89.0/24` VPN) — কোনো HS-TTL NAT নেই।
- Mangle sample কিছু নেই → নতুন HS-TTL rule-এর সাথে conflict-এর সম্ভাবনা কম।

## ৭. SSTP / API
- `Torongo-VPN` interface exists; API session SSTP tunnel (`10.10.0.1`) দিয়ে চলছে — HS-TTL প্রয়োগে এটি অটুট রাখতে হবে।

## ৮. Step 2-এর জন্য প্রয়োজনীয় নিশ্চিতকরণ
1. **কোন interface-এ প্রয়োগ করব:** auto-detect-এ ৭টি (ether4–ether10) পাওয়া গেছে — সবকটিতে না কি নির্দিষ্ট কয়েকটিতে?
2. **Backup name:** proposed `before-ttlguard` (প্রথমে `/system backup save`)।
3. **ROS 7 মডেল:** mangle prerouting-এ `HS-TTL:` কমেন্টসহ DHCP (67/68) accept +TTL 64/128/1/255 accept + বাকি tethered traffic drop; strictly target HotSpot interface-এ সীমাবদ্ধ।
4. **IPv6 rule** যোগ করতে হবে কি না (separate, optional)।

**নিশ্চিতকরণ না পাওয়া পর্যন্ত কোনো backup/apply/verify লেখা-মুছা করা হবে না।**
