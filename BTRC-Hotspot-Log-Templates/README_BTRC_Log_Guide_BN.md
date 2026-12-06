# BTRC রিপোর্টের জন্য Hotspot / PPPoE / Device Log — কী কী জমা দিতে হয় (CSV ফরম্যাট)

> **নোট (গুরুত্বপূর্ণ):** BTRC সাধারণত তদন্ত/পরিদর্শন/চাহিদাপত্র অনুযায়ী নির্দিষ্ট সময়ের লগ চায় এবং “prescribed format” নির্ধারণ করতে পারে। তাই চূড়ান্ত জমার আগে সংশ্লিষ্ট BTRC চাহিদাপত্র/LEA অনুরোধপত্রের ফরম্যাট মিলিয়ে নিন। নিচের টেমপ্লেটগুলো BTRC ISP Guideline (2020) এর ধারা 25.4 ও 38 (Cyber Cafe) এবং নতুন Fixed Telecom Service Provider Guideline (2025) এর ধারা 19.4/14.14-এ উল্লেখিত রেকর্ড/IPDR ক্ষেত্রের সাথে সামঞ্জস্য রেখে প্রস্তুত।

## ১) BTRC কী কী লগ রাখতে/দিতে বলে (সংক্ষিপ্ত)

| সূত্র | কী রাখতে হবে | সময়কাল |
|---|---|---|
| ISP Licensing Guideline, 2020 (cl. 25.4) | User's history records, system failure records, SNMP traffic data, bandwidth utilization records of individual user as daily log | কমপক্ষে ৩ মাস; LEA/Commission চাইলে নির্দিষ্ট রেকর্ড ৬ মাস |
| ISP Licensing Guideline, 2020 (cl. 38.10) Cyber Cafe | IP Log of users; BTRC/LEA চাইলে দিতে হবে | চাহিদা অনুযায়ী |
| Fixed Telecom Service Provider Guideline, 2025 (cl. 19.4) | CDR/IPDR/system logs; IPDR-এ source & destination IP (Public+Private), session start/end, data volume, service identifiers, subscriber identity, network resource utilization details; MAC address (licensee ও subscriber device); user's history/SNMP/bandwidth daily log; data session logs/info with IP | কমপক্ষে ১ বছর (বা BTRC নির্দেশ অনুযায়ী) |

**ব্যবহারিক নোট:** ২০২৩ সালে BTRC ISP guideline 25.4 আপডেটের প্রস্তাব করেছিল (৬ মাস live + ৬ মাস storage = ১ বছর)। বাস্তবে LEA/BTRC কখনো ৬ মাস/১ বছর চায়; তাই সক্ষম হলে ১ বছর রাখা নিরাপদ।

## ২) কোন রিপোর্টে কোন CSV ব্যবহার করবেন

| আপনার দরকার | CSV ফাইল | কখন ব্যবহার |
|---|---|---|
| PPPoE ইউজারের NAT/ইন্টারনেট সেশন লগ | `pppoe_nat_session_log_template.csv` | BTRC/LEA IPDR/NAT log চাইলে (কোন পাবলিক IP:Port কে কখন কোন ইউজার ব্যবহার করেছে) |
| Hotspot ইউজারের লগইন/সেশন লগ | `hotspot_user_session_log_template.csv` | Hotspot ইউজারের হিস্ট্রি/সেশন চাইলে |
| ডিভাইস/MAC লগ | `device_mac_log_template.csv` | কোন ডিভাইস/MAC কখন কোন ইউজার/IP পেয়েছে |
| শুধু Hotspot user + device লগ (একসাথে) | `hotspot_device_user_combined_template.csv` | **এখন যেটা লাগবে** — Hotspot ইউজার ও ডিভাইস লগ এক রিপোর্টে |

## ৩) ফিল্ড ব্যাখ্যা (BTRC/IPDR-এর জন্য গুরুত্বপূর্ণ)

### A. PPPoE NAT/Session Log (IPDR)
- `log_timestamp` — লগের সময় (YYYY-MM-DD HH:MM:SS, +06:00)
- `subscriber_id` — বিলিং/CRM সাবস্ক্রাইবার ID
- `pppoe_username` — PPPoE ID/username
- `subscriber_name` — গ্রাহকের নাম (KYC অনুযায়ী)
- `subscriber_mobile` — রেজিস্টার্ড মোবাইল
- `subscriber_nid` — NID (যদি থাকে)
- `connection_type` — PPPoE/Static/DHCP
- `mac_address` — গ্রাহক ডিভাইস/ONU/router MAC
- `private_ip` — গ্রাহককে দেওয়া প্রাইভেট/রিয়েল IP
- `private_port` — সোর্স পোর্ট
- `public_nat_ip` — NAT করা পাবলিক IP
- `public_nat_port` — NAT করা পাবলিক পোর্ট
- `destination_ip` — গন্তব্য IP
- `destination_port` — গন্তব্য পোর্ট
- `protocol` — TCP/UDP/ICMP
- `session_start_time` / `session_end_time` — সেশন শুরু/শেষ
- `upload_bytes` / `download_bytes` — ডাটা ভলিউম
- `nas_router_ip` / `nas_router_name` — কোন NAS/MikroTik থেকে লগ
- `action` — connect/disconnect/nat/session

### B. Hotspot User Log
- `login_time` / `logout_time` — লগইন/লগআউট সময়
- `hotspot_username` — hotspot user/phone/voucher
- `authenticated_mobile` — OTP/mobile (যদি থাকে)
- `subscriber_name` — নাম (জানা থাকলে)
- `nid_or_id_ref` — NID/ID রেফারেন্স (cyber cafe/hotspot KYC হলে)
- `mac_address` — ডিভাইস MAC
- `assigned_ip` — ইউজারকে দেওয়া IP
- `public_nat_ip` / `public_nat_port` — NAT IP/port (যদি NAT log আলাদা না থাকে)
- `ap_name` / `ap_location` / `nas_router_ip` — কোন AP/site/router
- `session_duration_seconds`, `upload_bytes`, `download_bytes` — ব্যবহার বিবরণ
- `termination_reason` — logout/timeout/admin-reset ইত্যাদি

### C. Device/MAC Log
- `first_seen` / `last_seen` — ডিভাইস প্রথম/শেষ দেখা গেছে
- `mac_address`, `assigned_ip`, `username`, `device_type`, `hostname`, `nas_router_ip`, `interface_ap`, `status`.

## ৪) জমা দেওয়ার আগে চেকলিস্ট
- সময়জোন স্পষ্ট করুন (`Asia/Dhaka`, +06:00)।
- BTRC যে সময়সীমা চেয়েছে ঠিক সেই সময়সীমার ডাটা দিন (যেমন: 2026-05-01 00:00:00 থেকে 2026-05-01 23:59:59)।
- পাবলিক IP চাওয়া হলে NAT/public IP কলাম অবশ্যই দিন; প্রাইভেট IP চাওয়া হলে private IP দিন; ভালো হলো দুইটাই দেওয়া।
- MAC address দিন (subscriber device)।
- CSV UTF-8 ফরম্যাটে দিন, হেডার সারি রাখুন।
- ফাইল নাম jelas করুন: `ISPName_PPPoE_NAT_Log_2026-05-01_to_2026-05-07.csv`।
- লগ পরিবর্তন/এডিট না করে সিস্টেম থেকে এক্সপোর্ট করুন; প্রয়োজনে hash/signature রাখুন।
- Hotspot/cyber cafe হলে CCTV/ইউজার পরিচয় রেকর্ডও আলাদা রাখতে হয় (guideline অনুযায়ী)।

## ৫) সোর্স (রেফারেন্স)
- BTRC, *Regulatory and Licensing Guidelines for Internet Service Provider (ISP), Bangladesh* (No. 14.32.0000.007.55.101.15.613, 15/12/2020), cl. 25.4, 38.10. https://lims.btrc.gov.bd/uploads/service_guideline/Regulatory%20and%20Licensing%20Guideline%20for%20Internet%20Service%20Provider%20%28ISP%29%20in%20Bangladesh.pdf
- BTRC, *Regulatory and Licensing Guidelines for Fixed Telecom Service Provider* (2025), cl. 19.2.4, 19.4 (IPDR/log retention/MAC), 14.14.10. https://btrc.gov.bd (published guideline copy: oraclecloud storage circular/guideline PDF).
- The Financial Express report (2023-08-22): proposed amendment to keep ISP user logs 6 months live + 6 months storage. https://thefinancialexpress.com.bd/home/isps-to-keep-records-of-users-for-one-year
