# `vpn.torongo.app:50001` — “হটস্পট ইউজাররা নেট পাচ্ছে না” — লাইভ কারণ (2026-12-12)

> **Read-only incident snapshot।** এই চেকের সময় রাউটারে **কোনো পরিবর্তন করা হয়নি**। সব তথ্য লাইভ API (192.168.0.118:8728 ও পাবলিক 50001) থেকে।

- **Router:** RB450G · RouterOS 7.24 · **uptime 4m 57s** (মাত্র রিবুট হয়েছে)
- **WAN:** `ether5` DHCP `192.168.0.118/24`, gw `192.168.0.1` — **রাউটারের নিজের ইন্টারনেট কাজ করছে** (`/tool fetch http://api.ipify.org` → 200, public `103.187.68.249`)
- **Hotspot:** `server2` on `ether3` (`10.20.20.1/24`), profile `Hotspot1`, `login-by=mac,cookie,http-pap,mac-cookie`, `use-radius=yes`
- **Active session: ০** · host ২টি, **দুটোই `authorized=false`**

---

## ১. আসল কারণ

লগে পরপর:
```
16:50:44  A6:8C:4E:27:0C:B4 (10.20.20.254): trying to log in by mac
16:51:08  ... login failed: RADIUS server is not responding
16:51:26  E2:CB:F6:B3:8B:63 (10.20.20.249): trying to log in by mac
16:51:50  ... login failed: RADIUS server is not responding
16:53:19  111111 (10.20.20.249): trying to log in by http-pap
16:53:43  ... login failed: RADIUS server is not responding
16:54:10  000000 (10.20.20.254): login failed: RADIUS server is not responding
```
অর্থাৎ **প্রতিটা login RADIUS-এ গিয়ে ব্যর্থ হচ্ছে** → session তৈরি হচ্ছে না → hotspot ইউজার walled-garden/redirect-এ আটকে → “internet নেই”।

## ২. কেন RADIUS উত্তর দিচ্ছে না — ECMP + মৃত WG টানেল

**ডুপ্লিকেট default route:**
```
0.0.0.0/0  gateway=192.168.0.1   distance=1  active=true   (ISP)
0.0.0.0/0  gateway=wg-torongo    distance=1  active=true   (static)
```
একই distance → **ECMP (per-connection hash)**। প্রতি দ্বিতীয় প্যাকেট মৃত টানেলে যায়।

**লাইভ প্রমাণ — ঠিক alternating loss:**
```
ping 8.8.8.8            → loss, ok, loss, ok, loss, ok     (৫০%)
ping 192.46.212.67      → ৫/৬ (প্রথমটাই হারিয়েছে)
ping 35.154.245.13      → ৬/৬ timeout (১০০%)
ping 10.10.0.1 (SSTP)   → ০% loss
```

**WG টানেল এখনো একমুখী:**
```
wg-torongo:  rx = 824 B   tx = 62,856 B
```
অর্থাৎ handshake হয়, ডেটা ফেরত আসে না — RADIUS-এর UDP auth প্যাকেট ওখানে গেলে হারিয়ে যায়।

## ৩. অতিরিক্ত ত্রুটি (আজ winbox থেকে তৈরি)

| আইটেম | সমস্যা |
|---|---|
| route `*80000004` | `0.0.0.0/0 gateway=` **খালি** — ভাঙা entry |
| peer `*1` | পুরোনো interface `*17`-এ ঝুলে আছে (`interface=*17`, `rx=0/tx=0`) — orphan |
| RADIUS 2 `35.154.245.13` | **১০০% unreachable** (ICMP-ও না) — platform/allow-list চেক করা দরকার |
| RADIUS 1 `192.46.212.67` | ~৪৯ ms, ঠিক আছে (loss শুধু ECMP-র কারণে) |

## ৪. এক কমান্ডের ফিক্স (apply করা হয়নি)

```rsc
# ১) মৃত WG default route বন্ধ (delete নয় — disable, revert সহজ)
/ip route disable [find dst-address=0.0.0.0/0 gateway=wg-torongo]

# ২) খালি-gateway ভাঙা route বন্ধ
/ip route disable [find dst-address=0.0.0.0/0 gateway=""]

# ৩) orphan peer সরানো (ঐ interface-এ আর নেই)
/interface wireguard peers remove [find interface=*17]
```

**প্রভাব:** ECMP শেষ → RADIUS ও ক্লায়েন্ট ট্রাফিক ১০০% ISP দিয়ে → login কাজ করবে → ইউজার নেট পাবে।
**Revert:** `/ip route enable [find dst-address=0.0.0.0/0 gateway=wg-torongo]`

**বিকল্প (যদি WG প্রথমে রাখতেই হয়):** আগে Torongo-র WG সার্ভার ঠিক করতে হবে — `/ping 10.20.0.1` ও `/ping 8.8.8.8 interface=wg-torongo` ০% loss হতে হবে। তারপর only hotspot subnet-কে `wg-first` routing table-এ পাঠানো (বিস্তারিত: `wg-priority-analysis-2026-12-12.md`)।

## ৫. যাচাই (ফিক্সের পরে)

```rsc
/ping 8.8.8.8 count=10                 # ০% loss হওয়া উচিত
/ip hotspot active print               # login করার পর session দেখা যাবে
/log print where message~"RADIUS"
```
ইউজারকে portal-এ একবার login করতে বলো (cookie lifetime `0s` থাকায় প্রতিবার login লাগে)।

## ৬. ফাইল

- **তৈরি:** `hotspot\Tether Guard\deployments\vpn.torongo.app-50001\radius-down-ecmp-incident-2026-12-12.md`
- **সম্পর্কিত:** `...\vpn.torongo.app-50001\wg-priority-analysis-2026-12-12.md`
- **Temp (MEGA-র বাইরে):** `C:\Users\HJ\AppData\Local\Temp\opencode\r6-now2.txt`, `r6-now3.txt`, `r6-rad.txt`
