# EDC WAN4 (`edc_pbhs_1000255` / `pppoe-out4`) — diagnosis 2026-12-20 ~21:00 Asia/Dhaka

**Answer to "net thik moto asce na jacce na?":** হ্যাঁ — অ্যাকাউন্ট/লগইন ঠিক আছে, কিন্তু আসল ইন্টারনেট ট্রাফিক ঠিকমতো **যাচ্ছে না, আসছে না** (practically one-way/broken)।

## Evidence collected (via RouterOS API 50026, `main` default kept on stable out1)

- PPPoE dials successfully: AC `4--EDC_ROUTER--23`, local `10.195.16.217`, remote/gateway `10.195.16.1`, uptime reached several minutes.
- Small ICMP through out4 (temporary /32 test routes, since removed) worked:
  - `10.195.16.1`: 4/4 replies, 2.1 ms avg
  - `1.1.1.1`: 6/6 replies, 4.7 ms avg
  - `8.8.8.8`: 6/6 replies, 27.5 ms avg
  - So the PPPoE link and basic routing are alive.
- Live traffic counters on `pppoe-out4` (snapshot):
  - **RX ≈ 14.7 kbps** (return/download almost zero)
  - **TX ≈ 255 kbps** (also earlier snapshot RX 7.8 kbps / TX 518 kbps)
  - Compare pppoe-out1/2/3: RX 15–33 Mbps.
- 35-second counter delta on mark-routing rules:
  - out1 16.6 MB (28.7%), out2 21.3 MB (36.6%), out3 17.6 MB (30.3%), **out4 2.5 MB (4.4%)**.
- Connection-table sample (`connection-mark=wan4-conn`):
  - 859 active connections NATed via out4 IP `10.195.16.217`
  - Only **114 (13%)** had `seen-reply=true` (any reply packet)
  - **745 (87%)** had `seen-reply=false` (no reply at all) — mostly TCP/UDP stuck.

## Conclusion

- PPPoE account `edc_pbhs_1000255` / EDC line authenticates fine.
- Bulk return path / NATed user sessions through out4 fail ~87% of connections; download almost zero. Suspect EDC-side/ISP issue (return routing / upstream congestion / profile / port) — needs ISP/EDC investigation.
- Because out4 is effectively unusable for user traffic, `pppoe-out4` has been left **disabled** and `main` default stays `pppoe-out1` (d1), out2=2, out3=3, out4=4.

## Management tunnel note

- During the EDC test out4 was temporarily re-enabled with `*13` active; the router's SSTP management tunnel timed out at ~21:02 (hub log `15:02:20 connection timeout`) but auto-reconnected at ~21:03:21 via caller `103.130.174.117` (10.10.0.27). Port 50026 is reachable again.
- `pppoe-out4` was then disabled again (`running=false disabled=true`); temporary routes `TEMP-OUT4-TEST*` were removed.
- Current safe state: `main` out1 d1 active; `to-wan4` falls back to out1 d2 when out4 is disabled; mangle `*13` enabled (so 25% wan4-conn bucket falls back through out1, giving out1 ~50% / out2 25% / out3 25% until EDC is fixed).

*No credentials are stored in this file.*
