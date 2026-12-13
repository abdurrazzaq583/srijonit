# 50016 (sumon · RB4011iGS+) — Hotspot login page কেন আসে না

- **তারিখ:** ২০২৬-১২-১৪
- **প্রবেশ:** `vpn.torongo.app:50016` (API) · `sumon/123` ✅ (relay ঠিক আছে)
- **ডিভাইস:** `MikroTik` · RB4011iGS+ · ROS **7.20.8 (long-term)** · serial `HMD0B4GJG9W` · tunnel `10.10.0.17/32`
- **ধরন:** read-only diagnosis — এই রিপোর্ট লেখার সময় কোনো config বদলানো হয়নি

---

## ১. ফলাফল: **লগইন পেজ আসবে না** — দুইটি আলাদা ব্লকার

| # | ব্লকার | প্রমাণ |
|---|---|---|
| **১** | **`device-mode = home`** — এই মোডে hotspot নিজেই নিষিদ্ধ | `/ip hotspot print detail` → `invalid=true` · `.about="inactivated, not allowed by device-mode"`; `/system device-mode print` → `mode=home` · **`hotspot=false`** |
| **২** | **`ether3`-এ লিংক নেই** — hotspot-এর ইন্টারফেসই down | `/interface print` → `ether3 running=false`; সব পোর্ট down, শুধু `ether1` (WAN) up |

⇒ রাউটারে hotspot-এর বাকি সব প্রস্তুতি **ঠিকই আছে**, শুধু উপরের দুটোয় আটকে আছে।

---

## ২. যা ঠিক আছে (কনফিগ প্রস্তুত)

| আইটেম | মান |
|---|---|
| `/ip hotspot` | `hotspot1` · interface **ether3** · pool `hs-pool-4` · profile `default` · `disabled=false` |
| `/ip address` | `10.5.50.1/23` (ether3) |
| `/ip dhcp-server` | `dhcp1` · ether3 · pool `hs-pool-4` (`10.5.50.2–10.5.51.254`) |
| `/ip hotspot profile` | `dns-name=SKYNET.login` · `html-directory=sky-net-offline-portal-2026-12-13 (1)` · `login-by=cookie,http-chap` · `use-radius=false` |
| পোর্টাল ফাইল | `login.html` (48,939 B), `alogin.html`, `status.html`, `logout.html`, `error.html`, `rlogin.html`, `redirect.html`, `md5.js`, `img/logo.jpg` — **সবই রাউটারে আছে** |
| hotspot user | `admin` (profile `default`) |

⇒ অর্থাৎ **পোর্টাল বানানো হয়ে গেছে**; শুধু hotspot চালু হতে পারছে না।

---

## ৩. কেন `device-mode = home`-এ hotspot বন্ধ

ROS 7.20-এ `/system device-mode` দিয়ে ফিচার বন্ধ/চালু করা যায়। এই ডিভাইসে:

```
mode=home
hotspot=false    socks=false    fetch=false    bandwidth-test=false
traffic-gen=false  sniffer=false  romon=false  proxy=false  email=false
zerotier=false   container=false  routerboard=false  partitions=false
```

`home` মোডে hotspot ইচ্ছাকৃতভাবে বন্ধ থাকে, তাই `/ip hotspot` এন্ট্রি থাকলেও RouterOS সেটাকে **invalid** করে দেয় এবং কোনো redirect/লগইন পেজ সার্ভ করে না।
(এটি কনফিগ ভুল নয় — কেউ ডিভাইসকে "home" মোডে সেট করেছে।)

---

## ৪. সমাধান — কী করতে হবে (ক্রম অনুযায়ী)

### ধাপ ১ — device-mode শিথিল করা (ফিজিক্যাল উপস্থিতি বাধ্যতামূলক)

রাউটারের কনসোল / Winbox Terminal-এ:

```rsc
/system device-mode update hotspot=yes
# অথবা পুরো ফিচার সেট:  /system device-mode update mode=advanced
```

তারপর **৫ মিনিটের মধ্যে রাউটারের reset/mode বাটন চেপে ধরুন** (যতক্ষণ না লগে `device-mode: update` আসে)।
RouterOS নিরাপত্তার কারণে device-mode শিথিল করা **শুধু ফিজিক্যাল বাটন দিয়েই** কনফার্ম করে — API/Winbox দিয়ে দূর থেকে সম্ভব নয়।

- কনফার্ম হলে ডিভাইস **reboot** হতে পারে (১–২ মিনিট VPN ডাউন; tunnel IP পিন করা থাকায় `10.10.0.17` ফিরে আসবে, relay ভাঙবে না)।
- ৫ মিনিটে বাটন না চাপলে কিছুই বদলাবে না (pending expire)।
- ⚠️ এই ধাপে `ether1` (WAN) ডিসকানেক্ট করবেন না; বাটন চাপার আগে রাউটার চালু থাকতে হবে।

### ধাপ ২ — `ether3`-এ লিংক আনা

`ether3` এখন `running=false` — কেবল/AP প্লাগ করা নেই বা কেবল নষ্ট। এটা ছাড়া কোনো ক্লায়েন্ট DHCP পাবে না, লগইন পেজও চাইবে না।

### ধাপ ৩ — যাচাই

```rsc
/ip hotspot print            # invalid=true থাকবে না, proxy-status=running দেখাবে
/ip hotspot print detail     # .about লাইন থাকবে না
```

তারপর ether3-এ একটা ল্যাপটপ/মোবাইল লাগিয়ে:

| টেস্ট | প্রত্যাশিত |
|---|---|
| IP নেওয়া | `10.5.50.x` (dhcp1) |
| `http://10.5.50.1/login` | SKYNET পোর্টাল পেজ লোড হবে |
| `http://SKYNET.login` | একই পেজ (hotspot DNS) |
| ব্রাউজারে যেকোনো সাইট | লগইন পেজে redirect |

---

## ৫. "৩টি hotspot" প্রসঙ্গে

এই রাউটারে এখন **মাত্র ১টি** hotspot এন্ট্রি আছে (`hotspot1`, ether3)। ৩টি চাইলে কোন কোন ইন্টারফেস/সাবনেটে হবে জানাতে হবে (যেমন ether4/ether5 আলাদা পোর্টাল বা একই পোর্টাল)। বর্তমানে অন্য পোর্টগুলোও down, তাই সেগুলোতে hotspot বানালেও পেজ আসবে না।

---

## ৬. করা হয়নি / সীমাবদ্ধতা

- কোনো config change করা হয়নি; `device-mode update`ও **arm করা হয়নি** (কারণ বাটন চাপতে কেউ সাইটে নেই)। বললে arm করে দেব — তারপর ৫ মিনিটের মধ্যে বাটন চাপতে হবে।
- `wifinet-10036` / `TNRVoice` — স্পর্শ করা হয়নি।
- কোনো password এই ফাইলে নেই।

---

*sব তথ্য লাইভ API `38.60.235.19:50016` থেকে পড়া।*
