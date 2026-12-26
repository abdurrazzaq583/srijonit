# Tether Guard Optimization: Selective Per-Packet Drop (No IP Ban) - 2026-12-26
**Task:** মোবাইল হটস্পট অন রাখলেও মূল ফোনের নেট যাতে সচল থাকে কিন্তু পেছনের ডিভাইসের নেট সম্পূর্ণ বন্ধ থাকে এমন পলিসি কার্যকর করা  
**Router:** mikrotik1 (`vpn.torongo.app:50009` / `38.60.235.19:50009`)  
**Time of Execution:** ০৪:৫৫–০৫:০৫ PM (Sat, Dec 26, 2026)  
**Execution Status:** **১০০% সফল ও লাইভ ভেরিফাইড (Successfully Optimized & Live Active)**

---

## ১. সেফটি ব্যাকআপ (Pre-change Backup)
পরিবর্তন কার্যকর করার পূর্বে একটি ফ্রেশ সিস্টেম ব্যাকআপ সংরক্ষণ করা হয়েছে:
- **ব্যাকআপ ফাইল:** `before-ttl-per-packet-mode.backup` (সফলভাবে সংরক্ষিত)।

---

## ২. গৃহীত পদক্ষেপসমূহ (Modifications Done)

1. **আইপি ব্লকলিস্ট রুল অপসারণ (Filter Drop Rule Removed):**  
   ফিল্টার থেকে `chain=forward action=drop src-address-list=HS-TTL-BLOCKED` রুলটি (`.id=*2B`) মুছে দেওয়া হয়েছে। ফলে কোনো আইপি আর সম্পূর্ণভাবে নিষিদ্ধ (Blacklisted) হবে না।
2. **ম্যাঙ্গল অ্যাড্রেস-লিস্ট রুল অপসারণ (Address-List Adder Removed):**  
   ম্যাঙ্গল থেকে `action=add-src-to-address-list` রুলটি (`.id=*E3`) মুছে দেওয়া হয়েছে।
3. **বিদ্যমান ব্লকলিস্ট ফ্ল্যাশ (Flushed Blocklist):**  
   `HS-TTL-BLOCKED` তালিকা থেকে আটকে থাকা ১৭টি আইপি সম্পূর্ণ পরিষ্কার করা হয়েছে।
4. **সিলেক্টিভ প্যাকেট ড্রপ সক্রিয় (Per-Packet TTL Drop Retained):**  
   ম্যাঙ্গলে সরাসরি রুল কার্যকর রাখা হয়েছে:
   - `ttl=64 action=return` (মূল মোবাইল/আইফোনের ট্র্যাফিক — **১০০% আনলিমিটেড এলাও**)।
   - `ttl=128 action=return` (উইন্ডোজ পিসি ট্র্যাফিক — **১০০% এলাও**)।
   - `ttl=255, 1 action=return` (নেটওয়ার্ক ও লোকাল লিংক — **এলাও**)।
   - **অন্যান্য সব টিটিএল (TTL=63, 127 ইত্যাদি) -> `action=drop` (`.id=*E4`):**  
     মোবাইল হটস্পট হয়ে পেছনের কোনো ডিভাইস থেকে আসা প্যাকেট মাইক্রোটিকে আসামাত্র প্যাকেট-লেভেলে সাথে সাথে ড্রপ হয়ে যাবে!

---

## ৩. বর্তমান সক্রিয় ম্যাঙ্গল টেথারিং চেইন (Verified Live Mangle Chain)

```routeros
/ip firewall mangle
add chain=prerouting in-interface=bridge-hotspot jump-target=HS-TTL-CHECK action=jump comment="HS-TTL: Jump to Tether Guard"
add chain=HS-TTL-CHECK protocol=udp dst-port=67,68 action=return comment="HS-TTL: Allow DHCP"
add chain=HS-TTL-CHECK ttl=equal:64 action=return comment="HS-TTL: Allow TTL 64 (Android/iOS/Linux)"
add chain=HS-TTL-CHECK ttl=equal:128 action=return comment="HS-TTL: Allow TTL 128 (Windows)"
add chain=HS-TTL-CHECK ttl=equal:255 action=return comment="HS-TTL: Allow TTL 255 (Network)"
add chain=HS-TTL-CHECK ttl=equal:1 action=return comment="HS-TTL: Allow TTL 1 (Local link)"
add chain=HS-TTL-CHECK action=drop comment="HS-TTL: Drop Tethered Traffic"
```

---

## ৪. লাইভ ভেরিফিকেশন ফলাফল (Live Traffic Verification)

- **বৈধ মোবাইল ট্র্যাফিক (TTL=64):** **৩ কোটি ২৬ লাখ প্যাকেট (৮.৩৮ GB)** সফলভাবে পাস করছে।
- **অবৈধ পেছনের ডিভাইস প্যাকেট (Drop Tethered):** **২০,৬২৯টি প্যাকেট (৬.৬৮ MB)** সরাসরি ড্রপ হয়েছে এবং কাউন্টার বাড়ছে।
- **আইপি ব্লকলিস্ট ব্যান:** **০টি আইপি** (কোনো মূল ফোন এখন আর ব্লকে পড়বে না)।
- **সক্রিয় হটস্পট ইউজার:** **২৯২ জন গ্রাহক** লাইভ কানেক্টেড।
- **ইন্টারনেট সংযোগ:** Ping `8.8.8.8` রেসপন্স টাইম **~৫২ ms** (0% Loss)।

---

## ৫. ইউজার `A2:DF:14:B8:8C:5F`-এর বর্তমান অবস্থা ও সমাধান

- **বর্তমান অবস্থা:** ডিভাইসটির আইপি ব্লকলিস্ট থেকে মুক্ত। তবে ১৬:১৮ মিনিটে অ্যাডমিন রিসেট হওয়ার পর থেকে ডিভাইসটি এখনো হটস্পট লগইন পেজে লগইন করেনি (`authorized=false`)।
- **সমাধান:** গ্রাহককে ফোনের ব্রাউজারে `http://10.100.0.1` ওপেন করে তার কার্ড নম্বর **`752123789055`** দিয়ে লগইন করতে হবে। লগইন করলে তিনি ফোনে ফুল স্পিডে নেট পাবেন। তিনি হটস্পট অন করলেও তার নিজের নেট কখনোই বন্ধ হবে না, কিন্তু অন্য কেউ তার হটস্পট দিয়ে নেট পাবে না।

---
*রিপোর্ট সংরক্ষিত: `HT Docs/support-notes/2026-12-26-tether-guard-selective-drop-mode.md`*
