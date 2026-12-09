# 50006 — 50M Bandwidth Tunnel + Policy Routing (YouTube / Meta / Google) — APPLIED

- **Core VPN server:** `38.60.235.19` (API 8728) — `Torongo-Core-VPN`, CHR, RouterOS 7.15.2
- **Client router:** `vpn.torongo.app:50006` — RB1100AHx2, RouterOS 6.49.24
- **সময়:** 2026-12-10 02:57 (লোকাল)
- **অপশন:** C — YouTube/Meta/Google → 50M tunnel, বাকি সব → `P2P_Dhaka`
- **Backup (দুই রাউটারে):** `/system backup` = `before-bw50-20261210-0250.backup` + `/export` = `before-bw50-20261210-0250.rsc`

---

## ১. যা করা হয়েছে

### Hub (`38.60.235.19`)
| অবজেক্ট | মান |
|---|---|
| PPP profile `bw-50m` | `rate-limit=50M/50M`, dns 1.1.1.1/8.8.8.8, local 10.10.0.1, pool `torongo-vpn-pool`, `only-one=yes`, `change-tcp-mss=yes` |
| PPP secret `torongo50006-50m` | service `sstp`, profile `bw-50m`, remote `10.10.0.15` |
| NAT | `srcnat src=10.10.0.15 → masquerade` ("50006 50M tunnel NAT") |

### 50006
| অবজেক্ট | মান |
|---|---|
| SSTP client `bw50` | `connect-to=38.60.235.19:443`, user `torongo50006-50m`, `add-default-route=no`,keepalive 60s → **up, address 10.10.0.15/32** |
| Address list `YT-META-GOOGLE` | **৫৪টি** — ২০টি Google/YouTube range + ৩৪টি Meta/WhatsApp range (hub-এর `WA_DST` থেকে নেওয়া) |
| Mangle #7 (prerouting) | `src=10.5.50.0/24 dst-address-list=YT-META-GOOGLE → mark-routing bw50-tun`, passthrough=no |
| Mangle #8 (forward) | `src=10.5.50.0/24 dst-list → change-mss 1360` (tunnel MTU নিরাপদ) |
| Route | `0.0.0.0/0 gateway=bw50 routing-mark=bw50-tun distance=1` |

> hotspot `src=10.5.50.0/24 → masquerade` rule আগেই ছিল; `P2P_Dhaka` default route অপরিবর্তিত।

---

## ২. যাচাই (verification)

| টেস্ট | ফল |
|---|---|
| Tunnel up | `bw50` running=true, `10.10.0.15/32`, hub-এ session `torongo50006-50m` uptime বাড়ছে |
| Hub queue | `<sstp-torongo50006-50m>` = **50 000 000 / 50 000 000** |
| Hub route | `10.10.0.15/32` → sstp interface, active |
| Ping via tunnel | `1.1.1.1` → 5/5/5/5 ms (hub হয়ে) |
| Trace via tunnel | 10.10.0.1 → 38.60.235.1 → 10.64.x → 114.130.228.9 → 123.49.x → 180.211.200.3 → 1.1.1.1 |
| **Tunnel throughput** | **39.1 Mbps** (40 MB Cloudflare, 50M cap-এর নিচে) |
| Live traffic (৬০ সেকেন্ড) | marked: **949 packet / 324 KB**; tunnel rx **0.90 MB**, tx **0.23 MB** — মিলছে |
| Active user | 1 জন (10.5.50.85, login-by=mac) — rule-এ hit পড়ছে |
| CPU | 1–6% |

---

## ৩. সীমা — যা মেনে চলতে হবে

1. **সর্বোচ্চ ~৩৯–৪৫ Mbps** (hub uplink ≈ 47–51 Mbps, ১১টি branch-এর সাথে শেয়ার)।
2. **Facebook এখন ধীর:** 50006-এ ছিল ৮ ms, tunnel দিয়ে ৪৫ ms।
3. **BDIX এই tunnel দিয়ে যাবে না** — hub থেকে BDIX unreachable; BDIX লোকাল `P2P_Dhaka` দিয়েই যাবে (তাই ভাঙবে না, কারণ list-এ BDIX নেই)।
4. **YouTube:** লোকাল GGC/cache IP list-এ না থাকলে সেই ট্রাফিক tunnel-এ যাবে না — অর্থাৎ কিছু ইউজার লোকাল (দ্রুত) path-এই থাকবে। এটা ক্ষতিকর নয়।
5. শুধু **HTTPS/TCP + QUIC** ট্রাফিক প্রযোজ্য; DNS (8.8.8.8) tunnel-এ যায় না।

---

## ৪. Rollback (যেকোনো সময়, ২ মিনিট)

### শুধু policy routing বন্ধ (tunnel থাকবে, ইউজার আগের মতো `P2P_Dhaka` যাবে)
```
/ip firewall mangle remove [find comment~"C-bw50"]
/ip route remove [find comment="C-bw50: marked default via 50M tunnel"]
```

### পুরোটা বন্ধ (50006)
```
/interface sstp-client disable bw50
/ip firewall address-list remove [find list="YT-META-GOOGLE"]
```

### Hub
```
/ppp/secret remove [find name="torongo50006-50m"]
/ppp/profile remove [find name="bw-50m"]
/ip firewall nat remove [find comment="50006 50M tunnel NAT"]
```

### চরম অবস্থায়
`/system backup load name=before-bw50-20261210-0250.backup` (দুই রাউটারেই আছে)।

---

## ৫. মনিটরিং — পরের ২৪ ঘণ্টা

দেখতে হবে:
- `bw50` interface-এ **rx/tx** ও session uptime (drop হলে auto-reconnect হবে)
- mangle #7 counter বাড়ছে কি না
- ইউজার কমপ্লেইন: YouTube বাফার / Facebook ধীর / BDIX সাইট
- hub-এ CPU ও 50M queue-তে packet drop

**যদি YouTube/Facebook অভিজ্ঞতা খারাপ হয়** → উপরের "শুধু policy routing বন্ধ" কমান্ডটাই যথেষ্ট, সাথে সাথে আগের অবস্থায় ফিরবে।

---

## ৬. ভবিষ্যতে (চাইলে)

- **দ্বিতীয় tunnel** ("all bandwidth") একই পদ্ধতিতে — `bw-100m`/`bw-all` profile + আরেকটি secret।
- **BDIX/ALA** আলাদা লোকাল path-এ থাকবে; tunnel-এ দেওয়ার প্রশ্নই আসে না (hub থেকে পৌঁছায় না)।
- সঠিক "boost" চাইলে hub-এর uplink বাড়ানো (৫০ Mbps → ২০০+ Mbps) বা লোকাল ISP-র সাথে GGC/BDIX peering — এটাই আসল সমাধান।
