# Messenger call / HotSpot logout — read-only investigation

- **Router:** `vpn.torongo.app:50004`, RouterOS `7.24.4`, identity `Aura_Net-3844a321-cc2f-4395-9108-429c1954fa5f`
- **Audit time:** 2026-12-01 ~22:56 (Asia/Dhaka)
- **Method:** direct RouterOS API login as `mamun` (source `10.10.0.1` over `Torongo-VPN`), **read-only only**
- **Scope:** HotSpot only. No PPPoE, firewall, NAT, queue, DHCP, RADIUS, user, profile or interface change was made.
- **Log window available on router:** `2026-12-01 21:01:24` → `2026-12-01 22:56:33` (941 rows)

## 1. Short answer

**Messenger-এ কল আসার সময় logged out হওয়ার পেছনে RouterOS-এ Messenger-নামক কোনো rule নেই।** কিন্তু হ্যাঁ, RouterOS-এ **একটি নির্দিষ্ট HotSpot কনফিগ আছে যা সরাসরি session কেটে দেয়** এবং লগে সেটি বারবার দেখা যাচ্ছে:

> `logged out: host removed: limiting addresses per mac`

অর্থাৎ একই MAC-এর সাথে একাধিক IP/host থাকায় RouterOS পুরনো HotSpot host-কে remove করছে, আর সঙ্গে সঙ্গে session-ও logout হচ্ছে। এরপর `mac-cookie` দিয়ে আবার login চেষ্টা হচ্ছে — কখনো সফল, কখনো `login failed: host is removed`। ব্যবহারকারীর কাছে এটা দেখাচ্ছে **“Messenger call-এ nets থেকে logout হয়ে গেল”**।

**Messenger নিজে কোনো logout trigger নয়** — লগে কোথাও `messenger`/`facebook` logout reason নেই। তবে কল শুরু/রিসিভের সময় ফোন নতুন traffic/host/captive-portal probe পাঠালে এই দুর্বল কনফিগটি ধরা পড়ে। নিশ্চিত হতে হলে আপনাকে একটা affected user-এর **username/IP + কলের সময়** দিতে হবে।

## 2. Current HotSpot configuration (freshly read)

| Setting | Current value | Comment |
|---|---|---|
| HotSpot server | `hotspot1`, interface `HOTSPOT`, enabled | single server |
| `addresses-per-mac` | **1** | **main suspect** — one host/IP per MAC |
| `idle-timeout` | **20m** | not an instant-logout cause; no `timeout` logout in logs |
| `keepalive-timeout` | `none` | no keepalive kick |
| `login-timeout` | `none` | no login timeout kick |
| HotSpot user profile `default` | `shared-users=1`, `idle-timeout=none`, `keepalive-timeout=none` | one simultaneous session per user |
| `hsprof1` `login-by` | `mac,cookie,http-chap,http-pap,mac-cookie` | auto re-login via MAC/cookie |
| `http-cookie-lifetime` | `3d` | cookie persists 3 days |
| `mac-auth-mode` | `mac-as-username-and-password` | MAC itself acts as user |
| `use-radius` / accounting | `yes` / `yes`, `radius-interim-update=5m` | both profiles |
| RADIUS server | `188.42.81.135`, service `login,hotspot`, comment `Torongo RADIUS Cloud` | active |
| RADIUS PoD incoming | `accept=true`, `port=4799` | can terminate sessions |
| Filter input rule `*D` | `accept udp dst-port=4799`, comment `Allow Torongo RADIUS PoD`, **no src-address restriction**, counter **1 packet** | PoD allowed from anywhere, but barely used |
| Walled garden | `*torongo.app`, `*.bkash.com`, `*.bka.sh` only | **no Messenger/Facebook rule**, allow or deny |
| Scripts / scheduler | **0 / 0** | no automation logging users out |
| Active sessions / hosts / DHCP leases | **191 / 225 / 322** | current counts |

### Change from our earlier snapshot

Our earlier read-only inventory on **2026-11-30 18:12** recorded:

- `addresses-per-mac = 2`
- `idle-timeout = 5m`

Now they are **1** and **20m**. The exact actor for this change is **not in the retained log** (current log starts 21:01:24 on 2026-12-01). Separately, the retained log does show `hsprof1` changed by `mamun@10.10.0.1` at **22:14:09**, where `mac-cookie` was added to `login-by`. That change is relevant to the auto re-login loop.

## 3. Log evidence — why sessions are really dropping

HotSpot session logout lines found: **67**. Reason breakdown:

| Logout reason | Count | Meaning |
|---|---:|---|
| `host removed: limiting addresses per mac` | **43** | duplicate host/IP for same MAC removed by `addresses-per-mac=1` |
| `lost dhcp lease` | **20** | client DHCP lease disappeared / was replaced |
| `admin reset` | 3 | old 21:03–21:07 user-deletion work, not current Messenger issue |
| `host removed: dhcp entry overrides dynamic one` | 1 | one-off DHCP/host conflict |

**No logout line says `idle timeout`, `session timeout`, `Messenger`, `facebook`, or ` RADIUS disconnect succeeded`.**

### Clear double-IP / same-MAC loops

Masked usernames below; MACs/IPs kept because they are the evidence.

| User (masked) | MAC | Two IPs seen | Example times |
|---|---|---|---|
| `018…581` | `D6:C9:14:EF:EA:5B` | `10.5.49.6` ↔ `10.5.49.150` | 22:02, 22:30, 22:43, 22:44, 22:46, 22:50 |
| `016…771` | `3A:38:30:FD:42:47` | `10.5.48.30` ↔ `10.5.50.76` | 22:17, 22:18, 22:30, 22:38, 22:52, 22:53 |
| `D0:97:FE:55:DD:59` | same as username | `10.5.48.15` ↔ `10.5.49.171` | 22:24–22:40 repeated |
| `4C:EA:AE:C2:E1:8B` | same as username | `10.5.49.114` ↔ `10.5.50.74` | 21:46 |
| `E4:B5:03:0A:5B:77` | same as username | `10.5.48.87` ↔ `10.5.50.72` | 22:51 |

Representative raw sequence:

```text
22:46:43  018…581 (10.5.49.6):   logged out: host removed: limiting addresses per mac
22:46:43  018…581 (10.5.49.150): trying to log in by mac-cookie
22:46:43  018…581 (10.5.49.150): logged in
22:46:45  018…581 (10.5.49.150): logged out: host removed: limiting addresses per mac
22:46:45  018…581 (10.5.49.6):   trying to log in by mac-cookie
22:46:46  018…581 (10.5.49.6):   logged in
```

Another:

```text
22:52:49  016…771 (10.5.48.30):  logged out: host removed: limiting addresses per mac
22:52:49  016…771 (10.5.50.76):  trying to log in by mac-cookie
22:52:50  016…771 (10.5.50.76):  login failed: host is removed
22:52:50  016…771 (10.5.48.30):  logged in
22:53:00  same loop repeats
22:53:21  same loop repeats
```

This is a RouterOS-side **host/session churn**, not an application-level Facebook logout.

## 4. RADIUS / PoD check

- RADIUS is enabled and reachable as configured: `service=login,hotspot`, `address=188.42.81.135`.
- RouterOS accepts incoming PoD: `/radius/incoming` → `accept=true`, `port=4799`.
- Firewall: `input accept udp dst-port=4799` with comment `Allow Torongo RADIUS PoD`, **no source address match**, packet counter only **1**.
- Log contains exactly **one** PoD-related line:

```text
2026-12-01 21:44:14  hotspot,error,info,debug  Radius disconnect request for unknown ip 10.5.48.129
```

Because it says **“unknown ip”**, it did **not** match an active session at that moment. PoD capability exists and should be locked down, but it is **not** the cause of the repeated 43 logout events.

## 5. Why it can look like “Messenger call causes logout”

Most likely sequence:

1. Phone already has a HotSpot session with IP **A** and MAC **M**.
2. When Messenger starts/receives a call, the phone may generate a fresh connectivity/captive-portal check, renew DHCP, or bring up a second host entry with the same MAC/randomized private address — IP **B**.
3. With `addresses-per-mac=1`, RouterOS removes one host → `logged out: host removed: limiting addresses per mac`.
4. `mac-cookie` auto-login fires immediately; one IP logs in, the other fails with `host is removed`.
5. The call/network appears to drop for 1–5 seconds, and the user reports “Messenger call-এ logout হয়ে গেল”।

The **trigger moment may be Messenger**, but the **cause is `addresses-per-mac=1` + `shared-users=1` + `mac-cookie` + duplicate host/IP**, not Messenger itself. Exact call-time correlation is not possible without the affected username/IP and call timestamp.

## 6. Tether Guard deployment — not responsible

Our applied HS-TTL mangle rules are:

| Rule | Action | Counter |
|---|---|---:|
| `HS-TTL: DHCP allow` | accept | 4,519 packets |
| `HS-TTL: ttl64 allow` | accept | 105,803,975 packets |
| `HS-TTL: ttl128 allow` | accept | 395,227 packets |
| `HS-TTL: ttl1 allow` | accept | 32,016 packets |
| `HS-TTL: ttl255 allow` | accept | 96,271 packets |
| `HS-TTL: DROP tethered` | drop | 47,444 packets |

These are `prerouting` mangle rules. They **drop packets**; they do **not** remove HotSpot hosts, send RADIUS Disconnect, delete users, or kick sessions. No logout log line points to them.

## 7. Conclusions

1. **Yes, a MikroTik setting is causing the logout pattern:** `addresses-per-mac=1` on `hotspot1`, together with `shared-users=1` and `mac-cookie` auto-login.
2. **No, Messenger is not configured to log users out:** no script, scheduler, walled-garden, filter rule, or log entry does that.
3. **RADIUS PoD can disconnect sessions and is enabled on UDP/4799**, but only one PoD request exists and it targeted an unknown IP — not the repeated logout cause.
4. **`idle-timeout` is not the culprit:** it is now 20m and no timeout-based logout appears in logs.
5. **Our earlier Tether Guard work is not related.**

## 8. Recommended next steps — NOT applied

These need your explicit approval; backup must be taken before any change:

1. Verify with whoever changed it, then consider restoring `addresses-per-mac` to **2** (its value in our 2026-11-30 snapshot) and review `shared-users=1`.
2. Restrict the PoD input rule to the actual RADIUS source `188.42.81.135` (and confirm Torongo’s PoD source port), or disable `/radius/incoming accept` if PoD is not used. Current rule accepts UDP/4799 from any source.
3. On affected phones, check **Private Wi-Fi Address / randomized MAC** and stale HotSpot host entries; clear dead hosts if needed.
4. Send one affected user’s **username/IP/MAC + exact call time**; I can then do a targeted second-by-second correlation without changing anything.

**No router configuration was changed during this investigation.**
