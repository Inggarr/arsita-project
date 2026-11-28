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

function Draw-RelLine {
    param($g, $pen, $x1, $y1, $x2, $y2, $cardText)
    $g.DrawLine($pen, [float]$x1, [float]$y1, [float]$x2, [float]$y2)
    if ($cardText) {
        $fontCard = New-Object System.Drawing.Font("Segoe UI", 9, [System.Drawing.FontStyle]::Bold)
        $cardBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(71, 85, 105))
        $midX = ($x1 + $x2) / 2
        $midY = ($y1 + $y2) / 2
        $g.DrawString($cardText, $fontCard, $cardBrush, [float]($midX + 4), [float]($midY - 14))
    }
}

# Canvas Size
$width = 2800
$height = 2300
$bmp = New-Object System.Drawing.Bitmap($width, $height)
$g = [System.Drawing.Graphics]::FromImage($bmp)
$g.SmoothingMode = [System.Drawing.Drawing2D.SmoothingMode]::AntiAlias
$g.TextRenderingHint = [System.Drawing.Text.TextRenderingHint]::ClearTypeGridFit

# Background
$bgBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(248, 250, 252))
$g.FillRectangle($bgBrush, 0, 0, $width, $height)

# Header
$bannerBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(15, 23, 42))
$g.FillRectangle($bannerBrush, 0, 0, $width, 130)
$whiteBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::White)
$subTextBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(203, 213, 225))
$fontHeader = New-Object System.Drawing.Font("Segoe UI", 26, [System.Drawing.FontStyle]::Bold)
$fontSubHeader = New-Object System.Drawing.Font("Segoe UI", 13, [System.Drawing.FontStyle]::Regular)
$g.DrawString("ENTITY RELATIONSHIP DIAGRAM (ERD) - SISTEM ARSITA", $fontHeader, $whiteBrush, 60, 25)
$g.DrawString("Relasi Seluruh Entitas Basis Data MySQL Berdasarkan Migrasi Riil (database/migrations/) | 20+ Tabel Terintegrasi", $fontSubHeader, $subTextBrush, 60, 80)

# Fonts
$fontDomainTitle = New-Object System.Drawing.Font("Segoe UI", 15, [System.Drawing.FontStyle]::Bold)
$fontTableTitle = New-Object System.Drawing.Font("Segoe UI", 11, [System.Drawing.FontStyle]::Bold)
$fontColPK = New-Object System.Drawing.Font("Segoe UI", 9, [System.Drawing.FontStyle]::Bold)
$fontColFK = New-Object System.Drawing.Font("Segoe UI", 9, [System.Drawing.FontStyle]::Bold)
$fontColRegular = New-Object System.Drawing.Font("Segoe UI", 9, [System.Drawing.FontStyle]::Regular)
$fontColType = New-Object System.Drawing.Font("Consolas", 8, [System.Drawing.FontStyle]::Regular)

# Helper function to draw an Entity Table Box
function Draw-TableEntity {
    param($g, $x, $y, $w, $tableName, $columns, $headerColor)
    
    $rowHeight = 22
    $h = 36 + ($columns.Count * $rowHeight) + 8
    $box = New-Object System.Drawing.RectangleF($x, $y, $w, $h)
    $path = Create-RoundedRectanglePath $box 10
    
    # Table background & shadow/border
    $tblBg = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::White)
    $borderPen = New-Object System.Drawing.Pen([System.Drawing.Color]::FromArgb(203, 213, 225), 1.5)
    $g.FillPath($tblBg, $path)
    $g.DrawPath($borderPen, $path)
    
    # Table Header
    $headerPath = New-Object System.Drawing.Drawing2D.GraphicsPath
    $headerPath.AddArc($x, $y, 20, 20, 180, 90)
    $headerPath.AddArc($x + $w - 20, $y, 20, 20, 270, 90)
    $headerPath.AddLine($x + $w, $y + 36, $x, $y + 36)
    $headerPath.CloseFigure()
    $hBrush = New-Object System.Drawing.SolidBrush($headerColor)
    $g.FillPath($hBrush, $headerPath)
    
    $wBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::White)
    $g.DrawString($tableName, $fontTableTitle, $wBrush, ($x + 12), ($y + 8))
    
    # Columns
    $curY = $y + 42
    $pkBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(180, 83, 9)) # amber/gold
    $fkBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(37, 99, 235)) # blue
    $regBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(51, 65, 85)) # slate
    $typeBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(100, 116, 139))
    
    foreach ($col in $columns) {
        $keyType = $col[0] # PK, FK, REG
        $colName = $col[1]
        $dataType = $col[2]
        
        if ($keyType -eq "PK") {
            $g.DrawString("🔑 " + $colName, $fontColPK, $pkBrush, ($x + 8), $curY)
        } elseif ($keyType -eq "FK") {
            $g.DrawString("🔗 " + $colName, $fontColFK, $fkBrush, ($x + 8), $curY)
        } else {
            $g.DrawString("  " + $colName, $fontColRegular, $regBrush, ($x + 8), $curY)
        }
        
        $g.DrawString($dataType, $fontColType, $typeBrush, ($x + $w - 110), $curY)
        $curY += $rowHeight
    }
}

# ==============================================================================
# DOMAIN BOUNDARIES (GROUP CONTAINERS)
# ==============================================================================
function Draw-DomainBox {
    param($g, $x, $y, $w, $h, $title, $borderColor, $titleColor)
    $rect = New-Object System.Drawing.RectangleF($x, $y, $w, $h)
    $path = Create-RoundedRectanglePath $rect 16
    $bgBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 255, 255))
    $pen = New-Object System.Drawing.Pen($borderColor, 2)
    $pen.DashStyle = [System.Drawing.Drawing2D.DashStyle]::Dash
    $tBrush = New-Object System.Drawing.SolidBrush($titleColor)
    
    $g.FillPath($bgBrush, $path)
    $g.DrawPath($pen, $path)
    $g.DrawString($title, $fontDomainTitle, $tBrush, ($x + 20), ($y + 15))
}

# 1. Master & Organisasi (Top Left: 50, 160, 680, 1020)
Draw-DomainBox $g 50 160 680 1020 "KELOMPOK 1: MASTER PENGGUNA & ORGANISASI" ([System.Drawing.Color]::FromArgb(148, 163, 184)) ([System.Drawing.Color]::FromArgb(30, 41, 59))

# 2. Surat Masuk & Disposisi (Top Right: 760, 160, 1140, 1020)
Draw-DomainBox $g 760 160 1140 1020 "KELOMPOK 2: SURAT MASUK, BACA & ALUR DISPOSISI" ([System.Drawing.Color]::FromArgb(148, 163, 184)) ([System.Drawing.Color]::FromArgb(120, 53, 15))

# 3. Surat Keluar, Persetujuan & Penomoran (Bottom Left: 50, 1210, 1360, 1040)
Draw-DomainBox $g 50 1210 1360 1040 "KELOMPOK 3: SURAT KELUAR, PARAF BERJENJANG & PENOMORAN OTOMATIS" ([System.Drawing.Color]::FromArgb(148, 163, 184)) ([System.Drawing.Color]::FromArgb(30, 58, 138))

# 4. Pengaturan & Master Pendukung (Bottom Right: 1440, 1210, 1310, 1040)
Draw-DomainBox $g 1440 1210 1310 1040 "KELOMPOK 4: PENGATURAN, KLASIFIKASI & NOTIFIKASI" ([System.Drawing.Color]::FromArgb(148, 163, 184)) ([System.Drawing.Color]::FromArgb(5, 150, 105))


# ==============================================================================
# RENDER ENTITY TABLES
# ==============================================================================

# ----------------- KELOMPOK 1: MASTER & ORGANISASI -----------------
# Table: roles
$colsRoles = @(
    @("PK", "id_role", "INT (Auto)"),
    @("REG", "nama_role", "VARCHAR(30)"),
    @("REG", "deskripsi", "VARCHAR(255)")
)
Draw-TableEntity $g 80 220 280 "roles" $colsRoles ([System.Drawing.Color]::FromArgb(71, 85, 105))

# Table: units
$colsUnits = @(
    @("PK", "id_unit", "INT (Auto)"),
    @("REG", "nama_unit", "VARCHAR(100)"),
    @("REG", "kode_unit", "VARCHAR(50)"),
    @("REG", "level", "ENUM"),
    @("FK", "parent_id", "INT (Nullable)"),
    @("REG", "status", "ENUM('aktif')")
)
Draw-TableEntity $g 410 220 300 "units" $colsUnits ([System.Drawing.Color]::FromArgb(15, 23, 42))

# Table: users
$colsUsers = @(
    @("PK", "id_user", "INT (Auto)"),
    @("REG", "nama", "VARCHAR(100)"),
    @("REG", "username", "VARCHAR(50)"),
    @("REG", "kode_jabatan", "VARCHAR(50)"),
    @("REG", "tanda_tangan", "VARCHAR(255)"),
    @("REG", "paraf", "VARCHAR(255)"),
    @("FK", "id_unit", "INT (Nullable)"),
    @("FK", "id_role", "INT"),
    @("REG", "status", "ENUM('aktif')")
)
Draw-TableEntity $g 240 450 340 "users" $colsUsers ([System.Drawing.Color]::FromArgb(30, 41, 59))


# ----------------- KELOMPOK 2: SURAT MASUK & DISPOSISI -----------------
# Table: surat_masuk
$colsSM = @(
    @("PK", "id_surat_masuk", "INT (Auto)"),
    @("REG", "nomor_surat", "VARCHAR(100)"),
    @("REG", "pengirim", "VARCHAR(150)"),
    @("REG", "perihal", "VARCHAR(255)"),
    @("REG", "file_surat", "VARCHAR(255)"),
    @("FK", "id_unit", "INT (Penerima)"),
    @("FK", "dicatat_oleh", "INT (User)"),
    @("FK", "surat_keluar_id", "INT (Nullable)"),
    @("FK", "asal_disposisi_id", "INT (Nullable)"),
    @("REG", "is_tembusan", "TINYINT(1)"),
    @("REG", "sudah_diteruskan_ke_pimpinan", "TINYINT(1)")
)
Draw-TableEntity $g 790 220 370 "surat_masuk" $colsSM ([System.Drawing.Color]::FromArgb(180, 83, 9))

# Table: surat_masuk_baca
$colsSMBaca = @(
    @("PK", "id", "INT (Auto)"),
    @("FK", "surat_masuk_id", "INT"),
    @("FK", "user_id", "INT"),
    @("REG", "waktu_baca", "TIMESTAMP")
)
Draw-TableEntity $g 1230 220 300 "surat_masuk_baca" $colsSMBaca ([System.Drawing.Color]::FromArgb(217, 119, 6))

# Table: disposisi
$colsDisp = @(
    @("PK", "id_disposisi", "INT (Auto)"),
    @("FK", "id_surat_masuk", "INT"),
    @("FK", "dari_user_id", "INT (Pimpinan)"),
    @("REG", "sifat", "ENUM"),
    @("REG", "catatan", "TEXT"),
    @("REG", "status", "ENUM")
)
Draw-TableEntity $g 790 560 370 "disposisi" $colsDisp ([System.Drawing.Color]::FromArgb(194, 65, 12))

# Table: disposisi_tujuan
$colsDispTuj = @(
    @("PK", "id_disposisi_tujuan", "INT (Auto)"),
    @("FK", "id_disposisi", "INT"),
    @("FK", "ke_user_id", "INT (Nullable)"),
    @("FK", "ke_unit_id", "INT (Nullable)"),
    @("REG", "instruksi", "VARCHAR(255)"),
    @("REG", "status", "ENUM('belum','diproses','selesai')")
)
Draw-TableEntity $g 1230 540 370 "disposisi_tujuan" $colsDispTuj ([System.Drawing.Color]::FromArgb(194, 65, 12))

# Table: tindak_lanjut
$colsTL = @(
    @("PK", "id_tindak_lanjut", "INT (Auto)"),
    @("FK", "id_disposisi_tujuan", "INT"),
    @("REG", "laporan", "TEXT"),
    @("REG", "file_laporan", "VARCHAR(255)"),
    @("REG", "status", "ENUM('diproses','selesai')")
)
Draw-TableEntity $g 1230 780 370 "tindak_lanjut" $colsTL ([System.Drawing.Color]::FromArgb(234, 88, 12))

# Table: arsip_disposisi
$colsArsipDisp = @(
    @("PK", "id", "INT (Auto)"),
    @("FK", "id_user", "INT"),
    @("FK", "id_disposisi", "INT (Nullable)"),
    @("FK", "id_disposisi_tujuan", "INT (Nullable)"),
    @("REG", "keterangan", "VARCHAR(255)")
)
Draw-TableEntity $g 1630 630 250 "arsip_disposisi" $colsArsipDisp ([System.Drawing.Color]::FromArgb(100, 116, 139))


# ----------------- KELOMPOK 3: SURAT KELUAR, ACC & PENOMORAN -----------------
# Table: surat_keluar
$colsSK = @(
    @("PK", "id_surat_keluar", "INT (Auto)"),
    @("REG", "nomor_surat", "VARCHAR(100) (Nullable)"),
    @("REG", "perihal", "VARCHAR(255)"),
    @("REG", "tujuan", "VARCHAR(255)"),
    @("REG", "tujuan_eksternal", "TEXT (JSON)"),
    @("REG", "tujuan_internal", "TEXT (JSON)"),
    @("REG", "tembusan_internal", "TEXT (JSON)"),
    @("FK", "id_unit", "INT"),
    @("FK", "dibuat_oleh", "INT (Staff TU)"),
    @("FK", "penandatangan_user_id", "INT (Pimpinan)"),
    @("REG", "status_surat", "ENUM('draft','menunggu_acc','revisi','disetujui','terkirim','diarsipkan')"),
    @("REG", "jenis_tanda_tangan", "ENUM('otomatis','basah')"),
    @("REG", "sudah_direvisi", "TINYINT(1)"),
    @("REG", "revisi_ke", "INT")
)
Draw-TableEntity $g 80 1280 430 "surat_keluar" $colsSK ([System.Drawing.Color]::FromArgb(30, 58, 138))

# Table: acc_surat_keluar
$colsACC = @(
    @("PK", "id_acc", "INT (Auto)"),
    @("FK", "id_surat_keluar", "INT"),
    @("FK", "disetujui_oleh", "INT (Pejabat)"),
    @("REG", "tahap_ke", "INT"),
    @("REG", "peran_tahap", "ENUM('kabag','wr','pejabat_akhir')"),
    @("REG", "status", "ENUM('menunggu','disetujui','ditolak')"),
    @("REG", "catatan", "TEXT (Catatan Revisi)"),
    @("REG", "tanggal_acc", "TIMESTAMP")
)
Draw-TableEntity $g 580 1280 380 "acc_surat_keluar" $colsACC ([System.Drawing.Color]::FromArgb(37, 99, 235))

# Table: nomor_surat
$colsNomor = @(
    @("PK", "id_nomor", "INT (Auto)"),
    @("FK", "id_surat_keluar", "INT (Unique)"),
    @("FK", "id_unit", "INT"),
    @("FK", "id_jenis_surat", "INT"),
    @("REG", "nomor_urut", "INT (Sequence)"),
    @("REG", "nomor_surat_lengkap", "VARCHAR(150) (Unique)"),
    @("REG", "tahun", "YEAR"),
    @("REG", "bulan", "TINYINT"),
    @("REG", "tanggal_dibuat", "DATE")
)
Draw-TableEntity $g 580 1620 380 "nomor_surat" $colsNomor ([System.Drawing.Color]::FromArgb(2, 132, 199))

# Table: lampiran_surat_keluar
$colsLampSK = @(
    @("PK", "id_lampiran", "INT (Auto)"),
    @("FK", "id_surat_keluar", "INT"),
    @("REG", "nama_file", "VARCHAR(255)"),
    @("REG", "file_path", "VARCHAR(255)"),
    @("REG", "ukuran_file", "INT")
)
Draw-TableEntity $g 1020 1280 340 "lampiran_surat_keluar" $colsLampSK ([System.Drawing.Color]::FromArgb(71, 85, 105))


# ----------------- KELOMPOK 4: PENGATURAN, KLASIFIKASI & NOTIFIKASI -----------------
# Table: kategori_surat
$colsKat = @(
    @("PK", "id_kategori", "BIGINT (Auto)"),
    @("REG", "nama_kategori", "VARCHAR(100)"),
    @("REG", "kode_kategori", "VARCHAR(30) (Arsip)")
)
Draw-TableEntity $g 1480 1280 320 "kategori_surat" $colsKat ([System.Drawing.Color]::FromArgb(5, 150, 105))

# Table: jenis_surat
$colsJenis = @(
    @("PK", "id_jenis_surat", "BIGINT (Auto)"),
    @("FK", "kategori_id", "INT"),
    @("REG", "nama_jenis", "VARCHAR(100)"),
    @("REG", "kode_jenis", "VARCHAR(20)"),
    @("REG", "template_format", "TEXT")
)
Draw-TableEntity $g 1480 1480 320 "jenis_surat" $colsJenis ([System.Drawing.Color]::FromArgb(5, 150, 105))

# Table: format_nomor
$colsFormat = @(
    @("PK", "id_format", "BIGINT (Auto)"),
    @("FK", "id_unit", "BIGINT"),
    @("FK", "id_jenis_surat", "BIGINT"),
    @("REG", "format_penomoran", "VARCHAR(255)")
)
Draw-TableEntity $g 1880 1480 340 "format_nomor" $colsFormat ([System.Drawing.Color]::FromArgb(16, 185, 129))

# Table: pengaturan_rantai_paraf
$colsRantai = @(
    @("PK", "id", "INT (Auto)"),
    @("FK", "id_unit", "INT"),
    @("REG", "tahap_ke", "INT"),
    @("REG", "peran_tahap", "VARCHAR(50)")
)
Draw-TableEntity $g 1480 1780 320 "pengaturan_rantai_paraf" $colsRantai ([System.Drawing.Color]::FromArgb(79, 70, 229))

# Table: pemetaan_bidang_wr
$colsWR = @(
    @("PK", "id", "INT (Auto)"),
    @("FK", "id_unit", "INT"),
    @("FK", "wr_user_id", "INT (Pimpinan)"),
    @("REG", "bidang", "VARCHAR(100)")
)
Draw-TableEntity $g 1880 1780 340 "pemetaan_bidang_wr" $colsWR ([System.Drawing.Color]::FromArgb(79, 70, 229))

# Table: pengaturan_surat
$colsPengaturan = @(
    @("PK", "id", "INT (Auto)"),
    @("FK", "id_unit", "INT"),
    @("REG", "kunci", "VARCHAR(100)"),
    @("REG", "nilai", "TEXT")
)
Draw-TableEntity $g 2280 1780 300 "pengaturan_surat" $colsPengaturan ([System.Drawing.Color]::FromArgb(100, 116, 139))

# Table: notifikasi
$colsNotif = @(
    @("PK", "id", "BIGINT (Auto)"),
    @("FK", "user_id", "INT"),
    @("REG", "judul", "VARCHAR(150)"),
    @("REG", "pesan", "TEXT"),
    @("REG", "link", "VARCHAR(255)"),
    @("REG", "is_read", "TINYINT(1)")
)
Draw-TableEntity $g 2280 1480 300 "notifikasi" $colsNotif ([System.Drawing.Color]::FromArgb(13, 148, 136))


# ==============================================================================
# RELATIONSHIP CONNECTORS (LINES & CARDINALITY LABELS)
# ==============================================================================
$relPen = New-Object System.Drawing.Pen([System.Drawing.Color]::FromArgb(100, 116, 139), 2)
$relPenBold = New-Object System.Drawing.Pen([System.Drawing.Color]::FromArgb(37, 99, 235), 2.5)
$crossDomainPen = New-Object System.Drawing.Pen([System.Drawing.Color]::FromArgb(217, 119, 6), 2)
$crossDomainPen.DashStyle = [System.Drawing.Drawing2D.DashStyle]::Dash

# 1. roles -> users (1:N)
Draw-RelLine $g $relPen 220 280 280 450 "1 : N"

# 2. units -> users (1:N)
Draw-RelLine $g $relPen 560 380 480 450 "1 : N"

# 3. units -> units (parent self-rel 1:N)
$g.DrawArc($relPen, 680, 240, 50, 60, 270, 180)
$g.DrawString("parent 1:N", $fontColType, $relPen.Brush, 715, 265)

# 4. users -> surat_masuk (dicatat_oleh 1:N)
Draw-RelLine $g $crossDomainPen 580 520 790 340 "dicatat_oleh (1 : N)"

# 5. units -> surat_masuk (id_unit penerima 1:N)
Draw-RelLine $g $crossDomainPen 710 320 790 320 "id_unit (1 : N)"

# 6. surat_masuk -> surat_masuk_baca (1:N)
Draw-RelLine $g $relPen 1160 300 1230 300 "1 : N"

# 7. surat_masuk -> disposisi (1:N)
Draw-RelLine $g $relPen 975 490 975 560 "1 : N"

# 8. disposisi -> disposisi_tujuan (1:N)
Draw-RelLine $g $relPen 1160 620 1230 620 "1 : N"

# 9. disposisi_tujuan -> tindak_lanjut (1:N)
Draw-RelLine $g $relPen 1415 710 1415 780 "1 : N"

# 10. disposisi -> arsip_disposisi (1:N)
Draw-RelLine $g $relPen 1600 660 1630 660 "1 : N"

# 11. surat_keluar -> acc_surat_keluar (1:N)
Draw-RelLine $g $relPen 510 1380 580 1380 "1 : N"

# 12. surat_keluar -> nomor_surat (1:1)
Draw-RelLine $g $relPenBold 400 1610 580 1680 "1 : 1 (Unique)"

# 13. surat_keluar -> lampiran_surat_keluar (1:N)
Draw-RelLine $g $relPen 960 1380 1020 1380 "1 : N"

# 14. surat_keluar -> surat_masuk (Distribusi Internal Otomatis 1:N)
$interLine = New-Object System.Drawing.Pen([System.Drawing.Color]::FromArgb(16, 185, 129), 2.5)
$interLine.DashStyle = [System.Drawing.Drawing2D.DashStyle]::Dash
$g.DrawLine($interLine, 280, 1280, 280, 1140)
$g.DrawLine($interLine, 280, 1140, 770, 1140)
$g.DrawLine($interLine, 770, 1140, 770, 420)
$g.DrawLine($interLine, 770, 420, 790, 420)
$g.DrawString("Distribusi Otomatis (surat_keluar_id) 1:N", $fontColPK, $interLine.Brush, 320, 1120)

# 15. disposisi_tujuan -> surat_masuk (Asal Disposisi Lintas Unit 1:N)
$g.DrawLine($interLine, 1230, 680, 1180, 680)
$g.DrawLine($interLine, 1180, 680, 1180, 440)
$g.DrawLine($interLine, 1180, 440, 1160, 440)
$g.DrawString("Asal Disposisi (asal_disposisi_id) 1:N", $fontColPK, $interLine.Brush, 1000, 460)

# 16. kategori_surat -> jenis_surat (1:N)
Draw-RelLine $g $relPen 1640 1360 1640 1480 "1 : N"

# 17. jenis_surat -> format_nomor (1:N)
Draw-RelLine $g $relPen 1800 1540 1880 1540 "1 : N"


# Legend / Legend Box at bottom right
$legBox = New-Object System.Drawing.RectangleF(50, 2180, 2600, 90)
$legBg = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::White)
$legPen = New-Object System.Drawing.Pen([System.Drawing.Color]::FromArgb(203, 213, 225), 1.5)
$legPath = Create-RoundedRectanglePath $legBox 10
$g.FillPath($legBg, $legPath)
$g.DrawPath($legPen, $legPath)

$fontLeg = New-Object System.Drawing.Font("Segoe UI", 10, [System.Drawing.FontStyle]::Regular)
$fontLegB = New-Object System.Drawing.Font("Segoe UI", 10, [System.Drawing.FontStyle]::Bold)
$darkBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(15, 23, 42))

$g.DrawString("KETERANGAN SIMBOL & RELASI:", $fontLegB, $darkBrush, 70, 2200)
$g.DrawString("🔑 = Primary Key (PK)   |   🔗 = Foreign Key (FK)   |   1 : N = Relasi One-to-Many   |   1 : 1 = Relasi One-to-One", $fontLeg, $darkBrush, 320, 2200)
$g.DrawString("Garis Putus-putus Hijau = Trigger Otomatis Aplikasi (Distribusi Surat Internal & Disposisi Lintas Unit)", $fontLeg, [System.Drawing.Brushes]::ForestGreen, 320, 2225)
$g.DrawString("Seluruh 20 tabel sesuai 100% dengan database/migrations/ proyek ARSITA aktif", $fontLegB, [System.Drawing.Brushes]::Navy, 1950, 2210)

# Save Outputs
$outDir = "C:\laragon\www\belajar-laravel\uml-output"
$rootFile = "C:\laragon\www\belajar-laravel\DIAGRAM_ERD_DATABASE.png"
$folderFile = Join-Path $outDir "DIAGRAM_ERD_DATABASE.png"

$bmp.Save($rootFile, [System.Drawing.Imaging.ImageFormat]::Png)
$bmp.Save($folderFile, [System.Drawing.Imaging.ImageFormat]::Png)

$g.Dispose()
$bmp.Dispose()
Write-Host "ERD PNG SUCCESSFULLY SAVED TO BOTH LOCATIONS!"
