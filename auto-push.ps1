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

# Stage everything (large media / secrets are excluded via .gitignore)
& $git add -A
if ($LASTEXITCODE -ne 0) { Write-Error "git add failed"; exit 1 }

# Commit only when there is something to commit
& $git diff --cached --quiet
if ($LASTEXITCODE -ne 0) {
    & $git commit -m $Message
    if ($LASTEXITCODE -ne 0) { Write-Error "git commit failed"; exit 1 }
    Write-Host "Committed: $Message"
} else {
    Write-Host "Nothing new to commit."
}

# ALWAYS push if local has commits that are not on the remote yet.
# (Old version skipped push when there was nothing to commit - that left commits stuck locally.)
$ref = & $git rev-parse --verify --quiet refs/remotes/origin/main
if (-not $ref) {
    # No remote-tracking ref yet - fetch it once.
    & $git fetch origin main --quiet 2>$null
}
$ahead = 0
try { $ahead = [int](& $git rev-list --count origin/main..HEAD 2>$null) } catch { $ahead = 0 }

if ($ahead -gt 0) {
    Write-Host "Pushing $ahead commit(s) to origin/main..."
    & $git push origin HEAD:main
    if ($LASTEXITCODE -ne 0) {
        Write-Error "Push FAILED - check credentials / network / file-size limits. Code is committed locally."
        exit 1
    }
    Write-Host "SUCCESS: pushed $ahead commit(s) to origin/main."
} else {
    Write-Host "Already up to date with origin/main."
}
