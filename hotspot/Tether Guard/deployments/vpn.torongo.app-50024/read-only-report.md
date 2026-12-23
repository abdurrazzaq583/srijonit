# Tether Guard (HS-TTL) — Read-only Report — `vpn.torongo.app:50024`

- **Date:** 2026-12-23
- **Target:** `vpn.torongo.app:50024` (RouterOS API, user `xabir`; password not stored in this file)
- **Scope:** HotSpot only. No configuration change was made in this step.
- **Workflow:** read-only report -> **awaiting confirmation** -> backup -> apply -> verify

## 1. Router / Platform

| Item | Live value |
|---|---|
| Identity | `Shapoorji_-02-16d78052-0206-42d9-9dd0-4ea6b933a99a` |
| Board | RB4011iGS+ (`arm`) |
| RouterOS | **7.12.1 (stable)** |
| Uptime | 9h2m10s |
| CPU load | 8% |
| Free memory | ~962 MB / 1 GB |
| Fast-path / Fasttrack IPv4 | both **inactive** (0 packets) |
| IPv6 | `disable-ipv6=false`; only link-local addresses (6 dynamic); no global IPv6; 0 IPv6 filter/mangle rules |
| PPPoE | 0 PPPoE servers, 0 PPPoE clients, 0 PPP secrets, 0 PPP active sessions; only built-in PPP profiles `default` / `default-encryption` |

-> **RouterOS 7 path.** This is not ROS 6.
-> IPv6 will NOT be disabled; there is no global IPv6, so IPv4 HotSpot rules are sufficient.
-> No PPPoE exists on this router; nothing PPP/PPPoE-related will be touched.

## 2. HotSpot inventory (all HotSpot is covered by one server/interface)

| Item | Live value |
|---|---|
| HotSpot server | `Hotspot_Server` (enabled, running, `invalid=false`) |
| HotSpot interface | `Hotspot_Bridge` |
| HotSpot profile | `Hotspot_Profile` (`hotspot-address=10.0.0.1`, `login-by=mac,http-pap`, `use-radius=true`, `radius-accounting=true`) |
| Other HotSpot profile | `default` (system profile; not in use by the server) |
| HotSpot user profile | `default` (contains an existing `on-login` voucher share-block + MAC-seen script — will not be modified) |
| DHCP server | `Hotspot_DHCP` on `Hotspot_Bridge`, pool `Hotspot_Pool` |
| HotSpot subnet | `10.0.0.0/20`, gateway `10.0.0.1` |
| Active sessions now | 6 |
| HotSpot hosts | 146 (6 authorized, 137 bypassed, 3 unauthorized) |
| IP bindings | 827 (all `bypassed=true`) |

### Bridge members of `Hotspot_Bridge`
`ether4`, `ether5`, `ether6`, `ether7`, `ether8` (all running)

### Other interfaces (untouched)
- WAN: `ether2_ISP-02`, `ether3_Starlink` (up); `ether1`, `ether9`, `ether10`, `sfp-sfpplus1` down
- VPN: `Torongo-VPN` (sstp-out), `vpn` (l2tp-out), `wg-to-hub` (wg) — all up
- Existing script `vpn-pin` (owner `xabir`, dynamic route pin) — untouched

## 3. Existing Tether / anti-share rules — FOUND, will be kept untouched

There is already a custom anti-tether setup on this router. It is **not** named `HS-TTL`; no `HS-TTL` rules and no `HS-TTL-BLOCKED` entries exist yet.

| # | Table / chain | Rule | Action | Counter | Comment |
|---|---|---|---|---|---|
| 1 | mangle / postrouting | out-interface `Hotspot_Bridge` | `change-ttl set:1` | 199,449,096 pkts | `anti-tether-block` |
| 2 | mangle / prerouting | in `Hotspot_Bridge`, `ttl=63` | add-src to `tethering` (1d) | 1,378 pkts | `anti-tether-detect` |
| 3 | mangle / prerouting | in `Hotspot_Bridge`, `ttl=127` | add-src to `tethering` (1d) | 0 pkts | `anti-tether-detect` |
| 4 | raw / prerouting | in `Hotspot_Bridge`, `ttl=63` | add-src to `share-suspect` (6h) | 1,378 pkts | `share-check` |
| 5 | raw / prerouting | in `Hotspot_Bridge`, `ttl=127` | add-src to `share-suspect` (6h) | 0 pkts | `share-check` |
| 6 | filter / forward | `src-address-list=tethering` | drop | 6,810 pkts | `tether-auto-block` |
| 7 | filter / forward | `dst-address-list=tethering` | drop | 38 pkts | `tether-auto-block` |

Current dynamic address-list entries:
- `tethering`: `10.0.3.109` (1 entry, ~18h left)
- `share-suspect`: `10.0.3.109` (1 entry, ~31m left)

Other existing static rules that will NOT be modified:
- mangle: routing marks `link` for TCP/UDP 3478/34784
- filter: `Allow Torongo RADIUS PoD` (udp 4799)
- NAT: existing masquerade rules, dst-nat `loco-A` tcp 202 -> `10.0.0.79`, and dynamic HotSpot NAT rules

## 4. HS-TTL deployment plan (after confirmation)

### Backup first
1. `/system backup save name=before-ttlguard`
2. `/export file=before-ttlguard` (text config backup)
3. Verify both files exist in `/file print`

### Rules to add (strictly `in-interface=Hotspot_Bridge` / HotSpot-forward)

Because some RouterOS 7 builds reject mangle `action=drop`, the planned ROS 7 design is the proven **jump-chain allow-list + per-connection mark/drop** method:

**Mangle — `prerouting` (jump placed at top of chain):**
1. `chain=prerouting in-interface=Hotspot_Bridge action=jump jump-target=HS-TTL-CHECK comment="HS-TTL: jump"`

**Mangle — new chain `HS-TTL-CHECK`:**
2. `protocol=udp dst-port=67,68 action=return comment="HS-TTL: allow DHCP"`
3. `ttl=equal:64 action=return comment="HS-TTL: allow TTL 64"`
4. `ttl=equal:128 action=return comment="HS-TTL: allow TTL 128"`
5. `ttl=equal:1 action=return comment="HS-TTL: allow TTL 1"`
6. `ttl=equal:255 action=return comment="HS-TTL: allow TTL 255"`
7. `action=add-src-to-address-list address-list="HS-TTL-BLOCKED" address-list-timeout=5m comment="HS-TTL: mark tethered"` (visibility only)
8. `action=mark-connection new-connection-mark=hs-tether passthrough=yes comment="HS-TTL: mark tethered conn"`

**Filter — `forward` (placed at top of chain):**
9. `connection-mark=hs-tether action=drop comment="HS-TTL: drop tethered connection"`

### Why this placement/design
- `HS-TTL-CHECK` uses `return` for allowed traffic -> existing mangle routing marks (STUN/3478) continue normally.
- Non-allowed TTL traffic gets connection mark `hs-tether` -> dropped per connection (both directions), not a 5-minute full-IP ban.
- All rules are tagged `HS-TTL` and limited to traffic arriving from `Hotspot_Bridge` (all 5 bridge ports, all HotSpot profiles/users).
- Existing `anti-tether-*`, `share-check`, `tether-auto-block`, address lists, NAT, DHCP, HotSpot profiles/users, and VPN/PPPoE configs remain untouched.

### Rollback (ready after apply)
```rsc
/ip/firewall/filter remove [find where comment~"HS-TTL"]
/ip/firewall/mangle remove  [find where comment~"HS-TTL"]
/ip/firewall/address-list remove [find where list="HS-TTL-BLOCKED"]
```

## 5. Notes / limitations
- TTL guard is a deterrent; clients using TTL-fix tools can bypass it.
- IPv6 is enabled but only link-local; no global IPv6 path for HotSpot clients. IPv6 will not be disabled.
- No reboot will be performed.
- Backup `before-ttlguard` does not currently exist on the router (verified `/file print`).
