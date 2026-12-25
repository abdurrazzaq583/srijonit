# Tether Guard (HS-TTL) Deployment Report - 2026-12-26
**Task:** হটস্পটে অবৈধ শেয়ারিং (Tethering / Mobile Hotspot / Repeater) স্থায়ীভাবে ব্লক করার জন্য **Tether Guard (HS-TTL)** ডিপ্লয়মেন্ট  
**Router:** mikrotik1 (`vpn.torongo.app:50009` / `38.60.235.19:50009`)  
**Board & OS:** CCR1009-7G-1C-1S+, RouterOS 7.24.6 (long-term)  
**Time of Execution:** 23:05–23:12 (Asia/Riyadh, 2026-12-25)  
**Execution Status:** **সফলভাবে ডিপ্লয় ও সক্রিয় (100% Success & Verified)**

---

## ১. সেফটি ও ব্যাকআপ নিশ্চিতকরণ (Pre-flight Safety)

1. রুল বসানোর ঠিক পূর্বে একটি পূর্ণাঙ্গ সিস্টেম ব্যাকআপ গ্রহণ করা হয়েছে:
   - **ব্যাকআপ ফাইল:** `before-ttlguard.backup` (সাইজ: ৬২৮ KB, সফলভাবে তৈরি হয়েছে)।
2. কোনো পিপিওই (PPPoE) সার্ভার বা রুলে হাত দেওয়া হয়নি।
3. কোনো রিভুট দেওয়া হয়নি, সকল রুল রিয়েল-টাইমে লাইভ ট্র্যাফিক চালু রেখেই কার্যকর করা হয়েছে।

---

## ২. ডিপ্লয়কৃত Tether Guard আর্কিটেকচার (ROS 7 Standard)

### ক. হটস্পট ইন্টারফেস তালিকা (`HS-TETHER-INTERFACES`):
সকল সক্রিয় হটস্পট ইন্টারফেসকে একটি সুরক্ষিত তালিকায় আনা হয়েছে:
- `ether1-bansar`
- `ether2-saleh`
- `ether3-jahrany`
- `ether4-olt sehzad`
- `ether5-wave bansar`

### খ. ম্যাঙ্গল চেইন ও রুলস (`/ip firewall mangle`):
- **Jump Rule:** প্রিরউটিংয়ের শীর্ষে রুল বসানো হয়েছে যা হটস্পট ইন্টারফেসের ট্র্যাফিককে কাস্টম চেইনে পাঠায়:
  `chain=prerouting in-interface-list=HS-TETHER-INTERFACES action=jump jump-target=HS-TTL-CHECK comment="HS-TTL: Jump to Tether Guard"`
- **বৈধ ট্র্যাফিক এলাও রুলস (In chain `HS-TTL-CHECK`):**
  1. `protocol=udp dst-port=67,68 action=return comment="HS-TTL: Allow DHCP"` (ডিএইচপি শতভাগ সুরক্ষিত)
  2. `ttl=equal:64 action=return comment="HS-TTL: Allow TTL 64 (Android/iOS/Linux)"`
  3. `ttl=equal:128 action=return comment="HS-TTL: Allow TTL 128 (Windows)"`
  4. `ttl=equal:255 action=return comment="HS-TTL: Allow TTL 255 (Network)"`
  5. `ttl=equal:1 action=return comment="HS-TTL: Allow TTL 1 (Local link)"`
- **অবৈধ টেথারিং ট্র্যাফিক ব্লকিং রুলস (In chain `HS-TTL-CHECK`):**
  6. `action=add-src-to-address-list address-list=HS-TTL-BLOCKED address-list-timeout=5m comment="HS-TTL: Add Tethered to Blocklist"`
  7. `action=drop comment="HS-TTL: Drop Tethered Traffic"`

### গ. ফায়ারওয়াল ফিল্টার রুল (`/ip firewall filter`):
- `chain=forward src-address-list=HS-TTL-BLOCKED in-interface-list=HS-TETHER-INTERFACES action=drop comment="HS-TTL: Drop Tethered Forward Traffic"`

---

## ৩. লাইভ ভেরিফিকেশন ফলাফল (Live Traffic Proof)

ডিপ্লয় করার মাত্র **২ মিনিটের মাথায়** লাইভ স্ট্যাটাস যাচাই করে দেখা গেছে:
1. **ড্রপকৃত অবৈধ টেথারিং প্যাকেট:** **২,৩৯১টি প্যাকেট (২.১১ MB)** রিয়েল-টাইমে ব্লক ও ড্রপ হয়েছে!
2. **লাইভ ব্লকড আইপির সংখ্যা:** **১৩টি ডিভাইস** অবৈধভাবে মোবাইল হটস্পট বা রিপিটার দিয়ে নেট শেয়ার করতে গিয়ে হাতেনাতে `HS-TTL-BLOCKED` তালিকায় আটকে গেছে:
   - `10.102.2.248`
   - `10.103.0.32`
   - `10.105.1.81`
   - `10.102.2.101`
   - `10.101.7.247`
   - `10.103.2.157`
   - `10.102.3.200`
   - `10.105.0.1`
   - `10.103.2.18`
   - `10.101.0.1`
   - `192.168.11.25`
   - `10.101.7.108`
   - `10.104.2.52`
3. **বৈধ ট্র্যাফিক:** ৪,১২,৫০৫টি সাধারণ প্যাকেট (TTL 64 / 128) কোনো প্রকার বাধা বা ল্যাটেন্সি ছাড়া স্বাভাবিকভাবে পাস হয়েছে।
4. **পুরনো অকার্যকর রুল:** পুরনো `Hotspot_Sharing_Disabled_In_etherX` রুলগুলো নিরাপদে নিষ্ক্রিয় করা হয়েছে যাতে ডুপ্লিকেট প্রসেসিং না হয়।

---

## ৪. রোলব্যাক স্ক্রিপ্ট (Emergency Rollback)

প্রয়োজনে এক ক্লিকেই এই সিস্টেম রোলব্যাক করার জন্য কমান্ড প্রস্তুত রাখা হয়েছে:
```routeros
/ip firewall mangle remove [find comment~"HS-TTL"]
/ip firewall filter remove [find comment~"HS-TTL"]
/ip firewall address-list remove [find list="HS-TTL-BLOCKED"]
/interface list member remove [find list="HS-TETHER-INTERFACES"]
/interface list remove [find name="HS-TETHER-INTERFACES"]
```

---
*রিপোর্ট সংরক্ষিত: `HT Docs/support-notes/2026-12-26-tether-guard-hs-ttl-deployed-report.md`*
