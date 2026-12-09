# Tunnel upload analysis (2026-12-10)

Question: servers are sold as 1 Gbps, so why does WhatsApp upload stop at ~5 Mbps while
download reaches 60-96 Mbps?

Method: measured the tunnel **from the router itself** (no phone, no WhatsApp app in the path)
with `/tool/bandwidth-test` against the wifinet CHR over the live `wa-wifinet-l2tp` tunnel.

## 1. Raw capacity of the tunnel (measured)

| Test | Upload (Torongo -> server) | Download (server -> Torongo) |
|---|---|---|
| 20 TCP streams, both directions at once | **118.2 Mbps** | 35.4 Mbps |
| 20 TCP streams, download only | - | **125.9 Mbps** (peak 134.5) |
| 1 TCP stream, both directions | **29.2 Mbps** | 16.4 Mbps |

Local CPU during the 126 Mbps test: 44% on CCR1009, remote (CHR) CPU 3-6%.
So the tunnel, the L2TP/MPPE path and the server are **not** a 5 Mbps bottleneck.

## 2. Where the ~125 Mbps ceiling comes from

`wifinet-10036` is a CHR on **EC2 t3.small** (`/system/resource/print` -> `CHR Amazon EC2 t3.small`).
T3 is a *burstable network* family: t3.small has a ~128 Mbps network baseline with burst credits.
Both measured directions stop at ~118-126 Mbps, i.e. the instance's network baseline, not RouterOS
config. Sustained heavier use needs a larger instance (t3.medium ~256 Mbps baseline).

## 3. Config audit - everything is correct

| Item | Result |
|---|---|
| PPP profile (wifinet) `WhatsApp Tunnel L2TP` | `rate-limit=1000M/1000M`, dynamic queue `dropped=0/0` |
| Torongo `wa-wifinet-l2tp` | connected, MPPE128, mtu/mru 1450, `tx-drop=0`, `tx-queue-drop=0`, `tx-error=0` |
| WA routes | 34/34 `WA-WIF-L2TP` valid at distance=2 (backup), 34/34 `WA-MUM-L2TP` distance=1 |
| NAT + MSS clamp | masquerade valid, `change-mss` present (`1360` then, raised to `1410` on 2026-12-10) |
| Server WA-only firewall | `WA-SRV L2TP 3 whatsapp only` matching, `WA-SRV L2TP 6 drop other = 0 packets` |
| Interface queues | PPP interfaces `no-queue`, none of them dropping |

Nothing is being blocked or throttled by the tunnel.

## 4. Per-user limit found (RADIUS / hotspot)

- `/radius` -> `35.154.245.13`, service `login,hotspot`; hotspot profiles have `use-radius=true`.
- **390 dynamic simple queues, every one of them `100M/100M`** - this is the RADIUS
  `Mikrotik-Rate-Limit` value the billing system sends.
- 6 queues are `0/0` (unlimited) - the admin/VPN users.
- `/ppp/aaa use-radius=false`, so VPN/PPP users are **not** RADIUS-limited.
- Hotspot Ethernet ports (ether1-bansar, ether2-saleh, ether5-wave) are all **1 Gbps**;
  hotspot queue type is `sfq`, profile `rate-limit` is empty.

So per user the hard ceiling is **100 Mbps down / 100 Mbps up**. That is exactly why download
stops at 60-96 Mbps. It does **not** explain 5 Mbps upload - the upload side has the same 100 Mbps
ceiling. If plans above 100 Mbps are wanted, the change must be made in the RADIUS/billing plan
(the router has no extra limiter), and the AP/access device must also support it.

## 5. Live snapshot while the customer reported the problem

| Metric | Value |
|---|---|
| Tunnel download | 53 - 96 Mbps |
| Tunnel upload | 4.6 - 7.4 Mbps |
| WAN total tx (`ether7-WAN`) | 12.7 - 24.4 Mbps |
| Tunnel queue drops | 0 per second, cumulative `tx-queue-drop=0` |
| RTT Torongo <-> wifinet CHR | 60-66 ms idle, max 94 ms under 200 Mbps of download |
| 1400-byte ping loss during the test | 1 / 50 (2%) |

The WAN upstream was moving 2-4x more than the tunnel upload (12-24 Mbps vs 5-7 Mbps): that
difference is TCP ACK traffic for the 200 Mbps download plus other hotspot users.

## 6. Conclusion (why upload looks like 5 Mbps)

1. **Not the tunnel** - the same tunnel carries 118 Mbps upload when tested from the router.
2. **Not the router** - zero drops on the PPP interface and on the per-user queue.
3. **Not RADIUS** - the plan gives 100/100; upload was never near it.
4. **It is the client path**: WhatsApp media upload is 1-3 TCP streams, and at 60-65 ms RTT a
   single stream only measured 29 Mbps even from the router. On a phone, with WiFi uplink
   (phone -> AP, the weakest direction), app-side chunk pacing and a simultaneous 60-96 Mbps
   download competing for the upstream (ACKs, 2% loss measured), 5 Mbps is the expected result.

## 7. What to do next

1. Upload-only test (no download running) with a laptop on the same hotspot:
   if the laptop also shows ~5 Mbps, the phone/WiFi/AP path is the limit;
   if it shows 30-50 Mbps, the WhatsApp app's own single-stream behaviour is the limit.
2. Send 3-4 large files at once instead of one - the aggregate goes much higher.
3. Optional, additive, reversible: SQM/CAKE on `ether7-WAN` with the real ISP rates, so the
   download cannot push the upstream into loss (loss is what collapses the upload window).
4. Later: raise the RADIUS plan limit above 100 Mbps per user if higher plans are sold, and
   move the CHR to t3.medium if a single tunnel must exceed ~125 Mbps.

## 8. Temporary objects left for diagnostics

- wifinet: filter rule `WA-SRV bwtest L2TP` (accept tcp/2000 from 10.50.0.0/24 only).
  The bandwidth server itself is **disabled** again.
  Remove with: `/ip firewall filter remove [find where comment="WA-SRV bwtest L2TP"]`
- Torongo: nothing added, nothing changed.
