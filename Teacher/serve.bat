@echo off
title TuitionSheba - Laravel 13 dev server
echo ============================================
echo   TuitionSheba local server (PHP 8.4)
echo   Web  : http://127.0.0.1:8000
echo   Admin: http://127.0.0.1:8000/admin
echo ============================================
echo.
"C:\xampp\php84\php.exe" artisan serve --host=0.0.0.0 --port=8000
pause
