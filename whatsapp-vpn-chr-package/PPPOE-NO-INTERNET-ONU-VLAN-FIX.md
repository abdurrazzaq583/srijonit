# PPPoE-তে ইন্টারনেট না আসার কারণ ও সমাধান (ONU EPON0/1:9)

তারিখ: ২০২৬-১২-১২ ১৮:০০ · MikroTik RB1100AHx2 · OLT V-SOL **V1601E04-DP** (EPON)
লক্ষ্য ONU: **EPON0/1:9 · F4:B8:C6:30:1C:AC** — Online, RX −12.38 dBm (চমৎকার)

---

## ১. диагноз — প্রমাণসহ

### রাউটার দিকের মাপ (লাইভ, স্নিফার সহ)

| পরীক্ষা | ফল | অর্থ |
|---|---|---|
| `pppoe_vlan700` ২০ সে.-তে | **rx 0 প্যাকেট** | VLAN 700-এ কোনো PPPoE ফ্রেম আসছে না |
| `ether4` sniffer — `pppoe-discovery` ২০ সে. | **০ প্যাকেট** | **ক্লায়েন্ট PPPoE ডায়ালই করছে না** |
| `ether4` sniffer — সব প্রোটোকল ১২ সে. | ১৪ প্যাকেট | লিংক ঠিক আছে, ট্রাফিক আছে |
| এর মধ্যে tagged VLAN 700 | ৪টি, সব **TX** (রাউটার নিজে পাঠাচ্ছে: LLDP/CDP/IPv6 ND) | ট্যাগড পাথ তৈরি, কিন্তু উত্তর আসছে না |
| untagged (RX) | ১০টি — একটি `192.168.1.2 → 255.255.255.255:29810` | **ONU-র পাশে ডিভাইস DHCP/ব্রডকাস্ট মোডে, PPPoE নয়** |
| `ppp active` | ০ | কোনো সেশনই হয়নি |
| `/log`-এ pppoe লাইন | **একটাও নেই** | সার্ভারে কোনো ডায়াল পৌঁছায়নি |

### সিদ্ধান্ত — ২টা আলাদা সমস্যা একসাথে

| # | সমস্যা | প্রমাণ |
|---|---|---|
| **A** | **ONU EPON0/1:9-এর LAN পোর্টে VLAN 700 সেট করা হয়নি** | ONU থেকে আসা ফ্রেম untagged (VLAN 1) হিসেবে GE5-এ ঢুকছে |
| **B** | **গ্রাহক ডিভাইস PPPoE ডায়াল করছে না** — DHCP/রাউটার মোডে আছে | `pppoe-discovery` ২০ সেকেন্ডে ০; বরং `192.168.1.2`-এর ব্রডকাস্ট দেখা যাচ্ছে |

> ⚠️ শুধু A ঠিক করলে ও কাজ হবে না — B-ও লাগবে। আর শুধু B ঠিক করলে ডায়াল যাবে **untagged** হয়ে, রাউটারের PPPoE সার্ভার (যা VLAN 700-এ শোনে) উত্তর দেবে না → ক্লায়েন্ট দেখাবে "no response / connecting"।
> **দুটোই লাগবে।**

---

## ২. ধাপ ১ — ONU EPON0/1:9-এ VLAN 700 সেট (OLT)

`ONU Configuration → ONU list` → সারি `EPON0/1:9 F4:B8:C6:30:1C:AC` → **Config** লিঙ্কে ক্লিক
(অথবা বাঁ দিকের মেনুতে `Profile Configuration` — ONU প্রোফাইল দিয়ে করলে সব ONU-তে একসাথে লাগানো যায়)

ONU কনফিগ পেজে যা সেট করবেন:

| ফিল্ড | মান |
|---|---|
| Port / UNI | **LAN1** (গ্রাহকের রাউটার যে পোর্টে লাগানো) |
| **VLAN Mode** | **Tag** (কিছু ফার্মওয়্যারে `Translate`) |
| **VLAN ID / Service VLAN** | **700** |
| Priority | 0 (ডিফল্ট) |

**অর্থ:** গ্রাহকের ডিভাইস untagged পাঠাবে → ONU ৭০০ ট্যাগ লাগিয়ে OLT-তে পাঠাবে → OLT GE5 দিয়ে MikroTik-এ → `pppoe_vlan700`।

> V-SOL-এর মেনু নাম মডেলভেদে: `VLAN Mode` = `Tag / Untag / Transparent / Translate`।
> - `Tag` দিয়ে কাজ না হলে `Translate` → VLAN 700 ↔ untagged দেখুন
> - ❌ `Transparent` **নয়** (তাহলে ট্যাগ হবে না)
> - ❌ ONU **Route/NAT মোডে** থাকলে PPPoE ডায়াল হবে না — **Bridge** করুন

### যদি per-ONU পেজ না পাওয়া যায়
`Profile Configuration` → নতুন **ONU VLAN Profile** → VLAN 700, mode Tag → তারপর ONU list-এ EPON0/1:9-এ ওই প্রোফাইল **Apply**।

---

## ৩. ধাপ ২ — গ্রাহকের ডিভাইসে PPPoE ডায়াল সেট

গ্রাহকের রাউটার/PC-তে WAN কনফিগারেশন:

| ফিল্ড | মান |
|---|---|
| WAN ধরন | **PPPoE** (DHCP নয়, Static নয়) |
| Username | **SHARIF1** |
| Password | (আপনার দেওয়া পাসওয়ার্ড) |
| Service Name | খালি রাখুন (বা `Torongo-PPPoE`) |
| IP | Automatic (10.6.0.x পাবে) |
| DNS | Automatic (1.1.1.1, 8.8.8.8 আসবে) |

> রাউটারে এখন একটাই সিক্রেট আছে: **`SHARIF1`**, profile **`pkg-20m`** (20M/20M), disabled = **false** ✅
> `test1` আর নেই — তাই `test1` দিয়ে ডায়াল করলে "user not found" হবে।

WS-এ যা হবে: ONU → VLAN 700 → OLT GE5 → ether4 → `pppoe_vlan700` → PPPoE সার্ভার → `SHARIF1` মিলে গেলে IP `10.6.0.x`।

---

## ৪. ধাপ ৩ — যাচাই (এই ক্রমে)

| # | কোথায় | প্রত্যাশা |
|---|---|---|
| ১ | OLT ONU list | EPON0/1:9 Online, VLAN 700 দেখাচ্ছে |
| ২ | Winbox → Interfaces | `pppoe_vlan700`-এ **RX প্যাকেট বাড়ছে** (আগে ০) |
| ৩ | `/log print where topics~pppoe` | `pppoe1: SHARIF1 logged in` |
| ৪ | Winbox → PPP → Active | সেশন, `caller-id` = ONU/ক্লায়েন্ট MAC, IP 10.6.0.10–10.6.3.254 |
| ৫ | গ্রাহক | IP 10.6.0.x + `ping 8.8.8.8` |
| ৬ | Winbox → Queues | `pkg-20m` অনুযায়ী 20M/20M queue |
| ৭ | hotspot1 | আগের মতোই active (অপরিবর্তিত) |

---

## ৫. বোনাস পরিষ্কার — VLAN 1 untagged বন্ধ করা

এখন `VLAN 1 → Untag: GE1 GE2 GE3 GE4 GE5 GE6 GE7 PON1–4`। এর ফলে ONU-গুলোর **untagged** ট্রাফিক (যেমন ওই `192.168.1.2` ব্রডকাস্ট) GE5 দিয়ে রাউটারে ঢুকছে।

- `VLAN Port → VLAN 1 → GE5 = Forbidden` → PPPoE পোর্ট পরিষ্কার থাকবে
- OLT mgmt 192.168.99.2 তো **VLAN 99**-এ, তাই নিরাপদ
- এটা করলে যেসব ONU এখনো VLAN কনফিগার হয়নি, তাদের ট্রাফিক GE5-এ আর আসবে না — এতে debug সহজ হয়

---

## ৬. যদি এরপরও না হয় — চেকলিস্ট

```
[ ] ONU-তে VLAN Mode = Tag, VLAN ID = 700 (Transparent নয়)
[ ] ONU Bridge মোডে (Route/NAT নয়)
[ ] গ্রাহক WAN = PPPoE, user SHARIF1, service-name খালি
[ ] pppoe_vlan700-এ RX বাড়ছে?  → না হলে: ONU VLAN / PON tagging
[ ] RX বাড়ছে কিন্তু সেশন হয় না? → username/password/profile ভুল
[ ] সেশন হয় কিন্তু নেট নেই?     → NAT রুল (10.6.0.0/22 → pppoe-out1) ✅ আগেই আছে
[ ] DNS কাজ করছে?               → profile-এ 1.1.1.1,8.8.8.8 ✅ আছে
```

---

## ৭. রোলব্যাক (দরকার হলে)

```
OLT → ONU EPON0/1:9 → VLAN Mode = Transparent / VLAN খালি
(রাউটার/সিক্রেটে কোনো পরিবর্তন হয়নি)
```

---

## ৮. এক নজরে

| প্রশ্ন | উত্তর |
|---|---|
| OLT VLAN টেবিল ঠিক? | ✅ একদম ঠিক (700 = GE5 + PON1–4) |
| তাহলে আটকাচ্ছে কোথায়? | **ONU EPON0/1:9-এর LAN পোর্টে VLAN 700 নেই** + **ক্লায়েন্ট PPPoE ডায়াল করছে না** |
| লাইভ প্রমাণ | sniffer-এ ২০ সে.-তে pppoe-discovery **০**, `pppoe_vlan700` rx **০** |
| শেষ ধাপ? | ONU: `LAN1 → VLAN Mode Tag, VLAN 700` · ক্লায়েন্ট: `PPPoE / SHARIF1` |

---

## ৯. 🔴 আসল ফাঁক পাওয়া গেছে — ONU-র **PVID খালি** (১৮:০৫)

`ONU Configuration → ONU list → EPON0/1:9 → Config → VLAN` ট্যাবে যা দেখা গেল:

| ফিল্ড | এখন | হওয়া উচিত |
|---|---|---|
| ONU Port | `Port1` | `Port1` (গ্রাহক যে পোর্টে) |
| VLAN Mode | `tag` ✅ | `tag` |
| **PVID** | **খালি** 🔴 | **`700`** |
| PVID Priority | খালি | `0` |

**কেন এটাই কারণ:** এই OLT-এ `VLAN Mode = tag` মানে "পোর্টে ঢোকা **untagged** ফ্রেমে PVID-এর ট্যাগ বসাও"। PVID খালি থাকায় ONU গ্রাহকের PPPoE ফ্রেমে **কোনো ট্যাগই বসাচ্ছে না** → ফ্রেম VLAN 1 হয়ে GE5-এ যাচ্ছে → রাউটারের `pppoe_vlan700` (যা শুধু ট্যাগড ৭০০ শোনে) কিছুই পাচ্ছে না। স্নিফারে `pppoe_vlan700` rx = ০ এবং untagged ট্রাফিক দেখা যাওয়ার কারণ এটাই।

### ঠিক কী করবেন
1. `ONU Port` = **Port1** (গ্রাহকের রাউটার যে পোর্টে লাগানো — নিশ্চিত না হলে Port2-ও পরে একইভাবে করুন)
2. `VLAN Mode` = **tag** (আছে)
3. **`PVID` = `700`** ← এটাই মূল কাজ
4. `PVID Priority` = `0`
5. **Submit**

> এরপর ONU-র পোর্ট access-port-এর মতো কাজ করবে: গ্রাহকের untagged PPPoE ফ্রেমে ৭০০ ট্যাগ লাগিয়ে OLT-তে পাঠাবে, আর নিচের দিকে ৭০০ স্ট্রিপ করে untagged দেবে।

### যদি tag + PVID 700-এ কাজ না হয় (পরীক্ষার ক্রম)
| চেষ্টা | VLAN Mode | PVID |
|---|---|---|
| ১ | **tag** | 700 |
| ২ | **untag** | 700 |
| ৩ | **transparent** | — (এটা শেষ উপায়) |

> **Multi LLID = unsupport** এই ONU-তে (Basic ট্যাব) — তাই এক পোর্টে একটাই সার্ভিস VLAN সেট করা যায়, দুই সার্ভিস একসাথে নয়। PPPoE-র জন্য তাই এই ONU শুধু ৭০০-এ রাখাই ঠিক।

### Submit করার পর যা দেখবেন (রাউটার দিকে)
| লক্ষণ | অর্থ |
|---|---|
| `pppoe_vlan700`-এ **RX বাড়ছে** | ✅ ট্যাগিং কাজ করছে |
| `/log`-এ `pppoe1: SHARIF1 logged in` | ✅ সেশন হয়েছে |
| `PPP → Active`-এ IP `10.6.0.x` | ✅ ইন্টারনেট |
| এখনো RX = ০ | ❌ PVID/Mode ভুল, বা গ্রাহক ডায়াল করছে না (§৩) |

---

## ১০. PVID কোথায়? — পেজের ঠিকানা (ভুল জায়গায় খুঁজছেন বলে মনে হচ্ছে)

**PVID OLT-লেভেলের `OLT Configuration → VLAN → VLAN Port` পেজে নেই।** ওখানে শুধু `Mode / Forbidden / Tag / Untag` থাকে।

PVID থাকে **প্রতিটি ONU-র নিজের** কনফিগ পেজে:

```
বাঁ দিকের মেনু
 ├─ ONU Configuration
 │   └─ ONU list                ← এখানে ৯টা ONU-র তালিকা
 │        └─ সারি EPON0/1:9  F4:B8:C6:30:1C:AC
 │             Action কলামে ➜ [Config]  [MacInfo] [Profile] [Deregister] [Reset] [Unauth]
 │                              ↑ এই নীল "Config" লিঙ্কে ক্লিক করুন
 │
 └─ (নতুন পেজ খুলবে, উপরে ট্যাব-সারি)
      Information | Bandwidth | Port | VLAN | QoS | IGMP | VoIP | H.248 | POTS | Alarm | Advance
                                   ↑ "VLAN" ট্যাবে ক্লিক করুন

      ┌── VLAN Configuration ─────────────────────────┐
      │ ONU Port        [ Port1       ▼ ]             │
      │ VLAN Mode       [ tag         ▼ ]             │
      │ PVID            [ 700         ]  (1-4094)     │  ← এটাই PVID ঘর
      │ PVID Priority   [ 0           ]  (0-7)        │
      │                 [ Submit ]                    │
      └───────────────────────────────────────────────┘
```

### যে ৩টা ভুলে PVID খুঁজে পাওয়া যায় না

| ভুল | লক্ষণ | সমাধান |
|---|---|---|
| `OLT Configuration → VLAN` পেজে খোঁজা | শুধু Tag/Untag/Forbidden দেখাচ্ছে | **ONU-র Config** পেজে যান |
| `ONU list`-এর উপরের ট্যাব (`ONU Status`, `ONU Basic`…) ঘাঁটা | ONU বাছাই হয়নি, তাই VLAN ট্যাব ফাঁকা | সারির **Config** লিঙ্কে ক্লিক |
| `VLAN Mode` = `transparent` | PVID ঘর ধূসর/লুকানো | আগে `tag` সিলেক্ট → ঘর খুলবে |

### বিকল্প পথ (একাধিক ONU-তে একসাথে)
`Profile Configuration → ONU VLAN Profile` (বা `VLAN Profile`) → নতুন প্রোফাইল: Mode `tag`, PVID `700`, Priority `0` → Save
→ তারপর `ONU list`-এ ONU-র সারিতে **`Profile`** লিঙ্কে ক্লিক করে ওই প্রোফাইল Apply।

### এখন PVID = 700 দেখাচ্ছে কি না বুঝবেন কীভাবে
`Submit` → পেজ রিফ্রেশ → আবার `Port1` সিলেক্ট → **PVID ঘরে 700** লেখা থাকবে।
তারপর রাউটারে `pppoe_vlan700`-এর RX বাড়বে = কাজ হয়েছে।
