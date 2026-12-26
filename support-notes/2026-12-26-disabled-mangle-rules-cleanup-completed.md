# Mangle Table Cleanup Execution Report - 2026-12-26
**Task:** ম্যাঙ্গল টেবিল থেকে অপ্রয়োজনীয় ১০টি বন্ধ (`disabled=true`) রুল নিরাপদে ডিলিট করা  
**Router:** mikrotik1 (`vpn.torongo.app:50009` / `38.60.235.19:50009`)  
**Time of Execution:** ০৩:২৫–০৩:৩০ PM (Sat, Dec 26, 2026)  
**Execution Status:** **১০০% সফল ও লাইভ ভেরিফাইড (Cleaned & 100% Stable)**

---

## ১. সেফটি ব্যাকআপ (Pre-cleanup Backup)
রুল ডিলিট করার পূর্বে একটি ফ্রেশ সিস্টেম ব্যাকআপ সংরক্ষণ করা হয়েছে:
- **ব্যাকআপ ফাইল:** `before-mangle-cleanup.backup` (সফলভাবে তৈরি হয়েছে)।

---

## ২. সফলভাবে ডিলিটকৃত ১০টি নিষ্ক্রিয় ম্যাঙ্গল রুলস

দীর্ঘদিন ধরে বন্ধ থাকা নিচের ১০টি অপ্রয়োজনীয় রুলস সফলভাবে মুছে ফেলা হয়েছে:
1. `.id=*48` (VoiceRoute disabled) — রিমুভড
2. `.id=*9B` (VoiceRoute disabled) — রিমুভড
3. `.id=*36` (VoiceRoute disabled) — রিমুভড
4. `.id=*9C` (VoiceRoute disabled) — রিমুভড
5. `.id=*37` (VoiceRoute disabled) — রিমুভড
6. `.id=*9D` (VoiceRoute disabled) — রিমুভড
7. `.id=*C6` (change-mss `WA-TUNNEL-VPN1` disabled) — রিমুভড
8. `.id=*C7` (change-mss `WA-MUM-050` disabled) — রিমুভড
9. `.id=*C8` (change-mss `WA-WIF-L2TP` disabled) — রিমুভড
10. `.id=*C9` (change-mss `WA-MUM-L2TP` disabled) — রিমুভড

---

## ৩. অবশিষ্ট ২০টি সক্রিয় কোর রুলস (১০০% ক্লিন টেবিল)

ম্যাঙ্গল টেবিলে এখন আর কোনো অকেজো বা বন্ধ রুল নেই। শুধুমাত্র প্রয়োজনীয় ২০টি সক্রিয় রুল সুন্দরভাবে কাজ করছে:
1. **Tether Guard রুলস (৮টি):** `HS-TTL: ...` (অবৈধ মোবাইল হটস্পট শেয়ারিং ড্রপ করছে)।
2. **হোয়াটসঅ্যাপ বাইপাস রুলস (৫টি):** `wg-torongo-wp` (গ্রাহকদের হোয়াটসঅ্যাপ কল সচল রাখছে)।
3. **ইমো বাইপাস রুলস (৩টি):** `wg-torongo-sg-imo` (ইমো কল সচল রাখছে)।
4. **ভয়েস রাউটিং রুলস (২টি):** `VoiceRoute` (ভিওআইপি ট্র্যাফিক)।
5. **ওয়্যারগার্ড MSS রুলস (২টি):** `wg-torongo-mss` (টানেল ডাটা অপ্টিমাইজেশন)।

---

## ৪. লাইভ ভেরিফিকেশন ফলাফল

- **অবশিষ্ট মোট ম্যাঙ্গল রুল:** ২০টি (সবকয়টি লাইভ সক্রিয়)।
- **সক্রিয় ইউজার সংখ্যা:** **২৯৮ জন গ্রাহক** লাইভ কানেক্টেড আছেন।
- **ইন্টারনেট পিং টেস্ট:** `8.8.8.8` রেসপন্স টাইম **~৫১ ms** (0% Packet Loss)।

---
*রিপোর্ট সংরক্ষিত: `HT Docs/support-notes/2026-12-26-disabled-mangle-rules-cleanup-completed.md`*
