# `vpn.torongo.app:50001` — Hotspot + PPPoE Full Setup (2026-12-27)

**Target:** `vpn.torongo.app:50001` (API user `black`, credentials not stored here)
**Router:** MikroTik RB450G · RouterOS 7.24 (stable) · identity `Blac_Radius1_Branch-2a0201d0-4241-4bc6-ad79-997c49351e6b`
**Backup before changes:** `before-pppoe-fullsetup-2026122709204.backup`

---

## ১. Topology / Port layout

| Port | Role |
|---|---|
| `ether1` | **WAN / Internet in** — DHCP client `192.168.0.114/24`, default gateway `192.168.0.1` (অপরিবর্তিত) |
| `ether2`, `ether3`, `ether4`, `ether5` | **`bridge-lan`** — Hotspot + PPPoE দুটোই এই bridge-এ চলবে |

> ⚠️ এই RB450G মডেলে মাত্র ৫টি ইথারনেট পোর্ট (`ether1`–`ether5`) আছে; `ether6` নেই। ভবিষ্যতে নতুন পোর্ট যোগ হলে শুধু `bridge-lan`-এ যোগ করলেই হবে।

**Bridge LAN gateway IP:** `10.20.20.1/24` (পুরোনো `ether3` IP bridge-এ সরানো হয়েছে; `ether2`-এর অব্যবহৃত `10.50.50.1/24` সরানো হয়েছে)।

---

## ২. Hotspot (বিদ্যমান সার্ভিস অক্ষুণ্ণ রাখা হয়েছে)

| Item | Value |
|---|---|
| Server | `server2` → interface `bridge-lan` (`invalid=false`, running) |
| Profile | `Hotspot1` (`dns-name=wifi.login`, `use-radius=true`, `login-by=mac,http-pap`) — অপরিবর্তিত |
| DHCP | `dhcp-e3` → `bridge-lan`, pool `e3-pool` (`10.20.20.10–10.20.20.254`), gateway/DNS `10.20.20.1` |
| Portal DNS | `wifi.login → 10.20.20.1` (static DNS, hotspot/Torongo RADIUS-এর সাথে সামঞ্জস্য রাখতে) |
| Tether Guard | `HS-TTL:*` mangle রুলগুলো `ether3` → `bridge-lan`-এ সরানো হয়েছে (সব পোর্টে কার্যকর) |
| RADIUS | Torongo RADIUS (primary + 2 backup) অপরিবর্তিত |

---

## ৩. PPPoE Server

| Field | Value |
|---|---|
| Service name | `pppoe-lan` |
| Interface | `bridge-lan` |
| Default profile | `pppoe-5mbps` |
| Authentication | `pap,chap,mschap1,mschap2` |
| Status | `invalid=false`, enabled |

পুরোনো **invalid** PPPoE সার্ভার দুটো (`upstream-pppoe-srv` on `ether2`, `service1` on `ether4`) সরানো হয়েছে, যাতে bridge-এ কোনো হস্তক্ষেপ না হয়।

---

## ৪. আলাদা Pool + Profile + ২টি করে Secret

| Package | Pool | Range | PPP Profile | Local / Gateway | Rate Limit | Secrets (২টি) |
|---|---|---|---|---|---|---|
| 5 Mbps | `pppoe-5mbps-pool` | `10.80.80.10–10.80.80.254` | `pppoe-5mbps` | `10.80.80.1` | `5M/5M` | `5mbps-01`, `5mbps-02` |
| 10 Mbps | `pppoe-10mbps-pool` | `10.90.90.10–10.90.90.254` | `pppoe-10mbps` | `10.90.90.1` | `10M/10M` | `10mbps-01`, `10mbps-02` |

- Profile-এ `only-one=yes`, `change-tcp-mss=yes`, `use-encryption=no`, `dns-server=10.20.20.1,8.8.8.8` সেট করা আছে।
- প্রতিটি secret `service=pppoe` এবং নির্ধারিত profile-এর সাথে যুক্ত (পাসওয়ার্ড নিরাপত্তার জন্য এই ফাইলে লেখা হয়নি)।
- পুরোনো ক্লায়েন্ট secret `123`, `123456`, `12345`, `ether4`, `Sujon007` **একটাও মুছা হয়নি**।

---

## ৫. Internet / NAT

- বিদ্যমান `srcnat → masquerade` (সব আউটবাউন্ড ট্রাফিক) `10.80.80.0/24` ও `10.90.90.0/24` দুটোকেও কভার করে; `wg-torongo` ও `ether1` রুট অপরিবর্তিত।
- Hotspot ও PPPoE একই bridge-এ থাকলেও PPPoE discovery (L2) hotspot redirect-এর আওতায় পড়ে না — দুই সার্ভিস পাশাপাশি চলবে।

---

## ৬. যাচাইকৃত (Live API)

- `bridge-lan`: `ether2, ether3, ether4, ether5` সব স্লেভ ✅
- `hotspot server2` → `bridge-lan`, `invalid=false` ✅
- `dhcp-e3` → `bridge-lan` ✅
- `pppoe-lan` → `bridge-lan`, `invalid=false`, `default-profile=pppoe-5mbps` ✅
- ২টি pool, ২টি profile, ৪টি new secret তৈরি ✅
- `HS-TTL` mangle ৬টি রুল `bridge-lan`-এ আপডেট ✅
- API কানেকশন (`ether1` দিয়ে) পুরো সময় স্থিতিশীল ✅

**টেস্ট করার উপায়:** কোনো LAN পোর্টে PPPoE ক্লায়েন্ট বানিয়ে উপরের secret দিয়ে ডায়াল করুন; Hotspot ক্লায়েন্ট DHCP নিয়ে `wifi.login` পোর্টাল দিয়ে লগইন করবে।
