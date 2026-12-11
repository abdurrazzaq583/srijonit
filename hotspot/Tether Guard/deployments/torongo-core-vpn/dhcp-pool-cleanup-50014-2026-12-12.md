# 50014 (MD SHARIF) — অপ্রয়োজনীয় DHCP server ও IP pool মুছে ফেলা

- **তারিখ/সময়:** ২০২৬-১২-১২, রাউটার ঘড়ি ~০২:৩০ (Asia/Dhaka)
- **রাউটার:** RB1100AHx2 · RouterOS 6.49.24 · uptime 3h 53m (রিবুট হয়নি)
- **ব্যাকআপ (মুছার আগে):** `before-dhcp-pool-cleanup-2026-12-12.backup`

নীতি: **শুধু internet-in + hotspot-out (`Hotspot1`) + OLT online** রাখা। বাকি মৃত/অব্যবহৃত জিনিস সরানো হয়েছে।

---

## ১. যেসব DHCP server মুছেছে (৩টি)

| Server | Interface | Pool | আগের অবস্থা | কারণ |
|---|---|---|---|---|
| `dhcp1` | `hs_vlan` | `hs-pool-15` (10.5.50.x) | disabled, address-ও মুছে গিয়েছিল | পুরোনো subnet, ব্যবহার নেই |
| `dhcp2` | `ether2` | `ether2-hs-pool` | invalid, interface down | ether2-তে কোনো হটস্পট নেই |
| `dhcp3` | `ether4` | `ether4-hs-pool` | invalid, interface down | ether4-তে কোনো হটস্পট নেই |

✅ **রাখা হয়েছে:** `dhcp-ether3` → `hs_vlan` · pool `ether3-hs-pool` · lease 1h (Hotspot1-এর একমাত্র DHCP)

## ২. যেসব IP pool মুছেছে (৪টি)

| Pool | Range | কেন মুছেছে |
|---|---|---|
| `hs_pool` | `10.10.0.2–10.10.0.254` | কোনো DHCP/PPP/hotspot/ipsec কোথাও reference নেই (SSTP client-এর ঠিকানা static `10.10.0.15/32`) |
| `hs-pool-15` | `10.5.50.2–10.5.50.254` | শুধু `dhcp1` ব্যবহার করত |
| `ether2-hs-pool` | `10.5.62.10–10.5.62.254` | শুধু `dhcp2` ব্যবহার করত |
| `ether4-hs-pool` | `10.5.63.10–10.5.63.254` | শুধু `dhcp3` ব্যবহার করত |

✅ **রাখা হয়েছে:** `ether3-hs-pool` = `10.5.61.2–10.5.63.254` (**765 IP**) — `/22`-এর সাথে সঙ্গতিপূর্ণ।

## ৩. একই সাথে সরানো মৃত কনফিগ

| ধরন | আইটেম | কারণ |
|---|---|---|
| DHCP network | `10.5.50.0/24` (gateway `10.5.50.1`) | address আগেই মুছে গিয়েছিল |
| NAT srcnat | ৩টি `10.5.50.0/24` masquerade | subnet নেই, packet 0 |
| NAT srcnat | `masquerade out-interface=P2P_Dhaka` | `invalid=true`, `P2P_Dhaka` disabled |
| Mangle | ১টি `10.5.50.0/24` mark-routing | subnet নেই, packet 0 |

## ৪. যা রাখা হয়েছে (ইচ্ছাকৃত)

| ধরন | আইটেম |
|---|---|
| DHCP | `dhcp-ether3` + network `10.5.60.0/22` (gw `.61.1`) |
| Pool | `ether3-hs-pool` (765 IP) |
| Hotspot | `Hotspot1` (`hs_vlan`) + profile `Hotspot1` |
| NAT | hotspot masquerade `10.5.61.0/24`, `10.5.62.0/24`, `10.5.63.0/24` (তিন মিলে পুরো `/22` কভার করে) |
| NAT | OLT: `V-SOL OLT Remote Web`, `OLT via Port 30014`, `OLT Return Traffic` |
| Mangle | PPPoE MSS clamp (in/out), HS-TTL chain |
| Interface | `ether1` (WAN), `hs_vlan`, `vlan99-olt`, `pppoe-out1`, `Torongo-Remote-VPN` |

## ৫. লাইভ যাচাই (মুছার পরে)

| বিষয় | ফল |
|---|---|
| Pool বাকি | **১টি** — `ether3-hs-pool` |
| DHCP server বাকি | **১টি** — `dhcp-ether3` (চলমান) |
| DHCP network বাকি | **১টি** — `10.5.60.0/22` |
| `Hotspot1` | ✅ চলমান, `invalid=false` |
| Cookie | ✅ **৩টি অক্ষত** |
| DHCP lease | ১টি bound (`10.5.61.208`) |
| Address | `10.5.61.1/22` অক্ষত |
| Uptime | 3h 53m — রিবুট হয়নি |
| Job result | `FAILED_JOBS=0` (২৪টি কাজ) |

## ৬. এখনো আছে (ঐচ্ছিক, ক্ষতি করে না)

- Mangle `*B/*C/*D` — `in-interface` এখনো `ether3`/`ether2`/`ether4`; বাস্তবে ট্রাফিক আসে `hs_vlan`-এ। ফলে mark হয় না, কিন্তু main routing table-এ `pppoe-out1` default route থাকায় ইন্টারনেট কাজ করে। চাইলে এই ৩টি একটিমাত্র `10.5.60.0/22` + `in-interface=hs_vlan` রুলে বদলে দেওয়া যায়।
- Address-list `YT-META-GOOGLE` (৫৬ এন্ট্রি) ও `LOCAL-NETS` (৩ এন্ট্রি) — `LOCAL-NETS` mangle রুলে ব্যবহৃত; `YT-META-GOOGLE` কোনো রুলে reference নেই।
- `P2P_Dhaka` VLAN interface disabled + inactive fallback route — স্পর্শ করা হয়নি।

## ৭. Rollback

Winbox → Files → `before-dhcp-pool-cleanup-2026-12-12.backup` → Restore (রিবুট হবে, সবাই ডিসকানেক্ট হবে)।

---

*কোনো পাসওয়ার্ড এই ফাইলে নেই। Hotspot1, কুকি, চলমান লিজ ও OLT NAT অক্ষত।*
