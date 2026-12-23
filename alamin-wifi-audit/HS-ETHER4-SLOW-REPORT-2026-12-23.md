# hs-ether4-hot-Router — users slow (TikTok / Facebook / YouTube) — 2026-12-23

## Scope & access
- Endpoint: `vpn.torongo.app:50018` (RouterOS API), **read-only diagnostics — no configuration changed**.
- Router identity: `Mikroitk-8c681125-38e2-4034-8bd2-d8dd1b8bc58a`, RouterOS **7.23.7 (long-term)**, board **RB450Gx4**, clock `2026-12-23 19:52:55` Asia/Dhaka, uptime ~1d 4h 42m.

## Topology of `hs-ether4-hot-Router`
```
Router (ether4-hot-Router, 192.168.80.1)
   └─ UTP cable ── Archer C80 (DHCP lease 192.168.80.3, MAC E0:D3:62:26:0D:76, hostname "ArcherC80")
                       └─ Wi-Fi clients (2.4G / 5G) — hotspot users, subnet 192.168.80.0/22
```
- DHCP server `dhcp2` → `ether4-hot-Router`, pool `hs-pool-4` (`192.168.80.2–192.168.83.254`, 1021 addresses).
- Hotspot server `hs-ether4-hot-Router` → interface `ether4-hot-Router`, profile `default`, pool `hs-pool-4`.
- `ether4-hot-Router` is the **only uplink** for this whole hotspot side. If it drops, every 2.4G/5G client behind the Archer C80 loses internet — signal bars remain, so users see buffering / "slow net".

## Main finding: `ether4-hot-Router` link is DOWN and was flapping
| Item | Value (as of 19:52:55) |
|---|---|
| `running` | **false (link down)** |
| Last link up | `2026-12-23 18:57:14` |
| Last link down | `2026-12-23 19:00:37` |
| Down duration at check | **~52 minutes** (still down, no recovery yet) |
| `link-downs` | **8** |
| Traffic since boot | rx **8.43 MB** / tx **20.25 MB** (negligible vs hotspot1) |
| Physical errors | rx-fcs-error=0, rx-overflow=0, tx-collision=0, tx-underrun=0 |
| Negotiated speed when up | 1G full duplex (not a 100M link negotiation issue) |
| `dhcp2` status | **invalid=true** — "Interface not running"; new clients cannot get IP |

### Link flap timeline (from `/log`; all 8 link-downs occurred in 12 minutes)
| Time (2026-12-23) | Event |
|---|---|
| 18:45:39 | link up (1G full duplex) |
| 18:48:47 | link down (#1) |
| 18:49:44 | link up |
| 18:49:50 | link down (#2) |
| 18:49:51 | link up |
| 18:50:08 | link down (#3) |
| 18:50:42 | link up |
| 18:50:46 | link down (#4) |
| 18:50:48 | link up |
| 18:54:28 | link down (#5) |
| 18:55:19 | link up |
| 18:55:31 | link down (#6) |
| 18:55:33 | link up |
| 18:56:56 | link down (#7) |
| 18:57:14 | link up |
| **19:00:37** | **link down (#8) — no recovery by 19:52:55** |

- Before 18:45 the port had been up continuously since router boot (22 Dec ~15:10) — no earlier link-down events in the retained log.
- During the brief up-windows, DHCP and hotspot logs show clients on `192.168.80.x` re-authenticating, then sessions dying again at each link-down. This is why pages/videos (YouTube, Facebook, TikTok — long TCP/QUIC streams) stall, buffer or fail.

## Current live state check (19:52–19:53)
| Check | Result |
|---|---|
| Hotspot active sessions | **hotspot1 = 124**, **hs-ether4-hot-Router = 0** |
| Hotspot hosts | **hotspot1 = 155**, **hs-ether4-hot-Router = 0** |
| DHCP bound leases | `dhcp1` = 884, `dhcp2` = **472** (stale leases kept; pool `hs-pool-4` 472/1021 used) |
| ether4 live rate (earlier sample) | **0 Mbps** rx / **0 Mbps** tx |
| WAN `PPPoE Client-1` | running since 22 Dec 15:10, 0 link-downs; live sample ~147.7 Mbps rx / 11.2 Mbps tx |
| `VLAN-1012-Hotspot` (hotspot1) | running, live sample ~16.3 Mbps rx / 149.4 Mbps tx |
| CPU / memory | CPU load 26–28% (896 MHz, 4 cores) of 1 GB; free memory **~954 MB** |

## Why users experience "slow" on 5G / 5G mode
1. **Root cause (highest confidence): physical uplink failure on `ether4-hot-Router`.**  
   The Archer C80 is still broadcasting Wi-Fi (clients stay associated, phones show full signal), but its uplink to the MikroTik is down/flapping. Apps show spinner/buffering = looks like "slow internet", actually repeated packet loss/disconnection. 52+ minutes completely down at time of check.
2. **When the link was briefly up**, it renegotiated at 1G full duplex and passed traffic fine — so it is **not** a 100 Mbps negotiation / duplex mismatch issue. Zero FCS/error counters → more like link loss (cable/connector/port/power) than signal noise.
3. **Not a Wi-Fi 5GHz band limit visible to the router.** The MikroTik cannot see the Archer C80's Wi-Fi radio; but even perfect 5GHz Wi-Fi cannot work while the wired uplink is down.
4. **Not WAN/PPPoE or router load:** `PPPoE Client-1` stayed up (0 downs), hotspot1 users kept getting 100–150 Mbps side traffic simultaneously, CPU 28%, ~954 MB free RAM.

## What is NOT the cause (ruled out from router data)
- **WAN/PPPoE**: up since 22 Dec, no counters/errors; simultaneous traffic on hotspot1 normal.
- **CPU/RAM**: CPU 26–28%, 4 cores; free memory ~954 MB.
- **Per-user queue limit**: 121 simple queues with `max-limit=90M/90M` exist for **hotspot1 (172.16.x.x)** users; no queue drops. No rate limiting issue on ether4 side.
- **MSS/MTU**: mangle `change-mss 1360` active; PPPoE MTU 1480 — not blocking.
- **Ether4 interface errors**: all error/drop counters 0.
- **NAT**: generic masquerade rule active; traffic still NATs.

## Secondary observations (not the root cause; fix after link is stable)
- **No per-user queue for `hs-ether4` users:** all 123 simple queues target `172.16.x.x` (hotspot1). Zero queues target `192.168.80–83.x`. Once the link is stable, this side is unshaped (no 90 Mbps per-user cap) and could compete unfairly with hotspot1 users.
- **NAT rule mismatch:** rule `*DE` masquerades `192.168.80.0/24` only, but the pool is `192.168.80.0/22`. Generic masquerade rule `*3A` covers it today, so harmless now — should still be corrected to `/22`.
- **Hotspot logins failing on RADIUS side:** logs on `192.168.80.x` show many `User "MAC" was not found or is unauthorized` and `Device limit (1) reached. Use MAC Fresh on portal` — those are authentication/device-binding failures, not slowness.
- **Stale leases:** `hs-pool-4` still holds 472 bound leases while link is down; when link returns there will be a DHCP burst (deassign/assign churn already seen in logs).
- **Log retention:** RAM log only keeps latest 1000 lines (~1.5 h); no disk log file configured, so earlier history is unavailable.

## Recommended checks (no change made)
1. **Check/replace the UTP cable** between RB450Gx4 `ether4` and the Archer C80 (re-crimp RJ45 / test with a known-good cable).
2. **Check Archer C80 power adapter and LAN port**, power-cycle it once; confirm link LED on ether4.
3. **Watch `link-downs` and `last-link-up-time`** after cable/port check: if it still flaps, suspect the RB450Gx4 `ether4` port or the Archer C80 port/power.
4. To isolate a dead RB450 `ether4` port, later move the Archer uplink to a free port (`ether2` or `ether3`, both currently down) — config change needed.
5. After the link is stable, verify `hs-ether4-hot-Router` active users appear, then (if needed) add queue limits for `hs-pool-4`, fix NAT rule to `/22`, and check Archer C80 5GHz channel/congestion separately.

**Verdict:** `ether4-hot-Router` er physical link down/flapping hocche (18:48–19:00-e 8 bar down, 19:00:37 theke ekdom down). Archer C80 er 5G Wi-Fi on thakleo uplink nei, tai TikTok/Facebook/YouTube slow/buffering dekhay. Cable/connector/port/power check korte hobe — Wi-Fi 5G band er somossa na.
