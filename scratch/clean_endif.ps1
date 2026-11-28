$p = (Resolve-Path 'resources/views/pengaturan/index.blade.php').Path
$c = Get-Content $p -Raw
[System.IO.File]::WriteAllText($p, $c, [System.Text.UTF8Encoding]::new($false))
Write-Host "BOM removed"
