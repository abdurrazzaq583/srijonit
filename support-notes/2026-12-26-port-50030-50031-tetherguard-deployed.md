# Tether Guard Deployment Report - Port 50030 & Port 50031 - 2026-12-26
**Target:** Port 50030 (`Motin_1`) এবং Port 50031 (`Room`) এ Selective Tether Guard স্থাপন  
**Time of Execution:** ০৫:৫০–০৬:০০ PM (Sat, Dec 26, 2026)  
**Execution Status:** **২টি রাউটারেই ১০০% সফল ও লাইভ ট্র্যাফিক ভেরিফাইড**  

---

## ১. সেফটি ব্যাকআপ (Pre-change Backup)
কাজ শুরুর আগে দুটি রাউটারেই ফ্রেশ সিস্টেম ব্যাকআপ নেওয়া হয়েছে:
- **Port 50030:** `before-ttl-deploy.backup` (সফল)
- **Port 50031:** `before-ttl-deploy.backup` (সফল)

---

## ২. রাউটারভিত্তিক কনফিগারেশন ও লাইভ রেজাল্ট

### ১. Port 50030 (`Motin_1-a87e0d11...` / RB5009UPr+S+)
- **RouterOS:** 7.24.8 (long-term)
- **HotSpot Interface:** `bridge-hotspot`
- **Active Users:** **৮৮ জন**
- **কনফিগারেশন:** 
  - Prerouting-এর সবার উপরে Jump rule কার্যকর।
  - DHCP, TTL 64, 128, 255, 1 এর জন্য Selective Return।
  - অবশিষ্ট অবৈধ টিটিএল-এর জন্য সরাসরি Mangle `action=drop`।
- **লাইভ কাউন্টার প্রমাণ:**
  - বৈধ মোবাইল ট্র্যাফিক (TTL=64): **২৭,৩৯৩টি প্যাকেট (৯.২৬ MB)** সচল।
  - অবৈধ শেয়ারিং ট্র্যাফিক (Drop Tethered): **১,২৩৫টি প্যাকেট (৫৫৭.৫ KB)** সরাসরি ড্রপ ও ব্লকড!
  - ব্লকলিস্ট ব্যান: **০ জন** (কোনো মূল ফোন ব্লক হবে না)।
  - ইন্টারনেট পিং: **~৫৬ ms** (0% Loss)।

### ২. Port 50031 (`Room-42d1b7aa...` / RB4011iGS+)
- **RouterOS:** 7.25.3
- **HotSpot Interface:** `LAN bridge 3-10`
- **Active Users:** **১ জন**
- **কনফিগারেশন:**
  - Prerouting Jump rule কার্যকর।
  - DHCP, TTL 64, 128, 255, 1 এর জন্য Selective Return।
  - অবশিষ্ট অবৈধ টিটিএল-এর জন্য সরাসরি Mangle `action=drop`।
- **লাইভ কাউন্টার প্রমাণ:**
  - বৈধ মোবাইল ট্র্যাফিক (TTL=64): **৪১১টি প্যাকেট** সচল।
  - ব্লকলিস্ট ব্যান: **০ জন**।
  - ইন্টারনেট পিং: **~১০ ms** (0% Loss)।

---

## ৩. সারসংক্ষেপ
উভয় রাউটারেই এখন আধুনিক **Selective Per-Packet Drop** মোড সক্রিয়। কোনো ব্লকলিস্ট বা আইপি ব্যান নেই—মূল ফোনের নেটে বিন্দুমাত্র সমস্যা হবে না, তবে হটস্পট অন করে কাউকে শেয়ার করার চেষ্টা করলে পেছনের ডিভাইসের ডাটা মাইক্রোটিকে ঢোকামাত্র ধ্বংস হয়ে যাবে।

---
*রিপোর্ট ফাইল: `HT Docs/support-notes/2026-12-26-port-50030-50031-tetherguard-deployed.md`*
