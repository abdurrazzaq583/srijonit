@echo off
setlocal
set GRADLE=C:\Users\HJ\AppData\Local\Temp\opencode\android\gradle\gradle-8.7\bin\gradle.bat
set PROJECT=C:\xampp\htdocs\hotspot\netdoctor

call "%GRADLE%" -p "%PROJECT%" assembleRelease --console=plain
if errorlevel 1 (
    echo.
    echo BUILD FAILED
    exit /b 1
)

copy /Y "%PROJECT%\app\build\outputs\apk\release\app-release.apk" "%PROJECT%\Net-Doctor-v1.5.apk" >nul
copy /Y "%PROJECT%\app\build\outputs\apk\release\app-release.apk" "C:\xampp\htdocs\fullisp\public\Net-Doctor-v1.5.apk" >nul
echo.
echo Done: %PROJECT%\Net-Doctor-v1.5.apk
