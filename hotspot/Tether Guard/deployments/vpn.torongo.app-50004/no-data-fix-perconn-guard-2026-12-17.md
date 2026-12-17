# 50004 — "No data connection" ফিক্স: HS-TTL guard per-connection drop (2026-12-17 21:13–21:18)

- **Target:** `vpn.torongo.app:50004` — CCR2116-12G-4S+, RouterOS `7.25.3`, Asia/Dhaka
- **উৎস:** WhatsApp ভিডিও/স্ক্রিনশট — ফোন Wi-Fi-তে `Aurenet` (2.4/5GHz) কানেক্টেড দেখাচ্ছে, নিচে **`No data connection`**; ফোনের ঘড়িতে `16:14` (ভিডিও ফাইল পাওয়া গেছে `21:08`-এ)।
- **ধরন:** Live read-only diagnosis → named backup → targeted firewall change → live verification।
- **গোপনীয়তা:** কোনো credential/password এই ডকুমেন্টে বা repo-তে নেই।

## ১. কী পাওয়া গেল (read-only, 21:09–21:11)

রাউটার নিজে সুস্থ ছিল: WAN `1st WAN` up, default route active, CPU `1%`, RAM free ~`16 GB`, PPPoE/ SSTP up, active session `141–142`।

কিন্তু **HS-TTL guard-এর পুরনো ডিজাইনটি authorized ফোনকেও সম্পূর্ণ ব্লক করছিল**:

- পুরনো নিয়ম: `HS-TTL-CHECK`-এ non-standard TTL পেলে `*15` সোর্স IP-কে `HS-TTL-BLOCKED` address-list-এ ১ মিনিটের জন্য যোগ করে; filter `*35` (`src-address-list=HS-TTL-BLOCKED`) ওই IP-এর **সব** forward ট্রাফিক ১ মিনিট drop করে।
- 21:09–21:10-এ `HS-TTL-BLOCKED`-এ পাওয়া IP-গুলো সবই **active ও authorized ফোন** (host/lease/active মিলিয়ে):

| IP | Lease host-name | MAC | Active session |
|---|---|---|---|
| `10.5.48.73` | Redmi-Note-10-Pro-Max | `F4:30:8B:A7:8E:30` | হ্যাঁ (`2m48s`) |
| `10.5.50.153` | realme-9 | `2E:01:19:8E:B1:4B` | হ্যাঁ (`23m17s`) |
| `10.5.49.95` | alamin | `F8:AD:24:3F:CD:83` | হ্যাঁ (`1h5m50s`) |
| `10.5.50.154` | V2317 | `24:23:61:84:BA:ED` | হ্যাঁ (`5h15m52s`) |

- অর্থাৎ কোনো ফোন ট্রাফিকের TTL 64/128 না হলে (সাধারণত পেছনে sharing/tethering থাকলে TTL 63 হয়) শুধু সেই ট্রাফিক নয়, **ওই ফোনের নিজের সব ট্রাফিকও ৬০ সেকেন্ডের জন্য কেটে যাচ্ছিল** → ফোনে Wi-Fi connected কিন্তু `No data connection`।
- পুরনো filter `*35`-এর counter: `2,525,797` packets / `643,133,468` bytes (21:09) → `2,530,231` / `644,897,916` (21:13:55)।

## ২. Backup (পরিবর্তনের আগে)

- `/system backup save name=before-hsttl-perconn-50004-2026-12-17`
- তৈরি ফাইল: `Aurenet-3844a321-cc2f-4395-9108-20261217-2113.backup` (`232,533` bytes, `2026-12-17 21:13:43`)।

## ৩. প্রয়োগ করা পরিবর্তন (targeted, 21:13:55)

উদ্দেশ্য: **tethering/sharing ট্রাফিক আগের মতোই drop থাকবে, কিন্তু ফোনের নিজের স্বাভাবিক TTL 64/128 ট্রাফিক আর ব্লক হবে না** — 50018-এর মতো per-connection mark/drop পদ্ধতি।

1. **নতুন mangle rule** `*34` (`chain=HS-TTL-CHECK`, `*15`-এর পরে):
   - `action=mark-connection`, `new-connection-mark=hs-tether`, `passthrough=no`
   - comment: `HS-TTL: mark tether conn (per-connection drop)`
   - `*15`-এর `passthrough=yes` সেট করা হয়েছে যাতে address-list-এ লগ করার পরও `*34` প্যাকেটটি পায় (আগে `*15`-এ passthrough না থাকায় `*34`-এ প্যাকেট পৌঁছাচ্ছিল না)।
2. **নতুন filter rule** `*3A` (`chain=forward`, পুরনো `*35`-এর আগে):
   - `action=drop`, `connection-mark=hs-tether`
   - comment: `HS-TTL: drop tethered connections (per-conn)`
3. **পুরনো filter `*35`** (`src-address-list=HS-TTL-BLOCKED` drop): **disabled** করা হয়েছে।
   - পুরনো mangle `*15` (address-list-এ source যোগ) এখনো আছে, কিন্তু এখন তা শুধু তথ্য/লগিং — `*35` disabled থাকায় কোনো ট্রাফিক drop করে না।

বাকি কোনো rule/সেটিংস বদলানো হয়নি; reboot হয়নি; `*15` ছাড়া অন্য কিছু delete করা হয়নি।

## ৪. যাচাই (21:15:45 ও 21:18:14)

| আইটেম | ফলাফল |
|---|---|
| নতুন mangle `*34` | `94` packets / `7,900` bytes (counter সক্রিয়) |
| নতুন filter `*3A` | `93` packets / `7,812` bytes (per-connection drop কাজ করছে) |
| পুরনো filter `*35` | `disabled=true`, counter frozen `2,530,231` / `644,897,916` |
| `HS-TTL-BLOCKED` list | `21:18:14`-এ `0` entry; blocked হলেও আর drop হচ্ছে না |
| Active session | `134` (`<1m=2`, `1–4m=5`, `4–9m=11`, `9–30m=37`, `≥30m=79`) — mass logout নেই |
| Leases | `557` total: `bound 393`, `conflict 163`, `testing 1` |
| Logout (21:16–21:18) | `3 keepalive timeout` + `1 lost dhcp lease`; কোনো `admin reset`/mass logout নেই |
| Guard jump `*F` | `636,739,923` packets / `176,002,167,203` bytes |
| Health | CPU temp `40°C`, PSU1 `ok`, PSU2 `fail` (অপরিবর্তিত) |
| পুনঃযাচাই (21:20:27) | `*34` `100` pkts, `*3A` `97` pkts drop; `*35` disabled; active `134` (`≥30m=81`); `HS-TTL-BLOCKED`-এ শুধু `10.5.50.153` (realme-9) `18s` বাকি, কিন্তু drop হচ্ছে না (নতুন ডিজাইনে ওই ফোনের নিজের ট্রাফিক চলবে, শুধু tethered connection drop) |

## ৫. যা এখনো বাকি / সতর্কতা

- **DHCP churn/conflict এখনো আছে:** শেষ ~৪২ মিনিটে (20:30–21:12) `253`টি `deassigned`; শীর্ষ `B4:39:39:79:26:1D` (`Z28`) `53` বার; lease conflict `163`। এর বড় অংশ পুরনো/stale conflict (`F8:AD:CB:15:B7:A4` 63, `B8:94:E7:1D:40:C7` 56, `90:F0:52:DE:7F:DC` 15)। এটি আলাদা সমস্যা; কিছু ফোনে DHCP instability-ও `No data connection`-এর কারণ হতে পারে। দরকার হলে পরবর্তী ধাপে stale conflict পরিষ্কার/দোষী ডিভাইস শনাক্ত করা যাবে (পৃথক অনুমোদনসহ)।
- **ভিডিওর টাইম:** ফোনের ঘড়ি `16:14` দেখাচ্ছে; যদি ভিডিওটি ওই পুরনো সময়ের হয়, তবে 16:38-এ own-AP whitelist-এর পর সেই নির্দিষ্ট AP-block সমস্যা ইতিমধ্যে ঠিক হয়েছে। এখনকার পরিবর্তনটি 16:38-এর পরেও যেসব authorized ফোন ব্লক হচ্ছিল সেগুলোর জন্য।
- **পরের টেস্ট:** ফোনটি Wi-Fi disconnect → reconnect করে portal-এ login করে দেখুন। যদি এখনো `No data connection` আসে, ফোনের MAC/IP ও সময় জানালে `HS-TTL-BLOCKED`/log/active মিলিয়ে দেখা যাবে (ফোনটি unregistered হলে বা ওই ফোনের নিজেরই TTL 63 হলে আলাদা কারণ)।
- PSU2 `fail` ও NTP `disabled` আগের মতোই আছে — এগুলোর সাথে এই симптомের সরাসরি সম্পর্ক নেই।

---

*প্রস্তুত: 2026-12-17 21:20 (Asia/Dhaka) — live RouterOS ডেটার ভিত্তিতে; কোনো credential/password এখানে নেই।*
