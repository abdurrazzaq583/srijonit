# WhatsApp-only VPN package — CHR (Bahrain) + local MikroTik hotspot

Ei folder e pura setup ache: **CHR = VPN server + package bandwidth enforcer**, ar
**local MikroTik = hotspot + only-WhatsApp allow + tunnel client**. Niche step-by-step
Bangla guide, tarpor script gulo.

```
 [User er phone]
       | WiFi
       v
 [Local MikroTik hotspot] --shudhu WhatsApp (WA_DST)--> [SSTP tunnel TCP/443] --> [CHR Bahrain] --> Internet --> WhatsApp
       |                                                        |
       +--> baki sob traffic: DROP (WhatsApp-only package)       +--> package rate-limit (2M/5M/10M)
                                                                +--> only-WhatsApp firewall (defense in depth)
```

Keno VPN: GCC/Bahrain er onek ISP **WhatsApp VoIP call block/throttle** kore. SSTP
(TCP 443, TLS er vitore) diye gele ISP bujhte pare na, tai call chole. Ar CHR theke
apni package onujayi speed control korte paren.

> **Live server already done (2026-12-07):** `vpn.torongo.app` / `38.60.235.19` CHR e
> duita ready WhatsApp tunnel (`wa-5m`, `wa-10m`) add kora hoyeche — existing config
> e kono change chara. Ki ki bosano holo, client steps, test ar rollback:
> **`SERVER-LIVE-wa-tunnels.md`** dekun.

> **Notun Mumbai server done (2026-12-09):** `TRG-Edge-01` / `m-vpn.torongo.app` /
> `45.79.121.156` e ৮ tier-er **৫০টি WhatsApp tunnel** + **১০টি remote-access VPN**
> (MikroTik management) add kora hoyeche — purono `10.10.0.0/16` config er kono
> change chara. Live SSTP login test pass. Details: **`MUMBAI-SERVER-LIVE.md`**.

> **Notun server (3.111.146.233, CHR 7.25.2) — plan ready:** ৪টি `WhatsApp Tunnel`
> + ৪টি `Remote VPN` বানানোর ধাপে ধাপে রোডম্যাপ: **`NEW-SERVER-ROADMAP.md`**.
> এখনো ওই সার্ভারে কিছু করা হয়নি — শুধু প্ল্যান।

---

## 1. Kon VPN type use korben?

| Type | Port | Kothay valo | Problem |
|---|---|---|---|
| **SSTP** ✅ recommended | TCP 443 | Sob jaygay kaj kore, ISP block kore na, TLS er vitore | Ektu overhead, CPU |
| L2TP/IPsec | UDP 500/1701/4500 | MikroTik native, easy | Onek ISP ei UDP port block/throttle kore |
| PPTP ❌ | TCP 1723 | — | Insecure, modern RouterOS e deprecated |
| WireGuard | UDP 51820 | Fastest, kom CPU | PPP profile/rate-limit nei, UDP block hole cholbe na |
| PPPoE | Layer-2 | Sudhu same LAN/broadcast e | **Internet er upor diye PPPoE VPN hoy na** |

**"PPPoE VPN" bole kichu hoy na** — PPPoE holo layer-2 protocol, same switch/LAN chara
cholbe na. Internet er upor diye username/password wala VPN chaile **SSTP ba L2TP**
use korun (duitai PPP based, tai `/ppp secret`, `/ppp profile`, rate-limit sob same).

Ei guide **SSTP** ke primary dhore lekha; L2TP ar WireGuard er alada script o deoa ache.
SSTP er por L2TP/WireGuard add korte chaile `01` import er **pore** `02` / `03` import
korun — script nije thekei firewall rule er order thik kore ney.

> CHR management: `01` er firewall SSH (22) block kore dey. SSH diye manage korte chaile
> `01` er input section e `protocol=tcp dst-port=22` accept rule add korun.

---

## 2. CHR ready checklist

1. **CHR license** — free CHR = **1 Mbps** total! Trial 60 din full speed. Production e
   P1 / P10 / P-Unlimited license lagbe, noile 5M/10M package cholbe na.
2. **Public IP** — cloud er public IP directly CHR er `ether1` e, ba NAT + port forward.
3. **Cloud firewall / security group** — open korun:
   - SSTP: `TCP 443`
   - L2TP: `UDP 500,1701,4500` + IPsec ESP
   - WireGuard: `UDP 51820`
4. **DDNS** — CHR e `/ip cloud set ddns-enabled=yes` diye `xxxx.sn.mynetname.net` nin,
   local router e oi hostname use korben (IP change holeo cholbe).
5. **Time** — `/system clock` NTP on rak hun (certificate ar log er jonno).

---

## 3. CHR e VPN server + package banano (SSTP)

CHR e import korun (order important):

```
00-meta-whatsapp-ips.rsc      -> WA_DST list (34 ta Meta CIDR)
01-chr-sstp-server.rsc        -> cert, pool, profile, sstp server, secrets, NAT, firewall
```

Import er age `01` file e ei placeholder gulo replace korun:

| Placeholder | Ki diben |
|---|---|
| `<WAN_IP>` `<PREFIX>` `<WAN_GATEWAY>` | CHR er public IP/gateway (DHCP hole WAN block comment) |
| `<ADMIN_IP>` | apnar office/home IP (Winbox access) |
| `<PASSWORD>` | protita secret er strong password (12+ char) |

### 3.1 Package = PPP profile

`/ppp profile` e `rate-limit=rx/tx`:

- `rate-limit=5M/5M` → client theke upload 5M, client er dike download 5M
- `rate-limit=5M/10M` → upload 5M, download 10M

Script e ready: `WA-2M`, `WA-5M`, `WA-10M`. Notun package chaile:

```
/ppp profile add name=WA-20M local-address=10.99.0.1 remote-address=wa-pool \
    dns-server=1.1.1.1,8.8.8.8 rate-limit=20M/20M change-tcp-mss=yes \
    comment="WhatsApp 20 Mbps package"
```

### 3.2 Secret = ekta site + ekta package

Naming convention: `<site>-<package>` — e.g. `site1-wa5`, `site2-wa10`.

```
/ppp secret add name=site2-wa10 password="StrongPass123" service=sstp \
    profile=WA-10M comment="Site2 WhatsApp 10M"
```

> Ekta local router theke 3 ta package chalate chaile 3 ta secret lagbe
> (`site1-wa2`, `site1-wa5`, `site1-wa10`) — protita alada tunnel, alada rate-limit.

### 3.3 Bandwidth kothay lagbe — per-user na per-site?

| Layer | Ki limit hoy | Kothay set |
|---|---|---|
| CHR PPP profile | oi **tunnel/site** er total WhatsApp bandwidth | CHR `/ppp profile` |
| Hotspot user profile | **per user** speed | local `/ip hotspot user profile` |

Duito eksathe rakhen:
- Hotspot profile e per-user `rate-limit=5M/5M`
- CHR profile e tunnel er aggregate limit. Jodi ek tunnel e 10 jon 5M user thake,
  CHR e `rate-limit=50M/50M` din (noile sob mile 5M e atke jabe)।

### 3.4 Only-WhatsApp enforce (CHR side)

`01` script er firewall already:
1. `10.99.0.0/24` → `WA_DST` accept
2. DNS (53) accept
3. baki sob **drop**

Tai CHR e kono client jodi WhatsApp chara onno kichu pathate chay, CHR ekei block hobe.
Local router er rule ta first line of defense, CHR ta second line.

---

## 4. Local MikroTik (hotspot router) setup

Import order:

```
00-meta-whatsapp-ips.rsc                    -> WA_DST
11-client-hotspot-whatsapp-package.rsc      -> package profile + only-WhatsApp firewall
10-client-sstp-packages.rsc                 -> sstp client tunnel + route + mangle
```

`10` file e replace korun: `<CHR_HOST_OR_IP>` (CHR DDNS/IP), `<PASSWORD>` (secret er
password, package onujayi).

### 4.1 Kaj kivabe

1. `11` hotspot user-profile banay: `WA-2M` / `WA-5M` / `WA-10M`
   - `rate-limit` = per-user speed
   - `address-list=HS-WA5` → user login korlei tar IP `HS-WA5` list e chole jay,
     logout korle list theke chole jay (tai "active user" concept automatic)
2. `10` oi list dekhe mangle kore: `src-address-list=HS-WA5` + `dst-address-list=WA_DST`
   → `routing-mark=WA5`
3. `WA5` routing table er default route `sstp-wa5` tunnel diye → CHR
4. `11` er firewall: `HS-WA5` user er jonno sudhu WhatsApp + DNS + NTP + captive-check
   allow, baki sob drop

### 4.2 Package map

| Hotspot profile | Address list | Routing table | Tunnel | CHR secret | CHR profile |
|---|---|---|---|---|---|
| WA-2M | HS-WA2 | WA2 | sstp-wa2 | site1-wa2 | WA-2M |
| WA-5M | HS-WA5 | WA5 | sstp-wa5 | site1-wa5 | WA-5M |
| WA-10M | HS-WA10 | WA10 | sstp-wa10 | site1-wa10 | WA-10M |

### 4.3 Notun user banano

```
/ip hotspot user add name=rafiq password=1234 profile=WA-5M comment="Rafiq - WA 5M"
```

Hotspot login page e user `rafiq` / `1234` diye login korbe, tarpor sudhu WhatsApp
chalbe, 5 Mbps limit e, ar traffic CHR diye jabe.

> Hotspot `rate-limit` o CHR er moto `upload/download`: `1M/5M` = 1M up, 5M down.
> Symmetric package hole `5M/5M` din.

> `HS-WAx` list e `192.0.2.99` ekta dummy entry thake — eta script er reference
> rakhar jonno, muchben na. Asol user IP login korle alada add hoy.

### 4.4 Sudhu ekta package diye start korte chaile

`10` ar `11` file theke WA-2M/WA-10M block gulo comment out korun, sudhu WA-5M rak hun.

---

## 5. Test checklist

**CHR e:**
```
/ppp active print                       # client connect hoyeche?
/interface sstp-server monitor 0        # server running?
/tool torch interface=<sstp-site1-wa5>  # tunnel e traffic ashteche?
```

**Local router e:**
```
/interface sstp-client print            # R (running) ache?
/ip route print where routing-table=WA5 # route active (A S)?
/ip hotspot active print                # user login ache?
/ip firewall address-list print where list=HS-WA5   # user er IP ache?
/tool torch interface=sstp-wa5          # WhatsApp traffic tunnel e jacche?
```

**Phone e:** hotspot e login → WhatsApp chat + voice call test. Call na gele
troubleshooting dekhen.

---

## 6. Troubleshooting

| Problem | Somadhan |
|---|---|
| Tunnel connect hoy na | `/log print where topics~"sstp"` dekhun; CHR e 443 open? password thik? `verify-server-certificate=no` ache? |
| Tunnel up, WhatsApp jay na | `/ip route print where routing-table=WA5` — route `A S` ache? `sstp-wa5` up? |
| WhatsApp text chole, call e awaj nei | MSS clamp rule ache kina; `/interface sstp-client set sstp-wa5 mtu=1400 mru=1400`; CHR e `change-tcp-mss=yes` |
| Kichu call media ashe na | WhatsApp call kichu khetre Meta chara onno IP o use kore. `/ip firewall connection print` kore oi dst IP `WA_DST` e add korun |
| User full internet pachhe | `11` er drop rule `WA-PKG: block rest ...` forward chain e `accept` gulo er **niche** ache kina dekhun (`/ip firewall filter print`) |
| Speed 1 Mbps e atke | CHR free license. `/system license print` — P1/P10 lagbe |
| CHR e client er traffic drop | CHR filter e `WA-CHR: clients ONLY whatsapp` rule ta `clients to whatsapp` accept er niche ache kina dekhun |
| Hotspot login page khule na | `11` er walled-garden/captive allow rules ache kina; login page er domain o walled-garden e din |

---

## 7. Billing / expiry (optional)

- Manual: hotspot user + comment e expire date likhe rakhen.
- Automatic: apnar **SmartISP / RADIUS** theke hotspot user profile `WA-5M` assign kore
  din — profile name same thakle ei setup automatically kaj korbe.
- CHR e PPP secret o RADIUS diye auth korte paren (`/radius add ...`), tahole site
  add korle secret manually banate hobe na.

---

## 8. Security

- Secret password 12+ char, protita site/package alada.
- CHR Winbox port 8291 publicly open korben na — `<ADMIN_IP>` restrict korun ba VPN
  theke manage korun.
- `.rsc` file e kono asol password nei — placeholder ache. Password router ei thakbe.
- Ei folder GitHub e jay na (`*.rsc` workspace `.gitignore` e), MEGA sync e thake.

---

## 9. Rollback

```
# local router
/import file-name=98-client-rollback.rsc

# CHR
/import file-name=99-chr-rollback.rsc
```

---

## 10. File list

| File | Kothay | Kaj |
|---|---|---|
| `00-meta-whatsapp-ips.rsc` | dui dike | WA_DST (Meta AS32934) |
| `01-chr-sstp-server.rsc` | CHR | SSTP server + package profile/secret + NAT/firewall |
| `02-chr-l2tp-server.rsc` | CHR | L2TP/IPsec alternative |
| `03-chr-wireguard-server.rsc` | CHR | WireGuard alternative (queue based limit) |
| `10-client-sstp-packages.rsc` | local | 3 tunnel + route + mangle + NAT + MSS |
| `11-client-hotspot-whatsapp-package.rsc` | local | hotspot package + only-WhatsApp firewall |
| `98-client-rollback.rsc` | local | local side undo |
| `99-chr-rollback.rsc` | CHR | CHR side undo |
