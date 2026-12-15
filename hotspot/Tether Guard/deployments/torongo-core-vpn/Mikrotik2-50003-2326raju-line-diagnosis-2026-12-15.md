# Mikrotik2 (vpn.torongo.app:50003) — PPPoE user `2326raju` line failure diagnosis

Date: 2026-12-15 (Asia/Dhaka)
Mode: read-only live API checks. No configuration was changed.

## Confirmed evidence

- RouterOS 6.49.24; clock 18:17–18:18, dec/15/2026.
- `ether4` (uplink to OLT/switch): `running=true`, `disabled=false`, `link-downs=0`,
  last link-up `dec/15/2026 17:46:22`.
- `VLAN-102-PPPoE` (`vlan-id=102`, parent `ether4`): `running=true`, `disabled=false`,
  `invalid=false` (implicit), last link-up `dec/15/2026 17:46:22`.
  Traffic counters: `rx-packet=0`, `rx-byte=0`, `tx-packet=96`, `tx-byte=16992`
  (unchanged across two reads at 18:17 and 18:18).
- PPPoE server `vlan102`: `interface=VLAN-102-PPPoE`, `invalid=false`, `disabled=false`,
  `service-name=vlan102`, `default-profile=15Mbps`, `authentication=pap,chap,mschap1,mschap2`,
  `one-session-per-host=false`, `max-sessions=unlimited`.
- PPPoE secret `2326raju`: exists, `service=pppoe`, `profile=15Mbps`, `disabled=false`.
  Profile `15Mbps` has `local-address=10.102.0.1`, `remote-address=pppoe-vlan102-pool`,
  `address-list=pppoe-15M-users`, DNS `8.8.8.8,1.1.1.1`.
- Pool `pppoe-vlan102-pool` range `10.102.0.2-10.102.0.254`; address `10.102.0.1/24`
  on `VLAN-102-PPPoE`; no PPPoE pool exhaustion.
- `/ppp/active/print`: empty. No active PPPoE session of any user.
- `/log/print` (full memory buffer): no PPPoE discovery, authentication or session
  events at all — neither for `2326raju` nor for any other PPPoE user.
  Logging config has default `info`, `error`, `warning`, `critical` to memory,
  so PPPoE info events would have been recorded.
- Recent admin activity from WinBox: `2326raju` was changed at 18:06:48, removed at
  18:08:40, re-added at 18:09:12; PPPoE server changed at 18:10:04. No client
  attempt appears after that either.
- Router WAN uplink: PPPoE client `pppoe-out1` over `ether1` is `running=true`,
  with default route via `pppoe-out1`. The PCQ upload parent/mark is `pppoe-out1`
  (correct for this topology) and all 16 queue-tree counters are still 0 because
  no PPPoE server session has ever come up.
- No bridge exists; `ether4` is a standalone port. No firewall drop rule targets
  VLAN 102 or `10.102.0.0/24` (IP firewall does not inspect PPPoE discovery frames
  anyway).

## Conclusion

Router-side PPPoE server, profile, pool and user account are configured and valid.
The failure happens before discovery/authentication: the router has received
**zero** frames on VLAN 102 and logged **zero** PPPoE events. Therefore the
client's PPPoE frames are not reaching `ether4` tagged with VLAN ID 102.

Most likely causes (in order):
1. Client is connected to a switch/OLT port that is not tagged/member of VLAN 102.
2. Client device/dialer is not sending VLAN 102 tags (wrong port/VLAN setting on CPE).
3. Client tried before the account was re-created at 18:09 and has not retried since.

## Next steps (no changes applied yet)

1. Ask the subscriber to retry PPPoE dial now (after 18:10:04) and note the exact
   error shown on the client.
2. Confirm from the OLT/switch side that the subscriber port is tagged VLAN 102 and
   that the trunk toward router `ether4` carries VLAN 102 (tagged).
3. If the retry still fails, with user approval and after a named backup, add
   temporary `pppoe,debug` logging to memory and watch for PADI/PADO, or run a
   short packet capture on `ether4` to confirm whether tagged frames arrive.
4. Once a session connects, verify `/ppp/active`, dynamic address-list member
   `pppoe-15M-users`, mangle mark `pppoe-up-15M` / `pppoe-down-15M` and the
   `pcq-tree-*-15M` counters.

## Rollback

None needed — no router configuration was modified during this diagnosis.
