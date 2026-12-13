# Slot 50015 — Hotspot চলছে না: কারণ ও প্রমাণ (report only)

তারিখ: 2026-12-13 · ধরন: **read-only diagnosis** — কোনো config change করা হয়নি
প্রবেশ: `38.60.235.19:50015` (API) · user `123` (password ফাইলে লেখা হয়নি)
ডিভাইস: **`MikroTik`** · **RB2011UiAS** · ROS **7.25.3** · uptime 18h18m
WAN: `ether1` = `192.168.0.116/24` (DHCP client, gw `192.168.0.1`) · Tunnel: `Torongo-VPN` = `192.168.89.1/32`

---

## ০. সোজা উত্তর

| প্রশ্ন | উত্তর |
|---|---|
| Hotspot ঠিক আছে? | **না — একেবারেই চলছে না** |
| Login page আসবে? | **না** (hotspot server-ই চালু হচ্ছে না) |
| কেন? | ৭টি hotspot + ৭টি DHCP server বাঁধা আছে **bridge-এর slave port**-এ |
| IP pool-এ hotspot server রাখব? | **না — এখন যেমন আছে তেমনই ঠিক** (`10.5.50.1` pool-এর বাইরে) |
| Portal ফাইল ঠিক আছে? | **হ্যাঁ ✅** — `Bdnet` ফোল্ডারে সব ফাইল + ৫টি ছবি |

---

## ১. মূল কারণ — `invalid=true`

### ১.১ DHCP server-দের নিজের কথাই বলে দিচ্ছে

```
/ip dhcp-server print
dhcp1 ... interface=ether4  invalid=true  .about=DHCP server can not run on slave interface!
dhcp2 ... interface=ether5  invalid=true  .about=DHCP server can not run on slave interface!
dhcp3 ... interface=ether6  invalid=true
dhcp4 ... interface=ether7  invalid=true
dhcp5 ... interface=ether8  invalid=true
dhcp6 ... interface=ether9  invalid=true
dhcp7 ... interface=ether10 invalid=true
```

### ১.২ Hotspot server-গুলোও invalid

```
/ip hotspot print
hotspot4  interface=ether4   proxy-status=   invalid=true  disabled=false
hotspot5  interface=ether5   proxy-status=   invalid=true
...
hotspot10 interface=ether10  proxy-status=   invalid=true
```

`proxy-status` **খালি** = hotspot proxy একেবারেই উঠছে না।

### ১.৩ কেন — bridge-এর গঠন

```
/interface/bridge/port print
ether2 → bridge1 (hw=yes)
ether3 → bridge1
ether4 → bridge1      ← DHCP/hotspot এখানে বাঁধা
ether5 → bridge1
ether6 → bridge1
ether7 → bridge1
ether8 → bridge1
ether9 → bridge1
ether10 → bridge1
sfp1   → bridge1

/interface print
ether2..ether10, sfp1 → slave=true
```

⇒ `ether4–ether10` হলো `bridge1`-এর **slave port**। RouterOS-এ **slave interface-এ DHCP বা hotspot চলে না** — চলতে হবে `bridge1`-এর উপরে।

### ১.৪ ফল — কেউ ঢুকতেই পারছে না

```
/ip hotspot host print count-only   → 0
/ip dhcp-server lease print         → 0 row
```

অর্থাৎ এখন পর্যন্ত **একটাও ক্লায়েন্ট IP পায়নি**, একটাও hotspot host নেই।

---

## ২. আরও ৫টি সমস্যা (একটা ঠিক করলে বাকিগুলোও লাগবে)

### ২.১ একই IP সাতটি slave port-এ

```
/ip address print
10.5.50.1/23  ether4
10.5.50.1/23  ether5
10.5.50.1/23  ether6
10.5.50.1/23  ether7
10.5.50.1/23  ether8
10.5.50.1/23  ether9
10.5.50.1/23  ether10
```

⇒ একই address ৭ জায়গায় → ডুপ্লিকেট connected route ৭টি:

```
/ip route print
10.5.50.0/23 via bridge1  × 7
```

ঠিক নিয়ম: **একটাই** `10.5.50.1/23` থাকবে `bridge1`-এর উপরে।

### ২.২ `dns-name=BD-NET.login` — কিন্তু DNS-এ কোনো entry নেই

```
/ip hotspot profile print
default: dns-name=BD-NET.login  hotspot-address=0.0.0.0  html-directory=Bdnet

/ip dns static print   → কিছুই নেই
```

⇒ hotspot redirect করবে `http://BD-NET.login/login`-এ, কিন্তু `BD-NET.login` resolve হবে না → **পেজ খুলবে না**।
(এটা 50008-এ ঠিক এই সমস্যা ছিল।)

### ২.৩ DHCP ক্লায়েন্টকে DNS দিচ্ছে না

```
/ip dhcp-server network print
address=10.5.50.0/23  gateway=10.5.50.1  dns-server=   ← খালি
```

### ২.৪ নিজের RADIUS নেই — শুধু লোকাল user

```
profile default: use-radius=false  login-by=mac,http-pap

/ip hotspot user print
default-trial   (শুধু counters)
admin           profile=default
```

⇒ Login page এলে **শুধু `admin` ইউজার** দিয়ে ঢোকা যাবে। RADIUS-ভিত্তিক কাস্টমার অ্যাকাউন্ট এখানে নেই।

### ২.৫ একই NAT rule ৭ বার

```
/ip firewall nat print
srcnat masquerade src-address=10.5.50.0/23   × 7   (comment: masquerade hotspot network)
srcnat masquerade src-address=192.168.89.0/24      (masq. vpn traffic)
```

⇒ ক্ষতিকর নয়, কিন্তু ৭টার দরকার নেই — একটাই যথেষ্ট।

---

## ৩. যা ঠিক আছে ✅

| জিনিস | অবস্থা |
|---|---|
| Portal ফাইল | `Bdnet/login.html` **47,854 B**, `status.html`, `alogin.html`, `error.html`, `logout.html`, `md5.js` — সব আছে |
| ছবি | `Bdnet/img/` → `logo.jpg`, `promo2.jpg`, `fastzone1-3.jpg` — **৫টি ছবিই আছে** ✅ |
| WAN / ইন্টারনেট | `ether1` DHCP → `192.168.0.116`, default route `192.168.0.1` **active** ✅ |
| NAT | hotspot subnet-এর জন্য masquerade **আছে** ✅ |
| IP pool | `hs-pool-6` = `10.5.50.2 – 10.5.51.254` (509 IP), `.1` বাদ দেওয়া ✅ |
| DNS forward | `8.8.8.8, 1.1.1.1` + `allow-remote-requests=true` ✅ |
| Resource | Free HDD ≈ 108 MB, CPU 1 core — যথেষ্ট |

> **আপনার প্রশ্ন — "hotspot server IP pool-এ রাখব?"**
> **না, রাখবেন না।** এখনই ঠিক আছে: `hs-pool-6` শুরু হয় `10.5.50.2` থেকে, আর hotspot/gateway address `10.5.50.1` — pool-এর **বাইরে**। এটাই সঠিক নিয়ম, এভাবে থাকুক।

---

## ৪. ঠিক করার পথ (আমি কিছুই apply করিনি — অনুমোদন লাগবে)

> নীতি: `ether4–ether10` কে আলাদা hotspot না বানিয়ে, **পুরো `bridge1`-কে একটাই hotspot/DHCP জোন** বানানো — RB2011-এর ৭টি পোর্ট একই LAN।

### ধাপ ১ — address গুলো `bridge1`-এ সরানো

```ros
/ip address remove [find address="10.5.50.1/23" interface=ether4]
/ip address remove [find address="10.5.50.1/23" interface=ether5]
/ip address remove [find address="10.5.50.1/23" interface=ether6]
/ip address remove [find address="10.5.50.1/23" interface=ether7]
/ip address remove [find address="10.5.50.1/23" interface=ether8]
/ip address remove [find address="10.5.50.1/23" interface=ether9]
/ip address remove [find address="10.5.50.1/23" interface=ether10]
/ip address add address=10.5.50.1/23 interface=bridge1 comment="hotspot gateway"
```

### ধাপ ২ — DHCP server একটাই, `bridge1`-এ

```ros
/ip dhcp-server set dhcp1 interface=bridge1 address-pool=hs-pool-6
/ip dhcp-server remove [find name~"^dhcp[2-7]$"]
```

### ধাপ ৩ — hotspot server একটাই, `bridge1`-এ

```ros
/ip hotspot set hotspot4 interface=bridge1
/ip hotspot remove [find name~"^hotspot(5|6|7|8|9|10)$"]
```

### ধাপ ৪ — profile ঠিক করা

```ros
/ip hotspot profile set default hotspot-address=10.5.50.1 dns-name=BD-NET.login
/ip dns static add name=BD-NET.login address=10.5.50.1 comment="hotspot portal"
```

(অথবা dns-name খালি রেখে IP-ভিত্তিক redirect — 50008-এ এভাবেই কাজ করেছিল)

### ধাপ ৫ — DHCP-তে DNS দেওয়া

```ros
/ip dhcp-server network set [find address=10.5.50.0/23] dns-server=10.5.50.1
```

### ধাপ ৬ (ঐচ্ছিক) — ডুপ্লিকেট NAT পরিষ্কার

৭টি `masquerade 10.5.50.0/23` rule-এর ৬টি সরানো (delete — অনুমতি লাগবে)।

---

## ৫. ঠিক করার পর যা হওয়া উচিত

```
/ip hotspot print          → proxy-status=running, invalid=false
/ip dhcp-server print      → invalid=false
/ip dhcp-server lease print→ ক্লায়েন্ট IP পাবে (10.5.50.x)
/ip hotspot host print     → host দেখা যাবে, authorized=false
ব্রাউজার                    → login page আসবে (Bdnet/login.html)
login                       → শুধু local user `admin` দিয়ে (RADIUS নেই)
```

---

## ৫A. `bridge1` মুছে ফেললে SSTP / Global Online-এ প্রভাব পড়বে?

**উত্তর: না — কোনো প্রভাব পড়বে না।** প্রমাণ:

| পরীক্ষা | ফল |
|---|---|
| WAN কোন interface-এ? | **`ether1`** (*3) — `bridge1`-এর সদস্য **নয়** |
| SSTP client | `Torongo-VPN` (*12) → `vpn.torongo.app:443`, `connect-to`, `add-default-route=false`, `running=true` |
| Tunnel address | `192.168.89.1/32` **Torongo-VPN**-এর উপরে (bridge-এর সাথে সম্পর্ক নেই) |
| Hub route | `10.10.0.1/32 via Torongo-VPN` |
| Default route | `0.0.0.0/0 via 192.168.0.1` (**ether1**) |
| `bridge1`-এ কী আছে? | শুধু LAN `10.5.50.0/23` |
| Bridge firewall | `use-ip-firewall=false` (bridge-এ firewall জড়ানো নেই) |
| Firewall rule-এ bridge? | **নেই** — দুটো rule-ই আগে থেকেই `invalid=true`, `.about=no interface` (*10 / *F = আর নেই এমন interface) |
| NAT rule-এ bridge? | **নেই** — `src-address=10.5.50.0/23` দিয়ে, interface দিয়ে নয় |
| Mangle | কোনো rule নেই |

⇒ SSTP ও API/global access পুরোটাই `ether1` + `Torongo-VPN`-এর উপরে চলে। `bridge1` শুধু LAN-এর জন্য।

### `bridge1` মুছলে ঠিক কী ঘটবে

| আগে | পরে |
|---|---|
| `ether2–ether10`, `sfp1` = `slave=true` (bridge port) | সব **স্বাধীন** interface, `slave=false` |
| `10.5.50.1/23` ether4–ether10-এ (slave তাই **কাজ করত না**) | ওই ৭টি পোর্টেই **সত্যিকারের gateway** হয়ে যাবে |
| `dhcp1–dhcp7` = `invalid=true` | **`invalid=false`** — DHCP চলবে |
| `hotspot4–hotspot10` = `invalid=true` | **`invalid=false`** — hotspot + login page চলবে ✅ |
| `10.5.50.0/23 via bridge1` রুট ×7 | পোর্ট-ভিত্তিক connected route |
| ether2 / ether3 | কোনো address/DHCP/hotspot নেই → **ফাঁকা পোর্ট** |

### তুলনা — দুটো পথ

| | **bridge1 রেখে** (আগের রিপোর্টের ধাপ ১–৩) | **bridge1 মুছে** |
|---|---|---|
| পোর্ট কয়টা ক্লায়েন্ট পাবে | সব (ether2–10) একই LAN | শুধু ether4–10 |
| hotspot/DHCP সংখ্যা | ১টি (পরিষ্কার) | ৭টি (একই subnet, আলাদা L2) |
| এক পোর্ট থেকে আরেক পোর্টে গেলে | IP একই থাকে (roaming সহজ) | নতুন IP নিতে হবে |
| ভবিষ্যতে রক্ষণাবেক্ষণ | সহজ | জটিল (৭টি একই subnet) |

⇒ **SSTP-এ ঝুঁকি নেই**, কিন্তু LAN-এর জন্য `bridge1` রেখে সেটাকেই hotspot জোন বানানো বেশি পরিষ্কার।

> ⚠️ যেভাবেই হোক, **DNS ঠিক না করলে login page খুলবে না**: `dns-name=BD-NET.login` অথচ `/ip dns static` খালি, আর DHCP network-এ `dns-server=` খালি।

## ৬. নিরাপত্তা সতর্কতা (এই রাউটারে আলাদা করে দেখা দরকার)

এই রাউটারের API user `123`-এর password অত্যন্ত দুর্বল — এবং 8291/8728/80 ইন্টারনেটে খোলা (পূর্বের রিপোর্টেও উল্লেখ করা হয়েছে)। যত দ্রুত সম্ভব শক্ত password ও `address=` restriction দেওয়া উচিত।

---

## ৭. নোট

- এই ফাইলে কোনো password নেই।
- এই সেশনে কোনো write/config change করা হয়নি — শুধু `/print`, `/log`।
- `wifinet-10036` / `TNRVoice` — স্পর্শ করা হয়নি।
