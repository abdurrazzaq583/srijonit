# Tether Guard (HS-TTL) — deployment result

- **Target:** `vpn.torongo.app:50004` (RouterOS API, user `mamun`)
- **Router:** CCR2116-12G-4S+, RouterOS **7.24.4 stable**
- **HotSpot interface:** `HOTSPOT` (bridge, only HotSpot server `hotspot1`)
- **Applied:** 2026-11-30 **18:38:50** router time (Asia/Dhaka)
- **Result:** **SUCCESS** — 6 mangle rules active, HotSpot traffic flowing, PPPoE untouched, no reboot.

## 1. Safety sequence followed

| Step | Result |
|---|---|
| Read-only report | completed and saved as `read-only-report.md` |
| Backup | `before-ttlguard.backup` — verified, 96,408 bytes |
| Apply | 6 rules added under `ip/firewall/mangle`, `chain=prerouting` |
| Verify | rules/order, counters, session flow, PPPoE, IPv6, services checked |

The first apply attempt was rejected by RouterOS because the API requires `ttl=equal:64`, not `ttl=64`. The script **automatically removed the single partially-added rule**; the router was verified back at 0 mangle rules before the retry. The existing `before-ttlguard.backup` (taken before that attempt, with identical configuration) was then reused and verified. No rule was left behind at any point.

## 2. Applied rules (order is enforced)

| # | Chain | In-interface | Match | Action | Comment | ID |
|---|---|---|---|---|---|---|
| 0 | prerouting | HOTSPOT | udp 67,68 | accept | `HS-TTL: DHCP allow` | `*6` |
| 1 | prerouting | HOTSPOT | ttl=equal:64 | accept | `HS-TTL: ttl64 allow` | `*7` |
| 2 | prerouting | HOTSPOT | ttl=equal:128 | accept | `HS-TTL: ttl128 allow` | `*8` |
| 3 | prerouting | HOTSPOT | ttl=equal:1 | accept | `HS-TTL: ttl1 allow` | `*9` |
| 4 | prerouting | HOTSPOT | ttl=equal:255 | accept | `HS-TTL: ttl255 allow` | `*A` |
| 5 | prerouting | HOTSPOT | any IPv4 | **drop** | `HS-TTL: DROP tethered` | `*B` |

Total mangle rules on the router: **6**, all owned by this deployment. No `HS-TTL-BLOCKED` address list is used on RouterOS 7 (mangle drop path); the list remains empty.

## 3. Verification counters

Snapshot at 18:41 router time:

| Rule | Packets | Bytes |
|---|---:|---:|
| DHCP allow | 52 | 17,406 |
| ttl64 allow | 371,180 | 163,755,059 |
| ttl128 allow | 1,758 | 211,980 |
| ttl1 allow | 316 | 17,223 |
| ttl255 allow | 605 | 90,352 |
| DROP tethered | 116 | 21,498 |

Later snapshot (~18:46):

| Rule | Packets | Bytes |
|---|---:|---:|
| DHCP allow | 96 | 35,156 |
| ttl64 allow | 622,950 | 245,477,089 |
| ttl128 allow | 3,030 | 342,138 |
| ttl1 allow | 451 | 23,639 |
| ttl255 allow | 890 | 133,206 |
| DROP tethered | 204 | 28,910 |

- Legitimate allow counters are climbing steadily; the HotSpot login/DNS/DHCP path is working.
- Drop rate is low (~0.4–0.6 packets/sec, tens of KB total) — consistent with a small number of tethered/odd-TTL devices, not mass client breakage.
- Drop **logging is off** (`log=false`) to avoid log spam.

## 4. Session stability

| Check (75-second window) | Result |
|---|---|
| Active sessions at start | 45 |
| Active sessions at end | 46 |
| Still present from start | 44 / 45 |
| Sessions with increasing traffic | **41 / 44** |
| Active sessions after final check | **48** |
| HotSpot hosts | 118 |

Sessions continue to authenticate, pass traffic, and grow normally. The single session that disappeared is consistent with the 5-minute idle timeout, not a rule-induced disconnect.

## 5. Scope confirmation

| Scope item | State after apply |
|---|---|
| PPPoE servers | **0** (unchanged) |
| PPP secrets | **0** (unchanged) |
| PPP active sessions | **0** (unchanged) |
| PPP profiles | `default`, `default-encryption` only (unchanged) |
| IPv6 mangle rules | **0** (unchanged; no global IPv6 in use) |
| IPv6 filter rules | **0** (unchanged) |
| `ip/firewall/raw` | 0 rules (unchanged) |
| Address lists | 0 entries (unchanged) |
| Reboot | **none** — uptime continuous, no interruption |
| CPU / memory | ~1% CPU, ~16.4 GB free RAM |
| Management path | API over `Torongo-VPN` (`10.10.0.5`), never matched by `in-interface=HOTSPOT` |

Dynamic HotSpot filter/NAT rule counts fluctuate as clients connect; no static filter, NAT, raw, or PPPoE rule was added, removed, or edited.

## 6. Rollback (non-disruptive)

```rsc
/ip firewall mangle remove [find where comment~"HS-TTL"]
/ip firewall address-list remove [find where list="HS-TTL-BLOCKED"]
```

Site rollback file: `rollback-hs-ttl.rsc`.

Binary restore of `before-ttlguard.backup` is the last resort and **requires a reboot**, so it should only be used with explicit approval.

## 7. Limitations

- This is a **deterrent**: a client that rewrites TTL before sending can bypass it. No router-side TTL rule can prevent that.
- A legitimate customer device behind its own NAT (TTL 63) is indistinguishable from tethering and will be blocked.
- These are **IPv4** rules. If global IPv6 is deployed later, separate IPv6 Hop Limit rules are required (currently IPv6 is link-local only, so no IPv6 path exists for HotSpot clients).
- For a stronger control set, combine with HotSpot `addresses-per-mac=1`, RADIUS/session limits, and per-user speed limits.
