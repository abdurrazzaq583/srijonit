# Albashir `50013` — `AlBashirWA` L2TP সরিয়ে `wg-torongo` দিয়ে WhatsApp tunnel

Router: `vpn.torongo.app:50013` · identity `STC1-f977d25d-9690-4a01-a852-a241120a08e0` · RB5009UG+S+ · RouterOS `7.20.7 (long-term)` · API user `albashir`।

## ১. পরিবর্তনের আগে লাইভ অবস্থা (কনফার্মড)

### পুরনো L2TP
- `/interface/l2tp-client`: `AlBashirWA` (`.id=*11`), `connect-to=m-vpn.torongo.app`, `user/password=AlBashirWA`, comment **`AlBashir WA L2TP 30M via Mumbai (m-vpn.torongo.app) 2026-12-11`**।
- ইতিমধ্যে **`disabled=true`, `running=false`** — অর্থাৎ টানেল চলছিল না; `/ppp/active`-ও খালি ছিল।
- এর সাথে ৩৪টি static WA route (`comment=wa-albashir`, `gateway=AlBashirWA`) ছিল — সব **`inactive=true`**।

### নতুন WireGuard (ইতিমধ্যে উপস্থিত ও চলমান)
- `/interface/wireguard`: `wg-torongo` (`.id=*12`), `mtu=1420`, `listen-port=25516`, **`running=true`, `disabled=false`**।
- Peer `peer1`: `endpoint=wg.torongo.app:51820` → `172.105.61.46:51820`, `allowed-address=0.0.0.0/0`, `persistent-keepalive=25s`, `last-handshake=1m20s`, `rx=188 / tx=948`।
- Address: `10.20.0.5/32` on `wg-torongo` (active)।
- **WhatsApp/Meta CIDR-এর ৩৩টি active static route ইতিমধ্যে `gateway=wg-torongo`** (যেমন `31.13.24.0/21`, `31.13.64.0/18`, `157.240.0.0/16`, `185.60.216.0/22` ইত্যাদি)। অর্থাৎ WhatsApp-এর পথ আগেই WG-তে সরে এসেছিল; শুধু পুরনো L2TP-র dead অংশ বাকি ছিল।
- NAT `masquerade out-interface=wg-torongo` (`.id=*19`) বিদ্যমান।
- পুরনো `wa-albashir` filter (`*1B`), NAT (`*8`) ও mangle (`*4`) rule গুলো **`invalid=true`, 0 counter** (নির্দেশিত interface `*10` আর নেই)।

## ২. যা করা হয়েছে

**Backup প্রথমে:** `before-remove-albashirwa-l2tp-50013-2026-12-14`।

| # | পরিবর্তন | বিবরণ |
|---|---|---|
| 1 | L2TP client মুছলাম | `/interface/l2tp-client/remove *11` (`AlBashirWA`) |
| 2 | ৩৪টি dead route মুছলাম | `gateway=AlBashirWA`, `comment=wa-albashir` — সবই আগে থেকে inactive |
| 3 | ৩টি invalid `wa-albashir` rule মুছলাম | filter `*1B`, NAT `*8`, mangle `*4` — সব `invalid=true`, 0 packets |
| 4 | একটি additive mangle rule যোগ করলাম | `*B` `WA-WG MSS clamp via wg-torongo`: `chain=forward action=change-mss new-mss=1360 protocol=tcp tcp-flags=syn out-interface=wg-torongo passthrough=yes` (WG MTU 1420-র জন্য) |

Apply run: **`FAILED_JOBS=0 TOTAL_JOBS=50`** (backup + removals + verification)। কোনো reboot হয়নি।

## ৩. যাচাই (পরিবর্তনের পরে)

| চেক | ফলাফল |
|---|---|
| `/interface/l2tp-client/print detail` | **খালি** — `AlBashirWA` আর নেই |
| `/ip/route/print ?gateway=AlBashirWA` | **খালি** — কোনো orphan route নেই |
| `wg-torongo` | `running=true`, `disabled=false`, IP `10.20.0.5/32` অটুট |
| Peer handshake | `last-handshake=2m22s`, `rx=472 / tx=2952` (বেড়েছে) |
| WhatsApp routes | ৩৩টি static route `gateway=wg-torongo`, সব `active=true` |
| NAT `masquerade out-interface=wg-torongo` (`*19`) | অটুট |
| নতুন MSS rule `*B` | **18 packets / 1,080 bytes** — অর্থাৎ WG দিয়ে TCP ট্রাফিক যাচ্ছে |
| Default route | `0.0.0.0/0 → 192.168.8.1%ether2`, distance 2 — অপরিবর্তিত |
| `Torongo-VPN` SSTP | `running=true`, `vpn.torongo.app:443`, `add-default-route=false` |
| API access | এখনো SSTP tunnel (`10.10.0.14 ↔ 10.10.0.1`) দিয়ে কাজ করছে |
| HotSpot fix rule `*38` | `8,622 packets / 2.9 MB` — অটুট |
| PPPoE / bridge-lan / RADIUS / DHCP | কোনো পরিবর্তন করা হয়নি |

## ৪. এখন WhatsApp কীভাবে যাচ্ছে

HotSpot ক্লায়েন্ট → router → **WhatsApp/Meta CIDR-গুলোর route `wg-torongo`** → `wg.torongo.app:51820` (`172.105.61.46`) → hub → WhatsApp। বাকি সব ট্রাফিক আগের মতো `ether2` (ISP) দিয়ে যায়। Mumbai L2TP (`m-vpn.torongo.app`) আর ব্যবহৃত হচ্ছে না।

> মনে রাখবেন: WhatsApp, Facebook, Instagram একই Meta (AS32934) IP block শেয়ার করে। তাই IP-ভিত্তিক route-এ FB/IG-ও WG দিয়ে যাবে — এটি IP routing-এর সীমাবদ্ধতা, আলাদা করে বদলা হয়নি।

## ৫. Rollback (প্রয়োজনে)

```routeros
/system backup/restore name=before-remove-albashirwa-l2tp-50013-2026-12-14
```

অথবা শুধু নতুন rule-টি সরাতে:

```routeros
/ip/firewall/mangle/remove *B
```

## ৬. নোট
- WireGuard private key, L2TP/RADIUS/SSTP password এই রিপোর্টে লেখা হয়নি (শুধু chat/temp-এ রাখা হয়েছে)।
- ২২:০৩-এ Winbox থেকে RADIUS/hotspot যে পরিবর্তনগুলো হয়েছিল (আগের লগ রিপোর্টে লেখা আছে) সেগুলোর সাথে আমার এই পরিবর্তনের কোনো সম্পর্ক নেই; সব read-only যাচাইয়ের ভিত্তিতে কাজ করা হয়েছে।
