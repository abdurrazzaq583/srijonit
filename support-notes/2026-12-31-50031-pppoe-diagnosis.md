# 50031 (`Room-42d1b7aa-6140-420d-9fb6-d47f58aba265`) — PPPoE Users No Internet Diagnosis

**Date:** 2026-12-31 (router clock: 2026-12-30 23:12 Asia/Muscat)  
**Device:** RB4011iGS+, RouterOS 7.25.3, API `vpn.torongo.app:50031`  
**Scope:** Read-only audit; **no configuration was changed**.  
**Reported users:** `saiful`, `pakistani`, `max`, `sojib2`

---

## 1. Executive summary

**Router-side PPPoE/WAN/NAT is healthy.** The 4 reported users have no internet because **there are currently zero active PPPoE sessions on the router** — the last three disconnected at `18:32:35–18:32:43` with reason `hung-up` (client/link side), and their CPEs are not re-dialing PPPoE. Additionally, **`sojib2` does not exist** in `/ppp/secret`; the saved account is **`sobuj2`** (never logged in).

---

## 2. Evidence

### WAN / Internet (OK)
- `ether1 WAN`: DHCP `192.168.100.29/24`, default route via `192.168.100.1` (`active=true`).
- `/ping 8.8.8.8`: **0% packet loss, ~7 ms**.
- NAT masquerade rules active for `20.20.20.0/24`, `30.30.30.0/24` (`7.5 MB / 33,738 packets` historical), and `out-interface-list=WAN`.

### PPPoE server / profiles / pool (OK)
- `/interface/pppoe-server/server`: `service-name=PPPOE SERVER`, `interface=LAN bridge 3-10`, `authentication=pap,chap,mschap1,mschap2`, `default-profile=100MB`, `disabled=false`.
- Profiles `50MB`/`100MB`/`200MB`/`300MB`/`500MB`: `local-address=30.30.30.1`, `remote-address=PPOE POOL`, `dns-server=8.8.8.8,1.1.1.1`.
- `/ip pool PPOE POOL` = `30.30.30.2-30.30.30.254`, **used=0** right now.
- `/ip hotspot ip-binding`: `address=30.30.30.1`, `to-address=30.30.30.254`, `type=bypassed` — PPPoE subnet intentionally bypasses HotSpot.
- `/ip firewall connection/print` still holds many established connections sourced from `30.30.30.249–254` (timeout 12–19 h remaining), proving PPPoE clients **did** have internet until roughly `18:32`.

### Active sessions and the 4 reported accounts
- `/ppp/active/print` = **empty**; `/interface/pppoe-server/print` shows `pppoe-in1 running=false` (no live sessions).

| Username | Profile | Last logout | Disconnect reason | Last caller-ID MAC | Note |
|---|---|---|---|---|---|
| `saiful` | `200MB` | `2026-12-30 18:32:35` | `hung-up` | `78:8C:B5:FC:DB:93` | Not connected now |
| `pakistani` | `200MB` | `2026-12-30 18:32:35` | `hung-up` | `DC:62:79:1B:0F:BD` | Not connected now |
| `max` | `200MB` | `2026-12-30 18:32:43` | `hung-up` | `8C:90:2D:AE:B0:2E` | Not connected now |
| `sojib2` | — | — | — | — | **Not found** in `/ppp/secret`; saved account is **`sobuj2`** (profile `500MB`, `last-logged-out=1970-01-01`, never logged in) |

- `hung-up` indicates the PPPoE client/peer terminated the session (not `login failed`, `keepalive-timeout`, or admin disconnect). All three dropped within 8 seconds, pointing to a client-side/upstream event or CPEs being switched off / falling back to DHCP.

### CPE currently sitting on HotSpot DHCP instead of PPPoE
- `max` caller MAC `8C:90:2D:AE:B0:2E` has a **bound DHCP lease `20.20.20.179`** (`host-name=ArcherC64`, `last-seen=20m36s`) on `dhcp1` / HotSpot `20.20.20.0/24`, and **no active PPPoE session**.
- ARP entries for the other caller MACs also appear under `20.20.20.x` and `192.168.100.x` (`status=stale`) on `LAN bridge 3-10`, showing the same physical link carries WAN and HotSpot LAN L2 traffic.

### Additional HotSpot-side blockers (if a CPE is in DHCP mode instead of PPPoE)
- HotSpot `HOTSPOT` on `LAN bridge 3-10` (`20.20.20.0/24`), RADIUS `35.154.245.13` + backups; recent logs are full of `login failed: User "<MAC>" was not found or is unauthorized`.
- `/ip firewall/mangle` `HS-TTL-CHECK` (jump on `in-interface=LAN bridge 3-10`) drops TTL other than 64/128/255/1 — `1,895,444 packets / 371 MB` dropped so far, which blocks tethered/router-behind-HotSpot traffic.

---

## 3. Recommended action (requires user confirmation — nothing changed yet)

1. On the 4 customer CPEs, set WAN encapsulation to **PPPoE**, username/password exactly as stored in `/ppp/secret` (do not hardcode passwords in tickets/files), service name `PPPOE SERVER` or blank, and re-connect.
2. Clarify the 4th user: create a `sojib2` PPPoE secret if that exact spelling is intended, or have the customer use the existing `sobuj2` account.
3. If these customers are supposed to get internet over **HotSpot DHCP** (not PPPoE), then their MAC/credentials must exist in the RADIUS system, and the `HS-TTL-CHECK` / HotSpot unauth policy must be reviewed for router-behind-HotSpot setups.
