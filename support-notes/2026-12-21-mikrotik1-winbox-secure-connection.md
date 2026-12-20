# Support note - 2026-12-21 - mikrotik1 WinBox "secure connection" error

## Reported issue
WinBox (v3.43) connecting to `38.60.235.19:60009` (login `admin`) shows:
`ERROR router does not support secure connection, please enable Legacy Mode if you want to connect anyway`

## Router checked (mikrotik1) - via RouterOS API
- Access: `vpn.torongo.app:50009` (API) -> resolved `38.60.235.19`, user `Torongo`
- Identity: `Mikroitk1-05b71e65-ddf5-449d-a86e-634cf0849557`
- Board: CCR1009-7G-1C-1S+ (tile, 9 core)
- RouterOS: **7.24.6 (long-term)**, build 2026-10-30
- Uptime: 6d 9h | CPU load: 13% | RAM free ~1.5 GiB / 2 GiB | HDD free ~74 MiB
- Routerboard firmware: current 6.45.9, upgrade-firmware 7.24.6 (bootloader not upgraded yet - optional)
- Clock: 2026-12-20 21:52, Asia/Riyadh +03:00 (correct)
- Services: winbox 8291 = enabled; api 8728 = enabled; www 80 = enabled;
  www-ssl / api-ssl / ftp / ssh / telnet = disabled. `reverse-proxy` = enabled.
- Certificates: none installed
- Users: `admin` (full, enabled), `Torongo` (full, enabled), `support` (write, enabled)

## Key evidence - WinBox DOES work
Router log shows successful WinBox logins from the VPN gateway `10.10.0.1`:
- 2026-12-20 21:32:10  user admin logged in from 10.10.0.1 via winbox
- 2026-12-20 21:38:42  user admin logged in from 10.10.0.1 via winbox
- 2026-12-20 21:40:50  user admin logged in from 10.10.0.1 via winbox
- 2026-12-20 21:42:09  user admin logged in from 10.10.0.1 via winbox
- 2026-12-20 21:42:45  user admin logged in from 10.10.0.1 via winbox
- 2026-12-20 21:48:30  user admin logged in from 10.10.0.1 via winbox

So the router + the 60009 forward both work; the error is a **client-side WinBox 3.43 (legacy v3)**
secure-connection negotiation message. This RouterOS 7.24.6 long-term build does not advertise the
newer secure WinBox connection, so WinBox asks to fall back to Legacy Mode.

## Fix / recommendation
1. Easiest: in WinBox login window tick **Legacy Mode** and connect (works - proven by logs above).
2. Better: install **WinBox v4** (current official MikroTik client, native, supports secure connection).
3. Optional: upgrade RouterOS to latest stable (7.26) if secure WinBox is required without Legacy Mode.
4. Optional housekeeping: `/system/routerboard/upgrade` to update bootloader 6.45.9 -> 7.24.6 (needs reboot).

## Conclusion
Not a router fault. Router is healthy (7.24.6, CPU 13%, uptime 6d9h, winbox enabled, admin/Torongo active).
Use Legacy Mode or WinBox v4. No config change needed on mikrotik1.
