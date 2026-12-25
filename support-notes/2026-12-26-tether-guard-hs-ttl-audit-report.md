# Tether Guard (HS-TTL) Audit & Read-Only Report - 2026-12-26
**Router:** mikrotik1 (`vpn.torongo.app:50009` / `38.60.235.19:50009`)  
**Board & Architecture:** CCR1009-7G-1C-1S+ (tilegx, 9 cores)  
**RouterOS Version:** **7.24.6 (long-term)**  
**Status:** **Step 1: Read-Only Audit Report** (কোনো কনফিগারেশন পরিবর্তন করা হয়নি)

---

## ১. সরাসরি প্রশ্নের উত্তর (Direct Answer)

**না, এই রাউটারে নির্দেশিত স্ট্যান্ডার্ড "Tether Guard (HS-TTL)" ফুলভাবে বা সঠিকভাবে করা নেই।**

রাউটারে বর্তমানে একটি পুরনো ও অসম্পূর্ণ শেয়ারিং রোধের স্ক্রিপ্ট বিদ্যমান রয়েছে, কিন্তু নির্দেশিত স্ট্যান্ডার্ড **Tether Guard (HS-TTL)** আর্কিটেকচার (যেমন: বৈধ TTL 64, 128, 1, 255 ফিল্টারিং, DHCP UDP 67/68 এলাও এবং `HS-TTL:` কমেন্টযুক্ত রুল) এখানে কনফিগার করা নেই।

---

## ২. রাউটারের বর্তমান লাইভ অডিট (Live Audit Findings)

### ক. হটস্পট ইন্টারফেসসমূহ (HotSpot Interfaces):
- `ether1-bansar` -> সার্ভার: `hotspot1` (IP: `10.101.0.1/21`)
- `ether2-saleh` -> সার্ভার: `hs-ether2-saleh` (IP: `10.102.0.1/21`)
- `ether3-jahrany` -> সার্ভার: `hs-ether3-jahrany` (IP: `10.103.0.1/21`)
- `ether4-olt sehzad` -> সার্ভার: `hs-ether4-olt sehzad` (IP: `10.104.0.1/21`)
- `ether5-wave bansar` -> সার্ভার: `hs-ether5-wave bansar` (IP: `10.105.0.1/21`)
- `ether6` -> নিষ্ক্রিয় (`disabled=true`)

### খ. পিপিওই স্ট্যাটাস (PPPoE Scope Verification):
- `/interface pppoe-server server print`: **`COUNT=0`** (রাউটারে কোনো PPPoE সার্ভার নেই, এটি শতভাগ হটস্পট রাউটার)।

### গ. আইপিভি৬ স্ট্যাটাস (IPv6 Verification):
- `/ipv6 settings print`: **`disable-ipv6 = true`** (IPv6 গ্লোবালি বন্ধ রয়েছে)।

### ঘ. বর্তমানে রাউটারে যা বিদ্যমান আছে (Existing Legacy Rules):
রাউটারের `/ip firewall mangle`-এ ৬টি ইন্টারফেসের জন্য ১২টি পুরনো রুল পাওয়া গেছে:
```
1. chain=postrouting action=change-ttl new-ttl=set:1 out-interface=etherX comment="Hotspot_Sharing_Disabled_Out_etherX"
2. chain=forward action=add-src-to-address-list protocol=tcp address-list=Hotspot_Shared_User ttl=less-than:63 in-interface=etherX comment="Hotspot_Sharing_Disabled_In_etherX"
```

### ঙ. বর্তমান রুলের মারাত্মক ত্রুটিসমূহ:
1. **কোনো ড্রপ রুল নেই:** ফায়ারওয়াল ফিল্টারে (`/ip firewall filter`) `Hotspot_Shared_User` অ্যাড্রেস লিস্টটিকে ব্লক বা ড্রপ করার **কোনো রুল নেই!** ফলে ক্লায়েন্টের আইপি লিস্টে যুক্ত হলেও ইন্টারনেট বন্ধ হয় না।
2. **ডিএইচপিতে বাধা পড়ার ঝুঁকি:** ডিএইচপি রিকোয়েস্ট (UDP 67, 68) আলাদাভাবে এক্সেপ্ট/বাইপাস করা নেই।
3. **উইন্ডোজ/আইফোন অসামঞ্জস্যতা:** শুধুমাত্র টিসিপি এবং টিটিএল < ৬৩ ধরা হচ্ছে, কিন্তু উইন্ডোজ ডিভাইসের ডিফল্ট টিটিএল ১২৮ যা শেয়ার করলে ১২৭ হয়—তা ধরার কোনো নিয়ম নেই।
4. **স্ট্যান্ডার্ড টিটিএল গার্ড অনুপস্থিত:** স্ট্যান্ডার্ড আর্কিটেকচারের `HS-TTL:` কমেন্ট, `HS-TTL-BLOCKED` বা ROS 7 প্রিরউটিং টিটিএল গার্ড এখানে নেই।

---

## ৩. স্ট্যান্ডার্ড Tether Guard (HS-TTL) বনাম বর্তমান ব্যবস্থার তুলনা

| বৈশিষ্ট্য | বর্তমান রাউটারের পুরনো রুল | স্ট্যান্ডার্ড Tether Guard (HS-TTL) |
| :--- | :---: | :---: |
| RouterOS 7 অপ্টিমাইজড আর্কিটেকচার | ❌ না | ✅ হ্যাঁ (Prerouting / Forward Filter) |
| DHCP (UDP 67, 68) সুরক্ষিত বাইপাস | ❌ নেই | ✅ হ্যাঁ (নিশ্চিত বাইপাস) |
| বৈধ TTL এলাও (64, 128, 1, 255) | ❌ নেই | ✅ হ্যাঁ |
| কার্যকর ব্লকিং (Drop / Reject) | ❌ ফিল্টারে ড্রপ নেই | ✅ হ্যাঁ (অবৈধ টিটিএল ড্রপ) |
| কমেন্ট ও রোলব্যাক ট্র্যাকিং | ❌ পুরনো SmartISP কমেন্ট | ✅ `HS-TTL:` ও রোলব্যাক রেডি |

---

## ৪. পরবর্তী পদক্ষেপ (Awaiting Confirmation for Step 2)

আপনি অনুমতি দিলে সেফটি গাইডলাইন অনুযায়ী নিচের ক্রমানুসারে **Step 2 (Apply)** কার্যকর করা হবে:
1. প্রথমে সম্পূর্ণ নিরাপদ সিস্টেম ব্যাকআপ তৈরি: `/system backup save name=before-ttlguard`
2. পুরনো অকার্যকর রুলগুলো নিষ্ক্রিয়/পরিষ্কার করা।
3. ৫টি সক্রিয় হটস্পট ইন্টারফেসের জন্য RouterOS 7 স্ট্যান্ডার্ড **Tether Guard (HS-TTL)** রুল স্থাপন।
4. রোলব্যাক স্ক্রিপ্ট প্রস্তুত রাখা।

*রিপোর্ট সংরক্ষিত: `HT Docs/support-notes/2026-12-26-tether-guard-hs-ttl-audit-report.md`*
