# Net Finder — Play Console SUBMIT (copy-paste only)

সব text এখান থেকে কপি করে Console-এ পেস্ট করবেন। বাকি ঘরগুলো dropdown থেকে select।

---

## 1) Store listing (`Grow → Store presence → Main store listing`)

- App name → `Net Finder`
- Category → `Tools`

**Short description:**
```
Per-app traffic & IPs, ping/loss, and a built-in speed test. On-device, no ads.
```

**Full description:**
```
Net Finder is a network diagnostic and traffic monitoring tool for technicians
and everyday users who want to find out exactly what is happening on their
network.

See what each app is connecting to
Net Finder uses Android's built-in VPN service to observe traffic on your own
device and shows you, in real time, which remote IP addresses and ports an app
is talking to - with the protocol (TCP/UDP), the country/ISP of the remote
server, and how much data is sent and received. Filter by app with a single tap.

Test your internet speed
A built-in speed test measures download, upload, ping and jitter against a
public test server, with a live speedometer and peak/average figures.

Test latency, jitter and packet loss
Run a continuous ping to any IP address or domain. See live response time on a
graph, along with average latency, jitter and packet-loss percentage. If your
speed test looks fine but video still stutters, this helps you prove whether the
problem is upstream or on your side.

Know your device
A device dashboard shows real-time RAM, storage and CPU usage, plus your IP,
gateway and DNS servers.

Generate a diagnostic report
Build a one-tap report containing device info, connection type, private IP,
gateway, DNS servers, ping statistics, and the top remote IPs your apps are
using. Export it as text or PDF and share it with your ISP as evidence.

Key features
- Per-app traffic and remote IP/port tracking
- TCP/UDP protocol view with reverse-DNS, country and ISP enrichment
- Built-in ISP speed test (download / upload / ping / jitter)
- Live latency graph with average, min, max and jitter
- Packet-loss detection
- Device health dashboard (RAM / storage / CPU)
- One-tap text & PDF report with share
- Light & dark themes that follow your system
- No ads, no accounts, no analytics

Privacy first
Net Finder runs on your device and does not read the content of your traffic.
To keep apps working while Traffic Monitor is on, traffic is forwarded intact to
its intended destination and DNS queries are routed through the public resolvers
1.1.1.1 (Cloudflare) and 8.8.8.8 (Google). The only other outgoing requests are
the ping and speed tests you start and - only if you enable it in the app menu -
a country/ISP lookup of the destination IP addresses your apps connect to
(off by default). No personal data is collected or stored off-device.

Note: Traffic capture requires granting the VPN permission. Net Finder is a
diagnostic tool - it does not change your location or hide your IP.

Powered by Torongo ISP Billing Software.
```

**Graphics (খালি ঘরে ফাইল দিন):**
- App icon → `app-icon-512.png`
- Feature graphic → `feature-graphic-1024x500.png`
- Phone screenshots → `screenshots\01-traffic.png` … `05-report.png`
- Contact email → `abdurrazzaq583@gmail.com`
- Privacy policy URL → `https://abdurrazzaq583.github.io/net-finder-legal/privacy-policy.html`

---

## 2) App content (`Policy → App content`) — dropdown দিয়ে

| প্রশ্ন | উত্তর |
|---|---|
| Privacy policy | উপরের URL |
| App access | All functionality available without special access |
| Ads | No, my app does not contain ads |
| Content rating | Utility/Productivity; সব প্রশ্নে No → Everyone / PEGI 3 |
| Target audience | 13+ |
| News app | No |
| COVID-19 | No |
| Government apps | No |
| Financial features | None |
| Health | No |
| Advertising ID | No |
| Data safety | নিচে দেখুন |

**Data safety:** "Does your app collect or share user data?" → **No**; Data deletion → **N/A**; optional on-device → `App activity → Installed apps` → **Yes (on-device only)**।

---

## 3) Sensitive permissions (পেস্ট করুন)

**QUERY_ALL_PACKAGES justification:**
```
QUERY_ALL_PACKAGES is required by this app's core function: mapping each captured network flow to the app that owns it, so the Traffic screen can show the app name, icon and package. Without it PackageManager cannot read other apps' labels/icons on Android 11+ (API 30+) and every flow would appear as "Unknown app".
```

**Foreground service (specialUse) description:**
```
Keeps the on-device traffic-capture loop alive with a visible notification while the screen is off; capture stops immediately on user stop.
```

**VPN declaration:**
- Category → `On-device network diagnostics / traffic monitoring`
- Video → আপনার রেকর্ড করা **≤90s unlisted** লিংক
  যাতে দেখবে: Launch → disclosure → Decline → আবার open → disclosure → Continue → system VPN prompt → Allow → live traffic → notification Stop

---

## 4) Production release (`Release → Production → Create new release`)

- App bundle → `C:\xampp\htdocs\Net Finder\app\build\outputs\bundle\release\app-release.aab`
- Play App Signing → Accept/Enable (upload key: `netfinder.jks`)
- Release name → `1.2 (4)`
- **Deobfuscation file** → `C:\xampp\htdocs\Net Finder\app\build\outputs\mapping\release\mapping.txt`

**Release notes:**
```
- Real-time per-app traffic and remote IP tracking
- Built-in speed test (download / upload / ping / jitter)
- Continuous ping with latency, jitter and packet-loss stats
- Device health dashboard
- Text & PDF diagnostic report with share
- Optimized for Android 16 (targetSdk 36) and all modern devices
```

তারপর → **Save** → **Review release** → **Start rollout to Production**

---
_এটুকুই। কোনো ধাপে আটকালে স্ক্রিনশট পাঠান।_
