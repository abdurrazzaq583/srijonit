# 50031 — MikroTik-side Fix Applied + Outstanding Items

**Date:** 2026-12-31  
**Device:** RB4011iGS+, ROS 7.25.3 (`vpn.torongo.app:50031`)  
**User authorization:** MikroTik side fix korar onumoti deya hoyeche; CPE / P2P radio / web link user nije korben.

---

## 1. Applied on MikroTik (backup → change → verify)

**Backup taken first:** `before-pppoe-hs-bypass-20261231.backup` (48,111 bytes, 2026-12-31 12:41:33).

| # | Change | Before | After |
|---|---|---|---|
| 1 | `/ip hotspot ip-binding` PPPoE subnet bypass | **Empty** (previous `30.30.30.1 → 30.30.30.254` `type=bypassed` had disappeared) | `*3 address=30.30.30.1 to-address=30.30.30.254 server=HOTSPOT type=bypassed bypassed=true` |

**Verified healthy, no change needed:**
- PPPoE Server `PPPOE SERVER` on `LAN bridge 3-10`, `authentication=pap,chap,mschap1,mschap2`, `default-profile=100MB`, `disabled=false`.
- Pool `PPOE POOL` = `30.30.30.2-30.30.30.254`, `used=1`; Profiles `50MB/100MB/200MB/300MB/500MB`: `local-address=30.30.30.1`, DNS `8.8.8.8,1.1.1.1`, **`change-tcp-mss=default` (yes)** → MSS clamp already handled by PPP profile, no extra mangle rule added.
- NAT `*12` `masquerade src-address=30.30.30.0/24` + `*22` `out-interface-list=WAN` active.
- WAN `ether1 WAN` DHCP `192.168.100.29/24`, gateway `192.168.100.1`; `/ping 8.8.8.8` 0% loss ~7 ms.
- Live PPPoE session `amin` (`30.30.30.254`) has established connections with `seen-reply=true` via `reply-dst-address=192.168.100.29`.
- `HS-TTL-CHECK` left untouched (HotSpot-only, `in-interface=LAN bridge 3-10` prerouting jump; PPPoE dynamic interfaces do not pass through it).

---

## 2. Why the 4 reported users still have no internet (MikroTik cannot dial for them)

All secrets are `disabled=false` with valid profiles; **no active PPPoE sessions** for them:

| Username | Profile | Last logout | Reason | Caller MAC |
|---|---|---|---|---|
| `saiful` | `200MB` | 2026-12-30 18:32:35 | `hung-up` | `78:8C:B5:FC:DB:93` |
| `pakistani` | `200MB` | 2026-12-30 18:32:35 | `hung-up` | `DC:62:79:1B:0F:BD` |
| `sobuj` | `200MB` | 2026-12-30 18:32:41 | `hung-up` | `78:8C:B5:FC:C9:EA` |
| `max` | `200MB` | 2026-12-30 18:32:43 | `hung-up` | `8C:90:2D:AE:B0:2E` |
| `sobuj2` | `500MB` | never logged in | — | — |
| `sojib2` | **not present in `/ppp/secret`** | — | — | — |

Four accounts dropped within 8 seconds with `hung-up` (client/peer terminated), and none re-dialed. Router log buffer no longer covers `18:32` (overwritten by DHCP/HotSpot debug), so the triggering event must be checked on CPE / upstream L2 side.

---

## 3. User to do (cannot be done from MikroTik API access)

1. **`saiful`, `pakistani`, `max`, `sobuj` CPEs**: set WAN to **PPPoE** (service name `PPPOE SERVER` or blank), auto-redial ON, DHCP client OFF; use the credentials stored in `/ppp/secret`. `max`'s CPE (`8C:90:2D:AE:B0:2E`, ArcherC64) currently sits on HotSpot DHCP `20.20.20.179` instead of dialing PPPoE.
2. **4th user spelling**: decide whether the customer should use `sobuj`, `sobuj2`, or whether a new `sojib2` secret must be created (password/profile must be supplied by the user — do not guess or store credentials).
3. **Check the common `18:32:35–43` event**: CPE power/reboot, upstream switch/OLT port flap, or P2P radio uptime/log on that L2 segment. (A P2P WAN flap alone would not cause `hung-up` on locally terminated PPPoE sessions.)
4. **P2P web link (`192.168.100.1`)**: confirm its NAT/masquerade toward its own WAN is still enabled and no ACL is blocking `192.168.100.29`. No API/web credentials for that device were used here.
