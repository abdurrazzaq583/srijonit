# MikroTik কনফিগ/ডায়াগনস্টিক কীভাবে পাঠাবেন — টার্মিনাল গাইড

- **কোন ডিভাইস:** `vpn.winnerwifi.com:9274` (অ্যাক্সেস আপাতত সাড়া দিচ্ছে না — শেষ রিপোর্ট দ্রষ্টব্য)
- **উদ্দেশ্য:** `.rsc` কনফিগ + লাইভ hotspot ডেটা সংগ্রহ করে বিশ্লেষণ
- এই ফাইলে কোনো credential নেই

---

## ⚠️ আগে তিনটি নিয়ম

1. **`.backup` ফাইল কখনো পাঠাবেন না** — ওটা binary, এনক্রিপ্টেড, পড়া যায় না এবং তাতে সব পাসওয়ার্ড/কী থাকে। শুধু **`.rsc` (export)** পাঠাবেন।
2. সব কমান্ডে **`hide-sensitive`** ব্যবহার করবেন — তাতে পাসওয়ার্ড/secret/কী বাদ পড়ে।
3. পাঠানোর আগে নিজে একবার দেখে নিন — username/IP দেখা যাবে (সমস্যা নেই), কিন্তু কোনো পাসওয়ার্ড যেন না থাকে।

---

## ১. কনফিগ export (মূল ফাইল)

Winbox → **New Terminal**-এ (অথবা SSH/টেলিনেট) এই এক লাইন:

```rsc
/export hide-sensitive file=wifi-cfg
```

এতে রাউটারের **Files**-এ `wifi-cfg.rsc` তৈরি হবে।

### ফাইলটা বের করার ৩টি উপায়

| উপায় | কী করবেন |
|---|---|
| **Winbox (সহজ)** | বাঁ দিকের মেনু → **Files** → `wifi-cfg.rsc` ড্র্যাগ করে ডেস্কটপে ফেলুন |
| **ব্রাউজার** | FTP চালু থাকলে `ftp://vpn.winnerwifi.com` → লগইন → ফাইল ডাউনলোড |
| **টার্মিনালেই দেখা** | ` /file print detail where name~"wifi-cfg" ` — আউটপুটে `contents=`-এ পুরো টেক্সট আসে; কপি করে পাঠান (বড় হলে ভাগ করে) |

> বড় কনফিগ হলে টার্মিনালে স্ক্রল-ব্যাক কম থাকে — তাই Winbox Files দিয়ে ডাউনলোড করাই ভালো।

---

## ২. লাইভ hotspot ডেটা (export-এ থাকে না)

`/export` শুধু **কনফিগ** দেয় — কে এখন অনলাইন, কে disabled, কুকি কী আছে তা দেয় না। তাই নিচের গুলোও দরকার।

### সবচেয়ে সহজ: `print detail` (কপি/স্ক্রিনশট)
```rsc
/ip hotspot user print detail
/ip hotspot active print detail
/ip hotspot cookie print
/ip hotspot ip-binding print
/ip hotspot profile print detail
/ip hotspot print detail
/radius print detail
/system scheduler print
/system script print
/log print
```

### টেক্সটে ছোট করে পাওয়ার উপায় (একটা একটা লাইন দিয়ে paste করুন)

**ইউজার তালিকা:**
```rsc
:foreach i in=[/ip hotspot user find] do={ :put ("USER | " . [/ip hotspot user get $i name] . " | disabled=" . [/ip hotspot user get $i disabled] . " | profile=" . [/ip hotspot user get $i profile] . " | server=" . [/ip hotspot user get $i server]) }
```

**অনলাইন ইউজার:**
```rsc
:foreach i in=[/ip hotspot active find] do={ :put ("ACTIVE | " . [/ip hotspot active get $i user] . " | " . [/ip hotspot active get $i address] . " | uptime=" . [/ip hotspot active get $i uptime] . " | server=" . [/ip hotspot active get $i server] . " | login-by=" . [/ip hotspot active get $i login-by] . " | radius=" . [/ip hotspot active get $i radius]) }
```

**কুকি:**
```rsc
:foreach i in=[/ip hotspot cookie find] do={ :put ("COOKIE | " . [/ip hotspot cookie get $i user] . " | " . [/ip hotspot cookie get $i mac-address] . " | domain=" . [/ip hotspot cookie get $i domain]) }
```

**ip-binding:**
```rsc
:foreach i in=[/ip hotspot ip-binding find] do={ :put ("BIND | " . [/ip hotspot ip-binding get $i type] . " | " . [/ip hotspot ip-binding get $i address] . " | " . [/ip hotspot ip-binding get $i mac-address] . " | server=" . [/ip hotspot ip-binding get $i server]) }
```

এই আউটপুট কপি করে (Ctrl+A → Ctrl+C) পাঠালেই হবে।

---

## ৩. "disabled user তবু active" — ঠিক এই ৪টি দেখলেই বোঝা যাবে

```rsc
/ip hotspot user print where name="<ইউজারের নাম>"
/ip hotspot active print detail where user="<ইউজারের নাম>"
/ip hotspot cookie print where user="<ইউজারের নাম>"
/log print
```

| যা দেখবেন | অর্থ |
|---|---|
| Active-এর `uptime` > user disable করার সময় | সেশন আগেই শুরু — disable সেশন কাটে না |
| Active-এ `radius=true` | RADIUS অথেন্টিকেট করছে, লোকাল disabled ইউজার অপ্রাসঙ্গিক |
| Active-এ `user=<MAC>` / `login-by=mac` | MAC-cookie দিয়ে ঢুকেছে |
| Active-এ `server=` অন্যটা | ভিন্ন hotspot server |

---

## ৪. যা পাঠালে আমি দিতে পারব

| আপনি পাঠাবেন | আমি দেব |
|---|---|
| `wifi-cfg.rsc` (export) | সম্পূর্ণ কনফিগ অডিট — hotspot/RADIUS/DHCP/NAT/firewall/user/queue, ঝুঁকি ও সুপারিশ |
| উপরের ৪টি ডায়াগনস্টিক আউটপুট | "disabled user তবু active" — কোন কারণ, প্রমাণসহ, সাথে সমাধান |
| দুটোই | পূর্ণ রিপোর্ট + প্রয়োজনে সংশোধনী স্ক্রিপ্ট |

> যেহেতু ওই রাউটারে সরাসরি API ঢোকা যাচ্ছে না, এই ফাইলগুলোই একমাত্র নির্ভরযোগ্য পথ। পাসওয়ার্ড/কী যেন কোনো ফাইলে না থাকে।

---

## ৫. ঐচ্ছিক: API খুলে দিলে আমি নিজেই সব পড়তে পারব

```rsc
/ip service set api disabled=no port=8728
/ip firewall filter print
```
তারপর পোর্টফরওয়ার্ড/রিলে `8728` → বাইরে ম্যাপ করুন, এবং শুধু আপনার নির্দিষ্ট সোর্স IP অনুমোদন রাখুন (`/ip firewall filter`-এ `input` চেইনে)। তখন আর ফাইল পাঠাতে হবে না — আমি লাইভ রিপোর্ট দেব।

*নিরাপত্তা: পাবলিক IP-তে API খোলা ঝুঁকিপূর্ণ; শুধু নির্দিষ্ট সোর্স IP + শক্ত পাসওয়ার্ড দিয়ে করুন, কাজ শেষে বন্ধ করে দিন।*
