# MikroTik 50029 — Hub-side check (read-only)

- **Target:** hub `38.60.235.19:8728` (API) — `vpn.torongo.app` DNS-এও একই IP (`38.60.235.19`)।
- **Mode:** শুধু `/print` + `/ping` + TCP connect probe; **কোনো configuration change করা হয়নি**।
- **Credential:** chat-এ দেওয়া admin credential দিয়ে API login সফল; কোনো password/report/CSV-তে লেখা হয়নি।
- **Snapshot:** 2026-12-21 ~12:34–12:36 (hub clock UTC+0)।

---

## 1. Hub identity / state

| Item | Value |
|---|---|
| Identity | `Torongo-Core-VPN` |
| Board / ROS | CHR Red Hat KVM (x86_64), RouterOS **7.25.3** |
| Uptime | `1d9h6m20s` |
| WAN | `ether2` = `38.60.235.19/24`, gateway `38.60.235.1` |
| LAN/other | `ether1` = `172.16.1.33/24` (DHCP) |
| Active SSTP clients | 20 (dynamic `<sstp-...>` interfaces, `10.10.0.x`) |

---

## 2. Hub service / firewall check

| Service | Port | Status | Firewall |
|---|---:|---|---|
| WinBox | `8291` | enabled, `available-from` blank | `input accept tcp 8291` (comment `Allow Winbox`) |
| API | `8728` | enabled, `available-from` blank | `input accept tcp 8728` (comment `Allow Torongo API`) |
| SSH | `22` | enabled, restricted source list | `input accept tcp 22` |
| HTTP (`www`) | `80` | **disabled/invalid** | — |
| API-SSL | `8729` | disabled | — |

TCP probe (this machine → hub):

- `38.60.235.19:8291` = **OPEN**
- `38.60.235.19:8728` = **OPEN**, API login **success**
- `vpn.torongo.app:8291` = OPEN — এটি **WinBox port**, API নয়
- `vpn.torongo.app:8728` = OPEN — এটি hub API
- `38.60.235.19:80` = hub-এ `www` disabled, তাই forwarded WEB port ব্যবহার করতে হবে

---

## 3. আপনার দেওয়া ৩টি forward hub-এ আছে কি?

হ্যাঁ — সবগুলো **enabled** এবং সঠিক target-এ যাচ্ছে:

| External port | NAT rule | Target | Comment | NAT packets |
|---:|---|---|---|---:|
| `50029` | dst-nat tcp | `10.10.0.30:8728` | `TRG-API-Torongo-VPN-10169` | 4 |
| `60029` | dst-nat tcp | `10.10.0.30:8291` | `TRG-WB-Torongo-VPN-10169` | 2 |
| `30029` | dst-nat tcp | `10.10.0.30:80` | `TRG-WEB-Torongo-VPN-10169` | 1 |

Forward chain-এ generic `action=accept` rule (`Allow Port Forwarding`) আছে; hub কোনো filter দিয়ে এই port-gulo block করছে না।

---

## 4. VPN session / username যাচাই

- Hub-এ active SSTP session: **`Torongo-VPN-10169`**
  - service `sstp`, caller-id `37.41.121.139`
  - hub-side address **`10.10.0.30`**, uptime ~`15m` (snapshot সময়)
  - `radius=false`; local PPP secret আছে, `disabled=false`, `remote-address=10.10.0.30`
- আপনি chat-এ যে **`torongo_room`** username দিয়েছেন, তা hub-এর local PPP secret list-এ **নেই** (মোট 35টি secret যাচাই করা হয়েছে)।
- `/ppp/aaa`: `use-radius=false`; `/radius`: কোনো server নেই। অর্থাৎ hub local secret-ই ব্যবহার করে।

**মনে হচ্ছে আপনি যে VPN client-এর কথা বলছেন তার actual PPP username `Torongo-VPN-10169` — `torongo_room` নয়।**

---

## 5. কেন WinBox-এ ঢুকতে পারছেন না — hub নয়, client-side সমস্যা

Hub → tunnel client ping:

| Target | Result |
|---|---|
| `10.10.0.28` (`Torongo-VPN-10127`) | 0% loss (~205 ms) |
| `10.10.0.2` (`trg_vpn_mx7m2vjf`) | 0% loss (~7 ms) |
| **`10.10.0.30` (`Torongo-VPN-10169`)** | **100% loss** |

TCP probe (this machine → hub forwarded port):

| Port | Result | Client |
|---:|---|---|
| `60001` | OPEN | `10.10.0.2` |
| `60007` | OPEN | `10.10.0.8` |
| `60009` | OPEN | `10.10.0.12` |
| `60027` | OPEN | `10.10.0.28` |
| `50027` | OPEN | `10.10.0.28` |
| **`60029`** | **TIMEOUT** | `10.10.0.30` |
| **`50029`** | **TIMEOUT** | `10.10.0.30` |
| `30029` | TIMEOUT | `10.10.0.30` |

Hub-এ connection entry-তে `10.10.0.30`-এর জন্য `confirmed=true` কিন্তু **`seen-reply=false`**; NAT counter-এ SYN পৌঁছেছে কিন্তু কোনো reply ফিরে আসেনি।

### সিদ্ধান্ত

**Hub side ঠিক আছে** — API/WinBox service চলছে, firewall accept আছে, ৩টি NAT rule সঠিক, admin login সফল, অন্য tunnel client-gan ping/forwarded port-এ সাড়া দিচ্ছে।

**সমস্যা client side-এ** — `Torongo-VPN-10169` / `10.10.0.30` router-টি hub/tunnel থেকে আসা traffic-এ সাড়া দিচ্ছে না। Check করতে হবে:

1. Client-এ `/ip/firewall/filter` **input chain** — hub/tunnel source (`10.10.0.1`, `10.10.0.0/24`) বা forward port-এর SYN drop হচ্ছে কি না।
2. Client-এ WinBox `8291`, API `8728`, HTTP `80` service enabled আছে কি না (`/ip/service/print`)।
3. Client-এর route back — `10.10.0.1` (hub) দিকে default/best route আছে কি না।
4. Client-এর SSTP interface-এর firewall/NAT `masquerade` বা `input drop` rule tunnel traffic-এ প্রযোজ্য হচ্ছে কি না।
5. Username confusion: client-এ `torongo_room` নয়, **`Torongo-VPN-10169`** দিয়ে connect হচ্ছে কি না যাচাই করুন।

---

## 6. Port clarification

- `8291` = **WinBox**
- `8728` = **API**
- `vpn.torongo.app:8291` API হিসেবে ব্যবহার করলে কাজ করবে না; API-এর জন্য `38.60.235.19:8728` (বা `vpn.torongo.app:8728`) ব্যবহার করুন।
- Client router-এর নিজস্ব WinBox/API হলো যথাক্রমে `38.60.235.19:60029` ও `38.60.235.19:50029` — এগুলো এখন client-side drop-এর কারণে TIMEOUT দিচ্ছে।
