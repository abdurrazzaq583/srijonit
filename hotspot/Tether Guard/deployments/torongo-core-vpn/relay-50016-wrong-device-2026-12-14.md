# 50016 / 60016 — "user/password wrong" এর কারণ: relay ভুল ডিভাইসে যাচ্ছে

- **তারিখ:** ২০২৬-১২-১৪
- **অভিযোগ:** `vpn.torongo.app:50016` + `sumon/123` — VPN connected দেখায়, কিন্তু `38.60.235.19:60016` Winbox-এ `sumon/123` দিলে "user name or password wrong"।
- **ধরন:** read-only diagnosis (কোনো কনফিগ বদলানো হয়নি)

---

## ১. মূল কারণ (প্রমাণসহ)

`50016` / `60016` / `30016` — এই তিনটি relay আসলে **অন্য একটি পুরোনো রাউটারে** যাচ্ছে, আপনার `sumon` রাউটারে নয়।

| যাচাই | ফল |
|---|---|
| `50016` API-তে login (`Torongo@2026` / `Torongo@2026`) | ✅ OK |
| সেই ডিভাইসের identity | `Mikroitk_Zim-335c6211-daf5-4651-9f43-d001ffd7c44b` |
| বোর্ড / OS | **RB1100AHx2 · RouterOS 6.49.24** · uptime 8h30m |
| টানেল IP | **10.10.0.15/32** (`Torongo-Remote-VPN`) |
| SSTP user | `Torongo-VPN-10069-1` |
| ওই ডিভাইসের service port | api **56325**, winbox **56321**, www **2355** |
| `30016` WebFig পেজ | `RouterOS v6.49.24` + `telnet://10.10.0.15` |
| `50014` API-তে একই creds | ✅ **একই ডিভাইস** (`Mikroitk_Zim`, 10.10.0.15) |

⇒ `50014` এবং `50016` **দুটোই একই ডিভাইসের** relay (50014 = standard 8728/8291/80, 50016 = custom 56325/56321/2355)। এটি আগের `50014-bw50-check-2026-12-10-1437.md`-এও লেখা আছে: *"correct mapped path is 50016/60016/30016 → 56325/56321/2355"*।

### আপনার `sumon` রাউটার কোথায়?

আপনার দেওয়া লাইভ তথ্য অনুযায়ী (`[sumon@MikroTik]` terminal):

- বোর্ড: **RB4011iGS+** · RouterOS **7.20.8 (long-term)** · serial `HMD0B4GJG9W`
- SSTP `Torongo-VPN` (`user=sumondubai`) → **10.10.0.17/32**
- WAN: `192.168.70.197/24` (private/double-NAT), gateway `192.168.70.1`
- service: default (`api 8728`, `winbox 8291`, `www 80`)

### কেন "wrong password" বলে

- `60016` → `10.10.0.15`-এর Winbox। সেখানে `sumon` নামের user **নেই** → RouterOS generic error দেয়: *invalid user name or password*।
- আপনার `sumon/123` user আছে **10.10.0.17**-এ, যার কোনো relay এখনো তৈরি হয়নি।

**অতিরিক্ত প্রমাণ:** `50017` এবং `50018` — connection **actively refused** ⇒ `10.10.0.17`-এর জন্য hub-এ কোনো NAT/relay rule নেই।

---

## ২. সমাধান (hub-side — আপনার panel/hub admin-কে দিতে হবে)

> hub = `38.60.235.19` (`Torongo-Core-VPN`)। এই সেশনে hub-এ login access নেই, তাই apply করা যায়নি।

`10.10.0.17`-এর জন্য **নতুন** relay বানাতে হবে (50016 ছুঁলে Mikroitk_Zim-এর access ভেঙে যাবে):

```rsc
# Hub (38.60.235.19) — এখনো apply করা হয়নি
/ip firewall nat add chain=dstnat protocol=tcp dst-port=50017 action=dst-nat \
    to-addresses=10.10.0.17 to-ports=8728 comment="sumon API"
/ip firewall nat add chain=dstnat protocol=tcp dst-port=60017 action=dst-nat \
    to-addresses=10.10.0.17 to-ports=8291 comment="sumon Winbox"
/ip firewall nat add chain=dstnat protocol=tcp dst-port=30017 action=dst-nat \
    to-addresses=10.10.0.17 to-ports=80   comment="sumon Web"
```

তারপর ব্যবহার হবে: **`vpn.torongo.app:50017` (API)**, **`38.60.235.19:60017` (Winbox)**, **`38.60.235.19:30017` (Web)** — user `sumon`, password `123`।

### জরুরি: tunnel IP পিন করুন
এখন IP টানেল থেকে **dynamic** (`D` flag) — reconnect করলে বদলে যেতে পারে, তখন relay আবার ভেঙে যাবে।
Hub-এ PPP secret-এ ঠিকানা বসিয়ে দিন:

```rsc
/ppp secret set [find name=sumondubai] remote-address=10.10.0.17
```

(এটা করলে ভবিষ্যতে relay স্থির থাকবে।)

---

## ৩. প্যানেল-সংক্রান্ত মন্তব্য

- প্যানেলে যদি এই গ্রাহকের জন্য **50016** দেখায়, সেটা **ভুল** — 50016 আগে থেকেই `Mikroitk_Zim`-এর (custom-port) relay।
- প্যানেলের relay allocation-এ duplicate/collision চেক করা দরকার (50014/50016 একই ডিভাইস)।

---

## ৪. নিরাপত্তা (সুপারিশ)

- রাউটারের local user `sumon` password `123` — খুব দুর্বল; বদলানো উচিত।
- SSTP secret `sumondubai` / password `sumondubai` — একই রকম দুর্বল, বদলানো ভালো।

---

*এই রিপোর্টের সব রাউটার-ডেটা লাইভ API (`50016`, `50014`) ও WebFig (`30016`) থেকে পড়া; `[sumon@MikroTik]` অংশ আপনার দেওয়া ডিভাইস-টার্মিনাল থেকে। কোনো কনফিগ লেখা/মোছা হয়নি; কোনো password নতুন করে কোথাও লেখা হয়নি (যা টার্মিনালে ছিল তা-ই উল্লেখ)।*

---

## ⚠️ সংশোধনী (2026-12-14, পরে — hub access পাওয়ার পর)

উপরের **"10.10.0.17-এর কোনো relay নেই / নতুন 50017 বানাতে হবে"** অংশটি **ভুল ছিল**।

হলে দেখা যায় 10.10.0.17-এর rules **আগেই ছিল** — `*175` (50016 → 8728), `*176` (60016 → 8291), `*177` (30016 → 80), comment `TRG-*-sumondubai`। কিন্তু একই dst-port-এ পুরোনো duplicate rules `*163/*164/*165` (`TRG-*-50006-bw50` → `10.10.0.15`) chain-এ আগে বসে থাকায় ওগুলো **কখনো হিটই হয়নি (packets=0)**, আর সব ট্রাফিক `10.10.0.15`-এ যাচ্ছিল।

**ফিক্স:** শুধু `*163/*164/*165` disable করা হয়েছে → `50016/60016/30016` এখন সঠিক ডিভাইসে (RB4011iGS+, 10.10.0.17) যাচ্ছে; `50014/60014/30014` (Mikroitk_Zim) অটুট।

বিস্তারিত ও verify: **`relay-50016-duplicate-nat-fix-2026-12-14.md`** (একই ফোল্ডার)।
