# 50016 (sumon · RB4011iGS+) — SKYNET "DisabledSaved" / login fail / slow-net read-only check

- Date/time: 2026-12-17 12:36–12:42 router clock (Asia/Dubai, GMT+4) = 14:36–14:42 Dhaka
- Device: RB4011iGS+ · ROS 7.20.8 (long-term) · serial HMD0B4GJG9W · identity `Sumon-a1efcd3d-...`
- Type: read-only live API check; **no config change, no delete, no reboot**
- User report/screenshot: phone Wi-Fi list shows `SKYNET` with subtitle `DisabledSaved`; other visible SSIDs: `Auto`, `Not good`, `ISP1`, `DU--2G` etc.

## 1. Router health (confirmed live)

| Item | Value |
|---|---|
| Uptime | `2d18h3m` (at first sample) |
| CPU | `1%` (4 cores, 533 MHz) |
| Free memory | `957 MB / 1024 MB` |
| Free HDD | `504 MB / 512 MB`, `bad-blocks=0` |
| WAN | `ether1` running (`10.255.254.28/24`), gap link-downs 0 |
| VPN tunnels | SSTP `Torongo-VPN` running · WireGuard `wg-torongo` running |
| Device mode | `mode=home`, but `hotspot=true` so HotSpot is allowed |

⇒ Router is not overloaded or dead; tunnels are up.

## 2. HotSpot / AP side (confirmed live)

- HotSpot profile `default`: `dns-name=SKYNET.login`, `html-directory=sky-net`, `login-by=mac,http-pap`, `mac-auth-mode=mac-as-username`, `use-radius=true`, `radius-accounting=true`.
- 7 HotSpot servers configured on `ether3`–`ether9`.
- Link status of HotSpot ports:
  - ✅ UP: `ether7` (`hotspot5`, `10.5.58.1/23`) and `ether9` (`hotspot7`, `10.5.62.1/23`)
  - ❌ DOWN / no link: `ether3` (`hotspot1`), `ether4` (`hotspot2`), `ether5` (`hotspot3`), `ether6` (`hotspot4`), `ether8` (`hotspot6`)
- Active clients: **11 active sessions, all on `hotspot5` (ether7)**; `hotspot7` (ether9) has 0 active.
- HotSpot hosts: 10 authorized, 4+ unauthorized entries in sample.
- Address pool `hs-pool-58` (ether7): **used 398 / total 509, available 111** (~78% used). Other pools are nearly empty (`hs-pool-4/52/56/60` used 1; `hs-pool-62` used 10).
- RB4011iGS+ has **no built-in wireless radio**; SSIDs (SKYNET etc.) are broadcast by an external AP. RouterOS on 50016 cannot show/control AP SSID names.

⇒ SKYNET HotSpot is **not globally down** — clients are connected and authenticated on `hotspot5`/ether7 right now. Pools/routing for hotspot5 are working.

## 3. Screenshot interpretation: `SKYNET` with `DisabledSaved`

- On Android/Transsion Wi-Fi UI, `DisabledSaved` = the network is **saved on that phone, but disabled/auto-connect off** on the phone side. It is not a RouterOS block/ban state.
- Fix on the phone (customer side):
  1. Tap `SKYNET` → `Connect` / enable auto-connect (or `Turn on auto-connect`).
  2. If option missing: `Forget network` → scan → tap `SKYNET` → connect.
  3. Toggle Wi-Fi off/on; if still absent, compare with another phone at the same spot.
- If the phone connects to SKYNET but no login page / login fails: see section 4 (RADIUS MAC authorization).
- Other SSIDs (`Auto`, `Not good`, `ISP1`, `DU--2G`) are external/neighbor APs; they are not served from 50016's RouterOS.

## 4. RADIUS / login failures (confirmed live)

- RADIUS servers configured:
  - Primary `192.46.212.67:2812` (timeout 3s)
  - Backup 1 `188.42.81.135:2812` (timeout 5s)
  - Backup 2 `35.154.245.13:2812` → **`status=connect:Network unreachable`**
- Logs are full of explicit RADIUS rejects, e.g.:
  `login failed: User "<MAC>" was not found or is unauthorized.`
  for MACs such as `B2:AD:92:17:D7:BF`, `FA:57:BB:7E:98:FC`, `EA:B2:DF:C9:21:1A`, `CC:64:1A:BE:13:B3`, `66:FB:DB:0D:20:5F`, `36:86:70:D5:20:D6`, `DA:EF:4C:36:97:17`, `52:CA:03:83:3C:40`, `0E:1E:D5:27:DC:AE`, `62:A7:88:15:89:B0`.
- Existing/authorized MACs do log in successfully (`logged in`, `radius=true`) — so RADIUS path works; these are rejects for MACs not found/not authorized in RADIUS, not timeouts.
- Also repeated DHCP warning: `dhcp5 offering lease 10.5.59.213 for B4:FB:E4:13:16:2A without success` (every few minutes) — investigate possible static-IP conflict or failing client; not a cause of the phone screenshot label but worth checking.

## 5. Tether Guard / HS-TTL on 50016 (confirmed live, still enabled)

- `interface-list HS-TTL-IFACES` = ether3–ether9.
- mangle prerouting: accept DHCP 67/68, accept TTL 64 / 128 / 1 / 255 on HS-TTL-IFACES; mark-connection `hs-tether` for other TTLs.
- filter forward: `action=drop connection-mark=hs-tether` (`HS-TTL: tethering block`) — counters **69,111 packets / 12.69 MB dropped**.
- Effect: normal phone traffic (TTL 64) passes; **tethered devices** (TTL decremented, e.g. 63) are dropped. If complaint is about tethering/USB-hotspot sharing, this is the direct cause. On 50016 this guard is active (different from 50018 where it was removed on 2026-12-16).

## 6. What is proven vs not proven

Proven:
- Router/CPU/RAM/HDD/VPN healthy; hotspot5 working with 11 active sessions.
- Ports ether3/4/5/6/8 have no link.
- RADIUS rejects are explicit "not found or unauthorized" for those MACs; backup2 unreachable.
- HS-TTL tether drop active.
- Pool-58 at 78% usage.

Not proven / needs input:
- Which phone/customer sent the screenshot and its MAC address.
- Whether issue is: SKYNET not showing on other phones, saved network disabled on one phone, login page not opening, RADIUS reject, or slow speed/tethering.
- External AP configuration/SSID mapping (not visible from 50016 RouterOS).

## 7. Recommended next steps (no changes applied yet)

1. Phone side: tap `SKYNET` → enable/connect; if still stuck, Forget + reconnect. Check whether other phones see/connect `SKYNET` at same location.
2. Share the affected phone's MAC (or customer username) so RADIUS-side registration/authorization can be checked (the log already shows exact `not found or unauthorized` rejects for some MACs).
3. If users complain of slow speed: share 1 affected MAC/IP + time; check `hotspot5` active queue/rate and link load then. Router CPU is only 1%.
4. Decide on HS-TTL tethering block for 50016: keep or remove (needs explicit confirmation before touching mangle/filter; no change made now).
5. Check `ether3`/other down ports only if an AP is supposed to be connected there (cable/AP power).
6. Optional cleanup with approval: RADIUS backup2 (`35.154.245.13`) unreachable; investigate or remove from list; watch `hs-pool-58` capacity before it fills (111 free); check DHCP conflict on `10.5.59.213`.

## 8. Changes made in this session

- None. Read-only checks only (`/interface`, `/ip hotspot`, `/radius`, `/ip firewall mangle/filter`, `/log`, `/ip pool`, `/system resource`, `/system device-mode`).
- No password/secret saved to MEGA/Git.
