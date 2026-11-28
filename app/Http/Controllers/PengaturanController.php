<?php

namespace App\Http\Controllers;

use App\Models\FormatNomor;
use App\Models\JenisSurat;
use App\Models\KategoriSurat;
use App\Models\PemetaanBidangWr;
use App\Models\PengaturanRantaiParaf;
use App\Models\PengaturanSurat;
use App\Models\SifatSurat;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PengaturanController extends Controller
{
    private function checkAccess(): void
    {
        $user = Auth::user();
        if (! $user || (! $user->isAdminRektorat() && ! $user->isStaffTu())) {
            abort(403, 'Akses ditolak. Halaman pengaturan hanya dapat diakses oleh Admin atau Staff TU/Sekretaris.');
        }
    }

    public function unitOrganisasiIndex()
    {
        $units = Unit::with('parent')->orderBy('nama_unit')->get();

        $rektorat = $units->where('level', 'rektorat')->values();
        $fakultas = $units->where('level', 'fakultas')->values();
        $groupedUnits = collect();

        if ($rektorat->isNotEmpty()) {
            $groupedUnits->push([
                'title' => 'Rektorat',
                'level' => 'Rektorat',
                'items' => $rektorat,
            ]);
        }

        foreach ($fakultas as $fak) {
            $children = $units->where('id_parent', $fak->id_unit)->values();
            $groupedUnits->push([
                'title' => $fak->nama_unit,
                'level' => 'Fakultas',
                'items' => collect([$fak])->merge($children),
            ]);
        }

        $usedIds = $groupedUnits->flatMap(fn ($g) => $g['items']->pluck('id_unit'))->unique();
        $lainnya = $units->whereNotIn('id_unit', $usedIds)->values();
        if ($lainnya->isNotEmpty()) {
            $groupedUnits->push([
                'title' => 'Unit Lainnya / Tanpa Induk',
                'level' => 'Lainnya',
                'items' => $lainnya,
            ]);
        }

        return view('unit_organisasi.index', compact('units', 'groupedUnits'));
    }

    public function unitOrganisasiShow(int $id)
    {
        $unit = Unit::with(['parent', 'children'])->withCount(['users', 'suratMasuk', 'suratKeluar', 'formatNomor'])->findOrFail($id);
        return view('unit_organisasi.show', compact('unit'));
    }

    public function unitOrganisasiEdit(int $id)
    {
        $unit = Unit::findOrFail($id);
        $units = Unit::where('id_unit', '!=', $id)->orderBy('level')->orderBy('nama_unit')->get();
        return view('unit_organisasi.edit', compact('unit', 'units'));
    }

    public function index(Request $request): View
    {
        $this->checkAccess();

        $user = Auth::user();
        $activeTab = $request->query('tab', 'format-nomor');

        // Jika Staff TU / Sekretaris atau Admin Unit, hanya tampilkan format nomor & data unitnya sendiri
        $formatQuery = FormatNomor::with(['unit', 'jenisSurat', 'kategori']);
        if (! $user->isAdminRektorat()) {
            $formatQuery->where('id_unit', $user->id_unit);
            $units = Unit::with('parent')->where('id_unit', $user->id_unit)->get();
        } else {
            $units = Unit::with('parent')->orderBy('nama_unit')->get();
        }

        $formatList = $formatQuery->get();
        $jenisList = JenisSurat::with('kategori')->orderBy('nama_jenis')->get();
        $kategoriList = KategoriSurat::withCount('jenisSurat')->orderBy('nama_kategori')->get();
        $sifatList = SifatSurat::orderBy('id_sifat')->get();

        $targetUnitId = null;
        if (! $user->isAdminRektorat()) {
            $targetUnitId = $user->id_unit;
        } elseif ($request->filled('id_unit')) {
            $targetUnitId = (int) $request->id_unit;
        }

        $kopSurat = PengaturanSurat::group('kop_surat', $targetUnitId);
        $formatSurat = PengaturanSurat::group('format_surat', $targetUnitId);

        // Data khusus Paraf Berjenjang
        $parafUnitId = $targetUnitId ?: 1;
        $parafAktif = (bool) PengaturanSurat::where('id_unit', $parafUnitId)->where('key', 'paraf_berjenjang_aktif')->value('value');
        $rantaiParaf = PengaturanRantaiParaf::with('targetUser')
            ->where('id_unit', $parafUnitId)
            ->orderBy('penandatangan_tipe')
            ->orderBy('urutan')
            ->get();
        $pemetaanWr = PemetaanBidangWr::with(['kategori', 'jenisSurat', 'wakilRektor'])
            ->where('id_unit', $parafUnitId)
            ->get();
        $pejabatUnit = User::where('id_unit', $parafUnitId)
            ->where('id_role', 4)
            ->where('status', 'aktif')
            ->orderBy('nama')
            ->get();

        return view('pengaturan.index', compact(
            'activeTab', 'formatList', 'units', 'jenisList', 'kategoriList', 'sifatList',
            'kopSurat', 'formatSurat', 'user', 'targetUnitId',
            'parafAktif', 'rantaiParaf', 'pemetaanWr', 'pejabatUnit', 'parafUnitId'
        ));
    }

    /* ─────────────────────── Format Nomor ─────────────────────── */

    public function formatNomorStore(Request $request): RedirectResponse
    {
        $this->checkAccess();
        $user = Auth::user();

        // Validasi pembatasan unit untuk Staff TU / Sekretaris / Admin Unit
        $idUnit = (int) $request->id_unit;
        if (! $user->isAdminRektorat() && (int) $user->id_unit !== $idUnit) {
            abort(403, 'Anda hanya dapat mengatur format penomoran untuk unit Anda sendiri.');
        }

        $request->validate([
            'id_unit' => 'required|exists:units,id_unit',
            'id_jenis_surat' => 'required|exists:jenis_surat,id_jenis_surat',
            'kategori_id' => 'nullable|exists:kategori_surat,id_kategori',
            'format_nomor' => [
                'required',
                'string',
                'max:100',
                function ($attribute, $value, $fail) {
                    if (! str_contains($value, '{nomor}') && ! str_contains($value, '{nomor4}')) {
                        $fail('Template format nomor wajib menyertakan token {nomor} atau {nomor4}.');
                    }
                    preg_match_all('/\{([a-zA-Z0-9_]+)\}/', $value, $matches);
                    $allowedTokens = [
                        'sifat_kode', 'nomor4', 'nomor', 'kode_jenis', 'kode_unit',
                        'kode_jabatan', 'kode_arsip', 'bulan', 'bulan_romawi', 'tahun',
                    ];
                    foreach ($matches[1] as $token) {
                        if (! in_array($token, $allowedTokens, true)) {
                            $fail("Token {{$token}} tidak dikenali oleh sistem.");
                        }
                    }
                },
            ],
            'contoh' => 'nullable|string|max:100',
        ]);

        $contoh = $request->contoh;
        if (! $contoh) {
            $contoh = $this->generatePreviewContoh($idUnit, $request->format_nomor);
        }

        FormatNomor::create([
            'id_unit' => $idUnit,
            'id_jenis_surat' => $request->id_jenis_surat,
            'kategori_id' => $request->kategori_id ?: null,
            'format_nomor' => $request->format_nomor,
            'contoh' => $contoh,
            'nomor_terakhir' => 0,
            'aktif' => 1,
        ]);

        return redirect()->route('pengaturan.index', ['tab' => 'format-nomor'])
            ->with('success', 'Format penomoran surat berhasil ditambahkan.');
    }

    public function formatNomorUpdate(Request $request, int $id): RedirectResponse
    {
        $this->checkAccess();
        $user = Auth::user();

        $format = FormatNomor::findOrFail($id);

        // Validasi hak akses unit
        if (! $user->isAdminRektorat() && (int) $user->id_unit !== (int) $format->id_unit) {
            abort(403, 'Akses ditolak. Anda tidak berhak mengubah format penomoran unit lain.');
        }

        $idUnit = $user->isAdminRektorat() ? (int) $request->id_unit : (int) $user->id_unit;

        $request->validate([
            'id_unit' => 'required|exists:units,id_unit',
            'id_jenis_surat' => 'required|exists:jenis_surat,id_jenis_surat',
            'kategori_id' => 'nullable|exists:kategori_surat,id_kategori',
            'format_nomor' => [
                'required',
                'string',
                'max:100',
                function ($attribute, $value, $fail) {
                    if (! str_contains($value, '{nomor}') && ! str_contains($value, '{nomor4}')) {
                        $fail('Template format nomor wajib menyertakan token {nomor} atau {nomor4}.');
                    }
                    preg_match_all('/\{([a-zA-Z0-9_]+)\}/', $value, $matches);
                    $allowedTokens = [
                        'sifat_kode', 'nomor4', 'nomor', 'kode_jenis', 'kode_unit',
                        'kode_jabatan', 'kode_arsip', 'bulan', 'bulan_romawi', 'tahun',
                    ];
                    foreach ($matches[1] as $token) {
                        if (! in_array($token, $allowedTokens, true)) {
                            $fail("Token {{$token}} tidak dikenali oleh sistem.");
                        }
                    }
                },
            ],
            'contoh' => 'nullable|string|max:100',
            'aktif' => 'nullable|in:0,1',
        ]);

        $contoh = $request->contoh;
        if (! $contoh) {
            $contoh = $this->generatePreviewContoh($idUnit, $request->format_nomor);
        }

        $format->update([
            'id_unit' => $idUnit,
            'id_jenis_surat' => $request->id_jenis_surat,
            'kategori_id' => $request->kategori_id ?: null,
            'format_nomor' => $request->format_nomor,
            'contoh' => $contoh,
            'aktif' => $request->has('aktif') ? (int) $request->aktif : 1,
        ]);

        // Catatan: Nomor surat yang sudah terbit di nomor_surat TIDAK diubah.
        // Format baru hanya berlaku untuk penomoran surat yang akan diterbitkan setelahnya.
        return redirect()->route('pengaturan.index', ['tab' => 'format-nomor'])
            ->with('success', 'Format penomoran berhasil diperbarui.');
    }

    public function formatNomorDestroy(int $id): RedirectResponse
    {
        $this->checkAccess();
        $user = Auth::user();

        $format = FormatNomor::findOrFail($id);

        if (! $user->isAdminRektorat() && (int) $user->id_unit !== (int) $format->id_unit) {
            abort(403, 'Akses ditolak. Anda tidak berhak menghapus format penomoran unit lain.');
        }

        $format->delete();

        return redirect()->route('pengaturan.index', ['tab' => 'format-nomor'])
            ->with('success', 'Format penomoran berhasil dihapus.');
    }

    /**
     * Setel nomor terakhir (nomor surat yang sedang berjalan) untuk format tertentu.
     * Hanya Staff TU dan Admin Rektorat yang diizinkan. Pimpinan TIDAK boleh.
     */
    public function setelNomorTerakhir(Request $request, int $id): RedirectResponse
    {
        $this->checkAccess();
        $user = Auth::user();

        // Pimpinan tidak diizinkan mengubah nomor terakhir
        if ($user->isPimpinan()) {
            abort(403, 'Akses ditolak. Hanya Staff TU yang dapat menyetel nomor surat terakhir.');
        }

        $format = FormatNomor::findOrFail($id);

        // Validasi hak unit (non-admin hanya bisa kelola unit sendiri)
        if (! $user->isAdminRektorat() && (int) $user->id_unit !== (int) $format->id_unit) {
            abort(403, 'Akses ditolak. Anda tidak berhak mengubah nomor format penomoran unit lain.');
        }

        $request->validate([
            'nomor_terakhir' => 'required|integer|min:0|max:99999',
        ], [
            'nomor_terakhir.required' => 'Nomor terakhir wajib diisi.',
            'nomor_terakhir.integer' => 'Nomor terakhir harus berupa angka bulat.',
            'nomor_terakhir.min' => 'Nomor terakhir tidak boleh negatif.',
            'nomor_terakhir.max' => 'Nomor terakhir terlalu besar (maks 99999).',
        ]);

        $nomorLama = $format->nomor_terakhir;
        $nomorBaru = (int) $request->nomor_terakhir;

        $format->update(['nomor_terakhir' => $nomorBaru]);

        return redirect()->route('pengaturan.index', ['tab' => 'format-nomor'])
            ->with('success', "Nomor surat terakhir untuk jenis \"{$format->jenisSurat?->nama_jenis}\" berhasil diubah dari {$nomorLama} → {$nomorBaru}. Surat berikutnya akan bernomor urut ".($nomorBaru + 1).'.');
    }

    /* ─────────────────────── Kop Surat ─────────────────────── */

    public function updateKopSurat(Request $request): RedirectResponse
    {
        $this->checkAccess();
        $user = Auth::user();

        $targetUnitId = null;
        if (! $user->isAdminRektorat()) {
            $targetUnitId = $user->id_unit;
        } elseif ($request->filled('id_unit')) {
            $targetUnitId = (int) $request->id_unit;
        }

        $request->validate([
            'kop_kementerian' => 'nullable|string|max:200',
            'kop_nama_instansi' => 'required|string|max:200',
            'kop_sub_unit' => 'nullable|string|max:200',
            'kop_singkatan' => 'required|string|max:30',
            'kop_alamat' => 'required|string|max:255',
            'kop_kota' => 'required|string|max:100',
            'kop_kode_pos' => 'nullable|string|max:10',
            'kop_telepon' => 'nullable|string|max:50',
            'kop_email' => 'nullable|email|max:100',
            'kop_website' => 'nullable|string|max:150',
            'kop_logo' => 'nullable|file|mimes:png,jpg,jpeg,svg|max:2048',

            // Styling & Font
            'kop_font_family' => 'nullable|string|max:100',
            'kop_kemenag_font_size' => 'nullable|string|max:20',
            'kop_kemenag_bold' => 'nullable|in:0,1',
            'kop_kemenag_color' => 'nullable|string|max:20',

            'kop_instansi_font_size' => 'nullable|string|max:20',
            'kop_instansi_bold' => 'nullable|in:0,1',
            'kop_instansi_color' => 'nullable|string|max:20',

            'kop_subunit_font_size' => 'nullable|string|max:20',
            'kop_subunit_bold' => 'nullable|in:0,1',
            'kop_subunit_color' => 'nullable|string|max:20',

            'kop_kontak_font_size' => 'nullable|string|max:20',
            'kop_kontak_italic' => 'nullable|in:0,1',
            'kop_kontak_color' => 'nullable|string|max:20',

            'kop_garis_ketebalan' => 'nullable|string|max:20',
            'kop_garis_tipe' => 'nullable|string|max:20',
            'kop_garis_warna' => 'nullable|string|max:20',
        ]);

        $fields = [
            'kop_kementerian', 'kop_nama_instansi', 'kop_sub_unit', 'kop_singkatan', 'kop_alamat',
            'kop_kota', 'kop_kode_pos', 'kop_telepon', 'kop_email', 'kop_website',
            'kop_font_family',
            'kop_kemenag_font_size', 'kop_kemenag_bold', 'kop_kemenag_color',
            'kop_instansi_font_size', 'kop_instansi_bold', 'kop_instansi_color',
            'kop_subunit_font_size', 'kop_subunit_bold', 'kop_subunit_color',
            'kop_kontak_font_size', 'kop_kontak_italic', 'kop_kontak_color',
            'kop_garis_ketebalan', 'kop_garis_tipe', 'kop_garis_warna',
        ];

        foreach ($fields as $field) {
            $val = $request->input($field);
            // Handle checkboxes jika unchecked (bisa dikirim default 0 atau dihandle)
            PengaturanSurat::set($field, $val, 'kop_surat', $targetUnitId);
        }

        $warning = null;
        if ($request->hasFile('kop_logo')) {
            $file = $request->file('kop_logo');
            $destDir = public_path('uploads/pengaturan');
            if (! is_dir($destDir)) {
                mkdir($destDir, 0755, true);
            }
            $baseName = 'kop_logo_'.($targetUnitId ? 'unit_'.$targetUnitId.'_' : '').time();
            $logoResult = $this->processLogoBackground($file, $destDir, $baseName);
            PengaturanSurat::set('kop_logo', $logoResult['fileName'], 'kop_surat', $targetUnitId);
            $warning = $logoResult['warning'];
        }

        $redirectParams = ['tab' => 'kop-surat'];
        if ($targetUnitId && $user->isAdminRektorat()) {
            $redirectParams['id_unit'] = $targetUnitId;
        }

        $redirect = redirect()->route('pengaturan.index', $redirectParams)
            ->with('success', 'Pengaturan kop surat berhasil disimpan'.($targetUnitId ? ' untuk unit terkait.' : '.'));

        if ($warning) {
            $redirect->with('warning', $warning);
        }

        return $redirect;
    }

    /**
     * Proses penghapusan background logo secara otomatis menggunakan GD.
     * Menyimpan file asli dengan suffix _original dan mengembalikan nama file yang dipakai.
     *
     * @return array{fileName: string, warning: ?string}
     */
    private function processLogoBackground(\Illuminate\Http\UploadedFile $file, string $destDir, string $baseName): array
    {
        $ext = strtolower($file->getClientOriginalExtension() ?: 'png');
        $originalFileName = $baseName.'_original.'.$ext;
        $file->move($destDir, $originalFileName);
        $originalPath = $destDir.DIRECTORY_SEPARATOR.$originalFileName;

        if (! in_array($ext, ['png', 'jpg', 'jpeg'], true) || ! extension_loaded('gd')) {
            return ['fileName' => $originalFileName, 'warning' => null];
        }

        try {
            $src = match ($ext) {
                'png' => @imagecreatefrompng($originalPath),
                'jpg', 'jpeg' => @imagecreatefromjpeg($originalPath),
                default => false,
            };

            if (! $src) {
                return [
                    'fileName' => $originalFileName,
                    'warning' => 'File logo tidak dapat dibaca untuk penghapusan background; file asli digunakan.',
                ];
            }

            $w = imagesx($src);
            $h = imagesy($src);

            if ($w < 2 || $h < 2) {
                imagedestroy($src);

                return ['fileName' => $originalFileName, 'warning' => null];
            }

            // Cek apakah gambar sudah memiliki transparansi di tepi/sudut
            $corners = [[0, 0], [$w - 1, 0], [0, $h - 1], [$w - 1, $h - 1]];
            foreach ($corners as [$cx, $cy]) {
                $rgba = imagecolorsforindex($src, imagecolorat($src, $cx, $cy));
                if ($rgba['alpha'] > 10) {
                    imagedestroy($src);

                    return ['fileName' => $originalFileName, 'warning' => null];
                }
            }

            // Cek keseragaman warna background dari 4 sudut
            $cornerColors = array_map(
                fn (array $c): array => imagecolorsforindex($src, imagecolorat($src, $c[0], $c[1])),
                $corners
            );

            $avgR = array_sum(array_column($cornerColors, 'red')) / 4;
            $avgG = array_sum(array_column($cornerColors, 'green')) / 4;
            $avgB = array_sum(array_column($cornerColors, 'blue')) / 4;

            $maxCornerDiff = 0.0;
            foreach ($cornerColors as $cc) {
                $dist = sqrt(($cc['red'] - $avgR) ** 2 + ($cc['green'] - $avgG) ** 2 + ($cc['blue'] - $avgB) ** 2);
                if ($dist > $maxCornerDiff) {
                    $maxCornerDiff = $dist;
                }
            }

            if ($maxCornerDiff > 45.0) {
                imagedestroy($src);

                return [
                    'fileName' => $originalFileName,
                    'warning' => 'Background logo tidak seragam sehingga tidak dapat dihapus otomatis; file asli digunakan.',
                ];
            }

            // Siapkan canvas truecolor dengan alpha
            $dst = imagecreatetruecolor($w, $h);
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
            $transparent = imagecolorallocatealpha($dst, 0, 0, 0, 127);
            imagefill($dst, 0, 0, $transparent);

            for ($y = 0; $y < $h; $y++) {
                for ($x = 0; $x < $w; $x++) {
                    $c = imagecolorsforindex($src, imagecolorat($src, $x, $y));
                    $col = imagecolorallocatealpha($dst, $c['red'], $c['green'], $c['blue'], $c['alpha']);
                    imagesetpixel($dst, $x, $y, $col);
                }
            }
            imagedestroy($src);

            // Flood-fill BFS dari 4 tepi
            $visited = array_fill(0, $w * $h, false);
            $queue = new \SplQueue;

            for ($x = 0; $x < $w; $x++) {
                $queue->enqueue([$x, 0]);
                $queue->enqueue([$x, $h - 1]);
            }
            for ($y = 1; $y < $h - 1; $y++) {
                $queue->enqueue([0, $y]);
                $queue->enqueue([$w - 1, $y]);
            }

            $tolerance = 40.0;
            $softTolerance = 65.0;

            while (! $queue->isEmpty()) {
                [$px, $py] = $queue->dequeue();
                $idx = $py * $w + $px;
                if ($visited[$idx]) {
                    continue;
                }
                $visited[$idx] = true;

                $c = imagecolorsforindex($dst, imagecolorat($dst, $px, $py));
                $dist = sqrt(($c['red'] - $avgR) ** 2 + ($c['green'] - $avgG) ** 2 + ($c['blue'] - $avgB) ** 2);

                if ($dist <= $tolerance) {
                    imagesetpixel($dst, $px, $py, $transparent);
                    if ($px > 0 && ! $visited[$idx - 1]) {
                        $queue->enqueue([$px - 1, $py]);
                    }
                    if ($px < $w - 1 && ! $visited[$idx + 1]) {
                        $queue->enqueue([$px + 1, $py]);
                    }
                    if ($py > 0 && ! $visited[$idx - $w]) {
                        $queue->enqueue([$px, $py - 1]);
                    }
                    if ($py < $h - 1 && ! $visited[$idx + $w]) {
                        $queue->enqueue([$px, $py + 1]);
                    }
                } elseif ($dist <= $softTolerance) {
                    // Anti-alias tepi
                    $ratio = ($dist - $tolerance) / ($softTolerance - $tolerance);
                    $newAlpha = (int) round(127 * (1.0 - $ratio));
                    $col = imagecolorallocatealpha($dst, $c['red'], $c['green'], $c['blue'], max($c['alpha'], $newAlpha));
                    imagesetpixel($dst, $px, $py, $col);
                }
            }

            // Trim area transparan di luar
            $minX = $w;
            $minY = $h;
            $maxX = -1;
            $maxY = -1;
            for ($y = 0; $y < $h; $y++) {
                for ($x = 0; $x < $w; $x++) {
                    $c = imagecolorsforindex($dst, imagecolorat($dst, $x, $y));
                    if ($c['alpha'] < 127) {
                        if ($x < $minX) {
                            $minX = $x;
                        }
                        if ($x > $maxX) {
                            $maxX = $x;
                        }
                        if ($y < $minY) {
                            $minY = $y;
                        }
                        if ($y > $maxY) {
                            $maxY = $y;
                        }
                    }
                }
            }

            $outputImg = $dst;
            if ($maxX >= $minX && $maxY >= $minY) {
                $cropW = $maxX - $minX + 1;
                $cropH = $maxY - $minY + 1;
                $cropped = imagecreatetruecolor($cropW, $cropH);
                imagealphablending($cropped, false);
                imagesavealpha($cropped, true);
                imagecopy($cropped, $dst, 0, 0, $minX, $minY, $cropW, $cropH);
                imagedestroy($dst);
                $outputImg = $cropped;
            }

            $processedFileName = $baseName.'.png';
            $processedPath = $destDir.DIRECTORY_SEPARATOR.$processedFileName;
            imagepng($outputImg, $processedPath);
            imagedestroy($outputImg);

            return ['fileName' => $processedFileName, 'warning' => null];
        } catch (\Throwable $e) {
            return [
                'fileName' => $originalFileName,
                'warning' => 'Gagal memproses background logo otomatis; file asli digunakan.',
            ];
        }
    }

    public function updateTanggalSurat(Request $request): RedirectResponse
    {
        if (! Auth::user()->isAdminRektorat()) {
            abort(403, 'Hanya Admin Rektorat yang dapat mengubah pengaturan tanggal surat.');
        }

        $request->validate([
            'tanggal_surat_otomatis' => 'required|in:0,1',
            'unit_modes' => 'nullable|array',
            'unit_modes.*' => 'in:ikut_global,otomatis,manual',
        ]);

        PengaturanSurat::set('tanggal_surat_otomatis', $request->input('tanggal_surat_otomatis'), 'umum', null);

        foreach ($request->input('unit_modes', []) as $idUnit => $mode) {
            PengaturanSurat::set('tanggal_surat_mode', $mode, 'umum', (int) $idUnit);
        }

        return redirect()->route('pengaturan.index', ['tab' => 'tanggal-surat'])
            ->with('success', 'Pengaturan tanggal surat berhasil disimpan.');
    }

    /* ─────────────────────── Format Surat ─────────────────────── */

    public function updateFormatSurat(Request $request): RedirectResponse
    {
        $this->checkAccess();
        $user = Auth::user();

        $targetUnitId = null;
        if (! $user->isAdminRektorat()) {
            $targetUnitId = $user->id_unit;
        } elseif ($request->filled('id_unit')) {
            $targetUnitId = (int) $request->id_unit;
        }

        $request->validate([
            'format_ukuran_kertas' => 'required|in:A4,A5,F4,Letter',
            'format_orientasi' => 'required|in:potrait,landscape',
            'format_font' => 'required|string|max:50',
            'format_ukuran_font' => 'required|integer|min:8|max:24',
            'format_margin_atas' => 'required|numeric|min:1|max:10',
            'format_margin_bawah' => 'required|numeric|min:1|max:10',
            'format_margin_kiri' => 'required|numeric|min:1|max:10',
            'format_margin_kanan' => 'required|numeric|min:1|max:10',
            'format_spasi' => 'required|in:1,1.15,1.5,2',
        ]);

        $fields = [
            'format_ukuran_kertas', 'format_orientasi', 'format_font',
            'format_ukuran_font', 'format_margin_atas', 'format_margin_bawah',
            'format_margin_kiri', 'format_margin_kanan', 'format_spasi',
        ];

        foreach ($fields as $field) {
            PengaturanSurat::set($field, $request->input($field), 'format_surat', $targetUnitId);
        }

        $redirectParams = ['tab' => 'format-surat'];
        if ($targetUnitId && $user->isAdminRektorat()) {
            $redirectParams['id_unit'] = $targetUnitId;
        }

        return redirect()->route('pengaturan.index', $redirectParams)
            ->with('success', 'Pengaturan format surat berhasil disimpan'.($targetUnitId ? ' untuk unit terkait.' : '.'));
    }

    /* ─────────────────────── Kategori Surat CRUD ─────────────────────── */

    public function kategoriStore(Request $request): RedirectResponse
    {
        $this->checkAccess();

        $request->validate([
            'nama_kategori' => 'required|string|max:100',
            'kode_kategori' => 'nullable|string|max:30',
            'deskripsi' => 'nullable|string|max:255',
        ]);

        KategoriSurat::create([
            'nama_kategori' => $request->nama_kategori,
            'kode_kategori' => $request->kode_kategori ? strtoupper(trim($request->kode_kategori)) : null,
            'deskripsi' => $request->deskripsi,
        ]);

        return redirect()->route('pengaturan.index', ['tab' => 'kategori-jenis'])
            ->with('success', 'Kategori surat baru berhasil ditambahkan.');
    }

    public function kategoriUpdate(Request $request, int $id): RedirectResponse
    {
        $this->checkAccess();

        $kategori = KategoriSurat::findOrFail($id);

        $request->validate([
            'nama_kategori' => 'required|string|max:100',
            'kode_kategori' => 'nullable|string|max:30',
            'deskripsi' => 'nullable|string|max:255',
        ]);

        $kategori->update([
            'nama_kategori' => $request->nama_kategori,
            'kode_kategori' => $request->kode_kategori ? strtoupper(trim($request->kode_kategori)) : null,
            'deskripsi' => $request->deskripsi,
        ]);

        return redirect()->route('pengaturan.index', ['tab' => 'kategori-jenis'])
            ->with('success', 'Kategori surat berhasil diperbarui.');
    }

    public function kategoriDestroy(int $id): RedirectResponse
    {
        $this->checkAccess();

        $kategori = KategoriSurat::findOrFail($id);
        $kategori->delete();

        return redirect()->route('pengaturan.index', ['tab' => 'kategori-jenis'])
            ->with('success', 'Kategori surat berhasil dihapus.');
    }

    /* ─────────────────────── Jenis Surat CRUD ─────────────────────── */

    public function jenisStore(Request $request): RedirectResponse
    {
        $this->checkAccess();

        $request->validate([
            'nama_jenis' => 'required|string|max:100',
            'kode_jenis' => 'required|string|max:20',
            'kategori_id' => 'nullable|exists:kategori_surat,id_kategori',
            'keterangan' => 'nullable|string|max:255',
        ]);

        JenisSurat::create([
            'nama_jenis' => $request->nama_jenis,
            'kode_jenis' => strtoupper(trim($request->kode_jenis)),
            'kategori_id' => $request->kategori_id ?: null,
            'keterangan' => $request->keterangan,
        ]);

        return redirect()->route('pengaturan.index', ['tab' => 'kategori-jenis'])
            ->with('success', 'Jenis surat baru berhasil ditambahkan.');
    }

    public function jenisUpdate(Request $request, int $id): RedirectResponse
    {
        $this->checkAccess();

        $jenis = JenisSurat::findOrFail($id);

        $request->validate([
            'nama_jenis' => 'required|string|max:100',
            'kode_jenis' => 'required|string|max:20',
            'kategori_id' => 'nullable|exists:kategori_surat,id_kategori',
            'keterangan' => 'nullable|string|max:255',
        ]);

        $jenis->update([
            'nama_jenis' => $request->nama_jenis,
            'kode_jenis' => strtoupper(trim($request->kode_jenis)),
            'kategori_id' => $request->kategori_id ?: null,
            'keterangan' => $request->keterangan,
        ]);

        return redirect()->route('pengaturan.index', ['tab' => 'kategori-jenis'])
            ->with('success', 'Jenis surat berhasil diperbarui.');
    }

    public function jenisDestroy(int $id): RedirectResponse
    {
        $this->checkAccess();

        $jenis = JenisSurat::findOrFail($id);
        try {
            $jenis->delete();
        } catch (\Illuminate\Database\QueryException $e) {
            return redirect()->route('pengaturan.index', ['tab' => 'kategori-jenis'])
                ->with('error', 'Jenis surat tidak dapat dihapus karena masih digunakan pada format penomoran atau data surat.');
        }

        return redirect()->route('pengaturan.index', ['tab' => 'kategori-jenis'])
            ->with('success', 'Jenis surat berhasil dihapus.');
    }

    /* ─────────────────────── Unit Organisasi CRUD ─────────────────────── */

    public function unitStore(Request $request): RedirectResponse
    {
        $this->checkAccess();

        $request->validate([
            'nama_unit' => 'required|string|max:100',
            'kode_unit' => 'required|string|max:50',
            'level' => 'required|in:rektorat,fakultas,prodi,lembaga,upt,pusat',
            'id_parent' => 'nullable|exists:units,id_unit',
            'status' => 'required|in:aktif,nonaktif',
        ]);

        $unit = Unit::create([
            'nama_unit' => $request->nama_unit,
            'kode_unit' => trim($request->kode_unit),
            'level' => $request->level,
            'id_parent' => $request->id_parent ?: null,
            'status' => $request->status,
        ]);

        // Auto-seed template penomoran surat default untuk setiap jenis surat
        $defaultTemplate = '{sifat_kode}-{nomor4}/Un.30/{kode_jabatan}/{kode_arsip}/{bulan}/{tahun}';
        $contoh = $this->generatePreviewContoh($unit->id_unit, $defaultTemplate);
        $jenisList = JenisSurat::all();
        foreach ($jenisList as $j) {
            FormatNomor::firstOrCreate(
                ['id_unit' => $unit->id_unit, 'id_jenis_surat' => $j->id_jenis_surat],
                [
                    'kategori_id' => null,
                    'format_nomor' => $defaultTemplate,
                    'contoh' => $contoh,
                    'nomor_terakhir' => 0,
                    'aktif' => 1,
                ]
            );
        }

        return redirect()->route('pengaturan.index', ['tab' => 'unit-organisasi'])
            ->with('success', 'Unit organisasi baru berhasil ditambahkan.');
    }

    public function unitUpdate(Request $request, int $id): RedirectResponse
    {
        $this->checkAccess();

        $unit = Unit::findOrFail($id);

        $request->validate([
            'nama_unit' => 'required|string|max:100',
            'kode_unit' => 'required|string|max:50',
            'level' => 'required|in:rektorat,fakultas,prodi,lembaga,upt,pusat',
            'id_parent' => 'nullable|exists:units,id_unit',
            'status' => 'required|in:aktif,nonaktif',
        ]);

        $unit->update([
            'nama_unit' => $request->nama_unit,
            'kode_unit' => trim($request->kode_unit),
            'level' => $request->level,
            'id_parent' => $request->id_parent ?: null,
            'status' => $request->status,
        ]);

        return redirect()->route('unit-organisasi.index')
            ->with('success', 'Data unit organisasi berhasil diperbarui.');
    }

    public function unitDestroy(int $id): RedirectResponse
    {
        $this->checkAccess();

        $unit = Unit::withCount(['users', 'children', 'suratMasuk', 'suratKeluar', 'formatNomor'])->findOrFail($id);
        if ($unit->users_count > 0 || $unit->children_count > 0 || $unit->surat_masuk_count > 0 || $unit->surat_keluar_count > 0 || $unit->format_nomor_count > 0) {
            return redirect()->route('unit-organisasi.index')
                ->with('error', 'Unit tidak dapat dihapus karena masih memiliki relasi data (pengguna, unit anak, surat, atau format nomor).');
        }

        try {
            $unit->delete();
        } catch (\Illuminate\Database\QueryException $e) {
            return redirect()->route('unit-organisasi.index')
                ->with('error', 'Unit tidak dapat dihapus karena masih terikat dengan data lain di database.');
        }

        return redirect()->route('unit-organisasi.index')
            ->with('success', 'Unit organisasi berhasil dihapus.');
    }

    /* ──────────────── Klasifikasi / Sifat Surat ──────────────── */

    public function sifatStore(Request $request): RedirectResponse
    {
        $this->checkAccess();

        $request->validate([
            'kode_sifat' => 'required|string|max:10|unique:sifat_surat,kode_sifat',
            'nama_sifat' => 'required|string|max:50',
            'warna_tinta' => 'required|in:hitam,merah',
            'keterangan' => 'nullable|string|max:255',
        ]);

        $warna = $request->warna_tinta;
        $badgeBg = $warna === 'merah' ? '#fee2e2' : '#f1f5f9';
        $badgeText = $warna === 'merah' ? '#991b1b' : '#475569';

        SifatSurat::create([
            'kode_sifat' => strtoupper(trim($request->kode_sifat)),
            'nama_sifat' => trim($request->nama_sifat),
            'warna_tinta' => $warna,
            'badge_bg' => $badgeBg,
            'badge_text' => $badgeText,
            'keterangan' => $request->keterangan,
            'aktif' => true,
        ]);

        return redirect()->route('pengaturan.index', ['tab' => 'klasifikasi-sifat'])
            ->with('success', 'Klasifikasi keamanan / sifat surat berhasil ditambahkan.');
    }

    public function sifatUpdate(Request $request, int $id): RedirectResponse
    {
        $this->checkAccess();

        $sifat = SifatSurat::findOrFail($id);

        $request->validate([
            'kode_sifat' => 'required|string|max:10|unique:sifat_surat,kode_sifat,'.$id.',id_sifat',
            'nama_sifat' => 'required|string|max:50',
            'warna_tinta' => 'required|in:hitam,merah',
            'keterangan' => 'nullable|string|max:255',
            'aktif' => 'nullable|boolean',
        ]);

        $warna = $request->warna_tinta;
        $badgeBg = $warna === 'merah' ? '#fee2e2' : '#f1f5f9';
        $badgeText = $warna === 'merah' ? '#991b1b' : '#475569';

        $sifat->update([
            'kode_sifat' => strtoupper(trim($request->kode_sifat)),
            'nama_sifat' => trim($request->nama_sifat),
            'warna_tinta' => $warna,
            'badge_bg' => $badgeBg,
            'badge_text' => $badgeText,
            'keterangan' => $request->keterangan,
            'aktif' => $request->has('aktif') ? (bool) $request->aktif : $sifat->aktif,
        ]);

        return redirect()->route('pengaturan.index', ['tab' => 'klasifikasi-sifat'])
            ->with('success', 'Data klasifikasi / sifat surat berhasil diperbarui.');
    }

    public function sifatDestroy(int $id): RedirectResponse
    {
        $this->checkAccess();

        $sifat = SifatSurat::findOrFail($id);
        $sifat->delete();

        return redirect()->route('pengaturan.index', ['tab' => 'klasifikasi-sifat'])
            ->with('success', 'Klasifikasi / sifat surat berhasil dihapus.');
    }

    /* ─────────────────────── Paraf Berjenjang ─────────────────────── */

    public function parafBerjenjangToggle(Request $request): RedirectResponse
    {
        $this->checkAccess();
        $user = Auth::user();

        $request->validate([
            'id_unit' => 'required|exists:units,id_unit',
            'aktif' => 'required|in:0,1',
        ]);

        $idUnit = (int) $request->id_unit;
        if (! $user->isAdminRektorat() && (int) $user->id_unit !== $idUnit) {
            abort(403, 'Akses ditolak.');
        }

        PengaturanSurat::updateOrCreate(
            ['id_unit' => $idUnit, 'key' => 'paraf_berjenjang_aktif'],
            ['value' => $request->aktif, 'group' => 'paraf_berjenjang']
        );

        return redirect()->route('pengaturan.index', ['tab' => 'paraf-berjenjang', 'id_unit' => $idUnit])
            ->with('success', 'Status alur paraf berjenjang berhasil diperbarui.');
    }

    public function rantaiParafStore(Request $request): RedirectResponse
    {
        $this->checkAccess();
        $user = Auth::user();

        $request->validate([
            'id_unit' => 'required|exists:units,id_unit',
            'penandatangan_tipe' => 'required|string|max:50',
            'urutan' => 'required|integer|min:1',
            'nama_tahap' => 'required|string|max:100',
            'peran_tahap' => 'required|in:kabiro,kabag,wakil_rektor_bidang,penandatangan',
            'target_user_id' => 'nullable|exists:users,id_user',
        ]);

        $idUnit = (int) $request->id_unit;
        if (! $user->isAdminRektorat() && (int) $user->id_unit !== $idUnit) {
            abort(403, 'Akses ditolak.');
        }

        PengaturanRantaiParaf::create([
            'id_unit' => $idUnit,
            'penandatangan_tipe' => $request->penandatangan_tipe,
            'urutan' => $request->urutan,
            'nama_tahap' => $request->nama_tahap,
            'peran_tahap' => $request->peran_tahap,
            'target_user_id' => $request->target_user_id ?: null,
        ]);

        return redirect()->route('pengaturan.index', ['tab' => 'paraf-berjenjang', 'id_unit' => $idUnit])
            ->with('success', 'Tahap rantai paraf berhasil ditambahkan.');
    }

    public function rantaiParafUpdate(Request $request, int $id): RedirectResponse
    {
        $this->checkAccess();
        $user = Auth::user();

        $tahap = PengaturanRantaiParaf::findOrFail($id);
        if (! $user->isAdminRektorat() && (int) $user->id_unit !== (int) $tahap->id_unit) {
            abort(403, 'Akses ditolak.');
        }

        $request->validate([
            'urutan' => 'required|integer|min:1',
            'nama_tahap' => 'required|string|max:100',
            'peran_tahap' => 'required|in:kabiro,kabag,wakil_rektor_bidang,penandatangan',
            'target_user_id' => 'nullable|exists:users,id_user',
        ]);

        $tahap->update([
            'urutan' => $request->urutan,
            'nama_tahap' => $request->nama_tahap,
            'peran_tahap' => $request->peran_tahap,
            'target_user_id' => $request->target_user_id ?: null,
        ]);

        return redirect()->route('pengaturan.index', ['tab' => 'paraf-berjenjang', 'id_unit' => $tahap->id_unit])
            ->with('success', 'Tahap rantai paraf berhasil diperbarui.');
    }

    public function rantaiParafDestroy(int $id): RedirectResponse
    {
        $this->checkAccess();
        $user = Auth::user();

        $tahap = PengaturanRantaiParaf::findOrFail($id);
        if (! $user->isAdminRektorat() && (int) $user->id_unit !== (int) $tahap->id_unit) {
            abort(403, 'Akses ditolak.');
        }

        $idUnit = $tahap->id_unit;
        $tahap->delete();

        return redirect()->route('pengaturan.index', ['tab' => 'paraf-berjenjang', 'id_unit' => $idUnit])
            ->with('success', 'Tahap rantai paraf berhasil dihapus.');
    }

    public function pemetaanWrStore(Request $request): RedirectResponse
    {
        $this->checkAccess();
        $user = Auth::user();

        $request->validate([
            'id_unit' => 'required|exists:units,id_unit',
            'id_kategori' => 'nullable|exists:kategori_surat,id_kategori',
            'id_jenis_surat' => 'nullable|exists:jenis_surat,id_jenis_surat',
            'user_id_wr' => 'required|exists:users,id_user',
        ]);

        $idUnit = (int) $request->id_unit;
        if (! $user->isAdminRektorat() && (int) $user->id_unit !== $idUnit) {
            abort(403, 'Akses ditolak.');
        }

        PemetaanBidangWr::create([
            'id_unit' => $idUnit,
            'id_kategori' => $request->id_kategori ?: null,
            'id_jenis_surat' => $request->id_jenis_surat ?: null,
            'user_id_wr' => $request->user_id_wr,
        ]);

        return redirect()->route('pengaturan.index', ['tab' => 'paraf-berjenjang', 'id_unit' => $idUnit])
            ->with('success', 'Pemetaan bidang ke Wakil Rektor berhasil disimpan.');
    }

    public function pemetaanWrUpdate(Request $request, int $id): RedirectResponse
    {
        $this->checkAccess();
        $user = Auth::user();

        $pemetaan = PemetaanBidangWr::findOrFail($id);
        if (! $user->isAdminRektorat() && (int) $user->id_unit !== (int) $pemetaan->id_unit) {
            abort(403, 'Akses ditolak.');
        }

        $request->validate([
            'id_kategori' => 'nullable|exists:kategori_surat,id_kategori',
            'id_jenis_surat' => 'nullable|exists:jenis_surat,id_jenis_surat',
            'user_id_wr' => 'required|exists:users,id_user',
        ]);

        $pemetaan->update([
            'id_kategori' => $request->id_kategori ?: null,
            'id_jenis_surat' => $request->id_jenis_surat ?: null,
            'user_id_wr' => $request->user_id_wr,
        ]);

        return redirect()->route('pengaturan.index', ['tab' => 'paraf-berjenjang', 'id_unit' => $pemetaan->id_unit])
            ->with('success', 'Pemetaan bidang berhasil diperbarui.');
    }

    public function pemetaanWrDestroy(int $id): RedirectResponse
    {
        $this->checkAccess();
        $user = Auth::user();

        $pemetaan = PemetaanBidangWr::findOrFail($id);
        if (! $user->isAdminRektorat() && (int) $user->id_unit !== (int) $pemetaan->id_unit) {
            abort(403, 'Akses ditolak.');
        }

        $idUnit = $pemetaan->id_unit;
        $pemetaan->delete();

        return redirect()->route('pengaturan.index', ['tab' => 'paraf-berjenjang', 'id_unit' => $idUnit])
            ->with('success', 'Pemetaan bidang berhasil dihapus.');
    }

    /**
     * Helper untuk menghasilkan string contoh penomoran surat berdasarkan unit dan template
     */
    public function generatePreviewContoh(int $idUnit, string $template): string
    {
        $pimpinan = User::where('id_unit', $idUnit)
            ->where('id_role', 4)
            ->where('status', 'aktif')
            ->first();

        $kodeJabatan = ($pimpinan && $pimpinan->kode_jabatan) ? $pimpinan->kode_jabatan : 'R.III';
        $unit = Unit::find($idUnit);
        $kodeUnit = $unit?->kode_unit ?? 'Un.30';

        return str_replace(
            [
                '{sifat_kode}',
                '{nomor4}',
                '{nomor}',
                '{kode_jenis}',
                '{kode_unit}',
                '{kode_jabatan}',
                '{kode_arsip}',
                '{bulan}',
                '{bulan_romawi}',
                '{tahun}',
            ],
            [
                'B',
                '0001',
                '0001',
                'SRT',
                $kodeUnit,
                $kodeJabatan,
                'PP.04',
                date('m'),
                'XI',
                date('Y'),
            ],
            $template
        );
    }
}
