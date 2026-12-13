# 50016 (sumon · RB4011iGS+) — Bridge সরানো + WAN ether1-এ + Hotspot প্রস্তুতি

- **তারিখ:** ২০২৬-১২-১৩ রাত ২৩:৫০–২৩:৫৮ (router clock Asia/Dubai) / ১৪ ডিসেম্বর
- **ডিভাইস:** `MikroTik` · RB4011iGS+ · ROS **7.20.8 (long-term)** · serial `HMD0B4GJG9W` · tunnel `10.10.0.17/32`
- **প্রবেশ:** `vpn.torongo.app:50016` → `sumon/123` (relay অটুট)
- **ধরন:** config change — user-এর নির্দেশে ("bridge rakte cai na … remote vpn access jeno na haray")
- **backup (রাউটারে):** `pre-bridge-remove-20261214.backup` / `.rsc` (আগে), `post-bridge-remove-20261214.backup` / `.rsc` (পরে)

---

## ১. ফলাফল এক নজরে

| বিষয় | আগে | এখন |
|---|---|---|
| `bridgeLocal` | ether1–ether10 + sfp — সব port slave | **নেই (delete)** |
| WAN | DHCP client `bridgeLocal`-এ → `192.168.70.197/24` | **DHCP client `ether1`-এ** → `192.168.70.197/24` (একই IP, status=bound) |
| default route | `via bridgeLocal` | `via ether1` (distance 1, dynamic, active) |
| Hotspot LAN | `10.5.50.1/23` ether3-এ লেখা, কিন্তু bridge slave | **`10.5.50.1/23` এখন সত্যিই ether3-এ (slave=false)** |
| `dhcp1` | invalid — *"DHCP server can not run on slave interface!"* | আর slave নয়; এখন শুধু *"Interface not running"* (ether3-এ কেবল নেই) |
| SSTP tunnel | `Torongo-VPN` running | **running — একবারও ভাঙেনি** (`last-link-up-time 23:07:47` অপরিবর্তিত) |
| রিমোট অ্যাক্সেস | 50016/60016/30016 | **অটুট** (API দিয়ে বারবার verify) |

---

## ২. ঠিক কী কী কমান্ড চালানো হলো

bridge ভাঙার আগে ধরা হয়েছিল: WAN-এর IP + default route দুটোই `bridgeLocal`-এর ওপর নির্ভরশীল — এক ধাপে bridge মুছলে রাউটার remote-এ হারিয়ে যেত। তাই **bootstrap IP** দিয়ে WAN ধরে রেখে ধাপে ধাপে সরানো হয়েছে।

### ধাপ ০ — প্রস্তুতি
```rsc
/system backup save name=pre-bridge-remove-20261214
/export file=pre-bridge-remove-20261214
/ip dns set servers=192.168.70.1,8.8.8.8 allow-remote-requests=yes   # hotspot-এর DNS-এর জন্য দরকার
```

### ধাপ ১ — WAN ether1-এ (এক script-এ, রাউটারের ভেতরে চলেছে)
```rsc
/ip route add dst-address=0.0.0.0/0 gateway=192.168.70.1 distance=2 comment="wan-bootstrap"
/ip address add address=192.168.70.250/24 interface=ether1 comment="wan-bootstrap"
/interface bridge port remove [find interface=ether1]
/ip dhcp-client remove [find interface=bridgeLocal]
/ip dhcp-client add interface=ether1 disabled=no add-default-route=yes use-peer-dns=yes comment="wan-dhcp"
```
- `192.168.70.250` আগে ping করে দেখা হয়েছিল — কেউ ব্যবহার করছে না (100% loss), তাই bootstrap হিসেবে বসানো হয়। পরে সরানো হয়েছে।
- DHCP client নতুন করে বসার পর upstream **আবার একই IP `192.168.70.197`** দেয় (MAC অপরিবর্তিত), তাই SSTP-র socket একবারও টুটেনি।

### ধাপ ২ — বাকি bridge মুছে ফেলা
```rsc
/ip address remove [find comment="wan-bootstrap"]
/ip route remove [find comment="wan-bootstrap"]
/interface bridge port remove [find bridge="bridgeLocal"]
/interface bridge remove [find name="bridgeLocal"]
```

লগে প্রমাণ (`/log print`): `bridge port removed … (ether1…sfp)`, `device removed … bridgeLocal`, তারপরও `Torongo-VPN` up।

---

## ৩. এখনকার টপোলজি (bridge-হীন, flat)

| interface | কাজ | IP |
|---|---|---|
| `ether1` | **WAN** (upstream `192.168.70.1`) | `192.168.70.197/24` (DHCP `wan-dhcp`) |
| `ether3` | **Hotspot LAN** (পোর্ট ৩ — কেবল এখনো লাগানো হয়নি) | `10.5.50.1/23` |
| `ether2, 4–10, sfp-sfpplus1` | খালি, কোনো IP/bridge নেই | — |
| `Torongo-VPN` (sstp-out) | রিমোট ম্যানেজমেন্ট | `10.10.0.17/32` (hub-এ pinned) |

- `/ip pool hs-pool-4` = `10.5.50.2–10.5.51.254` (৫০৯ IP), `/ip dhcp-server dhcp1` → ether3, lease 3d
- `srcnat`: `masquerade src-address=10.5.50.0/23` (hotspot ক্লায়েন্টের ইন্টারনেট)
- `filter`: রাউটারে **কোনো static filter rule নেই** (নিচের ঝুঁকি-নোট দেখুন)

---

## ৪. এখনো যা বাকি — দুটোই ফিজিক্যাল

### (ক) `ether3`-এ কেবল
এখন `ether3 running=false` → `dhcp1` invalid (*Interface not running*)।
কেবল লাগালেই: DHCP server চালু হবে, ক্লায়েন্ট `10.5.50.x` পাবে।

### (খ) `device-mode = home` → hotspot নিষিদ্ধ (মূল ব্লকার)
```
/system device-mode print   → mode=home   hotspot=false   scheduler=false
/ip hotspot print detail    → hotspot1 invalid=true
                              .about="inactivated, not allowed by device-mode"
```
এই মোডে RouterOS hotspot চালু করতে দেয় না — কনফিগ যতই ঠিক থাকুক, লগইন পেজ সার্ভ হবে না।

**সমাধান (ফিজিক্যাল উপস্থিতি ছাড়া অসম্ভব):**
```rsc
/system device-mode update hotspot=yes
```
এরপর **৫ মিনিটের মধ্যে** রাউটারের reset/mode বাটন চেপে ধরতে হবে (লগে `device-mode:` মেসেজ এলে ছাড়ুন)। RouterOS নিরাপত্তার কারণে device-mode শিথিল করা শুধু বাটন দিয়েই কনফার্ম করে — API/Winbox দিয়ে দূর থেকে নয়। কনফার্ম হলে রাউটার **reboot** হতে পারে (১–২ মিনিট)।

> tunnel IP hub-এ pinned (`10.10.0.17`) এবং WAN DHCP-ই আছে, তাই reboot-এর পর SSTP নিজেই ফিরে আসবে — 50016/60016/30016 অটুট থাকবে।

**এই কাজটা এই রিপোর্ট লেখার সময় ইচ্ছাকৃতভাবে arm করা হয়নি** — ৫ মিনিটে কেউ বাটন না চাপলে update expire হয়, তাই সাইটে লোক থাকলে বললেই arm করে দেওয়া হবে।

---

## ৫. hotspot চালু হওয়ার পরে যা হওয়া উচিত (verify)

| টেস্ট | প্রত্যাশিত |
|---|---|
| `/ip hotspot print` | `invalid` থাকবে না · `proxy-status=running` |
| `/ip dhcp-server print` | `invalid` থাকবে না (`ether3` running) |
| ল্যাপটপ/মোবাইল ether3-এ | IP `10.5.50.x`, gateway/DNS `10.5.50.1` |
| ব্রাউজারে যেকোনো সাইট | `http://SKYNET.login` পোর্টালে redirect |
| `http://10.5.50.1/login` | SKYNET পোর্টাল পেজ (login.html 48,939 B) |
| লগইন | hotspot user / RADIUS অনুযায়ী |

পোর্টাল ফাইল রাউটারে অটুট: `login.html`, `alogin.html`, `status.html`, `logout.html`, `error.html`, `redirect.html`, `rlogin.html`, `md5.js`, `img/logo.jpg`; profile-এ `html-directory=sky-net-offline-portal-2026-12-13 (1)`, `dns-name=SKYNET.login`।

---

## ৬. রোলব্যাক (দরকার হলে)

```rsc
/interface bridge add name=bridgeLocal admin-mac=D0:EA:11:87:F8:E7 auto-mac=no comment=defconf
/interface bridge port add bridge=bridgeLocal interface=ether1,ether2,ether3,ether4,ether5,ether6,ether7,ether8,ether9,ether10,sfp-sfpplus1 comment=defconf
/ip dhcp-client remove [find interface=ether1]
/ip dhcp-client add interface=bridgeLocal disabled=no add-default-route=yes use-peer-dns=yes comment=defconf
```
অথবা এক কমান্ডে: `/system backup load name=pre-bridge-remove-20261214` (router reboot হবে)।

---

## ৭. ঝুঁকি / খেয়াল রাখার বিষয়

1. **একই সময়ে Winbox-এ অন্য কনফিগ হচ্ছে।** লগ বলছে ২৩:৪৭:৩৫-এ `sumon@10.10.0.1` (winbox/terminal) নিজে থেকেই——
   - ৩টি RADIUS server যোগ করেছেন: `Torongo RADIUS Cloud 192.46.212.67`, `Backup 1 188.42.81.135`, `Backup 2 35.154.245.13` (port 2812/2813);
   - hotspot profile `default` বদলেছেন: `login-by=mac,http-pap`, `use-radius=yes`, `radius-accounting=yes`;
   - `hotspot1`: `idle-timeout=30m`, `keepalive-timeout=5m`, `addresses-per-mac=20`।
   ⇒ এই সেশন থেকে **ঐ সেটিংসগুলো ফেরানো হয়নি** (আপনার নিজের করা কাজ, ইচ্ছাকৃতভাবে হাত দেওয়া হয়নি)।
2. **RADIUS unreachable হলে লগইন আটকে যেতে পারে** — আগের 50001 কেসে `35.154.245.13` unreachable ছিল। hotspot চালু হওয়ার পর RADIUS-ভিত্তিক লগইন আলাদা করে টেস্ট করা দরকার।
3. **কোনো firewall filter rule নেই** + `ftp`/`telnet`/`www`/`api`/`winbox`/`ssh` সব খোলা + দুর্বল পাসওয়ার্ড (`sumon/123`) + `allow-remote-requests=yes` → হাবের `50016/60016` দিয়ে যে কেউ ঢুকতে পারে। আলাদা অনুমোদন পেলে input filter + service বন্ধ + পাসওয়ার্ড বদল করানো যাবে।
4. `10.5.50.1/23` = `/23` (৫১০ ক্লায়েন্ট) — ছোট ছোট পোর্টালের জন্য বেশি; দরকার হলে পরে `/24`-এ নামানো যায় (এখন কিছু করা হয়নি)।

---

*সব তথ্য লাইভ API `vpn.torongo.app:50016` + `/log print` থেকে। কোনো password এই ফাইলে নেই। backup ফাইল রাউটারেই আছে (credential থাকে), MEGA/Git-এ তোলা হয়নি।*
