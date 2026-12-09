# L2TP WhatsApp Tunnels (added 2026-12-10)

Purpose: UDP-based tunnel option next to the existing SSTP tunnels, so upload/latency can be
compared. **Additive only** — the two SSTP tunnels (`Torongo-Tunnel-VPN`, `wa-mumbai-50`) and
`TNRVoice` are untouched.

## Design

| | wifinet-10036 (AWS, `wifinet-10036.torongo.app`) | Mumbai (`m-vpn.torongo.app`, 45.79.121.156) |
|---|---|---|
| Server side | L2TP server enabled, UDP 1701 | L2TP server enabled, UDP 1701 |
| Pool | `wa-l2tp-pool` = `10.50.0.10-10.50.0.100` | `wa-l2tp-pool` = `10.60.0.10-10.60.0.100` |
| Local address | `10.50.0.1` | `10.60.0.1` |
| Profile | `WhatsApp Tunnel L2TP` — 1000M/1000M, MPPE, MSS clamp | `WhatsApp Tunnel L2TP` — 1000M/1000M, MPPE, MSS clamp |
| PPP user | `WhatsApp Tunnel L2TP 1` | `WhatsApp Tunnel L2TP 2` |
| Tunnel filter | WA_DST + DNS only, rest dropped | WA_DST + DNS only, rest dropped |
| NAT | masquerade `10.50.0.0/24` -> ether1 | masquerade `10.60.0.0/24` -> ether1 |

Torongo client interfaces:

| Client | Server | Routes | Distance |
|---|---|---|---|
| `wa-wifinet-l2tp` | wifinet-10036 | 34 WA CIDRs, comment `WA-WIF-L2TP` | 2 (backup) |
| `wa-mumbai-l2tp` | Mumbai | 34 WA CIDRs, comment `WA-MUM-L2TP` | 1 (primary) |

Both clients: `profile=default-encryption`, `use-ipsec=no`, `add-default-route=no`,
mtu/mru 1450, plus one masquerade rule and one `change-mss` mangle rule each
(wifinet L2TP: `1410` since 2026-12-10 upload tuning; Mumbai L2TP still `1360`).

Credentials are **not** in this file; they live in the runtime folder
(`C:\Users\HJ\AppData\Local\opencode-runtime\...`).

## Status / known blockers

- **Mumbai L2TP: LIVE (2026-12-10 01:20 local).** Built by pasting `l2tp-mumbai-paste.txt`
  in Winbox -> New Terminal on `TRG-Edge-01` (RouterOS 7.15.2). Verified from Torongo:
  `wa-mumbai-l2tp` = connected, `MPPE128 stateless`, `10.60.0.100 <-> 10.60.0.1`, mtu 1450,
  all 34 `WA-MUM-L2TP` routes active, NAT valid, `tx-queue-drop=0`, `tx-drop=23`.
  Snapshot: tunnel rx 8.3 Mbps / tx 2.29 Mbps while WAN was rx 173 / tx 14.4 Mbps.
- **wifinet L2TP: LIVE (2026-12-10).** AWS SG rule `UDP 1701 from 142.154.34.183/32` was
  added, the client reconnected automatically: `wa-wifinet-l2tp` = connected,
  `MPPE128 stateless`, `10.50.0.100 <-> 10.50.0.1`, server shows the session in `/ppp/active`
  (`WhatsApp Tunnel L2TP 1`, caller 142.154.34.183). All 34 `WA-WIF-L2TP` routes are valid at
  `distance=2`, so they stay on standby while the Mumbai L2TP is up - expect `packets=0` on its
  NAT/interface counters until the Mumbai tunnel goes down.
  To measure the wifinet tunnel on its own: `/interface l2tp-client disable wa-mumbai-l2tp`,
  test, then `enable` it again.
- Both SSTP WhatsApp tunnels are currently disabled by the operator (`terminating` / disabled);
  their 34 routes stay inactive and do not interfere with the L2TP routes.
- Note: Mumbai L2TP routes are `distance=1`, same as the existing Mumbai SSTP routes. If the
  Mumbai SSTP tunnel is re-enabled both become active and RouterOS will ECMP-load-balance them;
  bump one side to `distance=2` in that case.

## Verify from Torongo

```
/interface l2tp-client monitor wa-mumbai-l2tp once
/interface l2tp-client monitor wa-wifinet-l2tp once
/ip route print where comment=WA-MUM-L2TP
/ip firewall nat print where comment=WA-MUM-L2TP
```

## Rollback (only the L2TP objects)

```
/interface l2tp-client remove [find where comment="WA-WIF-L2TP"]
/interface l2tp-client remove [find where comment="WA-MUM-L2TP"]
/ip route remove [find where comment="WA-WIF-L2TP"]
/ip route remove [find where comment="WA-MUM-L2TP"]
/ip firewall nat remove [find where comment="WA-WIF-L2TP"]
/ip firewall nat remove [find where comment="WA-MUM-L2TP"]
/ip firewall mangle remove [find where comment="WA-WIF-L2TP"]
/ip firewall mangle remove [find where comment="WA-MUM-L2TP"]
```

Server side (per server):

```
/ppp secret remove [find where comment~"WA-SRV WhatsApp Tunnel L2TP"]
/ppp profile remove [find where name="WhatsApp Tunnel L2TP"]
/ip pool remove [find where name="wa-l2tp-pool"]
/ip firewall nat remove [find where comment~"WA-SRV NAT L2TP"]
/ip firewall filter remove [find where comment~"WA-SRV L2TP"]
```
