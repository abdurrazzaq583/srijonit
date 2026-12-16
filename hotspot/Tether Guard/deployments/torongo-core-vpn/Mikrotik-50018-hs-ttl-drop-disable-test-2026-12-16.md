# Mikrotik (vpn.torongo.app:50018) — HS-TTL DROP temporary disable test (Option 1)

Date: 2026-12-16, Asia/Dhaka
Operator: OpenCode (live, additive-only; no PPPoE/SSTP/HotSpot profile/NAT/radius/pool changed)

## Context (confirmed)
- Complaint: “সব HotSpot user net slow পাচ্ছে” (after earlier 50018 work).
- Earlier 50018 changes (from history): HS-TTL deployed (backup `before-ttlguard`) and `hs-pool-4` expanded (backup `before-pool-expand-50018-2026-12-15.backup`). Pool expansion does not cause slowness.
- Pre-change evidence (2026-12-16 15:07:58): `ip/firewall/mangle` rule `*8` `comment="HS-TTL: DROP tethered"`, `chain=prerouting action=drop in-interface-list=HS-TTL-HOTSPOT` had `packets=8,424,272 bytes=1,027,872,595` and was increasing — i.e. heavy drops of non-64/128/1/255 TTL traffic from HotSpot interfaces (`VLAN-1012-Hotspot`, `ether4-hot-Router`).
- Router health (no overload): RB450Gx4 ROS 7.23.7, uptime ~1w3d20h47m, CPU ~36%, free-mem ~945MB.

## Backup
- Attempted named backup before change: `before-hs-ttl-drop-disable-50018-2026-12-16` (`/system/backup/save` returned OK at 15:19:43 session attempt; subsequent `/file/print` verification timed out due to unstable API reads — see “Limitations”).
- Prior backups already present from earlier work: `before-ttlguard`, `before-pool-expand-50018-2026-12-15.backup`.

## Change applied (Option 1, temporary test)
- **Only change:** disabled mangle rule `*8` (`HS-TTL: DROP tethered`).
  - Command: `/ip/firewall/mangle/set =.id=*8 =disabled=yes`
  - Apply result: `FAILED_JOBS=0 TOTAL_JOBS=3` (set + verify print + clock).
  - Verify (15:38:10): `*8 ... action=drop in-interface-list=HS-TTL-HOTSPOT ... disabled=true comment=HS-TTL: DROP tethered` (bytes=1,101,034,403 packets=9,224,819 at disable time).
- 20-minute observation window completed (waited until ~16:05:29). No further config changes made during window.

## Post-20-minute verification (16:05:29)
- `*8` still `disabled=true`; counters unchanged: `bytes=1,101,034,403 packets=9,224,819` (confirms no drops by this rule while disabled).
- Router still healthy: CPU 39%, free-mem ~944MB, uptime continued (no reboot).

## Interpretation
- **Confirmed:** HS-TTL DROP rule was dropping a very large volume of HotSpot traffic (non-allowed TTL). Disabling it stops those drops immediately.
- **Not yet confirmed by user feedback in this session:** whether “সব user slow” complaint is fully resolved. The rule being disabled means tether-guard TTL enforcement is OFF for HotSpot interfaces right now.
- If users report speed is OK now → HS-TTL drop was the cause (likely legit traffic arriving with TTL 63/127/… e.g. client-side NAT/router/phone hotspot, or TTL-manipulated path). Next step would be Option 3 (policy decision): either keep disabled, or rework rule to allow needed TTLs (weakens tether guard) / narrow scope / log-first.
- If still slow after 20 min → proceed to Option 2 (log/diagnose other causes: MSS/PMTU, queue type `default-small` pfifo-10, upstream, per-user RADIUS rate, etc.) then Option 3 as needed.

## Rollback (if needed)
- Re-enable the rule (restores tether-guard):
  `/ip/firewall/mangle/set =.id=*8 =disabled=no`
- Or restore backup `before-hs-ttl-drop-disable-50018-2026-12-16` / `before-ttlguard` via RouterOS backup restore (user decision; causes service impact/reboot as per ROS restore behavior).

## Limitations
- RouterOS API connection was intermittently unstable/timing out during this session (several read/backup-verify commands timed out), but the disable command + post-checks that completed show the intended state (`*8 disabled=true`).
- No per-user before/after throughput test was possible from here; user-side confirmation is required.
