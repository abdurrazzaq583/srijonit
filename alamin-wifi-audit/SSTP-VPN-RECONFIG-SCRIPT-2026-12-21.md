# SSTP VPN / Management API reconnect script — 2026-12-21

## কেন API/management access নেই
- আমার কাছে রাউটারের আলাদা কোনো direct access নেই। API (`vpn.torongo.app:50026`) আসে **Torongo hub → রাউটারের SSTP client (`Torongo-VPN`) tunnel** দিয়ে (রাউটার local IP `10.10.0.27`).
- রাউটারের SSTP tunnel ডাউন হলে (`Torongo-VPN` reconnect না হলে) API `:50026` unreachable হয়ে যায় — এখন ঠিক তাই হয়েছে (14:40 থেকে)।
- কারণ হতে পারে:
  1. `pppoe-out5` connect হচ্ছে না / `out1–out3` disable করা, তাই রাউটারের internet নেই।
  2. EDC লাইনে DNS (`1.1.1.1, 8.8.8.8`) কাজ করছে না → `vpn.torongo.app` resolve হচ্ছে না।
  3. EDC ISP outbound TCP 443 (SSTP) ব্লক করছে।
- Tunnel ফিরলে API নিজে থেকেই ফিরে আসবে।

---

## Winbox Terminal-এ Diagnostic script
```rsc
/interface/pppoe-client/print where name~"pppoe-out"
/ip/route/print where dst-address=0.0.0.0/0
/ping 1.1.1.1 count=4
/ping 8.8.8.8 count=4
/resolve vpn.torongo.app
/ping 38.60.235.19 count=4
/log/print where topics~"ppp|sstp"
```

## সবচেয়ে আগে: internet আছে কিনা নিশ্চিত করুন
`pppoe-out5` connected না হলে সাময়িকভাবে পুরোনো লাইন চালু করুন:
```rsc
/interface/pppoe-client/set [find name="pppoe-out1"] disabled=no
:delay 8s
/interface/pppoe-client/print where name="pppoe-out1"
/ping 1.1.1.1 count=4
```
(Internet ফিরলে Tunnel/API নিজেই ফিরে আসবে; এরপর নিচের script দেখে out5 ঠিক করা যাবে।)

---

## Script 1 — Quick fix: existing `Torongo-VPN` SSTP client কে IP দিয়ে reconnect (DNS bypass)
```rsc
/interface/sstp-client/set [find name="Torongo-VPN"] connect-to=38.60.235.19 port=443 disabled=no
:delay 10s
/interface/sstp-client/monitor [find name="Torongo-VPN"] once
/interface/sstp-client/print where name="Torongo-VPN"
```
- `connect-to=38.60.235.19` দিলে DNS লাগবে না (`vpn.torongo.app` = `38.60.235.19`)।
- Tunnel connected হলে `IP → Addresses`-এ `Torongo-VPN`-এ `10.10.0.27` দেখাবে এবং `:50026` API ফিরে আসবে।

## Script 2 — SSTP client নতুন করে তৈরি (recreate)
> `password` জায়গায় আগের `Torongo-VPN`-এর password বসান (Winbox: PPP → SSTP Client → Torongo-VPN)। এখানে secret লেখা নেই।

```rsc
/interface/sstp-client/remove [find name="Torongo-VPN"]
/interface/sstp-client/add name="Torongo-VPN" \
    connect-to=38.60.235.19 port=443 \
    user="alaminppoe" password="<EXISTING_TORONGO_SSTP_PASSWORD>" \
    profile=default-encryption certificate=none \
    verify-server-certificate=no verify-server-address-from-certificate=no \
    keepalive-timeout=60 add-default-route=no dial-on-demand=no \
    authentication=pap,chap,mschap1,mschap2 tls-version=any ciphers=aes256-sha \
    add-sni=no disabled=no comment="Torongo Live Line"
:delay 10s
/interface/sstp-client/monitor [find name="Torongo-VPN"] once
/ip/address/print where interface="Torongo-VPN"
/ip/route/print where dst-address=0.0.0.0/0
```
- প্রতিটি line আলাদা করে paste করলে ভালো (Winbox Terminal-এ `\` line continuation কাজ করে না; এক লাইনেই পুরো `/interface/sstp-client/add ...` দিন)।
- এক লাইনে:
```rsc
/interface/sstp-client/add name="Torongo-VPN" connect-to=38.60.235.19 port=443 user="alaminppoe" password="<EXISTING_TORONGO_SSTP_PASSWORD>" profile=default-encryption certificate=none verify-server-certificate=no verify-server-address-from-certificate=no keepalive-timeout=60 add-default-route=no dial-on-demand=no authentication=pap,chap,mschap1,mschap2 tls-version=any ciphers=aes256-sha add-sni=no disabled=no comment="Torongo Live Line"
```

## Tunnel ওঠার পর যাচাই
```rsc
/interface/sstp-client/print where name="Torongo-VPN"
/interface/sstp-client/monitor [find name="Torongo-VPN"] once
/ip/address/print where interface="Torongo-VPN"
/ping 38.60.235.19 count=4
```
- `running=true` এবং `local-address=10.10.0.27` (tunnel IP) দেখালে আমি আবার `vpn.torongo.app:50026` দিয়ে রাউটারে ঢুকতে পারব; তখন VLAN 102 → ether2 সহ বাকি কাজ করে দেব।

## যদি SSTP তবুও না ওঠে
1. `ping 1.1.1.1` / `ping 38.60.235.19` fail → WAN/internet সমস্যা (out5 connected কিনা দেখুন)।
2. `resolve vpn.torongo.app` fail → DNS; EDC-র দেওয়া DNS বা `8.8.8.8` দিয়ে `/ip/dns/set servers=...` করুন।
3. Ping 38.60.235.19 OK কিন্তু SSTP connect fail → EDC ISP TCP 443 আটকাচ্ছে; hub provider-কে জানান বা অন্য port/ISP দরকার।
4. Log দেখুন: `/log/print where topics~"sstp|ppp"`।

*No credentials/secrets are stored in this file.*

---

## Update 2026-12-21 15:19 (after terminal output from user)
- **`pppoe-out5` এখন RUNNING** (`3 R ;;; EDC WAN5 via ether1`, `ac-name` connected) এবং `ping 1.1.1.1` 0% loss ~5 ms ✅ — EDC internet ঠিক আছে। `pppoe-out1/2/3` আর running নেই (Boalia কেবল ether1-এ নেই)।
- `Torongo-VPN` SSTP client **remove হয়ে গেছে** (monitor: disconnected, tunnel address নেই) — তাই API down।
- পুরোনো client-এর আসল সেটিংস (রাউটারের আগের কনফিগ থেকে): `connect-to=vpn.torongo.app port=443 user=alaminppoe profile=default-encryption keepalive-timeout=60 add-default-route=no dial-on-demand=no authentication=pap,chap,mschap1,mschap2 tls-version=any ciphers=aes256-sha add-sni=no`.
- এক লাইনে আবার তৈরি করার কমান্ড (password = আগের SSTP password):

```rsc
/interface/sstp-client/add name="Torongo-VPN" connect-to=38.60.235.19 port=443 user="alaminppoe" password="<SSTP_PASSWORD>" profile=default-encryption certificate=none verify-server-certificate=no verify-server-address-from-certificate=no keepalive-timeout=60 add-default-route=no dial-on-demand=no authentication=pap,chap,mschap1,mschap2 tls-version=any ciphers=aes256-sha add-sni=no disabled=no comment="Torongo Live Line"
:delay 10s
/interface/sstp-client/monitor [find name="Torongo-VPN"] once
/ip/address/print where interface="Torongo-VPN"
```
- `running=true` + `10.10.0.27` ফিরলেই API `:50026` ফিরে আসবে।

## Update 2026-12-21 15:28 — EDC path-এ SSTP handshake timeout
- Hub `vpn.torongo.app:443` ঠিক আছে (TLS handshake OK, cert CN=vpn.torongo.app), রাউটার থেকে `ping 38.60.235.19` 0% loss ~6 ms।
- কিন্তু রাউটারে `Torongo-VPN` log: `handshake timed out (6)` — অর্থাৎ TCP/TLS handshake শেষ হচ্ছে না (সম্ভবত EDC-তে TCP 443 ব্লক বা PPPoE MTU/MSS সমস্যা)।
- `vpn2.autoisp.com:10017` শুধু Winbox-এর জন্য (TCP খোলে কিন্তু API/HTTP/TLS কিছুই reply করে না) — তাই ওই port দিয়ে API-তে ঢোকা যায় না।
- পরীক্ষা: (1) `/tool/netwatch` দিয়ে রাউটার→38.60.235.19:443 TCP reachability; (2) `pppoe-out5` এর `max-mtu/max-mru=1400` করে reconnect দিলে SSTP handshake হয় কিনা।
