-- End-to-end check that the app and FreeRADIUS agree on the subscriber.
-- Run this after `php artisan radius:sync` and before blaming the daemon.
--
--   mysql -u root -p fullisp_platform < verify.sql

-- 1. The daemon's account can actually read what the app writes.
--    Any row here is a grant problem, not a FreeRADIUS problem.
SELECT 'can radius read radcheck' AS check_name, COUNT(*) AS rows_seen
FROM radcheck;

-- 2. Passwords must be stored as SHA-512 crypt under Crypt-Password for the pap
--    module to compare them. SHA512-Password is not a real FreeRADIUS attribute;
--    Crypt-Password is, and the pap module hashes whatever arrives and compares
--    it against this value. Two valid encodings exist: the bare $6$ form (86
--    chars) and the costed $6$rounds=N$ form this app writes
--    (RADIUS_PASSWORD_ROUNDS=10000 gives 119 chars). Anything else means the app
--    is writing Cleartext-Password, or the package was granted an
--    already-hashed value.
SELECT
    username,
    attribute,
    LEFT(value, 7)  AS scheme,
    LENGTH(value)   AS value_length,
    CASE
        WHEN attribute <> 'Crypt-Password'                        THEN 'REVIEW: wrong attribute'
        WHEN value NOT LIKE '$6$%'                               THEN 'REVIEW: not SHA-512 crypt'
        WHEN LENGTH(value) NOT IN (86, 119)                     THEN 'REVIEW: odd length'
        ELSE 'ok'
    END              AS verdict
FROM radcheck
ORDER BY username;

-- 3. Every subscriber must land in a group, otherwise the reply carries no
--    speed limits or session timeout.
SELECT rc.username
FROM radcheck rc
LEFT JOIN radusergroup rug ON rug.username = rc.username
WHERE rug.groupname IS NULL;

-- 4. Groups the app assigned must have their reply attributes.
SELECT rug.groupname, COUNT(rgc.id) AS reply_attributes
FROM radusergroup rug
LEFT JOIN radgroupcheck rgc ON rgc.groupname = rug.groupname
GROUP BY rug.groupname;

-- 5. Accounting needs UPDATE on radacct, not just INSERT: a Stop packet
--    updates the row the Start packet created, and without UPDATE the daemon
--    logs a permission error and the session never gets a stop time or a byte
--    count. Sessions with no acctstoptime are the symptom.
SELECT
    COUNT(*)                                          AS sessions,
    SUM(acctstoptime IS NULL)                         AS without_stop_time,
    SUM(acctsessiontime = 0 AND acctstoptime IS NULL) AS without_stop_time_or_duration
FROM radacct;
