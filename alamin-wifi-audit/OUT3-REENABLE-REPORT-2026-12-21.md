# `pppoe-out3` re-enable + 2-way PCC রাখা + DNS `1.1.1.1, 8.8.8.8` — 2026-12-21 ~13:40–13:46 (Asia/Dhaka)

## কী করা হলো
- ইউজারের অনুরোধে **`pppoe-out3` আবার enable** করা হয়েছে (`*E`, `disabled=no`). এটি reconnect হয়েছে:
  - `status=connected`, `ac-name=Boalia-bazar`, local `120.10.3.42` → remote `120.10.0.1`, uptime ~5m.
- `pppoe-out3` আসলেই কাজ করে কিনা পরীক্ষার জন্য অল্প সময়ের জন্য **3-way PCC restore** করে ট্রাফিক দেখা হয়েছে (নিচে ফলাফল)।
- DNS আগের মতোই রাখা হয়েছে: **`1.1.1.1, 8.8.8.8`** (primary `1.1.1.1`)।
- `pppoe-out4` আগের মতোই disabled।

## গুরুত্বপূর্ণ ফলাফল: out3 এখনো একমুখী (return traffic নেই)
3-way PCC চালু অবস্থায় ~2 মিনিটের স্যাম্পল:

| Metric | Value |
|---|---|
| `pppoe-out3` RX | **0 Mbps (rx-packets-per-second = 0)** |
| `pppoe-out3` TX | ~0.48 Mbps (tx-packets-per-second ~152) |
| `wan3-conn` connections | 516 |
| `wan3-conn` with `seen-reply=true` | **0** |
| `wan3-conn` with `seen-reply=false` | **512** |
| `wan3-conn` (no state) | 4 |

অর্থাৎ out3 দিয়ে প্যাকেট বের হচ্ছে, কিন্তু ISP-র নতুন pool (`120.10.3.42` → `120.10.0.1`) থেকে কোনো reply ফিরে আসছে না। 3-way PCC চালু থাকলে নতুন connection-এর প্রায় ১/৩ অংশ dead path-এ চলে গিয়ে hang/timeout করে — এটাই browsing-কে আরও slow করে।

## তাই বর্তমান (final) কনফিগারেশন
- `pppoe-out3`: **interface enabled + connected** (ইউজারের অনুরোধ অনুযায়ী), কিন্তু load balancing-এ **অন্তর্ভুক্ত নয়**।
- Mangle: **2-way PCC on `pppoe-out1` + `pppoe-out2`**
  - `*A` wan1-conn: `both-addresses-and-ports:2/0` (`AUTO-LB-2WAY`)
  - `*B` wan2-conn: `both-addresses-and-ports:2/1` (`AUTO-LB-2WAY`)
  - `*C`, `*F`, `*9`, `*10` (WAN3 rules): **disabled**
  - `*11`–`*14` (WAN4 rules): disabled
- `pppoe-out4`: disabled
- `wan3-conn` conntrack entries flush করা হয়েছে (207 entries পাঠানো, 103 ইতিমধ্যে expire হয়ে `no such item`; বর্তমান count **0**)।
- DNS: `servers=1.1.1.1,8.8.8.8`
- Main routes: out1 d1 active, out2 d2 active, out3 d3 active (backup), out4 d4 inactive।

## Final verification (30s sample, 13:45–13:46)
| Path | Share |
|---|---:|
| to-wan1 (`*D`) | **58.7%** |
| to-wan2 (`*E`) | **41.3%** |
| to-wan3 (`*F`) | 0 (disabled) |
| to-wan4 (`*13`) | 0 (disabled) |

- `pppoe-out1`: RX 27.52 Mbps / TX 2.66 Mbps
- `pppoe-out2`: RX 14.00 Mbps / TX 1.78 Mbps
- `pppoe-out3`: RX 0 / TX 0 (idle, শুধু connected)
- `ether1`: RX 43.99 Mbps / TX 5.27 Mbps
- Active PPPoE users: **97**, CPU load **24%**, uptime 1w21h48m (কোনো reboot নেই)
- Ping `1.1.1.1`: **0% loss, avg 7.0 ms** ✅
- Ping `8.8.8.8`: **80% loss, avg ~174 ms** ❌ (Boalia-bazar upstream-এর packet loss; config-এর সমস্যা নয়)

## Backup
- `before-restore3way-20261221.backup` — 86,181 bytes (3-way restore করার ঠিক আগের 2-way state)
- `before-2way-pcc-20261221.backup` — 86,143 bytes (আগের 3-way state)

## কেন নেট slow লাগছে
1. **Boalia-bazar ISP upstream-এ Google/বাইরের দিকে 50–80% packet loss + ~170 ms latency** — এটা router config দিয়ে ঠিক হবে না, ISP-কে টিকিট দিতে হবে।
2. বর্তমানে **97 জন active user** মিলে মাত্র ২টি কাজ করা লাইন (`out1` + `out2`, মোট ~41–44 Mbps) শেয়ার করছে; peak hour-এ per-user queue/rate-limit না থাকায় কেউ বেশি টানলে সবাই slow টের পায়।
3. `out3`-এর নতুন IP pool-এ return path নেই; ISP ঠিক করলে out3 আবার 3-way PCC-তে যোগ করা যাবে।

## পরবর্তী পদক্ষেপ (সুপারিশ)
- ISP-কে টিকিট: (a) Google/YouTube/Facebook-এ packet loss/latency, (b) `pppoe-out3` (`mohabbot@`, IP `120.10.3.42`, GW `120.10.0.1`) pool-এ return traffic নেই।
- চাইলে peak-hour-এর জন্য `/queue/simple` দিয়ে per-user fair rate-limit দেওয়া যাবে (আলাদা করে অনুমতি নিয়ে করা হবে)।

*No credentials are stored in this file.*
