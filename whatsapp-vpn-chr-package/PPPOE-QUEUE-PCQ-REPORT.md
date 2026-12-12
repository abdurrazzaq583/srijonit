# PPPoE-র জন্য PCQ (Per Connection Queue) লাগবে কি? — রিপোর্ট

তারিখ: ২০২৬-১২-১২ ১৮:৫০ · MikroTik RB1100AHx2 (2 core, ROS 6.49.24) · PPPoE = `pppoe_vlan700` @ ether4

---

## ১. সংক্ষিপ্ত উত্তর

> ❌ **PCQ লাগবে না।** PPPoE-তে প্রতি ইউজারের জন্য আলাদা কুইউ **অটো তৈরি হয়** — PPP প্রোফাইলের `rate-limit` থেকেই।
> ✅ আর এখনই **PPPoE কাজ করছে** — লাইভ প্রমাণ নিচে।

---

## ২. লাইভ প্রমাণ — PPPoE চলছে (১৮:৫০)

| আইটেম | ফল |
|---|---|
| **PPP session** | ✅ **`SHARIF1` · IP `10.6.3.254` · uptime ৩৯ মিনিট** |
| Caller MAC | `04:5E:A4:CA:5B:98` (ONU-র পেছনের ডিভাইস) |
| **Dynamic queue** | ✅ **`<pppoe-SHARIF1>` · max-limit `20000000/20000000`** (২০M/২০M) |
| Queue rate (মুহূর্তে) | 224 kbps / 5152 kbps — ট্রাফিক চলছে |
| Queue bytes | in **7.04 MB** / out **12.88 MB** |
| NAT (PPPoE rule) | 1062 packets / 202 KB — NAT কাজ করছে |
| ping ক্লায়েন্ট `10.6.3.254` | 3/3, 0% loss, 1 ms |
| CPU | 1% |

**অর্থ:** ONU-র PVID 700 সেট হওয়ার পর VLAN 700 → ether4 → PPPoE server → profile rate-limit → auto queue — পুরো চেইন কাজ করছে।

---

## ৩. কুইউ এখন কীভাবে কাজ করছে (অটো, কোনো হাত লাগেনি)

```
PPP Profile pkg-20m  rate-limit=20M/20M
        │
        └─► ইউজার লগইন করলে RouterOS নিজেই বানায়:
            <pppoe-SHARIF1>   target=<pppoe-SHARIF1>   max-limit=20M/20M
            queue=default-small (pfifo 1000)  priority=8/8
```

- সেশন বন্ধ হলে কুইউটাও **নিজে মুছে যায়**
- ১০০ ইউজার = ১০০টা ডাইনামিক কুইউ, প্রতিটি নিজের প্যাকেজ অনুযায়ী
- **এর বেশি কিছু করার দরকার নেই** — এটাই ISP-স্ট্যান্ডার্ড পদ্ধতি

বর্তমান কনফিগে:
| জিনিস | অবস্থা |
|---|---|
| `/queue/simple` | ৫টি — ৩টি hotspot (25M), ১টি `hs-<hotspot1>`, ১টি `<pppoe-SHARIF1>` |
| `/queue/tree` | **০টি** (খালি) |
| `/queue/type` | ডিফল্ট ১০টি (PCQ type আছে, কিন্তু **কেউ ব্যবহার করছে না**) |
| প্রোফাইল | `pkg-10m`, `pkg-20m`, `pkg-30m` = 10/20/30 Mbps |

---

## ৪. PCQ আসলে কী, আর কখন লাগে

**PCQ = Per Connection Queue।** কাজ: একই লিংকের মোট ব্যান্ডউইথকে অনেক কানেকশন/ইউজারের মধ্যে **ন্যায্যভাবে ভাগ** করা — যাতে একজন সব খেয়ে না ফেলে।

| পরিস্থিতি | কী লাগে |
|---|---|
| **প্রতি ইউজারের ফিক্সড প্যাকেজ** (১০M / ২০M / ৩০M) ← **এখন এটাই** | ✅ শুধু profile `rate-limit` — **PCQ লাগবে না** |
| সবাই মিলে একটা পুল ভাগ করবে (যেমন ২০০ ইউজার × ৯০০ Mbps) | PCQ + queue tree |
| PON/এলাকা অনুযায়ী ভাগ (PON1-এর সবাই ৩০০M) | PCQ + queue tree (parent = ওই PON-এর ইন্টারফেস) |
| হোটেল/ওয়ার্কশপে "সবাই সমান" চাই | PCQ ভালো |

👉 আপনার ব্যবসা মডেল = **প্যাকেজভিত্তিক ফিক্সড স্পিড** → PCQ **অপ্রয়োজনীয়** এবং বাড়তি CPU খরচ।

---

## ৫. RB1100AHx2-এ পারফরম্যান্স কথা

| বিষয় | তথ্য |
|---|---|
| CPU | 2 core (PowerPC) — simple queue প্রসেসিং মূলত **এক 코রে** |
| প্রতি ডাইনামিক কুইউ খরচ | খুব কম, কিন্তু ৩০০+ হলে CPU বাড়ে |
| নিরাপদ সীমা | **১৫০–৩০০ PPPoE সেশন** (per-user queue সহ) |
| PCQ যোগ করলে | হ্যাশিং-এর বাড়তি খরচ, লাভ নেই যদি ফিক্সড প্যাকেজ হয় |
| দুইটা একসাথে | per-user simple queue + PCQ tree = **দ্বিগুণ কাজ, কোনো লাভ নেই** — করবেন না |

---

## ৬. যেগুলো আসলে কাজে লাগতে পারে (অপশনাল)

### ৬.১ Burst — ইউজারকে "শুরুতে একটু বেশি স্পিড" (সবচেয়ে জনপ্রিয়)
`PPP → Profiles → pkg-20m → Rate Limit` ঘরে ফরম্যাট:
```
rx-rate[/tx-rate] [rx-burst-rate[/tx-burst-rate]] [rx-burst-threshold[/tx-burst-threshold]] [rx-burst-time[/tx-burst-time]] [priority]
```
উদাহরণ — ২০M প্যাকেজ, ৩০M পর্যন্ত burst, ৮ সেকেন্ড:
```
20M/20M 30M/30M 15M/15M 8/8 8/8
```
> অর্থ: স্বাভাবিক ২০M, খালি থাকলে ৩০M পর্যন্ত, ৮ সেকেন্ড পর ২০M-এ ফিরে আসবে।
> বর্তমানে সব প্রোফাইলে **burst-limit = 0/0** (burst বন্ধ)।

### ৬.২ Priority (গুরুত্বপূর্ণ গ্রাহক)
`pkg-30m`-এ priority `1/1` দিলে ভিড়ের সময় ওরা আগে সার্ভিস পাবে (কম নাম্বার = বেশি অগ্রাধিকার)।

### ৬.৩ PCQ (শুধু যদি ভবিষ্যতে "শেয়ার্ড পুল" মডেলে যান)
তখন যা লাগবে (এখন **করবেন না** — বর্তমান per-user queue ভেঙে যাবে):
```
/queue type add name=pcq-dl kind=pcq pcq-classifier=dst-address pcq-rate=900M pcq-limit=2000
/queue type add name=pcq-ul kind=pcq pcq-classifier=src-address pcq-rate=900M pcq-limit=2000
/queue tree add name=pppoe-total parent=pppoe_vlan700 max-limit=900M
/queue tree add name=pppoe-dl  parent=pppoe-total queue=pcq-dl max-limit=900M packet-mark=pppoe-dl
/queue tree add name=pppoe-ul  parent=pppoe-total queue=pcq-ul max-limit=900M packet-mark=pppoe-ul
```
এর সাথে `/ip firewall mangle`-এ packet mark লাগবে, এবং প্রোফাইলের `rate-limit` খালি করতে হবে। **এটি একটি আলাদা ডিজাইন** — চাইলে আমি পুরোটা প্ল্যান করে দেব, কিন্তু এখন দরকার নেই।

---

## ৭. মনিটর কীভাবে করবেন

| কী | কোথায় |
|---|---|
| ইউজারের লাইভ স্পিড | Winbox → **Queues → Simple Queues** → `<pppoe-USER>` → Rate / Bytes |
| কতজন অনলাইন | Winbox → **PPP → Active** |
| কুইউ কতগুলো | `/queue simple print count-only` |
| CPU | `/system resource print` (৬০%-এর নিচে রাখুন) |
| লগইন লগ | `/log print where topics~pppoe` |

---

## ৮. উপসংহার

| প্রশ্ন | উত্তর |
|---|---|
| PCQ খুলতে হবে? | ❌ **না** — প্রোফাইলের `rate-limit` থেকেই প্রতি ইউজারের কুইউ অটো হচ্ছে |
| এখন কুইউ কাজ করছে? | ✅ হ্যাঁ — `<pppoe-SHARIF1>` ২০M/২০M, ১২.৮ MB ডাউনলোড হয়েছে |
| PPPoE-তে নেট চলছে? | ✅ হ্যাঁ — IP `10.6.3.254`, ping 1 ms, NAT কাউন্টার বাড়ছে |
| তাহলে উন্নতির সুযোগ? | Burst (৬.১) আর priority (৬.২) — দুটোই ১ মিনিটের কাজ |
| ভবিষ্যতে PCQ? | শুধু "শেয়ার্ড পুল" মডেলে গেলে — এখন নয় |
