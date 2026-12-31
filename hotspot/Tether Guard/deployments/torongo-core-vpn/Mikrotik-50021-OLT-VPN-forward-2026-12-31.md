# MikroTik 50021 — সংযুক্ত BDCOM OLT-এর VPN Port Forward (Hossain Method)

- **Date:** 2026-12-31
- **Client router:** `vpn.torongo.app:50021` — `Mikroitk1-925adb88-0662-484f-9c47-2bf965ff7811`, `CCR1009-7G-1C-1S+`, RouterOS `6.48.6 (long-term)`, VPN IP `10.10.0.22` (`#10165`)
- **Hub:** `38.60.235.19:8728`; OLT-এর path: `vlan200` (`10.5.50.1/19`, DHCP `dhcp2`, pool `hs-pool-68`)
- **OLT:** `10.5.50.0`, MAC `00:21:26:08:4D:92` (BDCOM-স্টাইল Web UI → `wrtmng/`)
- **Public port:** `20282`
- **Backups:** client `before-50021-olt-forward-20261231.backup`; hub `before-50021-olt-hub-20261231.backup`

## Foundation (আগের fix, প্রয়োজন ছিল)
1. `/ip hotspot/profile *0 default` → `login-by=http-pap` (`mac` auth বন্ধ), `html-directory=hotspot`, `use-radius=true`।
2. `/ip dns` → `allow-remote-requests=yes`।
3. `10.5.50.1/19` (`vlan200`) address enable → `hotspot1` (`invalid=false`, `proxy-status=running`) ও `dhcp2` (`invalid=false`) সক্রিয়।

## OLT forward কনফিগ

**`50021` (client) side:**

| Chain | Rule | Detail |
|---|---|---|
| HotSpot | `/ip hotspot/ip-binding *1` | `mac-address=00:21:26:08:4D:92`, `address=10.5.50.0`, `server=hotspot1`, `type=bypassed` (`bypassed=true`) — comment `OLT-BDCOM-50021-web-via-hub` |
| DHCP | `/ip dhcp-server/lease *1` | `make-static` → `10.5.50.0` / `00:21:26:08:4D:92`, comment `OLT-BDCOM-50021` |
| dstnat | `*3A` | `protocol=tcp dst-port=20282 in-interface=Torongo-VPN → 10.5.50.0:80`, comment `OLT-BDCOM-50021-web-via-hub-20282` |
| srcnat | `*3B` | `protocol=tcp dst-address=10.5.50.0 dst-port=80 out-interface=vlan200 → action=masquerade`, comment `OLT-BDCOM-50021-web-SNAT` |

**Hub (`38.60.235.19`) side:**

| Chain | Rule | Detail |
|---|---|---|
| dstnat | `*1F7` | `protocol=tcp dst-port=20282 → 10.10.0.22:20282`, comment `TRG-OLT-BDCOM-50021-10165` |

## Verification

- client → OLT: `/ping 10.5.50.0` **0% loss** (0 ms); `/tool/fetch http://10.5.50.0/` → `<!doctype html> … refresh … url=wrtmng/`।
- hub → tunnel: `/tool/fetch http://10.10.0.22:20282/` → **`code=200`**, BDCOM redirect page।
- public: `http://vpn.torongo.app:20282/` → **HTTP 200**; `http://38.60.235.19:20282/` → **HTTP 200**; `http://38.60.235.19:20282/wrtmng/` → **HTTP 200** (17236 bytes, OLT login page)।
- Hub `*1F7` counters বাড়ছে (`packets=10 bytes=520`) — forward path live।

## নোট
- প্রথমে hub rule ভুল করে `10.10.0.21` (`manik2026`, port `50020`) টার্গেট করেছিল; `/ppp/active` মিলিয়ে `10.10.0.22` (`#10165`) ঠিক করা হয়েছে এবং verify করা হয়েছে — অন্য কোনো ক্লায়েন্টের forward প্রভাবিত হয়নি।
- access সবসময় `http://` দিয়ে (built-in Web UI HTTP-only)।
- `20282` এর আগে খালি ছিল; `20276`–`20281` বর্তমান forward অপরিবর্তিত।
