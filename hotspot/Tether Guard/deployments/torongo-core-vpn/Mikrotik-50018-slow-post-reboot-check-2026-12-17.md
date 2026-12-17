# 50018 — post-reboot slow-net check (read-only)

- Router: `vpn.torongo.app:50018` (MikroTik RB450Gx4, RouterOS 7.23.7)
- Checked: 2026-12-17 14:12:59 Dhaka (router clock)
- State: router rebooted by user before this check; uptime `4m57s` at check time. No config changes made during this check.

## User-reported status
- User reported: after reboot they can now see files in Winbox. (File-listing hang observed before reboot; not re-tested by `/file/print` API after reboot except normal commands.)
- User reported: HotSpot users are still getting slow net.

## Confirmed live evidence (router-side)

### Health / WAN
- CPU load `14%` (4 core, 597 MHz at sample), free memory `968 MB / 1024 MB`, free HDD `438 MB / 512 MB`, bad blocks `0`.
- `PPPoE Client-1` (WAN, `ether1`, user `Bidduteoffice`): `running=true`, MTU/actual-MTU `1480`, link up `2026-12-17 14:08:42`, link-downs `0`, `rx-drop=0 tx-drop=0 tx-queue-drop=0 rx-error=0 tx-error=0`.
- `ether1`: running, no drops/errors.
- DNS: `8.8.8.8,1.1.1.1`, `allow-remote-requests=yes`, cache used `127 KiB`.

### HotSpot / shaping / block rules
- HotSpot servers active: `hotspot1` on `VLAN-1012-Hotspot` (`hs-pool-19`), `hs-ether4-hot-Router` on `ether4-hot-Router` (`hs-pool-4`). Both `profile=default`, `login-by=mac,http-pap`, `use-radius=yes`.
- HotSpot profile `default`: `rate-limit` empty, `dns-name=alaminwifi.login`, `html-directory=alamin wifi wifi` (note: before reboot this was `alamin-wifi-offline-portal-2026-12-14 (1)`; profile field now shows a different directory name — verify portal files in Winbox).
- User profile `default`: `queue-type=default`, `shared-users=unlimited`, no rate-limit/address-list.
- Dynamic HotSpot queues (sampled): `max-limit=90M/90M`, `queue=default/default`, `dropped=0/0` on sampled active users.
- Static queue `suspended_users` (`100.65.64.0/18`, `1000/1000`) exists but target range is not used by HotSpot pools; not a cause for normal `172.16.x.x` / `192.168.80-83.x` users.
- Firewall mangle: only `*2` TCP MSS clamp `action=change-mss new-mss=1360 passthrough=yes tcp-flags=syn tcp-mss=1361-65535` enabled (`8356` packets / `500313` bytes after reboot). No HS-TTL / tether-drop rules.
- Firewall filter: dynamic HotSpot `hs-unauth`/`hs-input` rules present (normal). `Payment-Reminder` rules are disabled. No active user-blocking rule found.
- Pools: `hs-pool-19` total `65533` / used `789` / available `64744`. `hs-pool-4` total `1021` / used `692` / available `329` (usable but getting tighter).

### Live load snapshot
- Active HotSpot hosts/users were present immediately after reboot (sample showed 100+ active sessions forming within ~5 minutes).
- Connection table contained normal NATed UDP/TCP flows (Facebook/Google/WhatsApp/STUN/CDN etc.); no obvious single-user flood pattern identified from sampled rows.

## Conclusion
- **No router-side block/cap found** for normal authorized HotSpot users: no HS-TTL guard, no active Payment-Reminder block, no per-user queue drop/low limit, MSS clamp present, PPPoE WAN clean.
- **Slow-net cause is not proven from router counters alone.** Router CPU/memory/errors are healthy.

## Likely/possible causes to check next (not proven)
1. **Upstream/ISP PPPoE bandwidth or contention** on `Bidduteoffice` / upstream link (router cannot see ISP-side congestion beyond local interface errors).
2. **WiFi/AP side** (airtime/interference/signal) — especially for users on `ether4-hot-Router`/AP segment.
3. **Package/profile expectation mismatch** (users may expect higher than `90M/90M` RADIUS profile/queue).
4. **Pool-4 utilization** (`hs-pool-4` 329 available of 1021) is not exhausted but worth watching.
5. **Post-reboot settling** was only ~5 minutes at check; retest after 15-30 min with affected user evidence.

## Safe next data to collect (read-only)
- Affected user MAC/IP/username, AP/SSID, package speed, test time, and speed-test screenshot/result.
- During complaint: check that user's `/ip hotspot active` rate/queue drops and `/interface monitor-traffic` on PPPoE/ether1.
- If many users slow at same time: check PPPoE throughput vs ISP plan and upstream latency/loss.

## Changes made in this session
- Read-only diagnosis only. No firewall/NAT/queue/PPPoE/HotSpot config changed in this check.
- Earlier in same conversation (user-confirmed): cleanup script was attempted; stuck script job and temp script were removed. User rebooted router themselves; files became visible per user.
