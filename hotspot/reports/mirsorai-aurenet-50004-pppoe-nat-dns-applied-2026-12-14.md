# `vpn.torongo.app:50004` — PPPoE NAT + DNS fix **APPLIED** (Aurenet / Mirsarai, CCR2116)

- **তারিখ/সময়:** ২০২৬-১২-১৪, ~১২:২৩–১২:৩৫ (router time Asia/Dhaka)
- **বোর্ড:** CCR2116-12G-4S+, RouterOS **7.25.3**
- **পদ্ধতি:** RouterOS API (write) — **reboot হয়নি**, hotspot/RADIUS/SSTP/secret কিছুই বদলানো হয়নি
- **Backup:** `/system/backup/save name=pre-pppoe-nat-2026-12-14` ✅ (apply-এর ঠিক আগে)
- এই ফাইলে কোনো password/secret নেই

---

## ০. কী করা হলো (সংক্ষেপে)

PPPoE ইউজাররা লাইন পাচ্ছিল কিন্তু ইন্টারনেট reply পাচ্ছিল না — কারণ `192.168.120.0/24`-এর জন্য কোনো সক্রিয় srcnat ছিল না। এখন **real public IP `103.186.218.141` দিয়ে src-nat** + **PPP profile-এ DNS** দেওয়া হয়েছে।

| # | কাজ | ফল |
|---|---|---|
| 1 | `/ip/firewall/nat add` — `src=192.168.120.0/24 out=1st WAN → src-nat to 103.186.218.141` | `*13`, traffic flowing ✅ |
| 2 | `/ip/firewall/nat add` — একই নিয়ম `out=ether1` (2nd WAN/backup) | `*14`, standby ✅ |
| 3 | `/ppp/profile set 20M dns-server=8.8.8.8,1.1.1.1 change-tcp-mss=yes` | ✅ |
| 4 | `/ppp/profile set default dns-server=8.8.8.8,1.1.1.1` | ✅ |
| 5 | `/system/backup/save name=pre-pppoe-nat-2026-12-14` | ✅ |

**কেন masquerade নয়, `src-nat to 103.186.218.141`:** ইউজারের শর্ত — “real IP source দিয়ে globally access” (যেমন `103.186.218.141:63259`) ঠিক থাকতে হবে। masquerade করলে PPPoE ইউজাররা WAN-এর private `10.10.124.26` source পেত, real IP পেত না। তাই পুরোনো disabled rule `*1`-এর মতোই real IP ব্যবহার করা হয়েছে, তবে **শুধু PPPoE subnet-এর জন্য** (নিরাপদ, scoped)।

**গুরুত্বপূর্ণ:** পুরোনো `*1` **disabled অবস্থাতেই রাখা হয়েছে** — কারণ এতে `src-address` নেই, এটি রাউটারের সব outgoing ট্রাফিক (SSTP/management সহ) public IP-তে বদলে দিত (আজ 09:41–09:49-এ ঠিক এভাবেই চালু করে আবার বন্ধ করা হয়েছিল)।

---

## ১. Apply-এর আগে/পরে প্রমাণ

### ১.১ রাউটার নিজের ping (একই ৮.৮.৮.৮)
| টেস্ট | আগে | পরে |
|---|---|---|
| `src-address=192.168.120.1` (PPPoE subnet) | **100% loss** ❌ | **0% loss, 30–47 ms** ✅ |
| `src-address=10.5.50.1` (hotspot subnet) | 0% loss | **0% loss, 30–31 ms** ✅ (অপরিবর্তিত) |

### ১.২ Connection table (PPPoE subnet)
| | আগে | পরে |
|---|---|---|
| PPPoE connection | ৪৭ | ৯৪ |
| reply পেয়েছে | **৪** | **৮৬** ✅ |
| reply পায়নি | ৪৩ | ৮ |
| TCP-তে reply | — | **২৩ / ২৩** ✅ |

পরে যেসব reply এসেছে সেগুলোই আসল ইন্টারনেট — Google/WhatsApp/Facebook (`172.217.113.4:443`, `142.251.150.119:443`, `57.144.158.141:443`) — ৫০ KB–২৫০ KB reply।

### ১.৩ ৬৫ সেকেন্ডের interface counter delta
| Interface | rx (65s) | **tx (65s)** | আগে ছিল (tx/min) |
|---|---|---|---|
| `<pppoe-1234>` | 143,112 | **174,461** ✅ | 84 B ❌ |
| `<pppoe-4321>` | 3,925 | **6,629** ✅ | 168 B ❌ |
| `<pppoe-123>` | 7,548 | **2,608** ✅ | 40 B ❌ |
| `PPPoE` (bridge) | 170,255 | **199,222** | ~0 |
| `HOTSPOT` | 49.5 MB | **761 MB** ✅ | স্বাভাবিক |
| `Torongo-VPN` (SSTP) | 72 KB | **2.77 MB** ✅ | স্বাভাবিক |

### ১.৪ NAT counter
| Rule | packets (apply-এর ৩ মিনিট পর) |
|---|---|
| `*2` masquerade hotspot | 209,913 → বাড়ছে ✅ |
| `*13` pppoe real-ip via 1st WAN | **772** → বাড়ছে ✅ |
| `*14` pppoe real-ip via 2nd WAN | 0 (backup, স্বাভাবিক) |

---

## ২. ইউজারের ৫টি শর্ত — যাচাই

| শর্ত | ফল |
|---|---|
| **১. Hotspot ইউজার ডিস্টার্ব নয়, কেউ logout নয়** | ✅ apply-এর আগে **১৩৭** active session, পরে **১৩৭**; baseline MAC list-এর **একটিও** হারায়নি; `HOTSPOT` tx 761 MB/65s; নতুন লগইন চলছে (`logged in` লগে দেখা যাচ্ছে)। কোনো masquerade/hotspot rule স্পর্শ করা হয়নি। |
| **২. Hotspot internet + authentication ঠিক** | ✅ hotspot DNS redirect (`*6`/`*7` 64872) ও RADIUS auth অপরিবর্তিত; `login-by=mac,http-pap`, `use-radius=true` আগের মতোই; একই সময়ে নতুন ইউজার login করছে। |
| **৩. SSTP VPN / MikroTik remote ঠিক** | ✅ `Torongo-VPN` `running=true` (apply-এর আগে-পরে একই session, uptime ভাঙেনি); এই রিপোর্ট নিজেই ওই SSTP-রেল দিয়ে লেখা হয়েছে; `vpn.torongo.app:50004` TCP reachable = True। |
| **৪. MikroTik online** | ✅ API/winbox সেশন সচল, `/ip/cloud` public-address আছে, রাউটার uptime একটানা (reboot নেই)। |
| **৫. Real IP source দিয়ে global access (`103.186.218.141`)** | ✅ বাইরের নেটওয়ার্ক থেকে `Test-NetConnection 103.186.218.141:63259` = **True** (winbox port); PPPoE ইউজারদের src-nat-ও এখন এই real IP-তেই হচ্ছে। |

---

## ৩. এখন PPPoE ইউজারদের অবস্থা

- ৩টি সেশনই আগের মতোই চলছে (session ভাঙেনি): `1234`/`4321` uptime 2h57m, `123` 13m
- browse/443 traffic reply পাচ্ছে — অর্থাৎ **internet কাজ করছে**
- ⚠️ **DNS:** পুরোনো সেশনগুলো IPCP-তে আগের (খালি) DNS নিয়েই আছে — নতুন DNS পেতে CPE একবার reconnect করতে হবে। তবে reconnect ছাড়াও ইন্টারনেট চলবে, কারণ এখন `8.8.8.8:53`-এ সরাসরি reply আসছে (আগে আসত না)
- `change-tcp-mss=yes` নতুন TCP connection থেকে কার্যকর (PPPoE MTU 1480 → বড় packet আটকাবে না)

---

## ৪. বাকি/পর্যবেক্ষণ

1. **`192.168.130.0/24` (`ether11`) — এখনো NAT নেই, DHCP server-ও নেই।** আজ 11:51-এ `FBSupport` এটি যোগ করেছে, 12:21-এ `192.168.130.5` থেকে winbox-ও হয়েছে। এখানে ইউজার বসালে একই “no internet” হবে। অনুমোদন পেলে একই নিয়মে একটি rule যোগ করা যাবে।
2. `123` (MAC `08:40:F3:97:2E:37`) CPE প্রতি ৩০–৬০ সেকেন্ডে disconnect/reconnect করছে — **আমাদের change-এর আগেও** (11:11 থেকে) ছিল; ওই CPE/লাইনের সমস্যা।
3. `/ppp/profile 20M`-এ `rate-limit` এখনো খালি — নাম “20M” হলেও speed limit নেই (আগের রিপোর্টে বলা)।
4. `/ppp/aaa use-radius=false` — RADIUS-ভিত্তিক নতুন PPPoE ইউজার এখনো কাজ করবে না (আলাদা সিদ্ধান্ত)।
5. HS-TTL (`*35`, `in-interface=HOTSPOT`) আগের মতোই সক্রিয় — PPPoE-তে হস্তক্ষেপ করে না।

---

## ৫. Rollback (দরকার হলে)

```
# শুধু এই দুটি rule সরালেই আগের অবস্থায় ফিরবে
/ip firewall nat remove [find comment="pppoe real-ip via 1st WAN"]
/ip firewall nat remove [find comment="pppoe real-ip via 2nd WAN"]

# DNS/ MSS ফেরাতে
/ppp profile set 20M dns-server="" change-tcp-mss=default
/ppp profile set default dns-server=""

# সম্পূর্ণ ফেরাতে backup:
/system backup load name=pre-pppoe-nat-2026-12-14
```
> backup restore করলে রাউটার reboot হবে — তাই শেষ উপায় হিসেবে।

---

*সোর্স: live RouterOS API — `/ip/firewall/nat|connection`, `/ppp/profile|active`, `/interface(/sstp-client)`, `/ip/hotspot/active`, `/ip/cloud`, `/log`, `/ping`, `Test-NetConnection` (বাইরে থেকে 103.186.218.141:63259)।*
