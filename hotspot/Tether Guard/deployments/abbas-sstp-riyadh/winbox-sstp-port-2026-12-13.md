# Abbas-এর SSTP VPN রাউটারে Winbox: পোর্ট কী, আর এখন কেন ঢোকা যাচ্ছে না

তারিখ: 2026-12-13 · ধরন: read-only diagnosis (কোনো config change নেই)
ডেটা সোর্স: Mumbai VPN hub-এর live API + `38.60.235.19` port scan + Abbas-এর `backup_public.rsc`

> **নোট:** এটি `50006` ডিভাইস নয়। `50006` = `RB1100AHx2` (ROS 6.49.18, hotspot/RADIUS, SSTP `10.10.0.7`)।
> এই রিপোর্টের ডিভাইস = Abbas-এর `RB2011UiAS` (ROS 7.25.3, Riyadh/STC, SSTP `10.10.0.2`)।

---

## ১. এক লাইনে উত্তর

**Winbox-এর পোর্ট সবসময় `8291` — SSTP টানেল পোর্ট বদলায় না।**

Abbas-এর রাউটার Mumbai hub-এ tunnel IP পেয়েছে **`10.10.0.2`**, hub নিজে **`10.10.0.1`**।
তাই VPN-এর ভেতর থেকে Winbox-এ বসাতে হবে:

| Field | Value |
|---|---|
| Connect To | `10.10.0.2` |
| Port | `8291` |
| User | Abbas-এর রাউটারের admin |

কিন্তু **এই মুহূর্তে ওই টানেলে ডেটা একমুখী** (hub পাঠায়, client ফেরত দেয় না) — নিচের ৫ নম্বর অংশ দেখুন। তাই `10.10.0.2:8291` এখন খুলবে না, যদিও PPP সেশন "connected" দেখাচ্ছে।

`vpn.torongo.app:60006` বা `50006` — এগুলো **MikroTik-এর পোর্ট নয়**, platform-এর relay port। Winbox-এ ওগুলো বসালে লগইন হবেই না।

---

## ২. Live যাচাই — Mumbai hub

| আইটেম | ফল |
|---|---|
| Identity | `TRG-Edge-01` |
| Platform | CHR (x86_64), RouterOS 7.15.2, uptime 3d 23h |
| WAN | `45.79.121.156/24`, gateway `45.79.121.1` |
| SSTP server | চালু (tcp 443 input accept) |
| `/ip service` | winbox `8291` enabled, api `8728` enabled, ssh `22` enabled, www/www-ssl/api-ssl disabled |
| `/ppp/active` | `abbas` · service `sstp` · caller-id `37.224.164.125` · address **`10.10.0.2`** · uptime একটানা বাড়ছে (3m24s → 6m13s) |
| `/ip/address` | `sstp-abbas` = `10.10.0.1/32` (hub side) |
| `/ppp/profile` | `torongo-vpn-profile` · local-address `10.10.0.1` · remote pool `10.10.0.2–10.10.254.254` · rate-limit নেই |
| `/ip route` | `10.10.0.2/32 via <sstp-abbas>`, active |
| `/ip firewall nat` | **কোনো dstnat rule নেই** (শুধু ৪টি srcnat masquerade) |

`37.224.164.125` = **Riyadh, Saudi Arabia (STC)** — এবং RB2011 export-এর clock `Asia/Riyadh`। অর্থাৎ এই `abbas` সেশনটাই Riyadh-এর ডিভাইস।

### পোর্ট স্ক্যান — `38.60.235.19` (vpn.torongo.app, Dhaka/Kaopu Cloud)

| Port | ফল | অর্থ |
|---|---|---|
| 50004, 50005, 60004, 60005, 60002 | OPEN | অন্য ডিভাইসের relay সচল (control) |
| **50006, 60006** | **closed (timeout)** | platform slot 50006-এর relay নেই |
| 8291, 8728, 443, 22 | OPEN | ওই বক্সের নিজের সার্ভিস |
| 50001, 60001 | closed | 50001 ডিভাইসও এই মুহূর্তে অফলাইন |

প্যাটার্ন পরিষ্কার: `500xx` = API relay, `600xx` = Winbox relay (slot নম্বর = ডিভাইস আইডি)। 50006/60006 closed মানে ওই স্লটের relay প্রসেস/listener নেই।

---

## ৩. Winbox পোর্ট vs VPN পোর্ট — কোথায় কী

| জিনিস | পোর্ট | কোথায় |
|---|---|---|
| Winbox (রাউটার ম্যানেজমেন্ট) | **8291** | ডিভাইসের নিজের IP-তে (এখানে `10.10.0.2`) |
| API | 8728 | ডিভাইস/hub |
| SSTP tunnel | 443 (TCP) | hub-এর public IP-তে |
| Platform relay (dashboard-এর "online Winbox") | 50006 / 60006 | `38.60.235.19`-এ, ভেতরে ডিভাইসের 8728/8291-এ ম্যাপ করা |

SSTP একটি Layer-3 (routed) টানেল — এতে port-forward/NAT হয় না। তাই টানেলের ভেতরে ডিভাইসের Winbox আগের মতোই `8291`-এ শোনে, শুধু ঠিকানা বদলে `10.10.0.2` হয়।

**গুরুত্বপূর্ণ:** `45.79.121.156:8291`-এ Winbox দিয়ে ঢুকলে ঢুকবেন **hub (TRG-Edge-01)**-এ, Abbas-এর রাউটারে নয়। Abbas-এর রাউটার আলাদা ডিভাইস, তার ঠিকানা টানেলের ভেতরে `10.10.0.2`।

---

## ৪. `backup_public.rsc` (RB2011UiAS) থেকে যা পাওয়া গেল

- এটি **full binary backup নয়** — sanitized `/export` (RouterOS 7.25.3, 2026-12-12 22:00:35, clock `Asia/Riyadh`)। password/user/address বাদ দেওয়া।
- `sstp-client`: `connect-to=vpn.torongo.app`, `user=Abbasvivpn`, `profile=default-encryption`, `disabled=no`।
- **`/ip address` সেকশনই নেই** → `bridge1`-এ কোনো IP নেই; অর্থাৎ LAN পোর্ট থেকে Winbox করা যাবে না, একমাত্র পথ টানেলের `10.10.0.2`।
- **`/ip firewall filter` নেই** → পুরো ডিভাইস open (যেকোনো দিক থেকে 8291/8728/22 খোলা থাকবে যেখানে পৌঁছানো যায়)।
- `/ip service`-এ শুধু `set api max-sessions=100` — অর্থাৎ `api` enable করা নেই (ROS 7-এ default disabled); winbox default `8291`-এই আছে।
- `/ip cloud ddns-enabled=yes`; `/interface l2tp-server enabled=yes use-ipsec=yes`; `/ip pool vpn = 192.168.89.2–192.168.89.255`; NAT masquerade শুধু `192.168.89.0/24`-এর জন্য (LAN `192.168.88.0/24`-এর masquerade নেই)।
- **নাম মিলছে না:** export-এ client user `Abbasvivpn`, কিন্তু Mumbai hub-এর `/ppp/secret`-এ `Abbasvivpn` নেই — আছে `abbas` (profile `torongo-vpn-profile`)। অর্থাৎ export-টি হয় পুরোনো, নয়তো অন্য ইউনিটের; বর্তমানে connected সেশনটি `abbas` ইউজারনেমে।

---

## ৫. কেন `10.10.0.2:8291` এখন কাজ করবে না (প্রমাণ)

1. `/ping 10.10.0.2` hub থেকে → **100% packet loss** (10/10, দুবার চেষ্টা, `src-address=10.10.0.1` দিয়েও একই)।
2. Byte counter, ১০টি ping-এর ঠিক আগে/পরে:

| সময় | tx-byte | rx-byte |
|---|---|---|
| ping-এর আগে | 882 | 5,425 |
| ১০টি ping-এর পরে | **1,442** (+560) | **5,425** (+0) |

অর্থাৎ hub যা পাঠায় তা ইন্টারফেস থেকে বেরোচ্ছে, কিন্তু client থেকে **একটি বাইটও** ফেরত আসছে না।
3. একই সময়ে PPP সেশন টিক আছে (uptime 3m24s → 6m13s, reset হচ্ছে না) → username/password, TLS, LCP সব ঠিক।
4. অর্থ: টানেল established, কিন্তু client-এর IP স্ট্যাক `10.10.0.2`-এ সাড়া দিচ্ছে না। সম্ভাব্য কারণ —
   - client-এর tunnel interface-এ `10.10.0.2` address বসেনি (export-এ static address নেই, address hub থেকে negotiable),
   - অথবা `abbas` ইউজারনেমে connected ডিভাইসটি এই RB2011 নয়,
   - অথবা ডিভাইসের IP stack/route ওই interface-এ সক্রিয় নয়।

SSTP যেহেতু TCP-র ভেতর চলে, packet "পথে হারিয়ে যাওয়া" সম্ভব নয় — কাজেই client নিজেই উত্তর দিচ্ছে না। এটি device-side সমস্যা, hub-side নয়।

---

## ৬. সমাধানের অপশন (কোনোটিই apply করা হয়নি — অনুমোদন লাগবে)

**Option A — VPN-এর ভেতর থেকে সরাসরি (কোনো পরিবর্তন লাগে না)**
আপনার PC-কে hub-এর SSTP/L2TP client বানান (hub-এ `Torongo-Remote-VPN0xx` secret আছে, pool `10.10.50.100–250`)। তারপর Winbox → `10.10.0.2:8291`।
শর্ত: টানেলের client→hub পথ কাজ করছে, কিন্তু hub→client পথ এখনো ভাঙা — তাই এটাও আপাতত কাজ করবে না।

**Option B — hub-এ ১টি dstnat (additive, ফিরিয়ে নেওয়া সহজ)**
```
/ip firewall nat add chain=dstnat protocol=tcp dst-address=45.79.121.156 \
    dst-port=60006 action=dst-nat to-addresses=10.10.0.2 to-ports=8291 \
    comment="abbas winbox relay"
```
hub-এর forward chain-এ `accept connection-nat-state=dstnat` rule আগেই আছে, তাই আলাদা filter rule লাগবে না। এরপর Winbox → `45.79.121.156:60006`, port field `8291` নয় (dstnat নিজেই 8291-এ পাঠাবে)।
তবে টানেল one-way থাকা পর্যন্ত এটিও কাজ করবে না — তাই আগে ৫ নম্বরের কারণ ঠিক করতে হবে।

**Option C — device-side ঠিক করা (আসল সমাধান)**
RB2011-এ ঢুকে (লোকাল কনসোল/সিরিয়াল, অথবা টানেল ঠিক হওয়ার পর) যাচাই করতে হবে:
```
/interface sstp-client print detail
/ip address print
/ip route print
/ppp secret print
/interface sstp-client monitor Torongo-VPN once
```
এবং hub-এর secret-নাম (`abbas`) বনাম client-এর user (`Abbasvivpn`) মিলিয়ে নেওয়া।

---

## ৭. করা হয়নি / সীমা

- কোনো write/config change নেই; শুধু `print`, `ping`, TCP port test।
- hub-এর `tg_api_sys` ইউজারের `/tool fetch` permission নেই, তাই hub থেকে ডিভাইসের 8291-এ TCP probe করা যায়নি; প্রমাণ হিসেবে ICMP + byte counter ব্যবহার করা হয়েছে।
- `38.60.235.19` (Dhaka relay) বক্সে আমাদের credential নেই, তাই 50006/60006 কেন closed তা শুধু port-state থেকে অনুমান (relay listener নেই)।
- credential কোথাও ফাইলে লেখা হয়নি (শুধু runtime)।

---

## ৮. সংক্ষেপে করণীয় ক্রম

1. RB2011-এর টানেলে `10.10.0.2` address/route বসছে কিনা ঠিক করুন (Option C) — এটাই মূল।
2. টানেল দুইমুখী হলে `10.10.0.2:8291` সরাসরি কাজ করবে।
3. বাইরে থেকে (dashboard/এক ক্লিকে) ঢুকতে চাইলে hub-এ Option B-র dstnat দিন — approve করলে apply করা যাবে।
4. platform-এর `60006` relay ঢাকার `38.60.235.19`-এ; ডিভাইসের টানেল মুম্বাইয়ে। দুটো আলাদা সার্ভার, তাই relay-এর জন্য platform-side mapping আলাদাভাবে ঠিক করতে হবে।

---

## ৯. `Torongo-Remote-VPN008` — এটা কী, পোর্ট কত (2026-12-13 যোগ)

প্রশ্ন ছিল: `45.79.121.156`-এর পরে কোলন দিয়ে Winbox-এর কোন পোর্ট বসাব?

**উত্তর: `8291`।** Winbox প্রোটোকলের পোর্ট কখনো বদলায় না — সার্ভারে হোক বা টানেলের ভেতরে।

কিন্তু `Torongo-Remote-VPN008` কোনো রাউটার নয় — এটি hub-এর একটি **remote-access VPN account**:

| আইটেম | মান |
|---|---|
| Secret | `Torongo-Remote-VPN008` (sstp, enabled) |
| Profile | `Remote-VPN-Profile10M` (local `10.10.0.1`, pool `10.10.50.100–250`, rate-limit `10M/10M`) |
| Remote-address (fixed) | **`10.10.50.8`** |
| বর্তমান সেশন | **online**, uptime 1m28s, caller-id `37.224.164.125` (Riyadh/STC) |
| ইন্টারফেস | `<sstp-Torongo-Remote-VPN008>`, AES256-CBC, mtu 1500 |

অর্থাৎ এই অ্যাকাউন্ট দিয়ে **আপনার PC** টানেলে ঢোকে এবং নিজে `10.10.50.8` হয়; এরপর আপনি Winbox দিয়ে অন্য ডিভাইসে যান।

### কোন পোর্ট কোথায়

| আপনি যা করতে চান | Winbox-এ যা বসবে |
|---|---|
| Hub (TRG-Edge-01) নিজেকে ম্যানেজ করা | `45.79.121.156` : **`8291`** (hub-এর admin credential) |
| VPN টানেলের ভেতরের কোনো রাউটার ম্যানেজ করা | `<ডিভাইসের tunnel IP>` : **`8291`** (যেমন `10.10.0.2`) |
| SSTP সংযোগ (Windows/Phone VPN client) | `45.79.121.156` : **`443`** (TCP), user `Torongo-Remote-VPN008` |
| platform-এর relay | `500xx`/`600xx` = relay port, Winbox পোর্ট নয় |

Winbox-এ পোর্ট লেখার নিয়ম: `Connect To` ঘরে `IP:port` (যেমন `10.10.0.2:8291`), অথবা Winbox 4-এ আলাদা `Port` ফিল্ডে `8291`।

### এই মুহূর্তের গুরুত্বপূর্ণ পর্যবেক্ষণ

- `Torongo-Remote-VPN008` (`10.10.50.8`) এবং `abbas` (`10.10.0.2`) — **দুটোই একই public IP `37.224.164.125` (Riyadh/STC) থেকে connected**।
- অর্থাৎ ওই প্রান্তে Windows/PC-ভিত্তিক SSTP client চলছে; `abbas` ইউজারটি হয়তো Abbas-এর PC, রাউটার নয়।
- এতে ৫ নম্বরের "hub→client silent" ব্যাখ্যা আরও একধাপ এগোয়: Windows Firewall ডিফল্টে VPN অ্যাডাপ্টরে inbound ICMP drop করে — তাই hub থেকে ping 100% loss দেখালেও PC নিজে ডেটা পাঠাচ্ছে (rx বাড়ছে)।
- forward chain-এ `accept src-address=10.10.0.0/16` rule আছে, তাই `10.10.50.8` থেকে `10.10.0.2:8291`-এ যাওয়ার পথ **filter-এ আটকাবে না** — আটকালে সেটি হবে endpoint-side সমস্যা।

### যাচাইয়ের ধাপ (read-only)

1. Windows VPN-এ `Torongo-Remote-VPN008` দিয়ে connect করুন → `ipconfig`-এ VPN adapter-এ `10.10.50.8` দেখুন।
2. `ping 10.10.0.1` (hub) → আসা উচিত।
3. Winbox → `10.10.0.1:8291` (hub) → hub-এর admin দিয়ে লগইন; এটা হলে টানেল ঠিক।
4. Winbox → `<ডিভাইস IP>:8291` → ওই ডিভাইসের admin দিয়ে লগইন।
   (`10.10.0.2` এখন সাড়া দেয় না — ৫ নম্বর দ্রষ্টব্য।)

### সিদ্ধান্তমূলক তুলনা — hub → client ping (2026-12-13)

| গন্তব্য | ধরন | ফল |
|---|---|---|
| `10.20.0.248` | L2TP (AlBashirWA) | **0% loss**, 220 ms |
| `10.60.0.93` | L2TP (WhatsApp tunnel) | **0% loss**, 170 ms |
| `10.10.0.2` | SSTP `abbas` | **100% loss** |
| `10.10.50.8` | SSTP `Torongo-Remote-VPN008` | **100% loss** |
| `10.10.50.1` | hub-এর নিজের profile address | 100% loss (interface না থাকায়) |

অর্থ: hub→client রাস্তা এবং ICMP filter ঠিক আছে — L2TP client-এ ০% loss। শুধু Riyadh থেকে আসা দুটি SSTP সেশনই সাড়া দেয় না; দুটোই একই public IP `37.224.164.125` থেকে। তাই এগুলো সম্ভবত একই PC-র দুটি VPN profile, যার Windows Firewall inbound ICMP drop করে। **অর্থাৎ ওগুলো রাউটার নয় — VPN client PC।**

### `45.79.121.156:8291` নিজে যাচাই (read-only)

- TCP 8291 → 3/3 connect OK (49–153 ms)
- `admin` credential দিয়ে API login → **সফল**, identity `TRG-Edge-01`, group `full`, address restriction নেই, disabled নয়
- অর্থাৎ সার্ভার+পোর্ট+পাসওয়ার্ড তিনটাই ঠিক; Winbox-এ ঢুকতে না পারলে সেটি client-side ঠিকানার ফরম্যাট সমস্যা (নিচে)।

| Winbox | কীভাবে দিতে হবে |
|---|---|
| Winbox 4 | Address `45.79.121.156`, আলাদা **Port** ঘরে `8291` |
| Winbox 3 | "Connect To" ঘরে **শুধু** `45.79.121.156` — `:8291` লিখলে "invalid address" হয় |


