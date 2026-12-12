# Slot 50015 — Hub-side fix প্রয়োগ: global online হয়েছে ✅

তারিখ: 2026-12-13 · ধরন: **config change (user অনুমোদিত, "koro")**
Hub: `38.60.235.19` (`vpn.torongo.app`) · identity `Torongo-Core-VPN` · CHR 7.25.3
ডিভাইস: `MikroTik` · RB2011UiAS · ROS 7.25.3 · tunnel IP `192.168.89.1`
পূর্ববর্তী diagnosis: `hub-side-proof-2026-12-13.md`

## ১. ফলাফল (এক নজরে)

| বাহ্যিক পোর্ট | আগে | এখন | গন্তব্য |
|---|---|---|---|
| `38.60.235.19:60015` (Winbox) | timeout | **OPEN (891 ms)** | `192.168.89.1:8291` |
| `38.60.235.19:50015` (API) | timeout | **OPEN (553 ms)** | `192.168.89.1:8728` |
| `38.60.235.19:30015` (Web) | timeout | **OPEN (1195 ms)** | `192.168.89.1:80` |

API দিয়ে ভেতরে ঢুকে যাচাই — `38.60.235.19:50015`, user `123`:

```
/system identity  → name=MikroTik
/system resource  → version=7.25.3  board-name=RB2011UiAS  uptime=1h3m28s
/ip address       → 192.168.0.116/24 (ether1) · 192.168.89.1/32 (Torongo-VPN)
FAILED_JOBS=0
```

Web যাচাই (`http://38.60.235.19:30015/`) → **HTTP 200**, RouterOS web UI শনাক্ত।
⇒ **রাউটার এখন ইন্টারনেট থেকে globally accessible (Winbox + API + Web)।**

## ২. Backup (আগে নেওয়া)

```
/system backup save name=pre-slot15-fix-2026-12-13   → 212,096 B
/export              file=pre-slot15-fix-2026-12-13   →  60,746 B
```

রাউটারের `/file`-এ আছে। (credential থাকায় MEGA/Git-এ কপি করা হয়নি।)

## ৩. যে ৬টি change করা হয়েছে

```ros
# ১) ডিভাইসের আসল IP-তে route
/ip/route/add dst-address=192.168.89.1/32 gateway=10.10.0.16 comment="slot15"

# ২–৪) তিনটি relay-এর to-addresses ঘোরানো (10.10.0.16 → 192.168.89.1)
/ip/firewall/nat/set [find comment="TRG-API-abbasabbas"] to-addresses=192.168.89.1
/ip/firewall/nat/set [find comment="TRG-WB-abbasabbas"]  to-addresses=192.168.89.1
/ip/firewall/nat/set [find comment="TRG-WEB-abbasabbas"] to-addresses=192.168.89.1

# ৫) এই স্লটের নিজস্ব tunnel NAT (আগে ছিল না)
/ip/firewall/nat/add chain=srcnat action=masquerade src-address=192.168.89.1 comment="slot15 tunnel NAT"

# ৬) relay-এর return-path ঠিক করার মূল লাইন
/ip/firewall/nat/add chain=srcnat action=masquerade dst-address=192.168.89.1 comment="slot15 relay srcmasq"
```

কোনো কিছু **ডিলিট হয়নি** — শুধু `to-addresses` बदला + ৩টি নতুন rule যোগ।

### কেন নং ৬-ই আসল মোড়

- `#৫` যোগ করার পরেও তিন পোর্ট timeout ছিল।
- কারণ: ডিভাইস reply পাঠাচ্ছিল তার **ISP default route** দিয়ে (tunnel দিয়ে নয়), cause incoming SYN এসেছিল `38.60.235.19` থেকে, আর ডিভাইসের default route `192.168.0.1`।
- `#৬` দিলে reply-এর source হয় `10.10.0.1` (hub) — এটা ডিভাইসের **connected route**, তাই tunnel দিয়েই ফেরে।
- প্রমাণ: `slot15 relay srcmasq` rule-এ **8 packets / 416 bytes** counter, আর ঠিক তার পরেই তিন পোর্ট OPEN।

## ৪. প্রমাণ — আউটবাউন্ড counter

```
dstnat 60015 → to-addresses=192.168.89.1  packets=75  bytes=3900
dstnat 50015 → to-addresses=192.168.89.1  packets=8   bytes=412
dstnat 30015 → to-addresses=192.168.89.1  packets=5   bytes=260
srcnat slot15 relay srcmasq (dst 192.168.89.1) packets=8 bytes=416   ← reply path
```

Hub → ডিভাইস ICMP:

```
/ping 192.168.89.1 → 0% loss, 215–284 ms   (SYN-ACK-ও আসছে)
```

PPP session তখনো up: `abbasabbas  address=10.10.0.16  uptime=1h3m12s`।

## ৫. যা এখনো বাকি (স্বাভাবিকতা ফেরানো)

এই fix **bridge** — মূল অস্বাভাবিকতা রয়ে গেছে:

1. **ডিভাইস `10.10.0.16` নিচ্ছে না, নিজে `192.168.89.1` বসাচ্ছে।**
   Hub কোথাও `192.168.89.0/24` দেয় না (পুল ৩টি + কোনো route নেই)।
   ডিভাইসে একবার `/ppp/profile print` দেখলেই কারণ পরিষ্কার হবে — সম্ভবত `default-encryption` profile-এ `remote-address=192.168.89.1` সেট করা।
   ঠিক করলে hub-এর এই ৬টি rule অপ্রয়োজনীয় হয়ে যাবে।

2. **Tunnel flapping** — প্রতি ৫–৩০ মিনিটে logout/login, `last-disconnect-reason=peer-request`।
   একই secret (`abbasabbas`) দ্বিতীয় ডিভাইস থেকে dial হলে প্রথমটি kick হয় — এটাই সবচেয়ে সম্ভাব্য কারণ।
   IP বদলালে উপরের mapping ভাঙবে, তাই flapping বন্ধ করা জরুরি।

3. **নিরাপত্তা** — এখন 8291/8728/80 ইন্টারনেটে খোলা। user `123`-এর password অত্যন্ত দুর্বল; `/ip service`-এ address-restriction বা strong password বসানো উচিত।

## ৬. Rollback (এক কমান্ড সেট)

```ros
/ip/route/remove [find comment="slot15"]
/ip/firewall/nat/remove [find comment="slot15 tunnel NAT"]
/ip/firewall/nat/remove [find comment="slot15 relay srcmasq"]
/ip/firewall/nat/set [find comment="TRG-API-abbasabbas"] to-addresses=10.10.0.16
/ip/firewall/nat/set [find comment="TRG-WB-abbasabbas"]  to-addresses=10.10.0.16
/ip/firewall/nat/set [find comment="TRG-WEB-abbasabbas"] to-addresses=10.10.0.16
```

সম্পূর্ণ অবস্থায় ফেরাতে চাইলে `/system backup load name=pre-slot15-fix-2026-12-13`।

## ৭. নোট

- কোনো password/credential এই ফাইলে নেই।
- Hub backup ফাইল MEGA/Git-এ রাখা হয়নি (credential থাকে)।
- `wifinet-10036` / `TNRVoice` — স্পর্শ করা হয়নি।
- অন্য কোনো স্লট/সার্ভিস অপরিবর্তিত।
