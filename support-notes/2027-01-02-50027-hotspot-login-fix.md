# 50027 (SHAKIL_5G_WIFI) — HotSpot login page না আসা / auto-connect fix (Applied)

- **Date:** 2027-01-02
- **Target:** `vpn.torongo.app:50027` — `SHAKIL_5G_WIFI-55d84713-322f-460c-b899-26b77fb0f4cc`, `RB4011iGS+`, RouterOS `7.20.8 (long-term)`, VPN tunnel IP `10.10.0.28`
- **Backups:** `before-50027-login-fix-20270102.backup`, `before-50027-way2-20270102.backup`

## মূল কারণ (৫০০২১-এর মতোই)

| Profile | Before | After |
|---|---|---|
| `/ip hotspot/profile *0 default` | `login-by=mac,http-pap`, `mac-auth-mode=mac-as-username` | **`login-by=http-pap`** |
| `/ip hotspot/profile *1 hsprof1` | `login-by=mac,http-pap`, `mac-auth-mode=mac-as-username` | **`login-by=http-pap`** |

`login-by`-তে `mac` থাকায় RouterOS প্রতিটি ক্লায়েন্টের MAC-কে username ধরে **Torongo RADIUS**-এ (`use-radius=true`) স্বয়ংক্রিয় auth পাঠাচ্ছিল → সব MAC গ্রহণযোগ্য হওয়ায় সরাসরি authorized হয়ে যেত → `hs-unauth` HTTP redirect কখনোই জন্মাত না → **login page আসত না**।

প্রমাণ: `/ip hotspot/active`-এ **~১০০+ session, প্রায় সবগুলোই `login-by=mac`** এবং `radius=true`; `/ip hotspot/host`-এ `authorized=true bypassed=false`। শুধু একটি session (`D444733`) `login-by=http-pap` ছিল, যা দেখায় password login পথটি সক্রিয় ছিল।

## দ্বিতীয় বাধা — IP pool ফুরিয়ে গিয়েছিল

- `/ip pool default-dhcp` ছিল `192.168.88.10-192.168.88.254` → **used 245 / 245, available 0**।
- HotSpot server `hotspot1`-এর `address-pool=default-dhcp`; `/23` (`192.168.88.0/23`) network আগে থেকেই কনফিগার করা ছিল কিন্তু pool কেবল 88.x ব্যবহার করছিল।
- **Fix:** `/ip/pool/set =.id=*1 =ranges=192.168.88.10-192.168.89.254` → **total 501, used 245, available 256**।

## Portal ফাইল

ফোল্ডার **`SHAKIL 5G WIFI`** (নামে space) — `login.html` (6077 B), `alogin.html`, `rlogin.html`, `status.html`, `logout.html`, `redirect.html`, `error.html`, `md5.js`, `style.css`, `css/`, `font/`, `img/`, `xml/` — সবই সঠিকভাবে উপস্থিত; ফাইল 손상 বা missing নেই। `login.html`-এর `contents` ফিল্ড API-তে আসছে না (বড় ফাইল), তবে `size/type/last-modified` ঠিক আছে এবং পোর্টালের সব helper ফাইল বর্তমান।

## বাকি পছন্দসই ধাপ (automatic নয়)

1. **পুরোনো session clear:** বিদ্যমান active session-গুলো RADIUS-নির্ধারিত দীর্ঘ মেয়াদে (`session-time-left=4w`) চলছে, তাই MAC auth বন্ধ করার পরেও পুরোনো устройства নিজে থেকে logged-in থাকবে। login page দেখতে চাইলে ক্লায়েন্টে একবার **Forget/Disconnect** — অথবা প্রয়োজনে RouterOS থেকে active session `/ip hotspot active remove` করতে হবে। নতুনভাবে সংযুক্ত হওয়া ক্লায়েন্ট এখন login page পাবে।
2. **HTTPS:** `HTTPS=false`; কেউ HTTPS-এ আটকে গেলে আলাদা certificate লাগবে।
3. **RADIUS:** Torongo RADIUS-এ MAC auto-register থাকলে সেটি বন্ধ রাখাই ভালো, নইলে অন্য profile/সার্ভারে আবার auto-login হতে পারে।
