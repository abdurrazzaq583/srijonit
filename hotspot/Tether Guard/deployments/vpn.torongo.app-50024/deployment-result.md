# Tether Guard (HS-TTL) — Deployment Result — `vpn.torongo.app:50024`

- **Date:** 2026-12-23 (backup/apply ~16:17–16:18 router clock, Asia/Riyadh)
- **Target:** `vpn.torongo.app:50024` (RouterOS API, user `xabir`; password not stored in this file)
- **Identity:** `Shapoorji_-02-16d78052-0206-42d9-9dd0-4ea6b933a99a`
- **Board / OS:** RB4011iGS+, RouterOS **7.12.1 (stable)**
- **Scope:** HotSpot only — `Hotspot_Bridge` / `Hotspot_Server` / all HotSpot profiles & users
- **Result:** **SUCCESS** — HS-TTL guard active, existing rules untouched, no reboot, no PPPoE change

## 1. Workflow followed

| Step | Result |
|---|---|
| Read-only report | Completed (`read-only-report.md`), confirmation received |
| Backup | `before-ttlguard.backup` (405,529 bytes, 2026-12-23 16:17:54) + `before-ttlguard.rsc` (95,747 bytes, 16:17:58) verified on router |
| Apply | 8 mangle rules + 1 filter rule added; all comments tagged `HS-TTL` |
| Verify | Rules enabled, order correct, counters moving, sessions stable, scope confirmed |

No `before-ttlguard` backup existed before this deployment; both files were created before any firewall change.

## 2. Applied HS-TTL rules

### Mangle (order)
| ID | Chain | Match / Action | Comment | Packets at verify |
|---|---|---|---|---:|
| `*11` | prerouting | `in-interface=Hotspot_Bridge` → `jump HS-TTL-CHECK` (placed at top, before `*6 anti-tether-detect`) | `HS-TTL: jump` | 989,914 |
| `*A` | HS-TTL-CHECK | udp 67,68 → `return` | `HS-TTL: allow DHCP` | 44 |
| `*B` | HS-TTL-CHECK | `ttl=equal:64` → `return` | `HS-TTL: allow TTL 64` | 987,694 |
| `*C` | HS-TTL-CHECK | `ttl=equal:128` → `return` | `HS-TTL: allow TTL 128` | 0 |
| `*D` | HS-TTL-CHECK | `ttl=equal:1` → `return` | `HS-TTL: allow TTL 1` | 423 |
| `*E` | HS-TTL-CHECK | `ttl=equal:255` → `return` | `HS-TTL: allow TTL 255` | 879 |
| `*F` | HS-TTL-CHECK | add-src to `HS-TTL-BLOCKED` (5m timeout) | `HS-TTL: mark tethered` | 874 |
| `*10` | HS-TTL-CHECK | `mark-connection=hs-tether`, passthrough=yes | `HS-TTL: mark tethered conn` | 874 |

### Filter (placed at top of `forward`, before `*18 tether-auto-block`)
| ID | Chain | Match / Action | Comment | Packets at verify |
|---|---|---|---|---:|
| `*48` | forward | `connection-mark=hs-tether` → `drop` | `HS-TTL: drop tethered connection` | 870 pkts / 52,200 bytes |

All HS-TTL rules: `disabled=false`, `invalid=false`.
`HS-TTL-CHECK` order is DHCP → TTL 64 → TTL 128 → TTL 1 → TTL 255 → mark tethered → mark connection.

## 3. Live verification (after apply, ~16:19–16:25 router time)

- **Rule counters growing:**
  - jump: 3,607 → 164,292 → 631,605 → 849,091 → **989,914** packets
  - TTL 64 allow: 3,605 → 163,989 → 630,394 → 847,271 → **987,694**
  - DHCP allow: 1 → 10 → 25 → 34 → **44**
  - TTL 1 allow: 66 → 213 → 317 → **423**
  - TTL 255 allow: 108 → 447 → 705 → **879**
  - mark tethered / mark connection: 119 → 174 → 526 → 764 → **874**
  - filter drop (per-connection): 119 → 174 → 467 → 673 → **870**
- **HotSpot sessions:** 6 → 6 (all still present in 20-second stability check); 3–4 of 6 traffic counters growing in the short window; later active count 7. No mass logout / RADIUS break.
- **HotSpot server:** `Hotspot_Server` enabled, `proxy-status=running`, `invalid=false`, interface `Hotspot_Bridge` up.
- **DHCP:** `Hotspot_DHCP` enabled, leases bound 930 (940 lease rows total), pool/network unchanged (`10.0.0.0/20`, gw `10.0.0.1`).
- **Connectivity:** router ping `8.8.8.8` = 3/3 replies (13–39 ms); `Torongo-VPN` up/running.
- **Health:** CPU ~5%, free memory ~958 MB / 1 GB; uptime continuous (`9h02m → 9h15m+`), **no reboot**.
- **HS-TTL-BLOCKED dynamic entries observed** (observability only, no IP-wide drop rule): `10.0.0.208` (OPPO-K10, bypassed host), earlier `10.0.0.111` and `10.0.0.8`. Only non-allowed-TTL connections are dropped, not the whole IP.

## 4. Existing configuration kept untouched

Verified via pre/post static-rule comparison (`unchanged=true`):

- mangle `anti-tether-block` (postrouting `change-ttl set:1` out `Hotspot_Bridge`) — counter still growing (+199,861 in first 20s; ~203M packets at check)
- mangle `anti-tether-detect` TTL 63/127 → `tethering` list (1d) — both rules still present
- raw `share-check` TTL 63/127 → `share-suspect` list (6h) — still present
- filter `tether-auto-block` (`src/dst-address-list=tethering` drop) — still present
- existing `tethering` / `share-suspect` dynamic entries, routing marks, NAT (`loco-A`, masquerade), RADIUS PoD rule, DHCP, HotSpot profiles/users, script `vpn-pin` — untouched
- `PPP/PPPoE`: 0 profiles added (only built-in `default`, `default-encryption`), 0 secrets, 0 active, 0 PPPoE servers/clients — unchanged
- IPv6: enabled (`disable-ipv6=false`) and **not disabled**; 6 dynamic link-local addresses, no global IPv6; 0 IPv6 filter/mangle rules — unchanged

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
- IPv6 is enabled but only link-local; no global IPv6 path exists for HotSpot clients, so no separate IPv6 rule was needed.
- Some legitimate devices behind their own NAT (or with unusual TTL) can be dropped on those specific connections; monitor `HS-TTL-BLOCKED` / drop counters if users report issues.
