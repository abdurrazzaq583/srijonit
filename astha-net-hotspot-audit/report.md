# Astha Net — Hotspot Active Session Audit

**Router:** MikroTik (interface `hs-vlan602_HS`) · **Date:** 2026-12-03
**Question:** Why does one MAC show multiple IPs / multiple sessions, and why does MikroTik show **113** active while RADIUS + billing show **91**?

---

## ১. সংক্ষিপ্ত উত্তর (Bangla summary)

- একই MAC (`96:32:02:C6:EF:37`) এর ৩টা IP দেখাচ্ছে কারণ ওই ডিভাইস (কাস্টমারের রাউটার) বারবার **re-login** করছে, আর প্রতিবার hotspot pool থেকে **নতুন IP** পাচ্ছে — কিন্তু **পুরানো সেশনগুলো মুছে যাচ্ছে না**।
- প্রমাণ: তিনটার মধ্যে দুইটা সেশনের uptime **2d 18h** আর **1d 18h**, কিন্তু traffic **0 bps / 0 bps**। মানে ওগুলো মরা (dead) সেশন, শুধু লিস্টে পড়ে আছে। যেটা সত্যিকারের লাইভ সেটা `10.21.6.180`, uptime `00:00:02`, traffic `236 kbps / 83 kbps`।
- **113 vs 91 = 22 টা orphan (stale) সেশন**। এগুলো MikroTik-এ আছে কিন্তু RADIUS/billing ইতিমধ্যে বন্ধ করে দিয়েছে (অথবা কখনো accounting STOP পায়নি)। তাই billing কম দেখাচ্ছে — এটা ভুল না, **রাউটারে বেশি দেখাচ্ছে**।
- এটাই নিয়ম: **Router > RADIUS** মানে "রাউটারে ঝুলে থাকা সেশন"। উল্টোটা (RADIUS > Router) হলে বোঝা যেত accounting START miss হচ্ছে।
- মূল কারণ: hotspot-এ `keepalive-timeout` বন্ধ/বেশি, RADIUS accounting stop ঠিকমতো না আসা, এবং CoA/Disconnect-Message কাজ না করা।
- ফিক্স: নিচের সেকশন ৬ এর ধাপগুলো (প্রথমে stale সেশন ক্লিন, তারপর keepalive-timeout + RADIUS accounting/DM ঠিক করা)।

---

## ২. What the screenshot actually shows

| MAC | IP | Uptime | RX | TX | Verdict |
|---|---|---|---|---|---|
| 96:32:02:C6:EF:37 | 10.21.2.139 | 2d 18:02:59 | 0 bps | 0 bps | **dead / orphan** |
| 96:32:02:C6:EF:37 | 10.21.3.190 | 1d 18:07:46 | 0 bps | 0 bps | **dead / orphan** |
| 96:32:02:C6:EF:37 | 10.21.6.180 | 00:00:02 | 236.1 kbps | 83.8 kbps | **live session** |

Three rows, one MAC, same interface `hs-vlan602_HS`, **different /24s** (10.21.**2**.x, 10.21.**3**.x, 10.21.**6**.x).

Two facts follow from this:

1. **The address pool is larger than a single /24** (most likely `10.21.0.0/16` or a set of /24s). So every reconnect hands out a *different* IP from a random part of the range. That is why one MAC can sit on three different subnets — it is not three devices.
2. **The old rows never die.** A dead session with `0 bps` and `2d` uptime is not a "second device". It is a session the router never tore down.

The row carrying traffic (the `H` one, 2 seconds old) is the real, current session. The other two are ghosts.

---

## ৩. Reconciling 113 vs 91

```
MikroTik  /ip hotspot active   = 113   (local session table, per-session entries)
RADIUS    accounting active    =  91   (sessions with an open START, no STOP yet)
Billing   "active users"       =  91   (de-duplicated per user)
                                  ---
Difference                     =  22   = orphaned local entries
```

Why the router is the one that is "too high":

- A hotspot entry is created on **login** and removed on **logout / accounting STOP / keepalive timeout / Disconnect-Message**.
- If the customer's link drops silently (power cut, CPE reboot, Wi-Fi drop, PPPoE flap) **and** the router does not detect it, the entry stays forever.
- RADIUS/billing, meanwhile, closes the session on its own idle/session timeout — or never got the START at all and simply doesn't count it.
- Result: **router accumulates ghosts, RADIUS/billing shows the truth.**

22 ghosts against 91 real users (~24% inflation) is exactly what a few days of un-cleaned reconnects looks like.

> Rule of thumb for this setup:
> - `Router > RADIUS` → stale local sessions (this case).
> - `Router < RADIUS` → accounting START not reaching RADIUS (wrong secret / port / `use-radius` off / interim-update off).
> - `Router = RADIUS` but billing lower → billing is de-duplicating multi-login usernames.

---

## ৪. Root causes, ranked by likelihood

### 4.1 `keepalive-timeout` disabled or too long  ← **most likely**
In RouterOS, `/ip hotspot` `keepalive-timeout` defaults to **`00:00:00` (disabled)** on many builds. With it disabled, a client that vanishes is *never* removed — the entry lives until the router reboots. That produces exactly the `2d 18h / 0 bps` rows.

### 4.2 RADIUS accounting STOP never arrives
If the billing closes a user (expiry, manual disconnect, package change) but the **Acct-Stop** or **Disconnect-Message (DM, UDP 3799)** doesn't reach the router, the local session stays. Next login → new session, new IP, same MAC → duplicates.

### 4.3 Re-login without teardown (cookie / http-chap)
When a CPE re-authenticates (e.g. after reboot) the router can create a **new** session while the old one is still in the table. On a large pool the new session lands in a different /24 — matching the screenshot.

### 4.4 Multiple devices behind one CPE
If the customer's router is in **bridge/AP mode** (not NAT), every phone/laptop logs into the hotspot separately, all sharing the CPE's WAN MAC → one MAC, many IPs, many sessions. This is a *design* issue, not a bug.

### 4.5 MAC cloning / spoofing
Less likely here (the IPs are all from the same pool and the interface is identical), but worth excluding — some cheap CPEs clone the WAN MAC across units.

### 4.6 `Simultaneous-Use` not enforced
If the billing sends `Simultaneous-Use = 1` but the router isn't rejecting the second login, duplicates are allowed by design.

---

## ৫. Verify on the router (read-only, safe)

Run these in Winbox → New Terminal / SSH. Nothing here changes config.

```rsc
# 1) Total local sessions
/ip hotspot active print count-only

# 2) The exact MAC from the screenshot
/ip hotspot active print detail where mac-address="96:32:02:C6:EF:37"

# 3) Is keepalive-timeout disabled?
/ip hotspot print detail

# 4) Is RADIUS accounting actually enabled for this hotspot?
/ip hotspot profile print detail
/radius print detail

# 5) Is the router receiving accounting at all? (watch a few minutes)
/log print where topics~"radius"

# 6) Is CoA/DM (disconnect) accepted?
/radius incoming print
```

Or just run the ready-made script: **`routeros-audit.rsc`** (read-only — it only prints).

Expected findings if my diagnosis is right:
- `keepalive-timeout=00:00:00`
- a pile of rows with `bytes-in=0 bytes-out=0` and uptime measured in days
- several MACs with 2–4 entries each

---

## ৬. Fix plan

### Step 1 — Clean the 22 ghosts now (safe, targeted)
Never blanket-remove by `bytes=0` — that kills legitimately idle users. Remove only **old + completely silent** entries:

```rsc
# preview first (dry run)
/ip hotspot active print detail where mac-address="96:32:02:C6:EF:37"
```

Then use `routeros-cleanup.rsc` (has a `dryRun` flag, default `true` — it only lists). When the list looks right, set `dryRun false` and run again.

### Step 2 — Enable keepalive timeout (the real fix)
```rsc
/ip hotspot set [find] keepalive-timeout=00:10:00
```
10 minutes is a sane value for a hotspot. Dead entries then disappear on their own.

Also confirm an idle timeout exists:
```rsc
/ip hotspot print detail
# idle-timeout should be e.g. 00:05:00, not 00:00:00
```

### Step 3 — Make RADIUS accounting reliable
```rsc
/ip hotspot profile set [find name="hsprof1"] use-radius=yes
/radius set [find] accounting-backup=no timeout=3s
```
- Confirm the billing/RADIUS server is receiving **Interim-Update** (every 5–10 min). Interim updates are what let the RADIUS side know a session is still alive — and let it detect dead ones.
- Check the shared secret and that UDP 1812/1813 are open both ways.

### Step 4 — Make disconnect work (CoA / DM)
- On the RADIUS/billing side, enable **Disconnect-Message** to `router-ip:3799` with the correct secret.
- RouterOS must have `radius incoming` accepting on 3799 (see step 5.6 above).
- Without DM, every expiry/manual logout leaves a ghost behind — this is the #1 reason billing and router drift apart.

### Step 5 — Enforce one session per user
```rsc
/ip hotspot user profile print detail
# check shared-users / "Simultaneous-Use" from RADIUS
```
If the billing expects 1 login per package, the router must enforce it, otherwise the same account legitimately opens N sessions.

### Step 6 — Stop the CPE-bridge problem (if 4.4 applies)
For customers whose router is in bridge mode, put the CPE in **NAT/router mode** (or bind the hotspot login to the CPE's MAC only). Then one household = one session, and the active count becomes meaningful.

### Step 7 — Monitor so it never drifts again
Schedule a 5-minute logger:
```rsc
/system scheduler add name=hs-count interval=5m \
  on-event="/log info \"hs-active=\$[/ip hotspot active print count-only]\""
```
Then compare `/log` counts against the billing dashboard once a day. A gap that keeps growing = step 3/4 is still broken.

---

## ৭. After the fix — expected result

| Metric | Before | After |
|---|---|---|
| Router active | 113 | ~91 |
| Orphan entries | 22 | 0–2 |
| Same MAC, multiple IPs | common | rare (only real multi-device) |
| Router vs billing gap | +22 | ±1–2 |

---

## ৮. Files in this folder

| File | Purpose |
|---|---|
| `report.md` | This report |
| `routeros-audit.rsc` | Read-only diagnostics — prints duplicate MACs, duplicate usernames, stale sessions, RADIUS/hotspot config |
| `routeros-cleanup.rsc` | Removes old + silent sessions; `dryRun` defaults to `true` |

**How to run a script:** Winbox → *New Terminal* → paste the file contents → Enter. Or upload the `.rsc` via *Files* and run `/import file-name=routeros-audit.rsc`.

---

## ৯. One-line answer for the boss

> Router-এ 113 দেখাচ্ছে কারণ ২২টা পুরানো সেশন মরে গিয়েও টেবিলে পড়ে আছে (keepalive-timeout বন্ধ + RADIUS disconnect কাজ করছে না)। আসল কাস্টমার ৯১ জন — billing ঠিকই দেখাচ্ছে। একই MAC-এর ৩টা IP মানে ওই CPE দুই দিনে দুইবার reconnect করে দুইবার নতুন IP নিয়েছে, পুরানো সেশনগুলো কেউ মুছেনি।
