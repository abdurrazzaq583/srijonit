# Mikrotik (vpn.torongo.app:50018) — speed-fix changes (user requested) 2026-12-16

Date: 2026-12-16, Asia/Dhaka
Router: vpn.torongo.app:50018 (alaminhossan), ROS 7.23.7 RB450Gx4

## Backup
- /system/backup/save name=before-speed-fix-50018-2026-12-16 issued at 17:34:07 (command sent). RouterOS API timed out around backup/verification; backup file presence NOT confirmed by API.
- Earlier backups: before-hs-ttl-remove-50018-2026-12-16 (save issued, verify timeout), before-hs-ttl-drop-disable-50018-2026-12-16 (save OK, verify timeout), before-ttlguard, before-pool-expand-50018-2026-12-15.backup.

## Changes applied (confirmed)
1. Enabled MSS clamp rule (was disabled, preexisting rule):
   - /ip/firewall/mangle *2 Fix PMTU/MSS Blackhole for  TLS ction=change-mss new-mss=1360 passthrough=yes tcp-flags=syn protocol=tcp tcp-mss=1361-65535 chain=forward => **disabled=no** (active, counters increasing).
2. Changed HotSpot user profile queue type to reduce queue bottleneck:
   - /ip/hotspot/user/profile default (*0) queue-type changed default-small (pfifo limit 10) -> **default** (pfifo limit 50).

## Not applied / not possible
- Attempted /ip/hotspot/profile set .id=*1 use-framed-as-classless=no but RouterOS 7.23.7 returned unknown parameter use-framed-as-classless (param not present). No change.

## Current relevant state (confirmed)
- HS-TTL/Tether Guard mangle/list: absent (removed earlier today).
- Only mangle rule: *2 enabled.
- HotSpot user profile default: queue-type=default, no rate-limit.
- Dynamic queue for test user D8:45:67:FF:12:95 not present at verification time (user may have reconnected); prior check showed 90M/90M and 0/0 drops.

## Rollback
- /ip/firewall/mangle/set =.id=*2 =disabled=yes
- /ip/hotspot/user/profile/set =.id=*0 =queue-type=default-small

## Safety note
- Did NOT remove HotSpot/NAT/filter dynamic rules needed for login/NAT; removing those would break service.
- No PPPoE/SSTP/RADIUS/DNS/pool/filter/NAT rules changed.
