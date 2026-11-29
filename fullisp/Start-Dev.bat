@echo off
title Full ISP Billing - Dev Server
echo ============================================
echo   Full ISP Billing - Starting...
echo ============================================
echo.

echo [1/4] Starting XAMPP (Apache + MySQL)...
C:\xampp\xampp_start.exe
timeout /t 4 /nobreak >nul

echo [2/4] Starting Vite dev server...
cd /d C:\xampp\htdocs\full-isp-billing
start /min npm run dev
timeout /t 3 /nobreak >nul

echo [3/4] Starting Cloudflared tunnel (public URL)...
taskkill /f /im cloudflared.exe >nul 2>&1
timeout /t 2 /nobreak >nul
start /min C:\xampp\htdocs\hotspot\cloudflared.exe tunnel run hotspot-tunnel
timeout /t 6 /nobreak >nul

echo [4/4] Clearing caches...
C:\xampp\php\php.exe artisan optimize:clear
echo.

start "" http://fullisp.local/admin/login

echo ============================================
echo   All services started!
echo.
echo   PUBLIC URL:
echo   https://fullisp.srijonit.com
echo.
echo   Local URLs (Apache vhost: fullisp.local):
echo   Admin Panel:    http://fullisp.local/admin/login
echo   Super Admin:    http://fullisp.local/sa/login
echo   Client Portal:  http://fullisp.local/portal/login
echo   Reseller:       http://fullisp.local/reseller/login
echo.
echo   Credentials:
echo     Admin       -> admin / admin123
echo     Super Admin -> superadmin / admin123
echo ============================================
echo.
pause
