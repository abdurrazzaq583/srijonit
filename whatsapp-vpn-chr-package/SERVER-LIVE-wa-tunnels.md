# লাইভ সার্ভারে WhatsApp টানেল — যা যা বসানো হয়েছে

**সার্ভার:** `vpn.torongo.app` / `38.60.235.19` — identity `Torongo-Core-VPN`, RouterOS 7.15.2 (CHR, license P1)
**কাজের তারিখ:** 2026-12-07
**নীতি:** শুধু নতুন অবজেক্ট যোগ করা হয়েছে। পুরোনো কোনো profile / secret / firewall rule / NAT কিছুই বদলানো বা মুছে ফেলা হয়নি।

---

## ১. নতুন যা যা তৈরি হয়েছে (verified)

| ধরন | নাম / আইডি | মান |
|---|---|---|
| IP Pool | `wa-tun-pool` | `10.20.0.10 - 10.20.0.250` |
| PPP Profile | `wa-tun-5m` | `rate-limit=5M/5M`, local `10.20.0.1`, DNS `1.1.1.1,8.8.8.8`, `only-one=yes` |
| PPP Profile | `wa-tun-10m` | `rate-limit=10M/10M`, বাকি সব একই |
| PPP Profile | `wa-tun-20m` | `rate-limit=20M/20M`, বাকি সব একই |
| PPP Profile | `wa-tun-30m` | `rate-limit=30M/30M`, বাকি সব একই |
| PPP Profile | `wa-tun-100m` | `rate-limit=100M/100M`, বাকি সব একই |
| PPP Secret | `wa-5m` | `service=sstp`, `profile=wa-tun-5m` |
| PPP Secret | `wa-10m` | `service=sstp`, `profile=wa-tun-10m` |
| PPP Secret | `wa-20m` | `service=sstp`, `profile=wa-tun-20m` |
| PPP Secret | `wa-30m` | `service=sstp`, `profile=wa-tun-30m` |
| PPP Secret | `albashirvpn` | `service=sstp`, `profile=wa-tun-100m` (Al Bashir, 100M) |
| Address list | `WA_DST` | 34টি Meta/WhatsApp (AS32934) IPv4 prefix |
| Firewall (forward) | `WA-TUN 1 established` … `WA-TUN 6 drop everything else` | আইডি `*18`–`*1D`, বিদ্যমান accept-all রুল `*E` এর **উপরে** |
| NAT (srcnat) | `WA-TUN NAT` | masquerade `src=10.20.0.0/24` → `out-interface=ether2` |

### Firewall অর্ডার (গুরুত্বপূর্ণ)
```
*18  accept  src 10.20.0.0/24  connection-state=established,related
*19  accept  src 10.20.0.0/24  protocol=icmp
*1A  accept  src 10.20.0.0/24  dst-address-list=WA_DST
*1B  accept  src 10.20.0.0/24  protocol=udp dst-port=53
*1C  accept  src 10.20.0.0/24  protocol=tcp dst-port=53
*1D  drop    src 10.20.0.0/24
*E   accept  (পুরোনো blanket rule — স্পর্শ করা হয়নি)
```
কারণ `*E` সব forward ট্রাফিক accept করে, তাই নতুন ৬টি রুল তার **আগে** বসানো হয়েছে। রুলগুলো শুধুই `10.20.0.0/24` ম্যাচ করে, তাই পুরোনো কাস্টমারদের (`10.10.0.0/16`, `172.16.30.0/24`) উপর কোনো প্রভাব নেই।

### রোলব্যাক ব্যাকআপ
সার্ভারের Files-এ রাখা হয়েছে:
- `pre-wa-tun-2026-12-07.backup` (binary)
- `pre-wa-tun-2026-12-07.rsc` (export)

---

## ২. কাস্টমারকে দেওয়ার তথ্য

| প্যাকেজ | Username | Server | Port | Profile | স্পিড |
|---|---|---|---|---|---|
| 5 Mbps | `wa-5m` | `vpn.torongo.app` | 443 | `wa-tun-5m` | 5M/5M |
| 10 Mbps | `wa-10m` | `vpn.torongo.app` | 443 | `wa-tun-10m` | 10M/10M |
| 20 Mbps | `wa-20m` | `vpn.torongo.app` | 443 | `wa-tun-20m` | 20M/20M |
| 30 Mbps | `wa-30m` | `vpn.torongo.app` | 443 | `wa-tun-30m` | 30M/30M |
| 100 Mbps | `albashirvpn` | `vpn.torongo.app` | 443 | `wa-tun-100m` | 100M/100M |

> পাসওয়ার্ড ইচ্ছাকৃতভাবে এই ফাইলে নেই (MEGA/GitHub-এ সিক্রেট রাখা নিষেধ)।
> পাসওয়ার্ড আছে এখানে: `C:\Users\HJ\AppData\Local\opencode-runtime\torongo-wa-tunnels\credentials.txt`

**সার্টিফিকেট:** SSTP সার্ভার `vpn-torongo-cert` ব্যবহার করে, যেটি private CA `ca-vpn` দিয়ে সাইন করা (`trusted=false`)।
তাই ক্লায়েন্টে হয় `ca-vpn` ইনস্টল করতে হবে, নাহলে certificate verification বন্ধ করতে হবে (`verify-server-certificate=no`)।

---

## ৩. MikroTik ক্লায়েন্টে কানেক্ট করার ধাপ

```rsc
# ৫ Mbps টানেল (নাম/পাসওয়ার্ড বসিয়ে নিন)
/interface/sstp-client/add name=wa5m connect-to=vpn.torongo.app:443 \
    user=wa-5m password=YOUR_PASSWORD \
    verify-server-certificate=no profile=default-encryption disabled=no

# ১০ Mbps টানেল
/interface/sstp-client/add name=wa10m connect-to=vpn.torongo.app:443 \
    user=wa-10m password=YOUR_PASSWORD \
    verify-server-certificate=no profile=default-encryption disabled=no

# ২০ / ৩০ Mbps টানেল — একইভাবে wa-20m / wa-30m ইউজার দিয়ে
/interface/sstp-client/add name=wa20m connect-to=vpn.torongo.app:443 \
    user=wa-20m password=YOUR_PASSWORD \
    verify-server-certificate=no profile=default-encryption disabled=no

/interface/sstp-client/add name=wa30m connect-to=vpn.torongo.app:443 \
    user=wa-30m password=YOUR_PASSWORD \
    verify-server-certificate=no profile=default-encryption disabled=no
```

এরপর শুধু WhatsApp ট্রাফিক এই ইন্টারফেসে পাঠাতে হবে (mangle + route + masquerade)।
রেডি স্ক্রিপ্ট: `10-client-sstp-packages.rsc` — সেখানে শুধু interface/user নাম আর IP বদলে নিন।

**Windows:** Settings → VPN → Add → SSTP → address `vpn.torongo.app`, username/password। সার্টিফিকেট ওয়ার্নিং এলে accept করুন।
**Android:** ওয়াইফাই সেটিংস → VPN → SSTP/IKEv2 ক্লায়েন্ট অ্যাপ (certificate trust বন্ধ রাখুন)।

### ৩.১ Al Bashir (100M) — এক পেস্ট স্ক্রিপ্ট

> **অবস্থা: ইতিমধ্যে বসানো ও যাচাই করা হয়েছে (2026-12-07)।**
> Al Bashir-এর রাউটার: `STC1-f977d25d…`, RouterOS **7.20.7** (ARM64)।
> নতুন ইন্টারফেস `wa-albashir` → `running=true`, `status=connected`,
> ক্লায়েন্ট IP `10.20.0.250` → সার্ভার `10.20.0.1`, ৩৪টা রুট active,
> সার্ভারে `/ppp/active/print`-এ `albashirvpn` দেখা যাচ্ছে।
> তার আগের `Torongo-VPN` (TorongoVPN-10156) টানেল **স্পর্শ করা হয়নি**।

`40-client-albashir-100m.rsc` ফাইলটা পুরোটা Al Bashir-এর MikroTik-এ
`Winbox → New Terminal`-এ পেস্ট করলেই কাজ শেষ (আবার পেস্ট করলেও ডুপ্লিকেট হবে না)। স্ক্রিপ্টটা নিজে:
- SSTP client `wa-albashir` বানায় (`albashirvpn` ইউজার, 100M profile)
- WhatsApp/Meta IP (`wa_dst_ab` লিস্ট) → টানেল রুট বসায়
- টানেলের জন্য NAT masquerade + MSS clamp দেয়
- firewall-এ `Drop other forward` রুলের **আগে** allow-রুল বসায়
- শুধু WhatsApp ট্রাফিক টানেল দিয়ে যাবে, বাকি সব লোকাল ISP দিয়ে চলবে

**RouterOS 7.20-এ দুটি জিনিস আলাদা (এই ফাইলে ঠিক করা আছে):**
1. `connect-to=vpn.torongo.app` আর `port=443` **আলাদা ফিল্ড** — `connect-to="host:443"` দিলে `bad address or dns name` এরর হয়।
2. API দিয়ে `remove ?comment=...` চলে না; টার্মিনালে `remove [find where comment="..."]` ঠিকই চলে।

রেডি ফাইল (রিয়েল পাসওয়ার্ড সহ, MEGA-র বাইরে):
`C:\Users\HJ\AppData\Local\opencode-runtime\torongo-wa-tunnels\albashir-client-100m-READY.rsc`

**যাচাইয়ের প্রমাণ (2026-12-07):**
```
/interface sstp-client monitor wa-albashir once
  status=connected  uptime=1m9s  local-address=10.20.0.250  remote-address=10.20.0.1

/ip route print where comment="wa-albashir"     → 34টা route, সব active=true
/ip firewall filter print where comment="wa-albashir allow"
  → packets বাড়ছে (allow-রুল "Drop other forward" এর আগে)
/ip firewall nat print where comment="wa-albashir"  → packets/bytes বাড়ছে
/ping 10.20.0.1 count=3                          → 0% loss (টানেলের ভেতর দিয়ে পিং OK)

(সার্ভারে) /ppp/active/print
  albashirvpn  address=10.20.0.250  caller-id=155.138.127.112  uptime বাড়ছে
```
> Meta-র IP-তে ICMP সাধারণত reply করে না, তাই `ping 157.240.x.x` timeout দেখাবে — এটা স্বাভাবিক, টানেলের সমস্যা নয়।
> ওই রাউটারে `tool fetch` device-mode দিয়ে বন্ধ, তাই fetch দিয়ে টেস্ট করা যায়নি।

---

## ৪. টেস্ট করার নিয়ম

1. ক্লায়েন্ট কানেক্ট করুন।
2. সার্ভারে চেক করুন:
   ```
   /ppp/active/print
   ```
   `wa-5m` বা `wa-10m` নামে সেশন এবং `10.20.0.x` অ্যাড্রেস দেখা যাবে।
3. WhatsApp এ মেসেজ/কল ট্রাই করুন → কাজ করবে।
4. ব্রাউজার দিয়ে `youtube.com` খুলুন → লোড হবে না (drop rule)।
5. স্পিড টেস্ট করুন `speedtest.net` দিয়ে — ৫ Mbps প্যাকেজে ~৫ Mbps এর বেশি যাবে না।

---

## ৫. সীমাবদ্ধতা (সৎভাবে জানানো দরকার)

1. **WhatsApp, Facebook, Instagram একই IP (Meta AS32934) শেয়ার করে।** তাই IP-ভিত্তিক রুলে FB/IG-ও চলবে। শুধু WhatsApp আলাদা করা IP দিয়ে সম্ভব নয় — এর জন্য L7/ডোমেইন ফিল্টার দরকার, যা স্কেলে নির্ভরযোগ্য নয়।
2. **WhatsApp Web** পুরোটা নাও লোড হতে পারে, কারণ `web.whatsapp.com`-এর কিছু asset অন্য CDN থেকে আসে। মোবাইল অ্যাপ ঠিকঠাক চলবে।
3. Meta নতুন IP যোগ করলে `WA_DST` আপডেট করতে হবে। ডুপ্লিকেট-সেফ আপডেটার: `00-meta-whatsapp-ips.rsc`।
4. সার্ভারের license **P1** — মোট throughput ১ Gbps পর্যন্ত, তাই ৫/১০/২০/৩০ Mbps প্যাকেজগুলো একসাথে চললেও সমস্যা নেই।

---

## ৬. সম্পূর্ণ রোলব্যাক (দরকার হলে)

```rsc
/ip/firewall/filter/remove [find where comment~"^WA-TUN "]
/ip/firewall/nat/remove    [find where comment="WA-TUN NAT"]
/ip/firewall/address-list/remove [find where list="WA_DST"]
/ppp/secret/remove  [find where name="wa-5m"]
/ppp/secret/remove  [find where name="wa-10m"]
/ppp/secret/remove  [find where name="wa-20m"]
/ppp/secret/remove  [find where name="wa-30m"]
/ppp/secret/remove  [find where name="albashirvpn"]
/ppp/profile/remove [find where name="wa-tun-5m"]
/ppp/profile/remove [find where name="wa-tun-10m"]
/ppp/profile/remove [find where name="wa-tun-20m"]
/ppp/profile/remove [find where name="wa-tun-30m"]
/ppp/profile/remove [find where name="wa-tun-100m"]
/ip/pool/remove     [find where name="wa-tun-pool"]
```

---

## ৭. নিরাপত্তা নোট (একবার দেখা দরকার)

এই CHR-এ ভেন্ডরের কিছু অটোমেশন স্ক্রিপ্ট চালু আছে যা বাইরের সার্ভার থেকে কনফিগ ডাউনলোড করে `/import` করে:

- `health-mon`, `cloud-sync`, `sync-check`, `task-pull` → `http://45.142.140.47/...cfg` ফেচ করে parse/run
- `nexus-agent2` → `https://185.194.177.148:9443` এ heartbeat/poll করে এবং রিমোট ধাপ এক্সিকিউট করে

অর্থাৎ বাইরে থেকে এই বক্সে কনফিগ পরিবর্তন আনা সম্ভব। এগুলো আপনার নিজের (বা প্রোভাইডারের) কিনা নিশ্চিত হয়ে নিন; না হলে এগুলো বন্ধ/মুছে ফেলা উচিত। এ কাজ আমি করিনি — আপনার অনুমতি ছাড়া পুরোনো কিছু বদলানো হয়নি।
