# 50018 — “Net na powar” block check (read-only)

- Router: `vpn.torongo.app:50018`, RouterOS 7.23.7, RB450Gx4
- Checked: 2026-12-17 ~12:05 Dhaka (router clock), uptime 1w4d17h
- Mode: read-only only. No config changed, no reboot, no backup needed.

## Confirmed evidence

### HotSpot
- Two servers enabled: `hotspot1` on `VLAN-1012-Hotspot` (pool `hs-pool-19`), `hs-ether4-hot-Router` on `ether4-hot-Router` (pool `hs-pool-4`).
- Both `profile=default`, `login-by=mac,http-pap`, `use-radius=yes`, `HTTPS=false`, proxy running.
- HotSpot profile `default`: `rate-limit=` empty. User profile `default`: `queue-type=default`, `shared-users=unlimited`.
- ~100 active HotSpot users, all `login-by=mac`, `radius=true`, all with real bytes in/out. No local disabled users.
- Dynamic per-user queues: `max-limit=90M/90M`, `dropped=0/0` on essentially all sessions (two sessions had 113–151 output drops out of millions of packets — negligible). Legacy `default-small` queue type still on a few older sessions only.
- HS-TTL/Tether Guard mangle rules and `HS-TTL-HOTSPOT` address-list: **absent** (removal confirmed).
- Only mangle rule: `*2` `change-mss new-mss=1360` (SYN, TCP MSS 1361-65535), 1.75M packets — active and matching.
- Filter: standard dynamic HotSpot `hs-unauth` / `hs-input` rules only. All `Payment-Reminder` drop/reject rules are `disabled=true`. `Allow Torongo RADIUS PoD` (UDP 4799) enabled.
- NAT: standard HotSpot redirects (DNS 64872, HTTP 64873/64874, HTTPS 64875); `pre-hotspot` accept for `hotspot=auth` (8.3 GB); generic masquerade covers all clients. `SuspendedUsersPool` contains only dummy `100.65.96.0/20` — no real client subnet.
- Pools: `hs-pool-4` 1021 total / 667 used / 354 available; `hs-pool-19` 65533 total / 771 used. No exhaustion.

### PPPoE / WAN
- **No PPPoE server** on 50018 — PPPoE cannot block HotSpot clients here.
- `PPPoE Client-1` (ether1) is the WAN uplink: `running`, MTU/actual-MTU 1480, link up since 2026-12-08 11:11:30, `rx-drop=0`, `tx-drop=1`, `tx-error=0`.
- Default route `0.0.0.0/0` via `PPPoE Client-1`, active. DNS `8.8.8.8,1.1.1.1`, allow-remote-requests=true, cache used 210.
- Router CPU load 48%, free memory ~945 MB, bad blocks 0.

### RADIUS (server list only; credentials not recorded here)
- 3 RADIUS hotspot servers enabled: primary + 2 backups, UDP 2812/2813, timeouts 3s/5s.

## Conclusion / assumptions

- **Confirmed:** No active router-side HotSpot block, no queue cap/drop, no TTL guard, no payment suspension rule, no NAT/DNS problem for authorized clients.
- **Confirmed:** PPPoE is WAN-only and healthy; it is not the cause of “no net” on this router.
- **Observed but expected:** Many hosts appear with `authorized=false` (DHCP/UPnP/ICMP/DNS discovery). That is the normal HotSpot gate — such devices are redirected to login and cannot use the internet until MAC auth succeeds via RADIUS. If a complaining customer’s MAC is in this list, the cause is RADIUS authorization (MAC not registered / rejected / RADIUS timeout), not a changed router rule.
- **Watch item (not active):** static queue `suspended_users` targets `100.65.64.0/18` with `max-limit=1000/1000` (~1 kbps). No current client is in that range. If RADIUS ever assigns a `100.65.x.x` address, that client would appear as “no net”. 
- **Not proven:** exact root cause for a specific subscriber without their MAC/IP/username, SSID/AP, package speed and test time.

## Next step
Ask the affected subscriber’s MAC / IP / username, AP/SSID and package speed, then re-check that MAC in `/ip/hotspot/host` (`authorized` flag) and RADIUS logs. No change applied from this check.
