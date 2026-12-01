# Tether Guard (HS-TTL) — deployment result

- **Target:** `vpn.torongo.app:50008` (RouterOS API, user `Torongo`)
- **Router:** `Sarker-ca9661ed-dfaf-4cf0-9c93-ab07e84ea9f3` · CCR1036-8G-2S+ · RouterOS **7.24.6 long-term**
- **HotSpot interface:** `VLAN-H-901`
- **Applied:** 2026-12-01, ~19:33 router time
- **Result:** **SUCCESS** — 6 mangle rules active, all `invalid=false`, PPPoE untouched, no reboot.

## 1. Safety sequence

| Step | Result |
|---|---|
| Read-only report | completed → `read-only-report.md`, user confirmed apply |
| Backup | `/system backup save name=before-ttlguard` + `/export file=before-ttlguard` |
| Apply | 6 rules added in `ip/firewall/mangle`, `chain=prerouting` |
| Verify | order, `invalid` flags, HotSpot state, PPPoE, IPv6, filter/NAT, uptime |

Transient detail: immediately after the batch commit, rules 2–6 briefly reported `invalid=true`. A re-read (`print detail`) 20 s later showed **all 6 `invalid=false`** — it was RouterOS's post-commit validation flag, not a real error. No rule was removed or re-added.

## 2. Applied rules (order enforced)

| # | Chain | In-interface | Match | Action | Comment |
|---|---|---|---|---|---|
| 0 | prerouting | VLAN-H-901 | udp 67,68 | accept | `HS-TTL: DHCP allow` |
| 1 | prerouting | VLAN-H-901 | ttl=equal:64 | accept | `HS-TTL: ttl64 allow` |
| 2 | prerouting | VLAN-H-901 | ttl=equal:128 | accept | `HS-TTL: ttl128 allow` |
| 3 | prerouting | VLAN-H-901 | ttl=equal:1 | accept | `HS-TTL: ttl1 allow` |
| 4 | prerouting | VLAN-H-901 | ttl=equal:255 | accept | `HS-TTL: ttl255 allow` |
| 5 | prerouting | VLAN-H-901 | any IPv4 | **drop** | `HS-TTL: DROP tethered` |

Total mangle rules on the router: **6**, all owned by this deployment. No `HS-TTL-BLOCKED` address list is used on RouterOS 7 (mangle drop path).

## 3. Verification

| Check | Result |
|---|---|
| `/ip firewall mangle print` | 6 rules, correct order, `invalid=false` on all |
| `chain=prerouting` pre-existing rules | 0 → HS-TTL sits at the top, nothing shadowed |
| `/ip hotspot print` | `hotspot1` on **VLAN-H-901**, `proxy-status=running`, `invalid=false` |
| `/ip hotspot active` | 0 sessions (was 0 before apply too) |
| `/interface pppoe-client print` | `pppoe-out1` on `ether1`, **running=true**, user `FF0155` — untouched |
| `/ppp active` | 0 sessions — untouched |
| `/ip firewall filter` | unchanged: 1 static RADIUS PoD accept + HotSpot dynamic chains |
| `/ip firewall nat` | unchanged: 3 static masquerade + HotSpot dynamic redirects |
| `/ipv6/settings` | `disable-ipv6=false` (unchanged, IPv6 NOT disabled) |
| Uptime | continuous, **no reboot** |

### Counters are all 0 — why

`VLAN-H-901` reports `rx-packet=0`: the upstream AP/switch on `ether2` is still sending **untagged**, so no HotSpot client traffic exists on VLAN 901 yet (also 0 leases, 0 active sessions). Tether Guard is therefore armed but not yet exercised.

**As soon as the AP/switch tags VLAN 901, verify with:**

```
/ip firewall mangle print where comment~"HS-TTL"
```

Expected: `ttl64 allow` / `ttl128 allow` climbing, `DROP tethered` = 0 on a clean network (small non-zero = tethered/odd-TTL devices).

## 4. Scope confirmation (zero PPPoE operation)

| Scope item | State after apply |
|---|---|
| PPPoE servers | 0 (unchanged) |
| PPP secrets | 0 (unchanged) |
| PPP active sessions | 0 (unchanged) |
| PPP profiles | `default`, `default-encryption` only (unchanged) |
| PPPoE interfaces | `pppoe-out1` running, unmodified |
| PPPoE firewall/mangle/NAT/queue rules | none created, none modified |
| IPv6 mangle / filter rules | 0 (unchanged) |
| `/ip firewall/raw` | 0 (unchanged) |
| Address lists | 0 entries (unchanged) |
| Reboot | **none** |
| Management path | API over `Torongo-VPN` (10.10.0.9) — outside `in-interface=VLAN-H-901`, unaffected |

## 5. Rollback (non-disruptive)

```rsc
/ip firewall mangle remove [find where comment~"HS-TTL"]
/ip firewall address-list remove [find where list="HS-TTL-BLOCKED"]
```

Site file: `rollback-hs-ttl.rsc`. Binary restore of `before-ttlguard` **requires a reboot** — last resort, explicit approval only.

## 6. Limitations

- Deterrent only: a client that rewrites TTL before sending bypasses it.
- A legitimate device behind its own NAT (TTL 63/127) looks identical to tethering and will be blocked.
- IPv4 only. IPv6 is link-local-only on this router, so no IPv6 path exists for HotSpot clients; if global IPv6 is deployed later, separate IPv6 Hop-Limit rules are required.
- Combine with `addresses-per-mac`, RADIUS session limits and per-user queues for stronger control.
