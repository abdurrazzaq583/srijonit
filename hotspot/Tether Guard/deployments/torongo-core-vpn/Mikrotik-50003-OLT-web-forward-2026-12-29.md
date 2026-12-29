# MikroTik 50003 — Second OLT WWW forward + online check (2026-12-29)

## Target / topology

- **Client MikroTik:** `vpn.torongo.app:50003` (API 8728 forwarded by hub) — identity `Mikroitk1_OLD-36ca1d7c-f24f-4db8-ab22-937f281c5170`
- **Board / ROS:** MikroTik hEX lite `RB750r2` (mipsbe), Serial `67D4054E9E4D`, RouterOS `7.25.3`
- **Hub:** `38.60.235.19` (`Torongo-Core-VPN`), client tunnel IP `10.10.0.4` via SSTP interface `Torongo VPN`
- **WAN:** `pppoe-out1` local `172.25.5.53`, gateway `172.25.0.1`, default route active
- **OLT:** `172.10.16.38` (ECOM OLT with 14 ONUs online), HTTP port `80`
- **OLT reachability from client router:** ping 0% loss (~0.9 ms), traceroute hop via `172.25.0.1` (`pppoe-out1`)
- **Pre-change backup:** `before-olt-forward-20261229.backup` saved on router

## What was configured

### Client MikroTik (`/ip/firewall/nat`)

| Rule ID | Chain | Rule | Comment |
|---|---|---|---|
| `*32` | `dstnat` | tcp `dst-port=20277`, `in-interface=Torongo VPN` → `to-addresses=172.10.16.38`, `to-ports=80` | `OLT-ECOM-38 web via hub 20277` |
| `*33` | `srcnat` | tcp `dst-address=172.10.16.38`, `dst-port=80`, `out-interface=pppoe-out1` → `action=masquerade` | `OLT-ECOM-38 web SNAT` |

### Hub (`/ip/firewall/nat`)

| Rule ID | Chain | Rule | Comment |
|---|---|---|---|
| `*1F2` | `dstnat` | tcp `dst-port=20277` → `to-addresses=10.10.0.4`, `to-ports=20277` | `TRG-OLT-ECOM-38-torongo10033-1` |

## Result / verification

- **Public URL:** `http://38.60.235.19:20277/` (also `http://vpn.torongo.app:20277/`)
- TCP `38.60.235.19:20277` = **OPEN**
- HTTP GET `/` = **200 OK**, `Server: lighttpd/1.4.42`, 628 bytes HTML
- Page assets load successfully:
  - `/js/chunk-vendors.ea70d27c.js` = 200, 1,195,061 bytes
  - `/js/app.79951369.js` = 200, 996,881 bytes
  - Both contain ECOM/login strings → OLT SPA UI is served through the forward
- Client router internet/VPN state:
  - `Torongo VPN` SSTP interface running; hub route reachable (ping `10.10.0.1` ~7 ms)
  - Default internet route via `pppoe-out1`; ping `8.8.8.8` 0% loss (~35 ms)
  - Client API port `50003` and WinBox `60003` remain functioning as normal

## Security / operational notes

- OLT web UI is now reachable from the public internet over **HTTP (unencrypted)** on port `20277`. Anyone who knows the URL can reach the login page.
- Use a strong, unique OLT admin password; consider source IP restrictions or disabling the forward when remote access is not needed.
- No credentials or passwords are saved in this file.

## Rollback

Remove the three added NAT rules:
- Client MikroTik: remove NAT rules with comments `OLT-ECOM-38 web via hub 20277` and `OLT-ECOM-38 web SNAT` (IDs `*32`, `*33`).
- Hub: remove NAT rule with comment `TRG-OLT-ECOM-38-torongo10033-1`.
