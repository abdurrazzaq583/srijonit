# 50005 — HotSpot client "No Internet access" (01728261208 / MITHU)

- Date: 2026-12-19 (Asia/Dhaka)
- Router: `vpn.torongo.app:50005` (API)
- Identity: `Mikroitk-0382368c-6151-4c63-b213-de0079b00ed2`
- Platform: CCR1009-7G-1C-1S+, RouterOS `7.25.1`, uptime ~2w15h
- Complaint: phone connected to `WIFI ZONE` shows **"No Internet access. Please check the router or consult your network service provider" / "Cannot access the internet"**, while Torongo panel shows client `01728261208` as **Paid / Active / Online**.

## Client identified

| Field | Value |
|---|---|
| Torongo client | `01728261208` (Client ID 1002, Fixed Client), package `tp_30M_30M`, Exp `31-12-2027` |
| HotSpot user | MAC `60:D4:AF:1D:02:29` |
| IP / hostname | `10.21.5.163` / `MITHU` (Android DHCP) |
| Server / interface | `hs-vlan602_HS` on `vlan602_HS` (VLAN 602, `10.21.0.0/19`) |
| Auth | `login-by=mac` via RADIUS (`radius=true`) |

## Findings (live, read-only first)

1. **Account and RADIUS auth were fine.** Host entry was `authorized=true`; active session was `login-by=mac`, `session-time-left=53w5d6h...` (~373 days left, matches panel 376D). RADIUS primary `192.46.212.67` and backup `188.42.81.135` answer ping; backup-2 `35.154.245.13` timeouts (non-blocking).
2. **WAN / NAT / DNS were working.** Router pings `8.8.8.8` OK (~30 ms); 36–51 other HotSpot clients online with large traffic counters.
3. **At 17:11:57 the HotSpot timeouts were shortened via Winbox from `10.10.0.1`** (history trace `tcp-msg(winbox):Torongo@10.10.0.1/terminal`):
   - `/ip hotspot set hs-vlan602_HS addresses-per-mac=20 idle-timeout=30m keepalive-timeout=5m login-timeout=none`
   - Undo value shows previous: `addresses-per-mac=unlimited idle-timeout=2h keepalive-timeout=1h`
   - `/ip hotspot user profile set [find default=yes] idle-timeout=30m keepalive-timeout=5m ...`
   - Same batch re-added RADIUS clients (`service=hotspot`), set DHCP lease-time `1d -> 3d`, added RADIUS PoD input rule, etc.
4. **Immediate effect — mass keepalive logouts of idle phones:**
   - `17:15:57–17:16:04`: **16 sessions logged out `keepalive timeout` simultaneously**, including target `60:D4:AF:1D:02:29 (10.21.5.163)` at `17:15:57`.
   - Logout rate jumped: keepalive-timeout logouts per 10 min were 1–3 before 17:10, then **17** in the 17:10–17:19 bucket.
   - While logged out (HotSpot unauthorized) the phone stays associated to WiFi but traffic is redirected/rejected, so Android reports "Connected, no internet / No Internet access".
5. **Target timeline:**
   - `14:19:57` logged in by MAC; `15:37:51` logged out `keepalive timeout` (under old 1h setting).
   - `16:26:43` tried/login by MAC — logged in.
   - `17:15:57` logged out `keepalive timeout` (after 5m setting applied).
   - `17:17:57` tried/login by MAC — `17:17:58` logged in.
   - After re-login traffic passed normally: hotspot bytes `69,555/117,786` (17:19:04) grew to `199,182/349,236` (17:25:19), `idle-time=6s`, socket `TCP :60812 -> 1.1.1.1:853` (Private DNS). **Internet was working once re-authenticated.**
6. **Not the cause:**
   - Billing/package: Paid, Active, Enabled, Exp 31-12-2027.
   - HS-TTL tethered guard: target was **not** in `HS-TTL-BLOCKED` during 17:17–17:23; drop-rule counters (`791,646 pkts / 243,910,004 bytes`) stayed static. (Note: `10.21.0.1` appears continuously in `HS-TTL-BLOCKED`, separate pre-existing anomaly, not touched.)
   - RADIUS secrets/auth failures: `login failed: User "<MAC>" was not found` entries in log belong to other unknown client MACs, not this phone.

## Root cause

The `hs-vlan602_HS` HotSpot keepalive timeout had been reduced from **1h to 5m** (and idle timeout 2h -> 30m, plus default user profile 30m/5m) at `17:11:57` by a Winbox provisioning/sync session from `10.10.0.1`. With a 5-minute keepalive, sleeping/idle phones (this phone slept with almost no traffic for minutes) are declared dead and their MAC-auth session is removed. The account remains Active in Torongo/RADIUS, but the phone is HotSpot-unauthorized until it re-logs in by MAC, showing "No Internet access".

## Fix applied (minimal, 2026-12-19)

1. Named backup before change:
   - `/system/backup/save name=before-50005-hotspot-timeout-2026-12-19`
   - File: `before-50005-hotspot-timeout-2026-12-19.backup`, size 208,957 bytes, 17:23:50.
2. Restored only HotSpot timeouts:
   - `17:23:51` `/ip hotspot set *2 (hs-vlan602_HS) idle-timeout=2h keepalive-timeout=1h`
   - `17:24:05` `/ip hotspot user profile set *0 (default) idle-timeout=2h keepalive-timeout=1h`
   - Left `addresses-per-mac=20`, RADIUS entries, DHCP, firewall, NAT, mangle, HS-TTL rules untouched. No reboot.

## Verification (17:25:19)

- `/ip hotspot print detail`: `hs-vlan602_HS`: `idle-timeout=2h keepalive-timeout=1h` (was 30m/5m).
- `/ip hotspot user profile print detail`: `default`: `idle-timeout=2h keepalive-timeout=1h` (was 30m/5m).
- Newly (re)logged-in sessions already inherit `idle=2h keepalive=1h` (2 sessions observed at 17:25:19, e.g. `7A:27:3F:E5:D1:19`, `6C:24:A6:F0:9A:E1`).
- Target `60:D4:AF:1D:02:29`: still online and passing traffic (`199,182` bytes-in / `349,236` bytes-out, idle 6s). Its current session keeps the old 30m/5m attributes until its next re-login (toggle WiFi once if immediate switch is desired); every reconnect from now on gets 1h keepalive.
- Backup file confirmed present on router.

## Follow-up note

The provisioning/sync template used from Torongo / Winbox (`10.10.0.1`) still pushes `idle-timeout=30m` and `keepalive-timeout=5m` (seen in history 17:11:57, trace user `Torongo`, and a `mithu` Winbox session from `10.10.0.1` at 17:12:00). If that sync is run again, the short timeouts will be re-applied and idle phones will again drop with "No internet" until re-authenticated. Update the template/sync source to keep `idle-timeout=2h` and `keepalive-timeout=1h` (or longer).

## Re-check 17:54–17:56 (same day) — problem NOT recurring for target

- Target `60:D4:AF:1D:02:29` / `10.21.5.163`:
  - Re-logged in by MAC at `17:34:26` (after DHCP reassign), no logout since.
  - `17:55:42`: active `uptime=21m16s`, `idle-time=8m` (longer than the old 5m keepalive), session `idle-timeout=2h keepalive-timeout=1h`, `authorized=true`, `bytes-in=6,178,054` / `bytes-out=67,305,854` (vs 6,178,054 / 67,305,660 at 17:54:57). Traffic passed, session stayed up while idle > 5m.
  - Conclusion: the specific "5m keepalive logout / No Internet" issue has **not** recurred for this client after the 17:23–17:24 fix.
- **Config drift detected:** at `17:53:52` the server-level `hs-vlan602_HS` timeout was back to `idle-timeout=30m keepalive-timeout=5m`, while `default` user profile stayed `2h/1h`. All 48 active sessions (including newly logged-in `CE:EF:38:13:B1:A8` at 17:53:21) still showed `2h/1h`, so the user-profile value was governing effective sessions and clients were still protected.
  - Also changed via Winbox `Torongo@10.10.0.1` at `17:51:24`/`17:51:39`: `dhcp1`/`dhcp2` `lease-time=30m` (was `3d`); an API login as `Torongo` from `10.10.0.1` occurred at `17:45:34–36`. Schedulers (`clean-dead-lease`, `guard-pool-subnet`) are disabled. Likely another Torongo sync/automation run.
- **Re-applied** at `17:55:42`: `/ip hotspot set *2 idle-timeout=2h keepalive-timeout=1h`. Verified server `2h/1h`, user profile default `2h/1h`, target still online/authorized.
- Watch-out: Torongo sync can overwrite the hotspot server timeout again; the critical setting now protecting sessions is the `default` HotSpot user profile (`2h/1h`). Template/sync must keep both at `2h/1h` (and align DHCP lease-time if 30m is unintended).
