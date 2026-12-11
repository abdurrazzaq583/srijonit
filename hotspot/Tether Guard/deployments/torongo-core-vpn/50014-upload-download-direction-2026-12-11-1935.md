# 50014 - "upload besi, download kom" - live direction test (50014 ether3 hotspot)

Date: 2026-12-11 ~19:25-19:35 (+06)
Router: `vpn.torongo.app:50014` (API) / RB1100AHx2 / ROS 6.49.24 long-term

## Question
Operator reports: every user seems to get more **upload** than **download**; YouTube browsing should be download-heavy. Asked to keep the 30 Mbps package.

## Test 1 - direction of `/queue simple` fields (proved live)
Created a temporary static simple queue for the active user `10.5.61.243/32`:

```
name=TDIR-test target=10.5.61.243/32 max-limit=30000000/1000000
place-before=<hotspot-DE:39:BB:F0:0B:9C-2>
```

Result (2.5 s samples):

| t | test queue rate | test max-limit | old hotspot queue rate |
|---|---|---|---|
| 2.5 s | 1208 / 126848 | 30000000/1000000 | 462360 / 4407920 |
| 7.5 s | 318080 / 1025152 | 30000000/1000000 | 0 / 0 |
| 10 s | 455280 / 1131808 | 30000000/1000000 | 0 / 0 |

The **second** value is the one that got capped at 1 Mbps -> **`max-limit = upload/download`**, and `rate` is `upload/download` too.
Test queue was removed immediately; the dynamic queue was restored untouched.

Corroboration from counters: hotspot `active` for `10.5.61.246` was `bytes-in=23,215,608 / bytes-out=168,606,528`, and its queue `bytes` was `23210309/168256397` (same pair) -> first = upload (from client), second = download (to client).

Consequence: RADIUS sends `Mikrotik-Rate-Limit = 30M/30M`, so the router builds `max-limit=30000000/30000000` = **upload 30 M / download 30 M**. Nothing is inverted at the router - the package is symmetric.

## Test 2 - real traffic mix (60 s sampling, 7 queues)
Per-user peaks (upload / download, Mbps), from `rate`:

| queue | upload peak | download peak |
|---|---|---|
| `<hotspot-01797580074-2>` | 0.25 | **17.8** |
| `<hotspot-01797580074>` | 0.35 | **4.0** |
| `<hotspot-01853984414>` | 2.45 | **4.7** |
| `<hotspot-80:E7:69:3A:26:FB>` | 0.65 | **8.6** |

Interface totals:

```
pppoe-out1  rx 2122.5 MB (download)  /  tx 470.2 MB (upload)   -> 4.5 : 1 download
ether3      rx  251.7 MB  / tx 1211.8 MB  (tx = to clients = download)
```

Hotspot active per user (bytes-in = upload / bytes-out = download):

```
01797580074  10.5.61.239    3.1 MB /  52.0 MB
01853984414  10.5.61.241   28.3 MB /  75.4 MB
01797580074  10.5.61.242    8.1 MB / 249.2 MB
DE:39:...    10.5.61.243    8.1 MB / 240.2 MB
80:E7:...    10.5.61.244    5.7 MB / 134.7 MB
DE:39:...    10.5.61.246   23.2 MB / 168.6 MB
```

So in reality downloads are 3-30x larger than uploads, and no user reaches the 30 Mbps download cap (best peak 17.8 Mbps).

## Technical findings
1. The 30 M cap is symmetric (`30000000/30000000`), applied by RADIUS on every login; the router's local hotspot user profile has no rate-limit at all.
2. Dynamic hotspot queues **cannot** be edited (`cannot change dynamic`). A static queue placed before a dynamic one *does* take over that target (test 1), so a router-side asymmetric override is possible but per-IP and not persistent.
3. Per-user queues use `queue=default-small/default-small` (pfifo, `pfifo-limit=1000` after the earlier change) - no AQM; `hotspot-default` (SFQ) is available and would smooth shared downloads.
4. Interface health: ether1/ether3/hs_vlan/pppoe-out1 - 0 rx/tx drop, 0 errors. pppoe-out1 mtu 1480. MSS clamp both directions active (`*9` out, `*E` in, new-mss 1400).
5. MSS counters keep rising (`*9` 14741 pkts, `*E` 769 pkts) -> clamp is working.
6. Router-side line test earlier: 95 Mbps download (25 MB in 2.1 s), CPU 3-9 % idle.

## What can / cannot be done from the router
- Cannot change the RADIUS package value (dynamic queue is read-only).
- Can lower the **upload** share with a per-user static queue placed before the hotpot queue (`max-limit=10000000/30000000` = upload 10 M / download 30 M), but it must be re-created for each new IP and disappears on logout.
- Proper fix: set the package in the Torongo panel to asymmetric, e.g. **download 30 M / upload 10 M** (`Mikrotik-Rate-Limit` order is upload/download as parsed by ROS; the panel UI labels must be checked).

## Backups (unchanged from earlier)
- `pre-ether3-clean-hotspot-2026-12-11-1900.backup` / `.rsc`
- `pre-ether24-fix-2026-12-11-1905.backup` / `.rsc`

## Status
No configuration changed by these tests (the temporary queue `TDIR-test` was removed).
Waiting for panel access (torongo.app sign-in) to set the package asymmetric, or for the exact upload/download numbers to apply a router-side override.
