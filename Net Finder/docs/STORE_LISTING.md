# Google Play — Store Listing (Net Finder)

## App name (max 30 chars)
Net Finder

## Short description (max 80 chars)
Per-app traffic & IPs, ping/loss, and a built-in speed test. On-device, no ads.

## Full description (max 4000 chars)

Net Finder is a network diagnostic and traffic monitoring tool for technicians
and everyday users who want to find out exactly what is happening on their
network.

**See what each app is connecting to**
Net Finder uses Android's built-in VPN service to observe traffic on your own
device and shows you, in real time, which remote IP addresses and ports an app
is talking to — with the protocol (TCP/UDP), the country/ASN of the remote
server, and how much data is sent and received. Filter by app with a single tap.

**Test your internet speed**
A built-in speed test measures download, upload, ping and jitter against a
public test server, with a live speedometer and peak/average figures.

**Test latency, jitter and packet loss**
Run a continuous ping to any IP address or domain. See live response time on a
graph, along with average latency, jitter and packet-loss percentage. If your
speed test looks fine but video still stutters, this helps you prove whether the
problem is upstream or on your side.

**Know your device**
A device dashboard shows real-time RAM, storage and CPU usage, plus your IP,
gateway and DNS servers.

**Generate a diagnostic report**
Build a one-tap report containing device info, connection type, private IP,
gateway, DNS servers, ping statistics, and the top remote IPs your apps are
using. Export it as text or PDF and share it with your ISP as evidence.

**Key features**
• Per-app traffic and remote IP/port tracking
• TCP/UDP protocol view with reverse-DNS, country and ASN enrichment
• Built-in ISP speed test (download / upload / ping / jitter)
• Live latency graph with average, min, max and jitter
• Packet-loss detection
• Device health dashboard (RAM / storage / CPU)
• One-tap text & PDF report with share
• Light & dark themes that follow your system
• No ads, no accounts, no analytics

**Privacy first**
Net Finder runs on your device and does not read the content of your traffic.
To keep apps working while Traffic Monitor is on, traffic is forwarded intact to
its intended destination and DNS queries are routed through the public resolvers
1.1.1.1 (Cloudflare) and 8.8.8.8 (Google). The only other outgoing requests are
the ping and speed tests you start and — only if you enable it in the app menu —
a country/ISP lookup of the destination IP addresses your apps connect to
(off by default). No personal data is collected or stored off-device.

**Note:** Traffic capture requires granting the VPN permission. Net Finder is a
diagnostic tool — it does not change your location or hide your IP.

## Category
Tools

## Tags
network, diagnostics, ping, packet loss, latency, traffic monitor, speed test, ISP, wifi

## Contact details
- Email: abdurrazzaq583@gmail.com
- Privacy policy URL: https://abdurrazzaq583.github.io/net-finder-legal/privacy-policy.html
- Legal hub: https://abdurrazzaq583.github.io/net-finder-legal/

## What's New (first Play release v1.2)
- Initial release on Google Play: real-time per-app traffic and remote IP tracking
- Built-in speed test (download/upload/ping/jitter)
- Continuous ping with latency, jitter and packet-loss stats
- Device health dashboard
- Text & PDF diagnostic report with share
- Optimized for Android 16 (targetSdk 36) and all modern devices

---

## Data safety form — answers

- **Does your app collect or share any of the required user data types?** No.
- **Is all of the user data collected by your app encrypted in transit?**
  Yes — every outgoing request (speed test, GeoIP/PTR lookup) uses HTTPS; captured
  traffic statistics never leave the device.
- **Do you provide a way for users to request that their data be deleted?**
  N/A (no user data is stored off-device).
- **Data types:** none collected, none shared.
- **Note for reviewers:** the app does **not** send IP addresses automatically.
  Country/ISP labels are **off by default**. Only if the user turns on
  "Country/ISP lookup" in the app menu does the app send the *destination* IP of
  newly seen connections to `ipwho.is` (HTTPS) and perform a reverse-DNS lookup,
  solely to label the server's country/ISP in the UI. This is a public server
  address, not the user's identity or traffic content, and nothing is stored
  server-side by us. See the in-app "VPN access disclosure" dialog shown before
  the Android VPN permission prompt.

## Content rating questionnaire (expected)
- Category: Utility / Productivity
- No user-generated content, no ads, no in-app purchases
- Expected rating: Everyone / PEGI 3

---

## Review notes (paste into "App access" / review instructions)

This app uses `VpnService` strictly as a local loopback tunnel for network
diagnostics. It does not redirect traffic to any external server; captured
packets are forwarded directly to their real destination using protected
sockets. No data is collected or transmitted. The core diagnostic features
(ping/latency, packet-loss test, speed test, device/network info, report export)
work without the VPN; the VPN is only used for the per-app traffic/IP view.

## Upload checklist
1. In Play Console → App signing: enable **Play App Signing** (upload key =
   the `netfinder.jks` release key; keep it safe — it is the upload key).
2. Upload `app/build/outputs/bundle/release/app-release.aab`.
3. Paste the public privacy-policy gist URL into the Privacy Policy field.
4. Fill the Store listing from this file, complete the Data safety &
   Content rating forms, and submit for review.
5. On Android 15+ notification runtime prompt shows when capture starts
   (handled in-app).