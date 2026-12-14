# `50003` (Mikrotik2_New) — PCQ fairness over PPPoE VLAN 102

Router: `vpn.torongo.app:50003` · identity `Mikrotik2_New-764e67f3-a627-40e1-bcf2-3dff638e5e5f` · RouterOS **`6.49.24 (long-term)`** · clock `dec/15/2026` Asia/Dhaka · API user `admin`।

Workflow: **read-only → backup → apply → verify**. PPPoE server/pool/profiles/users unchanged except rate control; HotSpot/HS-TTL/SSTP/WAN NAT untouched.

> **Update (same day):** PPP profile names are now `5Mbps` … `50Mbps` instead of `pppoe-5M` … `pppoe-50M`. PCQ `address-list`, mangle packet-marks and queue-tree names remain in the `5M` format and are unchanged. See `Mikrotik2-50003-profile-rename-2026-12-15.md`.

## ১. Read-only baseline
- ৮টি PPP profile-এ `rate-limit=<speed>M/<speed>M` ছিল; `address-list` খালি; PPP active **খালি**।
- Queue type-এ কোনো custom PCQ type ছিল না; queue tree **খালি**; simple queue-তে শুধু dynamic `hs-<hotspot>` (VLAN-55-Hotspot) আছে।
- Mangle-এ আগের `HS-TTL:` rules ছিল (`VLAN-55-Hotspot`) — অপরিবর্তিত রাখা হয়েছে।
- `VLAN-102-PPPoE` ও `ether4` **running=false**; PPPoE server `invalid=true` (link down)।
- `pppoe-out1` `running=true`; existing NAT masquerade `out-interface=pppoe-out1` অটুট।

## ২. Backup
`before-pcq-50003-2026-12-15` → `/system/backup/save` **পরিবর্তনের আগে** নেওয়া হয়েছে।

## ৩. Apply

### Queue types (১৬টি)
| Speed | Upload type | Download type | Classifier | Rate |
|---|---|---|---|---|
| 5M | `pcq-up-5M` | `pcq-down-5M` | `src-address` / `dst-address` | 5,000,000 |
| 10M | `pcq-up-10M` | `pcq-down-10M` | একই | 10,000,000 |
| 15M | `pcq-up-15M` | `pcq-down-15M` | একই | 15,000,000 |
| 20M | `pcq-up-20M` | `pcq-down-20M` | একই | 20,000,000 |
| 25M | `pcq-up-25M` | `pcq-down-25M` | একই | 25,000,000 |
| 30M | `pcq-up-30M` | `pcq-down-30M` | একই | 30,000,000 |
| 40M | `pcq-up-40M` | `pcq-down-40M` | একই | 40,000,000 |
| 50M | `pcq-up-50M` | `pcq-down-50M` | একই | 50,000,000 |

Default `pcq-limit=50`, `pcq-total-limit=2000`, `src/dst-address-mask=32` রাখা হয়েছে।

### PPP profiles
প্রতিটি `pppoe-<speed>M` profile-এ:
- `address-list=pppoe-<speed>M-users` সেট করা হয়েছে → client login করলে তার IP ওই list-এ dynamic ভাবে যোগ হয়।
- `rate-limit` **সরানো হয়েছে** (double-shaping এড়িয়ে PCQ-কে principal limiter বানানোর জন্য)।
- `local-address`, pool, DNS, MSS অপরিবর্তিত।

> API-তে `set` selector হিসেবে `name` কাজ করেনি; `.id` দিয়ে আবার সেট করে verify করা হয়েছে। শেষ অবস্থায় সব ৮টি profile-এ `address-list` আছে এবং `rate-limit` নেই।

### Mangle packet marks (১৬টি, comment `PCQ:`)
- Upload: `chain=forward`, `src-address-list=pppoe-<speed>M-users`, `out-interface=pppoe-out1`, `new-packet-mark=pppoe-up-<speed>M`, `passthrough=yes`
- Download: `chain=forward`, `dst-address-list=pppoe-<speed>M-users`, `in-interface=pppoe-out1`, `new-packet-mark=pppoe-down-<speed>M`, `passthrough=yes`

`passthrough=yes` রাখা হয়েছে যাতে আগের HS-TTL mangle chain ব্যাহত না হয়।

### Queue tree (১৬টি)
- `pcq-tree-up-<speed>M` → `parent=pppoe-out1`, `packet-mark=pppoe-up-<speed>M`, `queue=pcq-up-<speed>M`
- `pcq-tree-down-<speed>M` → `parent=global`, `packet-mark=pppoe-down-<speed>M`, `queue=pcq-down-<speed>M`
- সব `priority=8`, `invalid=false`, `disabled=false`।

`global-out` parent এই ROS 6 API-তে accept হয়নি; `global` ব্যবহার করা হয়েছে। packet-mark থাকায় শুধু PPPoE client-এর ট্রাফিকই এখানে পড়ে — অন্য ট্রাফিক প্রভাবিত হয় না।

## ৪. Verify
- Queue type: ১৬টি PCQ type উপস্থিত, rate/classifier সঠিক।
- Queue tree: ১৬টি rule, সব `invalid=false`, counters **0** (এখনো কোনো PPPoE client connect হয়নি)।
- Mangle: ১৬টি `PCQ:` mark rule, সব `invalid=false`, counters **0**।
- Profiles: ৮টিতেই `address-list=pppoe-<speed>M-users`, কোনো `rate-limit` নেই।
- PPP active **খালি**; PPPoE server, pool, secrets, NAT, SSTP, HotSpot/HS-TTL অপরিবর্তিত; reboot হয়নি।
- Temporary probe queue types (`probe-qt1..4`) ও probe queue tree (`probe-down`) **মুছে ফেলা হয়েছে**; শেষে কোনো leftover নেই।

⚠️ `ether4` এখনো `running=false`, তাই PPPoE server এখনো `invalid=true`। PCQ rules ready, কিন্তু client connect হতে হলে আগে ether4 link + upstream **VLAN 102 tagged trunk** ঠিক করতে হবে।

## ৫. Rollback
```routeros
/queue/tree/remove [find where name~"^pcq-tree-(up|down)-(5|10|15|20|25|30|40|50)M$"]
/queue/type/remove [find where name~"^pcq-(up|down)-(5|10|15|20|25|30|40|50)M$"]
/ip/firewall/mangle/remove [find where comment~"^PCQ:"]
# পুরো restore করলে profile/rate-limit-ও ফিরে আসবে:
/system/backup/restore name=before-pcq-50003-2026-12-15
```

## ৬. নোট
PCQ দেয় fair-share: একই package-এর অনেক user থাকলে congestion-ে প্রত্যেকেই সমান অংশ পায়; overload না হলে প্রত্যেকেই নিজের `pcq-rate` পর্যন্ত নিতে পারে। TTL modification-এর মতো bypass এখানে প্রযোজ্য নয়, তবে client IP কখনো address-list-এ না গেলে (profile `address-list` সঠিক না হলে) mark হব না — verify করার জন্য client connectের পর mangle/queue counters দেখতে হবে।
