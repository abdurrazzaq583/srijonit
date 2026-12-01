# HotSpot local users — origin audit (`vpn.torongo.app:50004`)

- **Audit time:** 2026-12-01 22:46 (Asia/Dhaka), router uptime 8h 7m
- **Method:** direct RouterOS API login to `vpn.torongo.app:50004` as `mamun` (source `10.10.0.1` over `Torongo-VPN`). **Read-only** — no user, profile, PPPoE, RADIUS or firewall change was made during this audit.
- **Question:** why do phone-number HotSpot users exist on a router that uses RADIUS, and who created them?

## 1. Current state (right now)

| Item | Finding |
|---|---|
| Local HotSpot users | **1 only** — `default-trial`, server `all`, no password, profile default |
| The 6 phone-number users from the screenshot | **all absent** — exact-name queries return 0 rows |
| HotSpot `admin` user | **absent** (removed 2026-12-01 22:13:21) |
| RADIUS | enabled — `service=login,hotspot`, `address=188.42.81.135`, comment `Torongo RADIUS Cloud` |
| HotSpot profiles | `default` and `hsprof1`: `use-radius=yes`, `radius-accounting=yes` |
| System scripts / scheduler | none |

Masked names from the screenshot: `017…649`, `017…753`, `017…444`, `019…330`, `018…754`, `018…738`.

## 2. Log evidence (who touched them)

Log buffer starts **2026-12-01 20:51:28**. Relevant entries:

| Time | Event | Actor / source |
|---|---|---|
| 20:55:50 | `user mamun logged in via winbox` | `103.158.158.106` |
| 20:56:19, 20:58:18 | `hsprof1 changed` → `html-directory=NEW`, `mac-auth-mode=mac-as-username-and-password`, `use-radius=yes` | winbox `mamun@103.158.158.106` |
| 21:00:36 | hotspot user `017…649` changed (`*7`, `server=all`) | winbox `mamun@103.158.158.106` |
| 21:02:19 / 21:02:36 | `019…330` changed `server=all` → `server=hotspot1` | winbox `mamun@103.158.158.106` |
| 21:02:42 / 21:03:15 | `017…649` changed `server=hotspot1` → `all` | winbox `mamun@103.158.158.106` |
| 21:03:23 / 21:03:32 | users `017…649`, `019…330` changed (cookie cleanup) | **API** `mamun@10.10.0.1` |
| 21:04:08–21:04:32 | `018…738` (`*6`), `018…754` (`*5`), `017…444` (`*3`), `017…753` (`*2`) all set `server=hotspot1`, profile `default`, `disabled=no` | winbox `mamun@103.158.158.106` |
| 21:07:12–21:07:17 | all six repeatedly toggled `disabled=yes` → `disabled=no` | winbox `mamun@103.158.158.106` |
| **21:07:30** | **all six removed**: `*2, *3, *4, *5, *6, *7` | winbox `mamun@103.158.158.106` |
| 21:47:03 | `user FBSupport logged in via winbox` | `103.158.158.106` |
| 22:07:18 | `user mamun logged in via winbox` | `10.10.0.1` (VPN) |
| **22:08:50** | **router user `Torongo` added, `group=full`** | winbox `mamun@10.10.0.1` |
| 22:13:21 | hotspot user `admin` removed (`*1`) | winbox `mamun@10.10.0.1` |
| 22:14:09 | `hsprof1 changed` → `login-by` gained `mac-cookie`, `html-directory=NEW`, `mac-auth-mode=mac-as-username-and-password` | winbox `mamun@10.10.0.1` |

The **only** "added" entry in the current log is the router user `Torongo`. There is no `hotspot user … added` entry in the retained log window — those creations happened before 20:51:28.

## 3. Answer to the three questions

**Who created them?** The retained log cannot prove the original creation (it predates the buffer), but the same operator — **`mamun` via Winbox from `103.158.158.106`** — was actively editing, enabling/disabling and finally **deleting all six users on 2026-12-01 at 21:07:30**. Their IDs `*2`–`*7` show they were created after the built-in `*0`/`*1` users. Creation by RADIUS is impossible: RADIUS authenticates/accounting sessions; it never writes local `/ip hotspot user` entries.

**Why were they created?** They are **local HotSpot override/trial-style accounts** named after mobile numbers, all on `profile=default` (none used `hsprof1`), with `server` flip-flopping between `all` and `hotspot1`. They were toggled on/off several times and deleted within about 7 minutes — this pattern is manual troubleshooting/testing or temporary manual access, **not** a RADIUS/billing-generated customer list.

**Did our Tether Guard work create them?** No. Our only writes were on 2026-11-30 18:38:50 — `/system backup save` and 6 `/ip firewall mangle` rules by `api:mamun@10.10.0.1`. No HotSpot user was added, changed or removed by that work.

## 4. Points that deserve attention

1. **`Torongo` router user with `group=full` was added today at 22:08:50** by `mamun@10.10.0.1`. Current full-privilege router users: `mamun`, `hasan`, `Torongo` (and disabled `MOL`). If this account was not authorised, remove it.
2. `hsprof1` was changed today twice (20:56/20:58 from public IP, 22:14 from VPN): `html-directory=NEW` (was `AUR`), `login-by` now includes `mac-cookie`, `mac-auth-mode=mac-as-username-and-password` (was `mac-as-username`). This affects MAC-based auto-login behaviour and the login page directory — verify with whoever made the change.
3. `FBSupport` (group `write`) logged in from public IP `103.158.158.106` at 21:47.
4. Log buffer only goes back to 20:51:28, so older creation events are no longer recoverable from the router.

## 5. Bottom line

- **RADIUS is active** (`188.42.81.135`, Torongo RADIUS Cloud) for `login,hotspot`, and both HotSpot profiles use it.
- The phone-number users were **local, manually managed accounts**, not RADIUS accounts.
- They were **edited and then deleted by `mamun` from `103.158.158.106` on 2026-12-01 21:07:30**; the original creation event is outside the retained log window.
- **Right now only `default-trial` remains** — the screenshot is stale.
- No change was made during this audit.
