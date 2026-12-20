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
