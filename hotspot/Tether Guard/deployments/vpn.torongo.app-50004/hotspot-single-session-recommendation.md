# HotSpot single-session fix — recommendation report (NOT APPLIED)

- **Router:** `vpn.torongo.app:50004`, RouterOS `7.24.4`
- **Audit time:** 2026-12-01 ~22:59 (Asia/Dhaka)
- **Method:** read-only API + existing log evidence
- **Status:** **report only — no config change was applied**
- **User constraint respected:** **এক username দিয়ে একসাথে দুই device/page/log-in চলবে না** — `shared-users=1` অক্ষত রাখতে হবে।

## 1. Short answer

**হ্যাঁ, একটা ছোট Configuration change করা যুক্তিসঙ্গত। কিন্তু সেটা `shared-users` নয় — সেটা `addresses-per-mac`।**

| Setting | Current | Recommended | Why |
|---|---|---|---|
| `/ip hotspot user profile` → `shared-users` | **1** | **1 — unchanged** | এটাই নির্ধারণ করে যে এক username একসাথে শুধু এক session রাখতে পারে। আপনার শর্ত এটাই। |
| `/ip hotspot` → `addresses-per-mac` | **1** | **2** | এটা MAC-প্রতি Host/IP-এর সংখ্যা নিয়ন্ত্রণ করে। এখন ১ থাকার কারণে একই MAC-এ দুই IP দেখা দিলেই পুরনো session কেটে যাচ্ছে। |

**গুরুত্বপূর্ণ:** `addresses-per-mac=2` করলে “এক user দুই device দিয়ে login” **অনুমোদন হয় না**। দুই device-এরMAC আলাদা; আর একই username-এর দ্বিতীয় session আটকানোর কাজ করে `shared-users=1` — সেটা অপরিবর্তিত থাকবে।

## 2. Current verified state (fresh read)

```text
/ip hotspot print
  hotspot1
    addresses-per-mac = 1
    idle-timeout      = 20m
    keepalive-timeout = none
    login-timeout     = none

/ip hotspot user profile print
  default
    shared-users      = 1
    idle-timeout      = none
    keepalive-timeout = none

/radius incoming print
  accept = true
  port   = 4799

/ip firewall filter
  *D  input accept udp dst-port=4799
      comment="Allow Torongo RADIUS PoD"
      src-address = (none)     <-- unrestricted
      packets     = 1
```

## 3. Evidence recap

Previous read-only audit (2026-12-01 21:01 → 22:56, 941 log rows) found **67 HotSpot logout lines**:

| Reason | Count |
|---|---:|
| `host removed: limiting addresses per mac` | **43** |
| `lost dhcp lease` | 20 |
| `admin reset` | 3 — old user-deletion work |
| `dhcp entry overrides dynamic one` | 1 |

Representative loop:

```text
018…581 (10.5.49.6):   logged out: host removed: limiting addresses per mac
018…581 (10.5.49.150): trying to log in by mac-cookie
018…581 (10.5.49.150): logged in
018…581 (10.5.49.150): logged out: host removed: limiting addresses per mac
018…581 (10.5.49.6):   trying to log in by mac-cookie
018…581 (10.5.49.6):   logged in
```

This loop is caused by `addresses-per-mac=1`, **not** by `shared-users`.

Also note: our earlier snapshot on **2026-11-30 18:12** had `addresses-per-mac=2`. So the proposed change is effectively **restoring the earlier value**, not inventing a new behaviour.

## 4. Recommended change plan — approval required

### Step 0 — Backup first (mandatory)

```routeros
/system backup save name=before-addresses-per-mac
```

Verify the backup file exists before applying anything.

### Step 1 — Fix the host-limit logout

```routeros
/ip hotspot set [find name=hotspot1] addresses-per-mac=2
```

**Do not change:**

```routeros
/ip hotspot user profile set default shared-users=1   # already correct — keep as is
```

### Step 2 — Optional security hardening (separate approval)

RADIUS PoD can terminate sessions. It is currently open from any source. If Torongo RADIUS sends PoD from `188.42.81.135`, restrict it:

```routeros
/ip firewall filter set [find comment="Allow Torongo RADIUS PoD"] src-address=188.42.81.135/32
```

If PoD is not used at all, safer option:

```routeros
/radius incoming set accept=no
/ip firewall filter disable [find comment="Allow Torongo RADIUS PoD"]
```

**Confirm with Torongo RADIUS owner before doing Step 2.** Step 2 is not required for the Messenger-time logout fix; it is a security cleanup.

### Step 3 — Verify after change

```routeros
/ip hotspot print
/ip hotspot user profile print
/log print follow-only where topics~"hotspot"
```

Expected result:

- `addresses-per-mac=2`
- `shared-users=1` still
- no new `logged out: host removed: limiting addresses per mac`
- active sessions stable; no reboot; no PPPoE impact

### Rollback (if anything looks wrong)

```routeros
/ip hotspot set [find name=hotspot1] addresses-per-mac=1
```

Rollback is non-disruptive and does not reboot the router.

## 5. What NOT to change

| Change | Why not |
|---|---|
| Lower `shared-users` | Already 1; lowering below 1 is not useful and would not fix duplicate-MAC host removal. |
| Set `addresses-per-mac=1` again | This is the current cause of 43 logouts. |
| Remove `mac-cookie` from `login-by` | Would break auto-login; users would have to type credentials every time. |
| Reduce `idle-timeout` back to 5m | No `timeout` logout found; 20m is safer during calls. |
| Change RADIUS server / secret / ports | RADIUS is working; one PoD log was “unknown ip”, not the repeated cause. |
| Disable IPv6 / touch PPPoE / firewall NAT / queues | Out of scope; not related. |

## 6. Nuance about MAC-based users

Logs show some sessions with username equal to MAC address, e.g. `D0:97:FE:55:DD:59`, because `mac-auth-mode=mac-as-username-and-password` and `login-by` includes `mac-cookie`. In that mode each device MAC behaves like a separate username, so `shared-users=1` cannot merge two different physical devices into one “user”.

For phone-number/RADIUS accounts (e.g. `018…581`, `016…771`), `shared-users=1` **does** enforce one active session per username. If you require strict “one human = one device” across MAC-auth too, that needs a separate RADIUS-side policy decision — not a MikroTik HotSpot host-limit change.

## 7. Bottom line

- **Recommended:** keep `shared-users=1`, change **`addresses-per-mac` 1 → 2** after backup.
- **This does not allow one user on two devices.** It only stops RouterOS from kicking a session when the same MAC legitimately has two host/IP entries.
- **Optional:** restrict/disable RADIUS PoD after confirming with RADIUS owner.
- **No change has been applied.** Give approval and I will do backup → apply → verify, with rollback ready.
