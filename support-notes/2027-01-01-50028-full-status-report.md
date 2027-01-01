# 50028 (Haraj) — Full Status Report (Read-Only Check)

**Router:** `vpn.torongo.app:50028` (`hotel.haraj.net`) — CCR2116-12G-4S+, RouterOS 7.18.2  
**Check time (router):** 2027-01-01 20:26:07  
**Mode:** সম্পূর্ণ read-only চেক — কোনো কনফিগারেশন পরিবর্তন করা হয়নি। DNS-name অপরিবর্তিত।  
**Uptime:** 1d 22h 22m | CPU 15% | Free RAM 16.3 GB | Free disk 92 MB

---

## ১. সারসংক্ষেপ (Executive Summary)

রাউটারের স্বাস্থ্য **সম্পূর্ণ স্বাভাবিক** — কোনো ইন্টারনেট, DNS, NAT, Walled Garden বা resource সমস্যা নেই। **798 জন active user** স্বাভাবিকভাবে কাজ করছেন, ping 8.8.8.8 = 53ms (0% loss), 1.1.1.1 = 8ms (0% loss)।

Telegram script cleanup সফল — লগে `api.telegram.org` মাত্র **2 বার** (আগে 13 সেকেন্ডে 275+ ছিল)।

একমাত্র উল্লেখযোগ্য সমস্যা: **`mac roaming to other hotspot server` = 176 বার** — এটি multi-server architecture-এর কাঠামোগত ফল, যা আপনার পূর্বের নির্দেশ অনুযায়ী আপাতত অপরিবর্তিত রাখা হয়েছে।

---

## ২. যা ঠিক আছে (Verified OK)

| বিষয় | ফলাফল |
|---|---|
| HotSpot Servers | ৬টি enabled, `addresses-per-mac=unlimited` |
| DNS name | সব প্রোফাইলে `haraj-wifi.login` → `10.116.0.1` (**অপরিবর্তিত**) |
| Active Users | **798** (ether1=390, ether4=155, ether5=119, ether3=111, ether6=23) |
| Login method | mac-cookie=475, http-pap=252, admin=49, cookie=22 |
| NAT / Redirect | 120 rules; TCP/UDP 53→64872, TCP 80/443 redirect সক্রিয় |
| Walled Garden | `SmartISP` list accept — 172 entries (ispeasy API + google APIs সহ) |
| Ping WAN | 8.8.8.8 = 53ms / 1.1.1.1 = 8ms, **0% loss** |
| Default routes | wg-torongo / wg-torongo-sg + 172.16.32.5 active |
| Telegram scripts | বন্ধ — লগে মাত্র 2 টি এন্ট্রি |

---

## ৩. পর্যবেক্ষণ (Observations / Issues)

| # | সমস্যা | সংখ্যা | ব্যাখ্যা |
|---|---|---|---|
| ১ | `mac roaming to other hotspot server` | 176 | একই MAC এক এন্টেনা থেকে অন্য এন্টেনায় লাফাচ্ছে → সেশন কাটছে |
| ২ | `keepalive timeout` | 213 | 30m টাইমআউটের ফল; বেশিরভাগই roaming-এর কারণে ট্রিগার হয় |
| ৩ | `login failed` | 11 | স্বাভাবিকের চেয়ে সামান্য বেশি |
| ৪ | DHCP duplicate leases | 291 MAC | এক ডিভাইসে ২–৩টি লিজ (বহু-সাবনেট roaming) |
| ৫ | `dhcp ... without success` | 32 | কিছু client DHCP offer গ্রহণ করছে না (রিপিটার/কনফ্লিক্ট) |
| ৬ | `default` প্রোফাইলে `use-radius=true` | — | কোনো সার্ভার এই প্রোফাইল ব্যবহার করছে না — ক্ষতিকর নয় |
| ৭ | `hs-ether2` | — | enabled দেখাচ্ছে (পূর্বে link down ছিল) — যাচাই উচিত |

**মোট লগ বাফার:** 2000 লাইন (19:38:55 – 20:26:07) | logged in=505, logged out=538

---

## ৪. "Connected to device. Can't provide internet." — কারণ

এটি **Android-এর captive portal detection** আচরণ:

1. Wi-Fi-এ connect হওয়ার সাথে সাথে Android গুগলের `connectivitycheck.gstatic.com/generate_204`-এ টেস্ট রিকোয়েস্ট পাঠায়।
2. HotSpot লগইনের আগে MikroTik এই traffic redirect করে (TCP 80/443 → 64874/64875)।
3. Android সঠিক `204` response না পেয়ে ধরে নেয় **internet নেই** → "Connected to device. Can't provide internet."
4. এরপর "Switch network?" popup এলে **"Keep"/"Stay connected"** চাপলেই ব্রাউজারে লগইন পেজ আসে।

**অতিরিক্ত প্রভাবক:** `mac roaming` (176 বার) — লগইনের পর গ্রাহক এন্টেনা বদলালে সেশন কেটে যায় এবং নতুন সাবনেটে IP নিতে হয়, তখন আবার "no internet" দেখায়।

---

## ৫. প্রস্তাবিত পরবর্তী ধাপ (অনুমতি সাপেক্ষে)

| অগ্রাধিকার | করণীয় | প্রত্যাশিত ফল |
|---|---|---|
| ১ | `hs-ether2` link status যাচাই (enabled কিন্তু user 0) | অকার্যকর সার্ভার চিহ্নিতকরণ |
| ২ | Overlapping AP-এর channel আলাদা করা + TX power কমানো | roaming 176 → কমবে |
| ৩ | নিশ্চিত করা DHCP server গুলোতে `dns-server` দিলে captive portal দ্রুত resolve হবে | login page দ্রুত আসবে |
| ৪ | **Unified bridge migration** (দীর্ঘমেয়াদি) — low-traffic window দরকার | roaming সম্পূর্ণ বন্ধ |

**ডেলিভারি ফাইল:** `C:\Users\HJ\Documents\MEGA\HT Docs\support-notes\2027-01-01-50028-full-status-report.md`  
**Raw output:** `C:\Users\HJ\AppData\Local\Temp\inspect-50028-full-report.txt`
