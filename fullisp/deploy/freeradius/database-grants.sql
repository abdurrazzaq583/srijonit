-- FreeRADIUS needs its own MySQL account. It shares the app's database, so
-- the grants have to be read-only on the tables the app writes subscribers to,
-- and write-only on the tables the daemon records sessions in.
--
-- Run as a root/admin account, then fill in a real password.
--
--   mysql -u root -p < database-grants.sql
--
-- The 172.31.% entries are for the daemon when it runs inside WSL2: it reaches
-- the Windows host through the virtual adapter, so the MySQL client host is the
-- gateway address (172.31.x.1), never 127.0.0.1. The range is used because WSL2
-- re-assigns the subnet after a reboot, which would otherwise drop the grant.

CREATE USER IF NOT EXISTS 'radius'@'localhost' IDENTIFIED BY 'change-me-db-password';
CREATE USER IF NOT EXISTS 'radius'@'127.0.0.1' IDENTIFIED BY 'change-me-db-password';
CREATE USER IF NOT EXISTS 'radius'@'172.31.%' IDENTIFIED BY 'change-me-db-password';

USE fullisp_platform;

-- Subscribers are granted by the app, never by the daemon.
--
-- radgroupreply matters as much as radgroupcheck: the package rate limits are
-- reply attributes, and the stock authorize query reads this table for every
-- user that belongs to a group. A missing grant here fails authorization with
-- "Error retrieving reply pairs for group ..." rather than an obvious
-- permissions error, so it looks like a password problem.
GRANT SELECT ON radcheck       TO 'radius'@'localhost', 'radius'@'127.0.0.1', 'radius'@'172.31.%';
GRANT SELECT ON radgroupcheck  TO 'radius'@'localhost', 'radius'@'127.0.0.1', 'radius'@'172.31.%';
GRANT SELECT ON radgroupreply  TO 'radius'@'localhost', 'radius'@'127.0.0.1', 'radius'@'172.31.%';
GRANT SELECT ON radusergroup   TO 'radius'@'localhost', 'radius'@'127.0.0.1', 'radius'@'172.31.%';
GRANT SELECT ON nas           TO 'radius'@'localhost', 'radius'@'127.0.0.1', 'radius'@'172.31.%';

-- Sessions and authentication logs are written by the daemon.
-- UPDATE on radacct is required: a Start record inserts the row, and every
-- Interim-Update and Stop record updates it. Without it the daemon logs
-- "ERROR 1142 (UPDATE command denied ... for table radacct)" and silently
-- discards the Stop record, so the session never closes and the byte and
-- time counters are lost.
GRANT SELECT, INSERT, UPDATE, DELETE ON radacct TO 'radius'@'localhost', 'radius'@'127.0.0.1', 'radius'@'172.31.%';
GRANT SELECT, INSERT          ON radpostauth TO 'radius'@'localhost', 'radius'@'127.0.0.1', 'radius'@'172.31.%';
GRANT SELECT, INSERT          ON radreply    TO 'radius'@'localhost', 'radius'@'127.0.0.1', 'radius'@'172.31.%';
GRANT SELECT, INSERT          ON radrequest  TO 'radius'@'localhost', 'radius'@'127.0.0.1', 'radius'@'172.31.%';

FLUSH PRIVILEGES;
