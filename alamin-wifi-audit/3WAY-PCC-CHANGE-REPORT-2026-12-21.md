# Change report — `pppoe-out4` disable + 3-way PCC (2026-12-21 ~01:05 Asia/Dhaka)

## Summary
- `pppoe-out4` (EDC WAN4) disabled (kept off until EDC is fixed) — it is broken (return traffic ~0).
- Load balancing changed from 4-way PCC (out1/out2/out3/out4) to **3-way PCC on out1/out2/out3 only**.
- All WAN4-related mangle rules disabled; route table/main untouched (management tunnel safe on out1).

## Backup
- Router backup created before changes: **`before-3way-pcc-20261221.backup`** (85,785 bytes).
- Router clock lags (shows 2026-12-14 03:41:56).

## Changes applied

### Interface
- `/interface/pppoe-client/set .id=*F disabled=yes` → `pppoe-out4` now `running=false disabled=true`.
- `pppoe-out1`, `pppoe-out2`, `pppoe-out3` remain connected (AC `Boalia-bazar`, uptime 3h57m).

### Mangle — 3-way PCC
| Rule | Before | After |
|---|---|---|
| `*A` mark-connection `wan1-conn` | `per-connection-classifier=both-addresses-and-ports:4/0` | **`3/0`**, comment `AUTO-LB-3WAY` |
| `*B` mark-connection `wan2-conn` | `4/1` | **`3/1`**, comment `AUTO-LB-3WAY` |
| `*C` mark-connection `wan3-conn` | `4/2` | **`3/2`**, comment `AUTO-LB-3WAY` |
| `*11` mark-connection `wan4-conn` | enabled `4/3` | **disabled** |
| `*12` mark-connection in-interface pppoe-out4 | enabled (invalid) | **disabled** |
| `*13` mark-routing `to-wan4` (prerouting) | enabled | **disabled** |
| `*14` mark-routing `to-wan4` (output) | enabled | **disabled** |

- `mark-routing` rules `*D/*E/*F` (to-wan1/2/3) and `main`/`to-wan1..4` routes unchanged.
- `main` default: out1 d1 active, out2 d2, out3 d3, out4 d4 inactive.

## Verification (35-second counter sample after change)

| Path | Bytes delta (35s) | Share |
|---|---:|---:|
| to-wan1 (`*D`) | 5,896,372 | 32.3% |
| to-wan2 (`*E`) | 4,494,304 | 24.6% |
| to-wan3 (`*F`) | 5,936,403 | 32.5% |
| to-wan4 (`*13`) | **0** | 0% (disabled) |

Live interface rates at sample:
- `pppoe-out1` RX 21.26 Mbps / TX 1.43 Mbps
- `pppoe-out2` RX 13.87 Mbps / TX 1.15 Mbps
- `pppoe-out3` RX 12.84 Mbps / TX 0.95 Mbps
- `pppoe-out4` RX 0 / TX 0 (down)

Other checks:
- CPU load 17%; uptime 1w9h3m (no reboot).
- Ping `8.8.8.8`: 0% loss, avg 29 ms (আগের 118 ms স্পাইক নেই); `1.1.1.1`: 6.6 ms.
- Existing 167 conntrack entries still marked `wan4-conn` are all NATed via out1 IP `10.50.3.45` and working (161 seen-reply); dead out4 NAT IP entries = 0. এগুলো স্বাভাবিকভাবে expire হবে; নতুন কানেকশন 3-way নিয়মে যাচ্ছে।

## Notes
- EDC WAN4 remains broken (RX ~0, mostly no reply) — `pppoe-out4` disabled রাখা হয়েছে যতক্ষণ না ISP/EDC return path ঠিক করে।
- Rollback: `before-3way-pcc-20261221.backup` restore, অথবা `*11–*14` enable করে `*A/*B/*C` classifier আবার `4/0, 4/1, 4/2` করা।

*No credentials are stored in this file.*
