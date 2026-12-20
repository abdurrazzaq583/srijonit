# Short report — সব PPPoE ইউজারের YouTube/Facebook/net slow কেন (2026-12-21 00:52 Asia/Dhaka)

## এক লাইনে
**EDC WAN4 (`pppoe-out4`) এখন আবার enabled কিন্তু একমুখী/broken — আর সেটাই PCC লোড-ব্যালান্সে active (`to-wan4` distance 1) থাকায় ~২৫% নতুন কানেকশন মৃত লাইনে যাচ্ছে; সাথে ৩টি Boalia-bazar WAN একই upstream শেয়ার করে ও কোনো per-user rate-limit নেই — তাই সবাই একসাথে slow।**

## বর্তমান লাইভ ডেটা (RouterOS API, 00:52)

| আইটেম | অবস্থা |
|---|---|
| Active PPPoE users | **94 জন** |
| `pppoe-out1` (Boalia-bazar) | connected, uptime 3h50m, RX **19.5 Mbps**, TX 1.67 Mbps |
| `pppoe-out2` (Boalia-bazar) | connected, uptime 3h50m, RX **3.64 Mbps**, TX 2.42 Mbps |
| `pppoe-out3` (Boalia-bazar) | connected, uptime 3h50m, RX **15.14 Mbps**, TX 1.28 Mbps |
| `pppoe-out4` (EDC `edc_pbhs_1000255`) | **enabled, connected** (uptime 3h44m), RX **13.4 kbps**, TX **443 kbps** ← প্রায় dead |
| CPU load | 18% (রাত ১২টা; peak-এ আগে 29–37% ছিল) |
| Simple queue / queue tree | **খালি** (কোনো per-user limit নেই) |
| PPP profile rate-limit | **unset** (সবাই unrestricted) |
| Fasttrack/fastpath | নেই (`fasttrack=false`) |
| Ping `8.8.8.8` | 0% loss কিন্তু প্রথম ping **118 ms** (avg 51 ms), পরে ~29 ms |
| Ping `1.1.1.1` | 0% loss, ~6.6 ms |

## মূল কারণগুলো

### ১. EDC WAN4 আবার active, কিন্তু broken (সবচেয়ে বড় কারণ)
- `pppoe-out4` এখন `disabled=false`, `running=true`; uptime 3h44m (গতরাতে ~21:08-এ আবার connect/enable হয়েছে)।
- `to-wan4` টেবিলে `pppoe-out4` distance 1 active → mangle `*11/*13` এর **~২৫% নতুন কানেকশন** এই dead WAN-এ যাচ্ছে।
- এখনকার connection টেবিলে out4 NAT IP (`10.195.16.217`) দিয়ে **206টি কানেকশন**; এর মধ্যে **137টি (67%)-এ কোনো reply আসেনি**, মাত্র 69টি (33%)-এ reply এসেছে।
- out4 RX মাত্র **13 kbps** বনাম TX 443 kbps — return path প্রায় বন্ধ।
- ফলে YouTube/Facebook/Google-এর মতো multi-connection HTTPS সাইটের প্রতি ৪টি কানেকশনের ১টি hang/retry হয় → পেজ লোড হতে দেরি, ভিডিও বারবার buffer করে, "slow" মনে হয়।

### ২. ৩টি active WAN-ই আসলে একই upstream (Boalia-bazar)
- out1, out2, out3 — তিনটিই একই `ether1`, একই AC `Boalia-bazar`, একই upstream ISP। এগুলো ৩টি আলাদা ISP নয়।
- তাই মোট capacity ~৩টি PPPoE সেশনের সমষ্টি (~৩৮ Mbps এখন; peak-এ ~৬০ Mbps এর কাছাকাছি)। ৯৪ জন active user একসাথে এই ব্যান্ডউইথ শেয়ার করে → peak hours-এ YouTube/Facebook/CDN slow।
- তিনটি সেশনই ~৩ঘ ৫০মি আগে (একসাথে ~21:01) reconnect হয়েছে — ISP/AC side-এ সেশন instability/restart দেখা যায়। unstable PPPoE link মানেই হঠাৎ lag/disconnect।
- ৩৫ সেকেন্ডের byte share: out1 4.75 MB (21%), out2 5.32 MB (24%), out3 9.78 MB (44%), out4 1.71 MB (8% — শুধু fail হওয়া চেষ্টা)।

### ৩. কোনো per-user bandwidth control নেই
- `/queue/simple` ও `/queue/tree` খালি; PPP profile `rate-limit` নেই। যে কেউ বাকিদের কষ্টে রেখে পুরো লাইন ব্যবহার করতে পারে — peak hours-এ একজন/কয়েকজন heavy downloader/streamer পুরো shared pool খেয়ে ফেলে সবাই slow হয়।

### ৪. CPU/processing overhead (secondary)
- CPU এখন 18%, peak-এ 29–37% ছিল; fasttrack/fastpath নেই, তাই প্রতিটি packet firewall/mangle/NAT প্রসেস করে। CPU 100% না হলেও peak load-এ latency বাড়ায়।

## করণীয় (priority অনুযায়ী)
1. **এখনই `pppoe-out4` disable করুন** (বা ether3 ক্যাবল খুলে দিন) — EDC return path ঠিক না হওয়া পর্যন্ত। তাহলে out4-এর ২৫% কানেকশন fail বন্ধ হবে।
2. out4 disable করার পর **PCC ৩-ওয়েতে সঠিকভাবে ভাগ করুন** (এখন out4-এর bucket fallback হয়ে out1-এ ৫০% চাপ পড়ে: out1 50%, out2 25%, out3 25%)। ৩-ওয়ে PCC bucket (`3/0, 3/1, 3/2`) করলে out1/2/3 সমান ~৩৩% করে পাবে।
3. **Peak-hour upstream capacity যাচাই করুন** — ৯৪ জনের জন্য ৩টি Boalia PPPoE-র মোট speed কত? ISP-কে জিজ্ঞেস করুন YouTube/Facebook CDN/International route-এ packet loss/latency হচ্ছে কিনা।
4. দরকার হলে **per-user rate-limit / simple queue** দিন (যেমন প্যাকেজ অনুযায়ী ২–৫ Mbps) যাতে সবাই ন্যায্য bandwidth পায়।
5. EDC ISP-কে দেখান: `edc_pbhs_1000255` login হচ্ছে (`10.195.16.217` → `10.195.16.1`), small ping যাচ্ছে, কিন্তু bulk RX প্রায় 0 এবং ৬৭% connection-এ reply নেই — return routing/profile/upstream সমস্যা।

*No credentials are stored in this file. Report generated from live read-only router snapshot.*
