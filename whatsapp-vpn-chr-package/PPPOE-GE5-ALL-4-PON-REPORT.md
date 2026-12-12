# PPPoE: MikroTik ether4 → OLT **GE5**, আর বাইরে **PON1–PON4** — ঠিক কী করতে হবে

তারিখ: ২০২৬-১২-১২ · MikroTik RB1100AHx2 (6.49.24) · OLT V-SOL **V1601E04-DP** (EPON, 4×PON + 8×GE)

```
                                  ┌──── OLT V1601E04-DP ────┐
MikroTik ether3 ─────── GE6 ──────┤ VLAN 99 + VLAN 600      │  (hotspot আপলিংক — ছোঁব না)
  (VLAN 99 mgmt, 600 hotspot)     │                          │
MikroTik ether4 ─────── GE5 ──────┤ VLAN 700  ← PPPoE        │  (নতুন)
  (VLAN 700, 10.6.0.1/22)         │                          │
                                  └──┬────┬────┬────┬────────┘
                                   PON1  PON2  PON3  PON4   ← ৪টা PON-এ PPPoE ONU
                                     │     │     │     │
                                   ONU   ONU   ONU   ONU     VLAN 700 → untagged
```

---

## ১. MikroTik-এ কিছুই বদলাতে হবে না ✅

VLAN 700 পোর্ট-নিরপেক্ষ — OLT-এর কোন পোর্টে ঢুকছে তাতে রাউটারের কিছু যায় আসে না। এখন যা আছে সব ঠিক:

| আইটেম | অবস্থা (লাইভ যাচাই) |
|---|---|
| `ether4` | ✅ **running, 1 Gbps, full-duplex**, l2mtu 1598 |
| `pppoe_vlan700` | ✅ running, id 700 @ ether4 |
| IP | ✅ 10.6.0.1/22 |
| Pool | ✅ pppoe-pool 10.6.0.10–10.6.3.254 |
| PPPoE Server | ✅ Torongo-PPPoE @ pppoe_vlan700, enabled |
| NAT / AAA / filter | ✅ আগেই বসানো |

> শুধু **কেবলটা GE4 থেকে খুলে GE5-তে লাগাবেন**। রাউটারে কোনো ক্লিক নেই।

---

## ২. OLT-এ VLAN 700-এর পোর্ট ম্যাট্রিক্স (মূল কাজ)

`OLT Configuration → VLAN Port` → ড্রপডাউনে **VLAN ID = 700** → নিচের মতো রেডিও → **Submit** → উপরে **Save**

| পোর্ট | VLAN 700 | কারণ |
|---|---|---|
| **GE0/5** | ✅ **Tag** | MikroTik ether4 এখানেই ঢুকছে |
| **EPON0/1** | ✅ **Tag** | PPPoE ONU এই PON-এ থাকলে |
| **EPON0/2** | ✅ **Tag** | 〃 |
| **EPON0/3** | ✅ **Tag** | 〃 |
| **EPON0/4** | ✅ **Tag** | 〃 |
| **GE0/6** | 🔴 **Forbidden** | hotspot আপলিংক — **এখানে ৭০০ এলেই বিপদ** |
| GE0/4 | 🔴 **Forbidden** | এখন আর ব্যবহার হচ্ছে না |
| GE0/1, 2, 3, 7, 8 | Forbidden | ব্যবহার নেই |

### তারপর VLAN 600 ও 99 মিলিয়ে নিন (কিছু বদলাবে না, শুধু যাচাই)

| VLAN | থাকা উচিত |
|---|---|
| **600** | Tag: **GE6**, PON1, PON2, PON3, PON4 · Untag: GE8 · **GE5 = Forbidden** |
| **99** | Tag: **GE6** শুধু · বাকি সব Forbidden |
| **1** (default) | GE5-তে **Forbidden** করা ভালো (নিচে §৫ দেখুন) |

মোট টেবিল দাঁড়াবে:

| VLAN | Tag Ports | Untag Ports |
|---|---|---|
| 1 | — | GE1–GE4, GE6, GE7 (GE5 বাদ) |
| 99 | GE6 | — |
| 600 | GE6, PON1–PON4 | GE8 |
| **700** | **GE5, PON1–PON4** | — |

> 🔵 **টিপ:** যে PON-এ এখনো কোনো PPPoE ONU নেই, সেখানে 700 শুরুতে **Forbidden** রাখতে পারেন — পরে ONU লাগালে Tag করে দেবেন। এতে অপ্রয়োজনীয় ব্রডকাস্ট ওই PON-এ যাবে না।

---

## ৩. ONU-তে VLAN (প্রতি ONU এক সার্ভিস)

`ONU Configuration` → ONU সিলেক্ট →

| ONU | মোড | Service VLAN | Translation |
|---|---|---|---|
| **PPPoE গ্রাহক** (PON1–4 যেকোনো) | **Bridge** | **700** | 700 → **untagged** |
| **hotspot গ্রাহক** | Bridge | **600** | 600 → untagged (অপরিবর্তিত) |

- ❌ কোনো ONU **Transparent / Untag-All** নয় — তাহলে দুই VLAN-ই তার পোর্টে যাবে।
- একই ONU-তে দুই সার্ভিস (৪-পোর্ট ONU) → **UNI1 = 600 untag, UNI2 = 700 untag** (per-UNI VLAN)।
- ONU Router/NAT মোডে থাকলে PPPoE ডায়াল হবে না — **Bridge** বাধ্যতামূলক।

---

## ৪. ক্ষমতা — ৪টা PON কিন্তু আপলিংক একটাই

| জায়গা | ক্যাপাসিটি | নোট |
|---|---|---|
| প্রতি PON পোর্ট (EPON) | ~**1 Gbps** (line rate 1.25G) | একটি PON-এর সব ONU ভাগ করে |
| ৪টা PON মিলিয়ে | তাত্ত্বিক **~4 Gbps** | কিন্তু… |
| **GE5 (একটাই আপলিংক)** | **1 Gbps** | ⚠️ **এটাই আসল সীমা** |
| MikroTik ether4 | 1 Gbps | একই ১ Gbps |

**অর্থ:** ৪টা PON-এর সব PPPoE গ্রাহক মিলে **সর্বোচ্চ ~৯৪০ Mbps**, আর সেই ১ Gbps **hotspot-এর সাথে ভাগ হবে না** (hotspot আলাদা কেবল GE6 → ether3)।

- PPPoE-র জন্য পুরো ১ Gbps ← এটা ভালো দিক
- কিন্তু ৪ PON = ৪:১ oversubscription → সেল করা ব্যান্ডউইথ ১ Gbps-এর বেশি হলে আটকে যাবে
- বাড়ানোর উপায়: **GE4 + GE5 LAG** (OLT + MikroTik bonding — ঝুঁকিপূর্ণ, পরে), বা ১০G আপলিংক OLT

**RB1100AHx2-এর সীমা:** ~১৫০–৩০০ PPPoE সেশন (per-user queue সহ), CPU <৬০% রাখুন।

---

## ৫. ৩টা জিনিস যা মিস করলে সমস্যা হবে

### ৫.১ GE5-তে VLAN 1 (default) বন্ধ করা
লাইভে দেখা যাচ্ছে `ether4` এখন **untagged প্যাকেট** পাচ্ছে (৮ সেকেন্ডে ১৩টি) — অর্থাৎ OLT-এর default VLAN 1 ওই পোর্টে untagged আছে। এগুলো রাউটার ফেলে দেয়, ক্ষতি নেই, কিন্তু:
- `VLAN Port → VLAN 1` → **GE5 = Forbidden** করুন (OLT mgmt 192.168.99.2 তো VLAN 99-এ, তাই নিরাপদ)
- OLT-এর mgmt VLAN 1-এও IP থাকলে এটি করবেন না — আগে `System → IP` দেখে নিন

### ৫.২ `Uplink Port` সেটিং
`OLT Configuration → Uplink Port` পেজে যদি GE6 আপলিংক হিসেবে লিস্টেড থাকে, **GE5-ও যোগ করুন** — কিছু V-SOL ফার্মওয়্যারে আপলিংক লিস্টে না থাকা পোর্ট থেকে VLAN ট্রাফিক ড্রপ হতে পারে।

### ৫.৩ STP
GE5 ও GE6 একই রাউটারে যাচ্ছে। MikroTik-এ **bridge নেই** (যাচাই: ০টি), তাই BPDU যাবে না — তবু OLT-এ STP চালু থাকলে GE5-কে **edge / STP off** রাখুন, নাহলে ভুল করে পোর্ট block হতে পারে।

---

## ৬. যাচাই (এই ক্রমে)

| # | কোথায় | প্রত্যাশা |
|---|---|---|
| ১ | OLT Status | **GE5 সবুজ**, GE6 সবুজ, PON1–4 সবুজ |
| ২ | OLT VLAN Port | VLAN 700 → Tag: **GE5 PON1–4** · VLAN 600/99 অপরিবর্তিত |
| ৩ | MikroTik Interfaces | `ether4` R (1 Gbps), `pppoe_vlan700` R — **RX প্যাকেট বাড়ছে** (এখন ০) |
| ৪ | Winbox → PPP → Secrets | `test1`-এর **Disable টিক তুলুন** |
| ৫ | গ্রাহক রাউটার | PPPoE ডায়াল `test1 / test@123` → IP **10.6.0.x** |
| ৬ | গ্রাহক | `ping 8.8.8.8` ✅ |
| ৭ | Winbox → PPP → Active | সেশন + `caller-id`-তে ONU-র MAC |
| ৮ | `hotspot1` | আগের মতোই **৩–৫ active** (অপরিবর্তিত) |
| ৯ | `https://vpn.torongo.app:30014` | OLT লগইন পেজ খোলে |
| ১০ | পরীক্ষা শেষে | `test1` আবার **disable** |

---

## ৭. ঝুঁকি টেবিল

| # | ঝুঁকি | মাত্রা | সমাধান |
|---|---|---|---|
| ১ | VLAN 700 **GE6**-এ ট্যাগ → PPPoE ট্রাফিক hotspot আপলিংকে | **উচ্চ** | GE6 = Forbidden |
| ২ | VLAN 600 **GE5**-এ ট্যাগ → hotspot ব্রডকাস্ট PPPoE পোর্টে | মাঝারি | GE5 = 600 Forbidden |
| ৩ | ONU Transparent → দুই VLAN গ্রাহকের কাছে | মাঝারি | প্রতি ONU এক VLAN |
| ৪ | ether3 + ether4 ব্রিজ (রাউটারে) = আসল লুপ | **উচ্চ** | bridge বানাবেন না (এখন ০) |
| ৫ | OLT-এ STP → GE5/GE6 block | মাঝারি | STP edge/off |
| ৬ | ১ Gbps আপলিংক ৪ PON-এ শেয়ার | মাঝারি | oversubscription ১:৪, তখন LAG |
| ৭ | **EPON downstream encryption বন্ধ** → একই PON-এর প্রতিবেশী PPPoE ফ্রেম দেখতে পায় | মাঝারি | OLT-এ downstream AES/encryption চালু করুন (মডেল সাপোর্ট করলে) |
| ৮ | PPPoE ONU Router মোডে | মাঝারি | Bridge মোড |
| ৯ | OLT ঘড়ি 2000-01-01 + ডিফল্ট পাসওয়ার্ড | কম | NTP + পাসওয়ার্ড বদল |

> #৭ নতুন এবং গুরুত্বপূর্ণ: EPON-এ ডাউনস্ট্রিম **সব ONU-তে ব্রডকাস্ট** হয় (PON-এর ভৌত প্রকৃতি)। এনক্রিপশন বন্ধ থাকলে একই PON-এর একজন গ্রাহক অন্যদের PPPoE ফ্রেম স্নিফ করতে পারে। সম্ভব হলে encryption চালু রাখুন।

---

## ৮. কাজের ক্রম (চেকলিস্ট)

```
[ ] কেবল: MikroTik ether4 → OLT GE5 (1 Gbps)
[ ] OLT → VLAN Config → Add VLAN 700 "PPPOE"
[ ] OLT → VLAN Port → VLAN 700: GE5=Tag, PON1..PON4=Tag, GE6=Forbidden, GE4=Forbidden, বাকি Forbidden → Submit → Save
[ ] VLAN 600 যাচাই: GE6=Tag, PON=Tag, GE8=Untag, GE5=Forbidden
[ ] VLAN 1 → GE5=Forbidden  (OLT mgmt VLAN1-এ না থাকলে)
[ ] Uplink Port পেজে GE5 যোগ (থাকলে)
[ ] STP: GE5 = edge/off
[ ] PPPoE ONU: Bridge, VLAN 700, 700→untag
[ ] MikroTik: ether4/pppoe_vlan700 running + RX বাড়ছে
[ ] test1 enable → ডায়াল → 10.6.0.x → ping 8.8.8.8
[ ] hotspot1 + OLT:30014 অপরিবর্তিত
[ ] test1 disable
```

---

## ৯. রোলব্যাক

```
OLT → VLAN Port → VLAN 700: সব পোর্ট Forbidden → Submit → Save
OLT → VLAN → 700 → Delete
কেবল আগের পোর্টে ফেরত (ঐচ্ছিক)
```
MikroTik-এ কিছুই বদলানো হচ্ছে না, তাই রোলব্যাকেও কিছু লাগবে না। VLAN 99 / 600 / hotspot1 স্পর্শই করা হচ্ছে না।

---

## ১০. এক নজরে

| প্রশ্ন | উত্তর |
|---|---|
| MikroTik-এ কী করতে হবে? | **কিছুই না** — ether4 (1 Gbps) + VLAN 700 + IP + pool + server সব রেডি |
| OLT-এ কী করতে হবে? | VLAN 700 = **GE5 Tag + PON1–4 Tag + GE6 Forbidden** |
| ৪টা PON-এই PPPoE দেওয়া যাবে? | ✅ হ্যাঁ, চারটাতেই `700 = Tag`; ONU-তে `700 → untagged` |
| hotspot নষ্ট হবে? | ❌ না — VLAN 99/600 ও GE6 একেবারে অপরিবর্তিত |
| সবচেয়ে বড় সীমা? | GE5-এর **১ Gbps** — ৪ PON-এর সব PPPoE এখানেই যাবে |

---

## ১১. ✅ OLT-এ কনফিগার করা হয়েছে (ব্যবহারকারীর Port VLAN Table, ১৭:২৫)

| VLAN | Tag Ports | Untag Ports | রায় |
|---|---|---|---|
| 1 | — | GE1 GE2 GE3 GE4 GE5 GE6 GE7 PON1–4 | ⚠️ GE5-তে থাকা ভালো হবে না (§৫.১) |
| 99 | GE6 | — | ✅ অপরিবর্তিত |
| 600 | GE6 PON1 PON2 PON3 PON4 | GE8 | ✅ অপরিবর্তিত (hotspot নিরাপদ) |
| **700** | **GE5 PON1 PON2 PON3 PON4** | — | ✅ **হুবহু পরিকল্পনা মতো** |

**মূল তিনটি শর্ত পূরণ হয়েছে:**
1. VLAN 700 → **GE5** + চার PON ✅
2. VLAN 700-এ **GE6 নেই** → PPPoE ট্রাফিক hotspot আপলিংকে যাবে না ✅
3. VLAN 600-এ **GE5 নেই** → hotspot ব্রডকাস্ট PPPoE পোর্টে যাবে না ✅

### রাউটার দিকের যাচাই (এই টেবিল বসানোর পর, ১৭:২৬)

| আইটেম | ফল |
|---|---|
| `ether4` | ✅ running, 1 Gbps, rx ~2 প্যাকেট/১২ সে. (untagged VLAN 1) |
| `pppoe_vlan700` | ✅ running — rx 0 (স্বাভাবিক, এখনো কোনো গ্রাহক ডায়াল করেনি) |
| `ether3` / `hs_vlan600` | ✅ স্বাভাবিক ট্রাফিক |
| hotspot1 / active | ✅ running / ২ জন |
| default route | ✅ pppoe-out1 active |
| ping 8.8.8.8 | ✅ 3/3, 0% loss, 29 ms |
| ping OLT 192.168.99.2 | ✅ 2/2, 0% loss, 0 ms |
| error/warning লগ | ✅ ০ |
| CPU / RAM | 1% / 1486 MB free |

> `pppoe_vlan700`-এ RX শূন্য থাকা **স্বাভাবিক** — PPPoE সার্ভার নিজে থেকে কিছু পাঠায় না; কোনো ONU থেকে কেউ ডায়াল করলে তখনই ফ্রেম আসবে। তাই আসল পরীক্ষা = গ্রাহক/টেস্ট ONU দিয়ে ডায়াল।

### এখন শুধু টেস্ট
```
1. Winbox → PPP → Secrets → test1 → Disable টিক তুলুন
2. PPPoE ONU-র পিছনে রাউটার/PC → ডায়াল test1 / test@123
3. IP 10.6.0.x পাওয়া + ping 8.8.8.8
4. Winbox → PPP → Active → সেশন দেখা যাবে
5. একই সাথে hotspot1 আগের মতো active আছে কি না দেখুন
6. শেষে test1 আবার disable
```
