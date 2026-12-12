# Build PCAgent.exe  (no internet needed after the Go toolchain is present)
# Usage:  powershell -ExecutionPolicy Bypass -File .\build.ps1

$ErrorActionPreference = 'Stop'

$root    = Split-Path -Parent $MyInvocation.MyCommand.Path
$goRoot  = 'C:\Users\HJ\AppData\Local\opencode-runtime\go\go'
$go      = Join-Path $goRoot 'bin\go.exe'

if (-not (Test-Path $go)) {
    throw "Go toolchain not found at $go  (download: https://go.dev/dl/ -> go*.windows-amd64.zip -> extract to $goRoot)"
}

$env:GOROOT = $goRoot
$env:PATH   = (Join-Path $goRoot 'bin') + ';' + $env:PATH
$env:GOFLAGS = '-mod=mod'
$env:CGO_ENABLED = '0'
# keep the build cache outside the MEGA sync tree
$env:GOCACHE = 'C:\Users\HJ\AppData\Local\opencode-runtime\gocache'
$env:GOPATH  = 'C:\Users\HJ\AppData\Local\opencode-runtime\gopath'
New-Item -ItemType Directory -Force -Path $env:GOCACHE, $env:GOPATH | Out-Null

$dist = Join-Path $root 'dist'
New-Item -ItemType Directory -Force -Path $dist | Out-Null

Push-Location (Join-Path $root 'agent')
try {
    & $go vet ./...
    & $go build -trimpath -ldflags "-s -w -X main.version=1.0.0" -o (Join-Path $dist 'PCAgent.exe') .
    if ($LASTEXITCODE -ne 0) { throw "go build failed ($LASTEXITCODE)" }
} finally {
    Pop-Location
}

$exe = Join-Path $dist 'PCAgent.exe'
$f = Get-Item $exe
Write-Host ""
Write-Host "built: $($f.FullName)" -ForegroundColor Green
Write-Host ("size : {0:N1} MB" -f ($f.Length / 1MB))
