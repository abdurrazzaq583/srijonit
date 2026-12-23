# VPN Hub (`Torongo-Core-VPN`) — SSTP profile bandwidth set to 100M/100M

**Date:** 2026-12-23
**Router:** `Torongo-Core-VPN` — CHR Red Hat KVM, RouterOS **7.25.3**
**Access used:** RouterOS API `38.60.235.19:8728` (user `admin`, cleartext login). Credentials kept outside the MEGA tree.

## Task
Set every SSTP VPN profile on the hub to **upload 100 Mbps / download 100 Mbps**.
Scope agreed with the user: change **only `torongo-vpn-profile`** (the main SSTP profile that
all Torongo clients use; also the SSTP server `default-profile`). The `wa-tun-*` WhatsApp tiers,
`Middle East`, `bw-50m` and L2TP profiles were deliberately left untouched.

## Action
```
/ppp/profile/set numbers=torongo-vpn-profile rate-limit=100M/100M
```
In RouterOS the PPP rate-limit is `rx/tx`; `100M/100M` = 100 Mbps in each direction.

Result: `!done` (success). Profile was already at `100M/100M`, so this was an idempotent confirmation.

## Verified profile table (after change)
| Profile | rate-limit |
|---|---|
| default | (system, none) |
| **torongo-vpn-profile** | **100M/100M** ✅ |
| L2TP client-to-site | (none) |
| Middle East | 10M/10M |
| wa-tun-5m | 5M/5M |
| wa-tun-10m | 10M/10M |
| wa-tun-20m | 20M/20M |
| wa-tun-30m | 30M/30M |
| wa-tun-100m | 100M/100M |
| bw-50m | 50M/50M |
| default-encryption | (system, none) |

*All data read live via the RouterOS API. No credential in this file.*
