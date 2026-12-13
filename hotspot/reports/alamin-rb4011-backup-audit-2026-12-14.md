# `.backup` ফাইল অডিট — `rb4011_Alamin` (2026-12-14 04:55)

- **ফাইল:** `67--rb4011_Alamin--1158-20261214-0455.backup` · **306,417 বাইট** · header `88 AC A1 B1 F1 AC …`
- **কী:** binary RouterOS backup — **restore/পড়া যায় না** (মানগুলো encoded)
- **এই রিপোর্টে কোনো username, MAC, password বা IP নেই** (শুধু গঠন/মডিউল)
- `.backup` ফাইলটি MEGA/Git-এ কপি করা হয়নি

---

## ১. রায়

> ❌ `.backup` ফাইল বিশ্লেষণ করে সম্পূর্ণ কনফিগ রিপোর্ট দেওয়া **সম্ভব নয়** — এটা binary, মান (IP/subnet/password/rule value) গুলো encoded।
> ✅ তবে ফাইলের **মেটাডেটা (নাম/কমেন্ট/মডিউল-তালিকা) পড়া গেছে** — নিচে সেটাই। পূর্ণ মূল্যবোধ পেতে এক লাইন export লাগবে (নিচে §৪)।

---

## ২. যন্ত্র ও প্ল্যাটফর্ম

| আইটেম | যা পাওয়া গেল |
|---|---|
| মডেল | **RB4011** (ফাইলনাম `rb4011_Alamin`) |
| OS | **RouterOS 7** (`r5/routing/*`structure, `ww2` = WiFiWave2, `btrfs`) |
| Switch driver | `net/music/*` (Marvell switch) + `switch1` |
| Timezone | **Asia/Dhaka** |
| Router identity | `Alamin` (ফাইলনাম থেকে), backup 04:55 |

## ৩. যা যা কনফিগার করা আছে (মডিউল-ভিত্তিক)

### ইন্টারফেস (নাম পড়া গেছে)
| নাম | সম্ভাব্য ভূমিকা |
|---|---|
| `ether1` | uplink/trunk |
| `Ether2-LAN-PPPOE` | LAN/PPPoE সার্ভার দিক |
| `ether3-WAN` | WAN |
| `ether4-hot-Router` | hotspot রাউটার পোর্ট |
| `ether5-OLT-HOTSPOT` | **OLT/FTTH → hotspot** |
| `VLAN-1012-Hotspot` | VLAN 1012 (hotspot ট্রাফিক) |
| `sstp-2397` | **SSTP ক্লায়েন্ট → `vpn.winnerwifi.com`** |
| `wgip0` | WireGuard ইন্টারফেস (hotspot-এর সাথে যুক্ত: `hotspot/wgip0`) |
| `PPPoE Client-1 … -14` | **১৪টি PPPoE আপলিংক (মাল্টি-ISP)** |

### PPP / গ্রাহক
- `ppp/secret`, `ppp/profile`, `ppp/aaa`, `pppoe-services` — **PPPoE সার্ভার চালু**
- প্রোফাইল: `profile14`, `default4`, `default-encryption4`, `vpn-profile-…`
- **≈১৯টি PPP secret** (গ্রাহক), পুল: `suspended_users_pool0`, `hs-pool-19`, `hs-pool-4`

### Hotspot
| আইটেম | মান |
|---|---|
| সার্ভার | **২টি** — `hotspot1`, `hs-ether4-hot-Router` |
| প্রোফাইল | **৩টি** — `default`, `hsprof1`, `hsprof2` |
| ইউজার | **≈৬টি লোকাল hotspot user** + `default-trial` |
| RADIUS | `CENTRAL_RADIUS_SERVERX` (কেন্দ্রীয় RADIUS কনফিগ) |
| Wallpaper garden | `bKash_walled_garden` |
| NAT/comments | `masquerade hotspot network`, `NAT_OUTSIDE_IP…`, `pre-hotspot` |

### বিলিং / পেমেন্ট অটোমেশন (গুরুত্বপূর্ণ)
walled-garden-এ যেসব ডোমেইন — অর্থাৎ **অনলাইন পেমেন্ট পোর্টাল** ব্যবহৃত হচ্ছে:
`securepay/engine/admin.shurjopayment.com`, `payment.bkash.com`, `www.bkash.com`, `payment.mynagad.com`, `ecom1.dutchbanglabank.com`, `merchant-pg*.tadlbd.com`, `pg.shamadhan.com.bd`, `okwalletpayment.onebank.com.bd`
+ পোর্টাল UI-র CDN: `cdn.jsdelivr.net`, `cdnjs.cloudflare.com`, `code.jquery.com`, `fonts.googleapis.com`, `pro.fontawesome.com`, `stackpath.bootstrapcdn.com`, `seal.digicert.com`, `c.tenor.com`

**অটো-সাসপেন্ড সিস্টেম:** address-list `SuspendedUsersPool`, `suspended_users`, `Payment-Reminder`, `BiilingServer` + NAT-এ `Payment-Reminder-NAT` ⇒ **বিল না দিলে গ্রাহক স্বয়ংক্রিয়ভাবে সাসপেন্ড/রিমাইন্ডারে যায়** (ISP Mate ধাঁচের সেটআপ: `ispmate`, `router-pop1.crt`, `recordsync-ca`)।

### VPN / রাউটিং / অন্যান্য
| মডিউল | বিস্তার |
|---|---|
| SSTP | `sstp/server` + ক্লায়েন্ট `sstp-2397` → **vpn.winnerwifi.com** |
| WireGuard | `net/wireguard`, `iface-wireguard` |
| IPsec | peer/identity/policy/modecfg/key |
| OSPF/BGP | `ospf-in`, `ospf-out`, `bgp-networks`, `backbone`, `bserv` |
| IP services | `telnet`, `ftp`, `www`, `ssh`, `www-ssl`, `api`, `winbox`, `api-ssl` — নামগুলো তালিকায় আছে (কোনটা enabled তা export ছাড়া নিশ্চিত নয়) |
| Firewall | input নিয়মের কমেন্ট: `Allow Winbox from in-interface=pppoe-out1`, `Allow-VPN-Domain` |
| SNMP/RoMON | `public` community, `romon` |
| MPLS | `mpls/*`, `vpls` |
| Wireless | `wireless/*`, `ww2-*` (WiFiWave2), `wlc*` |
| ফাইল শেয়ার | SMB share (`/pub`), `guest`/`webmaster` ইউজার |

### DHCP
- `dhcp1`, `dhcp2`, subnets কমেন্ট `hotspot network` ×২, `dhcp/server/binding`, vendor/option-set — অর্থাৎ **প্রতিটি hotspot/LAN-এর জন্য আলাদা DHCP subnet**।

---

## ৪. পূর্ণ রিপোর্টের জন্য যা লাগবে (এক লাইন)

রাউটারে (Winbox → New Terminal):
```rsc
/export hide-sensitive file=alamin-cfg
```
→ **Files** → `alamin-cfg.rsc` ড্র্যাগ করে ডেস্কটপে → চ্যাটে পাঠান।
`.backup` আর লাগবে না (এবং `.backup` कभी पাবলিকলি শেয়ার করবেন না — তাতে পাসওয়ার্ড plaintext-এ থাকে)।

সঙ্গে (hotspot প্রশ্নের জন্য):
```rsc
/ip hotspot user print detail
/ip hotspot active print detail
/ip hotspot cookie print
/ip hotspot profile print detail
```

---

## ৫. "disabled user তবু Active-এ চলছে" — এই রাউটারের প্রেক্ষিতে

এই রাউটারে **দুটোই আছে**: `CENTRAL_RADIUS_...` (RADIUS) এবং লোকাল hotspot user + MAC-cookie (`loginT`, `client_mac` ধাঁচের ফিল্ড)। তাই সম্ভাব্য ক্রম:

| ক্রম | কারণ | প্রমাণ কোথায় |
|---|---|---|
| ১ | **disable করলে চলমান সেশন কাটে না** (শুধু নতুন লগইন বন্ধ) | Active-এর `uptime` > disable-এর সময় |
| ২ | **কেন্দ্রীয় RADIUS authenticate করছে**, লোকাল ইউজার disabled | Active-এ `radius=true` |
| ৩ | **MAC-cookie** লগইন (`login-by=mac`) | Active-এ `user=<MAC>`, `/ip hotspot cookie print` |
| ৪ | অন্য hotspot server (`hotspot1` vs `hs-ether4-hot-Router`) | Active-এর `server=` |
| ৫ | `ip-binding type=bypassed` | `/ip hotspot ip-binding print` |
| ৬ | scheduler/script আবার enable করছে | `/system scheduler print`, `/log print` |

**এখনই কাটাতে:**
```rsc
/ip hotspot active remove [find where user="<user>"]
```

---

## ৬. কেন `vpn.winnerwifi.com:9274`-এ API পাওয়া যায়নি

কনফিগে দেখা যাচ্ছে `sstp-2397` **ক্লায়েন্ট** হিসেবে `vpn.winnerwifi.com`-এ যুক্ত। অর্থাৎ দেওয়া `Address : 9274` + username/password সম্ভবত **SSTP VPN লগইন** (রিমোট ম্যানেজমেন্ট টানেল), **API পোর্ট নয়**।
তাই plaintext API login/Winbox hello/TLS — কোনোটারই উত্তর আসেনি, শুধু TCP accept হয়েছিল (SSTP সার্ভার প্রথমে TLS চায়, এবং আমাদের ক্লায়েন্ট-হ্যান্ডশেক ওই পোর্টে সাড়া পায়নি)।

**API পেতে:** রাউটারের ভেতরে `/ip service print` → `api` চালু করে সেটি আলাদা পোর্টে ম্যাপ করুন, অথবা 위 §৪-এর export পাঠান।

---

*সোর্স: ব্যবহারকারীর দেওয়া `.backup` ফাইলের embedded readable metadata (read-only string extraction)। কোনো কনফিগ পরিবর্তন কোথাও করা হয়নি; ফাইলটি কোনো synced ফোল্ডারে রাখা হয়নি।*
