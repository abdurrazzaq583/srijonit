# MikroTik 50018 — HS-TTL Tether Guard + No-Slow HotSpot User (2026-12-17)

- **Target:** `vpn.torongo.app:50018` (RB450Gx4, RouterOS `7.23.7` long-term, Asia/Dhaka)
- **Operator:** `alaminhossan` via RouterOS API (admin session from 10.10.0.1)
- **Window:** 2026-12-17 14:48–14:57 Dhaka (uptime ~48m after user reboot)
- **Scope:** HotSpot-only tethering guard + local HotSpot username/password user. No PPPoE/VLAN/bridge/WireGuard changes. Existing speed fix retained (`change-mss new-mss=1360` in mangle `*2`, user profile `default` `queue-type=default`, `shared-users=unlimited`, `hs-pool-4` /22).

## 1. Backup created before change

- `/system/backup/save name=before-ttlguard-50018-2026-12-17`
- Verified via `/file/print`: `before-ttlguard-50018-2026-12-17.backup`, 628,105 bytes, last-modified `2026-12-17 14:53:05`.
- Router-generated backup also present: `Mikroitk-8c681125-38e2-4034-8bd2-20261217-1452.backup`.

## 2. Pre-change confirmed state (read-only)

- HotSpot servers: `hotspot1` on `VLAN-1012-Hotspot` (`hs-pool-19`), `hs-ether4-hot-Router` on `ether4-hot-Router` (`hs-pool-4`, `192.168.80.1/22`), both `profile=default`.
- Server profile `default`: `login-by=mac,http-pap`, `use-radius=true`, `radius-accounting=true`, `dns-name=alaminwifi.login`, `html-directory=alamin wifi wifi`.
- User profile `default`: `queue-type=default`, `shared-users=unlimited`, no `rate-limit`.
- No HS-TTL interface list, mangle rules, or filter drop existed before this window.
- `/ip/settings`: `ipv4-fast-path-active=false`, `ipv4-fasttrack-active=false` (required for connection-mark based filtering).
- Active HotSpot sessions present (~90+), including `login-by=http-pap` username sessions; resource healthy (CPU ~20%, free memory ~960 MB).

## 3. Applied changes (additive only; 12/12 API commands OK)

### Interface list (HotSpot-only scope)

- List `HS-TTL-HOTSPOT` added.
- Members: `VLAN-1012-Hotspot` (`hotspot1`) and `ether4-hot-Router` (`hs-ether4-hot-Router`) only.
- `bridge-lan`, `wifinet-10036`, `TNRVoice` and all PPPoE interfaces are **not** included.

### Mangle (prerouting, `in-interface-list=HS-TTL-HOTSPOT`)

| Rule | Match | Action | Comment |
|---|---|---|---|
| `*3` | UDP dst-port 67,68 | accept | `HS-TTL: allow DHCP` |
| `*4` | TTL 64 | accept | `HS-TTL: allow TTL 64` |
| `*5` | TTL 128 | accept | `HS-TTL: allow TTL 128` |
| `*6` | TTL 1 | accept | `HS-TTL: allow TTL 1` |
| `*7` | TTL 255 | accept | `HS-TTL: allow TTL 255` |
| `*8` | other TTLs | mark-connection `new-connection-mark=hs-tether passthrough=no` | `HS-TTL: mark tethered conn` |

### Filter

| Rule | Chain | Match | Action | Comment |
|---|---|---|---|---|
| `*3B` | forward | `connection-mark=hs-tether` | drop | `HS-TTL: tethering block` |

RouterOS 7 has no mangle `action=drop`, so the blocking is done by mark-connection in mangle + filter drop (same working design as 50016).

### HotSpot local user

- User profile `hs-ttl-noslow` added: `shared-users=1`, `queue-type=default`, `idle-timeout=30m`, `keepalive-timeout=5m`, `add-mac-cookie=no`, `transparent-proxy=no`, no rate limit.
- Local HotSpot user `tethertest` added (`server=all`, `profile=hs-ttl-noslow`, enabled). Password was provided in chat only and is intentionally not stored in this report or repo.

## 4. Live verification (post-apply counters, ~14:57 Dhaka)

- Mangle `*3` allow DHCP: `29` packets / `9,718` bytes
- Mangle `*4` allow TTL 64: `721,382` packets / `99,762,900` bytes
- Mangle `*5` allow TTL 128: `0` packets
- Mangle `*6` allow TTL 1: `127` packets / `7,548` bytes
- Mangle `*7` allow TTL 255: `355` packets / `59,594` bytes
- Mangle `*8` mark `hs-tether`: `11,823` packets / `3,421,069` bytes
- Filter `*3B` drop `hs-tether`: `21,930` packets / `12,042,328` bytes

Interpretation: normal client traffic (TTL 64 from Android/phone; TTL 1/255 for local protocols) passes, while traffic arriving with decremented/non-standard TTL (shared/tethered devices behind the authenticated phone/laptop) is marked and actively dropped (12 MB dropped so far). 115 HotSpot sessions were active at verification time; no admin-session or legit-session failure observed.

## 5. Assumptions / what still needs physical verification

- Not testable from the admin/API session: an actual phone/laptop hotspot login with the new local user, then connecting a second device via tethering. User must verify.
- With `use-radius=true` the local user database should still authenticate local users before/alongside RADIUS; confirm in live portal test. If the portal rejects `tethertest`, check `/log/print` for `tethertest ... trying to log in by http-pap` / `logged in` vs RADIUS errors and adjust (portal form or RADIUS handling).
- The custom portal (`html-directory=alamin wifi wifi`) must expose a username/password login form for `http-pap`; if it only does MAC login, portal/`login-by` needs adjustment.
- `shared-users=1` on the new profile means the same username cannot be logged in from two devices at the same time (second device should be rejected or conflict).

## 6. Rollback (if user asks)

- Remove rules `*3`–`*8` (`/ip/firewall/mangle/remove`), filter `*3B`, HotSpot user `tethertest`, user profile `hs-ttl-noslow`, interface list `HS-TTL-HOTSPOT`; or restore `before-ttlguard-50018-2026-12-17.backup`.

## 7. User test steps

1. Disconnect phone from current Wi-Fi and connect to the 50018 HotSpot.
2. At the portal, log in with local username/password (shared in chat) — confirm login succeeds and browsing is not slow.
3. Turn on phone tethering (or laptop sharing) and connect a second device; confirm the second device has no internet (TTL guard drops it).
4. Report back the result / any portal error so we can read HotSpot logs and fine-tune.
