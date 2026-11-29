@echo off
title Kacchi King - Laravel Dev Server
cd /d C:\xampp\htdocs\kacchiking
echo Starting Laravel development server on http://127.0.0.1:8000
echo Please wait...
php artisan serve --host=127.0.0.1 --port=8000 --no-interaction
pause
