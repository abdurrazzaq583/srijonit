# Hotspot-এ PPPoE-স্টাইল Always-On + মাসিক বিলিং — ফিজিবিলিটি রিপোর্ট

**তারিখ:** ২০২৬-১২-১০
**প্রেক্ষাপট:** Torongo MikroTik hotspot (৬টি server, RADIUS-চালিত)
**প্রশ্ন:** PPPoE ইউজারের মতো একবার কানেক্ট → আর ডিসকানেক্ট নয় → মাসে বিল → মেয়াদ থাকলে লাইন চলবে। মোবাইল অ্যাপ দিয়েও মেয়াদ নিয়ন্ত্রণ। কিন্তু **প্রোটোকল হটস্পটই থাকবে**।

---

## ১) সংক্ষিপ্ত উত্তর

**হ্যাঁ, সম্ভব — হটস্পট প্রোটোকল রেখেই।** তবে তিনটা সত্য পরিষ্কার করা দরকার:

1. **হটস্পট কখনোই PPPoE-এর মতো persistent L2 সেশন নয়।** PPPoE-তে ইউজারের ডিভাইসে PPP client থাকে; ফোনে (Android/iOS) নেটিভ PPPoE client **নেই**, তাই ফোনে PPPoE অসম্ভব। কিন্তু হটস্পটে **MAC-login + MAC-cookie** দিয়ে ব্যবহারিকভাবে একই অনুভূতি দেওয়া যায় — ইউজার আর লগইন পেজ দেখবে না, Wi-Fi-তে ঢুকলেই নিজে থেকে কানেক্ট।
2. **"কখনো ডিসকানেক্ট হবে না" — ১০০% গ্যারান্টি দেয়া যায় না।** Wi-Fi sleep, ফোন রিবুট, রাউটার রিবুট, RADIUS session-timeout — এসবেই সেশন ভাঙে। কিন্তু MAC-cookie থাকলে **পুনরায় লগইন স্বয়ংক্রিয় ও অদৃশ্য** (১-২ সেকেন্ড), তাই ইউজার টের পায় না।
3. **অ্যাপ একা নেট চালু/বন্ধ করতে পারে না।** অ্যাপ আনইনস্টল করলেই বাইপাস। আসল এনফোর্সমেন্ট থাকবে **RADIUS-এ (মেয়াদ) + রাউটারে (CoA/Disconnect)**; অ্যাপ শুধু স্ট্যাটাস, বিল, পেমেন্ট, নোটিফিকেশন আর অটো-লগইনের সুবিধা দেবে।

---

## ২) আপনার বর্তমান সেটআপে ইতিমধ্যে যা আছে (লাইভ যাচাই)

| বিষয় | বর্তমান মান | রিপোর্টের জন্য তাৎপর্য |
|---|---|---|
| Hotspot servers | ৬টি (`hotspot1`, `hs-ether2-saleh` … `hs-ether6`) | সব জায়গায় একই নীতি প্রয়োগ করা যাবে |
| Profile `login-by` | `mac,cookie,http-pap,mac-cookie` | **MAC-login + mac-cookie আগেই চালু** |
| `add-mac-cookie` | `true`, timeout `3d` | ডিভাইস ৩ দিন পর্যন্ত ক্রেডেনশিয়াল ছাড়া অটো-লগইন |
| RADIUS | `188.42.81.135` (Torongo RADIUS Cloud), `use-radius=true`, accounting interim `5m` | মাসিক প্ল্যান/মেয়াদ এখান থেকেই নিয়ন্ত্রণ হচ্ছে |
| Active session | **৩৬৩টি**, এর মধ্যে অনেকগুলো `login-by=mac-cookie` | বাস্তবে অটো-লগইন কাজ করছে |
| Cookies | **১২৫১টি** | ডিভাইস-ভিত্তিক অটো-লগইন বড় পরিসরে চলছে |
| RADIUS Incoming (CoA) | **`accept=true`, port `4799`** | মেয়াদ শেষে/পেমেন্টের পর তাৎক্ষণিক কাট/আনলক করা যাবে |
| Local hotspot user | **০টি** (সব RADIUS) | ইউজার ম্যানেজমেন্ট কেন্দ্রীয়, ভালো |
| Walled-garden | মাত্র **১টি entry** | ⚠️ মেয়াদ শেষে ইউজার পেমেন্ট সাইট খুলতে পারবে না — যোগ করতে হবে |
| Session timeout (profile) | `idle-timeout=3h`, `keepalive-timeout=3h` | ৩ ঘণ্টা নিষ্ক্রিয় থাকলে সেশন পড়ে যায় → "কখনো ডিসকানেক্ট নয়" নীতির সাথে সাংঘর্ষিক |

**মানে: কাজের ৮০% আগেই হয়ে আছে। বাকি ২০% হলো টাইমআউট টিউনিং + মেয়াদ-এনফোর্সমেন্ট + walled-garden + (ঐচ্ছিক) অ্যাপ।**

---

## ৩) PPPoE vs Hotspot-MAC vs 802.1X

| দিক | PPPoE | Hotspot + MAC-login/cookie | Wi-Fi 802.1X (WPA-Enterprise) |
|---|---|---|---|
| ফোনে সরাসরি চলে? | ❌ (শুধু রাউটার/CPE) | ✅ | ✅ |
| প্রোটোকল | PPP | **Hotspot (আপনার শর্ত পূরণ)** | 802.1X/EAP |
| প্রথমবার লগইন | ইউজার/পাস | পোর্টালে ইউজার/পাস (বা ম্যাক-অনুমোদন) | Wi-Fi সেটিংসে ইউজার/পাস একবার |
| পরেরবার | অটো | **অটো (mac-cookie)** | অটো (সেভ করা credentials) |
| ইউজার লগইন পেজ দেখে? | না | **না (cookie থাকলে)** | না |
| টানেল-সদৃশ সেশন | ✅ | ❌ (সেশন-ভিত্তিক) | আধা |
| এনফোর্সমেন্ট | PPP/RADIUS | **RADIUS + CoA** | RADIUS |
| সেটআপ জটিলতা | মাঝারি | **কম (আপনার ক্ষেত্রে প্রায় শেষ)** | বেশি (RADIUS EAP + AP সাপোর্ট) |

---

## ৪) লেভেল A — "Always-On" অনুভূতি (আজই সম্ভব, খরচ ০)

লক্ষ্য: লগইন করা ইউজার **inactivity/keepalive-এর কারণে আর ড্রপ না হয়**; Wi-Fi খোলে-বন্ধ হলে MAC-cookie-তে চুপচাপ ফিরে আসে।

```rsc
# ১) সব hotspot profile-এ MAC-login ও cookie নিশ্চিত
/ip hotspot profile set [find] login-by=mac,cookie,mac-cookie,http-pap
/ip hotspot profile set [find] mac-cookie-timeout=7d

# ২) লগইন করা ইউজারের জন্য কোনো idle/keepalive টাইমআউট নয়
/ip hotspot user profile set [find] add-mac-cookie=yes
/ip hotspot user profile set [find] session-timeout=0
/ip hotspot user profile set [find] idle-timeout=none
/ip hotspot user profile set [find] keepalive-timeout=none

# ৩) (ঐচ্ছিক) unauth ক্লায়েন্টের এন্ট্রি পরিষ্কার রাখতে server-level টাইমআউট ছোট রাখুন
/ip hotspot set [find] idle-timeout=5m keepalive-timeout=5m
```

**গুরুত্বপূর্ণ সূক্ষ্মতা:**

- `session-timeout` **অবশ্যই `0`** থাকতে হবে। MikroTik ডকের মতে **session-timeout হলে mac-cookie-ও মুছে যায়** — তখন পরেরবার আবার লগইন পেজ আসবে।
- RADIUS যদি `Session-Timeout` পাঠায়, সেটা `0`-কে override করবে। তাই **RADIUS প্ল্যানে Session-Timeout = 0** রাখুন; মেয়াদ শেষে কাটবে **Disconnect-Request** দিয়ে (লেভেল B)।
- `mac-cookie-timeout` বাড়ালে (৭d–৩০d) কম লগইন লাগে; তবে বেশি দিলে পুরোনো ডিভাইসের কুকি জমে। ৭ দিন ভালো ব্যালান্স।
- `idle-timeout=none` মানে নিষ্ক্রিয় ইউজারও active থাকবে — IP/সেশন জমতে পারে। তাই `addresses-per-mac` (বর্তমানে ২০) এবং পুল সাইজ নজরে রাখুন।
- রাউটার রিবুটে active session হারায়; ডিভাইস সাথে সাথে auto re-login করবে। MAC-cookie সাধারণত টিকে থাকে, তবে নিশ্চিত থাকতে **ব্যাকআপ + cookie-সহ config** রাখুন।

**ফল:** ইউজার গতবারের মতোই লগইন করা থাকবে; ফোন sleep থেকে ফিরলে ১-২ সেকেন্ডে নিজে থেকে কানেক্ট।

---

## ৫) লেভেল B — মাসিক বিল + মেয়াদে অটো কাট (RADIUS + CoA)

আপনার RADIUS-এ (Torongo RADIUS Cloud) ইতিমধ্যে প্ল্যান/মেয়াদ আছে। যা দরকার:

| কাজ | কীভাবে |
|---|---|
| মেয়াদ শেষে নতুন লগইন আটকানো | RADIUS `Access-Reject` (account expired) |
| চলমান সেশন তাৎক্ষণিক কাটা | RADIUS → router **Disconnect-Request** (`/radius incoming` port **4799**) |
| পেমেন্ট হলেই পুনরায় চালু | RADIUS প্ল্যান রিনিউ → CoA (rate-limit/session-timeout) অথবা Disconnect করে সাথে সাথে re-login |
| স্পিড পরিবর্তন (আপগ্রেড/ডাউনগ্রেড) | **CoA** → `Mikrotik-Rate-Limit` লাইভ সেশনে প্রয়োগ, লগইন লাগে না |
| মেয়াদ শেষে ইউজার নিজে বিল দিতে পারবে | **walled-garden**-এ বিলিং/পেমেন্ট ডোমেইন allow (এখন মাত্র ১টি entry) |

**CoA-তে হটস্পট সেশন চেনার নিয়ম:** `Framed-IP-Address` (ডিভাইসের IP) দিয়ে। PPP-এর মতো `User-Name` একা যথেষ্ট নয়।

**যা যাচাই করতে হবে:**

1. RADIUS প্ল্যানে `Session-Timeout=0` (নইলে mac-cookie মুছে যাবে)।
2. CoA পাঠানোর port = **4799** (আপনার সেটআপে ডিফল্ট ৩৭৯৯ নয়)।
3. রাউটার ফায়ারওয়ালে RADIUS সার্ভার IP থেকে UDP/4799 accept — **drop rule-এর আগে**।
4. `/radius incoming monitor`-এ bad-requests শূন্য কি না।

```rsc
# CoA পোর্ট নিশ্চিত (আপনার বর্তমান মান)
/radius incoming print
# ফায়ারওয়াল: RADIUS IP থেকে CoA allow (drop-এর আগে)
/ip firewall filter add chain=input action=accept protocol=udp \
  dst-port=4799 src-address=188.42.81.135 comment="RADIUS CoA" \
  place-before=[find where action=drop and chain=input]
```

**মাসিক বিল মডেল দুইভাবেই চলে:**

- **Prepaid:** টাকা দিলে ৩০ দিন মেয়াদ; শেষ হলে RADIUS auto-reject + disconnect।
- **Postpaid:** মাসের ১-৫ তারিখ বিল, না দিলে ৫ তারিখ রাত ১২টায় RADIUS-এ suspend → CoA disconnect।

---

## ৬) লেভেল C — মোবাইল অ্যাপ (Android/Flutter)

### ৬.১ অ্যাপ কী করতে পারবে

| ফিচার | সম্ভব? |
|---|---|
| মেয়াদ কত দিন বাকি, ডেটা ব্যবহার — দেখানো | ✅ (বিলিং API) |
| bKash/Nagad/কার্ডে বিল দেওয়া | ✅ (পেমেন্ট গেটওয়ে) |
| বিল দেওয়ার সাথে সাথে নেট চালু | ✅ (পেমেন্ট webhook → RADIUS CoA/Disconnect) |
| লগইন পেজ না খুলে অটো-লগইন | ✅ (অথবা MAC-cookie থাকলে অ্যাপেরই দরকার নেই) |
| মেয়াদ শেষের আগে পুশ নোটিফিকেশন | ✅ |
| অ্যাপ না থাকলে/আনইনস্টল করলে নেট বন্ধ রাখা | ❌ — RADIUS-ই করে |
| অন্য ডিভাইসে শেয়ার আটকানো | ✅ (MAC-বাইন্ডিং + `shared-users=1` / `Port-Limit`) |

### ৬.২ আর্কিটেকচার

```
[ফোন / অ্যাপ] --Wi-Fi--> [Torongo Hotspot: MAC-login + cookie]
      |                          |
      | (বিলিং API/HTTPS)        +--> [RADIUS: মেয়াদ/প্ল্যান/স্পিড]
      |                                     |
      v                                     v
[বিলিং ব্যাকএন্ড + পেমেন্ট गेटওয়ে] --CoA/Disconnect--> [RouterOS :4799]
```

### ৬.৩ ডেভেলপমেন্ট

| অংশ | কাজ | সময় (আন্দাজ) |
|---|---|---|
| Android/Flutter অ্যাপ | লগইন/স্ট্যাটাস/পেমেন্ট/নোটিফিকেশন | ৩-৫ সপ্তাহ |
| ব্যাকএন্ড API | ইউজার, বিল, রিনিউ, CoA | ২-৩ সপ্তাহ |
| পেমেন্ট ইন্টিগ্রেশন | bKash/Nagad/SSLCommerz | ১-২ সপ্তাহ |
| টেস্টিং + রোলআউট | — | ১ সপ্তাহ |

**বিকল্প:** আপনার RADIUS/Billing প্ল্যাটফর্মের (SmartISP/Splynx/ISPCube) নিজস্ব কাস্টমার অ্যাপ/পোর্টাল থাকলে সেটাই ব্যবহার করুন — নতুন অ্যাপ লেখার দরকার নেই।

### ৬.৪ অ্যাপের ফাঁদ

- **মুরগি-ডিম সমস্যা:** মেয়াদ শেষে ইন্টারনেট বন্ধ → অ্যাপ বিলিং সার্ভারে পৌঁছাতে পারে না। সমাধান: **walled-garden-এ বিলিং API + পেমেন্ট ডোমেইন allow** করুন।
- অ্যাপ ইনস্টল থাকলেই নেট চালু — এমনটা কেউ করতে পারবে না; অ্যাপ শুধু UX।
- অ্যাপে পাসওয়ার্ড রাখলে ফোন হারালে ঝুঁকি; টোকেন-ভিত্তিক লগইন রাখুন।

---

## ৭) বিকল্প: Wi-Fi 802.1X (সত্যিকারের "একবার সেট, চিরকাল অটো")

ফোনের Wi-Fi সেটিংসে একবার ইউজার/পাস দিলে WPA-Enterprise (802.1X) নেটওয়ার্কে ফোন নিজেই সবসময় কানেক্ট হয় — লগইন পেজ নেই, ম্যাক-কুকি লাগে না। RADIUS-এ মেয়াদ/স্পিড একইভাবে নিয়ন্ত্রণ হয়।
**কিন্তু:** এটি আর "হটস্পট প্রোটোকল" নয়, এবং AP/RADIUS-এ EAP সাপোর্ট + সার্টিফিকেট দরকার। চাইলে **আলাদা SSID** (premium) হিসেবে দুইটা পাশাপাশি চালানো যায় — সাধারণ গ্রাহক হটস্পটে, প্রিমিয়াম 802.1X-এ।

---

## ৮) ঝুঁকি ও সীমাবদ্ধতা

| ঝুঁকি | প্রভাব | প্রশমন |
|---|---|---|
| MAC spoofing | কেউ অন্যের MAC নকল করে ফ্রি নেট | `shared-users=1`, মাঝে মাঝে MAC re-bind, suspicious MAC-এ alert |
| ওপেন/শেয়ারড Wi-Fi | পাসওয়ার্ড চারদিকে ছড়ায় | WPA2-PSK + হটস্পট (দুই স্তর) |
| "কখনো ডিসকানেক্ট নয়" | ভুল প্রত্যাশা | যোগাযোগে "অটো-রিকানেক্ট" বলুন, "কখনোই বিচ্ছিন্ন নয়" নয় |
| সেশন জমা | IP/মেমরি শেষ | `addresses-per-mac`, পুল মনিটর, দৈনিক সেশন রিপোর্ট |
| RADIUS down | কেউ লগইন করতে পারবে না | লোকাল fallback user/profile বা secondary RADIUS |
| রাউটার রিবুট | সব সেশন রিসেট | MAC-cookie + auto re-login; ব্যাকআপ config |
| CoA port ভুল | মেয়াদ শেষেও নেট চলবে | ৪৭৯৯ পোর্ট ও ফায়ারওয়াল যাচাই, `/radius incoming monitor` |
| Walled-garden কম | মেয়াদ শেষে বিল দেওয়াও বন্ধ | পেমেন্ট/বিলিং ডোমেইন allow |

---

## ৯) প্রস্তাবিত রোলআউট

| ধাপ | কাজ | সময় | খরচ |
|---|---|---|---|
| **১** | user-profile-এ `session-timeout=0`, `idle/keepalive=none`, `mac-cookie-timeout=7d` | ৩০ মিনিট | ০ |
| **২** | RADIUS-এ `Session-Timeout=0` নিশ্চিত; মেয়াদ-শেষে CoA/Disconnect টেস্ট; walled-garden পেমেন্ট ডোমেইন | ১-২ দিন | ০ |
| **৩** | পেমেন্ট/বিলিং প্ল্যাটফর্মে auto-renew + SMS/পুশ রিমাইন্ডার | ১ সপ্তাহ | প্ল্যাটফর্ম-নির্ভর |
| **৪** | (ঐচ্ছিক) কাস্টমার অ্যাপ বা হোয়াইট-লেবেল পোর্টাল | ৪-৬ সপ্তাহ | ডেভ + গেটওয়ে ফি |
| **৫** | (ঐচ্ছিক) প্রিমিয়াম 802.1X SSID | ১-২ সপ্তাহ | AP/RADIUS সাপোর্ট সাপেক্ষে |

---

## ১০) এক লাইনে সুপারিশ

**আপনার নেটওয়ার্কে "PPPoE-স্টাইল always-on" ইতিমধ্যেই ৮০% তৈরি — শুধু session/idle/keepalive টাইমআউট শূন্য করে RADIUS-এ Session-Timeout=0 রাখুন; মাসিক বিল RADIUS মেয়াদ + CoA (port 4799) দিয়ে করুন; অ্যাপকে এনফোর্সমেন্ট নয়, শুধু UX/পেমেন্ট স্তর হিসেবে রাখুন।** প্রোটোকল হটস্পটই থাকবে, PPPoE-তে যাওয়ার দরকার নেই (ফোনে সম্ভবও নয়)।

---

## ১১) লাইভ অডিট — ২০২৬-১২-১০ (ইউজারের পরিবর্তনের পর)

### ১১.১ পরিবর্তনের লগ (Winbox, `Torongo@10.10.0.1`)

| সময় | কী বদলানো হয়েছে |
|---|---|
| 07:11:08 | `TNRVoice` L2TP ক্লায়েন্ট `disabled=yes` |
| 07:17:39 | hotspot **user profile default**: `mac-cookie-timeout=4w2d` (৩০ দিন) |
| 07:17:56–07:18:52 | ৯টি hotspot **profile**: `http-cookie-lifetime=4w2d` |
| 07:19:22–07:19:49 | ৬টি hotspot **server**: `idle-timeout=none`, `keepalive-timeout=none`, `login-timeout=none` |

### ১১.২ লাইভ ফল

| মেট্রিক | মান |
|---|---|
| Active session | **৩৭৪** |
| MAC cookies | **১২৫৭** |
| Login-by | `mac-cookie` ২৪৩ · `mac` ৭৬ · `http-pap` ৩৬ · `cookie` ১৫ |
| Tunnel (Mumbai) | connected, `10.60.0.99 ↔ 10.60.0.1`, ৩৪/৩৪ route active, ~৩৪ Mbps লাইভ |
| RADIUS | `188.42.81.135`, auth `2812` / acct `2813`, CoA port `4799` |
| **CoA/Disconnect requests** | **০ (শূন্য)** |
| Walled-garden | ১টি (`*torongo.app`) |

### ১১.৩ ⚠️ ধরা পড়া সমস্যা

1. **RADIUS-ই টাইমআউট পাঠাচ্ছে, রাউটার সেটিং ওভাররাইড হচ্ছে:**
   - ৩২০টি সেশনে `idle-timeout=3h`, `keepalive-timeout=3h`
   - ৩৬টি সেশনে `idle-timeout=15m`, `keepalive-timeout=2m`
   - মাত্র ১৮টি নতুন সেশনে টাইমআউট নেই
   - অর্থাৎ user-profile/server-এর `none` শুধু RADIUS-নিরপেক্ষ সেশনে কাজ করছে।
     **RADIUS প্ল্যানে `Idle-Timeout=0` / `Keepalive-Timeout=0` পাঠাতে হবে।**
2. **মেয়াদ-শেষে কাটা এখনো নিশ্চিত নয়:** কোথাও `session-timeout` নেই এবং
   `CoA/Disconnect requests = 0`। ফলে মেয়াদ শেষ হলেও **চলমান সেশন চলতেই থাকতে পারে**
   (বিশেষ করে যে ইউজার সারাক্ষণ ট্রাফিক করে)। RADIUS Disconnect (port 4799) টেস্ট করা জরুরি।
3. **Server-level `idle/keepalive=none`** মানে unauthorized host entry কখনো পরিষ্কার হয় না →
   host table বাড়তে থাকবে। server-level-এ `5m–1h` রাখা ভালো (authorized ইউজারের মান
   RADIUS/profile থেকে আসবে)।
4. **Walled-garden-এ পেমেন্ট সাইট নেই** → মেয়াদ শেষে ইউজার অনলাইনে বিল দিতে পারবে না।
5. `06:42:31`-এ একবার `login failed: RADIUS server is not responding` — মনিটর করুন।
6. `TNRVoice` এখন `disabled=yes` — ইচ্ছাকৃত হলে ঠিক; প্রোডাকশন ভয়েস হলে খেয়াল করুন।
7. System identity এখন `Mikroitk1-05b71e65-ddf5-449d-a86e-634cf0849557` — অটো-জেনারেটেড
   নামের মতো; আপনি নামকরণ না করলে একবার যাচাই করুন।

### ১১.৪ কাঙ্ক্ষিত (always-on) সেটিংস

| জায়গা | মান |
|---|---|
| RADIUS plan/profile | `Idle-Timeout=0`, `Session-Timeout=0`, `Keepalive` পাঠাবে না |
| Hotspot user profile | `session-timeout=0`, `idle-timeout=none`, `keepalive-timeout=none` |
| Hotspot server (unauth) | `idle-timeout=5m–1h`, `keepalive-timeout=5m–1h` |
| মেয়াদ শেষ | RADIUS **Disconnect** (port 4799) — CoA monitor-এ requests বাড়তে হবে |

---

## ১২) ইউজার-লেভেল চেক — ২০২৬-১২-১০ ০৭:৪০ (৬টি নির্দিষ্ট অ্যাকাউন্ট)

### ১২.১ ফলাফল: ৩টি অনলাইন, ৩টি অফলাইন

| Username | MAC | স্ট্যাটাস | সার্ভার / IP | আপটাইম | আইডল | লগইন-বাই |
|---|---|---|---|---|---|---|
| `166177630684` | E2:DA:EB:E5:81:5F | ✅ **অনলাইন** | hotspot1 · 10.101.0.33 | 1h04m | 25m | mac-cookie |
| `106754607476` | D2:B5:D1:BC:D6:46 | ✅ **অনলাইন** | hotspot1 · 10.101.1.165 | 34m | 29m | mac-cookie |
| `341335110373` | 0E:0C:22:61:8E:F4 | ✅ **অনলাইন** | hotspot1 · 10.101.1.137 | 1h06m | 1h05m | mac-cookie |
| `231772961248` | 76:2E:B1:6F:87:50 | ⏸ অফলাইন | host: hs-ether2-saleh · 10.102.0.156 | — | 1h06m | — |
| `710659735110` | 3E:2D:BB:D0:BC:33 | ⏸ অফলাইন | host: hs-ether2-saleh · 10.102.3.89 | — | 1h30m | — |
| `825287188114` | F2:E8:43:93:53:0C | ⏸ অফলাইন | host: hs-ether2-saleh · 10.102.2.66 | — | 55m | — |

**গুরুত্বপূর্ণ:** ছয়জনের **কেউই** `login failed` লগে নেই — অর্থাৎ RADIUS-এ credential/মেয়াদ ঠিক আছে।
অফলাইন তিনজনের host entry আছে কিন্তু `authorized=false` — মানে ডিভাইস **নেটওয়ার্কে নেই/স্লিপে**
(১ ঘণ্টা ধরে প্যাকেট নেই), ব্লকড নয়। ফিরে এলে cookie থেকে নিজে থেকেই লগইন হবে।

Cookie মেয়াদ (অটো-লগইন কত দিন টিকবে): `166177630684` ২d১৫h · `231772961248` ২d১৫h ·
`106754607476` ২d২৩h · `710659735110` ১২h · `341335110373` ২d২৩h · `825287188114` ২২h–২d২৩h।
এগুলো পুরোনো ৩-দিনের কুকি; নতুন কুকি এখন **৪ সপ্তাহ** (যাচাইয়ে ৩টি কুকি `4w1d23h` দেখাচ্ছে)।

### ১২.২ সাম্প্রতিক লগইন-ফেইলের কারণ (০৬:৩৩–০৭:৪০, ১৬০ লাইন ≈ ৮০টি চেষ্টা)

| কারণ | সংখ্যা | মানে |
|---|---|---|
| `User "<MAC>" was not found or is unauthorized` | **১৩৮ (~৮৬%)** | RADIUS ওই MAC-কে চেনে না — র্যান্ডমাইজড/নতুন MAC, RADIUS-এ অ্যাকাউন্ট নেই |
| `already authorizing, retry later` / `mac auth is already in progress` | ~১০ | RADIUS ধীর → ডিভাইস আবার চেষ্টা করছে |
| `RADIUS server is not responding` (06:42:31) + `Authentication backend error` (06:42:51) | ২ | RADIUS-এর সাময়িক লেটেন্সি/টাইমআউট (`timeout=5s`) |
| `1633 5659 8798`, `12345678`, `123456789` (10.103.2.150) | ~৭ | ম্যানুয়াল/টেস্ট লগইন চেষ্টা — ওই IP-র দিকে নজর রাখুন |

**সবচেয়ে বেশি ফেল করা MAC:** `62:FD:E7:4B:3D:73` (১৪ চেষ্টা), `1E:25:5F:74:C4:51` (১১),
`0E:5B:D8:CC:A0:67` (১০) — সবগুলোই locally-administered (র্যান্ডমাইজড) MAC, RADIUS-এ নিবন্ধিত
নয় বলেই বারবার ফেল করছে।

### ১২.৩ করণীয়

1. র্যান্ডমাইজড MAC গ্রাহকের জন্য RADIUS-এ **username/password লগইন** বাধ্যতামূলক করা
   (অথবা গ্রাহককে "Private Wi-Fi address" বন্ধ করতে বলা) — নাহলে বারবার reject হবে।
2. RADIUS `timeout=5s` → প্রয়োজনে `8s–10s`; সাথে RADIUS-এর লেটেন্সি মনিটর।
3. `10.103.2.150` থেকে র‍্যান্ডম ইউজারনেম চেষ্টা — কে/কী যাচাই করুন।
4. অফলাইন তিনজনের ক্ষেত্রে আলাদা কিছু করার নেই; গ্রাহক অনলাইনে এলে cookie-তে অটো-লগইন হবে।

---

## সংশ্লিষ্ট ফাইল

- `whatsapp-vpn-chr-package/README.md` — হটস্পট প্যাকেজ ও বিলিং নোট (§৭)
- `whatsapp-vpn-chr-package/TUNNEL-PERFORMANCE-ANALYSIS.md` — RADIUS per-user 100M/100M লিমিট
- `whatsapp-vpn-chr-package/MUMBAI-SERVER-LIVE.md` — RADIUS/সার্ভার রেফারেন্স
