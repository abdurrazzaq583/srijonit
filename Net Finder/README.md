# Net Finder — Network Diagnostic & Traffic Monitoring (Android)

A network diagnostic tool for ISP technicians and end users. It captures app
traffic through a local VPN, shows which remote IP/port each app talks to,
runs continuous ping/latency tests with packet-loss detection, and generates a
shareable diagnostic report (text + PDF).

## Features

| Feature | Where |
|---|---|
| Per-app traffic & remote IP:port tracking | `core/PacketParser`, `core/TrafficRepository`, `vpn/NetVpnService` |
| Protocol (TCP/UDP) + byte counters | `core/TrafficRepository` |
| App (UID) resolution | `core/AppResolver` |
| Continuous ping / RTT / jitter / packet loss | `ping/PingEngine` |
| Live latency graph | `ui/PingGraphView` |
| Diagnostic report (device + gateway + DNS + ping + flows) | `report/ReportGenerator`, `report/DeviceInfo` |
| PDF export & share | `report/ReportGenerator`, `ui/ReportFragment` |

## Project layout

```
app/src/main/java/com/netfinder/app/
  core/    packet parsing, flow store, app/IP resolution
  vpn/     VpnService + userspace TCP/UDP relay
  ping/    ping engine and stats
  report/  device info + text/PDF report generator
  ui/      MainActivity, fragments, adapter, custom graph view
```

## How the capture works

1. The user grants VPN permission; `NetVpnService` builds a TUN interface
   (`10.10.0.2/32`, routes `0.0.0.0/0`, DNS `1.1.1.1`/`8.8.8.8`).
2. The app itself is excluded (`addDisallowedApplication`) so its own sockets
   bypass the tunnel.
3. Every packet read from the TUN is parsed (IPv4 + TCP/UDP) and recorded as a
   flow. The owning UID is resolved via `ConnectivityManager.getConnectionOwnerUid`
   (API 29+).
4. Traffic is forwarded to the real network by a userspace relay
   (`vpn/Relays.kt`) using protected sockets so connectivity is preserved.

> The TCP relay is a minimal userspace endpoint. For heavy/incomplete traffic
> you may later drop in a native `tun2socks`/`hev-socks5-tunnel` stack; the
> integration point is `NetVpnService.forwardTcp`.

## Building

Requirements: **Android Studio (Hedgehog or newer)**, JDK 17, Android SDK 34.

1. Open the `netfinder` folder in Android Studio (`File > Open`).
2. Let Gradle sync (it creates the wrapper automatically).
3. Run on a device (VPN packet capture does **not** work on most emulators).
4. `Build > Build Bundle(s) / APK(s) > Build APK(s)` → `app/build/outputs/apk/debug/app-debug.apk`

From the command line (if a Gradle install is available):

```
gradle wrapper        # one-time, generates gradlew
./gradlew assembleDebug
```

## Notes / limitations

- Ping uses `/system/bin/ping`; raw ICMP sockets need root, so the system binary
  is used instead.
- IPv6 is not routed; only IPv4 flows are captured.
- `getConnectionOwnerUid` returns `-1` on some OEM builds; flows then show as
  "Unknown app" but IP/port data is still captured.
- Keep the VPN running while generating a report to get fresh flow data.
