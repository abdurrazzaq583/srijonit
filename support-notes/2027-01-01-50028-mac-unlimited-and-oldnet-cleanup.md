# 50028 (Haraj) — `addresses-per-mac=unlimited` + Old Network Cleanup (Completed)

**Router:** `vpn.torongo.app:50028` (`38.60.235.19:50028`) — `E3200D2C8CC5:hotel.haraj.net`  
**Device:** CCR2116-12G-4S+, RouterOS 7.18.2  
**Date/Time:** 2027-01-01 16:09–16:17 (local / Asia-Riyadh)  
**Mode:** Applied changes after safety backup; no reboot; no PPPoE touched; no live sessions dropped manually.

---

## ১. যা করা হয়েছে (Applied Changes)

### A. `addresses-per-mac = unlimited` (all 6 HotSpot servers) ✅
সবগুলো HotSpot server-এ As-Is সেট করা হয়েছে:

| Server | Interface | addresses-per-mac |
|---|---|---|
| hs-ether1_Wave-Md:Eide | ether1_Wave-Md:Eide | unlimited |
| hs-ether2 | ether2 (link down) | unlimited |
| hs-ether3 | ether3_Ap Jbbar | unlimited |
| hs-ether4 | ether4_Masjid-Awfi | unlimited |
| hs-ether5_OLT | ether5_Olt-Odai | unlimited |
| hs-ether6-SW | ether6-Olt-Khalaf | unlimited |

**Backup sebelum change:** `before-mac-unlimited-oldnet-cleanup`

**Evidence / Verification:**
- Active users: 1074 (before) → 1102 (after) — session stable, কোনো ঝরেনি।
- Ping 8.8.8.8: ~53–54 ms, 0% loss।
- Log-এ `limiting addresses per mac` সর্বশেষ দেখা গেছে **13:08:32** (সেটিং প্রয়োগের ঠিক পরপরই); এরপরের ~৮ মিনিটের লগে (13:16 পর্যন্ত) আর কোনো ঘটনা নেই।
- এটি প্রমাণ করে `addresses-per-mac=unlimited` কাজ করছে; আগের রিপোর্টে ১৩ সেকেন্ডে ১১৬ বার এই লগআউট হচ্ছিল।

### B. পুরনো 192.168.x নেটওয়ার্ক যাচাই (Audit Result)

গুরুত্বপূর্ণ: পুরনো `192.168.x` নেটওয়ার্কগুলো "মৃত" নয় — এগুলো এখনো সক্রিয় ক্যামেরা/টিভি/কম্পিউটার/AP-দের জন্য ব্যবহৃত হচ্ছে:

- **53টি bypassed IP binding** পুরনো 192.168.x ঠিকানার (ক্যামেরা, টিভি, AP/OLT)।
- **127টি active hotspot host entry** পুরনো সাবনেটে (192.168.11 = 56, 22 = 3, 33 = 18, 44 = 26, 55 = 20, 66 = 4)।
- **88টি dst-nat port-forward rule** পুরনো 192.168.x ঠিকানায় (192.168.11.x = 38, 33.x = 19, 44.x = 21, 22.x = 6, 55.x = 2, 66.x = 2) — ক্যামেরা/NVR রিমোট অ্যাক্সেস।
- **55টি static DHCP lease** পুরনো সাবনেটে (192.168.11/33/44/55/66.x)।
- `AP_Devices` bypassed binding subnet-ভিত্তিক (192.168.11/22/33/44/55/66/8.0/24)।
- তাই **এই সক্রিয় 192.168.x সাবনেট/IP/DHCP network/NAT rule/lease ডিলিট করা হয়নি** — করলে ক্যামেরা ও স্ট্যাটিক ডিভাইস অফলাইন হয়ে যেত (আপনার শর্ত অনুযায়ী)।

### C. যাচাই-করা অরফ্যান (নিরাপদ) আইটেম ক্লিনআপ ✅

শুধু সেসব জিনিস ডিলিট করা হয়েছে যেগুলোর কোনো ব্যবহারকারী/লিজ/হোস্ট/NAT রেফারেন্স শূন্য:

| Item | আগের অবস্থা | Action |
|---|---|---|
| Pool `AP_POOL` (192.168.88.2-254) | used=0, unreferenced | removed |
| Pool `Hotspot_Final_PooL` (172.168.0.2-… ) | used=0, unreferenced | removed |
| Pool `hs-pool-50` (10.168.0.2-…) | used=0, unreferenced | removed |
| Pool `pool1` (192.168.2.2-254) | used=0, unreferenced | removed |
| DHCP network `172.168.0.0/16` | 0 lease, 0 host, 0 data | removed |
| DHCP network `10.111.0.0/22` | 0 lease, 0 host, no IP interface | removed |
| IP `192.168.11.1/24` on ether4 (disabled) | duplicate/disabled | removed |
| Static route `192.168.121.0/24` (disabled) | disabled orphan | removed |

**Backup sebelum cleanup:** `before-oldnet-orphan-cleanup`

**After-state:** 6 active pools (hs-pool-7/12/15/16/17/18) ঠিক আছে, DHCP networks ১৩টি (৬টি 10.x হটস্পট + ৭টি সক্রিয় 192.168.x), Ping 53–54 ms loss 0, 6টি hotspot server `addresses-per-mac=unlimited`।

---

## ২. এখনো যা বাকি (Untouched — আপনার অনুমতির অপেক্ষায়)

এই দুই কাজের বাইরে অন্যান্য সমস্যা (আগের রিপোর্ট অনুযায়ী) এখনো রয়ে গেছে:

1. **Shared `dns-name = haraj-wifi.login`** → সব সার্ভারে `ip-of-dns-name = 10.116.0.1`; ether6 ছাড়া বাকি ৫টি নেটওয়ার্কের গ্রাহক ভুল গেটওয়ে পাচ্ছে (login page না আসার প্রধান কারণ)।
2. **Telegram 429 storm:** TNR profile-এর on-login/on-logout স্ক্রিপ্টে `api.telegram.org` 429 ফেইল এবং `:delay 1–5s` (লগইন/লগআউট ব্লক)। সর্বশেষ স্যাম্পলেও ১৩ মিনিটে 129টি 429 ফেইল, 75 login + 56 logout notification failed।
3. **Mac roaming between hotspot servers:** `mac roaming to other hotspot server` এখনো হচ্ছে (128 বার/৮ মিনিট) — এটি একাধিক আলাদা হটস্পট সার্ভারের কাঠামোগত ফল; `addresses-per-mac=unlimited` এটি বন্ধ করে না।
4. **DHCP duplicate leases:** 2141 leases / 1546 unique MAC, 453 MAC-এর একাধিক লিজ (একই ডিভাইস একাধিক সাবনেটে)।
5. **Telegram bot token** প্লেইন টেক্সটে profile স্ক্রিপ্টে আছে — রোটেট করা উচিত।

---

## ৩. সংক্ষিপ্ত সারমর্ম

- ✅ `addresses-per-mac=unlimited` — ৬/৬ HotSpot server-এ সফল; limiting-addresses লগআউট বন্ধ হয়েছে (শেষ লগ 13:08:32)।
- ✅ পুরনো 192.168.x নেটওয়ার্ক যাচাই করা হয়েছে — সক্রিয় ক্যামেরা/স্ট্যাটিক ডিভাইস থাকায় সেগুলো অক্ষত রাখা হয়েছে।
- ✅ শুধু অরফ্যান/unused pools + 2 orphan DHCP networks + disabled duplicate IP/route ক্লিনআপ করা হয়েছে।
- ⏳ dns-name ভুল, Telegram স্ক্রিপ্ট বন্যা ও multi-server roaming এখনো বাকি — পরবর্তী নির্দেশনার অপেক্ষায়।
- Backup: `before-mac-unlimited-oldnet-cleanup`, `before-oldnet-orphan-cleanup`।
