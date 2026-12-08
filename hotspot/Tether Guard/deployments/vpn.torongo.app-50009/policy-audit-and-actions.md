# HotSpot পলিসি অডিট ও করণীয় — `vpn.torongo.app:50009`

- **Router:** `Mikroitk1-05b71e65…` · CCR1009-7G-1C-1S+ · RouterOS **7.24.6 long-term**
- **Captured:** 2026-12-08 · **read-only — কোনো পরিবর্তন করা হয়নি**
- **প্রশ্ন:** এক AP থেকে অন্য AP-তে গেলে নতুন login page কেন আসে, আর কাঙ্ক্ষিত পলিসি (voucher মেয়াদ, roaming, MAC lock, shared=1, addresses-per-mac) পূরণ করতে MikroTik-এ কী করতে হবে?

---

## ১. এক নজরে — MikroTik-এ যা করতে হবে (৫টি কাজ)

| # | কাজ | বর্তমান | করতে হবে | কেন |
|---|---|---|---|---|
| ১ | **`mac-cookie-timeout`** সব user profile-এ ≥ voucher মেয়াদ | `default` = **3d** · `TNR`/`Unlimited` = 2w1d | `default` → `2w` (বা voucher দৈর্ঘ্য) | ৯ দিন অফলাইন থাকলেও cookie টিকে থাকবে |
| ২ | **`keepalive-timeout`** | server = `none` · `default` profile = `none` | সব জায়গায় **`2m`** | AP বদলালে পুরনো মৃত session দ্রুত মুছে নতুন login আটকাবে না |
| ৩ | **`idle-timeout`** (user profile) | `default` = `none` (server-এর 15m override করছে) | `10m` | ghost session কমবে |
| ৪ | **`addresses-per-mac`** | **2** | **3** | ৯৮টি MAC ইতিমধ্যে ২টি IP ব্যবহার করছে; ৩য় roam-এ আটকাবে |
| ৫ | **Billing end: নতুন login-এ পুরনো session kill (CoA/PoD)** | ১২৩টি "no more sessions" rejection | panel থেকে Disconnect পাঠানো | `shared-users=1` + পুরনো session = নতুন login ব্যর্থ |

> **নোট:** উপরের ১–৪ MikroTik-এর কাজ; ৫ = RADIUS/billing end-এর কাজ (MikroTik-এ UDP 4799 ইতিমধ্যে খোলা)।

---

## ২. AP বদলালে নতুন login page কেন আসে — ৩টি কারণ (প্রমাণসহ)

### কারণ ১ — প্রতিটি পোর্ট আলাদা HotSpot server + আলাদা subnet

| Server | Interface | Gateway | Subnet |
|---|---|---|---|
| hotspot1 | ether1-bansar | 10.101.0.1 | 10.101.0.0/21 |
| hs-ether2-saleh | ether2-saleh | 10.102.0.1 | 10.102.0.0/21 |
| hs-ether3-jahrany | ether3-jahrany | 10.103.0.1 | 10.103.0.0/21 |
| hs-ether4-olt sehzad | ether4-olt sehzad | 10.104.0.1 | 10.104.0.0/21 |
| hs-ether5-wave bansar | ether5-wave bansar | 10.105.0.1 | 10.105.0.0/21 |
| hs-ether6 | ether6 (**link down**) | 10.106.0.1 | 10.106.0.0/21 |

Client AP বদলালে **নতুন subnet → নতুন IP → নতুন session**; পুরনো session সাথে যায় না। Cookie দিয়েই এটা সামলাতে হয় — এবং cookie কাজ করছে না কারণ ২ ও ৩।

### কারণ ২ — পুরনো session মরে না, আর `shared-users=1` নতুন login আটকায়

`default` user profile-এ:

```
idle-timeout      = none     ← server-এর 15m override করছে
keepalive-timeout = none     ← মৃত ডিভাইস শনাক্ত হয় না
shared-users      = 1
```

**পরিমাপ (সর্বশেষ ২০০০ log line):**

| ফলাফল | সংখ্যা |
|---|---|
| সফল login (`logged in`) | 336 |
| **`no more sessions are allowed for user`** | **123** |
| `User "…" was not found or is unauthorized` | 57 |
| অন্যান্য ব্যর্থতা | 87 |

`no more sessions` মানে: নতুন AP-তে login করার সময় পুরনো AP-র session এখনো active → limit-এ আটকে গেল → login page।

### কারণ ৩ — roam-এর পরপর re-login (সরাসরি প্রমাণ)

লগে **একই MAC ভিন্ন subnet-এ logged in** — এমন transition **৬৯টি**।

উদাহরণ (একটি ডিভাইস দুই AP-র মাঝে flapping করছে):

```
96:F1:A0:7C:CB:69
20:09:44  ether2 (10.102.5.155)  →  20:10:58  ether3 (10.103.5.198)
20:10:58  ether3 (10.103.5.198)  →  20:11:14  ether2 (10.102.5.155)
20:11:14  ether2                 →  20:13:32  ether3
...  মোট ১২ বার re-login, ২১ মিনিটে
```

### কারণ ৪ (গুরুত্বপূর্ণ) — `mac-cookie`-র আয়ু profile-ভেদে ৩ দিন

`/ip hotspot user profile`-এ:

| Profile | `add-mac-cookie` | `mac-cookie-timeout` | `idle-timeout` | `keepalive-timeout` |
|---|---|---|---|---|
| **default** | true | **3d** ⚠️ | **none** | **none** |
| TNR | true | 2w1d | none | 2m |
| Unlimited-Hossain | true | 2w1d | none | 2m |

**৩ দিন** cookie আয়ু মানে: ৩ দিন পর (বা RADIUS user `default` profile পেলে) → cookie নেই → login page।
আপনার চাহিদা **১০ দিনের মধ্যে ৯ দিন অফলাইন** → cookie-র আয়ু অন্তত **১০ দিন** হতে হবে। বর্তমানে `default` = ৩ দিন → **আপনার পলিসি ভাঙছে এখানেই**।

### কারণ ৫ — `login-by`-তে `mac` থাকায় ভুল MAC-auth চেষ্টা

বর্তমান: `login-by = mac,cookie,http-pap,mac-cookie`।
Cookie না থাকলে client `mac` login চেষ্টা করে; RADIUS-এ ওই MAC-নামের user না থাকলে → **`User "…" was not found`** (৫৭টি) → login page।
Voucher-ভিত্তিক নেটওয়ার্কে `mac` অংশটি অপ্রয়োজনীয়।

---

## ৩. আপনার পলিসি → বর্তমান অবস্থা → করণীয়

### (ক) Voucher মেয়াদ — "১০ টাকার কোড, ১০ দিন, প্রথম login থেকে" 

| দিক | অবস্থা |
|---|---|
| `use-radius` | ✅ true (সব profile) |
| `radius-accounting` | ✅ true |
| `radius-interim-update` | ✅ 5m |
| RADIUS server | ✅ `188.42.81.135:2812/2813` |
| মেয়াদ গণনা | 🔵 **RADIUS/billing end-এর কাজ** — MikroTik শুধু accounting পাঠায় |

**MikroTik-এ করতে হবে:** কিছুই না (শুধু ২য় লাইনে বলা `interim` চালু রাখুন)।
**Billing end-এ নিশ্চিত করুন:** প্রথম accounting-Start থেকেই expiry শুরু; interim 5m-এ আপডেট; মেয়াদ শেষে Access-Reject।

> ⚠️ MikroTik-এর local user profile-এ `session-timeout` দিলে RADIUS-এর মেয়াদ **override** হতে পারে — সেট করতে হবে না।

### (খ) Auto-roaming + অফলাইন রিজিউম — "৯ দিন অফলাইন, ১০ম দিনে login page নয়"

| শর্ত | বর্তমান | করণীয় |
|---|---|---|
| MAC cookie চালু | ✅ `add-mac-cookie=true` | অপরিবর্তিত |
| cookie আয়ু ≥ ১০ দিন | ❌ `default` = **3d** | **`mac-cookie-timeout=2w`** |
| পুরনো session দ্রুত মরা | ❌ `none` | **`keepalive-timeout=2m`** |
| idle session মরা | ❌ `none` | **`idle-timeout=10m`** |
| নতুন login-এ পুরনো session kill | ❌ | **billing end থেকে CoA/PoD** |
| login page-এর host একই | ⚠️ `dns-name=gassala.login` সব server-এ | যাচাই করুন (নিচে) |

**সম্ভাব্য কনফিগ (প্রয়োগ করা হয়নি):**

```
# ১) cookie আয়ু বাড়ানো (সব profile)
/ip hotspot user profile set [find] add-mac-cookie=yes mac-cookie-timeout=2w

# ২) ghost session বন্ধ (সব profile + সব server)
/ip hotspot user profile set [find] idle-timeout=10m keepalive-timeout=2m
/ip hotspot set [find] idle-timeout=10m keepalive-timeout=2m

# ৩) MAC/IP ধারণক্ষমতা
/ip hotspot set [find] addresses-per-mac=3

# ৪) অপ্রয়োজনীয় MAC-login বন্ধ (voucher মডেলের জন্য)
/ip hotspot profile set [find] login-by=mac-cookie,http-pap
```

> ৪ নং ধাপ **ঐচ্ছিক ও সতর্কতার সাথে** — এতে বর্তমান ৯০টি `mac` session-এর ৩৩টি (যাদের cookie নেই) পরেরবার login page দেখবে।

### (গ) ডিভাইস ও MAC নিয়ন্ত্রণ — "Shared Users = 1, প্রথম login-এ MAC lock"

| দিক | অবস্থা | করণীয় |
|---|---|---|
| `shared-users` | ✅ 1 (সব profile) | অপরিবর্তিত |
| MAC lock | 🔵 RADIUS/billing | RADIUS-এ `Simultaneous-Use=1` + প্রথম `Calling-Station-Id` সংরক্ষণ |
| MAC বদলালে নতুন login | ✅ স্বয়ংক্রিয় (mac-cookie MAC-bound) | কিছুই না |
| Calling-Station-Id পাঠানো | ✅ স্বয়ংক্রিয় (`nas-port-type=wireless-802.11`) | কিছুই না |

> ⚠️ **ফোনের MAC randomization:** অনেক Android/iPhone প্রতি-নেটওয়ার্কে random MAC ব্যবহার করে; OS reset/নেটওয়ার্ক forget করলে MAC বদলায় → নতুন login লাগবে। পলিসি অনুযায়ী এটাই প্রত্যাশিত, তবে support call বাড়বে।

### (ঘ) `addresses-per-mac` — IP বরাদ্দ

| দিক | অবস্থা |
|---|---|
| বর্তমান | **2** (সব ৬টি server) |
| পলিসির চাহিদা | 2 অথবা 3 ✅ |
| প্রমাণ | একই MAC-এ **২টি ভিন্ন IP** — **৯৮টি** ক্ষেত্রে |
| সুপারিশ | **3** (roaming/রিকানেকশনে IP conflict এড়াতে) |

> `addresses-per-mac` ≠ ডিভাইস লিমিট। ডিভাইস লিমিট = `shared-users` / RADIUS `Simultaneous-Use`। `addresses-per-mac=3` শুধু এক MAC-এ ৩টি IP ধরে রাখার অনুমতি দেয় (roaming-এর সময় পুরনো IP রয়ে যায়)।

### (ঙ) "এক AP → অন্য AP = নতুন login page" — সমাধানের ক্রম

1. **`mac-cookie-timeout` 2w** → cookie ৯+ দিন টিকবে
2. **`keepalive-timeout=2m`** (server + user profile) → পুরনো session ২ মিনিটে মরে যাবে
3. **billing end: নতুন login-এ পুরনো session CoA-disconnect** → তাৎক্ষণিক handover
4. *(ঐচ্ছিক)* `login-by` থেকে `mac` বাদ → ভুল MAC-auth বন্ধ

---

## ৪. যে ৩টি বিষয় আলাদাভাবে যাচাই করা দরকার

### ৪.১ login page কোন host-এ serve হয় — cookie শেয়ার হবে কি?

- সব profile-এ `dns-name=gassala.login` ✅ (একই নাম → cookie সব server-এ শেয়ার হওয়ার কথা)
- কিন্তু `/ip/dns/static`-এ dynamic entry: **`gassala.login → 10.106.0.1`** — সেটি **ether6**, যা **link down**
- `10.106.0.1` ping করে reply আসে (router নিজের IP), তাই নামটি কাজ করতে পারে; তবে ether6 বন্ধ/মুছে ফেললে নামটি ভেঙে যাবে
- **যাচাই:** একটি client দিয়ে login page-এর URL দেখুন — `gassala.login` নাকি `10.10x.0.1`?
  - নাম হলে → cookie সব AP-তে শেয়ার ✅
  - IP হলে → প্রতি AP-তে আলাদা cookie ⚠️ (তখন template/redirect ঠিক করতে হবে)

### ৪.২ `on-login`/`on-logout`-এ Telegram বোট (গোপনীয়তা ঝুঁকি)

`TNR` profile-এ `on-login` ও `on-logout`-এ **hardcoded Telegram bot token** আছে (রিপোর্টে প্রকাশ করা হয়নি)। প্রতিটি login/logout-এ `/tool/fetch` চলে।

- এতে login ধীর হয়, এবং fetch slot শেষ হয়ে যায় (এই অডিটেই `maximum connection count reached` এসেছে)
- **সুপারিশ:** token rotate করুন, এবং notification দরকার হলে আলাদা হালকা পদ্ধতি ব্যবহার করুন

### ৪.৩ ether6 বন্ধ

- `ether6` `running=false` → `hs-ether6`, `dhcp6` (invalid), ওই subnet অকার্যকর
- পলিসি/রিপোর্টে এই পোর্টকে "নিষ্ক্রিয়" ধরে নিন; link দিলে যাচাই করুন

---

## ৫. বাস্তবায়ন পরিকল্পনা (পর্যায়ক্রমে, ঝুঁকি কমিয়ে)

| ধাপ | কাজ | ঝুঁকি | যাচাই |
|---|---|---|---|
| ১ | `mac-cookie-timeout=2w` (সব user profile) | 🟢 কম | নতুন login-এ cookie আয়ু বাড়বে |
| ২ | `keepalive-timeout=2m` + `idle-timeout=10m` (server + profile) | 🟡 মাঝারি (idle client logout হবে) | ghost session কমবে, `no more sessions` কমবে |
| ৩ | `addresses-per-mac=3` | 🟢 কম | roam-এ IP conflict কমবে |
| ৪ | billing end-এ CoA/PoD handover চালু | 🟡 panel-নির্ভর | roam-এ তাৎক্ষণিক login |
| ৫ | `login-by=mac-cookie,http-pap` | 🟡 ৩৩ session প্রভাবিত | `user not found` বন্ধ হবে |
| ৬ | ether6 link ও `gassala.login` DNS যাচাই | 🟢 কম | login page URL |

> কোনো ধাপই এখনো প্রয়োগ করা হয়নি। প্রতিটি ধাপের আগে ব্যাকআপ ও ১টি পোর্টে টেস্ট করা উচিত।

---

## ৬. উপসংহার — প্রশ্নের সরাসরি উত্তর

| প্রশ্ন | উত্তর |
|---|---|
| AP বদলালে নতুন login page কেন? | ৬টি আলাদা hotspot server/subnet; পুরনো session মরে না (`keepalive=none`), `shared-users=1` নতুন login আটকায় (**১২৩টি প্রমাণ**); `default` profile-এ cookie আয়ু মাত্র **৩ দিন**; roam-পরবর্তী re-login **৬৯টি** |
| Voucher মেয়াদ first-login থেকে? | 🔵 RADIUS end-এর কাজ; MikroTik-এ শুধু `radius-accounting` + `interim=5m` (✅ আছে) |
| ৯ দিন অফলাইন → login page আসবে না? | সম্ভব, কিন্তু **`mac-cookie-timeout=2w`** করতে হবে (এখন default 3d) |
| Shared users=1 / MAC lock? | ✅ MikroTik-এ `shared-users=1`; MAC lock RADIUS-এ |
| addresses-per-mac 2/3? | বর্তমান **2** ✅; সুপারিশ **3** |
| MikroTik-এ এখন কী করব? | উপরের **৫টি কাজ** (§১) — ধাপে ধাপে |
| কোনো পরিবর্তন হয়েছে? | **না — read-only** |

> **এক লাইনে:** আপনার পলিসি বাস্তবায়নে MikroTik-এ মূল কাজ ৩টি — **cookie আয়ু ২ সপ্তাহ**, **keepalive ২ মিনিট**, **addresses-per-mac ৩**; আর roaming-এ তাৎক্ষণিক handover-এর জন্য billing end থেকে **CoA/PoD** চালু করতে হবে।
