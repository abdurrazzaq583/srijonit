# 50004 — DHCP conflict পরিষ্কার + দোষী ডিভাইস quarantine (2026-12-17 21:55–22:15)

- **Target:** `vpn.torongo.app:50004` — CCR2116-12G-4S+, RouterOS `7.25.3`, Asia/Dhaka
- **কাজ:** stale DHCP conflict lease পরিষ্কার, দোষী ডিভাইস শনাক্ত, এবং সেগুলোকে HotSpot থেকে আলাদা (quarantine) করা।
- **ধরন:** read-only বিশ্লেষণ → named backup → targeted cleanup/quarantine → live verification।
- **গোপনীয়তা:** কোনো credential/password এই ফাইলে বা repo-তে নেই।

## ১. Read-only findings (21:46–21:55)

- DHCP lease: `556` total — `bound 391`, **`conflict 164`**, `offered 1`; pool `hs-pool-21` used `565/1021`।
- Conflict lease হলো dynamic record (কোনো বাস্তব client lease নয়); এগুলোর `mac-address` থাকে না, `src-mac-address`-এ ARP responder-এর MAC থাকে; age সর্বোচ্চ ~`2d2h`।
- Conflict IP-গুলোর সাথে বর্তমান bound lease-এর **কোনো overlap নেই** (`overlap count=0`) — অর্থাৎ এগুলো পুরনো/অবsolete record, কিন্তু pool address আটকে রাখছিল।
- মোট **13টি** source MAC; শীর্ষ ৫টি MAC মিলে **147/164 (89.6%)** conflict:

| MAC | ডিভাইস/ধরন | Conflict | সর্বশেষ conflict | Cleanup-পূর্ব অবস্থা |
|---|---|---:|---|---|
| `F8:AD:CB:15:B7:A4` | HMD Global (Nokia); hostname নেই | **64** | ~2 মিনিট আগে | active `10.5.51.206`; DHCP renew loop |
| `B8:94:E7:1D:40:C7` | Xiaomi POCO-M3 | **56** | ~4 ঘণ্টা আগে | inactive; bound `10.5.51.9` |
| `90:F0:52:DE:7F:DC` | Meizu | **15** | ~1 ঘণ্টা আগে | active `10.5.51.186` |
| `FC:A9:F5:19:45:EE` | Xiaomi Redmi-Note-12 | **7** | ~43 মিনিট আগে | active `10.5.51.197` |
| `68:C4:4C:23:D2:A6` | Xiaomi Redmi-Note-13 | **5** | ~3 ঘণ্টা আগে | inactive; bound `10.5.51.36` |

- লাইভ conflict log-এ সবচেয়ে স্পষ্ট প্যাটার্ন: `F8:AD:CB:15:B7:A4` প্রায় প্রতি ১–৩ মিনিটে `.196` deassign/assign করছিল; `21:45:02`-এ `10.5.51.196`-এর জন্য ARP conflict থেকে `.206`-এ চলে যায়।
- ARP table-এ ওই MAC-গুলোর অনেক পুরনো IP-র `stale` entry ছিল (F8 `61`, B8 `58`, 90 `16`, FC `9`) — DHCP conflict/churn-এর সাথে সামঞ্জস্যপূর্ণ।
- **`24:23:61:84:BA:ED` (V2317, `10.5.50.154`)** — এটি আগের HS-TTL-BLOCKED-এ পড়া ফোন; এর কোনো DHCP conflict নেই (`0`) এবং বর্তমানে সেশন স্থিতিশীল। এটিকে culprit হিসেবে quarantine করা হয়নি।

## ২. Backup (পরিবর্তনের আগে)

| সময় | নাম | সাইজ |
|---|---|---:|
| `21:55:50` | `Aurenet-3844a321-cc2f-4395-9108-20261217-2155.backup` | `232,469` bytes |
| `22:02:38` | `Aurenet-3844a321-cc2f-4395-9108-20261217-2202.backup` | `193,185` bytes |

## ৩. প্রয়োগ করা পরিবর্তন

1. **Stale conflict cleanup:** `21:57:30`-এ ১৬৪টি dynamic `status=conflict` lease delete করা হয়েছে। কোনো bound/client lease delete করা হয়নি।
2. **Culprit quarantine (HotSpot level):** উপরের ৫টি MAC-এর জন্য `/ip/hotspot/ip-binding` `type=blocked` যোগ করা হয়েছে (`*1`–`*5`), comment: `DHCP conflict culprit N - quarantine 2026-12-17`।
3. **তাদের bound lease remove:** `22:02:38` ও `22:08:14`-এ ৫টি MAC-এর lease remove করা হয়েছে, যাতে pool address আটকে না থাকে।
4. **DHCP/L3 block (input chain):**
   - `*40`–`*44`: ওই ৫টি MAC থেকে সব IPv4 drop (`chain=input`, `src-mac-address=...`, `action=drop`)।
   - `*3B`–`*3F`: ওই ৫টি MAC-এর DHCP (`udp/67`, `in-interface=HOTSPOT`) drop।
   - এগুলো RADIUS PoD accept rule `*19`-এর আগে বসানো হয়েছে।
5. অন্য কোনো core HotSpot/NAT/filter/mangle rule বদলানো বা delete করা হয়নি; **reboot হয়নি**।

## ৪. যাচাই (22:10:59–22:14:59)

| আইটেম | ফলাফল |
|---|---|
| Conflict lease | **`0`** (আগে `164`) |
| Lease table | `386 bound`, `0 conflict` |
| Pool `hs-pool-21` | used **`393`** (আগে `565`) |
| Active session | `109–114`; hosts `158–162` |
| Quarantined ৫ MAC | সবগুলোর `active=0`, `host=0` (HotSpot/internet থেকে বিচ্ছিন্ন) |
| তাদের lease | ৪টি MAC-এর lease `0`; `FC:A9:F5:19:45:EE` unicast renew-এ `10.5.51.197` ফিরে পেয়েছে, তবে HotSpot access `0` |
| নতুন conflict log | `21:45:02`-এর পরে **নেই** |
| HS-TTL per-connection | mangle `*34` = `4,214` pkts / `1,307,603` bytes; `*15` = `360,263` pkts — আগের ফিক্স সক্রিয় |
| V2317 (`24:23:61:84:BA:ED`) | active `6h19m`, lease `10.5.50.154`, conflict `0` — স্থিতিশীল |
| Health | CPU `1%`, temp `40°C`, PSU1 `ok`, PSU2 `fail` (অপরিবর্তিত) |

**পর্যবেক্ষণ:** `FC:A9:F5:19:45:EE`-এর unicast DHCP renew কিছু ক্ষেত্রে input-chain MAC drop এড়িয়ে যায়; তবে `ip-binding type=blocked` থাকায় ডিভাইসটি HotSpot/internet পাচ্ছে না এবং নতুন conflict তৈরি হচ্ছে না।

## ৫. Rollback / কোনো ডিভাইস unblock করতে

```rsc
# ৫টি culprit-এর HotSpot block সরাতে:
/ip/hotspot/ip-binding/remove [find where comment~"DHCP conflict culprit"]

# ১০টি quarantine filter rule সরাতে:
/ip/firewall/filter/remove [find where comment~"conflict culprit"]
```

- শুধু একটি ডিভাইস ছাড়তে চাইলে ওই MAC-এর `ip-binding` ও filter rule আলাদা করে remove/disable করুন।
- পুরো configuration ফেরাতে চাইলে `Aurenet-3844a321-cc2f-4395-9108-20261217-2202.backup` restore করা যাবে; তবে restore সাধারণত reboot করে এবং পরবর্তী পরিবর্তনগুলোকেও ফিরিয়ে দেয় — তাই শুধু প্রয়োজন হলে।

## ৬. বাকি / সতর্কতা

- **DHCP churn এখনো আছে:** স্বাভাবিক reconnect-এ deassign/assign ঘটছে (যেমন `B4:39:39:79:26:1D`/`Z28`); তবে conflict আর জমছে না।
- ৫টি quarantine MAC যদি কোনো বৈধ কাস্টমারের হয়, ডিভাইসের DHCP/ARP সমস্যা ঠিক করার পর 위 rollback command দিয়ে unblock করা যাবে।
- PSU2 `fail`, NTP disabled আগের মতোই আছে — এই কাজের সাথে সম্পর্ক নেই।

---

*প্রস্তুত: 2026-12-17 22:15 (Asia/Dhaka) — live RouterOS ডেটার ভিত্তিতে; credential/password নেই।*

## ৭. জরুরি rollback (22:55)
- ব্যবহারকারীর রিপোর্ট: "client ধরছে/ছাড়ছে, net stable না" — সাথে সাথে quarantine প্রত্যাহার করা হয়েছে।
- Backup: efore-rollback-quarantine-50004-2026-12-17 (22:55)।
- সরানো হয়েছে: *40-*44 (input src-mac drop), *3B-*3F (DHCP drop), ip-binding *1-*5 (blocked) — সবই remove, verify ip_bindings=0, input chain-এ quarantine rule নেই।
- **অপরিবর্তিত/রয়ে গেছে:** আগের stale conflict lease delete (১৬৪টি) ফিরানো হয়নি (এগুলো bound client ছিল না); HS-TTL per-connection guard (*34/*3A) অপরিবর্তিত।
- লক্ষ্য: ৫টি MAC-কে quarantine করার সময় input drop rule সব ট্রাফিক ব্লক করছিল; এটি প্রত্যাহার করা হয়েছে।
