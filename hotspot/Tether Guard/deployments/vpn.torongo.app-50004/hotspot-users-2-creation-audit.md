# HotSpot User Audit — `01821271894` ও `01333135586` কে তৈরি/ডিলিট করেছে

- **তারিখ:** 2026-12-02 (রাউটার সময়, Asia/Dhaka)
- **রাউটার:** `vpn.torongo.app:50004` — CCR2116-12G-4S+, RouterOS **7.25.2**, uptime 1h27m (boot ≈ 22:29)
- **ধরন:** Read-only audit — কোনো configuration change করা হয়নি

---

## ১. এক নজরে উত্তর

| প্রশ্ন | উত্তর |
|---|---|
| এই ২টা user এখন আছে? | **না** — দুটোই 23:44-এ ডিলিট হয়ে গেছে |
| কে ডিলিট করেছে? | **`mamun`**, Winbox থেকে, IP `10.10.0.1` |
| কখন? | `01333135586` → **23:44:08**, `01821271894` → **23:44:12** |
| কে তৈরি করেছে? | **রাউটার থেকে প্রমাণ করা যাচ্ছে না** — RouterOS hotspot user-এর creator/creation-time রাখে না, আর log/history 23:13-এর আগে নেই |

---

## ২. ডিলিটের প্রমাণ (log + system history)

```
23:44:08  hotspot user 01333135586 removed by tcp-msg(winbox):mamun@10.10.0.1 (/ip hotspot user remove *9)
23:44:12  hotspot user 01821271894 removed by tcp-msg(winbox):mamun@10.10.0.1 (/ip hotspot user remove *8)
```

`/system/history`-তেও একই দুটো entry:

| সময় | by | action | trace |
|---|---|---|---|
| 23:44:12 | mamun | hotspot user 01821271894 removed | winbox:mamun@10.10.0.1 |
| 23:44:08 | mamun | hotspot user 01333135586 removed | winbox:mamun@10.10.0.1 |

> `10.10.0.1` হলো VPN-এর ভেতরের management source IP — অর্থাৎ কেউ VPN দিয়ে Winbox-এ ঢুকে ডিলিট করেছে।

---

## ৩. ইউজার দুটো কেমন ছিল (history-র undo থেকে হুবহু)

```
/ip hotspot user add disabled=false name=01821271894 profile=default server=all
/ip hotspot user add disabled=false name=01333135586 profile=default server=all
```

- **password: খালি** (কোনো password সেট করা ছিল না)
- `profile=default`, `server=all`
- `.id` ছিল `*8` ও `*9` — অর্থাৎ hotspot user list-এর একেবারে শুরুর দিকের object (বর্তমান `default-trial` = `*0`)

এগুলো RADIUS/billing-এর বানানো ইউজার নয় — billing RADIUS দিয়ে authenticate করে, local hotspot user বানায় না। এগুলো **হাতে (Winbox/WebFig/API) বানানো test/backdoor-ধরনের entry**।

### ঝুঁকি
- **খালি password + `server=all` + `profile=default`** = যে কেউ номер জানলেই (বিশেষ করে `http-pap`/`http-chap`-এ md5 empty) বিনা পয়সায় ইন্টারনেট চালাতে পারত, এবং `default` profile হওয়ায় প্যাকেজের speed/limit-ও bypass হতো।
- এখন ডিলিট হয়ে যাওয়ায় এই hole বন্ধ।

---

## ৪. কেন "কে তৈরি করেছে" বের করা যাচ্ছে না

- RouterOS-এ `/ip/hotspot/user`-এ **created-by / created-at কোনো field নেই**।
- `/log` শুধু **memory**-তে থাকে (`/system/logging` = info/error/warning/critical → memory); disk/syslog লেখা হচ্ছে না।
- `/system/history` (undo buffer) মাত্র **78 entry**, সবচেয়ে পুরোনো **23:13:11** — তার আগের কিছু নেই।
- আজ **22:29-এ রাউটার reboot** হয়েছে (firmware upgrade: আগে 7.24.4 → এখন **7.25.2**), তাই তার আগের memory log মুছে গেছে।
- Creation-era কোনো log না থাকায় **নাম ধরে কাউকে দোষারোপ করা যায় না** — এটি অনুমান হবে।

### যাদের write access আছে (তত্ত্বীয় suspect list)
`mamun` (full), `hasan` (full), `Torongo` (full), `FBSupport` (write) — এদের যে কেউ Winbox/API দিয়ে বানাতে পারতেন। `Auranet` শুধু read, `MOL` disabled।

---

## ৫. আজকের অন্যান্য admin activity (প্রেক্ষাপট)

| সময় | কে | কাজ |
|---|---|---|
| ≈22:29 | — | Router reboot + firmware 7.24.4 → 7.25.2 |
| 23:13:11 | **Torongo** (Winbox, 10.10.0.1) | ~২০০টি DHCP lease bulk remove (reboot-পরবর্তী cleanup) |
| 23:44:08 / 23:44:12 | **mamun** (Winbox, 10.10.0.1) | উপরের ২টি hotspot user remove |
| 23:52:34 | mamun | Winbox session active |

---

## ৬. পরবর্তী করণীয় (সুপারিশ)

1. **Billing panel-এর audit log** দেখুন — `01821271894` / `01333135586` কোনো customer কিনা, কে/কখন add করেছে। (ওই panel-এর আলাদা log আছে; রাউটারে নেই।)
2. **Persistent logging চালু করুন** — `/system/logging`-এ disk বা remote syslog action যোগ করুন, নাহলে reboot হলেই প্রমাণ হারাবে।
3. **Local hotspot user policy** — ভবিষ্যতে password ছাড়া local user না রাখা; প্রযোজনে `profile` ও `server` restrict করা।
4. **Winbox/API access limit** — `10.10.0.1` ছাড়া বাইরের কেউ যেন Winbox/API-তে ঢুকতে না পারে (address-list + firewall)।
5. এই দুটো ইউজার ইতিমধ্যে ডিলিট, তাই আলাদা কিছু করার দরকার নেই — শুধু কেউ আবার বানায় কি না মনিটর করুন।

---

## ৭. Scope

- শুধু read-only: `/ip/hotspot/user/print`, `/ip/hotspot/active/print`, `/system/history/print`, `/log/print`, `/system/logging/print`, `/system/resource/print`, `/system/clock/print`, `/user/active/print`।
- **কোনো router change করা হয়নি।**
- Raw data: `C:\Users\HJ\AppData\Local\opencode-runtime\ttlguard\who-created-users2.json`
