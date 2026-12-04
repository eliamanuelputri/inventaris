$chrome = "C:\Program Files\Google\Chrome\Application\chrome.exe"
$base = "http://127.0.0.1/Manpro_Inventaris/inventaris/index.php"
$outDir = "C:\laragon\www\Manpro_Inventaris\inventaris\docs\screenshots"

$pages = @(
    @{ name = "01_login.png"; url = "$base?page=login" },
    @{ name = "02_dashboard.png"; url = "$base?page=dashboard&preview_as=admin" },
    @{ name = "03_data_barang.png"; url = "$base?page=products&preview_as=admin" },
    @{ name = "04_barang_masuk.png"; url = "$base?page=inbound&preview_as=admin" },
    @{ name = "05_barang_keluar.png"; url = "$base?page=outbound&preview_as=admin" },
    @{ name = "06_stok_forecasting.png"; url = "$base?page=forecasting&preview_as=admin" },
    @{ name = "07_stock_opname.png"; url = "$base?page=opname&preview_as=admin" },
    @{ name = "08_laporan.png"; url = "$base?page=reports&preview_as=admin" },
    @{ name = "09_supplier.png"; url = "$base?page=suppliers&preview_as=admin" },
    @{ name = "10_lokasi_rak.png"; url = "$base?page=locations&preview_as=admin" }
)

foreach ($p in $pages) {
    $targetPath = Join-Path $outDir $p.name
    $url = $p.url
    $tempDir = [System.IO.Path]::Combine([System.IO.Path]::GetTempPath(), [System.IO.Path]::GetRandomFileName())
    Write-Host "Capturing $($p.name)..."
    $proc = Start-Process -FilePath $chrome -ArgumentList @("--headless=new", "--disable-gpu", "--no-sandbox", "--incognito", "--user-data-dir=$tempDir", "--window-size=1440,900", "--screenshot=$targetPath", $url) -PassThru -Wait
    Start-Sleep -Milliseconds 500
    if (Test-Path $tempDir) { Remove-Item -Recurse -Force $tempDir -ErrorAction SilentlyContinue }
}

Write-Host "All captures finished."
Get-ChildItem $outDir | Select-Object Name, Length
