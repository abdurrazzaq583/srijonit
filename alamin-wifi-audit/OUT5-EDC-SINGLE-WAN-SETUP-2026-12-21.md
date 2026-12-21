# `pppoe-out5` (EDC ISP) — single-WAN configuration ready (2026-12-21 ~14:03 Asia/Dhaka)

## উদ্দেশ্য
- আলাদা ISP (EDC, `edc_pbhs_1000255`)-এর কেবল ইউজার নিজে **ether1**-এ লাগাবেন।
- সেই কেবল লাগালে **শুধু `pppoe-out5`** দিয়ে সব ইন্টারনেট চলবে; কোনো load balancing থাকবে না।
- পুরোনো `pppoe-out1`, `pppoe-out2`, `pppoe-out3` ইউজার নিজে ম্যানুয়ালি disable করবেন।

## যা কনফিগার করা হয়েছে
### 1) `pppoe-out5`
- `.id=*12`, `name=pppoe-out5`, `interface=ether1`, `user=edc_pbhs_1000255` (EDC account), password `pppoe-out4`-এর সঙ্গে হুবহু একই, `profile=default`, `add-default-route=no`, `use-peer-dns=no`।
- **enabled (`disabled=no`)** — কেবল এখনো Boalia-bazar ONU-তে থাকা অবস্থায় ether1-এর AC EDC account reject করছে (`failed to authenticate ourselves to peer`), তাই এখনো `running=false`। EDC-র কেবল ether1-এ লাগালেই এটি নিজে থেকে connect করবে।
- **WAN interface list**-এ যোগ করা হয়েছে (NAT masquerade `out-interface-list=WAN` তখনই কাজ করবে)।

### 2) Default route (main table)
| Route | Gateway | Distance | Comment |
|---|---|---:|---|
| নতুন | `pppoe-out5` | **1** | `MAIN-EDC` |
| পুরোনো (backup) | `pppoe-out1` | 10 | — |
| পুরোনো (backup) | `pppoe-out2` | 11 | — |
| পুরোনো (backup) | `pppoe-out3` | 12 | — |
| পুরোনো (backup) | `pppoe-out4` | 13 | — |

- `pppoe-out5` connect হওয়ার সাথে সাথে distance 1 হওয়ায় **সব ট্রাফিক (router output + LAN users) main table দিয়ে `pppoe-out5`-এ যাবে**।
- `pppoe-out5` ডাউন থাকা অবস্থায় বর্তমানে ইন্টারনেট আগের মতোই `pppoe-out1` (d10 active) দিয়ে চলছে — কোনো downtime তৈরি হয়নি।
- ইউজার `out1/out2/out3` disable করলে সেগুলোর route inactive হবে; শুধু `pppoe-out5` (d1) থাকবে।

### 3) Load balancing বন্ধ
- সব mangle rule **disabled** করা হয়েছে: `*1`, `*2`, `*7`, `*8`, `*9`, `*A`, `*B`, `*C`, `*D`, `*E`, `*F`, `*10` এবং আগে থেকেই disabled `*3`–`*6`, `*11`–`*14`।
- ফলে কোনো connection-mark / routing-mark (PCC) তৈরি হবে না; সব ট্রাফিক শুধু main routing table → `pppoe-out5` (active হলে)।
- পুরোনো routing table `to-wan1`–`to-wan4` ও তাদের route গুলো অবশিষ্ট আছে কিন্তু mangle disabled থাকায় ব্যবহৃত হচ্ছে না।

### 4) DNS
- অপরিবর্তিত: **`1.1.1.1, 8.8.8.8`**।

## যাচাই (বর্তমান অবস্থা, কেবল বদলের আগে)
- `pppoe-out1` running=true, `pppoe-out2` running=true, `pppoe-out3` running=true — আগের মতোই চলছে।
- `pppoe-out4` disabled; `pppoe-out5` **enabled** (running=false, ether1-এ এখনো Boalia কেবল)।
- সব mangle `disabled=true` ✅
- Default main: `pppoe-out5` d1 inactive (কেবল এখনো বসেনি), `pppoe-out1` d10 active → বর্তমান ট্রাফিক out1 দিয়ে যাচ্ছে।
- Ping `1.1.1.1`: 0% loss, ~7 ms ✅
- Backup: `before-out5-single-wan-20261221.backup` (86,261 bytes) — কনফিগ শেষ হওয়ার পর নেওয়া।

## কেবল লাগানোর পর কী হবে / করণীয়
1. Boalia-bazar ONU/কেবল ether1 থেকে খুলে **EDC ISP-র কেবল ether1-এ লাগান**।
2. `pppoe-out5` নিজে থেকেই connect হবে (কয়েক সেকেন্ডের মধ্যে); connected হলে main default d1 active হয়ে সব ট্রাফিক out5-এ যাবে।
3. এরপর `pppoe-out1`, `pppoe-out2`, `pppoe-out3` ম্যানুয়ালি disable করে দিন (আপনি করে দেবেন বলেছেন) — এতে Boalia session-গুলোর retry বন্ধ হবে ও কনফিগ পরিষ্কার থাকবে।
4. চাইলে switch হওয়ার পর একবার চেক করে জানাবেন: out5 connected কিনা, ping/নেট ঠিক আছে কিনা, DNS `1.1.1.1,8.8.8.8` কিনা।

## নোট
- EDC কেবল ether1-এ লাগানোর আগ পর্যন্ত `pppoe-out5` খালি খালি auth-fail log তৈরি করবে (expected)।
- অস্থায়ীভাবে সব পুরোনো state-এ ফিরতে চাইলে: mangle গুলো enable করে `pppoe-out5` route-এর distance বাড়িয়ে/মুছে আগের কনফিগে ফেরা যাবে (চাইলে আগের backup restore করা যাবে)।

*No credentials are stored in this file.*
