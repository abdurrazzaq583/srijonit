# `50018` (Mikroitk-8c681125) — Tether Guard (HS-TTL) on all HotSpot servers

Router: `vpn.torongo.app:50018` · identity `Mikroitk-8c681125-38e2-4034-8bd2-d8dd1b8bc58a` · RouterOS **`7.23.7 (long-term)`** · clock `2026-12-15 03:37` Asia/Dhaka · API user `alaminhossan` (`group=full`; password not recorded).

Workflow: **read-only report → backup → apply → verify**. Strict scope: **HotSpot only**. Zero change to PPPoE, SSTP, RADIUS, NAT, DNS, filter, or VLAN/MAC/API connectivity. No reboot. No IPv6 setting changed.

## ১. Step 1 — read-only findings (before any change)

| Item | Finding |
|---|---|
| HotSpot servers | **2**: `hotspot1` → `VLAN-1012-Hotspot` (pool `hs-pool-19`), `hs-ether4-hot-Router` → `ether4-hot-Router` (pool `hs-pool-4`). Both `invalid=false`, `disabled=false`, `profile=default`. |
| HotSpot clients | **94 active sessions**, all `login-by=mac`, `radius=true` — protected; no session was killed. |
| Existing HS-TTL | **None**: no `HS-TTL-HOTSPOT` interface list, no `HS-TTL:` mangle/filter rule, `HS-TTL-BLOCKED` empty. |
| Mangle | Only 1 rule: `*2` change-MSS 1360, `disabled=true` (unchanged). |
| Filter | 21 rules (HotSpot dynamic jumps, RADIUS PoD UDP 4799, disabled Payment-Reminder rules). No HS-TTL rule; **no filter change made**. |
| IPv6 | `disable-ipv6=true` **already set before this work**, `forward=true`, **no IPv6 address at all** (no global prefix). IPv6 was **not** disabled by us; no IPv6 HS-TTL rules added. |
| PPPoE | **No PPPoE server**, no PPP secret, no PPP active session. `PPPoE Client-1` (WAN on `ether1`) `running=true` — untouched. |
| SSTP | Client `Torongo-VPN` → `vpn.torongo.app:443`, `running=true`, `disabled=false` — untouched. |
| API | `api` port `8728` enabled; live API session from `10.10.0.1` — untouched. |
| Other interface | `ether5-OLT-HOTSPOT` is `running=true` but has **no HotSpot server bound** → intentionally excluded (auto-detect was via `/ip/hotspot/print`). |

## ২. Backup

`/system/backup/save name=before-ttlguard` → `OK`, taken **before** any change. Full restore is possible with this backup.

## ৩. Apply (ROS 7 pattern — mangle prerouting accept/drop)

Interface list **`HS-TTL-HOTSPOT`** created with 2 members:
- `VLAN-1012-Hotspot` (server `hotspot1`)
- `ether4-hot-Router` (server `hs-ether4-hot-Router`)

6 mangle rules, all `chain=prerouting`, `in-interface-list=HS-TTL-HOTSPOT`, comment prefix `HS-TTL:`:

| ID | Action | Match | Comment |
|---|---|---|---|
| `*3` | accept | `protocol=udp dst-port=67,68` | `HS-TTL: DHCP allow` |
| `*4` | accept | `ttl=equal:64` | `HS-TTL: ttl64 allow` |
| `*5` | accept | `ttl=equal:128` | `HS-TTL: ttl128 allow` |
| `*6` | accept | `ttl=equal:1` | `HS-TTL: ttl1 allow` |
| `*7` | accept | `ttl=equal:255` | `HS-TTL: ttl255 allow` |
| `*8` | **drop** | (all other IPv4 from these interfaces) | `HS-TTL: DROP tethered` |

Apply run: **`FAILED_JOBS=0 TOTAL_JOBS=23`**. No reboot.

> Note: immediately after `add`, the API showed `invalid=true` on `*4`–`*8`; a fresh read confirmed all six are `invalid=false`. This was a transient state during the same API batch, not a configuration error.

## ৪. Verify (`03:37`)

- Mangle counters: DHCP **1 packet**, ttl64 **29,858 packets**, ttl1 **14**, ttl255 **8**, ttl128 **0**.
- Drop rule `*8`: **2 packets / 216 bytes** — tethered (non-standard TTL) traffic was caught; normal TTL-64 clients are passing.
- HotSpot active sessions: **94 → 94** (identical before/after). No RADIUS deauth, no PoD, no session removal.
- Both HotSpot servers still `invalid=false`, `disabled=false`, `proxy-status=running`.
- SSTP `Torongo-VPN` still `running=true`; API `8728` still enabled and our API session alive.
- PPPoE server/secret/active still **empty**; `PPPoE Client-1` still `running=true` — zero change.
- Filter rules still **21**, unchanged; NAT/DNS/HotSpot profiles untouched.
- `HS-TTL-BLOCKED` address list still empty (not used in the ROS 7 pattern).

## ৫. Rollback

```routeros
/ip/firewall/mangle/remove [find where comment~"HS-TTL:"]
/interface/list/member/remove [find where list="HS-TTL-HOTSPOT"]
/interface/list/remove [find where name="HS-TTL-HOTSPOT"]
/ip/firewall/address-list/remove [find where list="HS-TTL-BLOCKED"]
```
বা পুরো restore: `/system/backup/restore name=before-ttlguard`

## ৬. সতর্কতা

- TTL-ভিত্তিক এটি **deterrent**; TTL-modification tool দিয়ে bypass করা যায়।
- Drop counter 2 → কোনো client-এর নিচে router/tether আছে কি না পরে log/anomaly দেখে যাচাই করুন। নিয়মিত TTL-64 client কাটা হয়নি (active 94→94)।
- ভবিষ্যতে global IPv6 prefix এলে আলাদা IPv6 HS-TTL rules যোগ করতে হবে; বর্তমানে IPv6 আগে থেকেই disabled এবং কোনো IPv6 address নেই।
- Report-এ কোনো password/RADIUS secret লেখা হয়নি।
