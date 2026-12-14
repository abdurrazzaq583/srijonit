# AlaminWifi (slot 18 · `50018`) — SSTP connected, কিন্তু global API/Winbox login হচ্ছে না

- **তারিখ:** 2026-12-14 (hub log UTC 08:xx = ঢাকা 14:xx)
- **Hub:** `38.60.235.19` = `vpn.torongo.app` · identity **`Torongo-Core-VPN`** · CHR x86_64 · RouterOS **7.25.3** · uptime 2d 9h
- **ক্লায়েন্ট:** SSTP user **`Alaminwifi`** → tunnel IP (hub দেয়) **`10.10.0.19`** · caller-id `103.130.174.119` · ক্লায়েন্টের নিজের বসানো IP (মাপা) **`10.0.0.1`**
- **ধরন:** read-only তদন্ত + **hub-side workaround APPLIED** (ইউজারের অনুমোদন: “Hub workaround apply করো (Recommended)”)

---

## ১. এক নজরে

| প্রশ্ন | উত্তর |
|---|---|
| হাবে সমস্যা (৫০০১৬-এর মতো duplicate NAT) কি? | **না** — slot 18-এর ৩টি rule-ই unique; packets counter বাড়ছে |
| হাব→ক্লায়েন্ট forwarding কাজ করছে? | **হ্যাঁ** — অন্য ক্লায়েন্ট (`10.10.0.3`) হাব থেকে HTTP 200 পাচ্ছে, ১ hop |
| তাহলে সমস্যা কোথায় ছিল? | **ক্লায়েন্ট রাউটার হাবের দেওয়া IP `10.10.0.19` ব্যবহার করছে না** — ঠিক **৫০০১৫-এর মতোই** (ক্লায়েন্টের PPP profile-এ fixed address) |
| এখন কী অবস্থা? | Hub-side workaround apply করা হয়েছে; public relay ports **CONNECTED** + Web **HTTP 200** verify হয়েছে |

> সংক্ষেপে: **হাব সুস্থ** ছিল; ক্লায়েন্ট তার tunnel IP-টাই নেয়নি (`10.0.0.1` বসিয়েছে), তাই হাবের SYN `10.10.0.19`-এ পৌঁছে ক্লায়েন্টের WAN-এর দিকে forward হয়ে হারিয়ে যাচ্ছিল। 50015-স্টাইল workaround apply করে relay ফিরিয়ে আনা হয়েছে।

---

## ২. হাবের স্বাস্থ্য (লাইভ মাপা)

| বিষয় | ফল |
|---|---|
| Hub API (`38.60.235.19:8728`) | ✅ login হচ্ছে |
| Hub Winbox (`:8291`) / SSTP (`:443`) | ✅ খোলা |
| Active SSTP session | **১৩টি** (`.2 .3 .4 .5 .6 .8 .9 .10 .12 .14 .15 .16 .19`) |
| NAT rule | ২৩৩টি dstnat; slot 18-এর `50018/60018/30018` **প্রতিটি একটাই** (duplicate নেই) |
| srcnat | `masquerade` comment **`Torongo VPN Loopback`** (10.10.0.0/16) |

**Control test (হাব থেকে):** `ping 10.10.0.2` ও `10.10.0.3` = 3/3, 0% loss, 7 ms; `/tool/fetch http://10.10.0.3/` = **HTTP 200**; traceroute = **১ hop**। ⇒ হাব→SSTP forwarding ঠিক ছিল।

---

## ৩. মূল কারণের প্রমাণ (apply-এর আগে)

- `/ping 10.10.0.19` = **0/5, 100% loss**; `/tool/fetch 10.10.0.19:8728/80/8080` = **"connecting" timeout** (connect-ই হয়নি)।
- কিন্তু NAT counter বাড়ছিল (`50018` pkts 4, `60018` 8, `30018` 4) — হাব প্যাকেট পাঠাচ্ছিল, ফিরত না।
- `traceroute 10.10.0.19`-এর hop 1 = **`10.0.0.1`** → ISP path (`10.50.8.1` → `10.15.15.1` → … → `157.119.185.x`)। হাবের নিজের WAN path হলে hop 1 হতো `38.60.235.1`। অর্থাৎ প্যাকেট tunnel দিয়ে ক্লায়েন্টে গিয়ে ক্লায়েন্ট সেটাকে নিজের না ভেবে forward করে দিচ্ছিল।
- conntrack-এ অচেনা private source **`src=10.0.0.1` → dst `159.148.147.229` udp/30000** (MikroTik cloud); `.19` থেকে কোনো MNDP/outbound নেই।
- **নির্ণয়:** ক্লায়েন্টের `/ppp profile`-এ fixed `remote-address` থাকায় সে হাবের `10.10.0.19` না নিয়ে `10.0.0.1` ব্যবহার করছে (৫০০১৫-এর হুবহু)।

---

## ৪. প্যানেল ডুপ্লিকেট + Winbox পোর্ট mismatch

| সময় (UTC) | ঘটনা |
|---|---|
| 08:17:32 | secret `AlaminWifi` add → `10.10.0.18` (slot ১৭) + NAT `*178/50017→.18:8728`, `*179/60017→.18:8291`, `*17A/30017→.18:80` |
| 08:18:42 | `AlaminWifi logged in, 10.10.0.18` |
| 08:23:05 | secret `Alaminwifi` add → `10.10.0.19` (slot ১৮) + NAT `*17B/*17C/*17D` (tg_api_sys) |
| 08:23:47 | `AlaminWifi logged out` (পুরোনো সেশন) |
| 08:23:55 | `Alaminwifi logged in, 10.10.0.19` (বর্তমান) |

- slot 17 (`10.10.0.18`, `AlaminWifi`) এখন **stale** (enabled কিন্তু session নেই) — duplicate provisioning।
- `*17C` (60018) `to-ports=8080` (8291 নয়) — Winbox default-এর সাথে mismatch (ক্লায়েন্ট-side `/ip service winbox` পোর্ট অজানা)।

---

## ৫. APPLIED (2026-12-14, hub `38.60.235.19`)

**Backup (আগে নেওয়া):** `/system backup save name=pre-alamin-slot18-fix-2026-12-14` + `/export file=pre-alamin-slot18-fix-2026-12-14` — OK।

**Pre-check:** hub-এ `10.0.0.x`-এর কোনো route/address/ARP conflict ছিল না। তারপর route add + ping দিয়ে `10.0.0.1` কনফার্ম করা হয়েছে।

| ধাপ | কমান্ড/পরিবর্তন | ফল |
|---|---|---|
| route | `dst-address=10.0.0.1/32 gateway=10.10.0.19 comment="slot18 real-ip"` | ✅ active (`*80000005`) |
| confirm | `/ping 10.0.0.1` | **5/5, 0% loss, ~9 ms** (route add-এর পর) |
| NAT | `*17B` (50018) `to-addresses=10.0.0.1` (8728) | ✅ |
| NAT | `*17C` (60018) `to-addresses=10.0.0.1` (8080, আগের মতোই) | ✅ |
| NAT | `*17D` (30018) `to-addresses=10.0.0.1` (80) | ✅ |
| srcnat | `action=masquerade dst-address=10.0.0.1 comment="slot18 relay srcmasq"` | ✅ |

**Verify (apply-এর পরে, লাইভ):**

| টেস্ট | ফল |
|---|---|
| hub `/ping 10.0.0.1` | **3/3, 0% loss, ~9 ms** ✅ |
| hub `/tool/fetch http://10.0.0.1:80/` | **status=finished, code=200** (downloaded) ✅ |
| hub `/tool/fetch http://10.0.0.1:8728/` | **"connecting/requesting" timeout** — ক্লায়েন্ট-side API port 8728 listen করছে না/অন্য পোর্টে (ক্লায়েন্টে ঢোকা যায়নি) |
| বাইরের TCP `38.60.235.19:50018` | **CONNECTED** ✅ |
| বাইরের TCP `38.60.235.19:60018` | **CONNECTED** ✅ |
| বাইরের TCP `38.60.235.19:30018` | **CONNECTED** ✅ |
| বাইরের HTTP `http://38.60.235.19:30018/` | **HTTP 200, LEN=1320** ✅ |
| NAT counters (verify-র পর) | `50018` pkts=12, `60018` pkts=16, `30018` pkts=8, `slot18 relay srcmasq` pkts=3 |

**সতর্ক নোট (মাপা):** hub→`10.0.0.1:80` 200 OK, কিন্তু hub→`10.0.0.1:8728` timeout। অর্থাৎ tunnel routing ঠিক হয়েছে, কিন্তু ক্লায়েন্ট রাউটারের API service (`8728`) হয়তো disabled/ভিন্ন port-এ। এটা hub-side নয় — ক্লায়েন্ট-side `/ip service print` দেখে নিশ্চিত করতে হবে। Winbox (`60018→8080`) TCP connected, কিন্তু ক্লায়েন্টের Winbox port 8080 কিনা যাচাই হয়নি।

---

## ৬. যা করা হয়নি (অনুমোদন নেই / ঝুঁকি)

- slot 17 (`AlaminWifi` / `10.10.0.18` + NAT 50017/60017/30017) disable করা হয়নি।
- `60018` to-ports 8080→8291 বদলানো হয়নি (client-side port অজানা)।
- ক্লায়েন্ট রাউটারে ঢোকা যায়নি, তাই `/ppp profile` fixed address সরানো হয়নি (স্থায়ী সমাধান)।

---

## ৭. Rollback (প্রয়োজনে)

```rsc
/ip firewall nat set [find comment="TRG-API-Alaminwifi" dst-port=50018] to-addresses=10.10.0.19
/ip firewall nat set [find comment="TRG-WB-Alaminwifi"  dst-port=60018] to-addresses=10.10.0.19 to-ports=8080
/ip firewall nat set [find comment="TRG-WEB-Alaminwifi" dst-port=30018] to-addresses=10.10.0.19
/ip route remove [find comment="slot18 real-ip"]
/ip firewall nat remove [find comment="slot18 relay srcmasq"]
# অথবা backup restore: /system backup load name=pre-alamin-slot18-fix-2026-12-14
```

---

## ৮. স্থায়ী সমাধান (ক্লায়েন্ট-side, পরে করুন)

ক্লায়েন্ট রাউটারে (লোকালি): `/ppp profile`-এ fixed `remote-address/local-address` ফাঁকা করে `sstp-client` disable→enable করুন; তারপর হাবে এই workaround undo করে NAT আবার `10.10.0.19`-এ ফেরানো যাবে। API service (8728) চালু আছে কিনাও দেখে নিন।

*সব তথ্য লাইভ: hub API `38.60.235.19:8728` (admin) + বাইরের TCP/HTTP টেস্ট। কোনো password এই ফাইলে নেই; backup (credential থাকে) MEGA/Git-এ রাখা হয়নি।*
