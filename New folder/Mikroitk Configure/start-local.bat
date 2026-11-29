@echo off
title Mikroitk Configure
start "Mikroitk Configure Server" /D "%~dp0" "C:\xampp\php\php.exe" -S 127.0.0.1:8091 -t "%~dp0"
timeout /t 2 /nobreak >nul
start "" "http://127.0.0.1:8091/"
