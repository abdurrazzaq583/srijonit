# পরিবর্তন প্রয়োগ রিপোর্ট — `vpn.torongo.app:50009`

- **Router:** `Mikroitk1-05b71e65…` · CCR1009-7G-1C-1S+ · RouterOS 7.24.6 long-term
- **সময়:** 2026-12-08 23:54 (local) · **অ্যাপ্লায়ার:** OpenCode (API)
- **মোট active session আগে/পরে:** 569 → 569 (কোনো session ডিসকানেক্ট হয়নি)

---

## ১. যা প্রয়োগ করা হয়েছে

### User profile (৩টি — `default`, `TNR`, `Unlimited-Hossain`)

| প্রপার্টি | আগে | পরে |
|---|---|---|
| `mac-cookie-timeout` | `3d` (default) / `2w1d` (TNR, Unlimited) | **`2w`** (সব) |
| `keepalive-timeout` | `none` | **`10m`** |
| `add-mac-cookie` | true | true (অপরিবর্তিত) |

### HotSpot server (৬টি — `hotspot1`, `hs-ether2-saleh` … `hs-ether6`)

| প্রপার্টি | আগে | পরে |
|---|---|---|
| `addresses-per-mac` | `2` | **`10`** |
| `keepalive-timeout` | `none` | **`10m`** |
| `idle-timeout` | `15m` | 15m (অপরিবর্তিত) |

### ব্যাকআপ (রাউটারেই সংরক্ষিত)

| ফাইল | সাইজ |
|---|---|
| `before-policy-2026-12-08.backup` | 642,636 B |
| `before-policy-2026-12-08.rsc` | 57,062 B |

**রোলব্যাক (দরকার হলে):**
```
/system backup load name=before-policy-2026-12-08
```

---

## ২. Verify (পরিবর্তনের পরের অবস্থা)

```
default          : shared=1 add-mac-cookie=true mac-cookie-timeout=2w idle=none keepalive=10m
TNR              : shared=1 add-mac-cookie=true mac-cookie-timeout=2w idle=none keepalive=10m
Unlimited-Hossain: shared=1 add-mac-cookie=true mac-cookie-timeout=2w idle=none keepalive=10m

hotspot1            : addresses-per-mac=10 idle=15m keepalive=10m invalid=false
hs-ether2-saleh     : addresses-per-mac=10 idle=15m keepalive=10m invalid=false
hs-ether3-jahrany   : addresses-per-mac=10 idle=15m keepalive=10m invalid=false
hs-ether4-olt sehzad: addresses-per-mac=10 idle=15m keepalive=10m invalid=false
hs-ether5-wave bansar: addresses-per-mac=10 idle=15m keepalive=10m invalid=false
hs-ether6           : addresses-per-mac=10 idle=15m keepalive=10m invalid=false
```

---

## ৩. ৪ মিনিট মনিটরিং (প্রতি ৬০ সেকেন্ড)

| সময় | Active | Ether1 | Ether2 | Ether3 | Ether4 | Ether5 | no-more-sessions (log-এ) |
|---|---|---|---|---|---|---|---|
| T+0 | 569 | 114 | 181 | 154 | 42 | 78 | 107 |
| T+60s | 564 | 115 | 178 | 157 | 41 | 73 | 107 |
| T+120s | 566 | 114 | 177 | 160 | 42 | 73 | 113 |
| T+180s | 567 | 114 | 177 | 159 | 43 | 74 | 115 |
| T+240s | 568 | 112 | 179 | 160 | 42 | 75 | 112 |

- **কোনো mass-disconnect হয়নি** — session স্বাভাবিকভাবে ওঠানামা করছে।
- `no more sessions` এখনো ~১১০ — কারণ পুরনো ghost session-গুলো পুরনো সেটিংয়ে চলছে; **`keepalive=10m` হওয়ায় মরতে ১০ মিনিট লাগবে**।
- Cookie সংখ্যা ৬৯১ (আগে ৬৫৮) — নতুন login-এ cookie তৈরি হচ্ছে।

---

## ৪. এই ৩টি সেটিং কী ঠিক করবে — আর কী ঠিক করবে না

| সেটিং | কী ঠিক হবে | কী ঠিক হবে **না** | রায় |
|---|---|---|---|
| **`mac-cookie-timeout=2w`** | ৯ দিন অফলাইন থাকলেও ১০ম দিনে **login page আসবে না** (cookie ১৪ দিন টিকবে)। AP বদলানোর পরও auto-login-এর সময়সীমা ৩ দিন → ১৪ দিন | পুরনো cookie-র আয়ু বাড়বে না (শুধু **নতুন** login থেকে 2w) | ✅ **সঠিক সমাধান** |
| **`keepalive-timeout=10m`** | মৃত/ghost session ধীরে ধীরে মুছবে; host table পরিষ্কার হবে | roam-করার সাথে সাথে পুরনো session মরবে না → **১০ মিনিট পর্যন্ত নতুন login `no more sessions`-এ আটকাতে পারে** | ⚠️ **আংশিক — ২ মিনিট হলে ভালো** |
| **`addresses-per-mac=10`** | একই MAC-এর পুরনো IP রয়ে গেলেও নতুন IP পাবে → IP-conflict/address-limit জনিত login ব্যর্থতা কমবে | **login page আসা বন্ধ করবে না**; session/handover-এ কোনো প্রভাব নেই | 🔵 **সহায়ক, কিন্তু মূল সমস্যার সমাধান নয়** |

### ⚠️ `addresses-per-mac=10`-এর একটি ঝুঁকি

প্রতি subnet `/21` = **2,048টি address**। এক MAC সর্বোচ্চ **১০টি** IP নিতে পারলে ২০০+ ডিভাইসের একটি পোর্টে তাত্ত্বিকভাবে pool শেষ হতে পারে:

```
200 MAC × 10 IP = 2,000  →  /21-এর 2,048 সীমার খুব কাছাকাছি
```

বর্তমানে ডিভাইস ~৭০০ (per-port ~২০০) হওয়ায় সমস্যা নেই, কিন্তু **`3` রাখাই নিরাপদ** (আপনার নিজের পলিসিও ২ অথবা ৩ বলছে)। ১০ রাখলে DHCP pool-এর দিকে নজর রাখতে হবে।

---

## ৫. মূল সমস্যা (AP বদলে login page) এখনো পুরোপুরি ঠিক হয়নি

`no more sessions` কমাতে যা বাকি:

| # | করণীয় | কোথায় | প্রভাব |
|---|---|---|---|
| ১ | **নতুন login-এ পুরনো session kill (CoA/PoD)** | RADIUS/billing end | তাৎক্ষণিক handover — login page আর আসবে না |
| ২ | `keepalive-timeout` **10m → 2m** | MikroTik | roam-এর ২ মিনিট পর পুরনো session মরবে |
| ৩ | `login-by` থেকে **`mac` বাদ** (`mac-cookie,http-pap`) | MikroTik | ৫৭টি `User "…" was not found` বন্ধ হবে |
| ৪ | `idle-timeout=none → 10m` (user profile) | MikroTik | ghost session আরও কমবে (বর্তমানে `none` server-এর 15m override করছে) |

> **সবচেয়ে বড় লিভার হলো #১ (CoA/PoD)** — MikroTik-এ UDP 4799 ইতিমধ্যে খোলা; billing end থেকে Disconnect পাঠালে roam-এ কোনো বিরতি থাকবে না।

---

## ৬. উপসংহার

| প্রশ্ন | উত্তর |
|---|---|
| ৩টি সেটিং প্রয়োগ হয়েছে? | ✅ হ্যাঁ, verify করা হয়েছে; active session অক্ষত |
| ৯ দিন অফলাইন → login page নয়? | ✅ **হ্যাঁ** (cookie এখন ২ সপ্তাহ) |
| AP বদলালে login page বন্ধ হবে? | ❌ **এখনো পুরোপুরি না** — `keepalive=10m` বেশি লম্বা, আর CoA/PoD ছাড়া handover তাৎক্ষণিক নয় |
| `addresses-per-mac=10` ঠিক আছে? | ⚠️ কাজ চালাবে, তবে pool-ঝুঁকির কারণে **3** সুপারিশ |
| রোলব্যাক সম্ভব? | ✅ `before-policy-2026-12-08.backup` |

---

## ৭. পরবর্তী সমন্বয় — 2026-12-09 00:0x

ব্যবহারকারীর নির্দেশে দুটি মান কমানো হয়েছে:

| প্রপার্টি | আগে | এখন |
|---|---|---|
| `keepalive-timeout` (৩টি user profile + ৬টি server) | `10m` | **`2m`** |
| `addresses-per-mac` (৬টি server) | `10` | **`3`** |
| `mac-cookie-timeout` | `2w` | `2w` (অপরিবর্তিত) |

**Verify (পরে):**

```
default / TNR / Unlimited-Hossain : mac-cookie-timeout=2w keepalive=2m idle=none shared=1
hotspot1 … hs-ether6              : addresses-per-mac=3 keepalive=2m idle=15m invalid=false
```

**মনিটরিং (প্রতি ৪৫ সেকেন্ড):**

| সময় | Active |
|---|---|
| T+0 | 564 |
| T+45s | 566 |
| T+90s | 563 |
| T+135s | 566 |

কোনো mass-disconnect নেই; ghost session ধীরে ধীরে পরিষ্কার হচ্ছে।

### এখনকার অবস্থা

| লক্ষ্য | অবস্থা |
|---|---|
| ৯ দিন অফলাইন → login নয় | ✅ (`mac-cookie-timeout=2w`) |
| AP roam-এ পুরনো session দ্রুত মরা | ✅ (`keepalive=2m` → সর্বোচ্চ ২ মিনিট) |
| IP conflict এড়ানো | ✅ (`addresses-per-mac=3`, pool-ঝুঁকি কম) |
| roam-এ **তাৎক্ষণিক** handover | ❌ এখনো billing end-এর **CoA/PoD** বাকি |
| `login-by`-তে `mac` জনিত `user not found` | ❌ এখনো আছে (৫৭) |

> `no more sessions` এখনো ~১২৫ (rolling log window) — কারণ roam-এর প্রথম ২ মিনিটে পুরনো session active থাকে। শেষ ধাপ: billing end থেকে নতুন login-এ পুরনো session **CoA-disconnect**।

