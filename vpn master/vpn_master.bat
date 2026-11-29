@echo off
title VPN Master Launcher
color 0B
cd /d "%~dp0"

echo ============================================
echo        VPN MASTER - MikroTik SSTP Manager
echo ============================================
echo.

REM detect if server already running on port 8000
set RUNNING=0
netstat -ano | findstr ":8000 " | findstr "LISTENING" >nul 2>&1
if %errorlevel%==0 set RUNNING=1

if %RUNNING%==1 (
    echo  Server is already running on http://127.0.0.1:8000
) else (
    echo  Starting PHP development server...
    echo.
    start "VPN Master Server" /min "%PHP_HOME%\php.exe" artisan serve --port=8000
    if errorlevel 1 (
        if exist "C:\xampp\php\php.exe" (
            start "VPN Master Server" /min "C:\xampp\php\php.exe" artisan serve --port=8000
        ) else (
            echo.  [!] php command not found. Make sure PHP is in PATH.
            pause
            exit /b 1
        )
    )
    echo  Waiting for server to be ready...
    timeout /t 3 /nobreak >nul
)

echo  Opening browser...
start "" "http://127.0.0.1:8000"
echo.
echo  Done. Login: admin@vpnmaster.local / admin123
echo  Close this window to stop... (server runs in separate window)
echo.
pause