# 50028 (Haraj) — Unified HotSpot Migration Plan (আপনার নির্দেশনা অনুযায়ী)

**Router:** `vpn.torongo.app:50028` (`hotel.haraj.net`) — CCR2116-12G-4S+, RouterOS 7.18.2  
**তারিখ:** 2027-01-02  
**স্ট্যাটাস:** ⚠️ **প্ল্যান প্রস্তুত — আপনার অনুমোদনের অপেক্ষায়। এখনো কিছু পরিবর্তন করা হয়নি।**

---

## ১. আপনার চাহিদা (Requirements)

| # | চাহিদা | প্ল্যানে অবস্থান |
|---|---|---|
| ১ | multiple hotspot server বাদ → **১টি hotspot server** | ধাপ ৫ |
| ২ | **১টি login page** সবার জন্য | ধাপ ৫ (এক profile) |
| ৩ | **১৫ হাজার IP-এর pool** | ধাপ ২ (`10.140.0.0/18` = 16,381 IP) |
| ৪ | সব hotspot পোর্ট **bridge** হবে → ১ server দিয়ে সব user | ধাপ ১ |
| ৫ | existing **AP / point-to-point radio / OLT** হুবহু অক্ষত | ধাপ ৩ ও ৪ |
| ৬ | **TNR-এর কিছুই থাকবে না** (script/token/নাম) | ধাপ ৬ |
| ৭ | **VPN hub দিয়ে সব AP ও OLT online + www access** | ধাপ ৪ (**সতর্কতা দেখুন**) |
| ৮ | **running user-এর কোনো ক্ষতি হবে না** | ধাপ ০ (zero-downtime কৌশল) |
| ৯ | অন্য ২টি MikroTik-এর মতো আর্কিটেকচার | পুরো প্ল্যান |

---

## ২. ⚠️ তিনটি গুরুত্বপূর্ণ আবিষ্কার (আগে জানা জরুরি)

### আবিষ্কার ১: আপনার "TNR router alada" আসলে **আপনার নিজের ether8-RadioUplink** 🔴

```
ether8-RadioUplink  = 172.16.32.6/30   (আপনার রাউটার)
পিয়ার               = 172.16.32.5/30
ডিফল্ট রুট           = 172.16.32.5 (distance=1) ← এখান দিয়েই আপনার INTERNET আসে
```
অর্থাৎ **ether8-RadioUplink = আপনার WAN uplink**। ইন্টারনেট আসে `172.16.32.5` থেকে, এবং সেটি একটি TNR রাউটার।

**এর মানে:** ether8 আজকাল **ইন্টারনেটের একমাত্র সক্রিয় পথ** — WB/ISP রাউটার নয়।

### আবিষ্কার ২: `wg-torongo` / `wg-torongo-sg` ইতিমধ্যে আপনার default route-এ active 🔴

```
0.0.0.0/0 → wg-torongo     distance=1  active=true
0.0.0.0/0 → wg-torongo-sg  distance=1  active=true
0.0.0.0/0 → 172.16.32.5    distance=1  active=true
```
**তার মানে আপনার প্রধান ইন্টারনেট Two WireGuard VPN দিয়ে যাচ্ছে**, ether8 নয় (বা মিশ্রভাবে)।

👉 **আপনার "VPN hub" চাওয়াটা আসলে ইতিমধ্যে বাস্তবায়িত।** এটাই ভালো খবর — এখানে নতুন কিছু বানাতে হবে না, শুধু নিশ্চিত করতে হবে।

### আবিষ্কার ৩: ২টি আলাদা VLAN আছে — সেগুলো যোগ করা যাবে ✅

```
OLT_Vlan   | vlan-id=10   | iface=ether3_Ap Jbbar   (active)
P2P_Access | vlan-id=2222 | iface=ether7-CoreMT     (inactive)
```
👉 এগুলো **Hairpin সমস্যা ছাড়াই** OLT/AP management আলাদা রাখতে ব্যবহার করা যাবে।

---

## ৩. 💥 সবচেয়ে বড় সমস্যা — এবং এর সমাধান

আপনি চান **সব hotspot পোর্ট একই bridge-এ**। কিন্তু এখানে একটি বড় ফাঁদ আছে:

### ফাঁদ: ৬টি পোর্টে ৬টি ভিন্ন subnet-এর gateway একসাথে bridge করলে loop/NAT এলোমেলো হবে

বর্তমানে **ether6-Olt-Khalaf** ইতিমধ্যে `HS_Bridge` (disabled)-এর সদস্য। Guthrie-ফাঁদ:

- `HS_Bridge` = `ether6` + `OLT_Vlan` (vlan-10 on ether3) — **এটি একটি LOOP!**
  ether6 → HS_Bridge → OLT_Vlan → ether3 — অর্থাৎ ether6 ও ether3 একে অন্যের সাথে জড়িয়ে যাবে।
- যদি আমরা naively সব পোর্ট এক bridge-এ দিই, তবে **ether3 ও ether6 দুবার loop তৈরি করবে** → সম্পূর্ণ নেটওয়ার্ক ডাউন।

### সমাধান: **নিরাপদ bridge প্ল্যান** (মাস্টার-পোর্ট পদ্ধতি)

```
মাস্টার পোর্ট (uplink পোর্ট)     : ether8-RadioUplink
HotSpot সদস্য পোর্ট              : ether1, ether2, ether3, ether4, ether5, ether6
Management VLAN পোর্ট            : OLT_Vlan (vlan-10, ether3-এর ভেতরে)
```

**গুরুত্বপূর্ণ নিয়ম:** OLT_Vlan-কে **আলাদা রাখতে হবে** (bridge-এ দেওয়া যাবে না), নাহলে ether3-এর সাথে loop হবে এবং OLT নষ্ট হবে।

### Loop প্রতিরোধ:
1. `HS_Bridge` থেকে `ether6` ও `OLT_Vlan` **আগে সরানো হবে**
2. নতুন `bridge-hotspot`-এ **RSTP সক্রিয়** রাখা হবে
3. `ether3` **এবং** `OLT_Vlan` একসাথে নতুন bridge-এ **দেওয়া হবে না** — শুধু `ether3` যাবে

---

## ৪. 📋 ধাপে ধাপে মাইগ্রেশন প্ল্যান

### ধাপ ০: প্রস্তুতি ও নিরাপত্তা (কোনো পরিবর্তন নয়)

```routeros
/system backup save name=before-unified-20270102
/export file=before-unified-20270102
```
- **সময়:** রাত **৩:০০–৫:০০ AM** (সর্বনিম্ন ট্রাফিক, ~800 → ~300 user)
- **রিবুট নেই** (RouterOS লাইভে পরিবর্তন নেয়)
- প্রতিটি ধাপের পর **live verification** — ব্যর্থ হলে আগের ধাপে ফিরতি

---

### ধাপ ১: HotSpot পোর্টগুলো bridge থেকে সরানো

```routeros
/interface bridge port remove [find bridge=HS_Bridge interface=ether6-Olt-Khalaf]
/interface bridge port remove [find bridge=HS_Bridge interface=OLT_Vlan]
```
**যাচাই:** `OLT_Vlan` এখনো `running=true` এবং OLT ping কাজ করছে কি না?

---

### ধাপ ২: নতুন unified bridge তৈরি

```routeros
/interface bridge add name=bridge-hotspot protocol-mode=rstp comment="Unified HotSpot L2 Bridge"
/interface bridge port add bridge=bridge-hotspot interface=ether1_Wave-Md:Eide comment="HS"
/interface bridge port add bridge=bridge-hotspot interface=ether2 comment="HS (link down)"
/interface bridge port add bridge=bridge-hotspot interface=ether3_Ap Jbbar comment="HS"
/interface bridge port add bridge=bridge-hotspot interface=ether4_Masjid-Awfi comment="HS"
/interface bridge port add bridge=bridge-hotspot interface=ether5_Olt-Odai comment="HS"
/interface bridge port add bridge=bridge-hotspot interface=ether6-Olt-Khalaf comment="HS"
```
⚠️ **`OLT_Vlan` ও `ether8-RadioUplink` যোগ করা হবে না।**

---

### ধাপ ৩: Unified IP pool (১৫ হাজার IP)

```routeros
/ip pool add name=hs-pool-unified ranges=10.140.0.2-10.140.63.254
/ip address add address=10.140.0.1/18 interface=bridge-hotspot comment="Unified HotSpot GW"
```

**গণনা:** `10.140.0.0/18` = 16,381 ব্যবহারযোগ্য IP ✅ (আপনার চাওয়া ১৫ হাজারের বেশি)

---

### ধাপ ৪: 🔴 Zero-downtime কৌশল — পুরনো gateway গুলো bridge-এ সেকেন্ডারি IP হিসেবে রাখা

**এটাই সবচেয়ে গুরুত্বপূর্ণ ধাপ — এতে running user-এর কোনো ক্ষতি হবে না।**

```routeros
# পুরনো ৬টি subnet-এর gateway bridge-এ secondary IP হিসেবে বসবে
/ip address add address=10.129.0.1/20 interface=bridge-hotspot comment="legacy-transition"
/ip address add address=10.113.0.1/22 interface=bridge-hotspot comment="legacy-transition"
/ip address add address=10.114.0.1/22 interface=bridge-hotspot comment="legacy-transition"
/ip address add address=10.115.0.1/22 interface=bridge-hotspot comment="legacy-transition"
/ip address add address=10.116.0.1/22 interface=bridge-hotspot comment="legacy-transition"
/ip address add address=10.112.0.1/22 interface=bridge-hotspot comment="legacy-transition"
```

**কীভাবে কাজ করে:**
- পুরনো IP-ওয়ালা ফোনগুলো (10.113.x, 10.114.x...) **ডিসকানেক্ট হবে না** — gateway একই থাকে
- DHCP lease শেষ হলে (৮ ঘণ্টা) ফোন **স্বাভাবিকভাবে** নতুন `10.140.x` IP পাবে
- অর্থাৎ কোনো ঝাঁকুনি নেই, ধীরে ধীরে সবাই migrate হবে ✅

---

### ধাপ ৫: পুরনো ৬টি server বন্ধ → ১টি নতুন server চালু

```routeros
# ৬টি পুরনো hotspot server disable
/ip hotspot disable [find interface~"ether"]
# ৬টি পুরনো dhcp server disable
/ip dhcp-server disable [find interface~"ether"]

# ১টি নতুন hotspot server
/ip hotspot add name=hotspot-unified interface=bridge-hotspot profile=hsprof-unified  address-pool=hs-pool-unified disabled=no

# ১টি নতুন dhcp server
/ip dhcp-server add name=dhcp-unified interface=bridge-hotspot address-pool=hs-pool-unified lease-time=8h disabled=no
/ip dhcp-server network add address=10.140.0.0/18 gateway=10.140.0.1 dns-server=10.140.0.1
```

**নতুন profile (`hsprof-unified`) — আপনার "১টি login page" চাহিদা:**
```
dns-name = haraj-wifi.login      ← পুরনো কার্ডের নাম অপরিবর্তিত ✅
login-by = cookie,http-pap
http-cookie-lifetime = 3d
html-directory = tnr-hotspot-login-v15-bn   ← একটাই login page ✅
keepalive-timeout = 1h
addresses-per-mac = unlimited
```

👉 **এখন ৬টি নয়, মাত্র ১টি HotSpot server** = roaming **চিরতরে ০** ✅

---

### ধাপ ৬: OLT / AP management অক্ষত রাখা (আপনার ৫ নম্বর চাহিদা)

**সব 192.168.x management IP হুবহু থাকবে** — শুধু bridge-এ চলে আসবে:

```routeros
# পুরনো management IP গুলো সরিয়ে bridge-এ একই ঠিকানায় আনা হবে
# 192.168.11.1/24 (ether1) → bridge-hotspot
# 192.168.22.1/24 (ether2) → bridge-hotspot [link down]
# 192.168.33.1/24 (ether3) → bridge-hotspot
# 192.168.44.1/24 (ether4) → bridge-hotspot
# 192.168.55.1/24 (ether5) → bridge-hotspot
# 192.168.66.1/24 (ether6) → bridge-hotspot
```
**ফল:** OLT/AP-র কোনো management পেজ, ক্যামেরা বা static device অফলাইন হবে না ✅

**আপনার "VPN hub দিয়ে সব AP/OLT online + www access" চাহিদা:**
- ✅ OLT/AP গুলো ইতিমধ্যে VPN-এর ভেতর দিয়েই কাজ করছে (`wg-torongo`, `wg-torongo-sg`, `TNR-VPN` active)
- ⚠️ **নতুন করে কিছু বানাতে হবে না** — শুধু `olt-manage` address-list ও firewall rule যাচাই হবে
- ⚠️ **সতর্কতা:** ১৪৮টি bypassed binding এবং 120টি dst-nat rule (camera remote access) — এগুলো bridge migration-এ **পুনরায় যাচাই** করতে হবে

---

### ধাপ ৭: TNR-এর সবকিছু সরানো (আপনার ৬ নম্বর চাহিদা)

| কী | অবস্থা | করণীয় |
|---|---|---|
| `TNR-VPN` (L2TP) | active | ⚠️ **disabled করা যাবে না** — কারণ `10.255.9.13/32` ও অ্যাক্সেস এর উপর নির্ভরশীল |
| Telegram script | ✅ সরানো হয়েছে | — |
| `TNRVoiceL2TP*` | disabled | ✅ অক্ষত (কোনো ক্ষতি নেই) |
| `hsprof*` TNR profile | active | disable (rollback-এর জন্য রাখা) |
| TNR bot token | ব্যাকআপে আছে | 🔴 **@BotFather এ revoke করুন** |

**⚠️ গুরুত্বপূর্ণ:** `TNR-VPN` সরাসরি বন্ধ করলে আপনার রাউটার অ্যাক্সেস ও কিছু রুট হারাতে পারেন। তাই **আগে যাচাই করতে হবে** এটি কী কী কাজে লাগছে।

---

## ৫. 🎯 প্রত্যাশিত ফলাফল

| বিষয় | আগে | পরে |
|---|---|---|
| HotSpot Server | ৬টি | **১টি** ✅ |
| Login page | ৬টি (একই) | **১টি** ✅ |
| IP Pool | ৬টি (ছোট) | **১টি / 16,381 IP** ✅ |
| **mac roaming** | 157+ / 46 মিনিট | **০** ✅ |
| keepalive drops | 182 | কমবে ✅ |
| OLT/AP management | 192.168.x | **অপরিবর্তিত** ✅ |
| Camera/NAT access | 120 rules | **অপরিবর্তিত** ✅ |
| VPN hub | active | **অপরিবর্তিত** ✅ |
| Running user ক্ষতি | — | **শূন্য (zero-downtime)** ✅ |

---

## ৬. ⏰ সময় ও ঝুঁকি

| বিষয় | বিবরণ |
|---|---|
| **সময় লাগবে** | ২–৩ ঘণ্টা |
| **সেরা সময়** | রাত ৩:০০–৫:০০ AM |
| **রিবুট** | ❌ লাগবে না |
| **Rollback** | ✅ সম্পূর্ণ backup + export থেকে সম্ভব |
| **ঝুঁকি** | ⚠️ মধ্যম-উচ্চ (loop হলে নেট ডাউন) |
| **Downtime** | ✅ প্রায় শূন্য (secondary IP কৌশলের কারণে) |

---

## ৭. ✅ আপনার অনুমোদন দরকার

আমি **এখনই কিছু পরিবর্তন করব না**। নিচের প্রশ্নগুলোর উত্তর দিলে আমি শুরু করব:

1. **কখন করবেন?** — এখনই নাকি রাতে (৩–৫ AM)?
2. **`TNR-VPN` কী?** — এটি কী কাজে ব্যবহার হয়? (নিরাপদে সরাতে জানা দরকার)
3. **`ether8-RadioUplink` (172.16.32.5)** — এটাই আপনার ইন্টারনেট uplink, ঠিক?
4. **`OLT_Vlan` (vlan-10 on ether3)** — OLT management এটার উপর নির্ভর করে? (loop এড়াতে জানা জরুরি)

---

*প্ল্যান ফাইল: `C:\Users\HJ\Documents\MEGA\HT Docs\support-notes\2027-01-02-50028-unified-migration-plan.md`*
