#!/usr/bin/env bash
# RADIUS user/session overview for FreeRADIUS (DB: fullisp_platform)
MYSQL=/mnt/c/xampp/mysql/bin/mysql.exe
run() { "$MYSQL" -uroot fullisp_platform "$@"; }

echo "===== Total RADIUS users ====="
run -e "SELECT COUNT(*) AS total_users FROM radcheck;"

echo "===== Users (password hash) ====="
run -t -e "SELECT username, attribute, value FROM radcheck ORDER BY username;"

echo "===== Groups ====="
run -t -e "SELECT username, groupname, priority FROM radusergroup ORDER BY username;"

echo "===== ACTIVE sessions now (acctstoptime IS NULL) ====="
run -t -e "SELECT username, nasipaddress, framedipaddress, acctstarttime FROM radacct WHERE acctstoptime IS NULL ORDER BY acctstarttime DESC;"

echo "===== Last 10 sessions ====="
run -t -e "SELECT username, nasipaddress, framedipaddress, acctstarttime, acctstoptime FROM radacct ORDER BY radacctid DESC LIMIT 10;"

echo "===== Users: online/offline + plan ====="
run -t -e "SELECT rc.username, IFNULL(rg.groupname,'-') AS plan, IF(a.username IS NULL,'OFFLINE','ONLINE') AS status FROM radcheck rc LEFT JOIN radusergroup rg ON rg.username=rc.username LEFT JOIN (SELECT DISTINCT username FROM radacct WHERE acctstoptime IS NULL) a ON a.username=rc.username ORDER BY rc.username;"

echo "===== ONLINE usernames (active now) ====="
run -e "SELECT DISTINCT username FROM radacct WHERE acctstoptime IS NULL;"
