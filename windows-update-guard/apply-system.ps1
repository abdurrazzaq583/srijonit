#requires -RunAsAdministrator
# Runs syspass.cmd (-> apply-system-inner.ps1) as SYSTEM through a temporary scheduled task.
$wlog = Join-Path $PSScriptRoot 'wrapper.log'
"START $(Get-Date)" | Set-Content $wlog -Encoding UTF8
$cmd = Join-Path $PSScriptRoot 'syspass.cmd'
$log = Join-Path $PSScriptRoot 'system-pass.log'
Remove-Item $log -ErrorAction SilentlyContinue
try {
  $task = New-ScheduledTaskAction -Execute 'cmd.exe' -Argument "/c `"$cmd`""
  $principal = New-ScheduledTaskPrincipal -UserId 'NT AUTHORITY\SYSTEM' -LogonType ServiceAccount -RunLevel Highest
  Register-ScheduledTask -TaskName 'WUGuardSysPass' -Action $task -Principal $principal -Force -ErrorAction Stop | Out-Null
  "TASK registered" | Add-Content $wlog
  Start-ScheduledTask -TaskName 'WUGuardSysPass' -ErrorAction Stop
  "TASK started" | Add-Content $wlog
  for ($i = 0; $i -lt 45; $i++) {
    Start-Sleep -Seconds 2
    if ((Test-Path $log) -and (Select-String -Path $log -Pattern '^END ' -Quiet)) { break }
  }
  (Get-ScheduledTaskInfo -TaskName 'WUGuardSysPass' | Select-Object LastRunTime,LastTaskResult) | Format-List | Out-String | Add-Content $wlog
} catch {
  "ERR: $($_.Exception.Message)" | Add-Content $wlog
} finally {
  Unregister-ScheduledTask -TaskName 'WUGuardSysPass' -Confirm:$false -ErrorAction SilentlyContinue
}
"--- inner log ---" | Add-Content $wlog
if (Test-Path $log) { Get-Content $log | Add-Content $wlog } else { 'no inner log produced' | Add-Content $wlog }
