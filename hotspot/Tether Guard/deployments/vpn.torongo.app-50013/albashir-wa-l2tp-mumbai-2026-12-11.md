# AlBashir (50013) - WhatsApp tunnel moved to Mumbai L2TP (AlBashirWA)
Date: 2026-12-11 (+06) / router local times shown in evidence
Target router (client): `vpn.torongo.app:50013` (API) user `albashir` (confirmed)
  Identity: `STC1-f977d25d-9690-4a01-a852-a241120a08e0` (RB5009UG+S+, ROS 7.20.7 long-term)
VPN server: `m-vpn.torongo.app:8728` / `45.79.121.156` (API) user `tg_api_sys` (confirmed)
  Identity: `TRG-Edge-01` (CHR x86_64, ROS 7.15.2 stable, 45.79.121.156)

## User-confirmed action
- Create Mumbai PPP secret `AlBashirWA` (password set as requested) profile `wa-tun-30m` service `l2tp`.
- Add AlBashir L2TP client `AlBashirWA` connect-to `m-vpn.torongo.app` (use-ipsec=no, add-default-route=no).
- Switch WhatsApp routes to gateway `AlBashirWA`.
- Disable old SSTP client `wa-albashir` (do not remove). Keep `Torongo-VPN` (Live Line) untouched.

## Backups (taken before changes)
- AlBashir: `/system/backup/save name=before-albashir-l2tp-2026-12-11-1935` => `before-albashir-l2tp-2026-12-11-1935.backup` (49788 bytes). Confirmed present.
- Mumbai:  `/system/backup/save name=before-albashir-wa-l2tp-2026-12-11-1935` => `before-albashir-wa-l2tp-2026-12-11-1935.backup` (64339 bytes, 2026-12-11 09:50:14). Confirmed present.

## Changes applied

### Mumbai (TRG-Edge-01)
- Added PPP secret:
  - name=`AlBashirWA`, service=`l2tp`, profile=`wa-tun-30m`, disabled=false
  - comment=`AlBashir WA L2TP 30M (50013) 2026-12-11`
  - password: set to the value provided by user (not stored in this report)

### AlBashir (50013)
- Added L2TP client interface:
  - name=`AlBashirWA`, connect-to=`m-vpn.torongo.app`, user=`AlBashirWA`
  - profile=`default-encryption`, use-ipsec=`no`, add-default-route=`no`, disabled=`no`
  - comment=`AlBashir WA L2TP 30M via Mumbai (m-vpn.torongo.app) 2026-12-11`
- Switched WhatsApp static routes (34 routes, comment/gateway `wa-albashir`) to `gateway=AlBashirWA` (ok=34 fail=0).
  (Dynamic connected route for 10.20.0.1/32 via the L2TP interface appeared automatically; old wa-albashir dynamic route removed when interface disabled.)
- Disabled old SSTP client `wa-albashir` (`disabled=true`, `running=false`). NOT removed.

## Verification (after change)
- AlBashir L2TP `AlBashirWA`: running=true, disabled=false, connect-to=`m-vpn.torongo.app`.
- AlBashir address: `10.20.0.248/32` on `AlBashirWA` (network 10.20.0.1, dynamic) — matches Mumbai active assignment.
- Mumbai PPP active: `AlBashirWA` service=l2tp caller-id=77.31.228.72 address=10.20.0.248 uptime ~1m24s encoding=`MPPE128 stateless`.
- Mumbai PPP secret present: `AlBashirWA` profile=`wa-tun-30m` service=l2tp disabled=false.
- Ping from AlBashir via `AlBashirWA` to `10.20.0.1`: 3/3 replies, 0% loss, avg ~227ms (Mumbai path).
- WhatsApp routes now via `AlBashirWA`: 1(dynamic 10.20.0.1/32) + 34(static WA prefixes) = 35 routes. None left pointing at `wa-albashir`.
- SSTP status (AlBashir):
  - `Torongo-VPN` running=true disabled=false (Live Line) — UNTOUCHED.
  - `wa-albashir` running=false disabled=true — DISABLED as requested.

## Notes / rollback
- Rollback (AlBashir): re-enable `wa-albashir` SSTP, set the 34 WA static routes gateway back to `wa-albashir`, disable/remove `AlBashirWA` L2TP client. Or restore `before-albashir-l2tp-2026-12-11-1935.backup` (reboots).
- Rollback (Mumbai): disable/remove PPP secret `AlBashirWA`. Or restore `before-albashir-wa-l2tp-2026-12-11-1935.backup` (reboots).
- No secrets/passwords are stored in this report. IP-binding (50009) was not touched.
