# Speed / Slow-Internet Audit — `vpn.torongo.app:50006`

- **Router:** `Mikroitk_Zim-335c6211-daf5-4651-9f43-d001ffd7c44b` · **RB1100AHx2** · RouterOS **6.49.18 long-term**
- **Uptime:** 11h 12m · **CPU:** 3% (2 core, 1066 MHz) · **Free RAM:** ~1.48 GB / 1.5 GB
- **Captured:** 2026-12-08 ~23:15–23:45 (Asia/Dhaka) · **সম্পূর্ণ read-only — কোনো পরিবর্তন করা হয়নি**

---

## ১. সরাসরি উত্তর

> **হ্যাঁ — দুই-তিনটি setting আছে যেগুলো user-এর কাছে "net slow / YouTube slow" মনে হতে পারে।**
> তবে **RADIUS-এ সমস্যা নেই** — ২০ Mbps limit ঠিকমতো বসছে (dynamic queue-এ `20000000/20000000`)।
> **YouTube/Facebook-এর জন্য আলাদা কোনো block বা throttling rule নেই** — শুধু TTL-guard (tethering) আর per-user queue-এর buffer।

| # | সমস্যা | তীব্রতা | সরাসরি প্রভাব |
|---|---|---|---|
| 1 | Per-user queue type = `default-small` (pfifo **10 packet**) | 🔴 উচ্চ | ২০ Mbps দিলেও single connection-এ ৫–৮ Mbps-এর বেশি ওঠে না, packet drop → ভিডিও buffer |
| 2 | TTL-guard (Tether Guard) | 🟠 মাঝারি | নিজের router/AP-র পেছনের user সম্পূর্ণ block (৫ মিনিট), VPN app-ও |
| 3 | DHCP lease মাত্র **20m** | 🟠 মাঝারি | ৫ ঘণ্টায় ২৪ বার `logged out: lost dhcp lease` |
| 4 | `keepalive-timeout 15m` + `login-by=mac` | 🟠 মাঝারি | ৫ ঘণ্টায় ২৯ বার keepalive logout; MAC login fail ১০৫ বার (প্রতি login-এ ১–২ সেকেন্ড দেরি) |
| 5 | কোনো aggregate/parent queue নেই | 🟡 নিম্ন–মাঝারি | peak hour-এ সবাই একসাথে ২০ Mbps চাইলে ISP link ভরে যায় |
| 6 | Router input protection নেই, admin port খোলা | 🔴 নিরাপত্তা | slow নয়, কিন্তু ঝুঁকি — নিচে দেখুন |

---

## ২. যা ঠিক আছে (এগুলো নিয়ে ভাবার দরকার নেই)

| যাচাই | ফলাফল |
|---|---|
| WAN latency | gateway `172.30.30.9` — **3–4 ms**, 0% loss |
| Internet latency | `8.8.8.8` — **26 ms**, 0% loss · `1.1.1.1` — **3–4 ms**, 0% loss |
| ether13 (WAN+hotspot trunk) | live link **1 Gbps full-duplex**, `rx-error 0`, `tx-error 0`, `rx-drop 0` |
| CPU / RAM | 3% / 1.48 GB free — কোনো চাপ নেই |
| RADIUS | `188.42.81.135:2812/2813` ✅ কাজ করছে; accounting interim 5m; CoA/PoD UDP 4799 খোলা |
| Per-user rate limit | ✅ `/queue/simple`-এ ৫টি dynamic queue, প্রতিটি `max-limit = 20000000/20000000` |
| MTU / MSS | সব interface 1500, WAN L2 (PPPoE নেই) → fragmentation সমস্যা নেই |
| DNS upstream | 3–26 ms, cache 2 MB (ব্যবহৃত ২০২ KB) — এখন ঠিক |
| IPv4 fast-path | বন্ধ (mangle+queue-এর কারণে স্বাভাবিক), CPU ৩% বলে সমস্যা নেই |

**Hotspot:** `hotspot1` → `hs_vlan` (VLAN 600) · `10.5.50.1/24` · pool `.2–.254` · DHCP lease **20m**
**Profile:** `hsprof1` — `use-radius=true`, `radius-accounting=true`, interim `5m`, cookie `3d`, `login-by=mac,cookie,http-pap,mac-cookie`
**এখনকার লোড:** active 4 · host 6 · lease 6 · গত ৪ সেকেন্ডে WAN ↓2.52 Mbps / ↑0.09 Mbps

---

## ৩. সমস্যা ১ — queue type `default-small` (সবচেয়ে বড় কারণ)

প্রতিটি hotspot user-এর dynamic simple queue:

```
name=<hotspot-01779059510>  target=10.5.50.132/32
max-limit=20000000/20000000
queue=default-small/default-small      ← pfifo-limit = 10 packet
dropped = 0 / 44,307
```

`default-small` = **pfifo, মাত্র ১০টি packet** (~15 KB) buffer।
২০ Mbps-এ একটি TCP flow ঠিকঠাক চালাতে ৩০–৬০ ms RTT-এ প্রায় **৫০–৭৫ KB** in-flight data দরকার। ১০ packet-এর buffer-এ সেটা হয় না →
**single download ৫–৮ Mbps-এ আটকে যায়, বাড়তি packet drop হয় → TCP retransmit → YouTube/Facebook ধীরে লোড হয়, quality কমে যায়।**

লাইভ প্রমাণ (৪টি active queue-তে মোট **৫৭,৯৫০ packet drop**):

| Queue | Download bytes | Dropped (down) |
|---|---|---|
| `<hotspot-01779059510>` | 1.32 GB | **44,307** |
| `<hotspot-01642529252>` | 1.49 GB | **11,962** |
| `<hotspot-01873913181>` | 0.36 GB | 1,681 |

**সমাধান (এক লাইন, reboot লাগে না):**

```rsc
/queue type set [find name=default-small] pfifo-limit=50
```

আরও ভালো (hotspot-এর জন্য আদর্শ): queue type `pcq-upload-default/pcq-download-default` ব্যবহার করা — তখন প্রতি IP-তে ন্যায্য ভাগ হবে।
চাইলে সম্পূর্ণ per-user queue-এর বদলে parent queue + PCQ করা যায় (নিচে §৫)।

> ℹ️ এটাই MikroTik-এর hotspot-এর ডিফল্ট, তাই "২০ Mbps দিয়েছি কিন্তু স্পিড আসে না" — খুব সাধারণ অভিযোগের মূল কারণ।

---

## ৪. সমস্যা ২ — TTL-guard legitimate user-কেও কাটছে

```
mangle  prerouting  in=hs_vlan  → jump HS-TTL-CHECK
        return  ttl=64 / 128 / 1 / 255
        add-src-to-address-list  HS-TTL-BLOCKED  timeout=5m   (বাকি সব)
filter  forward  src-address-list=HS-TTL-BLOCKED  in=hs_vlan  → DROP
```

- এখন পর্যন্ত **১১,৯৫৮ packet drop** হয়েছে, ১০টি address block হয়েছে (৫ মিনিটের list, এখন খালি)।
- ⚠️ যে user **নিজের WiFi router/AP-র পেছনে** থাকে (double NAT), তার packet TTL **127** হয়ে আসে → **পুরো ৫ মিনিট কোনো net পায় না**, তারপর আবার block — অর্থাৎ intermittently "net আসে না/ধীর"।
- একইভাবে কিছু **VPN app** ও কম TTL ব্যবহার করে → block।
- লাইভ প্রমাণ: hotspot host-এ একটি client-এর address `192.168.1.2` (নিজের subnet) — অর্থাৎ এমন double-NAT client বাস্তবে আছে।

এটি tethering ঠেকানোর জন্য ইচ্ছাকৃত, কিন্তু এর **side-effect** হলো উপরের user-রা।

**অপশন (একটি বেছে নিতে হবে):**

1. TTL-guard আগের মতোই রাখুন — কিন্তু `HS-TTL-BLOCKED`-এ পড়া client-কে `reject`-এর বদলে শুধু **rate-limit** করুন (তখন "net নেই" নয়, "ধীর" হবে)।
2. অথবা rule-এর আগে `connection-state=established,related` accept বসান — চলমান ভিডিও/সেশন মাঝপথে কাটবে না।
3. অথবা যাদের নিজের router আছে তাদের **MAC/username whitelist** করুন।
4. অথবা TTL-guard সম্পূর্ণ বন্ধ (`/ip firewall filter set [find comment~"HS-TTL"] disabled=yes`) — tetheringও খুলে যাবে।

---

## ৫. সমস্যা ৩–৫ — DHCP / keepalive / aggregate queue

**ক) DHCP lease ২০ মিনিট (খুব কম)** — গত ৫ ঘণ্টার log:

| ঘটনা | সংখ্যা |
|---|---|
| `logged out: lost dhcp lease` | **24** |
| `dhcp1 assigned` / `deassigned` | 215 / **231** |
| `logged out: keepalive timeout` | **29** |
| `login failed: User "MAC" was not found` | **105** |

ফোন sleep-এ গেলে ২০ মিনিটে lease শেষ → logout → নতুন IP → আবার login (cookie থাকলে অটো, নাহলে login page)।
→ ব্যবহারকারীর কাছে মনে হয় "net বারবার কেটে যায় / slow"।

**খ) `login-by=mac` অকারণে fail করছে** — RADIUS-এ MAC user নেই, তাই প্রতিটি নতুন device-এ প্রথমে MAC login fail (log-এ ১০৫ বার) → তারপর cookie/pap।
→ প্রতি login-এ ১–২ সেকেন্ড দেরি + RADIUS-এ fail accounting।

**গ) কোনো aggregate/parent queue নেই** — per-user ২০ Mbps, কিন্তু মোট ISP bandwidth কোথাও limit করা নেই।
যদি বাস্তব ISP link ৫০–১০০ Mbps হয় এবং peak-এ ৫+ জন ভারী user থাকে → সবাই ২০ Mbps পাবে না, latency বাড়বে (bufferbloat)।
👉 **আইএসপি থেকে আসল bandwidth কত, সেটা জানালে ঠিক হিসাব দেওয়া যাবে।**

---

## ৬. নিরাপত্তা (slow নয়, তবে জরুরি)

- `/ip firewall filter`-এ **router-এর নিজের input protection নেই** (শুধু hotspot dynamic rule)।
- Admin service সব address থেকে খোলা: **winbox 56321, api 56325, api-ssl 8729, ssh 22, www 2355**।
- Public IP: `103.185.224.207` · আপনি যে API user দিয়েছেন সেটি `full` group-এ, address restriction নেই।
- আগের audit-গুলোতে router admin login-fail-এর রেকর্ড আছে → brute-force scan হচ্ছে।

**প্রস্তাব:** service-গুলো `10.10.0.0/24` (VPN) + নির্দিষ্ট admin IP-তে সীমিত করা, অপ্রয়োজনীয় `www`/`api-ssl` বন্ধ করা, `input` chain-এ drop-all-else যোগ করা।

---

## ৭. DNS (এখন সমস্যা নয়, ভবিষ্যতের জন্য)

- Forwarder: `8.8.8.8` (26 ms) + `1.1.1.1` (3–4 ms), cache 2 MB (ব্যবহৃত ২০২ KB)।
- YouTube/Facebook-এর প্রথম lookup ঠিক আছে। তবে user সংখ্যা বাড়লে:
  - `cache-size=32768` (32 MB)
  - ISP-এর নিজের DNS আগে রাখা (YouTube-এর local Google cache পেতে সাহায্য করে)
- `allow-remote-requests=true` — input firewall না থাকায় open resolver-এর ঝুঁকি।

---

## ৮. ছোটখাটো

| আইটেম | মন্তব্য |
|---|---|
| দুটি duplicate `srcnat masquerade` rule | ক্ষতি নেই, পরিষ্কার করা যায় |
| `SSTP-out TorongoVPN` MTU **1500** | SSTP-এর জন্য ১৪৫০–১৪৬০ ভালো; শুধু management tunnel, user traffic নয় |
| `addresses-per-mac=2` | ঠিক আছে |
| 4K YouTube | ২০ Mbps প্যাকেজে 4K (~25 Mbps) চলবে না — 1080p পর্যন্ত স্বাভাবিক, এটি bug নয় |
| `default-trial` local user | শুধু ১টি, RADIUS bypass করছে না |

---

## ৯. অগ্রাধিকার অনুযায়ী করণীয়

| ক্রম | কাজ | ঝুঁকি | সময় |
|---|---|---|---|
| 1 | `/queue type set [find name=default-small] pfifo-limit=50` | খুব কম (reboot নেই) | ১ মিনিট |
| 2 | DHCP lease `20m` → `1h` | কম (client renew করবে) | ১ মিনিট |
| 3 | user profile `keepalive-timeout` `15m` → `1h`; `login-by` থেকে `mac` বাদ | কম | ১ মিনিট |
| 4 | TTL-guard-এর side-effect ঠিক করা (§৪-এর ১/২ নম্বর) | মাঝারি — সিদ্ধান্ত দরকার | ৫ মিনিট |
| 5 | আসল ISP bandwidth জেনে parent queue + PCQ | কম | ১০ মিনিট |
| 6 | Admin service + input firewall শক্ত করা | মাঝারি (নিজে lock-out হওয়ার ঝুঁকি) | ১০ মিনিট |

> এই রিপোর্টে **কোনো কনফিগারেশন বদলানো হয়নি**।

---

## ১০. ফাইল

| ফাইল | বিবরণ |
|---|---|
| `speed-audit.md` | এই রিপোর্ট |
| `raw-config.json` | read-only dump (summary) |

**Runtime scripts (MEGA-র বাইরে):** `C:\Users\HJ\AppData\Local\opencode-runtime\ttlguard\`
`audit-50006.js` · `audit2-50006.js` · `audit3-50006.js` · `audit4-50006.js` · `sum-50006.js` · `sum2-50006.js` · `stats-50006.js`
