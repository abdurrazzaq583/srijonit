$ErrorActionPreference = 'SilentlyContinue'
"--- dirs under htdocs (raw bytes, not global) ---"
Get-ChildItem "C:\xampp\htdocs" -Directory -Force | ForEach-Object { "[$($_.Name)]" }
"--- does target index.php exist? ---"
Test-Path -LiteralPath "C:\xampp\htdocs\New folder\Mikroitk Configure\index.php"
"--- head of index.php (title + asset srcs) ---"
$idx = Get-Content -LiteralPath "C:\xampp\htdocs\New folder\Mikroitk Configure\index.php"
for ($i = 0; $i -lt $idx.Count; $i++) {
    if ($idx[$i] -match '<title>|\.css|\.js|api\.php|PHP_SELF|SCRIPT_NAME') { "{0}: {1}" -f ($i+1), $idx[$i].Trim() }
}
