# 50028 Telegram Script Cleanup Completed + Roaming Fix Plan

**Router:** `vpn.torongo.app:50028` (`hotel.haraj.net`, CCR2116-12G-4S+, RouterOS 7.18.2)  
**Date:** 2027-01-01 (Asia/Riyadh)  
**Status:** Telegram script removal **Completed & Verified**; Token rotation **User action required**; Roaming fix **Plan ready, confirmation needed**

---

## ১. সম্পন্ন কাজ: TNR প্রোফাইল থেকে Telegram Script অপসারণ

### কী করা হয়েছে
1. সেফটি ব্যাকআপ নেওয়া হয়েছে: `before-telegram-script-removal.backup`।
2. `/ip/hotspot/user/profile` এর `TNR` প্রোফাইলে থাকা:
   - `on-login` script (719 chars, 1–5s delay + `api.telegram.org` fetch)
   - `on-logout` script (899 chars, 1–5s delay + `api.telegram.org` fetch)
   
   দুটোই সম্পূর্ণ খালি করা হয়েছে। `default` ও `Personal` প্রোফাইলে আগে থেকেই কোনো script ছিল না এবং এখনো নেই।

### লাইভ ভেরিফিকেশন
| বিষয় | ফলাফল |
|---|---|
| `TNR` on-login / on-logout | খালি (script length 0) |
| `Telegram login notification failed` (পরিবর্তনের পরে) | **0** |
| `Telegram logout notification failed` (পরিবর্তনের পরে) | **0** |
| `limiting addresses per mac` | **0** |
| `api.telegram.org FAILED` (429) | পরিবর্তনের পরে **0** (আগের বাকি লগ বাদে) |
| Active hotspot users | **1127** (স্থিতিশীল) |
| Ping 8.8.8.8 | 53–55 ms, **0% loss** |
| CPU / free RAM | ~15% / ~16 GB free |
| Router reboot | **করা হয়নি** (live change) |

### গুরুত্বপূর্ণ নোট (পুরনো সেশন)
পরিবর্তনের সময় active থাকা ~1038টি সেশন পুরনো `on-logout` script cached অবস্থায় রাখতে পারে; সেগুলো logout হওয়ার সাথে সাথে Telegram fetch বন্ধ হবে। নতুন লগইনে আর কোনো delay/Telegram call হয় না (login notification fail = 0)। পুরনো সেশনগুলো DHCP/keepalive অনুযায়ী স্বাভাবিকভাবে drain হওয়ার পর `api.telegram.org` লগ সম্পূর্ণ বন্ধ হবে; এজন্য কোনো ইউজারকে জোর করে disconnect করা হয়নি।

---

## ২. Telegram Bot Token Rotation (ইউজার অ্যাকশন প্রয়োজন)

- RouterOS থেকে সরাসরি BotFather token revoke করা সম্ভব নয়।
- Router-এর active configuration থেকে Telegram script/token সরানো হয়েছে; তবে পুরনো ব্যাকআপ ফাইল (`before-telegram-script-removal.backup` এবং পুরনো TNR backup ফাইল) ও অন্যান্য জায়গায় পুরনো token থেকে যেতে পারে। তাই **token অবশ্যই exposed ধরতে হবে**।
- **করতে হবে:** Telegram-এ `@BotFather` → `/mybots` → বট নির্বাচন → `API Token` → **Revoke current token**।
- নতুন token দিয়ে পুনরায় RouterOS `on-login`/`on-logout` script দেওয়া যাবে না (লগইন ব্লকিং + 429 সমস্যা ফিরে আসবে)। দরকার হলে TNR/সার্ভার সাইড থেকে আলাদা queue/worker দিয়ে নোটিফিকেশন পাঠানো উচিত।

---

## ৩. Mac Roaming সমস্যা: কারণ ও প্রস্তাবিত সমাধান

### কারণ
বর্তমানে ৬টি আলাদা physical interface-এ ৬টি আলাদা Hotspot Server ও আলাদা subnet/pool চলছে:
- `hs-ether1_Wave-Md:Eide` → 10.129.0.1/20 (`hs-pool-7`)
- `hs-ether2` → 10.112.0.1/22 (`hs-pool-15`, link down)
- `hs-ether3` → 10.113.0.1/22 (`hs-pool-16`)
- `hs-ether4` → 10.114.0.1/22 (`hs-pool-17`)
- `hs-ether5_OLT` → 10.115.0.1/22 (`hs-pool-18`)
- `hs-ether6-SW` → 10.116.0.1/22 (`hs-pool-12`)

একই MAC যখন এক AP থেকে অন্য পোর্টের AP/OLT-এ চলে যায়, Hotspot host পুরনো server থেকে নতুন server-এ move হয় → `mac roaming to other hotspot server` log + session/cookie drop। এটা কোনো ছোট setting দিয়ে বন্ধ হয় না; একক L2 bridge + একক Hotspot Server ছাড়া স্থায়ীভাবে সমাধান হয় না।

### প্রস্তাবিত স্থায়ী সমাধান (Gassala-র সফল unified মডেল)
1. নতুন `bridge-hotspot` তৈরি করে ৬টি hotspot-facing interface (`ether1`, `ether3`, `ether4`, `ether5`, `ether6`; প্রয়োজনে `ether2` ও) একই L2 bridge-এ আনা।
2. নতুন unified subnet/pool: `10.140.0.0/18` (gateway `10.140.0.1`, pool `10.140.0.2–10.140.63.254`, ~16k IP)। `10.140.0.0/18` 현재 config-এ কোথাও ব্যবহৃত নয়।
3. ৬টি পুরনো Hotspot Server ও ৬টি DHCP Server নিরাপদভাবে disable করে **একটি** `hotspot-unified` (bridge-এর উপর) ও **একটি** `dhcp-unified` চালু।
4. **পুরনো subnet গুলোর gateway IP (.1) bridge-এ secondary IP হিসেবে রাখা হবে** (Gassala-র মতো) যাতে চলমান ক্লায়েন্টদের লিজ শেষ হওয়া পর্যন্ত এবং পুরনো 192.168.x cameras/static devices-এর gateway/IP অপরিবর্তিত থাকে।
5. পুরনো `192.168.x` static DHCP leases (৬০টি), `dst-nat` rules (৮৮টি), bypass IP bindings (১৪৮টি, server=any) ও `AP_Devices` management IP গুলো যাচাই করে unified server-এ migrate/সংরক্ষণ করা হবে।
6. Mangle-এর `Hotspot_Sharing_Disabled_*` rules-গুলো physical interface-এর বদলে bridge-এ update করতে হবে (নাহলে TTL/sharing policy কাজ করবে না)।
7. পুরনো TNR/hsprof profile গুলো disable/rollback-এর জন্য রেখে দেওয়া হবে।

### ঝুঁকি ও সময়
- এটি প্রোডাকশন আর্কিটেকচার পরিবর্তন; সব hotspot user-এর জন্য সংক্ষিপ্ত downtime লাগবে এবং তাদের নতুন subnet-এ reconnect/login হতে হবে (~1127 active users)।
- **কম ট্রাফিকের সময় (রাত ৩–৫টা) করা উচিত**; আগে ফ্রেশ backup নেওয়া হবে, RouterOS রিবুট করা হবে না।
- Camera/static/NAT break না করার জন্য ধাপে ধাপে verification ও প্রয়োজনে ব্যাকআপ থেকে rollback plan থাকবে।

### ইউজারের কনফার্মেশন প্রয়োজন
Roaming migration কি এখনই (বর্তমান peak time) করবেন, নাকি রাতের কম ট্রাফিক window-এ করবেন তা জানান। কনফার্ম করলে ধাপে ধাপে pre-check + backup + migration + live verification সম্পন্ন করা হবে।

---

### করা পরিবর্তনের ফাইল/ব্যাকআপ
- Router backup: `before-telegram-script-removal.backup` (নতুন, 2027-01-01 13:35)
- আগের backup: `before-dnsname-fix.backup`, `before-oldnet-orphan-cleanup.backup`, `before-mac-unlimited-oldnet-cleanup.backup`
- এই রিপোর্ট: `support-notes/2027-01-01-50028-telegram-cleanup-and-roaming-plan.md`
