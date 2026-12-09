# 50009 — এক Hotspot + ~১০,০০০ IP Pool: পরিকল্পনা ও প্রভাব রিপোর্ট

- **Router:** `vpn.torongo.app:50009` — CCR1009, RouterOS **7.24.6 (long-term)**
- **রিপোর্ট সময়:** 2026-12-10 02:14 (লোকাল)
- **অবস্থা:** শুধু **read-only** বিশ্লেষণ — **কোনো অপারেশন করা হয়নি**

---

## ১. আপনার আইডিয়া — সংক্ষেপে রায়

> ৬টি hotspot server বাদ → **একটি bridge + একটি hotspot server**, একটাই **~১০,০০০ IP-এর pool**।

**কাজ করবে, এবং roaming logout সম্পূর্ণ বন্ধ হবে।** কারণ এক L2 + এক subnet হলে AP বদলালেও IP/session একই থাকে। কিন্তু এর সাথে **৩টি বড় পরিবর্তন** আসবে:

1. **প্রতিটি ডিভাইসের IP একবার বদলাবে** (নতুন subnet) — session কাটবে, তারপর mac-cookie auto-login।
2. **Single point of failure** — এক hotspot/DHCP/bridge → সব এলাকা একসাথে ডাউন।
3. **NAT / TTL-mangle / ip-binding / queue — নতুন subnet অনুযায়ী লিখতে হবে**, নইলে চুপচাপ ভাঙবে।

---

## ২. নতুন ডিজাইন (সুপারিশকৃত সংখ্যা)

| উপাদান | বর্তমান | নতুন |
|---|---|---|
| Hotspot server | ৬টি (ether1–ether6) | **১টি** (`hotspot-main`, bridge-এ) |
| L2 | ৬টি আলাদা segment | **১টি bridge** (`br-hotspot`: ether1–ether6) |
| Client subnet | 6 × `10.10x.0/21` | **`10.128.0.0/18`** (16,382 usable) |
| Address pool | 6 × 2,046 | **`10.128.0.2 – 10.128.63.254`** (~16.3k; চাইলে ১০,২০০-এ trim) |
| DHCP server | ৬টি | **১টি** (bridge-এ), ১টি network |
| Gateway | 10.101.0.1 … 10.106.0.1 | **10.128.0.1** |
| Management subnet | 6 × `192.168.12x.0/24` | **অপরিবর্তিত** (bridge-এর ওপর থাকবে) |
| DNS name | `gassala.login` | `gassala.login` → **10.128.0.1** |

**কেন `/18`:** ১০,০০০ host-এর জন্য ন্যূনতম supernet `/18` (16,382 usable)। `/19` = 8,190 → কম পড়বে। `10.128.0.0/18` কোনো বর্তমান subnet (`10.101–10.106`, `10.10/10.40/10.50` VPN, `192.168.12x`) এর সাথে **overlap করে না**।

**অবশ্যই অপরিবর্তিত রাখতে হবে:** `192.168.121.1 – 192.168.126.1` (৬টি management /24)। কারণ **৩৮টি চালু dstnat port-forward** (AP/OLT-এর ওয়েব UI, যেমন `192.168.121.3:443`, `192.168.125.3:443`) শুধু এই subnet-গুলোর ওপর নির্ভর করে — এগুলো না বদলালে পোর্ট-ফরওয়ার্ড অক্ষত থাকবে।

---

## ৩. কনফিগ স্কেচ (apply করার সময়)

```rsc
# ১) Bridge
/interface bridge add name=br-hotspot protocol-mode=none
/interface bridge port add bridge=br-hotspot interface=ether1-bansar
/interface bridge port add bridge=br-hotspot interface=ether2-saleh
/interface bridge port add bridge=br-hotspot interface=ether3-jahrany
/interface bridge port add bridge=br-hotspot interface=ether4-olt sehzad
/interface bridge port add bridge=br-hotspot interface=ether5-wave bansar
/interface bridge port add bridge=br-hotspot interface=ether6

# ২) IP — নতুন client subnet + পুরনো management /24 গুলো অক্ষত
/ip address add address=10.128.0.1/18 interface=br-hotspot
# 192.168.121.1/24 … 192.168.126.1/24 → etherX থেকে br-hotspot-এ move

# ৩) Pool (১০ হাজার+)
/ip pool add name=hs-pool-main ranges=10.128.0.2-10.128.63.254

# ৪) DHCP (একটাই)
/ip dhcp-server add name=dhcp-main interface=br-hotspot address-pool=hs-pool-main lease-time=2h30m
/ip dhcp-server network add address=10.128.0.0/18 gateway=10.128.0.1

# ৫) Hotspot (একটাই)
/ip hotspot profile add name=hsprof-main hotspot-address=10.128.0.1 \
    dns-name=gassala.login html-directory=WI-FI.NET login-by=mac,cookie,http-pap,mac-cookie
/ip hotspot add name=hotspot-main interface=br-hotspot address-pool=hs-pool-main profile=hsprof-main

# ৬) পুরনো ৬টি server/DHCP/pool/10.10x IP remove
```

---

## ৪. কী বদলাবে / কার কী হবে

| জিনিস | প্রভাব | করণীয় |
|---|---|---|
| **সব hotspot user (৩৯০ active)** | session reset, **নতুন IP** | ৯৬.৫% mac-cookie auto-login; ~১৩ জনের একবার manual login |
| **ক্যামেরা (bypass, DHCP-তে)** | নতুন IP পাবে, login লাগবে না | নিজে থেকেই অনলাইন; **cloud/NVR** ঠিক থাকবে |
| **TV / PC / Laptop (bypass)** | নতুন IP | নিজে থেকেই ফিরবে |
| **Static IP দেওয়া কোনো ডিভাইস** (যদি 10.10x-এ থাকে) | নেট যাবে | হাতে নতুন IP সেট করতে হবে — **আগে তালিকা করতে হবে** |
| **AP / OLT / ৩৮টি port-forward** | `192.168.12x` অপরিবর্তিত | কিছু করতে হবে না |
| **TTL anti-sharing (৬টি mangle rule)** | `in-interface=etherX` আর match করবে না | `in-interface=br-hotspot` দিয়ে rewrite **বাধ্যতামূলক** |
| **NAT masquerade** | `src=10.101–10.106 /21` অচল | `src=10.128.0.0/18` |
| **১২টি address-only ip-binding** (`10.10x/21`) | অর্থহীন হয়ে যাবে | remove |
| **Dynamic queue** `hs-<server>` | নাম বদলাবে | অটো; per-user RADIUS limit অপরিবর্তিত |
| **Cookie / RADIUS user / panel** | অপরিবর্তিত | NAS identity একই |
| **ether6** (এখন down) | bridge-এ spare | এখনই যোগ করা যাবে |

---

## ৫. পারফরম্যান্স / স্কেলিং — সত্যি কথা

- **১০,০০০ IP = ১০,০০০ ইউজার নয়।** এখন lease ৭৮৬, active ~৩৯০। /18 pool মানে ঠিকানা শেষ হবে না — এটাই এর সুবিধা।
- **CCR1009-এ hotspot-এর বাস্তব সীমা:** ~৪০০–৮০০ concurrent session আরামে; ১,৫০০+ হলে CPU/динамик firewall entry বাড়বে, টিউনিং লাগবে। **একসাথে ১০,০০০ active ইউজার** এই রাউটারে realistic নয় (তখন multiple router/BNG লাগবে)।
- **Broadcast domain:** ৬ এলাকা এক L2 → ARP এখন ১,৮৪০; ভবিষ্যতে বেশি হলে broadcast চাপ বাড়বে। AP-গুলোতে broadcast storm control / client isolation রাখা ভালো।
- **Single point of failure:** এক bridge/hotspot/DHCP → একসাথে সব এলাকা ডাউন। এখন এক পোর্টের সমস্যায় শুধু সেই এলাকা ডাউন হয়। চাইলে **২টি server** (উত্তর/দক্ষিণ) রেখে blast radius অর্ধেক করা যায় — roaming শুধু নিজ নিজ গ্রুপে কাজ করবে।

---

## ৬. ঝুঁকি ও শর্ত

1. **L2 loop:** দুই পোর্ট একই switch/AP-তে গেলে বা `ether5-wave` radio link দিয়ে ফিরে এলে → loop → পুরো নেট ডাউন। **apply-এর আগে ফিজিক্যাল টপোলজি যাচাই বাধ্যতামূলক** (STP/RSTP রাখা যাবে)।
2. **এক subnet = সব client একসাথে** → client-to-client traffic; AP isolation ছাড়া privacy কমবে।
3. **IP_Block_Allow subnet bypass:** `192.168.11/22/33/…` ও নতুন subnet-এ subnet-ভিত্তিক bypass থাকলে কেউ static IP বসিয়ে লগইন এড়াতে পারে — MAC-ভিত্তিক bypass-এ সীমিত করা ভালো।
4. **DHCP/DNS:** `allow-remote-requests=yes` এবং `gassala.login` → 10.128.0.1 নিশ্চিত করতে হবে।

---

## ৭. ডাউনটাইম ও rollback

- **কাজ:** ৩০–৬০ মিনিট (bridge + IP move + DHCP/hotspot + mangle/NAT rewrite)
- **ইউজার ডাউনটাইম:** ~৩–৫ মিনিট (তারপর auto-login), কিছু ডিভাইসে নতুন IP নিতে ১–২ মিনিট বেশি
- **সেরা সময়:** রাত **৩–৫টা**
- **Rollback:** `/system/backup/save` restore বা reverse steps — ~১০ মিনিট

---

## ৮. রায়

- **হ্যাঁ, এটা করাই সবচেয়ে পরিষ্কার সমাধান** — roaming logout, ৬ subnet-এর জটিলতা, per-port binding সব শেষ।
- তবে **"সব এক server"** মানে বড় blast radius; আর **১০,০০০ pool** এখনই দরকার নেই (৭৮৬ lease), ভবিষ্যতের জন্য ঠিক আছে।
- সফল করতে **৩টি জিনিস বাধ্যতামূলক:** (ক) loop-check, (খ) mangle/NAT/binding rewrite, (গ) static-IP ডিভাইসের তালিকা।

> কোনো কনফিগ বদলানো হয়নি। অনুমতি দিলে ধাপে ধাপে (প্রতিটি ধাপে verify + rollback) apply করা যাবে।
