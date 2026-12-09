# Load balancing two tunnels from the SAME server - risk / benefit

Date: 2026-12-10. Tunnels: `Torongo-Tunnel-VPN` (SSTP, `WA-TUNNEL-VPN1`) and
`wa-wifinet-l2tp` (L2TP, `WA-WIF-L2TP`), both on `wifinet-10036`.

## It is already running (live proof)

Both route sets are `distance=2` and `active=true`, so RouterOS ECMP is in effect right now.
Traffic snapshot (same second):

| Path | rx (download) | tx (upload) |
|---|---|---|
| SSTP `Torongo-Tunnel-VPN` | 48.2 Mbps | 1.6 Mbps |
| L2TP `wa-wifinet-l2tp` | 25.4 Mbps | 3.5 Mbps |
| WAN `ether7-WAN` (everything) | 287.6 Mbps | 14.5 Mbps |

So the split is real: ~2/3 of WhatsApp traffic is on the SSTP leg, ~1/3 on L2TP.

## How RouterOS picks a path

ECMP = several routes to the same prefix with **equal distance**. The choice is a hash of
source/destination addresses (private, pre-NAT), so each flow sticks to one tunnel for its
lifetime. Different flows can use different tunnels at the same time.

## Benefit

1. **Automatic failover without config change.** If one PPP interface drops, its routes go
   inactive and all new flows move to the remaining tunnel. No manual action.
2. **Partly escapes the SSTP 100 Mbps cap.** If only SSTP were up, everything would be limited to
   100M/100M. With ECMP, flows that hash to L2TP can use its 1000M/1000M profile.
3. **Spreads encryption work** across TLS (SSTP) and MPPE (L2TP) on the server.

## Risk

1. **No bandwidth doubling.** Both tunnels share the same ISP line and the same EC2 t3.small
   (~128 Mbps network baseline). The sum of both can never exceed ~125 Mbps.
2. **Unpredictable per-flow speed.** The two legs are not equal (SSTP: 100M cap, mtu 1400,
   TCP-in-TCP, cumulative `tx-queue-drop = 5.2M`; L2TP: 1000M, mtu 1450, `tx-queue-drop = 0`).
   The same app can be fast one minute and slow the next depending on where its flow landed.
   This is also why upload measurements look random.
3. **No health check by default.** If the SSTP leg stays "up" but degrades (TCP-in-TCP meltdown,
   huge queue drops), ECMP keeps sending flows to it. Traffic on that leg just crawls; nothing
   fails over.
4. **Harder troubleshooting.** Counters are split across two interfaces, so a single speed test is
   no longer a single number.
5. **Media/call flows may sit on different paths.** WhatsApp calls are one flow so they stay on
   one tunnel, but app control + media can differ, which shows up as "connecting..." pauses.
6. **No redundancy against server failure.** Same server, same AWS region - one outage kills both.

## What does NOT break

Both tunnels NAT out of the same public IP on the server, so WhatsApp still sees one source IP.
MSS is clamped on both (wifinet L2TP now `1410`, SSTP `1360`), so the 1400/1450 MTU difference does
not black-hole packets.

## Verdict

| Scenario | Verdict |
|---|---|
| Load balance across two tunnels to the **same** server | Technically works, but adds randomness and no extra capacity. Low benefit, medium risk. |
| Load balance across **different** servers (wifinet + Mumbai) | Real capacity gain and real failover, but different public IPs and 2x config to watch. |
| One active + one standby (different distance) | Most predictable; recommended. |
| Single tunnel only | Simplest; no failover. |

## If load balancing is kept deliberately

Add a health check so a degraded tunnel is taken out of the table (additive):

```
/ip route set [find where comment="WA-WIF-L2TP"] check-gateway=ping
/ip route set [find where comment="WA-TUNNEL-VPN1"] check-gateway=ping
```

and fix the unequal profiles (`WhatsApp Tunnel` SSTP profile is `100M/100M` while the L2TP one is
`1000M/1000M`), otherwise one leg is always the weak one.

Revert: `/ip route set [find where comment="WA-WIF-L2TP"] !check-gateway`
