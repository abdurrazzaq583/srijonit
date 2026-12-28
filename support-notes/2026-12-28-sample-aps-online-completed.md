# 4 Sample APs & Radios Online Deployment Completed (Gassala & Awfi)
**Execution Date:** 2026-12-28 15:00 (Asia/Riyadh)  
**Devices Deployed:** ৪টি নমুনা ডিভাইস (২টি Gassala থেকে, ২টি Awfi থেকে)  
**Verification:** **৪/৪টি ডিভাইসেই সরাসরি পাবলিক ইন্টারনেট থেকে `HTTP 200 OK` লাইভ ভেরিফাইড**  

---

## ১. লাইভ অনলাইন লিঙ্কসমূহ (বাংলাদেশ বা যেকোনো দেশ থেকে কোনো ভিপিএন ছাড়া)

| রাউটার সাইট | ডিভাইসের নাম ও ধরন | লোকাল আইপি | ব্র্যান্ড | পাবলিক সরাসরি ওয়েব লিংক | লাইভ স্ট্যাটাস |
| :--- | :--- | :---: | :---: | :--- | :---: |
| **Gassala** | **AP Bansar (Access Point)** | `192.168.121.2` | Ruijie Reyee | **`https://vpn.torongo.app:20226`** | ✅ `HTTP 200 OK` |
| **Gassala** | **P2P Radio Wave Saly (Radio Link)** | `192.168.122.8` | Wireless P2P | **`https://vpn.torongo.app:20230`** | ✅ `HTTP 200 OK` |
| **Awfi** | **Awfi AP 1 (Access Point)** | `192.168.111.2` | Ruijie Reyee | **`https://vpn.torongo.app:12980`** | ✅ `HTTP 200 OK` |
| **Awfi** | **Ubiquiti Radio 1 (P2P Radio Link)**| `192.168.15.2` | Ubiquiti airMAX | **`https://vpn.torongo.app:15980`** | ✅ `HTTP 200 OK` |

*(বিকল্প আইপি লিংক: `https://38.60.235.19:20226`, `https://38.60.235.19:20230`, `https://38.60.235.19:12980`, `https://38.60.235.19:15980`)*

---

## ২. প্রযুক্তিগত বাস্তবায়ন
1. **Awfi রাউটারে (`50025`):**
   - পোর্ট `12980` ➜ `192.168.111.2:443` (AP 1)
   - পোর্ট `15980` ➜ `192.168.15.2:443` (Ubiquiti Radio 1)
   - রেডিও সাবনেটের (`192.168.15.0/24`) জন্য Masquerade কার্যকর।
2. **Torongo VPN Hub-এ (`38.60.235.19`):**
   - পোর্ট `20226` এবং `20230` ➜ `10.10.0.10` (Gassala)
   - পোর্ট `12980` এবং `15980` ➜ `10.10.0.26` (Awfi)
3. **নিরাপত্তা ও অক্ষত অবস্থা:** কোনো চলমান ভিপিএন, পোর্ট বা সেটিংসে কোনো ব্যাঘাত ঘটেনি।

---
*রিপোর্ট ফাইল: `HT Docs/support-notes/2026-12-28-sample-aps-online-completed.md`*
