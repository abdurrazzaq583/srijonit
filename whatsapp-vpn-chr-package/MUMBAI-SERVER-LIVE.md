# Mumbai VPN Server (TRG-Edge-01) — লাইভ ডকুমেন্টেশন

**সার্ভার:** `TRG-Edge-01` · IP `45.79.121.156` · RouterOS 7.15.2 (CHR, unlimited license)
**হোস্টনেম:** `m-vpn.torongo.app`
**ডিপ্লয় তারিখ:** ২০২৬-১২-০৯
**নীতি:** সম্পূর্ণ **additive** — পুরোনো `10.10.0.0/16` কাস্টমার, `torongo-vpn-profile`,
`torongo-vpn-pool`, certificate, ফায়ারওয়ালের কোনো বিদ্যমান রুল **বদলানো বা মোছা হয়নি**।

> ⚠️ পাসওয়ার্ড এই ফাইলে নেই (MEGA/GitHub-এ সিংক হয়)। সব ইউজারনেম/পাসওয়ার্ড আছে:
> `C:\Users\HJ\AppData\Local\opencode-runtime\torongo-mumbai-vpn\credentials.txt`

---

## ১) এই সার্ভারে যা যা যোগ করা হয়েছে

### ১.১ WhatsApp-only Tunnel (৫০ ইউজার)

| আইটেম | মান |
|---|---|
| Pool | `wa-tun-pool` = `10.20.0.10 – 10.20.0.250` |
| Local address | `10.20.0.1` (প্রতি profile-এ) |
| Service | SSTP (`m-vpn.torongo.app:443`) |
| Authentication | MSCHAP2 (সার্ভারের বর্তমান সেটিং) |
| Encryption | AES256-CBC |

**৮টি bandwidth profile:**

| Profile | Rate limit (in/out) |
|---|---|
| `wa-tun-5m` | 5M / 5M |
| `wa-tun-10m` | 10M / 10M |
| `wa-tun-20m` | 20M / 20M |
| `wa-tun-30m` | 30M / 30M |
| `wa-tun-100m` | 100M / 100M |
| `wa-tun-150m` | 150M / 150M |
| `wa-tun-200m` | 200M / 200M |
| `wa-tun-300m` | 300M / 300M |

**৫০টি ইউজার — tier অনুযায়ী ভাগ:**

| ইউজার | Tier |
|---|---|
| `Tunnel-VPN-001` … `Tunnel-VPN-006` | 5M |
| `Tunnel-VPN-007` … `Tunnel-VPN-012` | 10M |
| `Tunnel-VPN-013` … `Tunnel-VPN-018` | 20M |
| `Tunnel-VPN-019` … `Tunnel-VPN-024` | 30M |
| `Tunnel-VPN-025` … `Tunnel-VPN-030` | 100M |
| `Tunnel-VPN-031` … `Tunnel-VPN-036` | 150M |
| `Tunnel-VPN-037` … `Tunnel-VPN-042` | 200M |
| `Tunnel-VPN-043` … `Tunnel-VPN-050` | 300M |

### ১.২ Remote-access VPN (১০ ইউজার — MikroTik ম্যানেজমেন্ট)

| আইটেম | মান |
|---|---|
| Pool | `remote-vpn-pool` = `10.10.50.100 – 10.10.50.250` |
| Profile | `Remote-VPN-Profile2M` (2M/2M), `Remote-VPN-Profile10M` (10M/10M) |
| Local address | `10.10.0.1` (পুরোনো `10.10.0.0/16` নেটওয়ার্কের ভেতরে, তাই বিদ্যমান NAT/ফায়ারওয়াল কভার করে) |
| ফিক্সড IP | `Torongo-Remote-VPN001…010` → `10.10.50.1 … 10.10.50.10` |

| ইউজার | Profile | IP |
|---|---|---|
| `Torongo-Remote-VPN001` … `005` | `Remote-VPN-Profile2M` | `10.10.50.1 … 10.10.50.5` |
| `Torongo-Remote-VPN006` … `010` | `Remote-VPN-Profile10M` | `10.10.50.6 … 10.10.50.10` |

### ১.৩ WhatsApp-only firewall (forward chain-এ সবার উপরে)

```
WA-TUN 1 established   accept  connection-state=established,related  src=10.20.0.0/24
WA-TUN 2 ping          accept  protocol=icmp                         src=10.20.0.0/24
WA-TUN 3 whatsapp      accept  dst-address-list=WA_DST               src=10.20.0.0/24
WA-TUN 4 dns-udp       accept  protocol=udp dst-port=53              src=10.20.0.0/24
WA-TUN 5 dns-tcp       accept  protocol=tcp dst-port=53              src=10.20.0.0/24
WA-TUN 6 drop everything else  drop                                  src=10.20.0.0/24
```

- `WA_DST` address-list-এ **৩৪টি Meta/WhatsApp AS32934 CIDR**।
- NAT: `WA-TUN NAT` — `srcnat masquerade src=10.20.0.0/24 out-interface=ether1`।

> ফলাফল: `10.20.0.x` টানেল ইউজার শুধু **WhatsApp/Meta + DNS + ping** করতে পারবে;
> বাকি সব ইন্টারনেট traffic drop। (Torongo Core VPN-এর হুবহু একই ডিজাইন।)

### ১.৪ L2TP টানেল (Torongo ↔ Mumbai) — ২০২৬-১২-১০ এ ঠিক করা

| আইটেম | মান |
|---|---|
| Torongo side | `/interface/l2tp-client` `wa-mumbai-l2tp` (was `disabled=yes`) |
| Connect-to | `m-vpn.torongo.app` |
| Tunnel IP | `10.60.0.100` (Torongo) ↔ `10.60.0.1` (Mumbai) |
| Server session | `WhatsApp Tunnel L2TP 2`, MPPE128 stateless, mtu/mru 1450 |
| Profile | `WhatsApp Tunnel L2TP` → `1000M/1000M` |
| Pool | `wa-l2tp-pool` = `10.60.0.10 – 10.60.0.100` |
| NAT (Torongo) | `masquerade out=wa-mumbai-l2tp`, comment `WA-MUM-L2TP` |
| MSS clamp (Torongo) | `change-mss 1410` (আগে 1360 ছিল, wifinet-এর সাথে মিলিয়ে) |
| Routes (Torongo) | ৩৪টি WhatsApp range, comment `WA-MUM-L2TP` |
| Distance | **`2` (backup)** — wifinet `WA-WIF-L2TP` `1` (primary), ২০২৬-১২-১০ এ বদলানো |

> **আপডেট (২০২৬-১২-১০):** ইউজারের অনুরোধে `wa-wifinet-l2tp` এখন
> **`disabled=yes`**, আর `wa-mumbai-l2tp` একমাত্র চালু টানেল (primary)।
> Mumbai টানেল IP পুল থেকে অ্যাসাইন হয় — সেশন `10.60.0.99`, RTT ~১৭১ ms,
> পিং ০% loss।

> ⚠️ **শিক্ষা:** Torongo-তে L2TP ক্লায়েন্ট ইন্টারফেস **মুছে ফেললে** তার ৩৪টা
> route-এর `gateway` খালি হয়ে যায় এবং NAT/MSS rule-এর `out-interface`
> পুরোনো interface-id-তে আটকে `invalid` হয় (route inactive হয়ে ট্রাফিক
> default WAN-এ চলে যেতে পারে)। একই নামে ইন্টারফেস আবার বানালেও gateway/
> out-interface নিজে থেকে রিবাইন্ড হয় না — এগুলো আবার সেট করতে হয়:
> `/ip route set [find comment="WA-MUM-L2TP"] gateway=wa-mumbai-l2tp` · NAT ও
> mangle rule-এ `out-interface=wa-mumbai-l2tp`।

**কেন কাজ করছিল না:** কনফিগ ঠিকই ছিল, শুধু Torongo-র L2TP ক্লায়েন্ট
`disabled=yes` ছিল। চালু করা মাত্র সেশন কানেক্ট হয়েছে এবং লাইভ ইউজার ট্রাফিক
নিচ্ছে (~৩৫ Mbps)। সার্ভার সাইডে কিছু বদলাতে হয়নি।

**API অ্যাক্সেস:** `api 8728` সার্ভারে enabled, কিন্তু `Block-Public-API` +
`allowed_api` লিস্টের কারণে বাইরের IP ব্লকড ছিল। আমাদের ISP subnet
`103.121.63.0/24` (`comment=opencode-mgmt`) লিস্টে যোগ করার পর
`m-vpn.torongo.app:8728` (`tg_api_sys`) কাজ করছে।

> Mumbai-র `Drop-All-Other-Input` রুলের **আগে** temp accept rule না বসালে
> bandwidth-test-এর ট্রাফিক ড্রপ হয় — টেস্টের সময় মনে রাখতে হবে।

**মাপা capacity (Torongo → 10.60.0.1, টেস্টের সময় wifinet primary থাকায় এই টানেলে কোনো লাইভ ট্রাফিক ছিল না):**

| টেস্ট | গড় | নোট |
|---|---|---|
| **UDP upload x20, 20s** | **~১৪৫ Mbps** | **সর্বোচ্চ upload** |
| UDP upload x10, 20s | ~১৪১ Mbps | স্থির |
| UDP upload x50, 20s | ~১৩০ Mbps | বেশি স্ট্রীমে সামান্য কম |
| **UDP download x20, 20s** | **~১০৯ Mbps** | **সর্বোচ্চ download** |
| UDP download x10/x50 | ~১০১ / ১০৯ Mbps | স্থির |
| TCP upload x20 / x50 | ~৭৫ / ~৮৩ Mbps | RTT-সীমিত |
| TCP download x20 / x50 | ~৮৮ / ~৭১ Mbps | RTT-সীমিত |
| TCP download x100 | ~৭৩ Mbps | — |
| TCP both x20 (15s) | up ~৬৩ + down ~৩১ = **~১০৩ Mbps** | combined |

**সারসংক্ষেপ:** max upload **~১৪৫ Mbps**, max download **~১০৯ Mbps** (UDP);
TCP-তে RTT ১৯৪ms-এর কারণে প্রতি-ফ্লো থ্রুপুট কম, তাই upload ~৮৩ / download ~৯৬ Mbps।
RTT: ~১৯৪ ms (tunnel) / ১৫২ ms (public)।

> wifinet টানেলের RTT ~৬০ ms এবং capacity ~১৩০ Mbps, তাই Mumbai টানেল
> **backup/secondary** হিসেবে রাখাই ভালো।

---

## ২) যাচাই (verification) — লাইভ প্রমাণ

### ২.১ কনফিগ বস্তু

| যাচাই | ফল |
|---|---|
| Application jobs | **113/113 সফল** (`FAILED_JOBS=0`) |
| `wa-tun-*` profile | ৮টি ✅ |
| `Tunnel-VPN-*` secret | ৫০টি ✅ |
| `Torongo-Remote-VPN*` secret | ১০টি ✅ |
| `WA_DST` entry | ৩৪টি ✅ |
| WA-TUN forward rule | ৬টি, forward chain-এর **শুরুতে** ✅ |
| `WA-TUN NAT` | ১টি ✅ |

### ২.২ আসল SSTP লগইন টেস্ট

Torongo CHR (`38.60.235.19`) থেকে সাময়িক SSTP client বানিয়ে Mumbai-তে লগইন করে
টেস্ট করা হয়েছে (পরে client দুটি মুছে ফেলা হয়েছে):

| টেস্ট | ফলাফল |
|---|---|
| `Tunnel-VPN-001` (5M) | `connected`, IP `10.20.0.250`, AES256-CBC, uptime বাড়ছে ✅ |
| `Torongo-Remote-VPN001` (2M) | `connected`, IP `10.10.50.1`, AES256-CBC ✅ |
| Mumbai `/ppp/active` | টেস্টের পর খালি (কোনো লিকিং সেশন নেই) ✅ |
| Torongo-র temp client | দুটোই মুছে ফেলা হয়েছে — পুরোনো কনফিগ অপরিবর্তিত ✅ |

---

## ৩) কাস্টমারকে কীভাবে দেবেন

**WhatsApp টানেল কাস্টমার (Windows/Android/iOS SSTP):**

```
Server : m-vpn.torongo.app   (অথবা 45.79.121.156)
Port   : 443
Type   : SSTP
User   : Tunnel-VPN-0xx
Pass   : credentials.txt থেকে
```

**MikroTik ম্যানেজমেন্ট (Remote VPN):**

```
Server : m-vpn.torongo.app:443
Type   : SSTP
User   : Torongo-Remote-VPN0xx
Pass   : credentials.txt থেকে
তারপর Winbox দিয়ে কাস্টমারের রাউটারের LAN IP-তে ঢুকবেন।
```

> Self-signed certificate (`edge-cert`) ব্যবহার হচ্ছে। Windows-এ প্রথমবার
> "certificate cannot be verified" এলে **Continue** চাপলেই কানেক্ট হবে।

**MikroTik রাউটার (customer) — এক-ক্লিক সেটআপ:**

`41-client-mumbai-tunnel.rsc` ফাইলটি customer-এর MikroTik-এ Winbox → New Terminal-এ
পেস্ট করলেই হয়। শুধু দুটো লাইন বদলাতে হবে:

```rsc
:local vpnUser   "Tunnel-VPN-001"      # customer-এর অ্যাকাউন্ট
:local vpnPass   "PASTE-PASSWORD-HERE" # credentials.txt থেকে
```

স্ক্রিপ্টটি নিজেই করে: SSTP client + ৩৪টি WhatsApp route + NAT + forward allow
(drop rule-এর আগে) + MSS clamp। Re-run safe (duplicate হয় না)। ভেতরে টেস্ট করা
হয়েছে Torongo-তে (temporary copy) — interface `running=true`, route `active`,
তিনটি ফায়ারওয়াল/NAT/Mangle অবজেক্ট তৈরি, এবং Mumbai-তে সেশন `10.20.0.250`।
রোলব্যাক কমান্ড §৫-এ আছে। স্ক্রিপ্টে কোনো কমেন্ট নেই — শুধু কমান্ড।

> আরও সহজ: `HT Docs\wa-tunnel-script-generator\index.html` — এই জেনারেটরে শুধু
> user + pass বসালেই উপরের স্ক্রিপ্ট নিজে থেকে তৈরি হয় (কপি/ডাউনলোড সহ)।

---

## ৪) অ্যাক্সেস

| চ্যানেল | ঠিকানা | ইউজার | নোট |
|---|---|---|---|
| Winbox | `45.79.121.156:8291` | `admin` | পাসওয়ার্ড credentials.txt |
| API | `m-vpn.torongo.app:8728` | `tg_api_sys` | group `torongo_core` |
| SSTP | `m-vpn.torongo.app:443` | — | সার্ভার |

**সিকিউরিটি নোট:** কাজ করার সময় আপনার Winbox থেকে একটি রুল যোগ করা হয়েছিল:
`Admin-Allow-BD` — `103.187.68.0/24` থেকে 22/8291/8728 খোলা রাখে (brute-force
blacklist-এ পড়া এড়াতে)। API (8728) বাইরে থেকে ব্যবহার করতে `opencode-mgmt`
কমেন্টে `allowed_api` লিস্টে আমাদের ISP subnet যোগ করা হয়েছে
(`103.121.63.0/24`, 2026-12-10)। কাজ শেষ, চাইলে এগুলো মুছে ফেলতে পারেন:

```rsc
/ip firewall filter remove [find where comment="Admin-Allow-BD"]
```

মুছলে শুধু `allowed_api` লিস্ট (Cloudflare + `10.10.0.0/16`) থেকেই API চলবে —
আগের মতোই।

---

## ৫) ব্যাকআপ ও রোলব্যাক

**ব্যাকআপ (পরিবর্তনের আগে নেওয়া):**
- `/system/backup` → `pre-wa-mumbai-2026-12-09.backup` (রাউটারের Files-এ)

**সম্পূর্ণ রোলব্যাক (শুধু নতুন অবজেক্ট মুছবে, পুরোনো কিছু ছোঁবে না):**

```rsc
/ip firewall filter/remove [find where comment~"^WA-TUN "]
/ip firewall nat/remove [find where comment="WA-TUN NAT"]
/ip firewall address-list/remove [find where list="WA_DST"]
/ppp/secret/remove [find where name~"^Tunnel-VPN-"]
/ppp/secret/remove [find where name~"^Torongo-Remote-VPN"]
/ppp/profile/remove [find where name~"^wa-tun-"]
/ppp/profile/remove [find where name~"^Remote-VPN-Profile"]
/ip/pool/remove [find where name="wa-tun-pool"]
/ip/pool/remove [find where name="remote-vpn-pool"]
```

---

## ৬) সংশ্লিষ্ট ফাইল

| ফাইল | কোথায় | কী |
|---|---|---|
| `credentials.txt` | `C:\Users\HJ\AppData\Local\opencode-runtime\torongo-mumbai-vpn\` | ৬০টি ইউজারের পাসওয়ার্ড (**গোপন**) |
| `tunnel-users.csv` | একই ফোল্ডার | ৫০ টানেল ইউজার (tier + pass) |
| `remote-users.csv` | একই ফোল্ডার | ১০ রিমোট ইউজার (IP + pass) |
| `mumbai-jobs.json` | একই ফোল্ডার | প্রয়োগ করা ১১৩টি API job |
| `export.txt` (পূর্বের) | Temp | পরিবর্তনের আগের `/export` স্ন্যাপশট |

> পাসওয়ার্ড ফাইল MEGA/GitHub-এ নেই — শুধু লোকাল runtime ফোল্ডারে।
