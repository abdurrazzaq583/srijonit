@echo off
REM ---------------------------------------------------------------
REM  MAC Fix Helper - APK build script (Windows)
REM
REM    build-apk.bat          -> two release APKs (store + auto)
REM    build-apk.bat store    -> Play Store build only
REM    build-apk.bat auto     -> sideload (auto fix) build only
REM    build-apk.bat debug    -> debug build (store flavour)
REM ---------------------------------------------------------------
setlocal

if "%ANDROID_SDK%"=="" set ANDROID_SDK=C:\Users\HJ\AppData\Local\Temp\opencode\android\sdk
if "%GRADLE_BIN%"=="" set GRADLE_BIN=C:\Users\HJ\AppData\Local\Temp\opencode\android\gradle\gradle-8.7\bin\gradle.bat

set MODE=%~1
set TASKS=assembleStoreRelease assembleAutoRelease
if /i "%MODE%"=="store" set TASKS=assembleStoreRelease
if /i "%MODE%"=="auto"  set TASKS=assembleAutoRelease
if /i "%MODE%"=="debug" set TASKS=assembleStoreDebug

if not exist "%ANDROID_SDK%" (
    echo [X] Android SDK not found: %ANDROID_SDK%
    exit /b 1
)

> "%~dp0local.properties" echo sdk.dir=%ANDROID_SDK:\=\\%

if exist "%~dp0gradlew.bat" (
    call "%~dp0gradlew.bat" -p "%~dp0" %TASKS%
) else (
    call "%GRADLE_BIN%" -p "%~dp0" %TASKS%
)
if errorlevel 1 (
    echo.
    echo [X] Build failed.
    exit /b 1
)

set OUT=%~dp0app\build\outputs\apk
if exist "%OUT%\store\release\app-store-release.apk" (
    copy /y "%OUT%\store\release\app-store-release.apk" "%~dp0Device-MAC-PLAY-v1.4.apk" >nul
    echo [OK] Device-MAC-PLAY-v1.4.apk   ^(Play Store^)
)
if exist "%OUT%\auto\release\app-auto-release.apk" (
    copy /y "%OUT%\auto\release\app-auto-release.apk" "%~dp0Device-MAC-AUTO-v1.4.apk" >nul
    echo [OK] Device-MAC-AUTO-v1.4.apk   ^(sideload, one tap^)
)
if exist "%OUT%\store\debug\app-store-debug.apk" (
    echo [OK] %OUT%\store\debug\app-store-debug.apk
)
endlocal
