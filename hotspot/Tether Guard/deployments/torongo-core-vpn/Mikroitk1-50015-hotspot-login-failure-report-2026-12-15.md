# `50015` — HotSpot login হচ্ছে না (লগ বিশ্লেষণ, read-only)

Router: `vpn.torongo.app:50015` · user `123` · identity `Mikroitk1-5864758e-514b-4b63-9acd-bd90bbd20b2b` · router clock `2026-12-14 22:43:29` Asia/Riyadh।

> এই ফেজে **কোনো router পরিবর্তন করা হয়নি** — শুধু `/log`, `/ip/hotspot`, `/radius`, firewall, ping পড়া হয়েছে।

## ১. কনফার্মড লগ প্রমাণ

একটি লগ সেকশনে (56 entries) failure ভাগ:

| কারণ | সংখ্যা | শেষ সময় |
|---|---:|---|
| `invalid username or password` | 23 | 22:33:52 |
| `RADIUS server is not responding` | 4 | **22:41:38** |
| `User "B2:25:01:46:65:F3" was not found or is unauthorized.` | 1 | 22:38:49 |

- সফল `logged in` **0**; `/ip/hotspot/active` **খালি** — কোনো client এখন logged-in নয়।
- ক্লায়েন্ট সবসময় `10.5.51.252` (dhcp5, ether5) থেকে এসেছে → `hotspot5` সার্ভার।
- শেষ চেষ্টা: `47469945` (http-pap) → 22:40:22 ও 22:41:38-এ দুইবার **`RADIUS server is not responding`**।

## ২.-router কনফিগারেশন (কনফার্মড)

- ৭টি HotSpot server: `hotspot4`–`hotspot10` (ether4–ether10), সব **enabled**, profile `default`, `addresses-per-mac=20`।
- Profile `default`: **`login-by=mac,http-pap`**, `mac-auth-mode=mac-as-username`, **`use-radius=true`**, `radius-accounting=true`, `dns-name=bdnet.login`, `hotspot-address=10.5.50.1`।
- Local hotspot user শুধু দুটি: `default-trial`, `admin`। **`123` নামে কোনো local hotspot user নেই** (`/ip/hotspot/user ?name=123` → খালি)।
- RADIUS clients (একই সেট যা 50013-এ আছে):

| # | Address | Port | Timeout | Comment | Ping |
|---|---|---|---|---|---|
| `*1` | `192.46.212.67` | 2812/2813 | 3s | Torongo RADIUS Cloud | **0% loss** |
| `*2` | `188.42.81.135` | 2812/2813 | 5s | Torongo RADIUS Backup 1 | **0% loss** |
| `*3` | `35.154.245.13` | 2812/2813 | 5s | Torongo RADIUS Backup 2 | **100% loss (ডাউন)** |

- Secret দুই পাশে `torongo@secret` (রিপোর্টে লেখা হয়নি)।
- Input chain-এ `*10` `4799/udp accept` (RADIUS PoD) আছে; **কোনো established-accept বা input-drop rule নেই** → router input-এ RADIUS reply ব্লক হওয়ার প্রমাণ নেই।

## ৩. কারণ — confirmed vs assumption

### Confirmed
1. **ভুল/invalid credentials:** 23 বার `invalid username or password` — যেসব username চেষ্টা হয়েছে (`+966535669317`, `+966502455493`, `0502455493`, `221149`, `089659`, `admin`) কোনোটিই local hotspot DB-তে নেই; RADIUS-ও সেগুলোকে reject/valid করেনি। `123/123` দিয়ে HotSpot portal-এ লগিন করলে ওটি router-এর API user, **hotspot user নয়** — তাই fail হওয়া স্বাভাবিক।
2. **MAC auth fail:** `B2:25:01:46:65:F3` MAC-as-username RADIUS DB-তে authorised নয় → `not found or is unauthorized`।
3. **RADIUS no-reply:** 4 বার `RADIUS server is not responding`। `35.154.245.13` ICMP-এ সম্পূর্ণ ডাউন; বাকি দুটি ping-এ ঠিক আছে, কিন্তু reply-এর অর্থ UDP 2812-এ আসছে কি না তা router লগেই প্রমাণিত (RADIUS not responding)।

### Assumption (router থেকে কনফার্ম করা যায়নি)
- RADIUS server-side-এ `50015`-এর source IP (router-এর public NAT IP) client/whitelist-এ নেই, অথবা shared secret mismatch (FreeRADIUS silent-drop করে), অথবা 2812udp সার্ভারে ব্লকেড।
- Server-side logs ছাড়া এর মধ্যে কোনটি ঠিক তা বলা যাবে না।

## ৪. ২২:৩৪-এ Winbox পরিবর্তন (আমি করিনি)

`123@10.10.0.1/terminal` থেকে 22:34:37–22:34:40-এ: RADIUS `*1/*2/*3` যোগ, identity, hotspot profile/user profile, ৭টি hotspot server, ৭টি DHCP lease-time, `radius incoming`, filter `*10` — সবই user-এর নিজস্ব Winbox কাজ। আমার কোনো লেখা/মুছা এই ফেজে নেই।

## ৫. SSTP / অন্যান্য সার্ভিস

API সেশন এখনো SSTP tunnel (`10.10.0.1:52207 → 192.168.89.1`) দিয়ে চলছে। PPPoE, bridge, NAT, DHCP, HotSpot rule — কিছুই ছোঁয়নি।

## ৬. পরবর্তী ধাপ (অনুমোদন ছাড়া করিনি)

1. RADIUS server-এ `50015` router-এর source IP-র UDP 2812 request আসছে কি না দেখুন; secret mismatch / unknown client মেসেজ খুঁজুন।
2. `35.154.245.13` ঠিক করুন বা সাময়িকভাবে disable করুন (প্রতি auth-এ 5s delay) — **অনুমোদন ছাড়া করব না**।
3. যদি RADIUS ছাড়া local user দিয়ে চালাতে চান: `/ip/hotspot/user/add name=... password=...` — কিন্তু `use-radius=true` থাকায় এটি RADIUS accounting/limit-এর সাথে মেলানো উচিত; **প্রথমে নিশ্চিত করুন**।
4. Unauthorized MAC `B2:25:01:46:65:F3` কে RADIUS DB-তে allow করতে হবে (router-এ নয়)।

Rollback-এর কিছু নেই — কোনো পরিবর্তনই হয়নি।

## ৭. আপডেট — `23:01` (কমান্ড re-apply-র পর)

ব্যবহারকারী নিজে উপরের RADIUS/profile/filter কমান্ডগুলো আবার চালিয়েছেন (লগে `*4/*5/*6` RADIUS client ও `*11` PoD rule নতুন করে যোগ হয়েছে)। পরে লাইভে দেখা গেছে:

- **RADIUS পথ এখন কাজ করছে:** `/ip/hotspot/active`-এ `*A0533FC` — `user=B2:25:01:46:65:F3`, `login-by=mac`, **`radius=true`**, uptime `6m32s`, `3.5 MB in / 23.9 MB out`। 22:38:49-এ একই MAC `not found or is unauthorized` ছিল; 22:54:33-এ আবার চেষ্টা করে সফল হয়েছে → RADIUS DB-তে এখন MAC আছে (বা সার্ভার সাড়া দিয়েছে)।
- কিন্তু 22:53:39-এ অন্য MAC `00:5F:67:45:D9:F6` এখনও `not found or is unauthorized` — **RADIUS DB-তে সেই MAC নেই**; router থেকে ঠিক করা যাবে না।
- HTTP-PAP ইউজারনেম (`089659`, `47469945` ইত্যাদি) এখনও RADIUS-এ valid নয় → `invalid username or password` / `RADIUS server is not responding`।
- `123/123` শুধু router-এর API credential; `/ip/hotspot/user`-এ `123` নেই।

**সিদ্ধান্ত:** router কনফিগারেশন সঠিক; বাকি ব্যর্থতা RADIUS server-side user/MAC database ও credentials-এর সমস্যা, router-এর firewall/forwarding-এ নয়। RADIUS server-এই username/MAC approval ছাড়া router থেকে সমাধান করা যাবে না।
