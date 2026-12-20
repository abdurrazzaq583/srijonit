# MikroTik 50027 — Hotspot User CSV (Paid/Free + Meyad)

- **Target:** `vpn.torongo.app:50027` (read-only API snapshot)
- **Device identity:** `Shakil_nadoya_arkan`
- **Board / ROS:** RB4011iGS+ (arm), RouterOS **7.20.8** (long-term)
- **Snapshot time:** 2026-12-20 18:35:53 (UTC+6); রাউটার uptime snapshot-এ `18h57m38s`
- **Mode:** শুধু read-only `/print` API call; কোনো configuration change করা হয়নি, কোনো user/session disturb করা হয়নি।
- **CSV:** `50027-hotspot-users-2026-12-20.csv` (UTF-8 with BOM, Excel-এ সরাসরি খোলে)

---

## 1. CSV columns

| Column | বর্ণনা |
|---|---|
| `Name` | Hotspot username (`/ip/hotspot/user` `name`) |
| `Mac Address` | `/ip/hotspot/user`-এর `mac-address`; না থাকলে বর্তমান `/ip/hotspot/active` session-এর MAC; কোথাও না থাকলে blank |
| `Profile` | Hotspot user profile |
| `Uptime` | `/ip/hotspot/user`-এর cumulative uptime (RouterOS format, যেমন `2w4d10h54m27s`); এটি current active session-এর uptime নয় |
| `Paid/Free` | Name-based classification (নিচে নিয়ম) |
| `Meyad Baki` | 30 দিন থেকে uptime বাদ দিয়ে বাকি সময় (`Xd Yh Zm`); uptime `0s` হলে `30d 0h 0m`; 30 দিনের বেশি হলে `0d 0h 0m` |
| `Meyad Days Left` | একই বাকি সময় দিনে numeric (2 decimal, `0.00`–`30.00`) |
| `Meyad Status` | `Not started (count starts on first login)` / `Started (counting)` / `Expired (over 30d by ...)` |
| `Account Status` | `Enabled` / `Disabled` |
| `Online` | snapshot-এর সময় `/ip/hotspot/active`-এ session আছে কি না (`Yes`/`No`) |

**Sorting:** `Free` account আগে (21 rows, name অনুযায়ী), তারপর `Paid` (215 rows, name অনুযায়ী)।

---

## 2. Classification নিয়ম (name অনুযায়ী)

- **Paid:** name-এ শুধু digit (`^[0-9]+$`, যেমন `8888`, `2685`, `223739`) অথবা একটি মাত্র ASCII letter + শুধু digit (`^[A-Za-z][0-9]+$`, যেমন `A288884`, `D728746`)।
- **Free:** বাকি সব name, অর্থাৎ multiple letter + optional digit বা শুধু letter (যেমন `shakil00`, `sakil9`, `kamal`, `abdu`, `shakil` ইত্যাদি)।
- আলাদা কোনো profile/comment দিয়ে classification করা হয়নি; শুধু উপরের name rule প্রযোজ্য করা হয়েছে। যাচাইয়ের জন্য profile column দেওয়া আছে।

---

## 3. Snapshot summary

- `/ip/hotspot/user`-এ মোট **237 records** ছিল; এর মধ্যে `default-trial` একটি built-in default template (`default=true`, blank profile, `uptime=0s`, comment `counters and limits for trial users`) — CSV-তে **exclude** করা হয়েছে। CSV-তে আছে **236 actual user accounts**।
- **Paid:** 215 (সব `30_days.org`: 209 + `30-Days`: 6)
- **Free:** 21 (`default`: 14 + `name-group`: 7)
- **Profiles (236 users):** `30_days.org` 209, `default` 14, `name-group` 7, `30-Days` 6
- **Online (snapshot):** 79 (Paid 71, Free 8); Offline: 157
- **Account Status:** Enabled 231, Disabled 5 — `admin`, `dokan1`, `dokan2`, `dokan3`, `dokan4` (সবগুলোই Free)

### Meyad summary (30 days - cumulative uptime)

| Meyad Status | Paid | Free | মোট |
|---|---:|---:|---:|
| `Not started` (uptime `0s`) | 74 | 1 (`dokan4`, disabled) | 75 |
| `Started` (0 < uptime < 30d) | 141 | 10 | 151 |
| `Expired` (uptime ≥ 30d) | 0 | 10 | 10 |
| **Total** | **215** | **21** | **236** |

- `Not started` user-দের count প্রথম login/active হওয়ার পর শুরু হবে; snapshot-এ তাদের `Meyad Baki` = `30d 0h 0m`।
- 30 দিনের বেশি uptime থাকা ১০জন Free user: `kamal`, `kolil1`, `kolil2`, `kolil3`, `nayem`, `robin`, `saifol2`, `sakil8`, `sakil9`, `shuvo` — এদের `Meyad Baki` = `0d 0h 0m` এবং `Meyad Status`-এ কত দিন excess তা দেখানো হয়েছে।
- সবচেয়ে কম বাকি থাকা user: `abdu` (Free) — uptime `4w1d22h1m34s`, বাকি `0d 1h 58m` (≈0.08 দিন)।

### Free user list (21)

`abdu`, `admin` (disabled), `babo`, `dokan1` (disabled), `dokan2` (disabled), `dokan3` (disabled), `dokan4` (disabled), `joyel1`, `kamal`, `kolil1`, `kolil2`, `kolil3`, `nahid`, `nayem`, `robin`, `saifol2`, `sakil8`, `sakil9`, `shakil`, `shakil00`, `shuvo`।

### MAC Address summary

- `/ip/hotspot/user`-এ MAC আছে **142** user-এর; **7** active user-এর user record-এ MAC না থাকায় current `/ip/hotspot/active` session থেকে নেওয়া হয়েছে (`shakil`, `saifol2`, `kolil1`, `sakil9`, `2685`, `8888`, `6469`)।
- মোট MAC available **149**; MAC ছাড়া **87** user (এখনো MAC bind/active হয়নি)।
- একই MAC একাধিক account-এ (duplicate) — যাচাই করে দেখা দরকার:
  - `FA:6E:4F:A3:57:B7` → `robin` (Free) ও `762922` (Paid)
  - `8E:D7:9C:2C:2A:4E` → `shakil00` (Free) ও `928849` (Paid)
  - `10:3F:44:73:AE:BE` → `935662` (Paid) ও `869359` (Paid)

---

## 4. নোট ও সীমাবদ্ধতা

- `Uptime` হলো RouterOS hotspot user-table-এর cumulative uptime; live active-session uptime আলাদা (উদাহরণ: `shakil`-এর user uptime `5d18h58m44s`, active session uptime `9m54s`)। Meyad হিসাব করা হয়েছে user-table uptime থেকে, আপনার নির্দেশনা অনুযায়ী।
- Snapshot সময়ের ডেটা; পরে login/logout হলে uptime, online status ও MAC পরিবর্তন হতে পারে। Meyad numeric দিনে rounding 2 decimal; `Meyad Baki` দিন/ঘণ্টা/মিনিট দেখায় (seconds বাদ)।
- Router/API credential (username/password) CSV/README-তে নেই; Temp API output workspace-এর বাইরে (`C:\Users\HJ\AppData\Local\Temp\opencode\ros\`) রাখা হয়েছে। Free user-দের hotspot `Password` শুধু `50027-free-users-with-password-2026-12-20.csv`-এ রাখা হয়েছে (user-এর অনুরোধে); এই ফাইল কারো সাথে শেয়ার করবেন না, `.gitignore`-এর কারণে Git-এ যায় না, তবে MEGA sync folder-এ আছে।

---

## 5. আলাদা Paid/Free CSV list (একই snapshot থেকে)

মূল `50027-hotspot-users-2026-12-20.csv` (236 user) থেকে ফিল্টার করা। **সর্বশেষ generate করা ৪টি CSV এখন `Last Generate\` subfolder-এ রাখা হয়েছে** (`Last Generate\50027-paid-using-...csv`, `...paid-used-disabled-expired...csv`, `...paid-unused...csv`, `...free-users-with-password...csv`)।

### Paid (কার্ড) — ৩টি list, মোট 215 user

| File | Filter | Rows |
|---|---|---:|
| `50027-paid-using-2026-12-20.csv` | Paid + `Uptime ≠ 0s` + Enabled + not expired (ব্যবহার হচ্ছে/হয়েছে; Online 71 + Offline 70) | 141 |
| `50027-paid-used-disabled-expired-2026-12-20.csv` | Paid + (Disabled অথবা Expired) — یعنی ব্যবহার শেষ/বন্ধ | 0 |
| `50027-paid-unused-2026-12-20.csv` | Paid + `Uptime = 0s` (কখনো ব্যবহার শুরু করেনি, মেয়াদ 30 দিন বাকি) | 74 |

### Free — কার্ড নয় (আলাদা list)

| File | কী আছে | Rows |
|---|---|---:|
| `50027-free-users-with-password-2026-12-20.csv` | Free user + অতিরিক্ত `Password` column (Name-এর পরে) | 21 |
| `50027-free-users-2026-12-20.csv` | পুরোনো Free list (Password column ছাড়া) | 21 |

- Paid মোট 215 = using 141 + used disabled/expired 0 + unused 74। Paid-দের মধ্যে কোনো Disabled বা Expired নেই; Free-দের 5 জন Disabled (`admin`, `dokan1`, `dokan2`, `dokan3`, `dokan4`)।
- সব Paid user `30_days.org` বা `30-Days` profile-এ; Free user `default` বা `name-group` profile-এ।
- Paid list তিনটি mutually exclusive; `Online` column দেখে বোঝা যাবে কে এখন active (using-এর 71 জন Online, 70 জন Offline)।
- পুরোনো `paid-currently-using` (71) এবং `paid-used-not-online` (70) ফাইল দুটি এই নতুন ৩-ভাগের subset; এগুলো আর ব্যবহার করার দরকার নেই (সম্ভবত Excel-এ খোলা থাকায় delete করা যায়নি)।
