# Router admin/API login failures — meaning and risk

- **Router:** `vpn.torongo.app:50004`, RouterOS `7.24.4`
- **Check time:** 2026-12-02 14:38 (Asia/Dhaka)
- **Method:** read-only RouterOS API + log audit
- **Status:** **no configuration was changed**
- **Screenshot lines:** `login failure for user admin from 87.120.12.61 via api` etc.

## 1. Short answer

**এগুলো HotSpot user-এর login failure নয়।** এগুলো **MikroTik router-এর নিজের management login (API/Winbox) failure** — অর্থাৎ কেউ router-এর `admin`/`root`/`webadmin` ইত্যাদি username দিয়ে router-এ ঢোকার চেষ্টা করেছে, ব্যর্থ হয়েছে।

| Type | Log topic | Message example | Meaning |
|---|---|---|---|
| **Router admin failure** | `system,error,critical` | `login failure for user admin from 87.120.12.61 via api` | কেউ router management-এ login করতে চেয়েছে, ব্যর্থ |
| **HotSpot user failure** | `hotspot,info,debug` | `01327999079 (10.5.48.90): login failed: Invalid password or PIN.` | HotSpot customer login ব্যর্থ |

সুতরাং স্ক্রিনশটের লাইনগুলো **router brute-force / scanning attempt**-এর লক্ষণ, HotSpot customer login-এর ঘটনা নয়।

## 2. What the log shows

Log window: **2026-12-02 10:00:40 → 14:38:32** (939 rows)

| Metric | Count |
|---|---:|
| Router admin login failures | **170** |
| … via `api` | **167** |
| … via `winbox` | **3** |
| Unique source IPs | 9 |
| Unique usernames tried | 60+ |

### Top source IPs

| IP | Failed attempts |
|---|---:|
| **87.120.12.61** | **134** |
| 82.79.49.145 | 5 |
| 217.112.168.133 | 5 |
| 217.112.164.80 | 5 |
| 217.112.169.222 | 5 |
| 36.64.217.97 | 5 |
| 185.179.67.245 | 4 |
| 14.251.12.50 | 4 |
| 37.111.235.251 | 3 |

### Usernames tried

`admin` (79), `root` (10), `support` (3), `user` (3), `cameras` (3), `super` (3), `ADMIN`, `Administrator`, `Admin`, `Root`, `User`, `webadmin`, `netman`, `cracker`, `installer`, `security`, `manager`, `operator`, `sysadmin`, `ftp`, `ssh`, `D-Link`, `ruckus`, `Polycom`, `motorola_72`, `bbsd-client`, `netrangr`, `cmaker`, `dadmin`, ইত্যাদি।

এগুলো সাধারণ **IoT/router default-credential dictionary attack**-এর typical username list। `87.120.12.61` থেকে প্রায় প্রতি ৩০–৪০ সেকেন্ডে একটি attempt — automated scanner।

## 3. Was any attempt successful?

**Main brute-force IP `87.120.12.61` থেকে কোনো successful router login পাওয়া যায়নি** (এই log window-এ)।

তবে একটি IP `37.111.235.251` থেকে 3টি failed attempt এবং পরে সফল login আছে:

```text
13:01:04  login failure for user mamun from 37.111.235.251 via winbox
13:01:14  user mamun logged in from 37.111.235.251 via winbox
13:03:36  user Auranet logged in from 37.111.235.251 via winbox
13:03:52  user Auranet logged in from 37.111.235.251 via winbox
13:04:46  user Auranet logged in from 37.111.235.251 via winbox
```

এটি সম্ভবত আপনার/অনুমোদিত admin-এর নিজের public IP (একবার password typo হয়েছে, তারপর successful)। **আপনি `37.111.235.251` চিনলে এটি legitimate; না চিনলে অবশ্যই যাচাই করুন।**

## 4. Why the attempts can reach the router

### `/ip service` — management services open

| Service | Port | State |
|---|---:|---|
| `api` | **8728** | **enabled** |
| `winbox` | **8291** | **enabled** |
| `www` | **80** | **enabled** |
| `reverse-proxy` | 443 | enabled |
| `ftp` / `ssh` / `telnet` | 21/22/23 | disabled |
| `api-ssl` | 8729 | disabled |

`api`/`winbox`-এ **`address=` restriction নেই** — অর্থাৎ যেকোনো source থেকে reachable হতে পারে।

### Firewall input chain

`/ip/firewall/filter` input chain-এ API/Winbox-এর জন্য কোনো allow/drop restriction নেই:

```text
input  accept udp 4799  comment="Allow Torongo RADIUS PoD"
input  jump  hs-input
input  drop  tcp 64872-64875
```

`address-list` blacklist: **0 entries**  
`script`/`scheduler` auto-block: **0 / 0**

অর্থাৎ failed attempt автоматически block করার কোনো mechanism নেই।

## 5. Risk

- **Brute-force risk:** API/Winbox ইন্টারনেট থেকে reachable, তাই password guess চলবে।
- **API is plaintext on 8728:** credential/payload sniffing risk if path is not VPN/encrypted.
- **No auto-block:** 170 failures শুধু log হচ্ছে, source block হচ্ছে না।
- **Router user list:** `admin`, `root`, `webadmin` নেই — তাই ওই username-এ success হওয়ার risk নেই। কিন্তু `mamun`, `hasan`, `Torongo` (full), `FBSupport` (write), `Auranet` (read) আছে — এদের password শক্ত না হলে risk আছে।
- **`Auranet` read-only** হলেও router information পড়া যায়; password শক্ত রাখুন।

## 6. Recommended actions — NOT applied

Priority order:

1. **Restrict API/Winbox to VPN/known admin IPs** — `/ip service`-এ `api` ও `winbox`-এর `address` দিন (যেমন `10.10.0.0/24` বা আপনার static admin IP), অথবা বাইরে থেকে দরকার না হলে disable করুন।
2. **Firewall input chain-এ 8291/8728-এর জন্য WAN drop** দিন, শুধু VPN/known IP allow করুন। ভুল rule দিলে নিজেই lockout হতে পারেন — তাই backup + safe order আবশ্যক।
3. **`www` (80) ও `reverse-proxy` (443)** আসলে দরকার কি না যাচাই করুন; HotSpot portal-এর জন্য দরকার হলে শুধু সেই প্রয়োজনটা রাখুন।
4. **সব router user-এর strong unique password**; অব্যবহৃত account (`MOL` disabled, `Auranet` read-only) দরকার না হলে disable/remove।
5. Failed attempt monitoring/auto-block চাইলে address-list + script/scheduler দিয়ে fail2ban-style setup করা যায় — কিন্তু আগে locking risk যাচাই করতে হবে।

**কোনো change এই report-এ করা হয়নি।** আলাদা approval দিলে backup সহ করব।

## 7. Bottom line

- **এগুলো HotSpot user login failure নয়।**
- এগুলো **router admin/API brute-force attempts** — `system,error,critical`, `via api`/`via winbox`।
- **170 failures** in ~4.6 hours; top attacker IP **`87.120.12.61` (134 attempts)**।
- **Main attacker IP থেকে কোনো successful login নেই**, কিন্তু API/Winbox public-facing এবং unprotected — তাই risk বাস্তব।
- HotSpot customer `01327999079`-এর failure আলাদা ঘটনা; সেটি RADIUS account reject (আগের report-এ বিস্তারিত)।
