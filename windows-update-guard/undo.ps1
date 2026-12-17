#requires -RunAsAdministrator
# Restores Windows Update to normal (runs the newest backup-*.json created by apply.ps1).
$ErrorActionPreference = 'Continue'
Start-Transcript -Path (Join-Path $PSScriptRoot 'undo.log') -Force | Out-Null

$bf = Get-ChildItem (Join-Path $PSScriptRoot 'backup') -Filter 'backup-*.json' | Sort-Object Name -Descending | Select-Object -First 1
if (-not $bf) { Write-Host 'No backup found'; Stop-Transcript; exit 1 }
$b = Get-Content $bf.FullName -Raw | ConvertFrom-Json
Write-Host "Restoring from $($bf.Name)"

foreach ($p in $b.Registry.PSObject.Properties) {
  $path, $name = $p.Name -split '\|', 2
  $v = $p.Value
  try {
    if ($v.Exists) {
      $type = if ($v.Type -eq 'String') { 'String' } else { 'DWord' }
      New-ItemProperty -Path $path -Name $name -Value $v.Value -PropertyType $type -Force | Out-Null
      Write-Host "RESTORED $path\$name = $($v.Value)"
    } else {
      Remove-ItemProperty -Path $path -Name $name -ErrorAction SilentlyContinue
      Write-Host "REMOVED  $path\$name"
    }
  } catch { Write-Host "FAIL $path\$name : $($_.Exception.Message)" }
}

foreach ($s in $b.Services.PSObject.Properties) {
  try {
    $key = "HKLM:\SYSTEM\CurrentControlSet\Services\$($s.Name)"
    Set-ItemProperty -Path $key -Name Start -Value ([int]$s.Value.Start) -ErrorAction Stop
    Write-Host "SERVICE $($s.Name) Start=$($s.Value.Start)"
  } catch { Write-Host "FAIL svc $($s.Name): $($_.Exception.Message)" }
}

foreach ($t in $b.Tasks) {
  try { Enable-ScheduledTask -TaskName $t.Name -TaskPath $t.Path | Out-Null; Write-Host "TASK enabled: $($t.Path)$($t.Name)" }
  catch { Write-Host "FAIL task $($t.Path)$($t.Name)" }
}

if ($b.Wifi.Name) { netsh wlan set profileparameter name="$($b.Wifi.Name)" cost=unrestricted | Out-Null; Write-Host "WIFI '$($b.Wifi.Name)' -> unrestricted" }

Write-Host "`nUNDO DONE - reboot recommended"
Stop-Transcript | Out-Null
