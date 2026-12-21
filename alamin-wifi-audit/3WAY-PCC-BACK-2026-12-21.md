# 3-way PCC (pppoe-out1 + out2 + out3) পুনরায় চালু — 2026-12-21 ~13:50–13:51 (Asia/Dhaka)

## কী করা হলো (ইউজারের অনুরোধে)
- `pppoe-out1`, `pppoe-out2`, `pppoe-out3` — তিনটি লাইনেই **3-way PCC load balancing** চালু করা হয়েছে।
- `pppoe-out3` আগেই enable করা আছে; connected: `120.10.3.42` → `120.10.0.1`, uptime ~10m।
- DNS আগের মতোই: **`1.1.1.1, 8.8.8.8`**।
- `pppoe-out4` disabled (অপরিবর্তিত)।

## Mangle (3-way PCC)
| Rule | কনফিগ |
|---|---|
| `*A` wan1-conn | `both-addresses-and-ports:3/0`, `AUTO-LB-3WAY`, enabled |
| `*B` wan2-conn | `both-addresses-and-ports:3/1`, `AUTO-LB-3WAY`, enabled |
| `*C` wan3-conn | `both-addresses-and-ports:3/2`, `AUTO-LB-3WAY`, enabled |
| `*9` in-iface out3 mark-conn | enabled |
| `*D` to-wan1, `*E` to-wan2, `*F` to-wan3 | enabled |
| `*10` output to-wan3 | enabled |
| `*11`–`*14` WAN4 rules | disabled (অপরিবর্তিত) |

## Verification (30s sample, 13:50–13:51)
| Path | Share |
|---|---:|
| to-wan1 (`*D`) | **45.8%** |
| to-wan2 (`*E`) | **48.5%** |
| to-wan3 (`*F`) | **5.7%** |

- `pppoe-out1`: RX **30.37 Mbps** / TX 2.98 Mbps
- `pppoe-out2`: RX **24.16 Mbps** / TX 4.22 Mbps
- `pppoe-out3`: RX **0 Mbps** / TX ~0.32 Mbps
- `ether1`: RX 55.75 Mbps / TX 8.5 Mbps
- CPU 24%, uptime 1w21h53m (no reboot)

### Conntrack state
| Mark | Total | reply পেয়েছে | reply পায়নি |
|---|---:|---:|---:|
| wan1-conn | 4353 | 4176 | 171 |
| wan2-conn | 4086 | 3958 | 122 |
| wan3-conn | 599 | **0** | **595** |

Ping `1.1.1.1`: **0% loss, avg 6.8 ms** ✅

## সতর্কতা (গুরুত্বপূর্ণ)
- `pppoe-out3` দিয়ে এখনো **কোনো return traffic আসছে না** (599টি connection-এর একটিতেও reply নেই, RX 0)। তাই 3-way PCC চালু থাকায় নতুন connection-এর ~১/৩ অংশ `to-wan3`-এ গিয়ে আটকে যাচ্ছে (এজন্য to-wan3 share মাত্র 5.7% — বাকিগুলো timeout/retry করছে)।
- এতে browsing-এ মাঝে মাঝে stall/slow লাগতে পারে। এটা ISP-র `120.10.3.42` pool-এর return path সমস্যা — router config-এর নয়।
- ISP ঠিক করলে out3-এর share ~33% হবে এবং speed বাড়বে; না হলে 2-way PCC (`*A` 2/0, `*B` 2/1, WAN3 rules disabled) তুলনামূলক ভালো থাকবে।

## Rollback (2-way এ ফিরতে)
- `*A` → `2/0`, `*B` → `2/1`; `*9`, `*C`, `*F`, `*10` disable; অথবা `before-restore3way-20261221.backup` restore।

*No credentials are stored in this file.*
