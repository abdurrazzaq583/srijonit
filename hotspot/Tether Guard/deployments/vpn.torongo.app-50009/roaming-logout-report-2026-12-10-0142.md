# 50009 — বার বার logout / login page আসার কারণ (রিপোর্ট)

- **Router:** `vpn.torongo.app:50009` — CCR1009, RouterOS **7.24.6 (long-term)**, uptime 7h+
- **রিপোর্ট সময়:** 2026-12-10 01:42 (লোকাল) — রাউটার ঘড়ি 2026-12-09 22:38 (≈৩ ঘণ্টা পিছিয়ে)
- **পদ্ধতি:** read-only। `/log` বিশ্লেষণ (উইন্ডো **21:57 → 22:38, ৪১ মিনিট, ২০০০ লাইন**), active session ৩৭৮, host ৬৪২
- **কোনো কনফিগ বদলানো হয়নি**

---

## ১. লগ যা বলছে (মূল প্রমাণ)

৪১ মিনিটে মোট **২৬৭টি logout** — কারণভিত্তিক ভাগ:

| Logout reason | সংখ্যা | শতাংশ |
|---|---|---|
| `host removed: mac roaming to other hotspot server` | **১৯৮** | **৭৪%** |
| `keepalive timeout` | ৫২ | ১৯% |
| `host removed: dhcp entry overrides dynamic one` | ৯ | ৩% |
| `session timeout` | ৪ | ১.৫% |
| `admin reset` | ২ | <১% |
| `host removed: overrided by static entry` | ২ | <১% |

- ৪২ মিনিটে **৪৬ জন আলাদা ইউজার** roaming-এর কারণে logout হয়েছে।
- **২০ জন ইউজার** ৪ বার বা বেশি; সবচেয়ে খারাপ ইউজার **৪২ মিনিটে ২০ বার** (প্রতি ~২ মিনিটে একবার)।
- Roam-এর পর আবার login হয়েছে **p50 = 0s, p90 = 1s** ভেতরে (mac-cookie auto-login)। অর্থাৎ session ভাঙে, তারপর প্রায় সাথে সাথেই ফিরে আসে — কিন্তু সেই ১–২ সেকেন্ডেই ফোনের captive-portal check fail করে।

---

## ২. কেন হচ্ছে — কারণের শৃঙ্খল

### (ক) মূল কারণ: ৬টা আলাদা Hotspot server, আলাদা L2 segment
- বর্তমানে **৬টি hotspot server** আলাদা ৬টি পোর্টে: `hotspot1 (ether1-bansar)`, `hs-ether2-saleh`, `hs-ether3-jahrany`, `hs-ether4-olt sehzad`, `hs-ether5-wave bansar`, `hs-ether6`।
- **কোনো bridge নেই** (`/interface/bridge` খালি) → প্রতিটি পোর্ট আলাদা subnet: `10.101.0.0/21 … 10.106.0.0/21`।
- একই এলাকায় একই Wi-Fi SSID-তে একাধিক AP থাকলে ফোন এক AP থেকে আরেক AP-তে roam করে, আর সেই AP যদি **অন্য পোর্টে** থাকে — নতুন subnet, নতুন DHCP lease।
- RouterOS তখন MAC-টাকে "অন্য hotspot server-এ গেছে" ধরে **পুরনো session মুছে দেয়** → `mac roaming to other hotspot server`।
- এটাই **৭৪% logout-এর কারণ**।

### (খ) ফোন কেন login page দেখায়
- Session মুছে যাওয়ার ১–২ সেকেন্ডে ফোনের Android/iOS **captive-portal detection** fail করে → "Wi-Fi has no internet / Sign in to network" notification বা login page খোলে।
- mac-cookie আবার auto-login করে (৩৬৫/৩৭৮ active ইউজারের cookie আছে), কিন্তু ফোনের চোখে ওই মুহূর্তটা "নেট নেই" — তাই বার বার login page/notification আসে।

### (গ) DHCP lease ২ ঘণ্টা ৩০ মিনিট + subnet বদল
- প্রতি roam-এ নতুন subnet → নতুন IP। `dhcp entry overrides dynamic one` (৯টি) = একই MAC-এর পুরনো host entry নতুন lease-এ replace হয়ে session ভাঙছে।

### (ঘ) ৩ ঘণ্টা idle/keepalive policy
- Hotspot server: `idle-timeout=3h`, `keepalive-timeout=3h`; user profile `default`: `idle-timeout=3h`, `keepalive-timeout=3h`।
- Фон/chrome বন্ধ করে রাখা ডিভাইস ৩ ঘণ্টা পর logout হয় → ফিরে এসে login page। ৪১ মিনিটে **৫২টি keepalive timeout** দেখা গেছে।

### (ঙ) RADIUS/panel-এর session timeout
- `session timeout` ৪টি — RADIUS `Session-Timeout` attribute (প্যাকেজের validity) থেকে আসে; রাউটার এটি বাধ্য হয়ে মানে। প্যানেল-সাইড সেটিং দেখতে হবে।

### (চ) Randomized MAC
- ৩৭৮ active ইউজারের মধ্যে **১৩ জনের কোনো cookie নেই**। Android/iOS-এর "Private Wi-Fi Address" বদলালে বা "Forget network" করলে mac-cookie মেলে না → প্রতিবার সত্যিকারের login page + password।

---

## ৩.সংখ্যায় বর্তমান অবস্থা

| জিনিস | মান |
|---|---|
| Active session | ৩৭৮ |
| Host entry | ৬৪২ (authorized ৩৬৩, unauthorized ~২১৩, bypassed ৫১) |
| Cookie | ৮৪৭ (mac-cookie ৪৫২) — active-এর ৯৬.৫%-এর cookie আছে |
| Login-by (active) | mac-cookie ২০৩, http-pap ৮৪, mac ৭৩, cookie ১৭ |
| DHCP lease | ৭৯৫ (সব dynamic), lease-time **2h30m** |
| RADIUS interim | ৫ মিনিট, timeout ৫s |

---

## ৪. সমাধান — গুরুত্ব অনুযায়ী

### A. স্থায়ী সমাধান (সুপারিশ) — এক L2 ডোমেইন, এক hotspot server
- `ether1–ether6` এক bridge-এ (hardware offload সহ), তার ওপর **একটাই hotspot server**, এক /২০ pool + এক DHCP network।
- তাহলে AP বদলালেও IP/session একই থাকে → roaming-এ logout নেই, login page নেই।
- **কেন এখনই নয়:** IP subnet বদলাবে, ~৮০০ lease, NAT, queue, binding — সব ম্যাপ করতে হবে। **কম ট্রাফিকের সময় ১ ঘণ্টার maintenance window** দরকার। Backup + rollback plan সহ করা যাবে।

### B. মাঝারি সমাধান — L2 merge ছাড়া
- সব AP-তে **একই SSID**, একই security; AP-তে **802.11k/v/r** চালু; AP overlap কমিয়ে roaming কমানো।
- mac-cookie ইতিমধ্যে চালু (3d) — এটি রাখলে roam-এ অধিকাংশ ক্ষেত্রে auto-login হবে, তবে ছোট drop থাকবেই।

### C. এখনই নিরাপদে করা যায় (impact নেই)
1. **১২টি অপ্রয়োজনীয় address-only `regular` ip-binding** (`10.101–10.106/21`) সরানো — এগুলো কোনো কাজ করছে না, বরং `overrided by static entry` ধরনের conflict তৈরি করতে পারে। (আগের আলোচনায় ৬৪টি binding-এর মধ্যে এই ১২টি; subnet allow গুলো আলাদা)।
2. RADIUS/panel-এ **Session-Timeout** কম আছে কিনা দেখা — ইচ্ছার বিরুদ্ধে logout হলে বাড়ানো।
3. যে ১৩ জনের cookie নেই — তাদের একবার "Forget network" করে আবার join করতে বলা (তাহলে নতুন mac-cookie তৈরি হবে)।

### D. রাউটার থেকে সমাধান হবে না
- Session reset-এর পর ফোনের captive-portal popup — এটি OS-এর আচরণ; L2 merge (A) ছাড়া সম্পূর্ণ বন্ধ হবে না।

---

## ৫. পরের ধাপ
- চাইলে **A**-এর জন্য পরিবর্তন-পরিকল্পনা (bridge + single hotspot + IP migration) লিখে দিতে পারি, তারপর আপনার সুবিধামত maintenance window-এ backup নিয়ে apply করব।
- অথবা **C.1** (১২টি অপ্রয়োজনীয় subnet binding remove) এখনই করে দিতে পারি — কোনো কাস্টমার প্রভাবিত হবে না।
