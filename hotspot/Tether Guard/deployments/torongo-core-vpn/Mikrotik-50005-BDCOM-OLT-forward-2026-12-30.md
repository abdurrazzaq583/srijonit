# MikroTik 50005 — BDCOM OLT Public Web Forwarding Completed (2026-12-30)

## Target / topology

- **Client MikroTik:** `vpn.torongo.app:50005` (API 8728) — identity `Mikroitk-0382368c-6151-4c63-b213-de0079b00ed2`
- **Board / ROS:** MikroTik CCR1009-7G-1C-1S+ (tile), RouterOS `7.25.1`
- **Hub:** `38.60.235.19` (`Torongo-Core-VPN`), client tunnel IP `10.10.0.6` via SSTP interface `Torongo-VPN`
- **Detected OLT:** BDCOM P3600-08 8-port OLT (`bdcom_8port_olt` / `Juwel_OLT`), MAC `00:18:93:00:0B:00`, Management IP `192.168.0.1`
- **Pre-change backups:**
  - Client router: `before-olt-ap-forward-20261230.backup`
  - Torongo VPN Hub: `before-50005-bdcom-hub-20261230.backup`

## What was configured

### 1. MikroTik Management IP (`/ip/address`)
Added management IP to `sfp-sfpplus1` so the router can communicate directly with the BDCOM OLT:
- `address=192.168.0.2/24`, `interface=sfp-sfpplus1`, `comment=OLT-BDCOM-MGMT`
- Verification: Ping `192.168.0.1` -> 0.6 ms RTT, 0% packet loss; ARP resolved to BDCOM MAC `00:18:93:00:0B:00`.

### 2. Client MikroTik Port Forwarding (`/ip/firewall/nat`)

| Rule ID | Chain | Rule | Comment |
|---|---|---|---|
| `*25` | `dstnat` | tcp `dst-port=20278`, `in-interface=Torongo-VPN` → `to-addresses=192.168.0.1`, `to-ports=80` | `BDCOM Juwel OLT via hub 20278` |
| `*26` | `srcnat` | tcp `dst-address=192.168.0.1`, `dst-port=80`, `out-interface=sfp-sfpplus1` → `action=masquerade` | `BDCOM OLT web SNAT` |
| `*27` | `dstnat` | tcp `dst-port=20279`, `in-interface=Torongo-VPN` → `to-addresses=192.168.0.1`, `to-ports=443` | `BDCOM Juwel OLT HTTPS via hub 20279` |
| `*28` | `srcnat` | tcp `dst-address=192.168.0.1`, `dst-port=443`, `out-interface=sfp-sfpplus1` → `action=masquerade` | `BDCOM OLT HTTPS SNAT` |

### 3. VPN Hub Port Forwarding (`38.60.235.19`)

| Chain | Rule | Comment |
|---|---|---|
| `dstnat` | tcp `dst-port=20278` → `to-addresses=10.10.0.6`, `to-ports=20278` | `TRG-OLT-BDCOM-Torongo10066` |
| `dstnat` | tcp `dst-port=20279` → `to-addresses=10.10.0.6`, `to-ports=20279` | `TRG-OLT-BDCOM-HTTPS-Torongo10066` |

## Result / verification

- **Public Web URLs:**
  - **HTTP:** `http://38.60.235.19:20278/` (বা `http://vpn.torongo.app:20278/`)
- **Port check:**
  - TCP `38.60.235.19:20278` = **OPEN**
- **HTTP response check:**
  - HTTP GET returns `401 Unauthorized` (BDCOM Web Management authentication prompt received directly over public internet).
- **NAT counters:**
  - Rule `*25` registered incoming packets and forwarded successfully to `192.168.0.1:80`.

## Access instructions

ব্রাউজারে সরাসরি নিচের লিংকটি ওপেন করুন (কোনো ভিপিএন সফটওয়্যার লাগবে না):
- 👉 **`http://vpn.torongo.app:20278`**

বক্স আসলে BDCOM OLT-এর ইউজারনেম ও পাসওয়ার্ড দিলে সরাসরি ওয়েব ম্যানেজমেন্ট কনসোলে লগইন হয়ে যাবে।

## Security note

- ওলটি ওয়েব ইন্টারফেসটি এখন পাবলিক ইন্টারনেটে পোর্টে উন্মুক্ত। ওলটির ডিফল্ট পাসওয়ার্ড পরিবর্তন করে শক্ত পাসওয়ার্ড ব্যবহার করুন।
- কোনো পাসওয়ার্ড এই ফাইলে সংরক্ষণ করা হয়নি।
