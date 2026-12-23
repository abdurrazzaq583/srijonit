# WinBox login ধীর / ব্যর্থ — ডায়াগনসিস রিপোর্ট
## Hub: `Torongo-Core-VPN` (`38.60.235.19`, CHR 7.25.3) + Client router (haraj)

**তারিখ:** ২০২৬-১২-২৩
**রিপোর্ট ধরন:** read-only diagnosis — hub বা client-এ **কোনো কনফিগ পরিবর্তন করা হয়নি**।
**প্রবেশ:** hub RouterOS API `38.60.235.19:8728` (admin)। haraj client-এ সরাসরি API login সম্ভব হয়নি (দেখুন §৩)।

---

## টেস্ট করা টার্গেট
- WinBox দিয়ে ঢোকার চেষ্টা: `38.60.235.19:60028`, user `torongo_haraj`
- হারাজ-রাউটারের প্রকৃত tunnel IP: `10.10.0.28` (secret `Torongo-VPN-10127`, 16h+ up)

---

## §১। মুখ্য কারণ ১ — ভুল পোর্ট (সবচেয়ে সম্ভাব্য কারণ)

hub-এর `dst-nat` টেবিল থেকে:

| বাইরের পোর্ট | যায় | comment |
|---|---|---|
| **`60027`** | `10.10.0.28:17142` | **TRG-WB-Torongo-VPN-10127** ← এটাই আপনার হারাজ |
| `60028` | `10.10.0.29:8291` | TRG-WB-Torongo-VPN-**10136-3** ← অন্য গ্রাহক |

- আপনি `60028`-এ ঢুকতে চাইছেন, কিন্তু ওটা **`10.10.0.29` (Torongo-VPN-10136-3)** এর রাউটার।
- ঐ রাউটারে `torongo_haraj` ইউজার নেই → login উত্তর পায় না → WinBox শেষে timeout → **"খুব দেরি"** মনে হয়।
- **সঠিক ঠিকানা: `38.60.235.19:60027`**, user `torongo_haraj`।

> Live test: `60028` TCP open (~310 ms) — SYN পায়, কিন্তু ভিন্ন রাউটার, তাই failed login।

---

## §২। মুখ্য কারণ ২ — Hub-এ API brute-force attack (performance হ্রাস)

hub log-এ প্রায় প্রতি ৩০–৬০ সেকেন্ডে বাইরের IP থেকে failed API login:

```
login failure for user arifin            from 77.81.19.101     via api
login failure for user admin             from 36.64.217.97     via api
login failure for user NanduParab        from 171.241.14.177   via api
login failure for user qazishona1        from 85.185.64.242    via api
login failure for user breno.rodrigues   from 101.96.71.132    via api
login failure for user ANNE1             from 203.189.154.199  via api
login failure for user SCOTT             from 131.196.4.10     via api
login failure for user QuickAdmin        from 179.238.32.198   via api
login failure for user abohani           from 103.106.195.157  via api
login failure for user rosella           from 117.196.222.22   via api
login failure for user it-net            from 170.245.30.56    via api
login failure for user samer             from 103.90.150.45    via api
... (চলমান)
```

- প্রতিটা fail ট্রাই control-plane খায়; অবস্থার সাথে WinBox/API handshake-ও অপেক্ষা করে।
- **`/ip service api` (8728) filter-এ `src-address-list=` খালি** (`Allow Torongo API` rule = সবাইকে অনুমতি) — অর্থাৎ পুরো ইন্টারনেটেই API খোলা।

### Conntrack চাপ
- Total: **937 entry**, `syn-sent` = **133**
- শীর্ষ abusive source: `134.249.100.116` (485 conn), `217.24.172.50` (140)

---

## §৩। হারাজ client রাউটারে ঢোকা যায়নি কেন

- `60027` (→`10.10.0.28:17142`): TCP open, কিন্তু API login timeout
- `50027` (→`10.10.0.28:20642`): TCP open, কিন্তু API login timeout
- অনুমান: হারাজ-রাউটারে API 8728 standard পোর্টে নেই; WinBox/API কাস্টম পোর্টে সিট করা — তাই hub-এর mapped port-এ API client সাড়া পায় না। **WinBox দিয়ে `60027` + Legacy/Normal mode চেষ্টা করলেই পাওয়া উচিত।**

---

## §৪। গুরুত্বপূর্ণ স্পষ্টীকরণ — ৩০০M এর সাথে সম্পর্ক **নেই**

আপনি সন্দেহ করেছিলেন ৩০০M rate-limit সেট করার পর WinBox ধীর। কিন্তু:

- `rate-limit` শুধু **নিজের সেসনের ট্রাফিক গতি (rx/tx)** নিয়ন্ত্রণ করে — CPU/control-plane-এ কোনো লোড দেয় না।
- এখনো CPU load মাত্র **2%**, free RAM ~3.7 GiB — সম্পূর্ণ স্বাস্থ্যকর।
- hub ping **0% loss, avg 10 ms** — নেটওয়ার্ক পথ পরিষ্কার।
- লগে `ppp profile set rate-limit=300M/300M` স্বাভাবিকভাবে `!done` হয়েছে, পাশে কোনো resource-বটলনেক নেই।

**⇒ WinBox ধীর হওয়ার কারণ rate-limit নয়; কারণ হলো ভুল পোর্ট (§১) + API brute-force (§২)।**

---

## §৫। করণীয় — Hub side (Torongo-Core-VPN)

1. **API পোর্ট (8728) ইন্টারনেট থেকে বন্ধ করা।** দুইটি উপায়:
   - `Allow Torongo API` filter rule-এ `src-address-list=TRG-MGMT` বসিয়ে শুধু আপনি/নির্দিষ্ট IP-এ সীমিত করুন;
   - অথবা `/ip service api set address=<আপনার IP/32>`।
   - ⚠️ অ্যাপ (tg_api_sys, 104.28.152.147) যদি দূর থেকে API ব্যবহার করে, তার IP allow-list-এ যোগ করুণ।
2. **WinBox (8291) ও SSH (22) একইভাবে IP-restrict** করা; একে address-list-এ শুধু নির্দিষ্ট management IP রাখুন।
3. **বে-আবusive IP drop:** `134.249.100.116`, `192.3.139.185`, `217.24.172.50`, `107.173.18.10`, `104.168.99.254`, `107.175.77.42` — address-list+drop rule।
4. **`admin` ইউজারনেম বদলানো** এবং strong password; অপ্রয়োজনীয় ইউজার (`pfarmer`, `qop`) পরীক্ষা।
5. **`wproxy` (3128/1080)পোর্ট** ও সন্দেহজনক socks (59573) — এগুলো খোলা থাকলে দূরের লোক এজ হিসেবে ব্যবহার করছে; বন্ধ করা বিবেচনা করুন। Conntrack-এ 3128-এ শতাধিক connection।
6. অপ্রয়োজনীয় NAT rule (২৯৫টি, vast majority বাইরের IP-তে bypass) audit করা।

## §৬। করণীয় — Client (haraj) MikroTik side

1. **WinBox দিয়ে ঢোকার সঠিক ঠিকানা:**
   - Host: `38.60.235.19` (বা `vpn.torongo.app`), Port: **`60027`**
   - User: `torongo_haraj`, Password: নির্ধারিত
   - WinBox 3.x হলে **Legacy Mode** টিক দিয়ে চেষ্টা করুন (নিচে দেখুন)।
2. **WinBox নিজের সার্ভিস পোর্ট ঠিক আছে কিন্তু মানে কী:** haraj-এ 8291 নয়, কাস্টম WinBox/API পোর্টে (`17142`/`20642`) সার্ভিস চলছে — hub-এর NAT ঠিক সেখানেই ম্যাপ করা। তাই WinBox-এ port দিতে ভুল হলে response আসবে না।
3. **সাম্প্রতিক WinBox secure-connection error** (আগের নোটে দেখা): প্রাচীন WinBox 3.43-এ Legacy Mode বা WinBox v4 ব্যবহার করুন — এটাও login দেরির একটি চিরচেনা কারণ।
4. **Client router-এ `/ip service` audit** — 8291/8728 out-internet বন্ধ রাখুন; শুধু hub-এর tunnel IP থেকে অনুমতি দিন।
5. **MTU/MSS:** দূরের fiber-এ সেসন দ্রুত খুলতে না চাইলে tunnel MTU 1400 ও `.change-tcp-mss=yes` রাখুন (hub-এ ইতিমধ্যে `change-tcp-mss=yes`)।
6. Client router-এর `/system/resource/print` (CPU/RAM) ও `/interface print` দ্রুত চেক করুন — ভারী load হলে সেশন খুলতে দেরি হবে।

---

## §৭। এক নজরে টেস্ট ফলাফল

| টেস্ট | ফল |
|---|---|
| Ping 38.60.235.19 (100pkt) | 0% loss, avg 10 ms |
| Ping vpn.torongo.app (50pkt) | 0% loss, avg 10 ms |
| TCP 60027 (haraj) | OPEN ~243 ms |
| TCP 60028 (10136-3, ভুল) | OPEN ~310 ms |
| TCP 50027 (haraj API) | OPEN (API timeout) |
| Hub CPU load | 2% |
| Hub free RAM | ~3.7 GiB / 4 GiB |
| Hub uptime | 3d 7h |
| PPP active sessions | 18 |
| API failed-login events | প্রতি 0.5–1 মিনিটে, 외부 থেকে চলমান |

---

**উপসংহার:** ৩০০M rate-limit দায়ী নয়। WinBox "দেরি/ব্যর্থ" এর মূল কারণ — (১) ভুল পোর্ট `60028` ব্যবহার (সঠিক `60027`), এবং (২) hub-এ API/WinBox পুরো ইন্টারনেটে খোলা রেখে চলমান brute-force চাপ। উপরের §৫ ও §৬ অনুসরণ করলেই login স্বাভাবিক ও দ্রুত হবে।

*সব তথ্য লাইভ API `38.60.235.19:8728` থেকে read-only ভাবে संग्रहিত। কোনো password/credential এই ফাইলে নেই।*
