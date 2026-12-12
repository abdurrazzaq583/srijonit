# Slot 50015: globally API/Winbox/Web কাজ করছে না — কারণ ও পরবর্তী ধাপ

তারিখ: 2026-12-13 · ধরন: read-only diagnosis (কোনো config change নেই)
ডিভাইস MAC (user-provided): `DC:2C:6E:C5:D3:1A` (MikroTik OUI)

## ১. লক্ষণ

| Mapping | পোর্ট | ফল (এই মুহূর্তে) |
|---|---|---|
| `vpn.torongo.app:50015` → `:8728` (API) | 50015 | **closed — timeout** |
| `38.60.235.19:60015` → `:8291` (Winbox) | 60015 | **closed — timeout** |
| `38.60.235.19:30015` → `:80` (Web) | 30015 | **closed — timeout** |

Control (একই সার্ভারে অন্য স্লট):

| পোর্ট | ফল |
|---|---|
| 30014, 30016 | OPEN (21 / 47 ms) |
| 50014, 50016 | OPEN (26 / 41 ms) |
| 60014, 60016 | OPEN (17 / 19 ms) |

অর্থাৎ সার্ভার ও নেটওয়ার্ক ঠিক, **শুধু স্লট 15-এর তিনটি relay-ই উত্তর দিচ্ছে না**। credential (`123`/`123`) এখনো পরীক্ষাই হয়নি — পোর্ট না খুললে credential দিয়ে কিছু হয় না।

## ২. `38.60.235.19` আসলে কী

| পরীক্ষা | ফল |
|---|---|
| TCP 8728 | OPEN · RouterOS API (`!trap invalid user name or password` — অর্থাৎ সত্যিকারের RouterOS API) |
| TCP 8291 | OPEN (রাউটারের নিজের Winbox) |
| TCP 443 | OPEN · TLS cert `CN=vpn.torongo.app` (self-signed, 2026-10-18 → 2036-10-15) |
| TCP 22 | OPEN |
| WHOIS | Dhaka, BD · AS138915 Kaopu Cloud HK Ltd |

⇒ `vpn.torongo.app` = একটি **MikroTik (CHR)** সার্ভার, যার ওপর platform-এর relay গুলো (500xx = API, 600xx = Winbox, 300xx = Web) চলে।

## ৩. "Timeout" মানে কী — গুরুত্বপূর্ণ পার্থক্য

- পোর্ট সত্যিই বন্ধ হলে সাধারণত **RST (instant refused)** আসে।
- এখানে **timeout** আসছে — অর্থাৎ SYN সার্ভারে পৌঁছাচ্ছে, relay rule আছে, কিন্তু ভেতরের গন্তব্য (ডিভাইসের tunnel IP) **সাড়া দিচ্ছে না**।

⇒ স্লট 15-এর relay **কনফিগার করা আছে**, কিন্তু **পেছনের ডিভাইসটি ওই সার্ভারে সচল নেই** (tunnel down / ভিন্ন সার্ভারে tunnel / ভুল IP)।

## ৪. অন্য প্রমাণ

- Mumbai hub (`m-vpn.torongo.app`, `45.79.121.156`) — live check: এই মুহূর্তে সেখানে শুধু ২টি L2TP সেশন (`10.20.0.248`, `10.60.0.93`)। স্লট-15 ডিভাইস সেখানে নেই।
- আগের ২টি SSTP সেশন (`abbas` 10.10.0.2, `Torongo-Remote-VPN008` 10.10.50.8 — দুটোই Riyadh/STC `37.224.164.125` থেকে) এখন **নেই** — disconnect হয়েছে।
- অর্থাৎ ডিভাইসের tunnel এখন কোথাও সচল নেই, অথবা ভুল সার্ভারে।

## ৫. MAC দিয়ে remote access — কী সম্ভব, কী নয়

- `DC:2C:6E:C5:D3:1A` = MikroTik OUIs (ঠিক MAC)।
- **Winbox-এর MAC-connect শুধু একই Layer-2 সেগমেন্টে কাজ করে** (broadcast domain)। ইন্টারনেট/UltraViewer পার হয়ে MAC address দিয়ে connect করা **সম্ভব নয়**।
- অর্থাৎ MAC দিয়ে দূর থেকে ঢোকার উপায় নেই; MAC-connect করতে হবে **ওই PC-তে বসে**, যে PC-টি ডিভাইসের সাথে একই সুইচে আছে।

## ৬. কারণের সম্ভাব্যতা (evidence-based)

| # | সম্ভাবনা | ভিত্তি |
|---|---|---|
| 1 | ডিভাইসের SSTP tunnel **down** বা **ভিন্ন সার্ভারে** (m-vpn) — relay-এর target IP dead | port timeout + Mumbai-তে ডিভাইস অনুপস্থিত |
| 2 | ডিভাইসে `api`/`winbox` service **disabled** বা `address=` restriction | তখনই 8728/8291 উত্তর দিত না (তবে 80-ও বন্ধ, তাই সম্ভাবনা কম) |
| 3 | platform-এর স্লটে ভুল tunnel IP/username bind হয়েছে | relay আছে কিন্তু target dead |
| 4 | credential (123/123) ভুল | এখনো প্রমাণ নেই — পোর্ট না খুললে অপ্রাসঙ্গিক |

## ৭. সমাধানের জন্য যা দরকার (একটাই লাগবে)

**A. `vpn.torongo.app` (38.60.235.19) সার্ভারের API/SSH access** — দিলে আমি সরাসরি দেখতে পারব:
```
/ppp/active/print
/ip/firewall/nat/print
/ip/route/print
```
→ কোন স্লট কোন tunnel IP-তে ম্যাপ করা, ডিভাইস online কিনা, dstnat target কী।

**B. অথবা ওই PC-তে (UltraViewer দিয়ে) Winbox MAC-connect করে ৫টি স্ক্রিনশট:**
1. `Interfaces` → sstp-client running? নাম/IP?
2. `IP → Addresses` → tunnel IP কী?
3. `IP → Services` → api/winbox enabled? address খালি?
4. `IP → Firewall → Filter` → input chain-এ drop আছে?
5. `Interfaces → sstp-client → double click` → **Connect To** ও **User** কী?

সবচেয়ে জরুরি প্রশ্ন একটাই: **ঐ MikroTik-এর `sstp-client` কোন host-এ (`vpn.torongo.app` না `m-vpn.torongo.app`) আর কোন user দিয়ে dial করছে?** — platform-এর relay যে সার্ভারে, tunnel-ও সেই সার্ভারে হতে হবে।

## ৮. করা হয়নি

- কোনো config change/write নেই; কোনো credential দিয়ে ওই ডিভাইসে login চেষ্টা করা হয়নি (পোর্টই খোলা নেই)।
- UltraViewer-এ GUI remote control এই এজেন্টের ক্ষমতার বাইরে; MAC-connect ও L2-সীমিত।
- password কোথাও ফাইলে লেখা হয়নি।
