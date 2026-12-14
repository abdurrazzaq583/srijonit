# Albashir `50013` — “Connected locally, no internet” on STC-5G

Router: `vpn.torongo.app:50013` · identity `STC1-f977d25d-9690-4a01-a852-a241120a08e0` · RB5009UG+S+ · RouterOS `7.20.7 (long-term)` · API user `albashir`.

## Evidence (read-only before change)

### HotSpot servers — all 4 enabled
| Server | Interface | Profile | Notes |
|---|---|---|---|
| `hotspot3` | `ether3` | `default` | interface not running |
| `hotspot4` | `ether4` | `default` | running, 15 DHCP leases, active sessions |
| `hotspot5` | `ether5` | `default` | interface not running |
| `hotspot6` | `ether6` | `default` | interface not running |

Profile `default`: `login-by=mac,http-pap`, `mac-auth-mode=mac-as-username`, `use-radius=true`, RADIUS accounting on. Two RADIUS servers configured (`192.46.212.67`, `188.42.81.135`, ports `2812/2813`; secret redacted here). RADIUS PoD allowed on UDP `4799`.

DHCP/HotSpot networks: `10.50.0.0/19` (ether3), `10.50.32.0/19` (ether4), `10.50.64.0/19` (ether5), `10.50.96.0/19` (ether6).

### Root cause
Interface-list membership:

- `WAN` = `ether1`, `ether2`
- `LAN` = `bridge-lan` only
- `HS-TTL-HOTSPOT` = `ether3`, `ether4`, `ether5`, `ether6`

Forward filter order (relevant):

1. dynamic HotSpot jumps (`hs-unauth`, `hs-unauth-to`) — only for `!auth`
2. `*10` accept `connection-state=established,related,untracked`
3. `*11` accept `in-interface-list=LAN out-interface-list=WAN`
4. `*1B` accept `wa_dst_ab` — **invalid** (`out-interface=*10`, no interface)
5. `*12` drop all forward (`comment=Drop other forward`)

Authenticated HotSpot clients enter on `ether3`–`ether6`, which are **not** in `LAN`, so rule `*11` never matched. Their new internet sessions fell through to `*12` and were dropped. DHCP, DNS redirect and router-local traffic still worked, so the device reported “Connected to STC-5G / no internet”.

Supporting counters before change: `Drop other forward` had ~88k packets; HotSpot active hosts showed large byte counters to the router (`10.50.32.1:53`, `:853`) but no general internet forward traffic. Router itself could ping `8.8.8.8` and `1.1.1.1` with 0% loss.

## Change applied (additive only)

Backup saved first: `before-hs-wan-allow-50013-2026-12-14`.

Added filter rule (ID `*38`), inserted before the final drop:

```routeros
/ip/firewall/filter/add \
  chain=forward action=accept \
  in-interface-list=HS-TTL-HOTSPOT out-interface-list=WAN \
  place-before=*12 \
  comment="Allow-HotSpot-clients-to-WAN-50013"
```

No existing rule was edited or removed. No reboot. PPPoE untouched (no PPPoE server/active found). Walled-garden entry `*torongo.app` was left as-is (device-mode reports it inactivated).

## Verification after change

| Check | Result |
|---|---|
| New rule `*38` counter | `29 pkts / 9,836 B` immediately after apply → `121 pkts / 30,203 B` at follow-up |
| NAT `masquerade hotspot network` (`*4`) | `20 → 23` packets, source `10.50.0.0/17` |
| `Drop other forward` (`*12`) | still present, still last active drop; not removed |
| Unauthenticated HotSpot reject rules | unchanged (`hs-unauth` rejects still active) |
| `Torongo-VPN` SSTP client | `running=true`, `disabled=false`, connected to `vpn.torongo.app:443` |
| API access on port `50013` | still working |
| HotSpot servers 3/4/5/6 | unchanged, all enabled |

Net effect: authenticated HotSpot clients on `ether3`–`ether6` can now reach WAN (`ether1`/`ether2`); SSTP/global remote access and all other firewall behaviour are unchanged.

## Rollback (only if needed)

```routeros
/ip/firewall/filter/remove *38
```

Or restore backup `before-hs-wan-allow-50013-2026-12-14`.

## Remaining observations (not changed)

- Duplicate static filter rules `*13`–`*19` sit after the active drop and have zero counters — harmless/dead.
- `wa-albashir` rules reference a deleted interface (`*10`) and are marked `invalid=true` — left untouched.
- `ip-of-dns-name=10.50.96.1` is set on all four HotSpot servers regardless of their subnet; DNS redirect still works, so not changed.
- Only `ether4` is currently cabled/running; the rule covers all four so it will also work when the others come up.
