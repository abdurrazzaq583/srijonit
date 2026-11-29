$d = "C:\xampp\htdocs\New folder\Mikroitk Configure"
$files = Get-ChildItem -LiteralPath $d -Recurse -Include *.php,*.js,*.html -File
$found = @()
foreach ($f in $files) {
    $lines = Get-Content -LiteralPath $f.FullName
    for ($i = 0; $i -lt $lines.Count; $i++) {
        $l = $lines[$i]
        # only lines referencing 'box' that are NOT declarations and NOT obviously-safe CSS/markup
        if ($l -match '\bbox\b') {
            $t = $l.Trim()
            $decl = $t -match '^(const|let|var|function)\s+box\b'
            $css  = $t -match 'box-sizing|box-shadow|grep-box'
            $html = $t -match 'class="box|<div|<span|\.box'
            if (-not $decl -and -not $css -and -not $html) {
                $found += ("{0}:{1}: {2}" -f $f.FullName.Replace($d, $d), ($i + 1), $t)
            }
        }
    }
}
if ($found.Count -eq 0) { "NO suspicious bare 'box' references" } else { $found }