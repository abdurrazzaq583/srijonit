# ডিপ্লয়মেন্ট রিপোর্ট: ether4–ether9 — ৬টি আলাদা Hotspot server (/23)

- **তারিখ:** ২০২৬-১২-১৪ ০২:৩৭–০২:৪২ · router uptime **2h36m** (কোনো reboot নয়) · RB4011iGS+ · ROS **7.20.8**
- **অনুমোদন:** ব্যবহারকারী — "apply, sob /23 koro, hotspot address pool non akta server kora ace deko oi rokom"
- **ধরন:** additive-only — `hotspot1`/ether3/`dhcp1`/NAT `*1` স্পর্শ করা হয়নি
- এই ফাইলে কোনো key/password নেই

---

## ১. চূড়ান্ত ডিজাইন (সব /23, ether3-এর মতোই — pool ৫০৯ IP)

| পোর্ট | Subnet | Gateway | Pool | DHCP server | Hotspot server | NAT rule |
|---|---|---|---|---|---|---|
| ether3 (আগের) | 10.5.50.0/23 | 10.5.50.1 | `hs-pool-4` | `dhcp1` | `hotspot1` | `*1` |
| ether4 | 10.5.52.0/23 | 10.5.52.1 | `hs-pool-52` | `dhcp2` | `hotspot2` | `*14` |
| ether5 | 10.5.54.0/23 | 10.5.54.1 | `hs-pool-54` | `dhcp3` | `hotspot3` | `*15` |
| ether6 | 10.5.56.0/23 | 10.5.56.1 | `hs-pool-56` | `dhcp4` | `hotspot4` | `*16` |
| ether7 | 10.5.58.0/23 | 10.5.58.1 | `hs-pool-58` | `dhcp5` | `hotspot5` | `*17` |
| ether8 | 10.5.60.0/23 | 10.5.60.1 | `hs-pool-60` | `dhcp6` | `hotspot6` | `*18` |
| ether9 | 10.5.62.0/23 | 10.5.62.1 | `hs-pool-62` | `dhcp7` | `hotspot7` | `*19` |

সব সার্ভার: `profile=default`, `addresses-per-mac=20`, `idle-timeout=30m`, `keepalive-timeout=5m`, `login-timeout=none` — ether3-এর সাথে হুবহু একই।
সব DHCP server: `lease-time=3d`, `use-radius=no` — ether3-এর মতোই।

---

## ২. verify — লাইভ ফল

| চেক | ফল |
|---|---|
| `/ip hotspot print` | **৭টি সার্ভার**, সব `proxy-status=running`, `invalid=false`, `disabled=false` ✅ |
| `/ip address print` | ৬টি নতুন `/23` (`10.5.52.1`…`10.5.62.1`), `invalid=false` ✅ |
| `/ip pool print` | `hs-pool-52/54/56/58/60/62` — প্রতিটি **total 509**, `used=0` ✅ |
| `/ip dhcp-server/network` | ৬টি নতুন `/23` + gateway, comment `hotspot network portN` ✅ |
| `/ip firewall nat print` | `*14–*19` masquerade, সব `invalid=false`, `packets=0` (ক্লায়েন্ট এখনো নেই) ✅ |
| `/ip route print` | ৬টি connected route (`10.5.52.0/23`→ether4 … `10.5.62.0/23`→ether9) ✅ |
| VPN রিলে | `/tool ping 38.60.235.19` → **3/3, 0% loss** (210–230 ms) ✅ |
| CPU / RAM | `cpu-load=1`, free memory **962 MB** ✅ |
| HS-TTL guard | অপরিবর্তিত (interface-নিরপেক্ষ, নতুন পোর্টেও কার্যকর হবে) ✅ |

### ব্যাকআপ (রাউটারে)
| নাম | সময় |
|---|---|
`before-multi-hotspot.backup` | 02:37 |
`post-multi-hotspot.backup` + `post-multi-hotspot.rsc` | 02:41 |

---

## ৩. যা ঘটেছে / যা খেয়াল রাখতে হবে

### (ক) DHCP server গুলো এখন `invalid=true` — **স্বাভাবিক**
```
dhcp2..dhcp7 : .about = "Interface not running"
```
`ether4–ether9`-এ এখন **কোনো কেবল নেই** (`running=false`)। কেবল লাগালেই `invalid` চলে যাবে, DHCP লিজ দেওয়া শুরু করবে। **এটা কোনো ভুল নয়।**

### (খ) পুরোনো সেশন একবার রিসেট হয়েছে — তারপর নিজে থেকেই ফিরে এসেছে
```
02:39:18  AE:1F:22:6E:3A:1D (10.5.51.253): logged out: admin reset
02:40:05  85201894 (10.5.51.253): logged in        ← নিজে থেকেই ফিরে এসেছে
```
কারণ: নতুন hotspot server যোগ করলে RouterOS পুরো hotspot সাবসিস্টেম রিলোড করে ⇒ **বিদ্যমান সেশন ঝরে যায়**। ক্লায়েন্ট ৪৭ সেকেন্ড পর `http-pap` দিয়ে আবার লগইন করেছে, এখন `server=hotspot1`-এ সক্রিয় (RADIUS, `radius=true`)।

### (গ) `ip-of-dns-name` সব সার্ভারে `10.5.50.1` দেখাচ্ছে — **যাচাই বাকি**
| সার্ভার | interface | ip-of-dns-name |
|---|---|---|
| hotspot2 | ether4 | 10.5.50.1 ⚠️ |
| hotspot3–7 | ether5–9 | 10.5.50.1 ⚠️ |

এই ফিল্ডটি **read-only** (`/ip hotspot set ip-of-dns-name=…` → `unknown parameter`), এবং এটা ওই ইন্টারফেসের সক্রিয় IP থেকে হিসাব হয়। পোর্টগুলো down থাকায় RouterOS ether3-এর IP ধরে নিচ্ছে। **কেবল লাগানোর পর আবার দেখতে হবে** — তখন `10.5.52.1 / .54.1 / …` দেখানো উচিত।

**যদি কেবল লাগানোর পরও ভুল থাকে এবং নতুন পোর্টে লগইন পেজ না ওঠে**, তখন সমাধান (আলাদা অনুমোদনে):
```rsc
# প্রতি পোর্টের জন্য profile কপি, hotspot-address সঠিক IP
/ip hotspot profile add name=p4 copy-from=default hotspot-address=10.5.52.1
/ip hotspot set [find name=hotspot2] profile=p4
# (একইভাবে p5…p9)
```

---

## ৪. এখন যা টেস্ট করবেন (কেবল লাগিয়ে)

| ধাপ | প্রত্যাশিত |
|---|---|
| ১. ether4-এ ল্যাপটপ/সুইচ লাগান | `/interface ethernet print` → `ether4 running=true` |
| ২. `/ip dhcp-server print` | `dhcp2` → `invalid=false` |
| ৩. `/ip dhcp-server lease print` | নতুন লিজ `10.5.52.x`, server=`dhcp2` |
| ৪. ব্রাউজারে যা-ই খুলুন | `SKYNET.login` পেজ (ether4-এর IP) |
| ৫. RADIUS ইউজার দিয়ে লগইন | `/ip hotspot active print` → `server=hotspot2` |
| ৬. ইন্টারনেট | চালু; `/ip firewall nat print` → `*14 packets` বাড়বে |
| ৭. TTL guard | `/ip firewall filter print stats` → `hs-tether` mark ও drop বাড়বে |

তারপর ether5→ether9 একইভাবে (কেবল লাগালেই কাজ করবে, নতুন কনফিগ লাগবে না)।

---

## ৫. রোলব্যাক (reboot ছাড়াই)

```rsc
/ip hotspot remove [find where name~"hotspot[2-7]"]
/ip firewall nat remove [find where comment~"masquerade hotspot port"]
/ip address remove [find where comment~"hotspot network port"]
/ip dhcp-server remove [find where name~"dhcp[2-7]"]
/ip dhcp-server network remove [find where comment~"hotspot network port"]
/ip pool remove [find where name~"hs-pool-5" or name~"hs-pool-6"]
```
⚠️ `remove` করলে hotspot আবার রিলোড হবে ⇒ ether3-এর সেশনও একবার রিসেট হবে (উপরের (খ) দ্রষ্টব্য)।

---

## ৬. এখনো করা হয়নি (আপনার সিদ্ধান্ত)
1. `ether10` (`poe-out=auto-on`) — চাইলে ৭ম hotspot (10.5.64.0/23)।
2. `loop-protect` চালু করা (`ether3–9`) — ডেইজি-চেইন সুইচে লুপ হলে পুরো নেট বসে যাওয়া ঠেকাতে।
3. RADIUS `Simultaneous-Use=1` — পোর্ট বদলালে `Device limit (1) reached` আসতে পারে; RADIUS প্যানেলে limit বাড়ানো/না-করা আপনার সিদ্ধান্ত।
4. মৃত `/ip address 10.20.0.2/32` (`interface=*10`, `invalid=true`) অপসারণ।
5. নতুন পোর্টে per-port স্পিড প্যাকেজ (আলাদা hotspot profile)।

---

*সোর্স: লাইভ API `vpn.torongo.app:50016` — `/ip hotspot print detail`, `/ip dhcp-server print detail`, `/ip pool print`, `/ip address print`, `/ip firewall nat print`, `/ip route print`, `/ip hotspot active print`, `/tool ping`, `/log print`, `/system resource print`; backup `before-multi-hotspot`, `post-multi-hotspot` (+`.rsc`)।*
