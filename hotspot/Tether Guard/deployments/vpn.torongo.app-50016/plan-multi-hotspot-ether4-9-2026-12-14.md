# পরিকল্পনা: ether4–ether9 — প্রতিটি পোর্টে আলাদা Hotspot server

- **তারিখ:** ২০২৬-১২-১৪ · RB4011iGS+ · ROS **7.20.8 (long-term)** · `vpn.torongo.app:50016`
- **সিদ্ধান্ত (ব্যবহারকারী):** ether4,5,6,7,8,9 — প্রতিটিতে আলাদা subnet + DHCP + pool + NAT, সবগুলোতে `profile=default` ও একই RADIUS
- **অবস্থা:** 📋 **পরিকল্পনা — এখনো apply করা হয়নি**
- এই ফাইলে কোনো key/password নেই

---

## ১. এখনকার বাস্তব অবস্থা (লাইভ)

| আইটেম | ডেটা |
|---|---|
| Bridge | **০টি** |
| `hotspot1` | `interface=ether3`, `profile=default`, `proxy-status=running` |
| address | `10.5.50.1/23` @ ether3 |
| DHCP | `dhcp1` → ether3, pool `hs-pool-4` (`10.5.50.2–10.5.51.254`, 509 IP, used 4), lease 3d, `use-radius=no` |
| NAT | `*1 masquerade src-address=10.5.50.0/23` (3808 pkt), `*13 masquerade out-interface=wg-torongo` |
| hotspot user | শুধু `admin` (profile default) — আসল ইউজার RADIUS-এ |
| ip-binding / walled-garden | খালি |
| `ether4–ether9` | সব `running=false` (কেবল নেই), `arp=enabled` |
| `ether10` | `poe-out=auto-on` (PoE AP চলবে) — এই প্ল্যানে **নেই** |
| switch chip | `ether1–5`=switch1 · `ether6–10`=switch2 |
| filter | শুধু ১টি কাস্টম: `Allow Torongo RADIUS PoD` (udp 4799) + HS-TTL drop (`*16`)। বাকি সব hotspot-এর dynamic |

**মনে রাখুন:** ether3-এর `10.5.50.0/23` = `10.5.50.0–10.5.51.255`। তাই নতুন subnet `10.5.52.0` থেকেই শুরু।

---

## ২. ডিজাইন (৬টি পোর্ট)

| পোর্ট | Subnet | Gateway (IP) | Pool | DHCP server | Hotspot server | NAT rule |
|---|---|---|---|---|---|---|
| ether4 | 10.5.52.0/24 | 10.5.52.1 | `hs4-pool` .2–.254 | `hs4-dhcp` | `hs-ether4` | `masq 10.5.52.0/24` |
| ether5 | 10.5.53.0/24 | 10.5.53.1 | `hs5-pool` .2–.254 | `hs5-dhcp` | `hs-ether5` | `masq 10.5.53.0/24` |
| ether6 | 10.5.54.0/24 | 10.5.54.1 | `hs6-pool` .2–.254 | `hs6-dhcp` | `hs-ether6` | `masq 10.5.54.0/24` |
| ether7 | 10.5.55.0/24 | 10.5.55.1 | `hs7-pool` .2–.254 | `hs7-dhcp` | `hs-ether7` | `masq 10.5.55.0/24` |
| ether8 | 10.5.56.0/24 | 10.5.56.1 | `hs8-pool` .2–.254 | `hs8-dhcp` | `hs-ether8` | `masq 10.5.56.0/24` |
| ether9 | 10.5.57.0/24 | 10.5.57.1 | `hs9-pool` .2–.254 | `hs9-dhcp` | `hs-ether9` | `masq 10.5.57.0/24` |

প্রতি পোর্টে ২৫৪টি IP — একটি পোর্টে ৫–৬টি ছোট সুইচ লাগালেও যথেষ্ট।

**RADIUS:** নতুন সার্ভারগুলোও `profile=default` ব্যবহার করবে ⇒ `use-radius=yes`, `radius-accounting=yes`, `nas-port-type=wireless-802.11`, একই NAS ⇒ RADIUS প্যানেলে **কোনো পরিবর্তন লাগবে না**।

**HS-TTL guard:** mangle `hs-tether` + forward drop `*16` interface-নিরপেক্ষ ⇒ নতুন ৬টি পোর্টে **স্বয়ংক্রিয়ভাবে কাজ করবে**, কিছু বদলাতে হবে না।

---

## ৩. apply করার ধাপ (additive only — ether3/hotspot1 স্পর্শ হবে না)

### ধাপ ০ — backup
```rsc
/system backup save name=before-multi-hotspot
/export file=before-multi-hotspot
```

### ধাপ ১ — IP + Pool + DHCP network + DHCP server (প্রতি পোর্টে একবার)
```rsc
/ip address add address=10.5.52.1/24 interface=ether4 comment="hotspot port 4"
/ip pool add name=hs4-pool ranges=10.5.52.2-10.5.52.254
/ip dhcp-server network add address=10.5.52.0/24 gateway=10.5.52.1 comment="hotspot port 4"
/ip dhcp-server add name=hs4-dhcp interface=ether4 address-pool=hs4-pool lease-time=3d disabled=no

/ip address add address=10.5.53.1/24 interface=ether5 comment="hotspot port 5"
/ip pool add name=hs5-pool ranges=10.5.53.2-10.5.53.254
/ip dhcp-server network add address=10.5.53.0/24 gateway=10.5.53.1 comment="hotspot port 5"
/ip dhcp-server add name=hs5-dhcp interface=ether5 address-pool=hs5-pool lease-time=3d disabled=no

/ip address add address=10.5.54.1/24 interface=ether6 comment="hotspot port 6"
/ip pool add name=hs6-pool ranges=10.5.54.2-10.5.54.254
/ip dhcp-server network add address=10.5.54.0/24 gateway=10.5.54.1 comment="hotspot port 6"
/ip dhcp-server add name=hs6-dhcp interface=ether6 address-pool=hs6-pool lease-time=3d disabled=no

/ip address add address=10.5.55.1/24 interface=ether7 comment="hotspot port 7"
/ip pool add name=hs7-pool ranges=10.5.55.2-10.5.55.254
/ip dhcp-server network add address=10.5.55.0/24 gateway=10.5.55.1 comment="hotspot port 7"
/ip dhcp-server add name=hs7-dhcp interface=ether7 address-pool=hs7-pool lease-time=3d disabled=no

/ip address add address=10.5.56.1/24 interface=ether8 comment="hotspot port 8"
/ip pool add name=hs8-pool ranges=10.5.56.2-10.5.56.254
/ip dhcp-server network add address=10.5.56.0/24 gateway=10.5.56.1 comment="hotspot port 8"
/ip dhcp-server add name=hs8-dhcp interface=ether8 address-pool=hs8-pool lease-time=3d disabled=no

/ip address add address=10.5.57.1/24 interface=ether9 comment="hotspot port 9"
/ip pool add name=hs9-pool ranges=10.5.57.2-10.5.57.254
/ip dhcp-server network add address=10.5.57.0/24 gateway=10.5.57.1 comment="hotspot port 9"
/ip dhcp-server add name=hs9-dhcp interface=ether9 address-pool=hs9-pool lease-time=3d disabled=no
```

### ধাপ ২ — Hotspot server
```rsc
/ip hotspot add name=hs-ether4 interface=ether4 profile=default addresses-per-mac=20 idle-timeout=30m keepalive-timeout=5m
/ip hotspot add name=hs-ether5 interface=ether5 profile=default addresses-per-mac=20 idle-timeout=30m keepalive-timeout=5m
/ip hotspot add name=hs-ether6 interface=ether6 profile=default addresses-per-mac=20 idle-timeout=30m keepalive-timeout=5m
/ip hotspot add name=hs-ether7 interface=ether7 profile=default addresses-per-mac=20 idle-timeout=30m keepalive-timeout=5m
/ip hotspot add name=hs-ether8 interface=ether8 profile=default addresses-per-mac=20 idle-timeout=30m keepalive-timeout=5m
/ip hotspot add name=hs-ether9 interface=ether9 profile=default addresses-per-mac=20 idle-timeout=30m keepalive-timeout=5m
```

### ধাপ ৩ — NAT (এই ধাপ বাদ পড়লে নতুন পোর্টে "কানেক্টেড কিন্তু ইন্টারনেট নেই" হবে)
```rsc
/ip firewall nat add chain=srcnat action=masquerade src-address=10.5.52.0/24 comment="masquerade hotspot port4"
/ip firewall nat add chain=srcnat action=masquerade src-address=10.5.53.0/24 comment="masquerade hotspot port5"
/ip firewall nat add chain=srcnat action=masquerade src-address=10.5.54.0/24 comment="masquerade hotspot port6"
/ip firewall nat add chain=srcnat action=masquerade src-address=10.5.55.0/24 comment="masquerade hotspot port7"
/ip firewall nat add chain=srcnat action=masquerade src-address=10.5.56.0/24 comment="masquerade hotspot port8"
/ip firewall nat add chain=srcnat action=masquerade src-address=10.5.57.0/24 comment="masquerade hotspot port9"
```

### ধাপ ৪ — সেভ ও verify
```rsc
/system backup save name=post-multi-hotspot
/export file=post-multi-hotspot
/ip hotspot print
/ip dhcp-server print
/ip address print
/ip firewall nat print
```

**উল্লেখ্য:** কোনো reboot নেই; ether3-এর `hotspot1`, `10.5.50.1/23`, `dhcp1`, NAT `*1` — কিছুই বদলাবে না, তাই চলমান সেশন (`10.5.51.253`) অটুট থাকবে।

---

## ৪. verify চেকলিস্ট (প্রতি পোর্টে)

| চেক | প্রত্যাশিত |
|---|---|
| `/ip hotspot print` | ৭টি সার্ভার, `proxy-status=running`, `invalid=false` |
| `/ip dhcp-server print` | `hs4-dhcp`…`hs9-dhcp`, `disabled=false` |
| `/ip address print` | ৬টি নতুন `/24`, `invalid=false` |
| `/ip route print` | ৬টি নতুন connected route `active=true` |
| `/ip firewall nat print` | ৬টি নতুন masquerade, `invalid=false` |
| কেবল লাগিয়ে টেস্ট | ক্লায়েন্ট DHCP পাবে `10.5.5X.x`, ব্রাউজারে `SKYNET.login` পেজ |
| লগইন | RADIUS ইউজার দিয়ে, তারপর `/ip hotspot active print`-এ নতুন সার্ভার দেখাবে |
| TTL guard | `/ip firewall filter print stats` — `hs-tether` mark ও drop নতুন পোর্টেও বাড়বে |
| SSTP রিলে | `/tool ping 38.60.235.19` → 0% loss |

---

## ৫. ঝুঁকি ও করণীয় (গুরুত্বপূর্ণ)

1. **RADIUS `Simultaneous-Use=1`:** ব্যবহারকারী ether3 থেকে কেবল খুলে ether4-তে লাগালে পুরোনো সেশন `idle-timeout=30m` পর্যন্ত জমা থাকতে পারে ⇒ নতুন লগইনে `Device limit (1) reached` আসতে পারে। সমাধান: `keepalive-timeout=5m` (৫ মিনিট অপেক্ষা) বা RADIUS প্যানেল থেকে PoD, বা লোকাল `admin` দিয়ে জরুরি লগইন। একাধিক পোর্ট একসাথে ব্যবহার করলে RADIUS-এ `Simultaneous-Use` বাড়াতে হবে।
2. **NAT বাদ পড়া = সবচেয়ে সাধারণ ভুল।** ধাপ ৩ প্রতিটি subnet-এর জন্য বাধ্যতামূলক (RADIUS accounting ঠিক থাকলেও ইন্টারনেট আসবে না)।
3. **`ip-of-dns-name`:** প্রতি সার্ভারে স্বয়ংক্রিয়ভাবে ওই ইন্টারফেসের IP হবে (`10.5.5X.1`) — আলাদা করে দিতে হবে না, তবে যাচাই করুন।
4. **CPU:** hotspot ট্রাফিক সবসময় slow-path (fasttrack inactive, কারণ HS-TTL mangle)। ৬টি আলাদা সার্ভার CPU বাড়ায় সামান্য; একসাথে ৭টি পোর্টে ভারী ডাউনলোড হলে RB4011-এর ৪-কোর ARM-এ ~৬০–৭০% CPU দেখা যেতে পারে।
5. **DHCP `use-radius=no`** রাখা হয়েছে (ether3-এর মতোই) — billing RADIUS hotspot-এ হয়, DHCP-তে নয়। ভুল করে `yes` করলে লিজ কাজ নাও করতে পারে।
6. **`store-leases-disk=5m`** global — একই থাকবে, নতুন লিজও সেভ হবে।
7. **পোর্ট-আইসোলেশন:** আলাদা subnet মানে এক পোর্টের ক্লায়েন্ট আরেক পোর্টের ক্লায়েন্টকে ping করতে পারবে না; তবে **একই subnet-এর ভেতরে** hotspot client-to-client ব্লক করে না। সম্পূর্ণ আলাদা রাখতে `/ip hotspot profile default`-এ `split-user-domain` বা firewall `forward` drop (in-interface=etherX out-interface=etherX) লাগবে — চাইলে পরের ধাপে।
8. **per-port স্পিড প্যাকেজ:** `/ip hotspot set hs-ether4 profile=<আলাদা profile>` দিয়ে প্রতি পোর্টে আলাদা profile/rate-limit দেওয়া যায় (RADIUS attribute থাকলে সেটাই প্রাধান্য পাবে)।
9. **ether10** (`poe-out=auto-on`) এই প্ল্যানে বাদ — চাইলে পরে ৭ম সার্ভার হিসেবে যোগ করা যাবে।
10. **পুরোনো মৃত entry:** `/ip address`-এ `10.20.0.2/32 → interface=*10 (invalid=true)` এখনো আছে — চাইলে আলাদা অনুমোদনে সরানো যাবে।

---

## ৬. রোলব্যাক (কোনো reboot ছাড়া)

```rsc
/ip hotspot remove [find where name~"hs-ether"]
/ip firewall nat remove [find where comment~"masquerade hotspot port"]
/ip address remove [find where comment~"hotspot port"]
/ip dhcp-server remove [find where name~"hs[4-9]-dhcp"]
/ip dhcp-server network remove [find where comment~"hotspot port"]
/ip pool remove [find where name~"hs[4-9]-pool"]
```
(সবই `hotspot1`/ether3 স্পর্শ না করে, তাই বিদ্যমান নেটওয়ার্ক অটুট থাকবে।)

---

*সোর্স: লাইভ API `vpn.torongo.app:50016` — `/ip hotspot print`, `/ip hotspot profile print`, `/ip dhcp-server print`, `/ip pool print`, `/ip address print`, `/ip route print`, `/ip firewall nat print`, `/ip firewall filter print`, `/interface ethernet print`, `/interface wireguard print`।*
