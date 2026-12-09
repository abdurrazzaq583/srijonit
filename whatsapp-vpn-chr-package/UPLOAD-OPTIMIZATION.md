# Upload tuning - WA-WIF-L2TP only (2026-12-10)

Goal: with only `wa-wifinet-l2tp` up, make upload go above 50 Mbps.

## State when tuning started

- `Torongo-Tunnel-VPN` (SSTP, `WA-TUNNEL-VPN1`): **disabled** -> no more ECMP, single path.
- `wa-wifinet-l2tp`: running, mtu/mru 1450, MPPE128, `tx-queue-drop=0`.
- No limiter on the router: no mangle limit, queue tree `PCQ` disabled, static simple queue `0/0`,
  no firewall limit/dst-limit on forward.

## Baseline upload measurements (router-to-router, `/tool/bandwidth-test` to 10.50.0.1)

| Test | Upload |
|---|---|
| 20 TCP streams | 125.2 Mbps |
| 5 TCP streams | 126.6 Mbps |
| 1 TCP stream (repeated data) | 25.9 Mbps |
| 1 TCP stream (random data) | 53.1 Mbps |
| 1 UDP stream | 122.9 Mbps |
| 2 UDP streams | 149.5 Mbps |

Two conclusions:

1. The tunnel itself carries **125-150 Mbps upload**. Router, MPPE, queues and the CHR are not
   the bottleneck (CPU 19-43% on the CCR1009, 3-26% on the CHR).
2. A single TCP flow is limited by bandwidth-delay product at ~60-65 ms RTT, not by config.
   UDP (no window) shows the true capacity.

## Change applied (additive, one object edited)

```
# Torongo, mangle rule comment=WA-WIF-L2TP, id *C8
/ip firewall mangle set [find where comment="WA-WIF-L2TP"] new-mss=1410
```

MTU 1450 -> maximum TCP payload is 1450 - 40 = 1410. The old value 1360 wasted 50 bytes on every
full-size packet (~3.7%). Full-size TCP packets now carry 1410 bytes.

Nothing else was changed. No route, NAT, firewall or profile change.

## Upload after tuning

| Test | Upload |
|---|---|
| 1 TCP stream | **54.2 Mbps** |
| 3 TCP streams | **92.3 Mbps** |
| 20 TCP streams | **132.7 Mbps** |
| 1 UDP stream | 114.4 Mbps |

`tx-queue-drop` stayed 0 and `ether7-WAN` drops stayed 0 during all runs. The 582 `tx-drop` /
48 `rx-error` counters on the PPP interface were produced by the 130 Mbps burst tests and did not
increase afterwards (sampled 20 s apart, values identical).

## Why a real phone still shows ~5 Mbps

The tunnel is not it. The remaining limits, in order:

1. **Phone WiFi uplink.** A phone on 2.4 GHz usually transmits 5-15 Mbps. This is the most common
   cause of "upload 5 Mbps" while the same account downloads 60-90 Mbps.
2. **Single-flow BDP.** One TCP flow at 60 ms RTT tops out around 25-55 Mbps even from the router
   itself. WhatsApp media upload uses 1-3 flows.
3. **Download running at the same time.** A 60-90 Mbps download needs ACKs on the upstream and
   pushes the t3.small instance to its ~128 Mbps network baseline; upload then collapses.
4. **Per-user plan limit** from RADIUS: 100M/100M per hotspot user (not the cause at 5 Mbps, but it
   is the ceiling for download at 60-96 Mbps).

## How to prove it on a client in 3 minutes

1. Stop all downloads. Connect a laptop by **cable** (or 5 GHz) on the same hotspot.
2. Run an upload-only speed test. Expect 40-90 Mbps.
3. Then run the same test from the phone on 2.4 GHz. If the phone is much lower, the WiFi radio is
   the limit, not the tunnel.
4. To get high upload from a phone: use 5 GHz, stay near the AP, and send 3-4 files at once.

## Optional further steps (not applied)

- Raise tunnel MTU from 1450 to 1460 on both ends: about +0.7%, requires a tunnel flap. Not worth it.
- Upload priority queue on `ether7-WAN` (HTB + pcq) to keep ACKs ahead of bulk download: only
  useful if download saturation is confirmed as the trigger. RouterOS here has no fq-codel/cake
  queue type, so this would be a plain PCQ/HTB setup.
- Move the CHR from t3.small to t3.medium if a single tunnel must exceed ~128 Mbps sustained.

## Revert

```
/ip firewall mangle set [find where comment="WA-WIF-L2TP"] new-mss=1360
```

## Temporary objects: removed

- wifinet: bandwidth server set back to `enabled=no, authenticate=yes`.
- wifinet: filter rule `WA-SRV bwtest L2TP` removed.
- Torongo: only the MSS value was changed.
