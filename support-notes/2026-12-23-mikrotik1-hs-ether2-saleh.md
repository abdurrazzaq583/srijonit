# Support note - 2026-12-23 - mikrotik1 `hs-ether2-saleh` / phone "no Internet access" on `WI-FI.NET`

## Reported issue
- Router: **mikrotik1** (`vpn.torongo.app:50009`, accessed via API at `38.60.235.19:50009`)
- Request: check `hs-ether2-saleh` on this router and explain why the phone screenshot shows Wi-Fi **`WI-FI.NET`** with **"This network has no Internet access. Stay connected?"**
- Phone screenshot time: **12:05** (router clock is Asia/Riyadh, +03:00, same as screenshot).

## Short answer
- `hs-ether2-saleh` is **not a hotspot user** — it is the **Hotspot Server** bound to interface `ether2-saleh`.
- The server is **enabled, running and healthy**: interface up since 14 Dec (0 link-downs), 89 active clients right now, and router WAN connectivity is OK.
- At **12:05:33** a phone (MAC `62:3B:F1:2B:B8:80`, IP `10.102.6.188`, DHCP name `V2582`) tried automatic **MAC login** on `hs-ether2-saleh` and failed:
  `login failed: User "62:3B:F1:2B:B8:80" was not found or is unauthorized.`
  A device that is connected to Wi-Fi but not hotspot-authenticated gets **no Internet by design**, so Android shows the "no Internet access / Stay connected?" prompt.
- About 34 seconds later the same device opened the hotspot portal and logged in normally:
  - **12:06:07** `613647896089 (10.102.6.188): trying to log in by http-pap`
  - **12:06:08** `613647896089 (10.102.6.188): logged in`
- At check time (**12:37**) this session is **active and authorized** on `hs-ether2-saleh` with traffic flowing (~22 MB in / ~91 MB out).
- Conclusion: the 12:05 screen was the normal **"connected to Wi-Fi but not yet logged in to the hotspot"** state, not a server outage. Internet was available immediately after the portal login at 12:06:08.

## Hotspot / router facts (live API check)
- Identity: `Mikroitk1-05b71e65-ddf5-449d-a86e-634cf0849557` — CCR1009-7G-1C-1S+, RouterOS **7.24.6 (long-term)**
- Server `hs-ether2-saleh`:
  - interface: `ether2-saleh` (running, enabled, last link-up 2026-12-14 12:34:47, link-downs 0)
  - address pool: `hs-pool-15` = `10.102.0.2 - 10.102.7.254` (used 186 / 2045)
  - profile: `hsprof4` (hotspot-address `10.102.0.1`)
  - DHCP server: `dhcp2` on `ether2-saleh`, pool `hs-pool-15`, enabled/valid
  - state: `disabled=false`, `invalid=false`, `proxy-status=running`
- Login method (`hsprof4`): `login-by=mac,http-pap`, `mac-auth-mode=mac-as-username`, **use-radius=true**, RADIUS accounting on. Local hotspot user list has only `default-trial`; real users authenticate via the two RADIUS servers (primary Linode + cloud).
- Active sessions at 12:35–12:37: **257 total**, with **89 on `hs-ether2-saleh`** (39/71/22/36 on the other servers).
- Host entries on `hs-ether2-saleh`: 89 authorized, 15 bypassed/whitelisted, **31 connected but unauthorized (no Internet until login)**.
- Upstream health: default routes via `172.16.32.1` (ether7-WAN) + WireGuard backups active; ping `8.8.8.8` and `1.1.1.1` from router both 0% loss (~51 ms / ~64 ms); DNS `8.8.8.8, 1.1.1.1`.

## Log evidence for the 12:05 phone
```
12:05:33  62:3B:F1:2B:B8:80 (10.102.6.188): trying to log in by mac
12:05:33  62:3B:F1:2B:B8:80 (10.102.6.188): login failed: User "62:3B:F1:2B:B8:80" was not found or is unauthorized.
12:06:07  613647896089 (10.102.6.188): trying to log in by http-pap
12:06:08  613647896089 (10.102.6.188): logged in
```
- Active session at 12:37: `user=613647896089 | server=hs-ether2-saleh | address=10.102.6.188 | mac=62:3B:F1:2B:B8:80 | uptime=31m20s | authorized=true`.
- The same MAC also failed MAC auth earlier at 11:43:27 with the same "not found or is unauthorized" message; this is expected when a device's MAC is not registered/authorized in RADIUS and the user has not yet logged in through the portal.

## Other log findings (separate from the 12:05 screen, but worth monitoring)
1. **RADIUS backend transient errors** — 14 log entries:
   - `12:32:39 171673659745 (10.102.6.211): login failed: Authentication backend error` → same user logged in successfully at 12:32:43.
   - `776643474058` at `10.101.x.x` (hotspot1) hit "Authentication backend error" repeatedly (11:40, 12:13, 12:14, 12:35).
   - `145184962742` at 12:08:21; `5887 9933 4256` at 11:38:37; `3257 6570 4631` at 11:42:07 — retries later succeeded.
   - This is a RADIUS-side timeout/failover issue, not `hs-ether2-saleh` server health. If users report intermittent login failure with this message, check reachability/latency/failover of both RADIUS servers.
2. **Expired account** — user `273819966788` (`10.102.5.246`) at 12:08:43–12:08:59:
   `login failed: Account subscription has expired.`
   This user will keep getting no Internet until the package is renewed; separate from the phone above.
3. **Phone-side settings in the screenshot** — "Network assistant / Multi-network acceleration / Data network acceleration Off / Switch network" is a phone Wi-Fi assistant/dual-network feature, not a router fault. The SSID `WI-FI.NET` corresponds to the hotspot login page, and the router-side hotspot HTML directory uses the same name.

## Recommendation
1. On the phone: connect to `WI-FI.NET` → if Android asks "Stay connected?" choose **Yes** → wait for the hotspot login page, or open a browser to `http://10.102.0.1` / any `http://` site → log in with the valid hotspot username/password (for this device, user `613647896089` works).
2. If the login page does not open, temporarily turn mobile data off, reconnect Wi-Fi, and open the browser; then re-enable mobile data after login.
3. Do not depend on automatic MAC login unless the phone's MAC (`62:3B:F1:2B:B8:80`) is registered/authorized in RADIUS. The failed MAC login before portal login is expected behaviour.
4. If "Authentication backend error" repeats during login, retry after a few seconds and check RADIUS server health/timeouts.
5. To verify any specific phone later: WinBox → **IP → Hotspot → Hosts**, filter server `hs-ether2-saleh`, find the phone's Wi-Fi MAC. `authorized=true` means Internet is allowed; `authorized=false` means it is connected to Wi-Fi but still needs hotspot login.

## Access notes
- Data collected live via RouterOS API `38.60.235.19:50009` (DNS for `vpn.torongo.app` was intermittent, so IP was used). Credentials are kept locally outside the MEGA tree and are not stored in this note.
- No configuration changes were made during this check. Log shows a WinBox edit of `hs-ether2-saleh` at 12:28:59 (by `Torongo@10.10.0.1`), after the screenshot time; server remained enabled/running.
