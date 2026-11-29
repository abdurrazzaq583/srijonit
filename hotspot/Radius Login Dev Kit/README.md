# R-net Service — Hotspot Login Page (v2.0)

MikroTik Hotspot login page with **Bangla + English** error messages, an offline
**error simulator**, and in-page **register / voucher / self-care modal flows**
(mobile → OTP → PIN → package → payment).

> Status: **v2 built 2026-11-13** · v1 preserved · No framework · No build step · Works offline

---

## 1. Files

```
Radius Login Dev Kit/
├── GUIDE.txt          ← plain-text guide (everything in one file, opens in Notepad)
├── README.html        ← full guide (open this in a browser)
├── README.md          ← this file
├── login.html         ← PRODUCTION file (upload to MikroTik)
├── md5.js             ← needed only if CHAP login is enabled
├── img/               ← logo.jpg + fastzone1-3.jpg
└── simulator/         ← TEST ONLY (never upload)
    ├── login.html
    ├── sim.css
    └── sim.js
```

The simulator loads images from `../img/`, so there is only one copy of the pictures.

---

## 2. Quick test (3 steps)

1. Open `simulator/login.html` in any browser.
2. Click **🧪 Simulator** (bottom-right).
3. Login with **`123456` / `123456`** → green success card.
   Anything else → MikroTik's real error card.

In the panel, **all 14 raw MikroTik messages are shown as chips (1–14)** — no dropdown, nothing
hidden. Click a chip to see exactly how the production page will render that error.
There is also a **custom message** box.

### Try the v2 flows

1. Click **রেজিস্টার** on the page (no new tab — a modal opens).
2. Mobile `01712345678` → **সাবমিট** → OTP `123456` → **সাবমিট**.
3. PIN `1234` twice → pick a package → pick bKash → **পেমেন্ট করুন** → success card.
4. **ভাউচার** follows the same pattern, ending with a voucher-number step.
5. **সেলফ কেয়ার** → login with `123456` / `123456` → account card.

---

## 2.1 v2 modal flows (register / voucher / self-care / forgot PIN)

Four service cards now open an in-page modal instead of an external link.

| Flow | Steps |
|---|---|
| **রেজিস্টার** | mobile → OTP → PIN (4 digit ×2) → package → payment → success |
| **ভাউচার** | mobile → OTP → PIN → voucher number → success |
| **সেলফ কেয়ার** | mobile/username + PIN → account summary |
| **পিন ভুলে গেছি** | mobile **or** username → OTP → new PIN → success |

Register screen texts (as requested):

- “পরবর্তীতে লগইন করার জন্য এই পিনটি সেট করুন এবং মনে রাখুন”
- “পিনটি গোপন রাখুন, কারো সাথে শেয়ার করবেন না”

Packages: ৩০ দিন ৳150 · ১ দিন ৳10 · ৭ দিন ৳50. Payment: bKash / Nagad / Rocket / Card.

### Demo vs live

```js
var RNET_DEMO = true;          // demo: OTP 123456, payment auto-success
var RNET_DEMO_OTP = "123456";
```

Set `RNET_DEMO = false` and fill in the 6 API hooks — the demo hints hide themselves:

```js
RNET_API.sendOtp(phone)                       // → { ok: true }
RNET_API.verifyOtp(phone, code)               // → { ok: true }
RNET_API.register({ phone, pin, pkg, method })// → { ok: true }
RNET_API.activateVoucher({ phone, pin, voucher })
RNET_API.resetPin({ user, pin })              // → { ok: true }
RNET_API.selfCare({ user, pass })             // → { ok: true, account: {...} }
```

> Real OTP needs an SMS gateway / server. Everything else (UI, validation, steps,
> error messages) is finished — only those 6 functions need `fetch()`.

---

## 3. Error mapping

| MikroTik raw error | বাংলা | English |
|---|---|---|
| `invalid username or password` / `wrong password` | ইউজারনেম বা পাসওয়ার্ড ভুল | Invalid username or password |
| `user X is already logged in` / `mac limit exceeded` | এই একাউন্ট ইতিমধ্যে অন্য ডিভাইসে চালু আছে | User is already logged in |
| `invalid MAC address` | ডিভাইসের MAC মেলেনি | Invalid MAC address |
| `no more sessions allowed for user X` | এই ইউজারের আর সেশন খোলা যাচ্ছে না | No more sessions allowed |
| `user X has reached uptime limit` / `traffic limit reached` | প্যাকেজের মেয়াদ বা ডাটা শেষ | Uptime / traffic limit reached |
| `user X is disabled` | একাউন্টটি বন্ধ আছে | User is disabled |
| `cannot assign ip address - no more free addresses` | নেটওয়ার্কে ফ্রি IP নেই | No more free IP addresses |
| `RADIUS server is not responding` | সার্ভারের সাথে সংযোগ হচ্ছে না | RADIUS server is not responding |
| `too many failed login attempts` | অনেকবার ভুল চেষ্টা হয়েছে | Too many failed login attempts |
| `user X not found` | ইউজার খুঁজে পাওয়া যায়নি | User not found |
| anything unknown | লগইন করা যায়নি | Login failed |

Matching order (first match wins): too-many-attempts → invalid user/pass → no-more-sessions →
already-logged-in/mac-limit → invalid-MAC → uptime/traffic → disabled → IP-pool → RADIUS →
not-found → fallback.

### MAC Fresh button

For **MAC / device-limit** errors only, an extra orange button appears inside the error card:

| Shows on | Link |
|---|---|
| `user X is already logged in` / `mac limit exceeded` | `https://torongo.app/portal/hasan-wi-fi-zone/login` |
| `invalid MAC address` | (same) |
| `no more sessions allowed for user X` | (same) |

Text above it: “MAC Fresh করলে আপনার আগের সব ডিভাইসের MAC ফ্রেশ হয়ে যাবে, এবং আপনি নতুন
ডিভাইস দিয়ে নতুন করে লগইন করতে পারবেন।”

Enable/disable per error with the `macFresh: true` flag in `LOGIN_ERROR_MAP`.


---

## 4. How it works

```
form submit
  → MikroTik rejects
  → page reloads with $(error) and $(if error) becomes active
  → modal auto-opens
  → JS reads the raw text from <div id="rawLoginError" hidden>$(error)</div>
  → describeLoginError(raw) matches LOGIN_ERROR_MAP (regex, in order)
  → renderLoginError() fills #loginErrorBox: emoji + Bangla + English + hint + raw code
```

Code map (`login.html`, last `<script>`):

| Item | Name |
|---|---|
| Mapping table | `LOGIN_ERROR_MAP` |
| Matcher | `describeLoginError(raw)` |
| Renderer | `renderLoginError()` |
| Error box markup | `#loginErrorBox` inside `$(if error)` block |
| Card styles | `.service-btn`, `.svc-register` … `.svc-forgot` |
| Card order / links | `.services-grid` → 6 blocks |

### Add a new error

```js
{
  re: /your new router message/i,
  emoji: "⚠️",
  bn: "বাংলা টাইটেল",
  en: "English subtitle",
  hint: "ইউজারকে কী করতে বলবেন"
}
```

Then add the same raw string to `SIM_ERRORS` in `simulator/sim.js` to get it as a chip in the panel.

---

## 5. Customize

Card colours are one CSS line each (`--svc`, `--svc-soft`, `--svc-line`, `--svc-shadow`):

| Card | Class | Colour |
|---|---|---|
| রেজিস্টার | `.svc-register` | `#10b981` |
| ইউজার লগইন | `.svc-login` | `#2563eb` |
| ভাউচার | `.svc-voucher` | `#f59e0b` |
| সেলফ কেয়ার | `.svc-selfcare` | `#8b5cf6` |
| হেল্পলাইন | `.svc-help` | `#f43f5e` |
| পিন ভুলে গেছি | `.svc-forgot` | `#0891b2` |

- Card order = order of the 6 blocks inside `.services-grid` (flex-wrap, 3 per row, last row centered).
- Helpline `01728261208` appears in 6 places — use Find & Replace.
- **MAC Fresh button link** lives in `#macFreshBox` → `.mac-fresh-btn` (one `<a href>`);
  its colour is `.mac-fresh-btn { background: linear-gradient(...) }` in the CSS.
- **v2 flow accent colours:** `.modal-card.flow-reg` `#10b981` · `.modal-card.flow-vou` `#f59e0b`
  · `.modal-card.flow-self` `#8b5cf6` · `.modal-card.flow-fp` `#0891b2`.
- The old “পাসওয়ার্ড ভুলে গেছি” external link is **gone** — card 6 is now a modal
  (`fpOpen()`) that resets the PIN, so there is no placeholder URL left to fix.

---

## 6. Deploy to MikroTik

1. WinBox → **Files** → hotspot folder.
2. Upload `login.html` (keep a backup of the old one).
3. Keep `img/` (and `md5.js` if CHAP is on) in the same folder.
4. Test from a client with a wrong password → Bangla error card should appear.

**Never upload** `simulator/login.html`, `sim.css`, `sim.js` — they contain fake login logic.

---

## 7. Test checklist

| # | Test | Expected |
|---|---|---|
| 1 | `123456` / `123456` | green success card |
| 2 | `123456` / `wrong` | 🔒 invalid username or password |
| 3 | all 14 error chips (1–14) | matches the table in section 3 |
| 4 | custom `hello world` | ⚠️ Login failed (fallback) |
| 5 | dark mode toggle | whole page + error box render correctly |
| 6 | 390px viewport | 3+3 cards, no horizontal scroll |
| 7 | card hover | lift + matching coloured shadow |
| 8 | DevTools console | no errors |
| 9 | `invalid MAC address` / `already logged in` | orange **MAC Fresh** button appears; opens torongo link in a new tab |
| 10 | `traffic limit reached` | MAC Fresh button stays hidden |
| 11 | **রেজিস্টার** card | modal opens (no new tab) |
| 12 | mobile `123` | “সঠিক ১১ ডিজিটের মোবাইল নম্বর দিন” |
| 13 | `01712345678` + OTP `123456` | moves to the PIN step |
| 14 | wrong OTP `111111` | “OTP মেলেনি” + boxes cleared |
| 15 | PIN `1234` / `4321` | “দুইবার লেখা পিন মিলছে না” |
| 16 | package + bKash | success card after ~1.2 s |
| 17 | **ভাউচার** flow | mobile → OTP → PIN → voucher no. → success |
| 18 | **সেলফ কেয়ার** `123456`/`123456` | account card with package, MAC, usage bar |
| 19 | `Esc` / click outside | modal closes |
| 20 | dark mode + all flows | colours correct, no white blocks |

---

## 8. Tech notes

- Pure HTML/CSS/vanilla JS — nothing to install, nothing to build.
- MikroTik tags used: `$(error)`, `$(username)`, `$(link-login-only)`, `$(mac)`, `$(ip)`, `$(if …)`.
- The simulator has these tags stripped, which is why it cannot be used as a real login page.
- Error matching is client-side, so it works best when the router locale is English.
- `login.html` ≈ 90 KB (with the v2 flows) · images ≈ 2.8 MB (cached after first load).

---

Support: **01728261208**
