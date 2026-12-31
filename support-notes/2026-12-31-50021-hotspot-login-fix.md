# 50021 — HotSpot login page আনার fix (Applied)

- **Date:** 2026-12-31
- **Target:** `vpn.torongo.app:50021` (`CCR1009-7G-1C-1S+`, RouterOS `6.48.6 (long-term)`)
- **Backup (আগে নেওয়া):** `before-50021-login-by-http-pap-20261231.backup` — `197230` bytes, `dec/31/2026 21:09:22`

## পরিবর্তন

`/ip/hotspot/profile *0 default` (দুইটি HotSpot server `hotspot1` ও `hs-ether4`-এর shared profile):

| Field | Before | After |
|---|---|---|
| `login-by` | `mac,http-pap` | **`http-pap`** |
| `mac-auth-mode` | `mac-as-username` | **সরানো হয়েছে** (MAC auth বন্ধ) |
| `use-radius` | `true` | `true` (অপরিবর্তিত) |
| `html-directory` | `bbn-offline-portal-2026-12-23` | অপরিবর্তিত |
| `dns-name` | `wifi.login` | অপরিবর্তিত |

RouterOS API কমান্ড: `/ip/hotspot/profile/set =.id=*0 =login-by=http-pap`

## যাচাই

- `/ip/hotspot/profile/print detail`: `login-by=http-pap` নিশ্চিত; `mac-auth-mode` আর নেই; `use-radius=true`, `radius-accounting=true` অক্ষত।
- `/ip/hotspot/print detail`: `hotspot1` (`vlan200`, `profile=default`, `invalid=true`) ও `hs-ether4` (`ether4`, `profile=default`, `invalid=false`, `proxy-status=running`) — উভয়ই একই profile ব্যবহার করছে, তাই পরিবর্তন দুই server-এই কার্যকর।
- Portal HTML `/tool/fetch` দিয়ে router থেকে সরাসরি যাচাই করা যায়নি (`input` chain-এ `*1D` `drop tcp hotspot=!from-client dst-port=64872-64875` router-originated ট্রাফিক আটকে দেয়; এটি স্বাভাবিক) — প্রকৃত ক্লায়েন্ট দিয়ে login page দেখে নিশ্চিত করতে হবে।

## এখন যা হবে
ক্লায়েন্ট সংযোগ দিলে RouterOS আর MAC-as-username করে RADIUS-এ auto-auth পাঠাবে না; `hs-unauth` HTTP redirect (`*33` → `64874`) সক্রিয় হয়ে `bbn-offline-portal-2026-12-23/login.html` login page দেখাবে এবং RADIUS username/password দিয়ে login করতে হবে।

## বাকি পয়েন্ট (এই fix-এর অংশ নয়)
- `hotspot1` (`vlan200`) এখনো `invalid=true`: `10.5.50.1/19` address `disabled=true` ও DHCP `dhcp2` invalid। দুই server চালাতে চাইলে আলাদাভাবে ঠিক করতে হবে।
- `dhcp1` network `10.10.50.0/24`-এ `dns-server` সেট নেই; প্রয়োজনে যোগ করতে হবে।
- `HTTPS=false` থাকায় login HTTP-তে আসবে; কোনো ক্লায়েন্ট HTTPS-এ আটকে গেলে আলাদাভাবে `HTTPS=true` + certificate সেটিং প্রয়োজন হতে পারে।
