# Slot 50015 — `bridge1` বাদ + DNS/Login fix (applied)

তারিখ: 2026-12-13 · ধরন: **config change applied + live verify**
ডিভাইস: `MikroTik` · RB2011UiAS · ROS 7.25.3
প্রবেশ: `38.60.235.19:50015` (API) · user `123` (password ফাইলে নেই)

---

## ০. ফলাফল এক নজরে

| প্রশ্ন | আগে | এখন |
|---|---|---|
| Hotspot server | ৭টিই `invalid=true`, `proxy-status=` খালি | **৭টিই `invalid=false`, `proxy-status=running`** ✅ |
| DHCP server | ৭টিই `invalid=true` (slave interface) | ether8 valid, বাকি ৬টি `Interface not running` (কেবল লাগালেই valid) |
| DNS (`BD-NET.login`) | static entry **নেই** | `BD-NET.login → 10.5.50.1` ✅ |
| DHCP-তে DNS | `dns-server=` খালি | `dns-server=10.5.50.1` ✅ |
| Redirect | `http://BD-NET.login/login` (resolve হবে না) | `http://10.5.50.1/login` (IP-ভিত্তিক) ✅ |
| `login-by` | `mac,http-pap` (mac ব্যর্থ লুপ) | `cookie,http-pap,mac-cookie` ✅ |
| SSTP VPN | running | **running, 11h15m, hub `10.10.0.1`** ✅ |
| Global access | — | **hub এখনই router-এর API-তে connected** ✅ |
| ক্লায়েন্ট | host 0, lease 0 | lease `10.5.51.254` bound + hotspot host তৈরি ✅ |

---

## ১. Backup (রাউটারে রাখা আছে)

```
pre-bridge-remove-20261213.backup   37,956 B
pre-bridge-remove-20261213.rsc       5,011 B
```
(secret/password ওই export-এ নেই — `show-sensitive` ছাড়া নেওয়া)

---

## ২. যে ৪টি change করা হয়েছে

| # | Command | আগে → পরে |
|---|---|---|
| ১ | `/interface/bridge/remove bridge1` | `ether2–ether10`, `sfp1` slave → **স্বাধীন**; ৭টি DHCP/hotspot একসাথে valid |
| ২ | `/ip/dns/static/add name=BD-NET.login address=10.5.50.1` | entry ছিল না → **আছে** |
| ৩ | `/ip/dhcp-server/network/set [10.5.50.0/23] dns-server=10.5.50.1` | খালি → **10.5.50.1** |
| ৪ | `/ip/hotspot/profile/set default dns-name="" hotspot-address=10.5.50.1 login-by=cookie,http-pap,mac-cookie` | `dns-name=BD-NET.login`, `login-by=mac,http-pap` |

`dns-name` খালি করা হয়েছে যেন redirect **সরাসরি IP-তে** হয় — 50008-এ এভাবেই পেজ এসেছিল। `BD-NET.login` entry-ও রাখা হয়েছে, কেউ টাইপ করলে কাজ করবে।

---

## ৩. Live verify (পরিবর্তনের পরে পড়া)

### ৩.১ Hotspot — সব running

```
/ip hotspot print
hotspot4  ether4   proxy-status=running  invalid=false
hotspot5  ether5   proxy-status=running  invalid=false
hotspot6  ether6   proxy-status=running  invalid=false
hotspot7  ether7   proxy-status=running  invalid=false
hotspot8  ether8   proxy-status=running  invalid=false
hotspot9  ether9   proxy-status=running  invalid=false
hotspot10 ether10  proxy-status=running  invalid=false
```

### ৩.২ Interface — আর কোনো slave নেই

```
ether1 running=true   ← WAN
ether2..ether10, sfp1  slave flag নেই (স্বাধীন)
ether8 running=true   ← এখানে কেবল লাগানো
Torongo-VPN running=true
```

### ৩.৩ DHCP — invalid-এর নতুন কারণ

```
dhcp1..dhcp4, dhcp6, dhcp7  invalid=true  .about=Interface not running
dhcp5 (ether8)              invalid=false ✅
```

⇒ এটা **ত্রুটি নয়**। যে পোর্টে কেবল লাগানো নেই সেখানে DHCP চলে না। ether4/5/6/7/9/10-এ কেবল লাগালেই নিজে থেকে valid হবে।

### ৩.৪ রুট — duplicate আর নেই

```
0.0.0.0/0        via 192.168.0.1     active   ← ইন্টারনেট
10.5.50.0/23     via ether8          active   ← শুধু যে পোর্ট live
10.10.0.1/32     via Torongo-VPN     active   ← hub
192.168.0.0/24   via ether1          active
```
(বাকি ৬টি `10.5.50.0/23` রুট `inactive` — পোর্ট ডাউন, কেবল লাগালেই active)

### ৩.৫ ক্লায়েন্ট এসেছে ✅

```
/ip dhcp-server lease print
10.5.51.254  00:5F:67:45:D9:F6  bound  server=dhcp5  host-name=TL-WR940N

/ip hotspot host print
10.5.51.254  server=hotspot8  DHCP=true  authorized=false  found-by=ARP
```

⇒ DHCP কাজ করছে, hotspot ওই ক্লায়েন্টকে intercept করেছে, এখন `authorized=false` — অর্থাৎ **login page দেখানোর অবস্থায় আছে**, লগইন করলেই authorized হবে।

### ৩.৬ SSTP + global access — অটুট ✅

```
/interface sstp-client monitor
status=connected  uptime=11h15m35s  AES256-CBC  local=192.168.89.1  remote=10.10.0.1

/ip service print   (active connection)
api  local=192.168.89.1  remote=10.10.0.1:55289  connection=true
ppp  local=192.168.0.116 remote=38.60.235.19:443 connection=true
```

⇒ **hub (`10.10.0.1`) এই মুহূর্তেই এই router-এর API-তে ঢুকে আছে** — global online ঠিক আছে, `bridge1` মুছার কোনো প্রভাব পড়েনি।

### ৩.৭ Portal ফাইল ✅

```
Bdnet/login.html   47,854 B     Bdnet/alogin.html  1,038 B
Bdnet/status.html   2,681 B     Bdnet/logout.html    731 B
Bdnet/error.html      886 B     Bdnet/md5.js       3,388 B
Bdnet/img/   logo.jpg, promo2.jpg, fastzone1-3.jpg  (৫টি)
```

---

## ৪. এখন যা বাকি — শুধু হাতে টেস্ট

কনফিগ দিক থেকে login page আসার সব শর্ত পূরণ: `proxy-status=running`, `html-directory=Bdnet` (ফাইল আছে), client DNS = `10.5.50.1`, redirect IP-ভিত্তিক, `http-pap` সক্রিয়।

**টেস্ট:** ফোন/ল্যাপটপ ether8-এ (TL-WR940N-এর LAN-এ) লাগিয়ে ব্রাউজার খুলুন → `http://10.5.50.1/login` আসবে।

### লক্ষণীয়

1. **TL-WR940N ডাবল-NAT** — ওই WiFi router-এর পেছনের সব ডিভাইস hotspot-এ **একটাই MAC** (`00:5F:67:45:D9:F6`) হিসেবে দেখাবে ⇒ পুরো WiFi-এর জন্য **একটাই লগইন**। প্রতিটি ডিভাইসের আলাদা লগইন দরকার হলে TL-WR940N-কে **AP/bridge মোডে** (LAN→LAN) চালান।
2. **ইউজার নেই** — `use-radius=false`, তাই `/ip hotspot user`-এ শুধু `admin` আছে (`default-trial` শুধু counter)। কাস্টমার অ্যাকাউন্ট বানাতে হবে, নাহলে কেউ ঢুকতে পারবে না।
3. **৭টি hotspot একই subnet** (`10.5.50.0/23`) — টেকনিক্যালি কাজ করবে, কিন্তু এক পোর্ট থেকে আরেক পোর্টে গেলে নতুন লগইন লাগবে। পরে চাইলে একটাই bridge (কেবল LAN-এর জন্য, hotspot সহ) বানিয়ে পরিষ্কার করা যাবে।
4. একই `masquerade 10.5.50.0/23` rule **৭ বার** — ক্ষতিকর নয়, ছোঁয়া হয়নি।

---

## ৫. Rollback (যদি কখনো ফেরাতে হয়)

```
/system backup load name=pre-bridge-remove-20261213
```
অথবা manual:
```
/ip hotspot profile set default dns-name=BD-NET.login hotspot-address=0.0.0.0 login-by=mac,http-pap
/interface bridge add name=bridge1 protocol-mode=rstp
/interface bridge port add bridge=bridge1 interface=ether2   ... ether3..ether10, sfp1
```
(backup restore সবচেয়ে নিরাপদ — একসাথে সব ফিরে যাবে)

---

## ৬. নিরাপত্তা (আগের মতোই ঝুঁকি)

- API user `123` / password অতি দুর্বল
- `www` (80), `winbox` (8291), `api` (8728), `ftp` (21), `telnet` (23), `ssh` (22) — সব `available-from=` **খালি** ⇒ ইন্টারনেট থেকে খোলা
- `/ip cloud`: `f6920f4d4b5f.sn.mynetname.net`, public `37.224.164.125`, "Router is behind a NAT"
- সুপারিশ: শক্ত password + `/ip service set ... address=10.10.0.0/24,192.168.0.0/24`

---

## ৭. নোট

- এই ফাইলে কোনো password নেই।
- `wifinet-10036` / `TNRVoice` — স্পর্শ করা হয়নি।
