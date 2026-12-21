# Change report — `pppoe-out3` disable + 2-way PCC + DNS 1.1.1.1 (2026-12-21 ~12:50–12:57 Asia/Dhaka)

## Summary
- `pppoe-out3` disabled (it became one-way/broken after its 12:06 reconnect with new IP `120.10.3.42`).
- Load balancing changed from 3-way PCC to **2-way PCC on `pppoe-out1` + `pppoe-out2` only**.
- All WAN3/WAN4 mangle rules disabled; stale `wan3-conn` conntrack entries cleared.
- Router DNS servers changed to **`1.1.1.1, 8.8.8.8`** (primary = 1.1.1.1).
- `pppoe-out4` remains disabled; `main` default stays on out1.

## Backup
- Router backup: **`before-2way-pcc-20261221.backup`** (86,143 bytes, saved on router before changes).

## Changes applied

### Interfaces
| Interface | State |
|---|---|
| `pppoe-out1` (`*9`) | connected, uptime 15h55m, `10.50.3.45` → `10.50.2.1` (Boalia-bazar) |
| `pppoe-out2` (`*A`) | connected, uptime 15h55m, `10.50.3.43` → `10.50.2.1` (Boalia-bazar) |
| `pppoe-out3` (`*E`) | **disabled** (`running=false disabled=true`) |
| `pppoe-out4` (`*F`) | disabled (`running=false disabled=true`) — EDC line still broken |

### Mangle — 2-way PCC
| Rule | Action |
|---|---|
| `*A` mark-connection `wan1-conn` | classifier `3/0` → **`2/0`**, comment `AUTO-LB-2WAY` |
| `*B` mark-connection `wan2-conn` | classifier `3/1` → **`2/1`**, comment `AUTO-LB-2WAY` |
| `*C` mark-connection `wan3-conn` | **disabled** |
| `*F` mark-routing `to-wan3` (prerouting) | **disabled** |
| `*9` in-interface `pppoe-out3` mark-connection | **disabled** |
| `*10` output mark-routing `to-wan3` | **disabled** |
| `*11`–`*14` (WAN4 rules) | already disabled (unchanged) |
| `*D` to-wan1, `*E` to-wan2 | enabled (unchanged) |

### DNS
- `/ip/dns` servers: `8.8.8.8, 1.1.1.1` → **`1.1.1.1, 8.8.8.8`**

### Conntrack cleanup
- Cleared existing `wan3-conn` entries (73 remaining at cleanup; 51 removed, 22 already expired — no errors other than `no such item`).
- `wan3-conn` count after cleanup: **0**; new connections are only `wan1-conn`/`wan2-conn`.

## Verification (30-second counter sample, 12:56–12:57)

| Path | Bytes delta (30s) | Share |
|---|---:|---:|
| to-wan1 (`*D`) | 14,628,716 | **47.1%** |
| to-wan2 (`*E`) | 16,429,219 | **52.9%** |
| to-wan3 (`*F`) | 0 | disabled |
| to-wan4 (`*13`) | 0 | disabled |

Live rates at sample:
- `pppoe-out1` RX **26.93 Mbps** / TX 5.34 Mbps
- `pppoe-out2` RX **26.23 Mbps** / TX 3.64 Mbps
- `pppoe-out3` RX 0 / TX 0 (disabled)
- `pppoe-out4` RX 0 / TX 0 (disabled)
- `ether1` RX 54.35 Mbps / TX 9.93 Mbps

Other checks:
- Active PPPoE users: **92**; CPU load 25%; uptime 1w20h59m (no reboot).
- Routes: `main` out1 d1 active, out2 d2 active, out3 d3 inactive, out4 d4 inactive; `to-wan1`/`to-wan2` active via out1/out2.
- DNS config confirmed `servers=1.1.1.1,8.8.8.8`.
- Ping `1.1.1.1`: 0% loss, avg **6.9 ms**.
- Ping `8.8.8.8`: still **50–66% loss, avg ~167 ms** → Boalia-bazar upstream/Google-Meta route-এর সমস্যা এখনো আছে (ISP-side; config দিয়ে ঠিক হবে না)।

## Important notes
- 2-way PCC এখন ঠিকমতো ~50/50 কাজ করছে; dead out3-এর ১/৩ কানেকশন fail হওয়া বন্ধ হয়েছে।
- তবুও Google/YouTube/Facebook slow থাকতে পারে, কারণ ISP path-এ ৫০–৬৬% packet loss + ~167 ms latency এবং বর্তমানে ৯২ জন user ~৫৩ Mbps শেয়ার করছে (out1/out2 প্রায় ~২৭ Mbps করে)।
- Boalia-bazar ISP-কে টিকিট দিন: (1) Google/YouTube/Facebook-এ packet loss/latency, (2) `pppoe-out3`-এর `120.10.3.42` pool-এ return traffic নেই — ঠিক হলে out3 আবার যোগ করা যাবে।
- Rollback: `before-2way-pcc-20261221.backup` restore, অথবা `*C/*F/*9/*10` enable + `*A/*B` classifier আবার `3/0, 3/1` + DNS `8.8.8.8, 1.1.1.1`।

*No credentials are stored in this file.*
