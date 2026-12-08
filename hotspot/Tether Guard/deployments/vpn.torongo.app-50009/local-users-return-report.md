# লোকাল HotSpot user কেন ফিরে আসে — `vpn.torongo.app:50009`

- **Router:** `Mikroitk1-05b71e65…` · CCR1009 · RouterOS 7.24.6 long-term
- **Captured:** 2026-12-08/09 · **read-only (এই রিপোর্টের জন্য কিছু বদলানো হয়নি)**
- **প্রশ্ন:** RADIUS-এ কানেক্টেড রাউটারে `/ip hotspot user`-এ ৪৬০+ user কেন? একবার delete করার পর আবার কীভাবে এল?

---

## ১. সংক্ষিপ্ত উত্তর

> **এই user-গুলো RADIUS থেকে আসে না — এগুলো আপনার billing panel (TNR Soft / SmartISP) API দিয়ে রাউটারে তৈরি করে।**
> আপনি রাউটার থেকে delete করলে panel তার নিজের subscriber list থেকে **আবার sync করে দেয়**। তাই delete করা অর্থহীন।

### প্রমাণ

| প্রমাণ | মান |
|---|---|
| রাউটারে কোনো script | **০টি** |
| রাউটারে কোনো scheduler | **০টি** |
| **API user `tnrsoftApi-hNj`** (full group) | ✅ আছে |
| ওই API account-এর লগইন | `10.255.0.1` থেকে, `2026-12-08 21:15:02` |
| Address-list `SmartISP` | ১৯৪ entry (`tnrsoft.com`, `ispbill.com`, `ispbiller.com` …) |
| Firewall rule `SmartISP_Sync_05-12-2024` | `hs-unauth` / `hs-unauth-to`-তে return |

**অর্থাৎ:** রাউটারে কোনো স্বয়ংক্রিয় স্ক্রিপ্ট নেই — বাইরের panel API দিয়ে user add/remove করছে। `tnrsoftApi-hNj` হলো সেই panel-এর অ্যাকাউন্ট।

---

## ২. user-গুলোর গঠন (কী ধরনের user)

| বৈশিষ্ট্য | মান |
|---|---|
| মোট লোকাল user | **467** (কিছুক্ষণ আগে 488/489 ছিল — panel sync-এ ওঠানামা করে) |
| Profile | `TNR` = 466 · `default` = 1 (`default-trial`) |
| Username | ফোন নম্বর (যেমন `353912779471`) |
| **Password** | **username-এর সমান** (একই ফোন নম্বর) ⚠️ |
| `server` | `all` |
| `dynamic` | `false` |
| `disabled` | ০ |
| limit (`limit-uptime` / bytes) | **কোনোটাই নেই** |
| comment | ১টি ছাড়া সব খালি |
| কখনো ব্যবহার হয়েছে (`uptime>0`) | **426 / 467** |
| মোট লোকাল-ইউজার ট্রাফিক | **2,334 GB** |
| কখনো ব্যবহার হয়নি (`uptime=0`) | 41 |

---

## ৩. এরা কি সত্যিই ব্যবহার হচ্ছে? — হ্যাঁ

| মেট্রিক | মান |
|---|---|
| Active session (মোট) | 565 |
| RADIUS-authenticated (`radius=true`) | 389 |
| **Local-user authenticated (`radius=false`)** | **176** |
| Active session যাদের username লোকাল user list-এ আছে | **180** |

উদাহরণ (এখন লোকাল user দিয়ে চলছে):

```
hs-ether3-jahrany  264027282920  10.103.3.0   1h19m
hotspot1           379792333540  10.101.5.0   5h42m
hotspot1           371118093243  10.101.2.2   2h3m
hs-ether2-saleh    515465029409  10.102.2.5   46m
```

> **এগুলো delete করলে ১৭৬+ ব্যবহারকারী সাথে সাথে login করতে পারবে না** (যদি RADIUS-এ তাদের account না থাকে)।

---

## ৪. কেন delete করার পরেও ফিরে আসে

```
আপনি রাউটারে delete করলেন
        ↓
panel-এর subscriber list-এ user এখনো আছে
        ↓
panel `tnrsoftApi-hNj` দিয়ে API-তে sync করল
        ↓
user আবার /ip hotspot user-এ তৈরি হয়ে গেল
```

- **মূল তালিকা panel-এ**, রাউটারে নয় — রাউটার শুধু mirror।
- ৪১টি user-এর `uptime=0` — এরা কখনো login করেনি, তবু list-এ আছে → **bulk sync** হয়, login-এর সময়ে নয়।
- সংখ্যা 488 → 489 → 467 — panel-এর sync/expiry অনুযায়ী বাড়ে-কমে।

---

## ৫. এখন কী করবেন

### ❌ যা করবেন না

- রাউটার থেকে আবার user delete করা — panel আবার ফিরিয়ে আনবে, আর ১৭৬টি চলমান session ভেঙে যাবে।

### ✅ সঠিক পথ (panel থেকে)

| # | কাজ | কোথায় |
|---|---|---|
| ১ | **লোকাল user sync বন্ধ করুন** ("Sync users to MikroTik" / "Create local users" অপশন) | Panel → Router/Package settings |
| ২ | অথবা panel থেকে user delete/expire করুন | Panel → Subscriber list |
| ৩ | RADIUS-only করতে চাইলে: আগে নিশ্চিত করুন RADIUS-এ **সব subscriber** (ফোন নম্বর) আছে, তারপর sync বন্ধ → `radius=false` session ০ হলে লোকাল user মুছুন | Panel + Router |

### ⚠️ ঝুঁকি — password = username

সব লোকাল user-এর **password ফোন নম্বরের সমান**। যে কেউ কারো ফোন নম্বর জেনে ওই user হিসেবে login করতে পারে → **voucher/RADIUS বাইপাস**।

**সুপারিশ:**
- লোকাল user রাখতে হলে panel-এ **আলাদা password** সেট করুন
- অথবা সম্পূর্ণ RADIUS-only মডেলে যান (RADIUS-এ password থাকবে)

---

## ৬. নিরাপত্তা পর্যবেক্ষণ (এই audit-এ পাওয়া)

| # | বিষয় | ঝুঁকি |
|---|---|---|
| ১ | `tnrsoftApi-hNj` — **full group**, `address=any` | 🔴 password ফাঁস হলে সম্পূর্ণ রাউটার নিয়ন্ত্রণ |
| ২ | `admin` user active, `address=any` | 🟡 |
| ৩ | `/ip/service`-এ **api (8728)**, **winbox (8291)**, **www (80)** — `address=any` | 🟡 firewall-এ সীমাবদ্ধ না থাকলে বাইরে থেকে অ্যাক্সেস সম্ভব |
| ৪ | লোকাল user password = username | 🔴 impersonation / voucher bypass |
| ৫ | API login `10.255.0.1` ও `10.10.0.1` থেকে | ℹ️ panel ও VPN gateway |

**সুপারিশ:** `tnrsoftApi-hNj` ও `admin`-এর `address` নির্দিষ্ট panel IP-তে সীমিত করুন; API/winbox-এ firewall drop দিন (শুধু VPN/panel IP allow); panel API password rotate করুন।

---

## ৭. উপসংহার

| প্রশ্ন | উত্তর |
|---|---|
| RADIUS থাকা সত্ত্বেও ৪৬০+ লোকাল user কেন? | panel (TNR Soft/SmartISP) API দিয়ে subscriber list রাউটারে sync করে |
| delete করার পর কেন ফেরে? | panel-এর তালিকায় user আছে → `tnrsoftApi-hNj` দিয়ে আবার add হয় |
| রাউটারে কোনো স্ক্রিপ্ট? | **নেই** (০ script, ০ scheduler) — পুরোটাই external API |
| এরা কি ব্যবহৃত হচ্ছে? | **হ্যাঁ** — ১৭৬টি active session লোকাল user-এ, 2.3 TB ট্রাফিক |
| delete করলে কী হবে? | ১৭৬+ user সাথে সাথে login বন্ধ; panel আবার add করবে |
| সমাধান? | **panel থেকে** sync বন্ধ/পরিচালনা করুন, রাউটার থেকে নয় |
