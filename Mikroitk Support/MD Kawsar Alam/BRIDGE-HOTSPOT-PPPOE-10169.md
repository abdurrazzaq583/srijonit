# Support Report — Ticket #10169

**Client:** MD KAWSAR ALAM · Phone: 96899289778 (Oman / Muscat)
**Device:** MikroTik hEX S (RB760iGS) · RouterOS **6.49.14 (stable)** · mmips · 4-core
**Identity:** `Room-42d1b7aa-6140-420d-9fb6-d47f58aba265`
**Access used:** RouterOS API `vpn.torongo.app:50029` (user `torongo_room`) — **read-only**, কিছু বদলানো হয়নি
**Date:** 2026-12-21

---

## ১. এখন রাউটারে কী আছে (live)

| Interface | অবস্থা | এখন কী কাজ করছে |
|---|---|---|
| **ether1 wan** | running (up) | WAN — 192.168.0.120/24, gateway 192.168.0.1 (মোডেম/ONU)। এখানেই masquerade NAT। |
| **ether2** | running (up) | **একমাত্র সার্ভিস পোর্ট** — IP 10.10.0.1/24, DHCP server `dhcp1`, **hotspot1** — সব এখানে |
| ether3 | up নেই (link-down, cable নেই) | `ppoe` নামে একটা **PPPoE server** বসানো আছে কিন্তু `invalid=true` |
| ether4 | up নেই (cable নেই) | ফাঁকা |
| ether5 | up নেই (cable নেই) | ফাঁকা (poe-out=auto-on আছে) |

অন্য গুরুত্বপূর্ণ তথ্য:
- **কোনো bridge নেই** (bridge = ০টা)। এখন প্রতিটা পোর্ট আলাদা, isolated।
- Interface list `LAN` একটা ভুল/পুরোনো interface ref (`*7`) ধরে আছে — বাস্তবে ওই পোর্টটা অস্তিত্বহীন, তাই `LAN` list কার্যত ফাঁকা।
- Hotspot RADIUS চালু (`use-radius=true`) — Torongo Cloud (35.154.245.13) + 2 backup। Hotspot user RADIUS থেকে আসে।
- PPPoE-এর AAA (`/ppp aaa`) `use-radius=false` — অর্থাৎ PPPoE এখন **লোকাল `/ppp secret`** থেকে ইউজার নেয়, RADIUS থেকে না।
- PPPoE `ppoe` server-এ `default-profile=default` — এটাই সম্ভবত client-এর ভয়ের "Hotspot user colle PPPoE user" মিক্সআপ।

---

## ২. Client যা চেয়েছে

> "ether2, ether3, ether4, ether5 — সব bridge করে এক জায়গায় আনি। 2/3/4/5 bridge হয়ে এখানে থেকে ৪টা কেবল বেরিয়ে switch দিয়ে যাবে। যেকোনো একটা পোর্টে কেবল দিলে যেন Hotspot **ও** PPPoE — দুই ধরনের ইউজারই net পায়।"

অর্থাৎ: **একটা shared L2 segment (bridge) বানানো, যেখানে hotspot + PPPoE server দুটোই একসাথে চলবে, আর যে কোনো পোর্টে কেবল লাগালেই দুটো সার্ভিস পাওয়া যাবে।**

---

## ৩. সংক্ষিপ্ত উত্তর

### হ্যাঁ — এটা পুরোপুরি করা যায় ✅
কিন্তু একটা লেবেল-নোট: **"Hotspot user collect + PPPoE user collect"** একসাথে হলে দুই সার্ভিস একই L2 সেগমেন্টে চলবে — এটা MikroTik-এ standard ও চলে। তবে একটা সংঘাতের দিক আছে যা জানা দরকার (নিচে §৫)।

### যে কোনো পোর্টে কেবল দিলে hotspot+PPPoE পাবে — হলে **প্রধান শর্ত** হলো সেটা `br-lan`-এর **member** হতে হবে (ether3/4/5 এখনো member না), আর hotspot ও PPPoE **দুটো সার্ভিস `br-lan`-এর উপরে** হতে হবে — এখন দুটোই `ether2`-এর উপর।

---

## ৪. সঠিক কনফিগ (Winbox → New Terminal-এ, এক এক করে)

> **আগে ব্যাকআপ নিন:** `/system backup save name=before-bridge-2026-12-21`
> তবুও ভুল হলে এক ক্লিকে আগের অবস্থায় ফেরা যাবে।

```rsc
# ১) ether2,3,4,5 এক bridge-এ আনা
/interface bridge add name=br-lan protocol-mode=none comment="Hotspot+PPPoE shared LAN"
/interface bridge port add bridge=br-lan interface=ether2
/interface bridge port add bridge=br-lan interface=ether3
/interface bridge port add bridge=br-lan interface=ether4
/interface bridge port add bridge=br-lan interface=ether5

# ২) IP / DHCP / Hotspot / PPPoE — সব ether2 থেকে br-lan-এ সরানো
#    (MikroTik bridge-এ IP সরালে নিচের সার্ভিস/লিস ফেরাতে হবে)
/ip address set [find interface=ether2] interface=br-lan
/ip dhcp-server set [find interface=ether2] interface=br-lan
/ip hotspot set [find interface=ether2] interface=br-lan

# ৩) PPPoE server-টাও br-lan-এর উপরে বসান (আগে ether3-এ ছিল, link-less)
/interface pppoe-server server set [find service-name=ppoe] interface=br-lan

# ৪) NAT-ish/source guard আগের মতোই থাকবে (10.10.0.0/24 masquerade ঠিক আছে)
```

**এই ৪ ধাপ শেষ হলে:** switch না লাগিয়েও যেকোনো একটা পোর্ট (ether2/3/4/5) — **তিনটিই যেকোনো একটা** — তে কেবল দিলেই hotspot ক্লায়েন্ট (10.10.0.x) পাবে এবং PPPoE ক্লায়েন্টও লিংক পাবে।

তারপর ৪টা পোর্ট থেকে ৪টা কেবল switch-এ নিলে, switch-এ যেকোনো পোর্টে কেবল দিলে **একইভাবে hotspot+PPPoE** দুটোই পাওয়া যাবে।

### কারণ এটা কাজ করবে
- bridge সংখ্যা এক হয়ে যায় — ether2/3/4/5 সব br-lan-এ L2 member।
- hotspot ও PPPoE এখন **একই bridge-এর উপর**, তাই কোনো পোর্টেই দুই সার্ভিস reachable।
- DHCP 10.10.0.2–254 pool `br-lan`-এ serve হবে, hotspot-ও same segment-এ।

---

## ৫. ⚠️ যে সংঘাতের দিকে খেয়াল রাখতে হবে (গুরুত্বপূর্ণ)

একই L2 সেগমেন্টে hotspot + PPPoE একসাথে চললে **PPPoE ক্লায়েন্টও hotspot-এর DHCP থেকে IP চাইতে পারে** — ফলে hotspot পোর্টালে আটকে PPPoE login করতে পারবে না। এটাই client-এর আসল দুশ্চিন্তা মনে হচ্ছে ("hotspot all and pppoe net pay")। সমাধান:

1. **সবচেয়ে পরিষ্কার পথ — আলাদা করা:**
   - ether2 (বা একটা পোর্ট) = **শুধু Hotspot** (bridge-এ রাখুন, hotspot br-lan-এ)
   - ether3/4/5 = **শুধু PPPoE** (bridge-এ রাখুন, PPPoE server br-lan-এ)
   - কিন্তু তবু একই L2 হলে PPPoE ক্লায়েন্ট DHCP পাবে। তাই কার্যকর পথ ২।

2. **সবচেয়ে নিরাপদ পথ — DHCP আর PPPoE আলাদা করে, client আলাদা রাখা:**
   - bridge-এ **hotspot ও DHCP**; **PPPoE server আলাদা পোর্টে** (bridge-এর বাইরে) — অর্থাৎ একটা ডেডিকেটেড পোর্ট শুধু PPPoE।
   - কিন্তু client চেয়েছে **সব পোর্টেই দুটো** (switch-এ একসাথে)।

3. **client-এর চাওয়া (সব পোর্টে hotspot+PPPoE একসাথে) সরাসরি করলে:**
   - hotspot-এ `login-by=mac,http-pap` আছে — অর্থাৎ MAC দিয়ে auto-login। নতুন ডিভাইস **hotspot-এ ঢুকে** যাবে; যাবার পর PPPoE চালাতে গেলে hotspot-এর DHCP IP-েটা সেটা হবে "ক্লায়েন্ট-এর **regular** বন্ধু"।
   - PPPoE ডায়াল **PPPoE frame** (ethertype 0x8863/8864) দিয়ে হয় — hotspot-এর HTTP redirect ওটাকে ব্লক করে না, তাই **তাত্ত্বিকভাবে** PPPoE ক্লায়েন্ট PPPoE নিলেও hotspot-এ পা রাখে — কিন্তু এটা নোংরা; দুটো IP/সেশন একসাথে।
   - **তাই recommended:** PPPoE-এর `default-profile=default`-এ `change-tcp-mss=yes` আছে; user ম্যানেজমেন্ট আলাদা করুন। hotspot RADIUS + PPPoE RADIUS-কে (`/ppp aaa use-radius=true`) আলাদা service হিসেবে দিন।

---

## ৬. শেষ কথা (সংক্ষেপে)

- **করা যাবে? → হ্যাঁ** — উপরের §৪-এর নির্দেশ মতো bridge করে দিলেই ether2/3/4/5 ও switch-এ যেকোনো পোর্টে hotspot + PPPoE দুটোই পাওয়া যাবে।
- **এখন কেন হচ্ছে না?** কারণ ether3/4/5 কোনো কিছুই br-lan-এ নেই, bridge-ই নেই, PPPoE server `invalid`, আর hotspot+DHCP শুধু ether2-তে সীমাবদ্ধ।
- **চালানোর আগে:** backup নিন। নাহলে একটি ভুল bridge settings-এ পুরা লাইন ডাউন।
- **বাস্তব সতর্কতা:** একই segment-এ hotspot + PPPoE = DHCP/portal ঝামেলা। দীর্ঘমেয়াদে **hotspot পোর্ট ও PPPoE পোর্ট আলাদা plateau (VLAN বা আলাদা পোর্ট)** রাখা ভালো।
- **PPPoE-এর ইউজার source:** `/ppp aaa use-radius=false` — অর্থাৎ PPPoE ইউজার এখন lok<｜place▁holder▁no▁596｜> secret থেকে; Torongo RADIUS দিয়ে PPPoE চালাতে হলে সেটা `use-radius=true` করতে হবে (এটা আলাদা সিদ্ধান্ত — কনফার্ম করবেন)।

---

## ৭. পরবর্তী ধাপ (আমার পক্ষ থেকে যাচাই-নীতি)

এই রিপোর্ট **read-only**। উপরের পরিবর্তন করতে চাইলে অনুমোদন দিলে আমি API দিয়ে apply করে সাথে সাথে live verify করব:
- `/interface bridge port print`
- `/ip hotspot print`
- `/interface pppoe-server server print`
- `/ip dhcp-server print`
- DHCP lease / hotspot active count

---

### সংযুক্তি (raw)
- `C:\Users\HJ\AppData\Local\opencode-runtime\ros-kawsar\dump1.json`
- `dump2.json`, `dump3.json`, `dump4.json`
- Helper: `probe.ps1` (read-only API collector)
