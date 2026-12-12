# `vpn.torongo.app:50005` — অনুমোদিত ফিক্স প্রয়োগের ফলাফল (2026-12-12)

> **এই ফাইলে যা আছে:** ব্যবহারকারীর অনুমোদনক্রমে প্রয়োগ করা ৩টি ধাপের (ধাপ ১, ৫, ২) before/after, verify ফলাফল, সাইড-ইফেক্ট ও rollback। কোনো password/secret লেখা নেই।

- **Router:** `Mikroitk-0382368c-6151-4c63-b213-de0079b00ed2` · CCR1009-7G-1C-1S+ · RouterOS **7.25.1**
- **Apply সময়:** 2026-12-12 **20:52–20:53** (নতুন time zone `Asia/Dhaka`, +06:00)
- **নোট:** আগের রিপোর্টগুলো রাউটারের clock `America/Chicago` (-06:00)-এ নেওয়া; তাই **নতুন log-এ সময় +১২ ঘণ্টা লাফ দেবে** — এটা স্বাভাবিক, error নয়।
- **Backup (রাউটারে):** `pre-fix-2026-12-12-hotspot.backup` (209,649 B) ও `pre-fix-2026-12-12-hotspot.rsc` (13,404 B)

---

## ১. কী কী বদলানো হলো

| # | ধাপ | আগে | এখন | কমান্ড |
|---|---|---|---|---|
| 1 | Hotspot session timeout | `keepalive-timeout=5m` · `idle-timeout=30m` | **`keepalive-timeout=1h`** · **`idle-timeout=2h`** | `/ip hotspot set [find name=hs-vlan602_HS] keepalive-timeout=1h idle-timeout=2h` |
| 2 | প্রতি-ইউজার bandwidth queue | `install-hotspot-queue=false` (profile `hs-vlan602_HS`) | **`install-hotspot-queue=true`** | `/ip hotspot profile set [find name=hs-vlan602_HS] install-hotspot-queue=yes` |
| 5a | NTP | `enabled=false`, `servers=` (খালি), status `stopped` | **`enabled=true`**, `servers=pool.ntp.org,time.google.com`, status **`synchronized`** (`time.google.com`, stratum 1) | `/system ntp client set enabled=yes mode=unicast servers=pool.ntp.org,time.google.com` |
| 5b | Time zone | `America/Chicago` (-06:00), autodetect=true | **`Asia/Dhaka` (+06:00)**, `time-zone-autodetect=false` | `/system clock set time-zone-name=Asia/Dhaka time-zone-autodetect=no` |
| 5c | WAN monitor | netwatch খালি (0 entry) | **netwatch `8.8.8.8`** icmp 20s, status `up`, up/down log script | `/tool netwatch add host=8.8.8.8 interval=20s type=icmp comment="WAN monitor 8.8.8.8" ...` |

**স্পর্শ করা হয়নি:** `wifinet-10036`, `TNRVoice`, firewall filter/NAT, DHCP, pool, RADIUS, login page, `addresses-per-mac`, `shared-users`। কোনো ডিভাইস block/remove করা হয়নি।

---

## ২. Apply-এর পরপর verify (লাইভ)

| যাচাই | ফল |
|---|---|
| `/ip hotspot print` | `keepalive-timeout=1h`, `idle-timeout=2h`, server running, `invalid=false` |
| `/ip hotspot profile print` | `install-hotspot-queue=true` |
| `/system ntp client print` | `status=synchronized`, `synced-server=time.google.com`, `synced-stratum=1` |
| `/system clock print` | `20:56` · `Asia/Dhaka` · `+06:00` |
| `/tool netwatch print` | `host=8.8.8.8` · `status=up` · `since=20:53:01` · `done-tests=10` · `failed-tests=0` |
| Dynamic queue | **46 entry** তৈরি হয়েছে — ৪৫টি `<hotspot-USERNAME>` + ১টি `hs-<hs-vlan602_HS>` (queue tree root) |
| Active session | 43 → **46** (কমেনি; কোনো mass logout হয়নি) |
| `/log topics=error` | **কোনো error নেই** |
| WAN `VLN-2832_AIT` | `running=true`, `link-downs=0` (এখনো শূন্য) |

### Queue আসলে কাজ করছে (লাইভ rate)
```
<hotspot-20:6B:D5:37:B4:25>   691768/6998328    pps=364/728     ← download cap ~7M ছুঁয়েছে
<hotspot-42:38:64:B2:BB:0F>   449904/7000136    pps=285/708     ← cap ~7M ছুঁয়েছে
hs-<hs-vlan602_HS>            379760/150496     pps=281/289
<hotspot-01329611673>         776192/4637952    pps=347/477
```

---

## ৩. ⚠️ গুরুত্বপূর্ণ সাইড-ইফেক্ট — RADIUS-এর `7M/7M`

Queue চালু হওয়ার সঙ্গে সঙ্গে দেখা গেল, **৪৫টি সেশনের সবগুলোর `max-limit=7000000/7000000` (৭ Mbps up/down)**।

- এই ৭ Mbps রাউটারের নিজের সেটিং নয় — hotspot `user profile` = `default`-এ `rate-limit` **খালি**, এবং local user মাত্র ১টি (`default-trial`)। অর্থাৎ মানটি আসছে **RADIUS** থেকে (`Mikrotik-Rate-Limit = 7M/7M`)।
- আগে `install-hotspot-queue=false` থাকায় RADIUS-এর এই ৭ Mbps **উপেক্ষিত** হচ্ছিল → সবাই কার্যত unlimited ছিল (তাই snapshot-এ ৬.৯ GB / ৩.৯ GB ডাউনলোড সম্ভব হয়েছিল)।
- এখন সীমাটি **প্রকৃতপক্ষে কার্যকর**।

**সিদ্ধান্ত দরকার:** কোনো গ্রাহকের প্যাকেজ ৭ Mbps-এর বেশি হলে সে এখন ৭ Mbps-এ আটকে যাবে। দ্রুত যাচাই:
1. Torongo প্ল্যাটফর্মে প্যাকেজের speed দেখো — যদি ৭-এর বেশি কোনো প্যাকেজ থাকে, RADIUS-এ সেই ইউজারের `Mikrotik-Rate-Limit` বাড়াও (রাউটারে কিছু বদলাতে হবে না)।
2. যদি ৭ Mbps-ই সব প্যাকেজ হয় → কিছু করার দরকার নেই, এটাই কাঙ্ক্ষিত।
3. যদি সবাই unlimited চায় → rollback ধাপ R2 (নিচে)।

> একটি queue-এ `max-limit=0/0` (unlimited) ছিল — সেটি rate-limitহীন ইউজার (RADIUS-এ limit না-থাকা অ্যাকাউন্ট)। ফলে **RADIUS-এ limit না দিলে ইউজার unlimited-ই থাকে** — অর্থাৎ control এখন RADIUS-এর হাতে, ঠিক যেমন হওয়া উচিত।

---

## ৪. এখনকার লাইভ প্রমাণ — WAN-এ সত্যিই packet loss আছে

netwatch (৮.৮.৮.৮, ২০ সেকেন্ড interval) প্রথম ২ মিনিটেই:
```
sent-count=10  response-count=9  loss-count=1  loss-percent=10
rtt-avg=27.9ms  min=27.8ms  max=28.3ms  jitter=0.5ms
```
- ৮.৮.৮.৮-এ **১০% loss** — অথচ gateway `172.28.30.5`-এ ০% (আগের ping-এ)।
- মানে সমস্যা **রাউটার↔ISP লিংকে নয়, ISP (AIT)-এর উপরিস্রোতে**।
- এটাই আগের রিপোর্টের P3 (ISP blip) অনুমানকে **লাইভ প্রমাণে** রূপ দিল। ১–২ দিন log জমলে ISP-কে দেখানো যাবে।

---

## ৫. Rollback (দরকার হলে, প্রতিটি আলাদা করা যাবে)

```rsc
# R1 — session timeout আগের জায়গায়
/ip hotspot set [find name=hs-vlan602_HS] keepalive-timeout=5m idle-timeout=30m

# R2 — per-user bandwidth queue বন্ধ (আবার unlimited)
/ip hotspot profile set [find name=hs-vlan602_HS] install-hotspot-queue=no

# R3 — NTP বন্ধ
/system ntp client set enabled=no

# R4 — time zone আগের জায়গায়
/system clock set time-zone-name=America/Chicago time-zone-autodetect=yes

# R5 — WAN monitor সরানো
/tool netwatch remove [find where comment="WAN monitor 8.8.8.8"]
```
সম্পূর্ণ আগের অবস্থায় ফিরতে রাউটারের backup ফাইল `/system backup load name=pre-fix-2026-12-12-hotspot` (রিবুট হবে — তাই শেষ উপায়)।

**সহজ rollback ফাইল:** `rollback-2026-12-12-hotspot-fix.rsc` (এই ফোল্ডারেই আছে)।

---

## ৬. এখন কী প্রত্যাশা করা যায়

| কারণ | ফিক্স | প্রত্যাশিত ফল |
|---|---|---|
| Session বারবার কাটা (৫ মিনিটে) | `keepalive=5m→1h`, `idle=30m→2h` | ফোন screen-off থাকলেও session টিকবে; "নেট ফিরলে আবার login" কমবে; ৩৫/৭২মিনিট logout অনেক কমবে |
| Peak-এ সবাই একসাথে আটকা | per-user queue চালু | ভারী ইউজার আর পুরো লাইন খেয়ে ফেলতে পারবে না; latency স্থির থাকবে |
| ঘড়ি ভুল / NTP বন্ধ | NTP + `Asia/Dhaka` | log-এর সময় ঠিক, TLS/SSTP/RADIUS-এ সময়-জনিত সমস্যা কমবে |
| WAN কখন কাটে অজানা | netwatch 8.8.8.8 | up/down প্রতি ইভেন্ট log-এ; ISP-কে প্রমাণ দেওয়া যাবে |

**যা এখনো বাকি (আগের রিপোর্টের P4/P5):**
- ৭৩টি unauthorized host (আগে ৬৪) — এদের বেশিরভাগের cookie নেই, তাই auto-login হয় না। এটা এখনো সবচেয়ে বড় "no internet" কারণ; RADIUS/portal-এ MAC registration ঠিক করা দরকার।
- `30:07:5C:76:57:3F` (class-id `NC21/CUSTOMER`) ও `30:07:5C:D7:ED:89` — `192.168.1.x` নিয়ে NAT ছাড়া পাঠাচ্ছে; গ্রাহককে "Router mode" চালু করতে বলতে হবে।
- ১৩টি inactive/suspended অ্যাকাউন্ট — billing sync দরকার।
- `PSU2=fail`, `routerboot 7.9.1`, খোলা telnet/ftp/www — এখনো বাকি।

---

## ৭. পরবর্তী যাচাই (২৪ ঘণ্টা পর)

```rsc
/ip hotspot print
/tool netwatch print
/log print where topics~"netwatch"
/ip hotspot active print count-only
/ip hotspot host print where authorized=false count-only
/queue simple print where max-limit!="0/0"
```
- `logout` সংখ্যা আগের ৩৫/৭২মিনিট থেকে কমেছে কি না দেখো।
- `loss-percent` netwatch-এ কত থাকে দেখো — ৫%+ হলে ISP-কে ticket দাও।

---

## ৮. ফাইল

- **তৈরি:** `hotspot\Tether Guard\deployments\vpn.torongo.app-50005\fix-2026-12-12-hotspot-queue-ntp.md` (এই রিপোর্ট)
- **তৈরি:** `...\vpn.torongo.app-50005\rollback-2026-12-12-hotspot-fix.rsc`
- **পূর্ববর্তী:** `...\no-internet-diagnosis-2026-12-12.md` (মূল কারণ বিশ্লেষণ)
- **Temp (MEGA-র বাইরে):** `C:\Users\HJ\AppData\Local\Temp\opencode\r5-pre.txt`, `r5-backup*.txt`, `r5-apply.txt`, `r5-verify1..5.txt`
