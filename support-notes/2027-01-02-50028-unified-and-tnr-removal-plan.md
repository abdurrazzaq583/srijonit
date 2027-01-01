# 50028 (Haraj) — Unified HotSpot + TNR Removal — Master Plan

**Router:** `vpn.torongo.app:50028` (`38.60.235.19:50028`) — CCR2116-12G-4S+, RouterOS 7.18.2  
**তারিখ:** 2027-01-02  
**স্ট্যাটাস:** 📄 **শুধু PLAN — কোনো operation করা হয়নি। আপনার অনুমোদনের অপেক্ষায়।**

---

## ১. আপনার চূড়ান্ত চাহিদা (Final Requirements)

| # | চাহিদা | পূর্ণ হবে কীভাবে |
|---|---|---|
| ১ | **১টি hotspot server** (৬টি বাদ) | ধাপ ৫ |
| ২ | **১টি login page** (`haraj-wifi.login` অপরিবর্তিত) | ধাপ ৫ |
| ৩ | **১৫ হাজার IP pool** | ধাপ ৪ — `10.140.0.0/18` = 16,381 IP |
| ৪ | সব hotspot পোর্ট **bridge** হয়ে ১ server দিয়ে চলবে | ধাপ ২–৩ |
| ৫ | **AP / P2P radio / OLT অক্ষত** (যোগাযোগ বিচ্ছিন্ন হবে না) | ধাপ ৬ |
| ৬ | **TNR-এর সব কিছু বাদ** | ধাপ ৭–৮ |
| ৭ | **TNR আর কখনো ঢুকতে পারবে না** | ধাপ ৮ |
| ৮ | **Torongo-VPN (SSTP) সবসময় কাজ করবে** | ধাপ ০ — সুরক্ষা-নিয়ম |
| ৯ | **`wg-torongo` / `wg-torongo-sg` অক্ষত** | ধাপ ০ — সুরক্ষা-নিয়ম |
| ১০ | **ether8-RadioUplink কখনো ছোঁব না** | ধাপ ০ — নিষিদ্ধ তালিকা |
| ১১ | **Telegram notification ঠিক থাকবে** | ধাপ ৯ (সাবধানে) |
| ১২ | **running user-এর ক্ষতি হবে না** | ধাপ ৩ (zero-downtime) |

---

## ২. 🔴 অস্পৃশ্য (PROTECTED) — কখনো একটি বাইটও বদলাব না

| আইটেম | মান | কারণ |
|---|---|---|
| `ether8-RadioUplink` | `172.16.32.6/30`, gw `172.16.32.5` | আপনার Internet uplink (আপনার নির্দেশ) |
| `Torongo-VPN` (SSTP) | `vpn.torongo.app:443` | আপনার প্রধান অ্যাক্সেস ✅ অক্ষত |
| `wg-torongo` | peer `p-54f91fc5.wg.torongo.app:4500` | Internet + অ্যাক্সেস ✅ অক্ষত |
| `wg-torongo-sg` | peer `p-211464ca.wg.torongo.app:51820` | ব্যাকআপ Internet ✅ অক্ষত |
| **সব `192.168.x` mgmt IP** | 11, 22, 33, 44, 55, 66, 8, 15 | OLT/AP/camera অ্যাক্সেস |
| **সব 120 dst-nat rules** | camera remote | রিমোট অ্যাক্সেস |
| **সব 148 bypassed binding** | camera/laptop/TV | static ডিভাইস |
| `wg-torongo-dns` scheduler | 30s interval | VPN endpoint auto-fix |
| `wg-torongo-sg-dns` scheduler | 30s interval | VPN endpoint auto-fix |
| `lo` loopback + `10.20.0.3`, `10.21.0.3` | WG addresses | VPN পরিচয় |
| `10.10.0.29/32` (Torongo-VPN) | dynamic | SSTP ঠিকানা |

---

## ৩. 📋 TNR-এর সম্পূর্ণ ফুটপ্রিন্ট (যা বাদ যাবে)

### ক. Interfaces (৮টি)
| Interface | Type | স্থিতি | করণীয় |
|---|---|---|---|
| `TNR-VPN` | l2tp-out | 🟢 **running** | ⚠️ disable (ধাপ ৮) |
| `TNRVoiceL2TP` | l2tp-out | disabled | remove |
| `TNRVoiceL2TP-BD` | l2tp-out | disabled | remove |
| `TNRVoiceL2TP-IL` | l2tp-out | disabled | remove |
| `TNRSOFT-Remote-sstp-S5` | sstp-out | disabled | remove |
| `TNRSOFT_Remote` | ovpn-out | disabled | remove |
| `TNRSOFT_Remote-L2TP-S5` | l2tp-out | disabled | remove |
| `TNRSOFT_Remote-PPTP` | pptp-out | disabled | remove |

### খ. ⚠️ **TNR-VPN কেন এত সাবধানে সরাতে হবে**
```
TNR-VPN = L2TP → server5.tnrsoft.com
Route:  10.255.0.1/32 → gw=TNR-VPN  (active=true)
```

**সতর্কতা:** `TNR-VPN` এখনো `running=true` এবং এর উপর একটি static route আছে। **সরাসরি বন্ধ করলে:**
- ⚠️ OLT/AP-র কিছু যন্ত্র হঠাৎ হারাতে পারে
- ⚠️ DHCP `without success` আরও বাড়তে পারে
- ✅ তবে **`Torongo-VPN` আলাদা** — এটা বন্ধ হবে না

**নিরাপদ পদ্ধতি:** আগে ২৪ ঘণ্টা **monitoring** — কে `10.255.0.1` ব্যবহার করছে তা খুঁজে বের করা, তারপর বন্ধ করা।

### গ. Users (৪টি)
| User | Group | করণীয় |
|---|---|---|
| `admin` | full | ✅ রাখুন (নিজের) |
| `torongo_haraj` | full | ✅ রাখুন (নিজের) |
| `support` | write | ⚠️ যাচাই — কার? |
| `tnrsoftApi-hossain2` | full | 🗑️ **remove (TNR অ্যাক্সেস)** |

### ঘ. SmartISP address-list — TNR entries (১৩টি)
```
tnrsoft.com, server1-5.tnrsoft.com, isp.tnrsoft.com, s3.tnrsoft.com
ispeasy.net: s1, s2, s3, s4, s5
```
⚠️ **সতর্কতা:** `ispeasy.net` গুলো **login page-এর API** হতে পারে! আগে যাচাই করতে হবে `tnr-config.js` কী ব্যবহার করে — তারপর বাদ দিতে হবে।

### ঙ. Mangle
```
MGL prerouting | mark-routing | TNR_VOICE → TNRVoiceRoute
```
⚠️ `TNRVoiceRoute` routing-mark-এর কোনো route নেই → **অকার্যকর নিয়ম**, নিরাপদে সরানো যাবে।

### চ. Address-lists
```
TNR_Voice (6), TNR_Voice_IP (31), TNR_Voice_IP2 (27)
```
⚠️ এর মধ্যে **WhatsApp/IMO IP** আছে (`web.whatsapp.com` ইত্যাদি)। এগুলো সম্ভবত `wg-torongo-sg-imo` route-এ ব্যবহার হচ্ছে — **যাচাই ছাড়া মুছবেন না**।

### ছ. Hotspot user profile `TNR`
```
profile=TNR users=1816 (মোট 1820-এর মধ্যে!)
```
🔴 **সবচেয়ে বড় কাজ।** ১,৮১৬ জন গ্রাহক এই profile-এ। unified migration-এ এদের নতুন profile-এ আনতে হবে — **কিন্তু কার্ডের login অপরিবর্তিত থাকবে**।

### জ. Hotspot user profile-এর scripts
```
TNR profile: on-login-len=0, on-logout-len=0  ✅ (আগে সরানো হয়েছে)
```
✅ **Telegram script ইতিমধ্যে নেই** — তাই লগইন আর ব্লক হচ্ছে না। আপনার "telegram notification thik thakbe" চাহিদা নিয়ে ধাপ ৯ দেখুন।

---

## ৪. 🧭 Unified আর্কিটেকচার (চূড়ান্ত চিত্র)

```
┌──────────────────────────── ether8-RadioUplink (172.16.32.6)  🔒 অস্পৃশ্য
│                              ↕ 172.16.32.5 = Internet
│
├─ Torongo-VPN (SSTP vpn.torongo.app)    🔒 অস্পৃশ্য — আপনার অ্যাক্সেস
├─ wg-torongo        🔒 অস্পৃশ্য — Internet
├─ wg-torongo-sg     🔒 অস্পৃশ্য — backup Internet
│
├─ bridge-hotspot  (RSTP, 10.140.0.1/18)
│    ├── ether1_Wave-Md:Eide   →  10.129.0.1 (secondary) ✅ legacy
│    ├── ether2                →  10.112.0.1 (secondary) — link down
│    ├── ether3_Ap Jbbar       →  10.113.0.1 (secondary) ✅
│    ├── ether4_Masjid-Awfi    →  10.114.0.1 (secondary) ✅
│    ├── ether5_Olt-Odai       →  10.115.0.1 (secondary) ✅
│    └── ether6-Olt-Khalaf     →  10.116.0.1 (secondary) ✅
│
│  🖥 HotSpot Server: hotspot-unified  ←  মাত্র ১টি ✅
│  📄 Profile: hsprof-unified (dns-name=haraj-wifi.login)
│  🌐 Pool: hs-pool-unified (10.140.0.2 – 10.140.63.254 = 16,381 IP)
│  📡 DHCP Server: dhcp-unified
│
└─ OLT_Vlan (vlan-10 on ether3)  ⚠️ আলাদা রাখা — loop এড়াতে
```

---

## ৫. 🛠️ ধাপে ধাপে পরিকল্পনা

### ধাপ ০ — সুরক্ষা প্রস্তুতি (Zero risk, ৫ মিনিট)
```routeros
/system backup save name=before-unified-20270102
/export file=before-unified-20270102
/tool ping 8.8.8.8 count=5      # baseline
```
**টেস্ট:** `Torongo-VPN` running? `wg-torongo` handshake < 2 মিনিট?

---

### ধাপ ১ — ২৪ ঘণ্টা Baseline Monitoring (Zero risk)
আগে জানতে হবে:
- `10.255.0.1` (TNR-VPN) কে ব্যবহার করে?
- `support` user কে?
- `ispeasy.net` কি login page-এ লাগে?

**কোনো পরিবর্তন নয় — শুধু log পড়া।**

---

### ধাপ ২ — নতুন bridge তৈরি (পোর্ট ছাড়াই)
```routeros
/interface bridge add name=bridge-hotspot protocol-mode=rstp comment="Unified"
```
⏸️ **এখানেই থামব** — পোর্ট যোগ করার আগে আপনার "Go" চাইব।

**টেস্ট:** `Torongo-VPN` still running? Ping ঠিক?

---

### ধাপ ৩ — পোর্ট একটি একটি করে যোগ (সবচেয়ে সংবেদনশীল)
```routeros
# ক্রম: সবচেয়ে কম-ব্যবহৃত থেকে বেশি-ব্যবহৃত
# ether2 (link down, 0 user) → ether6 (25 users) → ether5 (126)
# → ether4 (158) → ether3 (102) → ether1 (404, সবার শেষে)
```
প্রতিটি পোর্টের পর:
- ✅ Ping 8.8.8.8
- ✅ `Torongo-VPN` running
- ✅ Active user count (কমবে না)
- ✅ OLT/AP ping

⚠️ **Loop পরীক্ষা:** ether3 যোগ করার আগে ও পরে `OLT_Vlan` running আছে কি না দেখব।

---

### ধাপ ৪ — Unified pool + IP
```routeros
/ip pool add name=hs-pool-unified ranges=10.140.0.2-10.140.63.254
/ip address add address=10.140.0.1/18 interface=bridge-hotspot comment="Unified GW"
```
**নিরাপদ** — কিছুই ভাঙে না, শুধু নতুন যোগ হয়।

---

### ধাপ ৫ — 🔑 Zero-downtime: পুরনো gateway গুলো bridge-এ secondary IP
```routeros
# পুরনো ৬টি subnet-এর gateway bridge-এ আনা হবে
# 10.129.0.1/20, 10.113.0.1/22, 10.114.0.1/22,
# 10.115.0.1/22, 10.116.0.1/22, 10.112.0.1/22
```
**ফল:** চলমান ~800 users **ডিসকানেক্ট হবে না** ✅  
তাদের DHCP lease (৮ ঘণ্টা) শেষ হলে স্বাভাবিকভাবে `10.140.x` পাবে।

---

### ধাপ ৬ — নতুন unified HotSpot + DHCP চালু
```routeros
# ১টি profile (আপনার "১টি login page" চাহিদা)
/ip hotspot profile add name=hsprof-unified dns-name=haraj-wifi.login \
    html-directory=tnr-hotspot-login-v15-bn login-by=cookie,http-pap \
    http-cookie-lifetime=3d keepalive-timeout=1h

# ১টি server
/ip hotspot add name=hotspot-unified interface=bridge-hotspot \
    profile=hsprof-unified address-pool=hs-pool-unified disabled=no

# ১টি DHCP server
/ip dhcp-server add name=dhcp-unified interface=bridge-hotspot \
    address-pool=hs-pool-unified lease-time=8h disabled=no
/ip dhcp-server network add address=10.140.0.0/18 gateway=10.140.0.1 dns-server=10.140.0.1
```

---

### ধাপ ৭ — পুরনো ৬টি server disable (এক এক করে)
```routeros
# প্রতি disable-এর পর ২ মিনিট অপেক্ষা + টেস্ট
/ip hotspot disable [find name=hs-ether2]
/ip hotspot disable [find name=hs-ether6-SW]
/ip hotspot disable [find name=hs-ether5_OLT]
/ip hotspot disable [find name=hs-ether4]
/ip hotspot disable [find name=hs-ether3]
/ip hotspot disable [find name=hs-ether1_Wave-Md:Eide]
# DHCP servers-ও একইভাবে
```
**রোলব্যাক:** `/ip hotspot enable [find ...]` — সাথে সাথে ফিরে আসবে।

---

### ধাপ ৮ — TNR সরানো (নিরাপদ ক্রমে)

**৮ক. নিশ্চিত নিরাপদ (আগে):**
```routeros
/interface l2tp-client remove [find name~"TNRVoiceL2TP"]
/interface ovpn-client remove [find name="TNRSOFT_Remote"]
/interface l2tp-client remove [find name="TNRSOFT_Remote-L2TP-S5"]
/interface pptp-client remove [find name="TNRSOFT_Remote-PPTP"]
/interface sstp-client remove [find name="TNRSOFT-Remote-sstp-S5"]
/user remove [find name="tnrsoftApi-hossain2"]
```

**৮খ. ⚠️ যাচাই করে (পরে):**
```routeros
# 10.255.0.1 route + TNR-VPN — ২৪ ঘণ্টা monitoring-এর পর
/ip route remove [find dst-address="10.255.0.1/32"]
/interface l2tp-client remove [find name="TNR-VPN"]
```

**৮গ. SmartISP TNR entries:**
```
আগে যাচাই: tnr-config.js কী API ব্যবহার করে?
যদি শুধু ispeasy.net হয় → tnrsoft.com গুলো remove
```

---

### ধাপ ৯ — 🔔 Telegram notification (আপনার চাহিদা)

**সতর্কতা:** আগে এটা ৪২৯ রেট-লিমিট ও ১–৫ সেকেন্ড ব্লকিং ডিলে তৈরি করেছিল। এখন সরানো হয়েছে।

**নিরাপদ বিকল্প (নতুন করে সব করতে হবে না):**

| বিকল্প | কীভাবে | ঝুঁকি |
|---|---|---|
| **ক. RouterOS-এ ফেরানো** | `on-login`-এ ছোট script, **কোনো delay ছাড়া**, batch queue সহ | 🟡 429 ফিরতে পারে |
| **খ. TNR প্ল্যাটফর্ম ছাড়া অ্যাপ থেকে** | আপনার নিজের সার্ভার/বট | 🟢 কম |
| **গ. RouterOS-এ রাখা না** | শুধু লগ, পরে পড়া | 🟢 শূন্য |

👉 **প্রশ্ন:** Telegram notification কী তথ্য পাঠাত? (login/logout? কার?) — উত্তর পেলে নিরাপদ প্ল্যান দেব।

---

## ৬. 📊 প্রত্যাশিত ফলাফল

| বিষয় | আগে | পরে |
|---|---|---|
| HotSpot Server | ৬টি | **১টি** ✅ |
| Login page | ৬টি (একই) | **১টি** ✅ |
| IP Pool | ৬টি ছোট | **১৬,৩৮১ IP** ✅ |
| **mac roaming** | 157/46min | **০** ✅ |
| TNR interfaces | ৮টি | **০** ✅ |
| TNR user | ১টি (full) | **০** ✅ |
| Torongo-VPN | running | **running** ✅ |
| OLT/AP access | ১৯২.১৬৮.x | **অপরিবর্তিত** ✅ |
| Camera NAT | 120 rules | **অপরিবর্তিত** ✅ |
| Running user | ~811 | **শূন্য ক্ষতি** ✅ |

---

## ৭. ⏰ সময় ও ঝুঁকি

| বিষয় | বিবরণ |
|---|---|
| **মোট সময়** | ২–৩ ঘণ্টা (monitoring সহ ২৪ ঘণ্টা) |
| **সেরা সময়** | রাত **৩:০০–৫:০০ AM** (রাউটার সময়) |
| **রিবুট** | ❌ **কখনো নয়** |
| **Rollback** | ✅ প্রতিটি ধাপে সম্ভব |
| **সবচেয়ে ঝুঁকিপূর্ণ** | ধাপ ৩ (পোর্ট bridge) এবং ধাপ ৮ (TNR-VPN সরানো) |

---

## ৮. ✅ আপনার অনুমোদন দরকার

| # | প্রশ্ন | কেন দরকার |
|---|---|---|
| ১ | **`TNR-VPN` কী数据传输 করে?** কে `10.255.0.1` ব্যবহার করে? | নিরাপদে সরাতে |
| ২ | **`support` user** কার? | মুছব কি না |
| ৩ | **`ispeasy.net` কি login page-এর API?** | TNR entry মুছতে |
| ৪ | **Telegram notification** কী তথ্য পাঠাবে? | নিরাপদভাবে ফেরাতে |
| ৫ | **কখন করব?** এখনই নাকি রাত ৩–৫টা? | কম ট্রাফিক |
| ৬ | **`OLT_Vlan` (vlan-10 on ether3)** কী সার্ভিস দেয়? | Loop এড়াতে |
| ৭ | **আপনি কি সময়ে অনলাইনে থাকবেন?** | সমস্যা হলে সাথে সাথে |

---

## ৯. 🔄 Rollback পরিকল্পনা

```
সমস্যা হলে → /system backup load name=before-unified-20270102
                                  ↑
                    অথবা Backup থেকে শুধু ম্যানুয়াল ঠিক
```
প্রতিটি ধাপের আগে সিদ্ধান্ত নেব: **এগিয়ে যাও / ফিরে যাও**।

---

*প্ল্যান ফাইল: `support-notes/2027-01-02-50028-unified-and-tnr-removal-plan.md`*  
**কোনো operation করা হয়নি।**
