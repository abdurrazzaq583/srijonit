# MikroTik 50001 — Tether Guard (HS-TTL) Audit & Option A Optimization

- **Target:** `vpn.torongo.app:50001` (API user `black`)
- **Device identity:** `Blac_Radius1_Branch-2a0201d0-4241-4bc6-ad79-997c49351e6b`
- **Board / ROS:** RB450G (mipsbe), RouterOS **7.24 (stable)**, uptime 8h14m
- **Router clock:** `2026-11-20 01:03` (real date 2026-12-19 → **~29 days behind**, NTP client disabled/stopped)
- **Audit type:** read-only audit, then **Option A (minimal)** applied after operator approval.
- **Audit date:** 2026-12-19

---

## 0. Applied — Option A (minimal optimization), operator-approved

**Backup first:** `/system/backup/save name=before-ttlguard` → `before-ttlguard.backup`, 54,194 bytes (router clock `2026-11-20 01:07:04`).

**Commands executed (4 jobs, 0 failures):**

| Action | Command |
|---|---|
| Add TTL 1 allow (before drop `*5`) | `/ip/firewall/mangle/add chain=prerouting action=accept in-interface=ether3 ttl=equal:1 comment="HS-TTL: ttl1 allow" place-before=*5` |
| Add TTL 255 allow (before drop `*5`) | `/ip/firewall/mangle/add chain=prerouting action=accept in-interface=ether3 ttl=equal:255 comment="HS-TTL: ttl255 allow" place-before=*5` |
| Normalize DHCP comment | `/ip/firewall/mangle/set .id=*1 comment="HS-TTL: dhcp allow"` |
| Enable drop log | `/ip/firewall/mangle/set .id=*5 log=yes log-prefix="HS-TTL: drop tethered"` |

**Post-change state (verified):**

| Order | .id | Action | Match | Comment | invalid |
|---|---|---|---|---|---|
| 1 | `*1` | accept | udp `67,68` | `HS-TTL: dhcp allow` | false |
| 2 | `*3` | accept | ttl `64` | `HS-TTL: ttl64 allow` | false |
| 3 | `*4` | accept | ttl `128` | `HS-TTL: ttl128 allow` | false |
| 4 | `*7` | accept | ttl `1` | `HS-TTL: ttl1 allow` | false |
| 5 | `*8` | accept | ttl `255` | `HS-TTL: ttl255 allow` | false |
| 6 | `*5` | **drop** + log | remaining on `ether3` | `HS-TTL: block tethered` (log-prefix `HS-TTL: drop tethered`) | false |

- All 6 rules carry the `HS-TTL:` prefix → single rollback: `/ip/firewall/mangle/remove [find where comment~"HS-TTL"]`.
- HotSpot active session (user `68151129`, `10.20.20.253`) remained connected (uptime continued, no re-login).
- PPPoE active session (`123`, `10.50.50.254`) unchanged; PPPoE servers/profiles/secrets untouched.
- `/ip/firewall/filter`, `/ip/firewall/address-list`, IPv6 settings: untouched (no changes).
- NTP/clock: **not changed** per operator decision (out of TTL scope).
- Note: rule `*8` reported `invalid=true` for a moment immediately after creation, then `invalid=false` on re-check (transient re-evaluation, now valid).

---

## 1. TL;DR

HS-TTL **already exists and is actively working** on this router (4 mangle rules on the HotSpot interface `ether3`; 87,551 packets / 53.8 MB allowed, 59 packets dropped since boot). It is a **simplified direct-drop** variant, not the full jump-chain + `HS-TTL-BLOCKED` address-list design used on 50005.

Gaps vs. the standard HS-TTL spec:

1. **TTL 1 and TTL 255 are not allowed** — only 64 and 128 are whitelisted. Legit client traffic with TTL 1/255 is silently dropped.
2. **DHCP allow rule comment is `DHCP allow  OK`**, not prefixed `HS-TTL:` → a rollback by `comment~"HS-TTL"` would leave it behind (harmless, but inconsistent).
3. **No drop logging** (`log=false`, prefix `TTH` unused) → no visibility into which clients are being blocked.
4. **No `HS-TTL-BLOCKED` address-list** (list is empty/absent) → no audit trail of tethering clients, and the standard rollback list is not in use.
5. **No backup file exists on the router** — a `before-ttlguard` backup must be created before any change.

PPPoE is completely untouched by the current rules (`in-interface=ether3` only), so the strict HotSpot-only constraint is already satisfied.

---

## 2. Topology (observed)

| Role | Interface | Address / detail |
|---|---|---|
| WAN | `ether1` | DHCP `192.168.0.114/24`, gw `192.168.0.1` |
| Torongo link | `Torongo-VPN` (sstp-out) | local `10.10.0.2/32` → peer `10.10.0.1` |
| WireGuard | `wg-torongo` | **disabled**, not running |
| PPPoE upstream server | `ether2` | `upstream-pppoe-srv`, `invalid=true` (ether2 link down) |
| PPPoE server | `ether4` | `service1`, profile `pppoe-ether4` |
| PPPoE active session | `<pppoe-123>` | user `123`, `10.50.50.254` via ether2, up 8h14m |
| **HotSpot** | **`ether3`** | server `server2`, profile `Hotspot1`, `10.20.20.1/24`, `use-radius=yes` |
| HotSpot active | — | 1 session: user `68151129`, `10.20.20.253`, `radius=true`, idle-timeout 30m / keepalive 5m |
| DHCP server | `ether3` | `dhcp-e3`, pool `e3-pool`, lease-time 3d, network `10.20.20.0/24` |
| IPv6 | — | `disable-ipv6=true` (IPv6 stack off; **left untouched**) |

Management: WinBox `8291` and API `8728` are open; a **live WinBox session from `10.10.0.1` (Torongo) is currently connected** — i.e. Torongo sync can overwrite settings at any time.

---

## 3. Current HS-TTL configuration

### 3.1 `/ip/firewall/mangle` (chain `prerouting`, `in-interface=ether3`)

| # | .id | Action | Match | Counter | Comment |
|---|---|---|---|---|---|
| 1 | `*1` | accept | udp, dst-port `67,68` | 20 pkt / 6.5 KB | `DHCP allow  OK` |
| 2 | `*3` | accept | ttl `equal:64` | **87,551 pkt / 53.85 MB** | `HS-TTL: ttl64 allow` |
| 3 | `*4` | accept | ttl `equal:128` | 0 pkt | `HS-TTL: ttl128 allow` |
| 4 | `*5` | **drop** | (everything else on ether3) | **59 pkt / 6.5 KB** | `HS-TTL: block tethered` |

- Order is correct: DHCP first → allowed TTLs → drop.
- `log=false`, `log-prefix=TTH` on the drop rule (prefix set but logging disabled).
- Other mangle rule: `*6` forward `change-mss 1360` (`mss-wg`) — unrelated, untouched.

### 3.2 `/ip/firewall/filter`
- **No** `HS-TTL` rules. HotSpot dynamic chains (`hs-unauth`, `hs-input`, …) present as usual.
- Existing static rules: Allow WinBox/API, Torongo CoA, Established/Related, Ping, plus two **disabled** DoT block rules.

### 3.3 `/ip/firewall/address-list`
- **Empty** — no `HS-TTL-BLOCKED` entries (no audit list in use).

### 3.4 IPv6
- `/ipv6/address`: only an invalid auto link-local on the disabled `wg-torongo`.
- `/ipv6/firewall/filter` and `/ipv6/firewall/mangle`: **empty**.
- `disable-ipv6=true` → no IPv6 tethering path exists today.

### 3.5 Files / backups
- `/file/print` contains only `my hotspot/*` (login/status/error pages). **No `.backup` file at all** — no `before-ttlguard`, nothing to fall back to.

---

## 4. Verification result

**Working:** the guard blocks tethered traffic. Since boot, 59 packets on `ether3` were dropped by `HS-TTL: block tethered` while 87,551 normal TTL-64 packets passed — consistent with occasional tethered devices being cut off, normal clients unaffected.

**Weak points:**

| Item | Status | Impact |
|---|---|---|
| TTL 64 / 128 allow | OK | Normal Windows/Android/iOS clients pass |
| TTL 1 allow | **missing** | Legit TTL=1 traffic dropped (diagnostics, some CPEs) |
| TTL 255 allow | **missing** | Some CPE/VoIP/camera/OSPF-style traffic dropped |
| DHCP 67/68 allow | OK but comment not prefixed | Rollback by `comment~"HS-TTL"` leaves it behind |
| Drop visibility | none (`log=false`) | Can't identify offending MAC/IP from logs |
| Audit address-list | none | No `HS-TTL-BLOCKED` history; standard rollback list unused |
| PPPoE isolation | OK | Rules match `ether3` only — PPPoE on ether2/ether4 unaffected |
| Backup | **none on router** | Must create `before-ttlguard` before applying |

**Not caused by HS-TTL:** router clock ~29 days behind (NTP off), and HotSpot `server2` + default user profile still at `30m/5m` (same Torongo-sync pattern seen on 50005). Both are separate observations, not part of this task.

---

## 5. Proposed optimization (awaiting confirmation — NOT applied)

### Option A — minimal patch (recommended, lowest risk)

Keep the current direct-drop design; close the gaps:

1. Backup first: `/system/backup/save name=before-ttlguard`
2. Add TTL 1 allow **before** the drop rule (`place-before=*5`):
   `/ip/firewall/mangle/add chain=prerouting action=accept in-interface=ether3 ttl=equal:1 comment="HS-TTL: ttl1 allow" place-before=*5`
3. Add TTL 255 allow **before** the drop rule:
   `/ip/firewall/mangle/add chain=prerouting action=accept in-interface=ether3 ttl=equal:255 comment="HS-TTL: ttl255 allow" place-before=*5`
4. Normalize DHCP comment:
   `/ip/firewall/mangle/set .id=*1 comment="HS-TTL: dhcp allow"`
5. Enable drop logging (low volume: 59 pkt / 8h):
   `/ip/firewall/mangle/set .id=*5 log=yes log-prefix="HS-TTL: drop tethered"`

Result: 6 mangle rules, all carrying `HS-TTL:` comments, spec-complete TTL set (1/64/128/255 + DHCP), visible drops, simple rollback (`comment~"HS-TTL"`).

### Option B — full canonical structure (matches 50005)

Convert to jump-chain + address-list + filter drop:

- `prerouting` `in-interface=ether3` → `jump HS-TTL-CHECK`
- `HS-TTL-CHECK`: accept udp 67,68 → return ttl 64 → return ttl 128 → return ttl 1 → return ttl 255 → `add-src-to-address-list list=HS-TTL-BLOCKED timeout=1m`
- `filter forward`: `drop src-address-list=HS-TTL-BLOCKED in-interface=ether3`

Pros: per-client audit list, standard rollback. Cons: more rules to replace live; small transition window. Only 1 active HotSpot session right now, so risk is low, but Option A is still safer.

### Option C — no change

Leave the working guard as-is; only document the gaps.

---

## 6. Backup & rollback (for whichever option is approved)

- **Backup:** `/system/backup/save name=before-ttlguard` (no backup currently exists on the router — this is mandatory before changes).
- **Rollback A:** `/ip/firewall/mangle/remove [find where comment~"HS-TTL"]` → restores pre-change state (drop + allows gone together).
- **Rollback B:** remove `HS-TTL-CHECK` jump/chain rules and the `filter forward drop src-address-list=HS-TTL-BLOCKED` rule, then `/ip/firewall/address-list/remove [find where list="HS-TTL-BLOCKED"]`.
- **Never touched:** PPPoE servers (`ether2`, `ether4`), PPP profiles, PPP secrets, PPPoE active sessions, `ether3` HotSpot server/bindings, RADIUS config, IPv6 settings, `fullisp/.env`.
- **No reboot**, no HotSpot session reset, no API/WinBox disruption.

---

## 7. Open questions for the operator

1. Approve **Option A** (minimal), **Option B** (canonical), or **C** (no change)?
2. Should the router clock be fixed (enable NTP client) in the same window? It affects log/accounting timestamps but is outside the TTL scope — needs explicit approval.
3. Note: a live WinBox session from Torongo (`10.10.0.1`) is connected; if Torongo re-syncs firewall/mangle, HS-TTL rules could be overwritten later. Consider adding HS-TTL to the Torongo sync template.

---

*Audit performed read-only via RouterOS API on port 50001. No credentials are stored in this file.*
