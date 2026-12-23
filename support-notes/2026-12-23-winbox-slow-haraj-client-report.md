# WinBox login ধীর — পূর্ণাঙ্গ ডায়াগনসিস রিপোর্ট (корректированная)
## Hub: `Torongo-Core-VPN` (`38.60.235.19`, CHR 7.25.3)
## Client: `E3200D2C8CC5:hotel.haraj.net` (CCR2116-12G-4S+, RouterOS 7.18.2)

**তারিখ:** ২০২৬-১২-২৩
**রিপোর্ট ধরন:** read-only diagnosis — hub বা client-এ **কোনো কনফিগ পরিবর্তন করা হয়নি**।
**প্রবেশ:**
- Hub API: `38.60.235.19:8728` (admin)
- Client API: `vpn.torongo.app:50028` (torongo_haraj) ← client tunneling ঠিক আছে

---

## ⚠️ আগের রিপোর্টের সংশোধন
আগের রিপোর্টে ভুলবশত বলা হয়েছিল `60028` একটা ভুল পোর্ট = অন্য ক্লায়েন্ট। **এটি ভুল ছিল।**
আসল: `60027` (→10.10.0.28, sstp user `Torongo-VPN-10127`) ও `60028` (→10.10.0.29, sstp user
`Torongo-VPN-10136-3`) **দুটোই একই haraj ফিজিক্যাল রাউটারে** যায়। ব্যবহারকারী কোনো ভুল পোর্ট
ব্যবহার করেননি। দুঃখিত।

**Client-এর সত্য主题活动 sstp-client:** `Torongo-VPN` → `connect-to=vpn.torongo.app:443`,
user `Torongo-VPN-10136-3`, running ✅ (IP `10.10.0.29`, dynamic)।

---

## লগইন ধীর/ধীর হওয়ার **আসল কারণ** (client side)

### 🚨 ১. Telegram notification script flood (মুখ্য কারণ)
client log-এ **প্রতি সেকেন্ডে ২-৫ বার** পুনরাবৃত্তি:
```
[fetch,info]     Download from api.telegram.org FAILED: Fetch failed with status 429
[script,warning] Telegram login notification failed
[script,warning] Telegram logout notification failed
```
- প্রতিটি hotspot login/logout-এ Telegram-এ `fetch` যাচ্ছে → **HTTP 429 Too Many Requests** → retry।
- Rough rate: প্রতি সেকেন্ডে ২-৫ fetch, অসংখ্য script warn।
- এই script গুলো router-এর HTTPS client/script thread-এ লাগাতার কাজ দেয় → WinBox/API
  handshake queue-তে অপেক্ষা করে ⇒ **login বিলম্বিত, মাঝে মাঝে hang-এর মতো**।

### 🚨 ২. Hotspot "limiting addresses per mac" flapping
```
390395876346 (10.114.1.128): logged out: host removed: limiting addresses per mac
... সাথে সাথে আবার login ...
```
একই MAC একাধিক IP পায় → unbounded login/logout চক্র → প্রতি চক্রে Telegram script trigger →
আরও load। কার্যত একটি feedback loop।

### 🚨 ২বি. Conntrack টেবিল সম্পূর্ণ ভরতি (20000/20000) — দ্বিতীয় বড় কারণ
Client-এ live probe: **`/ip firewall connection print` = 20000 entries** — অর্থাৎ ceilling-এ।
- conntrack টেবিল saturate হলে নতুন TCP connection-কে tracker slot পায় না → SYN-handshake ব্যর্থ/পুনঃচেষ্টা।
- **WinBox/API login একটা brand-new TCP session**, তাই এটাই সবচেয়ে বেশি ভোগে → login ধীর/hang।
- ভরাট করে কে? ⇒ Telegram 429-retry flood + hotspot SRC-NAT/flapping (per-MAC limiting) + per-session hotspot-queue।
- করণীয়: Telegram script বন্ধ হলে conntrack চাপ অনেক কমবে; যোগ করে `ip firewall connection tracking set max-entries` বৃদ্ধি বিবেচনা করুন (CCR2116-এ RAM 16GB, সহজেই 100k+ ধরতে পারে)।

### 🚨 ৩. Tunnel queue drop (net load, কিন্তু সরাসরি CPU-নয়)
- `Torongo-VPN` (sstp-out): **tx-queue-drop=2440**
- `wg-torongo` (wireguard): **tx-drop=378357**
- simple queue `All`: dropped = 1,990,924,040 / 9,011,531
- ether8-RadioUplink rx ~40 TB — heavy but link up।

### ⚠️ ৪. Hardware: PSU1 fail
```
psu1-state = fail
psu2-state = ok
```
এক পুরো PSU মৃত — heavy load-এ instability-র কারণ হতে পারে।

### ⚠️ ৫. সিস্টেম time/date
client clock: `2026-12-23 14:01`, Asia/Riyadh +03:00 — ঠিক আছে।

---

## যেটা **কারণ নয়**
- **৩০০M rate-limit নয়।** rate-limit কেবল সেশনের rx/tx perf cap করে; log-এ সেটার কোনো error নেই,
  CPU per-core 5-13% (স্বাভাবিক), কোনো resource-bottleneck নেই।
- Hub-এর ping 0% loss avg 10 ms; hub CPU 2% — hub সুস্থ।

---

## করণীয় — Client (haraj / CCR2116) side
1. **Telegram notification script বন্ধ/throttle করুন** ← সবচেয়ে জরুরি।
   - `/system script print` → `api.telegram.org` fetch করা script টি identify;
   - হয় disable করুন, নয়তো প্রতিটি 429-এ backoff + rate-limit (mask একটি scheduler/queue-এ সরান)।
2. **`addresses-per-mac` বাড়ান:** `/ip hotspot set [find] addresses-per-mac=3` (বা `none`) — flapping কমবে।
3. **Telegram-এ 429** মানে bot over-rate; message batching/delay করুন (প্রতি সেকেন্ডে না)।
4. **Tunnel MTU/MSS** ঠিক করুন — `wg-torongo` mtu/wg-mss মিলিয়ে tx-drop কমান।
5. **PSU1 fail** — hardware repair/swap।
6. Client-এ `/ip service` — ssh/telnet/ftp ইতিমধ্যে disabled ✅; api/winbox open, শুধু নির্দিষ্ট
   management IP-তে সীমিত রাখা ভালো।

## করণীয় — Hub (Torongo-Core-VPN) side
1. **API (8728) / WinBox (8291) ইন্টারনেট থেকে IP-restrict** — hub-এ API brute-force flood চলছে
   (per-minute failed logins from 36.64.217.97, 203.189.154.199, 131.196.4.10, 117.196.222.22 ...)।
2. **Abusive IP drop**: `134.249.100.116`, `192.3.139.185`, `217.24.172.50`, `107.173.18.10`,
   `104.168.99.254`, `107.175.77.42`।
3. খোলা `wproxy` (3128/1080) ও socks (59573) বন্ধ করা (conntrack-এ 3128-এ শতাধিক external conn)।
4. `admin` username বদলান; অপ্রয়োজনীয় user (`pfarmer`, `qop`) audit।

---

## § টেস্ট ফলাফল
| টেস্ট | ফল |
|---|---|
| Hub ping (100 pkt) | 0% loss, avg 10 ms |
| Hub CPU | 2% |
| Client CPU | per-core 4-17%, overall ~8% |
| Client RAM | 16 GB total, 15.2 GB free |
| Client PSU1 | **fail** |
| Client sstp `Torongo-VPN` | running ✅, `10.10.0.29` |
| Client Telegram fetch failed (429) | প্রতি সেকেন্ডে ২-৫ বার |
| Client tunnel tx-drop | sstp 2440 / wg 378357 |
| Client conntrack | **20000 (ceiling — সম্পূর্ণ ভরতি)** |

**উপসংহার:** WinBox login ধীর হওয়ার মূল কারণ client-এ **Telegram notification script এর
429-flood** + hotspot `limiting addresses per mac` flapping। ৩০০M rate-limit নির্দোষ।
উপরের ১ ও ২ ঠিক করলে login স্বাভাবিক হবে।

*সব তথ্য লাইভ API (hub `38.60.235.19:8728`, client `vpn.torongo.app:50028`) থেকে read-only
ভাবে সংগৃহীত। কোনো password এই ফাইলে সংরক্ষিত নেই।*
