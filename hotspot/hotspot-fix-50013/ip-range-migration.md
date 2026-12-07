# HotSpot IP Range Migration — প্রতি পোর্টে ৮,০০০+ IP

- **Target:** `vpn.torongo.app:50013` (API user `albashir`)
- **Router:** `STC1-f977d25d-9690-4a01-a852-a241120a08e0` · **RB5009UG+S+** · RouterOS **7.20.7 long-term**
- **সময়:** 2026-12-07 (Asia/Riyadh, +03:00)
- **ফলাফল:** ✅ **সফল** — চারটি HotSpot server এখন আলাদা `/19` subnet-এ, প্রতি পোর্টে **৮,১৮১ usable IP**
- **Backup (router-এ):** `before-iprange-5000.backup` (52,297 B) · `before-iprange-5000.rsc` (14,256 B)

---

## ১. কেন `/19` — `/20` নয়

| CIDR | মোট IP | Usable | ৫,০০০ চাহিদা |
|---|---|---|---|
| `/20` | 4,096 | 4,094 | ❌ কম |
| **`/19`** | 8,192 | **8,181** | ✅ যথেষ্ট |

চারটি `/19` একসাথে **`10.50.0.0/17`** ব্লকে বসানো হয়েছে। এই ব্লক আগে সম্পূর্ণ free ছিল — `10.5.48.0/22`, `10.10.0.0/24`, `10.20.0.0/24`, `192.168.88.0/24`, `192.168.8.0/24` — কোনো overlap নেই।

---

## ২. নতুন IP পরিকল্পনা

| Server | Interface | Subnet | Gateway | Pool | Pool range | Usable |
|---|---|---|---|---|---|---|
| **hotspot3** | ether3 | `10.50.0.0/19` | `10.50.0.1` | `hs-pool-3` | `10.50.0.10 – 10.50.31.254` | 8,181 |
| **hotspot4** | ether4 | `10.50.32.0/19` | `10.50.32.1` | `hs-pool-4` | `10.50.32.10 – 10.50.63.254` | 8,181 |
| **hotspot5** | ether5 | `10.50.64.0/19` | `10.50.64.1` | `hs-pool-5` | `10.50.64.10 – 10.50.95.254` | 8,181 |
| **hotspot6** | ether6 | `10.50.96.0/19` | `10.50.96.1` | `hs-pool-6` | `10.50.96.10 – 10.50.127.254` | 8,181 |

---

## ৩. পুরনো → নতুন (পরিবর্তনের তালিকা)

| আইটেম | আগে | এখন |
|---|---|---|
| Interface address | `10.5.48.1/24` … `10.5.51.1/24` | `10.50.0.1/19`, `10.50.32.1/19`, `10.50.64.1/19`, `10.50.96.1/19` |
| Pool range | `10.5.48.10-10.5.48.254` (২৪৫ IP) | `10.50.0.10-10.50.31.254` (৮,১৮১ IP) |
| DHCP network | `10.5.48.0/24` … `10.5.51.0/24` | `10.50.0.0/19` … `10.50.96.0/19` |
| Hotspot profile `hotspot-address` | `10.5.48.1` / `10.5.49.1` / `10.5.50.1` / `10.5.51.1` | `10.50.0.1` / `10.50.32.1` / `10.50.64.1` / `10.50.96.1` |
| NAT masquerade src (`*4`,`*5`,`*6`,`*7`) | `10.5.48.0/22` | `10.50.0.0/17` |

> Pool, DHCP server ও hotspot server-এর নাম (`hs-pool-3..6`, `dhcp1..4`, `hotspot3..6`) অপরিবর্তিত — শুধু range/address বদলেছে।

---

## ৪. যেসব পুরনো state পরিষ্কার করা হয়েছে

- ২৫টি DHCP lease (dhcp1–dhcp4) মুছে দেওয়া হয়েছে → client নতুন subnet-এ IP নেবে।
- ১টি hotspot active session ও ৬টি hotspot host entry মুছে দেওয়া হয়েছে।
- পুরনো `10.5.49.x` host entry-গুলো (stale) আলাদাভাবে মুছে দেওয়া হয়েছে।

---

## ৫. Verification (apply-এর পর router থেকে পড়া)

```
/ip address
10.50.0.1/19   ether3   valid
10.50.32.1/19  ether4   valid
10.50.64.1/19  ether5   valid
10.50.96.1/19  ether6   valid

/ip pool
hs-pool-3  10.50.0.10-10.50.31.254
hs-pool-4  10.50.32.10-10.50.63.254
hs-pool-5  10.50.64.10-10.50.95.254
hs-pool-6  10.50.96.10-10.50.127.254

/ip hotspot
hotspot3  ether3  hs-pool-3  hsprof3  invalid=false
hotspot4  ether4  hs-pool-4  hsprof4  invalid=false
hotspot5  ether5  hs-pool-5  hsprof5  invalid=false
hotspot6  ether6  hs-pool-6  hsprof6  invalid=false

/ip firewall nat  (srcnat masquerade)
*4 *5 *6 *7  src=10.50.0.0/17  "masquerade hotspot network"
```

**Live client test (ether4):** DHCP lease → `10.50.63.254` (ArcherAX12), hotspot active session → `10.50.63.252`, traffic **in 2.9 MB / out 388 KB** — অর্থাৎ নতুন range-এ internet কাজ করছে। Router ping `8.8.8.8` → 3/3 reply।

---

## ৬. TTL issue — কারণ ও সমাধান (সম্পন্ন)

Measurement counter (IP migration-এর আগে):

| Counter | Packets |
|---|---|
| `TMP-ALL` | 218,929 |
| `TMP-EQ63` | **218,844** |
| `TMP-EQ64` | **0** |
| `TMP-EQ127` | 53 |
| `TMP-EQ128` | 0 |
| `HS-TTL: tethering block` (drop) | 3,177 |

অর্থাৎ **সব client-এর TTL = 63** — `STC-5G` AP (`ArcherAX12`, MAC `EC:B9:31:ED:51:AC`) এক ধাপ NAT করছে। প্রমাণ:

- `dhcp3`-এ ArcherAX12 নিজেই DHCP client হিসেবে `10.50.63.254` নিয়েছে।
- hotspot host-এ `192.168.0.239` (AP-র নিজের LAN subnet) দেখা গেছে।

এ কারণে `ttl64` / `ttl128` allow rule কখনো match করত না → `tethering block` সব drop করত।

### প্রয়োগ করা সমাধান (Option B)

`HS-TTL` chain-এ দুটি নতুন allow rule যোগ করা হয়েছে, temporary measurement/allow rule (৭টি `TMP-*`) সরানো হয়েছে:

```
forward chain order:
  ttl64 allow → ttl128 allow → ttl1 allow → ttl255 allow
  → ttl63 allow  (নতুন, *56)
  → ttl127 allow (নতুন, *57)
  → tethering block (drop)
```

**Live verification (৬০ সেকেন্ড):**

| Counter | আগে | ৬০s পরে |
|---|---|---|
| `ttl63 allow` | — | **4,429** ↑ |
| `tethering block` (drop) | 3,177 | **3,177** (স্থির — নতুন drop নেই) |
| hotspot active | 1 | 2 |
| total bytes-in | 18.5 MB | 23.8 MB ↑ |

Router ping `8.8.8.8` → 3/3 reply। Internet স্বাভাবিক, Tether Guard সক্রিয়।

### পরিণতি

| পরিস্থিতি | TTL | ফল |
|---|---|---|
| AP-র পেছনের normal client | 63 | ✅ allow |
| সরাসরি লাগানো client | 64 | ✅ allow |
| Windows-এর পেছনের client | 127 | ✅ allow |
| সরাসরি Windows | 128 | ✅ allow |
| **client-এর পেছনে আরও একটি ডিভাইস (tethering)** | 62 / 126 | ❌ **drop** |

> ভবিষ্যতে ArcherAX12-কে **AP/Bridge mode**-এ আনা হলে client TTL = 64 হবে; তখন `ttl63`/`ttl127` allow rule সরিয়ে আরও কঠোর (64-only) Tether Guard দেওয়া যাবে।

---

## ৭. Rollback

Router-এ সংরক্ষিত:

```
/system backup load name=before-iprange-5000
```

অথবা `/export` ফাইল `before-iprange-5000.rsc` থেকে পুরনো `10.5.x` কনফিগ ফিরিয়ে আনা যাবে।

---

## ৮. সতর্কতা

- `dhcp1` (ether3), `dhcp2` (ether5), `dhcp4` (ether6) এখনো `invalid=true` — কারণ ওই পোর্টগুলোতে **link/cable down**। কেবল `dhcp3` (ether4) চালু। কেবল লাগালে বাকিগুলো আপনাআপনি valid হবে (address/pool/network সব প্রস্তুত)।
- IP range বদলানোর কারণে সব client-কে **Wi-Fi reconnect** করতে হবে নতুন IP পেতে।

---

## ৯. HotSpot `address-pool` → `none` (পরিবর্তন)

WinBox-এ `Hotspot → Servers`-এ `Address Pool` কলামে `hs-pool-3..6` দেখাচ্ছিল। যেহেতু IP বিলি করে আলাদা DHCP server (`dhcp1–4`), HotSpot-এর নিজের pool রিডান্ড্যান্ট — তাই চারটি server-এ সেটি `none` করা হয়েছে।

| Server | আগে | এখন |
|---|---|---|
| hotspot3 | `hs-pool-3` | **`none`** |
| hotspot4 | `hs-pool-4` | **`none`** |
| hotspot5 | `hs-pool-5` | **`none`** |
| hotspot6 | `hs-pool-6` | **`none`** |

### অক্ষত (কিছুই মুছেনি)

- `hs-pool-3..6` — চারটি pool আগের মতোই আছে (`10.50.0.0/19` … `10.50.96.0/19`)
- `dhcp1–4` — DHCP server-গুলো আগের মতোই ওই pool ব্যবহার করছে
- HotSpot profile-এর `hotspot-address`, DHCP network, NAT masquerade — সব অপরিবর্তিত
- `HS-TTL` Tether Guard rule (ttl63/127 allow সহ) — অপরিবর্তিত

### Verification

```
/ip hotspot print
hotspot3  ether3  pool=none  invalid=false
hotspot4  ether4  pool=none  invalid=false
hotspot5  ether5  pool=none  invalid=false
hotspot6  ether6  pool=none  invalid=false

/ip dhcp-server lease print   (ether4)
10.50.63.237 … 10.50.63.254  → নতুন lease এখনো আসছে (DHCP ঠিক আছে)
hotspot active → 2 session, traffic চলছে
```

> **নিয়ম:** `address-pool=none` কাজ করে **কেবল** যখন ওই interface-এ DHCP server চালু থাকে। DHCP server disable করলে বা pool ডিলিট করলে client IP পাবে না — login page-ই আসবে না।

**Backup (router-এ):** `before-hs-pool-none.backup`
