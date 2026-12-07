# Tether Guard (HS-TTL) — Deployment Result

- **Target:** `vpn.torongo.app:50013` (RouterOS API, user `albashir`)
- **Router:** `STC1-f977d25d-9690-4a01-a852-a241120a08e0` · RB5009UG+S+ · RouterOS **7.20.7 long-term**
- **Applied:** 2026-12-07, রাউটার সময় ~15:05–15:10 (Asia/Riyadh, +03:00)
- **User decision:** Option **B** — শুধু `ether3–6`-এ rule, hotspot-only রাখা হবে
- **Result:** **APPLIED** — ৬টি filter rule + `HS-TTL-HOTSPOT` interface list সক্রিয়, `invalid=false`, কোনো reboot নেই।
- **কার্যকারিতা:** ⚠️ **বর্তমানে বাস্তব ট্রাফিকে কার্যকর নয়** (নিচে ব্যাখ্যা) — এটি Option B-এর প্রত্যাশিত ফল।

---

## ১. নিরাপত্তা ক্রম

| ধাপ | ফলাফল |
|---|---|
| Read-only রিপোর্ট | সম্পন্ন → `read-only-report.md` |
| Backup | `/system backup save name=before-ttlguard` ✅ |
| Export | `/export file=before-ttlguard` ✅ |
| Apply | ৬টি filter rule + interface list ✅ |
| Verify | rule order, `invalid`, counters, ping, hotspot/DHCP/PPP ✅ |

### Backup ফাইল (রাউটারে সংরক্ষিত)

| ফাইল | আকার |
|---|---|
| `before-ttlguard.backup` | 49,481 B |
| `before-ttlguard.rsc` | 11,761 B |

---

## ২. একটি গুরুত্বপূর্ণ deviation (কেন mangle নয়)

প্রথমে ROS7 mangle দিয়ে ৫টি `accept` rule যোগ করা হয়েছিল, কিন্তু ৬ষ্ঠ `drop` rule-এ error:

```
input does not match any value of action
```

`/console/inspect` completion যাচাই করে দেখা যায় — এই **RouterOS 7.20.7**-এ mangle action list-এ `drop` **নেই** (accept, jump, return, log, passthrough, add-*-to-address-list, sniff-*, mark-*, change-*, clear-df, fasttrack-connection, route, set-priority, strip-ipv4-options আছে; `drop` নেই)।

তাই:
1. প্রথম attempt-এর ৫টি অসম্পূর্ণ mangle accept rule **সরিয়ে ফেলা হয়েছে** (বর্তমানে mangle-এ কোনো `HS-TTL` নেই; মোট mangle rule আগের মতোই ৪টি)।
2. একই নীতিমালা **`/ip/firewall/filter`**-এ `ttl` match দিয়ে প্রয়োগ করা হয়েছে — filter-এ `ttl=equal:` সমর্থিত এবং `drop` কাজ করে।
3. `HS-TTL-HOTSPOT` interface list রাখা হয়েছে (ether3, ether4, ether5, ether6)।

> এটি একটি version-specific সীমাবদ্ধতা, কোনো configuration conflict নয়।

---

## ৩. প্রয়োগকৃত rules (৬টি)

সব rule `in-interface-list=HS-TTL-HOTSPOT`-এ সীমাবদ্ধ, comment prefix `HS-TTL:`।

| # | ID | Chain | Action | Match | Comment | Invalid |
|---|---|---|---|---|---|---|
| 1 | `*25` | input | accept | `udp dst-port=67,68` | `HS-TTL: DHCP allow` | false |
| 2 | `*26` | forward | accept | `ttl=equal:64` | `HS-TTL: ttl64 allow` | false |
| 3 | `*27` | forward | accept | `ttl=equal:128` | `HS-TTL: ttl128 allow` | false |
| 4 | `*28` | forward | accept | `ttl=equal:1` | `HS-TTL: ttl1 allow` | false |
| 5 | `*29` | forward | accept | `ttl=equal:255` | `HS-TTL: ttl255 allow` | false |
| 6 | `*2A` | forward | **drop** | (বাকি সব) | `HS-TTL: tethering block` | false |

### Interface list

`HS-TTL-HOTSPOT` → `ether3`, `ether4`, `ether5`, `ether6` (৪টি member, সব enabled)।

### Rule order (গুরুত্বপূর্ণ)

```
forward:  ttl64 → ttl128 → ttl1 → ttl255 → DROP
          ↓
          Allow forward established/related
          Allow LAN to WAN
          wa-albashir allow
          Drop other forward
```

TTL rule-গুলো **প্রথম forward rule-এর আগে** বসানো হয়েছে, তাই এগুলো আগে evaluate হয়। `Allow LAN to WAN` (`*11`) অক্ষত আছে এবং packet counter বাড়ছে (`12006 → 12054`, ৬ সেকেন্ডে) — অর্থাৎ LAN client-দের ইন্টারনেট স্বাভাবিক।

---

## ৪. Verification ফলাফল

| যাচাই | ফলাফল |
|---|---|
| ৬টি `HS-TTL` filter rule | ✅ উপস্থিত, সব `invalid=false` |
| mangle-এ `HS-TTL` | ✅ ০টি (residue নেই) |
| `HS-TTL-HOTSPOT` member | ✅ ৪টি (ether3–6), disabled=false |
| Rule order | ✅ TTL rules প্রথম forward rule-এর আগে |
| `Allow LAN to WAN` (*11) | ✅ সক্রিয়, packets বাড়ছে |
| Internet (router ping 8.8.8.8) | ✅ 3/3 received, ~85–106 ms |
| Uptime | ✅ 3h53m (reboot হয়নি) |
| HotSpot server | unchanged — `hotspot3/4/5/6` এখনও `invalid=true` |
| DHCP | unchanged — `dhcp-lan` সচল; `dhcp1–4` এখনও invalid |
| PPPoE / PPP | unchanged — active 0, secrets 0, pppoe-client 0 |
| NAT / address-list | unchanged — NAT 7, `wa_dst_ab` 33 |
| DHCP lease / ARP | ১৭ lease; ARP bridge-lan ৩৫, ether2 ২ |

### Counter status

৬টি `HS-TTL` rule-এর packets/bytes সব **0**। এর কারণ নিচে।

---

## ৫. কেন এখন কার্যকর নয় (Option B-এর প্রত্যাশিত সীমা)

- `ether3–6` — চারটিই `bridge-lan`-এর **slave port**।
- `bridge-lan`-এ `use-ip-firewall` বন্ধ (default)।
- ফলে bridge-এর ভেতরের L2 traffic IP firewall/filter **দেখে না**; routed traffic-এ ingress interface হয় `bridge-lan`, `ether5`/`ether3` নয়।
- তাই `in-interface-list=HS-TTL-HOTSPOT` (ether3–6) কোনো packet-এ match করছে না — counters 0।
- বর্তমান গ্রাহকরাও `ether5` → `bridge-lan` path-এ flat LAN (`192.168.88.x`) ব্যবহার করছেন, HotSpot নয়।

**অর্থ:** rules সঠিকভাবে বসানো আছে, কিন্তু বর্তমান bridge টপোলজিতে এগুলো কোনো ট্রাফিক ফিল্টার করছে না। ভবিষ্যতে hotspot সঠিকভাবে চালু হলে এই design পুনর্বিবেচনা করতে হবে।

### কার্যকর করার বিকল্প (ভবিষ্যতে)

1. HotSpot `bridge-lan`-এ চালু করে `in-interface=bridge-lan` ব্যবহার করা — কিন্তু তখন পুরো LAN প্রভাবিত হবে।
2. `in-bridge-port-list=HS-TTL-HOTSPOT` ব্যবহার করা (RouterOS সমর্থন করলে) — bridge port অনুযায়ী সীমাবদ্ধ রাখা যাবে।
3. `use-ip-firewall=yes` চালু করা — সুপারিশ করা হয় না (সম্পূর্ণ bridge traffic firewall-এ যাবে, performance/risk)।

---

## ৬. সীমাবদ্ধতা (সবসময় প্রযোজ্য)

- Tether Guard একটি **deterrent** — TTL পরিবর্তনকারী tool, rooted device বা custom firmware দিয়ে bypass করা সম্ভব।
- IPv6: এই রাউটারে এখন শুধু link-local (`fe80::/64`) ও loopback; **global IPv6 নেই**। ভবিষ্যতে IPv6 চালু হলে আলাদা `ipv6 firewall` rule লাগবে — IPv4 TTL rule IPv6-এ কাজ করবে না।
- এটি bandwidth/usage control নয়; শুধু TTL-ভিত্তিক tethering শনাক্তকরণ/block।

---

## ৭. Rollback

প্রস্তুত script: `rollback-hs-ttl-50013.rsc`

```rsc
/ip firewall filter
:foreach i in=[/ip firewall filter find where comment~"HS-TTL"] do={/ip firewall filter remove $i}

/ip firewall mangle
:foreach i in=[/ip firewall mangle find where comment~"HS-TTL"] do={/ip firewall mangle remove $i}

/interface/list/member
:foreach i in=[/interface/list/member find where list="HS-TTL-HOTSPOT"] do={/interface/list/member remove $i}

/interface/list
:foreach i in=[/interface/list find where name="HS-TTL-HOTSPOT"] do={/interface/list remove $i}
```

- Rollback-এ reboot লাগে না।
- Hotspot / DHCP / PPPoE / NAT / RADIUS স্পর্শ করে না।
- শেষ উপায় হিসেবে `before-ttlguard.backup` restore করা যাবে, কিন্তু backup load **reboot** করে — শুধু প্রয়োজন হলে।

---

## ৮. সংক্ষেপে

- ✅ Backup নেওয়া হয়েছে, ৬টি `HS-TTL` filter rule + interface list বসানো হয়েছে, verify করা হয়েছে।
- ✅ কোনো reboot নেই; HotSpot/DHCP/PPPoE/NAT/RADIUS অপরিবর্তিত; ইন্টারনেট সচল।
- ⚠️ বর্তমান bridge টপোলজির কারণে rules কার্যত নিষ্ক্রিয় (counters 0) — Option B অনুযায়ী এটি জানা ও মেনে নেওয়া হয়েছে।
- 🔁 Rollback script প্রস্তুত; ভবিষ্যতে hotspot সঠিকভাবে চালু হলে rule placement পুনর্বিবেচনা করতে হবে।
