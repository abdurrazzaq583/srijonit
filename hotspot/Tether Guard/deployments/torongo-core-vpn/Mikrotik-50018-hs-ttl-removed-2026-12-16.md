# Mikrotik (vpn.torongo.app:50018) — HS-TTL fully removed / pre-HS-TTL state restored (user requested) 2026-12-16

Date: 2026-12-16, Asia/Dhaka
Router: vpn.torongo.app:50018 (alaminhossan), ROS 7.23.7 RB450Gx4

## User request
Remove all HS-TTL/Tether Guard rules added earlier and return router to the state before those HS-TTL changes (as much as safely possible).

## Backup
- /system/backup/save name=before-hs-ttl-remove-50018-2026-12-16 was issued at 17:20:10 (command sent). API timed out during/after save and /file/print verification repeatedly timed out, so backup file presence could NOT be confirmed by API.
- Prior backups exist: efore-hs-ttl-drop-disable-50018-2026-12-16 (save OK earlier, verify timed out), efore-ttlguard, efore-pool-expand-50018-2026-12-15.backup.

## Removed (confirmed)
Removed HS-TTL objects that were added by the 2025-12-15 deployment:
- /ip/firewall/mangle rules removed: *3 HS-TTL: DHCP allow, *4 HS-TTL: ttl64 allow, *5 HS-TTL: ttl128 allow, *6 HS-TTL: ttl1 allow, *7 HS-TTL: ttl255 allow, *8 HS-TTL: DROP tethered.
- /interface/list/member removed: *8 VLAN-1012-Hotspot in HS-TTL-HOTSPOT, *9 ether4-hot-Router in HS-TTL-HOTSPOT.
- /interface/list removed: *2000012 HS-TTL-HOTSPOT.

## Restored to pre-HS-TTL behavior (confirmed)
- Pre-HS-TTL mangle rule *2 (Fix PMTU/MSS Blackhole for  TLS, change-mss 1360) was set back to **disabled** (this matches the pre-HS-TTL deployment record where *2 was disabled/0 packets). Note: it was temporarily enabled during troubleshooting earlier today; user requested return to earlier state.
- No HS-TTL mangle rules remain. /ip/firewall/mangle/print shows only *2 (disabled).
- No HS-TTL-HOTSPOT interface list/member remains.
- HS-TTL-BLOCKED address-list had no entries (not used).

## Not changed (intentional / out of scope)
- No PPPoE, SSTP, NAT, DNS, HotSpot server/profile, RADIUS, queue type/profile, pool, filter rules, or user sessions changed.
- hs-pool-4 expansion from 2026-12-15 was NOT reverted (separate approved change; reverting would risk pool exhaustion). If you want it reverted too, confirm explicitly.
- No reboot.

## Verify (17:23:38)
- FAILED_JOBS=0 TOTAL_JOBS=15 for removal+verify batch.
- Only mangle rule present: *2 disabled.
- HS-TTL interface list/members absent.
