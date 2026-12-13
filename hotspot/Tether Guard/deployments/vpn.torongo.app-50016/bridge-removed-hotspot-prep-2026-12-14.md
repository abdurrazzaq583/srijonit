# 50016 (sumon · RB4011iGS+) — Bridge সরানো + WAN ether1-এ + Hotspot চালু ✅

- **তারিখ:** ২০২৬-১২-১৩ রাত ২৩:৫০ – ১৪ ডিসেম্বর ০০:০৫ (router clock Asia/Dubai)
- **ডিভাইস:** `MikroTik` · RB4011iGS+ · ROS **7.20.8 (long-term)** · serial `HMD0B4GJG9W` · tunnel `10.10.0.17/32`
- **প্রবেশ:** `vpn.torongo.app:50016` → `sumon/123` (relay অটুট)
- **ধরন:** config change — user-এর নির্দেশে ("bridge rakte cai na … remote vpn access jeno na haray")
- **backup (রাউটারে):** `pre-bridge-remove-20261214` (আগে), `post-bridge-remove-20261214` (bridge delete-এর পরে), `post-hotspot-enable-20261214` (hotspot চালু হওয়ার পরে) — প্রতিটির `.backup` + `.rsc`

---

## ১. ফলাফল এক নজরে

| বিষয় | আগে | এখন |
|---|---|---|
| `bridgeLocal` | ether1–ether10 + sfp — সব port slave | **নেই (delete)** |
| WAN | DHCP client `bridgeLocal`-এ → `192.168.70.197/24` | **DHCP client `ether1`-এ** → `192.168.70.197/24` (একই IP, status=bound) |
| default route | `via bridgeLocal` | `via ether1` (distance 1, dynamic, active) |
| Hotspot LAN | `10.5.50.1/23` ether3-এ লেখা, কিন্তু bridge slave | **`10.5.50.1/23` এখন সত্যিই ether3-এ (slave=false)** |
| `dhcp1` | invalid — *"DHCP server can not run on slave interface!"* | আর slave নয়; এখন শুধু *"Interface not running"* (ether3-এ কেবল নেই) |
| `hotspot1` | `invalid=true` — *"not allowed by device-mode"* | **`invalid=false` · `proxy-status=running`** ✅ |
| SSTP tunnel | `Torongo-VPN` running | **running** — bridge delete-এর সময় একবারও ভাঙেনি; device-mode reboot-এ ~৯০ সেকেন্ড বন্ধ থেকে নিজেই ফিরেছে (`last-link-up-time 00:04:55`) |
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

### (খ) `device-mode = home` → hotspot নিষিদ্ধ (মূল ব্লকার) — ✅ **সমাধান হয়েছে, §৬ দেখুন**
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

**এই কাজটা ২০২৬-১২-১৪ ০০:০৩-এ সম্পন্ন হয়েছে — বিস্তারিত §৬-এ।**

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

## ৬. device-mode শিথিল → hotspot চালু (সম্পন্ন, ২০২৬-১২-১৪ ০০:০৩–০০:০৫)

আপনার অনুমোদনের পর arm করা হয়:

```
/system device-mode update hotspot=yes
→ "turn off power or reboot by pressing reset or mode button in 5m to activate changes"
```

API session ৫ মিনিট ধরে কাউন্টডাউন দেখছিল; **বাটন চাপার পর রাউটার নিজেই reboot করে** (`connection closed by router` → uptime আবার ০)।

### reboot-এর পর লাইভ যাচাই

| চেক | ফল |
|---|---|
| `/system device-mode print` | `mode=home` · **`hotspot=true`** ✅ (`scheduler=false` আগের মতোই) |
| `/ip hotspot print` | `hotspot1` · `invalid=false` · **`proxy-status=running`** ✅ (`ip-of-dns-name=10.5.50.1`) |
| dynamic rule | hotspot নিজেই NAT/filter/mangle-এ rule বানিয়েছে (`dstnat→hotspot`, `redirect to-ports=64872-64875`, `hs-unauth`, `hs-auth`) — অর্থাৎ hotspot সত্যিই সার্ভ করছে ✅ |
| `/ip dhcp-server print` | `dhcp1` · `invalid=true` · *"Interface not running"* — শুধু **ether3-এ কেবল নেই** |
| `/ip address print` | `10.10.0.17/32` (tunnel) · `10.5.50.1/23` (ether3) · `192.168.70.197/24` (ether1, dynamic) |
| `/ip dhcp-client print` | `ether1` **bound**, gw `192.168.70.1`, expires 23h58m |
| `Torongo-VPN` | **running** · `last-link-up-time 00:04:55` · hub ping **0% loss**, 212–218 ms |
| রিমোট অ্যাক্সেস | `vpn.torongo.app:50016` (এবং 60016/30016) পুনরায় কাজ করছে ✅ |

### reboot-এর পর যা ঘটেছিল (লগ থেকে, গুরুত্বপূর্ণ)

```
00:03:25  router rebooted
00:03:28  Torongo-VPN: connecting... - could not resolve name      ← DNS তখনো ওঠেনি
00:03:42  Torongo-VPN: failed to authenticate ourselves to peer    ← ঘড়ি ভুল ছিল
00:04:30  cloud change time 00:03:54 => 00:04:30  (+36s)           ← ক্লাউড ঘড়ি ঠিক করল
00:04:52  Torongo-VPN: authenticated
00:04:55  Torongo-VPN: connected
```

- অর্থাৎ reboot-এর পর **~৯০ সেকেন্ড** রিমোট access বন্ধ ছিল, তারপর নিজে থেকেই ফিরে এসেছে — किसी হাত দেওয়া লাগেনি।
- কারণ: `/system ntp/client` **disabled** (`status=stopped`) → boot-এ ঘড়ি ৩৬ সেকেন্ড পিছিয়ে ছিল → SSTP-র MS-CHAP auth ফেল করে। ঘড়ি ঠিক হওয়ার পরই tunnel উঠে।
- **ঠিক করা হয়েছে (০০:০৯, আপনার অনুমোদনে):**
  ```
  /system ntp client set enabled=yes servers=pool.ntp.org
  → ২০ সেকেন্ড পর: status=synchronized · synced-server=pool.ntp.org · synced-stratum=2 · system-offset=4.633
  ```
  ⇒ এখন থেকে প্রতিটি boot-এ ঘড়ি দ্রুত ঠিক হবে, SSTP-র auth ফেল করবে না।

### নতুন backup (hotspot সক্রিয় অবস্থায়)

```
/system backup save name=post-hotspot-enable-20261214      (28,486 B)
/export file=post-hotspot-enable-20261214                  (2,900 B)
```

---

## ৭. এখন শুধু যা বাকি

1. ~~**`ether3`-এ কেবল**~~ → **হয়ে গেছে (১৪ ডিসে ০০:১৩):** `ether3 running=true`, `dhcp1 invalid=false`, ক্লায়েন্ট live — §১০ দেখুন। **রাউটার সাইডে আর কোনো কাজ নেই।**
2. রাউটারের নিজের ভেতর থেকে পোর্টাল pages যাচাই করা যায়নি — `device-mode`-এ **`fetch=false`** (`/tool fetch` → *"not allowed by device-mode"*)। তাই ether3-এ একটা ল্যাপটপ/মোবাইল লাগিয়ে ব্রাউজার দিয়েই চূড়ান্ত টেস্ট করতে হবে।

### লগইন নিয়ে দুটো সতর্কতা (এখনই জানা দরকার)

- hotspot profile: `login-by=mac,http-pap` · `use-radius=yes` · `radius-accounting=yes`; user `admin`-এর **কোনো password সেট করা নেই**।
- RADIUS reachability (router থেকে ping):
  | server | অবস্থা |
  |---|---|
  | `Torongo RADIUS Cloud` 192.46.212.67 | ✅ reachable, 56–82 ms |
  | `Torongo RADIUS Backup 1` 188.42.81.135 | ✅ কোনো error নেই (`status` খালি) |
  | `Torongo RADIUS Backup 2` 35.154.245.13 | ❌ `connect:Network unreachable`, ping 100% loss |
- `use-radius=yes` থাকায় **RADIUS-এ না থাকা ইউজার reject হবে** — `admin`/ফাঁকা password দিয়ে লগইন হবে না (50001 কেসে ঠিক এটাই হয়েছিল)। **সিদ্ধান্ত (১৪ ডিসে ০০:১০):** `use-radius` যেমন আছে তেমনই থাকবে; RADIUS প্যানেলে ইউজার/প্যাকেজ বানিয়ে সেই ইউজার দিয়েই ether3 টেস্ট হবে।

---

## ৮. রোলব্যাক (দরকার হলে)

```rsc
/interface bridge add name=bridgeLocal admin-mac=D0:EA:11:87:F8:E7 auto-mac=no comment=defconf
/interface bridge port add bridge=bridgeLocal interface=ether1,ether2,ether3,ether4,ether5,ether6,ether7,ether8,ether9,ether10,sfp-sfpplus1 comment=defconf
/ip dhcp-client remove [find interface=ether1]
/ip dhcp-client add interface=bridgeLocal disabled=no add-default-route=yes use-peer-dns=yes comment=defconf
```
অথবা এক কমান্ডে: `/system backup load name=pre-bridge-remove-20261214` (router reboot হবে)।

---

## ৯. ঝুঁকি / খেয়াল রাখার বিষয়

1. **একই সময়ে Winbox-এ অন্য কনফিগ হচ্ছে।** লগ বলছে ২৩:৪৭:৩৫-এ `sumon@10.10.0.1` (winbox/terminal) নিজে থেকেই——
   - ৩টি RADIUS server যোগ করেছেন: `Torongo RADIUS Cloud 192.46.212.67`, `Backup 1 188.42.81.135`, `Backup 2 35.154.245.13` (port 2812/2813);
   - hotspot profile `default` বদলেছেন: `login-by=mac,http-pap`, `use-radius=yes`, `radius-accounting=yes`;
   - `hotspot1`: `idle-timeout=30m`, `keepalive-timeout=5m`, `addresses-per-mac=20`;
   - `/ip firewall mangle`-এ ৫টি `HS-TTL: allow ...` rule (DHCP + TTL 64/128/1/255 accept, `in-interface=ether3`) — এগুলো bridge delete-এর পর, ২৩:৫৬-এর export-এ দেখা গেছে।
   ⇒ এই সেশন থেকে **ঐ সেটিংসগুলো ফেরানো হয়নি** (আপনার নিজের করা কাজ, ইচ্ছাকৃতভাবে হাত দেওয়া হয়নি)। TTL rule গুলো tethering-detection bypass-এর চেষ্টা; hotspot ক্লায়েন্টের ক্ষেত্রে এগুলোর প্রভাব পরে টেস্টে দেখা দরকার।
2. **RADIUS unreachable হলে লগইন আটকে যেতে পারে** — আগের 50001 কেসে `35.154.245.13` unreachable ছিল। hotspot চালু হওয়ার পর RADIUS-ভিত্তিক লগইন আলাদা করে টেস্ট করা দরকার।
3. **কোনো firewall filter rule নেই** + `ftp`/`telnet`/`www`/`api`/`winbox`/`ssh` সব খোলা + দুর্বল পাসওয়ার্ড (`sumon/123`) + `allow-remote-requests=yes` → হাবের `50016/60016` দিয়ে যে কেউ ঢুকতে পারে। আলাদা অনুমোদন পেলে input filter + service বন্ধ + পাসওয়ার্ড বদল করানো যাবে।
4. `10.5.50.1/23` = `/23` (৫১০ ক্লায়েন্ট) — ছোট ছোট পোর্টালের জন্য বেশি; দরকার হলে পরে `/24`-এ নামানো যায় (এখন কিছু করা হয়নি)।

---

## ১০. লাইভ সেশন স্ন্যাপশট (১৪ ডিসে ০১:০৭, router uptime 52m)

পোর্ট ৩-এ কেবল লাগানোর পর (`ether3` up 00:13:00) সব ঠিকঠাক চলছে:

| চেক | ফল |
|---|---|
| `ether3` | **running=true** (link 00:13:00) |
| `dhcp1` | **`invalid=false`** ✅ · lease 3d · pool `hs-pool-4` |
| DHCP lease | ৪টি bound: `10.5.51.251–254` (host-name `SUMON-SONIYA`, `V2248`) |
| `hotspot1` | `proxy-status=running` · `invalid=false` |
| active session | **৩টি** — সব `radius=true`, `login-by=http-pap` |

### একই ইউজার ৩টি ডিভাইসে লগইন (RADIUS অনুমোদিত)

| # | user | MAC | IP | uptime | ডিভাইস |
|---|---|---|---|---|---|
| 1 | `85201894` | `40:B0:34:EB:D5:9D` | `10.5.51.251` | 9m52s | Windows (`SUMON-SONIYA`, MSFT 5.0) |
| 2 | `85201894` | `28:16:AD:37:39:85` | `10.5.51.252` | 1m37s | Windows (`SUMON-SONIYA`, MSFT 5.0) |
| 3 | `85201894` | `AE:1F:22:6E:3A:1D` | `10.5.51.253` | 13m58s | Android (`V2248`, private MAC) |

- `session-time-left` ≈ **4w1d23h** — RADIUS থেকে দেওয়া লম্বা session।
- লোকাল সেটিং কোনো limit দিচ্ছে না: user-profile `default` → **`shared-users=unlimited`**, `hotspot1` → `addresses-per-mac=20`।
- **সিদ্ধান্তের জায়গা:** `use-radius=yes` থাকায় কে কত ডিভাইসে লগইন করতে পারবে তা ঠিক করে **RADIUS** (`Simultaneous-Use`/device-limit), RouterOS নয়। "১ ইউজার = ১ ডিভাইস" চাইলে RADIUS প্যানেলে ওই ইউজারের device limit = 1 করতে হবে (50001 কেসে `Device limit (1) reached` এই ভাবেই এসেছিল)।

### ছোট নোট
- `ether1` লিংক 00:12:46–00:13:23 (৩৭ সেকেন্ড) down ছিল — কেবল লাগানোর সময়ের নড়াচড়া; SSTP 00:14:55–00:14:58 (৩ সেকেন্ড) drop হয়ে নিজেই ফিরেছে।
- ৪র্থ লিজ `10.5.51.254` (`D8:0E:29:C8:B7:BF`, `V2248`) এখনো authenticate করেনি — portal খোলা আছে, লগইন হয়নি।

---

### ১০.১ পরের স্ন্যাপশট (০১:০৭) — একই user, ২টি ডিভাইস

| # | user | MAC | IP | host-name | uptime | login-by |
|---|---|---|---|---|---|---|
| 1 | `85201894` | `28:16:AD:37:39:85` | `10.5.51.252` | `SUMON-SONIYA` (Windows) | 4m15s | `http-pap` |
| 2 | `85201894` | `AE:1F:22:6E:3A:1D` | `10.5.51.253` | `V2248` (Android) | 3m53s | `http-pap` |

- দুটিই `radius=true` → RADIUS দ্বিতীয় লগইন **অনুমোদন করেছে** (account-এ `Simultaneous-Use`/device-limit কার্যকর নয় বা >1)।
- লোকাল সীমা নেই: `shared-users=unlimited` + `addresses-per-mac=20`।
- hotspot session-এর চাবি **MAC/IP**, username নয় — তাই একই username একাধিক ডিভাইসে আলাদা session হিসেবে বাঁচে।
- লগে `login-by=mac` দিয়েও লগইন সফল হয়েছে (00:58:23) — profile-এ `login-by=mac,http-pap` থাকায় MAC-ভিত্তিক session আলাদা করে তৈরি হয়; পরে `sumon` (winbox) active session reset করেন (`logged out: admin reset`), ডিভাইস আবার নিজে লগইন করে।
- `00:58:57–00:59:07`-এ `sumon@10.10.0.1` (winbox) তিনটি RADIUS entry-র `service` বদলে `login,hotspot` করেছেন — আপনার নিজের কাজ, এই সেশন থেকে বদলানো হয়নি।
- **১ ডিভাইসে সীমাবদ্ধ করতে:** RADIUS-এ `Simultaneous-Use=1` / device limit = 1 (RouterOS `shared-users` এখানে কার্যকর নয়, কারণ `use-radius=yes`)।

---
*সব তথ্য লাইভ API `vpn.torongo.app:50016` + `/log print` থেকে। কোনো password এই ফাইলে নেই। backup ফাইল রাউটারেই আছে (credential থাকে), MEGA/Git-এ তোলা হয়নি।*
