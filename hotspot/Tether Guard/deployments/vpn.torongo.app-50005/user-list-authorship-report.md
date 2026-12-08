# `vpn.torongo.app:50005` — User list: কে কে আছে, কে তৈরি করেছে?

> **Read-only audit — রাউটারে কোনো পরিবর্তন করা হয়নি। পাসওয়ার্ড কোথাও লেখা হয়নি।**

- **Router:** CCR1009-7G-1C-1S+ · RouterOS 7.25.1 · `Mikroitk-0382368c-...`
- **Audit সময়:** 2026-12-08 14:08 (America/Chicago) · uptime 3d23h
- **লগ বাফার:** 1000 line · `09:08:51 → 14:08:40` (≈৫ ঘণ্টা)

---

## ১. দুই ধরনের "user list" আছে — দুটোই দেখাচ্ছি

| মেনু | কী | সংখ্যা |
|---|---|---|
| `/user` | **Router-এ login করা admin** (Winbox/API/SSH) | **২** |
| `/ip hotspot user` | **Hotspot-এর গ্রাহক account (local)** | **৬** (১টি built-in) |
| `/ppp secret` | PPP/PPPoE user | **০** |

---

## ২. `/user` — রাউটার admin

| Name | Group | Address restriction | Last logged in | Status |
|---|---|---|---|---|
| **`Torongo`** | full | **সীমা নেই (any)** | 2026-12-08 14:08 (api, `10.10.0.1`) | active |
| **`mithu`** | **full** | **সীমা নেই (any)** | **2026-12-08 10:47:57 (winbox, `10.10.0.1`)** | active |

- `mithu` **আজ সকাল 10:47–10:52** Winbox দিয়ে ঢুকেছিলেন — Torongo-VPN টানেল (`10.10.0.1`) হয়ে।
- দুজনই **full group**, address বাঁধা নেই → যে কেউ পাসওয়ার্ড জানলে যেকোনো জায়গা থেকে সম্পূর্ণ নিয়ন্ত্রণ নিতে পারে।
- `admin` default user **নেই** (ভালো)।
- ⚠️ **`mithu` কে তৈরি করেছে তা লগে নেই** — বাফার শুরু 09:08:51, তার আগে।

---

## ৩. `/ip hotspot user` — ৬টি entry

| # | Name | Disabled | Profile | Password (?=গোপন) | ব্যবহৃত? | Comment |
|---|---|---|---|---|---|---|
| ১ | **`default-trial`** | ✅ enabled | *(empty)* | নেই | না | `counters and limits for trial users` · **`default=true` → RouterOS-এর নিজস্ব built-in** |
| ২ | `01306037145` | ⛔ **disabled** | default | len 11 · **name = password** | না (0s, 0 B) | — |
| ৩ | `01781160520` | ⛔ **disabled** | default | len 6 | না (0s, 0 B) | — |
| ৪ | `01902572966` | ✅ enabled | default | len 6 | না (0s, 0 B) | — |
| ৫ | `01406605589` | ✅ enabled | default | len 4 | **হ্যাঁ — uptime 5h51m, 1.29 GB out** | — |
| ৬ | `01831411485` | ✅ enabled | default | len 11 | না (0s, 0 B) | — |

### বিশ্লেষণ

- **`default-trial`** — RouterOS নিজেই তৈরি করে; কোনো admin নয়।
- বাকি **৫টি = ফোন-নম্বর ভিত্তিক ম্যানুয়াল account** (কোনো comment নেই, profile `default`, server `all`)।
- **কোনো limit নেই** — `limit-uptime`, `limit-bytes-total`, `session-timeout` সবই খালি → **unlimited**। মানে এরা panel-এর quota/expiry **বাইপাস** করে।
- পাসওয়ার্ডের ধরন অসামঞ্জস্যপূর্ণ (len 4, 6, 6, 11, 11; শুধু একটিতে password = username) → **কোনো একক script/panel template-এর ছাপ নেই** → **হাতে বানানো** হওয়ার সম্ভাবনা বেশি।
- **বর্তমানে কেউই local-এ login নেই**: ৬৩টি cookie আছে, কিন্তু **একটিও** এই ৫ নামের নয়; active ২৭টিও সব `radius=true` → **সবাই RADIUS/panel দিয়ে ঢুকছে**।
- শেষবার কেউ local account ব্যবহার করেছে: `01406605589` (৫ ঘ ৫১ মি, ১.২৯ GB) — সম্ভবত একটি টেস্ট/পুরনো login।

---

## ৪. কে তৈরি করতে সক্ষম? (permission map)

| সূত্র | সম্ভব? | প্রমাণ |
|---|---|---|
| **`Torongo`** (full) | ✅ | সব permissions |
| **`mithu`** (full) | ✅ | আজ 10:47-এ ঢুকেছেন, full group |
| Panel / SmartISP API user | ❌ | এই রাউটারে কোনো `*Api*` বা service account নেই |
| RADIUS server | ❌ | RADIUS শুধু **auth/accounting** করে, local user **তৈরি করে না** |
| Script / Scheduler | ❌ | ২টি script আছে (`clean-dead-lease`, `guard-pool-subnet`) — **দুটোই user নিয়ে কাজ করে না**, আর scheduler **দুটোই disabled** |
| Winbox/Web/API automation | ⚠️ সম্ভব | কিন্তু attribution লগে ধরা পড়ত |

---

## ৫. কেন এখন "কে তৈরি করেছে" প্রমাণ করা যাচ্ছে না

1. **RouterOS hotspot user-এ creation time/created-by field নেই** — শুধু `.id`, name, counters।
2. **Config-change attribution লগে আছে** — প্রমাণ:
   ```
   14:07:09 | system,info | hotspot server profile hs-vlan602_HS changed by tcp-msg(winbox):Torongo@10.10.0.1
   14:08:33 | system,info | hotspot user profile default changed by tcp-msg(winbox):Torongo@10.10.0.1
   ```
   অর্থাৎ **কে, কোন IP থেকে, কোন টুলে** বদলেছে — সবই লেখা হয়।
3. **কিন্তু বাফার মাত্র 1000 line / ~৫ ঘণ্টা** (memory action, `memory-lines=1000`)। ওই ৫ ঘণ্টায় **`hotspot user ... added by` একটিও নেই** → ৬টি entry-ই **আজ 09:08:51-এর আগে** তৈরি।
4. তাই সিদ্ধান্ত: **তৈরি করেছে `Torongo` অথবা `mithu`** — এই দুজনই একমাত্র full-permission admin; কিন্তু **কোনটি কে করেছে তা আর লগে নেই**।

---

## ৬. ঝুঁকি

| # | বিষয় | ঝুঁকি |
|---|---|---|
| ১ | ৫টি local user **unlimited** (কোনো limit নেই) | 🟡 panel-এর expiry/quota বাইপাস — কেউ পাসওয়ার্ড জানলে চিরকাল চালাতে পারবে |
| ২ | ৩টি **enabled** (01902572966, 01406605589, 01831411485) | 🟡 অপ্রয়োজনীয় হলেও সক্রিয় |
| ৩ | একটি user-এ **password = username** (`01306037145`) | 🟡 সহজে অনুমানযোগ্য (তবে disabled) |
| ৪ | **`mithu` = full group, address any** | 🔴 কে, কেন — অজানা; দুই admin = দুইটি credential ফাঁসের পথ |
| ৫ | attribution লগ মাত্র ৫ ঘণ্টা রাখে | 🟡 ঘটনার পর তদন্ত কঠিন |

---

## ৭. করণীয়

### ৭.১ এখনকার জন্য

| # | কাজ | কেন |
|---|---|---|
| ১ | `mithu` কে — নিশ্চিত করুন; প্রযোজ্য না হলে **disable/remove** | unknown full-admin = বড় ঝুঁকি |
| ২ | `Torongo`/`mithu`-তে **`address=10.10.0.1` Restrict** | শুধু VPN টানেল থেকে login |
| ৩ | ৫টি local user যাচাই করে অপ্রয়োজনীয় **disable/remove** | panel ইতিমধ্যেই RADIUS দিয়ে সব চালাচ্ছে |
| ৪ | `default-trial` রেখে দেওয়া যায় (built-in) | তবু limit সেট করা ভালো |

### ৭.২ ভবিষ্যতে "কে তৈরি করল" ধরার উপায় (এখন থেকেই)

```
# attribution log বেশি দিন রাখুন
/system logging action set [find name=disk] disk-lines-per-file=5000 disk-file-count=5
/system logging add topics=system,info action=disk

# বাফার বাড়ান
/system logging action set [find name=memory] memory-lines=3000
```
এরপর যেকোনো নতুন user তৈরিতে লগে আসবে:
`hotspot user <name> added by tcp-msg(winbox):<admin>@<ip>`

---

## ৮. সিদ্ধান্ত (এক নজরে)

| প্রশ্ন | উত্তর |
|---|---|
| `/ip hotspot user`-এ কতজন? | **৬** — ১টি built-in (`default-trial`), **৫টি ফোন-নম্বর account** |
| কে তৈরি করেছে? | **`Torongo` অথবা `mithu`** (একমাত্র full admin দুজন) — **কোনটি কে, তা লগে আর নেই** (বাফার ৫ ঘণ্টা, entry 09:08-এর আগে) |
| Panel/RADIUS তৈরি করেছে? | ❌ না — RADIUS শুধু auth/accounting; এই রাউটারে panel API account নেই |
| Script/Scheduler? | ❌ না — ২টি script-ই user নিয়ে কাজ করে না, scheduler disabled |
| এগুলো কি ব্যবহৃত হচ্ছে? | প্রায় না — ২৭টি active session-ই `radius=true`; local ৫টির একটিও এখন login নেই |
| বড় ঝুঁকি? | **`mithu` নামে অজানা full admin** + ৩টি enabled unlimited local user |

---

## ৯. রেফারেন্স

- স্ক্রিপ্ট: `audit-50005-users.js`, `who-created-users-50005.js`, `analyze-localusers-50005.js`
- Raw: `out-50005-users.txt`, `out-50005-who.txt`
- সংশ্লিষ্ট: `hotspot-range-pool-analysis.md` (একই রাউটার)
- **কোনো পরিবর্তন করা হয়নি।**
