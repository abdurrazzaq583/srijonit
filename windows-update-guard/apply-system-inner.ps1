$ErrorActionPreference = 'Continue'
$log = Join-Path $PSScriptRoot 'system-pass.log'
"SYSTEM pass start $(Get-Date)" | Set-Content $log -Encoding UTF8
try {
  $dir = "$env:windir\System32\Tasks\Microsoft\Windows\UpdateOrchestrator"
  if (Test-Path $dir) {
    takeown /F $dir /R /D Y 2>&1 | Add-Content $log
    icacls $dir /grant "SYSTEM:(OI)(CI)F" /T /Q 2>&1 | Add-Content $log
  }
  $tasks = Get-ScheduledTask -TaskPath '\Microsoft\Windows\UpdateOrchestrator\*' -ErrorAction SilentlyContinue
  foreach ($t in $tasks) {
    try {
      Disable-ScheduledTask -TaskName $t.TaskName -TaskPath $t.TaskPath -ErrorAction Stop | Out-Null
      "DISABLED $($t.TaskPath)$($t.TaskName)" | Add-Content $log
    } catch {
      "FAIL $($t.TaskPath)$($t.TaskName): $($_.Exception.Message)" | Add-Content $log
    }
  }
  if (-not $tasks) { "no tasks listed" | Add-Content $log }
} catch { "ERR: $($_.Exception.Message)" | Add-Content $log }
"END $(Get-Date)" | Add-Content $log
