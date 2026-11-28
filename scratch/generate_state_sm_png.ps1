Add-Type -AssemblyName System.Drawing

function Create-RoundedRectanglePath {
    param($rect, $radius)
    $path = New-Object System.Drawing.Drawing2D.GraphicsPath
    $diameter = $radius * 2
    $arc = New-Object System.Drawing.RectangleF($rect.X, $rect.Y, $diameter, $diameter)
    
    $path.AddArc($arc, 180, 90)
    $arc.X = $rect.Right - $diameter
    $path.AddArc($arc, 270, 90)
    $arc.Y = $rect.Bottom - $diameter
    $path.AddArc($arc, 0, 90)
    $arc.X = $rect.Left
    $path.AddArc($arc, 90, 90)
    $path.CloseFigure()
    return $path
}

function Draw-Arrow {
    param($g, $pen, $x1, $y1, $x2, $y2)
    $g.DrawLine($pen, [float]$x1, [float]$y1, [float]$x2, [float]$y2)
    $headLen = 14.0
    $angle = [Math]::Atan2([double]($y2 - $y1), [double]($x2 - $x1))
    $arrowBrush = New-Object System.Drawing.SolidBrush($pen.Color)
    
    $p1x = [float]$x2
    $p1y = [float]$y2
    $p2x = [float]($x2 - $headLen * [Math]::Cos($angle - [Math]::PI / 6.0))
    $p2y = [float]($y2 - $headLen * [Math]::Sin($angle - [Math]::PI / 6.0))
    $p3x = [float]($x2 - $headLen * [Math]::Cos($angle + [Math]::PI / 6.0))
    $p3y = [float]($y2 - $headLen * [Math]::Sin($angle + [Math]::PI / 6.0))

    $pts = [System.Drawing.PointF[]]@(
        (New-Object System.Drawing.PointF($p1x, $p1y)),
        (New-Object System.Drawing.PointF($p2x, $p2y)),
        (New-Object System.Drawing.PointF($p3x, $p3y))
    )
    $g.FillPolygon($arrowBrush, $pts)
}

# Canvas Size
$width = 2400
$height = 1350
$bmp = New-Object System.Drawing.Bitmap($width, $height)
$g = [System.Drawing.Graphics]::FromImage($bmp)
$g.SmoothingMode = [System.Drawing.Drawing2D.SmoothingMode]::AntiAlias
$g.TextRenderingHint = [System.Drawing.Text.TextRenderingHint]::ClearTypeGridFit

# Background
$bgBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(248, 250, 252))
$g.FillRectangle($bgBrush, 0, 0, $width, $height)

# Header
$bannerBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(15, 23, 42))
$g.FillRectangle($bannerBrush, 0, 0, $width, 140)
$whiteBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::White)
$subTextBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(203, 213, 225))
$fontHeader = New-Object System.Drawing.Font("Segoe UI", 26, [System.Drawing.FontStyle]::Bold)
$fontSubHeader = New-Object System.Drawing.Font("Segoe UI", 14, [System.Drawing.FontStyle]::Regular)
$fontSecTitle = New-Object System.Drawing.Font("Segoe UI", 18, [System.Drawing.FontStyle]::Bold)
$fontStateTitle = New-Object System.Drawing.Font("Segoe UI", 15, [System.Drawing.FontStyle]::Bold)
$fontStateDesc = New-Object System.Drawing.Font("Segoe UI", 11, [System.Drawing.FontStyle]::Regular)
$fontTransLabel = New-Object System.Drawing.Font("Segoe UI", 10, [System.Drawing.FontStyle]::Bold)
$fontTransSub = New-Object System.Drawing.Font("Segoe UI", 9, [System.Drawing.FontStyle]::Italic)

$g.DrawString("DIAGRAM STATE MACHINE - SURAT MASUK (ARSITA)", $fontHeader, $whiteBrush, 60, 30)
$g.DrawString("Visualisasi Siklus Hidup, Status Baca, Penerusan Pimpinan, Disposisi & Pengarsipan | Sumber: SuratMasukController.php", $fontSubHeader, $subTextBrush, 60, 85)

# Shared Pens and Brushes
$linePen = New-Object System.Drawing.Pen([System.Drawing.Color]::FromArgb(71, 85, 105), 3)
$initBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(30, 41, 59))
$finalPen = New-Object System.Drawing.Pen([System.Drawing.Color]::FromArgb(30, 41, 59), 4)

# Container Box
$secBox = New-Object System.Drawing.RectangleF(50, 160, 2300, 1140)
$secBg = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 255, 255))
$secPen = New-Object System.Drawing.Pen([System.Drawing.Color]::FromArgb(226, 232, 240), 2)
$secPath = Create-RoundedRectanglePath $secBox 16
$g.FillPath($secBg, $secPath)
$g.DrawPath($secPen, $secPath)

$secTitleBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(180, 83, 9))
$g.DrawString("SIKLUS HIDUP & STATUS SURAT MASUK (app/Models/SuratMasuk.php & SuratMasukController.php)", $fontSecTitle, $secTitleBrush, 80, 185)

# Start Node
$g.FillEllipse($initBrush, 90, 390, 40, 40)
Draw-Arrow $g $linePen 130 410 200 410
$g.DrawString("3 Jalur Masuk Naskah:`n1. Input Staf TU (Eksternal)`n2. Distribusi Otomatis Surat Keluar`n3. Disposisi Lintas Unit", $fontTransSub, $initBrush, 80, 440)

# Helper function to draw State Box
function Draw-StateBox {
    param($g, $x, $y, $w, $h, $title, $codeStatus, $bullets, $themeColor)
    $box = New-Object System.Drawing.RectangleF($x, $y, $w, $h)
    $path = Create-RoundedRectanglePath $box 14
    
    $bg = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(248, 250, 252))
    $borderPen = New-Object System.Drawing.Pen($themeColor, 3)
    $headerBrush = New-Object System.Drawing.SolidBrush($themeColor)
    
    $g.FillPath($bg, $path)
    $g.DrawPath($borderPen, $path)
    
    # Title bar
    $headerPath = New-Object System.Drawing.Drawing2D.GraphicsPath
    $headerPath.AddArc($x, $y, 28, 28, 180, 90)
    $headerPath.AddArc($x + $w - 28, $y, 28, 28, 270, 90)
    $headerPath.AddLine($x + $w, $y + 50, $x, $y + 50)
    $headerPath.CloseFigure()
    $g.FillPath($headerBrush, $headerPath)
    
    $wBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::White)
    $g.DrawString($title, $fontStateTitle, $wBrush, ($x + 15), ($y + 12))
    
    $codeBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(15, 23, 42))
    $txtBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(51, 65, 85))
    $g.DrawString("indikator: `"$codeStatus`"", $fontTransLabel, $codeBrush, ($x + 15), ($y + 60))
    
    $curY = $y + 85
    foreach ($bullet in $bullets) {
        $g.DrawString("• " + $bullet, $fontStateDesc, $txtBrush, ($x + 15), $curY)
        $curY += 24
    }
}

# 1. State DITERIMA (BARU)
$diterimaBullets = @(
    "Naskah terdaftar di Inbox Surat Masuk Unit",
    "status_arsip = 'belum_ditinjau'",
    "sudah_diteruskan_ke_pimpinan = false",
    "dibaca_pada = null (belum dibuka pimpinan)",
    "Audit trail staf membuka: surat_masuk_baca",
    "Tembusan ditandai: is_tembusan = true"
)
Draw-StateBox $g 200 300 420 250 "1. DITERIMA (INBOX UNIT)" "belum_ditinjau (di TU)" $diterimaBullets ([System.Drawing.Color]::FromArgb(217, 119, 6))

# Transition 1 -> 2
Draw-Arrow $g $linePen 620 410 740 410
$g.DrawString("Staf TU Klik 'Teruskan ke Pimpinan'`nSuratMasukController@teruskanKePimpinan`n[Kirim Notifikasi ke Pimpinan Unit]", $fontTransLabel, $secTitleBrush, 625, 345)

# 2. State DITERUSKAN KE PIMPINAN
$teruskanBullets = @(
    "Naskah masuk antrean meja pimpinan",
    "sudah_diteruskan_ke_pimpinan = true",
    "dibaca_pada pimpinan di-reset / baru",
    "Pimpinan membuka surat: dibaca_pada terisi",
    "Pemberitahuan badge notifikasi aktif",
    "Pimpinan telaah isi naskah & lampiran"
)
Draw-StateBox $g 740 290 440 260 "2. DITERUSKAN KE PIMPINAN" "sudah_diteruskan = true" $teruskanBullets ([System.Drawing.Color]::FromArgb(2, 132, 199))

# Transition 2 -> 3 (Disposisi)
Draw-Arrow $g $linePen 1180 410 1300 410
$dispBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(194, 65, 12))
$g.DrawString("Pimpinan Buat Lembar Disposisi`n(DisposisiController@store)`n[Bukan surat tembusan biasa]", $fontTransLabel, $dispBrush, 1185, 350)

# 3. State DIDISPOSISIKAN
$dispBullets = @(
    "Terbit lembar instruksi resmi pimpinan",
    "Ditujukan ke User individu / Unit kerja",
    "Terekam di tabel disposisi & disposisi_tujuan",
    "Pelaksana mengisi progres tindak lanjut",
    "Status tugas bertahap: diproses -> selesai",
    "Kunci arsip: Tidak bisa diarsipkan jika belum tuntas"
)
Draw-StateBox $g 1300 280 450 270 "3. DIDISPOSISIKAN" "proses disposisi aktif" $dispBullets ([System.Drawing.Color]::FromArgb(194, 65, 12))

# Transition 3 -> 4 (Arsipkan)
Draw-Arrow $g $linePen 1750 410 1880 410
$successBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(22, 101, 52))
$g.DrawString("Klik 'Arsipkan Surat'`nSuratMasukController@arsipkan`n[Syarat: Seluruh Disposisi SELESAI]", $fontTransLabel, $successBrush, 1755, 350)

# Alternate path: Bypass Disposisi untuk Surat Tembusan (Direct 2 -> 4)
$bypassPen = New-Object System.Drawing.Pen([System.Drawing.Color]::FromArgb(100, 116, 139), 3)
$bypassPen.DashStyle = [System.Drawing.Drawing2D.DashStyle]::Dash
$g.DrawLine($bypassPen, 960, 550, 960, 700)
$g.DrawLine($bypassPen, 960, 700, 2100, 700)
Draw-Arrow $g $bypassPen 2100 700 2100 550
$g.DrawString("Jalur Khusus Surat Tembusan (is_tembusan = true) & Surat Non-Disposisi:`nLangsung diarsipkan setelah ditinjau/dibaca pimpinan tanpa lembar disposisi", $fontTransLabel, [System.Drawing.Brushes]::SlateGray, 1150, 715)

# 4. State DIARSIPKAN
$arsipBullets = @(
    "Surat selesai diproses & ditindaklanjuti",
    "status_arsip = 'diarsipkan'",
    "Otomatis tersembunyi dari Inbox aktif",
    "Pindah permanen ke Pusat Arsip Surat Masuk",
    "Seluruh notifikasi belum dibaca di-update is_read=1",
    "Dapat ditinjau sewaktu-waktu & diunduh"
)
Draw-StateBox $g 1880 300 420 250 "4. DIARSIPKAN" "status_arsip = 'diarsipkan'" $arsipBullets ([System.Drawing.Color]::FromArgb(79, 70, 229))

# End Node
Draw-Arrow $g $linePen 2100 300 2100 240
$g.FillEllipse($initBrush, 2085, 200, 30, 30)
$g.DrawEllipse($finalPen, 2081, 196, 38, 38)
$g.DrawString("Pusat Arsip", $fontTransSub, $initBrush, 2125, 210)

# Info Footer Card
$infoBox = New-Object System.Drawing.RectangleF(80, 830, 2240, 230)
$infoPath = Create-RoundedRectanglePath $infoBox 12
$infoBg = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(241, 245, 249))
$infoPen = New-Object System.Drawing.Pen([System.Drawing.Color]::FromArgb(203, 213, 225), 1.5)
$g.FillPath($infoBg, $infoPath)
$g.DrawPath($infoPen, $infoPath)

$fontInfoTitle = New-Object System.Drawing.Font("Segoe UI", 12, [System.Drawing.FontStyle]::Bold)
$fontInfoBody = New-Object System.Drawing.Font("Segoe UI", 10, [System.Drawing.FontStyle]::Regular)
$darkBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(15, 23, 42))

$g.DrawString("ATURAN LOGIKA BISNIS SURAT MASUK PADA KODE SUMBER (ARSITA):", $fontInfoTitle, $darkBrush, 100, 850)
$g.DrawString("1. Status Baca Multi-User: Dibuka oleh Staf TU atau Pimpinan dicatat pada pivot surat_masuk_baca secara independen (tidak saling tumpang tindih antar user).", $fontInfoBody, $darkBrush, 100, 880)
$g.DrawString("2. Forwarding Re-aktivasi: Bila surat dari disposisi diselesaikan namun perlu ditindaklanjuti ulang, Staf TU dapat melakukan reset penerusan ke pimpinan.", $fontInfoBody, $darkBrush, 100, 905)
$g.DrawString("3. Validasi Pengarsipan: SuratMasukController@arsipkan baris 383-394 secara ketat menolak pengarsipan jika masih ada lembar disposisi anak yang berstatus belum selesai.", $fontInfoBody, $darkBrush, 100, 930)
$g.DrawString("4. Restriksi Tembusan: Jika is_tembusan = 1, tombol 'Buat Disposisi' dinonaktifkan (hanya berhak membaca dan mengarsipkan).", $fontInfoBody, $darkBrush, 100, 955)

# Save Outputs
$outDir = "C:\laragon\www\belajar-laravel\uml-output"
$rootFile = "C:\laragon\www\belajar-laravel\DIAGRAM_STATE_SURAT_MASUK.png"
$folderFile = Join-Path $outDir "DIAGRAM_STATE_SURAT_MASUK.png"

$bmp.Save($rootFile, [System.Drawing.Imaging.ImageFormat]::Png)
$bmp.Save($folderFile, [System.Drawing.Imaging.ImageFormat]::Png)

$g.Dispose()
$bmp.Dispose()
Write-Host "STATE SURAT MASUK PNG SUCCESSFULLY SAVED TO BOTH LOCATIONS!"
