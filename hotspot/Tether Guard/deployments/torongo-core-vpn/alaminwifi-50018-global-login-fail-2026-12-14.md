# AlaminWifi (slot 18 · `50018`) — SSTP connected, কিন্তু global API/Winbox login হচ্ছে না

- **তারিখ:** 2026-12-14 (hub log UTC 08:xx = ঢাকা 14:xx)
- **Hub:** `38.60.235.19` = `vpn.torongo.app` · identity **`Torongo-Core-VPN`** · CHR x86_64 · RouterOS **7.25.3** · uptime 2d 9h
- **ক্লায়েন্ট:** SSTP user **`Alaminwifi`** → tunnel IP **`10.10.0.19`** · caller-id `103.130.174.119`
- **ধরন:** সম্পূর্ণ **read-only** — এই সেশনে হাব বা ক্লায়েন্টে **কোনো কনফিগারেশন পরিবর্তন করা হয়নি**।

---

## ১. এক নজরে

| প্রশ্ন | উত্তর |
|---|---|
| হাবে সমস্যা (৫০০১৬-এর মতো duplicate NAT) কি? | **না** — slot 18-এর ৩টি rule-ই unique, একটাই করে; packets counter বাড়ছে |
| হাব→ক্লায়েন্ট forwarding কাজ করছে? | **হ্যাঁ** — অন্য ক্লায়েন্ট (`10.10.0.3`) হাব থেকে HTTP 200 পাচ্ছে, ১ hop |
| তাহলে সমস্যা কোথায়? | **ক্লায়েন্ট রাউটার হাবের দেওয়া IP `10.10.0.19` ব্যবহার করছে না** — ঠিক **৫০০১৫-এর মতোই** (ক্লায়েন্টের PPP profile-এ fixed address) |
| অতিরিক্ত কী পাওয়া গেল? | প্যানেল একই ক্লায়েন্টকে **দুইবার** বানিয়েছে — slot ১৭ (`10.10.0.18`) + slot ১৮ (`10.10.0.19`); আর `60018` → **8080**, Winbox-এর 8291 নয় |

> সংক্ষেপে: **হাব সুস্থ**; ক্লায়েন্ট তার tunnel IP-টাই নেয়নি, তাই হাবের SYN `10.10.0.19`-এ পৌঁছে ক্লায়েন্টের WAN-এর দিকে forward হয়ে হারিয়ে যাচ্ছে।

---

## ২. হাবের স্বাস্থ্য (এই সেশনে লাইভ মাপা)

| বিষয় | ফল |
|---|---|
| Hub API (`38.60.235.19:8728`) | ✅ login হচ্ছে |
| Hub Winbox (`:8291`) | ✅ খোলা (`Allow Winbox` rule) |
| SSTP (`:443`) | ✅ খোলা (`Allow SSTP VPN`) |
| Active SSTP session | **১৩টি** (`.2 .3 .4 .5 .6 .8 .9 .10 .12 .14 .15 .16 .19`) |
| NAT rule | ২৩৩টি dstnat; slot 18-এর `50018/60018/30018` **প্রতিটি একটাই** (duplicate নেই) |
| srcnat | `masquerade` comment **`Torongo VPN Loopback`** (10.10.0.0/16) — 10,134 pkt |
| filter forward | generic accept + `Allow Port Forwarding` — ব্লক করছে না |

**হাবের forwarding প্রমাণ (control test):**

| টেস্ট (হাব থেকে) | ফল |
|---|---|
| `/ping 10.10.0.2` (slot 01) | **3/3, 0% loss**, 7 ms |
| `/ping 10.10.0.3` (slot 02) | **3/3, 0% loss**, 7 ms |
| `/tool/fetch http://10.10.0.3/` | **HTTP 200**, 1s ✅ |
| `/tool/traceroute 10.10.0.3` | **১ hop** (সরাসরি tunnel) ✅ |

→ অর্থাৎ হাব→SSTP-ক্লায়েন্ট path এবং relay chain **কাজ করছে**। সমস্যা শুধু `10.10.0.19`-এ।

---

## ৩. ক্লায়েন্ট `10.10.0.19`-এর লাইভ প্রমাণ

### ৩.১ হাব থেকে ping / TCP — কিছুই ফিরছে না

| টেস্ট | ফল |
|---|---|
| `/ping 10.10.0.19` | **0/5, 100% loss** |
| `/tool/fetch http://10.10.0.19:8728/` (API) | ৮ সেকেন্ড **"connecting"** — connect-ই হয় না |
| `/tool/fetch http://10.10.0.19:80/` (Web) | ৮ সেকেন্ড **"connecting"** |
| `/tool/fetch http://10.10.0.19:8080/` (WB slot) | ৮ সেকেন্ড **"connecting"** |

### ৩.২ কিন্তু tunnel-এ SYN যাচ্ছে — NAT counter বাড়ছে

```
*17B  dst-port=50018  → 10.10.0.19:8728  packets=4   (TRG-API-Alaminwifi)
*17C  dst-port=60018  → 10.10.0.19:8080  packets=8   (TRG-WB-Alaminwifi)
*17D  dst-port=30018  → 10.10.0.19:80    packets=4   (TRG-WEB-Alaminwifi)
```
→ হাব ঠিকই প্যাকেট পাঠাচ্ছে; ফেরা নেই।

### ৩.৩ সবচেয়ে বড় সূত্র — traceroute হাবের WAN দিয়ে যাচ্ছে **না**

হাব থেকে `traceroute 10.10.0.19`:

```
1  10.0.0.1        9.5 ms
2  10.50.8.1       9.1 ms
3  10.15.15.1     15.9 ms
4  172.16.60.1    16.9 ms
5  10.248.248.105 16.2 ms
6  10.56.77.101   17.6 ms
7  157.119.185.x  18 ms
... 24 hops, শেষে timeout
```

- তুলনা: হাবের **নিজের WAN path** হলে প্রথম hop হতো `38.60.235.1` (যেমন ক্লায়েন্টের পাবলিক IP `103.130.174.119`-এ traceroute-এ দেখা গেছে: `38.60.235.1 → 10.64.179.234 → 103.151.197.78 → …`)।
- এখানে প্রথম hop **`10.0.0.1`** — অর্থাৎ প্যাকেট **tunnel দিয়ে ক্লায়েন্টে গিয়ে**, ক্লায়েন্ট সেটাকে নিজের না ভেবে **তার WAN/ল্যানের দিকে forward** করে দিচ্ছে, তারপর ISP-এর ভেতরের path ধরে ঘুরছে।
- **TTL decrement** করছে (hop 1 = ক্লায়েন্ট নিজে `10.0.0.1`), তাই ক্লায়েন্ট রাউটার হিসেবে প্যাকেট গ্রহণ করে forward করছে — drop করছে না।

### ৩.৪ ক্লায়েন্টের আসল tunnel IP সম্ভবত `10.0.0.1`

হাবের conntrack-এ একমাত্র অচেনা private source:

```
src=10.0.0.1  dst=159.148.147.229  udp/30000   (MikroTik cloud/upgrade)
```

- বাকি সব ক্লায়েন্টের MNDP (`udp/5678`) তাদের tunnel IP থেকেই আসছে — `.2 .3 .4 .5 .6 .8 .9 .10 .14 .15` ও ৫০০১৫-এর `192.168.89.1`।
- **`10.10.0.19` থেকে কোনো MNDP/outbound নেই** — অর্থাৎ ক্লায়েন্ট এই IP-টা ব্যবহারই করছে না।
- `10.0.0.1` হাবের নিজের কোনো interface-এ নেই (হাবে `172.16.1.0/24` + `38.60.235.0/24`) — তাই এটি tunnel দিয়েই এসেছে = **ক্লায়েন্টের নিজের বসানো tunnel IP**।

> এটাই **৫০০১৫ (abbasabbas)-এর হুবহু পুনরাবৃত্তি**: ক্লায়েন্টের `/ppp profile`-এ fixed `remote-address` থাকায় হাবের দেওয়া IP নেয় না; হাবের SYN তার কাছে "আমার IP নয়" → forward/drop।

---

## ৪. প্যানেল একই ক্লায়েন্টকে দুইবার বানিয়েছে (duplicate provisioning)

হাবের লগ (UTC):

| সময় | ঘটনা |
|---|---|
| 08:17:32 | secret **`AlaminWifi`** add → `10.10.0.18` (slot ১৭) |
| 08:17:32 | NAT `*178/50017→.18:8728`, `*179/60017→.18:8291`, `*17A/30017→.18:80` |
| 08:18:42 | `AlaminWifi logged in, 10.10.0.18` |
| 08:23:05 | secret **`Alaminwifi`** add → `10.10.0.19` (slot ১৮) + NAT `*17B/*17C/*17D` |
| 08:23:47 | `AlaminWifi logged out` (পুরোনো সেশন) |
| 08:23:55 | `Alaminwifi logged in, 10.10.0.19` ← **বর্তমানে এটাই চালু** |

| slot | API / WB / Web | tunnel IP | secret | অবস্থা |
|---|---|---|---|---|
| ১৭ | 50017 / 60017 / 30017 | `10.10.0.18` | `AlaminWifi` | enabled, কিন্তু **session নেই** (stale) |
| ১৮ | 50018 / 60018 / 30018 | `10.10.0.19` | `Alaminwifi` | enabled, session চলছে (17+ মিনিট) |

→ প্যানেল (API user `tg_api_sys`) ৬ মিনিটের ব্যবধানে দুটো secret + দুটো সেট NAT বানিয়েছে; `W`-এর case বদলে নতুন user বানানো হয়েছে। ফলে একই ক্লায়েন্টের জন্য দুই slot জীবিত — ভবিষ্যতে আরেক ক্লায়েন্ট এলে `10.10.0.18` নিয়ে সংঘর্ষ হবে।

---

## ৫. Winbox পোর্টের ভুল

| slot | WB rule | to-ports |
|---|---|---|
| ১৭ | `*179` | **8291** ✅ |
| ১৮ | `*17C` | **8080** ⚠️ |

- Winbox-এর default port `8291`; `60018` → `8080` হলে Winbox কখনোই connect করবে না (যদি না ক্লায়েন্টের `/ip service winbox port=8080` করা থাকে — যাচাই করা যায়নি)।
- API (`8728`) ও Web (`80`) ঠিক আছে।

---

## ৬. মূল কারণ — মাপা বনাম অনুমান

**মাপা (নিশ্চিত):**
- হাব সুস্থ, ১৩ session, other clients-এ forwarding 200 OK।
- `10.10.0.19`-এ ping 0/5, TCP 8728/80/8080 connect timeout; NAT counter বাড়ছে।
- traceroute `.19` → hop 1 `10.0.0.1` → ISP path (হাবের WAN path নয়) → প্যাকেট ক্লায়েন্ট **forward** করছে।
- conntrack-এ `src=10.0.0.1` (MikroTik cloud), `.19` থেকে কোনো MNDP নেই।
- প্যানেল দুটো secret/NAT বানিয়েছে; `60018→8080`।

**অনুমান (ক্লায়েন্টে ঢুকে যাচাই করা যায়নি):**
- ক্লায়েন্টের `/ppp profile` (sstp-client যে profile ব্যবহার করে, সাধারণত `default-encryption`)-এ `remote-address=10.0.0.1` (বা `local-address`) লেখা আছে → রাউটার হাবের 10.10.0.19 না নিয়ে 10.0.0.1 ব্যবহার করছে।
- অথবা sstp-out ইন্টারফেস কোনো bridge-এ পোর্ট হিসেবে আছে / তাতে IP বসেনি।

---

## ৭. সমাধান (ইউজারের অনুমোদন সাপেক্ষ — এখন কিছু করা হয়নি)

### পথ A — ক্লায়েন্ট রাউটারে ঠিক করা (আসল ও স্থায়ী সমাধান)

ক্লায়েন্টের Winbox/Console-এ (লোকালি):

```rsc
# কোন profile sstp-client ব্যবহার করছে দেখুন
/interface sstp-client print detail
/ppp profile print detail

# ওই profile-এ fixed address থাকলে মুছে দিন (৫০০১৫-এর মতো)
/ppp profile set [find name=default-encryption] remote-address="" local-address=""

# sstp interface কোনো bridge-এ আছে কি না
/interface bridge port print

# তারপর client disable→enable (reboot নয়)
/interface sstp-client disable [find]
/interface sstp-client enable  [find]
```

এরপর হাব `/ppp active`-এ `address=10.10.0.19` দেখাবে, এবং `50018/60018/30018` কাজ করবে — হাবে কিছু বদলাতে হবে না।

### পথ B — হাবে ৫০০১৫-স্টাইল workaround (ক্লায়েন্টে ঢোকা না গেলে)

```rsc
/system backup save name=pre-alamin-slot18-fix-2026-12-14

/ip route add dst-address=10.0.0.1/32 gateway=10.10.0.19 comment="slot18 real-ip"
/ip firewall nat set *17B to-addresses=10.0.0.1
/ip firewall nat set *17C to-addresses=10.0.0.1 to-ports=8291
/ip firewall nat set *17D to-addresses=10.0.0.1
/ip firewall nat add chain=srcnat action=masquerade dst-address=10.0.0.1 comment="slot18 relay srcmasq"
```

⚠️ ঝুঁকি: `10.0.0.1` অত্যন্ত সাধারণ ঠিকানা — হাবে এখন এই IP-তে কোনো route/ডিভাইস নেই (যাচাই করা), তবু apply-এর আগে একবার `/ip route print where dst-address~"10.0.0"` ও `/ip arp print where address=10.0.0.1` দেখে নেওয়া হবে। আর `10.0.0.1` নিশ্চিত করার জন্য প্রথমে শুধু route-টা দিয়ে `/ping 10.0.0.1` করে দেখা হবে।

**Rollback:**
```rsc
/ip firewall nat set *17B to-addresses=10.10.0.19
/ip firewall nat set *17C to-addresses=10.10.0.19 to-ports=8080
/ip firewall nat set *17D to-addresses=10.10.0.19
/ip route remove [find comment="slot18 real-ip"]
/ip firewall nat remove [find comment="slot18 relay srcmasq"]
```

### পথ C — stale slot ১৭ পরিষ্কার (approval)

```rsc
/ppp secret disable [find name="AlaminWifi"]        # delete নয়
/ip firewall nat set *178 disabled=yes
/ip firewall nat set *179 disabled=yes
/ip firewall nat set *17A disabled=yes
```
> করতে হবে **শুধু যদি** ক্লায়েন্ট আসলে `Alaminwifi` (lowercase) দিয়েই connect করে — এখন লগে তাই দেখা যাচ্ছে।

### পথ D — `60018`-এর to-ports

ক্লায়েন্টের `/ip service print` দেখে Winbox পোর্ট যাচাই করে `8291` (বা যা আছে) বসানো।

---

## ৮. যাচাইয়ের চেকলিস্ট (ঠিক করার পর)

| টেস্ট | প্রত্যাশিত |
|---|---|
| হাব `/ping 10.10.0.19` | 0% loss |
| হাব conntrack | `10.10.0.19` থেকে MNDP/outbound দেখা যাবে |
| `vpn.torongo.app:50018` API login | ✅ ক্লায়েন্টের identity |
| `38.60.235.19:30018` | ✅ WebFig লগইন পেজ |
| `38.60.235.19:60018` Winbox | ✅ লগইন (পোর্ট 8291 হলে) |
| `/ip firewall nat print where dst-port=50018` | packets counter বাড়বে |

---

## ৯. এই সেশনে যা করা হয়নি

- হাবে কোনো rule/secret/route **যোগ, বদল বা disable** করা হয়নি।
- ক্লায়েন্ট রাউটারে প্রবেশ করা যায়নি (global API/Winbox-ই বন্ধ — এটাই মূল অভিযোগ), তাই ওখানেও কিছু বদলানো হয়নি।
- backup নেওয়া হয়নি — কারণ কোনো পরিবর্তনই করা হয়নি।

*সব তথ্য লাইভ: hub API `38.60.235.19:8728` (admin) + বাইরের TCP/HTTP টেস্ট। কোনো password এই ফাইলে নেই।*
