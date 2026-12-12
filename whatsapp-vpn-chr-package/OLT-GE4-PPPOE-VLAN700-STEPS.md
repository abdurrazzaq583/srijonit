# OLT (V-SOL V1601E04-DP) — GE4 দিয়ে PPPoE VLAN 700: হুবহু ক্লিক-গাইড

তারিখ: ২০২৬-১২-১২ · OLT: `38.60.235.19:30014` · Model **V1601E04-DP** (EPON, 4 PON + 8 GE)
সিদ্ধান্ত: **GE6 (VLAN 99+600) → ether3 অপরিবর্তিত**, নতুন **GE4 → ether4 = VLAN 700 (PPPoE)**

---

## ১. স্ক্রিনশট থেকে পড়া বর্তমান অবস্থা (যাচাই করা)

| VLAN | Tag Ports | Untag Ports | অর্থ |
|---|---|---|---|
| 1 (default) | — | GE1–GE7, PON1–PON4 | OLT ম্যানেজমেন্ট VLAN |
| 99 | **GE6** | — | OLT mgmt → MikroTik `vlan99-olt` |
| 600 | **GE6**, PON1–PON4 | GE8 | hotspot → MikroTik `hs_vlan600` |

- **আপলিংক = GE6** (এখানেই 99 ও 600 tagged) ✅
- **GE4 = খালি** (Status পেজে লাল, কোনো লিংক নেই, কোনো VLAN-এ ব্যবহার হচ্ছে না) ✅
- GE8 = VLAN 600 untagged (লোকাল AP/টেস্ট পোর্ট)
- সব পোর্ট Hybrid মোডে

> ⚠️ আপনি যদি "4 নম্বর পোর্ট" বলতে **PON4** বোঝান (ONU লাগানোর পোর্ট), তাহলে PPPoE আসবে **GE6 → ether3** দিয়েই — তখন `ether4` লাগবে না। নিচের গাইড **GE4** ধরে লেখা (যেটা আপনার "MikroTik ether4" প্ল্যানের সাথে মেলে)।

---

## ২. ধাপ A — VLAN 700 তৈরি

`OLT Configuration → VLAN` (আপনার ২য় স্ক্রিনশট)

| ফিল্ড | মান |
|---|---|
| Mode | `single` |
| VLAN ID | **700** |
| Description | `PPPOE` |

→ **Add** চাপুন → নিচের VLAN Table-এ `700 | PPPOE` দেখা যাবে।

---

## ৩. ধাপ B — পোর্ট মেম্বারশিপ (সবচেয়ে গুরুত্বপূর্ণ)

`OLT Configuration → VLAN Port` → উপরের ড্রপডাউনে **VLAN ID = 700** সিলেক্ট করুন
→ প্রতিটি পোর্টের জন্য নিচের টেবিল অনুযায়ী রেডিও সিলেক্ট করুন → **Submit**

| পোর্ট | VLAN 700 | কেন |
|---|---|---|
| GE0/1 | **Forbidden** | ব্যবহার হবে না |
| GE0/2 | **Forbidden** | |
| GE0/3 | **Forbidden** | |
| **GE0/4** | ✅ **Tag** | ether4-তে যাবে |
| GE0/5 | **Forbidden** | |
| **GE0/6** | 🔴 **Forbidden** | **এটা না করলে PPPoE ট্রাফিক hotspot আপলিংকে চলে যাবে** |
| GE0/7 | **Forbidden** | |
| GE0/8 | **Forbidden** | |
| EPON0/1 | **Forbidden** | PPPoE ONU না থাকলে |
| EPON0/2 | **Forbidden** | |
| EPON0/3 | **Forbidden** | |
| **EPON0/4** | ✅ **Tag** | PPPoE ONU এই PON-এ থাকলে |

তারপর উপরের ডান কোণে **Save** চাপুন।

### Submit-এর পর Port VLAN Table এমন হওয়া উচিত

| VLAN | Tag Ports | Untag Ports |
|---|---|---|
| 99 | GE6 | — |
| 600 | GE6 PON1 PON2 PON3 PON4 | GE8 |
| **700** | **GE4 EPON4** | — |

👉 VLAN **99** ও **600**-এর লাইনে **একটুও পরিবর্তন থাকবে না** — থাকলে সাথে সাথে বাতিল করুন।

> **যদি PPPoE ONU একাধিক PON-এ থাকবে:** EPON0/1–4 চারটাই `Tag` করুন (Forbidden নয়)। কিন্তু একটি PON (PON4) শুধু PPPoE-র জন্য রাখলে সবচেয়ে পরিষ্কার হয়।

---

## ৪. ধাপ C — ONU সেটিং (PPPoE গ্রাহকের ONU)

`ONU Configuration` → যে ONU-তে PPPoE দেবেন সেটি সিলেক্ট করুন → VLAN/Service সেটিং:

| আইটেম | মান |
|---|---|
| ONU মোড | **Bridge / Transparent** (Router/NAT হলে PPPoE যাবে না ❌) |
| VLAN | **700** |
| VLAN মোড | **Untag / Translation 700 → untagged** |

অর্থাৎ OLT থেকে ONU-তে 700 tagged যাবে, ONU গ্রাহককে **untagged** দেবে — গ্রাহকের রাউটার/PC সাধারণ PPPoE ডায়াল করবে।

⚠️ **hotspot-এর কোনো ONU-তে হাত দেবেন না** (ওগুলো VLAN 600-এ থাকবে)।

---

## ৫. ধাপ D — কেবল ও MikroTik

1. **OLT GE4 → MikroTik ether4** ইথারনেট কেবল
2. Status পেজে GE4 **সবুজ** হবে; Winbox-এ `ether4` **R (1 Gbps)**
3. MikroTik-এ:

```
Interfaces → VLAN +        : pppoe_vlan700, VLAN ID 700, Interface ether4
IP → Addresses +           : 10.6.0.1/22
IP → Pool +                : pppoe-pool = 10.6.0.10-10.6.3.254
PPP → Profiles +           : pkg-10m (local 10.6.0.1, remote pppoe-pool, dns 1.1.1.1,8.8.8.8,
                             change-tcp-mss=yes, only-one=yes, rate-limit 10M/10M)
PPP → PPPoE Servers +      : interface pppoe_vlan700, service Torongo-PPPoE, MTU/MRU 1480
PPP → Secrets +            : user1 / pass1, service pppoe, profile pkg-10m
IP → Firewall → NAT +      : srcnat 10.6.0.0/22 → pppoe-out1 → masquerade
PPP → AAA                  : use-radius = no, accounting = no
```

---

## ৬. টেস্ট

| # | কোথায় | প্রত্যাশা |
|---|---|---|
| ১ | OLT Status | GE4 সবুজ, PON4 সবুজ |
| ২ | OLT VLAN Port | VLAN 700 → Tag: GE4 (+EPON4) |
| ৩ | Winbox | `ether4` R, `pppoe_vlan700` R, RX/TX বাড়ছে |
| ৪ | গ্রাহক | PPPoE ডায়াল `user1/pass1` → IP `10.6.0.x` |
| ৫ | গ্রাহক | `ping 8.8.8.8` ✅ |
| ৬ | Winbox → PPP → Active | session আছে |
| ৭ | hotspot1 | আগের মতোই active (অপরিবর্তিত) |
| ৮ | `https://vpn.torongo.app:30014` | লগইন পেজ (OLT ঠিক) |

---

## ৭. আরও ৪টি ছোট কিন্তু জরুরি কথা

| # | বিষয় | কী করবেন |
|---|---|---|
| ১ | **STP** | `OLT Configuration → STP` — GE4-তে STP বন্ধ/edge রাখুন। ether3 ও ether4 একই রাউটারে যাচ্ছে, ভুল STP GE4 block করতে পারে |
| ২ | **Uplink Port** | `OLT Configuration → Uplink Port` পেজে GE6 আপলিংক হিসেবে আছে কি না দেখুন; GE4-কে uplink বানানোর দরকার নেই (VLAN-ভিত্তিক ফরওয়ার্ডিং-ই যথেষ্ট) |
| ৩ | **VLAN 1** | চাইলে `VLAN 1`-এ GE4 = Forbidden করে দিন (পরিষ্কার থাকবে)। বাধ্যতামূলক নয় |
| ৪ | **OLT সময়/পাসওয়ার্ড** | System Time দেখাচ্ছে `2000-01-01` — NTP/ম্যানুয়াল সময় দিন; আর লাল ওয়ার্নিং অনুযায়ী ডিফল্ট পাসওয়ার্ড বদলে নিন |

---

## ৮. রোলব্যাক

| ধাপ | কাজ |
|---|---|
| OLT | VLAN 700-এ সব পোর্ট Forbidden → Submit → Save |
| OLT | VLAN Table → 700 → Delete (উপরে মেম্বারশিপ খালি করার পর) |
| MikroTik | `pppoe_vlan700`, IP, pool, profile, server, secret, NAT রুল রিমুভ |

VLAN 99 / 600 / hotspot1 — রোলব্যাকে কিছুই লাগবে না, কারণ ওগুলো স্পর্শ করা হয়নি।
