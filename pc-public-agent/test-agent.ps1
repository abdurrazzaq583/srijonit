# Quick smoke test for a running PCAgent
# Usage:
#   powershell -ExecutionPolicy Bypass -File .\test-agent.ps1 -Url http://45.79.121.156:20777 -Token <token>

param(
    [Parameter(Mandatory = $true)][string]$Url,
    [Parameter(Mandatory = $true)][string]$Token
)

$ErrorActionPreference = 'Stop'
$h = @{ 'X-Agent-Token' = $Token }

function Step($name, $block) {
    Write-Host ""
    Write-Host "== $name" -ForegroundColor Cyan
    try { & $block } catch { Write-Host "   FAILED: $($_.Exception.Message)" -ForegroundColor Red }
}

Step "health" {
    (Invoke-RestMethod -Uri "$Url/health" -Headers $h -TimeoutSec 15) | ConvertTo-Json -Compress
}

Step "status" {
    $s = Invoke-RestMethod -Uri "$Url/status" -Headers $h -TimeoutSec 15
    "host   : $($s.hostname)"
    "vpn    : $($s.vpnUp)  tunnel=$($s.tunnelIPs -join ',')"
    "admin  : $($s.admin)"
}

Step "exec (hostname)" {
    $body = @{ cmd = 'hostname'; shell = 'cmd'; timeout = 20 } | ConvertTo-Json
    $r = Invoke-RestMethod -Uri "$Url/exec" -Method Post -Headers $h -ContentType 'application/json' -Body $body -TimeoutSec 40
    "exit=$($r.exit) out=$($r.out.Trim())"
}

Step "devices (ARP = LAN inventory)" {
    $d = Invoke-RestMethod -Uri "$Url/devices" -Headers $h -TimeoutSec 20
    "count: $($d.count)"
    $d.entries | Format-Table -AutoSize | Out-String
}

Step "tcp tunnel -> 192.168.0.1:80 (web UI reachability)" {
    $target = '192.168.0.1:80'
    $client = New-Object System.Net.Sockets.TcpClient
    $client.Connect(([uri]$Url).Host, ([uri]$Url).Port)
    $stream = $client.GetStream()
    $req = "GET /tcp?target=$([uri]::EscapeDataString($target)) HTTP/1.1`r`nHost: x`r`nX-Agent-Token: $Token`r`nConnection: Upgrade`r`nUpgrade: tcp`r`n`r`n"
    $b = [Text.Encoding]::ASCII.GetBytes($req)
    $stream.Write($b, 0, $b.Length)
    $buf = New-Object byte[] 64
    $n = $stream.Read($buf, 0, $buf.Length)
    $line = [Text.Encoding]::ASCII.GetString($buf, 0, $n).Split("`r")[0]
    "first response line: $line"
    $client.Close()
}

Write-Host ""
Write-Host "done." -ForegroundColor Green
