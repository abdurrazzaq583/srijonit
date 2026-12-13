# Slot 50008 — Hotspot login page আসছে না: কারণ ও প্রমাণ

তারিখ: 2026-12-13 · ধরন: **read-only diagnosis** (কোনো config change করা হয়নি)
প্রবেশ: `38.60.235.19:50008` (API 8728 relay) · user `Torongo`
ডিভাইস: **`Sarker-ca9661ed-dfaf-4cf0-9c93-ab07e84ea9f3`** · **CCR1036-8G-2S+** · ROS **7.24.6 (long-term)** · uptime 1w6d
Hotspot: `hotspot1` → interface **`VLAN-H-901`** (vlan-id 901, parent `ether2`, comment "Hotspot VLAN 901 (Sarker)")
Router address: `192.168.56.80/20` · dns-name `wifi.login` · profile `hsprof2`

---

## ০. এক নজরে

| প্রশ্ন | উত্তর |
|---|---|
| Hotspot চালু আছে? | **হ্যাঁ** — enabled, `proxy-status=running`, `invalid=false` |
| Portal ফাইল আছে? | **হ্যাঁ** — `login.html` 50,259 B + আরও ৭টি ফাইল |
| ক্লায়েন্ট ধরা পড়ছে? | **হ্যাঁ** — ৩টি device live, সবাই `authorized=false` |
| Redirect কাজ করছে? | **হ্যাঁ** — HTTP → `192.168.56.80:64874`, reply ফিরছে |
| তাহলে কোথায় আটকে? | **302 redirect-এর পরে** — ক্লায়েন্ট পেজ লোড করতে পারছে না |
| প্রধান সন্দেহ (৩টি) | ১) DHCP DNS দিচ্ছে না · ২) `login-by=mac` আগে + RADIUS-only auth · ৩) HTTPS portal নেই (certificate শূন্য) |

---

## ১. যা ঠিক আছে (প্রমাণসহ)

### ১.১ Hotspot সার্ভার সচল

```
/ip hotspot print
name=hotspot1  interface=VLAN-H-901  profile=hsprof2
idle-timeout=30m  keepalive-timeout=5m  addresses-per-mac=20
ip-of-dns-name=192.168.56.80  proxy-status=running  invalid=false  disabled=false
```

### ১.২ Portal ফাইল সবই আছে

```
/ip hotspot profile hsprof2
html-directory=sarker-computers-offline-portal-2026-12-13
dns-name=wifi.login   hotspot-address=192.168.56.80
```

```
/file print
sarker-computers-offline-portal-2026-12-13/login.html     50,259 B
sarker-computers-offline-portal-2026-12-13/alogin.html     1,232 B
sarker-computers-offline-portal-2026-12-13/status.html     2,740 B
sarker-computers-offline-portal-2026-12-13/logout.html       904 B
sarker-computers-offline-portal-2026-12-13/error.html      1,029 B
sarker-computers-offline-portal-2026-12-13/md5.js          3,388 B
sarker-computers-offline-portal-2026-12-13/redirect.html     115 B
sarker-computers-offline-portal-2026-12-13/rlogin.html       115 B
```

⇒ ৮টি প্রয়োজনীয় ফাইলই উপস্থিত। **ফাইল হারানো নয়।**

### ১.৩ ক্লায়েন্ট ধরা পড়ছে ও redirect হচ্ছে

```
/ip hotspot host print
OnePlus-Nord-CE5  CE:3E:76:35:D4:A2  192.168.56.45  authorized=false  found-by=TCP :38748 -> 8.8.8.8:853
Redmi-Note-11     AE:6D:AF:62:4B:FD  192.168.56.64  authorized=false  found-by=TCP :46928 -> 57.144.160.3:443
(3rd)             DC:8D:91:E2:DB:53  192.168.56.3   authorized=false  found-by=TCP :49688 -> 57.144.142.3:443
```

Conntrack-এ redirect প্রমাণ:

```
protocol=tcp  src=192.168.56.45:39562  dst=142.251.223.227:80
reply-src=192.168.56.80:64874          tcp-state=established
orig-packets=2  orig-bytes=112   repl-packets=2  repl-bytes=120   seen-reply=true   dstnat=true
```

⇒ ক্লায়েন্টের HTTP সত্যিই `192.168.56.80:64874`-এ ঘুরিয়ে দেওয়া হচ্ছে, আর proxy **উত্তর দিচ্ছে** (120–180 বাইট = ছোট একটা **302 redirect**)।

**অর্থাৎ hotspot ভাঙা নয় — redirect-এর পরের ধাপে আটকে আছে।**

---

## ২. মূল সমস্যা — ৩টি স্তরে

### সমস্যা ১ — DHCP ক্লায়েন্টকে DNS দিচ্ছে না ⚠️ (প্রধান সন্দেহ)

```
/ip dhcp-server network print
address=192.168.48.0/20   gateway=192.168.56.80   dns-none=true
```

`dns-none=true` মানে DHCP lease-এ **কোনো DNS server দেওয়া হচ্ছে না**।

কেন এতে login page আসে না:

```
ক্লায়েন্ট HTTP চায়  → 302 redirect পায়
                     → Location: http://wifi.login/login?...
                     → wifi.login resolve করতে DNS query পাঠাতে হয়
                     → DHCP কোনো DNS দেয়নি → পাঠানোর জায়গা নেই
                     → "site can't be reached" / সাদা পাতা
```

Hotspot নিজে DNS proxy (64872) চালায় এবং `wifi.login` → `192.168.56.80` resolve করে — **কিন্তু ক্লায়েন্টের কাছে DNS server-এর address থাকতেই হবে**, নাহলে সে query করবেই না।

### সমস্যা ২ — `login-by` তে `mac` সবার আগে + লোকাল user শূন্য ⚠️

```
/ip hotspot profile hsprof2
login-by=mac,cookie,http-pap,mac-cookie
mac-auth-mode=mac-as-username-and-password
use-radius=yes   radius-accounting=yes
```

```
/ip hotspot user print
→ শুধু built-in `default-trial`, কোনো manual user নেই
→ 16:40:19-এ `admin` user-ও মুছে ফেলা হয়েছে
```

লগে প্রতি ১০–২০ মিনিটে প্রতিটি ডিভাইসের auto-MAC-login ব্যর্থ হচ্ছে:

```
16:42:30  DC:8D:91:E2:DB:53 (192.168.56.3): trying to log in by mac
16:42:30  login failed: User "DC:8D:91:E2:DB:53" was not found or is unauthorized.
16:43:23  AE:6D:AF:62:4B:FD (192.168.56.64): trying to log in by mac
16:43:24  login failed: User "AE:6D:AF:62:4B:FD" was not found or is unauthorized.
16:43:30  CE:3E:76:35:D4:A2 (192.168.56.45): trying to log in by mac
16:43:30  login failed: User "CE:3E:76:35:D4:A2" was not found or is unauthorized.
```

আগের দিকে একই প্যাটার্ন: `D6:28:F9:69:EC:E3`, `F6:6F:F0:FD:2B:6F`, `46:CE:4C:4C:29:33`…

⇒ যেহেতু `mac` মেথড তালিকার **প্রথমে**, ডিভাইস ঢুকতেই MAC দিয়ে auto-login চেষ্টা করে; ব্যর্থ হয়ে **error/unauthorized পাতা** পায়। অনেক ফোনে এতে login form আর দেখাই যায় না।

### সমস্যা ৩ — RADIUS তিনটির একটি মৃত + প্রতি login-এ ১৩ সেকেন্ড দেরি ⚠️

```
/radius print
192.46.212.67   timeout=3s   ping → 0% loss, 44 ms      ✅ সচল
188.42.81.135   timeout=5s   ping → 0% loss, 284 ms     ✅ সচল
35.154.245.13   timeout=5s   ping → 100% loss           ❌ মৃত
```

`35.154.245.13`-এ ICMP ৩/৩ timeout। RouterOS server গুলোকে ক্রমান্বয়ে চেষ্টা করে, তাই প্রতিটি login-এ

```
3s + 5s + (মৃত সার্ভারে 5s)  ≈ 13 সেকেন্ড
```

অপেক্ষা → ইউজার ভাবে "login page কাজ করছে না"। (`use-radius=yes` থাকায় lokাল user দিয়েও login হবে না।)

### সমস্যা ৪ — HTTPS portal নেই, certificate শূন্য

```
/certificate print        → কিছুই নেই (০টি certificate)
/ip hotspot print         → HTTPS=false
```

```
hs-unauth: redirect tcp 443 → 64875   packets=255,385
```

তিনটি ডিভাইসই `found-by` হয়েছে **443 / 853 (DoT)** দিয়ে — অর্থাৎ আধুনিক ফোন HTTP নয়, HTTPS/DoT দিয়ে প্রথমে captive-portal probe করে। certificate না থাকায় HTTPS-এ login page দেখানো সম্ভব নয় → ফোনে "Connected, no internet" লেখা আসে, portal prompt আসে না।

### সমস্যা ৫ — walled-garden-এ শুধু একটি host

```
/ip hotspot walled-garden print
dst-host=*torongo.app  dst-port=443  action=allow  hits=12
```

`login.html` যদি কোনো CDN (font/icon/css/js) থেকে রিসোর্স টানে, সেগুলো ব্লকড → পেজ **সাদা/ভাঙা** দেখাবে। এটি যাচাই বাকি (ফাইলটা পড়া যায়নি)।

---

## ৩. যা IP-স্তরে অস্বাভাবিক (দ্বিতীয় স্তরের সমস্যা)

```
/ip arp print   → VLAN-H-901-এ ~৭০টি entry
192.168.68.1    (মোটেও এই subnet-এর নয়)
10.44.77.253    (একই MAC 74:08:AA:82:E6:28, দুই subnet-এ)
লগে: CE:3E:76:35:D4:A2 (100.74.45.214), (100.115.35.169) — CGNAT address
```

⇒ `VLAN-H-901` L2-তে সম্ভবত **উপরের দিকের অন্য একটা নেটওয়ার্ক/DHCP** পর্যন্ত বিস্তৃত, অথবা একই VLAN-এ দ্বিতীয় DHCP চলছে। এতে কিছু ক্লায়েন্ট hotspot-এর subnet-এর বাইরে IP পায় — তাদের redirect আচরণ অনিয়মিত হয়। DHCP server-এ `authoritative` চালু করা ও VLAN-এর scope যাচাই করা দরকার।

---

## ৪. প্রস্তাবিত সমাধান (additive — আপনার অনুমোদন ছাড়া কিছুই করিনি)

### ধাপ ১ — DHCP-তে DNS দিন (সবচেয়ে জরুরি, ১ লাইন)

```ros
/ip dhcp-server network set [find address=192.168.48.0/20] dns-server=192.168.56.80
```

হটস্পটের নিজের DNS proxy (64872) সব query ধরে নেবে — `wifi.login` কাজ করবে, বাইরের নামও resolve হবে।
(ক্লায়েন্টকে lease renew করতে হবে — ফোনে Wi-Fi off/on.)

### ধাপ ২ — `mac` auto-login সরান, ফর্ম দেখান

```ros
/ip hotspot profile set hsprof2 login-by=cookie,http-pap
```

⇒ ডিভাইস আর জোর করে MAC-login চেষ্টা করবে না; login form সরাসরি দেখাবে।
যদি MAC-ভিত্তিক auto-login (RADIUS-এ MAC রেজিস্টার্ড) দরকারই হয়, তবে সেটা পরে আলাদা করে RADIUS-এ MAC প্রভিশন করার পর।

### ধাপ ৩ — মৃত RADIUS সরান (অথবা disable)

```ros
/radius disable [find address=35.154.245.13]
```

⇒ প্রতি login-এ ৫ সেকেন্ড বাঁচবে। (ডিলিট নয় — শুধু disable, পরে ঠিক করে আবার enable করা যাবে।)

### ধাপ ৪ — HTTPS portal (ঐচ্ছিক, কিন্তু আধুনিক ফোনের জন্য জরুরি)

- `wifi.login`-এর জন্য একটা certificate ইমপোর্ট + `/ip hotspot profile set hsprof2 https=yes` (অথবা hotspot-এর HTTPS redirect)
- নাহলে অন্তত walled-garden-এ captive-portal probe host গুলো allow করুন, যাতে ফোন দ্রুত HTTP probe-এ portal prompt দেখায়:

```ros
/ip hotspot walled-garden add dst-host=connectivitycheck.gstatic.com action=allow
/ip hotspot walled-garden add dst-host=clients3.google.com action=allow
/ip hotspot walled-garden add dst-host=captive.apple.com action=allow
```

### ধাপ ৫ — portal পেজের বাইরের রিসোর্স যাচাই

`login.html` (50 KB) যদি CDN থেকে css/js/font আনে, সেই host গুলো walled-garden-এ allow করতে হবে — নাহলে পেজ সাদা দেখাবে।

---

## ৫. যাচাইয়ের উপায় (আপনি নিজে)

1. ফোনে Wi-Fi বন্ধ/চালু করুন → browser-এ **`http://wifi.login`** লিখুন (http, https নয়)।
   - পেজ এলে → সমস্যা ছিল DNS/redirect-geo; ধাপ ১ cukup।
   - সাদা পাতা / "can't be reached" → ধাপ ৫ (CDN asset) বা ধাপ ১।
2. একই সময়ে `/log print where topics~"hotspot"` দেখুন — `login failed` না `trying to log in by mac`।
3. `/ip hotspot host print` — `authorized=true` হলে login সফল।

---

## ৬. প্রমাণ-সারি (একনজরে)

| পরীক্ষা | ফল | অর্থ |
|---|---|---|
| `/ip hotspot print` | enabled, proxy running | সার্ভার চালু |
| `/file print` | ৮টি portal ফাইল উপস্থিত | ফাইল হারায়নি |
| `/ip hotspot host` | ৩টি host, authorized=false | ক্লায়েন্ট ধরা পড়ছে, login হয়নি |
| conntrack `192.168.56.45` | redirect → 64874, repl-packets=2 | 302 পাঠানো হচ্ছে |
| `repl-bytes=120` | ছোট উত্তর | পেজ নয়, redirect |
| `/ip hotspot user` | শূন্য (শুধু default-trial) | local user নেই, RADIUS-নির্ভর |
| log | repeated `login failed: User "MAC" was not found` | auto-MAC-login ব্যর্থ |
| `/ip dhcp-server network` | `dns-none=true` | **ক্লায়েন্ট DNS পায় না** |
| `/radius` ping | 1টি 100% loss | login-এ ৫s দেরি |
| `/certificate` | ০টি | HTTPS portal নেই |
| `/ip hotspot walled-garden` | ১টি rule | CDN ব্লকড হতে পারে |

---

## ৭. নোট

- এই ফাইলে কোনো password নেই (API user/password ধরা হয়নি)।
- এই সেশনে **কোনো write/config change করা হয়নি** — শুধু `/print`, `/ping`, `/tool fetch`, `/log`.
- `/tool fetch` দিয়ে hotspot proxy port (64873/64874) পরীক্ষা করা যায় না — RouterOS নিজের proxy শুধু hotspot client-কে উত্তর দেয়, তাই ওই টেস্ট বাদ দিয়ে conntrack দিয়ে যাচাই করা হয়েছে।
