# Hotspot API Mode — MikroTik "Login by HTTP"

> এই ডকুমেন্টটা বলে দেয় কীভাবে router-এর login page থেকে username/password billing app-এ পাঠিয়ে
> `Auth=Accept` / `Auth=Reject` উত্তর নেওয়া যায় — অর্থাৎ **MikroTik Login by HTTP**।
> দুটো দিক আলাদা করে লেখা: **Billing side** (Laravel) আর **MikroTik side** (RouterOS)।

---

## 0. আগে একটা কথা পরিষ্কার করে নিই

MikroTik RouterOS-এ সরাসরি এমন কোনো অপশন **নেই** যেটা বলে "hotspot client-এর username/password
একটা external URL-এ POST করো, উত্তর দেখে Accept/Reject করো"। `/ip hotspot profile`-এর
`login-by`-তে শুধু এই ভ্যালুগুলো আছে:

```
mac, cookie, http-chap, https, http-pap, trial, mac-cookie
```

এর মধ্যে কোনো "external HTTP auth" নেই। তাই কাজটা করার দুটো বাস্তব উপায়:

| পথ | কে সিদ্ধান্ত নেয় | কখন ভালো |
|----|------------------|-----------|
| **A. RADIUS** | FreeRADIUS + billing-এর DB | সবচেয়ে নির্ভরযোগ্য, বড় নেটওয়ার্ক, accounting সহ |
| **B. Custom `login.html`** | billing-এর `/api/hotspot/auth` | RADIUS ছাড়া ছোট সেটআপ, বা billing-এ নিজের logic চাইলে |

এই মডিউল **দুটোই** সাপোর্ট করে। একটা গুরুত্বপূর্ণ পয়েন্ট:

> **Billing শুধু "হ্যাঁ/না" বলে না — Accept বলার পরে credential-টা router-এ ব্যবহারযোগ্য করেও দিতে হয়।**
> কারণ Accept-এর পরে client-কে আসলে authenticate করে **router নিজেই** (RADIUS অথবা local user list দিয়ে)।
> Billing যদি শুধু `Auth=Accept` দেয় কিন্তু `radcheck`/local user-এ কিছু না লেখে, তাহলে client
> "billing বলেছে ঠিক আছে" দেখেও router-এ login করতে পারবে না।

---

## 1. এক নজরে flow

```
  Client (browser)
        │  username + password
        ▼
  RouterOS login.html  ──POST──►  Billing  POST /api/hotspot/auth
        ▲                              │
        │                              ├─ DB-তে client/voucher যাচাই
        │                              ├─ Accept হলে:
        │                              │    • RADIUS router  → radcheck/radgroupreply
        │                              │    • API router     → local hotspot user
        │                              └─ Auth=Accept / Auth=Reject
        │  302 back to $(link-login-only)?username=..&password=..
        └──────────────────────────────┘
                                       │
                            RouterOS আবার নিজে authenticate করে
                            (RADIUS বা local user) → internet চালু
```

---

## 2. Billing side (Laravel) — যা করতে হবে

### 2.1 Endpoint

| Method | URL | কাজ |
|--------|-----|-----|
| `POST`/`GET` | `/api/hotspot/auth` | login যাচাই, Accept/Reject |
| `GET` | `/api/hotspot/status?username=...` | শুধু read-only heartbeat (কিছু grant করে না) |

### 2.2 Router key (token)

Caller-এর কোনো admin session নেই, তাই endpoint একটা **shared router key** দিয়ে সুরক্ষিত।
Key পাঠানো যায়:

- form field `token=...`
- query string `?token=...`
- header `X-Hotspot-Token: ...`

Key সেট না থাকলে endpoint **503** দেয় (কাউকে ঢুকতে দেয় না), ভুল key হলে **401**।

> Key `login.html`-এর ভেতরে বসানো থাকে, তাই client এটা দেখতে পায়। এটা **router চেনার key**,
> admin password নয়। misuse হলে Settings → Hotspot API → **Rotate key** চাপুন, তারপর প্রতিটি
> router-এ `login.html` আবার আপলোড করুন।

### 2.3 Settings (admin panel)

**Settings → Hotspot API** পেজে:

- **Enable Hotspot API** — বন্ধ থাকলে সব request 503।
- **Grant mode**:
  - `auto` — router-এর `auth_mode` দেখে সিদ্ধান্ত: `radius` হলে `radcheck`, `api` হলে
    MikroTik API দিয়ে local hotspot user (global `RADIUS_ENABLED` এখানে প্রভাব ফেলে না)
  - `radius` — সবসময় RADIUS-এ লেখা (router-এ `use-radius=yes`)
  - `api` — সবসময় router-এর local hotspot user বানানো (router-এ API login লাগবে)
- **Rotate key** — নতুন token।
- **Download login.html** — endpoint + key বসানো ready-made RouterOS login page।
- **Test a login** — username/password দিয়ে সরাসরি endpoint টেস্ট।

### 2.4 `.env` (deploy-time default)

```env
HOTSPOT_API_ENABLED=true
HOTSPOT_API_TOKEN=change-me-long-random-string
HOTSPOT_API_FORMAT=text        # text | json | redirect
HOTSPOT_API_MODE=auto          # auto | radius | api
HOTSPOT_API_PROVISION=true     # Accept-এর আগেই router/RADIUS-এ credential লিখবে
HOTSPOT_API_SESSION_GRACE=60   # Session-Timeout-এর সর্বনিম্ন মান (সেকেন্ড)
```

DB-তে (Settings পেজ থেকে) সেভ করা মান `.env`-কে **override** করে। এটাই `RadiusConfig`-এর মতো
একই precedence।

### 2.5 Request ও reply

Request (form-urlencoded বা query):

```
token=<router-key>
username=<client username / phone / voucher code>
password=<password / PIN / খালি>
format=text|json|redirect      # না দিলে .env-এর default
mac=AA:BB:CC:DD:EE:FF          # optional
ip=10.5.50.23                  # optional
server=hotspot1                # optional, router চেনার জন্য
router=<router name/ip>        # optional, nas / nasid / nas-ip-address-ও চলে
link-login-only=http://10.5.50.1/login   # redirect format-এর জন্য
link-orig=http://example.com/            # redirect-এর পর কোথায় যাবে
```

**`format=text`** (script-friendly):

```
Auth=Accept
Username=rahim123
Password=secret123
Mikrotik-Rate-Limit=5M/5M
Session-Timeout=2592000
```

```
Auth=Reject
Message=Invalid username or password
```

**`format=json`**:

```json
{
  "auth": "accept",
  "message": "OK",
  "username": "rahim123",
  "password": "secret123",
  "reply": { "Mikrotik-Rate-Limit": "5M/5M", "Session-Timeout": "2592000" },
  "client": { "username": "rahim123", "full_name": "Rahim", "status": "active", "expire_at": "2026-12-01 00:00:00" },
  "router": { "name": "Main Router", "ip_address": "10.5.50.1" }
}
```

**`format=redirect`**: `link-login-only`-তে 302, সাথে `username`/`password`/`dst` অথবা `error`।
নিরাপত্তার জন্য redirect শুধু router-এর নিজের IP, billing host, private/loopback IP বা LAN
hostname-এ যায়; public host হলে text reply-তে fallback করে (password leak রোধ করতে)।

### 2.6 কোন credential গ্রহণ করা হয়

- **Client username + password** — `clients.username`, অথবা `subscriptions.username`
- **Phone + PIN** — `username` = মোবাইল নম্বর (`01XXXXXXXXX`), `password` = PIN
- **Voucher code** — password খালি থাকলে বা password == username হলে voucher হিসেবে ধরা হয়;
  Redeem করে একটা guest account বানানো হয় এবং সেই credential reply-তে দেওয়া হয়
- **MAC-only** — username না মিললে `mac` দিয়ে client খোঁজা হয়

Reject হয় যদি: username/password ভুল, `status != active`, বা `expire_at` পার হয়ে গেছে
(তখন client-এর status `expired` করে দেওয়া হয়)।

### 2.7 Rate limit

`throttle:180,1` — প্রতি মিনিটে ১৮০ request। একটা router-এর জন্য যথেষ্ট; বেশি লাগলে
`routes/api.php`-এ বদলান।

---

## 3. MikroTik side (RouterOS) — যা করতে হবে

### পথ A — RADIUS (recommended)

Router নিজে FreeRADIUS-কে জিজ্ঞেস করে, আর FreeRADIUS billing-এর DB পড়ে। এখানে `login.html`
বদলানোর দরকার নেই (তবে custom page চাইলে করা যায়)।

```rsc
# 1) RADIUS server
/radius
add service=hotspot address=<RADIUS-IP> secret=<SECRET> \
    authentication-port=1812 accounting-port=1813

# 2) Hotspot profile
/ip hotspot profile
set [find name=hsprof1] use-radius=yes login-by=http-pap,cookie

# 3) Billing host যাতে walled-garden-এ থাকে (login page/portal load হওয়ার জন্য)
/ip hotspot walled-garden
add dst-host=<BILLING-HOST> action=allow
```

Billing-এ router-টা `auth_mode = radius` (অথবা Settings-এ mode `auto`/`radius`) রাখুন।

> `http-chap` দিয়ে RADIUS চাইলে FreeRADIUS-এ CHAP সাপোর্ট থাকতে হবে। সাধারণ সেটআপে
> `http-pap` সবচেয়ে সহজ ও নির্ভরযোগ্য। HTTPS চাইলে `login-by=https` + সার্টিফিকেট।

**Accept-এর পরে কী হয়:** billing `radcheck`-এ (এবং দরকারে `radgroupreply`-এ) username/password
লিখে দেয়, তারপর FreeRADIUS সেটা পড়ে `Access-Accept` দেয়।

### পথ B — Custom `login.html`

RADIUS ছাড়া, শুধু billing-এর সিদ্ধান্তে চালাতে চাইলে:

```rsc
# 1) Billing host walled-garden-এ
/ip hotspot walled-garden
add dst-host=<BILLING-HOST> action=allow

# 2) Login page: Settings → Hotspot API → Download login.html
#    File name: login.html
#    Files → hotspot/ ফোল্ডারে আপলোড করুন (WinBox/WebFig/FTP)

# 3) Profile-এ login-by ঠিক করুন
/ip hotspot profile
set [find name=hsprof1] login-by=http-chap,cookie
```

`login.html`-এ যা বসানো থাকে:

- `action` = billing endpoint
- hidden `token`, `format=redirect`
- `$(link-login-only)`, `$(link-orig)`, `$(mac)`, `$(ip)`, `$(server-name)`, `$(username)`, `$(error)`

RouterOS এই `$(...)` ভেরিয়েবলগুলো serve করার আগেই বসিয়ে দেয়, তাই ফাইলটা হুবহু আপলোড করলেই চলে।

**Accept-এর পরে কী হয়:** billing router-এর local hotspot user বানায় (MikroTik API দিয়ে),
তারপর browser-কে `$(link-login-only)?username=..&password=..`-এ ফেরত পাঠায়; router সেই
credential দিয়ে নিজে login করায়। তাই এই পথে **router-এ API login অবশ্যই দিতে হবে**:

```rsc
/ip service
set api disabled=no
/user
add name=billing group=full password=<strong-password>
# billing app-এ Router-এর username/password এইটাই হবে
```

### যেকোনো পথে দরকারি চেক

```rsc
# walled-garden ঠিক আছে?
/ip hotspot walled-garden print

# hotspot active session
/ip hotspot active print

# local hotspot user (পথ B)
/ip hotspot user print

# RADIUS client state (পথ A)
/radius print
```

---

## 4. টেস্ট করার নিয়ম

### 4.1 Billing থেকে সরাসরি

```bash
curl -X POST "https://billing.example.com/api/hotspot/auth" \
  -d "token=<ROUTER-KEY>" \
  -d "username=rahim123" \
  -d "password=secret123" \
  -d "format=text"
```

প্রত্যাশিত: `Auth=Accept`।

```bash
# ভুল password
curl -X POST "https://billing.example.com/api/hotspot/auth" \
  -d "token=<ROUTER-KEY>" -d "username=rahim123" -d "password=wrong"
# → Auth=Reject / Message=Invalid username or password

# JSON
curl -X POST ".../api/hotspot/auth" \
  -d "token=<ROUTER-KEY>" -d "username=rahim123" -d "password=secret123" -d "format=json"

# Voucher (password খালি)
curl -X POST ".../api/hotspot/auth" \
  -d "token=<ROUTER-KEY>" -d "username=ABC123VOUCHER"
```

Admin panel-এর **Settings → Hotspot API → Test a login** দিয়েও একই কাজ করা যায়।

### 4.2 Router থেকে

1. একটা client device দিয়ে WiFi-তে connect করুন।
2. Captive portal / `http://<router-ip>/login` খুলুন।
3. username/password দিন।
4. `/ip hotspot active print`-এ session দেখা উচিত।

---

## 5. Troubleshooting

| লক্ষণ | কারণ | সমাধান |
|-------|------|--------|
| `Auth=Reject / Hotspot API token is not configured` (503) | key সেট নেই | Settings → Rotate key, অথবা `.env`-এ `HOTSPOT_API_TOKEN` |
| `Auth=Reject / Hotspot API is disabled` | module বন্ধ | Settings → Enable, অথবা `HOTSPOT_API_ENABLED=true` |
| `Auth=Reject / Invalid hotspot token` (401) | key মেলেনি | `login.html` আবার download করে আপলোড করুন |
| `Auth=Accept` কিন্তু internet নেই (RADIUS) | `radcheck`-এ লেখা হয়নি বা FreeRADIUS DB দেখছে না | mode `radius`, `RADIUS_*` env, FreeRADIUS SQL কনফিগ চেক |
| `Auth=Accept` কিন্তু internet নেই (local user) | router-এ API login নেই / API বন্ধ | `/ip service` api enable, Router-এ সঠিক username/password |
| Browser `Auth=Accept` text দেখাচ্ছে, login page-এ ফিরছে না | `link-login-only` public host বা খালি | RouterOS-এর নিজের login page ব্যবহার করুন; `format=redirect` দিন |
| Login page-ই লোড হচ্ছে না | billing host walled-garden-এ নেই | `/ip hotspot walled-garden add dst-host=<billing-host> action=allow` |
| Voucher কাজ করছে না | voucher `available` নয় / expired | Voucher status ও expiry চেক |
| বারবার 429 | rate limit | `throttle:180,1` বাড়ান |

---

## 6. নিরাপত্তা নোট

- Router key client-visible; এটা router চেনায়, admin panel রক্ষা করে না।
- `format=redirect` শুধু private/LAN target-এ যায়, তাই credential public host-এ leak হয় না।
- text reply-তে নতুন লাইন inject হতে না পারে — password/message sanitize করা হয়।
- সব request HTTPS-এ করুন, নাহলে password plaintext-এ যাবে (router ↔ billing)।
- `HOTSPOT_API_PROVISION=false` দিলে billing শুধু Accept/Reject দেবে, router-এ কিছু লিখবে না
  (তখন credential আগে থেকেই router/RADIUS-এ থাকতে হবে)।
- Rotate key করলে পুরোনো `login.html` আর কাজ করবে না — সব router update করতে হবে।

---

## 7. কোড কোথায়

| ফাইল | কাজ |
|------|-----|
| `routes/api.php` | `/api/hotspot/auth`, `/api/hotspot/status` |
| `app/Http/Middleware/VerifyHotspotToken.php` | router key যাচাই (503/401) |
| `app/Services/HotspotApiConfig.php` | DB + `.env` precedence |
| `app/Services/HotspotApiService.php` | credential যাচাই, voucher redeem, grant push |
| `app/Http/Controllers/Api/HotspotAuthController.php` | text/json/redirect reply |
| `app/Http/Controllers/Admin/HotspotApiSettingsController.php` | admin পেজ, rotate, download |
| `resources/views/admin/settings/hotspot-api.blade.php` | Settings UI |
| `resources/views/client/hotspot-api-login.blade.php` | RouterOS `login.html` |
| `config/hotspot.php` | config keys/defaults |
