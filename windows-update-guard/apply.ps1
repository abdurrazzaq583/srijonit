#requires -RunAsAdministrator
# Windows Update Guard - stops Windows from auto-updating and auto-restarting.
# Keeps manual updates possible (wuauserv stays installed; undo.ps1 restores everything).
$ErrorActionPreference = 'Continue'
$log = Join-Path $PSScriptRoot 'apply.log'
Start-Transcript -Path $log -Force | Out-Null

$backupDir = Join-Path $PSScriptRoot 'backup'
New-Item -ItemType Directory -Force -Path $backupDir | Out-Null
$backup = [ordered]@{ When = (Get-Date).ToString('s'); Registry = @{}; Services = @{}; Tasks = @(); Wifi = @() }

function Set-Reg {
  param([string]$Path, [string]$Name, $Value, [string]$Type = 'DWord')
  if (-not (Test-Path $Path)) { New-Item -Path $Path -Force | Out-Null }
  $cur = (Get-ItemProperty -Path $Path -Name $Name -ErrorAction SilentlyContinue).$Name
  $backup.Registry["$Path|$Name"] = @{ Exists = ($null -ne $cur); Value = $cur; Type = $Type }
  if ($Type -eq 'String') {
    New-ItemProperty -Path $Path -Name $Name -Value ([string]$Value) -PropertyType String -Force | Out-Null
  } else {
    New-ItemProperty -Path $Path -Name $Name -Value ([int]$Value) -PropertyType DWord -Force | Out-Null
  }
  Write-Host "SET  $Path\$Name = $Value"
}

function Set-SvcStart {
  param([string]$Name, [int]$Start)
  $svc = Get-Service -Name $Name -ErrorAction SilentlyContinue
  if (-not $svc) { return }
  $key = "HKLM:\SYSTEM\CurrentControlSet\Services\$Name"
  $cur = (Get-ItemProperty -Path $key -Name Start -ErrorAction SilentlyContinue).Start
  $backup.Services[$Name] = @{ Start = $cur }
  try {
    Set-Service -Name $Name -StartupType Disabled -ErrorAction Stop
  } catch {
    Set-ItemProperty -Path $key -Name Start -Value $Start -ErrorAction SilentlyContinue
  }
  try { Stop-Service -Name $Name -Force -ErrorAction SilentlyContinue } catch {}
  Write-Host "SVC  $Name -> Start=$Start (was $cur)"
}

# --- 1. Policy: no automatic updates, no auto-reboot while logged on -----------
$au = 'HKLM:\SOFTWARE\Policies\Microsoft\Windows\WindowsUpdate\AU'
Set-Reg $au 'NoAutoUpdate' 1
Set-Reg $au 'AUOptions' 2
Set-Reg $au 'NoAutoRebootWithLoggedOnUsers' 1
Set-Reg $au 'AutoInstallMinorUpdates' 0

# --- 2. Pause updates / active hours -------------------------------------------
$ux = 'HKLM:\SOFTWARE\Microsoft\WindowsUpdate\UX\Settings'
Set-Reg $ux 'PauseUpdatesExpiryTime' '2035-01-01T00:00:00Z' 'String'
Set-Reg $ux 'PauseFeatureUpdatesStartTime' '2026-12-17T00:00:00Z' 'String'
Set-Reg $ux 'PauseFeatureUpdatesEndTime' '2035-01-01T00:00:00Z' 'String'
Set-Reg $ux 'PauseQualityUpdatesStartTime' '2026-12-17T00:00:00Z' 'String'
Set-Reg $ux 'PauseQualityUpdatesEndTime' '2035-01-01T00:00:00Z' 'String'
Set-Reg $ux 'ActiveHoursStart' 8
Set-Reg $ux 'ActiveHoursEnd' 2

# --- 3. Services -----------------------------------------------------------------
foreach ($s in 'wuauserv','UsoSvc','WaaSMedicSvc') { Set-SvcStart $s 4 }

# --- 4. Scheduled tasks ----------------------------------------------------------
$taskPaths = '\Microsoft\Windows\UpdateOrchestrator\','\Microsoft\Windows\WindowsUpdate\','\Microsoft\Windows\InstallService\'
# take ownership of protected task folders first
foreach ($p in '\Microsoft\Windows\UpdateOrchestrator','\Microsoft\Windows\WindowsUpdate','\Microsoft\Windows\InstallService') {
  $dir = "$env:windir\System32\Tasks$p"
  if (Test-Path $dir) {
    takeown /F $dir /R /D Y | Out-Null
    icacls $dir /grant "Administrators:(OI)(CI)F" /T /Q | Out-Null
  }
}
foreach ($tp in $taskPaths) {
  Get-ScheduledTask -TaskPath $tp -ErrorAction SilentlyContinue | ForEach-Object {
    if ($_.State -ne 'Disabled') {
      try {
        Disable-ScheduledTask -TaskName $_.TaskName -TaskPath $_.TaskPath -ErrorAction Stop | Out-Null
        $backup.Tasks += @{ Path = $_.TaskPath; Name = $_.TaskName }
        Write-Host "TASK disabled: $($_.TaskPath)$($_.TaskName)"
      } catch { Write-Host "TASK FAIL: $($_.TaskPath)$($_.TaskName) - $($_.Exception.Message)" }
    }
  }
}

# --- 5. Metered Wi-Fi (extra brake for downloads) --------------------------------
try {
  $prof = Get-NetConnectionProfile -ErrorAction Stop | Select-Object -First 1
  if ($prof -and $prof.InterfaceAlias -like 'Wi*') {
    $ssid = $prof.Name
    $out = netsh wlan show profiles name="$ssid" 2>$null | Select-String 'Cost'
    $backup.Wifi = @{ Name = $ssid; Cost = ($out -join ' ') }
    netsh wlan set profileparameter name="$ssid" cost=fixed | Out-Null
    Write-Host "WIFI '$ssid' -> metered"
  }
} catch { Write-Host "WIFI skip: $($_.Exception.Message)" }

# --- save backup ----------------------------------------------------------------
$backup | ConvertTo-Json -Depth 6 | Set-Content -Path (Join-Path $backupDir "backup-$((Get-Date -Format 'yyyyMMdd-HHmmss')).json") -Encoding UTF8
Write-Host "`nDONE"
Stop-Transcript | Out-Null
