# Albashir `50013` — HotSpot login fail-এর কারণ (লগ বিশ্লেষণ)

Router: `vpn.torongo.app:50013` · identity `STC1-f977d25d-9690-4a01-a852-a241120a08e0` · RB5009UG+S+ · RouterOS `7.20.7 (long-term)`।
Read-এর সময় router clock: **2026-12-14 22:05:35, Asia/Riyadh (GMT+3)**।
এই চেক **শুধু read-only** — কোনো RADIUS/hotspot/firewall/PPP/SSTP পরিবর্তন করা হয়নি।

## ১. সংক্ষিপ্ত ফলাফল

- লগে মোট 364টি লাইন; সব মিলিয়ে **login fail-এর 4টি আলাদা কারণ** পাওয়া গেছে।
- সব user-ই fail হচ্ছে **না** — অনেক সফল `logged in` আছে এবং বর্তমানে **10টি active session (`radius=true`)** আছে, কিছুতে 60–70 MB ট্রাফিক। অর্থাৎ সমস্যা **আংশিক/ইন্টারমিটেন্ট**।
- **এখনকার প্রধান সমস্যা:** `login failed: RADIUS server is not responding` — সবচেয়ে শেষ failure **22:04:50** (read-এর ~45 সেকেন্ড আগে), অর্থাৎ এটি এখনও হচ্ছে।
- Router-এর নিজস্ব কনফিগারেশন ঠিক; RADIUS সার্ভারের উত্তর না আসায় fail হচ্ছে।

## ২. কারণ অনুযায়ী failure (পুরো লগ)

| কারণ (লগের message) | সংখ্যা | ব্যাখ্যা |
|---|---:|---|
| `RADIUS server is not responding` | 26 | Router Access-Request পাঠিয়েছে, কিন্তু কোনো Access-Accept/Reject reply আসেনি → timeout। **এখনও চলছে** |
| `mac auth is already in progress` | 30 | একই MAC একাধিক IP/AP দিয়ে একই সময়ে auth চাইছে (roaming/duplicate)। বেশিরভাগই `F2:EC:94:8E:0C:71`। অধিকাংশ ক্ষেত্রে পরে ওই MAC সফলভাবে logged in হয়েছে — transient |
| `User "<MAC>" was not found or is unauthorized.` | 9 | RADIUS **reply → Access-Reject** — অর্থাৎ সার্ভার reply দিয়েছে, কিন্তু ওই MAC-কে authorize করেনি। Router-এর fault নয়; RADIUS user/MAC database-এর বিষয় |
| `no more sessions are allowed for user` | 1 | 20:38:31-এ একটি session-limit failure। পরে `addresses-per-mac=2 → 20` করা হয়েছে, তাই এটি আর দেখা যাচ্ছে না |

**Unauthorized MAC গুলো:** `EC:B9:31:ED:4B:70`, `EC:B9:31:ED:51:AC`, `EC:B9:31:ED:51:EC`, `7A:BE:45:06:CD:56`, `EE:01:65:7A:2B:B8` — এগুলোর কয়েকটি এখনো `/ip/hotspot/host`-এ `authorized=false` অবস্থায় আছে।

## ৩. “RADIUS server is not responding”-এর প্রমাণ

### কনফার্মড (লাইভ ডেটা)
1. **RADIUS request যাচ্ছে, reply আসছে না** — `/ip/firewall/connection/print ?protocol=udp`:
   - `src-address=192.168.8.19:52534 → 188.42.81.135:2812`, `orig-packets=3`, `orig-bytes=801`, **`repl-packets=0`, `seen-reply=false`**
   - `src-address=192.168.8.19:56405 → 35.154.245.13:2812`, `orig-packets=3`, **`repl-packets=0`, `seen-reply=false`**
   - অর্থাৎ router ৩ বার Access-Request পাঠিয়েছে (801 bytes = 3 × 267 B), কিন্তু একটি Reply-ও পায়নি।
2. **ICMP ping আংশিক ঠিক:** `192.46.212.67` → 0% loss (~214 ms), `188.42.81.135` → 0% loss (~168 ms), কিন্তু **`35.154.245.13` → 100% loss (timeout)**। অর্থাৎ ৩য় RADIUS সার্ভারটি সম্পূর্ণরূপে ডাউন/অপ্রাপ্য।
3. **Router-এর firewall reply ব্লক করছে না** — input chain-এ `*D` `accept established,related,untracked` (46,257 packets) আছে; UDP connection-এ `confirmed=true`, `fasttrack=false`। অর্থাৎ reply এলে সেটি গ্রহণযোগ্য হতো; reply আসছেই না।
4. **RADIUS config (current):** ৩টি client — `192.46.212.67` (timeout 3s, “Torongo RADIUS Cloud”), `188.42.81.135` (timeout 5s, “Backup 1”), `35.154.245.13` (timeout 5s, “Backup 2”); সব `service=hotspot`, port `2812/2813`, secret **REDACTED**, `require-message-auth=yes-for-request-resp`, `disabled=false`।
5. **Profile:** `login-by=mac,http-pap`, `mac-auth-mode=mac-as-username`, `use-radius=true`, `radius-accounting=true`, `radius-interim-update=5m` — ঠিক আছে।

### অনুমান (confirm করতে হবে)
- RADIUS server-side এ UDP 2812-এ request পৌঁছচ্ছে না বা সার্ভার silent-ly drop করছে। সবচেয়ে সম্ভাব্য কারণগুলো:
  - source IP (`192.168.8.19` অথবা তার public NAT IP) RADIUS server-এ whitelist-এ নেই;
  - Shared secret দুই পাশে মিলছে না — FreeRADIUS ভুল secret-এ reply না দিয়ে drop করে, router-এ সেটি “not responding” হিসেবে দেখা যায়;
  - RADIUS service/daemon বা upstream firewall-এ UDP 2812 ব্লকেড (ICMP ping চললে UDP 2812 চলবে এমন নয়)।
- **কনফার্ম করতে হবে RADIUS server-এর লগ/জবাব** — router-side থেকে এটি নিশ্চিত করা যাবে না।

## ৪. সময়রেখা (গুরুত্বপূর্ণ)

- `2026-12-13 18:33:48` — power outage-এ reboot; internet ঠিক হওয়ার আগে `could not resolve name` + RADIUS not responding (পুরনো, এখন irrelevant)।
- `2026-12-14 21:21:48 / 21:21:54` — RADIUS client-এ Winbox থেকে পরিবর্তন (লগে `require-message-auth=...` সহ)।
- `2026-12-14 21:23–22:03` — `RADIUS server is not responding`-এর ঘন failures; পাশাপাশি কিছু সফল `logged in`-ও আছে।
- `2026-12-14 22:03:21–22:03:26` — Winbox থেকে RADIUS client `*2/*3` মুছে `*4/*5/*6` যোগ করা হয়েছে (নতুন dead server `35.154.245.13` যোগ), identity/hotspot profile/DHCP lease/filter-*2B remove + *39 add — **এসব আমি করিনি**, লগে `albashir@10.10.0.1/terminal` হিসেবে আছে।
- `2026-12-14 22:04:50` — সাম্প্রতিকতম failure: `6A:5A:77:9E:CA:9A (10.50.63.233): login failed: RADIUS server is not responding`।

## ৫. SSTP / global remote access / HotSpot fix — কোনো ক্ষতি নেই

- `Torongo-VPN` SSTP client `running=true` (`vpn.torongo.app:443`, `add-default-route=false`)।
- বর্তমান API সেশনটি `10.10.0.14 ↔ 10.10.0.1` — অর্থাৎ SSTP tunnel-এর ভেতর দিয়ে চলছে; RADIUS failures-এর সাথে এর কোনো সম্পর্ক নেই।
- আগের additive rule `*38` (`HS-TTL-HOTSPOT → WAN`) এখন **5,587 packets / 1,914,549 bytes** — কাউন্টার বাড়ছে, অর্থাৎ যারা সফলভাবে login করেছেন তাদের internet চলছে।
- `*39` `Allow Torongo RADIUS PoD` (input, udp/4799) সক্রিয়; `*2B` অপসারণের সাথে আমার কোনো সম্পর্ক নেই।

## ৬. সুপারিশ (অনুমোদন ছাড়া করা হয়নি)

1. **RADIUS server-side লগ দেখুন** — `188.42.81.135:2812`-এ `192.168.8.19` (বা তার public IP) থেকে আসা Access-Request আছে কি না, আর secret mismatch/duplicate/ignore মেসেজ আছে কি না।
2. **দুই পাশের shared secret মিলিয়ে যাচাই করুন** (এখানে secret লেখা হয়নি)।
3. **Source-IP whitelist** আপডেট করুন, অথবা router-এ RADIUS request-এর source/IP স্পষ্টভাবে ঠিক করুন — শুধু ICMP ping যথেষ্ট নয়, UDP 2812 test করতে হবে।
4. **`35.154.245.13` (Backup 2) ঠিক করুন অথবা সাময়িকভাবে disable করুন** — বর্তমানে 100% unreachable, ফলে প্রতিটি auth-এ 5 s অতিরিক্ত delay হচ্ছে।
5. `User ... was not found or is unauthorized` — ওই MAC-gুলো RADIUS database-এ register/allow আছে কি না যাচাই করুন (router-এ local user তৈরি করলে RADIUS bypass হয়ে যাবে, তাই এটি করবেন না যদি RADIUS-ই চাই)।

**Rolling back / changes:** এই চেকের অংশ হিসেবে কোনো পরিবর্তন করা হয়নি। RADIUS secret ও SSTP password এই রিপোর্টে লেখা হয়নি।

## ৭. সীমাবদ্ধতা
- RADIUS সার্ভারের নিজস্ব লগ/কনফিগারেশন এই router থেকে দেখা যায়নি — সেই কারণে “secret mismatch / whitelist / service down”-এর মধ্যে কোনটি ঠিক তা **অনুমান**, কনফার্মড নয়।
- লগ buffer-এ পুরনো + নতুন events মিশ্রিত; তাই timestamps অনুযায়ী আলাদা করা হয়েছে।
