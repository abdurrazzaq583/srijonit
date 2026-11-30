# রিপোর্ট — Static DHCP Lease (per MAC) করলে লাভ ও সমস্যা

**তারিখ:** 2026-12-01
**ডিভাইস:** `Mikroitk-0382368c-...` (RouterOS 7.25.1), Hotspot `hs-vlan602_HS` (address-pool=none)
**DHCP:** `dhcp2`, pool `hs-pool-13` (`10.21.0.2-10.21.31.254`), lease-time `1h`

---

## ১. সংক্ষিপ্ত রায়

✅ **সীমিত সংখ্যক (stable/real-MAC) নিয়মিত কাস্টমারের জন্য লাভজনক।**
⚠️ **সব ডিভাইসে করলে ঝামেলা** — কারণ **৩৪.৪% ডিভাইস random/private MAC** ব্যবহার করছে, তাদের MAC বদলালে static lease কাজ করবে না।
❌ **এটা re-login সমস্যার বিকল্প নয়** — লগইন এখনো লাগবে; IP শুধু স্থির থাকবে।

**আপনার পুলে জায়গা ample:** total `8189`, used `55`, free `8134` — ক্যাপাসিটি সমস্যা নেই।

---

## ২. Static DHCP Lease কী

`/ip dhcp-server lease add mac-address=XX:XX:... address=10.21.x.y server=dhcp2`
→ ওই MAC সবসময় ওই নির্দিষ্ট IP পাবে (permanent, lease-time নেই)।

`address-pool=none`-এর সাথে **সামঞ্জস্যপূর্ণ** — হটস্পট IP দেয় না, DHCP দেয়; static lease ঠিক এই জায়গাতেই IP পিন করে।

---

## ৩. লাভ (Benefits)

| লাভ | ব্যাখ্যা |
|---|---|
| **IP স্থির** | ডিভাইস নেটওয়ার্ক ছেড়ে ফিরে এলেও একই IP → hotspot host entry একই থাকে → সেশন continuity ভালো |
| **কম re-auth** | IP না বদলালে নতুন host entry তৈরি হয় না → কম লগইন প্রম্পট |
| **সহজ troubleshooting** | কোন কাস্টমার কোন IP-তে — লগ/বিলিং মিলানো সহজ |
| **QoS/firewall** | নির্দিষ্ট কাস্টমারের জন্য IP-ভিত্তিক queue/rule করা সহজ |
| **DHCP churn কম** | IP rotate হয় না |
| **hotspot-এ হস্তক্ষেপ নেই** | ip-binding-এর মতো সেশন ড্রপ/conflict হয় না |

---

## ৪. সমস্যা / ঝুঁকি (Risks)

| ঝুঁকি | বিস্তারিত | আপনার ডেটা |
|---|---|---|
| **Random/private MAC** | আধুনিক ফোন (Android/iOS) private Wi-Fi address ব্যবহার করে; MAC বদলালে static lease মেলে না, নতুন MAC dynamic IP পায়, পুরোনো lease খালি পড়ে থাকে | **৩১/৯০ (৩৪.৪%)** active MAC random |
| **ম্যানুয়াল রক্ষণাবেক্ষণ** | প্রতি কাস্টমার আলাদা lease; ডিভাইস বদলালে/নতুন কাস্টমার এলে হাতে update করতে হয় | বর্তমানে static=0 |
| **IP conflict** | ভুল/ব্যবহৃত IP দিলে দুই ডিভাইস একই IP পেতে চায় → নেটওয়ার্ক সমস্যা | সাবধানে free IP বা `make-static` দিয়ে করতে হবে |
| **Stale reservation** | কাস্টমার চলে গেলে lease থেকে যায়, IP আটকে থাকে | পুল বড় (8134 free) তাই ক্ষতি নেই, তবে clutter |
| **Range বদলালে ভাঙে** | ভবিষ্যতে pool range বদলালে (যেমন /19 migration) range-এর বাইরের static lease কাজ করবে না | মাইগ্রেশনের সময় খেয়াল রাখতে হবে |
| **Torongo sync** | বিলিং সিস্টেম DHCP/profile push করলে static lease ওভাররাইট হতে পারে (shared-users 2→1 ফিরে যাওয়ার মতো) | যাচাই দরকার |
| **লগইন বাইপাস নয়** | static lease দিলেও hotspot auth লাগবে; লগইন সমস্যা এতে solve হয় না | MAC-login ইতিমধ্যে আছে |

---

## ৫. নিরাপদে কীভাবে করবেন (যদি করেন)

**পদ্ধতি ১ — বর্তমান lease-কে static করা (সবচেয়ে নিরাপদ, conflict নেই):**
```routeros
/ip dhcp-server lease make-static [find where server="dhcp2" and dynamic=true]
```
> শুধু যারা এখন bound আছে তাদের পিন হবে। তবে random-MAC ডিভাইসগুলোকেও পিন করে ফেলবে — পরে MAC বদলালে stale হবে।

**পদ্ধতি ২ — নির্দিষ্ট কাস্টমার (real MAC) হাতে যোগ করা:**
```routeros
/ip dhcp-server lease add server=dhcp2 address=10.21.5.10 mac-address=AA:BB:CC:DD:EE:FF comment="customer-name"
```
> `10.21.5.10` অবশ্যই free হতে হবে (অন্য কেউ ব্যবহার করছে না)।

**আগে:** `/export file=before-static-lease` ব্যাকআপ; একটি টেস্ট ফোনে যাচাই।

---

## ৬. সুপারিশ

1. **সব ডিভাইসে নয়** — শুধু **stable/real-MAC নিয়মিত কাস্টমার** (CCTV, router, fixed device, বা যাদের MAC ইউনিভার্সাল) জন্য।
2. **Random-MAC ফোনের জন্য করবেন না** — ৩৪% ডিভাইস, লাভের চেয়ে ঝামেলা বেশি।
3. **Re-login ঠেকাতে ভরসা করবেন না** — সেটার সমাধান RADIUS MAC-login + cookie (ইতিমধ্যে সক্রিয়, নতুন IP-তে ১৪/১৪ auto-auth)।
4. **Torongo sync** কেন `shared-users` ফিরিয়ে দিচ্ছে সেটা আগে ঠিক করুন — নইলে static lease-ও টিকবে না।
5. যদি লক্ষ্য শুধু "একই IP রাখা" হয় এবং কাস্টমার সংখ্যা কম/স্থির — তাহলে static lease ঠিক আছে; বড় সংখ্যায় হলে automation/script দিয়ে MAC-বদল handle করতে হবে।

---

## ৭. চূড়ান্ত উত্তর

- **লাভ:** IP স্থির, কম churn, সহজ troubleshooting — **হ্যাঁ, আছে**।
- **সমস্যা:** random MAC (৩৪%), ম্যানুয়াল maintenance, IP conflict-এর ঝুঁকি, Torongo sync — **সতর্ক না হলে সমস্যা হবে**।
- **রুমিং/re-login:** static lease একা solve করবে না; MAC-login-ই আসল সমাধান।
- **সিদ্ধান্ত:** selective ভাবে করলে ভালো; সব কাস্টমারে একসাথে করবেন না।

---

_Read-only ডেটা: `StaticLease-Analysis.ps1` — active=104, leases=52, static=0, pool free=8134, random MAC=31/90 (34.4%)।_
