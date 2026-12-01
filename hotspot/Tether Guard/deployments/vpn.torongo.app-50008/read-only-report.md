# Tether Guard (HS-TTL) — read-only report

- **Target:** `vpn.torongo.app:50008` (RouterOS **API**, user `Torongo`)
- **Router:** `Sarker-ca9661ed-dfaf-4cf0-9c93-ab07e84ea9f3` · CCR1036-8G-2S+ · tile
- **RouterOS:** **7.24.6 (long-term)** → **ROS 7 variant** (mangle `prerouting` accept/drop)
- **HotSpot interface:** `VLAN-H-901` (confirmed against `/ip hotspot print`)
- **Captured:** 2026-12-01, before any change (0 mangle rules on the router)

## 1. Environment

| Item | Value |
|---|---|
| Uptime at capture | 1d 4h 18m |
| CPU / memory | 36 cores, ~3.57 GB free of 4 GB |
| Management path | API over SSTP `Torongo-VPN` (`10.10.0.9`) — never matched by `in-interface=VLAN-H-901` |

## 2. Interface / HotSpot verification

| Check | Result |
|---|---|
| `VLAN-H-901` | type=vlan, parent `ether2`, vlan-id 901, **running=true** |
| HotSpot server | `hotspot1`, interface = **VLAN-H-901**, profile `hsprof2`, `proxy-status=running`, `invalid=false` |
| HotSpot auth | RADIUS (Torongo cloud `188.42.81.135`, auth 2812 / acct 2813), `login-by=mac,cookie,http-chap,http-pap,mac-cookie`, `addresses-per-mac=2` |
| HotSpot active sessions | **0** |
| `VLAN-H-901` counters | `rx-packet=0`, `tx-packet=244` → no client traffic on this VLAN yet |

## 3. Existing firewall / mangle state

| Table | State |
|---|---|
| `/ip firewall mangle` | **0 rules** — no TTL rules, no queues, no ordering conflict |
| `/ip firewall raw` | 0 rules |
| `/ip firewall address-list` | 0 entries (no `HS-TTL-BLOCKED`) |
| `/ip firewall filter` | 1 static: `chain=input accept udp/4799` (Torongo RADIUS PoD) + HotSpot dynamic chains (`hs-input`, `hs-unauth`, `hs-unauth-to`) |
| `/ip firewall nat` | 2 static masquerade (`192.168.48.0/20`, catch-all) + HotSpot dynamic redirects |
| `/queue simple` | 0 rules |

Because `chain=prerouting` in mangle was completely empty, the 6 new rules become the top of the chain — no reordering needed.

## 4. PPPoE inventory (read-only, nothing to be touched)

| Object | State |
|---|---|
| `/interface pppoe-client` | `pppoe-out1` on `ether1`, user `FF0155`, running — **WAN uplink only** |
| `/interface pppoe-server` | none |
| `/ppp secret` | none |
| `/ppp active` | **0 sessions** |
| `/ppp profile` | `default`, `default-encryption` (inspected only) |

The new rules match `in-interface=VLAN-H-901` only, so `pppoe-out1`, `ether1`, PPP profiles/secrets/sessions and PPPoE firewall/NAT/queue objects cannot be matched. **Zero operation on PPPoE.**

## 5. IPv6 status

| Check | Result |
|---|---|
| `disable-ipv6` | `false` (IPv6 stays enabled — not touched) |
| Global IPv6 | **none** — only link-local `fe80::…` on `ether1`, `ether2`, `ether8`, `pppoe-out1`, `Torongo-VPN`, `VLAN-H-901` |
| IPv6 filter / mangle | 0 rules |
| IPv6 forwarding | `true` |

No global IPv6 path exists for HotSpot clients, so no IPv6 rule is required now. If global IPv6/PD is enabled later, separate IPv6 Hop-Limit rules will be needed.

## 6. Planned rules (ROS 7)

Order: DHCP → ttl64 → ttl128 → ttl1 → ttl255 → DROP, all scoped to `in-interface=VLAN-H-901`.

```rsc
/ip firewall mangle
add chain=prerouting in-interface=VLAN-H-901 protocol=udp dst-port=67,68 action=accept comment="HS-TTL: DHCP allow"
add chain=prerouting in-interface=VLAN-H-901 ttl=equal:64 action=accept comment="HS-TTL: ttl64 allow"
add chain=prerouting in-interface=VLAN-H-901 ttl=equal:128 action=accept comment="HS-TTL: ttl128 allow"
add chain=prerouting in-interface=VLAN-H-901 ttl=equal:1 action=accept comment="HS-TTL: ttl1 allow"
add chain=prerouting in-interface=VLAN-H-901 ttl=equal:255 action=accept comment="HS-TTL: ttl255 allow"
add chain=prerouting in-interface=VLAN-H-901 action=drop comment="HS-TTL: DROP tethered"
```

## 7. Notes

- `ttl=equal:64` is the RouterOS 7 syntax (plain `ttl=64` is rejected by the API on this version).
- On ROS 7 the `HS-TTL-BLOCKED` address list is **not** used (that is the ROS 6 jump/return design); the rollback still clears it defensively.
- Deterrent only: a client that rewrites TTL can bypass it. A legitimate customer device behind its own NAT (TTL 63) is indistinguishable from tethering and will be blocked.
