# AlaminWifi (slot 18 / 50018) — সমস্যা কী ছিল, কীভাবে ঠিক হয়েছে, ভবিষ্যতে VPN বানালে যাতে না হয় (Full Report)

- **তারিখ:** 2026-12-14
- **Hub:** `38.60.235.19` = `vpn.torongo.app` · identity **`Torongo-Core-VPN`** · CHR x86_64 · RouterOS **7.25.3**
- **Client (এই কেস):** SSTP user `Alaminwifi` · hub-assigned tunnel IP `10.10.0.19` · caller `103.130.174.119` · public relay `50018→API(8728)`, `60018→Winbox(8080 mapped)`, `30018→Web(80)`
- **ধরন:** read-only তদন্ত + hub-side workaround APPLIED (ইউজারের অনুমোদন)। কোনো reboot নয়; কোনো password এই রিপোর্টে নেই।

---

## 1) সমস্যা কী ছিল (মূল কারণ)

**এক লাইনে:** হাব ঠিক ছিল; ক্লায়েন্ট রাউটারটি SSTP connect হলেও হাবের দেওয়া tunnel IP (`10.10.0.19`) ব্যবহার করেনি — নিজের মতো `10.0.0.1` বসিয়েছে। ফলে হাব যখন `10.10.0.19`-এ packet পাঠাত, ক্লায়েন্ট সেটা “আমার IP না” ভেবে নিজের WAN/ISP পথে forward করে দিত; reply ফিরে আসত না। (এটা আগে slot 15 / `50015`-এ দেখা একই সমস্যার পুনরাবৃত্তি।)

### লাইভ প্রমাণ (apply-এর আগে, hub `38.60.235.19` থেকে মাপা)
| পরীক্ষা | ফল | মানে |
|---|---|---|
| Hub→`10.10.0.3` (অন্য client) ping / HTTP fetch | 0% loss, HTTP 200, 1 hop | হাবের forwarding/relay ঠিক |
| Hub→`10.10.0.19` ping | 0/5, 100% loss | এই client-এ পৌঁছানো যাচ্ছে না |
| Hub→`10.10.0.19:8728/80/8080` fetch | `connecting` timeout | TCP connect-ই হচ্ছে না |
| NAT counters (`*17B/17C/17D` 50018/60018/30018) | packets বাড়ছিল (4/8/4) | হাব packet পাঠাচ্ছিল, ফিরত না |
| traceroute `10.10.0.19` | hop1 `10.0.0.1` → `10.50.8.1` → `10.15.15.1` → … ISP path | packet ক্লায়েন্টে গিয়ে **forward** হয়েছে (drop নয়); ক্লায়েন্ট নিজেকে `10.0.0.1` ভাবছে |
| conntrack | `src=10.0.0.1` → dst `159.148.147.229` udp/30000 (MikroTik cloud); `.19` থেকে কোনো MNDP/outbound নেই | ক্লায়েন্টের আসল tunnel-side IP = `10.0.0.1` (মাপা) |
| `/ppp active` | `Alaminwifi` connected, address `10.10.0.19`, caller `103.130.174.119` | session আছে, কিন্তু client hub-assigned IP ব্যবহার করছে না |

**নির্ণয় (high confidence, client-side config সরাসরি দেখা যায়নি কারণ global login বন্ধ ছিল):** ক্লায়েন্টের `/ppp profile` (SSTP client যেটা ব্যবহার করে, সাধারণত `default-encryption`) বা client address setting-এ fixed `remote-address/local-address` (বা সমতুল্য) সেট ছিল, তাই সে হাবের দেয়া `10.10.0.19` নেয়নি। এটি hub bug নয়।

### পাশে পাওয়া আরও সমস্যা (একই কেসে)
1. **Duplicate provisioning (panel):** একই ক্লায়েন্ট দুইবার তৈরি হয়েছিল —
   - `08:17 UTC` secret `AlaminWifi` → `10.10.0.18` + NAT `50017/60017/30017` (session পরে disconnect)
   - `08:23 UTC` secret `Alaminwifi` → `10.10.0.19` + NAT `50018/60018/30018` (active)
   - ফলে slot 17 stale/duplicate রয়ে গেছে (ভবিষ্যতে IP/পোর্ট সংঘর্ষের ঝুঁকি)।
2. **Winbox port mismatch:** `60018` এর `to-ports=8080` (Winbox default `8291` নয়)। client-side service port 8080 কিনা অজানা; mismatch থাকলে Winbox খুলবে না।

---

## 2) কীভাবে সমাধান করা হলো (এবার যা করা হয়েছে)

> সব পরিবর্তনের আগে backup নেওয়া হয়েছে। (নিয়ম: backup আগে, তারপর change, তারপর verify।)

### ধাপ A — নিরাপদ pre-check + backup (hub)
- conflict check: hub-এ `10.0.0.1` নিয়ে কোনো route/address/ARP conflict ছিল না।
- Backup: `/system backup save name=pre-alamin-slot18-fix-2026-12-14` + `/export file=pre-alamin-slot18-fix-2026-12-14` — **OK**।

### ধাপ B — বাস্তব tunnel IP কনফার্ম
- `/ip route add dst-address=10.0.0.1/32 gateway=10.10.0.19 comment="slot18 real-ip"`
- `/ping 10.0.0.1` = **5/5, 0% loss, ~9 ms** → ক্লায়েন্টের আসল IP `10.0.0.1` নিশ্চিত।

### ধাপ C — 50015-স্টাইল hub workaround (relay ঠিক করা)
| পরিবর্তন | কমান্ড (সারাংশ) | ফল |
|---|---|---|
| NAT 50018 | `*17B` `to-addresses=10.0.0.1` (to-ports 8728) | OK |
| NAT 60018 | `*17C` `to-addresses=10.0.0.1` (to-ports 8080 অপরিবর্তিত) | OK |
| NAT 30018 | `*17D` `to-addresses=10.0.0.1` (to-ports 80) | OK |
| srcnat | `chain=srcnat action=masquerade dst-address=10.0.0.1 comment="slot18 relay srcmasq"` | OK |

### ধাপ D — verify (লাইভ)
| পরীক্ষা | ফল |
|---|---|
| hub→`10.0.0.1` ping | **0% loss (~9 ms)** |
| hub fetch `http://10.0.0.1:80/` | **finished, HTTP 200** |
| বাইরের TCP `38.60.235.19:50018/60018/30018` | **CONNECTED (তিনটিই)** |
| বাইরের HTTP `http://38.60.235.19:30018/` | **HTTP 200, LEN=1320** |
| NAT counters | 50018=12 pkt, 60018=16 pkt, 30018=8 pkt, srcmasq=3 pkt |

**সতর্ক নোট (মাপা):** hub→`10.0.0.1:8728` fetch timeout দেখিয়েছে, যদিও port 80 OK এবং public 50018 TCP CONNECTED। মানে tunnel/relay ঠিক; কিন্তু ক্লায়েন্টের API service (`8728`) disabled বা ভিন্ন port হতে পারে — এটা client-side, hub-side নয়। Winbox (`60018→8080`) TCP connected, কিন্তু client-side Winbox port 8080 কিনা যাচাই হয়নি।

### যা ইচ্ছে করে করা হয়নি (অনুমোদন/ঝুঁকি)
- stale slot 17 (`AlaminWifi` / `10.10.0.18` + NAT 50017/60017/30017) disable করা হয়নি।
- `60018` to-ports 8080→8291 বদলানো হয়নি (client port অজানা)।
- ক্লায়েন্ট রাউটারে ঢোকা যায়নি, তাই তার PPP profile ঠিক করা যায়নি (স্থায়ী সমাধান)।

### Rollback (প্রয়োজনে)
```rsc
/ip firewall nat set [find comment="TRG-API-Alaminwifi" dst-port=50018] to-addresses=10.10.0.19
/ip firewall nat set [find comment="TRG-WB-Alaminwifi"  dst-port=60018] to-addresses=10.10.0.19 to-ports=8080
/ip firewall nat set [find comment="TRG-WEB-Alaminwifi" dst-port=30018] to-addresses=10.10.0.19
/ip route remove [find comment="slot18 real-ip"]
/ip firewall nat remove [find comment="slot18 relay srcmasq"]
# অথবা: /system backup load name=pre-alamin-slot18-fix-2026-12-14
```

---

## 3) ভবিষ্যতে hub থেকে নতুন VPN তৈরি করলে যাতে এই সমস্যা না হয় (চেকলিস্ট)

### A. Client router-side (সবচেয়ে জরুরি — 50015/50018-এর মূল কারণ)
1. **Hub-assigned IP-ই নেবে, নিজে বসাবে না।** SSTP client যে `/ppp profile` ব্যবহার করে (সাধারণত `default-encryption`) সেখানে `remote-address` ও `local-address` **ফাঁকা** রাখুন:
   ```rsc
   /ppp profile print detail where name=default-encryption
   /ppp profile set [find name=default-encryption] remote-address="" local-address=""
   ```
2. `sstp-client` interface কোনো bridge port নয়, এবং এতে আলাদা করে ভুল IP বসানো নেই — নিশ্চিত করুন।
3. Connect করার পর ক্লায়েন্টে দেখুন tunnel address = hub যেটা দিয়েছে (10.10.0.x)। না মিললে আগের profile/address সেটিংসই culprit।
4. Client-side services চালু রাখুন (global relay কাজ করতে): `/ip service` এ `api` (8728) ও `winbox` (8291) enabled + সঠিক port; Web দরকার হলে `www` (80)।

### B. Hub-side provisioning (নতুন VPN বানানোর সময়)
1. **এক client = এক secret, এক IP, এক সেট NAT।** তৈরির আগে duplicate চেক:
   ```rsc
   /ppp secret print where name~"ClientName"
   /ip firewall nat print where dst-port=50xxx
   ```
   নামের case ভিন্ন করেও (`AlaminWifi` vs `Alaminwifi`) দ্বিতীয় secret বানাবেন না — এতে duplicate/stale slot হয়।
2. **Secret:** `service=sstp`, সঠিক `profile` (যেখানে remote-address=pool, local-address=10.10.0.1), `remote-address` = নির্দিষ্ট একটি খালি IP (যেমন `10.10.0.19`) — একজনের IP আরেকজনকে দেবেন না।
3. **NAT mapping (3টা):** dstnat tcp `500xx→8728 (API)`, `600xx→8291 (Winbox, default)`, `300xx→80 (Web)`; `to-addresses` = ওই secret-এর `remote-address`। Winbox port ক্লায়েন্টে custom হলে তবেই `to-ports` বদলান, নাহলে **8291** রাখুন (60018-এ 8080 দিয়ে mismatch হয়েছিল)।
4. **নতুন rule enable/ঠিক জায়গায় আছে কিনা** দেখুন; একই dst-port-এ পুরোনো rule পড়ে থাকলে সেটাই আগে match করে (50016 সমস্যা) — duplicate থাকলে disable/remove (backup নিয়ে)।
5. `/ppp profile` (server side) এ `only-one=yes` রাখতে পারেন যাতে একই user দুই session না নেয়; `remote-address` যেন pool/নির্দিষ্ট হয়, clash না হয়।

### C. বানানোর পর সাথে সাথে verify (must)
1. `/ppp active print detail where name="ClientName"` → address দেখাচ্ছে কি (expected 10.10.0.x)?
2. hub থেকে `ping <that-address>` → 0% loss।
3. hub থেকে `/tool/fetch http://<that-address>:80/` (বা API port) → connect হয়/200।
4. বাইরে থেকে `vpn.torongo.app:500xx` (API) / `:600xx` (Winbox) / `:300xx` (Web) connect টেস্ট।
5. NAT counters বাড়ছে কিনা দেখুন।

### D. যদি connect হয় কিন্তু global login না হয় (দ্রুত ডায়াগনসিস)
- hub→client ping **fail** কিন্তু session **active** → traceroute করুন:
  - traceroute যদি **hub WAN path** না গিয়ে **কোনো private IP (যেমন 10.0.0.1) দিয়ে ISP পথে** যায় = **50015/50018 কেস** (client wrong tunnel IP) → client profile ঠিক করুন; জরুরি হলে 50015-স্টাইল workaround (route + NAT to real IP + srcnat) backup নিয়ে।
  - traceroute/hop ঠিক কিন্তু TCP timeout = client firewall/service port বন্ধ।
- একই dst-port-এ দুইটা NAT rule = আগে কোনটা match করছে দেখুন (50016 কেস)।
- duplicate secret/name (case-variant) আছে কিনা দেখুন।

---

## 4) স্থায়ী করণীয় (এই ক্লায়েন্টের জন্য, পরে)
- ক্লায়েন্ট রাউটারে ঢুকে PPP profile-এর fixed address সরিয়ে দিন + sstp-client reconnect; তারপর hub-এর workaround (route `10.0.0.1/32`, NAT `to-addresses` back to `10.10.0.19`, srcnat rule) তুলে দিয়ে verify করুন।
- slot 17 (`AlaminWifi`/`10.10.0.18` + NAT 50017/60017/30017) stale — অনুমোদন পেলে disable/পরিষ্কার করুন।
- `60018` Winbox port ক্লায়েন্টের আসল `/ip service winbox` port-এর সাথে মিলিয়ে নিন (default 8291)।
- ক্লায়েন্টের API `8728` service চালু আছে কিনা নিশ্চিত করুন (hub fetch-এ 8728 timeout দেখা গেছে)।

---

## 5) রেফারেন্স
- আগের কেস (একই root cause): `50015` (`hotspot/Tether Guard/deployments/vpn.torongo.app-50015/...`) এবং এই কেসের বিস্তারিত: `hotspot/Tether Guard/deployments/torongo-core-vpn/alaminwifi-50018-global-login-fail-2026-12-14.md`
- Hub provisioning runbook: `hotspot/Tether Guard/deployments/torongo-core-vpn/hub-vpn-provisioning-runbook-2026-12-14.md`
- এই সেশনে hub-এ নেওয়া backup: `pre-alamin-slot18-fix-2026-12-14` (hub files; credential থাকতে পারে বলে MEGA/Git-এ রাখা হয়নি)
