# 50004 HotSpot — “লাইন ছাড়ে / বারবার login page” ডায়াগনস্টিক রিপোর্ট

- **Router:** `vpn.torongo.app:50004` — CCR2116-12G-4S+, RouterOS **7.25.2**
- **Snapshot:** 2026-12-12 ~14:50–15:00 (Asia/Dhaka)
- **Method:** read-only RouterOS API (কোনো config change করা হয়নি)
- **Scope:** HotSpot / DHCP / RADIUS / power — শুধু পড়া হয়েছে, কিছু বদলানো হয়নি

---

## 1. এক নজরে (TL;DR)

1. **Router গত ~৩ ঘণ্টায় একবার power-outage-এ reboot হয়েছে** — লগে `router rebooted without proper shutdown, probably power outage`, আর `PSU2 entered state FAIL`। ওই reboot-এ সব session মরে সবাই একসাথে login page-এ পড়েছে। এটা এক-কালীন নয়, **power/PSU ঝুঁকি এখনো আছে**।
2. **“বারবার লাইন ছাড়ে”র আসল কনফিগ-কারণ পাওয়া গেছে:** একই MAC দুইটা IP পাচ্ছে (DHCP client-id churn), আর `addresses-per-mac=2` + `shared-users=1` + `keepalive/idle timeout = none` — তাই পুরনো session মরে না, কিন্তু নতুন IP থেকে login `no more sessions are allowed for user` দিয়ে আটকে যায়। ফলে client বারবার login page-এ ঘোরে।
3. **দ্বিতীয় কারণ:** MAC-ভিত্তিক RADIUS auth-এ যেসব MAC RADIUS-এ নেই, তারা প্রতিবার login page পায় — ৬২টি MAC-auth failure, ৪৩টি unauthorized host।
4. **তৃতীয় কারণ:** DHCP lease deassign হলে HotSpot সঙ্গে সঙ্গে `lost dhcp lease` দিয়ে logout করে — ৯টি ঘটনা, প্রতিটির আগে `dhcp1 deassigned` লগ আছে।
5. **DHCP pool / NAT / RADIUS server / lease-table ঠিক আছে** — pool ব্যবহার 447/1021, 370 lease সব `bound`, কোনো IP-conflict বা pool-exhaustion নেই। RADIUS PoD-ও culprit নয় (0 packet)।

---

## 2. পরিমাপ (এক নজরে)

| আইটেম | মান |
|---|---|
| Uptime | **2h58m** (snapshot-এ) |
| Board | CCR2116-12G-4S+ |
| Active HotSpot session | **155** |
| HotSpot host | **198** (authorized **155** / unauthorized **43**) |
| Cookie | **263** |
| DHCP lease | **370** (সব `bound`) |
| Pool `hs-pool-21` | **447 / 1021** ব্যবহৃত |
| HotSpot server | `hotspot1`, `addresses-per-mac=2`, `idle-timeout=20m`, `keepalive-timeout=none` |
| User profile `default` | `shared-users=1`, `idle-timeout=none`, `keepalive-timeout=none`, `add-mac-cookie=true`, `mac-cookie-timeout=3d` |
| Profile `hsprof1` | `login-by=mac,cookie,http-pap,mac-cookie`, `http-cookie-lifetime=3d`, `use-radius=yes`, `radius-interim-update=5m` |
| RADIUS | 192.46.212.67 (primary) + 188.42.81.135 (cloud), service `login,hotspot` |
| RADIUS PoD | `accept=true`, port 4799, firewall rule **0 packet** |
| NTP client | **disabled** (`status=stopped`) |
| `/ip hotspot ip-binding` | **0** (কোনো static MAC binding নেই) |

### লগের সময়সীমা সম্পর্কে জরুরি নোট

লগের প্রথম লাইন `2026-12-12 04:36:10`, শেষ লাইন `14:51:33` — দেখে ১০ ঘণ্টা মনে হলেও **আসল উইন্ডো ~৩ ঘণ্টা**, কারণ boot-এ ঘড়ি ভুল ছিল:

```text
cloud change time Dec/12/2026 04:36:32 => Dec/12/2026 06:02:29
... পরে আবার 12:02-এ jump
```

Uptime **2h58m** — অর্থাৎ ওই ১০ ঘণ্টার টাইমস্ট্যাম্পের বেশিরভাগই ঘড়ির লাফ। তাই নিচের সব হার “প্রতি ~৩ ঘণ্টায়” ধরে পড়ুন।

---

## 3. লগ-প্রমাণ: কে কেন logout হচ্ছে

HotSpot logout কারণ (পুরো লগ, ~৩ ঘণ্টা):

| কারণ | সংখ্যা |
|---|---:|
| `lost dhcp lease` | **9** |
| `session timeout` | 1 |
| admin logout (api/winbox) | 10 |

Login failure কারণ:

| কারণ | সংখ্যা |
|---|---:|
| `User "<MAC>" was not found or is unauthorized` | **62** (52 distinct MAC) |
| `no more sessions are allowed for user` | **12** |
| `already authorizing, retry later` | 10 |
| `Account subscription has expired.` | 7 |
| `Invalid password or PIN.` | 1 |

সফল login method: `mac-cookie` 123, `mac` 114, `http-pap` 54।

---

## 4. মূল কারণ — বিস্তারিত

### কারণ A (প্রধান) — একই MAC দুই IP + stale session + `shared-users=1`

প্রমাণ — `D6:C9:14:EF:EA:5B` (একই ডিভাইস, আগের ১২-০১ রিপোর্টেও ছিল):

```text
12:45:08  D6:C9:... (10.5.49.6): logged in
12:45:05  dhcp1 deassigned 10.5.49.6 ...
12:46:39  dhcp1 deassigned 10.5.49.6 ...
12:46:39  dhcp1 assigned   10.5.49.6 ...
13:08:01  D6:C9:... (10.5.48.33): login failed: no more sessions are allowed for user
13:09:24  D6:C9:... (10.5.48.36): login failed: no more sessions are allowed for user
13:10:24  D6:C9:... (10.5.48.33): login failed: no more sessions are allowed for user
13:11:22  D6:C9:... (10.5.48.37): login failed: no more sessions are allowed for user
13:12:15  D6:C9:... (10.5.48.33): login failed: no more sessions are allowed for user
13:13:06  D6:C9:... (10.5.48.38): login failed: no more sessions are allowed for user
```

মেকানিজম:

1. ডিভাইস একবার `10.5.49.6`-এ login করা।
2. DHCP deassign/assign-এর পর ডিভাইস নতুন IP (`10.5.48.33/36/37/38`) পায়।
3. পুরনো session (`10.5.49.6`) **মরে না**, কারণ `keepalive-timeout=none` এবং profile-এ `idle-timeout=none`।
4. `shared-users=1` হওয়ায় নতুন IP থেকে ওই একই user-এর দ্বিতীয় session **deny** → `no more sessions are allowed for user`।
5. ব্যবহারকারী যতক্ষণ পুরনো IP-তে ফেরে, ততক্ষণ login page-এ আটকে থাকে / খানিক পর আবার কেটে যায়।

একই প্যাটার্ন `6C:24:A6:F8:79:EF`-এও: 04:36-এ `10.5.49.107`-এ logged in, পরে `10.5.48.19` থেকে `no more sessions`।

> **নোট:** ২০২৬-১২-০১-এ `addresses-per-mac` 1→2 করা হয়েছিল `host removed: limiting addresses per mac` (৪৩টি forced logout) বন্ধ করতে। সেটা কাজ করেছে — এখন ওই logout আর নেই। কিন্তু তার পার্শ্বপ্রতিক্রিয়া হিসেবে **দ্বিতীয় host/session জমে থাকছে**, আর `keepalive/idle timeout=none` থাকায় সেটা কখনো পরিষ্কার হচ্ছে না। এটাই আজকের “login page loop”-এর মূল কনফিগ-কারণ।

### কারণ B — MAC RADIUS-এ নেই → প্রতিবার login page

`login-by`-তে `mac` আছে এবং `mac-auth-mode=mac-as-username-and-password`, তাই প্রতিটি ডিভাইসের MAC-ই username। যে MAC RADIUS-এ নেই, সে প্রতিবার ব্যর্থ হয়:

```text
3A:BE:8F:B7:F4:11: login failed: User "3A:BE:8F:B7:F4:11" was not found or is unauthorized.
88:AD:D2:A6:09:34: login failed: User "88:AD:D2:A6:09:34" was not found or is unauthorized.
```

- মোট **62 failure / 52 distinct MAC**; এর মধ্যে vendor MAC 47টি, randomized MAC ৫টি।
- `/ip hotspot host`-এ **43টি host `authorized=false`** — এরা নেটওয়ার্ক ব্যবহার করছে কিন্তু কেউ login করেনি; ব্রাউজার খুললেই login page।
- **`/ip hotspot ip-binding` = 0** — অর্থাৎ RouterOS-এ কোনো static MAC binding নেই। “MAC device binding” যদি billing/RADIUS-এ করা হয়ে থাকে, তাহলে সেটা RADIUS user হিসেবে থাকার কথা; যেগুলো failure দিচ্ছে সেগুলো RADIUS-এ পৌঁছাচ্ছে না বা ভিন্ন নামে আছে।

### কারণ C — `lost dhcp lease` (৯টি)

প্রতিটি logout-এর ঠিক আগে DHCP lease deassign হয়েছে:

```text
12:15:50  dhcp1 deassigned 10.5.51.66 for EA:04:8D:5E:94:A9
12:15:55  EA:04:8D:5E:94:A9 (10.5.51.66): logged out: lost dhcp lease
12:15:55  dhcp1 assigned   10.5.51.66 for EA:04:8D:5E:94:A9
12:15:56  EA:04:8D:5E:94:A9 (10.5.51.66): trying to log in by mac-cookie
```

- ডিভাইস Wi-Fi reconnect / DHCP client-id বদলালে lease deassign→assign হয়, আর HotSpot সঙ্গে সঙ্গে session কেটে দেয়।
- পুরো লগে `dhcp1 deassigned` মোট **159** — এর বেশিরভাগই দ্রুত reassign হয়ে যায় (তাই logout হয় না), কিন্তু যেখানে ৫+ সেকেন্ড ফাঁক থাকে সেখানে `lost dhcp lease` হয়।
- `dhcp1 offering lease ... without success` ৫টি — কিছু ক্লায়েন্ট OFFER নিচ্ছে না (Wi-Fi/ standby সমস্যা)।

### কারণ D — Router reboot / power

```text
04:36:10  router rebooted without proper shutdown, probably power outage
04:36:11  health,warning: PSU2 entered state FAIL
```

- এখন `psu1=ok`, `psu2=fail`।
- reboot-এর মুহূর্তে সব session/traffic একসাথে শেষ → সবাই login page। ব্যবহারকারীর কাছে এটা “হঠাৎ সবাই লাইন ছাড়ল” দেখায়।
- PSU2 fail থাকা মানে redundancy নেই; পরের power dip-এ আবার reboot হতে পারে। **এটি hardware/power ইস্যু, কনফিগ দিয়ে ঠিক হবে না।**

### কারণ E — Clock / NTP

- `/system/ntp/client` → `enabled=false`, `servers=""`, `status=stopped`।
- boot-এ ঘড়ি ছিল `04:36`, cloud time সেটা `06:02` করে, পরে `12:02`-এ লাফ দেয়।
- ভুল ঘড়ি lease-expiry, cookie-expiry, RADIUS accounting timestamp, billing expiry — সবকে প্রভাবিত করতে পারে এবং লগ-বিশ্লেষণ বিভ্রান্তিকর করে।

### কারণ F — বাইরের কেউ config বদলাচ্ছে

লগে দেখা যায় `FBSupport@103.158.158.107` 14:17:39 এবং 14:28:34-এ `hsprof1` দুবার বদলেছেন (dns-name, hotspot-address, html-directory, `login-by` — এখন `http-chap` নেই)। HotSpot profile বদলালে অনেকে re-auth হয়। ডায়াগনস্টিক চলাকালীন একই রাউটারে অন্য কেউ কনফিগ বদলালে ফলাফল অস্থির হয়।

### কারণ G — RADIUS PoD (যাচাই করা হয়েছে — culprit নয়)

- `/radius/incoming` → `accept=true`, port 4799।
- firewall rule `Allow Torongo RADIUS PoD` → **0 packet**।
- অর্থাৎ এই উইন্ডোতে RADIUS থেকে কোনো disconnect পাঠানো হয়নি।

---

## 5. প্রস্তাবিত ফিক্স (এখনো apply করা হয়নি — অনুমোদন দরকার)

### Priority 1 — Stale session cleanup (কারণ A-র সরাসরি সমাধান)

```routeros
/system backup save name=before-hotspot-stability-2026-12-12

# ইউজার প্রোফাইলে timeout বসান (RADIUS users-সহ সবার জন্য কার্যকর)
/ip hotspot user profile set [find name=default] idle-timeout=30m keepalive-timeout=2m

# সার্ভার লেভেলেও মিলিয়ে দিন
/ip hotspot set [find name=hotspot1] idle-timeout=30m keepalive-timeout=2m
```

- এতে মরা/পরিত্যক্ত session ২ মিনিটে পরিষ্কার হবে, নতুন IP থেকে login আর `no more sessions`-এ আটকাবে না।
- **সতর্কতা:** `keepalive-timeout=2m` খুব আক্রমণাত্মক হতে পারে ঘুমন্ত ফোনের জন্য; প্রথমে `5m` দিয়ে ১–২ দিন observe করা ভালো। (50014-এ 2m চলছে, তাই consistency-র জন্য 2m-ও যুক্তিসঙ্গত।)

### Priority 2 — একই MAC-এর দুই IP বন্ধ করা (মূল কারণ)

```routeros
# off-peak window-এ (রাত ~3–5টা) করুন — পরিবর্তনের মুহূর্তে একবার DHCP churn হবে
/ip dhcp-server set [find name=dhcp1] dynamic-lease-identifiers=client-mac
```

- কারণ: এখন `dynamic-lease-identifiers=client-mac,client-id`; ক্লায়েন্টের `client-id` বদলালেই একই MAC-এর জন্য নতুন lease/IP তৈরি হয়। শুধু `client-mac` করলে এক MAC = এক lease।
- **Rollback:** `/ip dhcp-server set [find name=dhcp1] dynamic-lease-identifiers=client-mac,client-id`
- এটি apply করার আগে অবশ্যই ব্যাকআপ নিন এবং কম-ট্রাফিক সময় বেছে নিন।

### Priority 3 — RADIUS-এ নেই এমন MAC

দুইটি পথ (একটি বেছে নিন):

- **ভালো পথ:** billing/RADIUS-এ ওই ৪৭টি vendor MAC-কে সঠিক username/plan দিয়ে যোগ করুন।
- **Router-side static (সীমিত সংখ্যক fixed ডিভাইসের জন্য):**

```routeros
/ip hotspot ip-binding add mac-address=XX:XX:XX:XX:XX:XX type=regular comment="Fixed device"
```

> `type=bypassed` দিলে ওই ডিভাইস login/accounting এড়িয়ে যাবে — শুধু বিশেষ ক্ষেত্রে ব্যবহার করুন।

### Priority 4 — NTP চালু করা

```routeros
/system ntp client set enabled=yes servers=bd.pool.ntp.org,pool.ntp.org
```

### Priority 5 — Power / PSU2

- PSU2 fail — replace/check করুন, UPS দিয়ে রাউটার চালান। এটা কনফিগ নয়, hardware/power কাজ।

### Optional (policy সাপেক্ষে)

```routeros
# login page আরও কম দেখাতে চাইলে cookie lifetime বাড়ানো যায়
/ip hotspot profile set [find name=hsprof1] http-cookie-lifetime=30d
/ip hotspot user profile set [find name=default] mac-cookie-timeout=30d
```

> **করবেন না:** `addresses-per-mac` আবার 1-এ নামাবেন না — ২০২৬-১২-০১-এ সেটাই ৪৩টি forced `host removed: limiting addresses per mac` logout তৈরি করেছিল।

---

## 6. যা এখনো করা হয়নি

- কোনো config change, reboot, user/RADIUS/DHCP/NAT/queue পরিবর্তন **করা হয়নি**।
- উপরের সব কমান্ড শুধু প্রস্তাব — আপনার অনুমোদনের পর backup → apply → verify করা হবে।

## 7. Rollback (apply করলে)

```routeros
# Priority 1
/ip hotspot user profile set [find name=default] idle-timeout=none keepalive-timeout=none
/ip hotspot set [find name=hotspot1] idle-timeout=20m keepalive-timeout=none

# Priority 2
/ip dhcp-server set [find name=dhcp1] dynamic-lease-identifiers=client-mac,client-id

# Priority 3
/ip hotspot ip-binding remove [find comment="Fixed device"]

# Priority 4
/system ntp client set enabled=no
```

## 8. পরবর্তী ধাপ

1. আপনার অনুমোদন — Priority 1 আগে (কম ঝুঁকি), তারপর off-peak-এ Priority 2।
2. apply করার পর ৩০ মিনিট observe:
   ```routeros
   /log print where message~"logged out"
   /log print where message~"no more sessions"
   /ip hotspot active print count-only
   ```
3. Apply-এর সময় FBSupport/অন্য কেউ যেন একই রাউটারে কনফিগ না বদলান — নাহলে ফলাফল মাপা যাবে না।
4. Power/PSU2-এর জন্য আলাদা ফিজিক্যাল চেক।
