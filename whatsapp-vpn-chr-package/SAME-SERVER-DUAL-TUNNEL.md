# Same-server dual tunnel (WA-TUNNEL-VPN1 + WA-WIF-L2TP) - risk report

Date: 2026-12-10. Both tunnels terminate on the same CHR: `wifinet-10036` (AWS Mumbai, t3.small).

## Current state (measured, not assumed)

| Object | Kind | State | Server address |
|---|---|---|---|
| `Torongo-Tunnel-VPN` (`WA-TUNNEL-VPN1`) | SSTP 443 | **running** | 10.30.0.99 |
| `wa-wifinet-l2tp` (`WA-WIF-L2TP`) | L2TP 1701 | **running** | 10.50.0.100 |
| `wa-mumbai-50`, `wa-mumbai-l2tp` | SSTP / L2TP | disabled by operator | - |

Route table for the WA prefixes (example `157.240.0.0/17`):

```
WA-TUNNEL-VPN1  gw=Torongo-Tunnel-VPN  d=2  active=true
WA-WIF-L2TP     gw=wa-wifinet-l2tp     d=2  active=true
```

Both are installed and `active=true` with the **same distance** -> RouterOS is doing
**ECMP (per-connection load balancing)** across the two tunnels right now.

## What happens if both stay up

1. **Per-connection random path.** Every new WhatsApp connection is hashed to one of the two
   tunnels. The same app session ends up using both paths at the same time (control channel on
   one, media upload on the other). Result: inconsistent speed - one test looks fine, the next
   is slow, depending on which tunnel the flow landed on.
2. **The two legs are not equal.** SSTP leg: server profile `rate-limit=100M/100M`, mtu 1400,
   TCP-in-TCP, cumulative `tx-queue-drop = 5,214,985`. L2TP leg: profile `1000M/1000M`, mtu 1450,
   `tx-queue-drop = 0`. Any large upload that lands on the SSTP leg is the slow one.
3. **No extra bandwidth.** Both tunnels go through the same ISP line and terminate on the same
   t3.small CHR (network baseline ~128 Mbps). Combined ceiling stays ~125 Mbps, not 250.
4. **No real redundancy.** Same server, same instance, same AWS region: if the server, its
   Security Group, or AWS Mumbai has a problem, *both* tunnels die at once.
5. **What does NOT happen:** both tunnels NAT out of the **same public IP** on the server, so
   WhatsApp still sees one source IP - no account/IP-change related session resets.
6. Extra cost: SSTP holds a TLS/TCP session (CPU heavy on a 2 vCPU CHR) and keeps dropping on
   its own queue.

Note: MSS clamp (`change-mss=1360`) exists for all four tunnels, so mixed MTU 1400/1450 does not
cause black-holing; only performance differs.

## Discovery: the SSTP profile is capped at 100 Mbps

```
/ppp/profile/print where name="WhatsApp Tunnel"
name="WhatsApp Tunnel" ... rate-limit=100M/100M ...
         comment="WA-SRV WhatsApp-only tunnel 1000M"
```

The comment says 1000M but the actual `rate-limit` is **100M/100M**. That is the real reason the
SSTP tunnel never went past ~96 Mbps. The L2TP profile is correctly `1000M/1000M`
(dynamic queue `max-limit=1000000000`, `dropped=0`).

## Recommendation

- **Do not keep two same-server tunnels active at the same distance.** Pick one primary and put
  the other at a higher distance (standby) or disable it.
- Preferred primary: **`wa-wifinet-l2tp`** (1000M profile, no TCP-in-TCP, mtu 1450, zero drops),
  SSTP as standby at `distance=3`, or disabled.
- Real redundancy needs a second server: `wa-wifinet-l2tp` (d=1/2) + `wa-mumbai-l2tp` (d=1/2).
- Optional: raise the SSTP profile to `1000M/1000M` so the leg matches its comment.

### Change set if the standby plan is approved (additive, no deletes)

```
# make L2TP primary, SSTP standby only
/ip route set [find where comment="WA-WIF-L2TP"] distance=1
/ip route set [find where comment="WA-TUNNEL-VPN1"] distance=3
```

Revert: put both back to `distance=2` (the current state).
