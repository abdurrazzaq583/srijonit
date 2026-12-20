# Alamin WiFi (CORE-ROUTER, 50026) — Slow / Load-Balance Short Report

- **Router:** `CORE-ROUTER` (RB450Gx4, RouterOS 7.25.3), API `vpn.torongo.app:50026`
- **Mode:** সম্পূর্ণ read-only check (কোনো config change করা হয়নি)
- **Snapshot time:** router clock ~`2026-12-13 22:45` (real 2026-12-20), 4 WAN up, active PPPoE session ~`100`

---

## ১. Ether2 / VLAN 102 প্রসঙ্গে

- **ether2 দিয়েই ১০০+ PPPoE ইউজারের ট্রাফিক যাচ্ছে — এটা ঠিক।** Live sample-এ `ether2` tx ≈ **72.6 Mbps** (মূল ইউজার-মুখী পোর্ট); bridge MAC table-এ `ether2`-তে ~106 host।
- **কিন্তু বর্তমানে ইউজাররা VLAN 102 দিয়ে যাচ্ছে না।** `vlan102-olt` (VLAN ID 102, parent `bridge-lan`) + PPPoE server `service-vlan102` কনফিগার আছে, কিন্তু `vlan102-olt`-এ **rx = 0 bytes / 0 packets** — কোনো active session নেই।
- প্রকৃতপক্ষে সব ~100টি active session যাচ্ছে **`service-lan` → `bridge-lan` (untagged)** দিয়ে, যার সদস্য `ether2` (main) ও `ether4` (গৌণ)।
- `ether2`/`ether1`/`ether3` সবই **1 Gbps full-duplex**, `ether4` 100 Mbps (তবে সেখানে মাত্র ২টি external host, ট্রাফিক নগণ্য) — তাই ether2 পোর্ট স্পিড bottleneck নয়।

---

## ২. ৪টি pppoe-out কি load balance করা আছে?

**হ্যাঁ — 4-way PCC (`AUTO-LB-4WAY`) কনফিগার করা আছে এবং চারটি PPPoE client-ই `connected`।** কিন্তু বাস্তব চিত্র সমান নয়:

| WAN | Parent | AC/Provider | Connected uptime (snapshot) | Live RX / TX (Mbps) | Share (RX) |
|---|---|---|---|---:|---:|
| `pppoe-out1` | ether1 | Boalia-bazar (একই AC MAC) | 8h42m | 33.6 / 6.0 | ~47% |
| `pppoe-out2` | ether1 | Boalia-bazar (একই AC MAC) | 8h42m | 22.0 / 2.6 | ~31% |
| `pppoe-out3` | ether1 | Boalia-bazar (একই AC MAC) | **1h06m** (recent reconnect) | 13.9 / 3.9 | ~19.5% |
| `pppoe-out4` | ether3 | EDC (`4--EDC_ROUTER--23`) | 4h26m | **1.6 / 0.5** | **~2.3%** |

- মোট WAN RX ≈ **71 Mbps** (রাত ~১০:৪৫-এর sample); এটি PCC **connection-ভিত্তিক**, bandwidth-ভিত্তিক নয় — তাই traffic সমান ভাগ হয় না।
- `pppoe-out1/2/3` তিনটিই **একই physical `ether1` পোর্টে এবং একই upstream AC `Boalia-bazar`** (same AC MAC) — অর্থাৎ ৩টি আলাদা ISP লাইন নয়; শুধু `pppoe-out4` আলাদা ISP (EDC)।
- `pppoe-out4` নতুন connection-এর ~25–31% পেলেও live traffic মাত্র ~2.3% — অর্থাৎ ওই লাইনে বড়/দীর্ঘ connection টিকছে না বা লাইনটি slow/সমস্যাযুক্ত; YouTube/Facebook-এর মতো multi-connection সার্ভিসের কিছু connection এই দুর্বল লাইনে পড়ে slow/stall হতে পারে।
- `pppoe-out3`-এর uptime মাত্র ~1 ঘণ্টা (out1/2 ~8 ঘণ্টা ৪২ মিনিট) — লাইন flapping হচ্ছে। কোনো auto failover (`check-gateway`/`netwatch`/script) নেই; শুধু static distance backup। লাইন ডাউন হলে পুরোনো connection (YouTube/Facebook/QUIC) আটকে/ঝুলে থাকে।

---

## ৩. YouTube/Facebook slow হওয়ার প্রধান কারণগুলো

1. **কোনো per-user bandwidth limit / queue নেই (সবচেয়ে বড় কারণ):**
   - `/queue/simple` ও `/queue/tree` সম্পূর্ণ খালি।
   - `/queue/interface`-এ সব PPPoE interface `no-queue`, ether পোর্ট `only-hardware-queue` (fairness/PCQ নেই)।
   - `/ppp/profile`-এ `rate-limit` কোথাও সেট নেই (প্রোফাইলের নাম `5Mb`, `10Mb`, `25Mb`, `100MB` ইত্যাদি হলেও আসল rate-limit নেই)।
   - অর্থাৎ **১০০+ ইউজার unshaped অবস্থায় ~70 Mbps মোট bandwidth ভাগ করে নিচ্ছে** — কয়েকজন ভারী ডাউনলোড/স্ট্রিম করলে বাকিদের YouTube/Facebook বাফার করে।

2. **CPU / fastpath বন্ধ:**
   - `ipv4-fast-path-active=false`, `ipv4-fasttrack-active=false`; fasttrack নিয়ম নেই — সব প্যাকেট conntrack + mangle + PPPoE processing-এ যায়।
   - মাত্র ~71 Mbps ট্রাফিকেই per-core CPU load **27–45%** (cpu3 45%, IRQ 42%)। পিক টাইমে বেশি ট্রাফিকে CPU bottleneck হওয়ার ঝুঁকি আছে।

3. **PCC-র অসমতা ও multi-WAN IP split:**
   - Live traffic: out1 47%, out2 31%, out3 19.5%, **out4 মাত্র 2.3%** — লাইনগুলো সমান ব্যবহার হচ্ছে না।
   - একই সার্ভিসের (YouTube/Google/Facebook/Meta) অনেকগুলো connection ৪টি আলাদা WAN IP-তে ছড়িয়ে যায় (QUIC/UDP 443 সহ); একটি slow/উচ্চ-latency লাইনে পড়লে সেই connection-গুলো slow হয়, আর QUIC connection দ্রুত switch না হওয়ায় বাফারিং বোঝা যায়।

4. **অতিরিক্ত নোট:** লগে `alamin@office` ইউজার থেকে ~১২ মিনিটে **368টি failed authentication** spam হচ্ছে (ভুল পাসওয়ার্ড দিয়ে বারবার retry) — log/CPU-তে বাড়তি চাপ, তবে মূল কারণ নয়।

---

## ৪. সংক্ষেপে উত্তর

- **হ্যাঁ, ৪টি pppoe-out-ই 4-way PCC load balancing-এ আছে**, কিন্তু ৩টি একই `ether1`/একই AC-তে; `pppoe-out4` কার্যত প্রায় অব্যবহৃত (~2%)।
- **Slow হওয়ার মূল কারণ:** ১০০+ ইউজারের জন্য **কোনো bandwidth shaping/queue নেই** (সবাই unshaped শেয়ার করছে), সাথে CPU fastpath বন্ধ ও PCC-র অসম تقسিম + `pppoe-out3` flapping / `pppoe-out4` দুর্বল।
- **VLAN 102 নয়:** ইউজার ট্রাফিক এখন `bridge-lan` → `ether2` (untagged) দিয়ে যাচ্ছে; `vlan102-olt`-এ rx=0।

## ৫. পরবর্তী পদক্ষেপের সুপারিশ (এখনো apply করা হয়নি)

1. প্রতিটি PPP profile/plan অনুযায়ী **rate-limit / PCQ queue** চালু করা (প্রয়োজনে billing plan অনুযায়ী upload/download limit)।
2. `pppoe-out4`-এর capacity/latency যাচাই করে হয় PCC weight কমানো/exclude করা, নয়তো লাইন ঠিক করা; `pppoe-out3`-এর flap কারণ দেখা।
3. Failover-এর জন্য `check-gateway`/netwatch বিবেচনা এবং fastpath/fasttrack সম্ভাব্যতা যাচাই (PCC/queue-এর সাথে মিলিয়ে)।
4. `alamin@office`-এর ভুল পাসওয়ার্ড retry বন্ধ/ঠিক করা।
