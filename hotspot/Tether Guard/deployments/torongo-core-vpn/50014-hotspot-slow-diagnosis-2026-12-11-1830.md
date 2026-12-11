# 50014 - hotspot1 slow speed diagnosis (PPPoE 50M line "output low")

Date: 2026-12-11 (router local time ~18:30, +06)
Router: `vpn.torongo.app:50014` (API) user `Torongo@2026`
Identity: `Mikroitk_Zim-335c6211-daf5-4651-9f43-d001ffd7c44b` (RB1100AHx2, ROS 6.49.24 long-term)
Scope: hotspot1 (`hs_vlan`, VLAN 600 on ether13) -> internet via `pppoe-out1` (ether1, 50M PPPoE line)

## Question
- hotspot1 users feel slow internet.
- PPPoE uplink is a 50 Mbps line on `ether1`, but "output" looks low.

## Measured evidence

### 1) The line itself is fast (tested from the router, main table = pppoe-out1)
| Test | Result |
|---|---|
| `http://speed.cloudflare.com/__down?bytes=10000000` | **73.9 Mbps** (10 MB in 1.0 s) |
| `http://speed.cloudflare.com/__down?bytes=25000000` | **98.4 Mbps** (25 MB in 2.0 s) |
| CPU load during transfer | 25% (idle 4%) |
| `ether1` errors | rx-fcs-error 0, rx-overflow 0, tx-collision 0, 1G full duplex |
| `ether13` errors | 0, 100M full duplex (hotspot trunk) |

Conclusion: the PPPoE line + router can push far beyond 50 Mbps. The uplink is **not** the bottleneck.

### 2) Current live usage is simply low, not throttled
- 20 s sample: PPPoE **download 3.70 Mbps / upload 0.29 Mbps**.
- Why Winbox shows "low output": `pppoe-out1` tx = upload (0.29 Mbps), rx = download. At that moment users were only browsing, nobody was downloading at full speed.
- 2 active hotspot users: 10.5.50.10 (57 MB out) and 10.5.50.20 (76 MB out) - normal browsing/video, no saturation.

### 3) Per-user queue was capped at 30 Mbps with a tiny 50-packet buffer
Before the fix, hotspot dynamic queues:

```
<hotspot-01642529252>  queue=default-small/default-small  max-limit=30M/30M
<hotspot-01779059510>  queue=default-small/default-small  max-limit=30M/30M
```

Two limiters were found:
1. **30M/30M per user** (comes from RADIUS `Mikrotik-Rate-Limit`). A single user can never exceed 30 Mbps, even though the line is 50+ Mbps.
2. `default-small` = **pfifo with only 50 packets** (~75 KB buffer). With any WiFi/OLT latency this collapses single-stream TCP throughput (BDP: 50 packets / 30-40 ms RTT ~ 15 Mbps max per stream, and worse on 2.4 GHz).

## Change applied

```
/queue type set [find name=default-small] pfifo-limit=1000
```

- `default-small` pfifo-limit: **50 -> 1000** packets.
- This queue type is what all hotspot dynamic user queues reference, so every hotspot user gets a 1000-packet buffer immediately (no reboot, no disconnect).
- No other queue touched: parent `hs-<hotspot1>` remains `hotspot-default` (sfq) with `max-limit=0/0`, so aggregate traffic is not capped.

## Remaining limits (not router-side)
- **Per-user 30M cap from RADIUS**: to give a user 50M, change that user's package/`Mikrotik-Rate-Limit` in the Torongo panel to `50M/50M` (or the intended value).
- **50 Mbps is shared**: all hotspot users together share the line. 2-3 users downloading at once will each see less than 30M.
- **Client side**: 2.4 GHz WiFi, weak signal, or a busy OLT/ONU port will show low speedtest results even when the router and line are fine.

## How to verify next
1. On one hotspot phone, run a speedtest (prefer 5 GHz WiFi or cable, single device, nobody else downloading).
2. Check `/queue/simple/print`: the user's dynamic queue should show `default-small/default-small` with `max-limit` = package rate, and `rate` should be able to climb near that limit.
3. If the phone still shows ~5-10 Mbps while `/tool/fetch` gets 90+, the limit is the WiFi/OLT/client path, not the MikroTik.

## Rollback
```
/queue type set [find name=default-small] pfifo-limit=50
```
(optional; the old value was only hurting throughput)
