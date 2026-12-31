# 50021 — HotSpot login page না এসে auto-connect হওয়ার কারণ (Read-only Diagnosis)

- **Date:** 2026-12-31
- **Target:** `vpn.torongo.app:50021` (`Mikroitk1-925adb88-0662-484f-9c47-2bf965ff7811`, `CCR1009-7G-1C-1S+`, RouterOS `6.48.6 (long-term)`)
- **Mode:** Read-only audit; কোনো config পরিবর্তন করা হয়নি।

## ১. দুইটি HotSpot Server অবস্থা

| Server | Interface | Profile | Address Pool | IP / DHCP | Status |
|---|---|---|---|---|---|
| `hotspot1` (`*2`) | `vlan200` | `default` | — (server-level pool নেই) | `10.5.50.1/19` **disabled=true**; DHCP `dhcp2` (`vlan200`, `hs-pool-68`) **invalid=true** | **`invalid=true`** — বর্তমানে কার্যকর নয় |
| `hs-ether4` (`*3`) | `ether4` | `default` | `hs-pool-6` (`10.10.50.2-10.10.50.254`) | `10.10.50.1/24`, DHCP `dhcp1` `lease-time=1h`, `authoritative=yes`, `invalid=false` | **সক্রিয়** (`proxy-status=running`) |

দুইটি server-ই **একই `/ip hotspot/profile *0 default`** ব্যবহার করছে, তাই profile-এর login setting উভয়ের ক্ষেত্রেই প্রযোজ্য।

## ২. মূল কারণ: MAC Authentication + RADIUS

`/ip hotspot/profile *0 default`:

```
login-by=mac,http-pap
mac-auth-mode=mac-as-username
mac-auth-password=
use-radius=true
radius-accounting=true
html-directory=bbn-offline-portal-2026-12-23
dns-name=wifi.login
HTTPS=false
```

- **`login-by=mac,http-pap`-এ `mac` থাকায়** RouterOS ক্লায়েন্টের প্রথম প্যাকেটেই স্বয়ংক্রিয়ভাবে MAC-কে username হিসেবে (`mac-as-username`) auth চেষ্টা করে। MAC auth সফল হলে `hs-unauth` HTTP redirect (`*33` → `64874`) কখনোই ফায়ার হয় না, ফলে **কোনো login page দেখা যায় না** — ক্লায়েন্ট সরাসরি অনলাইন হয়ে যায়।
- **Local user তালিকায় MAC-নামের কোনো user নেই** (`default-trial`, `admin` ছাড়া কিছু নেই), অর্থাৎ MAC auth-এর সফলতা আসছে **RADIUS** থেকে: `/radius/print`-এ ৩টি Torongo RADIUS server সক্রিয় আছে (primary `35.154.245.13`, backup `192.46.212.67`, `188.42.81.135`; UDP `2812`/`2813`)। এখান থেকে `192.46.212.67`-এ ping 0% loss (~39 ms) পাওয়া গেছে (`35.154.245.13` ICMP timeout, তবে ICMP ব্লক মানে UDP `2812` auth ব্যর্থ বলে নিশ্চিত নয়)। RADIUS পক্ষে ক্লায়েন্টের MAC প্রি-রেজিস্টার্ড / auto-registered থাকলে বা RADIUS যেকোনো MAC-কে accept করলে auto-connect হয়।
- `/ip hotspot/ip-binding`, `/ip hotspot/host`, `/ip hotspot/active` **সব খালি**; DHCP lease-এও কোনো HotSpot ক্লায়েন্ট নেই (অডিটের সময় কোনো ক্লায়েন্ট সংযুক্ত ছিল না)। অর্থাৎ auto-connect-এর কারণ **static `bypassed` binding বা cookie নয়**; এটি profile-এর MAC auth। `/ip hotspot/user/profile default`-এ `add-mac-cookie=false`-ও সেট আছে।

## ৩. Portal ফাইল ও redirect যাচাই

- `bbn-offline-portal-2026-12-23/login.html` (55 KB), `alogin.html`, `status.html`, `logout.html`, `md5.js`, `img/` সব উপস্থিত; `alogin.html` স্বাভাবিকভাবে `$(link-redirect)`-এ forwarding করে। Login page না আসার কারণ **পোর্টাল ফাইল নষ্ট নয়**।
- dynamic NAT-এ `hs-unauth` → `64874` (HTTP), `*2A` `ether4` 443 → `64875`, `local-dst` 80 → `64873` / 443 → `64875` সব ঠিক আছে; তবে সব counter `bytes=0, packets=0` — MAC auth-এ সফল ক্লায়েন্ট কখনোই unauthenticated HTTP-তে যায় না।

## ৪. পরবর্তীতে দেখা যেকোনো সমস্যা (অপ্রধান)

1. `hotspot1`/`vlan200` সম্পূর্ণ **invalid**: `10.5.50.1/19` address `disabled=true` এবং `dhcp2` invalid। দুইটি server চালাতে হলে এগুলো ঠিক করতে হবে।
2. `dhcp1`-এর network `10.10.50.0/24`-এ `dns-server` সেট নেই; authorized ক্লায়েন্টদের DNS resolution-এ সমস্যা হতে পারে।
3. Local user না থাকায় সব user auth RADIUS-এর ওপর নির্ভরশীল।

## ৫. Login page আনার উপায় (অনুমোদন ও backup সাপেক্ষে)

**RouterOS পাশে (উভয় server-এ একসাথে প্রযোজ্য):**
- `/ip hotspot/profile set default login-by=http-pap` → `mac` সরিয়ে দিলে RouterOS আর MAC auth চেষ্টা করবে না; প্রতিটি ক্লায়েন্টকে `login.html` দেখতে হবে এবং RADIUS-এ username/password দিয়ে login করতে হবে।
- প্রয়োজন হলে `HTTPS=false` থাকায় `http-pap` যথেষ্ট; HTTPS login চাইলে `HTTPS=true` + সার্টিফিকেট আলাদাভাবে সেট করতে হবে।

**RADIUS পাশে (Torongo cloud / Xtream):**
- RADIUS-এ MAC-as-username auto-accept / MAC whitelist / "auto register MAC" বন্ধ আছে কি না যাচাই করতে হবে; না হলে `login-by=http-pap` করলেও RADIUS সরাসরি username/password চাইবে, যা সমাধানের জন্য যথেষ্ট।

**Apply করার আগে:** দুই পাশের config backup নিয়ে পরে `/ip hotspot/host`, `/ip hotspot/active` ও RADIUS log দিয়ে একটা টেস্ট ক্লায়েন্টে login page আসছে কি না যাচাই করতে হবে।
