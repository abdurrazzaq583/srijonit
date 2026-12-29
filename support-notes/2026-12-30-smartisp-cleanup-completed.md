# SmartISP List Cleanup & Torongo Walled Garden IP Configuration Completed
**Router:** `vpn.torongo.app:50009` (`mikrotik1`, Gassala, CCR1009)  
**Execution Date:** 2026-12-30 10:15–10:25 (Asia/Riyadh)  
**Target:** পুরনো ২০৭টি SmartISP/বাংলাদেশি ব্যাংক এন্ট্রি সম্পূর্ণ মুছে ফেলা এবং Torongo QR Portal Walled Garden IP রুল কার্যকর করা  
**Status:** **১০০% সফল ও লাইভ ভেরিফাইড (Cleaned & 100% Active)**  

---

## ১. সেফটি ব্যাকআপ (Safety Backup)
কাজটি করার পূর্বে একটি ফ্রেশ সিস্টেম ব্যাকআপ সংরক্ষণ করা হয়েছে:
- **ব্যাকআপ ফাইল:** `before-smartisp-cleanup.backup` (সফলভাবে সংরক্ষিত)।

---

## ২. গৃহীত পদক্ষেপসমূহ

1. **Walled Garden IP-তে Torongo ক্লাউড পোর্টাল যুক্তকরণ:**  
   কিউআর কোড স্ক্যান করে যাতে আনঅথেন্টিকেটেড গ্রাহকরা বিদ্যুৎগতিতে কার্ড রিচার্জ পেজে ঢুকতে পারেন, সেজন্য Walled Garden IP-তে সরাসরি কার্যকর করা হয়েছে:
   ```routeros
   /ip hotspot walled-garden ip
   add dst-host=*torongo.app action=accept comment="Torongo Portal QR Scan"
   ```
2. **পুরনো SmartISP Walled Garden ও Firewall রুল অপসারণ:**  
   - Walled Garden IP থেকে পুরনো `SmartISP` লিস্ট রিমুভ করা হয়েছে।
   - ফায়ারওয়াল ফিল্টারের `hs-unauth` চেইন থেকে `SmartISP` রুল (`*29` ও `*2A`) ডিলিট করা হয়েছে।
3. **SmartISP Address-List সম্পূর্ণ মুছে ফেলা:**  
   ফায়ারওয়াল অ্যাড্রেস-লিস্টে জমে থাকা ২০৭টি পুরনো বাংলাদেশি ব্যাংক ও বিকাশ এন্ট্রি স্থায়ীভাবে মুছে দেওয়া হয়েছে।

---

## ৩. লাইভ ভেরিফিকেশন ফলাফল

- **SmartISP অবশিষ্ট এন্ট্রি:** **০ (শূন্য — সম্পূর্ণ পরিষ্কার)**
- **বর্তমান Walled Garden IP রুল:**  
  `dst-host=*torongo.app | action=accept | cmt=Torongo Portal QR Scan`
- **সক্রিয় হটস্পট ইউজার:** **৪১৭ জন** গ্রাহক স্বাভাবিকভাবে কানেক্টেড আছেন।
- **ইন্টারনেট সংযোগ:** Ping `8.8.8.8` রেসপন্স টাইম **~৫১ ms** (0% Loss)।

---
*রিপোর্ট ফাইল: `HT Docs/support-notes/2026-12-30-smartisp-cleanup-completed.md`*
