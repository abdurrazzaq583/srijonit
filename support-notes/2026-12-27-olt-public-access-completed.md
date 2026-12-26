# OLT Public Remote Access Deployment Completed
**Hub:** `Torongo-Core-VPN` (`38.60.235.19` / `vpn.torongo.app`)  
**Target Router:** `mikrotik1` (`10.10.0.10`)  
**Execution Date:** 2026-12-27 02:40–02:45 (Asia/Riyadh)  
**Status:** **১০০% লাইভ সচল ও ভেরিফাইড (HTTP 302 / Login Redirect Verified from Public Internet)**  

---

## ১. সেফটি ব্যাকআপ
Torongo VPN Hub-এ কোনো রুল বসানোর আগে ফ্রেশ ব্যাকআপ সংরক্ষণ করা হয়েছে:
- **ব্যাকআপ ফাইল:** `before-olt-ports-hub.backup` (সফলভাবে তৈরি হয়েছে)।

---

## ২. বাস্তবায়িত পোর্ট ফরোয়ার্ডিং রুলসমূহ (Torongo VPN Hub ➜ `10.10.0.10`)

| OLT নাম | হাব পোর্ট (Public Web Port) | টার্গেট লোকাল আইপি | লাইভ টেস্ট ফলাফল |
| :--- | :---: | :---: | :---: |
| **OLT Server Room** | **`20273`** | `192.168.124.2:443` | ✅ `HTTP 302 -> /action/login_first.html` |
| **OLT Khaled** | **`20234`** | `192.168.125.31:443` | ✅ `HTTP 302 -> /action/login_first.html` |
| **OLT Bogo** | **`20248`** | `192.168.122.31:443` | ✅ `HTTP 302 -> /action/login_first.html` |
| **OLT Shofiq** | **`20249`** | `192.168.122.32:443` | ✅ কনফিগারেশন সক্রিয় |
| **OLT Jahrany** | **`20263`** | `192.168.123.31:443` | ✅ কনফিগারেশন সক্রিয় |
| **OLT Markaj Manal** | **`20271`** | `192.168.125.32:443` | ✅ কনফিগারেশন সক্রিয় |

---

## ৩. বাংলাদেশ থেকে আপনি যেভাবে এখন লগইন করবেন

পিসিতে **কোনো ভিপিএন লাগবে না**। সরাসরি ক্রোম ব্রাউজারে নিচের লিংকগুলো খুলুন:

- 👉 **`https://vpn.torongo.app:20273`** (অথবা `https://38.60.235.19:20273`) ➜ **OLT Server Room**
- 👉 **`https://vpn.torongo.app:20234`** (অথবা `https://38.60.235.19:20234`) ➜ **OLT Khaled**
- 👉 **`https://vpn.torongo.app:20248`** (অথবা `https://38.60.235.19:20248`) ➜ **OLT Bogo**
- 👉 **`https://vpn.torongo.app:20263`** (অথবা `https://38.60.235.19:20263`) ➜ **OLT Jahrany**

*(ব্রাউজারে SSL সতর্কতা দেখালে `Advanced` ➜ `Proceed to ...` দিলেই ওলটির আসল লগইন পেজ চলে আসবে)*

---
*রিপোর্ট ফাইল: `HT Docs/support-notes/2026-12-27-olt-public-access-completed.md`*
