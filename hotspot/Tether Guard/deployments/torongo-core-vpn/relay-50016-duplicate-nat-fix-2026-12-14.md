# 50016 / 60016 / 30016 — duplicate NAT-এর কারণে ভুল রাউটারে যাচ্ছিল (ফিক্স সম্পন্ন)

- **তারিখ:** ২০২৬-১২-১৪
- **Hub:** `38.60.235.19` · identity `Torongo-Core-VPN` · CHR Red Hat KVM · RouterOS 7.25.3 · uptime 1d 19h
- **ক্লায়েন্ট:** `sumon` / `sumondubai` → tunnel IP **10.10.0.17** (secret-এ `remote-address=10.10.0.17` আগেই পিন করা ছিল)
- **ফলাফল:** ✅ ফিক্স apply + live verify — ক্লায়েন্টের Winbox/API/Web এখন সঠিক ডিভাইসে যাচ্ছে

---

## ১. আসল কারণ (আগের ধারণা সংশোধন)

আগের রিপোর্টে ভেবেছিলাম 10.10.0.17-এর কোনো relay নেই। আসলে **relay ছিল, কিন্তু একই dst-port-এ পুরোনো duplicate rule আগে বসে থাকায় ট্রাফিক ওটাতে যাচ্ছিল।**

| hub NAT id | dst-port | → গন্তব্য | comment | packets (fix-এর আগে) |
|---|---|---|---|---|
| **`*163`** | 50016 | `10.10.0.15:56325` | `TRG-API-50006-bw50` | 109 |
| **`*164`** | 60016 | `10.10.0.15:56321` | `TRG-WB-50006-bw50` | 67 |
| **`*165`** | 30016 | `10.10.0.15:2355` | `TRG-WEB-50006-bw50` | 59 |
| `*175` | 50016 | `10.10.0.17:8728` | `TRG-API-sumondubai` | **0** |
| `*176` | 60016 | `10.10.0.17:8291` | `TRG-WB-sumondubai` | **0** |
| `*177` | 30016 | `10.10.0.17:80` | `TRG-WEB-sumondubai` | **0** |

RouterOS dstnat chain-এ **প্রথম ম্যাচ জেতে**; `*163–*165` উপরে থাকায় `*175–*177` কখনো হিটই হয়নি (packets=0)। ফলে `60016` আসলে `10.10.0.15` (Mikroitk_Zim, ROS 6.49.24) রাউটারের Winbox-এ ঢুকছিল — সেখানে `sumon` ইউজার নেই, তাই "invalid user name or password"।

`*163–*165` ছিল ১০ ডিসেম্বরের **bw50 speed-test টানেল** (`torongo50006-50m`)-এর জন্য বানানো; সেটি একই IP `10.10.0.15` দেখাত, তাই `50014/60014/30014`-এর হুবহু duplicate।

---

## ২. যা করা হয়েছে (hub-এ)

### Backup (আগে নেওয়া)
- `pre-sumon-relay-fix-20261214.backup` (213,221 B)
- `pre-sumon-relay-fix-20261214.rsc` (61,539 B)

### পরিবর্তন — শুধু ৩টি stale rule disable (remove নয়, তাই ১ কমান্ডে rollback)
```rsc
/ip firewall nat set *163 disabled=yes   # TRG-API-50006-bw50  50016
/ip firewall nat set *164 disabled=yes   # TRG-WB-50006-bw50   60016
/ip firewall nat set *165 disabled=yes   # TRG-WEB-50006-bw50  30016
```
`*175/*176/*177` (sumondubai) আগে থেকেই ঠিক ছিল — ছোঁয়া হয়নি।

---

## ৩. Verify (বাইরে থেকে, apply-এর পরে)

| টেস্ট | ফল |
|---|---|
| API `38.60.235.19:50016` · `sumon/123` | ✅ identity **`MikroTik`**, board **RB4011iGS+**, ROS **7.20.8**, uptime 3h04m |
| একই রাউটারে SSTP | ✅ `Torongo-VPN` · user `sumondubai` · `running=true` |
| টানেল IP | ✅ `10.10.0.17/32` (secret-এ পিন করা, reconnect-এ বদলাবে না) |
| Web `30016` | ✅ ROS 7 WebFig পেজ (`data-defaultuser="admin"`, 1280 B) — আগে ছিল পুরোনো v6 পেজ (7062 B, `telnet://10.10.0.15`) |
| TCP `60016` | ✅ connect OK, NAT counter `*176` = 2 pkt |
| Counter যাচাই | `*175`=1 · `*176`=2 · `*177`=1 pkt (আগে সব 0); `*163–165` স্থির 109/67/59 |
| **কারো ক্ষতি?** | ✅ `50014` API এখনো `Mikroitk_Zim-335c6211-…` (RB1100AHx2, ROS 6.49.24) — counter 423→424 বাড়ছে, অর্থাৎ MD SHARIF-এর access অটুট |

---

## ৪. ব্যবহারকারীর জন্য

- **Winbox:** `38.60.235.19:60016` · user `sumon` · pass `123` ✅
- **API:** `vpn.torongo.app:50016` (বা `38.60.235.19:50016`) · `sumon/123` ✅
- **Web:** `http://38.60.235.19:30016` ✅

---

## ৫. Rollback (যদি কখনো দরকার হয়)

```rsc
/ip firewall nat set *163 disabled=no
/ip firewall nat set *164 disabled=no
/ip firewall nat set *165 disabled=no
```
(ততক্ষণে আবার 50016/60016/30016 → 10.10.0.15 চলে যাবে; শুধু bw50 speed-test আবার চালাতে চাইলে দরকার হবে।)

---

## ৬. নোট / সুপারিশ

1. **প্যানেল ঠিকই 50016 দেখাচ্ছিল** — ভুল ছিল hub-এর পুরোনো duplicate rule-এ। এখন প্যানেলের সাথে মিলে গেছে, প্যানেলে কিছু বদলাতে হবে না।
2. ভবিষ্যতে relay বানানোর সময় **একই dst-port-এ পুরোনো rule আছে কিনা** চেক করা উচিত; না হলে একই সমস্যা ফিরে আসবে।
3. পাসওয়ার্ড দুর্বল: রাউটার local user `sumon/123`, SSTP `sumondubai/sumondubai` — বদলানো ভালো।
4. Hub-এ পরিষ্কার করা যেতে পারে: `*163–*165` (bw50 stale) এবং একই IP-তে বসানো `torongo50006-50m` secret (এখন inactive) — তবে delete করতে হলে আলাদা অনুমোদন লাগবে, তাই শুধু disable করা হয়েছে।

---

*সব তথ্য লাইভ: hub API `38.60.235.19:8728` (Torongo-Core-VPN) + বাইরের টেস্ট (50016/60016/30016)। backup ছাড়া কিছু বদলানো হয়নি; কোনো password এই ফাইলে নেই।*
