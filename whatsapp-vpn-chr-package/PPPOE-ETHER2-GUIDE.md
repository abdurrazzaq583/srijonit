# ether2 দিয়ে PPPoE সার্ভার + একই OLT-তে VLAN — সংক্ষিপ্ত গাইড

তারিখ: ২০২৬-১২-১২ · রাউটার: RB1100AHx2, RouterOS 6.49.24 (`vpn.torongo.app:50014`)
এখনকার অবস্থা: `ether2` **ডাউন ও সম্পূর্ণ খালি** (IP নেই, VLAN নেই, PPPoE server নেই, PPP secret নেই) → নতুন কিছু বসাতে কোনো কনফ্লিক্ট নেই।

---

## ০. আগে একটাই সিদ্ধান্ত মিলিয়ে নিন ⚠️

VLAN যাবে **যে পোর্ট দিয়ে OLT পর্যন্ত ফিজিক্যাল কেবল আছে** সেই পোর্টে। এখন OLT-এর আপলিংক আছে **ether3**-এ (VLAN 99 mgmt + VLAN 600 hotspot ওখান দিয়েই যাচ্ছে)।

| আপনার পরিস্থিতি | VLAN 700 কোথায় বানাবেন |
|---|---|
| OLT থেকে **নতুন কেবল ether2-তে** নিয়ে আসবেন | `interface=ether2` |
| OLT-এর একটাই আপলিংক (ether3) | `interface=ether3` — বাকি সব ধাপ হুবহু একই |

> ether2-তে কেবল না থাকলে ether2-তে VLAN বানালে `running=false` থাকবে, PPPoE কাজ করবে না। তাই আগে কেবল নিশ্চিত করুন।

**VLAN 600 (hotspot) ও VLAN 99 (OLT mgmt) একেবারেই অপরিবর্তিত থাকবে** — নতুন VLAN আলাদা, একই ট্রাঙ্কে পাশাপাশি চলবে।

---

## ১. IP প্ল্যান (হুবহু এটা ব্যবহার করুন)

| জিনিস | মান | নোট |
|---|---|---|
| VLAN ID | **700** | 99 / 600 / 3901 বাদ দিয়ে ফ্রি |
| Router IP | **10.6.0.1/22** | subnet 10.6.0.0–10.6.3.255, 1022 host |
| PPPoE Pool | **10.6.0.10 – 10.6.3.254** | 1013 ক্লায়েন্ট |
| DNS (ক্লায়েন্ট পাবে) | **1.1.1.1, 8.8.8.8** | |
| MTU / MRU | **1480** | PPPoE-র সীমা |
| Hotspot নেটওয়ার্ক | 10.5.60.0/22 | **এতে ঢুকবেন না** |

ভবিষ্যতে ১০০০+ ইউজার হলে `/22`-এর বদলে `10.6.0.1/20` + pool `10.6.0.10-10.6.15.254` (~4090) — কিন্তু এখন `/22`-ই যথেষ্ট।

---

## ২. MikroTik — Winbox-এ ৭ ধাপ

### ধাপ ১ — VLAN
`Interfaces → VLAN → ➕`
| ফিল্ড | মান |
|---|---|
| Name | `pppoe_vlan700` |
| VLAN ID | `700` |
| Interface | `ether2` (বা ether3 — §০ দেখুন) |
| ARP | `enabled` |
| Loop Protect | `default` |

### ধাপ ২ — IP
`IP → Addresses → ➕`
| ফিল্ড | মান |
|---|---|
| Address | `10.6.0.1/22` |
| Interface | `pppoe_vlan700` |
| Comment | `PPPoE users` |

### ধাপ ৩ — IP Pool
`IP → Pool → ➕`
| ফিল্ড | মান |
|---|---|
| Name | `pppoe-pool` |
| Ranges | `10.6.0.10-10.6.3.254` |

### ধাপ ৪ — PPP Profile (প্রতি প্যাকেজে একটা করে বানান)
`PPP → Profiles → ➕`
| ফিল্ড | মান |
|---|---|
| Name | `pkg-10m` (প্যাকেজ অনুযায়ী `pkg-20m`, `pkg-30m`…) |
| Local Address | `10.6.0.1` |
| Remote Address | `pppoe-pool` |
| DNS Server | `1.1.1.1,8.8.8.8` |
| Change TCP MSS | `yes` ✅ |
| Only One | `yes` ✅ |
| Rate Limit | `10M/10M` |

> **Rate Limit এর দিক:** `rx/tx` = `আপলোড/ডাউনলোড` (রাউটারের চোখে)।
> ১০ Mbps ডাউন + ৫ Mbps আপ প্যাকেজ → `5M/10M`। সিমেট্রিক ১০ → `10M/10M`।

### ধাপ ৫ — PPPoE Server
`PPP → PPPoE Servers → ➕`
| ফিল্ড | মান |
|---|---|
| Name | `pppoe-vlan700` |
| Interface | `pppoe_vlan700` |
| Service Name | `Torongo-PPPoE` |
| Default Profile | `pkg-10m` |
| Authentication | `pap,chap,mschap1,mschap2` |
| Keepalive Timeout | `10` |
| Max MTU / Max MRU | `1480` |
| One Session Per Host | `yes` ✅ |
| Disabled | `no` |

### ধাপ ৬ — ইউজার (লাইন)
`PPP → Secrets → ➕`
| ফিল্ড | মান |
|---|---|
| Name | `user1` |
| Password | `pass1` |
| Service | `pppoe` |
| Profile | `pkg-10m` |
| Remote Address | *(খালি = pool থেকে অটো)* অথবা নির্দিষ্ট `10.6.0.50` |

### ধাপ ৭ — ইন্টারনেট দেওয়ার NAT (এটা না করলে ক্লায়েন্ট লগইন করবে কিন্তু নেট চলবে না)
`IP → Firewall → NAT → ➕`
| ফিল্ড | মান |
|---|---|
| Chain | `srcnat` |
| Src. Address | `10.6.0.0/22` |
| Out. Interface | `pppoe-out1` |
| Action | `masquerade` |
| Comment | `PPPoE users (ether2)` |

### বোনাস (গুরুত্বপূর্ণ) — RADIUS বন্ধ করুন লোকাল ইউজারের জন্য
`PPP → AAA → use-radius = no, accounting = no`
কারণ এখন `/ppp aaa`-তে `use-radius=yes` আছে। লোকাল PPPoE ইউজার দিলে প্রতিবার RADIUS-এ চেষ্টা হয়ে ৫ সেকেন্ড দেরি/ব্যর্থ হতে পারে। (Hotspot-এর RADIUS আলাদা — ওটা `/ip hotspot/profile`-এ, সেটা অপরিবর্তিত থাকবে।)

---

## ৩. OLT (V-SOL) — ওয়েব UI-তে ৫ ধাপ

প্রবেশ: `https://vpn.torongo.app:30014` বা `https://10.10.0.15:30014` → `192.168.99.2`

1. **VLAN তৈরি** — `VLAN Management / VLAN Config → Add`
   - VLAN ID = `700`, Name = `PPPOE`, Type = `Smart/QinQ` (মডেল অনুযায়ী)
2. **আপলিংক পোর্টে ট্যাগ** — যে পোর্ট দিয়ে রাউটার যুক্ত (ether2/ether3-এর বিপরীত দিক), সেটার VLAN সদস্যতায় `700 = Tagged` দিন। `99` ও `600` অপরিবর্তিত থাকবে।
3. **ONU/UNI পোর্ট ম্যাপিং** — যে গ্রাহকের ONU-তে PPPoE দেবেন:
   - ONU মোড = **Bridge / Transparent** (Router mode হলে PPPoE যাবে না ❌)
   - UNI পোর্টের Service VLAN = `700`, Translation = `700 → untagged` (গ্রাহকের রাউটার untagged ডায়াল করবে)
4. **Save / Apply** → ONU অনলাইন আছে কি না দেখুন।
5. **যাচাই** — OLT-এর VLAN/Service টেবিলে VLAN 700 ও আপলিংক পোর্টে ট্রাফিক কাউন্টার বাড়ছে কি না।

> V-SOL-এর মেনু নাম মডেলভেদে (EPON/GPON) সামান্য আলাদা — কিন্তু ধাপ একই: **VLAN তৈরি → আপলিংক tagged → ONU UNI-তে 700 ম্যাপ**।

---

## ৪. টেস্ট (এই ক্রমে)

| # | কোথায় | কী দেখবেন |
|---|---|---|
| ১ | Winbox → Interfaces | `pppoe_vlan700` = **running** (R), RX/TX বাড়ছে |
| ২ | Winbox → PPP → Active | টেস্ট ক্লায়েন্ট ডায়াল করলে session দেখা যাবে |
| ৩ | ক্লায়েন্ট PC/রাউটার | PPPoE ডায়াল `user1/pass1` → IP পাবে `10.6.0.x` |
| ৪ | ক্লায়েন্ট | `ping 8.8.8.8` ✅ |
| ৫ | Winbox → PPP → Secrets | `Caller ID`-তে গ্রাহকের MAC উঠছে |
| ৬ | রাউটার টার্মিনাল | `/ppp active print` · `/interface vlan print` · `/log print where topics~ppp` |

---

## ৫. ৫টি ফাঁদ (এগুলো করলেই সমস্যা)

1. ❌ VLAN 700-এ **DHCP server** বানাবেন না — PPPoE নিজেই IP দেয় (IPCP)।
2. ❌ pool `10.5.60.0/22` (hotspot)-এর ভেতরে রাখবেন না।
3. ❌ `ether3`-এর VLAN 99 / VLAN 600 বা hotspot1-এ হাত দেবেন না।
4. ❌ ONU Router/NAT মোডে রাখলে PPPoE কাজ করবে না — Bridge করতে হবে।
5. ❌ NAT rule বাদ দিলে লগইন হবে কিন্তু ইন্টারনেট চলবে না।

---

## ৬. এক নজরে যা যোগ হবে

```
ether2 ─ VLAN 700 (pppoe_vlan700) ─ 10.6.0.1/22 ─ PPPoE Server ─ pool 10.6.0.10-10.6.3.254
                                                        └─ NAT masquerade → pppoe-out1 (WAN)
ether3 ─ VLAN 600 (hotspot1)  ← অপরিবর্তিত
       └ VLAN 99  (OLT mgmt)  ← অপরিবর্তিত
```
