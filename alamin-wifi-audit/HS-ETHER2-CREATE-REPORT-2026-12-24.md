# New hotspot server on ether2 — 2026-12-24

## Access
- Endpoint: `vpn.torongo.app:50018` (RouterOS API), user `alaminhossan`.
- Router: `Mikroitk-8c681125-38e2-4034-8bd2-d8dd1b8bc58a`, RouterOS 7.23.7 (long-term), RB450Gx4, clock `2026-12-24 14:07` Asia/Dhaka.
- **Backup before change:** `before-hs-ether2-20261224.backup` (saved on router flash).

## What was created
Interface `Ether2-LAN-PPPOE` (default-name `ether2`) was free (no IP, no DHCP, no hotspot). Added:

| Item | Value |
|---|---|
| IP address | `192.168.84.1/22` on `Ether2-LAN-PPPOE` (network `192.168.84.0`) |
| Address pool | `hs-pool-84` → `192.168.84.2–192.168.87.254` (1021 addresses) |
| DHCP network | `192.168.84.0/22`, gateway `192.168.84.1`, DNS `8.8.8.8,1.1.1.1`, comment `hotspot network` |
| DHCP server | `dhcp3` on `Ether2-LAN-PPPOE`, pool `hs-pool-84`, lease-time `1d6h`, `use-radius=no` |
| Hotspot server | **`hs-ether2`** on `Ether2-LAN-PPPOE`, pool `hs-pool-84`, **profile `default`**, idle-timeout `30m`, keepalive `5m`, login-timeout `none`, addresses-per-mac `unlimited` |
| Interface lists | `Ether2-LAN-PPPOE` added to `LAN` and `HS-TTL-HOTSPOT` (comment `HS-TTL: hotspot3`) |
| Static route | connected `192.168.84.0/22` via `Ether2-LAN-PPPOE` (auto, active) |

Hotspot profile `default` (unchanged): `login-by=mac,http-pap`, `mac-auth-mode=mac-as-username`, `use-radius=true`, `radius-accounting=true`, `install-hotspot-queue=true`.

## Verification (14:08–14:09)
- `hs-ether2`: `proxy-status=running`, `invalid=false`, `disabled=false`, profile `default`.
- `dhcp3`: valid, `disabled=false`; lease bound: `192.168.87.254` for `E0:D3:62:26:0D:76` (hostname **ArcherC80**).
- `Ether2-LAN-PPPOE`: **link up 1G full duplex** since `14:07:05`, `link-downs=0`; IP `192.168.84.1/22` active.
- Hotspot active on `hs-ether2`: **1 session** — MAC `E0:D3:62:26:0D:76` (`192.168.87.254`), `login-by=mac`, logged in at 14:08:21 (RADIUS MAC login).
- Dynamic simple queue created for that user: `max-limit=90M/90M` (same per-user limit as other hotspot sessions).
- Log confirms old session on `hs-ether4-hot-Router` (192.168.80.3) moved: `logged out: host removed: mac roaming to other hotspot server`, then logged in on `hs-ether2` at `192.168.87.254`.
- CPU 20%, free memory ~952 MB.

## Notes
- The Archer C80 cable appears to have been moved from `ether4` to `ether2` during this change; ether4 link is currently down (`link-downs=14`), and old `dhcp2`/`hs-ether4-hot-Router` were left untouched (still configured).
- Subnet choice: `192.168.84.0/22` (next free after `hs-pool-4`'s `192.168.80.0/22`), pool `hs-pool-84`, DHCP `dhcp3`, server `hs-ether2`.
- No credentials stored in this report.
