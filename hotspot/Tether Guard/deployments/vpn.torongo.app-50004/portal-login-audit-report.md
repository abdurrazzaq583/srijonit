# Portal Login Audit — `mirsarai-online-reseller-offline-portal-2026-12-02(1).zip`

- **তারিখ:** 2026-12-02 (রাত)
- **ধরন:** Read-only audit — router-এ কোনো configuration change করা হয়নি
- **রাউটার:** `vpn.torongo.app:50004` (RouterOS 7.24.4), HotSpot `hotspot1` → profile `hsprof1`
- **যে প্রশ্নের উত্তর:** “এই ফাইলে কি এমন সমস্যা আছে যে username/password ভুল পাঠাচ্ছে?”

---

## ১. সংক্ষিপ্ত উত্তর

**হ্যাঁ — কিন্তু সমস্যাটা নতুন `(1).zip`-এ নয়, পুরোনো portal build-এ ছিল।**

- পুরোনো build (`mirsarai-online-reseller-offline-portal-2026-12-02.zip`) **single-field login**: password box নেই, JS জোর করে **password = username** পাঠায়।
- নতুন `(1).zip`-এ আলাদা **password field** যোগ করা হয়েছে এবং `SINGLE_FIELD_LOGIN = false` করা হয়েছে — এটাই সঠিক fix।
- নতুন ফাইলের login submission (field name, POST target, CHAP MD5) **সঠিক** — আমি md5 implementation ও submission flow দুটোই যাচাই করেছি।
- তবে নতুন ফাইলে এখনও ৪টি ছোট/মাঝারি ঝুঁকি রয়ে গেছে (নিচে ধারা ৫)।

**আসল কারণ:** গ্রাহক `01327999079`-এর RADIUS PIN = **9079** (billing panel অনুযায়ী), কিন্তু পুরোনো portal password হিসেবে তার **মোবাইল নম্বরটাই** পাঠাচ্ছিল → RADIUS “invalid password or PIN” দিয়ে reject করছিল।

---

## ২. প্রমাণ — পুরোনো বনাম নতুন `login.html`

| বিষয় | পুরোনো ZIP | নতুন `(1).zip` |
|---|---|---|
| ফাইল সাইজ | 52,080 bytes | 56,443 bytes |
| SHA256 (zip) | `F199D84C…D765C0` | `3B54E917…C9C46E9` |
| `SINGLE_FIELD_LOGIN` | `true` | `false` |
| Password input | `<input type="hidden" name="password" value="">` | `<input type="password" name="password" required …>` |
| ভাষা | English | বাংলা |
| Modal title | “User Account Login” | “ইউজার একাউন্ট লগইন” |

পুরোনো ফাইলের `doLogin()` (line 1068):

```js
var pass = (!SINGLE_FIELD_LOGIN && document.login.password) ? document.login.password.value.trim() : '';
if (!pass) { pass = uname; }          // ← password সবসময় username হয়ে যায়
```

অর্থাৎ পুরোনো build-এ গ্রাহক PIN টাইপ করার কোনো উপায়ই ছিল না — যাই টাইপ করা হোক, portal username-টাকেই password বানিয়ে পাঠাত।

### Live simulation (Node.js + vm, ফাইলের নিজের JS চালিয়ে)

`username = 01327999079`, টাইপ করা PIN = `9079`, CHAP challenge ধরা হয়েছে:

| Build | Portal যা পাঠাল | ফল |
|---|---|---|
| পুরোনো | `username=01327999079`, `password=md5(chap-id + 01327999079 + challenge)` = `47eb5cb4…` | ভুল password |
| নতুন | `username=01327999079`, `password=md5(chap-id + 9079 + challenge)` = `2b45e314…` | সঠিক PIN |

### `md5.js` যাচাই

RouterOS-স্টাইল `hexMD5()` ফাংশনটি Node.js `crypto`-র MD5-এর সাথে ৫টি test vector-এ মিলেছে (`abc`, empty, `a`, `1234`, 70-char string) — **MD5 implementation-এ কোনো bug নেই**।

### গ্রাহকের অ্যাকাউন্ট (billing panel screenshot, `Screenshot_8.png`)

```
Client : 01327999079
Package: 60Mbps - 30Days
PIN    : 9079
Status : Paid / Active / Enabled
```

Router log-এ ওই সময়ে: `trying to log in by http-chap` → `login failed: Invalid password or PIN.` — অর্থাৎ portal ঠিকই CHAP করছিল, কিন্তু **ভুল password (মোবাইল নম্বর) দিয়ে**।

---

## ৩. নতুন `(1).zip`-এ যা ঠিক আছে

1. আলাদা `password` field আছে, `required` — গ্রাহক নিজের PIN/পassword দিতে পারবে।
2. `SINGLE_FIELD_LOGIN = false` — fallback ছাড়া typed password ব্যবহার হয়।
3. Form ঠিকঠাক: `<form name="login" action="$(link-login-only)" method="post">` + `username`, `password`, `dst`, `popup`।
4. CHAP flow স্ট্যান্ডার্ড: hidden `sendin` form-এ `hexMD5(chap-id + password + chap-challenge)` POST হয় — RouterOS-এর stock পদ্ধতির সাথে হুবহু মেলে।
5. `md5.js` কেবল `$(if chap-id)` থাকলেই load হয় — ঠিক আছে।
6. কোনো hardcoded username/password, double-encoding বা truncation নেই।

---

## ৪. নতুন ফাইলে থাকা বাকি সমস্যা (সুপারিশ)

### (ক) `pass = uname` fallback এখনও আছে — সরানো উচিত

```js
if (!pass) { pass = uname; }
```

`required` থাকায় সাধারণত trigger হয় না, কিন্তু কোনো কারণে password field খালি থাকলে portal আবার username-কেই password বানিয়ে পাঠাবে → গ্রাহক আবার বিভ্রান্তিকর “ভুল পাসওয়ার্ড” পাবেন। নতুন build-এ এই লাইনটি থাকা উচিত নয়।

### (খ) Password-এ `.trim()` — সরানো উচিত

```js
document.login.password.value.trim()
```

শুরু/শেষে space থাকা বৈধ password নষ্ট হয়ে যাবে। Username-এ trim ঠিক আছে, password-এ নয়।

### (গ) Credential leak — গুরুত্বপূর্ণ

```js
sessionStorage.setItem('torongo_last_p', pass);
```

এবং MAC Fresh বাটনে:

```js
extra.push('u=' + encodeURIComponent(u));
extra.push('p=' + encodeURIComponent(p));
```

→ **plaintext password** browser-এর `sessionStorage`-এ থাকে এবং `https://torongo.app/portal/.../mac-fresh?u=…&p=…` URL-এ query string হিসেবে যায় (browser history, server access log, Referer-এ leak)। এটি বাদ দেওয়া উচিত।

### (ঘ) Random-MAC gate — কিছু ডিভাইস একেবারে login করতে পারবে না

নতুন build-এ:

```js
"allowBypass": false
```

এবং HTML থেকে `Bypass MAC` বাটন দুটোই মুছে ফেলা হয়েছে। ফলে যে সব ফোনে **Randomized MAC** চালু (Android/iOS-এ খুব সাধারণ), তারা:

1. Login চাপলে শুধু warning modal দেখবে,
2. “ঠিক আছে” চেপে আবার চাপলে আবার সেই modal,
3. কোনো bypass নেই → **login করা সম্ভবই না**।

পুরোনো build-এ bypass বাটন ছিল। ইচ্ছাকৃত policy হলে ঠিক আছে, নাহলে এটি বড় functional blocker।

### (ঙ) ছোট বিষয়

- `autocomplete="current-password"` — password manager অন্য সাইটের password autofill করে ভুল credential পাঠাতে পারে। HotSpot-এ `autocomplete="off"` নিরাপদ।
- Error map-এ `"radius"` pattern যে কোনো RADIUS error-কে “সংযোগ যাচাই করা যাচ্ছে না” বানায় — “ভুল PIN”-এর বদলে ভুল বার্তা দেখাতে পারে।

---

## ৫. রাউটারে এখন আসলে কোন portal চলছে (live, read-only check)

| আইটেম | মান |
|---|---|
| HotSpot server | `hotspot1` → profile `hsprof1` |
| `hsprof1` html-directory | **`A-Net`** |
| `A-Net/login.html` | **52,423 bytes**, last-modified `2026-12-02 18:03:23` |
| পুরোনো ZIP-এর login.html | 52,080 bytes |
| নতুন `(1).zip`-এর login.html | 56,443 bytes |

গুরুত্বপূর্ণ:

- রাউটারে **`A-Net`** ফোল্ডার 18:03:23-এ upload হয়েছে; `Aurenet` ফোল্ডার 18:04:22-এ। বর্তমানে **কোনো `mirsarai-...` ফোল্ডার রাউটারে নেই**।
- `A-Net`-এর বাকি ফাইলগুলো পুরোনো ZIP-এর সাথে **size-identical**: `status.html` 2695, `rlogin.html` 115, `redirect.html` 115, `md5.js` 3388, `logout.html` 731, `error.html` 886, `alogin.html` 1038 → অর্থাৎ `A-Net` হলো **পুরোনো package + সামান্য বদলানো `login.html` (+343 bytes)**।
- 52 KB ফাইলের contents RouterOS API দিয়ে পড়া যায়নি (`/file/get` timeout, `/file/print` বড় ফাইলে `contents` দেয় না) — তাই **A-Net-এর login.html-এ password field আছে কি না, ১০০% নিশ্চিত নই**। +343 bytes ঠিক একটা password-field block-এর সমান, তাই সম্ভবত fix করা, কিন্তু প্রমাণ নয়।

**দ্রুত যাচাই:** ফোনে portal খুলে login popup-এ **password box** দেখা যায় কি না দেখুন। শুধু একটা ঘর (username) থাকলে bug এখনও live।

---

## ৬. পরবর্তী করণীয় (আপনার approval সাপেক্ষ — এখন কিছুই করা হয়নি)

1. **নতুন `(1).zip` upload** (আগে `/file` backup + পুরোনো ফোল্ডার rename) — অথবা A-Net-এ password box আছে কনফার্ম করুন।
2. গ্রাহক `01327999079` / PIN `9079` দিয়ে portal login test করুন।
3. গ্রাহককে বলুন browser cache/sessionStorage clear করে আবার চেষ্টা করতে (পুরোনো পেজ cache থাকতে পারে)।
4. নতুন build থেকে credential-leak (ধারা ৪গ) ও `pass = uname` fallback (৪ক) সরানোর পরামর্শ।
5. Random-MAC নিয়ে সিদ্ধান্ত: bypass চালু করবেন, নাকি গ্রাহককে “Use Device MAC” বাধ্য করবেন।

---

## ৭. Scope / নিরাপত্তা

- এই audit-এ **কোনো router configuration, firewall, user, profile, queue বা file পরিবর্তন করা হয়নি**।
- শুধু read-only API call: `/ip/hotspot/print`, `/ip/hotspot/profile/print`, `/ip/service/print`, `/file/print`, `/file/get`।
- ZIP extract হয়েছে MEGA-র বাইরে: `C:\Users\HJ\AppData\Local\opencode-runtime\ttlguard\portal-audit\` ও `…\portal-diff\`।
- বিশ্লেষণ script: `C:\Users\HJ\AppData\Local\opencode-runtime\ttlguard\simulate-portal-login.js`।

---

## ৮. এক লাইনে

> পুরোনো portal password field ছাড়াই **username-কেই password** পাঠাচ্ছিল, আর গ্রাহকের আসল PIN ছিল **9079** — তাই RADIUS reject। নতুন `(1).zip` এই bug ঠিক করেছে; শুধু `pass = uname` fallback, password trim, URL-এ password leak আর Random-MAC lockout-টা ঠিক করলেই production-ready।
