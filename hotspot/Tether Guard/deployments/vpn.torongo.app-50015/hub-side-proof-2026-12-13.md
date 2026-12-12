# Slot 50015 — Hub-side প্রমাণ: relay ঠিক, tunnel-এ reply আসে না

তারিখ: 2026-12-13 · ধরন: read-only diagnosis · Hub: `38.60.235.19` (`vpn.torongo.app`)
Hub identity: **`Torongo-Core-VPN`** · CHR 7.25.3 · uptime 21h34m
(এই ফাইলে বর্ণিত diagnosis-পর্বে কোনো config change করা হয়নি; শুধু `/print` ও `/ping`)

> ⚠️ **আপডেট:** পরে user-এর অনুমোদনে hub-এ fix প্রয়োগ করা হয়েছে এবং
> `60015`/`50015`/`30015` — তিনটাই এখন **OPEN**।
> বিস্তারিত: [`fix-applied-2026-12-13.md`](fix-applied-2026-12-13.md)

## ১. Relay (NAT) — সম্পূর্ণ ঠিক আছে

| NAT id | dst-port | → to-addresses | to-ports | comment | packets |
|---|---|---|---|---|---|
| `*170` | 50015 | `10.10.0.16` | 8728 | `TRG-API-abbasabbas` | 2 |
| `*171` | **60015** | `10.10.0.16` | **8291** | `TRG-WB-abbasabbas` | **60** |
| `*172` | 30015 | `10.10.0.16` | 80 | `TRG-WEB-abbasabbas` | 1 |
| `*166` | 50014 | `10.10.0.15` | 56325 | `TRG-API-Torongo-VPN-10069-1` | 276 |
| `*163` | 50016 | `10.10.0.15` | 56325 | `TRG-API-50006-bw50` | 36 |

⇒ rule গুলো enabled, counter বাড়ছে (SYN ঢুকছে), অর্থাৎ **relay নিজে ভাঙা নয়**।

## ২. PPP — slot 15 প্রভিশন করা আছে

```
/ppp/secret  name=abbasabbas  service=sstp  remote-address=10.10.0.16
              profile=torongo-vpn-profile  comment="Torongo: abbasabbas"
/ppp/active  name=abbasabbas  address=10.10.0.16  caller-id=37.224.164.125
              uptime=38m  encoding=AES256-CBC
```

Hub-এর PPP local-address = `10.10.0.1`; সব ক্লায়েন্ট `10.10.0.3 … 10.10.0.16` পায়।

## ৩. আসল সমস্যা — `10.10.0.16` reply দেয় না

```
/ping 10.10.0.16 count=4   → 100% loss (4/4 timeout)
/ping 10.10.0.15 count=3   → 0% loss, 3–4 ms      (control: স্লট 14/16 এর ডিভাইস)
```

Connection tracking:
```
protocol=icmp src=10.10.0.1 dst=10.10.0.16
orig-packets=4  orig-bytes=224
repl-packets=0  repl-bytes=0    seen-reply=false
```
⇒ প্যাকেট tunnel-এ **যাচ্ছে**, ফিরে **আসছে না**।

Tunnel counter (hub-এর দিক):
```
<sstp-abbasabbas>            rx-byte=30,857   tx-byte=3,706    running
<sstp-Torongo-VPN-10069-1>   rx-byte=62,926,625  tx-byte=2,280,237  running
```
⇒ ক্লায়েন্ট কিছু পাঠাচ্ছে (30 KB), কিন্তু আমাদের পাঠানো কিছু তার কাছ থেকে ফেরত আসছে না।

## ৪. Tunnel বারবার ডিসকানেক্ট হচ্ছে (flapping)

Hub log (`topics=sstp,ppp,info,account`), সবগুলো একই caller `37.224.164.125`:

```
19:22:22  abbasabbas logged out  ... from 37.224.164.125
19:22:27  abbasabbas logged in,  10.10.0.16 from 37.224.164.125
19:27:58  abbasabbas logged out  ...
19:28:48  abbasabbas logged in,  10.10.0.16 ...
19:46:49  abbasabbas logged out  ...
20:15:21  abbasabbas logged in,  10.10.0.16 ...
20:21:26  abbasabbas logged out  ...
20:22:25  abbasabbas logged in,  10.10.0.16 ...   ← এখনো up
```
প্রতি ৫–৩০ মিনিটে logout/login। `last-disconnect-reason=peer-request`।

## ৫. দুর্বোধ্য অসঙ্গতি — ডিভাইসের নিজের IP

ডিভাইসের terminal:
```
1 D 192.168.89.1/32   10.10.0.1   Torongo-VPN
```
RouterOS-এ point-to-point-এ `ADDRESS` = নিজের, `NETWORK` = ওপাশের।
(hub-এ যাচাই: `ADDRESS=10.10.0.1/32 NETWORK=10.10.0.16` ↔ `/ppp/active address=10.10.0.16`)

⇒ ডিভাইস মনে করে তার tunnel IP **`192.168.89.1`**, অথচ hub তাকে দিয়েছে **`10.10.0.16`**।

এই দুটো একই সেশনে একসাথে সত্য হতে পারে না। আর এই অসঙ্গতিই তিনটি relay-এর timeout-এর সরাসরি ব্যাখ্যা:

- relay → dstnat → `10.10.0.16` → ডিভাইস পায়, কিন্তু "এটা আমার IP নয়" ভেবে ফেলে দেয় → reply নেই → **timeout**
- ডিভাইস থেকে ফেরত ট্রাফিকের source `192.168.89.1` → hub-এ route নেই → drop

Hub-এর কোনো pool-এ `192.168.89.0/24` নেই (`torongo-vpn-pool 10.10.0.2-254`, `vpn-pool55 172.16.30.x`, `wa-tun-pool 10.20.0.x`)। অর্থাৎ ডিভাইসটি সম্ভবত **অন্য একটি সার্ভারে** dial করছে, অথবা পুরনো সেশন থেকে বাসি address ধরে আছে।

## ৬. এই দুটো কমান্ডেই নিশ্চিত হবে (ডিভাইসে)

```
/ping vpn.torongo.app count=3
/interface print stats where name="Torongo-VPN"
```

- `ping`-এর output-এ HOST কলামে যে IP দেখাবে → ডিভাইস আসলে **কোথায়** যাচ্ছে।
  - `38.60.235.19` হলে → ঠিক সার্ভারেই আছে, সমস্যা tunnel-এর ভেতরে (আরও গভীরে দেখতে হবে)।
  - অন্য IP হলে → **DNS/connect-to ভুল** → এটাই মূল কারণ।
- `stats`-এ ডিভাইসের tx/rx ≈ `30,857 / 3,706` হলে প্রমাণ হবে এটা হুবহু hub-এর `sstp-abbasabbas` সেশনই।

## ৭. সমাধানের পথ

**A. ডিভাইসের dial ঠিক করা** (সবচেয়ে পরিষ্কার): `connect-to`-তে literal `38.60.235.19` বসানো → ডিভাইস `10.10.0.16` পাবে → তিনটি relay নিজে থেকেই কাজ করবে। কোনো hub-side change লাগবে না।

**B. hub-side (আমার হাতে admin আছে)**: ডিভাইস সত্যিই এই hub-এ থাকলে এবং ভিন্ন IP-তে থাকলে, ওই IP-তে route + NAT add করা যাবে — তবে এটি **নতুন config**, তাই আগে অনুমোদন লাগবে।

**C. flapping কমানো**: একই username (`abbasabbas`) অন্য কোনো ডিভাইস/PC দিয়ে dial করছে কিনা যাচাই — একই secret-এ দ্বিতীয় login হলে প্রথমটি kick হয়, ঠিক এই ধরনের logout/login প্যাটার্ন তৈরি করে।

## ৮. মূল কারণ — প্রমাণিত (2026-12-13, দ্বিতীয় রাউন্ড)

Hub-এর conntrack-এ **live** entry:

```
protocol=udp  src-address=192.168.89.1  src-port=5678
dst-address=255.255.255.255  dst-port=5678  orig-bytes=179
```

`5678/udp` = MikroTik **MNDP** (Neighbor Discovery) broadcast। অর্থাৎ ডিভাইস তার tunnel-এ `192.168.89.1` source দিয়ে প্যাকেট পাঠাচ্ছে।
⇒ **ডিভাইসের tunnel IP নিশ্চিতভাবে `192.168.89.1` — `10.10.0.16` নয়।**

Hub-এর দিক থেকে যাচাই:

```
/ppp/profile torongo-vpn-profile : local-address=10.10.0.1  remote-address=torongo-vpn-pool
/ppp/secret  abbasabbas          : remote-address=10.10.0.16
/ip/pool  : 10.10.0.2-254 · 172.16.30.102-253 · 10.20.0.10-250
/ip/route : কোনো 192.168.89.0/24 নেই
```

⇒ hub `192.168.89.1` কোথাও দেয় না। address-টি **ডিভাইস-সাইড থেকে** আসছে (সম্ভবত client-এর `/ppp/profile` `default-encryption`-এ `remote-address=192.168.89.1` বসানো আছে — যাচাই বাকি)।

Counter মিল — একই সেশন নিশ্চিত:

| | hub `<sstp-abbasabbas>` | ডিভাইস `Torongo-VPN` |
|---|---|---|
| পাঠিয়েছে | rx 39,551 B / 220 pkt | tx 33,341 B / 185 pkt |
| পেয়েছে | tx 3,706 B / 75 pkt | rx 3,478 B / 72 pkt |

ডিভাইসের ৩৩ KB-র প্রায় পুরোটাই MNDP broadcast (179 B × ~186)। অর্থাৎ tunnel দিয়ে দরকারি কিছুই যাচ্চে-আসছে না।

### ফলাফল চেইন

```
relay 60015 → dstnat → 10.10.0.16
            → tunnel এ পৌঁছায়
            → ডিভাইস: "10.10.0.16 আমার IP নয়" → drop
            → কোনো reply নেই
            → Winbox: timeout
```

## ৯. সমাধান

**A. ডিভাইস-সাইড (সঠিক ও স্থায়ী)** — ডিভাইসকে `10.10.0.16` ব্যবহার করানো:

```
/ppp/profile print                       ← default-encryption-এ remote-address আছে কি না দেখুন
/ppp/profile set default-encryption remote-address="" local-address=""
/interface sstp-client disable [find where name="Torongo-VPN"]
/interface sstp-client enable  [find where name="Torongo-VPN"]
```
এরপর `/ip address print`-এ `10.10.0.16` আসবে → তিনটি relay নিজে থেকেই কাজ করবে, hub-এ কিছু বদলাতে হবে না।

**B. hub-সাইড workaround (তাৎক্ষণিক, আমার হাতে admin আছে)** — ডিভাইসের বর্তমান IP-তেই relay ঘুরিয়ে দেওয়া:

```
/ip route add dst-address=192.168.89.1/32 gateway=10.10.0.16 comment="slot15"
/ip firewall nat set [find comment="TRG-API-abbasabbas"] to-addresses=192.168.89.1
/ip firewall nat set [find comment="TRG-WB-abbasabbas"]  to-addresses=192.168.89.1
/ip firewall nat set [find comment="TRG-WEB-abbasabbas"] to-addresses=192.168.89.1
```

সীমাবদ্ধতা: ডিভাইসের IP বদলালে আবার ভাঙবে — তাই A-ই মূল সমাধান, B শুধু তাৎক্ষণিক।

**C. flapping** — একই secret (`abbasabbas`) অন্য ডিভাইস/PC থেকে dial করলে প্রথমটি kick হয়; log-এর ৫–৩০ মিনিটের logout/login প্যাটার্ন সে কারণেও হতে পারে।

## ১০. করা হয়নি

- কোনো write/config change নেই — শুধু `/print`, `/ping`, conntrack পড়া।
- কোনো password এই ফাইলে নেই।
