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
$height = 2000
$bmp = New-Object System.Drawing.Bitmap($width, $height)
$g = [System.Drawing.Graphics]::FromImage($bmp)
$g.SmoothingMode = [System.Drawing.Drawing2D.SmoothingMode]::AntiAlias
$g.TextRenderingHint = [System.Drawing.Text.TextRenderingHint]::ClearTypeGridFit

# Colors
$bgBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(248, 250, 252))
$g.FillRectangle($bgBrush, 0, 0, $width, $height)

# Fonts
$fontHeader = New-Object System.Drawing.Font("Segoe UI", 26, [System.Drawing.FontStyle]::Bold)
$fontSubHeader = New-Object System.Drawing.Font("Segoe UI", 14, [System.Drawing.FontStyle]::Regular)
$fontSecTitle = New-Object System.Drawing.Font("Segoe UI", 18, [System.Drawing.FontStyle]::Bold)
$fontStateTitle = New-Object System.Drawing.Font("Segoe UI", 15, [System.Drawing.FontStyle]::Bold)
$fontStateDesc = New-Object System.Drawing.Font("Segoe UI", 11, [System.Drawing.FontStyle]::Regular)
$fontTransLabel = New-Object System.Drawing.Font("Segoe UI", 10, [System.Drawing.FontStyle]::Bold)
$fontTransSub = New-Object System.Drawing.Font("Segoe UI", 9, [System.Drawing.FontStyle]::Italic)

# Header
$bannerBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(15, 23, 42))
$g.FillRectangle($bannerBrush, 0, 0, $width, 140)
$whiteBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::White)
$subTextBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(203, 213, 225))
$g.DrawString("DIAGRAM STATE MACHINE - SISTEM ARSITA", $fontHeader, $whiteBrush, 60, 30)
$g.DrawString("Visualisasi Siklus Hidup & Transisi Status: (1) Surat Keluar dan (2) Disposisi | Berdasarkan Kode Sumber Riil", $fontSubHeader, $subTextBrush, 60, 85)

# Shared Pens and Brushes
$linePen = New-Object System.Drawing.Pen([System.Drawing.Color]::FromArgb(71, 85, 105), 3)
$initBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(30, 41, 59))
$finalPen = New-Object System.Drawing.Pen([System.Drawing.Color]::FromArgb(30, 41, 59), 4)

# ==============================================================================
# SECTION 1: STATE MACHINE SURAT KELUAR (Top Half: Y = 170 to 1020)
# ==============================================================================
$sec1Box = New-Object System.Drawing.RectangleF(50, 160, 2300, 830)
$sec1Bg = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 255, 255))
$sec1Pen = New-Object System.Drawing.Pen([System.Drawing.Color]::FromArgb(226, 232, 240), 2)
$sec1Path = Create-RoundedRectanglePath $sec1Box 16
$g.FillPath($sec1Bg, $sec1Path)
$g.DrawPath($sec1Pen, $sec1Path)

$sec1TitleBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(30, 58, 138))
$g.DrawString("1. SIKLUS HIDUP & STATUS SURAT KELUAR (app/Models/SuratKeluar.php & PersetujuanController.php)", $fontSecTitle, $sec1TitleBrush, 80, 185)

# Start Node
$g.FillEllipse($initBrush, 100, 310, 40, 40)
Draw-Arrow $g $linePen 140 330 220 330
$g.DrawString("Input Naskah Baru`nSuratKeluarController@store", $fontTransSub, $initBrush, 130, 345)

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
    $headerRect = New-Object System.Drawing.RectangleF($x, $y, $w, 50)
    $headerPath = New-Object System.Drawing.Drawing2D.GraphicsPath
    $headerPath.AddArc($x, $y, 28, 28, 180, 90)
    $headerPath.AddArc($x + $w - 28, $y, 28, 28, 270, 90)
    $headerPath.AddLine($x + $w, $y + 50, $x, $y + 50)
    $headerPath.CloseFigure()
    $g.FillPath($headerBrush, $headerPath)
    
    $wBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::White)
    $g.DrawString($title, $fontStateTitle, $wBrush, ($x + 15), ($y + 12))
    
    $txtBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(51, 65, 85))
    $codeBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(15, 23, 42))
    $g.DrawString("status_surat: `"$codeStatus`"", $fontTransLabel, $codeBrush, ($x + 15), ($y + 60))
    
    $curY = $y + 85
    foreach ($bullet in $bullets) {
        $g.DrawString("• " + $bullet, $fontStateDesc, $txtBrush, ($x + 15), $curY)
        $curY += 24
    }
}

# 1. State DRAFT
$draftBullets = @(
    "Naskah dibuat oleh Staf TU Unit",
    "Belum memiliki nomor surat resmi",
    "Bisa diedit berulang kali / hapus draft",
    "Belum masuk antrean pimpinan"
)
Draw-StateBox $g 220 250 340 180 "DRAFT" "draft" $draftBullets ([System.Drawing.Color]::FromArgb(100, 116, 139))

# Transition Draft -> Menunggu_ACC
Draw-Arrow $g $linePen 560 330 680 330
$g.DrawString("Ajukan Persetujuan`n(SuratKeluarController@ajukan)`n[Buat acc_surat_keluar]", $fontTransLabel, $sec1TitleBrush, 565, 270)

# 2. State MENUNGGU_ACC
$menungguBullets = @(
    "Masuk antrean persetujuan pejabat",
    "Non-Rektorat: 1 tahap langsung pimpinan",
    "Rektorat: Paraf berjenjang dinamis",
    "Tahap 1: Kabiro AUAK (paraf 1)",
    "Tahap 2: WR Bidang (paraf 2)",
    "Tahap Akhir: ACC Rektor / WR"
)
Draw-StateBox $g 680 230 380 230 "MENUNGGU_ACC" "menunggu_acc" $menungguBullets ([System.Drawing.Color]::FromArgb(217, 119, 6))

# Transition Menunggu_ACC -> Revisi
Draw-Arrow $g $linePen 870 460 870 560
$dangerBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(220, 38, 38))
$g.DrawString("Ditolak / Catatan Perbaikan`n(PersetujuanController: tolak/revisi)", $fontTransLabel, $dangerBrush, 880, 495)

# 3. State REVISI
$revisiBullets = @(
    "Dikembalikan ke Staf TU pembuat",
    "Pimpinan menyertakan catatan koreksi",
    "Staf TU mengedit perbaikan naskah",
    "Wajib flag: sudah_direvisi = true",
    "Increment counter: revisi_ke++"
)
Draw-StateBox $g 680 560 380 190 "REVISI" "revisi" $revisiBullets ([System.Drawing.Color]::FromArgb(220, 38, 38))

# Transition Revisi -> Menunggu_ACC (Return)
$curvePen = New-Object System.Drawing.Pen([System.Drawing.Color]::FromArgb(37, 99, 235), 3)
$curvePen.DashStyle = [System.Drawing.Drawing2D.DashStyle]::Dash
$g.DrawLine($curvePen, 680, 650, 600, 650)
$g.DrawLine($curvePen, 600, 650, 600, 420)
Draw-Arrow $g $curvePen 600 420 680 420
$g.DrawString("Ajukan Kembali`n[sudah_direvisi == true]", $fontTransLabel, $sec1TitleBrush, 480, 520)

# Transition Menunggu_ACC -> DISETUJUI & TERKIRIM
$successBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(22, 101, 52))
# Fork arrow to Disetujui
$g.DrawLine($linePen, 1060, 310, 1180, 310)
$g.DrawLine($linePen, 1180, 310, 1180, 270)
Draw-Arrow $g $linePen 1180 270 1260 270
$g.DrawString("ACC Final (Tujuan Eksternal)`n[Generate Nomor Resmi + Lock]", $fontTransLabel, $successBrush, 1070, 240)

# Fork arrow to Terkirim
$g.DrawLine($linePen, 1180, 310, 1180, 430)
Draw-Arrow $g $linePen 1180 430 1260 430
$g.DrawString("ACC Final (Tujuan Unit Internal)`n[Generate Nomor + Auto Surat Masuk]", $fontTransLabel, $successBrush, 1070, 440)

# 4. State DISETUJUI
$setujuBullets = @(
    "Naskah resmi telah ditandatangani",
    "Nomor surat resmi telah digenerate",
    "Ditujukan ke pihak eksternal (luar kampus)",
    "Telah siap cetak fisik / kirim kurir/email"
)
Draw-StateBox $g 1260 200 370 170 "DISETUJUI" "disetujui" $setujuBullets ([System.Drawing.Color]::FromArgb(22, 101, 52))

# 5. State TERKIRIM
$terkirimBullets = @(
    "Naskah resmi telah ditandatangani",
    "Nomor surat resmi telah digenerate",
    "Ditujukan ke Unit Internal kampus",
    "Otomatis masuk ke inbox Surat Masuk tujuan"
)
Draw-StateBox $g 1260 390 370 170 "TERKIRIM" "terkirim" $terkirimBullets ([System.Drawing.Color]::FromArgb(13, 148, 136))

# Transition Disetujui/Terkirim -> DIARSIPKAN
$g.DrawLine($linePen, 1630, 280, 1750, 280)
$g.DrawLine($linePen, 1630, 470, 1750, 470)
$g.DrawLine($linePen, 1750, 280, 1750, 470)
Draw-Arrow $g $linePen 1750 375 1830 375
$g.DrawString("Pindahkan ke Arsip`n(SuratKeluarController@arsipkan)", $fontTransLabel, $sec1TitleBrush, 1650, 340)

# 6. State DIARSIPKAN
$arsipBullets = @(
    "Naskah telah selesai siklus aktifnya",
    "Disimpan di Pusat Arsip Surat Keluar",
    "Bisa ditinjau riwayat & diunduh kembali",
    "Status soft delete / arsip permanen"
)
Draw-StateBox $g 1830 280 360 180 "DIARSIPKAN" "diarsipkan" $arsipBullets ([System.Drawing.Color]::FromArgb(79, 70, 229))

# End Node
Draw-Arrow $g $linePen 2190 370 2260 370
$g.FillEllipse($initBrush, 2260, 355, 30, 30)
$g.DrawEllipse($finalPen, 2256, 351, 38, 38)

# ==============================================================================
# SECTION 2: STATE MACHINE DISPOSISI (Bottom Half: Y = 1040 to 1920)
# ==============================================================================
$sec2Box = New-Object System.Drawing.RectangleF(50, 1020, 2300, 920)
$sec2Bg = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 255, 255))
$sec2Pen = New-Object System.Drawing.Pen([System.Drawing.Color]::FromArgb(226, 232, 240), 2)
$sec2Path = Create-RoundedRectanglePath $sec2Box 16
$g.FillPath($sec2Bg, $sec2Path)
$g.DrawPath($sec2Pen, $sec2Path)

$sec2TitleBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(120, 53, 15))
$g.DrawString("2. SIKLUS HIDUP & STATUS DISPOSISI (app/Models/DisposisiTujuan.php & DisposisiController.php)", $fontSecTitle, $sec2TitleBrush, 80, 1045)

# Start Node Disposisi
$g.FillEllipse($initBrush, 100, 1280, 40, 40)
Draw-Arrow $g $linePen 140 1300 240 1300
$g.DrawString("Pimpinan Terbitkan Disposisi`nDisposisiController@store`n[Target user / target unit]", $fontTransSub, $initBrush, 110, 1350)

# 1. State BELUM_DIPROSES
$belumBullets = @(
    "Lembar disposisi terbit di inbox penerima",
    "Jika Target Unit: TU teruskan ke pimpinan",
    "Bisa diteruskan bertingkat (eskalasi)",
    "Menunggu respon atau aksi awal pelaksana",
    "Muncul indikator 'Perlu Ditindaklanjuti'"
)
Draw-StateBox $g 240 1200 400 210 "BELUM_DIPROSES" "belum_diproses" $belumBullets ([System.Drawing.Color]::FromArgb(217, 119, 6))

# Transition Belum_Diproses -> Diproses
Draw-Arrow $g $linePen 640 1270 780 1270
$g.DrawString("Input Progres Kerja Bertahap`nstatus='diproses'`n(DisposisiController@tindakLanjut)", $fontTransLabel, $sec2TitleBrush, 645, 1220)

# Direct Transition Belum_Diproses -> Selesai
$directPen = New-Object System.Drawing.Pen([System.Drawing.Color]::FromArgb(22, 101, 52), 3)
$directPen.DashStyle = [System.Drawing.Drawing2D.DashStyle]::Dash
$g.DrawLine($directPen, 440, 1410, 440, 1530)
$g.DrawLine($directPen, 440, 1530, 1370, 1530)
Draw-Arrow $g $directPen 1370 1530 1370 1440
$g.DrawString("Tuntas Langsung (Unggah Laporan Bukti Akhir, status='selesai')", $fontTransLabel, $successBrush, 600, 1540)

# 2. State DIPROSES
$diprosesBullets = @(
    "Pelaksana telah memulai pengerjaan tugas",
    "Catatan tindak lanjut bertahap tersimpan",
    "Dapat terus menambah riwayat progres",
    "Pimpinan dapat memantau perkembangan",
    "Belum mengunggah hasil final"
)
Draw-StateBox $g 780 1200 390 200 "DIPROSES" "diproses" $diprosesBullets ([System.Drawing.Color]::FromArgb(2, 132, 199))

# Self Loop Diproses
$loopPen = New-Object System.Drawing.Pen([System.Drawing.Color]::FromArgb(2, 132, 199), 2)
$g.DrawArc($loopPen, 920, 1140, 100, 70, 180, 270)
Draw-Arrow $g $loopPen 970 1140 970 1200
$g.DrawString("Update progres berkala", $fontTransSub, $initBrush, 980, 1150)

# Transition Diproses -> Selesai
Draw-Arrow $g $linePen 1170 1270 1280 1270
$g.DrawString("Tuntaskan & Upload Bukti Final`nstatus='selesai'`n[Cascade cek target lain]", $fontTransLabel, $successBrush, 1175, 1215)

# 3. State SELESAI
$selesaiBullets = @(
    "Laporan akhir & berkas bukti tuntas diunggah",
    "Sistem cek seluruh target penerima:",
    "Jika seluruh target 'selesai', disposisi induk = selesai",
    "Notifikasi tuntas dikirim ke pimpinan pengirim",
    "Syarat mutlak sebelum bisa diarsipkan"
)
Draw-StateBox $g 1280 1190 420 220 "SELESAI" "selesai" $selesaiBullets ([System.Drawing.Color]::FromArgb(22, 101, 52))

# Transition Selesai <-> DIARSIPKAN
Draw-Arrow $g $linePen 1700 1260 1820 1260
$g.DrawString("Pindahkan ke Arsip`n(arsipkan)", $fontTransLabel, $sec1TitleBrush, 1710, 1220)

$restorePen = New-Object System.Drawing.Pen([System.Drawing.Color]::FromArgb(180, 83, 9), 3)
$restorePen.DashStyle = [System.Drawing.Drawing2D.DashStyle]::Dash
$g.DrawLine($restorePen, 1820, 1340, 1700, 1340)
Draw-Arrow $g $restorePen 1715 1340 1700 1340
$g.DrawString("Pulihkan dari Arsip`n(kembalikanArsip)", $fontTransLabel, $restorePen.Brush, 1710, 1355)

# 4. State DIARSIPKAN (DISPOSISI)
$arsipDispBullets = @(
    "Disposisi tuntas telah diarsipkan",
    "Tercatat di tabel arsip_disposisi",
    "Hanya bisa diarsipkan jika status='selesai'",
    "Bisa dipulihkan kembali ke status 'selesai'",
    "Aman tersimpan di Pusat Arsip"
)
Draw-StateBox $g 1820 1210 370 210 "DIARSIPKAN" "diarsipkan" $arsipDispBullets ([System.Drawing.Color]::FromArgb(79, 70, 229))

# End Node Disposisi
Draw-Arrow $g $linePen 2190 1315 2260 1315
$g.FillEllipse($initBrush, 2260, 1300, 30, 30)
$g.DrawEllipse($finalPen, 2256, 1296, 38, 38)

# Save Outputs
$outDir = "C:\laragon\www\belajar-laravel\uml-output"
$rootFile = "C:\laragon\www\belajar-laravel\DIAGRAM_STATE_MACHINE.png"
$folderFile = Join-Path $outDir "DIAGRAM_STATE_MACHINE.png"

$bmp.Save($rootFile, [System.Drawing.Imaging.ImageFormat]::Png)
$bmp.Save($folderFile, [System.Drawing.Imaging.ImageFormat]::Png)

$g.Dispose()
$bmp.Dispose()
Write-Host "STATE DIAGRAM PNG SUCCESSFULLY SAVED TO BOTH LOCATIONS!"
