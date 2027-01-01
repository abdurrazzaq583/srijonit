# 50028 — পুরনো SmartISP কার্ডের `haraj-wifi.login` লগইন ডোমেইন পুনরুদ্ধার (Completed)

**Router:** `vpn.torongo.app:50028` (`38.60.235.19:50028`) — `E3200D2C8CC5:hotel.haraj.net`  
**Device:** CCR2116-12G-4S+, RouterOS 7.18.2  
**Date/Time:** 2027-01-01 14:00 (router time)

---

## ১. সমস্যা (User Screenshot)

পুরনো প্রিন্টেড SmartISP কার্ডে লেখা থাকে:

`Login: haraj-wifi.login`

কিন্তু আগের `dns-name` পরিবর্তনে ওই নামটি ডায়নামিক DNS থেকে মুছে গিয়েছিল (শুধু `haraj1.login` … `haraj6.login` ছিল)। ফলে কার্ডের QR/লিংক খুললে ফোনে আসছিল:

`ERR_NAME_NOT_RESOLVED — http://haraj-wifi.login/login?...`

## ২. সমাধান (Applied)

- সেফটি ব্যাকআপ: `before-oldcard-dns-restore`
- ৬টি HotSpot profile-এর `dns-name` আবার পুরনো কার্ডের নামে ফিরিয়ে দেওয়া হয়েছে:
  - `hsprof1`, `hsprof3`, `hsprof4`, `hsprof5`, `hsprof7`, `hsprof8` → `haraj-wifi.login`
- ফলে RouterOS আবার ডায়নামিক DNS তৈরি করেছে:
  - `haraj-wifi.login → 10.116.0.1` (dynamic, type=A)

## ৩. যাচাই (After)

| বিষয় | ফলাফল |
|---|---|
| HotSpot profile `dns-name` | সবগুলো `haraj-wifi.login` |
| DNS record | `haraj-wifi.login → 10.116.0.1` (dynamic) উপস্থিত |
| Router ping to `haraj-wifi.login` | `10.116.0.1`, 0% loss |
| Active hotspot users | 1127 (স্থিতিশীল) |
| Ping 8.8.8.8 | ~54 ms, 0% loss |
| CPU / free RAM | ~14% / ~16 GB free |
| Router reboot | **করা হয়নি** (live change) |

## ৪. নোট

- পুরনো প্রিন্টেড কার্ড/QR যেহেতু `haraj-wifi.login` ব্যবহার করে, তাই এই নামটি থাকা বাধ্যতামূলক। `haraj1.login` … `haraj6.login` নামগুলো এখন আর ব্যবহৃত হচ্ছে না।
- আগের `addresses-per-mac=unlimited` এবং TNR Telegram script অপসারণ অপরিবর্তিত আছে।
- ভবিষ্যতে unified single-bridge hotspot migration (Gassala মডেল) করলে `haraj-wifi.login` একক গেটওয়ে (যেমন 10.140.0.1)-এ রেজলভ করবে এবং সব পোর্টের জন্য সঠিকভাবে কাজ করবে; তখন আলাদা নামের প্রয়োজন হবে না।
- ইউজারকে এখন কার্ড দিয়ে পরীক্ষা করতে বলা হয়েছে: QR/লিংক খুললে `haraj-wifi.login` রেজলভ হয়ে লগইন পেজ আসা উচিত।

## ৫. ইউজার ভেরিফিকেশন (Screenshot-এর ২টি কার্ড)

Check time: 2027-01-01 14:53 (router time)

| কার্ড (masked) | অবস্থা | Server | Login-by | Active uptime | ExpireDate |
|---|---|---|---|---|---|
| `8207…3700` | **Active (logged in)** | `hs-ether1_Wave-Md:Eide` (10.129.0.159) | http-pap | 48m 23s | 16-01-2027 |
| `3459…1614` | **Active (logged in)** | `hs-ether1_Wave-Md:Eide` (10.129.2.111) | http-pap | 51m 13s | 14-01-2027 |

- দুটো কার্ডেরই MAC-cookie তৈরি হয়েছে এবং সেশন চালু আছে; অর্থাৎ DNS restore-এর পর দুজনেই সফলভাবে লগইন করতে পেরেছেন।
- Active total sessions: 1148 (router clock 14:53)।

## ৬. ফাইল ও ব্যাকআপ

- Router backup: `before-oldcard-dns-restore`
- আগের backup: `before-telegram-script-removal`, `before-dnsname-fix`, `before-oldnet-orphan-cleanup`, `before-mac-unlimited-oldnet-cleanup`
- Local script: `C:\Users\HJ\AppData\Local\opencode-runtime\fix-50028-oldcard-dns.ps1`
- Verification output: `C:\Users\HJ\AppData\Local\Temp\fix-50028-oldcard-dns.txt`
