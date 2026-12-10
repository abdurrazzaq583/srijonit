# 50006 Hotspot — "1 min fast then slow": MikroTik config verdict (read-only audit)

Router: `Mikroitk_Zim-335c6211-daf5-4651-9f43-d001ffd7c44b` RB1100AHx2, RouterOS 6.49.24
Access: `vpn.torongo.app:50014` (API), user `Torongo@2026`
Time of audit: 2026-12-10 ~15:30-15:45 +06
**No config was changed. Read-only (`print`, `ping`, `monitor-traffic`) only.**

## 1. Question asked

> "MikroTik configure e kono problem ache ki jar jonno user ra net slow pacce?"

Reported symptom: newly connected hotspot user gets very fast internet for ~1 minute, then
YouTube/Facebook become slow or stop; disconnect + reconnect gives fast internet again, then slow again.

## 2. What is definitively NOT the cause (checked live)

| Check | Result |
|---|---|
| Global rate-limit in hotspot profile `hsprof1` | `rate-limit=""` (none) |
| Local hotspot user profiles with limits | none (no local hotspot users at all; all RADIUS) |
| Queue tree / PCQ / global shaper | **none exists** (`/queue tree` empty) |
| Mangle rules other than HS-TTL | none (no bandwidth mark / policy routing left) |
| HS-TTL block list (`HS-TTL-BLOCKED`) | **empty**; rule "mark tethered" counter = **1 packet ever**; DROP rule counter = **0** |
| WAN latency/loss | gw 172.30.30.9 = 3-4 ms; 8.8.8.8 = 26-27 ms, 0 % loss; 1400-byte DF ping OK (no MTU blackhole) |
| WAN utilisation at sample | `P2P_Dhaka` tx 187 kbps / rx 30 kbps (near idle) |
| CPU / RAM / disk | CPU 1-4 % (2 cores), free RAM ~1.5 GB |
| ether13 wire errors | rx-fcs-error 0, rx-align-error 0, rx-overflow 0, tx-collision 0 |
| DHCP pool | `hs-pool-15` = 10.5.50.2-254 (253 addr), lease 1h, ~54 leases -> no exhaustion |
| ARP conflicts | none (`invalid=false` for all 10.5.50.x) |

So: no "one broken setting" that throttles every user, and the tether rule is **not** firing
right now (it works as designed; when it fires it drops traffic entirely for 5 minutes).

## 3. Real config/topology problems found (ranked)

### 3.1 ether13 is 100 Mbps and carries BOTH the WAN and the hotspot (oversubscription, no aggregate shaping)

```
/interface vlan:  P2P_Dhaka -> ether13  vlan-id 3901   (WAN)
                  hs_vlan   -> ether13  vlan-id 600    (hotspot / APs)
/interface ethernet: ether13  speed=100Mbps full-duplex, link-downs=4
```
* Everything (upstream ISP + all hotspot clients) crosses **one 100 Mbps copper port**,
  usable ceiling ~94 Mbps.
* Each authenticated user gets **30M/30M** from RADIUS. 4 simultaneous users = 120 Mbps demand
  on a 94 Mbps path. There is **no PCQ / queue-tree total shaper**, so whoever bursts first wins
  and everybody else collapses. This is exactly the "first minute fast (alone), then slow
  (someone else starts)" pattern.
* `link-downs=4` on ether13 since boot -> cable/port/SFP quality should be verified; if the port
  can negotiate 1 Gbps it is currently pinned to 100 Mbps.

### 3.2 Per-user dynamic queue uses `default-small` (plain pfifo 50 packets, no burst) -> tail-drop -> TCP collapse

Measured for the complaining user `01303996065`:
```
<hotspot-01303996065>  target 10.5.50.5/32
limit-at=30M/30M  max-limit=30M/30M  burst=0/0  bucket-size=0.1
queue = default-small/default-small      (kind=pfifo, pfifo-limit=50 packets)
total: bytes 6682030/151677692   packets 25258/123499   dropped 0/5135
```
* Downlink drops **5,135 of 123,499 packets = 4.2 % loss**, dropped by the queue itself.
* At 26 ms RTT, 4 % random loss limits a single TCP stream to roughly 1-2 Mbps even though the
  queue allows 30 Mbps. That is perceived as "slow YouTube/Facebook, spinner, pages half-load".
* `default-small` with a 50-packet buffer (about 20 ms at 30 Mbps) has **no AQM** - pure tail drop.
  Correct choice for hotspot per-user queues is SFQ/PCQ (`hotspot-default`, `pcq-download-default`,
  `pcq-upload-default`), not `default-small`.
* 30M/30M is applied to **every** active user (`01904498231`, `01720807848`, `01779059510`,
  `01642529252`, `01303996065` all 30M/30M) -> verify in RADIUS/billing that 30M is the sold
  package and not a fallback/default profile. If a customer bought more, the cap is the reason.

### 3.3 HS-TTL anti-tether rule (by design, but over-broad)

```
prerouting in-interface=hs_vlan  -> jump HS-TTL-CHECK
  return  ttl=64   (605,106 pkts)
  return  ttl=128, ttl=1, ttl=255
  add-src-to-address-list HS-TTL-BLOCKED timeout=5m   (1 pkt ever)
forward  src-address-list=HS-TTL-BLOCKED in-interface=hs_vlan -> drop   (0 pkts)
```
* Purpose is correct (stop one account sharing to other devices).
* Behaviour when it fires = **complete 5-minute block**, not "slow"; currently nothing is blocked.
* Risk: the allow-list is only `64/128/1/255`. Any legitimate client traffic with another TTL
  (63, 62, ... e.g. phone hotspot off/second NAT, some VPN/CLAT/464XLAT paths) is blocked even
  though the user is not really sharing. Worth widening or matching on MAC/`addresses-per-mac`
  instead of raw TTL if false positives show up.

### 3.4 Secondary / minor

* `keepalive-timeout=none`, `idle-timeout=1h`, `addresses-per-mac=5`: dead sessions linger up to
  1 h; a stale session can hold a slot and confuse re-login.
* Two SSTP tunnels still up with the same local IP `10.10.0.15` (`bw50` + `Torongo-Remote-VPN`);
  management only, does not shape user traffic.
* No MSS/MTU clamp rule - not needed here (MTU 1500 end to end, 1400 DF ping OK).

## 4. What the router cannot see (and is the most likely remaining cause)

`/interface wireless` = **empty** - the router has no radio. All APs are external, reached over
`ether13` (neighbour `CMMHG003HTR01_CMMHG04`, 10.43.125.131). Therefore:

* client signal / CCQ / tx-retries / per-client tx-rate (the classic "associates fast, rate-control
  drops to low MCS after ~1 min under interference") is invisible to MikroTik and must be checked
  **on the AP**;
* router -> client ping to `10.5.50.5` returned 15/15 timeouts (phone did not answer ICMP), so
  air-link latency could not be measured from the router.

## 5. Recommended actions (need on-router backup + explicit confirmation)

1. Verify in RADIUS/billing that 30M/30M is the sold package (biggest single suspect for "slow"
   compared to what the customer expects).
2. Change per-user queue type away from `default-small` to SFQ/PCQ so bursts stop tail-dropping:
   - either in the RADIUS reply `Mikrotik-Rate-Limit` (append `hotspot-default/hotspot-default`
     or `pcq-download-default/pcq-upload-default`),
   - or add a PCQ queue tree and let it own the shaping.
3. Add an aggregate shaper for the hotspot so 4 users cannot oversubscribe the 100 Mbps ether13
   (e.g. queue tree on `hs_vlan`, total 90M, PCQ per dst-address).
4. Check ether13 physically: force/verify 1 Gbps, replace patch cable if it keeps sitting at 100 Mbps
   (link-downs=4).
5. On the AP side: per-client CCQ / signal / retries / tx-rate for the complaining phone during the
   slow period; check AP uplink is 1 Gbps and not half-duplex.
6. If HS-TTL false positives appear (`HS-TTL-BLOCKED` contains a non-sharing user), widen the
   allow-list or switch detection from TTL to MAC-count based.

## 6. Reproduction commands (run while the user is slow)

```rsc
/ip firewall address-list print where list=HS-TTL-BLOCKED
/ip hotspot active print detail where user="01303996065"
/queue simple print stats where name~"01303996065"
/interface monitor-traffic ether13 once
/interface monitor-traffic P2P_Dhaka once
/tool torch interface=ether13 src-address=10.5.50.5
/log print where topics~"hotspot|radius|interface"
```

No configuration change was made during this audit.
