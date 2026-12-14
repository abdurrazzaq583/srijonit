# Black MikroTik (`vpn.torongo.app:50001`) — walled garden `*` বাদ দেওয়ার পরও সব সাইট slow — কারণ ও সমাধান

- **Target:** `vpn.torongo.app:50001` (API user `black`)
- **Router:** `Blac_Radius1_Branch-2a0201d0-4241-4bc6-ad79-997c49351e6b` · **RB450G** · MIPS 24Kc **680 MHz single core** · 256 MB · RouterOS **7.24 (stable)**
- **Uptime:** 1h37m · **CPU load:** 1–3% · **Temperature:** 52 °C · **Voltage:** 12.3 V
- **Router clock:** `2026-11-19 18:2x` (NTP বন্ধ, ঘড়ি ~২৫ দিন পিছিয়ে — শুধু লগের সময় তাই ভুল দেখায়)
- **ধরন:** প্রথমে **read-only** অডিট; এরপর ইউজারের অনুমোদনে **ধাপ ১ (route distance) APPLIED** — বিস্তারিত §৭-এ।

---

## ১. প্রথমেই: walled garden — আপনার দেওয়া ৬২টি এন্ট্রিই আছে, বাদ দেওয়ার মতো কিছু নেই

`/ip/hotspot/walled-garden/print` লাইভ পড়ে আপনার তালিকার সাথে ১:১ মিলিয়ে দেখা হয়েছে:

| বিষয় | ফল |
|---|---|
| আপনি যে ৬২টি `dst-host` রেখেছেন | **৬২টিই রাউটারে আছে**, `action=allow`, `disabled=false` |
| আপনার তালিকায় নেই কিন্তু রাউটারে আছে | **০টি** |
| আপনার তালিকায় আছে কিন্তু রাউটারে নেই | **০টি** |
| পুরোনো `dst-host=* dst-port=443` (সব সাইট খোলা) | **ইতিমধ্যে মুছে ফেলা হয়েছে** — লগ: `walled-garden remove *112`, `*113` (winbox terminal থেকে) |
| বাকি অতিরিক্ত | শুধু **১টি dynamic** এন্ট্রি `*D3 dst-address=210.4.69.194 action=allow` — এটি RouterOS নিজে তৈরি করে, **ম্যানুয়ালি ডিলিট করা যায় না** (`dynamic=true`) |

অর্থাৎ `*` সরানোর কাজ হয়ে গেছে; এখন walled garden **ঠিক আপনার ৬২ লাইনের তালিকা**। এখানে আর কিছু বাদ দেওয়ার নেই — কিছু বাদ দিলে বরং পেমেন্ট/পোর্টাল ভাঙবে।

> গুরুত্বপূর্ণ: **slow-এর কারণ walled garden নয়।** নিচে লাইভ ডেটায় তিনটি আসল কারণ।

---

## ২. লাইভ প্রমাণ (এই সেশনে মাপা)

### ২.১ সবচেয়ে বড় কারণ — dead WireGuard tunnel-এর ওপর default route (ECMP)

```
/ip/route print
*8000000C  dst=0.0.0.0/0  gateway=wg-torongo     distance=1  active=true  ecmp=true
*8000000D  dst=0.0.0.0/0  gateway=192.168.0.1    distance=1  active=true  ecmp=true  (dhcp)
```

- দুই default route **একই distance=1**, তাই RouterOS **ECMP** করে → প্রায় অর্ধেক connection `wg-torongo`-তে যায়।
- কিন্তু `wg-torongo`-এর handshake **কখনো complete হয় না**:
  ```
  wireguard,info  wg-torongo: [peer4] ... Handshake for peer did not complete after 5 seconds, retrying (try 2)
  ```
  এই লাইনটি **প্রতি ৫ সেকেন্ডে** লগে আসছে (অবিরাম), এবং peer-এ `rx=0`, `tx=167092` — অর্থাৎ আমরা পাঠাচ্ছি, হাব থেকে **কিছুই ফিরছে না**।
- ফলে যে connection-গুলো ওই tunnel-এ hash হয়, সেগুলো **সম্পূর্ণ black-hole** → পেজ অর্ধেক লোড হয়ে আটকে যাওয়া, "সব সাইট slow"।
- রাউটার নিজেই মাপা ping:
  | Target | ফল |
  |---|---|
  | `192.168.0.1` (লোকাল WAN gateway) | 3/3, 0% loss, <1 ms ✅ |
  | `8.8.8.8` | **1/5, 80% loss**, 30 ms |
  | `1.1.1.1` | **0/5, 100% loss** |
  | `192.46.212.67` (RADIUS) | **0/5, 100% loss** |
  | `35.154.245.13` (RADIUS) | **0/5, 100% loss** |
  | `172.105.61.46` (WG hub endpoint) | **0/5, 100% loss** |

### ২.২ RADIUS দুটোই unreachable → কেউ লগইন করতে পারছে না

```
/radius print
*24  address=192.46.212.67  status=connect:Network unreachable   (Torongo RADIUS Linode Primary)
*23  address=35.154.245.13  status=connect:Network unreachable   (Torongo RADIUS Cloud)
```

Hotspot profile: `use-radius=true`, `login-by=mac,http-pap`, `radius-accounting=true`।
লগ (প্রতি কয়েক সেকেন্ডে, প্রতিটি ক্লায়েন্টের জন্য):

```
hotspot,info,debug  A6:8C:4E:27:0C:B4 (10.20.20.254): trying to log in by mac
hotspot,info,debug  A6:8C:4E:27:0C:B4 (10.20.20.254): login failed: RADIUS server is not responding
hotspot,info,debug  46:D1:A0:F2:B6:88 (10.20.20.246): login failed: RADIUS server is not responding
hotspot,info,debug  82:E4:DF:53:47:6A (10.20.20.245): login failed: RADIUS server is not responding
```

- `/ip/hotspot/active` = **০ সেশন** (কেউই লগইন করা নেই)।
- `/ip/hotspot/host` = ৩টি ডিভাইস, সবগুলো `authorized=false` — শুধু walled-garden-এর ভেতরের ডোমেইন পাচ্ছে।
- তাই Users-দের কাছে যা "slow" লাগছে, তার বড় অংশ আসলে **লগইনই হচ্ছে না → walled garden-এর বাইরের সব সাইট বন্ধ/ঝুলে থাকা**।
- RADIUS-এ যাওয়া UDP প্যাকেটগুলোও ওই dead `wg` default route দিয়েই যাচ্ছে (আলাদা route নেই) — তাই §২.১ ঠিক হলে RADIUS আবার কাজ করার সম্ভাবনা বেশি।

### ২.৩ Fair-share নেই — per-user queue বসছে না

```
/ip/hotspot/profile  install-hotspot-queue=false
/ip/hotspot/user/profile  tp_100M_500M rate-limit=100M/500M
                          tp_50M_50M   rate-limit=50M/50M
/queue/simple print   শুধু ১টি dynamic queue: <pppoe-123> 10M/10M   (hotspot-এর কোনো queue নেই)
```

- `install-hotspot-queue=false` → RADIUS/user-profile-এর rate-limit **কোনো queue-তে বসছে না**।
- ফলে লগইন হলেও **একজন ইউজার পুরো লাইন খেয়ে নিতে পারে**, বাকিরা ০.৫–১ Mbps পায় → "সব সাইট slow"।
- `addresses-per-mac=2` (profile) — একটি ডিভাইস ২টার বেশি IP নিলে host block হয়।

### ২.৪ RB450G-এর সীমা (দ্বিতীয় স্তরের কারণ)

```
/system resource   cpu=MIPS 24Kc 680MHz  cpu-count=1  cpu-load=1
/ip/settings       allow-fast-path=true  ipv4-fasttrack-active=false  ipv4-fasttrack-packets=0
```

- fasttrack **একবারও চালু হয়নি** (`packets=0`) — সব packet firewall/mangle/queue দিয়ে full path-এ যায়।
- এই হার্ডওয়্যারে full-processing-এ ব্যবহারিক সিলিং ~৬০–৯০ Mbps; ১০০+ ডিভাইসে লোড বাড়লেই slow।
- (fasttrack চালু করলে per-user queue আর HS-TTL mangle bypass হবে — তাই এখনই সুপারিশ করছি না।)

### ২.৫ ছোট কিন্তু লক্ষণীয়

```
/ip/firewall/mangle  *5  chain=prerouting action=drop in-interface=ether3   "HS-TTL: block tethered"
                      packets=65   (ttl!=64/128 হলে drop)
/ip/dns              servers=8.8.8.8,1.1.1.1  allow-remote-requests=true  cache-used=77/2048
/system ntp client   enabled=false  → ঘড়ি ২৫ দিন পিছিয়ে
NAT                  *1 masquerade (blanket) 5021 packets — কাজ করছে; বাকি ১২টি 0 packets
```

- HS-TTL drop শুধু `ether3`-এ, ৬৫টি packet — বড় প্রভাব নয়। তবে **router mode-এ বসানো TL-WR840N**-এর পেছনের ক্লায়েন্টের TTL 63 হয়ে এলে তারা পুরোই block হবে (double-NAT থাকলে)।
- DNS ঠিক আছে, কিন্তু DNS query-ও একই broken default route দিয়ে যায়।

---

## ৩. কারণের অগ্রাধিকার (এক নজরে)

| # | কারণ | প্রমাণ | প্রভাব |
|---|---|---|---|
| ১ | `wg-torongo` dead + একই distance-এ **ECMP default route** | handshake fail প্রতি ৫ সে, peer `rx=0`, ping 80–100% loss | **সবচেয়ে বড়** — random page stall/slow |
| ২ | **RADIUS দুটোই unreachable** + `use-radius=true`, লোকাল fallback নেই | `status=connect:Network unreachable`, log "login failed: RADIUS server is not responding", active=0 | লগইনই হচ্ছে না → internet নেই |
| ৩ | `install-hotspot-queue=false` → rate-limit বসছে না | queue simple-এ শুধু PPPoE queue | লগইনের পরেও একজন পুরো লাইন খায় |
| ৪ | RB450G 680 MHz single core + fasttrack inactive | `ipv4-fasttrack-active=false` | throughput ceiling ~৬০–৯০ Mbps |
| ৫ | walled garden-এ `*` ছিল | এখন নেই — আপনার ৬২টি rule-ই আছে | **এখন আর কারণ নয়** |

---

## ৪. প্রস্তাবিত সমাধান (অনুমোদন সাপেক্ষে, backup সহ)

### ধাপ ০ — backup (বাধ্যতামূলক)
```
/system backup save name=pre-wg-route-fix-2026-12-14
/export file=pre-wg-route-fix-2026-12-14
```

### ধাপ ১ — dead WG default route নিষ্ক্রিয় করা (সবচেয়ে বেশি লাভ, revert সহজ)
বর্তমান `*8000000C` (gateway=wg-torongo, distance=1) — এটি ডিলিট নয়, শুধু distance বাড়ানো:
```
/ip route set *8000000C distance=5
```
- ফলে real WAN (`192.168.0.1`, distance=1) একমাত্র active default থাকবে; WG tunnel পরে ঠিক হলে distance কমিয়ে আবার ব্যবহার করা যাবে।
- বিকল্প (चाहলে): `check-gateway=ping` — কিন্তু distance বাড়ানোই পরিষ্কার ও ঝুঁকিহীন।
- **rollback:** `/ip route set *8000000C distance=1`

### ধাপ ২ — যাচাই
```
/ping 8.8.8.8 count=10          → 0% loss আশা করছি
/ping 192.46.212.67 count=5     → RADIUS ফিরে আসা উচিত
/ip hotspot active print        → ক্লায়েন্ট লগইন শুরু হবে
/ip radius print                → status আর "Network unreachable" থাকবে না
```

### ধাপ ৩ — fair-share ফেরানো (ধাপ ২ সফল হলে)
```
/ip hotspot profile set *0 install-hotspot-queue=yes
```
- এরপর প্রতিটি লগইন করা ইউজার/user-profile-এর `rate-limit` (100M/500M বা 50M/50M) অনুযায়ী queue বসবে।
- **rollback:** `/ip hotspot profile set *0 install-hotspot-queue=no`

### ধাপ ৪ — RADIUS এখনো না এলে (fallback, additive)
- দরকার হলে `default-trial` প্রোফাইলে একটি লোকাল hotspot user যোগ করে (আপনার দেওয়া ইউজারনেম/পাসওয়ার্ডে) ক্লায়েন্টদের সাময়িকভাবে অনলাইন রাখা যাবে — **আপনার সম্মতি ছাড়া করব না**।

### যা করব না
- `wg-torongo` interface/peer ডিলিট নয় (পরে ঠিক হলে আবার ব্যবহার হবে)।
- `*1` blanket masquerade, HS-TTL mangle, walled garden — স্পর্শ নয়।
- reboot নয়।

---

## ৫. অনুমান বনাম মাপা তথ্য

**মাপা (নিশ্চিত):** ৬২/৬২ walled-garden মিল, `*` নিষ্ক্রিয়/মুছে ফেলা, `wg` handshake fail প্রতি ৫ সে, peer `rx=0`, দুই default route ecmp distance=1, RADIUS দুইটির status unreachable, ০ active user, log-এ "RADIUS server is not responding", `install-hotspot-queue=false`, fasttrack inactive, ping loss ৮০–১০০%।

**অনুমান (যাচাই বাকি):** RADIUS unreachable-এর মূল কারণ ওই ECMP/dead-WG route (আলাদা route না থাকায় RADIUS প্যাকেটও একই path-এ যায়) — ধাপ ১ প্রয়োগের পর ping/status দিয়ে নিশ্চিত হবে। এছাড়া WAN-এর নিজের দিকেও (ISP) কিছু loss থাকতে পারে; route fix-এর পর আবার মাপা দরকার।

---

## ৬. রোলব্যাক সারসংক্ষেপ

| পরিবর্তন | Rollback |
|---|---|
| `/ip route set *8000000C distance=5` | `/ip route set *8000000C distance=1` |
| `/ip hotspot profile set *0 install-hotspot-queue=yes` | `... install-hotspot-queue=no` |
| কোনো পরিবর্তনই হয়নি (এই রিপোর্ট) | কিছু করার নেই |

Backup: `/system/backup/save name=pre-wg-route-fix-2026-12-14` (ধাপ ০ চালালে)।

---

## ৭. APPLIED + VERIFIED (শুধু ধাপ ১ — dead WG default route)

**ইউজারের অনুমোদন:** “শুধু route fix apply করো”।

### ৭.১ Backup (আগে)
```
/system backup save name=pre-wg-route-fix-2026-12-14     → OK
/export file=pre-wg-route-fix-2026-12-14                → OK
```
> রাউটারের ঘড়ি ২০২৬-১১-১৯ থাকায় backup ফাইলে তারিখ ওইভাবে দেখাবে; নামে 2026-12-14 রাখা হয়েছে।

### ৭.২ পরিবর্তন (একটি মাত্র, revertable)
```
/ip route set *8000000C distance=5        # আগে distance=1 (wg-torongo default, ecmp)
```

### ৭.৩ Before → After (লাইভ মাপা)

| পরিমাপ | আগে | পরে |
|---|---|---|
| default route | `wg-torongo` **distance=1, active, ecmp** + WAN distance=1 | `wg-torongo` **distance=5, inactive**; WAN distance=1 একমাত্র active |
| `ping 8.8.8.8` | **1/5 (80% loss)** | **10/10 (0% loss)**, 30 ms |
| `ping 1.1.1.1` | **0/5 (100% loss)** | **5/5 (0% loss)**, 6 ms |
| `ping 192.46.212.67` (RADIUS primary) | **0/5**, status `connect:Network unreachable` | **5/5**, 50 ms, status **পরিষ্কার (খালি)** |
| `/ip/hotspot/active` | **০** | **১** (`A6:8C:4E:27:0C:B4`, `authorized=true`) |
| Hotspot লগ | `login failed: RADIUS server is not responding` | `logged in` ✅ (RADIUS উত্তর দিচ্ছে) |
| Client traffic | — | established TCP:443 থেকে `57.144.86.3`; NAT counter 5021→5106 packets |
| Walled garden | ৬২ static + ১ dynamic | **অপরিবর্তিত** (৬২ static + ১ dynamic) |
| `wg-torongo` | handshake fail, rx=0 | **অপরিবর্তিত** (এখনো rx=0) — শুধু route থেকে সরানো হয়েছে, ডিলিট নয় |

### ৭.৪ এখনো বাকি (এই পরিবর্তনের বাইরে)

1. **RADIUS secondary `35.154.245.13` এখনো dead** — ping 100% loss, `status=connect:Network unreachable`। primary কাজ করছে, তাই লগইন হচ্ছে। (এই সার্ভারটি 50016-এও dead ছিল।)
2. **২টি ক্লায়েন্ট** (`46:D1:A0:F2:B6:88`, `82:E4:DF:53:47:6A`) এখন সুন্দরভাবে deny হচ্ছে — লগ: `User "..." was not found or is unauthorized` → এরা RADIUS/ইউজার ডেটাবেসে নেই (একাউন্ট সমস্যা, কনফিগ সমস্যা নয়)।
3. `install-hotspot-queue=false` — per-user rate-limit এখনো বসছে না (ধাপ ৩, অনুমোদিত হলে)।
4. `wg-torongo` tunnel নিজে এখনো dead — হাবের পাশে peer/endpoint ঠিক করতে হবে; ঠিক হলে `distance=1` করে আবার ব্যবহার করা যাবে।
5. NTP বন্ধ, ঘড়ি ~২৫ দিন পিছিয়ে — লগের সময় ভুল দেখায়।

### ৭.৫ Rollback
```
/ip route set *8000000C distance=1
```
(অথবা `/system backup load name=pre-wg-route-fix-2026-12-14` — শুধু প্রয়োজন হলে।)
