# Windows Update Guard

Stops Windows 10 from auto-downloading updates and auto-restarting the PC (so the local agent stays online 24/7).

## Applied settings (2026-12-17)

| Area | Setting |
|---|---|
| Policy `WindowsUpdate\AU` | `NoAutoUpdate=1`, `AUOptions=2`, `NoAutoRebootWithLoggedOnUsers=1`, `AutoInstallMinorUpdates=0` |
| `WindowsUpdate\UX\Settings` | Pause updates until 2035, Active Hours 08:00–02:00 |
| Services | `wuauserv`, `UsoSvc`, `WaaSMedicSvc` → Start = 4 (Disabled) |
| Tasks | All `\Microsoft\Windows\UpdateOrchestrator\*` (Reboot_AC, Reboot_Battery, Schedule Scan, USO_UxBroker, …) Disabled via SYSTEM pass |
| Tasks | `WindowsUpdate\Scheduled Start`, `InstallService\*` Disabled |
| Wi-Fi | Profile `Yupsis` set to Metered (Cost=Fixed) |

Windows Settings → Windows Update will show "Some settings are managed by your organization" — that is expected.

## Files

- `apply.ps1` — elevated pass (registry, services, tasks, Wi-Fi)
- `apply-system.ps1` — elevated launcher; registers a temporary SYSTEM scheduled task
- `apply-system-inner.ps1` + `syspass.cmd` — runs as SYSTEM to own & disable protected UpdateOrchestrator tasks
- `undo.ps1` — restores registry/services/tasks/Wi-Fi from the newest `backup\backup-*.json`
- `apply.log`, `system-pass.log`, `wrapper.log` — run logs

## To update Windows manually later

1. Run `undo.ps1` as Administrator (restores services/policy; re-enable UpdateOrchestrator tasks if needed — they are owned by SYSTEM now).
2. Update via Settings → Windows Update.
3. Run `apply.ps1` + `apply-system.ps1` again.

> Security note: while disabled, no monthly security patches or Defender platform updates via Windows Update install automatically. Update manually every couple of months.
