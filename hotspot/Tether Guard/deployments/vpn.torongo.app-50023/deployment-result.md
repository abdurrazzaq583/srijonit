# Tether Guard (HS-TTL) — Deployment Result — `vpn.torongo.app:50023`

- **Date:** 2026-12-23 (backup/apply ~16:17 router clock, Asia/Riyadh)
- **Target:** `vpn.torongo.app:50023` (RouterOS API, user `xabir`; password not stored in this file)
- **Identity:** `Shapoorji-01-1f9b150a-005f-4b07-ae3a-45b628cdde41`
- **Board / OS:** RB1100AHx4, RouterOS **7.21.5 (long-term)**
- **Scope:** HotSpot only — `Hotspot_Bridge` / `Hotspot_Server` / all HotSpot profiles & users
- **Result:** **SUCCESS** — HS-TTL guard active, existing rules untouched, no reboot, no PPPoE change

## 1. Workflow followed

| Step | Result |
|---|---|
| Read-only report | Completed (`read-only-report.md`), confirmation received |
| Backup | `before-ttlguard.backup` (179,911 bytes) + `before-ttlguard.rsc` (88,408 bytes) verified on router |
| Apply | 8 mangle rules + 1 filter rule added; all comments tagged `HS-TTL` |
| Verify | Rules enabled, order correct, counters moving, sessions stable, scope confirmed |

No `before-ttlguard` backup existed before this deployment; both files were created before any firewall change.

## 2. Applied HS-TTL rules

### Mangle (order)
| ID | Chain | Match / Action | Comment | Packets at verify |
|---|---|---|---|---:|
| `*23` | prerouting | `in-interface=Hotspot_Bridge` → `jump HS-TTL-CHECK` (placed at top, before `*14 Voice_VPN bypass`) | `HS-TTL: jump` | 1,017,784 |
| `*1C` | HS-TTL-CHECK | udp 67,68 → `return` | `HS-TTL: allow DHCP` | 127 |
| `*1D` | HS-TTL-CHECK | `ttl=equal:64` → `return` | `HS-TTL: allow TTL 64` | 1,009,551 |
| `*1E` | HS-TTL-CHECK | `ttl=equal:128` → `return` | `HS-TTL: allow TTL 128` | 7,407 |
| `*1F` | HS-TTL-CHECK | `ttl=equal:1` → `return` | `HS-TTL: allow TTL 1` | 102 |
| `*20` | HS-TTL-CHECK | `ttl=equal:255` → `return` | `HS-TTL: allow TTL 255` | 554 |
| `*21` | HS-TTL-CHECK | add-src to `HS-TTL-BLOCKED` (5m timeout) | `HS-TTL: mark tethered` | 43 |
| `*22` | HS-TTL-CHECK | `mark-connection=hs-tether`, passthrough=yes | `HS-TTL: mark tethered conn` | 43 |

### Filter (placed at top of `forward`, before `*D tether-auto-block`)
| ID | Chain | Match / Action | Comment | Packets at verify |
|---|---|---|---|---:|
| `*26` | forward | `connection-mark=hs-tether` → `drop` | `HS-TTL: drop tethered connection` | 37 pkts / 5,848 bytes |

All HS-TTL rules: `disabled=false`, `invalid=false`.
`HS-TTL-CHECK` order is DHCP → TTL 64 → TTL 128 → TTL 1 → TTL 255 → mark tethered → mark connection.

## 3. Live verification (after apply, ~16:20–16:25 router time)

- **Rule counters growing:**
  - jump: 1,971 → 135,508 → 521,702 → 768,560 → **1,017,784** packets
  - TTL 64 allow: 1,966 → 134,900 → 519,377 → 760,801 → **1,009,551**
  - TTL 128 allow: 2 → 506 → 1,913 → 7,099 → **7,407**
  - DHCP allow: 0 → 11 → 44 → 105 → **127**
  - mark tethered / mark connection: 5 → 8 → 16 → 38 → **43**
  - filter drop (per-connection): 5 → 8 → 16 → 32 → **37**
- **HotSpot sessions:** 7–8 active across checks (audit: 8). In each 20-second stability check every session stayed present (first run 8 → 8, final run 7 → 7) with 3–6 counters growing in the short window. No mass logout / RADIUS break.
- **HotSpot server:** `Hotspot_Server` enabled, `proxy-status=running`, `invalid=false`, interface `Hotspot_Bridge` up.
- **DHCP:** `Hotspot_DHCP` enabled, leases bound 175 (177 lease rows total), pool/network unchanged (`172.16.0.0/16`, gw `172.16.1.1`).
- **Connectivity:** router ping `8.8.8.8` = 3/3 replies (23–34 ms); `Torongo-VPN` up/running.
- **Health:** CPU ~7–10%, free memory ~956 MB / 1 GB; uptime continuous (`4h49m → 5h2m+`), **no reboot**.
- **HS-TTL-BLOCKED dynamic entries observed** (observability only, no IP-wide drop rule): `172.16.3.80` (Redmi-9T), `172.16.3.135` (DESKTOP-AERN6L4), `172.16.2.47` (HONOR-X9a-5G), `10.0.1.208`. These are all `bypassed=true` host entries; only their non-allowed-TTL connections are dropped, not the whole IP.

## 4. Existing configuration kept untouched

Verified via pre/post static-rule comparison (`unchanged=true`):

- mangle `anti-tether-block` (postrouting `change-ttl set:1` out `Hotspot_Bridge`) — counter still growing (+79,453 in first 20s; ~62.3M packets at check)
- mangle `anti-tether-detect` TTL 63/127 → `tethering` list (1d) — both rules still present
- raw `share-check` TTL 63/127 → `share-suspect` list (6h) — still present
- filter `tether-auto-block` (`src/dst-address-list=tethering` drop) — still present
- existing `tethering` / `share-suspect` dynamic entries, `wg-torongo-wp` rules, Voice_VPN bypass, routing marks, MSS rules, NAT, RADIUS PoD rule, DHCP, HotSpot profiles/users — untouched
- `PPP/PPPoE`: 0 profiles added (only built-in `default`, `default-encryption`), 0 secrets, 0 active, 0 PPPoE servers/clients — unchanged
- IPv6: `disable-ipv6=true`, 2 link-local addresses, no global IPv6, 0 IPv6 filter/mangle rules — unchanged (IPv6 was not enabled/disabled)

## 5. Rollback

Site rollback file: `rollback-hs-ttl.rsc` (same folder).

```rsc
/ip firewall filter remove [find where comment~"HS-TTL"]
/ip firewall mangle remove  [find where comment~"HS-TTL"]
/ip firewall address-list remove [find where list="HS-TTL-BLOCKED"]
```

Non-disruptive; no reboot required. Binary restore `before-ttlguard.backup` is last resort only (requires reboot).

## 6. Limitations

- TTL guard is a **deterrent**, not an absolute block — clients using TTL-fix tools can bypass it.
- IPv6 is disabled on this router, so no IPv6 path exists for HotSpot clients.
- Some legitimate devices behind their own NAT (or with unusual TTL) can be dropped on those specific connections; monitor `HS-TTL-BLOCKED` / drop counters if users report issues.
