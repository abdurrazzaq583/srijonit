# Alamin WiFi — PPPoE-out4 Audit (Short Report)

- **Router:** `CORE-ROUTER` (RB450Gx4), RouterOS 7.25.3
- **Access:** `vpn.torongo.app:50026` (API), user `autoisp`
- **Check date:** 2026-12-13 (router uptime 1w3h11m at time of check)

## এক লাইনে উত্তর

**`pppoe-out4` সরাসরি (direct) `ether3` পোর্ট দিয়ে যাচ্ছে — কোনো VLAN ব্যবহার করছে না।**

## Details

| Item | Value |
|---|---|
| PPPoE client | `pppoe-out4` (running=true) |
| Parent interface | `ether3` (physical port, untagged) |
| VLAN used? | ❌ No — no VLAN interface on `ether3` |
| AC name | `4--EDC_ROUTER--23` |
| User | `edc_pbhs_1000255` |
| Dynamic IP | `10.195.16.217/32`, gateway `10.195.16.1` |
| Comment | `WAN4 EDC ISP` |
| Route | `0.0.0.0/0` via `pppoe-out4` (distance 4, `AUTO-LB-4WAY`) |

## পাশে থাকা VLAN গুলো (pppoe-out4-এর সাথে সম্পর্ক নেই)

| VLAN | Parent | VLAN ID | ব্যবহার |
|---|---|---|---|
| `102` | `ether1` | 102 | ether1-এর উপর VLAN sub-interface |
| `vlan102-olt` | `bridge-lan` | 102 | PPPoE server `service-vlan102` (OLT থেকে আসা কাস্টমার PPPoE) |

**নোট:** VLAN 102 শুধু ইনকামিং OLT PPPoE server-এর জন্য (`vlan102-olt` → `service-vlan102`)। `ether3` কোনো bridge/VLAN-এর সদস্য নয়, তাই `pppoe-out4`-এর ট্রাফিক ether3 দিয়ে সরাসরি untagged যাচ্ছে।

---

## পথ-নির্দেশ: pppoe-out4 → PPPoE ইউজার (bandwidth)

**সংক্ষিপ্ত উত্তর:** `pppoe-out4`-এর ইন্টারনেট (`ether3` direct) লোড-ব্যালান্স হয়ে PPPoE ইউজারদের কাছে যায় **`bridge-lan`-এর মাধ্যমে — মূলত `ether2` (untagged), অল্প কিছু `ether4` (untagged)। ইউজারদের জন্য কোনো VLAN ব্যবহার হচ্ছে না।**

| ধাপ | কী হয় | Interface / VLAN |
|---|---|---|
| 1. WAN in | EDC ISP থেকে ইন্টারনেট আসে | `ether3` → `pppoe-out4` (direct, untagged) · IP `10.195.16.217/32`, gw `10.195.16.1` |
| 2. Load-balance | `AUTO-LB-4WAY` — PCC 4-way; ৪র্থ ভাগের কানেকশন `wan4-conn` → routing-mark `to-wan4` → `pppoe-out4` | `LB-USERS`: `10.13.80.0/24`, `10.15.60.0/24`, `172.16.17.0/24`, `192.168.10.0/24`, `100.65.111.0/24` |
| 3. ইউজার delivery | PPPoE server `service-lan` → `bridge-lan` (untagged) → **`ether2` (main) + `ether4`** | `bridge-lan` (ports: `ether2`, `ether4`; vlan-filtering=off) |

**প্রমাণ (live):**
- Active PPPoE session: **100** টি (সব `service-lan` / `bridge-lan` untagged দিয়ে; `vlan102-olt`-এ rx = 0 bytes)
- Bridge MAC host table: **106** টি host `ether2`-তে, **2** টি external host `ether4`-তে (মোট 110 entries)
- `ether2` ট্রাফিক: rx ~1.04 TB, tx ~8.18 TB (ইউজারমুখী আউটপুট প্রধান পথ); `ether4`: rx ~3.8 GB, tx ~30.9 GB (গৌণ)
- `pppoe-out4` tx ~0.94 GB, rx ~6.88 GB (ISP থেকে ডাউনলোড বেশি — WAN ইনকামিং হিসেবে ঠিক আছে)

**VLAN 102-এর অবস্থা:**
- `vlan102-olt` (VLAN ID 102, parent `bridge-lan`) + PPPoE server `service-vlan102` কনফিগার করা আছে **কিন্তু বর্তমানে rx = 0 packets / কোনো active ইউজার নেই** (tx ~12.7 MB শুধু PPPoE PADO/offer ইত্যাদি) → ইউজার ডেলিভারিতে বর্তমানে এটি ব্যবহার হচ্ছে না।
- `102` নামের আলাদা VLAN interface (VLAN ID 102, parent `ether1`) আছে যাতে ~91 MB rx/~12 MB tx আছে; কিন্তু এতে কোনো IP address / PPPoE server / route / bridge membership নেই — `pppoe-out4` বা PPPoE ইউজার পথের সাথে সম্পর্কিত নয়।

