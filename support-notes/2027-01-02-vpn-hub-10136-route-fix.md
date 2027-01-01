# VPN Hub fix — Torongo-VPN-10136 (port 50009) unreachable

**Date:** 2027-01-01 / 2027-01-02
**Hub:** `Torongo-Core-VPN` (API 38.60.235.19:8728)
**Affected device:** `Torongo-VPN-10136` — SSTP client address `10.10.0.10` (hub port-forward 50009/60009/30009)

## Symptoms
- SSTP session `Torongo-VPN-10136` showed **connected** on hub with IP `10.10.0.10`.
- Hub had **no `/ip route` for 10.10.0.10/32**, no dynamic `10.10.0.1/32` address on `<sstp-Torongo-VPN-10136>`, and ping to 10.10.0.10 timed out.
- External access via hub (`vpn.torongo.app:50009` API / `60009` Winbox / `30009` web) failed.

## Root cause
The PPP profile `Middle East ` (trailing space in name) used by secret `Torongo-VPN-10136` had **no `local-address`** configured. All other working SSTP users use `torongo-vpn-profile` which has `local-address=10.10.0.1`. Without a local address, the hub did not assign the point-to-point address/route for this session, so NAT-forwarded traffic had no route to `10.10.0.10`.

## Fix applied
1. Saved hub backup: `before-vpn10136-fix-20270102`.
2. Set `local-address=10.10.0.1` on PPP profile `Middle East `.
3. Removed only active session `Torongo-VPN-10136` to force clean reconnect (client reconnected in ~14 s).
   - No other VPN session was touched. `TorongoVPN-10156` (other user of same profile) stayed connected; profile value matches its existing 10.10.0.1 address.

## Verification (after fix)
- PPP active: `Torongo-VPN-10136` addr `10.10.0.10`, uptime 14s, caller `175.110.219.18`.
- Route `10.10.0.10/32` via `<sstp-Torongo-VPN-10136>` dynamic, active.
- Hub ping 10.10.0.10: 5/5 replies (~270–405 ms).
- External TCP tests from admin PC:
  - `38.60.235.19:50009` (API → 10.10.0.10:8728) — OPEN
  - `38.60.235.19:60009` (Winbox → 10.10.0.10:8291) — OPEN
  - `38.60.235.19:30009` (web → 10.10.0.10:80) — OPEN

## Access details
- API: `38.60.235.19:50009` (or `vpn.torongo.app:50009`)
- Winbox: `38.60.235.19:60009`
- Web: `38.60.235.19:30009`

_No credentials stored in this report._
