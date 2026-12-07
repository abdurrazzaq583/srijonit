# HotSpot সমস্যা — কারণ ও সমাধান পরিকল্পনা

- **Target:** `vpn.torongo.app:50013` (API user `albashir`)
- **Router:** `STC1-f977d25d-9690-4a01-a852-a241120a08e0` · **RB5009UG+S+** · RouterOS **7.20.7 long-term**
- **Backup (নেওয়া হয়েছে):** `before-hotspot-fix.backup` (46,230 B) · `before-hotspot-fix.rsc` (13,114 B)
- **ধরন:** এখন পর্যন্ত শুধু read-only + backup; কনফিগারেশন বদলানো হয়নি।

---

## ১. কেন লগইন পেজ আসছে না — ৩টি কারণ

### কারণ ১ (প্রধান): device-mode-এ HotSpot নিষিদ্ধ

```
/system/device-mode/print
  mode=home
  hotspot=false
```

চারটি HotSpot সার্ভারই `invalid=true`:

| Server | Interface | Invalid | কারণ |
|---|---|---|---|
| `hotspot3` | ether3 | **true** | `inactivated, not allowed by device-mode` |
| `hotspot4` | ether4 | **true** | একই |
| `hotspot5` | ether5 | **true** | একই |
| `hotspot6` | ether6 | **true** | একই |

`mode=home` + `hotspot=false` থাকলে RouterOS HotSpot ইঞ্জিনই চালু করে না — কোনো লগইন পেজ, active user বা host তৈরি হবে না। **এটি remotely বদলানো সম্ভব নয়** (নিচে দেখুন)।

### কারণ ২: ether3–6 সব `bridge-lan`-এর slave port

| Interface | Bridge | PVID |
|---|---|---|
| ether3 | bridge-lan | 1 |
| ether4 | bridge-lan | 1 |
| ether5 | bridge-lan | 1 |
| ether6 | bridge-lan | 1 |

ফলে:
- `dhcp1`–`dhcp4` (ether3–6) সব **invalid** — `DHCP server can not run on slave interface!`
- ক্লায়েন্ট সবাই `dhcp-lan` (bridge-lan, `192.168.88.0/24`) থেকে IP পায় — বর্তমানে **৮টি lease**।
- bridge-এর ভেতরের traffic IP firewall/hotspot দেখে না → সরাসরি NAT হয়ে ইন্টারনেট।

### কারণ ৩: পুরনো `HS-TTL` filter rule গুলো HotSpot auth bypass করবে

`HS-TTL: ttl64/128/1/255 allow` (forward accept) + `HS-TTL: tethering block` এখনো সক্রিয়। HotSpot চালু হলে authenticated নয় এমন ক্লায়েন্টও TTL 64/128 হলে এই rule-এ accept হয়ে সরাসরি ইন্টারনেট পাবে — অর্থাৎ লগইন ছাড়াই নেট। HotSpot চালুর আগে এগুলো disable করতে হবে।

### অতিরিক্ত: IP কনফিগারেশন

চারটি পোর্টেই একই address বসানো: `10.5.50.1/22` (ether3, ether4, ether5, ether6)। একই subnet চারটি আলাদা interface-এ — প্রতিটি পোর্টের জন্য আলাদা subnet দরকার, নইলে per-port hotspot ঠিকভাবে কাজ করবে না।

### যা ঠিক আছে

- Portal HTML: `hotspot/al-bashir-/login.html` (48 KB), `alogin.html`, `status.html` — সব আছে ✅
- Profile `hsprof3–6`: `use-radius=yes`, RADIUS `188.42.81.135` configured ✅
- HotSpot `active=0`, `host=0` — কারণ উপরের invalid অবস্থা।

---

## ২. সমাধানের ২টি ধাপ

### ধাপ ১ — device-mode-এ hotspot চালু (শুধু physical, reboot লাগবে)

```rsc
/system/device-mode/update hotspot=yes
```

তারপর **৫ মিনিটের মধ্যে** রাউটারের **reset বাটন একবার চাপতে হবে** (সংক্ষিপ্ত প্রেস; ধরে রাখবেন না)। রাউটার নিজে reboot হবে এবং `hotspot=true` হয়ে যাবে।

> এটি RouterOS-এর নিরাপত্তা নিয়ম — remote/API দিয়ে এই confirmation দেওয়া যায় না। রাউটারের কাছে কেউ থাকতে হবে।

### ধাপ ২ — HotSpot কনফিগারেশন (reboot-এর পর, remote)

`fix-hotspot-50013.rsc` / `fix-hotspot-50013.js` যা করবে:

1. `ether3–6` কে `bridge-lan` থেকে বের করা (স্বাধীন L3 port)।
2. পুরনো `10.5.50.1/22` (৪টি) সরিয়ে প্রতি পোর্টে আলাদা `/24`:
   - ether3 → `10.5.48.1/24`
   - ether4 → `10.5.49.1/24`
   - ether5 → `10.5.50.1/24`
   - ether6 → `10.5.51.1/24`
3. প্রতি পোর্টে pool: `hs-pool-3/4/5/6` (`.10–.254`)।
4. `dhcp1`→ether3, `dhcp3`→ether4, `dhcp2`→ether5, `dhcp4`→ether6; প্রতিটির নিজস্ব pool।
5. DHCP network: ৪টি `/24`, gateway ও DNS = ওই পোর্টের `.1`।
6. HotSpot server: `hotspot3`→ether3 (`hsprof3`), `hotspot4`→ether4, `hotspot5`→ether5, `hotspot6`→ether6; `address-pool` = নিজস্ব pool।
7. `HS-TTL` filter rule গুলো **disable** (hotspot auth bypass ঠেকাতে)।
8. Verify: `invalid=false`, active/host, lease, ping।

NAT: `10.5.48.0/22`-এর জন্য masquerade rule আগেই আছে (৪টি) — আলাদা কিছু লাগবে না।

---

## ৩. ঝুঁকি ও রোলব্যাক

| বিষয় | বিবরণ |
|---|---|
| Downtime | ধাপ ১-এ reboot (~1–2 মিনিট) + ধাপ ২-এ ক্লায়েন্ট DHCP renew (~1 মিনিট) |
| বর্তমান ক্লায়েন্ট | ether3–6-এর ক্লায়েন্ট `192.168.88.x` → `10.5.4x.x`-এ যাবে; ইন্টারনেট ধাপ ২-এর পর HotSpot লগইনের মাধ্যমে |
| রোলব্যাক (config) | `/system backup load name=before-hotspot-fix` (reboot করে) |
| রোলব্যাক (device-mode) | `/system/device-mode/update hotspot=no` + আবার বাটন |
| RADIUS | লগইন সফল হতে `188.42.81.135` reachable থাকতে হবে; না হলে পেজ আসবে কিন্তু লগইন fail |

---

## ৪. সংক্ষেপে

> HotSpot বন্ধ থাকার আসল কারণ **device-mode (`mode=home`, `hotspot=false`)** — চারটি server-ই invalid। দ্বিতীয় কারণ `ether3–6` bridge slave হওয়ায় DHCP/hotspot চলছে না, ক্লায়েন্ট `dhcp-lan` থেকে `192.168.88.x` পেয়ে সরাসরি নেট পাচ্ছে। **প্রথমে reset বাটন চেপে device-mode-এ hotspot চালু করতে হবে**, তারপর উপরের কনফিগারেশন প্রয়োগ করলে প্রতি পোর্টে আলাদা HotSpot লগইন পেজ আসবে।
