# Slot 50009 — "already authorizing, retry later" — কারণ ও প্রমাণ

তারিখ: 2026-12-13 · ধরন: **read-only diagnosis** (এই সেশনে কোনো config change করা হয়নি)
প্রবেশ: `38.60.235.19:50009` (API) · user `Torongo` (credential ফাইলে লেখা হয়নি)
ডিভাইস: `Mikroitk1-05b71e65-ddf5-449d-a86e-634cf0849557` · **CCR1009-7G-1C-1S+** · ROS **7.24.6 long-term** · uptime 3d23h

## অভিযোগ (user-এর রিপোর্ট)

```
Ref : already authorizing, retry later
User: 146017110161
IP  : 10.102.5.46
MAC : 2E:C1:88:02:41:19
```

`10.102.5.46` ⇒ hotspot **`hs-ether2-saleh`** (interface `ether2-saleh`, profile `hsprof4`, hotspot-address `10.102.0.1`)

---

## ১. এক লাইনে কারণ

> ওই ডিভাইসের জন্য **একই সময়ে দুটি login চেষ্টা** চলছিল। RouterOS hotspot এক MAC-এর জন্য একসাথে **একটাই** authorization চালায় — তাই দ্বিতীয়টা ফিরিয়ে দিয়ে বলে **"already authorizing, retry later"**।
>
> এই ডিভাইসে দুটো চেষ্টা একসাথে হচ্ছিল, কারণ:
> **(ক)** profile-এ `login-by` তালিকার **প্রথমে `mac`** — তাই hotspot নিজেই MAC দিয়ে auto-login শুরু করে, আর
> **(খ)** ওই MAC-এর জন্য একটা **বিকৃত cookie** (`user=?235308522474`) পড়ে আছে, যেটা দিয়ে `cookie` ধাপেও আরেকটা auth যায়।

---

## ২. প্রমাণ — লগের পরিসংখ্যান (শেষ ~১৫ মিনিট, 1,768 লাইন)

| লগ মেসেজ | সংখ্যা |
|---|---|
| `trying to log in by mac` | **348** |
| `login failed: **mac auth is already in progress**` | **321** |
| `trying to log in by mac-cookie` | 45 |
| `login failed: **already authorizing, retry later**` | **8** |
| `logged out: host removed: mac roaming to other hotspot server` | 31 |
| `logged out: keepalive timeout` | 25 |

দুটো মেসেজ আসলে **একই সমস্যার দুই রূপ**:
- `mac auth is already in progress` → MAC-auth চলাকালীন আরেকটা MAC-auth
- `already authorizing, retry later` → auth চলাকালীন ফর্ম-লগইন

### ২.১ কে সবচেয়ে বেশি collision করছে

`mac auth is already in progress` — ৩২১টির মধ্যে **৩০৮টি একটি MAC থেকেই**:

```
6E:2B:38:02:F8:2B   →  308 বার
```

আর `/ip hotspot active print`-এ এই এক MAC-**ই ৮টি IP-তে** logged in:

```
6E:2B:38:02:F8:2B  10.105.0.2   .3   .4   .5   .6   .7   .8   .9   .10
```

⇒ `hs-ether5-wave bansar` দিকে একটা **শেয়ারড রাউটার / tethering ডিভাইস** আছে, যেটা এক MAC-এ অনেক IP নিয়ে প্রতি সেকেন্ডে MAC-auth ট্রিগার করছে। এটা পুরো hotspot-এর auth engine ও RADIUS-এ চাপ ফেলছে।

### ২.২ লগ উইন্ডো ছোট হয়ে গেছে

এই স্ট্রমের কারণে লগ বাফার **প্রতি ~১৫ মিনিটে ভরে ঘুরে যাচ্ছে** (৩,৫৭২ লাইনে মাত্র ১৫ মিনিট)।
তাই `146017110161`-এর আসল চেষ্টাটা এখন লগে নেই — এটা তদন্তে বাধা, নিজেই একটা সমস্যা।

---

## ৩. ওই MAC-এর জন্য যা পাওয়া গেল (`2E:C1:88:02:41:19`)

বর্তমানে ডিভাইসটি **অফলাইন**:
```
/ip/hotspot/host print ?address=10.102.5.46      → কিছু নেই
/ip/hotspot/active print ?user=146017110161      → কিছু নেই
/ip/dhcp-server/lease print ?mac-address=2E:...  → কিছু নেই
```

কিন্তু **দুটো cookie** পড়ে আছে:

```
user=2E:C1:88:02:41:19   mac-address=2E:C1:88:02:41:19   expires-in=4w7h   mac-cookie=true   ← স্বাভাবিক
user=?235308522474       mac-address=2E:C1:88:02:41:19   expires-in=3w6d   mac-cookie=false  ← বিকৃত
```

### ৩.১ `?235308522474` — এটা কেন গুরুত্বপূর্ণ

- username-এর শুরুতে একটা **`?`** — অর্থাৎ কোনো এক সময় portal **URL-এর query অংশটাই username হিসেবে পাঠিয়েছে** (পুরো সাইটে এমন cookie মাত্র **২টি**)।
- দ্বিতীয়টাও একই username, কিন্তু **অন্য MAC** (`C4:C1:7D:03:9B:EC`) — অর্থাৎ একই ভুল username দুইটা আলাদা ডিভাইসে ঢুকেছে।
- মোট cookie এই রাউটারে **৮২২টি** — তার মধ্যে এই ২টিই বিকৃত।

`cookie` ধাপটা `login-by` তালিকায় আছে, তাই এই ডিভাইস reconnect করলেই hotspot ওই ভুল username দিয়ে auth চেষ্টা করবে → ব্যর্থ/ধীর → auth slot দখল → তারপর ইউজার ফর্মে চাপলে **"already authorizing"**।

---

## ৪. যেগুলো ঠিক আছে (তাই এটা RADIUS-এর ভাঙন নয়)

| পরীক্ষা | ফল |
|---|---|
| `/system/clock` | `2026-12-13 14:32` · `Asia/Riyadh (+03:00)` = ঢাকা 17:32 · **NTP synchronized** |
| `/ping 192.46.212.67` (Primary) | **0% loss, 180 ms** ✅ |
| `/ping 188.42.81.135` (Cloud) | **0% loss, 150 ms** ✅ |
| `/ip hotspot print` | ৬টি hotspot server, সবগুলোতেই `proxy-status=running`, `invalid=false` ✅ |
| `/ip hotspot active print` | শতাধিক ইউজার online — hotspot সাধারণভাবে **কাজ করছে** ✅ |
| RADIUS config | ২টাই `disabled=false`, `service=login,hotspot`, `require-message-auth=yes-for-request-resp` |

⇒ সমস্যাটা **সার্বিক ভাঙন নয়** — নির্দিষ্ট কিছু ডিভাইসের **auth collision**, যেটা মাঝে মাঝে সাধারণ ইউজারকেও ধাক্কা দেয়।

---

## ৫. কেন "বারবার চাপলে" সমস্যা বাড়ে

RouterOS-এর নিয়ম:

```
উপরের লাইনগুলোই লগে আছে — যেমন user 379275625692 (10.101.0.185):
14:27:46   login failed: already authorizing, retry later
14:27:48   login failed: already authorizing, retry later
14:27:49   login failed: already authorizing, retry later
14:27:58   login failed: already authorizing, retry later
```

১২ সেকেন্ডে ৪ বার — ইউজার দ্রুত বারবার চাপলে **প্রতিবারই একই error**।
সঠিক নিয়ম: **একবার চাপুন → ১০–১৫ সেকেন্ড অপেক্ষা করুন**। তাড়াহুড়ো করলে কখনোই ঢুকবে না।

---

## ৬. স্থায়ী সমাধান (আপনার অনুমোদন ছাড়া কিছুই করিনি)

### ধাপ ১ — বিকৃত cookie পরিষ্কার (২টি row, সবচেয়ে নিরাপদ)

```ros
/ip hotspot cookie remove [find user="?235308522474"]
```

⇒ ওই দুই ডিভাইসের ভুল username আর auth slot দখল করবে না।

### ধাপ ২ — `login-by`-তে `mac` আগে থাকা কমানো

⚠️ **সতর্কতা:** এই রাউটারে বহু ইউজার **MAC দিয়েই** login করছে (`active` লিস্টে `user=6E:2B:38:02:F8:2B`, `user=CE:59:67:EA:A3:5B` ইত্যাদি)। তাই সব profile-এ `mac` বাদ দিলে তাদের auto-login বন্ধ হয়ে যাবে — এটা ব্যবসায়িক সিদ্ধান্ত, আমি নিজে থেকে করব না।

কম ঝুঁকির বিকল্প: শুধু **যে hotspot-এ সমস্যা** (`hsprof4` = ether2-saleh) সেখানে বদলানো:

```ros
/ip hotspot profile set hsprof4 login-by=cookie,http-pap,mac-cookie
```

### ধাপ ৩ — MAC-auth স্ট্রমের মূল উৎস বন্ধ (`6E:2B:38:02:F8:2B`)

ওই ডিভাইসটা নিজেই NAT করা একটা রাউটার (এক MAC, ৮+ IP)। তার MAC হাজারবার auth করানোর মানে নেই। দুটো পথ:

```ros
# (ক) ওই MAC-কে bypass করে দেওয়া — সে নিজেই NAT করছে
/ip hotspot ip-binding add mac-address=6E:2B:38:02:F8:2B type=bypassed comment="wave bansar shared router"

# (খ) অথবা ওই hotspot-এ per-MAC IP সংখ্যা কমানো (20 → 5)
/ip hotspot set hs-ether5-wave-bansar addresses-per-mac=5
```

(ক) করলে RADIUS লোড ও ৩০৮টি error একসাথে কমে যাবে। তবে ওই রাউটারের পেছনের ইউজাররা আর আলাদা করে login করতে পারবে না — এটাও আপনার সিদ্ধান্ত।

### ধাপ ৪ — RADIUS timeout কমানো (ঐচ্ছিক)

দুটো সার্ভারই সচল ও ১৫০–১৮০ ms দূরত্বে, তাই ৩s/৫s দরকারের চেয়ে বেশি:

```ros
/radius set [find address=192.46.212.67] timeout=2s
/radius set [find address=188.42.81.135] timeout=3s
```

⇒ auth slot কম সময় দখলে থাকবে → collision কমবে।

### ধাপ ৫ — portal-এ `?` username-এর উৎস খোঁজা (platform-side)

দুইটা আলাদা MAC-এ **একই** ভুল username `?235308522474` ঢুকেছে — এটা portal/বিলিং সিস্টেমের দিকের বাগ হতে পারে (URL query-কে username ধরে নিচ্ছে)। Torongo প্ল্যাটফর্মের দিকে এটা জানানো দরকার।

---

## ৭. এখনই ইউজারকে যা বলবেন

1. Wi-Fi বন্ধ করে **আবার চালু** করুন
2. Portal এলে username/password **একবার** দিয়ে **Login** চাপুন
3. **১০–১৫ সেকেন্ড কিছু করবেন না** — বারবার চাপলে `already authorizing, retry later` আবার আসবে
4. তাতেও না হলে ফোনের browser-এ `http://10.102.0.1` খুলে আবার চেষ্টা করুন

---

## ৮. যাচাইয়ের কমান্ড (লাইভ)

```ros
/ip hotspot active print where user=146017110161    → session এলে সফল
/ip hotspot host print                              → authorized=true
/log print where topics~"hotspot"                    → "already authorizing" কমেছে কি না
/ip hotspot cookie print where user~"\?"            → খালি হওয়া উচিত
```

---

## ৯. নোট

- এই ফাইলে কোনো password নেই (API credential কোথাও লেখা হয়নি)।
- এই সেশনে কোনো write/config change করা হয়নি — শুধু `/print`, `/ping`, `/log`।
- `wifinet-10036` / `TNRVoice` — স্পর্শ করা হয়নি।
