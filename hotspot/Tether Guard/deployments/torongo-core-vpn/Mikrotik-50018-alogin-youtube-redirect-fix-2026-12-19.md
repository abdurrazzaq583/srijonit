# 50018 — পরবর্তী লগইন-পরবর্তী রিডাইরেক্ট WebFig থেকে সফল পেজ + YouTube-এ স্থির করা (2026-12-19)

- **রাউটার:** `vpn.torongo.app:50018` — `Mikroitk-8c681125-...`, RB450Gx4, RouterOS `7.23.7 (long-term)`
- **সময়:** 2026-12-19 11:23 (Asia/Dhaka)
- **Method:** read-only API snapshot → named `/system/backup/save` → minimal `/file/set` change on `alamin wifi wifi/alogin.html` → API verify. **কোনো reboot/config reset/অন্য পরিবর্তন করা হয়নি।**
- **Credentials:** এই রিপোর্টে কোনো password/RADIUS secret নেই।

---

## ১) পরিবর্তন (অপশন A — অনুমোদিত)

**ফাইল:** `alamin wifi wifi/alogin.html` (HotSpot profile `default`-এর `html-directory`)

| | আগে | পরে |
|---|---|---|
| `location.href` | `'$(link-redirect)'` | `'https://www.youtube.com'` |
| ফাইল সাইজ | 1232 bytes | 1239 bytes (+7) |
| `$(link-redirect)` occurrences | 2 | 1 (শুধু fallback `<a href>` লিংকে) |

Diff (শুধু একটি লাইন বদলেছে):
```js
// আগে
location.href = '$(link-redirect)';
// পরে
location.href = 'https://www.youtube.com';
```
- পেজের বাকি সব লেখা/ডিজাইন (বাংলা `সংযুক্ত হয়েছে`, `আপনি সফলভাবে লগইন করেছেন`, fallback লিংক `স্বয়ংক্রিয়ভাবে না গেলে এখানে ক্লিক করুন`) এবং `<meta charset="utf-8">` অপরিবর্তিত আছে। raw UTF-8 bytes ধরে পরিবর্তন করা হয়েছে যাতে বাংলা লেখা নষ্ট না হয়।
- fallback `<a href="$(link-redirect)">` রেখে দেওয়া হয়েছে, তাই কোনো কারণে YouTube-এ না গেলে ব্যবহারকারী চাইলে আগের পেজে যেতে পারেন।

## ২) Backup (পরিবর্তনের আগে নেওয়া)

- `/system/backup/save name=before-alogin-redirect-2026-12-19`
- রাউটারে ফাইল: `before-alogin-redirect-2026-12-19.backup` (684,814 bytes, 2026-12-19 11:23:18)
- `/file/print` করে existence যাচাই করা হয়েছে।

## ৩) Verify (পরিবর্তনের পরে live)

- `/file/set` → **OK**, তারপর ফাইল আবার API-তে পড়ে **byte-for-byte exact match** (`bytes=1239`, `newNeedle=True`, `oldNeedleRemaining=False`)।
- ফাইলের `last-modified`: `2026-12-19 11:23:18`, `size=1239`।
- HotSpot active sessions: **110**; `01860004749` এখনো active — server `hotspot1`, IP `172.16.8.101`, MAC `00:CE:30:57:CB:4B`, `login-by=http-pap`, uptime `30m15s`, bytes-out `~55.6 MB`।
- কোনো session disconnect বা reboot হয়নি; পরিবর্তনের পরও internet/data flow স্বাভাবিক।

## ৪) প্রভাব ও পরবর্তী ধাপ

- এখন থেকে কোনো ক্লায়েন্ট সফলভাবে HotSpot-এ লগইন করলে `alogin.html`-এর JS সরাসরি **`https://www.youtube.com`**-এ পাঠাবে — আগের মতো `http://192.168.80.1`-এর WebFig admin/password পেজে ফিরে যাবে না।
- TV-তে পরিবর্তনটি দেখতে হলে **একবার লগআউট করে আবার `01860004749` দিয়ে লগইন** করতে হবে (আগে থেকে যারা logged-in আছে তাদের পেজে এটি দেখাবে না যতক্ষণ না নতুন লগইন হয়)।
- লগইন সফল হচ্ছে কি না তা `50018`-এর log-এ `01860004749 (172.16.x.x): logged in` দিয়েই বোঝা যাবে (লগইন সফল হওয়া আগের রিপোর্টে প্রমাণিত: `10:44:11`, `10:53:14`)।
- **Rollback দরকার হলে:** `/file/set` করে `alogin.html`-এর `https://www.youtube.com` আবার `$(link-redirect)` করে দিন, অথবা `before-alogin-redirect-2026-12-19.backup` থেকে restore করুন (restore করলে reboot লাগতে পারে)।

---

*তৈরি: 2026-12-19 11:2x (Asia/Dhaka) — live API verify সহ।*
