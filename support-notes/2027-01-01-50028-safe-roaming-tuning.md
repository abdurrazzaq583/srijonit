# 50028 (Haraj) — Safe Roaming Tuning (Step 1) অসম্পন্ন? → Applied

**Router:** `vpn.torongo.app:50028` (`hotel.haraj.net`) — CCR2116-12G-4S+, RouterOS 7.18.2  
**Date:** 2027-01-01 (Asia/Riyadh)  
**Mode:** Applied after backup; **কোনো সেশন কাটা হয়নি**, কোনো DNS পরিবর্তন হয়নি  
**Backup:** `before-roaming-safetune-20270101`

---

## ১. উদ্দেশ্য (Objective)

লগ বিশ্লেষণে পাওয়া গেছে `mac roaming to other hotspot server` = **176 বার** (2000 লাইন লগ বাফারে)। এর মূল কারণ — `DHCP lease-time` কম (30m/1h) হওয়ায় গ্রাহক এন্টেনা বদলালে দ্রুত নতুন IP লাগে এবং সাবনেট বদলে যায়। 

**ধাপ ১ (নিরাপদ):** DHCP lease time বাড়িয়ে roaming-এর প্রভাব কমানো — কোনো architecture পরিবর্তন ছাড়াই।

---

## ২. প্রয়োগ করা পরিবর্তন (Applied Changes)

| DHCP Server | Interface | আগের lease | নতুন lease |
|---|---|---|---|
| dhcp1 | ether1_Wave-Md:Eide | 30m | **8h** |
| dhcp2 | ether2 | 1h | **8h** |
| dhcp3 | ether3_Ap Jbbar | 1h | **8h** |
| dhcp4 | ether4_Masjid-Awfi | 1h | **8h** |
| dhcp5 | ether5_Olt-Odai | 1h | **8h** |
| dhcp6 | ether6-Olt-Khalaf | 1h | **8h** |

**কারণ:** বেশি lease সময় মানে — ফোন এক এন্টেনা থেকে অন্য এন্টেনায় গেলেও পুরনো IP কিছুক্ষণ ধরে রাখে, ফলে hotstpot session কম ভাঙে এবং কুকি দিয়ে দ্রুত পুনঃসংযোগ হয়।

---

## ৩. যা অপরিবর্তিত রাখা হয়েছে (Untouched — গুরুত্বপূর্ণ)

| বিষয় | মান |
|---|---|
| **DNS-name (সব প্রোফাইল)** | `haraj-wifi.login` — **অপরিবর্তিত** |
| `ip-of-dns-name` | 10.116.0.1 |
| `login-by` | cookie,http-pap |
| `http-cookie-lifetime` | 3d |
| `addresses-per-mac` | unlimited |
| HotSpot server / profile structure | ৬টি server, আগের মতোই |
| পুরনো 192.168.x ক্যামেরা/স্ট্যাটিক ডিভাইস | অক্ষত |

---

## ৪. যাচাইকরণ (Verification — পরিবর্তনের পরে)

| Metric | আগে (20:26) | পরে | ফলাফল |
|---|---|---|---|
| **Active users** | 798 | **811** | ✅ সেশন কাটেনি |
| **Ping 8.8.8.8** | 53ms / 0% loss | 53–54ms / 0% loss | ✅ ঠিক |
| **DNS entry** | haraj-wifi.login → 10.116.0.1 | একই | ✅ অপরিবর্তিত |
| DHCP lease (verify) | 30m/1h | 8h (সব ৬টি) | ✅ প্রয়োগ হয়েছে |

---

## ৫. প্রত্যাশিত ফলাফল

- **roaming ড্রপ কমবে** — ফোন কমবার নতুন IP নেবে
- **login page কম আসবে** — কুকি (3d) + দীর্ঘ lease-এর সমন্বয়ে
- **কোনো নেতিবাচক প্রভাব নেই** — existing session, camera, static device সব অক্ষত

---

## ৬. বাকি কাজ (Next Steps — অনুমতি সাপেক্ষে)

| অগ্রাধিকার | করণীয় | কে করবে |
|---|---|---|
| ১ | **AP চ্যানেল আলাদা করা** (2.4GHz: 1/6/11) + TX power কমানো | আপনার টিম (ফিজিক্যাল) |
| ২ | **`hs-ether2` link status যাচাই** (enabled কিন্তু user 0) | আমি (read-only) |
| ৩ | **Unified bridge migration** — roaming সম্পূর্ণ বন্ধের চূড়ান্ত সমাধান | আমি (রাতে, অনুমতিসাপেক্ষে) |

---

## ৭. সংক্ষিপ্ত সারমর্ম

- ✅ DHCP lease-time 8h (সব ৬টি server) — **সফল**
- ✅ 811 active user, 0% ping loss — **কোনো ক্ষতি হয়নি**
- ✅ DNS-name পরিবর্তন হয়নি (আপনার নির্দেশ মেনে)
- ⏳ roaming সম্পূর্ণ বন্ধ করতে AP tuning + unified migration বাকি

**রিপোর্ট ফাইল:** `C:\Users\HJ\Documents\MEGA\HT Docs\support-notes\2027-01-01-50028-safe-roaming-tuning.md`
