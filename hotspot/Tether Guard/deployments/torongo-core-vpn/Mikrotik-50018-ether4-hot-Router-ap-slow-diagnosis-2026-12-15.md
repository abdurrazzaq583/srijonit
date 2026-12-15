# Mikrotik (vpn.torongo.app:50018) — `ether4-hot-Router` / `hs-pool-4` AP users slow

Date: 2026-12-15, 18:35–18:40 Asia/Dhaka
Mode: read-only live API checks + non-configuring ping/rate samples. No configuration changed.

## Confirmed evidence

### Router / link health
- ROS 7.23.7, RB450Gx4, 4 CPU, 1 GB RAM. CPU load sampled 3%, then 24–31%.
  Free memory ~952 MB. No memory/HDD pressure.
- `ether4-hot-Router`: `running=true`, `disabled=false`, `auto-negotiation=true`,
  advertise includes 1G-baseT-full, last link-up 15:55:24, `link-downs=2`.
  `rx-error=0`, `tx-error=0`, `rx-drop=0`, `tx-drop=0`, `tx-queue-drop=0`,
  `rx-fcs-error=0`, `tx-collision=0`, `tx-underrun=0`.
  No physical-layer fault or interface drop found on this port.

### HotSpot / pool / users
- HotSpot server `hs-ether4-hot-Router`: `interface=ether4-hot-Router`,
  `address-pool=hs-pool-4`, `profile=default`, `invalid=false`, `disabled=false`,
  `addresses-per-mac=20`, `proxy-status=running`.
- `hs-pool-4`: `192.168.80.2-192.168.83.254`, `total=1021`, `used=404`,
  `available=617`. No pool exhaustion.
- ~13 active sessions on this server, addresses `192.168.80.x` / `192.168.81.x`,
  **distinct client MACs** (e.g. `6E:E7:A3:C1:6E:BD`, `1E:80:F5:54:2E:19`,
  `DA:D8:D1:9C:1D:A3`, `B2:68:FF:15:51:3C`, `4C:63:71:49:8C:4D`, ...).
  Multiple distinct MACs/IPs indicate the AP router is most likely behaving as a
  transparent AP/bridge, not doing NAT for all clients (a NAT router would present
  one MAC and one IP to HotSpot).
- Dynamic HotSpot queues for these users: `limit-at/max-limit=90M/90M`,
  `queue=default-small/default-small`, `dropped=0/0`. `default-small` is
  `pfifo-limit=10`. No RADIUS-side low cap visible at this moment (90M shown).

### Firewall / HS-TTL
- `HS-TTL-HOTSPOT` interface-list contains `VLAN-1012-Hotspot` and
  `ether4-hot-Router`. HS-TTL prerouting rules apply to this AP port.
- HS-TTL mangle drop rule `*8` (`in-interface-list=HS-TTL-HOTSPOT`, `action=drop`)
  counters: 4,480,803 packets / 485,024,117 bytes at 18:35, increasing to
  4,507,281 packets / 487,297,247 bytes at ~18:37 (+26,478 packets in ~2 min,
  ~220 pps). Allowed TTLs are 64, 128, 1, 255. Any packet arriving with another
  TTL (e.g. 63 from a NATing router) is dropped.
- MSS-clamp mangle rule `*2` (`new-mss=1360`, tcp SYN, `1361-65535`) is
  **disabled**, counters 0.
- NAT: generic `chain=srcnat action=masquerade` (no src-address) is active and
  covers all HotSpot ranges. A second rule only covers `192.168.80.0/24` even
  though the pool is now `/22`; this is redundant but not blocking because the
  generic masquerade handles `192.168.81.x/82.x/83.x` too.

### WAN / upstream sample
- WAN is PPPoE client `PPPoE Client-1` over `ether1`, MTU/actual-mtu **1480**,
  `running=true`, default route active.
- 12-second counter sample: WAN download ~98 Mbps, upload ~7.4 Mbps; during the
  same window `ether4-hot-Router` carried only ~0.56 Mbps down / ~0.09 Mbps up
  (light load at that moment, so WAN saturation was not observed).
- DF ping from the router: `8.8.8.8` size 1472 → 2/3 replies (33% loss),
  size 1452 → 2/3 replies, small ping `1.1.1.1` → 2/3 replies. ICMP loss ~33%
  may be upstream rate-limiting or real loss; not conclusive for TCP.

## Assessment

No single confirmed MikroTik setting explains slowness on **both** 2.4G and 5G.
Both bands sharing the same uplink/router policy points toward a common cause
rather than Wi-Fi radio configuration.

Plausible router-side contributors (not yet proven):
1. **HS-TTL drop rule** applies to `ether4-hot-Router` and is actively dropping
   packets with non-standard TTL. If the AP router is in NAT/router mode rather
   than pure AP/bridge mode, client packets arrive with TTL 63 and are dropped.
   Current evidence (many distinct client MACs/IPs) suggests bridge mode, so this
   is conditional, not confirmed.
2. **MSS clamp disabled** with PPPoE WAN MTU 1480. If upstream drops fragments or
   PMTU blackholes occur, TCP can become slow. DF pings succeeded intermittently,
   so this is possible but not proven.
3. **Dynamic queue type `default-small` (pfifo-limit=10)** with 90M cap. No drops
   at sample time, but it can contribute under many concurrent flows.
4. Upstream packet loss (~33% ICMP) exists, independent of the AP.

## Recommended next steps (no changes applied)

1. Confirm AP router is in **Access Point / Bridge mode**: DHCP server off, only
   its LAN port connected to `ether4-hot-Router`, WAN/Internet port unused,
   clients receive `192.168.80.x` from MikroTik HotSpot (already observed).
2. Test one laptop wired directly to `ether4-hot-Router` (bypassing the AP) and
   run the same speed/latency test. If direct is fast → AP/Wi-Fi side; if direct is
   slow → router/upstream side.
3. If router-side is suspected, with explicit user approval and a named backup,
   test **one change at a time**:
   - add a temporary HS-TTL log rule for `ether4-hot-Router` to observe TTL values; or
   - enable the existing MSS clamp rule (prefer `new-mss=1440` for PPPoE MTU 1480,
     or the existing 1360 if a tunnel requires it); or
   - change HotSpot dynamic queue type from `default-small` to `default` /
     `hotspot-default`.
4. Re-check HS-TTL `*8` drop counters, queue drops and WAN loss after any change.

## Rollback

No router configuration was modified during this diagnosis.
