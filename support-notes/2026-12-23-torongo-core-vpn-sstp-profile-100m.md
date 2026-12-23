# VPN Hub (`Torongo-Core-VPN`) — SSTP profile bandwidth set to 100M/100M

**Date:** 2026-12-23
**Router:** `Torongo-Core-VPN` — CHR Red Hat KVM, RouterOS **7.25.3**
**Access used:** RouterOS API `38.60.235.19:8728` (user `admin`, cleartext login). Credentials kept outside the MEGA tree.

## Task
Set every PPP profile on the hub to **upload 300 Mbps / download 300 Mbps**.
History: first pass set only `torongo-vpn-profile` to 100M; then all profiles to 100M;
final request: all profiles to **300M/300M**.

## Action
```
/ppp/profile/set numbers=<profile> rate-limit=300M/300M
```
Applied to every profile except the RouterOS built-in system profiles `default` and
`default-encryption` (those carry `default=true` and are not managed as normal profiles).
In RouterOS the PPP rate-limit is `rx/tx`; `300M/300M` = 300 Mbps in each direction.

Result: `!done` on all 9 profiles.

## Verified profile table (after change)
| Profile | Original | Final |
|---|---|---|
| default | (system) | (system, skipped) |
| **torongo-vpn-profile** | 100M/100M | **300M/300M** ✅ |
| **L2TP client-to-site** | (none) | **300M/300M** ✅ |
| **Middle East** | 10M/10M | **300M/300M** ✅ |
| **wa-tun-5m** | 5M/5M | **300M/300M** ✅ |
| **wa-tun-10m** | 10M/10M | **300M/300M** ✅ |
| **wa-tun-20m** | 20M/20M | **300M/300M** ✅ |
| **wa-tun-30m** | 30M/30M | **300M/300M** ✅ |
| **wa-tun-100m** | 100M/100M | **300M/300M** ✅ |
| **bw-50m** | 50M/50M | **300M/300M** ✅ |
| default-encryption | (system) | (system, skipped) |

⚠️ Notes:
- The `wa-tun-*` paid speed tiers are now all 300M — tiers are no longer differentiated.
- Aggregate 300M × many clients may exceed the hub uplink/NIC capacity — monitor live throughput.
- Original values recorded in `before-snapshot.json`; the 100M state in `before-300-snapshot.json` (both under the runtime folder) for rollback.

*All data read live via the RouterOS API. No credential in this file.*
