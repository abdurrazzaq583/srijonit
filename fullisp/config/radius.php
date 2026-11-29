<?php

return [

    /*
    |---------------------------------------------------------------------------
    | FreeRADIUS
    |---------------------------------------------------------------------------
    |
    | When enabled, the platform keeps the standard FreeRADIUS tables in sync
    | with active subscriptions, and `RadiusService` can talk to the daemon
    | directly for authentication and accounting probes.
    |
    */

    'enabled' => env('RADIUS_ENABLED', false),

    'server' => env('RADIUS_SERVER', '127.0.0.1'),

    'auth_port' => (int) env('RADIUS_AUTH_PORT', 1812),

    'acct_port' => (int) env('RADIUS_ACCT_PORT', 1813),

    'secret' => env('RADIUS_SECRET', 'testingsecret'),

    'timeout' => (int) env('RADIUS_TIMEOUT', 5),

    /*
    |---------------------------------------------------------------------------
    | Group naming
    |---------------------------------------------------------------------------
    |
    | Every subscriber is placed in a group whose name matches their
    | subscription, so the rate limits in `radgroupreply` are sent to the
    | router per package rather than being hard-coded in its configuration.
    |
    */

    'group_prefix' => env('RADIUS_GROUP_PREFIX', 'sub'),

    /*
    |---------------------------------------------------------------------------
    | Password storage
    |---------------------------------------------------------------------------
    |
    | The `radcheck` attribute decides how FreeRADIUS compares a subscriber's
    | password, so the stored value has to match the attribute exactly:
    |
    |   Crypt-Password  a crypt(3) hash ($6$rounds=...$salt$hash for SHA-512),
    |                   which the `pap` module recognises and compares by
    |                   hashing the presented password. This is the default
    |                   because it keeps the plaintext out of the database.
    |
    |   Cleartext-Password  compared literally, so only ever store the
    |                   plaintext itself. Use this only if the server needs
    |                   it, and be aware the password sits in the table.
    |
    | Note that the attribute name must exist in the daemon's dictionary.
    | FreeRADIUS 3.2.8 does not define "SHA512-Password" at all, and an
    | unrecognised name makes the sql module discard the whole check list
    | ("Failed to create the pair") so that every login is rejected. The
    | names it does define for crypt(3) values are Crypt-Password,
    | MD5-Password, SHA-Password, SHA1-Password, SSHA-Password and
    | SHA2-Password - and only Crypt-Password understands the $6$ form.
    |
    | Storing a bcrypt hash under any of these will never authenticate.
    |
    */

    'password_attribute' => env('RADIUS_PASSWORD_ATTRIBUTE', 'Crypt-Password'),

    'password_rounds' => (int) env('RADIUS_PASSWORD_ROUNDS', 10000),

    /*
    |---------------------------------------------------------------------------
    | On-demand provisioning
    |---------------------------------------------------------------------------
    |
    | Subscribers are created in billing, not in RADIUS: the daemon only learns
    | about them when they actually ask to log in. FreeRADIUS calls the
    | authorize endpoint with this token to get the billing answer ("yes" means
    | go ahead and write the RADIUS rows), so the endpoint must never answer
    | without it - it can hand out a full set of credentials.
    |
    */

    'authorize_token' => env('RADIUS_AUTHORIZE_TOKEN'),

];
