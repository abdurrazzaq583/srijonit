@echo off
setlocal enabledelayedexpansion

rem ============================================================
rem  Net Finder one-click emulator launcher
rem  Starts the AVD, waits for boot, installs the APK, opens the app.
rem ============================================================

set "ADB=C:\Android\platform-tools\adb.exe"
set "EMULATOR=C:\Android\emulator\emulator.exe"
set "AVD=netfinder"
set "APK=%~dp0app\build\outputs\apk\release\app-release.apk"
set "ACTIVITY=com.netfinder.app/.ui.MainActivity"

echo ============================================
echo   Net Finder - emulator launcher
echo ============================================

if not exist "%ADB%" (
    echo [ERROR] adb not found: %ADB%
    pause
    exit /b 1
)

%ADB% start-server >nul 2>&1

%ADB% devices | findstr /c:"emulator-" >nul 2>&1
if errorlevel 1 (
    echo Starting emulator %AVD% ...
    start "" "%EMULATOR%" -avd %AVD% -gpu host -no-boot-anim -netdelay none -netspeed full
) else (
    echo Emulator already running.
)

echo Waiting for device ...
%ADB% wait-for-device

echo Waiting for Android to finish booting ...
:bootloop
set "BOOT="
for /f "tokens=*" %%b in ('%ADB% shell getprop sys.boot_completed 2^>nul') do set "BOOT=%%b"
if not "!BOOT!"=="1" (
    timeout /t 5 /nobreak >nul
    goto bootloop
)
echo Boot complete.

if not exist "%APK%" (
    echo [ERROR] APK not found:
    echo         %APK%
    echo Build it first with:  gradlew.bat assembleRelease
    pause
    exit /b 1
)

echo Installing APK ...
%ADB% install -r "%APK%"

echo Launching Net Finder ...
%ADB% shell am start -n "%ACTIVITY%"

echo.
echo Done. Net Finder is running in the emulator.
echo Tip: on the Traffic tab tap "Start Capture" and allow the VPN prompt.
endlocal
pause
