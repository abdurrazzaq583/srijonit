@echo off
REM Starts hotspot-ap-manager app + local tunnel proxy (8080 -> 3000)
REM Used by Windows Scheduled Task "HotspotAPManager" at logon.

set NODE=C:\Users\HJ\AppData\Local\opencode-runtime\nodejs\node.exe
set APP_DIR=C:\Users\HJ\Documents\MEGA\HT Docs\hotspot-ap-manager
set PROXY_DIR=C:\Users\HJ\AppData\Local\opencode-runtime\proxy
set LOG_DIR=C:\Users\HJ\AppData\Local\Temp

REM Start app if port 3000 not already listening
netstat -ano | findstr /R /C:"LISTENING.*:3000" >nul
if errorlevel 1 (
  start "" /B "%NODE%" "%APP_DIR%\src\server.js" >>"%LOG_DIR%\hs-out.log" 2>>"%LOG_DIR%\hs-err.log"
)

REM Start 8080 -> 3000 proxy if port 8080 not already listening
netstat -ano | findstr /R /C:"LISTENING.*:8080" >nul
if errorlevel 1 (
  if exist "%PROXY_DIR%\8080-to-3000.js" (
    start "" /B "%NODE%" "%PROXY_DIR%\8080-to-3000.js" >>"%PROXY_DIR%\out.log" 2>>"%PROXY_DIR%\err.log"
  )
)

exit /b 0
