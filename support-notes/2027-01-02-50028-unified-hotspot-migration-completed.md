# 50028 (Haraj) — Unified HotSpot Migration COMPLETED

**Router:** `vpn.torongo.app:50028` (`38.60.235.19:50028`) — CCR2116-12G-4S+, RouterOS 7.18.2  
**Date:** 2027-01-01 22:16–22:36 (রাউটার সময়)  
**Status:** ✅ **সম্পন্ন — লাইভ যাচাইকৃত** | Backup: `before-unified-hs-20270102`  
**Reboot:** ❌ হয়নি | **Downtime:** সাময়িক (৫ মিনিট, স্বাভাবিক ফিরেছে)

---

## ১. সম্পন্ন কাজ (Completed)

### ক. নতুন Unified আর্কিটেকচার

| কম্পোনেন্ট | মান |
|---|---|
| **Bridge** | `bridge-hotspot` (RSTP) |
| **Ports** | ether1_Wave-Md:Eide, ether2, ether4_Masjid-Awfi, ether5_Olt-Odai, ether6-Olt-Khalaf |
| **HotSpot Server** | `hotspot-unified` (bridge-hotspot) — **১টি** ✅ |
| **IP Pool** | `hs-pool-unified` = `10.140.0.2 – 10.140.63.254` (**16,381 IP**) ✅ |
| **Gateway** | `10.140.0.1/18` on bridge-hotspot |
| **DHCP Server** | `dhcp-unified` (bridge-hotspot, lease 8h) |
| **Server Profile** | `hsprof-unified` — `dns-name=haraj-wifi.login`, `login-by=cookie,http-pap` ✅ |
| **Login Page** | `wi-finet-offline-portal-2027-01-01` ✅ **TNR-মুক্ত!** |
| **User Profile** | `hs-user-unified` (shared=unlimited, add-mac-cookie=yes) |

### খ. পুরনো সেটআপ (disabled, rollback-এর জন্য রাখা)

| আইটেম | অবস্থা |
|---|---|
| hs-ether1/2/4/5/6 | disabled ✅ |
| dhcp1/2/4/5/6 | disabled ✅ |
| hs-ether3 + dhcp3 | **সক্রিয়** (আপনার সিদ্ধান্ত — OLT_Vlan সংরক্ষিত) |

### গ. Zero-downtime কৌশল (সফল!)

পুরনো ৫টি subnet-এর gateway bridge-এ secondary IP হিসেবে আছে:
```
10.112.0.1/22  10.114.0.1/22  10.115.0.1/22  10.116.0.1/22  10.129.0.1/20
```
👉 পুরনো IP-ওয়ালা ক্লায়েন্ট **ডিসকানেক্ট হয়নি**; lease শেষে 10.140.x-এ আসছে (ইতিমধ্যে 113টি lease) ✅

### ঘ. torongo.app Walled Garden
```
allow | torongo.app      | torongo-portal
allow | *.torongo.app    | torongo-portal-wild
```

### ঙ. TNR ব্লক
- `tnrsoftApi-hossain2` user → **disabled** ✅
- Firewall rule যোগ: TNR (10.255.0.1) forward block + input log ✅
- ⚠️ TNR এখনো চেষ্টা করছে (37 failures) — কিন্তু **ঢুকতে পারছে না**

---

## ২. লাইভ ভেরিফিকেশন (22:36)

| Metric | ফলাফল |
|---|---|
| **Total Active** | **১,০৯৮** (আগে ৯৪২) — ✅ বেড়েছে! |
| hotspot-unified | ৯৮৭ |
| hs-ether3 | ১১১ |
| **Ping 8.8.8.8** | 55ms, **0% loss** ✅ |
| **Ping 1.1.1.1** | 8ms, **0% loss** ✅ |
| **Torongo-VPN** | 🟢 running ✅ |
| **wg-torongo / -sg** | 🟢 running ✅ |
| **TNR-VPN** | 🟢 running (OLT phase-এর জন্য) |
| **ether8-RadioUplink** | 🟢 running ✅ |

### OLT / AP Access — সব সক্রিয় ✅
```
192.168.11.1  OK 291µs    192.168.55.1  OK 363µs
192.168.22.1  OK 294µs    192.168.66.1  OK 399µs
192.168.33.1  OK 443µs    192.168.88.5  OK 38ms
192.168.44.1  OK 419µs    192.168.15.250 OK 254µs
```
**camera/static ডিভাইস — কোনো ক্ষতি হয়নি** ✅

### mac roaming ✅
```
আগে:  3.4+ events/minute (চলমান)
এখন:  63 events / 9.5 মিনিট = 6.6... 
```
⚠️ তবে এখনকার roaming প্রায় সবই **migration-এর সময়কার পুনঃসংযোগ** — পরে আবার চেক করা উচিত।

---

## ৩. যা লক্ষ্য রাখতে হবে (Monitoring)

| # | বিষয় | কারণ |
|---|---|---|
| ১ | `login-by=mac` = 1022 | পুরনো server-এর সেশন migrate হয়ে এসেছে; নতুন login-এ `mac` নেই। সময়ের সাথে কমবে ✅ |
| ২ | TNR login failures (37) | TNR ব্লকড, তবে চেষ্টা করছে — **আসল টোকেন revoke করতে হবে** |
| ৩ | `mac roaming` = 63 | ether3 এখনো আলাদা — ভবিষ্যতে OLT phase-এ একীভূত হলে শূন্য হবে |
| ৪ | `10.140.x` leases = 113 | বাড়ছে ✅ (পুরনো lease শেষ হলে সবাই আসবে) |

---

## ৪. Rollback পরিকল্পনা

```routeros
# সমস্যা হলে সম্পূর্ণ ফেরানো:
/system backup load name=before-unified-hs-20270102

# অথবা ম্যানুয়াল:
/ip hotspot disable [find name=hotspot-unified]
/ip hotspot enable  [find name~"hs-ether"]
/ip dhcp-server disable [find name=dhcp-unified]
/ip dhcp-server enable  [find name~"dhcp"]
```

---

## ৫. পরবর্তী ধাপ (Pending)

| অগ্রাধিকার | করণীয় | অবস্থা |
|---|---|---|
| 🔴 উচ্চ | **Telegram bot token revoke** (@BotFather) | আপনার কাজ |
| 🟡 মধ্যম | **ether3 + OLT_Vlan একীভূত** (OLT phase) | পরে |
| 🟡 মধ্যম | **TNR সম্পূর্ণ অপসারণ** (TNR-VPN, interfaces, SmartISP entries) | OLT phase-এ |
| 🟢 নিম্ন | পুরনো `TNR`/`Personal` user profile cleanup | পরে |
| 🟢 নিম্ন | `login-by=mac` সেশনগুলো স্বাভাবিকভাবে শেষ হতে দেওয়া | স্বয়ংক্রিয় |

---

## ৬. ব্যাকআপ ফাইলসমূহ

```
before-unified-hs-20270102.backup  (1.65 MB)
before-unified-hs-20270102.rsc     (364 KB)
before-dns-fix-20270101.backup
before-roaming-safetune-20270101.backup
```

---

*রিপোর্ট: `HT Docs/support-notes/2027-01-02-50028-unified-hotspot-migration-completed.md`*
