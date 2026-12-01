@echo off
REM Starts hotspot-ap-manager at logon (Windows Scheduled Task "HotspotAPManager").
REM The app listens on 3000 and also on 8080 (EXTRA_PORT) so the Cloudflare
REM Tunnel origin http://localhost:8080 works without a separate proxy process.

set NODE=C:\Users\HJ\AppData\Local\opencode-runtime\nodejs\node.exe
set APP_DIR=C:\Users\HJ\Documents\MEGA\HT Docs\hotspot-ap-manager
set LOG_DIR=C:\Users\HJ\AppData\Local\Temp
set PORT=3000
set EXTRA_PORT=8080
REM Direct localhost requests skip the login screen; public/tunnel traffic still logs in.
set LOCAL_NO_AUTH=1

REM Start app if port 3000 not already listening
netstat -ano | findstr /R /C:"LISTENING.*:3000" >nul
if errorlevel 1 (
  start "" /B "%NODE%" "%APP_DIR%\src\server.js" >>"%LOG_DIR%\hs-out.log" 2>>"%LOG_DIR%\hs-err.log"
)

exit /b 0
