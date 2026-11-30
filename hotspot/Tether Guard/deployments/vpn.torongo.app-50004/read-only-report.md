# Tether Guard (HS-TTL) — read-only report

- **Target:** `vpn.torongo.app:50004` (RouterOS API, user `mamun`)
- **Report time:** 2026-11-30 18:12 (router clock, Asia/Dhaka)
- **Status:** READ-ONLY report captured before the change.
- **Update:** Tether Guard was applied on 2026-11-30 at 18:38:50 router time. See `deployment-result.md` for the applied rules and verification.

## 1. Platform

| Item | Value |
|---|---|
| Identity | `Aura_Net-3844a321-cc2f-4395-9108-429c1954fa5f` |
| RouterOS | **7.24.4 (stable)** → **ROS 7 mangle path** |
| Board | CCR2116-12G-4S+ (arm64, 16 CPU) |
| Uptime | 1h 17m |
| Free HDD | ~108 MB (backup is ~0.5 MB) |
| IPv6 package/settings | enabled (`disable-ipv6=false`), forwarding on |

## 2. HotSpot inventory (the only scope)

| Item | Value |
|---|---|
| HotSpot server | `hotspot1` — enabled, proxy running |
| Interface | **`HOTSPOT`** (bridge, id `*15`, running) |
| Bridge ports | `sfp-sfpplus2` (active/forwarding), `sfp-sfpplus4` (inactive) |
| HotSpot IP | `10.5.50.1/22` (network `10.5.48.0/22`) |
| Address pool | `hs-pool-21` |
| Profile | `hsprof1` — `use-radius=true`, accounting on, interim 5m |
| `addresses-per-mac` | 2 |
| DHCP server | `dhcp1` on `HOTSPOT`, pool `hs-pool-21` |
| Active sessions | **18** |
| HotSpot hosts | 88 |
| Local users | 2 (`default-trial`, `admin`) |

Only one HotSpot server/interface exists. The string `HOTSPOT` is an exact interface name, not a placeholder.

## 3. Existing firewall state

| Table | State | Conflict risk |
|---|---|---|
| `ip/firewall/mangle` | **empty (0 rules)** | none |
| `ip/firewall/filter` | only dynamic HotSpot chains (`hs-input`, `hs-unauth`, …) + disabled `unused-hs-chain` placeholder | none |
| `ip/firewall/raw` | empty | none |
| `ip/firewall/nat` | dynamic hotspot chains + static `srcnat` to `103.186.218.141` and masquerade for `10.5.48.0/22` | will not be touched |
| Address lists | **0 entries** total; `HS-TTL-BLOCKED` does not exist yet | none |
| Existing `HS-TTL` rules | none | clean install |
| Scheduler | none | none |

No TTL/tethering guard exists on this router. `chain=prerouting` has no accept rule that could shadow a new drop rule.

## 4. PPPoE — confirmed out of scope

| Item | Count |
|---|---|
| PPPoE servers | **0** |
| PPP secrets | **0** |
| PPP active sessions | **0** |
| PPP profiles | only `default`, `default-encryption` |

There is no PPPoE service to affect. The deployment will still touch only `ip/firewall/mangle`, `chain=prerouting`, `in-interface=HOTSPOT`, with `HS-TTL` comments.

## 5. IPv6 status

- IPv6 is enabled, but **only link-local addresses** (`fe80::/64`) exist on interfaces.
- No global IPv6 address, no IPv6 default route, no IPv6 firewall/mangle rules.
- HotSpot clients therefore have no routed IPv6 path today, so IPv4 TTL guard covers the live service.
- If global IPv6 is enabled later, IPv6 Hop Limit rules must be added in a separate approved change (TTL rules do not filter IPv6).

## 6. Management-path safety

- The API session arrives over the `Torongo-VPN` SSTP tunnel (`10.10.0.5`), not through the `HOTSPOT` bridge.
- Winbox/API management also appears via the VPN (`10.10.0.1`).
- The planned rules match **ingress on `HOTSPOT` only**, so they cannot cut the management tunnel, API, SSH, Winbox, RADIUS, or VLAN/MAC connectivity.
- No reboot, no interface disable, no IP change, no service change.

## 7. Proposed change (ROS 7 — mangle)

Exactly 6 rules, appended to the empty `prerouting` chain, in this order:

```rsc
/ip firewall mangle
add chain=prerouting in-interface=HOTSPOT protocol=udp dst-port=67,68 action=accept comment="HS-TTL: DHCP allow"
add chain=prerouting in-interface=HOTSPOT ttl=64 action=accept comment="HS-TTL: ttl64 allow"
add chain=prerouting in-interface=HOTSPOT ttl=128 action=accept comment="HS-TTL: ttl128 allow"
add chain=prerouting in-interface=HOTSPOT ttl=1 action=accept comment="HS-TTL: ttl1 allow"
add chain=prerouting in-interface=HOTSPOT ttl=255 action=accept comment="HS-TTL: ttl255 allow"
add chain=prerouting in-interface=HOTSPOT action=drop comment="HS-TTL: DROP tethered"
```

Effect: on packets entering the `HOTSPOT` bridge, DHCP and TTL 64/128/1/255 continue; every other IPv4 TTL is dropped. A tethered phone/CPE normally arrives with TTL 63 (64 minus one hop), so it is blocked.

## 8. Backup and rollback plan

1. Before any rule: `/system backup save name=before-ttlguard` and verify the `.backup` file exists.
2. Rollback (non-disruptive, no reboot):
   ```rsc
   /ip firewall mangle remove [find where comment~"HS-TTL"]
   /ip firewall address-list remove [find where list="HS-TTL-BLOCKED"]
   ```
3. Last resort: restore `before-ttlguard.backup` — **requires reboot**, only with explicit approval.

## 9. Honest limitations / risks

- TTL allow-listing is a **deterrent**, not an absolute block. A user who rewrites TTL (root/tethering apps) can bypass it.
- A legitimate client behind a second NAT/CPE (TTL 63) will also be blocked — that is the intended tethering signature, but it can affect a misconfigured customer router.
- 18 sessions are live. Legitimate client traffic is TTL 64/128 and is not affected. The `DROP tethered` counter will be watched after apply; a large immediate jump would trigger rollback.
- IPv6 tethering is not covered by these IPv4 rules; see §5.
- No `npm`/dev-server work, no `.env` changes, no IPv6 disable, no reboot.

## 10. Verification after apply

```rsc
/ip firewall mangle print where comment~"HS-TTL"
/ip firewall mangle print stats where comment~"HS-TTL"
/ip hotspot active print count-only
/ip firewall address-list print where list="HS-TTL-BLOCKED"
```

Success criteria: 6 rules present in order, `ttl64 allow` counters increasing, `DROP tethered` either 0 or only tethering clients, active HotSpot session count still ~18, no PPPoE object added or changed.
