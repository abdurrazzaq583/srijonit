# WireGuard "WhatsApp bandwidth" ডায়াগনসিস — `vpn.torongo.app:50016`

- **তারিখ:** ২০২৬-১২-১৪ ০২:১০ (router clock), uptime 2h10m · RB4011iGS+ · ROS **7.20.8**
- **প্রশ্ন:** `wg-torongo` + ৩৩টি Meta/WhatsApp route + `masquerade out-interface=wg-torongo` দেওয়ার পরেও WhatsApp-এ bandwidth পাচ্ছে না কেন?
- **রেফারেন্স:** ব্যবহারকারীর দেওয়া কনফিগ (`wg-torongo`, `10.20.0.2/32`, peer `mumbai-03.wg.torongo.app:51822`, ৩৩টি route, ১টি srcnat masquerade)
- **এই ফাইলে কোনো private/public key নেই**

---

## ১. রায় (এক লাইনে)

> ❌ **প্রথম কনফিগটা কখনোই কানেক্ট হয়নি — endpoint hostname-টাই DNS-এ অস্তিত্বহীন ছিল (`mumbai-03.wg.torongo.app` → NXDOMAIN)।** তাই `rx=0 tx=0`, আর ৩৩টি route সব `active=true` হয়ে Meta/WhatsApp ট্রাফিক একটা **ডেড টানেলে (ব্ল্যাকহোলে)** পাঠাচ্ছিল।
> ✅ ০২:০৭:২০-এ (Winbox টার্মিনাল, `sumon@10.10.0.1`) ইন্টারফেসটা নতুন করে তৈরি হয় — নতুন পিয়ার `wg.torongo.app:**51820**` → **সেটা কাজ করছে** (handshake চলছে, ক্লায়েন্টের WhatsApp ডেটা যাচ্চে-আসছে)।

---

## ২. প্রমাণ ১ — endpoint নামটাই নেই

| নাম | DNS ফল (8.8.8.8 + 1.1.1.1) |
|---|---|
| `mumbai-03.wg.torongo.app` | **NXDOMAIN** ❌ |
| `mumbai-01/02/04.wg.torongo.app`, `mumbai.wg.torongo.app`, `m03.wg.torongo.app`, `mumbai-03.torongo.app` | NXDOMAIN ❌ |
| `zzz-random-abc.wg.torongo.app` | NXDOMAIN ❌ ⇒ কোনো wildcard নেই |
| **`wg.torongo.app`** | **172.105.61.46** ✅ |
| `vpn.torongo.app` | 38.60.235.19 (SSTP relay hub) |

রাউটারের पক্ষে ফল: peer-এর `current-endpoint-address=` **ফাঁকা**, `current-endpoint-port=0`, `rx=0`, `tx=0` — অর্থাৎ নাম resolve-ই হয়নি, handshake-এর প্যাকেটই বেরোয়নি।

## ৩. প্রমাণ ২ — টানেল ডেড থাকায় Meta ট্রাফিক ব্ল্যাকহোলে

| টেস্ট (রাউটার নিজে) | ফল |
|---|---|
| `ping 157.240.1.1` (WhatsApp/Meta) | **100% loss** — `host unreachable from 10.20.0.2` |
| `ping 31.13.24.1` (Meta) | **100% loss** |
| `ping 8.8.8.8` (কন্ট্রোল) | **0% loss, 17 ms** ⇒ WAN/আপলিংক ঠিক |
| NAT `masquerade out-interface=wg-torongo` | packets=**0** |

⇒ route গুলো `active=true` ছিল, কিন্তু গন্তব্য ছিল অচল ইন্টারফেস — তাই WhatsApp-এর `157.240.227.x` (ছবি/ভিডিও/কলের CDN) কিছুই আসেনি।

## ৪. প্রমাণ ৩ — endpoint ঠিক করার পরেও ৫১৮২২ পোর্টের পিয়ার কানেক্ট হলো না

`endpoint-address=wg.torongo.app` করতে সাথে সাথে:
- `current-endpoint-address=172.105.61.46`, `current-endpoint-port=51822` ✅ (DNS ঠিক হলো)
- `tx` বাড়ল (148 → 888) ⇒ handshake initiation যাচ্ছে
- কিন্তু **`rx=0`**, আর লগে বারবার:
  `wg-torongo: [peer1] …: Handshake for peer did not complete after 5 seconds, retrying (try 2)`

⇒ **51822 পোর্টের সার্ভারটা এই public key চেনে না** (অথবা ওই পোর্টে WG সার্ভার নেই)। অর্থাৎ সমস্যাটা ছিল দুই স্তরের: **ভুল hostname + ভুল পোর্ট/কী**।

## ৫. প্রমাণ ৪ — ০২:০৭:২০-এ নতুন পিয়ার (51820) দিয়ে টানেল উঠে গেছে

লগ (Winbox টার্মিনাল):
```
02:07:20  device removed …  /interface wireguard remove *10      ← পুরোনো wg-torongo মুছে
02:07:20  device added  …    /interface wireguard add name=wg-torongo
02:07:20  address added …    /ip address add address=10.20.0.3/32 interface=wg-torongo
02:07:20  peer added    …    endpoint=wg.torongo.app endpoint-port=51820
02:07:20  ৩৩টি route আবার যোগ (পুরোনোগুলো ইন্টারফেসের সাথে মুছে গিয়েছিল)
02:07:21  nat rule added …   masquerade out-interface=wg-torongo
```

লাইভ অবস্থা (এখন):
| পিয়ার | endpoint | rx | tx | last-handshake |
|---|---|---|---|---|
| `peer1` (পুরোনো, **অনাথ**) | 172.105.61.46:51822 | **0** | 888 | **কখনোই না** |
| `peer2` (নতুন) | 172.105.61.46:**51820** | 87 KB | 76 KB | **1m23s** ✅ |

**পাথ (traceroute 157.240.227.60):** `10.20.1.0` (48.8 ms) → `10.214.1.70` → `10.214.35.19` → `…` → `172.105.32.101` (Linode) → `104.70.119.16` → `180.87.84.78` → `129.134.x` (Meta backbone) → **`157.240.227.60` @ 230 ms**

**ক্লায়েন্টের আসল WhatsApp কানেকশন (conntrack):**
| src | dst | proto | orig | repl |
|---|---|---|---|---|
| `10.5.51.253` | `57.144.33.54` | udp | **581 KB** | **758 KB** |
| `10.5.51.253` | `57.144.243.32` | udp | 2.8 KB | 101 KB |
| `10.5.51.253` | `157.240.227.60` | udp | 8.1 KB | 7.1 KB |
| `10.5.51.253/254` | `157.240.227.40` | tcp | ~3.5 KB | ~1.4 KB |

⇒ **ডেটা দুই দিকেই যাচ্ছে** — অর্থাৎ টানেল এখন কাজ করছে, "কানেক্টেড কিন্তু ডেটা নেই" অবস্থা আর নেই।

---

## ৬. তাহলে "bandwidth পাচ্ছে না" কেন — বাকি ৩টি কারণ

1. **লেটেন্সি বেশি:** পিং `157.240.227.60` = **~200 ms**, `8.8.8.8` = 17 ms। টানেলের প্রথম হপেই 48.8 ms। TCP/UDP throughput ≈ window/RTT — ২০০ ms RTT-তে সিঙ্গেল স্ট্রিমের স্পিড কম দেখাবে, আর WhatsApp কল/ভিডিও choppy হবে।
2. **WhatsApp-এর কিছু সার্ভার আপনার লিস্টেই নেই** (লাইভ DNS cache):
   | নাম | IP | আপনার route-এ? |
   |---|---|---|
   | `e4.whatsapp.net` | `15.197.206.217` | ❌ (AWS Global Accelerator) |
   | `e16.whatsapp.net` | `15.197.210.208` | ❌ |
   | `e1.whatsapp.net` | `3.33.252.61` | ❌ |
   এগুলো ডাইরেক্ট (লোকাল ISP) দিয়ে যাচ্ছে → রেজিস্ট্রেশন/এজ ট্রাফিক VPN-এর বাইরে।
3. **MTU 1420:** টানেল যদি এমন আপলিংকের ওপর থাকে যেখানে PPPoE (1492) আছে, বড় প্যাকেট ফ্র্যাগমেন্টেশন ছাড়া হারাবে → ডাউনলোড শুরু হলেও মাঝপথে থেমে যাওয়ার মতো উপসর্গ। প্রয়োজনে `mtu=1380` (বা 1360) করা যায়।

---

## ৭. রয়ে যাওয়া আবর্জনা (নিরীতি: additive-only, তাই এখনো মোছা হয়নি)

| আইটেম | অবস্থা | প্রভাব |
|---|---|---|
| `peer1` (`.id=*1`) | `interface=*10` — **যে ইন্টারফেসটা 02:07:20-এ মুছে গেছে** | প্রতিবার handshake retry → লগ স্প্যাম + অপ্রয়োজনীয় প্যাকেট (`tx=888`) |
| NAT `masquerade out-interface=*10` (`.id=*12`) | `invalid=true`, `.about=no interface` | কাজ করে না, শুধু তালিকায় পড়ে থাকে |
| NAT `masquerade out-interface=wg-torongo` (`.id=*13`) | `invalid=false` | ✅ এটাই আসল, কাজ করছে |

**পরিষ্কার করার কমান্ড (অনুমোদন সাপেক্ষ):**
```rsc
/interface wireguard peers remove [find where interface="*10"]
/ip firewall nat remove [find where invalid=true]
```

---

## ৮. উন্নতির সুপারিশ (ঐচ্ছিক)

1. **`peer1` + invalid NAT সরান** (উপরের কমান্ড) — লগ পরিষ্কার হবে।
2. **endpoint-এ hostname নয়, IP দিন** — `endpoint-address=172.105.61.46` (DNS ব্যর্থ হলে টানেল আবার পড়ে যাবে না)।
3. **MTU টেস্ট:** `/ping 157.240.227.60 size=1400 do-not-fragment` — ফেল করলে `mtu=1380`।
4. **WhatsApp-এর AWS edge রেঞ্জ** দরকার হলে (রেজিস্ট্রেশন/কল সেটআপও VPN দিয়ে যাবে): `15.197.192.0/18`, `3.33.0.0/16` — তবে এগুলো AWS-এর শেয়ার করা রেঞ্জ, অন্য AWS সার্ভিসও টানেলে যাবে।
5. **কলের কোয়ালিটি:** ২০০ ms RTT মানে সার্ভার→Meta পাথ লম্বা। একই প্রোভাইডারের **নিকটবর্তী (Dubai/Bahrain/Mumbai-direct) WG নোড** ব্যবহার করলে ৬০–১০০ ms-এ নামতে পারে — এতে "bandwidth" স্পষ্ট বাড়বে।

---

## ৯. রোলব্যাক

```rsc
# শুধু WhatsApp রাউটিং বন্ধ (টানেল রেখে)
/ip route remove [find where gateway=wg-torongo dst-address!=0.0.0.0/0]

# পুরো WG সেটআপ সরানো
/ip firewall nat remove [find where out-interface=wg-torongo]
/ip interface wireguard remove [find name=wg-torongo]
/ip address remove [find address="10.20.0.3/32"]

# আগের অবস্থায় ফেরা (reboot হবে)
/system backup load name=before-wg-endpoint-fix
```

**যা স্পর্শ করা হয়নি:** hotspot (`hotspot1`/`ether3`), Tether Guard (HS-TTL), RADIUS, SSTP `Torongo-VPN`, PPP/PPPoE — সব অক্ষত।

---

*সব তথ্য লাইভ API `vpn.torongo.app:50016` + `/log print` + `/tool traceroute` + conntrack থেকে। কোনো key/password এই ফাইলে নেই।*
