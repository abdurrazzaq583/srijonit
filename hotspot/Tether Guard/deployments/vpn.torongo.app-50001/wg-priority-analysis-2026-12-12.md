# `vpn.torongo.app:50001` — `wg-torongo` কে first priority করার আগে যাচাই (2026-12-12)

> **এই রিপোর্ট read-only।** এই রাউটারে **কোনো config change করা হয়নি**। সব তথ্য লাইভ RouterOS API snapshot (interface/route/NAT/filter/hotspot/NTP + ping/fetch টেস্ট) থেকে। Credential কোথাও লেখা নেই।

- **Router:** `RB450G` · RouterOS **7.24 (stable)** · MIPSBE · RAM 256 MB (free ~228 MB) · CPU 8%
- **Uptime:** 10h 15m
- **Router clock:** **2026-11-20 03:04** — আসল তারিখ 2026-12-12, অর্থাৎ **প্রায় ২৩ দিন পিছিয়ে**; NTP `enabled=false`
- **WAN:** `ether5` → DHCP `192.168.0.118/24`, gw `192.168.0.1` (public IP CGNAT পুল: `103.187.68.249` / `.224`, বদলায়)
- **অন্য লিংক:** `pppoe-123` (up, `10.50.50.1/32`), `ether1` DHCP client **stopped/invalid** (পোর্ট ডাউন)
- **Torongo-VPN (SSTP):** up `10.10.0.2/32` ↔ `10.10.0.1` — **কাজ করছে** (ping 0% loss, 7–42 ms)
- **wg-torongo (WireGuard):** up `10.20.0.2/32` ↔ `wg.torongo.app:51820`, `allowed-address=0.0.0.0/0`, keepalive 25s
- **Hotspot:** `server2` on `ether3` (`10.20.20.1/24`), profile `Hotspot1`, `keepalive=none`, `idle=none`, `addresses-per-mac=2`
- **Active session:** মাত্র **১টি** — `123456` @ `10.20.20.250` (এটাই আমাদের টেস্ট ল্যাপটপ, `http-pap`, ১৩ মিনিট)

---

## ১. এক লাইনে উত্তর

**এখনই `wg-torongo` কে first priority করলে সব hotspot ইউজারের ইন্টারনেট বন্ধ হয়ে যাবে — কারণ টানেলটা একমুখী: রাউটার এর ভেতর দিয়ে ৭৩.৮ MB / ১,১২,৬৩৫ প্যাকেট পাঠিয়েছে, ফেরত পেয়েছে মাত্র ৪.৬ KB / ১২৫ প্যাকেট (০.০০৬%)।** টানেলের ভেতর দিয়ে `8.8.8.8`/`1.1.1.1`-এ ping **১০০% loss**। অর্থাৎ handshake হয়, কিন্তু ডেটা ফেরত আসে না — সমস্যা **Torongo-র WG সার্ভার সাইডে** (NAT/forwarding/AllowedIPs), এই রাউটারে নয়।

---

## ২. প্রমাণ (সংখ্যায়)

| টেস্ট | ফল |
|---|---|
| WG peer handshake | `last-handshake = 56s–1m51s` — **session জীবিত** |
| WG **শুধু ৬৭ সেকেন্ডে** | tx **+9,780 B / +76 pkt**, rx **+284 B / +7 pkt** |
| WG মোট (uptime 10h) | tx **73,852,284 B / 112,635 pkt** · rx **4,660 B / 125 pkt** |
| `ping 8.8.8.8` **interface=wg-torongo** | **6/6 timeout (100%)** |
| `ping 1.1.1.1` **interface=wg-torongo** | **4/4 timeout (100%)** |
| `ping 10.20.0.1` (tunnel-এর ওপাশ) | **4/4 timeout** |
| `ping 10.10.0.1` (SSTP Torongo-VPN) | **0% loss**, 7–42 ms ✅ |
| `ping 8.8.8.8` (normal routing) | 1/4 reply (25%) |
| `ping 8.8.8.8 src=192.168.0.118` | 8/8 timeout |
| `/tool fetch http://api.ipify.org` | **কাজ করে**, public IP `103.187.68.249` → ISP পথে ইন্টারনেট আছে |
| NAT `out-interface=wg-torongo` | **0 packets / 0 bytes** |

**ব্যাখ্যা:** handshake প্যাকেট (ping-এর মত ছোট) যাওয়া-আসা করছে, কিন্তু টানেলের ভেতর দিয়ে বাইরের ইন্টারনেটে যাওয়া ডেটার কোনো উত্তর ফিরছে না। তাই টানেলটি এখন **black hole**।

---

## ৩. দ্বিতীয় সমস্যা — ডুপ্লিকেট default route (এখনই ক্ষতি করছে)

```
0.0.0.0/0  gateway=192.168.0.1   distance=1  active=true   (ISP, dynamic)
0.0.0.0/0  gateway=wg-torongo    distance=1  active=true   (static)
```

দুটি একই distance-এর default route = **ECMP** (per-connection hash)। মানে কিছু কানেকশনের ট্রাফিক মৃত WG টানেলে যাচ্ছে → ওই কানেকশনগুলো কেন “no internet”, আর পরেরবার আবার ঠিক — **এটাই এই রাউটারের ঢিলেঢালা “no internet” সমস্যার সরাসরি কারণ**।

> কারণেই ৬৭ সেকেন্ডে টানেলে ৭৬টি প্যাকেট গেছে — সেটা আমাদের ল্যাপটপের কিছু কানেকশন, যেগুলো ফেরত পায়নি।

---

## ৪. কেন এখনই করা যাবে না

1. **সব ইউজার নেটহীন** — WG ডেটা ফেরত দেয় না।
2. **Lockout ঝুঁকি:** আমাদের API কানেকশন `38.60.235.19:50001`-এ আসে ISP দিয়ে। default route WG-তে গেলে **এই কানেকশনের reply-ও** WG দিয়ে যাবে → সংযোগ ছিঁড়ে যাবে → **দূর থেকে আর ঢোকা যাবে না**, revert-ও করা যাবে না।
3. টানেল `running=true` থাকে handshake থাকলেই — তাই RouterOS নিজে থেকে “down” ধরে fallback করবে না; আলাদা failover (netwatch) দরকার।

---

## ৫. সমাধানের ক্রম (এটাই সঠিক পথ)

### ধাপ ০ — Torongo প্ল্যাটফর্ম (তাদের কাজ)
WG সার্ভারে এই রাউটারের peer-এর জন্য:
- `AllowedIPs = 10.20.0.2/32` (শুধু এই IP)
- সার্ভারে **NAT/masquerade + IP forwarding** চালু (ক্লায়েন্টের ট্রাফিক ইন্টারনেটে যাবে)
- ফিরতি রুট: `10.20.0.2` → peer

**যাচাই (এই রাউটার থেকে, read-only):**
```rsc
/ping 10.20.0.1 count=5
/ping 8.8.8.8 count=5 interface=wg-torongo
```
দুটোই ০% loss হলে টানেল প্রস্তুত। **এখন পর্যন্ত ১০০% loss।**

### ধাপ ১ — শুধু hotspot ইউজারকে WG দিয়ে পাঠানো (platform ঠিক হওয়ার পর)

> নোট: পুরো রাউটারের default route বদলাব না — শুধু hotspot subnet (`10.20.20.0/24`) আলাদা routing table-এ যাবে। এতে ম্যানেজমেন্ট/API কানেকশন ISP-তেই থাকবে → lockout হবে না।

```rsc
# ১) আলাদা routing table
/routing table add name=wg-first fib

# ২) সেই table-এ WG আগে, ISP ব্যাকআপ (distance ৫)
/ip route add dst-address=0.0.0.0/0 gateway=wg-torongo routing-table=wg-first distance=1 comment="wg primary"
/ip route add dst-address=0.0.0.0/0 gateway=192.168.0.1 routing-table=wg-first distance=5 comment="ISP fallback"

# ৩) শুধু hotspot subnet-কে সেই table-এ পাঠানো
/routing rule add src-address=10.20.20.0/24 action=lookup table=wg-first comment="hotspot via WG first"

# ৪) WG মরে গেলে অটো-ফেলওভার (নাহলে routing table ব্যাকআপে নামবে না)
/tool netwatch add host=10.20.0.1 type=icmp interval=10s comment="WG health" \
  down-script="/ip route disable [find comment=\"wg primary\"]" \
  up-script="/ip route enable [find where comment=\"wg primary\"]"
```

### ধাপ ২ — ডুপ্লিকেট default route ঠিক করা (এখনই করা উচিত, ঝুঁকি শূন্য)
```rsc
# WG-এর global default route সরিয়ে দাও (hotspot policy আলাদা table-এ চলবে)
/ip route remove [find dst-address=0.0.0.0/0 gateway=wg-torongo]
```
এটা করলে ECMP-জনিত random “no internet” **এখনই কমে যাবে**, আর API/manage path অটুট থাকবে।

---

## ৬. এই ডেমো রাউটারে অন্য যা চোখে পড়ল

| বিষয় | অবস্থা | মন্তব্য |
|---|---|---|
| Clock | ২৩ দিন পিছিয়ে (2026-11-20) | session/cookie expiry, log time, TLS সব এলোমেলো করে |
| NTP | `enabled=false`, server খালি | চালু করা দরকার |
| `http-cookie-lifetime` | **`0s`** | cookie সংরক্ষিত হয় না → প্রতিবার login চায় |
| `install-hotspot-queue` | `false` | কোনো bandwidth limit নেই |
| User profile | `tp_100M_500M`, `tp_50M_50M`, `default` | প্যাকেজ নাম থাকলেও enforcement বন্ধ |
| NAT | পুরোনো `10.5.50.0/24`, `10.10.10.0/24`, `10.50.50.0/24` masquerade (সব ০ packet), generic masquerade `*1` | পরিষ্কার করা দরকার |
| `ether1` DHCP client | `stopped`, `invalid` | অপ্রয়োজনীয় |
| `Torongo-VPN` (SSTP) | কাজ করছে, `link-downs=2` | **এটাই এখন Torongo-র সাথে একমাত্র সুস্থ টানেল** |
| `addresses-per-mac` | `2` | ঠিক আছে |

---

## ৭. তোমার সিদ্ধান্ত দরকার

| অপশন | কী হবে | ঝুঁকি |
|---|---|---|
| **A (সুপারিশ)** | Torongo-কে WG সার্ভার ঠিক করতে বলো; ঠিক হলে ধাপ ১ প্রয়োগ করব | শূন্য |
| **B** | এখনই global default WG-তে দিই | **সব ইউজার অফলাইন + রাউটার lockout** |
| **C (মাঝপথ)** | এখন শুধু ধাপ ২ (ডুপ্লিকেট default সরানো) — স্থিতিশীলতা বাড়বে | খুব কম, revert সহজ |

আমি A অথবা C-র জন্য প্রস্তুত; B আমি সুপারিশ করছি না।

---

## ৮. সীমাবদ্ধতা

- ICMP অনেক ISP-তে rate-limited/blocked, তাই “ping fail” একা প্রমাণ নয় — কিন্তু এখানে **WG-এর rx/tx কাউন্টারের ১:১৭,০০০ অনুপাত** + `interface=wg-torongo` ping ১০০% loss + SSTP পথে ০% loss — তিনটি মিলে সিদ্ধান্ত পরিষ্কার।
- RouterOS 7.24-এ WG peer rx/tx কাউন্টার কখনো কখনো দেরিতে আপডেট হয়; তাই ৬৭ সেকেন্ডের delta মেপে যাচাই করা হয়েছে (tx +76 pkt vs rx +7 pkt)।
- প্ল্যাটফর্ম সাইডের WG কনফিগ আমরা দেখতে পাই না — ধাপ ০ Torongo টিমকে দিতে হবে।

---

## ৯. ফাইল

- **তৈরি:** `hotspot\Tether Guard\deployments\vpn.torongo.app-50001\wg-priority-analysis-2026-12-12.md` (এই রিপোর্ট)
- **Temp (MEGA-র বাইরে):** `C:\Users\HJ\AppData\Local\Temp\opencode\r6-read1..4.txt`, `r6-m1.json`, `r6-m2.json`
