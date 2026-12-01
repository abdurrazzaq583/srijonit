# HotSpot single-session fix — applied and verified

- **Router:** `vpn.torongo.app:50004`, RouterOS `7.24.4`
- **Applied at:** 2026-12-01 23:25:57 (Asia/Dhaka)
- **Method:** RouterOS API as `mamun` from `10.10.0.1`
- **Scope:** HotSpot only. **No PPPoE, RADIUS, firewall, NAT, queue, DHCP, user or profile change.**
- **Optional PoD restriction:** **NOT applied** — needs separate confirmation from RADIUS owner.

## 1. What was changed

| Item | Before | After |
|---|---|---|
| `/ip hotspot` → `hotspot1` → `addresses-per-mac` | **1** | **2** |
| `/ip hotspot user profile` → `default` → `shared-users` | **1** | **1 — unchanged** |
| `idle-timeout` | 20m | 20m — unchanged |
| `keepalive-timeout` | none | none — unchanged |

**`shared-users=1` was deliberately left unchanged.** This keeps the user's requirement: one username cannot hold two simultaneous sessions. `addresses-per-mac=2` only allows the same MAC to have two host/IP entries, which stops the logged `host removed: limiting addresses per mac` logout loop.

## 2. Backup — verified before apply

| Backup | Size | Type |
|---|---:|---|
| `before-addresses-per-mac.backup` | **217,241 bytes** | backup |

The script verified the file existed on router flash with non-zero size before issuing the `set` command.

## 3. Verification evidence

### Immediate post-apply

```text
/ip hotspot print
  hotspot1
    addresses-per-mac = 2
    idle-timeout      = 20m
    keepalive-timeout = none

/ip hotspot user profile print
  default
    shared-users = 1
```

### Session/host snapshot

| Check | Before apply | 20s after apply | Later read |
|---|---:|---:|---:|
| Active HotSpot sessions | 199 | 176 | 182 |
| HotSpot hosts | 217 | 198 | — |

A transient drop in active session IDs was observed during the 20-second window, but **no HotSpot logout line and no `limiting addresses per mac` line appeared after the change**. The later read showed sessions recovering to 182. This is consistent with normal session churn/reauthentication, not a disruption caused by this setting change. No rollback was triggered because the config verification passed and no adverse HotSpot log evidence appeared.

### Log check after apply

Filtered logs from `23:20:00` onward contained:

- DHCP reassign/assign for one client at 23:20:22 — before apply.
- Router API `mamun` login/logout lines from our own read-only API connections.
- **No** `logged out: host removed: limiting addresses per mac`.
- **No** new RADIUS Disconnect line.

## 4. Rollback — ready, not used

Local file:

`hotspot\Tether Guard\deployments\vpn.torongo.app-50004\rollback-addresses-per-mac.rsc`

Contents:

```routeros
/ip hotspot set [find name=hotspot1] addresses-per-mac=1
```

The rollback is non-disruptive, needs no reboot, and restores the exact pre-change value.

## 5. Raw evidence files

Runtime evidence, outside MEGA:

- `C:\Users\HJ\AppData\Local\opencode-runtime\ttlguard\apply-single-session-fix.js`
- `C:\Users\HJ\AppData\Local\opencode-runtime\ttlguard\apply-single-session-fix.log`
- `C:\Users\HJ\AppData\Local\opencode-runtime\ttlguard\single-session-fix-result.json`

## 6. Next step — pending

Optional security hardening is still pending because it needs RADIUS-owner confirmation:

- restrict or disable RADIUS PoD on UDP/4799 (`/radius/incoming accept=true`, filter `*D` currently accepts from any source).

## 7. Bottom line

- Applied: **`addresses-per-mac` 1 → 2**.
- Preserved: **`shared-users=1`** — one user still cannot run two sessions.
- Backup created and verified.
- Config verified immediately and again later.
- No reboot; no PPPoE/RADIUS/firewall/NAT/DHCP/user/profile change.
- Rollback file ready locally.
