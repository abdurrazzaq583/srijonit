# Keeps the app on the two ports the Cloudflare Tunnel needs (3000 for the UI,
# 8080 for the tunnel origin). Run every 5 minutes by the scheduled task
# "HotspotAPManagerWatch". Safe to run repeatedly: it does nothing when healthy.
$ErrorActionPreference = 'SilentlyContinue'

$node    = 'C:\Users\HJ\AppData\Local\opencode-runtime\nodejs\node.exe'
$appDir  = 'C:\Users\HJ\Documents\MEGA\HT Docs\hotspot-ap-manager'
$entry   = Join-Path $appDir 'src\server.js'
$logDir  = 'C:\Users\HJ\AppData\Local\Temp'
$logFile = Join-Path $logDir 'hs-watchdog.log'

function Test-Port([int]$port) {
  return [bool](Get-NetTCPConnection -LocalPort $port -State Listen -ErrorAction SilentlyContinue)
}

$ok3000 = Test-Port 3000
$ok8080 = Test-Port 8080

if (-not ($ok3000 -and $ok8080)) {
  # Only stop our own app process (never an unrelated service on those ports).
  Get-CimInstance Win32_Process -Filter "Name = 'node.exe'" |
    Where-Object { $_.CommandLine -like '*hotspot-ap-manager*src\server.js*' } |
    ForEach-Object { Stop-Process -Id $_.ProcessId -Force -ErrorAction SilentlyContinue }

  Start-Sleep -Seconds 2

  $env:PORT = '3000'
  $env:EXTRA_PORT = '8080'
  $env:LOCAL_NO_AUTH = '1'

  # Quote the entry path: the workspace root contains spaces ("HT Docs").
  Start-Process -FilePath $node -ArgumentList ('"' + $entry + '"') -WorkingDirectory $appDir `
    -WindowStyle Hidden `
    -RedirectStandardOutput (Join-Path $logDir 'hs-out.log') `
    -RedirectStandardError (Join-Path $logDir 'hs-err.log')

  "$(Get-Date -Format 'yyyy-MM-dd HH:mm:ss') restarted app (3000=$ok3000 8080=$ok8080)" |
    Add-Content -Path $logFile
}

$svc = Get-Service -Name cloudflared -ErrorAction SilentlyContinue
if ($svc -and $svc.Status -ne 'Running') {
  Start-Service -Name cloudflared -ErrorAction SilentlyContinue
  "$(Get-Date -Format 'yyyy-MM-dd HH:mm:ss') restarted cloudflared" | Add-Content -Path $logFile
}
