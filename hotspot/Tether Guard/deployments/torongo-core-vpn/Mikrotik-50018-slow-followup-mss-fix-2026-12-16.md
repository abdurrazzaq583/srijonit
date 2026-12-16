# Mikrotik (vpn.torongo.app:50018) — HotSpot slow follow-up (Option 1 result + MSS fix) 2026-12-16

Date: 2026-12-16, Asia/Dhaka
Router: vpn.torongo.app:50018 (alaminhossan), ROS 7.23.7 RB450Gx4

## Option 1 result (confirmed)
- ip/firewall/mangle rule *8 (HS-TTL: DROP tethered, in-interface-list=HS-TTL-HOTSPOT) was disabled at 15:38:10 and remained disabled after 20 min (16:05:29). Counters did not increase while disabled.
- User reported: slow still not fixed after 20 min. => HS-TTL drop was not the cause (or not sole cause).

## Option 2 (diagnostic) - adapted
- Original Option 2 (log TTL drops) was not useful because *8 was already disabled and slowness remained.
- Live diagnostic (read-only) found:
  - PPPoE Client-1 running, actual-mtu=1480, no tx-drop issue.
  - CPU/mem normal (~39%, ~944MB free).
  - Dynamic HotSpot queues 90M/90M, default-small pfifo-limit=10; most dropped 0/0.
  - ip/firewall/mangle rule *2 comment="Fix PMTU/MSS Blackhole for  TLS" was **disabled** (
ew-mss=1360, tcp syn, tcp-mss=1361-65535, forward) with 0 packets. This is a likely PMTU/MSS blackhole contributor for HTTPS/TLS over PPPoE MTU 1480 (symptom can appear as “slow/loading”). Preexisting; not changed by my earlier work.

## Option 3 / fix applied (additive, reversible)
- Backup attempted before mangle change: /system/backup/save name=before-mss-enable-50018-2026-12-16 (command issued; API timed out during/after save and /file/print verification repeatedly timed out, so backup file presence could NOT be confirmed by API). Earlier confirmed backups exist: efore-hs-ttl-drop-disable-50018-2026-12-16 (save returned OK earlier, file verify timed out), efore-ttlguard, efore-pool-expand-50018-2026-12-15.backup.
- Change (only this): enabled existing mangle rule *2.
  - /ip/firewall/mangle/set =.id=*2 =disabled=no (FAILED_JOBS=0)
  - Verify 16:55:50/16:57:17: *2 ... action=change-mss new-mss=1360 ... tcp-mss=1361-65535 disabled=false and counters increasing (packets 2 -> 3062).

## Current state (confirmed 16:57:17)
- *2 MSS clamp: **enabled** (active, counting).
- *8 HS-TTL DROP: **disabled** (still off; counters unchanged).

## Rollback
- Disable MSS clamp again: /ip/firewall/mangle/set =.id=*2 =disabled=yes
- Re-enable HS-TTL drop: /ip/firewall/mangle/set =.id=*8 =disabled=no

## Notes / limits
- No PPPoE, SSTP, NAT, DNS, HotSpot profile, RADIUS, queue type/profile, pool changes made.
- API was intermittently timing out; backup file verification could not be completed.
- User-side speed confirmation still required.
