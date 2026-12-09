# 50009 — ৬ পোর্ট এক Bridge + এক Hotspot: কী কী বদলাবে, কে logout হবে

- **Router:** `vpn.torongo.app:50009` — CCR1009, RouterOS **7.24.6 (long-term)**
- **রিপোর্ট সময়:** 2026-12-10 01:55 (লোকাল)
- **পদ্ধতি:** শুধু **read-only** কনফিগ পড়া হয়েছে — **কোনো অপারেশন/পরিবর্তন করা হয়নি**

---

## ১. দুই লাইনে উত্তর

1. **ফিজিক্যাল কিছু বদলাতে হবে না** — কোনো কেবল, AP, OLT বা সুইচ সরাতে/বদলাতে হবে না। পুরোটাই **software bridge** (bridge interface + port add + IP move)।
2. **হ্যাঁ, কাজের মুহূর্তে সবাই একবার disconnect হবে** — ২–৫ মিনিট নেট বন্ধ থাকবে, তারপর বেশিরভাগ ডিভাইস **নিজে থেকেই** ফিরে আসবে (mac-cookie auto-login)। ক্যামেরা/TV/PC bypass ডিভাইসগুলো লগইনই চায় না — IP না বদলালে ওগুলো নিজে থেকেই অনলাইনে ফিরবে।

---

## ২. এখনকার অবস্থা (৬টি আলাদা L2)

| পোর্ট | Hotspot server | Client subnet | Management subnet | DHCP lease | Active | Host |
|---|---|---|---|---|---|---|
| ether1-bansar | hotspot1 | 10.101.0.0/21 | 192.168.121.0/24 | 159 | 68 | 130 |
| ether2-saleh | hs-ether2-saleh | 10.102.0.0/21 | 192.168.122.0/24 | 257 | 107 | 181 |
| ether3-jahrany | hs-ether3-jahrany | 10.103.0.0/21 | 192.168.123.0/24 | 212 | 114 | 178 |
| ether4-olt sehzad | hs-ether4-olt sehzad | 10.104.0.0/21 | 192.168.124.0/24 | 66 | 42 | 57 |
| ether5-wave bansar | hs-ether5-wave bansar | 10.105.0.0/21 | 192.168.125.0/24 | 92 | 59 | 110 |
| ether6 (down) | hs-ether6 | 10.106.0.0/21 | 192.168.126.0/24 | 0 | 0 | 0 |

- মোট: **786 dynamic lease, 390 active session, 642 host, cookie 847 (mac-cookie 452)**
- **bridge নেই**, VLAN নেই। প্রতিটি পোর্ট সম্পূর্ণ আলাদা L2 segment।

---

## ৩. দুইভাবে করা যায় — সুপারিশ A1

### A1. Bridge + **৬টি subnet অক্ষত রেখে** এক hotspot (সুপারিশ)
- ৬টি পোর্ট এক bridge-এ; সব ১২টি IP (৬×`10.10x.0.1/21` + ৬×`192.168.12x.1/24`) bridge-এর ওপর বসবে।
- একটাই DHCP server (bridge-এ), ভেতরে ৬টি network, একটাই pool (10.101.0.2–10.106.7.254)।
- একটাই hotspot server (bridge-এ), এক profile (`hsprof1` বা নতুন `hs-bridge`)।
- **সবাইর IP একই থাকবে** → ক্যামেরা, TV, PC, OLT/AP-র management IP, ৬৬টি dstnat port-forward — সব অক্ষত।
- শর্ত: এক hotspot server-এ ৬ subnet চলে, তবে apply-এর আগে ছোট টেস্ট উইন্ডোতে যাচাই করতে হবে (hotspot-address/dns-name এক করতে হবে)।

### A2. Bridge + এক subnet (10.96.0.0/12 ইত্যাদি)
- সব client-এর **IP বদলে যাবে** → ক্যামেরা/TV/dstnat/static device-গুলো ম্যানুয়ালি ঠিক করতে হবে।
- **প্রস্তাবিত নয়** — কাজ বেশি, ভাঙার ঝুঁকি বেশি।

---

## ৪. কার কী হবে (TV / Laptop / Camera / Mobile)

| ডিভাইস | কাজের মুহূর্তে | এরপর |
|---|---|---|
| **Mobile hotspot user** (390 active) | session কাটবে, ২–৫ মিনিট নেট বন্ধ | ৯৬.৫%-এর mac-cookie আছে → **নিজে থেকেই login**, পাসওয়ার্ড লাগবে না (কয়েক সেকেন্ড) |
| যে ~১৩ ডিভাইসের cookie নেই | session কাটবে | **একবার manual login** লাগবে (এরপর cookie তৈরি হবে) |
| **ক্যামেরা** (bypass) | ২–৩ মিনিট লিংক ডাউন | **login page নেই** — নিজে থেকেই অনলাইন; IP একই থাকলে কিছুই করতে হবে না (ওই সময় cloud/NVR রেকর্ডিং বন্ধ থাকবে) |
| **TV / PC / Laptop bypass** (`tv saudi`, `my computer` …) | একই | নিজে থেকেই ফিরবে, লগইন নেই |
| **PLANET AP/Switch** (bypass) | ম্যানেজমেন্ট IP সাময়িক ডাউন | IP একই → আবার reachable |
| **Static-IP ডিভাইস / port-forward** (৬৬টি dstnat) | — | A1-এ **অক্ষত**; A2-তে সব ভাঙবে |
| **কাস্টমারের নিজের রাউটার** (192.168.x/24 bypass) | একই | IP একই → অক্ষত |

---

## ৫. যেগুলো merge করার সময় অবশ্যই ঠিক করতে হবে (নইলে চুপচাপ ভাঙবে)

1. **Anti-sharing TTL mangle:** এখন ৬টি rule আলাদা `in-interface=etherX` দিয়ে কাজ করে। Bridge করার পর ট্রাফিক `bridge` interface-এ আসবে → **এই ৬টি rule আর match করবে না**, অর্থাৎ TTL anti-sharing **নীরবে বন্ধ** হয়ে যাবে। `in-interface=bridge` (বা `in-bridge-port-list`) দিয়ে নতুন করে লিখতে হবে।
2. **Hotspot server ৬ → ১:** profile, `hotspot-address` (১০.১০১/১০২/… আলাদা ছিল), `dns-name=gassala.login`, dynamic DNS entry — একটাই রাখতে হবে।
3. **DHCP ৬ → ১:** bridge-এ এক server + ৬ network + এক pool।
4. **Dynamic queue:** `hs-<hotspot1>` … `hs-<hs-ether6>` → একটাই `hs-<bridge>`; per-user queue (RADIUS) অপরিবর্তিত।
5. **ether6** এখন down — bridge-এ রাখলে ভবিষ্যতে spare হিসেবে ব্যবহার করা যাবে।
6. **NAT masquerade** `src=10.101–10.106 /21` — অপরিবর্তিতভাবে চলবে।
7. **Switch chip:** এই CCR1009-এ `switch1/switch2` invalid → **hardware offload নেই**, bridge software-এ চলবে। এখন CPU ১২%; কাজের পর CPU লোড দেখতে হবে (সাধারণত সমস্যা হবে না, কারণ লাইন ~৫০ Mbps)।

---

## ৬. ঝুঁকি (apply-এর আগে অবশ্যই যাচাই)

| ঝুঁকি | বিবরণ | প্রতিকার |
|---|---|---|
| **L2 loop** | যদি দুই পোর্ট একই switch/AP-এ যায়, বা `ether5-wave bansar` radio-link দিয়ে অন্য পোর্টের এলাকায় ফিরে আসে → bridge loop → পুরো নেট ডাউন | apply-এর আগে ফিজিক্যাল টপোলজি যাচাই; RSTP চালু রাখা |
| **Broadcast domain বড় হবে** | ৬ এলাকা এক L2; এখন ARP ~১৮০০ | CCR1009 সামলাবে; AP-গুলোতে broadcast বেশি যাবে |
| **Client isolation কমবে** | আগে আলাদা subnet ছিল, এখন সবাই এক L2-তে একে অন্যকে দেখতে পাবে | দরকার হলে AP-তে client isolation চালু |
| **এক hotspot-এ ৬ subnet** | টেস্ট না করে সরাসরি production-এ করা ঠিক নয় | কম ট্রাফিকে টেস্ট করে তারপর |

---

## ৭. ডাউনটাইম, সময় ও rollback

- **কাজের সময়:** ২০–৪০ মিনিট (bridge + IP move + DHCP/hotspot merge + mangle rewrite)
- **ইউজার ডাউনটাইম:** ~২–৫ মিনিট; তারপর অধিকাংশ auto-login
- **সেরা সময়:** রাত **৩–৫টা** (কম ট্রাফিক)
- **Rollback:** আগে নেওয়া `/system/backup/save` ফাইল restore, অথবা reverse steps — ~১০ মিনিট

---

## ৮. সিদ্ধান্ত

- **A1** করলে: ফিজিক্যাল পরিবর্তন **শূন্য**, IP পরিবর্তন **শূন্য**, শুধু **একবার সবার session reset** + ম্যানেজমেন্ট-প্লেনের (mangle/hotspot/DHCP) rewrite।
- এটাই roaming logout সম্পূর্ণ বন্ধ করার একমাত্র সঠিক উপায়।
- তবে **loop-check + A1 step-by-step plan** ছাড়া apply করা যাবে না।

> এই রিপোর্টে কোনো কনফিগ বদলানো হয়নি। পরবর্তী নির্দেশনা পেলে step-by-step migration plan (rollback সহ) তৈরি করা যাবে।
