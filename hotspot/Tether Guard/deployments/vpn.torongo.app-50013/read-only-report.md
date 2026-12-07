# Tether Guard (HS-TTL) — Read-only রিপোর্ট

- **Target:** `vpn.torongo.app:50013` (RouterOS API, user `albashir`)
- **রিপোর্ট সময়:** 2026-12-07, রাউটার সময় 15:03 (Asia/Riyadh, +03:00)
- **পদ্ধতি:** শুধুমাত্র read-only API কমান্ড। কোনো configuration change, backup, reboot বা file upload করা হয়নি।
- **সংক্ষিপ্ত সিদ্ধান্ত:** ⛔ **এই মুহূর্তে "HotSpot-only" Tether Guard প্রয়োগ করা সম্ভব নয়।** কারণ এই রাউটারে HotSpot সার্ভিসই চালু নেই (device-mode ব্লক + slave-interface ভুল), এবং গ্রাহকরা bridge-এর flat LAN-এ আছেন। বিস্তারিত কারণ ও বিকল্প নিচে।

---

## ১. রাউটার পরিচিতি

| আইটেম | মান |
|---|---|
| Identity | `STC1-f977d25d-9690-4a01-a852-a241120a08e0` |
| Board | RB5009UG+S+ |
| RouterOS | **7.20.7 (long-term)** → ROS7 branch |
| Uptime | 3h 35m (রিপোর্টের সময়) |
| Time zone | Asia/Riyadh (+03:00) |
| Admin user | শুধু `albashir` (full) |
| WAN | default route `0.0.0.0/0 → 192.168.8.1` via `ether2` |
| Management/VPN | `Torongo-VPN` ও `wa-albashir` — দুটি SSTP client চালু |

> নোট: এটি 50004-এর CCR2116 hotspot রাউটার নয়। এটি একটি ভিন্ন RB5009 ডিভাইস (Saudi timezone, "STC" identity)।

---

## ২. Interface ও Bridge টপোলজি

| Interface | ধরন | Running | Bridge member | মন্তব্য |
|---|---|---|---|---|
| ether1 | ether | ❌ | না | down |
| ether2 | ether | ✅ | না | WAN uplink (192.168.8.19/24) |
| ether3 | ether | ❌ | ✅ bridge-lan | HotSpot target (কিন্তু slave) |
| ether4 | ether | ❌ | ✅ bridge-lan | HotSpot target (কিন্তু slave) |
| ether5 | ether | ✅ | ✅ bridge-lan | **সব client এখানে** |
| ether6 | ether | ❌ | ✅ bridge-lan | HotSpot target (কিন্তু slave) |
| ether7–8, sfp-sfpplus1 | ether | ❌ | ✅ bridge-lan | unused |
| bridge-lan | bridge | ✅ | — | `use-ip-firewall` default (off) |
| Torongo-VPN / wa-albashir | sstp-out | ✅ | না | VPN tunnel |

**গুরুত্বপূর্ণ:** `ether3`, `ether4`, `ether5`, `ether6` — চারটিই `bridge-lan`-এর **slave port**। Bridge host table-এ ১১টি MAC দেখা যায়, সবই `ether5`/`bridge-lan` দিয়ে। `ether3`, `ether4`, `ether6`-এ কোনো client নেই।

---

## ৩. HotSpot-এর প্রকৃত অবস্থা (মূল ব্লকার)

| HotSpot server | Interface | Profile | Disabled | Invalid | কারণ |
|---|---|---|---|---|---|
| hotspot3 | ether3 | hsprof3 | false | **true** | `inactivated, not allowed by device-mode` |
| hotspot4 | ether4 | hsprof4 | false | **true** | একই |
| hotspot5 | ether5 | hsprof5 | false | **true** | একই |
| hotspot6 | ether6 | hsprof6 | false | **true** | একই |

- `/system/device-mode` → **mode = home, hotspot = false**
- অর্থ: RouterOS নিজেই HotSpot চালানো বন্ধ রেখেছে; কোনো login page, captive portal বা RADIUS accounting হচ্ছে না।
- `/ip/hotspot/active` → **0 session**
- `/ip/hotspot/user` → শুধু `default-trial`
- HotSpot profile-এ `html-directory=hotspot/al-bashir-`, `use-radius=yes` (hsprof3/5) থাকলেও সার্ভার invalid হওয়ায় কিছুই কার্যকর নয়।

### কেন invalid — দ্বিতীয় কারণ
HotSpot server-গুলো `ether3–6` (bridge slave) interface-এ বসানো। এমনকি device-mode ঠিক করলেও bridge slave port-এ HotSpot/DHCP চালানো নির্ভরযোগ্য নয়। RouterOS-এ HotSpot bridge-এর **bridge interface**-এ বসানো উচিত।

---

## ৪. DHCP ও গ্রাহক বাস্তবতা

| DHCP server | Interface | Pool | Invalid | কারণ |
|---|---|---|---|---|
| dhcp-lan | **bridge-lan** | pool-lan (192.168.88.10–254) | false | ✅ সচল |
| dhcp1 | ether3 | hs-pool-4 | **true** | `DHCP server can not run on slave interface!` |
| dhcp2 | ether5 | hs-pool-4 | **true** | একই |
| dhcp3 | ether4 | hs-pool-4 | **true** | একই |
| dhcp4 | ether6 | hs-pool-4 | **true** | একই |

- `ether3–6`-এ `10.5.50.1/22` ("hotspot network") address বসানো আছে, কিন্তু সেই নেটওয়ার্কে কোনো কার্যকর DHCP নেই।
- বর্তমানে **১৭টি bound lease** — সব `dhcp-lan` থেকে `192.168.88.x`।
- ARP: `bridge-lan` ৩৩টি, `ether2` ৩টি।
- অর্থ: গ্রাহক এখন **সাধারণ flat LAN** (`192.168.88.0/24`) হিসেবে IP পাচ্ছেন, HotSpot login ছাড়াই ইন্টারনেট ব্যবহার করছেন।

---

## ৫. Firewall / NAT / Mangle (বর্তমান)

### Mangle
| Chain | Action | Interface | Comment |
|---|---|---|---|
| prerouting | passthrough | — | fasttrack dummy |
| forward | passthrough | — | fasttrack dummy |
| postrouting | passthrough | — | fasttrack dummy |
| forward | change-mss | wa-albashir | mss |

- **কোনো `HS-TTL` rule নেই** → সংঘর্ষ নেই, rollback সহজ।
- `ipv4-fasttrack-active=false`, `ipv4-fast-path-active=false` → mangle rule কার্যকর হওয়ার মতো অবস্থা।

### Filter (input chain)
| Action | Interface list | Protocol | Dst-port | Comment |
|---|---|---|---|---|
| accept | — | udp | 4799 | Allow Torongo RADIUS PoD |
| accept | — | — | — | Allow established/related |
| accept | LAN | — | — | Allow LAN to router |
| drop | WAN | — | — | Drop WAN input |

### NAT (৭টি)
- ২টি `masquerade` — "NAT for Dual WAN"
- ৪টি `masquerade` — "masquerade hotspot network" (10.5.48.0/22-এর জন্য, যদিও ওই নেটওয়ার্ক এখন মৃত)
- ১টি `masquerade` — `out-interface=wa-albashir`

### Address-list
- শুধু `wa_dst_ab` (৩৩ entry) — WhatsApp tunnel routing।

---

## ৬. IPv6

- `disable-ipv6=false`, `forward=true`
- কিন্তু **global IPv6 address নেই**; শুধু loopback ও link-local:
  - `::1/128` (lo), `fe80::/64` (ether1, ether2, bridge-lan, Torongo-VPN, wa-albashir)
- IPv6 filter/mangle-এ শুধু fasttrack dummy rule।
- **সিদ্ধান্ত:** এখন IPv6 TTL guard দরকার নেই। ভবিষ্যতে global IPv6 (DHCPv6/PD) চালু হলে আলাদা IPv6 mangle rule লাগবে।

---

## ৭. PPPoE

- `/interface/pppoe-client` → **0**
- `/ppp/active` → **0**
- `/ppp/secret` → **0**

PPPoE-এর কোনো object নেই; তাই "PPPoE স্পর্শ না করা" শর্তটি স্বয়ংক্রিয়ভাবে রক্ষা পাচ্ছে।

---

## ৮. Tether Guard (ROS7 mangle) — প্রস্তাবিত ruleset

ROS7 branch অনুযায়ী নিয়ম (tag: `HS-TTL:`), target interface পরে বসবে:

```rsc
/ip firewall mangle
add chain=prerouting in-interface=<TARGET> protocol=udp dst-port=67,68 action=accept comment="HS-TTL: DHCP allow"
add chain=prerouting in-interface=<TARGET> ttl=equal:64  action=accept comment="HS-TTL: ttl64 allow"
add chain=prerouting in-interface=<TARGET> ttl=equal:128 action=accept comment="HS-TTL: ttl128 allow"
add chain=prerouting in-interface=<TARGET> ttl=equal:1   action=accept comment="HS-TTL: ttl1 allow"
add chain=prerouting in-interface=<TARGET> ttl=equal:255 action=accept comment="HS-TTL: ttl255 allow"
add chain=prerouting in-interface=<TARGET> action=drop comment="HS-TTL: tethering block"
```

### কিন্তু `<TARGET>` কী হবে — এখানেই সমস্যা

| Target | ফলাফল |
|---|---|
| `ether3`, `ether4`, `ether6` | কোনো client নেই; ভবিষ্যতেও bridged traffic ম্যাচ করবে না |
| `ether5` | Client আছে, কিন্তু bridge slave; **routed traffic-এ `in-interface` হবে `bridge-lan`, `ether5` নয়** → rule ম্যাচ করবে না |
| `bridge-lan` | কাজ করবে, কিন্তু **পুরো LAN** (সব wired client, এমনকি অফিস/ম্যানেজমেন্ট ডিভাইস) TTL filter-এর আওতায় পড়বে — "HotSpot-only" শর্ত ভঙ্গ |

**কারণ:** bridge-এ `use-ip-firewall` বন্ধ (default)। Bridge-এর ভেতরের L2 traffic IP firewall/mangle দেখে না; routed traffic-এ ingress interface হিসেবে `bridge-lan` দেখায়। তাই `in-interface=ether3–6` দিয়ে HotSpot client আলাদা করা যাবে না।

---

## ৯. কেন এখনই apply করা যাবে না

1. **HotSpot নিজেই বন্ধ** — device-mode (`home`, hotspot=false)। HotSpot server invalid, session 0।
2. **device-mode ঠিক করতে reboot + physical access লাগবে** — `/system/device-mode/update hotspot=yes` দিলে ৫ মিনিটের মধ্যে reset/mode button বা cold power cycle দরকার, তারপর ডিভাইস **reboot** করে। এটি "কখনো reboot নয়" শর্তের সরাসরি পরিপন্থী।
3. **HotSpot server/DHCP slave interface-এ** — device-mode ঠিক করলেও `ether3–6`-এ HotSpot/DHCP চলবে না; `bridge-lan`-এ সরাতে হবে। এটি শুধু TTL নয়, টপোলজি পরিবর্তন।
4. **Client-রা flat LAN-এ** — HotSpot login ছাড়াই `192.168.88.x` পাচ্ছেন। TTL guard এখন বসালে হয় কিছুই ধরবে না, নয়তো পুরো LAN প্রভাবিত হবে।
5. **HotSpot session 0** — TTL guard-এর বাস্তব target এখন নেই।

---

## ১০. বিকল্প পথ

| অপশন | কী করতে হবে | ঝুঁকি / ডাউনটাইম | HotSpot-only? |
|---|---|---|---|
| **A. HotSpot ঠিক করে তারপর TTL** (সুপারিশ) | device-mode `hotspot=yes` (physical + reboot) → hotspot server/DHCP `bridge-lan`-এ সরানো → login/RADIUS test → তারপর TTL | reboot + সংক্ষিপ্ত LAN disruption; site-এ physical access দরকার | ✅ হ্যাঁ |
| **B. শুধু ভবিষ্যতের জন্য ether3–6-এ rule** | এখনই ৬টি mangle rule বসানো | এখন কোনো প্রভাব নেই (bridged traffic bypass); ভবিষ্যতেও slave port-এ কাজ করবে না | নামমাত্র |
| **C. bridge-lan-এ TTL** | পুরো LAN-এ ৬টি rule | সব wired client TTL filter-এ; hotspot নেই তাই login-ও নেই | ❌ না |
| **D. এই রাউটার বাদ** | TTL guard 50004-এর HotSpot রাউটারে করুন | এখানে কিছুই বদলাবে না | ✅ (সেখানে) |

**সুপারিশ:** অপশন **A** — কিন্তু এতে reboot ও physical access লাগবে, তাই আপনার স্পষ্ট অনুমোদন ছাড়া করা যাবে না। তাৎক্ষণিক কিছু করতে হলে **D** (এই ডিভাইসে কিছু না করা) সবচেয়ে নিরাপদ।

---

## ১১. Rollback পরিকল্পনা (ভবিষ্যতে apply হলে)

1. Apply-এর আগে: `/system backup save name=before-ttlguard` + `/export file=before-ttlguard`
2. Apply: উপরের ৬টি rule, সব `comment="HS-TTL: ..."`
3. Rollback:
   ```rsc
   /ip firewall mangle
   :foreach i in=[/ip firewall mangle find where comment~"HS-TTL"] do={/ip firewall mangle remove $i}
   ```
4. Verify (খালি আসতে হবে):
   ```rsc
   /ip firewall mangle print where comment~"HS-TTL"
   ```

---

## ১২. সীমাবদ্ধতা (সবসময় প্রযোজ্য)

- Tether Guard একটি **deterrent** — TTL পরিবর্তনকারী tool/rooted device দিয়ে bypass করা সম্ভব।
- IPv6 চালু হলে IPv4 TTL rule কাজ করবে না; আলাদা IPv6 rule লাগবে।
- এটি bandwidth/usage control নয়; শুধু TTL-ভিত্তিক tethering শনাক্তকরণ ও block।

---

## ১৩. সিদ্ধান্ত প্রয়োজন

এখনই কোনো পরিবর্তন করা হয়নি। পরবর্তী ধাপের জন্য আপনার সিদ্ধান্ত দরকার:

1. **A** — device-mode + hotspot fix করে (reboot সহ) TTL guard করব?
2. **B** — শুধু ether3–6-এ ভবিষ্যতের জন্য rule বসাব (এখন অকার্যকর)?
3. **C** — bridge-lan-এ পুরো LAN-এর জন্য TTL guard করব (hotspot-only নয়)?
4. **D** — এই রাউটারে কিছু না করে 50004 hotspot রাউটারে করব?

A বা C choose করলে backup → apply → verify ধাপে এগোব; B choose করলে শুধু rule যোগ করে প্রভাব শূন্য থাকবে; D choose করলে এই ডিভাইসে কোনো পরিবর্তন হবে না।
