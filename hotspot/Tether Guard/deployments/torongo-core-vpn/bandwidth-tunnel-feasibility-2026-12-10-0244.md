# Core VPN server-এ "Bandwidth Tunnel" তৈরি + 50006-এ fit — feasibility রিপোর্ট

- **Server:** `38.60.235.19` (API 8728 / Winbox 8291) — identity **`Torongo-Core-VPN`**, CHR KVM, RouterOS **7.15.2 stable**, 2 vCPU, 4 GB RAM, uptime 3d 6h
- **Client router:** `vpn.torongo.app:50006` — RB1100AHx2, RouterOS **6.49.24**, uptime 3h 50m
- **রিপোর্ট সময়:** 2026-12-10 02:44 (লোকাল)
- **অবস্থা:** শুধু **read-only** মাপা ও পড়া হয়েছে — **কোনো কনফিগ তৈরি/পরিবর্তন করা হয়নি**

> এক লাইনে: এই সার্ভারে tunnel বানানো **টেকনিক্যালি সহজ**, কিন্তু মাপা তথ্য বলছে এই tunnel দিয়ে 50006-এর ইউজারদের স্পিড **বাড়বে না — কমবে**। কারণ নিচে সংখ্যাসহ।

---

## ১. এই সার্ভারটি আসলে কী

| বিষয় | অবস্থা |
|---|---|
| ধরন | **VPN concentrator (CHR VM)** — bandwidth provider নয় |
| WAN | `ether2` = `38.60.235.19/24`, gw `38.60.235.1` (একটাই internet uplink) |
| ২য় interface | `ether1` = `172.16.1.33/24` (DHCP, internal/ISP network; default route নেই) |
| SSTP server | port **443**, 11টি branch **active**, 22টি secret |
| PPP profile | `torongo-vpn-profile` = **5M/5M**, `Middle East` = 10M/10M, `wa-tun-5m/10m/20m/30m/100m` |
| Simple queue | প্রতি branch tunnel-এ আলাদা (5M/10M/100M) |
| NAT | ৩৮টি+ dstnat (branch-গুলোর API/Winbox/Web), DDoS-diversion NAT (→ 185.194.177.148), WA-TUN NAT |
| Mangle | মাত্র ১টি rule (`add-dst-to-address-list`) → **কোনো policy-routing নেই** |
| CPU | 6% (মাপার সময় ১৫%) |

**অর্থাৎ:** এই বক্সটি ১১টি শাখা রাউটারকে একটি পাবলিক IP দিয়ে remote access দেয়। এর নিজের **একটাই uplink**।

---

## ২. 50006-এর সাথে এই সার্ভারের বর্তমান সম্পর্ক

- 50006-এ একটি **SSTP client** আছে: interface `TorongoVPN` → IP `10.10.0.7/32` (hub-এ নাম `Torongo10069`), profile **5M/5M**, hub-এ simple queue 5M/5M।
- এর একমাত্র কাজ: hub-এর `38.60.235.19:50006 / 60006 / 30006` → 50006-এর API / Winbox / Web-এ port-forward।
- 50006-এর **default route `P2P_Dhaka` (172.30.30.9)** — ইউজারদের ইন্টারনেট এই tunnel দিয়ে **যায় না**।
- অর্থাৎ tunnel-টি **ব্যবহারযোগ্য কিন্তু internet-এর জন্য ব্যবহৃত নয়**।

---

## ৩. মাপা স্পিড (একই সময়ে, দুই প্রান্তে)

### ৩.১ Hub (`38.60.235.19`) → internet

| টেস্ট | সময় | ডেটা | গতি |
|---|---|---|---|
| OVH 100MB (single stream) | 22.0s | 113 MB | **41.2 Mbps** |
| OVH 100MB (আবার) | 20.0s | 57 MB | 22.8 Mbps (ওঠানামা) |
| Cloudflare 50MB (single) | 9.0s | 57.5 MB | **51.0 Mbps** |
| **Cloudflare 4 × 30MB (parallel)** | 21.1s | 124.3 MB | **47.0 Mbps aggregate** |

> **উপসংহার: hub-এর মোট uplink ≈ 47–51 Mbps।** ৪টি parallel stream-এও ৪৭ Mbps-এর বেশি ওঠেনি — অর্থাৎ এটি hard ceiling, per-stream limit নয়।

### ৩.২ 50006 → internet (একই ফাইল/সার্ভার)

| টেস্ট | সময় | গতি |
|---|---|---|
| OVH 10MB | 4.1s | 17.2 Mbps |
| OVH 10MB | 4.1s | 20.2 Mbps |
| OVH 10MB | 4.1s | 18.7 Mbps |
| OVH 10MB | 4.1s | 13.7 Mbps |
| **Cloudflare 20MB** | 2.1s | **69.7 Mbps** |

> 50006-এর লিঙ্ক **~70 Mbps+** (OVH-র path খারাপ, Cloudflare-এ ভালো)। আগের ৪-stream টেস্টে ৮৫ Mbps-ও পাওয়া গেছে।

### ৩.৩ পথ ও লেটেন্সি (সবচেয়ে গুরুত্বপূর্ণ)

| গন্তব্য | 50006 থেকে | Hub থেকে |
|---|---|---|
| `www.youtube.com` (Google edge) | **25.7 ms** | 22.8 ms → তারপর 58.8 ms (দুই ধাপ) |
| `www.facebook.com` (Meta edge) | **8.1–8.7 ms** (157.240.93.150 / 129.134.41.60) | 8.2 ms → 39.7 ms → 45.5 ms (129.134.51.4) |
| `bdix.net` | **ping 4/4 OK** | **ping 0/4 — পৌঁছায়ই না** (trace 123.49.13.89-এ শেষ) |

- 50006 → Facebook **৮ ms** = লোকাল Meta peering/cache থেকে সেবা পাচ্ছে (খুব ভালো)।
- Hub → Facebook **৪৫ ms** = বিদেশি ট্রানজিট ঘুরে যাচ্ছে।
- **BDIX: hub থেকে একেবারেই unreachable** → BDIX ট্রাফিক tunnel-এ দিলে BDIX **বন্ধ** হয়ে যাবে।

---

## ৪. তাই "tunnel দিয়ে স্পিড boost" কেন হবে না

1. **পাইপ ছোট:** hub-এর মোট ~50 Mbps; 50006-এর নিজের লিঙ্ক ~70–85 Mbps। টানেল করলে সব ইউজার মিলে **সর্বোচ্চ ~45 Mbps** (tunnel overhead বাদে) — অর্থাৎ **গতি কমবে**।
2. **ভাগাভাগি:** hub-এর 50 Mbps এখন ১১টি branch টানেলের সাথে শেয়ার করা। 50006-কে 50M profile দিলে বাকিরা ক্ষুধার্ত হবে।
3. **Facebook:** 50006-এ ৮ ms → tunnel দিয়ে ৪৫ ms। **৫ গুণ খারাপ**।
4. **YouTube/GGC:** 50006 ইতিমধ্যে ২৫ ms-এ Google edge পাচ্ছে (স্থানীয় cache/peering)। Tunnel সেই cache **bypass** করাবে → সম্ভবত ধীর।
5. **BDIX / ALA:** hub থেকে BDIX-তেই পৌঁছায় না। BDIX/লোকাল কনটেন্ট শুধু লোকাল ISP peering দিয়েই আসে — কোনো VPN tunnel দিয়ে নয়।

> অর্থাৎ আপনি যে তিনটি জিনিস বেশি চান — YouTube, Facebook, BDIX — তিনটিই **এখন লোকালি সবচেয়ে ভালো** পাওয়া যাচ্ছে। Tunnel শুধু নষ্ট করবে।

---

## ৫. তবু যা করা যায় (৩টি অপশন)

### A. (সুপারিশ) Tunnel বানাব না — আসল bottleneck ঠিক করি
- 50006-এর peak-hour (20:00–23:00) WAN utilization মনিটর, per-user queue fairness (PCQ), DNS, এবং ISP uplink-এ সন্ধ্যার congestion যাচাই।
- ইউজার-প্রতি queue এখন `20M/20M`; ৩৯০ ইউজার একসাথে নামালে upstream-ই সীমা — সেখানে PCQ/rate tuning দরকার।

### B. শুধু টানেল-প্লাম্বিং বানাই, ইউজার ট্রাফিক ঘুরাব না (নিরাপদ, ০ প্রভাব)
- Hub-এ নতুন profile `bw-50m` (rate-limit `50M/50M`) + secret `torongo50006-50m` (10.10.0.15)।
- 50006-এ দ্বিতীয় SSTP client (`bw50`) — **কোনো mangle/routing change নয়**।
- এরপর peak-hour-এ দুই পথে একই ফাইল টেস্ট → সংখ্যা দেখে সিদ্ধান্ত।
- **প্রভাব:** ইউজারদের কিছুই বদলাবে না। শুধু একটা idle tunnel দাঁড়াবে।

### C. পূর্ণ policy-routing (যা আপনি চেয়েছেন) — **সুপারিশ করছি না**
- Hub: `50M/50M` profile + `masquerade` for tunnel subnet + DNS।
- 50006 (ROS 6.49): mangle-এ YouTube/Meta/Google address-list → `new-routing-mark=bw50`, আলাদা routing table, default route tunnel-এ; বাকি সব `P2P_Dhaka`।
- **ফল:** YouTube/Facebook ধীর হবে (~45M shared, FB ৪৫ ms), BDIX ভাঙবে, আর 50006-এর ফেইলওভারও দুর্বল হবে।

---

## ৬. যদি সত্যিই tunnel চান — কনফিগ স্কেচ

```rsc
# ===== HUB (38.60.235.19, ROS 7.15.2) =====
/ppp profile add name=bw-50m rate-limit=50M/50M dns-server=1.1.1.1,8.8.8.8 \
    local-address=10.10.0.1 remote-address=torongo-vpn-pool only-one=yes change-tcp-mss=yes
/ppp secret add name=torongo50006-50m password=<strong> service=sstp \
    profile=bw-50m remote-address=10.10.0.15 comment="50006 50M tunnel"
/ip firewall nat add chain=srcnat src-address=10.10.0.15/32 action=masquerade \
    comment="50006 50M tunnel NAT"

# ===== 50006 (ROS 6.49.24) =====
/interface sstp-client add name=bw50 connect-to=38.60.235.19:443 \
    user=torongo50006-50m password=<strong> profile=default \
    add-default-route=no dial-on-demand=no authentication=pap,chap,mschap2
/ip route add dst-address=0.0.0.0/0 gateway=bw50 routing-mark=bw50 distance=1
# mangle (উদাহরণ):
/ip firewall mangle add chain=prerouting src-address=10.5.50.0/24 \
    dst-address-list=YT-META-GOOGLE action=mark-routing new-routing-mark=bw50 passthrough=no
```

> মনে রাখতে হবে: `50M` profile মানে **সর্বোচ্চ ৫০ Mbps cap**, "৫০ Mbps বেশি" নয়।

---

## ৭. সিদ্ধান্ত দরকার

1. **A** — tunnel না বানিয়ে peak-hour bottleneck বিশ্লেষণ (সুপারিশ)
2. **B** — শুধু নিরাপদ tunnel বানিয়ে peak-hour তুলনা, পরে সিদ্ধান্ত
3. **C** — পূর্ণ policy-routing (আমার পরামর্শের বিরুদ্ধে; চাইলে করব)

কোনো কনফিগ এখনো বদলানো হয়নি। A/B/C যেটা বলবেন — backup নিয়ে ধাপে ধাপে করব।

> টীকা: "ALA" বলতে কী বোঝানো হয়েছে নিশ্চিত নই (Alibaba? কোনো লোকাল ISP/peer?) — জানালে সেই path-ও আলাদাভাবে যাচাই করব।
