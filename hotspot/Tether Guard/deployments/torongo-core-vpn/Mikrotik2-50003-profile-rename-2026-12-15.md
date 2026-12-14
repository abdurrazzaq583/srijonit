# `50003` — PPPoE profile names changed to `5Mbps`, `10Mbps` …

Router: `vpn.torongo.app:50003` · RouterOS `6.49.24` · API user `admin` · clock `dec/15/2026` Asia/Dhaka।

User requested profile names exactly in the `5Mbps`, `10Mbps`, … format. Earlier names were `pppoe-5M`, `pppoe-10M`, …; those are now renamed.

## Backup
`before-profile-rename-50003-2026-12-15` → `/system/backup/save` taken before the rename.

## Rename map
| Old profile | New profile | Test user | Profile now |
|---|---|---|---|
| `pppoe-5M` | `5Mbps` | `Himel1` | `5Mbps` |
| `pppoe-10M` | `10Mbps` | `Himel2` | `10Mbps` |
| `pppoe-15M` | `15Mbps` | `Himel3` | `15Mbps` |
| `pppoe-20M` | `20Mbps` | `Himel4` | `20Mbps` |
| `pppoe-25M` | `25Mbps` | `Himel5` | `25Mbps` |
| `pppoe-30M` | `30Mbps` | — | `30Mbps` |
| `pppoe-40M` | `40Mbps` | — | `40Mbps` |
| `pppoe-50M` | `50Mbps` | — | `50Mbps` |

PPPoE server `default-profile` also changed from `pppoe-5M` to **`5Mbps`**.

## Verify
- ৮টি profile-এর নাম এখন ঠিক `5Mbps`, `10Mbps`, `15Mbps`, `20Mbps`, `25Mbps`, `30Mbps`, `40Mbps`, `50Mbps`।
- `Himel1`–`Himel5`-এর `profile` field স্বয়ংক্রিয়ভাবে নতুন নাম দেখাচ্ছে (profile internal ID-র মাধ্যমে reference টিকে আছে)।
- PPPoE server `default-profile=5Mbps`; `service-name=vlan102`, `interface=VLAN-102-PPPoE`, `invalid=true` (এখনো `ether4` link down) — unchanged।
- PCQ-র জন্য profile-এর `address-list=pppoe-5M-users` … `pppoe-50M-users` **অপরিবর্তিত রাখা হয়েছে** — তাই mangle mark (`pppoe-up-5M` ইত্যাদি) ও queue tree কাজ চালিয়ে যাবে। PCQ queue type/tree/mangle counters অপরিবর্তিত (১৬/১৬/১৬)।
- PPP active **খালি**; reboot হয়নি; pool/IP/NAT/SSTP/HotSpot/HS-TTL কিছু ছোঁয়নি।

## Rollback
```routeros
/system/backup/restore name=before-profile-rename-50003-2026-12-15
```
অথবা শুধু নাম ফিরিয়ে দিতে: `5Mbps` → `pppoe-5M`, … এবং server-এ `default-profile=pppoe-5M` সেট করুন।

## নোট
PCQ queue type/mark/address-list-এর নাম এখনো `5M`-format। শুধু **PPP profile-এর নাম** user-এর অনুরোধ অনুযায়ী `Mbps`-format করা হয়েছে। চাইলে PCQ-র ভেতরের নামগুলোও `5Mbps`-format-এ বদলে দেওয়া যাবে — কিন্তু সেটা শুধু naming, কাজের উপর কোনো প্রভাব নেই।
