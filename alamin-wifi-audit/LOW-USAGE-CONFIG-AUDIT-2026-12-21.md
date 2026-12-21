# Low usage ও MikroTik config audit — 2026-12-21 (14:40–14:55 Asia/Dhaka)

## ⚠️ প্রথমেই গুরুত্বপূর্ণ: এখন router management/API down
- `vpn.torongo.app:50026` (API/management tunnel) **14:40 থেকে unreachable**; `:443` hub ঠিক আছে, তাই রাউটারের SSTP tunnel (`Torongo-VPN`) reconnect হচ্ছে না।
- সম্ভাব্য কারণ: ether1-এ EDC কেবল লাগানো/পুরোনো `out1–out3` disable করার পর `pppoe-out5` connect হচ্ছে না (অথবা EDC লাইন দিয়ে `vpn.torongo.app:443`-এ SSTP/DNS যাচ্ছে না) → router internet-এ নেই, তাই tunnel ওঠেনি।
- **এই মুহূর্তে live audit সম্ভব না;** নিচের রিপোর্ট আজকের সর্বশেষ live snapshot (12:32–14:18) ও আগের কনফিগ ডাম্পের ভিত্তিতে।

## প্রশ্ন: এত PPPoE user, তবু net usage এত কম কেন? MikroTik config-এ সমস্যা আছে কি?

### সংক্ষিপ্ত উত্তর
**MikroTik config কোনো rate-limit/throttle করছে না।** Usage কম দেখানোর মূল কারণ:
1. Active PPPoE session-এর বড় অংশ আসলে **idle** (ONU/router/ফোন সবসময় connected থাকে, browsing করে না)।
2. **Expired/সuspended user**-রাও active session-এ গণনা হয়, কিন্তু firewall তাদের DNS/billing ছাড়া সব drop করে — তারা প্রায় শূন্য ট্রাফিক ব্যবহার করে।
3. আগের ISP path-এ **Google/YouTube/Facebook-এ 25–80% packet loss + ~150–195 ms latency** ছিল — browsing slow/stall হওয়ায় ইউজার effectively কম consume করছিল।
4. Config-এ **per-user queue নেই**, **fasttrack নেই** — throttle তো করছেই না; বরং fair-sharing না থাকায় peak-এ কয়েকজন বেশি টানলে বাকিদের slow লাগে। বড় ISP plan (100 Mbps+) হলে RB450Gx4-এর CPU bottleneck হওয়ার আশঙ্কা আছে।

### Config یافته (MikroTik-এ কোনো limit নেই)
| Item | অবস্থা |
|---|---|
| `/queue/simple` | **খালি** (কোনো queue নেই) |
| `/queue/tree` | **খালি** |
| `/ppp/profile` | কোনো profile-এ **rate-limit সেট নেই** |
| Active session `limit-bytes-in/out` | `0` (RADIUS=false) |
| CPU / memory | CPU **22–25%**, RAM ~1 GB (free ~955 MB) |
| ether1 RX/TX drops/errors | `0` drop, `0` error |
| NAT | `masquerade out-interface-list=WAN` (ঠিক আছে) |
| DNS | `1.1.1.1, 8.8.8.8`, cache 2.6 MB / 20 MB (ঠিক আছে) |
| fasttrack rule | **নেই** (`fasttrack-connection` empty) |
| Mangle (বর্তমানে) | সব disabled — single-WAN setup-এর জন্য ঠিক |

### Live usage সংখ্যা (শেষ snapshot)
| সময় | Active PPPoE user | মোট download |
|---|---:|---:|
| 00:51 (রাত) | 94 | ~26 Mbps (out1 7.35 + out2 5.82 + out3 12.89) |
| 13:45 (দিন) | 97 | ~44 Mbps (out1 ~30 + out2 ~24 share; 30s sample) |
| 14:18 (দিন) | 97 | **~54.6 Mbps** (out1 30.37 + out2 24.16; ether1 RX 55.75 Mbps) |
| 12:32 (সকাল) | 39 | ~29 Mbps |

- অর্থাৎ peak-এ ~100 user মিলে ~45–55 Mbps download; জনপ্রতি গড় **~0.45–0.55 Mbps**।
- 20 Dec snapshot-এ 98টি session-এর সারা session-এর গড় হিসাব:
  - জনপ্রতি গড় download **0.04 Mbps**; median **0.03 Mbps**
  - শীর্ষ user-ও গড়ে মাত্র **0.24 Mbps**
  - **91/98 user < 0.1 Mbps** গড়ে; শীর্ষ user-এর share মাত্র 6.1%
  - 10 জনের cumulative usage < 5 MB
- মানে: ৯৮টি "active PPPoE" session-এর মধ্যে বেশিরভাগই শুধু connected — active usage খুব কমসংখ্যক user-এর।

### Expired/Suspended user-এর প্রভাব
- `Expired_Profile` → `address-list=SuspendedUsersPool`; firewall forward chain-এ তাদের জন্য শুধু DNS ও billing server allow, বাকি সব **drop** (`*12` drop rule; আগের ডাম্পে **5,021,636 packets / ~1.03 GB** drop হয়েছে)।
- এরা `/ppp/active`-এ user হিসেবে দেখা যায় কিন্তু ইন্টারনেট ব্যবহার করতে পারে না → "অনেক user, কম usage"-এর বড় কারণ। (বর্তমানে কতজন suspended আছে তা API down-এ গুনতে পারিনি।)

### আগের ISP সমস্যা (মনে করিয়ে দিই)
- একই রাউটার থেকে ping: `1.1.1.1` **0% loss, ~7 ms** ✅ কিন্তু `8.8.8.8` **50–80% loss, ~170 ms**, Google/YouTube/Facebook-এ **25–80% loss, 150–195 ms** ❌।
- এতে browsing/ভিডিও slow ও stall হয়; ইউজার কম ব্যবহার করে, আবার অনেকে অভিযোগ করে "নেট slow"। এটি MikroTik config নয়, ISP upstream-এর সমস্যা ছিল। EDC নতুন লাইনে এই loss/latency কম আছে কিনা live test করা দরকার।

### বড় plan-এ CPU bottleneck-এর আশঙ্কা
- RB450Gx4 (4-core ARM, 896 MHz) — fasttrack ছাড়া PPPoE/NAT/conntrack সব CPU-তে হয়; মাত্র ~55 Mbps-এ CPU 25% (মানে একটি core অনেকটাই busy)।
- EDC লাইন যদি 100–300 Mbps দেয়, fasttrack ছাড়া CPU bottleneck হয়ে actual throughput কমে যেতে পারে — এটা "usage কম" দেখানোর একটি possible ভবিষ্যৎ কারণ।
- এখন mangle/queue বন্ধ থাকায় **fasttrack চালু করা নিরাপদ** (forward established/related fasttrack) → CPU অনেক কমবে ও throughput বাড়বে। (তবে পরে per-user queue দিলে fasttrack bypass করবে, তখন queue নিয়ে সিদ্ধান্ত নিতে হবে।)

## এখন কী করণীয় (management ফেরাতে)
1. রাউটারে (Winbox/লোকাল) দেখুন: `pppoe-out5` কি `connected`? (না হলে auth fail/cable/VLAN সমস্যা)
2. `out1–out3` disable করে থাকলে এবং `out5` connected না হলে → **সাময়িকভাবে `pppoe-out1` আবার enable করুন** (বা পুরোনো Boalia কেবল ফিরিয়ে দিন) যাতে SSTP tunnel ও API (`:50026`) ফিরে আসে; তারপর আমি live state দেখে বাকিটা ঠিক করব।
3. `out5` connected হলে রাউটার থেকে ping/traceroute করুন `1.1.1.1`, `8.8.8.8`, এবং `vpn.torongo.app` (38.60.235.19) — EDC লাইনে 443/DNS block আছে কিনা দেখুন।
4. খেয়াল করুন: ether1-এ `VLAN 102` (OLT PPPoE VLAN) interface আছে — ether1 কেবল বদলালে OLT/downstream PPPoE users-এ প্রভাব পড়ছে কিনা যাচাই করুন।

## সুপারিশ (access ফিরলে)
- Live data নিয়ে check: কতজন active vs suspended, EDC-তে traffic/latency/loss, CPU।
- EDC path ঠিক থাকলে **fasttrack enable** করে throughput/CPU যাচাই।
- চাইলে plan অনুযায়ী **PCQ/simple queue** (per-user rate limit) দেওয়া যাবে — এতে peak-এ fair sharing হবে; তবে এটি throttle নয়, বরং ধীর user-দের রক্ষা করবে (আলাদা করে আপনার সম্মতি নিয়ে)।
- Suspended/expired user সংখ্যা বিলিং সিস্টেমে দেখে নিন — active session-এর বড় অংশ যদি expired হয়, usage কম দেখাবে।

*No credentials are stored in this file.*
