# Mikroitk-50018 hs-pool-4 /22 expansion (2026-12-15)

## Scope
- Target: vpn.torongo.app:50018 (RouterOS 7.23.7, identity Mikroitk-8c681125-38e2-4034-8bd2-d8dd1b8bc58a)
- Requested by user: "192.168.80.1/22 address eta dici tahole pool network er o ip bariay daw" then "50018 এ apply"
- Scope only: ether4-hot-Router / dhcp2 / hs-pool-4 / hs-ether4-hot-Router network. No PPPoE/SSTP/VLAN-1012 hotspot1/firewall/mangle/nat/user/profile changes. No reboot.

## Problem (confirmed, read-only before change)
- Clock: 2026-12-15 14:18:22 Asia/Dhaka.
- hs-pool-4 (ether4-hot-Router, dhcp2, hs-ether4-hot-Router): ranges 192.168.80.2-192.168.80.254, total=253, used=253, available=0 (full).
- /ip address: 192.168.80.1/24 on ether4-hot-Router (*2C4).
- /ip dhcp-server network: 192.168.80.0/24 gateway 192.168.80.1 (*2).
- dhcp2: ether4-hot-Router, lease-time=3d, address-pool=hs-pool-4, running/valid. Lease records observed: 566 total, 283 bound (stale records exist); pool-used entries 253, all owner=DHCP.
- Symptom/log: "failed to get IP address for host FA:53:49:48:27:02/192.168.80.129: pool empty (6)" and "dhcp2: failed to give out IP address: pool <hs-pool-4> is empty".
- Root cause: /24 capacity exhaustion (253 usable IPs fully allocated).

## Backup
- /system backup save name=before-pool-expand-50018-2026-12-15
- Result: OK (FAILED_JOBS=0). Backup file present: before-pool-expand-50018-2026-12-15.backup (384372 bytes, 2026-12-15 14:53:52).

## Applied changes (exact)
1. /ip address set =.id=*2C4 =address=192.168.80.1/22  (was 192.168.80.1/24, interface ether4-hot-Router)
2. /ip pool set =.id=*A =ranges=192.168.80.2-192.168.83.254  (name hs-pool-4; was 192.168.80.2-192.168.80.254)
3. /ip dhcp-server network set =.id=*2 =address=192.168.80.0/22  (gateway/DNS unchanged: 192.168.80.1, 8.8.8.8,1.1.1.1)

Apply result: FAILED_JOBS=0 TOTAL_JOBS=3.

## Post-change verification (confirmed)
- /ip address (*2C4): 192.168.80.1/22 network=192.168.80.0 interface=ether4-hot-Router invalid=false disabled=false.
- /ip pool hs-pool-4 (*A): ranges=192.168.80.2-192.168.83.254 total=1021 used=254 available=767.
- /ip dhcp-server network (*2): 192.168.80.0/22 gateway=192.168.80.1 dns-server=8.8.8.8,1.1.1.1 comment="hotspot network".
- /ip dhcp-server dhcp2: interface=ether4-hot-Router address-pool=hs-pool-4 lease-time=3d invalid=false disabled=false.
- /ip hotspot hs-ether4-hot-Router: address-pool=hs-pool-4 profile=default addresses-per-mac=20 invalid=false disabled=false.
- HotSpot active (hs-ether4-hot-Router): 9 sessions (sample shows authorized/radius users active).
- HotSpot host (hs-ether4-hot-Router): 13 hosts. Includes previously-failing MAC FA:53:49:48:27:02 present as host (192.168.80.129, to-address 192.168.80.255, authorized=false, DHCP=false) — pool exhaustion no longer blocking; client-side/RADIUS/login state is separate.
- Pool-used now includes 192.168.80.255 owner=hotspot info=FA:53:49:48:27:02 (new allocation after expansion).
- hotspot1/VLAN-1012/hs-pool-19, PPPoE, SSTP, firewall/mangle/nat: not touched.

## Notes / residual risk
- Old dhcp2 lease records (566) remain; stale leases may consume entries until expiry/cleanup. Pool now has ample space (767 available). Lease cleanup not performed (needs separate confirmation).
- Existing clients in 192.168.80.0/24 remain valid inside 192.168.80.0/22 (superset). Gateway unchanged.
- No secrets/passwords stored in this report.

## Rollback (if needed)
- Restore backup: /system backup load name=before-pool-expand-50018-2026-12-15 (causes reboot on restore) OR manually revert:
  - /ip address set =.id=*2C4 =address=192.168.80.1/24
  - /ip pool set =.id=*A =ranges=192.168.80.2-192.168.80.254
  - /ip dhcp-server network set =.id=*2 =address=192.168.80.0/24
