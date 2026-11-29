# Mikroitk Configure

XAMPP-compatible MikroTik RouterOS API provisioning wizard. The current release implements Hotspot, PPPoE Server and Hotspot RADIUS setup. The Static module is reserved for the next phase.

The PPPoE wizard configures a DHCP, PPPoE, or static WAN uplink, source NAT, remote address pool, bandwidth profile, access-concentrator server, and first PPP secret. Every step reads live RouterOS state and blocks known configuration conflicts before applying changes.

## Preset module

The **Preset** navigation entry is a WinBox (GUI) walkthrough for bringing a brand-new MikroTik online. It needs no router connection and covers four steps:

1. **WAN Port Setup** — `IP → DHCP Client`, ISP-facing port, `Add Default Route = yes`, `Use Peer DNS = yes`, then wait for `bound`.
2. **LAN Port & Local IP Setup** — `IP → Addresses`, `192.168.88.1/24` on the LAN-facing port (create a bridge first when a switch spans several ports).
3. **DHCP Server Setup** — the `IP → DHCP Server → DHCP Setup` wizard, interface, address space, gateway, handout range, DNS and lease time.
4. **NAT / Masquerade Setup** — `IP → Firewall → NAT`, `chain=srcnat`, `out-interface` the WAN port, `action=masquerade`.

Once all four are applied the local network has internet, and the ISP-supplied SSTP client work under `PPP → SSTP Client` can be completed.

## Radius module

The **Radius** navigation entry is a real configuration wizard, not a read-only guide. It needs a live router connection and applies every step through the RouterOS API, so the MikroTik ends up talking to an external RADIUS-based API billing server. On connect the module scans `/radius`, `/radius incoming`, the Hotspot server profiles, the Hotspot user profiles and the firewall, and shows the current state; existing secrets are only ever returned masked.

Each step runs **Analyze** first (no writes, returns errors and warnings) and only enables **Save** when the analysis passes:

1. **Radius server** — adds or updates `/radius add address=... secret=... service=hotspot authentication-port=1812 accounting-port=1813 timeout=300ms`. Warns when the address sits in a local subnet, when the entry already exists (update path), and when the ports collide.
2. **Hotspot profile** — `/ip hotspot profile set [find name=...] use-radius=yes radius-accounting=yes radius-interim-update=5m nas-port-type=wireless-802.11`, plus the optional MAC format, default domain and location name. Blocks the step when the profile does not exist or no `/radius` entry carries `service=hotspot`.
3. **Mikrotik-Group user profile** — creates or updates `/ip hotspot user/profile` under exactly the group name the billing panel sends, with shared users, rate limit, session timeout and idle timeout. The wizard warns when the name already exists, because a mismatch between the panel's group name and the local profile makes RouterOS ignore the returned attributes.
4. **CoA / Disconnect** — `/radius incoming set accept=yes port=1700` so the panel can change rates mid-session or disconnect a user when a package expires. RouterOS only accepts these from addresses listed in `/radius`, and the step refuses to run before step 01.
5. **Firewall** — one `input` chain rule allowing UDP `1700,1812,1813` restricted to the billing server's `src-address`, tagged `Radius from billing` so re-runs update the same rule instead of stacking duplicates.

The finish panel summarises what was applied, and **Scan Radius configuration again** re-reads live router state. Applied steps are stored in the PHP session, so leaving the module and coming back restores the form values, the done markers and the furthest step reached.

PPPoE RADIUS is not covered yet; the module states this explicitly and the commands differ (`/ppp aaa set use-radius=yes accounting=yes interim-update=5m`).

## Router preparation

Enable the API service and permit this computer's IP through the router firewall:

```routeros
/ip service set api disabled=no port=8728
```

For API-SSL, configure a RouterOS certificate and enable the `api-ssl` service (normally port `8729`). Use a dedicated RouterOS user with only the permissions needed to configure the router rather than the main admin account.

## Open

This computer's Apache port 80 is already assigned to other named virtual hosts. Double-click `start-local.bat`, which starts the application with XAMPP's PHP on port 8091 and opens:

`http://127.0.0.1:8091/`

Alternatively, add a dedicated Apache virtual host whose document root is `C:/xampp/htdocs/Mikroitk Configure`.

The application stores router credentials only in the PHP session. Closing/disconnecting the session removes them. No database is required.
