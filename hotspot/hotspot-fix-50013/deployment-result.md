# HotSpot Fix — Deployment Result

- **Target:** `vpn.torongo.app:50013` (API user `albashir`)
- **Router:** `STC1-f977d25d-9690-4a01-a852-a241120a08e0` · **RB5009UG+S+** · RouterOS **7.20.7 long-term**
- **সময়:** 2026-12-07 ~16:10–16:25 (Asia/Riyadh, +03:00)
- **ফলাফল:** ✅ **সফল** — `ether3`, `ether4`, `ether5`, `ether6` — চারটি পোর্টেই HotSpot login page আসছে।
- **Backup:** `before-hotspot-fix.backup` (46,230 B) · `before-hotspot-fix.rsc` (13,114 B)

---

## ১. কেন আগে লগইন পেজ আসত না — ৪টি কারণ

### কারণ ১ (প্রধান): device-mode-এ HotSpot নিষিদ্ধ ছিল

```
mode=home
hotspot=false
```

RouterOS-এর factory security feature `device-mode`-এ hotspot বন্ধ থাকলে HotSpot ইঞ্জিনই চালু হয় না। ফলে চারটি সার্ভারই ছিল:

```
hotspot3/4/5/6  →  invalid=true
.about = "inactivated, not allowed by device-mode"
```

এটি **শুধুমাত্র শারীরিক** confirmation দিয়ে বদলানো যায় — reset/mode বাটন, অথবা সত্যিকারের cold power cycle (প্লাগ খুলে ১০ সেকেন্ড পর লাগানো)। সাধারণ reboot-এ হয় না; বরং pending change cancel হয়ে যায়। এজন্যই remotely কিছু করেও আগে HotSpot চালু হচ্ছিল না।

### কারণ ২: ether3–6 ছিল `bridge-lan`-এর slave port

| Interface | Bridge | PVID |
|---|---|---|
| ether3 | bridge-lan | 1 |
| ether4 | bridge-lan | 1 |
| ether5 | bridge-lan | 1 |
| ether6 | bridge-lan | 1 |

এর ফল:
- `dhcp1`–`dhcp4` (ether3–6) সব **invalid** — `DHCP server can not run on slave interface!`
- ক্লায়েন্ট `dhcp-lan` (bridge-lan, `192.168.88.0/24`) থেকে IP পেত → `srcnat masquerade` হয়ে **সরাসরি ইন্টারনেট**।
- HotSpot ওই slave interface-এ কখনো ক্লায়েন্টের ট্রাফিক পায়নি → `active=0`, `host=0`।

### কারণ ৩: চারটি পোর্টে একই IP

```
ether3, ether4, ether5, ether6  →  সবগুলোতে 10.5.50.1/22
```

একই subnet চারটি আলাদা interface-এ — per-port hotspot-এর জন্য আলাদা subnet দরকার ছিল।

### কারণ ৪: পুরনো `HS-TTL` rule গুলো HotSpot auth bypass করত

আগের TTL/tethering কাজের `HS-TTL: ttl64/128/1/255 allow` (forward accept) rule গুলো HotSpot-এর dynamic auth rule-এর আগে বসে থাকলে, লগইন না করেও TTL 64/128 হলে সরাসরি ইন্টারনেট চলে যেত। তাই HotSpot চালুর আগে এগুলো disable করা হয়েছে।

---

## ২. কী কী পরিবর্তন করা হয়েছে

| # | পরিবর্তন | আগে | পরে |
|---|---|---|---|
| 1 | device-mode | `hotspot=false` | **`hotspot=true`** (physical confirmation-এর পর) |
| 2 | ether3–6 | `bridge-lan` slave | bridge থেকে **detach** (স্বাধীন L3 port) |
| 3 | IP | ৪ পোর্টে `10.5.50.1/22` | ether3 `10.5.48.1/24`, ether4 `10.5.49.1/24`, ether5 `10.5.50.1/24`, ether6 `10.5.51.1/24` |
| 4 | Pool | একটাই `hs-pool-4` (`10.5.48.1–10.5.51.254`) | `hs-pool-3/4/5/6` — প্রতি পোর্টে `.10–.254` |
| 5 | DHCP server | `dhcp1–4` invalid | `dhcp1→ether3`, `dhcp3→ether4`, `dhcp2→ether5`, `dhcp4→ether6`, নিজস্ব pool |
| 6 | DHCP network | `10.5.48.0/22` (gw 10.5.50.1) | ৪টি `/24`, gateway ও DNS = নিজের `.1` |
| 7 | HotSpot server | ৪টি invalid | `hotspot3→ether3`, `hotspot4→ether4`, `hotspot5→ether5`, `hotspot6→ether6`, নিজস্ব pool |
| 8 | HS-TTL rules | enabled | **disabled** (hotspot auth bypass ঠেকাতে) |

### HotSpot profile (আগে থেকেই ঠিক ছিল)

| Server | Profile | HTML directory |
|---|---|---|
| hotspot3 | `hsprof3` | `hotspot/al-bashir-` |
| hotspot4 | `hsprof4` | `hotspot/al-bashir-` |
| hotspot5 | `hsprof5` | `hotspot/al-bashir-` |
| hotspot6 | `hsprof6` | `hotspot/al-bashir-` |

`login-by = mac,cookie,http-pap,mac-cookie`, `use-radius=yes`, RADIUS `188.42.81.135` (ping 3/3 reachable)।

---

## ৩. Verification (লাইভ)

| যাচাই | ফলাফল |
|---|---|
| `device-mode` | `mode=home`, **`hotspot=true`**, attempt-count 0 ✅ |
| hotspot3–6 | সব **`invalid=false`**, `disabled=false` ✅ |
| ether3–6 bridge membership | **নেই** (শুধু ether7, ether8, sfp bridge-lan-এ) ✅ |
| per-port address | `10.5.48.1/24`, `10.5.49.1/24`, `10.5.50.1/24`, `10.5.51.1/24` ✅ |
| DHCP lease | `10.5.48.253` (ArcherAX12), `10.5.48.254` (HONOR-X9e-Pro), `10.5.49.240–243` (ether4) ✅ |
| HotSpot host | একাধিক ক্লায়েন্ট host entry ✅ |
| HotSpot dynamic NAT/filter | packet counter বাড়ছে (redirect/reject chain active) ✅ |
| RADIUS | `188.42.81.135` ping 3/3 ✅ |
| Internet | ping 8.8.8.8 OK ✅ |
| **Login page** | **ether3, ether4, ether5, ether6 — চারটিতেই এসেছে** ✅ |

> বর্তমানে কিছু পোর্টের cable খোলা/বন্ধ থাকায় (`Interface not running`) সংশ্লিষ্ট `dhcp` server সাময়িকভাবে invalid দেখায় — cable লাগালে নিজে থেকেই valid হয়ে যায়। এটি স্বাভাবিক।

---

## ৪. আগে কী ভুল হয়েছিল (সৎ বিশ্লেষণ)

1. **device-mode কখনো যাচাই করা হয়নি।** HotSpot server তৈরি করা হয়েছিল, কিন্তু `mode=home` + `hotspot=false` থাকায় সেগুলো কখনো চালুই হয়নি। কনফিগ দেখতে ঠিক থাকলেও `invalid=true` ছিল — এটাই মূল ফাঁক।
2. **bridge slave port-এ HotSpot/DHCP বসানো হয়েছিল।** `ether3–6` ছিল `bridge-lan`-এর slave। RouterOS slave interface-এ DHCP চালায় না, আর HotSpot-ও ওখানে ক্লায়েন্ট পায় না।
3. **চার পোর্টে একই IP (`10.5.50.1/22`) দেওয়া ছিল।** আলাদা hotspot server-এর জন্য আলাদা subnet দরকার — এটি আগে করা হয়নি।
4. **আগের TTL কাজটি ভুল জায়গায় প্রয়োগ হয়েছিল।** `HS-TTL` rule গুলো `ether3–6`-এ বসানো হয়েছিল, অথচ ওগুলো bridge slave — তাই counter সব 0, কোনো কার্যকর প্রভাব ছিল না। (সেই রিপোর্টে বিষয়টি উল্লেখ ছিল, কিন্তু গভীরে গিয়ে hotspot-এর মূল সমস্যা ঠিক করা হয়নি।)
5. **end-to-end টেস্ট করা হয়নি।** কনফিগ "দেখতে ঠিক" মানে নয় — ক্লায়েন্ট দিয়ে login page পর্যন্ত যাচাই করা দরকার ছিল।

### শিক্ষা (checklist)

- HotSpot করার আগে: `device-mode` → `hotspot=true`?
- Target interface কি bridge slave? হলে detach করতে হবে।
- প্রতি interface-এ আলাদা subnet/IP/pool।
- DHCP server ও hotspot একই interface-এ।
- HotSpot dynamic rule-এর আগে কোনো `accept` rule (TTL ইত্যাদি) নেই তো?
- ক্লায়েন্ট দিয়ে বাস্তব টেস্ট।

---

## ৫. খেয়াল রাখুন

- **MAC auto-login fail হচ্ছে** (log: `User "XX:XX:..." was not found`) — কারণ profile-এ `mac` login চালু, কিন্তু RADIUS-এ MAC user নেই। ব্যবহারকারী **username/password** দিয়ে লগইন করবে। MAC auto-login চাইলে RADIUS-এ MAC entry দিতে হবে, অথবা `login-by` থেকে `mac` বাদ দিতে হবে।
- **ether4–6-এ cable না থাকলে** ওই পোর্টের `dhcp` server `Interface not running` দেখাবে — cable লাগালে নিজেই ঠিক হয়ে যাবে।
- **HS-TTL rule গুলো এখন disabled** — HotSpot auth bypass এড়াতে। ভবিষ্যতে tethering block চাইলে HotSpot auth-এর *পরে* আলাদা ভাবে ডিজাইন করতে হবে (আগের মতো accept rule দিয়ে নয়)।
- **RADIUS নির্ভরতা:** লগইন সফল হতে `188.42.81.135` reachable থাকতে হবে (বর্তমানে 3/3 OK)।
- IPv6: এখনো শুধু link-local; global IPv6 চালু হলে আলাদা rule লাগবে।

---

## ৬. Rollback

### দ্রুত (config-level, reboot ছাড়া)

```rsc
# hotspot server গুলো আগের একক pool-এ ফেরানো
/ip hotspot set hotspot3 interface=ether3 profile=hsprof3 address-pool=hs-pool-4 disabled=no
/ip hotspot set hotspot4 interface=ether4 profile=hsprof4 address-pool=hs-pool-4 disabled=no
/ip hotspot set hotspot5 interface=ether5 profile=hsprof5 address-pool=hs-pool-4 disabled=no
/ip hotspot set hotspot6 interface=ether6 profile=hsprof6 address-pool=hs-pool-4 disabled=no
```

### সম্পূর্ণ (backup restore, reboot করে)

```rsc
/system backup load name=before-hotspot-fix
```

> দ্রষ্টব্য: backup restore device-mode-ও আগের অবস্থায় ফেরাতে পারে কি না নিশ্চিত নয় (device-mode আলাদা protected storage-এ থাকে)। তাই শুধু config ফেরাতে চাইলে উপররের config-level rollback ব্যবহার করুন।

---

## ৭. ফাইল ও প্রমাণ

| ফাইল | বিবরণ |
|---|---|
| `hotspot-fix-50013/diagnosis.md` | fix-এর আগের ডায়াগনোসিস |
| `hotspot-fix-50013/deployment-result.md` | এই রিপোর্ট |
| `hotspot-fix-50013/fix-hotspot-50013.rsc` | ব্যবহৃত কনফিগারেশন |
| `hotspot-fix-50013/fix-result.json` | fix প্রয়োগের ধাপ ও verify ডেটা |
| `hotspot-fix-50013/devmode-enable.json` | device-mode enable/reboot-এর লগ |

**Runtime scripts (MEGA-র বাইরে):**
- `C:\Users\HJ\AppData\Local\opencode-runtime\ttlguard\enable-devmode-50013.js`
- `C:\Users\HJ\AppData\Local\opencode-runtime\ttlguard\fix-hotspot-50013.js`
- `C:\Users\HJ\AppData\Local\opencode-runtime\ttlguard\devmode-enable-50013.json`
- `C:\Users\HJ\AppData\Local\opencode-runtime\ttlguard\fix-hotspot-50013-result.json`

---

## ৮. পরবর্তী আপডেট — Tether Guard (HS-TTL) পুনরায় সক্রিয়

HotSpot চালু হওয়ার পর ৬টি `HS-TTL` rule আবার enable করা হয়েছে, যাতে logged-in client tethering দিয়ে অন্য ডিভাইসে net share করতে না পারে। বিস্তারিত:
`hotspot/Tether Guard/deployments/vpn.torongo.app-50013/activation-after-hotspot-fix.md`
