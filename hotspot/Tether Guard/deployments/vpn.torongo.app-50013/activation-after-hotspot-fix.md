# Tether Guard (HS-TTL) পুনরায় সক্রিয় — HotSpot Fix-এর পরে

- **Target:** `vpn.torongo.app:50013` (API user `albashir`)
- **Router:** `STC1-f977d25d-9690-4a01-a852-a241120a08e0` · **RB5009UG+S+** · RouterOS **7.20.7 long-term**
- **সময়:** 2026-12-07 ~16:38–16:50 (Asia/Riyadh, +03:00)
- **ফলাফল:** ✅ **৬টি `HS-TTL` rule সক্রিয়** (`invalid=false`), HotSpot অপরিবর্তিত, **কোনো reboot নেই**।
- **Backup (রাউটারে):** `before-tetherguard-hotspot-20261207.backup` (47,216 B) · `before-tetherguard-hotspot-20261207.rsc` (13,538 B)

---

## ১. আপনার প্রশ্নের সরাসরি উত্তর

### “এখন কি কেউ tethering দিয়ে net share করতে পারবে?”

| সময় | অবস্থা | Tethering |
|---|---|---|
| HotSpot fix-এর সময় | `HS-TTL` rule গুলো **disabled** ছিল | ✅ পারত (কোনো block ছিল না) |
| **এখন** | ৬টি `HS-TTL` rule **enabled** | ❌ পারবে না (TTL 63/127 drop) |

কারণ: logged-in ডিভাইস নিজে TTL **64** (Android/iOS/Linux/macOS) বা **128** (Windows) দিয়ে packet পাঠায় — সেটি allow হয়। কিন্তু ওই ডিভাইস tethering/NAT করলে পেছনের ডিভাইসের packet TTL **63** বা **127** হয়ে আসে — সেটি `HS-TTL: tethering block` rule-এ **drop** হয়।

> ⚠️ এটি একটি **deterrent**: rooted/custom firmware দিয়ে TTL বদলে bypass করা সম্ভব। এছাড়া কিছু VPN app low TTL ব্যবহার করলে সেটিও block হতে পারে।

---

## ২. কী করা হয়েছে

HotSpot fix-এর সময় auth bypass এড়াতে ৬টি `HS-TTL` rule disable করা হয়েছিল। এখন HotSpot সঠিকভাবে চালু হওয়ায় সেগুলো **নিরাপদে পুনরায় enable** করা হয়েছে।

| # | ID | Chain | Action | Match | Comment | অবস্থা |
|---|---|---|---|---|---|---|
| 1 | `*25` | input | accept | `udp dst-port=67,68` | `HS-TTL: DHCP allow` | ✅ enabled |
| 2 | `*26` | forward | accept | `ttl=equal:64` | `HS-TTL: ttl64 allow` | ✅ enabled |
| 3 | `*27` | forward | accept | `ttl=equal:128` | `HS-TTL: ttl128 allow` | ✅ enabled |
| 4 | `*28` | forward | accept | `ttl=equal:1` | `HS-TTL: ttl1 allow` | ✅ enabled |
| 5 | `*29` | forward | accept | `ttl=equal:255` | `HS-TTL: ttl255 allow` | ✅ enabled |
| 6 | `*2A` | forward | **drop** | (বাকি সব) | `HS-TTL: tethering block` | ✅ enabled |

সব rule `in-interface-list=HS-TTL-HOTSPOT`-এ সীমাবদ্ধ → `ether3`, `ether4`, `ether5`, `ether6`।

### Rule order (forward chain)

```
 1. DYN  jump  hotspot=from-client,!auth  → hs-unauth (reject)
 2. DYN  jump  hotspot=to-client,!auth    → hs-unauth-to
18. accept  in=HS-TTL-HOTSPOT  ttl=64
19. accept  in=HS-TTL-HOTSPOT  ttl=128
20. accept  in=HS-TTL-HOTSPOT  ttl=1
21. accept  in=HS-TTL-HOTSPOT  ttl=255
22. DROP    in=HS-TTL-HOTSPOT            ← tethering block
23. accept  established/related
24. accept  LAN → WAN
25. accept  wa-albashir
26. drop    other forward
```

---

## ৩. কেন এটি এখন সত্যিই কাজ করবে (আগে করত না)

আগের Tether Guard deployment-এ counters সব **0** ছিল, কারণ:

- `ether3–6` তখন `bridge-lan`-এর **slave port** ছিল।
- bridge-এ `use-ip-firewall` বন্ধ → ওই port-গুলোর L2 traffic IP firewall দেখত না।
- ফলে `in-interface-list=HS-TTL-HOTSPOT` কোনো packet-এ match করত না।

এখন HotSpot fix-এ `ether3–6` bridge থেকে **detach** হয়ে আলাদা routed interface হয়েছে → `in-interface-list` সঠিকভাবে match করছে।

### Auth bypass নিয়ে নিশ্চিত হওয়া

- Unauthenticated client-এর packet প্রথমেই dynamic rule `hotspot=from-client,!auth` → `hs-unauth` chain-এ যায়, যেখানে `reject` rule আছে।
- তাই আমাদের `accept` rule (ttl 64/128/1/255) দিয়ে **login না করা client internet পাবে না**।
- শুধু authenticated client-এর TTL 64/128 traffic allow হয়।

---

## ৪. Verification (লাইভ)

| যাচাই | ফলাফল |
|---|---|
| ৬টি `HS-TTL` rule | ✅ সব `enabled`, `invalid=false` |
| `HS-TTL-HOTSPOT` member | ✅ `ether3–6` (৪টি) |
| hotspot3–6 | ✅ `invalid=false`, `disabled=false` |
| HotSpot address | ✅ `10.5.48.1/24`, `10.5.49.1/24`, `10.5.50.1/24`, `10.5.51.1/24` |
| Internet (router ping) | ✅ `8.8.8.8` 3/3 |
| HotSpot active | 0 (এই মুহূর্তে কোনো logged-in client নেই) |
| HotSpot host | 6 |
| Reboot | ❌ হয়নি |

> `dhcp1/dhcp2/dhcp4` (ether3/5/6) এই মুহূর্তে `Interface not running` দেখাচ্ছে — cable/link down। cable লাগালে নিজে থেকেই valid হবে। এটি Tether Guard-এর সাথে সম্পর্কিত নয়।

---

## ৫. একটি গুরুত্বপূর্ণ bug fix (API client)

Tether Guard যাচাই করার সময় দেখা যায়, একই router-এর rule list পরপর দুইবার পড়লে মাঝে মাঝে **একটি rule বাদ পড়ছিল** (total 31 vs 32; `ttl128`/`ttl255` পাল্টাপাল্টি দেখা যাচ্ছিল)।

**কারণ:** `rosapi.js`-এর parser TCP data fragment হলে অসম্পূর্ণ sentence-এর word গুলো consume করে ফেলত → কিছু `!re` হারিয়ে যেত।

**সমাধান:** parser non-destructive করা হয়েছে (incomplete sentence-এ buffer consume করে না)। এখন একই connection-এ ৮ বার পড়লেও ফলাফল **consistent** (33 rules, ৬টি HS rule)।

> এটি শুধু আমাদের **read accuracy** ঠিক করেছে; router-এর config-এ কোনো পরিবর্তন করেনি।

---

## ৬. এখন যা টেস্ট করবেন

1. ফোন/ল্যাপটপ **ether3/4/5/6-এর AP-তে** connect করুন।
2. HotSpot login page-এ **username/password** দিয়ে login করুন (MAC auto-login কাজ করবে না — RADIUS-এ MAC user নেই)।
3. ব্রাউজ করুন → **ইন্টারনেট আসা উচিত**।
4. এরপর **tethering টেস্ট**: ফোনের hotspot/USB share দিয়ে অন্য একটি ল্যাপটপে net দেওয়ার চেষ্টা করুন → **ইন্টারনেট আসা উচিত নয়**।

**যদি login-এর পর internet না আসে** (অর্থাৎ TTL rule auth client-কে block করছে), জানান — তখন rule-গুলোতে `hotspot=from-client,auth` matcher যোগ করে আরও নির্দিষ্ট করা যাবে।

---

## ৭. সীমাবদ্ধতা

- **TTL ভিত্তিক** — rooted/custom firmware দিয়ে TTL বদলে bypass সম্ভব।
- **IPv6:** এই রাউটারে এখন শুধু link-local; global IPv6 চালু হলে আলাদা `ipv6 firewall` rule লাগবে।
- **VPN app:** কিছু VPN low TTL ব্যবহার করে; সেগুলো block হতে পারে।
- **MAC login:** RADIUS-এ MAC user না থাকায় MAC auto-login fail করে — username/password ব্যবহার করতে হবে।
- `shared-users=1` শুধু একই username-এ একাধিক login আটকায়; tethering আটকায় **TTL rule**।

---

## ৮. Rollback (reboot ছাড়া)

শুধু Tether Guard বন্ধ করতে:

```rsc
/ip firewall filter
:foreach i in=[/ip firewall filter find where comment~"HS-TTL"] do={/ip firewall filter set $i disabled=yes}
```

সম্পূর্ণ আগের অবস্থায় ফিরতে:

```rsc
/system backup load name=before-tetherguard-hotspot-20261207
```

> backup load **reboot** করে — তাই শুধু প্রয়োজন হলে ব্যবহার করুন।

---

## ৯. ফাইল

| ফাইল | বিবরণ |
|---|---|
| `activation-after-hotspot-fix.md` | এই রিপোর্ট |
| `tetherguard-final.json` | চূড়ান্ত rule/verify ডেটা |
| `../hotspot-fix-50013/deployment-result.md` | HotSpot fix-এর মূল রিপোর্ট |

**Runtime scripts (MEGA-র বাইরে):**
- `C:\Users\HJ\AppData\Local\opencode-runtime\ttlguard\apply-tetherguard-50013.js`
- `C:\Users\HJ\AppData\Local\opencode-runtime\ttlguard\finalize-tetherguard-50013.js`
- `C:\Users\HJ\AppData\Local\opencode-runtime\ttlguard\stability-50013.js`
- `C:\Users\HJ\AppData\Local\opencode-runtime\ttlguard\rosapi.js` (parser fix)
