# Privacy Policy — Net Finder

_Last updated: 2026-10-13_

Net Finder is a network diagnostic tool. This policy explains what data the app
handles and how it is used. Net Finder is designed to work **entirely on your
device** — it collects no personal data and sends nothing unless you run a
network test.

## Summary

- We do **not** collect, transmit, sell, or share any personal data.
- Captured app-traffic statistics stay on your device.
- The app has no analytics, no advertising, and no user accounts.
- The only outgoing network requests are the network tests **you start**
  (ping / speed test) and an **optional** GeoIP + reverse-DNS lookup of the
  **destination** IP addresses the Traffic Monitor discovers — this lookup is
  **off by default** and turns on only if you enable it in the app menu.

## What the app does with network data

Net Finder uses Android's `VpnService` API to create a **local** VPN tunnel so it
can observe the traffic produced by other apps on your device. This is required
to show which remote IP addresses and ports each app connects to.

- Captured traffic is **processed locally in memory** to compute statistics.
- Traffic is forwarded to its real destination so your internet keeps working.
- While monitoring is active, your DNS requests are routed through the tunnel to
  the public resolvers `1.1.1.1` (Cloudflare) and `8.8.8.8` (Google).
- Net Finder does **not** inspect, store, or transmit the content of your traffic
  (no messages, no credentials, no media).
- Flow statistics and ping logs remain on your device and are cleared when you
  close the app or clear its data.

## Outgoing network requests

Net Finder does not send your data in the background. The only requests it makes
are listed below, and none of them include an account, contact, or personal
information:

| Feature | What leaves the device |
|---|---|
| Ping test | ICMP requests you run against a host you choose |
| Speed test | Download/upload transfer to/from Cloudflare's public speed-test service |
| Traffic Monitor country/ISP labels _(optional — off by default)_ | If you enable "Country/ISP lookup" in the app menu, for each newly seen destination IP a DNS reverse lookup (PTR) and an HTTPS query to the `ipwho.is` service are made to show country / ISP / ASN. Only the destination IP being looked up is sent — never your traffic content or identity |
| Diagnostic report share | Only when **you** tap Share — your app sends the report via any app you pick |

None of these requests include your identity, contacts, or any app data.

## Data we do NOT collect

- No personal identifiers (name, email, phone number).
- No precise location.
- No contacts, files, photos, or messages.
- No advertising ID.
- No crash/usage analytics sent to a server.

## Sharing / export

The "Report" screen lets **you** export a diagnostic summary as text or PDF and
share it using any app you choose. This action is always initiated by you, and
the report contains only network diagnostics (device model, OS version,
gateway/DNS, ping statistics, and remote IP addresses).

## Permissions and why they are used

| Permission | Purpose |
|---|---|
| `INTERNET` | Forward captured traffic to its destination and run network tests |
| `ACCESS_NETWORK_STATE` | Read the active connection type, gateway, and DNS servers |
| `FOREGROUND_SERVICE` / `FOREGROUND_SERVICE_SPECIAL_USE` | Keep monitoring running while the screen is off |
| `BIND_VPN_SERVICE` (system) | Provide the local VPN tunnel used for traffic capture |
| `POST_NOTIFICATIONS` | Show the ongoing monitoring notification |
| `QUERY_ALL_PACKAGES` | Resolve which app is responsible for each network connection, so the traffic screen can show app names and icons |

## Children's privacy

Net Finder is not directed at children and collects no data from anyone.

## Changes

We may update this policy. Material changes will be reflected by the
"Last updated" date above.

## Contact

For questions about this policy, contact: **abdurrazzaq583@gmail.com**

---

### Google Play VPN disclosure

Net Finder is a diagnostic tool. The VPN permission is used **only** to monitor and
analyze network traffic on the user's own device and to display connection
diagnostics. It is **not** used to redirect, track, monetize, or sell user data,
and it does not implement ad blocking or content filtering.