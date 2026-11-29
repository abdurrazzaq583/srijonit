# Google Play — Data Safety Form Guide (Net Finder)

This is a step-by-step answer sheet for **Play Console → App content → Data safety**.
Net Finder does not collect or transmit any of the data types the Play form
enumerates (location, personal info, financial, health, messages, media,
contacts, calendar, web-browsing content, device identifiers). Almost every
category answer is therefore "No".

> Deadline note: the Data safety section is mandatory before you can publish.
>
> Accuracy note: the app DOES route DNS via Cloudflare 1.1.1.1 / Google 8.8.8.8,
> forwards normal app traffic to its intended destinations, and — only when the
> user enables the opt-in toggle — sends a *destination* IP (a public server
> address) to `ipwho.is`. None of these transmissions is one of the form's user
> data types, so they do not force a "Collected/Shared = Yes" answer. They are
> disclosed in the VPN access disclosure, this guide's notes, and the privacy
> policy instead.

---

## Section 1 — Data collection and security

**Q: Does your app collect or share any of the required user data types?**
➡️ **No** *(recommended default — see decision note)*

> **Decision note — read before answering.** Neither answer below is a *verified
> Google outcome* — Play decides the checkbox; make the call in the Console with
> this reasoning in hand. Both options disclose the same real network behavior
> (in-app disclosure + policy), so the answer only changes which box you tick:
> - **Option A (recommended) — "No."** There is **no clean enumerated data type**
>   for what leaves the device: a remote *server* IP (a public address, not the
>   user's device identity), DNS resolved by the *user's own* apps, and
>   payloads forwarded unread. "No" is the definitionally-closest answer, and the
>   VPN declaration + privacy policy + in-app disclosure carry the transparency
>   duty (see §3b).
> - **Option B (conservative) — "Yes."** Only if you want to over-declare. The
>   closest — and still imperfect — mapping for the **opt-in** destination-IP
>   lookup is **Device or other IDs** (`IP address`), marked: *ephemeral (not
>   stored)* · *optional / user consent* · *encrypted (HTTPS)*. Note honestly:
>   even this is contested, because the value is a remote server address, not the
>   user's device, and DNS-query / source-IP metadata has **no** enumerated type
>   at all. That gap is itself evidence that Option A is the more accurate answer.
>
> Either way, the source-IP/DNS metadata caveat (ipwho.is and DNS resolvers can
> see the device's egress IP / queried domains as any service does) is already
> stated in the privacy policy and §3b. Transparency is satisfied regardless of
> which answer you choose.

**Q: Is all of the user data collected by your app encrypted in transit?**
➡️ This question is shown **only if you marked a data type as collected**. With
the "No collection / No sharing" answers it does not apply. (If you ever choose
to declare the opt-in destination-IP lookup: it uses HTTPS/TLS, so "Yes" — but
note the ICMP ping test has no encrypted payload and the tunnel may forward
other apps' cleartext traffic, which the app does not control.)

**Q: Do you provide a way for users to request that their data be deleted?**
➡️ **N/A** *(no user data is stored off-device; on-device data is removed when
the user clears app data or uninstalls).*

**Q: Do you commit to following the Play Families policy?**
➡️ Only if you target children — Net Finder is **not** directed at children, so
this does not apply.

---

## Section 2 — Data types

For **every** category below choose **"No, data is not collected"** and
**"No, data is not shared"**:

| Category | Answer |
|---|---|
| Location (approx. / precise) | Not collected |
| Personal info (name, email, phone, address, IDs) | Not collected |
| Financial info | Not collected |
| Health & fitness | Not collected |
| Messages (SMS/MMS/email/other) | Not collected |
| Photos & videos | Not collected |
| Audio files / voice | Not collected |
| Files & docs | Not collected |
| Calendar | Not collected |
| Contacts | Not collected |
| App activity (interactions, in-app search, installs) | Not collected |
| Web browsing | Not collected |
| App info & performance (crash logs, diagnostics) | Not collected |
| Device or other IDs | Not collected |

**Why "not collected"?** Collected data means data transmitted **off the device**.
Net Finder keeps all flow statistics, ping logs and caches **locally in memory /
app-private storage** and sends them nowhere. Therefore it is not "collected".

---

## Section 2b — Optional: on-device-only processing (transparency)

Play also lets you declare data your app **reads on the user's device without
transmitting it**. Declare these to avoid an "under-declaration" flag from the
automated QUERY_ALL_PACKAGES scan:

| On-device-only data | Answer |
|---|---|
| App activity → Installed apps | **Yes — processed on device, not transmitted.** Net Finder reads the installed-app list to map each captured network flow to the owning app (icon + name). Data never leaves the device. |
| App info → Device info used for the dashboard | Yes — processed on device (RAM, storage, CPU, gateway/DNS/private IP shown in the UI only). |

Keep the main **Section 2** answers at "Not collected / Not shared" throughout;
this extra section is purely informational.

---

## Section 3 — Points to double-check (reviewer traps)

1. **IP addresses / network state** — used locally to display diagnostics; your
   own connection data is not transmitted to you. Leave as *not collected*.
2. **GeoIP lookup (ipwho.is)** — **off by default.** Only if the user enables
   "Country/ISP lookup" in the app menu does the app send the **destination** IP
   of each newly seen connection to the public `ipwho.is` API (HTTPS) and perform
   a reverse-DNS lookup, to label country/ISP in the UI. This is a public
   *server* address, contains no personal identifier, and is not stored by you.
   This does **not** constitute collecting *user* data. The default-OFF behavior
   is stated in the in-app "VPN access disclosure" dialog.
3. **Speed test (Cloudflare)** — uploads/downloads anonymous test bytes; no
   identifier is attached.
4. **Diagnostic report share** — happens only when the user taps Share, through
   the user's chosen app. You receive nothing.
5. **Crash reporting** — the app uses **no** third-party crash/analytics SDK. If
   you later add Firebase Crashlytics or similar, you must come back and update
   this form (it would become "App info & performance → Crash logs → collected").

---

## Section 3b — Why the answer is "No", and exact rebuttals if a reviewer challenges

The "No" is a reasoned position, not an assumption. Play's form defines a data
type as **collected** only when your app **transmits it off the device**, and
the enumerated types are *user data* (location, personal info, messages, media,
contacts, calendar, browsing, device identifiers, etc.). Walk through every
off-device byte:

| Off-device flow | Is it an enumerated *user data* type? |
|---|---|
| Ping (`ICMP` to a host the user chooses) | No — packet to a user-chosen destination; no user data in it |
| Speed test (TLS to `speed.cloudflare.com`) | No — anonymous transfer bytes, no identifier attached |
| Opt-in destination-IP lookup (`ipwho.is`, HTTPS, off by default) | No — the payload is a **public server address**, not the user's data |
| DNS route via `1.1.1.1` / `8.8.8.8` | No — domains are resolved *by the user's own apps*; the app does not read or retain DNS output |
| Forwarded app traffic (transparent relay to original destination) | No — the app does **not** read, parse, store, or log payloads; the user's apps send it exactly as they would without Net Finder |

**Rebut A — "approximate location":** Net Finder never determines the *user's*
location. GeoIP labeling targets **destination server addresses** (public
infrastructure), displayed in the UI; the user's coordinates are never computed
or transmitted anywhere. Answering "approximate location: No" is correct.

**Rebut B — "DNS/forwarding = sharing user data":** Sharing under Play's
definitions means our app providing user data to a third party. DNS resolution
is performed by the user's own apps through resolvers we only configure — the
app takes no copy of the queries. Forwarded payloads pass through unread and
unretained (a transparent relay, identical to the user browsing without this
tool). Neither is a "collected or shared data type" in the form.

**Rebut C — "ephemeral transmission still counts":** Transmission counts only
for the **enumerated user data types**. Payloads that are never one of those
types (public server IPs, anonymous speed-test bytes, DNS of the user's own
apps) do not trigger a declaration. The in-app VPN disclosure, the privacy
policy, and this guide disclose these flows; Play's disclosure requirement is
met there, not by the per-category "Yes" flags.

---

## Section 3c — QUERY_ALL_PACKAGES: why `<queries>` is NOT a sufficient alternative

Keep this text ready in case a reviewer asks why the narrower `<queries>`
mechanism cannot replace the permission:

> App UIDs are observed dynamically from the kernel's connection tables during
> live capture. It is impossible to know in advance which packages will be seen,
> so `<queries>` (which requires pre-declaring specific package names or intents)
> cannot list them. Without broad visibility, `PackageManager` returns empty for
> every observed UID on Android 11+, and the core per-app attribution feature
> breaks — every connection would display as "Unknown app". The permission is
> used solely to resolve UID → package name/label/icon for the traffic grid, and
> the list never leaves the device. In an appeal we can additionally point to the
> graceful fallback: if the permission were removed, the app would show
> "Unknown app (UID xxxx)" and all other features keep working.

---

## Section 4 — App content forms to complete alongside Data safety

| Form | Answer |
|---|---|
| Privacy policy | Provide the public URL of `privacy-policy.html` |
| Ads | **No ads** |
| App access | All functionality available without login (no credentials needed) |
| Content rating questionnaire | Utility / Productivity; no UGC, no ads, no IAP → *Everyone / PEGI 3* |
| Target audience | 13+ (not designed for children) |
| News app | No |
| COVID-19 contact tracing | No |
| Data safety | This guide |
| **QUERY_ALL_PACKAGES declaration** | Must be declared — the app's core function (per-app traffic attribution) requires it. See note below. |
| **VPN / VpnService declaration** | Must be declared — used only for on-device diagnostics, no traffic redirection to external servers. |

### QUERY_ALL_PACKAGES declaration (App content → Sensitive permissions)
Explain that the permission is used to map each captured network flow to the app
that owns it, so the Traffic screen can display the app name and icon. Choose the
closest approved use case (e.g. *device-network / security & anti-virus* or
*device search / file management* category that matches) and paste the review
notes from `docs/STORE_LISTING.md`.
