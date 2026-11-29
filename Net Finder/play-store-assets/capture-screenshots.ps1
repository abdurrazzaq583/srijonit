<#
  capture-screenshots.ps1 - grab Google Play phone screenshots for Net Finder.

  What it does:
    1. Starts the AVD (if no device is connected) and waits for boot.
    2. Installs the signed release APK.
    3. Forces a 9:16 logical display (default 1080x1920) on the device so the
       captures are full-bleed with no letterboxing, and resets it afterwards.
    4. Grants the VPN pre-authorisation (and notifications on Android 13+).
    5. Opens the app, finds the real bottom-nav tab positions with uiautomator
       (works on physical phones with gesture navigation), taps each tab and
       captures one PNG per screen.
    6. Ensures every shot is exactly Width x Height (center-crops only if the
       device ignored the size override).

  Usage (from the project root):
    powershell -ExecutionPolicy Bypass -File play-store-assets\capture-screenshots.ps1

  Tip: for the best (real) screenshots, connect a physical phone with USB
  debugging enabled - VPN capture and live traffic only work on real devices.
#>
param(
  [string]$Avd    = "netfinder",
  [string]$Sdk    = $(if ($env:ANDROID_HOME) { $env:ANDROID_HOME } else { "C:\Android" }),
  [string]$Apk    = (Join-Path $PSScriptRoot "..\app\build\outputs\apk\release\app-release.apk"),
  [string]$OutDir = (Join-Path $PSScriptRoot "screenshots"),
  [string]$Package = "com.netfinder.app",
  [string]$Activity = "com.netfinder.app.ui.MainActivity",
  [int]$Width  = 1080,
  [int]$Height = 1920
)

$ErrorActionPreference = "Continue"
$adb = Join-Path $Sdk "platform-tools\adb.exe"
$emu = Join-Path $Sdk "emulator\emulator.exe"
New-Item -ItemType Directory -Force -Path $OutDir | Out-Null

function Get-ConnectedSerial {
  $lines = & $adb devices
  $line = $lines | Where-Object { $_ -match "\tdevice(\s|$)" } | Select-Object -First 1
  if ($line) { return ($line -split "\s+")[0] }
  return $null
}

# Ask the app's UI where the bottom-nav labels landed. Reliable on phones
# with gesture navigation where a "height - 70" tap falls in the system bar.
function Get-TabCenters {
  param([string]$Serial)
  $labels = @("Traffic", "Ping", "Speed", "Device", "Report")
  & $adb -s $serial shell uiautomator dump /sdcard/netfinder-ui.xml 2>&1 | Out-Null
  $tmp = Join-Path $env:TEMP "netfinder-ui.xml"
  Remove-Item $tmp -ErrorAction SilentlyContinue
  & $adb -s $serial pull /sdcard/netfinder-ui.xml $tmp 2>&1 | Out-Null
  & $adb -s $serial shell rm /sdcard/netfinder-ui.xml 2>&1 | Out-Null
  if (-not (Test-Path $tmp)) { return $null }
  $xml = Get-Content -LiteralPath $tmp -Raw
  $centers = @()
  foreach ($l in $labels) {
    $m = [regex]::Match($xml, 'text="' + [regex]::Escape($l) + '"[^>]*bounds="\[(\d+),(\d+)\]\[(\d+),(\d+)\]"')
    if (-not $m.Success) { return $null }
    $cx = [int](([int]$m.Groups[1].Value + [int]$m.Groups[3].Value) / 2)
    $cy = [int](([int]$m.Groups[2].Value + [int]$m.Groups[4].Value) / 2)
    $centers += ,@($cx, $cy)
  }
  return $centers
}

# A phone is much narrower than 9:16, so a raw capture has to be cropped and
# the bottom nav gets chopped. Overriding the logical display keeps the whole
# UI while still being exactly 9:16.
function Set-PlayDisplay {
  param($adb, $serial, $w, $h)
  $density = [int][math]::Round($w / 2.25)   # ~360dp wide, the phone baseline
  & $adb -s $serial shell wm size "${w}x${h}" | Out-Null
  & $adb -s $serial shell wm density $density | Out-Null
  Start-Sleep -Seconds 2
}

function Reset-Display {
  param($adb, $serial)
  & $adb -s $serial shell wm size reset | Out-Null
  & $adb -s $serial shell wm density reset | Out-Null
}

if (-not (Test-Path $Apk)) { throw "APK not found: $Apk" }

$serial = Get-ConnectedSerial
if (-not $serial) {
  Write-Host "No device connected - starting AVD '$Avd' ..."
  Start-Process -FilePath $emu -ArgumentList "-avd", $Avd -NoNewWindow | Out-Null
  & $adb wait-for-device | Out-Null
  $serial = Get-ConnectedSerial
}

$s = @("-s", $serial)

$sdk = [int]((& $adb @s shell getprop ro.build.version.sdk) -replace '\D', '')
Write-Host ("Using device {0} (API {1})" -f $serial, $sdk)

& $adb @s install -r $Apk | Out-Null
& $adb @s shell appops set $Package ACTIVATE_VPN allow 2>&1 | Out-Null
if ($sdk -ge 33) {
  & $adb @s shell pm grant $Package android.permission.POST_NOTIFICATIONS 2>&1 | Out-Null
}

Set-PlayDisplay $adb $serial $Width $Height

try {
  $size = (& $adb @s shell wm size) -match 'Override|Physical' | Select-Object -Last 1
  Write-Host ("Display: " + ($size -replace '\s+', ' '))

  & $adb @s shell am force-stop $Package 2>&1 | Out-Null
  & $adb @s shell am start -n "$Package/$Activity" 2>&1 | Out-Null
  Start-Sleep -Seconds 6

  $centers = Get-TabCenters -Serial $serial
  if (-not $centers) {
    throw "Could not read bottom-nav positions from the UI. Open the app and re-run."
  }

  $names = @("01-traffic", "02-ping", "03-speed", "04-device", "05-report")
  Add-Type -AssemblyName System.Drawing

  for ($i = 0; $i -lt 5; $i++) {
    & $adb @s shell input tap $($centers[$i][0]) $($centers[$i][1]) 2>&1 | Out-Null
    Start-Sleep -Seconds 4

    $remote = "/sdcard/netfinder_$i.png"
    & $adb @s shell screencap -p $remote | Out-Null
    $raw = Join-Path $OutDir ("_raw_" + $names[$i] + ".png")
    & $adb @s pull $remote $raw | Out-Null
    & $adb @s shell rm $remote 2>&1 | Out-Null

    $src = [System.Drawing.Image]::FromFile($raw)
    if ($src.Width -eq $Width -and $src.Height -eq $Height) {
      $src.Dispose()
      Move-Item -Force $raw (Join-Path $OutDir ($names[$i] + ".png"))
    } else {
      # Fallback: center-crop to the target aspect ratio, then scale.
      $rect = New-Object System.Drawing.Rectangle 0, 0, $src.Width, $src.Height
      $targetAR = $Width / $Height
      $srcAR = $src.Width / $src.Height
      if ($srcAR -gt $targetAR) {
        $cw = [int]($src.Height * $targetAR); $ch = $src.Height
      } else {
        $cw = $src.Width; $ch = [int]($src.Width / $targetAR)
      }
      $rect = New-Object System.Drawing.Rectangle ([int](($src.Width - $cw) / 2)), ([int](($src.Height - $ch) / 2)), $cw, $ch
      $bmp = New-Object System.Drawing.Bitmap $Width, $Height
      $g = [System.Drawing.Graphics]::FromImage($bmp)
      $g.InterpolationMode = [System.Drawing.Drawing2D.InterpolationMode]::HighQualityBicubic
      $g.DrawImage($src, (New-Object System.Drawing.Rectangle 0, 0, $Width, $Height), $rect, [System.Drawing.GraphicsUnit]::Pixel)
      $g.Dispose()
      $bmp.Save((Join-Path $OutDir ($names[$i] + ".png")), [System.Drawing.Imaging.ImageFormat]::Png)
      $bmp.Dispose(); $src.Dispose()
      Remove-Item $raw -ErrorAction SilentlyContinue
    }
    Write-Host ("Saved {0}.png" -f $names[$i])
  }
}
finally {
  Reset-Display $adb $serial
}

Write-Host ""
Write-Host "Done. Screenshots in: $OutDir"
