' Launches the hotspot-ap-manager watchdog with NO visible console window.
' Called every 5 minutes by the scheduled task "HotspotAPManagerWatch".
' Window style 0 = hidden, False = do not wait for it to finish.

Dim shell, cmd
Set shell = CreateObject("WScript.Shell")

cmd = "powershell.exe -NoProfile -NonInteractive -ExecutionPolicy Bypass -File ""C:\Users\HJ\Documents\MEGA\HT Docs\hotspot-ap-manager\ensure-services.ps1"""

shell.Run cmd, 0, False
