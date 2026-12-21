# Support Report — Ticket #10169 · Hotspot + PPPoE Bridge Setup (DONE)

**Client:** MD KAWSAR ALAM · Phone: 96899289778 (Oman)
**Device:** MikroTik hEX S (RB760iGS) · RouterOS 6.49.14
**Identity:** `Room-42d1b7aa-6140-420d-9fb6-d47f58aba265`
**Access:** RouterOS API `vpn.torongo.app:50029` (user `torongo_room`)
**Date:** 2026-12-21 · **স্ট্যাটাস: সম্পন্ন ও লাইভ-verify করা হয়েছে ✅**

---

## ১. যা চাওয়া হয়েছিল

1. Hotspot আগে থেকেই আছে — সেটা রেখে **সম্পূর্ণ নতুন PPPoE server** বানানো (pool, profile, secret — সব)।
2. **ether2/3/4/5 এক bridge (`br-lan`)** → Hotspot + PPPoE দুটোই `br-lan`-এ।
3. **ether1 (WAN) হাত না দেওয়া** — যেমন আছে তেমনই থাকবে।
4. ফলাফল: ৪ পোর্টের যেকোনোটায়/switch-এ কেবল দিলে একই নেটওয়ার্ক + Hotspot ও PPPoE দুটোই চলবে।

---

## ২. কী কী করা হলো

### ব্যাকআপ (পরিবর্তনের আগে)
- `/system backup save name=before-bridge-2026-12-21`
- `/export file=kawsar-before-2026-12-21`

### ক. Bridge তৈরি
```rsc
/interface bridge add name=br-lan protocol-mode=none comment="Hotspot+PPPoE shared LAN"
/interface bridge port add bridge=br-lan interface=ether2
/interface bridge port add bridge=br-lan interface=ether3
/interface bridge port add bridge=br-lan interface=ether4
/interface bridge port add bridge=br-lan interface=ether5
```
→ চারটি পোর্টই এখন `br-lan`-এর member (live: সব `status=in-bridge`; ether2 `slave=true running`).

### খ. বিদ্যমান Hotspot/DHCP/IP — `ether2` থেকে `br-lan`-এ
```rsc
/ip address set [10.10.0.1/24] interface=br-lan
/ip dhcp-server set dhcp1 interface=br-lan
/ip hotspot set hotspot1 interface=br-lan
```
→ live verify: hotspot `interface=br-lan`, dhcp1 `interface=br-lan`, route `10.10.0.0/24 → br-lan`।

### গ. নতুন PPPoE server (pool + profile + server)
```rsc
/ip pool add name="PPPOE POOL" ranges=10.20.0.2-10.20.0.254 comment="PPPoE client pool"
/ppp profile add name=pppoe-profile local-address=10.20.0.1 \
    remote-address="PPPOE POOL" dns-server=8.8.8.8,1.1.1.1 comment="PPPoE client profile"
/interface pppoe-server server set [ppoe] interface=br-lan default-profile=pppoe-profile
```
→ PPPoE server এখন `br-lan`-এ, `invalid=false`, profile `pppoe-profile`।

> **গুরুত্বপূর্ণ নোট:** PPPoE-এর জন্য আলাদা সাবনেট `10.20.0.0/24` বেছে নেওয়া হয়েছে — কারণ hotspot DHCP `10.10.0.0/24`-এ চলে। একই সাবনেট হলে হটস্পট DHCP আর PPPoE client pool সংঘাত করত। এতে সমস্যা নেই।

### ঘ. পুরোনো ভাঙা অবশিষ্ট পরিষ্কার
- invalid address `10.10.10.1/24` (অস্তিত্বহীন interface `*7`-এ) → remove।
- পুরোনো PPPoE server-এ `default-profile=default` ছিল → এখন `pppoe-profile`।
- `10.10.0.1/24`-এর interface ফিল্ড স্পষ্টভাবে `br-lan` করা।

### ঙ. PPPoE test user
```rsc
/ppp secret add name=test password=test123 service=pppoe profile=pppoe-profile \
    comment="TEST user - delete or change later"
```
> ⚠️ এটা শুধু test-এর জন্য। আপনার আসল ইউজার পরে যোগ করবেন, অথবা এইটা মুছে/পাসওয়ার্ড বদলে ফেলবেন।

### চ. ether1 (WAN) — **কিছুই করা হয়নি**
- ether1 wan অপরিবর্তিত: `192.168.0.120/24`, gateway `192.168.0.1`, masquerade NAT আগের মতোই।

---

## ৩. লাইভ verify (সব সবুজ ✅)

| আইটেম | ফলাফল |
|---|---|
| Bridge | `br-lan` — protocol-mode=none, running |
| Bridge port | ether2, ether3, ether4, ether5 — সব `in-bridge` |
| Hotspot | `hotspot1` → interface=**br-lan**, running |
| DHCP server | `dhcp1` → interface=**br-lan**, leases চলছে (10.10.0.250, 10.10.0.246) |
| IP address | `10.10.0.1/24` → interface=**br-lan** (actual=br-lan) |
| PPPoE server | `ppoe` → interface=**br-lan**, profile=**pppoe-profile**, invalid=false |
| PPPoE pool | `PPPOE POOL` = 10.20.0.2-10.20.0.254 |
| PPP profile | `pppoe-profile` (local 10.20.0.1, dns 8.8.8.8/1.1.1.1) |
| PPPoE secret | `test` / `test123` (test user) |
| WAN (ether1) | অপরিবর্তিত — NAT + default route ঠিক |
| Route | `10.10.0.0/24 → br-lan` (আগে ether2 ছিল) |

**এখনকার ফল:** ether2, ether3, ether4, ether5 — চারটিই একই L2 (`br-lan`)। যেকোনো একটা পোর্টে কেবল দিলেই ক্লায়েন্ট **Hotspot** (10.10.0.x, portal সহ) এবং **PPPoE** (10.20.0.x, `test/test123` দিয়ে) — দুটোই পাবে। ৪ পোর্ট থেকে ৪ কেবল switch-এ নিলে switch-এর যেকোনো পোর্টে কেবল দিলেই একই ফল।

---

## ৪. ক্লায়েন্টকে যা জানানো দরকার

1. **PPPoE দিয়ে নেট নিতে:** ক্লায়েন্ট ডিভাইসে PPPoE connection → username `test`, password `test123` (test) — অথবা আপনার নিজের secret। তখন 10.20.0.x IP পাবে।
2. **Hotspot দিয়ে নেট নিতে:** কেবল লাগালেই 10.10.0.x IP পাবে, ব্রাউজারে portal (`LOGIN.WIFI`) আসবে — MAC/RADIUS দিয়ে লগইন।
3. **আসল PPPoE ইউজার যোগ করতে (Winbox):**
   ```rsc
   /ppp secret add name=<username> password=<pass> service=pppoe profile=pppoe-profile
   ```
4. **test user মুছতে:** `/ppp secret remove [find name=test]`
5. **RADIUS দিয়ে PPPoE চালাতে চাইলে** (ভবিষ্যতে): `/ppp aaa set use-radius=yes` — এখন PPPoE লোকাল secret থেকে চলে।
6. **সংঘাত-সতর্কতা (মনে রাখুন):** hotspot ও PPPoE একই segment-এ। PPPoE ক্লায়েন্ট ডিভাইসও hotspot-এর DHCP থেকে IP নিতে পারে। সমস্যা হলে PPPoE client-এর জন্য আলাদা পোর্ট/VLAN রাখা উত্তম।

---

## ৪.১ PPPoE Users + Bandwidth Profiles (যোগ করা হলো)

**RADIUS লাগবে না** — `/ppp aaa use-radius=false` (hotspot-এর মতো RADIUS নয়)। PPPoE সম্পূর্ণভাবে MikroTik-এর lok<｜place▁holder▁no▁596｜> `/ppp secret` থেকে চলবে।

### ৫টি Bandwidth Profile (`/ppp profile`)

| Profile | Rate-limit (rx/tx) | অর্থ |
|---|---|---|
| `PPPoE-50M` | `50M/50M` | 50M up / 50M down |
| `PPPoE-100M` | `100M/100M` | 100M up / 100M down |
| `PPPoE-200M` | `200M/200M` | 200M up / 200M down |
| `PPPoE-300M` | `300M/300M` | 300M up / 300M down |
| `PPPoE-500M` | `500M/500M` | 500M up / 500M down |

প্রতিটা profile-এ common settings: `local-address=10.20.0.1`, `remote-address=PPPOE POOL` (10.20.0.2-254), `dns-server=8.8.8.8,1.1.1.1`।

> **MikroTik rate-limit format:** `rx-rate/tx-rate` — ক্লায়েন্টের দৃষ্টিকোণ থেকে `rx` = download (ক্লায়েন্ট যা পায়), `tx` = upload (ক্লায়েন্ট যা পাঠায়)। আপনি symmetric (up=down) চেয়েছেন, তাই উভয় দিক সমান।

### ৫টি PPPoE User (`/ppp secret`) — সবগুলোর পাসওয়ার্ড `123456`

| Username | Password | Profile | Speed |
|---|---|---|---|
| `user1` | `123456` | PPPoE-50M | 50M up/down |
| `user2` | `123456` | PPPoE-100M | 100M up/down |
| `user3` | `123456` | PPPoE-200M | 200M up/down |
| `user4` | `123456` | PPPoE-500M | 500M up/down |
| `user5` | `123456` | PPPoE-300M | 300M up/down |

**রাউটারে apply করা হয়েছে (live verify করা)** ✅ — সব profile-এ rate-limit ও সব secret-এ সঠিক profile বসেছে। পুরোনো `test` user মুছে দেওয়া হয়েছে।

**নতুন user যোগ / বদলাতে (Winbox Terminal):**
```rsc
# নতুন user:
/ppp secret add name=user6 password=123456 service=pppoe profile=PPPoE-100M
# কারো speed বদলাতে:
/ppp secret set [find name=user3] profile=PPPoE-500M
# profile-এর limit বদলাতে:
/ppp profile set [find name=PPPoE-50M] rate-limit=60M/60M
```

---

## ৫. Rollback (ফিরিয়ে নিতে চাইলে)

Winbox → Files → `before-bridge-2026-12-21.backup` restore, অথবা:
```rsc
/interface bridge port remove [find bridge=br-lan]
/interface bridge remove br-lan
/ip address set [find address=10.10.0.1/24] interface=ether2
/ip dhcp-server set dhcp1 interface=ether2
/ip hotspot set hotspot1 interface=ether2
```
অথবা আগের export: `kawsar-before-2026-12-21.rsc`।

---

### সংযুক্তি (raw, MEGA-র বাইরে)
- `C:\Users\HJ\AppData\Local\opencode-runtime\ros-kawsar\` → `probe.ps1`, `apply.ps1`, pre/apply/final dumps
- রাউটারে backup+export: `before-bridge-2026-12-21`, `kawsar-before-2026-12-21`, `kawsar-after-2026-12-21`
