$ErrorActionPreference = 'SilentlyContinue'
"--- dirs under htdocs ---"
Get-ChildItem "C:\xampp\htdocs" -Directory -Force | ForEach-Object { "[$($_.Name)]" }
$a = "C:\xampp\htdocs\New folder\Mikroitk Configure\index.php"
"--- index.php exists: $(Test-Path -LiteralPath $a) ---"
if (Test-Path -LiteralPath $a) {
    (Get-Content -LiteralPath $a) | ForEach-Object { if ($_ -match '<title>|\.css|\.js|api\.php|SCRIPT_NAME|SCRIPT_FILENAME') { $_ } }
}
