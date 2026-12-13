# Tether Guard (HS-TTL) অডিট — `vpn.torongo.app:50016`

- **তারিখ:** ২০২৬-১২-১৪ ০১:১৫ (router clock Asia/Dubai), router uptime 1h12m
- **ডিভাইস:** RB4011iGS+ · ROS **7.20.8 (long-term)** · tunnel `10.10.0.17/32`
- **প্রবেশ:** `vpn.torongo.app:50016` → `sumon` (relay অটুট)
- **ধরন:** read-only অডিট + ২টি অস্থায়ী probe (add করে সাথে সাথে remove; শেষে config আগের অবস্থায়)
- **প্রশ্ন:** "Tether Guard (HS-TTL) ঠিকভাবে করা হয়েছে কি?"

---

## ১. রায় (এক লাইনে)

> ❌ **না — ঠিকভাবে করা হয়নি। রাউটারে শুধু ৫টি `accept` rule আছে, ব্লক করার `drop` rule নেই। ফলে TTL 63 (tethered) প্যাকেট এখন হুবহু স্বাভাবিকভাবে যাচ্ছে — guard কার্যত নিষ্ক্রিয়।**

| অংশ | প্রত্যাশিত (কিট অনুযায়ী) | 50016-এ বাস্তবে |
|---|---|---|
| DHCP allow | ✅ | ✅ আছে (`mangle prerouting`, udp 67,68) |
| TTL 64 allow | ✅ | ✅ আছে |
| TTL 128 allow | ✅ | ✅ আছে |
| TTL 1 allow | ✅ | ✅ আছে |
| TTL 255 allow | ✅ | ✅ আছে |
| **DROP (tethering block)** | ✅ | ❌ **নেই** — mangle-এ `drop` action-ই নেই |
| `HS-TTL-BLOCKED` address-list (ROS6 পদ্ধতি) | দরকার নেই | খালি (ঠিক আছে) |
| filter-এ TTL ভিত্তিক drop (ROS7 পদ্ধতি) | ✅ হওয়া উচিত | ❌ নেই — filter-এ কোনো static rule নেই |

**গুরুত্বপূর্ণ:** ৫টি rule-ই **`/ip/firewall/mangle` → `chain=prerouting`**-এ, `in-interface=ether3`। mangle-এ `accept` মানে "এই প্যাকেটকে **পরের mangle rule** গুলো আর দেখো না" — এটি **block করে না**। তাই drop না থাকলে এই ৫টি rule শুধু নিজেদের মধ্যে ঘুরে return করে, কোনো ট্রাফিক আটকায় না।

---

## ২. লাইভ প্রমাণ (`/ip/firewall/mangle print detail`)

| # | chain | in-interface | match | action | packets | bytes | comment |
|---|---|---|---|---|---|---|---|
| 1 | prerouting | ether3 | udp 67,68 | accept | 38 | 12,678 | `HS-TTL: allow DHCP` |
| 2 | prerouting | ether3 | `ttl=equal:64` | accept | **37,394** | 10.2 MB | `HS-TTL: allow TTL 64` |
| 3 | prerouting | ether3 | `ttl=equal:128` | accept | **700,792** | 904.8 MB | `HS-TTL: allow TTL 128` |
| 4 | prerouting | ether3 | `ttl=equal:1` | accept | 840 | 2.4 MB | `HS-TTL: allow TTL 1` |
| 5 | prerouting | ether3 | `ttl=equal:255` | accept | 309 | 32.4 KB | `HS-TTL: allow TTL 255` |
| 6 | — | — | — | **drop** | — | — | **নেই** |

- কাউন্টার বাড়ছে — মানে rule গুলো ট্রাফিক **দেখছে**, কিন্তু কিছু **আটকাচ্ছে না**।
- `/ip/firewall/address-list print` → পুরো ফাঁকা (কোনো `HS-TTL-BLOCKED` entry নেই — ROS6 পদ্ধতি এখানে ব্যবহার হচ্ছে না)।
- `/ip/firewall/filter print` → **কোনো static rule নেই**; শুধু hotspot-এর নিজের dynamic rule (`hs-unauth`, `hs-auth`, `hs-input` ইত্যাদি)।
- comment-এর ভাষা কিটের মতো নয় (`allow TTL 64` বনাম কিটের `ttl64 allow`) → **Winbox-এ হাতে বানানো, এবং drop বসানোর আগেই থেমে গেছে**।

---

## ৩. কেন drop বসেনি — পরীক্ষা করে প্রমাণ

### (ক) mangle-এ `drop` action নেই (পরীক্ষিত, ROS 7.20.8)
```
/ip firewall mangle add chain=prerouting action=drop in-interface=ether3 disabled=yes
→ !trap: input does not match any value of action
```
⇒ **RouterOS 7.20.8-এ mangle `action=drop` নেই।** (ঠিক একই জিনিস 50013-এ 7.20.7-এ পাওয়া গিয়েছিল।)
⇒ তাই কিটের `1-ROS7-mangle.rsc`-এর শেষ লাইনটা এই ভার্সনে **চলবেই না** — README-র "ROS 7.x mangle drop সাপোর্ট করে" দাবিটা 7.20.x-এ ভুল।

### (খ) filter-এ TTL match + drop কাজ করে (পরীক্ষিত)
```
/ip firewall filter add chain=forward action=drop in-interface=ether3 ttl=equal:63 disabled=yes
→ OK, .id পেয়েছে (ttl=equal:63 সাপোর্টেড)
```
Probe rule-টা সাথে সাথে **remove** করা হয়েছে — এখন filter আবার আগের অবস্থায় (কোনো `HS-TTL` rule নেই)।

### (গ) অন্য যা দরকার ছিল, তা ঠিক আছে
| চেক | ফল | মানে |
|---|---|---|
| `/ip settings` → `ipv4-fast-path-active` | **false** (packets 0) | fast-path mangle বাইপাস করছে না |
| `ipv4-fasttrack-active` | **false** (packets 0) | fasttrack-ও নেই → TTL rule সব প্যাকেট দেখবে |
| `active-ipv6` | **false** | IPv6 দিয়ে guard বাইপাস করার সুযোগ নেই |
| hotspot interface | `ether3` (rules-এও ether3) | ইন্টারফেস ঠিক আছে |

---

## ৪. এই মুহূর্তে ঝুঁকি কী

1. **tethered ফোন/রাউটার এখনই পার হবে।** ফোনের পেছনের ডিভাইসের প্যাকেট TTL 63 নিয়ে আসবে → কোনো rule-ই ম্যাচ করবে না → শুধু `ether3`-তে ঢুকে NAT হয়ে বেরিয়ে যাবে।
2. **নিরাপত্তার ভ্রম:** Winbox-এ `HS-TTL: allow ...` rule গুলো দেখে "guard চালু আছে" মনে হয় — বাস্তবে কিছুই আটকায় না। এটাই সবচেয়ে বড় ঝুঁকি।
3. Mangle-এর ৫টি `accept` rule ক্ষতিকর নয়, কিন্তু **অপ্রয়োজনীয়** — ভবিষ্যতে অন্য mangle rule যোগ করলে এগুলো সেগুলোকে বাইপাস করাবে (accept = ওই প্যাকেটের জন্য mangle chain শেষ)।

---

## ৫. ঠিক করার সঠিক উপায় (এই রাউটারে যা কাজ করবে)

**mangle নয় — `filter`-এ `chain=forward` + `ttl` match।** এই রাউটারে এটাই একমাত্র কার্যকর পথ (mangle drop নেই)।

```rsc
# ১) আগে backup
/system backup save name=before-ttlguard-50016

# ২) TTL allow-list + block (filter, forward chain, hotspot interface ether3)
/ip firewall filter
add chain=forward action=accept in-interface=ether3 ttl=equal:64  comment="HS-TTL: ttl64 allow"
add chain=forward action=accept in-interface=ether3 ttl=equal:128 comment="HS-TTL: ttl128 allow"
add chain=forward action=accept in-interface=ether3 ttl=equal:1   comment="HS-TTL: ttl1 allow"
add chain=forward action=accept in-interface=ether3 ttl=equal:255 comment="HS-TTL: ttl255 allow"
add chain=forward action=drop   in-interface=ether3               comment="HS-TTL: tethering block"
```

নোট:
- **ক্রম গুরুত্বপূর্ণ:** ৪টি `accept` আগে, `drop` সবার শেষে। Winbox-এ যোগ করলে নিচে-নিচে যাবে — ঠিকই থাকবে। পরে অন্য কোনো `HS-TTL` rule-এর নিচে যাওয়া উচিত **নয়**।
- **DHCP-এর জন্য আলাদা rule লাগবে না** — DHCP ক্লায়েন্ট→সার্ভার ট্রাফিক `forward` দিয়ে যায় না, `input` দিয়ে যায়। (50013-এ `forward`-এ যে DHCP accept rule বসানো হয়েছিল, সেটিও কার্যত no-op ছিল।)
- hotspot-এর dynamic rule (`hs-unauth`/`hs-auth`) সবার উপরে থাকে; লগইনের আগে ওগুলোই ক্লায়েন্টকে আটকায়, লগইনের পর আমাদের TTL rule কাজ করবে। **পোর্টাল/লগইন ভাঙবে না।**
- আগের ৫টি mangle `accept` rule **মুছে ফেলা ভালো** (একই comment prefix `HS-TTL`), নইলে ভবিষ্যতে বিভ্রান্তি ও mangle-bypass হবে। মুছলে এই ৫টি লাইন:
  ```rsc
  /ip firewall mangle remove [find where comment~"HS-TTL"]
  ```

### প্রয়োগের পর যাচাই
```rsc
/ip firewall filter print where comment~"HS-TTL"
/ip firewall filter print stats where comment~"HS-TTL: tethering block"
```
- `ttl64 allow` ও `ttl128 allow`-এর **packets বাড়বে** (স্বাভাবিক ফোন/ল্যাপটপ)।
- `tethering block`-এর packets **০ থাকবে** = কোনো বৈধ ইউজার পড়েনি।
- একটা ফোন দিয়ে **hotspot share** চালু করে দেখুন: ওই ডিভাইসের ইন্টারনেট বন্ধ হবে (DNS resolve হতে পারে, কিন্তু ওয়েবসাইট/অ্যাপ খুলবে না) এবং block rule-এর packet বাড়বে।

### রোলব্যাক
```rsc
/ip firewall filter remove [find where comment~"HS-TTL"]
/system backup load name=before-ttlguard-50016      # দরকার হলে (reboot হবে)
```

---

## ৬. যেসব সীমাবদ্ধতা মেনে নিতে হবে (কিটের README-ও বলছে)

- এটি **deterrent**, absolute block নয় — কেউ `ttl-fix`/root app দিয়ে TTL ঠিক করে দিলে bypass হবে।
- দ্বিতীয় **রাউটার** (NAT) দিয়ে শেয়ার করলে TTL কমে যায় → ধরা পড়বে; কিন্তু ওই রাউটারের মালিক TTL বাড়িয়ে দিলে পার হবে।
- **SSL/HTTPS VPN বা proxy** দিয়ে শেয়ার করলে TTL একই থাকে → ধরা পড়বে না।
- ১ ইউজার ২ ডিভাইসে লগইন — এটি আলাদা সমস্যা (`use-radius=yes` + RADIUS device-limit), TTL guard এর সাথে সম্পর্ক নেই।

---

## ৭. সাথে সংশ্লিষ্ট যা দেখা গেল (অপরিবর্তিত, শুধু তথ্য)

| বিষয় | অবস্থা |
|---|---|
| hotspot সেশন | ২টি — user `85201894` (`10.5.51.252` Windows, `10.5.51.253` Android), দুটোই `radius=true` |
| `ether3` | running, `dhcp1 invalid=false`, ট্রাফিক চলছে |
| `torongo-vpn` | running, hub ping 0% loss |
| probe | ২টি অস্থায়ী rule যোগ করে **সাথে সাথে মুছে ফেলা হয়েছে**; এখন mangle-এ ৫টি, filter-এ ০টি `HS-TTL` rule |

---

*সব তথ্য লাইভ API `vpn.torongo.app:50016` থেকে। কোনো password এই ফাইলে নেই।*
