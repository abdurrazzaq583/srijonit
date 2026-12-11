# 50014 (MD SHARIF) — Hotspot settings প্রয়োগ রিপোর্ট

- **তারিখ/সময়:** ২০২৬-১২-১২, রাউটার ঘড়ি ~০২:০২ (Asia/Dhaka)
- **রাউটার:** RB1100AHx2 · RouterOS 6.49.24 long-term · uptime 3h 28m
- **পদ্ধতি:** RouterOS API — শুধু ৪টি ফিল্ড `set`; **কোনো ডিলিট/ডিসেবল/রিবুট নয়**
- **ব্যাকআপ (পরিবর্তনের আগে):** `before-hs-profile-2026-12-12.backup` (49,394 B)

---

## ১. যা চাওয়া হয়েছিল → যা এখন লাইভ আছে

| সেটিং | চাওয়া মান | বর্তমান (live) | মন্তব্য |
|---|---|---|---|
| Idle Timeout | 00:30:00 | `30m` | ✅ |
| Keepalive Timeout | 00:02:00 | `2m` | ✅ |
| HTTP Cookie Lifetime | 30d | `4w2d` | ✅ (RouterOS-এ 30d = 4w2d) |
| Login | PAP, MAC, Cookie, MAC Cookie | `mac,cookie,http-pap,mac-cookie` | ✅ চারটিই আছে (RouterOS নিজের ক্রমে দেখায়) |

---

## ২. কোন কোন অবজেক্টে বসেছে

| অবজেক্ট | নাম | যা সেট হয়েছে |
|---|---|---|
| Hotspot server profile | `default` | login-by + cookie 30d |
| Hotspot server profile | `Hotspot1` (আগে `hsprof-ether3`) | login-by + cookie 30d |
| Hotspot user profile | `default` | idle 30m + keepalive 2m |
| Hotspot server | `Hotspot1` (আগে `hs-ether3`, interface `hs_vlan`) | idle 30m + keepalive 2m |

> বর্তমানে এই রাউটারে **একটিই Hotspot server** (`Hotspot1`) আছে, তাই "সব সার্ভার" = এই একটি; সেটিতেই সেটিং প্রযোজ্য।

---

## ৩. ইউজার ও কুকি — ক্ষতি হয়নি

- **কুকি: ৩টি অক্ষত** (মোছা হয়নি)
  - `80:E7:69:3A:26:FB` — বাকি 2d 23h 45m
  - `01797580074` / `DE:39:BB:F0:0B:9C` — বাকি 2d 22h 03m
  - `01797580074` / `DE:39:BB:F0:0B:9C` — বাকি 2d 23h 44m
- **Active user: ০** — কারণ ০১:৪৭ ও ০১:৪৮-এ দুজন DHCP লিজ হারিয়ে লগআউট হয়েছিল, **আমাদের পরিবর্তনের অনেক আগে**।
- সেটিং বদলের কারণে কোনো ইউজার ডিসকানেক্ট হয়নি, কোনো কুকি expire/clear হয়নি।

---

## ৪. দ্রষ্টব্য — একই অ্যাকাউন্টে অন্য একটি Winbox সেশন

পরিবর্তনের ঠিক ওই সময়ে একই `Torongo@2026` অ্যাকাউন্ট দিয়ে **Winbox** থেকে কেউ কাজ করছিলেন (০১:৫৮:৩৫ Winbox লগইন)। লগে দেখা যায়:

| সময় | ঘটনা |
|---|---|
| 01:59:10 | `hotspot server hotspot1 removed` |
| 01:59:50 | `hsprof4`, `hsprof2`, `hsprof1`, `hsprof-ether4` removed |
| 01:59:53 | `hsprof-ether2` removed |
| 02:01:01 | profile `default` changed |
| 02:01:56 | server `Hotspot1` changed (rename) |
| 02:02:19 | profile `Hotspot1` changed |

- এগুলো **আমাদের API নয়** — API `set` কখনো আইটেম মোছে না; লগে আলাদা `removed by …` ইভেন্ট।
- আমাদের API শুধু ৪টি ফিল্ড `changed` করেছে (01:59:50–51)।
- ওই সেশনটি অপ্রয়োজনীয় সার্ভার/প্রোফাইল সরিয়ে একটিমাত্র `Hotspot1` রেখেছে; আমাদের সেটিং সেই অবজেক্টেই টিকে আছে।
- **যদি ওই Winbox সেশনটি আপনি/আপনার সহকর্মী না হন**, তবে দ্রুত পাসওয়ার্ড বদলানো উচিত (আমি এখানে কিছু বদলাইনি)।

---

## ৫. একই সেটিং অন্য রাউটারে বসানোর paste-ready স্ক্রিপ্ট

```rsc
# ১) সব Hotspot server profile-এ login method + 30 দিন cookie
/ip hotspot profile set [find] login-by=mac,cookie,http-pap,mac-cookie http-cookie-lifetime=30d

# ২) সব Hotspot user profile-এ idle + keepalive
/ip hotspot user profile set [find] idle-timeout=30m keepalive-timeout=2m

# ৩) সব Hotspot server-এ idle + keepalive
/ip hotspot set [find] idle-timeout=30m keepalive-timeout=2m
```

যাচাই:

```rsc
/ip hotspot profile print where name~"default|Hotspot1"
/ip hotspot user profile print
/ip hotspot print
```

> `login-by` বদলালে বা `idle-timeout` বাড়ালে চলমান ইউজার ডিসকানেক্ট হয় না। কেবল `.rsc` রিস্টোর/রিবুট করলে সবাই ডিসকানেক্ট হবে।

---

## ৬. ফেরানো (rollback)

শেষ উপায়: Winbox → Files → `before-hs-profile-2026-12-12.backup` → Restore (রিবুট হবে, সব ইউজার ডিসকানেক্ট হবে)।

---

*সব মান লাইভ API read-back থেকে নেওয়া (রাউটার ঘড়ি ০২:০২)। কোনো পাসওয়ার্ড এই ফাইলে নেই।*
