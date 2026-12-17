# 50018 — Can an authorized HotSpot user share net from their own device? (read-only)

- Router: `vpn.torongo.app:50018`, RouterOS 7.23.7, RB450Gx4
- Checked: 2026-12-17 (~12:1x Dhaka), live API, read-only. No config changed.

## Direct answer

**Yes — currently tethering / hotspot sharing is NOT blocked on 50018.** There is no router-side guard that distinguishes a tethered client from the authenticated device.

## Confirmed evidence

### No tether guard remains
- `/ip/firewall/mangle/print detail`: only one rule, `*2` `change-mss new-mss=1360` (TCP SYN, MSS 1361-65535). No TTL rule, no `ttl=` matcher, no tether drop.
- `/ip/firewall/filter/print detail`: only standard dynamic HotSpot rules (`hs-unauth` reject/reset, `hs-input` accepts) plus disabled `Payment-Reminder` rules. No rule matching TTL, MAC-count, `connection-limit`, or tether address-lists.
- `/ip/firewall/address-list`: only `aws`, `BiilingServer`, `SuspendedUsersPool`. `HS-TTL-HOTSPOT` / any tether list is absent.
- HS-TTL/Tether Guard removal from 2026-12-16 is therefore confirmed live, not just in the report.

### Settings that permit sharing
- Both HotSpot servers: `addresses-per-mac=20` (up to 20 IPs per MAC allowed).
- HotSpot user profile `default`: `shared-users=unlimited`, `queue-type=default`, profile `rate-limit=` empty.
- MSS clamp does not affect tethering; it only adjusts TCP SYN MSS.

### Live host observation
- 212 host rows, 106 authorized, ~105 active sessions.
- Only one MAC has multiple addresses: `1E:23:66:17:E8:B1` → `172.16.15.59`, `172.16.22.234`, `100.116.166.43`. The `100.116.x` entry was found via UDP to `57.144.142.133:3478` (STUN/VPN-like), so it looks like a WireGuard/VPN tunnel address rather than proof of classic tethering. No other multi-IP MAC seen.

## How sharing behaves in practice

1. **NAT tethering (typical phone/mobile hotspot, router sees only the phone's MAC/IP):** downstream devices are hidden behind the already-authorized phone. They get internet immediately. No extra RADIUS authorization, no router-side block. → **Works.**
2. **Bridge/repeater tethering (downstream devices expose their own MACs):** router sees each device as a new client; each must be authorized via MAC + RADIUS. `addresses-per-mac=20` allows the IPs, but an unregistered device stays in `authorized=false` and is redirected to the login page. → **Works only if each MAC is in RADIUS.**

## If the requirement is to block sharing

That needs an explicit decision: re-deploying HS-TTL/Tether Guard (TTL mangle drop + `HS-TTL-HOTSPOT` list) is required, with a named `/system backup save` first. It was removed on 2026-12-16 at the user's request, so it must not be re-enabled without confirmation. PPPoE/WAN/SSTP must remain untouched.
