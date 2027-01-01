# 50028 (Haraj) — HotSpot `dns-name` Fix (Completed)

**Router:** `vpn.torongo.app:50028` (`38.60.235.19:50028`) — `E3200D2C8CC5:hotel.haraj.net`  
**Device:** CCR2116-12G-4S+, RouterOS 7.18.2  
**Date/Time:** 2027-01-01 13:26 (router time) / 16:26 local  
**Mode:** Applied after safety backup; no reboot; no PPPoE touched; no manual session drop.

---

## ১. সমস্যা (Before)

সব ৬টি HotSpot profile-এ একই `dns-name = haraj-wifi.login` ছিল। ফলে RouterOS একটি মাত্র ডায়নামিক DNS বানিয়েছিল:

- `haraj-wifi.login → 10.116.0.1` (dynamic, type=A)
- সব ৬টি HotSpot server-এ `ip-of-dns-name = 10.116.0.1` দেখাচ্ছিল
- অথচ প্রতিটি server-এর নিজের gateway আলাদা (10.129.0.1 / 10.112.0.1 / 10.113.0.1 / 10.114.0.1 / 10.115.0.1 / 10.116.0.1)
- অর্থাৎ ether6 ছাড়া বাকি সব নেটওয়ার্কের গ্রাহক `haraj-wifi.login` রেজলভ করলে ভুল ঠিকানা 10.116.0.1 পাচ্ছিল → login page আসছিল না।

## ২. সমাধান (After)

প্রতিটি HotSpot profile-কে আলাদা unique `dns-name` দেওয়া হয়েছে (server ও gateway অনুযায়ী):

| Profile | Server (interface) | Gateway | নতুন dns-name |
|---|---|---|---|
| hsprof1 | hs-ether1_Wave-Md:Eide | 10.129.0.1 | **haraj1.login** |
| hsprof3 | hs-ether2 | 10.112.0.1 | **haraj2.login** |
| hsprof4 | hs-ether3 | 10.113.0.1 | **haraj3.login** |
| hsprof5 | hs-ether4 | 10.114.0.1 | **haraj4.login** |
| hsprof7 | hs-ether5_OLT | 10.115.0.1 | **haraj5.login** |
| hsprof8 | hs-ether6-SW | 10.116.0.1 | **haraj6.login** |

**Backup sebelum change:** `before-dnsname-fix`

## ৩. যাচাই (Verification)

- RouterOS ডায়নামিক DNS এন্ট্রি এখন সঠিক:
  - `haraj1.login → 10.129.0.1` (dynamic=A)
  - `haraj2.login → 10.112.0.1`
  - `haraj3.login → 10.113.0.1`
  - `haraj4.login → 10.114.0.1`
  - `haraj5.login → 10.115.0.1`
  - `haraj6.login → 10.116.0.1`
- পুরনো `haraj-wifi.login` ডায়নামিক এন্ট্রি আর নেই।
- প্রতিটি server-এর `ip-of-dns-name` এখন তার নিজের gateway-এর সাথে মিলে গেছে:
  - hs-ether1 → 10.129.0.1
  - hs-ether2 → 10.112.0.1
  - hs-ether3 → 10.113.0.1
  - hs-ether4 → 10.114.0.1
  - hs-ether5_OLT → 10.115.0.1
  - hs-ether6-SW → 10.116.0.1
- Active users: 1124 (before) → 1125 (after) — সেশন স্থিতিশীল।
- Ping 8.8.8.8: ~54 ms, 0% loss।
- System log-এ ৬টি profile পরিবর্তন সফলভাবে রেকর্ড হয়েছে (13:26:07–13:26:10), কোনো trap/error নেই।
- `addresses-per-mac=unlimited` সব সার্ভারে অপরিবর্তিত আছে।

## ৪. নোট

- `default` HotSpot profile-এ এখনো `dns-name = haraj-wifi.login` রয়ে গেছে, কিন্তু কোনো server ওটা ব্যবহার করে না (সব server নিজস্ব hsprof ব্যবহার করে), তাই এর কোনো ডায়নামিক DNS এন্ট্রি তৈরি হচ্ছে না। দরকার হলে এটিও পরে বদলানো যাবে।
- ক্লায়েন্টদের পুরনো `haraj-wifi.login` DNS রেজলভ আর কাজ করবে না (captive portal নিজেই নতুন নামে রিডাইরেক্ট করবে)।

## ৫. এখনো বাকি (Untouched)

1. **TNR profile-এর Telegram on-login/on-logout স্ক্রিপ্ট** — 429 বন্যা ও 1–5s ব্লক এখনো আছে।
2. **Mac roaming between hotspot servers** — আলাদা ৬টি সার্ভার কাঠামোর কারণে এখনো হচ্ছে।
3. **Telegram bot token** profile স্ক্রিপ্টে প্লেইন টেক্সটে — রোটেট করা উচিত।
