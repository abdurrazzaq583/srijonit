# Sarker Computer's — VLAN 901 (VLAN-H-901) + hotspot move

**Device:** `Sarker-ca9661ed-dfaf-4cf0-9c93-ab07e84ea9f3` · CCR1036-8G-2S+ · RouterOS **7.24.6 (long-term)**
**Access:** Torongo API `vpn.torongo.app:50008` (user `Torongo`) · management via SSTP `Torongo-VPN` (10.10.0.9)
**Applied:** 2026-12-01 ~19:27 (router time)
**Backup:** `before-vlan901` (binary backup + `/export before-vlan901`)

---

## 1. Ki chilo (before)

Router e **kono bridge nei, kono VLAN nei** — ether2 ekta flat hotspot LAN.

| Item | Before |
|---|---|
| IP address | `192.168.56.80/20` on **ether2** |
| DHCP server | `dhcp1` on **ether2**, pool `dhcp_pool1` (192.168.48.1–192.168.63.254) |
| Hotspot | `hotspot1` on **ether2**, profile `hsprof2` (RADIUS → Torongo cloud) |
| VLAN | none |
| WAN | `pppoe-out1` + `Torongo-VPN` (SSTP) — hotspot er sathe somporko nei |

## 2. Ki kora hoyeche (after)

| Item | After |
|---|---|
| VLAN interface | **`VLAN-H-901`** · vlan-id **901** · parent **ether2** · running |
| IP address | `192.168.56.80/20` → **VLAN-H-901** (same IP, same subnet) |
| DHCP server | `dhcp1` → **VLAN-H-901** |
| Hotspot | `hotspot1` → **VLAN-H-901** |
| ether2 | trunk only (kono IP nei) — shudhu **tagged VLAN 901** pass korbe |
| Hotspot dynamic firewall/NAT rules | nijei `VLAN-H-901` e regenerate hoyeche |

RouterOS commands (same as `vlan901-hotspot.rsc`):

```rsc
/interface vlan add name=VLAN-H-901 vlan-id=901 interface=ether2 comment="Hotspot VLAN 901 (Sarker)"
/ip address set [find address="192.168.56.80/20"] interface=VLAN-H-901
/ip dhcp-server set [find name=dhcp1] interface=VLAN-H-901
/ip hotspot set [find name=hotspot1] interface=VLAN-H-901
```

## 3. Verification (router theke)

| Check | Result |
|---|---|
| `/interface vlan print` | `VLAN-H-901` vlan-id=901, interface=ether2, **running=true** |
| `/ip address print` | `192.168.56.80/20` on VLAN-H-901 ✔ |
| `/ip dhcp-server print` | `dhcp1` interface=VLAN-H-901, invalid=false ✔ |
| `/ip hotspot print` | `hotspot1` interface=VLAN-H-901, proxy-status=running ✔ |
| `/ip route print` | `192.168.48.0/20` via **VLAN-H-901** ✔ |
| Log | `VLAN-H-901 link up` + 3 ta "changed by api:Torongo" entry ✔ |

## 4. ⚠ Zaruri — ether2 er AP/switch e VLAN 901 tag korte hobe

`VLAN-H-901` er counter: **rx-packet = 0** (ekhono kono tagged packet ashche na)।
Orthath ether2 te je AP/switch lagano ache, se ekhono **untagged** pathacche — tai oi port e
hotspot user dhora porche na, DHCP o pacche na.

AP/switch e ekta kaj korte hobe:

- **Managed switch / MikroTik AP:** ether2 er dike port ta **trunk** koro ar hotspot SSID/VAP e
  **VLAN ID 901** set koro (tagged)।
- **Untagged AP (VLAN support nei):** switch e ether2 er port e **PVID 901** (untagged access port)
  dilei cholbe — tokhon AP er dike tag dekhabe na, kintu router er dike 901 tag hobe।

AP/switch VLAN tag na korte parle **rollback** (niche) — tokhon hotspot abar ether2 te untagged chalbe.

## 5. Rollback (jodi lage)

```rsc
/ip hotspot     set [find name=hotspot1] interface=ether2
/ip dhcp-server set [find name=dhcp1]     interface=ether2
/ip address     set [find address="192.168.56.80/20"] interface=ether2
/interface vlan remove [find name=VLAN-H-901]
```

Ba puro config ferot: `/system backup load name=before-vlan901` (reboot hobe)।

## 6. Notun client (VLAN 901) er jonno

- Network: `192.168.48.0/20`, gateway/DNS `192.168.56.80`
- Hotspot DNS name: `wifi.login`
- Portal: `hotspot/sarker-computers-offline-portal-2026-12-01`
- Auth: RADIUS (`188.42.81.135`, auth 2812 / acct 2813) + mac-cookie
