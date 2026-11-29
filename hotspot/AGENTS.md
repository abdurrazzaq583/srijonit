# Project notes (agent memory)

## Keyword: `asthalock`

If the user says **"asthalock"** (or asks about *Astha Net* AP / outdoor AP / AP কেনা), read:

```
.astha/asthalock.md
```

That file is the locked record of the Astha Net outdoor-AP / hardware-selection discussion
(1 km range reality, IP68 vs sunlight/heat, model shortlist, installation rules, P2P options).

Rules for this keyword:
- Treat `asthalock` as a pointer, not a request to change anything.
- It is **advice content only** — no router or AP configuration was applied for it.
- Answer in Bangla, keep technical terms in English (same as that thread).

## Keyword: `loginlock`

If the user says **"loginlock"** (or asks about the R-net Service hotspot login page /
"Radius Login" / login error messages), read:

```
.astha/loginlock.md
```

That file is the locked record of the finished R-net Service login page: the 6 service cards
(order + links), the per-card colors, the Bangla+English MikroTik error translation table, and
the simulator copy used for testing.

Rules for this keyword:
- The page is **DONE and locked** — do not restyle, re-order cards, or reword errors unless the
  user explicitly asks.
- `Radius Login/` holds the saved copy + zip; `Radius Login Simulator/` is test-only and must
  never be uploaded to the router.
- Answer in Bangla, keep technical terms (MikroTik, MAC, RADIUS) in English.

## Keyword: `version1`

If the user says **"version1"** (or "version 1 ফিরিয়ে দাও" / asks to go back to the old
login page), read:

```
.astha/version1lock.md
```

That file is the frozen snapshot of login-page v1 (service cards were plain external links,
no register/voucher/self-care modal flows). The actual files live in `.astha/version1/`.

Rules for this keyword:
- **Restore, don't rebuild.** Copy the 4 files back from `.astha/version1/` — do not re-create
  v1 from memory.
- Never edit anything inside `.astha/version1/`.
- Answer in Bangla, keep technical terms in English.

## Keyword: `version2`

If the user says **"version2"**, read `.astha/version2lock.md` (register/voucher/self-care
modal flows: mobile → OTP → PIN → package → payment).
