# HotSpot লগইন পেজ না আসার কারণ — Read-only রিপোর্ট

- **Target:** `vpn.torongo.app:50001` (API user `black`)
- **Router:** `Blac_Radius1_Branch-2a0201d0-4241-4bc6-ad79-997c49351e6b` · **RB450G** · RouterOS **7.24 (stable)**
- **Clock:** 2026-11-18 13:46 (Asia/Dhaka, +06:00) · uptime 2h7m
- **ধরন:** সম্পূর্ণ **read-only** — কোনো কনফিগারেশন পরিবর্তন করা হয়নি।
- **সংক্ষেপে:** HotSpot সার্ভার ভুল ইন্টারফেসে (`VLAN - Hotspot Radius`, VLAN 2) বসানো, কিন্তু AP/ক্লায়েন্ট আসছে **আনট্যাগড** `ether3` → `bridge-hotspot`-এ। তাই HotSpot ক্লায়েন্ট দেখতেই পাচ্ছে না, আর `dhcp-e3` সরাসরি 10.20.20.x দিয়ে ইন্টারনেট চলে যাচ্ছে।

---

## ১. মূল কারণ (Root cause)

```
AP / ক্লায়েন্ট
   │  untagged Ethernet (VLAN tag নেই)
   ▼
ether3  ── bridge port (PVID 1) ──►  bridge-hotspot  ──►  dhcp-e3 (10.20.20.x)
                                        │
                                        └──► srcnat masquerade ──► Internet
                                              (HotSpot bypass)

VLAN - Hotspot Radius (vlan-id=2, parent=ether3)
   └── HotSpot server2 এখানে বসে আছে, কিন্তু এখানে কোনো ট্রাফিকই আসছে না
```

অর্থাৎ HotSpot যে ইন্টারফেসে শুনছে, সেখানে ক্লায়েন্টের একটি প্যাকেটও পৌঁছাচ্ছে না। ফলে HTTP/DNS intercept হয় না → লগইন পেজ আসে না। অন্যদিকে একই ক্লায়েন্ট `bridge-hotspot` থেকে সাধারণ DHCP + NAT পেয়ে সরাসরি ইন্টারনেট পাচ্ছে।

---

## ২. প্রমাণ (লাইভ ডেটা)

### ২.১ HotSpot সার্ভার

| Property | Value |
|---|---|
| name | `server2` |
| interface | **`VLAN - Hotspot Radius`** |
| profile | `Hotspot1` |
| ip-of-dns-name | `10.10.51.1` |
| invalid / disabled | `false` / `false` |
| proxy-status | `running` |

HotSpot নিজে ঠিক আছে — `invalid=false`, ডাইনামিক NAT/ফিল্টার chain তৈরি হয়েছে (16টি dynamic NAT rule, `hs-input`/`hs-unauth` chain)।

### ২.২ VLAN ও Bridge টপোলজি

| Interface | VLAN ID | Parent | rx-packet | tx-packet |
|---|---|---|---|---|
| `VLAN - Hotspot Radius` | **2** | ether3 | **0** | 822 |
| `VLAN-Hotspot API` | 1 | ether3 | **0** | 822 |
| `bridge-hotspot` | — | — | **25,768** | 36,722 |
| `ether3` | — | — | 25,770 | 39,129 |

- `ether3` → `bridge-hotspot`-এর bridge port, **PVID 1**, `frame-types=admit-all`, `vlan-filtering=false`।
- `VLAN - Hotspot Radius`-এ **rx = 0** → ক্লায়েন্ট থেকে একটিও tagged VLAN-2 ফ্রেম আসেনি।
- `bridge-hotspot`-এ rx ≈ 25.7k → আসল ক্লায়েন্ট ট্রাফিক সব এখানে (আনট্যাগড)।

### ২.৩ DHCP — কে IP দিচ্ছে

| DHCP server | Interface | Pool | Subnet | Active lease |
|---|---|---|---|---|
| **`dhcp-e3`** | `bridge-hotspot` | `e3-pool` | **10.20.20.0/24** | **5–6** |
| `dhcp3` | `VLAN - Hotspot Radius` | `Radis Hotspot Pool` | 10.10.51.0/24 | **0** |

সব লিজ `dhcp-e3` থেকে, সব `10.20.20.x`:

```
10.20.20.209  80:3F:5D:8F:FB:07
10.20.20.208  9C:53:22:E8:E4:F2  (host: TL-WR840N)
10.20.20.206  9C:53:22:E8:E4:F3  (host: TL-WR840N)
10.20.20.205  32:5E:20:F5:57:4E
10.20.20.221  70:4D:E7:47:BE:57
```

HotSpot-এর সাবনেট `10.10.51.0/24`, ক্লায়েন্টের সাবনেট `10.20.20.0/24` — দুটো সম্পূর্ণ আলাদা। তাই HotSpot ক্লায়েন্টকে কোনোভাবেই ধরতে পারছে না।

### ২.৪ HotSpot কাউন্টার

| Item | Count |
|---|---|
| `hotspot active` | **0** |
| `hotspot host` | **0** |
| `hotspot cookie` | **0** |

### ২.৫ সরাসরি ইন্টারনেট কেন পাচ্ছে

| Rule | Action | Packets |
|---|---|---|
| `*1` srcnat | masquerade (all) | **3,977** |
| `*52` forward | accept `in-interface=bridge-hotspot` | 0 |
| `*53` forward | drop `in-interface=bridge-hotspot` (**disabled**) | 0 |

`bridge-hotspot`-এর ট্রাফিক সাধারণ forward + masquerade পেয়ে সরাসরি বেরিয়ে যাচ্ছে — HotSpot redirect কার্যকর হচ্ছে না।

### ২.৬ HotSpot HTML/Profile — সমস্যা নেই

- `html-directory = radious1-offline-portal-2026-12-06(2)` → রাউটারে ফোল্ডার ও ফাইল আছে (`login.html` 44,517 B, `alogin.html`, `status.html`, `img/` ইত্যাদি) ✅
- `login-by = mac,cookie,http-pap,mac-cookie`, `use-radius=yes` → লগইন পেজ না আসার কারণ **HTML/profile নয়**।

### ২.৭ Configuration history (গুরুত্বপূর্ণ সূত্র)

| সময় | পরিবর্তন |
|---|---|
| 11:41:01 | `server2` → interface **`VLAN - Hotspot Radius`**, address-pool `Radis Hotspot Pool` |
| 11:43:35 | `server2` → interface **`ether3`** |
| **13:33:43** | `server2` → interface **`VLAN - Hotspot Radius`** ← **সর্বশেষ পরিবর্তন** |

13:33-এ HotSpot-কে VLAN 2-এ সরানোর পরই ক্লায়েন্ট আর HotSpot-এ ঢুকছে না।

---

## ৩. দ্বিতীয় যে বিষয়টি যাচাই করা দরকার (AP দিক)

লিজে দেখা যাচ্ছে **দুটি `TL-WR840N`** নিজেরাই DHCP client হিসেবে IP নিয়েছে (`10.20.20.208`, `10.20.20.206`)।

- যদি AP **Access Point / Bridge মোডে** থাকে (DHCP off, NAT off, LAN→LAN) → ক্লায়েন্ট সরাসরি 10.20.20.x পাবে, HotSpot ঠিকভাবে কাজ করবে (ইন্টারফেস ঠিক করলে)।
- যদি AP **Router মোডে** থাকে (WAN port দিয়ে ether3-এ) → AP নিজেই NAT করবে, ক্লায়েন্টের MAC/IP MikroTik-এ দেখা যাবে না, HotSpot কখনোই লগইন পেজ দেখাবে না।

ARP-এ একাধিক আলাদা ক্লায়েন্ট MAC (`70:4D:E7…`, `32:5E:20…`, `96:C6:56…`, `80:3F:5D…`) `bridge-hotspot`-এ দেখা যাচ্ছে — অর্থাৎ অন্তত একটি AP **bridge/AP মোডে** আছে। তবু AP-এর DHCP বন্ধ ও NAT off নিশ্চিত করা দরকার।

---

## ৪. সমাধানের অপশন (এখনো কিছুই প্রয়োগ করা হয়নি)

### ✅ অপশন A — HotSpot-কে আসল ক্লায়েন্ট ইন্টারফেসে নেওয়া (সহজ ও সুপারিশকৃত)

HotSpot সার্ভার `bridge-hotspot`-এ বসানো, এবং DHCP pool মিলিয়ে দেওয়া:

```rsc
/ip hotspot set server2 interface=bridge-hotspot address-pool=e3-pool
```

- `dhcp-e3` (10.20.20.0/24, gw 10.20.20.1) আগে থেকেই `bridge-hotspot`-এ আছে → ক্লায়েন্ট IP পাবে।
- HotSpot একই ইন্টারফেসে HTTP/DNS intercept করে লগইন পেজ দেখাবে।
- VLAN 2 কনফিগ অক্ষত থাকবে (ভবিষ্যতে দরকার হলে ব্যবহার করা যাবে)।
- ঝুঁকি: কম। তবে প্রয়োগের আগে ব্যাকআপ নেওয়া হবে।

### অপশন B — AP-তে VLAN 2 tagging

AP-এর SSID/LAN-এ VLAN 2 tag করা। `TL-WR840N`-এ সাধারণত VLAN tagging সাপোর্ট নেই → **বাস্তবসম্মত নয়**।

### অপশন C — bridge VLAN filtering দিয়ে ether3-কে access port বানানো

`vlan-filtering=yes`, `ether3` PVID=2 করে VLAN 2-কে access port বানানো। কার্যকর, কিন্তু পুরো bridge redesign + বর্তমান `bridge-hotspot` IP/DHCP সরানো লাগবে → **বেশি ঝুঁকি**, এখন দরকার নেই।

---

## ৫. প্রস্তাবিত ধাপ (অনুমোদন সাপেক্ষে)

1. `/system backup save name=before-hotspot-fix` + `/export file=before-hotspot-fix`
2. অপশন A প্রয়োগ: `server2` → `bridge-hotspot`, `address-pool=e3-pool`
3. যাচাই:
   - `/ip hotspot active print` → লগইন করা ক্লায়েন্ট দেখা যাবে
   - `/ip hotspot host print` → ক্লায়েন্ট হোস্ট
   - ক্লায়েন্ট থেকে `http://neverssl.com` → লগইন পেজে redirect
4. সমস্যা হলে rollback:
   ```rsc
   /ip hotspot set server2 interface="VLAN - Hotspot Radius" address-pool="Radis Hotspot Pool"
   ```

**সতর্কতা:** HotSpot `use-radius=yes` — লগইন করতে RADIUS সার্ভার (`Torongo`) reachable থাকতে হবে। RADIUS না পেলে লগইন পেজ আসবে, কিন্তু লগইন fail করবে।

---

## ৬. যা করা হয়নি

- কোনো rule/config add/edit/remove করা হয়নি।
- কোনো reboot, DHCP renewal, বা client disconnect করানো হয়নি।
- শুধু `/print` ও `/system/history/print` পড়া হয়েছে।

---

## ৭. এক লাইনে

> HotSpot `server2` ভুলভাবে **VLAN 2**-এ বসে আছে, কিন্তু AP/ক্লায়েন্ট আসছে **আনট্যাগড** `ether3` → `bridge-hotspot`-এ; তাই HotSpot কাউন্টার সব 0, আর `dhcp-e3` + masquerade সরাসরি ইন্টারনেট দিয়ে দিচ্ছে। `server2`-কে `bridge-hotspot`-এ নিলেই লগইন পেজ আসবে।
