# CHR Hub-এ নতুন VPN/relay বানানোর পূর্ণ গাইড + 50015 vs 50016 সমস্যা

- **তারিখ:** 2026-12-১৪
- **Hub:** `38.60.235.19` = `vpn.torongo.app` · identity **`Torongo-Core-VPN`** · CHR Red Hat KVM · RouterOS **7.25.3**
- হাবের সব ডেটা এই সেশনে লাইভ API থেকে পড়া। password কোথাও লেখা নেই।

---

## ১. দুই দিনের দুই সমস্যা — একই পরিবারে, কিন্তু কারণ আলাদা

| | **50015** (১৩ ডিসেম্বর) | **50016** (১৪ ডিসেম্বর) |
|---|---|---|
| উপসর্গ | API/Winbox/Web — তিনটাই **timeout** | Winbox খোলে, কিন্তু **"invalid user name or password"** |
| গন্তব্য ভুল ছিল? | না — `10.10.0.16` ঠিকই লেখা ছিল | **হ্যাঁ — `10.10.0.15`-এ যাচ্ছিল** |
| আসল কারণ | ক্লায়েন্ট রাউটার হাবের দেওয়া IP নেয়নি; নিজে `192.168.89.1` বসিয়েছিল | একই dst-port-এ পুরোনো duplicate NAT rule আগে বসে ছিল |
| কোথায় ঠিক হয়েছে | **hub** (route + NAT + srcnat) | **hub** (৩টি stale rule disable) |
| ক্লায়েন্টে কিছু বদলাতে হবে? | হ্যাঁ — `default-encryption` profile-এ `remote-address` থাকলে সরাতে হবে (বাকি আছে) | না |

### ১.১ 50015 — কী হয়েছিল

1. Hub তাকে `10.10.0.16` দিয়েছিল (`/ppp secret abbasabbas remote-address=10.10.0.16`)।
2. কিন্তু রাউটার নিজের tunnel IP বসল `192.168.89.1` — কারণ ক্লায়েন্টের **`/ppp profile default-encryption`**-এ (অথবা sstp-client-এ) `remote-address=192.168.89.1` লেখা ছিল।
3. Hub `10.10.0.16`-এ SYN পাঠায় → রাউটার ভাবে "এটা আমার IP নয়" → **drop** → কোনো reply নেই → timeout।
4. আর রাউটার `192.168.89.1` source দিয়ে reply দিলে hub-এ তার **route নেই** → আবার drop।
   প্রমাণ: hub conntrack-এ `src=192.168.89.1 dst=255.255.255.255:5678` (MNDP broadcast)।
5. Hub-side fix (অনুমোদিত):
   ```rsc
   /ip route add dst-address=192.168.89.1/32 gateway=10.10.0.16 comment="slot15"
   /ip firewall nat set [find comment="TRG-API-abbasabbas"] to-addresses=192.168.89.1
   /ip firewall nat set [find comment="TRG-WB-abbasabbas"]  to-addresses=192.168.89.1
   /ip firewall nat set [find comment="TRG-WEB-abbasabbas"] to-addresses=192.168.89.1
   /ip firewall nat add chain=srcnat action=masquerade dst-address=192.168.89.1 comment="slot15 relay srcmasq"
   ```
   শেষ লাইনটাই আসল মোড় — reply-এর source `10.10.0.1` হয়ে যায়, ফলে রাউটার connected route দিয়ে tunnel-এ ফেরত দেয়।
6. **এখনো বাকি:** রাউটারের profile থেকে `remote-address` সরানো (তা হলে hub-এর ওই workaround অপ্রয়োজনীয়) + tunnel flapping (প্রতি ৫–৩০ মিনিটে logout/login; সম্ভবত একই secret দুই ডিভাইস থেকে dial করছে)।

### ১.২ 50016 — কী হয়েছিল

Hub-এ **একই dst-port-এ দুই সেট rule** ছিল:

| id | port | → | comment | packets |
|---|---|---|---|---|
| `*163` | 50016 | `10.10.0.15:56325` | `TRG-API-50006-bw50` | 109 |
| `*164` | 60016 | `10.10.0.15:56321` | `TRG-WB-50006-bw50` | 67 |
| `*165` | 30016 | `10.10.0.15:2355` | `TRG-WEB-50006-bw50` | 59 |
| `*175` | 50016 | `10.10.0.17:8728` | `TRG-API-sumondubai` | **0** |
| `*176` | 60016 | `10.10.0.17:8291` | `TRG-WB-sumondubai` | **0** |
| `*177` | 30016 | `10.10.0.17:80` | `TRG-WEB-sumondubai` | **0** |

- RouterOS dstnat chain-এ **প্রথম ম্যাচ জেতে** → পুরোনো bw50 rule ট্রাফিক নিয়ে যেত `10.10.0.15`-এ (Mikroitk_Zim, ROS 6.49.24) → সেখানে `sumon` ইউজার নেই → "invalid user name or password"।
- সমাধান: `*163/*164/*165` **disable** (delete নয়) → `*175/*176/*177` এখন কাজ করছে (packets বাড়ছে)। `50014/60014/30014` অটুট।
- **প্যানেল ভুল ছিল না** — পোর্ট নম্বর ঠিকই ছিল, দোষ ছিল hub-এর পুরোনো leftover rule-এ।

### ১.৩ শিক্ষা (দুটো ঘটনার সারমর্ম)

> relay তৈরি করা মানে শুধু ৩টি NAT rule লেখা নয় — **পোর্টটি সত্যিই ফাঁকা কি না, টার্গেট IP-টাই রাউটার ব্যবহার করছে কি না, আর reply ফেরার পথ আছে কি না** — এই তিনটা যাচাই করলেই ৯০% সমস্যা জন্মায় না।

---

## ২. এখন হাবের লাইভ পোর্ট ম্যাপ (slot 01–16)

| slot | API `500xx` | Winbox `600xx` | Web `300xx` | tunnel IP | ক্লায়েন্ট secret | নোট |
|---|---|---|---|---|---|---|
| 01 | 50001 | 60001 | 30001 | 10.10.0.2 | trg_vpn_mx7m2vjf | ✅ |
| 02 | 50002 | 60002 | 30002 | 10.10.0.3 | torongo10033 | ⚠️ ৩টি duplicate rule একই IP-তে |
| 03 | 50003 | 60003 | 30003 | 10.10.0.4 | torongo10033-1 | ✅ |
| 04 | 50004 | 60004 | 30004 | 10.10.0.5 | Torongo10075-1 | custom port: API **58632** · WB **63259** · Web **9365** |
| 05 | 50005 | 60005 | 30005 | 10.10.0.6 | Torongo10066 | Web **8989** |
| 06 | 50006 | 60006 | 30006 | 10.10.0.7 | Abbasvivpn | ✅ |
| 07 | 50007 | 60007 | 30007 | 10.10.0.8 | TorongoVPN10070 | ✅ |
| 08 | 50008 | 60008 | 30008 | 10.10.0.9 | Torongo-VPN10059 | ✅ |
| 09 | 50009 | 60009 | 30009 | 10.10.0.10 | Torongo-VPN-10136 | profile = `Middle East ` |
| 10 | 50010 | 60010 | 30010 | 10.10.0.11 | trg_vpn_mwpezxw1 | ✅ |
| 11 | 50011 | 60011 | 30011 | 10.10.0.12 | TorongoVPN10130 | ✅ |
| 12 | 50012 | 60012 | 30012 | 10.10.0.13 | TestTorongo | টেস্ট |
| 13 | 50013 | 60013 | 30013 | 10.10.0.14 | TorongoVPN-10156 | profile = `Middle East ` |
| 14 | 50014 | 60014 | 30014 | 10.10.0.15 | Torongo-VPN-10069-1 | custom: **56325/56321/80** |
| 15 | 50015 | 60015 | 30015 | **192.168.89.1** (via 10.10.0.16) | abbasabbas | workaround + route + srcmasq |
| 16 | 50016 | 60016 | 30016 | 10.10.0.17 | sumondubai | ✅ আজ ঠিক হয়েছে |
| **17** | **50017** | **60017** | **30017** | **10.10.0.18** | *(ফাঁকা — পরবর্তী স্লট)* | স্ক্যানে পোর্ট বন্ধ = কেউ ব্যবহার করছে না |

> পোর্ট নম্বর = **কাস্টমার স্লট** (500xx = API, 600xx = Winbox, 300xx = Web)। স্লট একবার বরাদ্দ হলে আর বদলাবেন না — প্যানেল/গ্রাহক ওটাই মনে রাখে।

---

## ৩. নতুন VPN (নতুন কাস্টমার) বানাতে hub-এ যা যা লাগবে — স্টেপ বাই স্টেপ

### ধাপ ০ — আগে যাচাই (২ মিনিট, এটাই সবচেয়ে জরুরি)

```rsc
# ১) পোর্ট সত্যিই ফাঁকা?
/ip firewall nat print where dst-port~"50017|60017|30017"
# কিছু না দেখালে ফাঁকা। কিছু দেখালে ওই slot ব্যবহার করবেন না।

# ২) এই IP আগে কাউকে দেওয়া হয়েছে কি না
/ppp secret print where remote-address="10.10.0.18"
```

বাইরে থেকে যাচাই: `38.60.235.19:50017` — connection refused/timeout হলে ফাঁকা (এখন 50017/50018 বন্ধ, তাই ১৭ থেকে শুরু)।

### ধাপ ১ — Backup (নিয়ম: প্রতিবার)

```rsc
/system backup save name=pre-<slot>-<date>
/export file=pre-<slot>-<date>
```

### ধাপ ২ — PPP secret + tunnel IP পিন

```rsc
/ppp secret add name=<CUSTOMER_USER> password=<PASS> service=sstp \
    profile=torongo-vpn-profile remote-address=10.10.0.18 \
    comment="Torongo: <CUSTOMER_USER>"
```

- `torongo-vpn-profile`: `local-address=10.10.0.1`, `remote-address=torongo-vpn-pool` (`10.10.0.2–254`), `dns-server=1.1.1.1,8.8.8.8`।
- **`remote-address` অবশ্যই পিন করবেন** — নইলে reconnect-এ IP বদলাবে, relay ভেঙে যাবে।
- একই `remote-address` দুই secret-এ দেবেন না (এখন `10.10.0.15`-এ `torongo50006-50m` + `Torongo-VPN-10069-1` — দুটোই আছে, এটা ভবিষ্যতে সংঘর্ষ বানাবে)।

### ধাপ ৩ — তিনটি relay (dstnat)

```rsc
/ip firewall nat add chain=dstnat protocol=tcp dst-port=50017 action=dst-nat \
    to-addresses=10.10.0.18 to-ports=8728 comment="TRG-API-<USER>"
/ip firewall nat add chain=dstnat protocol=tcp dst-port=60017 action=dst-nat \
    to-addresses=10.10.0.18 to-ports=8291 comment="TRG-WB-<USER>"
/ip firewall nat add chain=dstnat protocol=tcp dst-port=30017 action=dst-nat \
    to-addresses=10.10.0.18 to-ports=80   comment="TRG-WEB-<USER>"
```

- `to-ports` = **ক্লায়েন্ট রাউটারের আসল service port**। ক্লায়েন্ট `http`/`winbox`/`api` পোর্ট বদলালে (`/ip service print`) সেই নম্বরই দিতে হবে — যেমন 50004-এ API **58632**, Winbox **63259**।
- আগে ওই dst-port-এ কোনো rule আছে কি না দেখে নিন — **duplicate হলেই 50016-এর মতো ঘটবে**।

### ধাপ ৪ — ক্লায়েন্ট রাউটারে (SSTP client)

```rsc
# profile-এ কোনো fixed IP থাকলে সরান (50015-এর মূল কারণ)
/ppp profile print
/ppp profile set [find name=default-encryption] remote-address="" local-address=""

/interface sstp-client add name=Torongo-VPN connect-to=vpn.torongo.app port=443 \
    user=<CUSTOMER_USER> password=<PASS> profile=default-encryption \
    certificate=none verify-server-certificate=no add-default-route=no \
    keepalive-timeout=60 comment="Torongo Live Line"
```

- `add-default-route=no` — ম্যানেজমেন্টের জন্য; ইন্টারনেট হাব দিয়ে নিতে চাইলে আলাদা policy routing লাগবে।
- tunnel IP **hub-এর দেওয়াটাই** থাকতে হবে (এখানে `10.10.0.18`); নিজে কোনো IP বসাবেন না।

### ধাপ ৫ — Verify (এই ৪টা না দেখে "হয়ে গেছে" বলবেন না)

```rsc
# hub-এ
/ppp active print where name=<USER>        # address=10.10.0.18 দেখা যাবে
/ip router ping 10.10.0.18 count=3         # 0% loss হলে tunnel healthy
```

বাইরে থেকে ৪টি টেস্ট:

| টেস্ট | প্রত্যাশিত |
|---|---|
| API login `38.60.235.19:50017` · user/pass | ✅ ঢোকে |
| সেই API-তে `/system identity print` | ✅ **ক্লায়েন্টের** identity (অন্য কারো নয়) |
| `http://38.60.235.19:30017/` | ✅ ক্লায়েন্টের WebFig লগইন পেজ |
| Winbox `38.60.235.19:60017` | ✅ লগইন হয় |
| hub `/ip firewall nat print where dst-port=50017` | packets counter বাড়ছে |

### ধাপ ৬ — ডকুমেন্ট

স্লট নম্বর, secret নাম, tunnel IP, to-ports, কে/কবে — এই ৫টা লিখে রাখুন (`deployments\torongo-core-vpn\` ফোল্ডারে)। ভবিষ্যতে কেউ যেন পোর্ট পুনরায় ব্যবহার না করে।

---

## ৪. পোর্ট কীভাবে বাছবেন (নিয়ম)

1. **ক্রমিক slot**: ১৬ ব্যবহৃত → পরবর্তী **১৭** (`50017/60017/30017`)।
2. **পোর্ট বদলাবেন না** — একবার দিলে ওটাই স্থায়ী; প্যানেলে ওটাই থাকবে।
3. **একই স্লটে দুইবার rule লেখা যাবে না** — duplicate = 50016-এর বাগ।
4. পরীক্ষামূলক/টেস্ট টানেলকে **আলাদা স্লট** দিন, কাস্টমারের স্লটে বসাবেন না (`50006-bw50` নজির)।
5. ক্লায়েন্টের custom service port থাকলে `to-ports` বদলাবে, বাইরের পোর্ট নয়।
6. `remote-address` পিন করা বাধ্যতামূলক; এক IP এক secret।

---

## ৫. নিয়মিত যে ভুলগুলো হয় (চেকলিস্ট)

| ভুল | ফল | প্রতিকার |
|---|---|---|
| একই dst-port-এ duplicate rule | 50016-এর মতো ভুল ডিভাইসে যাওয়া | পুরোনোটা **disable** (delete নয়) |
| `remote-address` পিন না করা | reconnect-এ IP বদলে relay মরে | secret-এ পিন |
| একই `remote-address` দুই secret | দুজনের একজন kick/conflict | আলাদা IP |
| ক্লায়েন্ট profile-এ fixed IP | 50015-এর মতো timeout | `remote-address=""` |
| reply path (srcnat) না থাকা | SYN যায়, reply আসে না | `masquerade dst-address=<dev-ip>` |
| `to-ports` ভুল (ক্লায়েন্ট পোর্ট বদলেছে) | connect হয় না | `/ip service print` দেখে বসান |
| একই secret দুই ডিভাইস থেকে dial | বারবার logout/login (flapping) | একটি ডিভাইসেই সীমাবদ্ধ |
| পোর্ট বন্ধ কিনা না দেখে বরাদ্দ | অন্য কাস্টমারের relay নষ্ট | ধাপ ০ বাধ্যতামূলক |

---

## ৬. হাবের বর্তমান ফিল্টার/সার্ভিস (রেফারেন্স)

- `input`: accept 443 (SSTP), 8728 (API), 8291 (Winbox), 22 (SSH), ICMP (rate-limited) — **relay-এর 500xx/600xx/300xx পোর্টের জন্য আলাদা input rule লাগে না**, কারণ ওগুলো dstnat + `forward accept`।
- `forward`: generic accept + Port Forwarding accept — নতুন relay-এর জন্য কিছু যোগ করতে হয় না।
- `srcnat`: `masquerade dst-address=10.10.0.0/16` (`Torongo VPN Loopback`, 7740 pkt) — এটাই হাব→টানেল ট্রাফিকের মূল NAT; সাথে slot15-এর দুটো srcnat।
- `www` (80) ও `www-ssl` (443) service হাবে **disabled** — হাবের নিজের WebFig বন্ধ, শুধু API/Winbox/SSH খোলা।

---

## ৭. এখনকার স্লট ১৬-এর চূড়ান্ত অবস্থা

| আইটেম | মান |
|---|---|
| tunnel IP | `10.10.0.17` (secret-এ পিন করা) |
| API | `38.60.235.19:50016` / `vpn.torongo.app:50016` ✅ |
| Winbox | `38.60.235.19:60016` ✅ |
| Web | `http://38.60.235.19:30016` ✅ |
| verify | identity `MikroTik` · RB4011iGS+ · ROS 7.20.8 |
| backup | `pre-sumon-relay-fix-20261214.backup` / `.rsc` |
| rollback | `*163/*164/*165` আবার `disabled=no` |

---

## ৮. পরিষ্কার করার সুপারিশ (আলাদা অনুমোদন সাপেক্ষ — এখন কিছু করা হয়নি)

1. `50002/60002/30002`-তে ৩টি করে duplicate rule (একই IP `10.10.0.3`) — অপ্রয়োজনের ২টি disable করা।
2. `torongo50006-50m` (bw50, inactive) secret-টি `10.10.0.15` শেয়ার করছে — disable করা ভালো।
3. `*163/*164/*165` (bw50 relay) — স্থায়ীভাবে remove করা (এখন শুধু disable)।
4. `50015`-এর hub workaround — ক্লায়েন্ট profile ঠিক হলে route + ৩টি to-addresses + srcmasq ফেরানো।
5. পাসওয়ার্ড দুর্বল জায়গা: `sumon/123`, `sumondubai/sumondubai`, `50015`-এর `123/123` — বদলানো উচিত।

---

*সব তথ্য লাইভ: hub API `38.60.235.19:8728` (admin) + বাইরের TCP/HTTP টেস্ট। কোনো password এই ফাইলে নেই; backup ফাইল (credential থাকে) MEGA/Git-এ রাখা হয়নি।*

---

## ৯. হালনাগাদ — ১৪ ডিসেম্বর (slot ১৭ / ১৮)

- **slot ১৭** — `50017/60017/30017` → `10.10.0.18` · user **`AlaminWifi`** · প্যানেল (tg_api_sys) 08:17 UTC-তে বানিয়েছে; এখন **session নেই (stale)**।
- **slot ১৮** — `50018/60018/30018` → `10.10.0.19` · user **`Alaminwifi`** · 08:23 UTC-তে বানানো; session চালু কিন্তু **ক্লায়েন্ট হাবের IP নেয়নি** (৫০০১৫-স্টাইল; tunnel IP সম্ভবত `10.0.0.1`)। বিস্তারিত: [`alaminwifi-50018-global-login-fail-2026-12-14.md`](alaminwifi-50018-global-login-fail-2026-12-14.md)।
- `60018`-এর `to-ports=8080` (8291 নয়) — Winbox-এর জন্য যাচাই/সংশোধন দরকার।
- একই ক্লায়েন্টের দুটো secret + দুটো NAT সেট জীবিত — প্যানেলের duplicate provisioning-এর নতুন নজির (৫০০১৬-এর duplicate-NAT পরিবারের ভিন্ন রূপ)।
