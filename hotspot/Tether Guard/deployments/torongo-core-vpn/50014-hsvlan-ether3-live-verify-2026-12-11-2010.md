# 50014 - cable moved ether13 -> ether3 : verified live (+ mac roaming conflict found)

Date: 2026-12-11 ~20:00-20:10 (+06)
Router: `vpn.torongo.app:50014` / RB1100AHx2 / ROS 6.49.24 long-term / uptime 6h30m

## Physical change done by operator
OLT cable unplugged from **ether13**, plugged into **ether3**. `ether13` now `running=false`, `ether3` `running=true, 1Gbps, full-duplex, rx-fcs 0`.

## Config (done before the cable move, unchanged)
```
/interface/vlan/set [find name=hs_vlan]    interface=ether3   # VLAN 600 -> 10.5.50.1/24 (hotspot1, dhcp1)
/interface/vlan/set [find name=vlan99-olt] interface=ether3   # VLAN 99  -> 192.168.99.1/24 (OLT mgmt)
```

## Live verification
| Check | Result |
|---|---|
| `hs_vlan` VLAN 600 on ether3 | running, `10.5.50.1/24` valid |
| `vlan99-olt` VLAN 99 on ether3 | running, `192.168.99.1/24` valid |
| ARP on hs_vlan | 6 hosts (10.5.50.14/.19/.20/.91/.92/.93) |
| DHCP leases dhcp1 | 20 |
| hotspot1 active | 2 (mac-cookie) |
| hs-ether3 active | 3 (http-pap, untouched) |
| ping OLT 192.168.99.2 | 4/4, 0 ms |
| ping 8.8.8.8 / 1.1.1.1 | 4/4 29 ms / 4/4 3 ms |
| drops/errors ether3, hs_vlan, vlan99-olt | 0 / 0 |
| CPU / free RAM | 0 % / 1548 MB |

60 s traffic (idle window): hs_vlan dl 0.12 Mbps / ul 0.03; vlan99 0.13 / 0.01; ether3 0.26 / 0.04. No drops anywhere.

## Problem found: same clients visible on BOTH hotspots (mac roaming churn)
ether3 now carries **tagged VLAN 600/99 (OLT)** *and* the **untagged** `hs-ether3` hotspot on the same port. The same MACs show up on both L2 paths:

```
hs_vlan 10.5.50.92  CE:B4:1A:A0:64:C8   |  ether3 10.5.61.x same MAC
hs_vlan 10.5.50.93  DE:39:BB:F0:0B:9C   |  ether3 10.5.61.243 same MAC
hs_vlan 10.5.50.92  1A:AE:B2:DD:41:33   |  ether3 10.5.61.242 same MAC
```

Result in the log:
```
19:41:31  01739986659 (10.5.61.242): logged out: host removed: mac roaming to other hotspot server
19:41:31  01739986659 (10.5.50.92): trying to log in by mac-cookie -> logged in
19:42:26  01797580074 (10.5.61.243): logged out: mac roaming to other hotspot server
19:42:26  01797580074 (10.5.50.93): mac-cookie -> logged in
```

Clients bounce between `hs-ether3` (10.5.61.x) and `hotspot1` (10.5.50.x): each roam forces a logout/login, breaks RADIUS session accounting and can make the panel show wrong usage. Both hotspots use the same RADIUS and the same 30M/30M rate limit, so nothing is gained by keeping both on one port.

## Recommendation (needs operator decision)
1. **Preferred:** disable `hs-ether3` (`hotspot1` only) - one L2 path, no roaming. Config stays in place, re-enable any time.
2. Or move the `hs-ether3` AP cable to a free port (`ether2`/`ether4`/`ether5` are free and their hotspots are link-down anyway) and keep both hotspots on separate ports.
3. Leaving both on ether3 keeps the roaming churn.

## Backups
- `pre-hsvlan-ether3-2026-12-11-1955.backup` / `.rsc`
- Rollback: `/interface/vlan/set [find name=hs_vlan] interface=ether13` + same for `vlan99-olt`

## Note
`P2P_Dhaka` (VLAN 3901, ether13) still `disabled` -> both fallback routes via `172.30.30.9` are inactive; only `pppoe-out1` is live.
