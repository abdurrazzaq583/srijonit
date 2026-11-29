# Net Doctor (Android)

One-tap network diagnostic app for Astha Net hotspot users. The phone checks only the layers it can actually see (phone / Wi-Fi, DHCP, signal, router, hotspot login, DNS, internet, billing reachability) and produces a structured JSON report. RADIUS cannot be probed from a phone, so it is reported as `skip` and should be verified on the backend with `radclient`.

As of **v1.5** the app also contains the complete hotspot self-service journey — signup, voucher, package purchase, payment, login and self-care — backed by a real JSON API in `fullisp` (`/api/portal/*`).

## Hotspot login (v1.1+)

The app opens on a **login screen**. The user enters their **billing hotspot user id + password**; the app validates them against the existing fullisp API and only then unlocks the dashboard.

```
POST <Billing Auth URL>?format=json
X-Hotspot-Token: <router key from Settings → Hotspot API>
username=<hotspot user id>&password=<hotspot password>
```

- The endpoint is `https://fullisp.srijonit.com/api/hotspot/auth` by default (`HotspotAuthController` → `HotspotApiService::authenticate`). Billing checks the credential against its `Client` records, honours account status/expiry/PIN/voucher, and provisions the grant to `radcheck` (RADIUS) or the router's local user list **before** replying.
- On `auth=accept` the app saves the session locally and also POSTs the same credential to the gateway's `/login` (`GatewayLogin`), so **this device is logged into the hotspot** (domain / link / IP access). This is best-effort: a billing Accept still unlocks the app if the phone is not on the hotspot Wi-Fi.
- On `auth=reject` the billing `message` is shown (e.g. expired, wrong password).
- **Logout** clears the local session and returns to the login screen.

Configure **Billing Auth URL** and **Hotspot API Token** in the app's Settings. The token is the same `HOTSPOT_API_TOKEN` / Settings → Hotspot API router key the login page already uses; it is an identifier, not a customer secret, and is rate-limited server-side (`throttle:180,1`).

**Backend is not part of this project.** The report POST target is separate from the login endpoint; configure it under **Admin endpoint URL**. That endpoint is responsible for saving to DB, sending to Telegram, and sending email. See [REPORT-API.md](REPORT-API.md) for the exact contract.

## Full self-service (v1.5+)

The launcher is now a **home screen** with one card per service. Login is still reachable from there, and no configuration is needed:

| Card | What it does |
|---|---|
| User Login | Existing billing user id + password → opens the device hotspot session, stores a signed self-care token |
| Register | Mobile → demo OTP → 4-digit PIN → package → real payment → credentials + token |
| Voucher | Mobile → demo OTP → PIN → real voucher → credentials + token |
| Self Care | Account, package, expiry, balance, live session, payment history, new package, change PIN, MAC unlock |
| Net Doctor Check | The original one-tap diagnostic + auto-report |
| Forgot PIN / Helpline / Settings | OTP reset, call support, server config |

**API:** `GET/POST https://fullisp.srijonit.com/api/portal/*` (see `HotspotPortalController`). Every call sends `X-Hotspot-Token`; self-care calls also send `X-Portal-Token` (a 30-day HMAC token signed with the router key). The web server strips `Authorization`, so the custom header is required.

**Policy (operator's choice):**
- **OTP is demo only** — no SMS is sent; the code from Settings → `portal_demo_otp` (default `123456`) is shown in the app.
- **Payment is real gateways only** — bKash, Nagad, Rocket, DGE Pay, EPS, PayStation. `demo` is excluded. Until a gateway is enabled **and** fully configured in the admin panel, the payment step shows a clear message instead of offering a fake payment.

After a gateway callback verifies the transaction, the app polls `GET /api/portal/payment-status?invoice=...`; the backend then provisions the account via `SelfRegistrationService` and returns the hotspot credentials plus the self-care token.

## Play Store readiness

- **Permissions:** only `INTERNET`, `ACCESS_NETWORK_STATE`, `ACCESS_WIFI_STATE`.
- **No location permission** — SSID is deliberately not read (Android 8.1+ would require fine location). The app identifies the hotspot via gateway IP and configurable status URL/markers.
- **No AccessibilityService**, no auto-clicking, no root, no IMEI/contacts/photos.
- No third-party / AndroidX libraries — pure Android framework + Java.
- Data sent: device model/manufacturer/Android version, IP/gateway/DNS, signal level, check results. No personal data.

> Privacy policy tip for Play listing: state that only diagnostic network data is sent to the operator's server on request, and no personal identifiers are collected.

## What it checks

| # | Check id | Layer | Method |
|---|---|---|---|
| 1 | `wifi` | Phone / Wi-Fi | active network transport + signal (API 29+) |
| 2 | `dhcp` | IP / DHCP | `LinkProperties` (gateway + DNS fallback) |
| 3 | `signal` | Wi-Fi signal | `NetworkCapabilities.getSignalStrength()` |
| 4 | `router` | MikroTik / router | TCP connect to gateway port 80, latency ms |
| 5 | `hotspot` | Hotspot login | GET status URL, match login/logged-in markers |
| 6 | `dns` | DNS | resolve billing host (or a fallback host) |
| 7 | `internet` | Upstream | Android `VALIDATED`, else GET internet URL |
| 8 | `billing` | Billing server | TCP connect to configured host:port |
| 9 | `radius` | RADIUS | `skip` — must be checked on backend |

All probes run while the process is bound to the active Wi-Fi `Network` so results are not polluted by mobile data. The verdict picks the most likely failing layer.

## Configure

Open the app → **Settings**:

| Field | Meaning |
|---|---|
| Admin endpoint URL | Your PHP/API URL that receives the POST report |
| API key | Sent as `X-API-Key` header (optional) |
| Hotspot status URL | e.g. `http://GATEWAY/status.html`; `{gateway}` is replaced with the real gateway IP. Blank → `http://<gateway>/status.html` |
| Login marker | Text that indicates the login page (default `username`) |
| Logged-in marker | Text that indicates logged-in state (default `Logout`) |
| Billing host / IP + port | For DNS + TCP reachability check |
| Internet check URL | e.g. `https://www.google.com/generate_204` |

If no endpoint is configured, the **Send** button shows a hint, but **Copy** and **Share** still work so the report can be sent manually.

## Build

```powershell
& "C:\Users\HJ\AppData\Local\Temp\opencode\android\gradle\gradle-8.7\bin\gradle.bat" `
  -p "C:\xampp\htdocs\hotspot\netdoctor" assembleRelease --console=plain
```

Or just run `build-apk.bat`. Signed APK output:

```
app\build\outputs\apk\release\app-release.apk
```

A friendly copy is kept at `Net-Doctor-v1.5.apk` (and published to `https://fullisp.srijonit.com/Net-Doctor-v1.5.apk`).

Signing uses the same ASTHA NET keystore as `machelper` (`keystore.properties` + `keystore/netdoctor-release.jks`). Keep the keystore and `keystore.properties` **private** — do not commit them to any public repo.

## Version

- package: `net.astha.netdoctor`
- versionCode `6`, versionName `1.5` (full hotspot self-service)
- minSdk 21, targetSdk 34

### APK files

- `Net-Doctor-v1.5.apk` — current (self-service: register / voucher / payment / self-care + login + one-button diagnosis)
- `Net-Doctor-v1.4.apk` — voucher login without captive portal
- `Net-Doctor-v1.3.apk` — login + one-button auto-send + MAC check
- `Net-Doctor-v1.2.apk` — one-button auto-send
- `Net-Doctor-v1.1.apk` — login + diagnostics (manual send)
- `Net-Doctor-v1.0.apk` — diagnostics only

## MAC / bind-MAC check (v1.3+)

The app **does not read the phone's own MAC**. Android 10+ only returns a fake
`02:00:00:00:00:00` to ordinary Play apps, which would flag every user as a
"MAC change". Instead:

1. Billing's auth reply includes `saved_mac` — the MAC stored for that user
   **before** this login rewrote it (`HotspotApiService` captures it explicitly).
2. After the best-effort gateway login, the app reads the MAC from the MikroTik
   **`/status` page** (`GatewayStatus`) — exactly the address the hotspot uses
   for binding.
3. Both go into the report as `bound_mac` / `current_mac`; the server compares
   them (`MacCompareService`) and returns a Bangla verdict that is stored on the
   report and shown on the result screen and in **Hotspot Doctor**.

Verdicts: `matched`, `changed`, `no_binding`, `unknown`. A locally-administered
MAC is also flagged as random with a "Use device MAC" hint (same rule as the
`machelper` app).

## Auto-send (v1.2+)

After login only **one button** is shown. One tap runs all checks and immediately POSTs the report to `https://fullisp.srijonit.com/api/doctor/report` with the `X-Hotspot-Token` header. Both the endpoint and the token are pre-set in `Prefs`, so no configuration is needed. The JSON includes the logged-in `username` so reports appear user-wise in the billing panel's **Hotspot Doctor** menu. A result screen shows the verdict, per-check detail, and whether the send succeeded; **Logout** lives there so the home screen stays single-button.
