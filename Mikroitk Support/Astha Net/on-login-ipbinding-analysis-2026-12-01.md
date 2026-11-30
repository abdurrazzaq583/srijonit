# রিপোর্ট — `on-login` / `on-logout` দিয়ে auto IP-binding করলে কী হবে?

**তারিখ:** 2026-12-01
**ডিভাইস:** `Mikroitk-0382368c-...` (RouterOS 7.25.1), Hotspot `hs-vlan602_HS` (address-pool=none)

---

## ১. সংক্ষিপ্ত রায়

❌ **এই স্ক্রিপ্টটা এখন apply করার পরামর্শ দিচ্ছি না।**

কারণ:
1. **যেভাবে লেখা আছে, CLI দিয়ে দিলে স্ক্রিপ্টটাই ভেঙে যাবে** (`$` escape করা হয়নি)।
2. এটা **রুমিং/re-login সমস্যা সমাধান করে না** — RADIUS MAC-login ইতিমধ্যে কাজ করছে (নতুন IP-তে ১৪/১৪ auto-authorized)।
3. বরং **নতুন ঝুঁকি** যোগ করে: stale binding, DHCP-conflict, সেশন ড্রপ, "no internet"।
4. `[find]` সব প্রোফাইলে apply করে (ভুল টার্গেট)।

---

## ২. স্ক্রিপ্টটা আসলে কী করে

| ধাপ | কাজ |
|---|---|
| `on-login` | ক্লায়েন্টের `mac-address` ও `address` (IP) নেয়; ওই MAC-এর জন্য `/ip hotspot ip-binding` খোঁজে; না থাকলে `type=regular` binding যোগ করে `comment=auto-<user>`; থাকলে সেটার `address`/`to-address` বর্তমান IP-তে আপডেট করে |
| `on-logout` | ওই MAC-এর `type=regular` এবং `comment~"^auto-"` binding মুছে ফেলে |

**উদ্দেশ্য:** প্রতিটি কাস্টমারের MAC↔IP পিন করে রাখা, যাতে AP বদলালে IP না বদলায়।

---

## ৩. যেমন লেখা আছে — ত্রুটি

### (ক) `$` escape করা হয়নি — সবচেয়ে বড় সমস্যা
আপনি লিখেছেন:
```
on-login=":local ip $address; :local existing [... $mac ...]; ... $user ..."
```
RouterOS CLI-তে **double-quoted string-এর ভিতরে `$var` সেট করার সময়ই expand হয়**। ফলে `$address`, `$mac`, `$existing`, `$i`, `$user` — সব **খালি/undefined** হয়ে সংরক্ষিত স্ক্রিপ্ট নষ্ট হবে (login-এ error)।

✅ সঠিক নিয়ম: প্রতিটি `$`-কে `\$` করতে হবে, এবং `$"mac-address"`-এর কোটগুলো `\"`:
```
\$\"mac-address\"   \$address   \$mac   \$existing   \$i   \$user
```
> WinBox/WebFig-এর script ফিল্ডে দিলে raw সেভ হয়, তখন CLI-expansion হয় না — কিন্তু CLI/terminal-এ দিলে অবশ্যই `\$` লাগবে।

### (খ) `[find]` — সব প্রোফাইলে apply
`/ip hotspot user profile set [find] ...` → বর্তমানে `default` একটাই, তাই আপাতত ঠিক। কিন্তু ভবিষ্যতে প্রোফাইল যোগ হলে সবগুলোতে বসে যাবে। সঠিক: `[find name="default"]`।

### (গ) `type=regular` লগইন বাইপাস করে না
`regular` = সাধারণ binding (IP পিন করে), **অথেনটিকেশন বাইপাস করে না**। "এতে আর লগইন লাগবে না" — এই ধারণা ভুল। বাইপাস করতে `type=bypassed` লাগে, যা নিরাপত্তার জন্য বিপজ্জনক।

---

## ৪. কার্যগত ঝুঁকি

| ঝুঁকি | ব্যাখ্যা |
|---|---|
| **Stale binding** | roaming/পাওয়ার-অফে `on-logout` নাও চলতে পারে → পুরোনো IP-তে binding থেকে যায় → DHCP নতুন IP দিলে mismatch → "no internet"/আবার লগইন |
| **Binding clutter** | প্রতিটি auto MAC-login-এ binding তৈরি হয় → ১০০+ entry, ব্যবস্থাপনা জটিল |
| **DHCP conflict** | `address-pool=none` + DHCP আলাদা IP দিলে binding-এর `address` মিলবে না |
| **সেশন ড্রপ** | লগইন চলাকালীন ip-binding যোগ/পরিবর্তন হলে হটস্পট ওই MAC-কে নতুন করে মূল্যায়ন করতে পারে → সেশন কেটে গিয়ে পুনরায় লগইন চাইতে পারে |
| **Torongo overwrite** | বিলিং সিস্টেম প্রোফাইল sync করে (নিচে দ্রষ্টব্য) → স্ক্রিপ্ট মুছে যেতে পারে |
| **on-login error** | স্ক্রিপ্ট error হলে লগইন ধীর/লগে error (সাধারণত ব্লক করে না, কিন্তু অনিশ্চিত) |

---

## ৫. ⚠️ গুরুত্বপূর্ণ পর্যবেক্ষণ — `shared-users` আবার 1 হয়ে গেছে

গতকাল আমরা `shared-users=1 → 2` করেছিলাম এবং verify-ও করেছিলাম। **আজ চেক করে দেখা গেল আবার `1`**।
- `hotspot-address=10.21.0.1` ✅ আছে
- `dhcp2 lease=1h` ✅ আছে
- কিন্তু `shared-users=1` ❌ ফিরে গেছে

**অর্থ:** সম্ভবত **Torongo/billing সিস্টেম পর্যায়ক্রমে user profile sync/push করছে**। যদি তাই হয়, এই `on-login`/`on-logout` স্ক্রিপ্টও **স্বয়ংক্রিয়ভাবে মুছে/ওভাররাইট হতে পারে**। এটা যাচাই করা দরকার (Torongo panel-এ কোনো profile template সেট আছে কি না)।

---

## ৬. রুমিং সমস্যা কি এতে সমাধান হবে?

**না।** ইতিমধ্যে:
- RADIUS `188.42.81.135` সক্রিয়, `login-by=mac` কাজ করছে (১০৪ সেশনের ৬৯টি MAC)
- নতুন IP-তে ১৪/১৪ MAC auto-`authorized=true`
- DHCP sticky (প্রতি MAC-এ ১টি lease)

তাই IP-binding দিয়ে জোর করে পিন করার দরকার নেই; বরং নতুন সমস্যা তৈরি হতে পারে।

---

## ৭. যদি করতেই হয় — নিরাপদ (সংশোধিত) কমান্ড

```routeros
/ip hotspot user profile set [find name="default"] \
  on-login=":local mac \$\"mac-address\"; :local ip \$address; :local existing [/ip hotspot ip-binding find where mac-address=\$mac]; :if ([:len \$existing] = 0) do={ /ip hotspot ip-binding add mac-address=\$mac address=\$ip to-address=\$ip type=regular comment=(\"auto-\" . \$user); } else={ :foreach i in=\$existing do={ :if ([/ip hotspot ip-binding get \$i type] = \"regular\") do={ /ip hotspot ip-binding set \$i address=\$ip to-address=\$ip comment=(\"auto-\" . \$user); } } }" \
  on-logout=":local mac \$\"mac-address\"; /ip hotspot ip-binding remove [find where mac-address=\$mac and type=\"regular\" and comment~\"^auto-\"];"
```

**আগে যা করবেন:**
1. `/export file=before-onlogin` ব্যাকআপ।
2. **একটি টেস্ট ফোন** দিয়ে লগইন → AP বদল → internet/লগইন যাচাই।
3. `/ip hotspot ip-binding print` ২৪ ঘণ্টা মনিটর — stale জমছে কি না।
4. Torongo profile sync বন্ধ/থামানো যায় কি না নিশ্চিত করা, নইলে স্ক্রিপ্ট টিকবে না।

---

## ৮. বিকল্প (সুপারিশ)

IP পিন করাই যদি লক্ষ্য হয়, **ip-binding নয় — static DHCP lease** ভালো:
- প্রতি কাস্টমার MAC-এ static DHCP lease দিলে IP স্থির থাকবে, কিন্তু hotspot auth-এ হস্তক্ষেপ করবে না।
- অথবা কিছুই না — MAC-login + cookie ইতিমধ্যে রুমিং কভার করছে।

**সিদ্ধান্ত:** স্ক্রিপ্ট apply না করে বর্তমান MAC-login ব্যবস্থাই রাখা, এবং `shared-users` কেন 1-এ ফিরছে (Torongo sync) সেটা তদন্ত করা।

---

_Read-only চেক: `OnLogin-Precheck.ps1` — profiles=1 (default), ip-bindings=0, static lease=0।_
