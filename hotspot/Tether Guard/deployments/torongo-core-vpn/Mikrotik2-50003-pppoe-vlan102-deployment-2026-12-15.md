# `50003` (Mikrotik2_New) — PPPoE Server on `ether4` / VLAN 102

Router: `vpn.torongo.app:50003` · identity `Mikrotik2_New-764e67f3-a627-40e1-bcf2-3dff638e5e5f` · RouterOS **`6.49.24 (long-term)`** · clock `dec/15/2026 02:37` Asia/Dhaka · API user `admin`।

Workflow: **read-only check → backup → apply → verify**. HotSpot/RADIUS/SSTP/ existing WAN PPPoE client untouched.

> **Update (same day):** Profile names were later changed from `pppoe-5M` … `pppoe-50M` to `5Mbps` … `50Mbps`. See `Mikrotik2-50003-profile-rename-2026-12-15.md`. Test users and PPPoE server `default-profile` were updated accordingly; pool/VLAN/server interface unchanged.

## ১. Read-only findings
- `ether4` **exists, enabled, but `running=false`** (no link). No VLAN was configured on it.
- PPPoE server menu was **empty**; no PPP secrets (`Himel*` absent); no active PPP sessions.
- Existing WAN uplink `pppoe-out1` is `running=true`; existing masquerade rule `out-interface=pppoe-out1` is active — so new client traffic will be NATed without any new NAT rule.
- SSTP client `Torongo VPN` is `running=true`; API service `api` port `8728` enabled. Existing HotSpot/RADIUS/filter rules were left as-is.

## ২. Backup
`before-pppoe-vlan102-50003` → `/system/backup/save` run **before** any change.

## ৩. Applied (additive)
| Item | Detail |
|---|---|
| VLAN | `VLAN-102-PPPoE`, `vlan-id=102`, `interface=ether4`, `disabled=false` |
| Gateway IP | `10.102.0.1/24` on `VLAN-102-PPPoE` |
| Pool | `pppoe-vlan102-pool` = `10.102.0.2–10.102.0.254` |
| PPPoE server | `/interface/pppoe-server/server`: `service-name=vlan102`, `interface=VLAN-102-PPPoE`, `authentication=pap,chap,mschap1,mschap2`, `default-profile=pppoe-5M`, `disabled=no` |
| Profiles | `pppoe-5M`, `pppoe-10M`, `pppoe-15M`, `pppoe-20M`, `pppoe-25M`, `pppoe-30M`, `pppoe-40M`, `pppoe-50M` — each `rate-limit=<speed>M/<speed>M`, `local-address=10.102.0.1`, `remote-address=pppoe-vlan102-pool`, `dns-server=8.8.8.8,1.1.1.1`, `change-tcp-mss=yes` |
| Test users | `Himel1`→`pppoe-5M`, `Himel2`→`pppoe-10M`, `Himel3`→`pppoe-15M`, `Himel4`→`pppoe-20M`, `Himel5`→`pppoe-25M`; `service=pppoe`, `disabled=false`. Password was set as provided and is **not recorded here**. |

RouterOS 6 API-র `/interface/pppoe-server/add` পথটি কাজ করেনি (`unknown parameter`)। সঠিক পথ `/interface/pppoe-server/server/add`।_probe-prepare করতে দুটি temporary static PPPoE interface (`pppoe-in1`, `pppoe-test-x`) তৈরি হয়েছিল; দুটিই **মুছে ফেলা হয়েছে**। শেষ অবস্থায় ঠিক **একটিই** PPPoE server আছে।

Apply run-এ কোনো reboot হয়নি; কোনো firewall/NAT/RADIUS/HotSpot/SSTP/WAN-client পরিবর্তন হয়নি।

## ৪. Verify
- ৮টি profile, ৫টি `Himel` secret, ১টি pool, ১টি PPPoE server — সব উপস্থিত।
- PPP active **খালি** (এখনো কোনো ক্লায়েন্ট connect হয়নি)।
- `VLAN-102-PPPoE` ও `ether4` **running=false**; তাই server-এ `invalid=true` দেখাচ্ছে। এটা config ভুল নয় — **ether4-এ cable/link নেই বলে VLAN interface itself running হচ্ছে না**। যখন ether4 link up হবে, VLAN run করবে এবং `invalid` চলে যাবে।
- `pppoe-out1` `running=true`, `Torongo VPN` SSTP `running=true`, existing NAT masquerade unchanged, API `8728` unchanged।

## ৫. পরবর্তী ক্লায়েন্ট-সাইড কাজ (user/site-side)
1. `ether4`-এ cable/port link up করুন।
2. আপস্ট্রিম switch/OLT-তে `ether4` কে **VLAN 102 tagged (trunk)** হিসেবে কনফিগার করুন। ট্যাগ না দিলে PPPoE discovery আসবে না।
3. ক্লায়েন্টে PPPoE dialer: service name `vlan102`, username `Himel1` … `Himel5`, password হিসেবে আগের দেওয়া পাসওয়ার্ড ব্যবহার করুন।

> যদি ক্লায়েন্টরা `ether4`-এ **untagged** PPPoE পাঠায়, বলুন — server-কে `VLAN-102-PPPoE`-র বদলে সরাসরি `ether4`-এ সরিয়ে দিব।

## ৬. Rollback (প্রয়োজনে)
```routeros
/interface/pppoe-server/server/remove [find where interface="VLAN-102-PPPoE"]
/ppp/secret/remove [find where name~"^Himel[1-5]$"]
/ppp/profile/remove [find where name~"^pppoe-(5|10|15|20|25|30|40|50)M$"]
/ip/pool/remove [find where name="pppoe-vlan102-pool"]
/ip/address/remove [find where interface="VLAN-102-PPPoE"]
/interface/vlan/remove [find where name="VLAN-102-PPPoE"]
# অথবা পুরো restore:
/system/backup/restore name=before-pppoe-vlan102-50003
```
