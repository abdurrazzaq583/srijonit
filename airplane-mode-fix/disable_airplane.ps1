# Run this script as Administrator (right-click -> Run with PowerShell as Administrator)
# Disables airplane mode triggering on HP laptops (F12 wireless button + Radio Management Service).

$ErrorActionPreference = "Continue"

Write-Host "1) Disabling Radio Management Service (RmSvc)..." -ForegroundColor Cyan
try {
    Stop-Service -Name RmSvc -Force -ErrorAction Stop
    Write-Host "   Stopped RmSvc." -ForegroundColor Green
} catch {
    Write-Host "   Could not stop RmSvc now: $($_.Exception.Message)" -ForegroundColor Yellow
    Write-Host "   It will be stopped after reboot (startup disabled)." -ForegroundColor Yellow
}
try {
    Set-Service -Name RmSvc -StartupType Disabled -ErrorAction Stop
    Write-Host "   RmSvc startup set to Disabled." -ForegroundColor Green
} catch {
    Write-Host "   Failed to disable RmSvc startup: $($_.Exception.Message)" -ForegroundColor Red
}

Write-Host "2) Disabling HID wireless radio controls device (F12 button)..." -ForegroundColor Cyan
$ids = @(
    "HID\HPQ6001\3&1F700816&0&0000"
)
foreach ($id in $ids) {
    try {
        Disable-PnpDevice -InstanceId $id -Confirm:$false -ErrorAction Stop
        Write-Host "   Disabled: $id" -ForegroundColor Green
    } catch {
        Write-Host "   $id : $($_.Exception.Message)" -ForegroundColor Yellow
    }
}

Write-Host ""
Write-Host "Done. Reboot the PC to fully apply (RmSvc will not start again)." -ForegroundColor Green
Write-Host "WiFi will keep working; only the airplane-mode toggle is disabled." -ForegroundColor Green
Pause
