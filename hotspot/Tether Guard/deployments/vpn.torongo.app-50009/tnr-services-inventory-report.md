# `vpn.torongo.app:50009`-এ TNR-সম্পর্কিত যা যা আছে — পূর্ণ ইনভেন্টরি

- **Router:** `Mikroitk1-05b71e65-ddf5-449d-a86e-634cf0849557` · CCR1009-7G-1C-1S+ · RouterOS **7.24.6 long-term**
- **Uptime:** 2w3d · **সময়:** 2026-12-08 21:34 (Asia/Riyadh)
- **WAN:** `172.16.32.2/24` (private — ISP NAT-এর পিছনে) · Cloud DDNS: `e3220d55d270.sn.mynetname.net`
- **এই রিপোর্ট read-only — রাউটারে কিছুই বদলানো হয়নি।**

---

## ১. এক নজরে — ৩টি প্রধান TNR সিস্টেম

| # | সিস্টেম | কী দিয়ে | কী কাজ | অবস্থা |
|---|---|---|---|---|
| ১ | **TNR VPN / রিমোট অ্যাক্সেস** | `Torongo-VPN` — **SSTP client** → `vpn.torongo.app:443` | MikroTik-কে অনলাইন রাখা ও বাইরে থেকে অ্যাক্সেস দেওয়া ("Torongo Live Line") | ✅ **up** |
| ২ | **প্যানেল টানেল (SmartISP/TNRSoft)** | `TNRSOFT_Remote LT2P` — **L2TP client** → `server5.tnrsoft.com` | Billing panel API দিয়ে user sync + রাউটার নিয়ন্ত্রণ | ✅ **up** |
| ৩ | **TNRVoice VPN** | `TNRVoice` — **L2TP client** → `45.86.228.120` | WhatsApp / IMO / VoIP-এর ট্রাফিক টানেল করা | ✅ **up** |
| ৪ | **Telegram notification** | HotSpot user profile `TNR`-এর `on-login`/`on-logout` স্ক্রিপ্ট → `api.telegram.org` | প্রতি login/logout-এ Telegram গ্রুপে মেসেজ | ❌ **এখন কাজ করছে না** |

> **আপনার ধারণা সঠিক** — তিনটিই আলাদা জিনিস, এবং তিনটিই এই এক রাউটারে আছে। শুধু Telegram-টি "server" নয় — স্ক্রিপ্ট।

---

## ২. TNR VPN (রিমোট অ্যাক্সেস) — `Torongo-VPN`

### কনফিগ

| প্রপার্টি | মান |
|---|---|
| Interface | `Torongo-VPN` · type **sstp-out** |
| Comment | `Torongo Live Line` |
| Connect-to | **`vpn.torongo.app`** · port **443** |
| User | `Torongo-VPN-10136` |
| Tunnel IP | **`10.10.0.10`** ↔ remote `10.10.0.1` |
| Profile | `default-encryption` (MPPE) |
| add-default-route | `false` (শুধু ম্যানেজমেন্ট, পুরো ট্রাফিক নয়) |
| Status | ✅ **running** — last link up `2026-12-08 06:03:23` |

### প্রমাণ — এই রাউটারেই আমাদের কানেকশন এই টানেল দিয়েই আসছে

`/ip/service`-এ dynamic entry:

```
winbox  10.10.0.10 ← 10.10.0.1:56165
api     10.10.0.10 ← 10.10.0.1:52736
```

অর্থাৎ `vpn.torongo.app:50009` → VPN সার্ভারে forward → SSTP টানেল → `10.10.0.10` (এই রাউটার)-এর API/winbox। **আপনি যে "TNR VPN দিয়ে MikroTik access" বলেন — এটাই সেটি।**

### ⚠️ উল্লেখ্য

- `/ip/cloud` বলছে: **"Router is behind a NAT. Remote connection might not work."** — তাই DDNS (`e3220d55d270.sn.mynetname.net`) সরাসরি কাজ করবে না; অ্যাক্সেস শুধু SSTP টানেল-নির্ভর।
- SSTP server-এ `verify-server-certificate=false`, `certificate=none` — এনক্রিপশন আছে, কিন্তু সার্ভার যাচাই নেই (MITM-প্রবণ)।

---

## ৩. প্যানেল টানেল — `TNRSOFT_Remote LT2P` (SmartISP / TNRSoft)

| প্রপার্টি | মান |
|---|---|
| Interface | `TNRSOFT_Remote LT2P` · type **l2tp-out** |
| Connect-to | **`server5.tnrsoft.com`** (`149.104.94.69`) |
| User | `TNR8637019117` |
| Tunnel IP | **`10.255.9.24`** ↔ remote `10.255.0.1` |
| use-ipsec | **`false`** ⚠️ |
| Status | ✅ running — up `2026-12-08 05:04:06` |

### কেন এটা — প্রমাণ

- API user **`tnrsoftApi-hNj`** (full group) বারবার `10.255.0.1` থেকে login করে:
  ```
  21:30:01 | user tnrsoftApi-hNj logged in from 10.255.0.1 via api
  21:30:19 | user tnrsoftApi-hNj logged out from 10.255.0.1 via api
  ```
- এই টানেল দিয়েই panel লোকাল hotspot user sync করে (আগের রিপোর্ট: `local-users-return-report.md`)।

---

## ৪. TNRVoice — WhatsApp / IMO VoIP টানেল

### কনফিগ

| প্রপার্টি | মান |
|---|---|
| Interface | `TNRVoice` · type **l2tp-out** |
| Connect-to | **`45.86.228.120`** |
| User | `VPN111125-Gassala` |
| Tunnel IP | **`10.254.15.90`** ↔ remote `10.254.0.1` |
| Profile | `default` (**encryption নেই**) ⚠️ |
| use-ipsec | **`false`** ⚠️ |
| Status | ✅ running — up `2026-12-08 06:03:51` |

### রাউটিং — আলাদা টেবিল `VoiceRoute`

```
/ip route: 0.0.0.0/0  routing-table=VoiceRoute  gateway=TNRVoice
            distance=1  check-gateway=ping  ✅ active
```

মূল WAN route (`172.16.32.1`) অপরিবর্তিত — শুধু নিচের ট্রাফিক VPN-এ যায়।

### কোন ট্রাফিক VPN-এ যাচ্ছে (mangle, live counters)

| নিয়ম | পোর্ট / লিস্ট | ট্রাফিক | কিসের জন্য |
|---|---|---|---|
| `*75` TCP | `4244,5222,5223,5228,5242,50318,59234,3478,3479,5060,5061` | **10.45 GB** / 46.6M pkt | WhatsApp signaling + SIP |
| `*76` UDP | `3478,45395,50318,59234` | **367.99 GB** / 518.9M pkt | WhatsApp/IMO কল (STUN/Media) |
| `*35` | address-list **`IMO`** (৩৮ entry) | 45.6 MB / 208.9K pkt | IMO অ্যাপ |

**মোট ≈ 378 GB** VoIP ট্রাফিক এই L2TP টানেল দিয়ে গেছে (২ সপ্তাহে)।

### `IMO` address-list (৩৮ entry, বেশিরভাগ dynamic)

```
tunnel.imo.im, bstream.kzhi.tech, imo.im
তাছাড়া DNS থেকে auto-resolve: 5.150.15x.x, 38.90.96.x, 192.12.31.x,
104.36.224.x, 169.136.79.x, 202.168.105.6 …
```

### ⚠️ নোট

- **disabled ৬টি পুরনো mangle rule** আছে (`!IMO` + src/dst variant) — এরা এখন চলে না, কিন্তু config-এ পড়ে আছে।
- **NAT**: `srcnat masquerade out-interface=TNRVoice` আছে কিন্তু **0 packets** — কারণ তার আগেই `/ip/firewall/nat *1` (generic masquerade, out-interface নেই) সব ট্রাফিক ধরে নেয়। নিয়মটি অকার্যকর (ক্ষতিকর নয়, শুধু অপ্রয়োজনীয়)।
- **টানেল ডাউন হলে fallback নেই** — `VoiceRoute` টেবিলে একটিই route; `check-gateway=ping` fail করলে route inactive → marked প্যাকেট **drop** হবে, WAN-এ ফিরবে না। মানে TNRVoice ডাউন = WhatsApp/IMO কল বন্ধ।

---

## ৫. Telegram notification — `TNR` hotspot user profile

### কোথায় আছে

`/ip/hotspot/user/profile` → **`TNR`** profile-এর `on-login` (719 chars) ও `on-logout` (899 chars)।

```
:local botToken "<BOT TOKEN — hardcoded>"
:local chatId  "-5441638922"
:local msg ("HOTSPOT LOGIN | User: " . $user . " | IP: " . $address .
            " | MAC: " . $"mac-address" . " | Interface: " . $interface)
:local randomDelay [:rndnum from=1 to=5]
:delay ($randomDelay . "s")
/tool fetch url=("https://api.telegram.org/bot" . $botToken . "/sendMessage") \
     mode=https http-method=post keep-result=no
on-error={ :log warning "Telegram login notification failed" }
```

`on-logout`-এ অতিরিক্ত: `uptime-secs` ও `cause`।

### অবস্থা: ❌ **এখন কাজ করছে না**

- log-এ গত ~২.৫ ঘণ্টায় **৮৭টি** `Telegram login/logout notification failed`।
- **নেটওয়ার্ক ঠিক আছে** — probe:
  ```
  ping 8.8.8.8            → 3/3, 54 ms
  ping api.telegram.org   → 3/3, 80 ms
  DNS cache               → api.telegram.org = 149.154.166.110
  ```
- **কিন্তু `/tool fetch` নিজেই অচল:**
  ```
  fetch https://api.telegram.org/ → failure: maximum connection count reached
  fetch https://www.google.com/   → failure: maximum connection count reached
  fetch https://torongo.app/      → failure: maximum connection count reached
  ```

**অর্থ:** সমস্যা Telegram বা ইন্টারনেট নয় — **রাউটারের `/tool fetch` কানেকশন-স্লট শেষ হয়ে গেছে**। প্রতি login/logout-এ (দিনে শত শত) fetch চালু হয়ে আটকে থাকায় ১০০-স্লটের সীমা পূর্ণ; ফলে নতুন কোনো fetch-ই সফল হয় না। এটি একই কারণে আগের login-page inspection-ও ব্যর্থ হয়েছিল।

> এটা শুধু Telegram নয় — রাউটারের যেকোনো `/tool fetch`-নির্ভর কাজ (ভবিষ্যৎ webhook, script update, ইত্যাদি) এখন বন্ধ।

---

## ৬. বাকি TNR/অপারেশনাল জিনিস

### ৬.১ VPN client — মোট ৮টি interface (৩ up, ৫ disabled)

| Interface | Type | Connect-to | Status |
|---|---|---|---|
| `Torongo-VPN` | SSTP | vpn.torongo.app:443 | ✅ up |
| `TNRSOFT_Remote LT2P` | L2TP | server5.tnrsoft.com | ✅ up |
| `TNRVoice` | L2TP | 45.86.228.120 | ✅ up |
| `TNRSOFT_Remote_b_L2TP` | L2TP | server5.tnrsoft.com | ⛔ disabled |
| `l2tp-out1` | L2TP | server4.tnrsoft.com | ⛔ disabled |
| `TNRSOFT_Remote` | OVPN tcp/443 | server4.tnrsoft.com | ⛔ disabled |
| `sstp-out1` | SSTP 4433 | 167.172.160.95 | ⛔ disabled |
| `pptp-out1` | PPTP | server4.tnrsoft.com | ⛔ disabled |

### ৬.২ VPN server (inbound)

| Server | অবস্থা |
|---|---|
| **PPTP server** | ⚠️ **enabled** (কিন্তু `/ppp secret` = ০, PPP active = ০ → অব্যবহৃত, শুধু ঝুঁকি) |
| L2TP server | disabled |
| SSTP server | disabled |
| OVPN server | disabled |
| PPPoE / WireGuard | নেই |
| PPP AAA | `use-radius=false`, accounting=true, interim=none |

### ৬.৩ SmartISP (প্যানেল) সম্পর্কিত

| আইটেম | মান |
|---|---|
| Address-list **`SmartISP`** | **202 entry** — `tnrsoft.com`, `server1-5.tnrsoft.com`, `ispbill.com`, `ispbiller.com`, `muktowifi.com` (login/admin), bKash/Nagad/SSLCommerz/ব্যাংক পেমেন্ট গেটওয়ে, CDN |
| Walled-garden IP | `SmartISP` list → `accept` |
| Firewall | `hs-unauth` / `hs-unauth-to`-তে `SmartISP` → `return` (login ছাড়াই প্যানেল/পেমেন্ট সাইট খোলে) |
| API user | `tnrsoftApi-hNj` — **full group**, `address=any` |

**উদ্দেশ্য:** গ্রাহক login না করেও প্যানেলে ঢুকে রিচার্জ/পেমেন্ট করতে পারে — এটা ইচ্ছাকৃত ডিজাইন।

### ৬.৪ AP / OLT রিমোট অ্যাক্সেস — port-forward

| আইটেম | সংখ্যা |
|---|---|
| **Enabled** dst-nat | **৩৮টি** — port `20210–20276` → `192.168.12x.x:443` (AP/OLT web UI) |
| Disabled পুরনো | ২৮টি — `192.168.11.x / 22.x / 33.x / 44.x / 55.x` (ওই subnet-গুলো এখন নেই) |
| srcnat masquerade | ১৩টি — এর মধ্যে `10.101.0.0/21` **৩ বার**, `10.102.0.0/21` **২ বার + /23** (duplicate) |

উদাহরণ: `20210→foysal`, `20222→jahrani+hotel`, `20226→ap bansar`, `20263→olt jahrany`, `20273→olt server room`।

### ৬.৫ HotSpot ব্র্যান্ডিং / অন্যান্য

| আইটেম | মান |
|---|---|
| `dns-name` (৯ profile) | **`gassala.login`** |
| `html-directory` | `WI-FI.NET` |
| Walled garden | `*torongo.app:443` → allow |
| Address-list **`vpnX`** | ৮ entry (2021) — **কোনো rule-এ ব্যবহৃত নয়, dead config** |
| `Hotspot_Shared_User` | ৯ dynamic entry — TTL-based sharing detection |
| Tether Guard | ether1–ether6-এ `change-ttl set:1` + `ttl<63 → address-list` (১২ rule) |
| IP binding | ৬৪টি — ৫২টি `bypassed` (ক্যামেরা/TV/AP), ১২টি `undefined` |

---

## ৭. ঝুঁকি ও সতর্কতা

| # | বিষয় | ঝুঁকি | ব্যাখ্যা |
|---|---|---|---|
| ১ | **Telegram bot token hardcoded** | 🔴 উচ্চ | `TNR` profile-এ plain text; প্রতিটি config export/backup-এ থাকবে; যে কেউ bot দিয়ে গ্রুপে মেসেজ পাঠাতে/পড়তে পারে |
| ২ | **`/tool fetch` সম্পূর্ণ saturated** | 🔴 উচ্চ | Telegram notification বন্ধ; ভবিষ্যৎ যেকোনো fetch-ভিত্তিক ফিচার ভাঙবে |
| ৩ | `admin` + `tnrsoftApi-hNj` full group, `address=any` | 🔴 উচ্চ | টানেলের অপর প্রান্ত (panel/VPN server) compromised হলে সম্পূর্ণ রাউটার নিয়ন্ত্রণ |
| ৪ | L2TP টানেলে **IPsec নেই**, `TNRVoice` profile-এ **encryption নেই** | 🟡 মাঝারি | গ্রাহকের WhatsApp/IMO ট্রাফিক রাউটার→`45.86.228.120` পর্যন্ত এনক্রিপশন-হীন L2TP-তে |
| ৫ | **PPTP server enabled** (অব্যবহৃত) | 🟡 মাঝারি | পুরনো/দুর্বল প্রোটোকল অকারণে খোলা |
| ৬ | VoiceRoute-এ **fallback route নেই** | 🟡 মাঝারি | TNRVoice ডাউন হলে marked VoIP ট্রাফিক drop (WAN-এ ফিরবে না) |
| ৭ | ১৩ masquerade, ২৮ disabled NAT, ৬ disabled mangle, dead `vpnX` list | 🟢 নিম্ন | কনফিগ জটিল, ভুল rule-এর ঝুঁকি |
| ৮ | `verify-server-certificate=false` (SSTP) | 🟡 মাঝারি | MITM-এ credentials ফাঁস সম্ভব |
| ৯ | Telegram chat id `-5441638922` (গ্রুপ) | 🟢 নিম্ন–মাঝারি | গ্রুপের সব সদস্য গ্রাহকের MAC/IP/interface দেখে |

---

## ৮. করণীয় (অগ্রাধিকার অনুযায়ী)

| # | কাজ | কোথায় | কেন |
|---|---|---|---|
| ১ | **Telegram bot token rotate** + notification panel/billing server-এ সরানো | @BotFather + panel | token ফাঁস হয়েছে ধরে নিন; রাউটারে fetch আর ব্যবহার না করাই ভালো |
| ২ | রাউটারে রাখতে হলে: `on-login`-এ `:delay` বাদ, `fetch`-এ `duration=10` + failure backoff, এবং login-প্রতি notification নয় (batch) | `/ip hotspot user profile` | fetch slot যাতে না ভরে |
| ৩ | `TNRVoice`-তে `use-ipsec=yes` + secret | `/interface l2tp-client` | VoIP ট্রাফিক সুরক্ষিত |
| ৪ | `VoiceRoute`-এ fallback: `0.0.0.0/0 via 172.16.32.1 distance=2` | `/ip route` | VPN ডাউন হলে কল সম্পূর্ণ বন্ধ না হয় |
| ৫ | `admin` / `tnrsoftApi-hNj`-এর `address` সীমিত; API(8728)/winbox(8291) শুধু টানেল IP-তে | `/user`, `/ip service` | বাইরের অ্যাক্সেস বন্ধ |
| ৬ | **PPTP server disable**; ৫টি disabled tunnel, ২৮ disabled NAT, ৬ disabled mangle, `vpnX` list মুছে ফেলা | various | অপ্রয়োজনীয় ঝুঁকি/জটিলতা |
| ৭ | duplicate masquerade (10.101 ×৩, 10.102 ×২+/23) পরিষ্কার | `/ip firewall nat` | ভবিষ্যৎ ট্রাবলশুটিং সহজ |
| ৮ | TNRVoice-এর ৩৬৮ GB/২ সপ্তাহ ট্রাফিক হিসাব করা | billing/bandwidth | টানেলের খরচ ও capacity |

> এই রিপোর্টে **কিছুই প্রয়োগ করা হয়নি** — সব read-only পর্যবেক্ষণ।

---

## ৯. আপনার প্রশ্নের সরাসরি উত্তর

| প্রশ্ন | উত্তর |
|---|---|
| **TNR VPN যেটা দিয়ে MikroTik online/access?** | ✅ `Torongo-VPN` — **SSTP client** → `vpn.torongo.app:443`, IP `10.10.0.10` ↔ `10.10.0.1`, comment "Torongo Live Line"। আমাদের API কানেকশনও এই টানেল দিয়েই (`10.10.0.1` থেকে winbox/api)। |
| **প্যানেল/সিঙ্ক টানেল?** | ✅ `TNRSOFT_Remote LT2P` — L2TP → `server5.tnrsoft.com`, IP `10.255.9.24` ↔ `10.255.0.1`; `tnrsoftApi-hNj` এখান থেকেই API-তে ঢোকে। |
| **TNRVoice VPN (WhatsApp/IMO)?** | ✅ `TNRVoice` — L2TP → `45.86.228.120`, user `VPN111125-Gassala`, IP `10.254.15.90`; `VoiceRoute` টেবিল + mangle দিয়ে WhatsApp (5222/5223/5228/4244/3478…) ও IMO list টানেল করা; **৩৭৮ GB** ট্রাফিক। |
| **Telegram "server"?** | ❌ আলাদা server নেই — `TNR` hotspot profile-এর `on-login`/`on-logout` স্ক্রিপ্ট `api.telegram.org`-এ POST করে (bot token hardcoded, chat `-5441638922`)। |
| **Telegram notification যাচ্ছে?** | ❌ **না** — ৮৭টি failure; কারণ `/tool fetch`-এর slot শেষ (`maximum connection count reached`, google-ও fail)। |
| **রাউটারে আর কী TNR-সম্পর্কিত?** | SmartISP list (২০২ entry) + walled-garden bypass, ৩৮টি AP/OLT port-forward, ৮টি VPN client (৫টি disabled), PPTP server enabled, Tether-Guard TTL, `gassala.login`/`WI-FI.NET` ব্র্যান্ডিং, dead `vpnX` list। |
| **পরিবর্তন হয়েছে?** | **না — সম্পূর্ণ read-only।** |

> **এক লাইনে:** MikroTik-টি TNR-এর ৩টি টানেলের কেন্দ্র — `Torongo-VPN` (SSTP, রিমোট অ্যাক্সেস), `TNRSOFT_Remote LT2P` (L2TP, প্যানেল সিঙ্ক), `TNRVoice` (L2TP, WhatsApp/IMO); আর Telegram notification আসে `TNR` hotspot profile-এর স্ক্রিপ্ট থেকে — যা এখন `/tool fetch` saturation-এর কারণে বন্ধ।

---

## ১০. `Torongo-VPN` বন্ধ করলে TNRVoice-এ প্রভাব পড়বে কি?

**সংক্ষেপে: না — TNRVoice সম্পূর্ণ আলাদা।** শুধু **ম্যানেজমেন্ট অ্যাক্সেস** হারাবেন।

### নির্ভরতা যাচাই (কনফিগ-স্তরে)

| যাচাই | ফল |
|---|---|
| `/ip route`-এ `Torongo-VPN` | মাত্র একটি connected route — `10.10.0.1/32` (নিজের টানেল IP) |
| `add-default-route` | **`false`** — কোনো ট্রাফিক এই টানেলে যায় না |
| `/ip firewall mangle`-এ `Torongo-VPN` | ❌ নেই (শুধু ether1–6 TTL + port/IMO rules) |
| `/ip firewall nat`-এ `Torongo-VPN` | ❌ নেই (`out-interface` শুধু `TNRVoice`) |
| `VoiceRoute` টেবিল | gateway = **`TNRVoice`**, `check-gateway=ping` — SSTP-এর সাথে সম্পর্ক নেই |
| সার্ভার | `vpn.torongo.app` = `38.60.235.19`; TNRVoice = `45.86.228.120` — **আলাদা হোস্ট** |
| রেডিয়াস | `188.42.81.135` — WAN দিয়ে সরাসরি, টানেল-নিরপেক্ষ |

### কী প্রভাবিত হবে না ✅

- **TNRVoice / WhatsApp / IMO / VoIP** — আলাদা L2TP টানেল, আলাদা routing table, আলাদা mangle; কিছুই বদলাবে না
- HotSpot login, RADIUS auth/accounting, mac-cookie, panel sync (`10.255.x`), DNS/hotspot page
- TTL guard, ৩৮টি AP/OLT port-forward, ৩৬৮ GB VoIP ট্রাফিকের পথ

### কী হারাবেন ⚠️

- `10.10.0.10`-এ রিমোট winbox/API অ্যাক্সেস — **এই সেশনটিই সাথে সাথে কেটে যাবে**
- `vpn.torongo.app:50009` দিয়ে বাইরে থেকে আর ঢোকা যাবে না (রাউটার ISP NAT-এর পিছনে)

### রিকভারি পথ (গুরুত্বপূর্ণ)

1. **প্যানেল টানেল** — `TNRSOFT_Remote LT2P` (`10.255.0.1`) দিয়ে `tnrsoftApi-hNj` (full group) API login করতে পারে → panel থেকে আবার enable করা সম্ভব
2. **অনসাইট** — সরাসরি ether7-WAN/লোকাল থেকে winbox
3. ⛔ `/ip cloud` DDNS কাজ করবে না ("behind NAT"), তাই শুধু ওই নামের উপর ভরসা করবেন না

### নিরাপদ পদ্ধতি (করলে)

```
# remove নয় — শুধু disable (কনফিগ থেকে মুছবেন না)
/interface sstp-client disable [find name="Torongo-VPN"]
```

> disable করার আগে নিশ্চিত করুন panel/onsite পথ কাজ করছে; না হলে রাউটার থেকে নিজেই লক-আউট হওয়ার ঝুঁকি আছে।
