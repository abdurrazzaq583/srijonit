@echo off
title TuitionSheba - Run (PHP 8.4)
setlocal
set "PHP=C:\xampp\php84\php.exe"
cd /d "%~dp0"

if not exist "%PHP%" (
  echo [ERROR] PHP 8.4 not found at "%PHP%"
  echo         Install PHP 8.4 to C:\xampp\php84 or edit this file.
  echo.
  pause
  exit /b 1
)

echo ============================================
echo   TuitionSheba launcher (PHP 8.4)
echo ============================================
echo.

echo [1/3] Clearing caches...
"%PHP%" artisan config:clear >nul 2>&1
"%PHP%" artisan route:clear  >nul 2>&1
"%PHP%" artisan view:clear   >nul 2>&1

echo [2/3] Applying database migrations...
"%PHP%" artisan migrate --force

echo [3/3] Starting dev server...
echo.
echo   Web  : http://127.0.0.1:8000
echo   Admin: http://127.0.0.1:8000/admin
echo.
echo   (MySQL must be running in XAMPP. Press CTRL+C to stop.)
echo ============================================
echo.

start "" /min powershell -NoProfile -Command "Start-Sleep 2; Start-Process 'http://127.0.0.1:8000'"

"%PHP%" artisan serve --host=0.0.0.0 --port=8000

pause
endlocal
