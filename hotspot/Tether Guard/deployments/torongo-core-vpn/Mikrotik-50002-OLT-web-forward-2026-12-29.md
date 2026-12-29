# MikroTik 50002 — OLT WWW forward + online check (2026-12-29)

## Target / topology

- **Client MikroTik:** `vpn.torongo.app:50002` (API 8728 forwarded by hub) — identity `Mikroitk1_OLD-36ca1d7c-f24f-4db8-ab22-937f281c5170`
- **Board / ROS:** MikroTik hEX lite `RB750r2` (mipsbe), RouterOS `7.24.8` (long-term)
- **Hub:** `38.60.235.19` (`Torongo-Core-VPN`), client tunnel IP `10.10.0.3` via SSTP interface `Torongo Vpn ` (trailing space in interface name)
- **WAN:** `pppoe-out1` local `172.25.11.236`, gateway `172.25.11.1`, default route active
- **OLT:** `172.10.16.22` (ECOM `HIMEL`, model `E08EP-4S+`), HTTP port `80`
- **OLT reachability from client router:** ping 0% loss (~0.8 ms), traceroute first hop `172.25.11.1` then `172.10.16.22` (via PPPoE WAN, not via local `1987-OLT` VLAN)

## What was configured

### Client MikroTik (`/ip/firewall/nat`)

| Rule ID | Chain | Rule | Comment |
|---|---|---|---|
| `*34` | `dstnat` | tcp `dst-port=20276`, `in-interface=Torongo Vpn ` → `to-addresses=172.10.16.22`, `to-ports=80` | `OLT-HIMEL web via hub 20276` |
| `*35` | `srcnat` | tcp `dst-address=172.10.16.22`, `dst-port=80`, `out-interface=pppoe-out1` → `action=masquerade` | `OLT-HIMEL web SNAT` |

### Hub (`/ip/firewall/nat`)

| Rule ID | Chain | Rule | Comment |
|---|---|---|---|
| `*1F1` | `dstnat` | tcp `dst-port=20276` → `to-addresses=10.10.0.3`, `to-ports=20276` | `TRG-OLT-HIMEL-torongo10033` |

Existing hub rule `Torongo VPN Loopback` (`srcnat masquerade dst-address=10.10.0.0/16`) handles return path to hub; existing hub forward allow rule permits the port-forward.

## Result / verification

- **Public URL:** `http://38.60.235.19:20276/` (also `http://vpn.torongo.app:20276/`)
- TCP `38.60.235.19:20276` = **OPEN**
- HTTP GET `/` = **200 OK**, `Server: lighttpd/1.4.42`, 628 bytes HTML
- Page assets load successfully:
  - `/js/chunk-vendors.ea70d27c.js` = 200, 1,195,061 bytes
  - `/js/app.79951369.js` = 200, 996,881 bytes
  - Both contain ECOM/login strings → OLT SPA UI is served through the forward
- Client router internet/VPN state (no change needed):
  - `Torongo Vpn ` SSTP interface running; hub route reachable (ping `10.10.0.1` ~6 ms)
  - Default internet route via `pppoe-out1`; ping `8.8.8.8` 0% loss (~43 ms)
  - Client API port `50002` still working; hub forwarding unchanged

## Security / operational notes

- OLT web UI is now reachable from the public internet over **HTTP (unencrypted)** on port `20276`. Anyone who knows the URL can reach the login page.
- Use a strong, unique OLT admin password; consider limiting access by source IP on hub/client firewall, or disabling this forward when remote access is not needed.
- The forward path relies on the OLT being reachable through `pppoe-out1` upstream (not on local VLAN 1987). If upstream routing changes, this rule will need review.
- `vpn.torongo.app:50002` remains the client MikroTik API port; the OLT is on separate port `20276`.
- No credentials/passwords are written in this report.

## Rollback

Remove the three added NAT rules (by comment / ID):

- Client MikroTik: remove NAT rules with comments `OLT-HIMEL web via hub 20276` and `OLT-HIMEL web SNAT` (IDs `*34`, `*35`).
- Hub: remove NAT rule with comment `TRG-OLT-HIMEL-torongo10033` (ID `*1F1`).
