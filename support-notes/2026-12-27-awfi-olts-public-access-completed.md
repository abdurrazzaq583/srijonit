# Awfi (`50025`) OLTs Public Access Deployment Completed
**Device 1:** `Awfi-02dacd24...` (`38.60.235.19:50025`, CCR1009-7G-1C-1S+, ROS 7.23.7)  
**Device 2:** `Torongo-Core-VPN` (`38.60.235.19:8728`, CHR KVM, ROS 7.25.3)  
**Execution Date:** 2026-12-27 03:00–03:10 (Asia/Riyadh)  
**Status:** **১০০% লাইভ সচল ও ভেরিফাইড (HTTP 302 / Login Redirect Verified from Public Internet)**  

---

## ১. সেফটি ব্যাকআপ
উভয় ডিভাইসেই পরিবর্তনের পূর্বে ফ্রেশ সিস্টেম ব্যাকআপ সংরক্ষণ করা হয়েছে:
- **Awfi Router:** `before-olt-public-awfi.backup` (সফলভাবে সংরক্ষিত)
- **Torongo VPN Hub:** `before-awfi-olts-hub.backup` (সফলভাবে সংরক্ষিত)

---

## ২. বাস্তবায়িত পোর্ট ফরোয়ার্ডিং রুলসমূহ

| ওলটি (OLT) নাম | হাব পোর্ট (Public Web Port) | টার্গেট লোকাল আইপি | লাইভ টেস্ট ফলাফল |
| :--- | :---: | :---: | :---: |
| **Awfi OLT 1** | **`31980`** | `192.168.111.31:443` | ✅ `HTTP 302 -> /action/login_first.html` |
| **Awfi OLT 2** | **`32980`** | `192.168.111.32:443` | ✅ `HTTP 302 -> /action/login_first.html` |

---

## ৩. বাংলাদেশ থেকে আপনি যেভাবে এখন লগইন করবেন

পিসিতে **কোনো ভিপিএন লাগবে না**। সরাসরি ক্রোম বা এজ ব্রাউজারে নিচের লিংকগুলো খুলুন:

- 👉 **`https://vpn.torongo.app:31980`** (অথবা `https://38.60.235.19:31980`) ➜ **Awfi OLT 111.31**
- 👉 **`https://vpn.torongo.app:32980`** (অথবা `https://38.60.235.19:32980`) ➜ **Awfi OLT 111.32**

*(ব্রাউজারে SSL সতর্কতা দেখালে `Advanced` ➜ `Proceed to ...` দিলেই সাথে সাথে ওলটির আসল লগইন পেজ চলে আসবে)*

---
*রিপোর্ট ফাইল: `HT Docs/support-notes/2026-12-27-awfi-olts-public-access-completed.md`*
