# এক PON ফাইবারে hotspot (VLAN 600) + PPPoE (VLAN 700) — রিপোর্ট ও ধাপ

তারিখ: ২০২৬-১২-১২ · MikroTik RB1100AHx2 (6.49.24) · OLT V-SOL **V1601E04-DP** (EPON, 4 PON + 8 GE)
প্রশ্ন: "ether3 → OLT এক পোর্ট, ether4 → OLT GE4; কিন্তু OLT থেকে বাইরে **একটাই ফাইবার** দিয়ে বেরোবে — এভাবে করা যাবে? এখন কী করতে হবে?"

---

## ১. রায় (সংক্ষেপে)

| প্রশ্ন | উত্তর |
|---|---|
| একটাই PON ফাইবারে দুই সার্ভিস যাবে? | ✅ **হ্যাঁ** — এটাই EPON/GPON-এর স্বাভাবিক মাল্টি-সার্ভিস ডিজাইন |
| ফাইবারে দুই VLAN মিশে যাবে? | ❌ **না** — ফাইবারে ফ্রেম যায় **LLID/EPON এনক্যাপসুলেশনে**, VLAN ট্যাগ ভেতরে থাকে; প্রতিটি ONU শুধু তার নির্ধারিত VLAN নেয় |
| OLT-এ কী বদলাতে হবে? | VLAN **700** = `Tag` on **GE4 + PON পোর্ট**, আর `GE6`-এ **700 = Forbidden** |
| সবচেয়ে বড় ভুল কী হতে পারে? | VLAN 700-কে **GE6-এ** বা VLAN 600-কে **GE4-এ** ট্যাগ করা → দুই সার্ভিসের ট্রাফিক এক পোর্ট থেকে আরেকটায় ঢুকে পড়বে (hotspot গ্রাহক PPPoE ব্রডকাস্ট দেখবে, ব্যান্ডউইথ নষ্ট) |
| Loop হবে? | **না**, যদি VLAN গুলো দুই আপলিংকে **আলাদা (disjoint)** থাকে — লাইভে যাচাই: MikroTik-এ **bridge = 0** |
| ব্যান্ডউইথ? | ⚠️ OLT-এর পরে **একটাই PON ১ Gbps** দুই সার্ভিস ভাগ করবে (আগের "আলাদা ১ Gbps" শুধু OLT পর্যন্ত) |

---

## ২. টপোলজি — এখন যা হবে

```
                    ┌──────────── OLT V1601E04-DP ────────────┐
MikroTik ether3 ──GE6┤ VLAN 99 (tag)  ← OLT mgmt             │
  VLAN 99+600       │ VLAN 600 (tag) ← hotspot1 10.5.61.1/22 │
                    │                                          │
MikroTik ether4 ──GE4┤ VLAN 700 (tag) ← PPPoE   10.6.0.1/22  │
  VLAN 700          │                                          │
                    └───────────────┬──────────────────────────┘
                                    │  PON1 (একটাই ফাইবার)
                              ┌─────┴─────┐
                              │  Splitter │
                              └──┬──┬──┬──┘
                    ONU-A ────────┘  │  └──────── ONU-C
                  VLAN 600 untag     │        VLAN 700 untag
                  (hotspot)     ONU-B┘        (PPPoE)
                              VLAN 600 untag
                              (hotspot)
```

**মূল কথা:** দুই রাউটার-পোর্ট আলাদা, কিন্তু **বাইরের ফাইবার একটাই**। OLT ভেতরে VLAN অনুযায়ী আলাদা রাখে; ONU-তে গিয়ে প্রতিটি গ্রাহক তার নিজের VLAN **untagged** পায়।

---

## ৩. লাইভ অবস্থা (এই মুহূর্তে মাপা)

| আইটেম | ফল |
|---|---|
| `bridge` | **০টি** (loop-এর সুযোগ নেই) ✅ |
| `hs_vlan600` @ ether3 | running ✅ |
| `vlan99-olt` @ ether3 | running ✅ |
| `pppoe_vlan700` @ ether4 | running ✅ |
| `ether3` ট্রাফিক (১০ সে.) | rx **512 kbps** / tx **7327 kbps** |
| `ether4` ট্রাফিক (১০ সে.) | rx **0.8 kbps** / tx **0** (১ প্যাকেট — এখনো PPPoE ক্লায়েন্ট নেই) |
| hotspot active | ৩ |
| PPP active | ০ (টেস্ট সিক্রেট `test1` disabled) |
| DHCP lease | ২৬ |

> অর্থ: ether4-এ কেবল লাগানো ও `running`, কিন্তু **OLT-এ VLAN 700 এখনো কনফিগার হয়নি** — তাই কোনো PPPoE ফ্রেম আসছে না। এটাই এখন করার কাজ।

---

## ৪. OLT-এ ঠিক কী করতে হবে (৫ ধাপ)

প্রবেশ: `https://vpn.torongo.app:30014` → `192.168.99.2`

### ধাপ ১ — VLAN 700 তৈরি
`OLT Configuration → VLAN` → Mode `single`, **VLAN ID 700**, Description `PPPOE` → **Add**

### ধাপ ২ — VLAN Port ম্যাট্রিক্স (সবচেয়ে গুরুত্বপূর্ণ)

`OLT Configuration → VLAN Port` → ড্রপডাউনে VLAN সিলেক্ট করে রেডিও সেট → **Submit** → উপরে **Save**

**VLAN 700 সিলেক্ট করে:**

| পোর্ট | সেটিং | কেন |
|---|---|---|
| **GE0/4** | ✅ **Tag** | MikroTik ether4 → PPPoE |
| **GE0/6** | 🔴 **Forbidden** | **hotspot আপলিংক — এখানে ৭০০ আসলেই বিপদ** |
| GE0/1, 2, 3, 5, 7, 8 | Forbidden | ব্যবহার নেই |
| **EPON0/1 … EPON0/4** | ✅ **Tag** (যে PON-এ PPPoE ONU থাকবে) | ফাইবারে ওই VLAN যাবে |

**তারপর VLAN 600 সিলেক্ট করে — এখানে কিছুই বদলাবেন না, শুধু মিলিয়ে নিন:**

| পোর্ট | থাকা উচিত |
|---|---|
| GE0/6 | ✅ Tag |
| EPON0/1–4 | ✅ Tag |
| GE0/8 | Untag |
| **GE0/4** | 🔴 **Forbidden** (না থাকলে করে দিন — নাহলে hotspot ব্রডকাস্ট ether4-এ ঢুকবে) |

**VLAN 99:** GE0/6 = Tag, বাকি সব Forbidden — অপরিবর্তিত।

### ধাপ ৩ — ONU-তে VLAN (প্রতি ONU একটাই সার্ভিস)

`ONU Configuration` → ONU সিলেক্ট →

| ONU ধরন | ONU মোড | Service VLAN | Translation |
|---|---|---|---|
| **hotspot গ্রাহক** | Bridge | **600** | 600 → untagged |
| **PPPoE গ্রাহক** | Bridge | **700** | 700 → untagged |

- একই ONU-তে দুই সার্ভিস দিতে চাইলে (৪ পোর্ট ONU হলে): **UNI1 = 600 untagged**, **UNI2 = 700 untagged** (per-UNI VLAN ম্যাপিং)। ONU সাপোর্ট না করলে আলাদা ONU লাগবে।
- ❌ কোনো ONU-কে **Transparent / Untag-All** রাখবেন না — তাহলে দুই VLAN-ই তার পোর্টে চলে যাবে।

### ধাপ ৪ — যাচাই (OLT-এ)
1. `VLAN Port`-এ VLAN 700-এর লাইন: `Tag Ports: GE4 EPON0/x` — 99/600-এর লাইন **অপরিবর্তিত**
2. Status পেজে GE4 **সবুজ**, PON পোর্ট **সবুজ**
3. ONU লিস্টে PPPoE ONU **Online**
4. GE4 ও PON-এর RX/TX কাউন্টার নড়ছে কি না

### ধাপ ৫ — MikroTik-এ যাচাই
```
Winbox → Interfaces : pppoe_vlan700 running, RX/TX বাড়ছে
Winbox → PPP → Secrets → test1 → Disable টিক তুলুন
গ্রাহক রাউটারে ডায়াল : test1 / test@123
IP পাবে           : 10.6.0.x
ping 8.8.8.8      : OK
Winbox → PPP → Active : সেশন দেখা যাবে
hotspot1          : আগের মতোই active (৩–৫ জন)
https://vpn.torongo.app:30014 : লগইন পেজ (OLT ঠিক)
```

---

## ৫. ব্যান্ডউইথ — বাস্তব হিসাব

| জায়গা | ক্যাপাসিটি | কে ভাগ করে |
|---|---|---|
| MikroTik ether3 | ১ Gbps | শুধু hotspot + OLT mgmt |
| MikroTik ether4 | ১ Gbps | শুধু PPPoE |
| **OLT GE6 / GE4** | ১ Gbps each | আলাদা |
| **PON পোর্ট (বাইরের এক ফাইবার)** | **১ Gbps (EPON)** | **hotspot + PPPoE একসাথে** ⚠️ |
| OLT ব্যাকপ্লেন | মডেল-নির্ভর (~১০–২০ Gbps) | সব |

**অর্থ:** "আলাদা ১ Gbps" সুবিধাটা OLT পর্যন্তই। বাইরের ফাইবারে দুই সার্ভিস একসাথে **সর্বোচ্চ ~৯৪০ Mbps** ভাগ করবে।

- এখনকার ব্যবহার: hotspot মাত্র **৭ Mbps** → জায়গা প্রচুর
- ১ PON-এ ~৬৪ ONU (splitter ১:৬৪), কিন্তু ১ Gbps শেয়ার — তাই **oversubscription ১:৪** ধরে প্রতি PON-এ ~২৫০ Mbps সেল করা নিরাপদ
- বাড়ালে: দ্বিতীয় PON পোর্ট ব্যবহার করুন (PON2/3/4), বা দ্বিতীয় OLT/10G আপলিংক

---

## ৬. ঝুঁকি ও সমাধান

| # | ঝুঁকি | মাত্রা | সমাধান |
|---|---|---|---|
| ১ | **VLAN 700 GE6-এ ট্যাগ হয়ে যাওয়া** → PPPoE ব্রডকাস্ট hotspot আপলিংকে | **উচ্চ** | GE6 = Forbidden (ধাপ ২) |
| ২ | **VLAN 600 GE4-এ ট্যাগ** → hotspot ব্রডকাস্ট ether4-এ | মাঝারি | GE4 = Forbidden for 600 |
| ৩ | ONU Transparent/Untag-All → দুই VLAN গ্রাহকের পোর্টে | মাঝারি | প্রতি ONU-তে এক VLAN, translation untag |
| ৪ | MikroTik-এ ether3+ether4 ব্রিজ করা → **আসল L2 লুপ** | **উচ্চ** | bridge **বানাবেন না** (এখন ০টি — এভাবেই রাখুন) |
| ৫ | OLT-এ STP চালু → দুই আপলিংকের একটাকে block | মাঝারি | GE4/GE6-এ STP edge/off |
| ৬ | PON ১ Gbps শেয়ার্ড | মাঝারি | §৫-এর oversubscription নিয়ম |
| ৭ | VLAN ID কনফ্লিক্ট (600/700 একই PON-এ) | কম | দুটোই আলাদা VLAN, আলাদা translation |
| ৮ | ONU Router/NAT মোডে | মাঝারি | PPPoE ONU অবশ্যই **Bridge** |
| ৯ | OLT ঘড়ি `2000-01-01` → লগ অকেজো | কম | NTP/ম্যানুয়াল সময় দিন |
| ১০ | ডিফল্ট পাসওয়ার্ড ওয়ার্নিং | মাঝারি | পাসওয়ার্ড বদলান |

---

## ৭. ❌ যা করবেন না

1. ❌ GE6-এ VLAN 700 Tag
2. ❌ GE4-এ VLAN 600 Tag
3. ❌ MikroTik-এ ether3 + ether4 এক bridge-এ
4. ❌ ONU Transparent মোডে রেখে দুই সার্ভিস দেওয়ার চেষ্টা
5. ❌ OLT-এর VLAN 99 / GE6-এর ট্যাগ নিয়ে পরীক্ষা-নিরীক্ষা (এতে OLT mgmt ও hotspot দুটোই ঝুঁকিতে)
6. ❌ PON পোর্টে VLAN 700 `Untag` করা (untag করলে PVID হয়ে সব ONU-তে ছড়াবে)

---

## ৮. কাজের ক্রম (চেকলিস্ট)

```
[ ] OLT-এ VLAN 700 তৈরি (single, PPPPOE)
[ ] VLAN 700: GE4=Tag, GE6=Forbidden, EPON0/x=Tag  → Submit → Save
[ ] VLAN 600 লাইন মিলিয়ে নিন: GE6=Tag, PON=Tag, GE4=Forbidden
[ ] PPPoE ONU: Bridge, VLAN 700, translate 700→untag
[ ] hotspot ONU: অপরিবর্তিত (600→untag)
[ ] MikroTik: test1 enable করে টেস্ট ডায়াল
[ ] IP 10.6.0.x + ping 8.8.8.8 OK
[ ] hotspot1 আগের মতো active + OLT:30014 খোলে
[ ] test1 আবার disable
```

## ৯. রোলব্যাক (শুধু OLT-এর নতুন অংশ)

```
OLT → VLAN Port → VLAN 700: সব পোর্ট Forbidden → Submit → Save
OLT → VLAN → 700 → Delete
MikroTik: pppoe_vlan700 / IP / pool / profile / server / NAT / secret সরানো
  → বিস্তারিত: PPPOE-ETHER4-OLT-PORT4-GUIDE.md §৬
```
VLAN 99 / 600 / hotspot1-এ কিছুই লাগবে না — ওগুলো স্পর্শ করা হচ্ছে না।
