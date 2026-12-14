# `50013` (AlBashir) — HS-TTL আংশিক অবস্থা সম্পূর্ণ করা হয়েছে

Router: `vpn.torongo.app:50013` · identity `STC1-f977d25d-9690-4a01-a852-a241120a08e0` · RouterOS `7.20.7 (long-term)` · clock `2026-12-14 23:10` Asia/Riyadh · API user `albashir`।

## ১. Read-only চেক — কী পাওয়া গেল
- `HS-TTL-HOTSPOT` interface list **আছে**: member `ether3`, `ether4`, `ether5`, `ether6` (সব enabled)।
- Mangle-এ `HS-TTL-CHECK` chain-এর ৬টি rule **আছে** (DHCP/TTL 64/128/1/255 return + `HS-TTL-BLOCKED`-এ 1m mark) — কিন্তু **counter সব 0**।
- **না ছিল:** prerouting-এ `HS-TTL: check` jump rule, আর forward chain-এ `HS-TTL: DROP tethered` drop rule। অর্থাৎ guard **নামে ছিল, কাজ করছিল না** (false sense of security)।
- `HS-TTL-BLOCKED` address-list খালি; কোনো PPPoE server/secret/active নেই; IPv6-এ শুধু loopback + link-local (global prefix নেই)।
- একই router-এ আগের WAN fix rule `*38` (`HS-TTL-HOTSPOT → WAN` accept, `Drop other forward`-এর আগে) অটুট।

## ২. Backup
`before-ttlguard-50013-2026-12-15` — পরিবর্তনের আগে।

## ৩. Apply — শুধু ২টি additive rule (কোনো deletion/edit নেই)
| # | ID | পরিবর্তন |
|---|---|---|
| 1 | `*C` | `/ip/firewall/mangle/add chain=prerouting action=jump jump-target=HS-TTL-CHECK in-interface-list=HS-TTL-HOTSPOT comment="HS-TTL: check"` |
| 2 | `*3A` | `/ip/firewall/filter/add chain=forward action=drop in-interface-list=HS-TTL-HOTSPOT src-address-list=HS-TTL-BLOCKED place-before=*38 comment="HS-TTL: DROP tethered"` |

Drop rule-*38-এর **আগে** বসানো হয়েছে, নাহলে WAN accept আগে মিলে tethered traffic বের হয়ে যেত।

Apply run: `FAILED_JOBS=0 TOTAL_JOBS=13`। Reboot হয়নি।

## ৪. Verify (`23:10:05`)
| Rule | Counter |
|---|---|
| `*C` `HS-TTL: check` (jump) | **66 → 1,098 packets / 354,808 bytes** |
| `*5` allow DHCP | 3 packets |
| `*6` allow TTL 64 | **1,066 packets / 351,555 bytes** |
| `*8` allow TTL 1 | 28 packets |
| `*9` allow TTL 255 | 1 packet |
| `*A` mark tethered | **0 packets** |
| `HS-TTL-BLOCKED` | **খালি** |
| `*3A` DROP tethered | **0 packets** |

অর্থাৎ স্বাভাবিক (TTL 64/1/255) ক্লায়েন্টের ট্রাফিক accept হচ্ছে, কোনো tethered TTL এখনো ধরা পড়েনি। ১১টি active HotSpot session (radius=true) ও তাদের traffic counters বৃদ্ধি পাচ্ছে — কোনো session ব্যাহত হয়নি।

`Torongo-VPN` SSTP **`running=true`**, API tunnel (`10.10.0.14 ↔ 10.10.0.1`) চলছে, `*38` WAN fix **7.2 MB / 22,284 packets**, PPPoE/bridge-lan/RADIUS/NAT/DHCP অপরিবর্তিত।

## ৫. Rollback
```routeros
/ip/firewall/filter/remove [find where comment="HS-TTL: DROP tethered"]
/ip/firewall/mangle/remove [find where comment="HS-TTL: check"]
```
অথবা `/system backup/restore name=before-ttlguard-50013-2026-12-15`।

## ৬. নোট
- পুরনো `HS-TTL-CHECK` chain rules ও interface list অপরিবর্তিত রাখা হয়েছে — শুধু তাদের connective pieces যোগ করা হয়েছে।
- TTL guard একটি **deterrent**; TTL modification tool দিয়ে bypass সম্ভব। IPv6 global prefix যোগ হলে আলাদা rule লাগবে।
