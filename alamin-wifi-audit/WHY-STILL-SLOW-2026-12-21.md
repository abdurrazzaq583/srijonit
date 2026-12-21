# Report — `pppoe-out4` বন্ধ করার পরও ক্লায়েন্টদের নেট slow কেন (2026-12-21 12:32–12:37 Asia/Dhaka)

## এক লাইনে
**`pppoe-out4` বন্ধ ঠিক আছে, কিন্তু এখন `pppoe-out3`-ও একমুখী/broken (`762/762` কানেকশনে কোনো reply নেই, RX 0) — ৩-ওয়ে PCC-র ~১/৩ নতুন কানেকশন মৃত out3-এ যাচ্ছে; সাথে Boalia-bazar upstream থেকে Google/YouTube/Facebook-এ ২৫–৬০% packet loss ও ১৫০–১৬৫ ms latency।**

## ১. সবচেয়ে বড় কারণ — `pppoe-out3` এখন broken

লাইভ অবস্থা (12:32):
- `pppoe-out1`: connected, uptime **15h31m**, IP `10.50.3.45` → `10.50.2.1` (Boalia-bazar) ✅
- `pppoe-out2`: connected, uptime **15h31m**, IP `10.50.3.43` → `10.50.2.1` (Boalia-bazar) ✅
- `pppoe-out3`: connected, uptime মাত্র **24m15s**, IP **`120.10.3.42` → `120.10.0.1`** (আগের `10.50.2.248`/`10.50.2.1` থেকে completely different pool) ❌
- `pppoe-out4`: disabled (ঠিক আছে) ✅

out3-এর ট্রাফিক/কানেকশন প্রমাণ:
| মেট্রিক | মান |
|---|---|
| out3 RX | **0 Mbps** (TX ~0.43 Mbps) |
| 30s mangle byte share | to-wan1 57.6%, to-wan2 37.7%, **to-wan3 মাত্র 4.7%** |
| `wan3-conn` active conntrack | **762টি**, সব `120.10.3.42`-এ NAT |
| `seen-reply=true` | **0টি** |
| `seen-reply=false` | **762টি (100% — কোনো reply আসছে না)** |

- Router log অনুযায়ী out3 ~24 মিনিট আগে (router clock 2026-12-14 14:51:42 ≈ আসল সময় 12:06) disconnect হয়ে সাথে সাথে নতুন IP `120.10.3.42` নিয়ে reconnect করেছে।
- এর পর থেকে out3 দিয়ে যাওয়া প্রতিটি নতুন কানেকশন (প্রতি ৩টির ১টি) fail/hang হচ্ছে → YouTube/Facebook/সব সাইট slow।
- এটা হুবহু আগের `pppoe-out4`-এর মতোই একমুখী (TX যাচ্ছে, RX আসছে না) সমস্যা — সম্ভবত ISP/Boalia side-এ নতুন pool-এর return path/NAT সমস্যা।

## ২. দ্বিতীয় বড় কারণ — Boalia-bazar upstream থেকে Google/YouTube/Facebook-এ massive packet loss + latency

Router থেকে সরাসরি ping (main route = pppoe-out1):

| Target | Loss | Latency |
|---|---:|---:|
| `1.1.1.1` (Cloudflare) | **0%** | **~7 ms** |
| `8.8.8.8` (Google DNS) | **10–20%** | 145–167 ms (avg ~160 ms) |
| `142.250.4.100` (Google) | **50%** | ~195 ms |
| `142.251.152.119` (Google) | **25–50%** | avg ~151 ms |
| `142.251.153.4` (YouTube) | **40–66%** | avg ~163 ms |
| `57.144.158.1` (Facebook) | **33–60%** | avg ~150 ms |

- `1.1.1.1` একদম ঠিক (0% loss, 7 ms) — অর্থাৎ router/LAN/PPPoE link ঠিক আছে।
- কিন্তু Google/YouTube/Facebook-এর path-এ ২৫–৬০% packet loss ও ১৫০+ ms latency — এতে ভিডিও buffer করে, পেজ/অ্যাপ slow হয়, সব WAN-ই একই Boalia upstream ব্যবহার করছে বলে সব ক্লায়েন্ট প্রভাবিত হচ্ছে।
- Ping `interface=pppoe-out2` দিয়েও `8.8.8.8`-এ ৩৩–৫০% loss, ~160 ms এসেছে — অর্থাৎ সমস্যা নির্দিষ্ট একটি WAN-এ নয়, **Boalia-bazar ISP-এর international/Google-Meta route-এ**।

## ৩. অন্যান্য কারণ (এখনো আছে)

- **শুধু ২টি healthy WAN:** out4 disabled + out3 broken → কার্যত `out1` ও `out2` (দুটোই একই Boalia-bazar upstream), মোট capacity সীমিত। বর্তমানে দুপুরে active PPPoE user **39 জন**, মোট RX ~29 Mbps (out1 13.8 + out2 14.8) — এখন bandwidth saturation নয়, কিন্তু peak hours-এ ৯০+ user-এ capacity bottleneck আবার ফিরবে।
- **PCC share এখনো skewed:** পুরোনো long-lived connection-এর mark পরিবর্তন হয় না, তাই to-wan1 57.6% / to-wan2 37.7% / to-wan3 4.7% দেখাচ্ছে; out3 disable করে 2-way PCC করলে out1/out2 সমান ~50/50 হবে এবং পুরোনো wan3-conn expire হলে ঠিক হবে।
- **No per-user rate limit:** `/queue/simple` ও `/queue/tree` খালি, PPP profile-এ rate-limit নেই — peak-এ ১-২ জন heavy user পুরো shared bandwidth খেতে পারে।
- **DNS:** router-এর DNS servers `8.8.8.8, 1.1.1.1`; প্রথম server `8.8.8.8`-এ 10–20% loss + 160 ms latency থাকায় DNS lookup মাঝে মাঝে slow/timeout হতে পারে → পেজ লোড আরও slow লাগে।
- **LAN side event:** ~24 মিনিট আগে অনেক PPPoE client একসাথে "peer is not responding" হয়ে reconnect করেছে (router log ~14:53:59 router time) — POP/switch/AP-এ কোনো brief outage বা power issue থাকলে খেয়াল করুন।

## করণীয় (priority অনুযায়ী)

1. **এখনই `pppoe-out3` disable করুন** (out4-এর মতো) এবং 2-way PCC করুন শুধু out1/out2-এ — ততক্ষণ পর্যন্ত যতক্ষণ out3-এর return traffic ঠিক না হয়। এতে ১/৩ কানেকশন fail হওয়া বন্ধ হবে।
2. **Boalia-bazar ISP-কে টিকিট দিন:**
   - `pppoe-out3` নতুন IP `120.10.3.42` → gateway `120.10.0.1`; 762/762 connection-এ reply আসছে না, RX 0 — return routing/NAT ঠিক করুন বা আগের pool-এ ফেরত দিন।
   - Google/YouTube/Facebook IP-তে ২৫–৬০% packet loss + ১৫০–১৯৫ ms latency, যদিও `1.1.1.1`-এ 0% loss 7 ms — upstream/transit/peering route চেক করতে বলুন।
3. **DNS:** primary DNS `1.1.1.1` করুন (অথবা `1.1.1.1, 8.8.8.8` order) — 8.8.8.8 lossy থাকায় improvement পাবেন।
4. **EDC WAN4 (`pppoe-out4`) disabled রাখুন** যতক্ষণ ISP return path ঠিক না করে; ঠিক হলে আলাদা ISP হিসেবে 4th WAN আবার যোগ করা যাবে।
5. **Peak-hour-এর জন্য per-user rate limit/simple queue** সেট করুন এবং ISP-র মোট capacity কত তা যাচাই করুন।

*No credentials are stored in this file. Live read-only snapshot taken 2026-12-21 12:32–12:37 Asia/Dhaka.*
