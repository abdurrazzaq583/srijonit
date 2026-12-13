# WireGuard পরিষ্কারকরণ + চূড়ান্ত যাচাই — `vpn.torongo.app:50016`

- **তারিখ:** ২০২৬-১২-১৪ ০২:২০ (router clock) · uptime **2h8m** (কোনো reboot নয়) · RB4011iGS+ · ROS **7.20.8 (long-term)**
- **অনুমোদন:** ব্যবহারকারী "অনাথ peer1 + invalid NAT পরিষ্কার করো" বেছে নিয়েছেন
- **এই ফাইলে কোনো key/password নেই**

---

## ১. যা করা হয়েছে (additive-safe, শুধু ২টি আইটেম সরানো)

| ধাপ | কমান্ড | ফল |
|---|---|---|
| ০ | `/system backup save name=before-wg-cleanup` | ✅ `before-wg-cleanup.backup` (36,309 B) |
| ১ | `/interface wireguard peers remove =.id=*1` | ✅ অনাথ `peer1` (interface=`*10`, যা মুছে গিয়েছিল) সরানো |
| ২ | `/ip firewall nat remove =.id=*12` | ✅ `invalid=true` masquerade (`out-interface=*10`) সরানো |

কোনো reboot, কোনো reboot-প্রয়োজনীয় পরিবর্তন, কোনো hotspot/RADIUS/SSTP/PPP স্পর্শ — **নয়**।

## ২. যা অক্ষত আছে (verify করা)

| আইটেম | অবস্থা |
|---|---|
| `peer2` (আসল WG পিয়ার) | ✅ endpoint `172.105.61.46:51820`, **rx 8.78 MB / tx 13.94 MB**, `last-handshake=1m19s` |
| `wg-torongo` ইন্টারফেস | ✅ `running=true`, `mtu=1420`, link up 02:07:20, `rx-drop=0` (`rx-error=12`, উপেক্ষণীয়) |
| `masquerade out-interface=wg-torongo` (`.id=*13`) | ✅ valid, কাজ করছে |
| WhatsApp/Meta রুট | ✅ `gateway=wg-torongo` **৩৪টি**, সব `active=true` (মোট static ৬৬) |
| Hotspot `hotspot1` / `ether3` | ✅ active session `10.5.51.253` (MAC-login, RADIUS), RX 9.8 MB / TX 53.4 MB |
| `Torongo-VPN` (SSTP রিলে) | ✅ running, down-time নেই (02:20 পর্যন্ত), রিলে অ্যাক্সেস ঠিক |
| `/ppp active` | ✅ **খালি** — PPPoE-তে কিছু নেই, কিছু বদলায়নি |
| HS-TTL guard (mangle `*13` + filter drop `*16`) | ✅ অপরিবর্তিত |

## ৩. MTU টেস্ট — সমস্যা নেই (গুরুত্বপূর্ণ)

| টেস্ট | ফল |
|---|---|
| `ping 157.240.227.60 size=1400 do-not-fragment` | **0% loss** (206 ms, 202 ms) ✅ |

⇒ `mtu=1420` ঠিকই আছে; বড় প্যাকেট ফ্র্যাগমেন্ট/ড্রপ হচ্ছে না। তাই **MTU কমানোর দরকার নেই**।

## ৪. লেটেন্সি (স্পিড কম দেখার আসল কারণ)

| গন্তব্য | RTT |
|---|---|
| `8.8.8.8` | 17 ms |
| টানেলের প্রথম হপ `10.20.1.0` | 48.8 ms |
| `157.240.227.60` (WhatsApp CDN, টানেল দিয়ে) | **195–206 ms** |

⇒ ৩৩+টি রুট টানেলে যাওয়ায় WhatsApp-এর মিডিয়া ২০০ ms RTT-তে যাচ্ছে। সিঙ্গেল TCP/UDP স্ট্রিমে throughput ≈ window/RTT — তাই "স্পিড কম" মনে হয়, যদিও ডেটা যাচ্ছে (conntrack-এ 581 KB/758 KB UDP চলাচল দেখেছি)।

## ৫. লক্ষণীয় (reminder, পরিবর্তন করা হয়নি)

1. **NAT `.id=*13` প্রায় অকার্যকর গোনায়** (packets=4) — কারণ `srcnat` চেইনে আগে থাকা `.id=*1` (`masquerade src-address=10.5.50.0/23`, out-interface নেই) সব ক্লায়েন্ট ট্রাফিক ধরছে এবং outgoing-interface-এর ঠিকানায় (wg হলে 10.20.0.3) masquerade করছে। কার্যত ঠিকই আছে, শুধু `*13` অপ্রয়োজনীয়।
2. **`listen-port` এখন `22280`** (আগের 46197 নয়) — নতুন ইন্টারফেস তৈরির সময় বদলেছে; পিয়ার আউটবাউন্ড, তাই সমস্যা নেই।
3. **WhatsApp-এর AWS edge রেঞ্জ রুটে নেই:** `15.197.206.217` (`e4.whatsapp.net`), `15.197.210.208` (`e16`), `3.33.252.61` (`e1`) — এগুলো লোকাল লাইন দিয়ে যাচ্ছে (VPN-এর বাইরে)।
4. **Ping loss ২৫%** `157.240.227.60`-এ — Meta ICMP deprioritize করে, স্বাভাবিক; TCP/UDP ট্রাফিক ঠিক চলছে।

## ৬. পরবর্তী ঐচ্ছিক ধাপ (অনুমোদন সাপেক্ষ)

```rsc
# (ক) endpoint-এ hostname-এর বদলে IP — DNS ফেল করলে টানেল পড়বে না
/interface wireguard peers set [find name=peer2] endpoint-address=172.105.61.46

# (খ) WhatsApp AWS edge-ও টানেলে নিতে (রেজিস্ট্রেশন/কল সেটআপও VPN দিয়ে যাবে)
/ip route add dst-address=15.197.192.0/18 gateway=wg-torongo
/ip route add dst-address=3.33.0.0/16 gateway=wg-torongo

# (গ) অপ্রয়োজনীয় NAT সরানো (কার্যত *1-ই কাজ করছে)
/ip firewall nat remove [find where .id="*13"]
```

## ৭. রোলব্যাক

```rsc
/system backup load name=before-wg-cleanup   # (reboot হবে)
```

**স্পর্শ করা হয়নি:** hotspot1/ether3, HS-TTL mangle+filter, RADIUS ৩টি সার্ভার, SSTP `Torongo-VPN`, PPP/PPPoE, firewall filter `Allow Torongo RADIUS PoD`।

---

*সব তথ্য লাইভ API `vpn.torongo.app:50016` — `/interface wireguard print`, `/interface print`, `/ip firewall nat print`, `/ip route print`, `/ip hotspot active print`, `/ip firewall connection print`, `/tool ping do-not-fragment`, `/file print`।*
