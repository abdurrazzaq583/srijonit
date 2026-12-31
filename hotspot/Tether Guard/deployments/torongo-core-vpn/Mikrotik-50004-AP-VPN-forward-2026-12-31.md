# MikroTik 50004 — AP public access via VPN (Hossain method) — 2026-12-31

## Target / topology

| Item | Detail |
|---|---|
| Client MikroTik | `vpn.torongo.app:50004` (API 8728 via hub), identity `Aurenet-3844a321-cc2f-4395-9108-429c1954fa5f` |
| Board / ROS | MikroTik `CCR2116-12G-4S+` (arm64), RouterOS `7.25.3` |
| Hub | `38.60.235.19` / `vpn.torongo.app` (`Torongo-Core-VPN`) |
| Client tunnel IP on hub | `10.10.0.5` (hub SSTP secret `Torongo10075-1`; hub existing rules `*4A` `50004`, `*4B` `60004`, `*4C` `30004` → `10.10.0.5`) |
| Client VPN interface | `Torongo-VPN` (sstp-out), local address `10.10.0.5/32`, hub `10.10.0.1/32` |
| HotSpot LAN | `HOTSPOT` bridge `10.5.50.1/18` (`10.5.0.0/18`), HotSpot server `hotspot1`, DHCP pool `hf_pool6` |
| Public port allocated | **`20280`** (was free; `20276`–`20279` and `20281` already in use on hub) |

## AP / Ruijie device inventory on `50004` (read-only baseline)

All 9 devices below had `DHCP status=bound` leases from `Hotsport` server; MAC-based `/ip hotspot/ip-binding` entries were `authorized=false, bypassed=false` except `10.5.0.141`.

| # | Hostname | Local IP | MAC | HotSpot ip-binding | Live ICMP | HTTP 80 / HTTPS 443 |
|---|---|---|---|---|---|---|
| 1 | `RAP62-6DC128` | `10.5.0.141` | `4C:49:68:6D:C1:28` | ip-binding `*2E` `type=bypassed` (static); host `*223` `bypassed=true` | 0% loss (~0.5 ms) | **200 / 200** |
| 2 | `RAP2260G-6D36F1` | `10.5.0.123` | `70:85:6C:6D:36:F1` | `*166` not bypassed | 100% loss | timeout / timeout |
| 3 | `RAP2260G-6D13F1` | `10.5.0.125` | `70:85:6C:6D:13:F1` | `*16A` not bypassed | 100% loss | timeout |
| 4 | `RAP2260G-6D3246` | `10.5.0.129` | `70:85:6C:6D:32:46` | `*131` not bypassed | 100% loss | timeout |
| 5 | `RAP2260G-6D3705` | `10.5.0.138` | `70:85:6C:6D:37:05` | `*150` not bypassed | 100% loss | timeout |
| 6 | `RAP2260G-6D362E` | `10.5.0.139` | `70:85:6C:6D:36:2E` | `*224` not bypassed | 100% loss | timeout |
| 7 | `RAP2260G-6D373C` | `10.5.48.50` | `70:85:6C:6D:37:3C` | `*17C` not bypassed | 100% loss | timeout |
| 8 | `RAP6262G-7DE717` | `10.5.49.235` | `70:85:6C:7D:E7:17` | `*175` not bypassed | 100% loss | timeout / timeout / 8080 timeout |
| 9 | `RG-ES228GS-LP-f94a3c` | `10.5.0.36` | `4C:49:68:F9:4A:3C` | `*172` not bypassed | 100% loss | timeout / timeout |

Router-side `/tool/fetch` probe on ports 80, 443 and 8080 confirmed that **only `10.5.0.141` (`RAP62-6DC128`) is serving a web UI**; the other 8 Ruijie devices did not respond on TCP 80/443/8080 and were 100% ICMP loss at verification time (despite DHCP `bound` / ARP entries in `stale`/`delay` state).

## Backups taken before applied config

- Client `50004`: `before-50004-ap-forward-20261231.backup`
- Hub `38.60.235.19`: `before-50004-ap-hub-20261231.backup`

## Applied config — Hossain method (Hub Dst-NAT → client tunnel IP → client Dst-NAT/SNAT → AP)

### Client MikroTik `50004` (`/ip/firewall/nat`)

| Rule ID | Chain | Rule | Comment |
|---|---|---|---|
| `*14` | `dstnat` | tcp `dst-port=20280`, `in-interface=Torongo-VPN` → `to-addresses=10.5.0.141`, `to-ports=80` | `AP-RAP62-6DC128-web-via-hub-20280` |
| `*15` | `srcnat` | `place-before=*1`, tcp `dst-address=10.5.0.141`, `dst-port=80`, `out-interface=HOTSPOT` → `action=masquerade` | `AP-RAP62-6DC128-web-SNAT` |

`*15` is placed before the existing blanket `*1` `src-nat → 103.186.218.141`, so forwarded traffic reaches the AP with a `10.5.50.1` (HOTSPOT bridge) source address.

**HotSpot exception:** `10.5.0.141` already had static `/ip hotspot/ip-binding *2E address=10.5.0.141 server=all type=bypassed bypassed=true` — confirmed present in `/ip hotspot/host *223` with `bypassed=true`, so no HotSpot filter/binding change was needed.

### Hub `38.60.235.19` (`/ip/firewall/nat`)

| Rule ID | Chain | Rule | Comment |
|---|---|---|---|
| `*1F6` | `dstnat` | tcp `dst-port=20280` → `to-addresses=10.10.0.5`, `to-ports=20280` | `TRG-AP-RAP62-Torongo10075-1` |

## Verification

- **Public URL:** `http://vpn.torongo.app:20280/` (also `http://38.60.235.19:20280/`) → **HTTP 200 OK**, 1524 bytes Ruijie/RAP62 login HTML.
- Hub → `10.10.0.5`: `/ping` 0% packet loss (~5–44 ms); `/tool/fetch http://10.10.0.5:20280/` → `code=200`.
- Client NAT counters after test: `*14` `packets=2 bytes=112`, `*15` `packets=2 bytes=112`; hub `*1F6` `packets=1 bytes=52` (plus public GET) — rule path active, `invalid=false`.
- Existing client services unchanged: `50004` API, `30004` WebFig, `60004` WinBox forwards via hub untouched; `Torongo-VPN` SSTP tunnel up.

## Operational notes / remaining work for the other 8 APs

- `20280` exposes the Ruijie AP web UI publicly over **HTTP (unencrypted)**. Use a strong unique AP admin password; consider restricting source IP on hub or disabling the forward when not needed.
- The other 8 Ruijie devices (`RAP2260G` ×6, `RAP6262G` ×1, `RG-ES228GS` ×1) still have DHCP leases but are currently unreachable even from the client router itself. Before allocating `20282..20289`, check their PoE/uplink/physical link and whether local Web UI is enabled (cloud/AC-managed APs often disable local HTTP). Once an AP answers locally on TCP 80, add a client `dstnat` + `srcnat`, a `type=bypassed` HotSpot ip-binding if still `authorized=false`, and the matching hub `dstnat` to `10.10.0.5`.
- No credentials/passwords are stored in this report.

## Rollback

Remove by comment:
- Client `50004`: NAT rules `AP-RAP62-6DC128-web-via-hub-20280` (`*14`) and `AP-RAP62-6DC128-web-SNAT` (`*15`).
- Hub: NAT rule `TRG-AP-RAP62-Torongo10075-1` (`*1F6`).
- Or restore `before-50004-ap-forward-20261231.backup` / `before-50004-ap-hub-20261231.backup`.
