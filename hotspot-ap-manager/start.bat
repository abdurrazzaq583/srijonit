@echo off
setlocal
cd /d "%~dp0"

set "NODE_EXE="
where node >nul 2>nul && set "NODE_EXE=node"
if not defined NODE_EXE if exist "%LOCALAPPDATA%\opencode-runtime\nodejs\node.exe" set "NODE_EXE=%LOCALAPPDATA%\opencode-runtime\nodejs\node.exe"
if not defined NODE_EXE if exist "%ProgramFiles%\nodejs\node.exe" set "NODE_EXE=%ProgramFiles%\nodejs\node.exe"
if not defined NODE_EXE if exist "%ProgramFiles(x86)%\nodejs\node.exe" set "NODE_EXE=%ProgramFiles(x86)%\nodejs\node.exe"

if not defined NODE_EXE (
  echo.
  echo   Node.js was not found on this computer.
  echo   Install Node.js 22 or newer from https://nodejs.org and run start.bat again.
  echo.
  pause
  exit /b 1
)

echo.
echo   Starting Hotspot Command Center on http://localhost:3000
echo   Login: admin / admin123  ^(change it in Settings^)
echo.
start "" http://localhost:3000
"%NODE_EXE%" src/server.js
pause
