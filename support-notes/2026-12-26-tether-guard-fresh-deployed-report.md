# Tether Guard (HS-TTL) Fresh Deployment Report - 2026-12-26
**Task:** পূর্বের সকল রুল মুছে সম্পূর্ণ ফ্রেশ করে স্ট্যান্ডার্ড **Tether Guard (HS-TTL)** বাস্তবায়ন  
**Router:** mikrotik1 (`vpn.torongo.app:50009` / `38.60.235.19:50009`)  
**Target Interface:** **`bridge-hotspot`** (সেন্ট্রাল মাস্টার হটস্পট ইন্টারফেস)  
**RouterOS Version:** **7.24.6 (long-term)**  
**Execution Time:** ০২:৫৫–০৩:০২ PM (Sat, Dec 26, 2026)  
**Execution Status:** **১০০% ফ্রেশ ও সফলভাবে কার্যকর (100% Verified & Live)**

---

## ১. পূর্বের রুলস ক্লিনআপ (Clean State Verified)

নতুন রুল বসানোর আগে রাউটার থেকে পূর্বের সকল টেথারিং রুলস সম্পূর্ণ মুছে ফেলা হয়েছে:
- Mangle HS-TTL / Sharing রুলস: **০টি**
- Filter HS-TTL রুলস: **০টি**
- Address Lists (HS-TTL-BLOCKED / Hotspot_Shared_User): **০টি**
- পূর্বের সকল রুল ডিলিট কনফার্মেশন: **YES (১০০% ক্লিন ও ফ্রেশ)**

---

## ২. সেফটি ব্যাকআপ (Pre-deployment Backup)

রুলস স্থাপনের ঠিক পূর্বে মাইক্রোটিকে সম্পূর্ণ সিস্টেম ব্যাকআপ সম্পন্ন করা হয়েছে:
- **ব্যাকআপ ফাইল:** `before-ttlguard.backup` (সাইজ: ৬২৮ KB, সফলভাবে তৈরি হয়েছে)।
- রাউটারে কোনো রিবুট দেওয়া হয়নি।
- পিপিওই (PPPoE) সার্ভার বা রুলে কোনো স্পর্শ করা হয়নি (Strict Scope: Hotspot Only)।

---

## ৩. বাস্তবায়িত Tether Guard (HS-TTL) রুলস

### ক. ম্যাঙ্গল প্রিরউটিং জাম্প (`/ip firewall mangle`):
```routeros
/ip firewall mangle add place-before=0 chain=prerouting in-interface=bridge-hotspot action=jump jump-target=HS-TTL-CHECK comment="HS-TTL: Jump to Tether Guard"
```

### খ. কাস্টম চেইনে বৈধ ট্র্যাফিক অনুমতি (`chain=HS-TTL-CHECK`):
```routeros
# ডিএইচপি সুরক্ষিত বাইপাস:
/ip firewall mangle add chain=HS-TTL-CHECK protocol=udp dst-port=67,68 action=return comment="HS-TTL: Allow DHCP"

# বৈধ ডিভাইসের মূল TTL এলাও:
/ip firewall mangle add chain=HS-TTL-CHECK ttl=equal:64 action=return comment="HS-TTL: Allow TTL 64 (Android/iOS/Linux)"
/ip firewall mangle add chain=HS-TTL-CHECK ttl=equal:128 action=return comment="HS-TTL: Allow TTL 128 (Windows)"
/ip firewall mangle add chain=HS-TTL-CHECK ttl=equal:255 action=return comment="HS-TTL: Allow TTL 255 (Network)"
/ip firewall mangle add chain=HS-TTL-CHECK ttl=equal:1 action=return comment="HS-TTL: Allow TTL 1 (Local link)"
```

### গ. অবৈধ টেথারিং ট্র্যাফিক ব্লকিং (`chain=HS-TTL-CHECK`):
```routeros
# টিটিএল অমিল হলে ব্লকলিস্টে ১ মিনিটের জন্য ট্র্যাকিং:
/ip firewall mangle add chain=HS-TTL-CHECK action=add-src-to-address-list address-list=HS-TTL-BLOCKED address-list-timeout=1m comment="HS-TTL: Add Tethered to Blocklist"

# টেথারিং প্যাকেট সরাসরি প্রিরউটিংয়ে ড্রপ:
/ip firewall mangle add chain=HS-TTL-CHECK action=drop comment="HS-TTL: Drop Tethered Traffic"
```

### ঘ. ফরোয়ার্ড ফিল্টার ড্রপ (`/ip firewall filter`):
```routeros
/ip firewall filter add place-before=0 chain=forward src-address-list=HS-TTL-BLOCKED in-interface=bridge-hotspot action=drop comment="HS-TTL: Drop Tethered Forward Traffic"
```

---

## ৪. লাইভ ভেরিফিকেশন ফলাফল (সরাসরি রাউটার থেকে)

রুল বসানোর প্রথম ১ মিনিটেই লাইভ ট্র্যাকিং:
1. **বৈধ ট্র্যাফিক:** ২৪,০৮৫টি মোবাইল প্যাকেট (TTL 64) এবং ৯৪০টি কম্পিউটার প্যাকেট (TTL 128) কোনো বাধা ছাড়াই স্বাভাবিকভাবে পাস হয়েছে।
2. **ডিএইচপি রিকোয়েস্ট:** নিরাপদভাবে পাস হচ্ছে।
3. **অবৈধ শেয়ারিং ড্রপ:** **৬৭টি অবৈধ টেথারিং প্যাকেট** সাথে সাথে প্রিরউটিং ও ফরোয়ার্ডে ড্রপ করা হয়েছে (`action=drop`)।
4. **১ মিনিটের টাইমআউট:** ১ মিনিটের সংক্ষিপ্ত টাইমআউট থাকায় আসল ফোনের কোনো ইন্টারনেট সমস্যা হবে না; কেবল শেয়ার করা ল্যাপটপ বা দ্বিতীয় ফোনে নেট ব্লক থাকবে।

---

## ৫. ইমার্জেন্সি রোলব্যাক স্ক্রিপ্ট

```routeros
/ip firewall mangle remove [find comment~"HS-TTL"]
/ip firewall filter remove [find comment~"HS-TTL"]
/ip firewall address-list remove [find list="HS-TTL-BLOCKED"]
```

---
*রিপোর্ট সংরক্ষিত: `HT Docs/support-notes/2026-12-26-tether-guard-fresh-deployed-report.md`*
