# 50004 — "এক user, দুই MAC" যাচাই রিপোর্ট

- **Router:** `vpn.torongo.app:50004` — RouterOS 7.25.2
- **Snapshot:** 2026-12-12 15:27–15:32 (Asia/Dhaka), log window 12:56–15:32
- **Method:** read-only API — **কোনো config change করা হয়নি**
- **প্রশ্ন:** `shared-users=unlimited` + `addresses-per-mac=unlimited` করার পরও কি কোনো user একাধিক MAC/ডিভাইস দিয়ে চলছে?

---

## 1. সংক্ষিপ্ত উত্তর

**না। একটিও পাওয়া যায়নি।**

| যাচাই | ফল |
|---|---|
| একই user, দুইটি আলাদা MAC (active session) | **০** |
| একই user, দুইটি আলাদা MAC (cookie, ১৪২টি) | **০** |
| একই MAC, দুইটি আলাদা IP (bound lease) | **০** |
| একই MAC, দুইটি আলাদা IP (host) | ১টি — কিন্তু সেটি একই ডিভাইস (নিচে ৪.৩) |

**আপনার কথা ঠিক:** RADIUS-ই এক ডিভাইস নিয়ন্ত্রণ করছে, রাউটারের `shared-users` তা নয়। আমার আগের রিপোর্টে "`shared-users=unlimited` করলে এক username একাধিক ডিভাইসে চলবে" — এই বাক্যটি **ভুল/অতিরঞ্জিত ছিল**, এখানে সংশোধন করছি।

---

## 2. কীভাবে যাচাই করলাম (৪টি স্বাধীন সূত্র)

1. **`/ip hotspot active`** — ৫৮টি session → user ↔ MAC ↔ IP
2. **`/ip hotspot cookie`** — ১৪২টি cookie → user ↔ MAC
3. **`/ip dhcp-server lease` + `/ip hotspot host`** — ৪৪২ lease, ১১৬ host → MAC ↔ IP
4. **`/log`** — ১২:৫৬–১৫:৩২ (১০০০ লাইন), প্রতি user-এর login/logout/IP-এর ইতিহাস

---

## 3. ফলাফল

### ৩.১ Active session (৫৮টি)

| login-by | সংখ্যা |
|---|---:|
| `mac` (user = MAC) | 53 |
| `cookie` | 4 |
| `http-pap` | 1 |

`user` অনুযায়ী group করে দেখা গেছে — **প্রতিটি user ঠিক ১টি MAC, ১টি IP**। কোন user-এর ২টি MAC নেই।

named user (MAC নয়, username=ফোন নম্বর) — সবাই এক MAC-এ:

```text
01345587537   C0:6E:3D:14:C7:07   10.5.51.67    cookie
01881481116   E4:96:52:B4:12:99   10.5.51.143   cookie
01646514462   24:C6:13:5C:FF:B1   10.5.48.150   cookie
01577404784   B4:6E:10:09:E2:63   10.5.51.214   cookie
01334822642   80:8F:97:7C:23:F0   10.5.48.237   http-pap
```

লগে ওই ৫ জনের পুরো ইতিহাস — প্রত্যেকের একটাই IP, একটাই MAC, পরপর session:

```text
01345587537 (10.5.51.67): logged out: admin reset   → 15:19:48 cookie login (একই IP)
01881481116 (10.5.51.143): logged out: admin reset  → 15:19:50 cookie login (একই IP)
01577404784 (10.5.51.214): logged out: admin reset  → 15:23:29 cookie login (একই IP)
```

### ৩.২ Cookie (১৪২টি, ১৩৭ জন user)

`user` অনুযায়ী group করে: **১৩৭ জনের প্রত্যেকের ঠিক ১টি MAC** — শূন্য ব্যতিক্রম।
১৩২ জনের ১টি cookie, ৫ জনের ২টি cookie — কিন্তু ওই ২টিই **একই MAC**, একই expiry (রাউটারে ডুপ্লিকেট entry, ক্ষতিকর কিছু নয়)।

### ৩.৩ DHCP lease (৩৬৯ bound)

- কোনো MAC-এর **২টি bound lease নেই** (০টি)।
- অর্থাৎ এখন "এক MAC = এক IP" — আগের মতো এক MAC-এ ৫টি IP-র প্যাটার্ন এই উইন্ডোতে নেই।

### ৩.৪ Host (১১৬টি)

শুধু একটিমাত্র MAC-এর ২টি host entry:

```text
6C:24:A6:F8:79:EF → 100.96.97.12 [authorized=false]
6C:24:A6:F8:79:EF → 10.5.49.107  [authorized=true]
```

`100.96.97.12` কোনো ল্যান-আইপি নয় (VPN/backhaul পথ) — **একই ডিভাইস দুই দিক থেকে দেখা যাচ্ছে**, দুইটি ডিভাইস নয়।

---

## 4. আপনার দাবির সাথে মিলে যায় — কিন্তু ৩টি সূক্ষ্ম বিষয়

### ৪.১ `cookie` / `mac-cookie` login RADIUS-এ যায় না

- ৫৮ session-এর ৪টি `cookie` এবং বাকি `mac`-গুলো RADIUS-এ যাচাই হয় — এখানে আপনার নিয়ম কাজ করে।
- কিন্তু **cookie login রাউটার নিজেই validate করে**, RADIUS-এ প্রশ্ন যায় না (শুধু accounting যায়)। অর্থাৎ `shared-users` ছিল cookie-login-এর একমাত্র রাউটার-সাইড ব্রেক।
- **ঝুঁকি তবু নেই**, কারণ RouterOS-এর cookie রেকর্ডে `mac-address` ফিল্ড থাকে — cookie MAC-এর সাথে bound। অন্য ডিভাইসে cookie কপি করলে ম্যাচ করবে না।

### ৪.২ একই MAC-এ দুই identity — ১৬টি ক্ষেত্রে পাওয়া গেছে

`mac-auth-mode=mac-as-username-and-password` থাকায় একই ডিভাইস দুই নামে cookie পায়:

```text
MAC 74:86:69:9A:75:FF → users: 01869815709  +  74:86:69:9A:75:FF
MAC 30:50:CE:B6:19:79 → users: 01831455543  +  30:50:CE:B6:19:79
MAC 04:5E:0A:FE:7F:08 → users: 01308172334  +  04:5E:0A:FE:7F:08
... (মোট ১৬টি MAC)
```

দুইটি আলাদা ডিভাইস নয় — একই ফোন, আগে username দিয়ে login করেছিল, পরে MAC-auth-এ গেছে।
**আপনার RADIUS-এর "one device" হিসাবের জন্য এটা গুরুত্বপূর্ণ:** একই ডিভাইস RADIUS-এ দুই username-এ (MAC আর ফোন নম্বর) দেখা দিতে পারে — এতে session count দ্বিগুণ দেখাবে, ডিভাইস দ্বিগুণ নয়।

### ৪.৩ একমাত্র বাস্তব multi-device vector: MAC clone / repeater

- RADIUS MAC দেখে চেনে; দুইটি ফোন যদি **একই MAC** পাঠায় (clone/repeater/CPE), RADIUS-এর পক্ষে আলাদা করা অসম্ভব — সে একই user-ই দেখবে।
- আপনার নেটওয়ার্কে এখন এমন প্রমাণ নেই, কিন্তু ভবিষ্যতে `addresses-per-mac=unlimited` থাকলে এই ক্ষেত্রেই এক MAC-এ বহু IP/session জমবে।
- এখন ১১৬ host-এর মধ্যে **৫৮টি `authorized=false`** — এগুলোই host table-এ জমছে (ডিভাইস connected কিন্তু login করেনি)।

> `addresses-per-mac=unlimited` RouterOS-এ **বৈধ** (enum value `0`, ডিফল্ট `2`) — `/ip hotspot set [find] addresses-per-mac=unlimited` কাজ করবে।

---

## 5. এখনো যেটা আসল সমস্যা (এবং এখানেই RADIUS-এর ভুল হচ্ছে)

দুইটি ডিভাইস প্রতি ১–৩ মিনিটে lease হারাচ্ছে, আর **তাদের RADIUS হিসাব ভিন্ন**:

| ডিভাইস | IP | RADIUS/Cookie-তে যা আছে | ইউজার যা টাইপ করছে | ফল |
|---|---|---|---|---|
| `8E:38:08:0D:9C:22` (V2432) | 10.5.48.52 | **`01956520339`** (cookie ২০ ঘণ্টা বাকি) | `Akkas`, `Aliakkas` | not found → login page |
| `4E:55:D3:4C:49:FE` (itel-A300) | 10.5.50.230 | **কোনো cookie/account পাওয়া যায়নি** | `Toriqul`, `AToriqul @` | not found → login page |

অর্থাৎ ওই দুই ইউজারের RADIUS অ্যাকাউন্ট **আছে** (`01956520339`) বা **নেই** — দুই ক্ষেত্রেই সে **নিজের নাম টাইপ করছে**, username নয়। তাই RADIUS "না" বলছে, আর সে বারবার login page-এ ফিরছে।

**এটাই "লাইন ছাড়ে"-র বাকি অংশ** — `shared-users` বা `addresses-per-mac` এর সাথে এর সম্পর্ক নেই।

---

## 6. সিদ্ধান্ত

1. **`shared-users=unlimited` + `addresses-per-mac=unlimited` রাখা নিরাপদ** — আপনার RADIUS যেহেতু auth-time-এ এক ডিভাইস নিয়ন্ত্রণ করে, রাউটার-সাইড limit দরকার নেই; বরং সেটাই "no more sessions" bounce তৈরি করছিল।
2. **শুধু দুইটি জিনিস মনে রাখুন:** (ক) cookie-login RADIUS-এ যায় না, তাই cookie-র MAC-binding-ই ভরসা; (খ) একই MAC দুই username-এ RADIUS-এ দেখাবে (MAC + ফোন নম্বর) — billing report-এ এটা গোনার সময় হিসাব করুন।
3. **আসল বাকি কাজ:** ওই দুই ডিভাইসের DHCP churn (`dynamic-lease-identifiers`) এবং তাদের সঠিক username জানানো/যোগ করা।
4. **যা করা হয়নি:** এই যাচাইয়ে কোনো config change, reboot বা user/RADIUS পরিবর্তন করা হয়নি।

---

## 7. প্রমাণ ফাইল

- `r4-recheck.txt` — active/host/cookie/lease/pool/radius/health (snapshot #2)
- `r4-log2.txt`, `r4-log3.txt` — ১০০০-লাইন লগ + conflict lease + trend
