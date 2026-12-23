# VPN Hub (`Torongo-Core-VPN`) — SSTP profile bandwidth set to 100M/100M

**Date:** 2026-12-23
**Router:** `Torongo-Core-VPN` — CHR Red Hat KVM, RouterOS **7.25.3**
**Access used:** RouterOS API `38.60.235.19:8728` (user `admin`, cleartext login). Credentials kept outside the MEGA tree.

## Task
Set every PPP profile on the hub to **upload 100 Mbps / download 100 Mbps**.
First pass (user later revised): only `torongo-vpn-profile`. Final scope per user request:
**all PPP profiles** (every non-system profile).

## Action
```
/ppp/profile/set numbers=<profile> rate-limit=100M/100M
```
Applied to every profile except the RouterOS built-in system profiles `default` and
`default-encryption` (those carry `default=true` and are not managed as normal profiles).
In RouterOS the PPP rate-limit is `rx/tx`; `100M/100M` = 100 Mbps in each direction.

Result: `!done` on all 9 profiles.

## Verified profile table (after change)
| Profile | Before | After |
|---|---|---|
| default | (system) | (system, skipped) |
| **torongo-vpn-profile** | 100M/100M | **100M/100M** ✅ |
| **L2TP client-to-site** | (none) | **100M/100M** ✅ |
| **Middle East** | 10M/10M | **100M/100M** ✅ |
| **wa-tun-5m** | 5M/5M | **100M/100M** ✅ |
| **wa-tun-10m** | 10M/10M | **100M/100M** ✅ |
| **wa-tun-20m** | 20M/20M | **100M/100M** ✅ |
| **wa-tun-30m** | 30M/30M | **100M/100M** ✅ |
| **wa-tun-100m** | 100M/100M | **100M/100M** ✅ |
| **bw-50m** | 50M/50M | **100M/100M** ✅ |
| default-encryption | (system) | (system, skipped) |

⚠️ Note: the `wa-tun-5m..30m` speed tiers are now all 100M — the paid speed tiers are no
longer differentiated. Previous values are recorded in `before-snapshot.json` for rollback.

*All data read live via the RouterOS API. No credential in this file.*
