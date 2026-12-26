# Tether Guard (HS-TTL) Step 1: Read-Only Report
**Target Router:** mikrotik1 (`vpn.torongo.app:50009` / `38.60.235.19:50009`)  
**RouterOS Version:** **7.24.6 (long-term)** (CCR1009-7G-1C-1S+, 9 cores)  
**Status:** **Step 1: Read-Only Report (Clean State Verified — Awaiting Confirmation)**

---

## ১. প্রি-ক্লিনআপ স্ট্যাটাস (All Previous Rules Cleaned)
আপনার নির্দেশনা অনুযায়ী পূর্বের সমস্ত অসম্পূর্ণ ও পুরনো টেথারিং/শেয়ারিং রুলস রাউটার থেকে সম্পূর্ণরূপে মুছে ফেলে রাউটারকে ১০০% ফ্রেশ করা হয়েছে:
- পুরনো `Hotspot_Sharing_Disabled_*` রুলস: **মুছে ফেলা হয়েছে**
- `Hotspot_Shared_User` ও পুরনো অ্যাড্রেস লিস্ট: **মুছে ফেলা হয়েছে**
- পুরনো ইন্টারফেস লিস্ট: **মুছে ফেলা হয়েছে**
- বর্তমান ম্যাঙ্গল টেবিল: সম্পূর্ণ ফ্রেশ (শুধুমাত্র কোর ভয়েস/হোয়াটসঅ্যাপ রাউটিং মার্ক অক্ষত রয়েছে)।

---

## ২. হার্ডওয়্যার, ইন্টারফেস ও আর্কিটেকচার ডিটেকশন

1. **টার্গেট হটস্পট ইন্টারফেস (Auto-Detected):**
   - `/ip hotspot print` এবং `/interface print` অডিট করে দেখা গেছে সকল ফিজিক্যাল পোর্ট এখন একটি মাস্টার ব্রিজে পরিচালিত:
   - **টার্গেট ইন্টারফেস:** **`bridge-hotspot`**  
   *(এই একটি ইন্টারফেসে রুল বসালেই `ether1, ether2, ether3, ether4, ether5, ether6` সবকয়টি পোর্টের ট্র্যাফিক এক জায়গায় সর্বোচ্চ পারফরম্যান্সে সুরক্ষিত হবে।)*
2. **পিপিওই স্কোপ ভেরিফিকেশন (PPPoE Untouched):**
   - `/interface pppoe-server server print`: `COUNT = 0`
   - রাউটারে কোনো PPPoE সার্ভার বা ইউজার নেই। PPPoE সম্পূর্ণ অক্ষত।
3. **আইপিভি৬ স্ট্যাটাস (IPv6 Verification):**
   - `/ipv6 settings print`: `disable-ipv6 = true` (IPv6 বন্ধ রয়েছে)।
4. **RouterOS সংস্করণ সিলেক্টর:**
   - সংস্করণ: **RouterOS 7.24.6 (long-term)** -> **ROS 7 Standard Engine**।

---

## ৩. স্টেপ ২ তে কার্যকর করার প্রস্তাবিত রুলস (Proposed Rules)

নিরাপদ আর্কিটেকচারে কাস্টম চেইনে রুল স্থাপন করা হবে যাতে হোয়াটসঅ্যাপ/ভয়েস রাউটিং-মার্কে কোনো বাধা না পড়ে:

### ক. ম্যাঙ্গল রুলস (`/ip firewall mangle`):
```routeros
# ১. প্রিরউটিং থেকে কাস্টম চেইনে জাম্প:
/ip firewall mangle add place-before=0 chain=prerouting in-interface=bridge-hotspot action=jump jump-target=HS-TTL-CHECK comment="HS-TTL: Jump to Tether Guard"

# ২. ডিএইচপি নিরাপদ বাইপাস:
/ip firewall mangle add chain=HS-TTL-CHECK protocol=udp dst-port=67,68 action=return comment="HS-TTL: Allow DHCP"

# ৩. বৈধ ডিভাইসের ডিফল্ট TTL এলাও:
/ip firewall mangle add chain=HS-TTL-CHECK ttl=equal:64 action=return comment="HS-TTL: Allow TTL 64 (Android/iOS/Linux)"
/ip firewall mangle add chain=HS-TTL-CHECK ttl=equal:128 action=return comment="HS-TTL: Allow TTL 128 (Windows)"
/ip firewall mangle add chain=HS-TTL-CHECK ttl=equal:255 action=return comment="HS-TTL: Allow TTL 255 (Network)"
/ip firewall mangle add chain=HS-TTL-CHECK ttl=equal:1 action=return comment="HS-TTL: Allow TTL 1 (Local link)"

# ৪. অবৈধ টেথারিং ট্র্যাফিক শনাক্ত ও ড্রপ:
/ip firewall mangle add chain=HS-TTL-CHECK action=add-src-to-address-list address-list=HS-TTL-BLOCKED address-list-timeout=1m comment="HS-TTL: Add Tethered to Blocklist"
/ip firewall mangle add chain=HS-TTL-CHECK action=drop comment="HS-TTL: Drop Tethered Traffic"
```

### খ. ফায়ারওয়াল ফিল্টার রুল (`/ip firewall filter`):
```routeros
/ip firewall filter add place-before=0 chain=forward src-address-list=HS-TTL-BLOCKED in-interface=bridge-hotspot action=drop comment="HS-TTL: Drop Tethered Forward Traffic"
```

---

## ৪. সেফটি ও রোলব্যাক ব্যবস্থা

1. **ব্যাকআপ:** রুল বসানোর আগে `/system backup save name=before-ttlguard` নেওয়া হবে।
2. **জিরো ডিসরাপশন:** কোনো রিবুট ছাড়া লাইভ ট্র্যাফিক চালু রেখেই সম্পন্ন হবে।
3. **রোলব্যাক স্ক্রিপ্ট:**
   ```routeros
   /ip firewall mangle remove [find comment~"HS-TTL"]
   /ip firewall filter remove [find comment~"HS-TTL"]
   /ip firewall address-list remove [find list="HS-TTL-BLOCKED"]
   ```

---
*রিপোর্ট সংরক্ষিত: `HT Docs/support-notes/2026-12-26-tether-guard-step1-report.md`*
