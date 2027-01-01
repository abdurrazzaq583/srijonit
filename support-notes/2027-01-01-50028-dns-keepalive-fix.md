# 50028 (Haraj) — DNS Name Fix & Keepalive Optimization

**Router:** `vpn.torongo.app:50028` (`hotel.haraj.net`)  
**Date:** 2027-01-01  
**Status:** **Applied** (Backup taken: `before-dns-fix-20270101`)

---

## ১. গৃহীত পরিবর্তন (Applied Changes)

### A. Unique DNS-Name per Profile ✅
প্রতিটি HotSpot প্রোফাইলে আলাদা `dns-name` বরাদ্দ করা হয়েছে যাতে ক্যাপটিভ পোর্টাল রিডাইরেক্ট সঠিক গেটওয়েতে হয়:
- `hsprof1` → `haraj1.login`
- `hsprof3` → `haraj2.login`
- `hsprof4` → `haraj3.login`
- `hsprof5` → `haraj4.login`
- `hsprof7` → `haraj5.login`
- `hsprof8` → `haraj6.login`

### B. DNS Static Records added ✅
`10.116.0.1` এ পয়েন্ট করা ৬টি নতুন স্ট্যাটিক DNS এন্ট্রি তৈরি করা হয়েছে।

### C. Keepalive Timeout Update ✅
সব প্রোফাইলে `keepalive-timeout` ৫ মিনিট থেকে বাড়িয়ে **১ ঘণ্টা (1h)** করা হয়েছে। এর ফলে ফোন স্ক্রিন লক বা idle অবস্থায় থাকলেও ঘনঘন সেশন ড্রপ হবে না।

---

## ২. পরবর্তী ধাপ (Pending Actions)
1. **Telegram Scripts:** TNR প্রোফাইল থেকে Telegram script সরানোর পর এখন API রেট-লিমিট জনিত এরর বন্ধ হওয়ার কথা। পরবর্তী চেক-আপে লগ ভেরিফিকেশন করা হবে।
2. **Bot Token:** @BotFather এ গিয়ে নতুন টোকেন জেনারেট করে আপডেট করতে হবে (আপনার করণীয়)।
3. **Roaming Fix:** এটি একটি দীর্ঘমেয়াদি কাজ (Unified Bridge migration), যা লো-ট্রাফিক উইন্ডোতে করতে হবে।

---
*রিপোর্ট ফাইল: `C:\Users\HJ\Documents\MEGA\HT Docs\support-notes\2027-01-01-50028-dns-keepalive-fix.md`*
