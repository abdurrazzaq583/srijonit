# `50015` (Mikroitk1) — Tether Guard (HS-TTL) deployed

Router: `vpn.torongo.app:50015` · identity `Mikroitk1-5864758e-514b-4b63-9acd-bd90bbd20b2b` · RouterOS **`7.25.3`** · RB2011UiAS · clock `2026-12-14 23:08` Asia/Riyadh · API user `123`।

Workflow: **read-only report → backup → apply → verify**. শুধু HotSpot; PPPoE zero-change।

## ১. Step 1 (read-only) — findings
- HotSpot server ৭টি: `hotspot4`–`hotspot10` → `ether4`–`ether10` (সব enabled)।
- HS-TTL কিছুই ছিল না: mangle **0 rule**, `HS-TTL-HOTSPOT` list নেই, `HS-TTL-BLOCKED` খালি, কোনো `HS-TTL:` comment নেই।
- PPPoE server নেই; PPP secret শুধু `vpn` (`service=any`); PPP active খালি → zero-change trivially নিশ্চিত।
- IPv6: `disable-ipv6=false`, forwarding on, কিন্তু শুধু `::1` + link-local address — **global IPv6 prefix নেই** → IPv6 rule যোগ করা হয়নি, IPv6 disable করা হয়নি।

## ২. Backup
`before-ttlguard` (`/system backup save`) — পরিবর্তনের আগে নেওয়া হয়েছে।

## ৩. Apply (ROS 7 pattern — mangle prerouting accept/drop)
- Interface list **`HS-TTL-HOTSPOT`** তৈরি করে ৭টি member: `ether4`–`ether10` (সব `disabled=false`)।
- ৬টি mangle rule, সব `in-interface-list=HS-TTL-HOTSPOT`, comment prefix `HS-TTL:`:

| # | ID | Chain | Action | Match | Comment |
|---|---|---|---|---|---|
| 1 | `*1` | prerouting | accept | `udp dst-port=67,68` | `HS-TTL: DHCP allow` |
| 2 | `*2` | prerouting | accept | `ttl=equal:64` | `HS-TTL: ttl64 allow` |
| 3 | `*3` | prerouting | accept | `ttl=equal:128` | `HS-TTL: ttl128 allow` |
| 4 | `*4` | prerouting | accept | `ttl=equal:1` | `HS-TTL: ttl1 allow` |
| 5 | `*5` | prerouting | accept | `ttl=equal:255` | `HS-TTL: ttl255 allow` |
| 6 | `*6` | prerouting | **drop** | (বাকি সব IPv4) | `HS-TTL: DROP tethered` |

Apply run: `FAILED_JOBS=0 TOTAL_JOBS=25` (backup + list + members + rules + verification)। Reboot হয়নি।

## ৪. Verify
- Rule `*2` (`ttl64`) ইতিমধ্যে **22 packets / 7,765 bytes** — সাধারণ ক্লায়েন্ট ট্রাফিক accept হচ্ছে।
- Drop rule `*6`: **0 packets** — কোনো tethered TTL এখনো ধরা পড়েনি; `HS-TTL-BLOCKED` **খালি** (ROS 7-এ address-list ব্যবহৃত হয় না)।
- HotSpot servers, DHCP, RADIUS clients, `radius incoming` অপরিবর্তিত; SSTP `Torongo-VPN` **`running=true`**; API এখনো tunnel (`10.10.0.1`) দিয়ে চলছে।
- PPPoE server/secret/active — **অপরিবর্তিত** (কিছুই ছিল না)।
- আগের active session `B2:25:01:46:65:F3` apply-র আগেই `23:03:45`-এ `logged out: admin reset` হয়েছে; আমাদের drop counter 0 — কোনো session আমরা কাটিনি।

## ৫. Rollback (প্রয়োজনে)
```routeros
/ip/firewall/mangle/remove [find where comment~"HS-TTL:"]
/interface/list/member/remove [find where list="HS-TTL-HOTSPOT"]
/interface/list/remove [find where name="HS-TTL-HOTSPOT"]
/ip/firewall/address-list/remove [find where list="HS-TTL-BLOCKED"]
```
অথবা পুরো backup restore: `/system backup/restore name=before-ttlguard`।

## ৬. সতর্কতা
TTL-ভিত্তিক এটি **deterrent** — TTL modification tool দিয়ে bypass করা যায়। IPv6 global prefix যোগ হলে আলাদা IPv6 HS-TTL rule লাগবে।
