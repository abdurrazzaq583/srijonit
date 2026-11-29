<?php

return [

    /*
    |---------------------------------------------------------------------------
    | Hotspot HTTP API ("Login by HTTP")
    |---------------------------------------------------------------------------
    |
    | MikroTik Hotspot has no native option that posts a client's credentials to
    | an arbitrary billing URL. What it does offer is a fully replaceable login
    | page plus `use-radius`. This module is the billing half of that setup:
    | the router's login page posts to `/api/hotspot/auth`, billing answers
    | Accept/Reject, and the browser is handed back to the router to finish the
    | login.
    |
    | The endpoint is machine-facing (a router or a custom login page calls it,
    | not an admin), so it authenticates with a shared "router key" instead of a
    | session. When the key is empty the route stays closed rather than
    | accepting everyone.
    |
    */

    'enabled' => env('HOTSPOT_API_ENABLED', true),

    /*
    | Shared key the router's login page sends as `token` (or the
    | `X-Hotspot-Token` header). It is visible to clients because it is baked
    | into the login page, so treat it as a router identifier, not an admin
    | password: rotate it from Settings -> Hotspot API if it is abused.
    */
    'token' => env('HOTSPOT_API_TOKEN'),

    /*
    | Default reply format when the caller does not send `format`:
    |   text      Auth=Accept / Auth=Reject (script-friendly)
    |   json      {"auth":"accept", ...}
    |   redirect  302 back to the router's link-login-only
    */
    'format' => env('HOTSPOT_API_FORMAT', 'text'),

    /*
    | How billing grants access once it has said yes:
    |   auto    RADIUS when the router uses it, otherwise a local MikroTik user
    |   radius  always write radcheck/radgroupreply
    |   api     always write the local user through the MikroTik API
    */
    'mode' => env('HOTSPOT_API_MODE', 'auto'),

    /*
    | When true, an accepted login is pushed to the router (or RADIUS) before
    | the reply is returned, so the handoff cannot race the credential write.
    | Turn it off for a pure "billing says yes/no" deployment.
    */
    'provision' => env('HOTSPOT_API_PROVISION', true),

    /*
    | Minimum Session-Timeout sent back for an account close to expiry, so a
    | client is not disconnected a second after logging in.
    */
    'session_grace' => (int) env('HOTSPOT_API_SESSION_GRACE', 60),

];
