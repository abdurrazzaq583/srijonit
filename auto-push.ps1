param([string]$Message = "auto: $(Get-Date -Format 'yyyy-MM-dd HH-mm')")

$root = 'C:\Users\HJ\Documents\MEGA\HT Docs'
Set-Location -LiteralPath $root

$git = (Get-Command git -ErrorAction SilentlyContinue).Source
if (-not $git -and (Test-Path -LiteralPath 'C:\Program Files\Git\cmd\git.exe')) {
    $git = 'C:\Program Files\Git\cmd\git.exe'
}
if (-not $git) {
    Write-Error "BLOCKER: Git CLI is not installed. Install Git, then re-run this script."
    exit 1
}

$template = Join-Path $root 'git-ignore-template.txt'
$ignore = Join-Path $root '.gitignore'
if ((Test-Path -LiteralPath $template) -and -not (Test-Path -LiteralPath $ignore)) {
    Copy-Item -LiteralPath $template -Destination $ignore
    Write-Host "Created .gitignore from synced template."
}

if (-not (Test-Path -LiteralPath (Join-Path $root '.git'))) {
    Write-Error "BLOCKER: No git repo here. Run: git init; git remote add origin <your-repo-url>"
    exit 1
}

& $git add -A
if ($LASTEXITCODE -ne 0) { Write-Error "git add failed"; exit 1 }

& $git diff --cached --quiet
if ($LASTEXITCODE -eq 0) {
    Write-Host "Nothing to commit - working tree is clean."
    exit 0
}

& $git commit -m $Message
if ($LASTEXITCODE -ne 0) { Write-Error "git commit failed"; exit 1 }

& $git push origin HEAD:main
if ($LASTEXITCODE -ne 0) {
    Write-Error "Push FAILED - check credentials / remote. Code is committed locally only."
    exit 1
}

Write-Host "SUCCESS: pushed to origin/main ($Message)."
