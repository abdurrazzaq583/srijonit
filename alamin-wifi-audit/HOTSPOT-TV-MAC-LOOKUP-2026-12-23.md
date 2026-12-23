# Hotspot user lookup + TV MAC identification — 2026-12-23

## Access
- Endpoint: `vpn.torongo.app:50018` (RouterOS API), read-only session — **no configuration changed**.
- Router identity: `Mikroitk-8c681125-38e2-4034-8bd2-d8dd1b8bc58a`, RouterOS **7.23.7 (long-term)**, uptime ~1d 4h.
- This is the hotspot router: `hotspot1` on `VLAN-1012-Hotspot`, `hs-ether4-hot-Router` on `ether4-hot-Router`, WAN = `PPPoE Client-1` (running), `Ether2-LAN-PPPOE` down.

## 1) Lookup of hotspot user `0175***197`
| Check | Result |
|---|---|
| `/ip/hotspot/user/print` | Only 2 local users: `default-trial`, `tethertest`. Target phone user **not present locally**. |
| `/ip/hotspot/active/print` | 115 active sessions, all `server=hotspot1`, all `radius=true`. 111 are `login-by=mac` (username = MAC address). Only 4 sessions are `http-pap` phone usernames: `0177***452`, `0172***403`, `0175***590`, `0161***430` — none matches target. |
| `/ip/hotspot/cookie/print` | 0 entries. |
| `/ppp/secret/print` | 0 local entries (PPPoE is also RADIUS-authenticated). |
| `/log/print` | RAM ring buffer holds only 1000 rows: **2026-12-23 17:49:55 → 19:25:18**. Target number/username does not appear anywhere in those logs. |
| `/file/print` | No log files stored. Disk logging action exists (`disk`, `log`, 1000 lines × 2 files) but **no logging rule uses it**, so history is not persisted. |

**Conclusion:** `0175***197` is a **Torongo RADIUS user**, not a local MikroTik hotspot user. Hotspot profile `default`: `login-by=mac,http-pap`, `mac-auth-mode=mac-as-username`, `use-radius=true`, `radius-accounting=true`, `radius-interim-update=5m`; 3 RADIUS servers configured (Torongo Cloud + 2 backups). Logs show RADIUS enforces **device limit (1)** and MAC binding (`Device MAC ... not registered ... Device limit (1) reached. Use MAC Fresh on portal to switch device`). Because MAC-login sessions use the **MAC address as RADIUS username**, the phone-number → MAC binding and previous login history can only be retrieved from the **Torongo RADIUS panel**, not from the router's local tables.

## 2) TV MAC candidates (photo label: model **32DM1100** LED TV)
Scanned 140 hotspot host entries, 1356 DHCP leases and 584 ARP rows. 105/140 hotspot hosts use randomized locally-administered MACs (mostly phones). 35 hosts have real global vendor OUIs; vendors checked against maclookup.app. Streaming-heavy / TV-relevant devices:

| # | MAC | IP | Hostname / lease | OUI vendor | Uptime | Traffic (in / out) | Notes |
|---|---|---|---|---|---|---|---|
| 1 | `28:3D:E8:01:BA:E7` | 172.16.222.118 | DHCP `host-name=COOLITA` (lease bound, expires 1d4h35m, last-seen 1h24m) | Guangzhou Shiyuan Electronic Technology (CVTE) | ~1h24m | 16.8 MB / 307 MB | **Primary TV candidate:** CVTE OUI + hostname `COOLITA` (CVTE's smart-TV platform). RADIUS authorized, `login-by=mac`; UDP/443 QUIC + Google IP `142.251.151.4:443` streaming. |
| 2 | `C0:8A:CD:D6:3C:42` | 172.16.20.210 | No DHCP lease/hostname; static IP, DNS 8.8.8.8 | Guangzhou Shiyuan Electronic Technology (CVTE) | ~3h27m | 210 MB / 4.17 GB | Same TV-board maker CVTE; heavy streaming to `103.122.75.76:443` + `142.251.157.4:443`; RADIUS authorized `login-by=mac`. Likely another Coolita/CVTE TV or TV box; **cannot be excluded** as the 32DM1100. |
| 3 | `68:8F:C9:F2:10:0E` | 172.16.20.220 | No hostname | Zhuolian (Shenzhen) Communication | ~3h21m | 705 MB / 4.32 GB | Heavy streaming; possible TV/TV box. |
| 4 | `90:18:7C:2D:F0:72` | 172.16.20.136 | No hostname | Samsung Electro-Mechanics | ~1h44m | 61 MB / 1.74 GB | Possible Samsung TV/display; no hostname. |
| 5 | `38:54:F5:C8:CB:5F` | 172.16.15.209 | No hostname | AltoBeam Inc. | ~3h20m | 55 MB / 1.58 GB | AltoBeam makes DTV demodulator/tuner chips → possible TV/STB. |
| 6 | `00:CB:B4:66:3B:DB` | 172.16.20.70 | No hostname | Shenzhen ATEKO Photoelectricity (TCL Industrial E-City) | ~2h7m | 54 MB / 1.17 GB | Possible TCL-related TV/STB. |
| 7 | `00:CE:30:57:CB:4B` | 172.16.8.101 | No hostname | Express LUCK Industrial | ~1h43m | 31 MB / 681 MB | Express Luck makes TV/STB electronics → possible TV/STB. |
| 8 | `48:FD:A3:EA:AE:1C` | 172.16.17.78 | No hostname | Xiaomi Communications | ~10m | 2.9 MB / 15.6 MB | Also lease `192.168.82.33` on dhcp2; possible Xiaomi TV/phone/box. |

**Caveat:** Some Android TVs randomize their MAC, so the TV could also be among local-admin MAC devices with empty hostname. The only host explicitly identifying a TV platform is **`28:3D:E8:01:BA:E7` (`COOLITA`)**; `C0:8A:CD:D6:3C:42` is a second CVTE device with TV-like heavy streaming.

## 3) Recommended next steps
1. In **Torongo RADIUS panel**, open user `0175***197` → check bound MAC / accounting history. Given device limit (1), that account should be tied to one MAC; compare with the CVTE MACs above.
2. Physically confirm on the TV: **Settings → Network/About → MAC address**, compare against candidates. Or temporarily block one candidate IP/MAC and observe which TV disconnects.
3. Before the next incident, consider adding a logging rule (`hotspot,info` → disk or remote syslog). Currently only ~1.5 h of RAM logs is retained and disk logging is unused. (Not applied — read-only session.)
