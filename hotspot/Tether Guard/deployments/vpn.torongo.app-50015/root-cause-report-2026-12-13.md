# Slot 50015 — সম্পূর্ণ রিপোর্ট: কী সমস্যা ছিল, কেন কাজ করছিল না, কী করে ঠিক হলো

তারিখ: 2026-12-13 · ধরন: root-cause + applied fix রিপোর্ট
Hub: `38.60.235.19` (`vpn.torongo.app`) · identity **`Torongo-Core-VPN`** · CHR 7.25.3
ডিভাইস: **`MikroTik`** · RB2011UiAS · ROS 7.25.3 · MAC `DC:2C:6E:C5:D3:1A` · WAN `192.168.0.116/24`
SSTP user: `abbasabbas` · hub-এ বরাদ্দ `10.10.0.16` · ডিভাইসে বাস্তবে `192.168.89.1`

---

## ০. এক নজরে (TL;DR)

| প্রশ্ন | উত্তর |
|---|---|
| সমস্যা ছিল কোথায়? | **Hub-এর NAT-এ নয়, ডিভাইসের tunnel IP-তে + hub-এ অনুপস্থিত দুটি srcnat rule-এ** |
| কেন timeout? | relay প্যাকেট পাঠাচ্ছিল `10.10.0.16`-তে, ডিভাইসের নিজের IP ছিল `192.168.89.1` → ডিভাইস **drop** করছিল → reply নেই |
| দ্বিতীয় কারণ? | ডিভাইস reply পাঠাচ্ছিল তার **ISP default route** দিয়ে, tunnel দিয়ে নয় → বাইরের SYN-এর উত্তর ফিরত আসত না |
| কী করেছি? | ১টি route + ৩টি NAT `to-addresses` পরিবর্তন + ২টি নতুন srcnat masquerade |
| এখন অবস্থা? | `60015` (Winbox), `50015` (API), `30015` (Web) — **তিনটাই OPEN** |
| স্থায়ী? | **না — এটা bridge**; ডিভাইস-সাইড profile ঠিক করলে স্থায়ী হবে |

---

## ১. শুরুর উপসর্গ — যা দেখা যাচ্ছিল

```
38.60.235.19:50015  → timeout (RST নয়, চুপচাপ timeout)
38.60.235.19:60015  → timeout
38.60.235.19:30015  → timeout

অথচ পাশের স্লটগুলো ঠিক:
38.60.235.19:30014 / 30016 / 50014 / 50016 / 60014 / 60016 → OPEN
```

**গুরুত্বপূর্ণ ইঙ্গিত:** RST আসে না, শুধু timeout — মানে firewall-এ drop নেই; relay rule আছে, কিন্তু **ভেতরের টার্গেট সাড়া দিচ্ছে না**।

---

## ২. ধাপে ধাপে যাচাই — কোথায় ভাঙা, কোথায় নয়

### ২.১ DNS ঠিক আছে (সন্দেহ বাদ)

ডিভাইসে `/ping vpn.torongo.app count=3`:

```
SEQ HOST            SIZE TTL TIME
  0 38.60.235.19      56  47 349ms998us
  1 38.60.235.19      56  47 321ms516us
  2 38.60.235.19      56  47 276ms595us
sent=3 received=3 packet-loss=0%
```

⇒ নাম ঠিকঠাক `38.60.235.19`-তেই যাচ্ছে, 276–350 ms (Riyadh→Dhaka) স্বাভাবিক। **DNS বা `connect-to` ভুল ছিল না।**

### ২.২ একই সেশন নিশ্চিত (counter মিল)

| | hub `<sstp-abbasabbas>` | ডিভাইস `Torongo-VPN` |
|---|---|---|
| পাঠিয়েছে | rx 39,551 B / 220 pkt | tx 33,341 B / 185 pkt |
| পেয়েছে | tx 3,706 B / 75 pkt | rx 3,478 B / 72 pkt |

⇒ ডিভাইস সত্যিই **এই hub-এই** connected, অন্য সার্ভারে নয়।

### ২.৩ Tunnel ভেতরে ICMP পরীক্ষা — এখানে ব্যাপারটা ফাঁস

```
hub → /ping 10.10.0.16   → 100% loss (4/4 timeout)   ← অভিযুক্ত স্লট
hub → /ping 10.10.0.15   → 0% loss, 3–4 ms           ← control (স্লট 14/16)
```

Conntrack:
```
protocol=icmp  src=10.10.0.1  dst=10.10.0.16
orig-packets=4   repl-packets=0   seen-reply=false
```

⇒ প্যাকেট tunnel-এ ঢুকছে, **উত্তর আসছে না**।

### ২.৪ ডিভাইস নিজে কী বলছে

ডিভাইসের `/ip address print`:

```
address=192.168.0.116/24  network=192.168.0.0   interface=ether1
address=192.168.89.1/32   network=10.10.0.1     interface=Torongo-VPN
```

Hub-এর `/ppp/active`:

```
name=abbasabbas  address=10.10.0.16  caller-id=37.224.164.125  uptime=51m  encoding=AES256-CBC
```

⇒ **দুটি আলাদা IP, একই সেশন।** এটাই মূল ফাটল।

### ২.৫ প্রমাণ — `192.168.89.1` সত্যিই ব্যবহৃত হচ্ছে

Hub-এর conntrack-এ live entry:

```
protocol=udp  src-address=192.168.89.1  src-port=5678
dst-address=255.255.255.255  dst-port=5678  orig-bytes=179
```

`5678/udp` = MikroTik **MNDP** (Neighbor Discovery) broadcast।
⇒ ডিভাইস tunnel-এ **`192.168.89.1` source দিয়ে** প্যাকেট পাঠাচ্ছে।
আর ডিভাইসের ৩৩ KB "ট্রাফিক"-এর প্রায় পুরোটাই এই 179-byte broadcast (× ~186) — অর্থাৎ কাজের কিছুই যাচ্চে-আসছে না।

### ২.৬ Hub কোথাও `192.168.89.1` দেয় না (প্রমাণ)

```
/ppp/profile torongo-vpn-profile : local-address=10.10.0.1  remote-address=torongo-vpn-pool
/ppp/secret  abbasabbas          : remote-address=10.10.0.16
/ip/pool     : 10.10.0.2-254 · 172.16.30.102-253 · 10.20.0.10-250
/ip/route    : কোনো 192.168.89.0/24 নেই
```

⇒ address-টি **ডিভাইস-সাইড থেকেই** আসছে — সম্ভবত ডিভাইসের `default-encryption` profile-এ `remote-address=192.168.89.1` বসানো আছে (এখনো যাচাই বাকি, কারণ ওই ডিভাইসে আমার ঢোকার পথ ছিল না)।

---

## ৩. কেন কাজ করছিল না — সম্পূর্ণ চেইন

```
বাইরের ক্লায়েন্ট → 38.60.235.19:60015
   ↓ dstnat  (to-addresses=10.10.0.16, to-ports=8291)   ← rule ঠিকই ছিল
hub → tunnel → 10.10.0.16
   ↓ ডিভাইস পায়
ডিভাইস: "10.10.0.16 আমার IP নয় (আমার IP 192.168.89.1)" → প্যাকেট ফেলে দেয়
   ↓
কোনো reply নেই → ক্লায়েন্টে timeout
```

অর্থাৎ **relay ভাঙা ছিল না, পোর্ট বন্ধ ছিল না, firewall drop করছিল না** — শুধু ঠিকানা মিলছিল না।

---

## ৪. দ্বিতীয় লুকানো সমস্যা — যা প্রথম fix-এর পরেও ছিল

প্রথমে `to-addresses` ঘুরিয়ে `192.168.89.1` করা হলো, route যোগ করা হলো, এই স্লটের নিজস্ব masquerade-ও যোগ করা হলো (`slot15 tunnel NAT`)। **তারপরও তিন পোর্ট timeout।**

Conntrack দেখাল:

```
dstnat 60015 → to-addresses=192.168.89.1   packets=69   ← SYN ঢুকছে
কিন্তু repl-packets = 0                                     ← উত্তর নেই
```

কারণ খুঁজে বের করা হলো:

- SYN এসেছিল `38.60.235.19` (public IP) থেকে।
- ডিভাইসের default route = `192.168.0.1` (তার ISP)।
- তাই ডিভাইস উত্তর পাঠিয়েছিল **ইন্টারনেটে**, tunnel-এ নয় → প্যাকেট হারিয়ে যায়।

কিন্তু `ping 192.168.89.1` কাজ করছিল — কারণ ping-এর source ছিল `10.10.0.1`, যা ডিভাইসের কাছে **connected route**, তাই উত্তর tunnel দিয়েই ফিরত।

সমাধান: relay থেকে যাওয়া প্যাকেটের source জোর করে `10.10.0.1` বানানো —

```ros
/ip firewall nat add chain=srcnat action=masquerade dst-address=192.168.89.1 comment="slot15 relay srcmasq"
```

এই rule-এ প্রথমেই `8 packets / 416 bytes` counter বাড়ল, আর **সাথে সাথেই তিনটাই OPEN**।

---

## ৫. তৃতীয় সমস্যা — tunnel flapping

Hub log:

```
19:22:22 logged out → 19:22:27 logged in, 10.10.0.16
19:27:58 logged out → 19:28:48 logged in, 10.10.0.16
19:46:49 logged out → 20:15:21 logged in, 10.10.0.16
20:21:26 logged out → 20:22:25 logged in, 10.10.0.16
```

প্রতি **৫–৩০ মিনিটে** disconnect, `last-disconnect-reason=peer-request`।

**সবচেয়ে সম্ভাব্য কারণ:** একই secret (`abbasabbas`) দ্বিতীয় কোনো ডিভাইস/PC থেকে dial করছে → প্রথমটি kick হচ্ছে। MikroTik-এ একই secret-এ দ্বিতীয় login হলে প্রথম সেশন ছিটকে যায় — হুবহু এই প্যাটার্ন।

**কেন জরুরি:** আমার fix ডিভাইসের বর্তমান IP (`192.168.89.1`)-এর উপর নির্ভরশীল। IP বদলালে mapping ভাঙবে। তাই flapping বন্ধ করা দরকার।

---

## ৬. চতুর্থ সমস্যা — নিরাপত্তা

- `8291` (Winbox), `8728` (API), `80` (Web) — এখন **পুরো ইন্টারনেটে খোলা**।
- API user `123`-এর password অত্যন্ত দুর্বল (আমি এই credential দিয়েই ঢুকতে পেরেছি)।
- পোর্ট যখন সারা বিশ্ব থেকে খোলা, তখন brute-force আক্রমণ অবশ্যম্ভাবী।

---

## ৭. যা প্রয়োগ করা হয়েছে (user অনুমোদিত)

**Backup (আগে):**

```
/system backup save name=pre-slot15-fix-2026-12-13   → 212,096 B
/export              file=pre-slot15-fix-2026-12-13   →  60,746 B
```

**৬টি change:**

```ros
# ১) ডিভাইসের আসল IP-এ route (নতুন)
/ip route add dst-address=192.168.89.1/32 gateway=10.10.0.16 comment="slot15"

# ২–৪) তিনটি relay-এর লক্ষ্যবস্তু ঘোরানো: 10.10.0.16 → 192.168.89.1
/ip firewall nat set [find comment="TRG-API-abbasabbas"] to-addresses=192.168.89.1
/ip firewall nat set [find comment="TRG-WB-abbasabbas"]  to-addresses=192.168.89.1
/ip firewall nat set [find comment="TRG-WEB-abbasabbas"] to-addresses=192.168.89.1

# ৫) এই স্লটের নিজস্ব tunnel NAT (আগে ছিল না — অন্য স্লটে আছে)
/ip firewall nat add chain=srcnat action=masquerade src-address=192.168.89.1 comment="slot15 tunnel NAT"

# ৬) return-path ঠিক করার মূল লাইন
/ip firewall nat add chain=srcnat action=masquerade dst-address=192.168.89.1 comment="slot15 relay srcmasq"
```

কিছুই **ডিলিট করা হয়নি** — শুধু ৩টি `to-addresses` বদল + ৩টি নতুন rule।

---

## ৮. ফলাফল — প্রমাণসহ

### ৮.১ পোর্ট স্ক্যান

| পোর্ট | আগে | এখন |
|---|---|---|
| `50015` (API 8728) | timeout (6051 ms) | **OPEN (553 ms)** |
| `60015` (Winbox 8291) | timeout (6016 ms) | **OPEN (891 ms)** |
| `30015` (Web 80) | timeout (6010 ms) | **OPEN (1195 ms)** |

### ৮.২ API দিয়ে ভেতরে ঢুকে যাচাই — `38.60.235.19:50015`

```
/system identity   → name=MikroTik
/system resource   → version=7.25.3   board-name=RB2011UiAS   uptime=1h3m28s
/ip address        → 192.168.0.116/24 (ether1) · 192.168.89.1/32 (Torongo-VPN)
FAILED_JOBS=0
```

### ৮.৩ Web যাচাই — `http://38.60.235.19:30015/`

```
status: 200
content: RouterOS web UI detected
```

### ৮.৪ Counter

```
dstnat 60015 → to-addresses=192.168.89.1   packets=75   bytes=3900
dstnat 50015 → to-addresses=192.168.89.1   packets=8    bytes=412
dstnat 30015 → to-addresses=192.168.89.1   packets=5    bytes=260
srcnat "slot15 relay srcmasq" (dst 192.168.89.1)  packets=8  bytes=416   ← reply path
```

⇒ **Winbox + API + Web — তিনটাই ছুটছে।**

---

## ৯. কেন এই fix "bridge" — স্থায়ী সমাধান কোথায়

মূল অস্বাভাবিকতা রয়ে গেছে: ডিভাইস `10.10.0.16` নেয় না, নিজে `192.168.89.1` বসায়।

**স্থায়ী সমাধান (ডিভাইস-সাইড):**

```ros
/ppp/profile print                                  # default-encryption-এ remote-address দেখুন
/ppp/profile set default-encryption remote-address="" local-address=""
/interface sstp-client disable [find where name="Torongo-VPN"]
/interface sstp-client enable  [find where name="Torongo-VPN"]
```

এরপর `/ip address print`-এ `10.10.0.16` এলে hub-এর ৬টি rule-ই অপ্রয়োজনীয় — rollback করলেও চলবে।

**একই সময়ে করা উচিত:**
- flapping বন্ধ করা (দ্বিতীয় `abbasabbas` login কোথায় হচ্ছে খুঁজুন)
- `123`-এর password বদলানো + `/ip service`-এ address restriction

---

## ১০. Rollback (সম্পূর্ণ)

```ros
/ip/route/remove [find comment="slot15"]
/ip/firewall/nat/remove [find comment="slot15 tunnel NAT"]
/ip/firewall/nat/remove [find comment="slot15 relay srcmasq"]
/ip/firewall/nat/set [find comment="TRG-API-abbasabbas"] to-addresses=10.10.0.16
/ip/firewall/nat/set [find comment="TRG-WB-abbasabbas"]  to-addresses=10.10.0.16
/ip/firewall/nat/set [find comment="TRG-WEB-abbasabbas"] to-addresses=10.10.0.16
```

সম্পূর্ণ পূর্বাবস্থা: `/system backup load name=pre-slot15-fix-2026-12-13`

---

## ১১. নোট

- কোনো password/credential এই ফাইলে নেই। (hub-এর backup `.backup`/`.rsc` রাউটারেই রাখা, MEGA/Git-এ নয়।)
- `wifinet-10036` / `TNRVoice` স্পর্শ করা হয়নি; অন্য কোনো স্লট/সার্ভিস অপরিবর্তিত।
- সহায়ক ফাইল: `hub-side-proof-2026-12-13.md` (diagnosis), `fix-applied-2026-12-13.md` (change log), `device-verified-2026-12-13.md` (ডিভাইসের live config), `relay-timeout-2026-12-13.md` (পোর্ট তুলনা)।
