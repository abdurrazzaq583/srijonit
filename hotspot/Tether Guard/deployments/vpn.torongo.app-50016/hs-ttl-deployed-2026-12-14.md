# Tether Guard (HS-TTL) — HotSpot-only ডিপ্লয়মেন্ট রিপোর্ট

- **তারিখ:** ২০২৬-১২-১৪ ০১:৪০ (router clock Asia/Dubai) · router uptime 1h24m→1h35m
- **ডিভাইস:** RB4011iGS+ · ROS **7.20.8 (long-term)** · `arm`
- **প্রবেশ:** `vpn.torongo.app:50016` (SSTP relay) · API 8728 → relay port
- **স্কোপ:** **শুধু HotSpot** (`ether3` / `hotspot1`) — PPPoE/PPP কিছুই স্পর্শ করা হয়নি
- **ওয়ার্কফ্লো:** read-only অডিট → backup → apply → verify
- **রিবুট:** হয়নি (uptime আগের মতোই চলছে)

---

## ১. স্কোপ যাচাই — PPPoE-তে শূন্য অপারেশন

| আইটেম | লাইভ ফল | আমরা কিছু করেছি? |
|---|---|---|
| `/interface pppoe-client print` | **০টি entry** | ❌ না |
| `/ppp/active print` | **০টি session** | ❌ না |
| `/ppp profile`, `/ppp secret`, `/ppp aaa` | স্পর্শ করা হয়নি | ❌ না |
| `/interface print`-এ PPP-জাতীয় | শুধু `Torongo-VPN` = **sstp-out** (VPN tunnel, PPPoE নয়) | ❌ না — ping ০% loss, অটুট |
| আমাদের সব rule-এ `in-interface` | **`ether3` একমাত্র** | ✅ |

⇒ এই রাউটারে PPPoE সার্ভার/ক্লায়েন্ট **নেই**; একমাত্র PPP-ভিত্তিক জিনিস SSTP VPN টানেল, সেটি অক্ষত (`rx 1.08 MB / tx 7.05 MB`, running=true)।

---

## ২. Step 1 — Read-only রিপোর্ট (apply-এর আগের অবস্থা)

### (ক) ভার্সন ও প্ল্যাটফর্ম
- `7.20.8 (long-term)`, uptime 1h24m, free-memory 968 MB / 1 GB, cpu-load 0%
- ⇒ **ROS 7 পথ** প্রযোজ্য। কিন্তু নিচের পরীক্ষায় দেখা গেল **ROS 7.20.8-এ `mangle action=drop` নেই** (probe করে প্রমাণিত: `!trap: input does not match any value of action`) ⇒ তাই kit-এর `1-ROS7-mangle.rsc`-এর drop লাইন এই ফার্মওয়্যারে চলবে না।

### (খ) HotSpot interface যাচাই (অনুমান নয়, লাইভ)
| চেক | ফল |
|---|---|
| `/ip hotspot print` | `hotspot1` → **`interface=ether3`**, `profile=default`, `proxy-status=running`, `invalid=false`, `addresses-per-mac=20` |
| `ether3` | running=true, MAC `D0:EA:11:87:F8:E9`, rx 1.19 GB / tx 281 MB |
| `ether1` | WAN, running, `192.168.70.197/24` (DHCP) |
| profile `default` | `login-by=mac,http-pap`, `use-radius=true`, `radius-accounting=true` |
| বাকি পোর্ট | ether2, 4–10, sfp-sfpplus1 → **সব down** (খালি) |

### (গ) fast-path / fasttrack / IPv6
| চেক | ফল | অর্থ |
|---|---|---|
| `ipv4-fast-path-active` | **false** (packets 0) | fast-path TTL rule বাইপাস করছে না |
| `ipv4-fasttrack-active` | **false** (packets 0) | fasttrack-ও নেই → সব প্যাকেট rule দেখবে |
| `active-ipv6` | false | IPv4-only forwarding কার্যকর |
| `/ipv6/address` | শুধু `::1/128` + link-local (`fe80::…`) | **কোনো global IPv6 নেই** → IPv6 দিয়ে গার্ড বাইপাসের পথ নেই |
| `disable-ipv6` | **false** | বন্ধ করা হয়নি (নির্দেশ অনুযায়ী) |

### (ঘ) আগের firewall/mangle অবস্থা (সমস্যাটাই এখানে)
| # | chain | match | action | packets | comment |
|---|---|---|---|---|---|
| 1 | prerouting | udp 67,68 (`ether3`) | accept | 0 | `HS-TTL: allow DHCP` |
| 2 | prerouting | ttl=64 | accept | 212 | `HS-TTL: allow TTL 64` |
| 3 | prerouting | ttl=128 | accept | 342 | `HS-TTL: allow TTL 128` |
| 4 | prerouting | ttl=1 | accept | 6 | `HS-TTL: allow TTL 1` |
| 5 | prerouting | ttl=255 | accept | 3 | `HS-TTL: allow TTL 255` |
| — | — | — | **block/drop** | — | **নেই** |

- `/ip/firewall/filter`-এ static rule ছিল না (শুধু hotspot-এর dynamic) → **কোনো TTL প্যাকেট আটকানো হচ্ছিল না**।
- `/ip/firewall/address-list` → **ফাঁকা** (ROS6-এর `HS-TTL-BLOCKED` পদ্ধতি ব্যবহার হচ্ছে না)।
- filter-এ ইউজারের নিজের একটা rule আছে: `Allow Torongo RADIUS PoD` (udp 4799) → **স্পর্শ করা হয়নি**।
- mangle-এ `accept` মানে "এই প্যাকেটের জন্য mangle chain শেষ" — **block নয়**। তাই আগের সেটআপ ছিল **কার্যত নিষ্ক্রিয়**।

### (ঙ) ডিজাইন সিদ্ধান্ত (কেন `connection-mark` পথ)
1. mangle-এ `drop` নেই (প্রমাণিত)।
2. `prerouting` **সব** ক্লায়েন্ট প্যাকেট দেখে — hotspot-এর কোনো chain-decision-এর আগেই। তাই mark এখানে নির্ভরযোগ্য।
3. `connection-mark` **connection object**-এ বসে, তাই দুই দিকের (ক্লায়েন্ট→ইন্টারনেট ও ফেরত) প্যাকেটই একই mark পায় → `filter forward`-এ একটাই drop rule যথেষ্ট।
4. hotspot-এর dynamic jump শুধু `hotspot=!auth` ট্রাফিক ধরে (`hs-unauth`, `hs-unauth-to`); **authorized ক্লায়েন্টের ট্রাফিক normal forward chain দিয়েই যায়** — তাই drop rule সেখানে পৌঁছায়।

---

## ৩. Backup (apply-এর আগে)

| ধরন | নাম |
|---|---|
| Binary backup | `before-ttlguard-hs-50016` **ও** `before-ttlguard-50016` |
| Export (.rsc) | `before-ttlguard-hs-50016` **ও** `before-ttlguard-50016` |
| Apply-এর পরের backup | `post-ttlguard-hs-50016` (binary + .rsc) |

---

## ৪. Step 2 — যা প্রয়োগ করা হয়েছে (additive only)

পুরোনো ৫টি `accept` rule **অক্ষত** রাখা হয়েছে (মুছে ফেলা হয়নি) + ২টি নতুন rule যোগ:

```rsc
# (১) mangle: allow-list-এ না পড়া কানেকশন mark
/ip firewall mangle
add chain=prerouting in-interface=ether3 action=mark-connection \
    new-connection-mark=hs-tether passthrough=no comment="HS-TTL: mark tethered conn"

# (২) filter: marked কানেকশন drop
/ip firewall filter
add chain=forward connection-mark=hs-tether action=drop comment="HS-TTL: tethering block"
```

**কেন এতে TTL-guard হয়:** DHCP + TTL `64/128/1/255` → `accept` (mangle chain শেষ, mark পড়ে না)। বাকি সব (যেমন টিথার করা ডিভাইসের TTL **63/62/127** …) accept-এ পড়ে না → শেষ rule-এ `hs-tether` mark পায় → `filter forward`-এ drop হয়।

---

## ৫. Verify (লাইভ, apply-এর পর)

### (ক) চূড়ান্ত কনফিগ
| chain | match | action | packets | comment |
|---|---|---|---|---|
| prerouting | udp 67,68 | accept | 0 | `HS-TTL: allow DHCP` |
| prerouting | ttl=64 | accept | **785** ↑ | `HS-TTL: allow TTL 64` |
| prerouting | ttl=128 | accept | **1,770** ↑ | `HS-TTL: allow TTL 128` |
| prerouting | ttl=1 | accept | 27 | `HS-TTL: allow TTL 1` |
| prerouting | ttl=255 | accept | 14 | `HS-TTL: allow TTL 255` |
| prerouting | (বাকি সব, `ether3`) | **mark-connection** | 0 | `HS-TTL: mark tethered conn` |
| forward | `connection-mark=hs-tether` | **drop** | 0 | `HS-TTL: tethering block` |

- `ttl64`/`ttl128` কাউন্টার বাড়ছে ⇒ legitimate ক্লায়েন্ট প্যাকেট allow-list-এ পড়ছে (কিছু ভাঙেনি)।
- mark ও drop কাউন্টার **০** ⇒ এই মুহূর্তে কোনো টিথার করা (TTL 63) প্যাকেট নেই, তাই **একটি বৈধ কানেকশনও drop হয়নি**।

### (খ) mark পথ সত্যিই কাজ করে — নিয়ন্ত্রিত পরীক্ষা
অস্থায়ী rule (১৫ সেকেন্ড): `prerouting ether3 protocol=icmp → mark-connection hs-tether`, তারপর রাউটার থেকে ক্লায়েন্ট `10.5.51.253`-এ ping:

| পরীক্ষা | ফল |
|---|---|
| test rule packets | **4** (৪টি ICMP reply mark হয়েছে) |
| `/ip/firewall/connection print` | `10.5.50.1→10.5.51.253 icmp` → **`connection-mark=hs-tether`** ✅ |
| test rule সরানোর পর | mangle-এ শুধু ৬টি `HS-TTL` rule, কোনো leftover নেই |

⇒ `prerouting`-এ mark বসছে এবং `connection-mark` conntrack-এ সংরক্ষিত থাকছে — drop rule-এর ভিত্তি প্রমাণিত।

### (গ) জিরো-ডিসরাপশন প্রমাণ
| চেক | ফল |
|---|---|
| hotspot active session | `85201894` @ `10.5.51.253`, uptime 11m42s, bytes-in **206.2 MB** (বাড়ছে) |
| RADIUS | `radius=true`, session অটুট, re-auth হয়নি |
| VPN tunnel | `Torongo-VPN` running, hub `38.60.235.19` ping **3/3, 0% loss** (~210 ms) |
| address-list | ফাঁকা (কোনো unintended entry নেই) |
| reboot | হয়নি |

---

## ৬. কীভাবে বুঝবেন ব্লক আসলে কাজ করছে

একটা ফোনে **hotspot/tethering share** চালু করে ওই ফোনের পেছনের ডিভাইস দিয়ে ব্রাউজ করুন (DNS resolve হতে পারে, সাইট খুলবে না)। তারপর:

```rsc
/ip firewall mangle print stats where comment~"mark tethered conn"   # packets বাড়বে
/ip firewall filter print stats where comment~"tethering block"      # packets বাড়বে
/ip firewall connection print where connection-mark=hs-tether
```

- mark কাউন্টার বাড়ল = TTL 63 (টিথারড) প্যাকেট ধরা পড়ছে ✅
- drop কাউন্টার বাড়ল = সেগুলো আটকাচ্ছে ✅
- সাধারণ ফোন/ল্যাপটপের `ttl64`/`ttl128` accept কাউন্টার **একইসাথে** বাড়তেই থাকবে = বৈধ ট্রাফিক অক্ষত।

---

## ৭. Rollback (যেকোনো সময়)

```rsc
# শুধু এই দুই rule মুছুন
/ip firewall filter remove [find where comment~"HS-TTL: tethering block"]
/ip firewall mangle remove  [find where comment~"HS-TTL: mark tethered conn"]

# পুরো গার্ড (আগের ৫টি accept সহ) মুছতে চাইলে
/ip firewall filter remove [find where comment~"HS-TTL"]
/ip firewall mangle  remove [find where comment~"HS-TTL"]
/ip firewall address-list remove [find where list="HS-TTL-BLOCKED"]

# সবচেয়ে নিরাপদ: backup ফেরানো (reboot হবে — শেষ উপায়)
/system backup load name=before-ttlguard-hs-50016
```

---

## ৮. সীমাবদ্ধতা (সৎভাবে)

1. এটি **deterrent**, absolute block নয় — কেউ root/`ttl-fix` অ্যাপ দিয়ে TTL ঠিক করে দিলে পার হবে।
2. **VPN/proxy/SSL-tunnel** দিয়ে শেয়ার করলে TTL বদলায় না → ধরা পড়বে না।
3. দ্বিতীয় রাউটার (NAT) দিয়ে শেয়ার করলে TTL কমে → ধরা পড়বে, কিন্তু সে TTL বাড়িয়ে দিলে পার হবে।
4. **IPv6:** এই রাউটারে global IPv6 নেই (শুধু link-local), তাই আলাদা IPv6 rule লাগেনি। ভবিষ্যতে global IPv6 চালু হলে `hop-limit` ভিত্তিক আলাদা rule লাগবে।
5. Walled-garden/bypass করা ডিভাইস (যদি থাকে) TTL rule এড়াতে পারে না — তবে hotspot বাইপাস মানে ইন্টারনেটও পায় না।

---

*সব তথ্য লাইভ API `vpn.torongo.app:50016` থেকে নেওয়া। কোনো password/credential এই ফাইলে নেই।*
