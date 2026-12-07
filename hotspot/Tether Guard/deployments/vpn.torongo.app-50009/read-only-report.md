# Tether Guard (HS-TTL) — read-only report

- **Target:** `vpn.torongo.app:50009` (RouterOS **API**, user `Torongo`)
- **Router:** `Mikroitk1-05b71e65-ddf5-449d-a86e-634cf0849557` · **CCR1009-7G-1C-1S+** · **RouterOS 7.24.6 long-term**
- **Uptime:** 2w 2d 11h
- **Captured:** 2026-12-08 (read-only — **কোনো পরিবর্তন করা হয়নি**)

---

## ১. সংক্ষিপ্ত উত্তর

> **না — এই রাউটারে Tether Guard (HS-TTL) বসানো নেই।**

| চেক | ফল |
|---|---|
| `HS-TTL` comment-যুক্ত firewall filter rule | **0টি** |
| `HS-TTL-HOTSPOT` interface list | **নেই** |
| `/ip firewall mangle`-এ TTL-ভিত্তিক accept/drop (HS-TTL পদ্ধতি) | **0টি** |
| `HS-TTL-BLOCKED` address-list | **নেই** |
| TTL allow/drop whitelist (ttl64 / ttl63 / ttl128 …) | **নেই** |

অর্থাৎ 50013-এ যে পদ্ধতিতে Tether Guard করা হয়েছে (interface-list + TTL allow + tethering drop), 50009-এ **সেটি নেই**।

---

## ২. HotSpot server ইনভেন্টরি (৬টি)

| # | HotSpot server | Interface | Profile | Pool | Invalid |
|---|---|---|---|---|---|
| 1 | `hotspot1` | ether1-bansar | hsprof3 | hs-pool-14 | false |
| 2 | `hs-ether2-saleh` | ether2-saleh | hsprof4 | hs-pool-15 | false |
| 3 | `hs-ether3-jahrany` | ether3-jahrany | hsprof5 | hs-pool-16 | false |
| 4 | `hs-ether4-olt sehzad` | ether4-olt sehzad | hsprof6 | hs-pool-17 | false |
| 5 | `hs-ether5-wave bansar` | ether5-wave bansar | hsprof7 | hs-pool-18 | false |
| 6 | `hs-ether6` | ether6 | hsprof8 | hs-pool-19 | false |

Live অবস্থা: **active session 491**, hotspot host 643, DHCP lease 1,882 — বড় ও চলমান নেটওয়ার্ক।

| Interface | Address | Subnet |
|---|---|---|
| ether1-bansar | 10.101.0.1/21 | 10.101.0.0/21 |
| ether2-saleh | 10.102.0.1/21 | 10.102.0.0/21 |
| ether3-jahrany | 10.103.0.1/21 | 10.103.0.0/21 |
| ether4-olt sehzad | 10.104.0.1/21 | 10.104.0.0/21 |
| ether5-wave bansar | 10.105.0.1/21 | 10.105.0.0/21 |
| ether6 | 10.106.0.1/21 | 10.106.0.0/21 (link down) |

---

## ৩. বদলে যা আছে — "Hotspot_Sharing_Disabled" (mangle পদ্ধতি)

প্রতিটি HotSpot interface-এর জন্য **দুটি করে mangle rule** (মোট ১২টি):

| ধরন | Chain | Action | শর্ত | Comment |
|---|---|---|---|---|
| In | forward | add-src-to-address-list → `Hotspot_Shared_User` (timeout 2m) | `protocol=tcp`, `ttl=less-than:63`, `in-interface=<port>` | `========Hotspot_Sharing_Disabled_In_<port>========` |
| Out | postrouting | change-ttl `set:1` (passthrough) | `out-interface=<port>` | `========Hotspot_Sharing_Disabled_Out_<port>========` |

### Counter (read-only)

| Interface | In-rule (ttl<63) packets | Out-rule (change-ttl) packets |
|---|---|---|
| ether1-bansar | 31,174,633 | 4,125,908,997 |
| ether2-saleh | 22,472,032 | 6,275,747,785 |
| ether3-jahrany | 54,396 | 5,877,441,861 |
| ether4-olt sehzad | 36,057 | 1,537,764,749 |
| ether5-wave bansar | 13,843,259 | 3,925,134,224 |
| ether6 | 0 (link down) | 0 |

সব rule `invalid=false`, `disabled=false` (ether6-এর দুটি ছাড়া বাকি সব চালু)।

---

## ৪. দুটি গুরুত্বপূর্ণ ঘাটতি

### ঘাটতি ১ — `Hotspot_Shared_User` address-list কোনো rule-এ ব্যবহৃত হচ্ছে না

- ওই list-এ এখন ৩টি dynamic entry আছে (10.105.0.65, 10.101.4.168, 10.105.2.160 — 2m timeout)।
- কিন্তু **কোনো filter rule ওই list-কে drop/reject করে না**।
- ফলে "In" অংশটি (ttl<63 শনাক্তকরণ) শুধু হিসাব রাখছে — **কোনো ব্লক করছে না**। এটি অসম্পূর্ণ/নিষ্ক্রিয় অংশ।

### ঘাটতি ২ — আসল ব্লক করছে `change-ttl set:1`, যা crude ও ঝুঁকিপূর্ণ

- `postrouting`-এ ওই interface দিয়ে বের হওয়া **প্রতিটি packet-এর TTL 1** করে দেওয়া হয়।
- সরাসরি-connected client-এর জন্য সমস্যা নেই (সে-ই final destination), কিন্তু client-এর পেছনে **নিজের router/NAT** থাকলে packet এক hop-এ মরে যায় → internet (এমনকি login page) কাজ করে না।
- এটি TTL-whitelist ভিত্তিক নয়, measurement-ভিত্তিক নয় — কোনো counter/verify ছাড়াই সব traffic-এ প্রযোজ্য।

---

## ৫. অন্যান্য পর্যবেক্ষণ (পরিবর্তন করা হয়নি)

| আইটেম | অবস্থা |
|---|---|
| Interface list | `HS-TTL-HOTSPOT` নেই (শুধু `all`, `none`, `dynamic`, `static`) |
| Firewall filter | মোট ১৫টি rule; সবই HotSpot dynamic chain (`hs-input`, `hs-unauth`, `hs-unauth-to`) + RADIUS PoD |
| Mangle | ১২টি Sharing rule + VoiceRoute mark-routing (৩টি active), baki disabled |
| NAT srcnat | একই subnet-এর জন্য **ডুপ্লিকেট masquerade** — `10.101.0.0/21` তিনবার, `10.102.0.0/21` দুইবার + `10.102.0.0/23`; ক্ষতিকর নয়, শুধু অপরিষ্কার |
| অতিরিক্ত subnet | প্রতিটি hotspot interface-এ `192.168.12x.1/24` + DHCP network আছে, কিন্তু **কোনো DHCP server ওই subnet ব্যবহার করছে না** → অব্যবহৃত leftover |
| Hotspot profile | `hsprof1` ও `hsprof2` কোনো server-এ ব্যবহৃত হচ্ছে না (leftover) |
| ether6 | `running=false` → hotspot6, dhcp6 ও ওই port-এর sharing rule সব নিষ্ক্রিয় (0 traffic) |
| RADIUS | সব profile-এ `use-radius=true` (Torongo cloud) |

---

## ৬. উপসংহার

| প্রশ্ন | উত্তর |
|---|---|
| সব HotSpot-এ Tether Guard (HS-TTL) করা আছে? | **না — একটি পোর্টেও নেই** |
| তাহলে tethering ব্লক হচ্ছে কীভাবে? | mangle `change-ttl set:1` (৬টি interface-এর জন্য প্রস্তুত, ৫টি চলমান) |
| সেটি কি HS-TTL-এর সমতুল্য? | **না** — এটি ভিন্ন, অসম্পূর্ণ (address-list enforcement নেই) এবং ঝুঁকিপূর্ণ (NAT-এর পেছনের client-ও ব্লক হয়) |
| কোনো পরিবর্তন করা হয়েছে? | **না — সম্পূর্ণ read-only** |

### সুপারিশ (করতে চাইলে)

1. 50013-এ ব্যবহৃত **HS-TTL স্ট্যান্ডার্ড প্যাটার্ন** এখানে প্রয়োগ করা যাবে — interface-list `HS-TTL-HOTSPOT` + TTL allow (64/128, প্রয়োজন হলে 63/127) + শেষে tethering drop।
2. তারপর পুরনো mangle `change-ttl set:1` জোড়া **disable** করা (ডিলিট নয়, আগে disable + observation)।
3. ডুপ্লিকেট NAT masquerade ও অব্যবহৃত `192.168.12x` subnet পরিষ্কার করা (আলাদা কাজ, ঝুঁকি কম)।

> এই রিপোর্টে কোনো কনফিগারেশন বদলানো হয়নি — শুধু পড়া হয়েছে।
