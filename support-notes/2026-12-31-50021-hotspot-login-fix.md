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

## Addendum — প্রথম fix-এর পরও auto-connect রিপোর্ট (2026-12-31 23:12)

ব্যবহারকারী জানিয়েছেন OLT / সরাসরি `ether4` / VLAN সব পথে মোবাইল এখনো auto-connect হয়, login page আসে না। লাইভ অডিটে `login-by=http-pap` নিশ্চিত ছিল, কিন্তু `/ip hotspot/ip-binding`, `/ip hotspot/host`, `/ip hotspot/active`, `/ip dhcp-server/lease` **সব খালি** (পরীক্ষার সময় কোনো ক্লায়েন্ট সংযুক্ত ছিল না) — তাই authorization-এর পথ ক্লায়েন্ট-লাইভ অবস্থায় পড়া প্রয়োজন।

সম্ভাব্য দ্বিতীয় কারণ: কাস্টম পোর্টাল `bbn-offline-portal-2026-12-23/login.html` নিজেই auto-login / redirect করছে। পরীক্ষার জন্য নতুন backup `before-50021-html-dir-test-20261231.backup` (`197230` bytes) নিয়ে profile-এ **`html-directory=hotspot`** (built-in MikroTik login page) সেট করা হয়েছে; `login-by=http-pap` অপরিবর্তিত।

পরবর্তী যাচাই: একটি ক্লায়েন্ট সংযুক্ত রেখে `/ip hotspot/host`, `/ip hotspot/active`, `/ip dhcp-server/lease` ও `/log` (hotspot topic) পড়ে নিশ্চিত করতে হবে ক্লায়েন্টটি আসলে `hs-ether4` (`10.10.50.x`) দিয়ে আসছে কি না, এবং built-in login page আসছে কি না। ফল অনুযায়ী কাস্টম পোর্টাল HTML বা অন্য পথের সমাধান করা হবে।

### Addendum 2 — "auto-connect কিন্তু ইন্টারনেট নেই" (2026-12-31 23:20)

ব্যবহারকারী জানিয়েছেন: ক্লায়েন্ট auto-connect দেখায় কিন্তু ইন্টারনেট পায় না, login-ও হয় না; পরে আর টেস্ট করা সম্ভব হয়নি। অডিটে দুটি অতিরিক্ত মূল বাধা ধরা পড়েছে:

1. **`/ip dns allow-remote-requests=false`** — HotSpot-এর DNS redirect (`*2D`/`*2E`: client ট্রাফিক UDP/TCP 53 → `64872`) কাজ করতে RouterOS-এ remote DNS query allow থাকতে হয়। এটি না থাকলে ক্লায়েন্টের DNS উত্তর আসে না → captive portal probe চলে না → না login page, না ইন্টারনেট ("Connected, no internet")।
   - **Fix:** নতুন backup `before-50021-dns-allow-remote-20261231.backup` (`197230` bytes) নিয়ে `/ip/dns/set =allow-remote-requests=yes` — verify: `allow-remote-requests=true`, `servers=8.8.8.8,1.1.1.1`।
2. **`vlan200` / `hotspot1` সম্পূর্ণ invalid** — `10.5.50.1/19` address `disabled=true` থাকায় DHCP `dhcp2` ও HotSpot `hotspot1` দুটোই `invalid=true` ছিল; OLT/VLAN পথে ক্লায়েন্ট কোনো DHCP/HotSpot পেত না।
   - **Fix:** `/ip/address/set =.id=*28F77 =disabled=no` — verify: `10.5.50.1/19` `invalid=false`, `dhcp2` `invalid=false`, `hotspot1` `invalid=false proxy-status=running`।

**চূড়ান্ত অবস্থা (সব যাচাইকৃত):**
- `login-by=http-pap`, `use-radius=true`, `html-directory=hotspot` (built-in login page), `ip-binding` খালি
- `allow-remote-requests=true`
- `hotspot1` (`vlan200`, `10.5.50.1/19`, pool `hs-pool-68`, DHCP `dhcp2`) ও `hs-ether4` (`ether4`, `10.10.50.1/24`, pool `hs-pool-6`, DHCP `dhcp1`) — **দুই server-ই `invalid=false`, `proxy-status=running`**; উভয় সাবনেটের masquerade NAT (`*19`, `*29`) আগে থেকেই আছে।

পরবর্তী live টেস্টে ক্লায়েন্টকে সংযুক্ত রেখে `/ip hotspot/host`, `/ip dhcp-server/lease` ও `/log` পড়ে নিশ্চিত করতে হবে; এখনো কোনো portal page না আসলে ক্লায়েন্টের DHCP IP (`10.10.50.x` বা `10.5.32-63.x`) ও ডিভাইসের captive-portal probe যাচাই করা হবে।

### Addendum 3 — সংযুক্ত OLT-এর public VPN forward (2026-12-31)

`vlan200`-এ সংযুক্ত OLT (`10.5.50.0`, MAC `00:21:26:08:4D:92`, BDCOM Web UI) কে Hossain method-এ online করা হয়েছে: HotSpot `ip-binding *1 type=bypassed`, static DHCP lease (`OLT-BDCOM-50021`), client `dstnat *3A` (`Torongo-VPN` `20282` → `10.5.50.0:80`) + `srcnat *3B` (`out-interface=vlan200` masquerade), hub `dstnat *1F7` (`20282` → `10.10.0.22:20282`)। Full details: `hotspot/Tether Guard/deployments/torongo-core-vpn/Mikrotik-50021-OLT-VPN-forward-2026-12-31.md`।

**নোট (গুরুত্বপূর্ণ):** client router-এর tunnel IP `10.10.0.22` (`#10165`), `10.10.0.21` নয় — `10.10.0.21` হলো `manik2026` (port `50020`)।

## বাকি পয়েন্ট (এই fix-এর অংশ নয়)
- `hotspot1` (`vlan200`) এখনো `invalid=true`: `10.5.50.1/19` address `disabled=true` ও DHCP `dhcp2` invalid। দুই server চালাতে চাইলে আলাদাভাবে ঠিক করতে হবে।
- `dhcp1` network `10.10.50.0/24`-এ `dns-server` সেট নেই; প্রয়োজনে যোগ করতে হবে।
- `HTTPS=false` থাকায় login HTTP-তে আসবে; কোনো ক্লায়েন্ট HTTPS-এ আটকে গেলে আলাদাভাবে `HTTPS=true` + certificate সেটিং প্রয়োজন হতে পারে।
