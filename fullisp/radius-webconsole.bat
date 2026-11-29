@echo off
rem Opens a browser terminal into the FreeRADIUS (WSL Ubuntu) server.
rem URL: http://localhost:7681   login: admin / radius
start "FreeRADIUS Console" /min wsl.exe -d Ubuntu -u fullisp -- bash -lc "pkill -x ttyd 2>/dev/null; sleep 1; exec ~/bin/ttyd -p 7681 -c admin:radius -W bash"
