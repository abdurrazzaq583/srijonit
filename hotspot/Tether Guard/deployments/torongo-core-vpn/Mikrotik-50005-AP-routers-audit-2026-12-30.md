# MikroTik 50005 — Access Point / CPE Routers Public Access Audit & Pilot (2026-12-30)

## Summary

Hossain-এর সেশনের (`50025` Awfi / `50009` Gassala) মতো করে `50005` রাউটারের অধীনে থাকা AP/রাউটারগুলোর পাবলিক ওয়েব অ্যাক্সেস যাচাই করা হয়েছে। **MikroTik + Hub-এর পথ কনফিগার করা সম্ভব, কিন্তু এখানে শনাক্ত ১৩টি ডিভাইস ISP-ম্যানেজড Ruijie/Reyee AP নয় — এগুলো HotSpot-এর ভেতরে থাকা কাস্টমারের হোম Wi-Fi রাউটার (CPE)**, এবং এগুলোর নিজস্ব WAN ফায়ারওয়াল ইনকামিং ম্যানেজমেন্ট HTTP ব্লক করছে। তাই শুধু MikroTik-এ পোর্ট ফরোয়ার্ড বসালেই ওয়েব পেজ আসবে না।

---

## ১. শনাক্ত ডিভাইসসমূহ (`10.21.0.0/19`, DHCP `dhcp2`, HotSpot `hs-vlan602_HS`)

সবগুলোই L2-এ সচল (ARP `reachable`, DHCP `status=bound`, `/ip hotspot/host`-এ `authorized=false`, `bypassed=false`):

| # | Hostname | Local IP | MAC |
|---|---|---|---|
| 1 | ArcherC50 | `10.21.11.43` | `6C:4C:BC:8F:46:31` |
| 2 | ArcherAX15 | `10.21.0.55` | `20:23:51:75:FC:F4` |
| 3 | ArcherC6 | `10.21.1.122` | `B8:FB:B3:89:7D:28` |
| 4 | ArcherC6 | `10.21.0.51` | `58:04:4F:2E:31:C0` |
| 5 | deco-M4R | `10.21.4.10` | `EC:B9:31:C9:23:9C` |
| 6 | deco-M4R | `10.21.4.9` | `EC:B9:31:C9:11:EC` |
| 7 | deco-M4R | `10.21.28.32` | `EC:B9:31:C9:12:08` |
| 8 | deco-M4R | `10.21.28.34` | `EC:B9:31:C9:16:8C` |
| 9 | deco-M4R | `10.21.1.41` | `EC:B9:31:C9:1C:0C` |
| 10 | halo-H30G | `10.21.28.31` | `00:EB:D8:22:87:80` |
| 11 | halo-H30G | `10.21.6.19` | `00:EB:D8:18:1E:E0` |
| 12 | MR80X | `10.21.26.187` | `08:8A:F1:62:A1:84` |
| 13 | MR80X | `10.21.0.89` | `08:8A:F1:62:B5:28` |

একই DHCP তালিকায় `V2111`, `itel-City100` এবং বেশ কয়েকটি মোবাইল ফোনের লিজও আছে — অর্থাৎ এটি সাধারণ HotSpot ক্লায়েন্ট সাবনেট।

## ২. কেন সরাসরি পোর্ট ফরোয়ার্ড কাজ করছে না (Root Cause)

1. **HotSpot unauthorized state:** এই MAC-গুলো `/ip hotspot/host`-এ `authorized=false`। তাই `/ip firewall filter`-এর ডাইনামিক `hs-unauth` (`*3A`/`*3B` reject) ও `hs-unauth-to` (`*3C` reject) চেইন ক্লায়েন্ট ↔ রাউটার ট্রাফিক ব্লক করে।
2. **CPE-র নিজস্ব WAN ফায়ারওয়াল:** HotSpot exception যুক্ত করার পরেও রাউটার থেকে সরাসরি `http://10.21.11.43/`, `http://10.21.0.55/`, `http://10.21.4.9/`, `https://10.21.26.187/` সবই `timeout connecting` দিয়েছে। TP-Link Archer/Deco, Mercusys MR80X, Tenda halo-এর মতো হোম রাউটার ডিফল্টে WAN থেকে HTTP/HTTPS ম্যানেজমেন্ট বন্ধ রাখে।

---

## ৩. Pilot কনফিগারেশন (একটি ডিভাইসে প্রয়োগকৃত)

**Backups:**
- Client: `before-ap-pilot-20261230.backup`
- Hub: `before-50005-ap-hub-20261230.backup`

### Client MikroTik `50005` — HotSpot scoped exception
```routeros
/ip/firewall/filter/add chain=hs-unauth-to action=return protocol=tcp dst-port=80 dst-address=10.21.11.43 comment="AP-MGMT-Allow-to-11.43"
/ip/firewall/filter/add chain=hs-unauth action=return protocol=tcp src-port=80 src-address=10.21.11.43 dst-address=10.21.0.1 comment="AP-MGMT-Allow-from-11.43"
```
*(শুধু TCP 80, শুধু এই একটি IP-এর জন্য; কোনো ip-binding bypass যোগ করা হয়নি, তাই HotSpot authorization/billing অপরিবর্তিত।)*

### Client MikroTik `50005` — NAT
```routeros
/ip/firewall/nat/add chain=dstnat action=dst-nat protocol=tcp dst-port=20281 in-interface=Torongo-VPN to-addresses=10.21.11.43 to-ports=80 comment="AP ArcherC50 via hub 20281"
/ip/firewall/nat/add chain=srcnat action=masquerade protocol=tcp dst-address=10.21.11.43 dst-port=80 out-interface=vlan602_HS comment="AP ArcherC50 web SNAT"
```

### Hub `38.60.235.19` — NAT
```routeros
/ip/firewall/nat/add chain=dstnat action=dst-nat protocol=tcp dst-port=20281 to-addresses=10.10.0.6 to-ports=20281 comment=TRG-AP-ArcherC50-Torongo10066
```

### Pilot verification
- Hub → `10.10.0.6:20281` ফরোয়ার্ড সচল; Client Dst-NAT rule `*29`-এ ৭টি প্যাকেট কাউন্ট হয়েছে (ট্রাফিক ডিভাইস পর্যন্ত পৌঁছেছে)।
- তবুও পাবলিক `http://38.60.235.19:20281/` = **TCP TIMEOUT** এবং রাউটার থেকে সরাসরি `http://10.21.11.43/` = **timeout connecting**।
- **সিদ্ধান্ত:** MikroTik/Hub-side সব প্রস্তুত; ArcherC50-এর নিজের WAN ম্যানেজমেন্ট বন্ধ থাকায় ব্রাউজার পেজ আসছে না।

---

## ৪. পরবর্তী পদক্ষেপ (আপনার পছন্দ অনুযায়ী)

**অপশন A — নির্দিষ্ট কয়েকটি CPE-কে রিমোট ম্যানেজেবল করা (সুপারিশকৃত):**
1. ওই রাউটারের নিজস্ব ওয়েব পেজে গিয়ে **Remote Management / WAN HTTP** চালু করুন (TP-Link Archer: *System → Remote Management*; Mercusys/Tenda-ও একই ধরনের অপশন; Deco মেশ মডেলে WAN ম্যানেজমেন্ট সীমিত)।
2. যে IP-গুলোতে এটি চালু করবেন, সেইগুলোর জন্য একই HotSpot exception + Client NAT + Hub NAT যথাক্রমে `20282..20293` পোর্টে কয়েক মিনিটে যোগ করে দেওয়া যাবে।
3. ইতিমধ্যে `10.21.11.43` (ArcherC50)-এর জন্য **`http://vpn.torongo.app:20281/`** প্রস্তুত রাখা আছে — এতে Remote Management চালু করলেই সরাসরি লগইন পেজ আসবে।

**অপশন B — ব্যবহার না করলে pilot রুলগুলো সরিয়ে দেওয়া:** বললেই `*68`, `*69`, `*29`, `*2A` এবং হাবের `20281` রুল পরিষ্কার করে দেওয়া হবে।

**অন্য একটি শনাক্ত ম্যানেজেবল MikroTik:** `VLN-2832_AIT`-এ `172.28.30.5` (`Aalok_Kaderia_Router`) দেখা গেছে; এখানে HTTP বন্ধ (`Connection refused`) কিন্তু API/WinBox সার্ভিস চালু থাকতে পারে — চাইলে সেটির জন্য আলাদাভাবে পোর্ট ফরোয়ার্ড যাচাই করা যাবে।

---

## নিরাপত্তা নোট
- কাস্টমার হোম রাউটারের ম্যানেজমেন্ট পেজ পাবলিক ইন্টারনেটে খোলা ঝুঁকিপূর্ণ; শক্ত পাসওয়ার্ড ও সীমিত উৎস IP ব্যবহার করুন। কোনো পাসওয়ার্ড এই ফাইলে সংরক্ষণ করা হয়নি।
- BDCOM OLT-এর পাবলিক অ্যাক্সেস (`20278`) অপরিবর্তিত ও সচল আছে।
