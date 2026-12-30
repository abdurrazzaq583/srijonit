# MikroTik 50005 — CC Camera HotSpot IP Binding Bypass (2026-12-30)

## Target / device info

- **Client MikroTik:** `vpn.torongo.app:50005` (API 8728) — identity `Mikroitk-0382368c-6151-4c63-b213-de0079b00ed2`
- **Board / ROS:** MikroTik CCR1009-7G-1C-1S+ (tile), RouterOS `7.25.1`
- **HotSpot server:** `hs-vlan602_HS` on interface `vlan602_HS` (`10.21.0.1/19`)
- **DHCP server:** `dhcp2` on interface `vlan602_HS`
- **Target device:** CC Camera
  - User: `01354210325`
  - MAC address: `18:EF:3A:D0:EC:77` (OUI: Sichuan AI-Link Technology Co., Ltd. IoT Wi-Fi chip)
- **Pre-change backup:** `before-camera-binding-20261230.backup` saved on router

## Issue diagnosis

1. Device is a CC Camera without an interactive web browser, making it incapable of logging into the HotSpot captive portal via HTTP-PAP.
2. HotSpot profile uses `mac-as-username` with Torongo RADIUS Cloud. If MAC `18:EF:3A:D0:EC:77` is not registered as a separate user on RADIUS, MAC authentication is not accepted.
3. At the time of audit, the camera was not present in `/ip/hotspot/host` or `/ip/dhcp-server/lease`, indicating it was also disconnected at Layer 2 / Wi-Fi level.

## What was configured

Added HotSpot IP Binding bypass rule for the camera's MAC address:

```routeros
/ip hotspot ip-binding add mac-address=18:EF:3A:D0:EC:77 type=bypassed comment="CC Camera - 01354210325"
```

### Verification (`/ip/hotspot/ip-binding/print detail`)

| ID | MAC Address | Server | Type | Bypassed | Disabled | Comment |
|---|---|---|---|---|---|---|
| `*1` | `18:EF:3A:D0:EC:77` | `all` | `bypassed` | `true` | `false` | `CC Camera - 01354210325` |

## Expected behavior

As soon as the CC camera connects to the Wi-Fi AP / network and receives an IP address via DHCP (or uses static IP in `10.21.0.0/19`), MikroTik will automatically bypass the HotSpot captive portal for this MAC address and grant immediate internet access.

## Rollback

To remove the binding:
```routeros
/ip hotspot ip-binding remove [find mac-address="18:EF:3A:D0:EC:77"]
```
