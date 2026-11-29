# Tether Guard (HS-TTL) — reusable kit

MikroTik hotspot-এ **TTL allow-list** দিয়ে tethering (মোবাইলের net share) ব্লক করার সেটআপ।
এই কিট দিয়ে **যেকোনো** MikroTik রাউটারে একই জিনিস বসানো যাবে।

---

## ১. এই বিষয়টার নাম

| প্রেক্ষাপট | নাম |
|---|---|
| সঠিক টেকনিক্যাল নাম | **TTL-based anti-tethering** / **TTL allow-list filter** |
| MikroTik কমিউনিটিতে প্রচলিত নাম | **TTL filter** / **TTL mangle rule** / **"block tethering with TTL"** |
| আমাদের নিজের নাম (এই প্রজেক্টে) | **Tether Guard (HS-TTL)** — `HS` = HotSpot |

কেন এই নাম: আমরা TTL **blacklist** করি না, বরং **allow-list** করি — শুধু `64 / 128 / 1 / 255`
TTL-এর প্যাকেট যেতে দিই, বাকি সব drop। রাউটারের পেছনে ফোন/রাউটার থাকলে TTL এক কমে
(64 → 63) যায়, তাই সেটা allow-list-এ পড়ে না এবং ব্লক হয়।

> সৎ কথা: এটা **deterrent**, absolute block নয়। কেউ `ttl-fix` / `nmap` root app দিয়ে
> TTL ঠিক করে দিলে এটা bypass হবে — কোনো রাউটার-সাইড TTL rule-ই সেটা আটকাতে পারে না।
> Water-tight চাইলে **Hotspot `addresses-per-mac=1`** + RADIUS/session limit + per-user
> speed limit — এই তিনটার সাথে কম্বো করতে হয়।

---

## ২. কোন ফাইল কখন

| ফাইল | কখন |
|---|---|
| `1-ROS7-mangle.rsc` | রাউটার **RouterOS 7.x** (mangle `drop` সাপোর্ট করে) |
| `2-ROS6-chain-list.rsc` | রাউটার **RouterOS 6.x** (mangle-এ `drop` নেই, filter-এর TTL ভাঙা) |
| `3-remove.rsc` | যেকোনো ভার্সন — guard পুরো সরিয়ে ফেলে |
| `WINBOX-GUIDE.md` | GUI দিয়ে হাতে বসাতে চাইলে (মেনু, ট্যাব, ফিল্ড, ক্রম) |

---

## ৩. ব্যবহারের নিয়ম (৩ ধাপ)

```
1)  /system backup save name=before-ttlguard
2)  /interface print                       <- hotspot interface-এর নাম নাও
3)  /import file-name=1-ROS7-mangle.rsc    <- আগে ফাইলে HOTSPOT-IF নাম বসাও
```

টার্মিনালে সরাসরি পেস্ট করলে `HOTSPOT-IF` শব্দটা নিজের interface নাম দিয়ে **replace** করো —
যেমন `VLAN_55_HOTSPORT`, `bridge-hotspot`, `hs_vlan`, `ether5`।

> একই রাউটারে একাধিক hotspot interface থাকলে প্রতিটার জন্য ব্লকটা আলাদা করে চালাও,
> অথবা `in-interface=<X>` এর বদলে `in-interface-list=<লিস্ট>` ব্যবহার করো।

---

## ৪. রুল-সেট (মূল লজিক)

```
DHCP (udp 67,68)  -> accept
TTL 64            -> accept
TTL 128           -> accept
TTL 1             -> accept   (IGMP/SSDP)
TTL 255           -> accept   (mDNS)
বাকি সব            -> DROP
```

ROS 6-এ DROP করার উপায় ভিন্ন (কারণ ওই build-এ `mangle action=drop` নেই):

```
prerouting in=<hs>  -> jump HS-TTL-CHECK
HS-TTL-CHECK: already-blocked  -> return
              DHCP             -> return
              64/128/1/255     -> return
              বাকি সব           -> src যোগ করো HS-TTL-BLOCKED (5m)
filter forward in=<hs> src-address-list=HS-TTL-BLOCKED -> drop
```

---

## ৫. যাচাই

```
/ip firewall mangle print where comment~"HS-TTL"
/ip firewall address-list print where list="HS-TTL-BLOCKED"
```

- `ttl64 allow` এর packet **বাড়ছে** = কাজ করছে
- `DROP` / blocked list **খালি** = কোনো বৈধ ইউজার পড়েনি
- blocked list-এ IP উঠছে = ওই ক্লায়েন্ট share করছে

---

## ৬. ফেরানো (rollback)

```
/import file-name=3-remove.rsc
```

শেষ উপায়: Winbox → Files → `before-ttlguard.backup` → Restore (reboot হবে)।

---

## ৭. এই কিট যেসব রাউটারে ইতিমধ্যে বসানো আছে

| রাউটার | ROS | Interface | পথ |
|---|---|---|---|
| `50003` | 6.49.19 | `VLAN-55-Hotspot` | chain + address-list |
| `50002` | 7.24.4 | `VLAN_55_HOTSPORT` | mangle |
| `50007` | 7.24.2 | `LAN_5/Hotspot` | mangle (interface down) |
| `50006` | 6.49.18 | `hs_vlan` | chain + address-list |

বিস্তারিত লগ: `C:\Users\HJ\RADIUS-LOCK1\README.md` সেকশন ৭, এবং `torongo.log` (`tg-*`)।
অটোমেশন স্ক্রিপ্ট: `tg-apply2.php`, `tg-fix-ros6.php`, `tg-status.php`, `tg-remove-all.php`।
