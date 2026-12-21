# EDC `pppoe-out5` on ether1 — BLOCKED (2026-12-21 ~13:57 Asia/Dhaka)

## অনুরোধ ছিল
- সব পুরোনো `pppoe-out1`–`pppoe-out4` disable করে শুধু `edc_pbhs_1000255` account দিয়ে ether1-এ নতুন **`pppoe-out5`** বানিয়ে সব ইন্টারনেট ও load balance শুধু ওটার ওপর চালানো।

## যা চেষ্টা করা হলো
- `pppoe-out5` তৈরি করা হয়েছে: `interface=ether1`, `user=edc_pbhs_1000255`, password `pppoe-out4`-এর সঙ্গে হুবহু মিলিয়ে, `profile=default`, `service-name=`, `add-default-route=no`।
- `pppoe-out4` (EDC, `interface=ether3`, একই account/password) এর সঙ্গে credentials মিলিয়ে দেখা হয়েছে — **হুবহু একই**।

## ফলাফল: authentication fail
ether1-এ (Boalia-bazar AC) EDC account দিয়ে বারবার চেষ্টা করে লগে আসছে:
```
pppoe-out5: connecting...
pppoe-out5: terminating... - failed to authenticate ourselves to peer
pppoe-out5: disconnected
```
- অর্থাৎ ether1-এর PPPoE AC (Boalia-bazar) `edc_pbhs_1000255` account চেনে না / reject করছে। EDC account শুধু EDC-র নিজের লাইনে (ether3, `ac-name=4--EDC_ROUTER--23`) কাজ করে।
- `ether3` এই মুহূর্তে **link down** (`running=false`, last-link-down router time `2026-12-14 15:48`, অর্থাৎ স্থানীয় সময় আজ ~13:00-এর দিকে EDC ONU/কেবল বিচ্ছিন্ন হয়েছে)। তাই ether3 দিয়ে EDC-ও এখন তোলা যাচ্ছে না।

## বর্তমান নিরাপদ অবস্থা (কোনো চলতি সার্ভিস বন্ধ করা হয়নি)
- `pppoe-out1`, `pppoe-out2`, `pppoe-out3` — আগের মতোই **running** (3-way PCC চালু, ইন্টারনেট চলছে)।
- `pppoe-out4` — disabled (EDC, ether3) — আগের মতোই।
- `pppoe-out5` — ether1-এ তৈরি করা আছে কিন্তু **disabled** (বারবার auth retry/log spam বন্ধ করতে)। WAN list-এ যোগ করা হয়নি, কোনো route/mangle বদলানো হয়নি।
- DNS `1.1.1.1, 8.8.8.8` অপরিবর্তিত।

## দরকার / পরবর্তী পদক্ষেপ
1. **EDC ONU/কেবল ether3-এ ফিরিয়ে সংযোগ দিন** (ether3 link up হলে), তারপর EDC account দিয়ে `pppoe-out5` (ether3-এ) বানিয়ে out1–out4 disable করে শুধু EDC-তে সব চালানো যাবে।
2. অথবা ether1 দিয়েই EDC চালাতে চাইলে **ether1-এ EDC-র সঠিক username/password (এবং প্রয়োজন হলে VLAN/service-name)** দিন — বর্তমান `edc_pbhs_1000255` ether1-এ authenticate হয় না।
3. নিশ্চিত করুন: EDC লাইনটি কি আসলে ether3 পোর্টে নয়, অন্য কোনো পোর্ট/ONU/ভ্ল্যান দিয়ে ether1-এ আসার কথা? কেবলিং ঠিক থাকলে সঠিক creds/VLAN দিলেই বাকিটা করা যাবে।

*No credentials are stored in this file.*
