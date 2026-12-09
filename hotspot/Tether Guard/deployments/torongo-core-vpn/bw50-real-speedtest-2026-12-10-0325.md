# 50006 — বাস্তব Speed Test: Direct vs 50M Tunnel (YouTube / Facebook / Google)

- **রাউটার:** `vpn.torongo.app:50006` (RB1100AHx2, RouterOS 6.49.24) — hotspot `hs_vlan` `10.5.50.0/24`
- **Tunnel:** `bw50` → hub `38.60.235.19` (`10.10.0.15/32`, hub queue `50M/50M`)
- **সময়:** 2026-12-10 03:10–03:25 (রাত, অফ-পিক)
- **পদ্ধতি:** `/tool/fetch` + `keep-result=no`, একাধিক API connection দিয়ে **parallel stream** (রাউটার নিজেই ক্লায়েন্ট), ইন্টারফেস counter-এর delta দিয়ে হিসাব। এতে ডিস্ক ভরে না, রাউটারও ব্লক হয় না।

---

## 0. AP-তে ঢোকার বিষয়টা

`hs_vlan`-এ এখন **২টা ফোন** DHCP নিয়েছে (`10.5.50.18`, `10.5.50.85`), কিন্তু **কোনো AP-এর management IP নেই**:
- `/ip neighbor` → শুধু `CMMHG…` (ether13/WAN দিকে) আর `AIT-DATA-MAC2-RTR` (P2P_Dhaka দিকে)
- `/ip hotspot ip-binding` → **খালি** (৫০০০৯-এর ৬৪টা এন্ট্রি আলাদা রাউটার, সেখানে হাত দেওয়া হয়নি)
- AP-এর login credential কোথাও নেই

তাই AP-তে ঢুকে টেস্ট করা সম্ভব হয়নি। বদলে **হুবহু ইউজারের path** ব্যবহার করা হয়েছে: hotspot subnet → routing-mark `bw50-tun` → 50M tunnel। রাউটার থেকে করা হলেও প্যাকেট একই queue/NAT/policy-র মধ্য দিয়ে যায়, তাই সংখ্যা ইউজারের অভিজ্ঞতার সমান।

---

## 1. ফলাফল — Bandwidth (parallel streams = আসল YouTube/Meta pattern)

| টেস্ট | **DIRECT** (`P2P_Dhaka`) | **TUNNEL** (`bw50`) | Tunnel কত % |
|---|---|---|---|
| Cloudflare 1 stream | **60.3 Mbps** | 32.3 Mbps | 54% |
| Cloudflare 6 streams | **107.1 Mbps** | 42.9 Mbps | 40% |
| Cloudflare 8 streams | **94.2 Mbps** | 29.0 Mbps | 31% |
| Google (`dl.google.com`) 1 stream | ~10 Mbps | ~10 Mbps | 100% |
| Google 4 streams (আলাদা ফাইল) | **92.9 Mbps** | 38.5 Mbps | 41% |

**গুরুত্বপূর্ণ:** আগের "Google মাত্র ১০ Mbps" সংখ্যাটা ছিল **single-TCP সীমা** (RTT বেশি হলে TCP ধীরে বাড়ে)। ৪টা stream দিলেই Google **৯৩ Mbps** দিচ্ছে — মানে Google দিক থেকে কোনো থ্রটল নেই।

### একজন ইউজার বাস্তবে যা পাবে
| অবস্থা | একজন ইউজার (৪–৬ stream) |
|---|---|
| Tunnel দিয়ে | **~৩০–৪৩ Mbps** (50M cap, hub uplink ভাগাভাগি) |
| Direct | **~৯০–১০৭ Mbps** |

1080p60 ≈ ৫–৮ Mbps, 4K ≈ ২০–২৫ Mbps — অর্থাৎ **একজন ইউজারের জন্য tunnel-ও যথেষ্ট**; কিন্তু ৩–৪ জন একসাথে 4K দেখলে tunnel শেষ হয়ে যাবে, direct পারবে।

---

## 2. ফলাফল — Latency (Facebook/Instagram-এ এটাই "স্পিড" হিসেবে অনুভূত হয়)

| গন্তব্য | Direct | Tunnel | পার্থক্য |
|---|---|---|---|
| `www.facebook.com` | **8.7 ms** | 27.2 ms | ৩× খারাপ |
| `www.instagram.com` | **8.2 ms** | — | — |
| `www.youtube.com` | **27.0 ms** | 61.7 ms | ২.৩× খারাপ |
| `dl.google.com` | 27.0 ms | 27.0 ms | সমান |

কারণ: tunnel-এর path = 50006 → hub → Dhaka IX → internet; direct path = 50006 → P2P_Dhaka → internet। Hub হয়ে যাওয়ায় ~১৮–৩৫ ms বাড়ে।

---

## 3. সিদ্ধান্ত (তথ্যের ভিত্তিতে)

**অফ-পিক অবস্থায় "অপশন C" (YouTube/Meta → tunnel) আসলে লস:**
- bandwidth **৩০–৪৫%-এ নেমে আসে** (107 → 43 Mbps)
- YouTube-এর latency **দ্বিগুণ** (27 → 62 ms), Facebook **তিনগুণ** (8.7 → 27 ms)
- 50006-এর CPU tunnel চলাকালীন **৪৯%** ছুঁয়েছে (RB1100AHx2-এ SSTP/AES কস্ট), direct-এ কম

**তাই যুক্তিসঙ্গত:** policy routing বন্ধ করে ইউজারদের direct-এ ফেরানো, আর tunnel-টা **স্ট্যান্ডবাই** রাখা। যদি পিক আওয়ারে (সন্ধ্যা ৭টা–রাত ১টা) direct সত্যিই ভাঙে, তখন শুধু ওই সময়ের জন্য tunnel চালু করা যায় (MikroTik-এ `time=` matcher দিয়ে)।

---

## 4. আরেকটা জিনিস — per-user limit

- `/ip hotspot user profile` → `default`, **rate-limit নেই**
- `/ip hotspot` → `use-radius=yes`, RADIUS = `35.154.245.13` (timeout 5s)
- মানে ইউজারের স্পিড সীমা (যদি থাকে) আসছে **RADIUS থেকে** (`Mikrotik-Rate-Limit` attribute)

👉 tunnel/direct যাই করুন, RADIUS-এ যদি `5M/5M` বা `10M/10M` সেট করা থাকে, ইউজার তার বেশি পাবে না। এটা RADIUS অ্যাডমিনকে জিজ্ঞেস করা দরকার — এটাই এক নম্বর কারণ হতে পারে।

---

## 5. ✅ Rollback প্রয়োগ হয়েছে (2026-12-10 03:20)

ব্যবহারকারীর সম্মতিতে policy routing **বন্ধ করা হয়েছে**:

| সরানো হয়েছে | সংখ্যা |
|---|---|
| Mangle `C-bw50` (mark-routing) + `C-bw50-mss` (MSS clamp) | ২টি |
| Route `0.0.0.0/0 via bw50 routing-mark=bw50-tun` | ১টি |

| রাখা হয়েছে (standby) | অবস্থা |
|---|---|
| Interface `bw50` | running, `10.10.0.15/32` |
| Hub profile `bw-50m` + secret + NAT | অপরিবর্তিত |
| Address list `YT-META-GOOGLE` | ৫৪টি এন্ট্রি |
| Backup `before-bw50-20261210-0250.backup` (দুই রাউটার) | অপরিবর্তিত |

**যাচাই (rollback-এর পরে):**
- ৪৫ সেকেন্ডে tunnel rx = **0 KB**, `P2P_Dhaka` rx = 0.10 MB → hotspot ট্রাফিক আর tunnel দিয়ে যাচ্ছে না
- ১ জন active ইউজার (10.5.50.85, 20m)
- Direct 6-stream = **93.1 Mbps** ✅
- Default route আবার `172.30.30.9` (`P2P_Dhaka`), marked route নেই

### আবার চালু করতে চাইলে (২ কমান্ড)
```
/ip firewall address-list set [find list="YT-META-GOOGLE"] ...   # list আগেই আছে
/ip firewall mangle add chain=prerouting src-address=10.5.50.0/24 dst-address-list=YT-META-GOOGLE action=mark-routing new-routing-mark=bw50-tun passthrough=no comment="C-bw50: YT/Meta/Google -> 50M tunnel"
/ip route add dst-address=0.0.0.0/0 gateway=bw50 routing-mark=bw50-tun distance=1 comment="C-bw50: marked default via 50M tunnel"
```

---

## 6. পুরোটা ফিরিয়ে নিতে চাইলে

```
/ip firewall mangle remove [find comment~"C-bw50"]
/ip route remove [find comment="C-bw50: marked default via 50M tunnel"]
```
এতে ইউজার আবার direct `P2P_Dhaka` দিয়ে যাবে; `bw50` interface ও hub-এর secret/profile থেকে যাবে (পরে দরকার হলে শুধু mangle+route আবার যোগ করলেই হবে)।

সম্পূর্ণ আগের অবস্থা: `/system backup load name=before-bw50-20261210-0250.backup` (দুই রাউটারেই আছে)।
