# Incident: CORE-ROUTER (50026) management tunnel down after partial route-priority change

- **Date:** 2026-12-20 ~20:10–20:21 Asia/Dhaka
- **Router:** `CORE-ROUTER` (RB450Gx4, RouterOS 7.25.3) — `vpn.torongo.app:50026`
- **Mode:** Configuration change was explicitly requested by the user ("pppoe-out4 priority 1, then out1, out2, out3") and was partially applied before the management tunnel dropped.

## What was applied before disconnect

Backup saved on router first: `before-50026-priority-20261220.backup`.

Applied successfully (8 commands):
- `main` default routes:
  - `pppoe-out4` distance **4 → 1**
  - `pppoe-out1` distance **1 → 2**
  - `pppoe-out2` distance **2 → 3**
  - `pppoe-out3` distance **3 → 4**
- `to-wan1` duplicate/old routes adjusted partly:
  - `*8000001A` (out1) 1 → 2
  - `*8000001B` (out2) 2 → 3
  - `*80000020` (out1, old AUTO-LB) 1 → 2
  - `*80000021` (out2, old AUTO-LB) 2 → 3

**Not applied** (API connection dropped at 9th command; `to-wan2`, `to-wan3`, `to-wan4` remain unchanged):
- `to-wan1`: out3 (3 → 4), out4 (4 → 1) NOT applied
- `to-wan2`: out4 → 1 etc. NOT applied
- `to-wan3`: out4 → 1 etc. NOT applied
- `to-wan4`: already has out4 at distance 1 (unchanged)

## Current effect / diagnosis

- Hub `Torongo-Core-VPN` (38.60.235.19) log at hub time `2026-12-20 14:09:25` (= ~20:09 Dhaka):
  `<sstp-alaminppoe>: terminating... - connection timeout` → `alaminppoe logged out ... from 103.130.174.114`.
- Router `Torongo-VPN` SSTP client (management tunnel, 10.10.0.27) has NOT reconnected to hub (~11+ min).
- Hub port-forwards still correct: 50026/60026/30026 → 10.10.0.27 (comment `TRG-*-alaminppoe`).
- Why no reconnect: after `main` default was moved to `pppoe-out4`, the router's own management traffic (including SSTP to 38.60.235.19) egresses via the weak/flaky EDC WAN4 (earlier data: WAN4 carried only ~1.04 GB / 4.1M packets vs 286–308 GB on each other WAN, despite getting ~25% of new PCC connections). SSTP cannot re-establish through WAN4.
- Note: User-facing PCC traffic should still mostly flow via `to-wan1..4` tables (to-wan1 still prefers out1 at distance 2; to-wan2 prefers out2 d1; to-wan3 prefers out3 d1; to-wan4 prefers out4 d1). Only unmarked/router-originated traffic switched to out4 by the `main` change.

## Recovery needed (on-site or local Winbox)

1. **Temporarily bring WAN4 (`pppoe-out4` / ether3 EDC link) down** — e.g. unplug ether3 cable at the router/ONU — so `main` default falls back to `pppoe-out1` (distance 2) and `Torongo-VPN` SSTP reconnects.
2. **Keep ether3 unplugged** until route priority is fixed; reconnecting ether3 too early will move main default back to out4 and drop management again.
3. After management returns:
   - Restore `main` defaults to safe order: out1=1, out2=2, out3=3, out4=4 (and revert to-wan1 distances to original out1=1, out2=2).
   - Implement user-requested "priority" safely **only if WAN4 proves healthy**:
     - Option A (recommended): keep management/default route on stable out1; implement weighted PCC for users (e.g. out4 gets higher share of new connections via extra PCC buckets) after confirming WAN4 throughput/latency.
     - Option B: real failover priority using `check-gateway`/recursive routes with out4 first — only after WAN4 reliability is verified.
4. Re-verify from workspace: port 50026 reachable, hub `/ppp/active` shows `alaminppoe` at 10.10.0.27, route table distances as intended.

## Warning about WAN4 priority

Live pre-change evidence showed `pppoe-out4` was carrying only ~0.3–0.4% of PCC traffic bytes/packets even though its PCC bucket received ~25% of new connections — strongly suggesting WAN4 connections stall/fail or the line is very slow/lossy. Making WAN4 the #1 default/priority without fixing the line risks management loss (as happened) and poor internet for users.

*No credentials are stored in this file.*
