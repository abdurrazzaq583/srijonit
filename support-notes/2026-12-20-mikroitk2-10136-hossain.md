# Support note - 2026-12-20

## Client (saved locally, NOT in MEGA)
- Ticket: #10136
- Name: Hossain
- Phone: 966503691593
- Wi-Fi/ISP label: WI-FI.NET
- Email: wifi.net@torongo.app
- Local credential copy (not synced): C:\Users\HJ\AppData\Local\opencode-runtime\support-creds\client-10136-hossain.txt

## Reported issue
- mikroitk2 reported: `840320058236 (10.211.0.63): configuration error: login failed: unknown user profile`
- Requested: current status/report for mikroitk2 and reason for this error.

## mikroitk2 access (from client info)
- Host: vpn.torongo.app
- Port: 50025
- User: awfi
- Pass: (stored locally only)

## Diagnosis attempt (this session)
- TCP connect to vpn.torongo.app:50025 succeeded (port reachable).
- SSH handshake/banner did not respond (read timeout), and plink/ssh sessions hung then exited without output.
- Same symptom on mikroitk1 port 50009 (reachable TCP, no SSH banner) — suggests VPN endpoint is up but SSH service on these forwarded ports is not responding right now, or the path is filtered/stalled at SSH layer.
- Result: could NOT log into mikroitk2 to pull live logs/config, so the report below is based on the exact error text plus MikroTik/RADIUS behavior.

## What the error means (MikroTik/PPP/RADIUS)
`configuration error: login failed: unknown user profile` (seen on PPPoE/PPP login) means:
- The user authenticated (or was accepted at the login stage), BUT the router could not apply a PPP profile for that session.
- Common causes on MikroTik when using RADIUS/user-manager:
  1. **RADIUS/user-manager returned a profile name that does not exist locally** on this router (e.g. RADIUS attribute like `Mikrotik-Group` / profile = `X` but `/ppp profile` has no `X`, or name mismatch/typo/case/extra space).
  2. **The user's assigned profile was deleted/renamed** (on router or on the user-manager) while the secret still references it.
  3. **Wrong/empty profile mapping** for that plan/user (plan points to a non-existent profile).
  4. Less common: a default profile expected by the config is missing/misnamed.

The `(10.211.0.63)` is the client's assigned/negotiated address at the time of failure; the username shown is `840320058236`.

## What to check on mikroitk2 (when SSH is reachable)
Run/read:
- `/log print where message~"840320058236" or message~"unknown user profile"`
- `/ppp active print detail where name="840320058236"`
- `/ppp secret print detail where name="840320058236"` (check `profile=`)
- `/ppp profile print` (confirm the referenced profile exists; confirm `default`/`default-encryption` exist)
- If using RADIUS/User-Manager: check the RADIUS reply for this user (Mikrotik-Group/profile attribute) and ensure it matches an existing `/ppp profile` name exactly.
- Also confirm the user is on the correct router/plan (sometimes a user lands on the wrong NAS and gets a profile meant for another).

## Status
- Live mikroitk2 report: **NOT AVAILABLE this session** (SSH to port 50025 not responding). Need SSH access restored or an alternate management path to confirm the exact mismatched profile name for user 840320058236.
