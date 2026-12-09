# নতুন VPN সার্ভার — বিল্ড রোডম্যাপ (৪ × WhatsApp Tunnel + ৪ × Remote VPN)

**টার্গেট সার্ভার:** `3.111.146.233` — CHR Amazon EC2 t3.small · RouterOS **7.25.2** (`wifinet-10036`)
**অবস্থা:** ⏳ **পরিকল্পনা** — এখনো ওই সার্ভারে কোনো কমান্ড চালানো হয়নি
**নীতি:** **সম্পূর্ণ additive** — ওখানে যে কনফিগ আগে থেকেই আছে, তার কিছুই বদলানো/মোছা হবে না
**ভিত্তি:** Mumbai (`TRG-Edge-01`, 7.15.2) তে টেস্ট করা একই ডিজাইন

---

## ০) নাম — চূড়ান্ত (বানান ঠিক করা)

> বানান: **WhatsApp** (বড় `A`), **VPN** (বড় হাতের), `Remote VPN`

### ০.১ WhatsApp Tunnel (৪টি)

| # | Login username (PPP secret) | Profile | Password |
|---|---|---|---|
| 1 | `WhatsApp Tunnel VPN 1` | `WhatsApp Tunnel` | auto-generate (১৪ অক্ষর) |
| 2 | `WhatsApp Tunnel VPN 2` | `WhatsApp Tunnel` | auto-generate |
| 3 | `WhatsApp Tunnel VPN 3` | `WhatsApp Tunnel` | auto-generate |
| 4 | `WhatsApp Tunnel VPN 4` | `WhatsApp Tunnel` | auto-generate |

### ০.২ Remote-access VPN (৪টি — সার্ভার ম্যানেজমেন্টের জন্য)

| # | Login username | Profile | ফিক্সড টানেল IP |
|---|---|---|---|
| 1 | `Remote VPN 1` | `Remote VPN` | `10.10.60.1` |
| 2 | `Remote VPN 2` | `Remote VPN` | `10.10.60.2` |
| 3 | `Remote VPN 3` | `Remote VPN` | `10.10.60.3` |
| 4 | `Remote VPN 4` | `Remote VPN` | `10.10.60.4` |

**নামে স্পেস আছে — সমস্যা নেই:** RouterOS-এ নাম উদ্ধৃতি (`"..."`) দিয়ে হ্যান্ডেল করা হয়,
সব স্ক্রিপ্টে আমরা সেটাই করব। তবে ভবিষ্যতে কোনো বিলিং/প্যানেল স্পেসে সমস্যা করলে
এক কমান্ডেই `WhatsApp-Tunnel-VPN-1` স্টাইলে বদলানো যাবে।

---

## ১) সার্ভারে যা যা তৈরি হবে

| ধরন | পরিমাণ | নাম |
|---|---|---|
| PPP profile | ২ | `WhatsApp Tunnel`, `Remote VPN` |
| PPP secret | ৮ | উপরের টেবিল |
| Address pool | ২ | `wa-tun-pool`, `remote-vpn-pool` |
| Address list | ১ | `WA_DST` (৩৪টি Meta/WhatsApp CIDR) |
| Firewall filter | ৬–৮ | `WA-SRV …` (WhatsApp-only enforce) + remote VPN input allow |
| NAT rule | ১ | `WA-SRV NAT` masquerade |
| Certificate | ০–১ | আগে থেকে থাকলে ব্যবহার, নাহলে নতুন self-signed |

### ১.১ IP প্ল্যান (recon-এর পর চূড়ান্ত হবে)

| ইউজ | সাবনেট | Pool | Local/Gateway |
|---|---|---|---|
| WhatsApp Tunnel | `10.30.0.0/24` | `10.30.0.10 – 10.30.0.100` | `10.30.0.1` |
| Remote VPN | `10.10.60.0/24` | `.100 – .150` | `10.10.60.254` |

> এই দুটো সাবনেট **প্রস্তাব** — recon-এ দেখা হবে নতুন সার্ভারে ইতিমধ্যে কী আছে
> (একই রকম subnets থাকলে সরে যাব), যাতে কোনো বিদ্যমান রুট/NAT-এ সংঘর্ষ না হয়।

### ১.২ প্রোফাইল

| Profile | Service | Rate limit | কাজ |
|---|---|---|---|
| `WhatsApp Tunnel` | sstp | **`1000M/1000M`** (১ Gbps) | WhatsApp-only টানেল |
| `Remote VPN` | sstp | **`1000M/1000M`** (১ Gbps) | সার্ভারে ঢুকে ম্যানেজ করা |

> **সিদ্ধান্ত (2026-12-09):** দুই প্রোফাইলেই `1000M/1000M` — ব্যবহারিকভাবে **আনলিমিটেড**।
> পরে কোনো ইউজারকে কম স্পিডে বাঁধতে চাইলে তার secret-এর উপরেই `rate-limit` বসাব
> (profile না বদলিয়ে), যেমন `/ppp secret set [find name="WhatsApp Tunnel VPN 3"] rate-limit=20M/20M`।

> ⚠️ **বাস্তব সীমা:** `1000M` সেট করলেও আসল গতি ঠিক করবে —
> (১) EC2 t3.small-এর network burst, (২) CHR **license** (free CHR = 1 Mbps!),
> (৩) SSTP এনক্রিপশনের CPU খরচ। তাই license-টা P-Unlimited/P10 কিনা recon-এ দেখা হবে।

### ১.৩ Firewall (Mumbai-তে টেস্ট করা মডেল)

```
WA-SRV 1  established/related  accept  src=10.30.0.0/24
WA-SRV 2  icmp                 accept  src=10.30.0.0/24
WA-SRV 3  whatsapp             accept  src=10.30.0.0/24  dst-address-list=WA_DST
WA-SRV 4  dns udp 53           accept  src=10.30.0.0/24
WA-SRV 5  dns tcp 53           accept  src=10.30.0.0/24
WA-SRV 6  drop                 drop    src=10.30.0.0/24
```

- রুলগুলো **প্রথম `action=drop`-এর আগে** বসবে (anchor: comment `Drop other forward`).
- `Remote VPN` সাবনেট থেকে শুধু **8291 / 22 / 8728** accept → বাকি input বন্ধ।
- NAT: `masquerade src=10.30.0.0/24 out-interface=ether1`

---

## ২) ধাপে ধাপে কাজ (৭ ফেজ)

| ফেজ | কাজ | সময় | ফল |
|---|---|---|---|
| **০** | **Recon** — version, interface, বিদ্যমান pool/profile/secret/route/firewall ইনভেন্টরি, ফ্রি সাবনেট | ~১৫ মি | সংঘর্ষ-মুক্ত প্ল্যান লক |
| **১** | **সার্ভার অবজেক্ট** — ২ pool, ২ profile, ৮ secret (unique password) | ~১০ মি | ৮টা একাউন্ট তৈরি |
| **২** | **Firewall + NAT** — WA_DST, ৬ রুল, remote input allow, masquerade | ~১০ মি | WhatsApp-only enforce |
| **৩** | **ক্লায়েন্ট স্ক্রিপ্ট** — ৪টা `.rsc` (প্রতি ইউজারের user/pass বসানো) | ~১০ মি | কাস্টমারকে দেওয়ার ফাইল |
| **৪** | **এন্ড-টু-এন্ড টেস্ট** — ৮টাই লগইন করে যাচাই | ~২০ মি | সব `TUNNEL UP` |
| **৫** | **জেনারেটর আপডেট** — নতুন সার্ভারের জন্য জেনারেটরেও সাপোর্ট | ~১৫ মি | যেকোনো সময় নতুন ইউজার |
| **৬** | **ডকুমেন্ট + ক্রেডেনশিয়াল হ্যান্ডওভার** | ~১০ মি | `NEW-SERVER-LIVE.md` + credentials |
| **৭** | **রিপোর্ট + Git push** | ~৫ মি | ক্লিন হ্যান্ডওভার |

মোট: **~১ ঘণ্টা ৩০ মিনিট** (টেস্টে কোনো সমস্যা না হলে)।

---

## ৩) ফেজ ০ — Recon-এ ঠিক কী দেখব

```
/system resource print                       # version, uptime, free RAM
/system identity print
/interface print                             # WAN/LAN নাম
/ip address print
/ip pool print                               # নাম/রেঞ্জ সংঘর্ষ?
/ppp profile print                           # একই নাম আছে?
/ppp secret print where name~"WhatsApp|Remote"
/ip firewall filter print                    # প্রথম drop rule কোথায়
/ip firewall address-list print where list=WA_DST
/ip route print
/certificate print                           # SSTP-এর সার্টিফিকেট আছে?
/interface sstp-server server print
```

**আউটপুট থেকে ৩টি সিদ্ধান্ত:** (১) কোন সাবনেট ফ্রি, (২) `WA_DST`/profile নাম আগে আছে কিনা,
(৩) firewall-এ anchor কোথায়।

---

## ৪) ফেজ ৪ — টেস্ট ম্যাট্রিক্স (৮/৮ পাস হতে হবে)

| # | টেস্ট | পাসের মাপকাঠি |
|---|---|---|
| ১ | `/ppp secret print` | ৮টা secret, সঠিক profile |
| ২ | প্রতিটি tunnel ইউজার দিয়ে SSTP লগইন | `/ppp active`-এ IP সহ সেশন |
| ৩ | টানেল থেকে WhatsApp IP-তে ping/trace | `WA_DST` গন্তব্যে পৌঁছায় |
| ৪ | টানেল থেকে non-WhatsApp (যেমন 8.8.8.8:443) | **block** হয় (WA-only কাজ করছে) |
| ৫ | প্রতিটি Remote VPN ইউজার | ফিক্সড IP + Winbox 8291 পৌঁছায় |
| ৬ | কাস্টমার স্ক্রিপ্ট রি-রান | duplicate হয় না |
| ৭ | বিদ্যমান কনফিগ অপরিবর্তিত | age/uptime বদলায়নি, পুরোনো সেশন অটুট |

> টেস্টের জন্য একটা অস্থায়ী SSTP client ব্যবহার হবে (আগেরবারের মতো), টেস্ট শেষে
> সেটার সব অবজেক্ট মুছে ফেলা হবে — **একটা অবজেক্টও টেস্টের পর থাকবে না**।

---

## ৫) ডেলিভারেবল (শেষে আপনি যা পাবেন)

| ফাইল/জিনিস | কোথায় |
|---|---|
| `NEW-SERVER-LIVE.md` — পুরো সার্ভার ডক, টেবিল, রোলব্যাক | `HT Docs\whatsapp-vpn-chr-package\` |
| ৪টা ক্লায়েন্ট `.rsc` (user/pass সহ) | `...\opencode-runtime\new-vpn-server\clients\` (MEGA-র বাইরে) |
| `credentials.txt` — ৮টা ইউজার/পাসওয়ার্ড | `...\opencode-runtime\new-vpn-server\` (MEGA-র বাইরে) |
| সার্ভারের config export (password ছাড়া) | `HT Docs\whatsapp-vpn-chr-package\` |
| জেনারেটরে নতুন সার্ভারের অপশন | `HT Docs\wa-tunnel-script-generator\` |

> 🔒 পাসওয়ার্ড কখনো MEGA/GitHub-এ যাবে না — শুধু runtime ফোল্ডারে।

---

## ৬) রোলব্যাক (পুরো বিল্ড ফেরত নিতে)

```rsc
/ppp secret remove [find where name~"WhatsApp Tunnel VPN|Remote VPN"]
/ppp profile remove [find where name="WhatsApp Tunnel" or name="Remote VPN"]
/ip pool remove [find where name~"wa-tun-pool|remote-vpn-pool"]
/ip firewall nat remove [find where comment~"WA-SRV"]
/ip firewall filter remove [find where comment~"WA-SRV"]
/ip firewall address-list remove [find where list="WA_DST"]
```

শুধু একটা ইউজার মুছতে: `/ppp secret remove [find where name="WhatsApp Tunnel VPN 3"]`

---

## ৭) আমি যা চাইব (access + তথ্য)

| # | প্রয়োজন | কেন |
|---|---|---|
| ১ | সার্ভারের **IP/ডোমেইন + API পোর্ট** (8728) অথবা Winbox 8291 | কনফিগ বসাতে |
| ২ | একটি **user/pass** (write permission) | কাজ করার জন্য |
| ৩ | 8728/8291 আপনার IP থেকে **খোলা** আছে কিনা | API দিয়ে কাজ করব (SSH-এর চেয়ে নির্ভরযোগ্য) |
| ৪ | সার্ভারের **DNS নাম** থাকলে (কাস্টমার স্ক্রিপ্টে ব্যবহার হবে) | `connect-to` এর জন্য |
| ৫ | SSTP-এর জন্য **সার্টিফিকেট** আছে কিনা | নাহলে নতুন self-signed |

> পাসওয়ার্ড চ্যাটে না দিয়ে, চাইলে কাজ শেষে একটা **অস্থায়ী API user** বানিয়ে দিতে পারেন —
> আমি শেষে সেটা মুছে দেব। (Mumbai-তেও এভাবেই কাজ হয়েছে।)

---

## ৮) ৩টা ছোট সিদ্ধান্ত — আপনার উত্তর দরকার

| প্রশ্ন | সিদ্ধান্ত |
|---|---|
| WhatsApp Tunnel-এর স্পিড? | ✅ **`1000M/1000M`** |
| Remote VPN-এর স্পিড? | ✅ **`1000M/1000M`** |
| Remote VPN দিয়ে শুধু Winbox, নাকি SSH/API-ও? | ডিফল্ট: তিনটাই (8291, 22, 8728) — আলাদা কিছু বললে বদলাব |

---

## ৯) ঝুঁকি ও সুরক্ষা

| ঝুঁকি | প্রতিকার |
|---|---|
| বিদ্যমান কনফিগ নষ্ট | শুধু `add`; নাম সংঘর্ষ আগে চেক; delete শুধু নিজের `WA-SRV` ট্যাগে |
| পাসওয়ার্ড লিক | MEGA/Git-এ নয়, শুধু runtime; auto-generate unique |
| Firewall-এ টানেল ইউজার আটকে যাওয়া | রুল প্রথম `drop`-এর আগে বসানো, Mumbai-তে টেস্ট করা প্যাটার্ন |
| রিমোট ইউজার দিয়ে সার্ভার হ্যাক | শুধু ৩ পোর্ট, শুধু VPN সাবনেট, strong password |
| টেস্টে কাস্টমার সেশন ভাঙা | আলাদা টেস্ট ইউজার, শেষে সম্পূর্ণ মুছে ফেলা |
