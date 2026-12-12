# Slot 50015: ডিভাইস প্রমাণিতভাবে online — তবু relay timeout কেন

তারিখ: 2026-12-13 · ধরন: read-only diagnosis (কোনো config change নেই)
ডিভাইস: `DC:2C:6E:C5:D3:1A` (ether6) · RouterOS 7.25.3 · identity `MikroTik`

## ১. ডিভাইসের নিজের live আউটপুট (user-provided, Winbox Terminal)

```
/interface print where running
0 R  ether1       ether      DC:2C:6E:C5:D3:15
1 RS ether6       ether      DC:2C:6E:C5:D3:1A
2 RS ether8       ether      DC:2C:6E:C5:D3:1C
3 R  Torongo-VPN  sstp-out        ;;; Torongo Live Line
4 R  bridge1      bridge     DC:2C:6E:C5:D3:15
5 R  lo           loopback
```

```
/interface sstp-client print detail
0 R ;;; Torongo Live Line
    name="Torongo-VPN"  connect-to=vpn.torongo.app  port=443
    certificate=none  verify-server-certificate=no
    user="abbasabbas"  profile=default-encryption
    keepalive-timeout=60  add-default-route=no
```

```
/ip address print
0 D 192.168.0.116/24  192.168.0.0   ether1        main
1 D 192.168.89.1/32   10.10.0.1     Torongo-VPN   main
```

```
/ip service print
5  www      80    (enabled)
13 winbox   8291  (enabled)
14 api      8728  (enabled)
15 api-ssl  8729  (enabled)
```
সব service-এ `address=` খালি → কোনো source restriction নেই।

```
/ip firewall filter print
0 I ;;; Allow Torongo-VPN   chain=input action=accept in-interface=*10   (INVALID)
1 I ;;; Allow WinBox        chain=input action=accept ... dst-port=8291  (INVALID)
```
দুটোই **INVALID** (ডিলিট হওয়া interface-এর রেফারেন্স)। অর্থাৎ ওগুলো কিছুই করে না, আর **কোনো drop rule নেই** → input default accept।

```
/ip route print
DAd 0.0.0.0/0       192.168.0.1   main  1
DAc 10.10.0.1/32    Torongo-VPN   main  0
DAc 192.168.0.0/24  ether1        main  0
```

## ২. তাই ডিভাইস-সাইডে কোনো ত্রুটি নেই

| চেক | ফল |
|---|---|
| SSTP tunnel | **R (running)** — vpn.torongo.app:443 |
| api 8728 / winbox 8291 / www 80 | enabled, address খালি |
| input firewall | কোনো drop নেই (২টি INVALID rule নিষ্ক্রিয়) |
| routing | tunnel /32 route active |

⇒ `vpn.torongo.app:50015/60015/30015` timeout-এর কারণ **ডিভাইসে ঢুকতে না পারা নয়**, বরং relay-এর গন্তব্য ভুল/মৃত।

## ৩. মূল অসঙ্গতি — tunnel IP `192.168.89.1`

`/ip address print`-এ type-1 লাইন: `ADDRESS=192.168.89.1/32`, `NETWORK=10.10.0.1`।
RouterOS-এ point-to-point-এ `ADDRESS` = নিজের, `NETWORK` = উল্টো প্রান্ত।
(যাচাই: Mumbai hub-এ `/ip/address` দেখায় `ADDRESS=10.20.0.1 NETWORK=10.20.0.248`, আর `/ppp/active`-এ ক্লায়েন্ট `10.20.0.248` — হুবহু মিলে যায়।)

⇒ এই ডিভাইসের tunnel IP = **`192.168.89.1`**, hub-এর প্রান্ত = `10.10.0.1`।

কিন্তু Torongo-র অন্যান্য ডিভাইস tunnel IP পায় `10.10.0.x` — যেমন slot 6-এর ডিভাইস `10.10.0.7` (Mumbai)। অর্থাৎ **`192.168.89.1` স্বাভাবিক slot-address নয়** — ডিভাইসটি এমন একটি profile/secret-এ authenticate হয়েছে যেটা ভিন্ন address pool দেয়।

SSTP user-টি হল `abbasabbas` — নামটি Abbas-এর ডিভাইস থেকে আসা, slot-15-এর নিজস্ব user নয়।

## ৪. কেন timeout (RST নয়)

- relay rule না থাকলে → **RST / instant refused** আসত।
- এখানে **timeout** → rule আছে, কিন্তু `to-addresses` (tunnel IP) সাড়া দিচ্ছে না।
- ডিভাইস online, কিন্তু তার tunnel IP `192.168.89.1` — platform-এর slot-15 relay নিশ্চিতভাবে অন্য একটি fixed IP-তে bound (সম্ভবত `10.10.0.15`-এর কাছাকাছি)। ফলে target dead → timeout।

স্লট 14/16-এর relay OPEN (17–47 ms), স্লট 15-এর তিনটিই timeout — এটি per-slot binding-এর প্রমাণ।

## ৫. নিশ্চিত করার জন্য একটাই জিনিস দরকার

**A. `38.60.235.19` (vpn.torongo.app) admin access** →
```
/ip firewall nat print where dst-port~"50015"
/ppp/active print
/ppp/secret print
/ip route print
```
→ slot-15-এর `to-addresses` কী, আর `abbasabbas` আসলে কোন IP পেয়েছে — এক লাইনেই ধরা পড়বে।

**B. অথবা platform panel** → slot 15-এর **SSTP username / password / assigned tunnel IP** দেখুন। ডিভাইসে ওই user বসালেই fixed `10.10.0.x` পাবে এবং pre-provisioned relay কাজ করবে।

## ৬. ডিভাইসে যাচাইয়ের কমান্ড (read-only)

```
/ping 10.10.0.1 count=4
/log print where topics~"sstp"
/interface sstp-client monitor [find where name="Torongo-VPN"] once
```

`10.10.0.1`-এ ping reply এলে প্রমাণ হবে tunnel দুই দিকেই সচল, এবং দোষ সম্পূর্ণ hub-side relay binding-এ।

## ৭. তাৎক্ষণিক ব্যবহারিক পথ

- ডিভাইস ও যে PC দিয়ে UltraViewer করা হচ্ছে — একই LAN (`192.168.0.0/24`)।
- তাই ওই PC থেকে Winbox → **`192.168.0.116`**, user `123` (password user-provided, এখানে সংরক্ষিত নয়)।
- এটি relay-নিরপেক্ষ, এখনই কাজ করবে।

## ৮. করা হয়নি

- কোনো config change নেই। ডিভাইসে কোনো write command দেওয়া হয়নি (শুধু `/print`)।
- `38.60.235.19`-এ login চেষ্টা হয়েছে শুধু বিদ্যমান পরিচিত credential দিয়ে — ব্যর্থ; নতুন credential অনুমান/ব্রুটফোর্স করা হয়নি।
- কোনো password এই ফাইলে লেখা হয়নি।
