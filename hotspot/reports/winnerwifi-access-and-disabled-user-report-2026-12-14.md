# রিপোর্ট: `vpn.winnerwifi.com:9274` কনফিগ অ্যাক্সেস-চেষ্টা + "disabled user তবু active" ব্যাখ্যা

- **তারিখ:** ২০২৬-১২-১৪
- **দেওয়া ডেটা:** Address `vpn.winnerwifi.com:9274`, একটি username/password (এই ফাইলে লেখা হয়নি)
- **উদ্দেশ্য:** (১) ওই MikroTik-এর কনফিগ দেখে রিপোর্ট, (২) hotspot-এ user `disabled` থাকলেও Active-এ চলার কারণ
- **ফলাফল:** ❌ **রাউটারে ঢোকা যায়নি — API/সার্ভিস উত্তর দিচ্ছে না।** নিচে প্রমাণ ও করণীয়।

---

## ১. অ্যাক্সেস-চেষ্টার প্রমাণ (read-only probe)

| টেস্ট | ফল |
|---|---|
| `vpn.winnerwifi.com` → A record | **103.17.150.123** |
| ICMP ping (৩টি) | ✅ **9–10 ms, 0% loss** — হোস্ট জীবিত |
| TCP 9274 | ✅ connect হয় (`Test-NetConnection = True`) |
| TCP 8291 (Winbox), 8728 (API), 8729 (API-SSL), 80, 22 | ❌ **সব closed** |
| TCP 443 | connect হয়, কিন্তু **TLS/HTTP কোনোটাই উত্তর দেয় না** |
| 9274-এ plaintext API `login` | ❌ **0 bytes, timeout** |
| 9274-এ Winbox hello (`0x12`, `M2`) | ❌ 0 bytes |
| 443-এ TLS ClientHello (Schannel + .NET) | ❌ `SEC_E_ILLEGAL_MESSAGE` / timeout |
| 443-এ plaintext HTTP GET | ❌ 0 bytes, timeout |

### ব্যাখ্যা
প্যাকেট আসে (TCP accept হচ্ছে) কিন্তু **অ্যাপ্লিকেশন লেয়ার কিছুই ফেরত দিচ্ছে না** — এটি সাধারণত হয়:
1. **রিলে/ফরওয়ার্ডার, যার পিছনে রাউটার এখন যুক্ত নেই** (Torongo hub-এর মতো আর্কিটেকচার: `hub:port` → ক্লায়েন্ট রাউটারের API), অথবা
2. **ফায়ারওয়াল accept-করে-drop** (শুধু নির্দিষ্ট সোর্স IP অনুমোদিত), অথবা
3. ৯২৭৪ **API নয়** — Winbox/অন্য সার্ভিস, বা SSTP-জাতীয় VPN পোর্ট।

⇒ এই অবস্থায় **কনফিগ পড়া সম্ভব নয়**। অনুমান দিয়ে রিপোর্ট দিলে সেটা ভুল হবে, তাই থামলাম।

### যা দরকার (যেকোনো একটি)
| অপশন | কী লাগবে |
|---|---|
| A | রাউটারে **API (8728) চালু** + ওই পোর্টটি আসলে API — একই creds দিলেই আমি লাইভ রিপোর্ট দেব |
| B | যদি ৯২৭৪ **Winbox** হয়, API-র জন্য আলাদা পোর্ট দিন (যেমন `...:50016`-স্টাইল) |
| C | রাউটার থেকে **`/export hide-sensitive` ফাইল** (বা `.rsc`/`.backup`) দিলে স্ট্যাটিক অডিট করে বিস্তারিত রিপোর্ট দেব |
| D | রিলে ব্যবহার করলে: ওই রাউটার **hub-এ connected** কিনা দেখুন (`/system scheduler`/relay agent, অথবা hub প্যানেল) |

রাউটারের ভেতরে থেকে দ্রুত চেক (Winbox টার্মিনাল):
```rsc
/ip service print
/ip firewall filter print
/interface print
/log print
```
`api` সার্ভিস `disabled=yes` থাকলে বা `input` চেইনে `drop` থাকলে বাইরে থেকে ঢোকা যাবে না — এটাই সবচেয়ে সাধারণ কারণ।

---

## ২. "hotspot user-এ disabled, কিন্তু Active-এ চলছে" — কেন হয়

এটা RouterOS-এ **স্বাভাবিক আচরণ**, কোনো বাগ নয়। ৬টি কারণ ممكن; প্রতিটির যাচাই-কমান্ড দেওয়া হলো।

### (ক) সেশন আগেই শুরু হয়েছিল — disable করলে সেশন কাটে না ⭐ সবচেয়ে সম্ভাব্য
`/ip hotspot user disable` করলে **বিদ্যমান active session বন্ধ হয় না**। সেশন চলতে থাকে যতক্ষণ না:
- `idle-timeout` (আপনার সেটআপে 30m) শেষ হয়, বা
- `keepalive-timeout` (5m) পার হয়, বা
- ম্যানুয়ালি সরানো হয়।

**যাচাই:**
```rsc
/ip hotspot user print where name="<user>"
/ip hotspot active print detail
```
Active-এর `uptime` যদি user disable করার সময়ের **আগে** শুরু হয়ে থাকে ⇒ এটাই কারণ।

**সঙ্গে সঙ্গে কাটাতে:**
```rsc
/ip hotspot active remove [find where user="<user>"]
# অথবা সব সেশন
/ip hotspot active remove [find]
```

### (খ) আসলে RADIUS authenticate করছে
hotspot profile-এ `use-radius=yes` থাকলে লোকাল user disabled হলেও **RADIUS-এ একই নাম থাকলে লগইন সফল হয়**। Active-এ `radius=true` দেখাবে।
**যাচাই:** `/ip hotspot active print detail` → `radius=true` হলে নিশ্চিত। `/radius print`, `/log print`-এ `login failed` না থাকলেও বোঝা যায়।

### (গ) MAC-cookie লগইন
profile-এ `login-by=mac` এবং `add-mac-cookie` থাকলে ডিভাইস একবার লগইন করার পর **কুকি দিয়েই ঢোকে** — তখন Active-এ `user=<MAC>` (যেমন `AE:1F:22:6E:3A:1D`) দেখায়, কোনো ইউজারনেম নয়।
**যাচাই:** `/ip hotspot cookie print`, `/ip hotspot active print detail` → `login-by=mac`।
**মুছতে:** `/ip hotspot cookie remove [find where user="<MAC>"]`

### (ঘ) অন্য সার্ভারে সেশন
একাধিক hotspot server থাকলে (`server=hotspot1`) usuario এক সার্ভারে disabled, কিন্তু Active অন্য সার্ভারে (`server=hotspot2`) চলছে।
**যাচাই:** `/ip hotspot active print detail` → `server=` ফিল্ড।

### (ঙ) `ip-binding type=bypassed`
bypass binding থাকলে ওই MAC সবসময় অনলাইন দেখায়, user disabled থাকুক বা না।
**যাচাই:** `/ip hotspot ip-binding print detail`

### (চ) স্ক্রিপ্ট/সিডিউলার আবার চালু করছে
কোনো `/system scheduler` বা `/system script` (বা RADIUS/User-Manager) user আবার enable করছে, বা MAC যোগ করছে।
**যাচাই:** `/system scheduler print`, `/system script print`, `/log print`।

### কীভাবে "ইচ্ছাকৃতভাবে" এটা করা হয়
সাধারণ প্র্যাকটিস (বিশেষত রিসেলার সেটআপে):
1. লোকাল `/ip hotspot user` তালিকা শুধু **রেফারেন্স/ব্যাকআপ** — আসল অথেন্টিকেশন RADIUS প্যানেল থেকে।
2. তাই লোকাল user `disabled=yes` রাখা হয় যাতে কেউ লোকাল পাসওয়ার্ড দিয়ে ঢুকতে না পারে, কিন্তু RADIUS/MAC-কুকি দিয়ে গ্রাহক চলতে থাকে।
3. সেশন না কাটার সুবিধা নিয়ে **"disable = নতুন লগইন বন্ধ"** হিসেবে ব্যবহার করা হয় (পুরোনো কানেকশন চালু থাকে)।
4. MAC-ভিত্তিক লগইনে গ্রাহকের ডিভাইস কুকি পেলে ইউজারনেম/পাসওয়ার্ড ছাড়াই ঢোকে — Active-এ MAC দেখায়।

---

## ৩. যাচাইয়ের এক-প্যাকেট কমান্ড (ওই রাউটারে ঢুকতে পারলে)

```rsc
/ip hotspot user print detail
/ip hotspot active print detail
/ip hotspot cookie print
/ip hotspot ip-binding print
/ip hotspot profile print detail
/radius print
/system scheduler print
/log print
```
এই আউটপুট পেলে ঠিক কোন কারণ (ক/খ/গ/ঘ/ঙ/চ) সক্রিয় তা এক লাইনে বলে দেওয়া যাবে।

---

*সব নেটওয়ার্ক-প্রমাণ এই ওয়ার্কস্টেশন থেকে read-only probe (DNS, TCP connect, TLS ClientHello, API/Winbox hello, ICMP) — কোনো কনফিগ পরিবর্তন কোথাও করা হয়নি। কোনো password/credential এই ফাইলে নেই।*
