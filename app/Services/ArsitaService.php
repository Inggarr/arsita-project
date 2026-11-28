<?php

namespace App\Services;

use App\Models\AccSuratKeluar;
use App\Models\Disposisi;
use App\Models\DisposisiTujuan;
use App\Models\FormatNomor;
use App\Models\JenisSurat;
use App\Models\KategoriSurat;
use App\Models\NomorSurat;
use App\Models\PemetaanBidangWr;
use App\Models\PengaturanRantaiParaf;
use App\Models\PengaturanSurat;
use App\Models\SifatSurat;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Models\Unit;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ArsitaService
{
    /**
     * Format tanggal Indonesia
     */
    public static function tglIndo(mixed $tanggal): string
    {
        if (! $tanggal) {
            return '-';
        }

        // Handle Carbon / DateTimeInterface objects
        if ($tanggal instanceof \DateTimeInterface) {
            $tanggalStr = $tanggal->format('Y-m-d');
        } else {
            $tanggalStr = (string) $tanggal;
        }

        if ($tanggalStr === '0000-00-00') {
            return '-';
        }

        $bulan = [
            1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
        ];

        $time = strtotime($tanggalStr);
        if (! $time) {
            return $tanggalStr;
        }

        $pecahkan = explode('-', date('Y-m-d', $time));

        return (int) $pecahkan[2].' '.($bulan[(int) $pecahkan[1]] ?? '').' '.$pecahkan[0];
    }

    /**
     * Badge status badge warna
     */
    public static function badgeStatus(string $status): string
    {
        $map = [
            // Status surat keluar
            'draft' => ['bg' => '#f1f5f9', 'text' => '#475569', 'label' => 'Draft'],
            'menunggu_acc' => ['bg' => '#fef3c7', 'text' => '#d97706', 'label' => 'Menunggu ACC'],
            'revisi' => ['bg' => '#fee2e2', 'text' => '#dc2626', 'label' => 'Revisi Diperlukan'],
            'disetujui' => ['bg' => '#dcfce7', 'text' => '#16a34a', 'label' => 'Disetujui'],
            'terkirim' => ['bg' => '#e0e7ff', 'text' => '#4338ca', 'label' => 'Terkirim'],
            'sudah_dibaca' => ['bg' => '#ecfdf5', 'text' => '#047857', 'label' => 'Sudah Dibaca Penerima'],
            'diarsipkan' => ['bg' => '#e2e8f0', 'text' => '#334155', 'label' => 'Diarsipkan'],

            // Status surat masuk
            'belum_ditinjau' => ['bg' => '#fef3c7', 'text' => '#d97706', 'label' => 'Belum Ditinjau'],
            'ditinjau' => ['bg' => '#e0f2fe', 'text' => '#0284c7', 'label' => 'Ditinjau Pimpinan'],
            'didisposisikan' => ['bg' => '#f3e8ff', 'text' => '#7e22ce', 'label' => 'Didisposisikan'],

            // Status disposisi
            'belum_diproses' => ['bg' => '#fee2e2', 'text' => '#b91c1c', 'label' => 'Belum Diproses'],
            'diproses' => ['bg' => '#fef3c7', 'text' => '#b45309', 'label' => 'Sedang Diproses'],
            'selesai' => ['bg' => '#dcfce7', 'text' => '#15803d', 'label' => 'Selesai'],

            // Sifat surat / Klasifikasi Keamanan
            'biasa' => ['bg' => '#f1f5f9', 'text' => '#475569', 'label' => 'Biasa (B)'],
            'terbatas' => ['bg' => '#e0f2fe', 'text' => '#0369a1', 'label' => 'Terbatas (T)'],
            'segera' => ['bg' => '#fef3c7', 'text' => '#b45309', 'label' => 'Segera'],
            'sangat_segera' => ['bg' => '#fee2e2', 'text' => '#b91c1c', 'label' => 'Sangat Segera'],
            'rahasia' => ['bg' => '#fce7f3', 'text' => '#be185d', 'label' => 'Rahasia (R)'],
            'sangat_rahasia' => ['bg' => '#ffe4e6', 'text' => '#e11d48', 'label' => 'Sangat Rahasia (SR)'],
        ];

        $item = $map[$status] ?? ['bg' => '#f1f5f9', 'text' => '#475569', 'label' => ucfirst(str_replace('_', ' ', $status))];

        return "<span style=\"display: inline-block; padding: 4px 10px; font-size: 12px; font-weight: 600; border-radius: 9999px; background-color: {$item['bg']}; color: {$item['text']};\">{$item['label']}</span>";
    }

    /**
     * Logika Inti Penomoran Otomatis ARSITA
     * Menjamin nomor terbit berurutan, tidak dobel/bentrok per unit, jenis surat, dan tahun
     */
    public static function generateNomorSurat(int $idSuratKeluar, int $idUnit, int $idJenisSurat, ?int $tahun = null, ?int $kategoriId = null): string
    {
        if (! $tahun) {
            $tahun = (int) date('Y');
        }

        return DB::transaction(function () use ($idSuratKeluar, $idUnit, $idJenisSurat, $tahun, $kategoriId) {
            // Cek apakah surat keluar ini sudah pernah dibuatkan nomor
            $existing = NomorSurat::where('id_surat_keluar', $idSuratKeluar)->first();
            if ($existing) {
                return $existing->nomor_surat;
            }

            // 1. Ambil format nomor untuk kombinasi ini
            $formatRow = null;
            if ($kategoriId) {
                $formatRow = FormatNomor::where('id_unit', $idUnit)
                    ->where('id_jenis_surat', $idJenisSurat)
                    ->where('kategori_id', $kategoriId)
                    ->where('aktif', 1)
                    ->first();
            }

            if (! $formatRow) {
                $formatRow = FormatNomor::where('id_unit', $idUnit)
                    ->where('id_jenis_surat', $idJenisSurat)
                    ->whereNull('kategori_id')
                    ->where('aktif', 1)
                    ->first();
            }

            $template = $formatRow ? $formatRow->format_nomor : '{sifat_kode}-{nomor}/{kode_unit}/{kode_jabatan}/{kode_arsip}/{bulan}/{tahun}';
            $nomorTerakhirAwal = $formatRow ? (int) $formatRow->nomor_terakhir : 0;

            // Info kode unit & jenis surat
            $unit = Unit::find($idUnit);
            $kodeUnit = $unit ? $unit->kode_unit : 'UN.14';

            $jenis = JenisSurat::find($idJenisSurat);
            $kodeJenis = $jenis ? $jenis->kode_jenis : 'SRT';

            // Ambil data surat keluar untuk sifat & penandatangan
            $surat = SuratKeluar::find($idSuratKeluar);

            // Kode Klasifikasi Keamanan Surat (Biasa, Terbatas, Rahasia, Sangat Rahasia, atau custom dari SifatSurat)
            $sifat = $surat ? trim((string) $surat->sifat) : 'biasa';
            $sifatRow = SifatSurat::where('nama_sifat', $sifat)
                ->orWhere('kode_sifat', strtoupper($sifat))
                ->first();

            if ($sifatRow) {
                $sifatKode = strtoupper($sifatRow->kode_sifat);
            } else {
                $sifatLower = strtolower($sifat);
                $sifatKode = match ($sifatLower) {
                    'sangat_rahasia', 'sr' => 'SR',
                    'rahasia', 'r' => 'R',
                    'terbatas', 't' => 'T',
                    default => 'B',
                };
            }

            // Kode Arsip Surat
            $kategori = $kategoriId ? KategoriSurat::find($kategoriId) : ($surat?->kategori_id ? KategoriSurat::find($surat->kategori_id) : null);
            $kodeArsip = $kategori?->kode_kategori ?: ($kategori?->nama_kategori ? strtoupper(substr($kategori->nama_kategori, 0, 4)) : 'PP.04');

            // Kode Jabatan Penandatangan (dari pejabat yang meng-ACC surat keluar tahap terakhir / pimpinan unit)
            $kodeJabatan = 'R';
            $lastAcc = AccSuratKeluar::where('id_surat_keluar', $idSuratKeluar)
                ->where('status', 'disetujui')
                ->latest('id_acc')
                ->first();

            if ($lastAcc && $lastAcc->disetujui_oleh) {
                $pejabat = User::find($lastAcc->disetujui_oleh);
                if ($pejabat && $pejabat->kode_jabatan) {
                    $kodeJabatan = $pejabat->kode_jabatan;
                }
            } else {
                // Fallback cari pimpinan di unit pembuat surat
                $pimpinan = User::where('id_unit', $idUnit)->where('id_role', 4)->first();
                if ($pimpinan && $pimpinan->kode_jabatan) {
                    $kodeJabatan = $pimpinan->kode_jabatan;
                }
            }

            // Bulan & Tanggal
            $tglSurat = $surat?->tanggal_draft ? Carbon::parse($surat->tanggal_draft) : now();
            $bulan = str_pad((string) $tglSurat->month, 2, '0', STR_PAD_LEFT);
            $bulanRomawiList = ['', 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];
            $bulanRomawi = $bulanRomawiList[(int) $tglSurat->month] ?? 'I';

            // 2. Hitung jumlah nomor surat terdaftar tahun ini
            $countQuery = NomorSurat::where('id_unit', $idUnit)
                ->where('id_jenis_surat', $idJenisSurat)
                ->where('tahun', $tahun);

            if ($kategoriId && $formatRow && $formatRow->kategori_id) {
                $countQuery->where('kategori_id', $kategoriId);
            }

            $jumlahSurat = $countQuery->lockForUpdate()->count();
            $urutan = $nomorTerakhirAwal + $jumlahSurat + 1;
            // Dukung format 4 digit (0001) seperti contoh kode.md jika menggunakan {nomor4} atau default 4 digit bila pola B-0001
            $nomorEmpatDigit = str_pad((string) $urutan, 4, '0', STR_PAD_LEFT);
            $nomorTigaDigit = str_pad((string) $urutan, 3, '0', STR_PAD_LEFT);

            // Ganti token di template
            $nomorFinal = str_replace(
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
                    $sifatKode,
                    $nomorEmpatDigit,
                    str_contains($template, '{sifat_kode}') ? $nomorEmpatDigit : $nomorTigaDigit,
                    $kodeJenis,
                    $kodeUnit,
                    $kodeJabatan,
                    $kodeArsip,
                    $bulan,
                    $bulanRomawi,
                    (string) $tahun,
                ],
                $template
            );

            // 3. Simpan ke nomor_surat
            NomorSurat::create([
                'id_surat_keluar' => $idSuratKeluar,
                'nomor_surat' => $nomorFinal,
                'tanggal_nomor' => date('Y-m-d'),
                'tahun' => $tahun,
                'id_unit' => $idUnit,
                'id_jenis_surat' => $idJenisSurat,
                'kategori_id' => $kategoriId,
            ]);

            return $nomorFinal;
        });
    }

    /**
     * Hitung total tahap ACC berdasarkan konfigurasi unit dan surat keluar
     */
    public static function hitungTahapAcc(Unit $unit, ?SuratKeluar $surat = null): int
    {
        if ($surat && self::isParafBerjenjangAktif($unit->id_unit)) {
            $tahapan = self::buatRencanaTahapParaf($surat);

            return count($tahapan);
        }

        return match ($unit->level) {
            'rektorat' => 3,
            default => 1,
        };
    }

    /**
     * Cek apakah fitur paraf berjenjang aktif untuk suatu unit
     */
    public static function isParafBerjenjangAktif(int $idUnit): bool
    {
        $val = PengaturanSurat::where('id_unit', $idUnit)
            ->where('key', 'paraf_berjenjang_aktif')
            ->value('value');

        return (string) $val === '1';
    }

    /**
     * Cari Wakil Rektor bidang terkait secara otomatis berdasarkan jenis dan kategori surat
     */
    public static function cariWrBidangTerkait(int $idUnit, ?int $kategoriId, ?int $jenisSuratId): ?User
    {
        $query = PemetaanBidangWr::where('id_unit', $idUnit);

        // Cari pemetaan yang paling spesifik (kategori + jenis)
        if ($jenisSuratId && $kategoriId) {
            $pemetaan = (clone $query)->where('id_jenis_surat', $jenisSuratId)->where('id_kategori', $kategoriId)->first();
            if ($pemetaan && $pemetaan->wakilRektor) {
                return $pemetaan->wakilRektor;
            }
        }

        // Cari pemetaan berdasarkan jenis saja
        if ($jenisSuratId) {
            $pemetaan = (clone $query)->where('id_jenis_surat', $jenisSuratId)->first();
            if ($pemetaan && $pemetaan->wakilRektor) {
                return $pemetaan->wakilRektor;
            }
        }

        // Cari pemetaan berdasarkan kategori saja
        if ($kategoriId) {
            $pemetaan = (clone $query)->where('id_kategori', $kategoriId)->whereNull('id_jenis_surat')->first();
            if ($pemetaan && $pemetaan->wakilRektor) {
                return $pemetaan->wakilRektor;
            }
        }

        return null;
    }

    /**
     * Rancang daftar urutan tahap paraf berjenjang untuk suatu Surat Keluar
     *
     * @return array<int, array{urutan: int, nama_tahap: string, tipe_tahap: string, is_paralel: bool, grup_tahap: int, user_id_tujuan: int}>
     *
     * @throws \Exception Jika ada peran/jabatan aktif yang kosong dalam rantai
     */
    public static function buatRencanaTahapParaf(SuratKeluar $surat): array
    {
        $idUnit = $surat->id_unit;
        $penandatanganUser = $surat->penandatangan ?: User::find($surat->penandatangan_user_id);

        // Jika belum dipilih, coba fallback ke pimpinan rektorat
        if (! $penandatanganUser) {
            $penandatanganUser = User::where('id_unit', $idUnit)->where('kode_jabatan', 'R')->where('status', 'aktif')->first();
        }

        if (! $penandatanganUser) {
            throw new \Exception('Pejabat penandatangan belum ditentukan atau tidak aktif.');
        }

        // Tentukan tipe penandatangan ('rektor' atau 'wakil_rektor')
        $isWr = str_starts_with((string) $penandatanganUser->kode_jabatan, 'R.') || str_contains(strtolower($penandatanganUser->nama), 'wakil rektor');
        $penandatanganTipe = $isWr ? 'wakil_rektor' : 'rektor';

        // Ambil konfigurasi rantai dari DB
        $rantaiList = PengaturanRantaiParaf::where('id_unit', $idUnit)
            ->where('penandatangan_tipe', $penandatanganTipe)
            ->orderBy('urutan')
            ->get();

        if ($rantaiList->isEmpty()) {
            // Fallback default jika pengaturan rantai belum dibuat di DB
            $rantaiList = collect([
                (object) ['urutan' => 1, 'nama_tahap' => 'Paraf Kabiro', 'peran_tahap' => 'kabiro', 'target_user_id' => 151],
                (object) ['urutan' => 2, 'nama_tahap' => 'Paraf Wakil Rektor Bidang Terkait', 'peran_tahap' => 'wakil_rektor_bidang', 'target_user_id' => null],
                (object) ['urutan' => 3, 'nama_tahap' => 'Tanda Tangan Surat', 'peran_tahap' => 'penandatangan', 'target_user_id' => $penandatanganUser->id_user],
            ]);
            if ($isWr) {
                // Jika penandatangan adalah WR, WR menandatangani langsung dan tidak memaraf dua kali
                $rantaiList = collect([
                    (object) ['urutan' => 1, 'nama_tahap' => 'Paraf Kabiro', 'peran_tahap' => 'kabiro', 'target_user_id' => 151],
                    (object) ['urutan' => 2, 'nama_tahap' => 'Tanda Tangan Surat', 'peran_tahap' => 'penandatangan', 'target_user_id' => $penandatanganUser->id_user],
                ]);
            }
        }

        $rencana = [];
        $urutanCounter = 1;
        $grupCounter = 1;

        // Ambil WR bidang utama surat (hanya SATU WR, tidak ada lagi paraf koordinasi)
        $wrBidangUser = null;
        if ($isWr) {
            $wrBidangUser = $penandatanganUser;
        } elseif ($surat->wakil_rektor_user_id) {
            $wrBidangUser = User::where('id_user', $surat->wakil_rektor_user_id)->where('status', 'aktif')->first();
        } else {
            $wrBidangUser = self::cariWrBidangTerkait($idUnit, $surat->kategori_id, $surat->jenis_surat_id);
        }

        foreach ($rantaiList as $tahap) {
            $peran = $tahap->peran_tahap;

            if ($peran === 'kabiro' || $peran === 'kabag') {
                $kabiroUser = null;
                if ($tahap->target_user_id) {
                    $kabiroUser = User::where('id_user', $tahap->target_user_id)->where('status', 'aktif')->first();
                }
                if (! $kabiroUser) {
                    // Cari pejabat kabiro di sistem (Biro AUAK Unit 67 atau kode jabatan B)
                    $kabiroUser = User::where('status', 'aktif')
                        ->where(function ($q) {
                            $q->where('kode_jabatan', 'B')
                                ->orWhere('id_user', 151)
                                ->orWhere('nama', 'like', '%Biro%');
                        })
                        ->first();
                }

                if (! $kabiroUser) {
                    throw new \Exception('Jabatan Kepala Biro (Kabiro) sedang kosong atau tidak aktif. Pengajuan ditolak.');
                }

                $rencana[] = [
                    'urutan' => $urutanCounter++,
                    'nama_tahap' => $tahap->nama_tahap ?: 'Paraf Kabiro',
                    'tipe_tahap' => 'paraf',
                    'is_paralel' => false,
                    'grup_tahap' => $grupCounter++,
                    'user_id_tujuan' => $kabiroUser->id_user,
                ];
            } elseif ($peran === 'wakil_rektor_bidang') {
                // Hanya dieksekusi jika penandatangan BUKAN wakil rektor ini sendiri (yaitu jika Rektor yang bertandatangan)
                if ($penandatanganTipe === 'rektor') {
                    if (! $wrBidangUser) {
                        throw new \Exception('Wakil Rektor bidang terkait belum ditentukan atau sedang kosong.');
                    }

                    // Hanya SATU wakil rektor bidang terkait (fitur koordinasi paralel dinonaktifkan)
                    $rencana[] = [
                        'urutan' => $urutanCounter++,
                        'nama_tahap' => $tahap->nama_tahap ?: 'Paraf Wakil Rektor Bidang Terkait',
                        'tipe_tahap' => 'paraf',
                        'is_paralel' => false,
                        'grup_tahap' => $grupCounter++,
                        'user_id_tujuan' => $wrBidangUser->id_user,
                    ];
                }
            } elseif ($peran === 'penandatangan') {
                $targetId = $tahap->target_user_id ?: $penandatanganUser->id_user;
                $targetUser = User::where('id_user', $targetId)->where('status', 'aktif')->first();

                if (! $targetUser) {
                    throw new \Exception("Pejabat Penandatangan ({$penandatanganUser->nama}) tidak aktif atau tidak ditemukan.");
                }

                $rencana[] = [
                    'urutan' => $urutanCounter++,
                    'nama_tahap' => $tahap->nama_tahap ?: 'Tanda Tangan Naskah',
                    'tipe_tahap' => 'tanda_tangan',
                    'is_paralel' => false,
                    'grup_tahap' => $grupCounter++,
                    'user_id_tujuan' => $targetUser->id_user,
                ];
            }
        }

        return $rencana;
    }

    /**
     * Dapatkan sebutan jumlah lampiran standar naskah dinas (misal: 1 berkas, 2 eksemplar, atau -).
     */
    public static function formatTeksLampiran(int $jumlah): string
    {
        if ($jumlah <= 0) {
            return '-';
        }

        $terbilang = [
            1 => 'Satu',
            2 => 'Dua',
            3 => 'Tiga',
            4 => 'Empat',
            5 => 'Lima',
            6 => 'Enam',
            7 => 'Tujuh',
            8 => 'Delapan',
            9 => 'Sembilan',
            10 => 'Sepuluh',
        ];

        $kata = $terbilang[$jumlah] ?? (string) $jumlah;

        return "{$jumlah} ({$kata}) Berkas";
    }

    /**
     * Dapatkan sebutan jabatan formal pimpinan unit untuk tujuan naskah (misal: Dekan FITK, Rektor).
     */
    public static function getSebutanPimpinanUnit(?Unit $unit): string
    {
        if (! $unit) {
            return 'Pimpinan Unit';
        }

        // Cari user pimpinan utama di unit ini
        $pimpinan = User::where('id_unit', $unit->id_unit)
            ->where('id_role', 4)
            ->where('status', 'aktif')
            ->orderBy('id_user', 'asc')
            ->first();

        if ($pimpinan && $pimpinan->nama_jabatan) {
            return $pimpinan->nama_jabatan;
        }

        // Fallback berdasarkan level unit
        return match ($unit->level) {
            'rektorat' => 'Rektor',
            'fakultas' => 'Dekan '.$unit->nama_unit,
            'lembaga' => 'Ketua '.$unit->nama_unit,
            'upt', 'pusat' => 'Kepala '.$unit->nama_unit,
            'prodi' => 'Ketua '.$unit->nama_unit,
            default => 'Pimpinan '.$unit->nama_unit,
        };
    }

    /**
     * Mengambil daftar pimpinan/jabatan atasan yang sah sebagai tujuan tembusan surat keluar.
     * Aturan:
     * - Tembusan HANYA boleh ke atas (hierarki parent unit).
     * - Dikelompokkan dan dipilih berdasarkan JABATAN pimpinan (misal: Rektor, Dekan FITK, Warek I).
     *
     * @param  int  $idUnit  Unit asal pembuat surat
     * @return Collection<User> Daftar pimpinan atasan
     */
    public static function getTembusanJabatanAtasanValid(int $idUnit): Collection
    {
        $currentUnit = Unit::find($idUnit);
        if (! $currentUnit) {
            return collect();
        }

        // Kumpulkan ID seluruh unit di atas unit ini (parent chain)
        $parentUnitIds = [];
        $cursor = $currentUnit;

        while ($cursor && $cursor->id_parent) {
            $parentUnit = Unit::find($cursor->id_parent);
            if (! $parentUnit || in_array($parentUnit->id_unit, $parentUnitIds, true)) {
                break;
            }
            $parentUnitIds[] = $parentUnit->id_unit;
            $cursor = $parentUnit;
        }

        // Jika unit saat ini adalah Rektorat (tidak punya parent), Rektorat bisa memberikan tembusan
        // ke pimpinan internal rektorat lainnya (misal Ketua Senat, Warek, Rektor).
        if (empty($parentUnitIds)) {
            if ($currentUnit->level === 'rektorat' || $currentUnit->id_unit === 1) {
                $parentUnitIds = [1];
            }
        }

        if (empty($parentUnitIds)) {
            // Selalu sertakan Rektorat (Unit 1) sebagai atasan tertinggi kampus
            $parentUnitIds = [1];
        } else {
            // Pastikan Unit 1 (Rektorat) ada dalam rantai atasan
            if (! in_array(1, $parentUnitIds, true)) {
                $parentUnitIds[] = 1;
            }
        }

        // Ambil pimpinan (id_role = 4) aktif pada unit-unit atasan tersebut
        return User::whereIn('id_unit', $parentUnitIds)
            ->where('id_role', 4)
            ->where('status', 'aktif')
            ->with('unit')
            ->orderBy('id_unit', 'asc')
            ->orderBy('id_user', 'asc')
            ->get();
    }

    /**
     * Mengambil daftar unit dan individu yang sah sebagai tujuan disposisi.
     *
     * Aturan:
     * - Disposisi individu: hanya individu dalam unit sendiri atau unit yang berada di bawah naungannya.
     * - Disposisi unit: hanya unit kerja yang berada dalam cakupan kewenangannya (unit bawahan langsung).
     *
     * @param  User  $user  Pengirim disposisi
     * @return array{units: Collection, users: Collection, catatan_alur: string, level_pengirim: string}
     */
    public static function getTujuanDisposisiValid(User $user): array
    {
        $unit = $user->unit;
        $level = $unit?->level ?? 'rektorat';

        $validUnits = collect();
        $catatanAlur = '';

        // JIKA USER ADALAH STAFF TU / SEKRETARIS UNIT:
        // Sesuai alur: Surat masuk pertama diterima staf TU, lalu diteruskan/didisposisikan ke pimpinan (atasan) internal unitnya
        if ($user->isStaffTu()) {
            $pimpinanUnit = User::where('status', 'aktif')
                ->where('id_unit', $user->id_unit)
                ->where('id_user', '!=', $user->id_user)
                ->whereHas('role', function ($r) {
                    $r->where('nama_role', 'pimpinan');
                })
                ->with(['unit', 'role'])
                ->orderBy('nama', 'asc')
                ->get();

            $catatanAlur = 'Staf TU / Sekretaris meneruskan naskah surat masuk kepada Pimpinan (Atasan) unit kerja terkait untuk ditelaah dan diberikan petunjuk disposisi.';

            return [
                'units' => collect(), // Staf TU meneruskan ke pimpinan internal, bukan mendisposisi ke unit luar
                'users' => $pimpinanUnit,
                'catatan_alur' => $catatanAlur,
                'level_pengirim' => $level,
            ];
        }

        if ($user->isAdminRektorat() || $level === 'rektorat') {
            // Rektorat: bisa disposisi unit ke semua unit bawahan langsung (level fakultas, lembaga, upt, pusat)
            $validUnits = Unit::where('status', 'aktif')
                ->where('id_unit', '!=', $user->id_unit)
                ->whereIn('level', ['fakultas', 'lembaga', 'upt', 'pusat'])
                ->orderBy('nama_unit', 'asc')
                ->get();
            $catatanAlur = 'Tingkat Rektorat: Disposisi unit ditujukan ke Fakultas, Lembaga, UPT, atau Pusat. Disposisi individu ditujukan ke seluruh sivitas dalam universitas.';
        } elseif ($level === 'fakultas') {
            // Fakultas: bisa disposisi unit ke prodi-prodi langsung di bawahnya
            $validUnits = Unit::where('status', 'aktif')
                ->where('id_parent', $unit->id_unit)
                ->orderBy('nama_unit', 'asc')
                ->get();
            $catatanAlur = 'Tingkat Fakultas: Disposisi unit ditujukan ke Program Studi / Jurusan di bawah naungan fakultas ini. Disposisi individu ditujukan ke staf/pimpinan internal fakultas atau prodi bawahannya.';
        } elseif ($level === 'prodi') {
            // Prodi: disposisi unit diarahkan ke Fakultas induknya (atasan struktural)
            // agar Fakultas dapat menindaklanjuti atau mendisposisikan ke prodi lain
            $validUnits = Unit::where('status', 'aktif')
                ->where('id_unit', $unit->id_parent)
                ->get();
            $catatanAlur = 'Tingkat Program Studi: Disposisi ke unit lain diajukan ke Fakultas induk terlebih dahulu. Disposisi individu dapat ditujukan ke staf/dosen internal Program Studi.';
        } elseif (in_array($level, ['lembaga', 'upt', 'pusat'])) {
            // Lembaga/UPT/Pusat: bisa disposisi ke unit di bawahnya jika ada (child)
            $validUnits = Unit::where('status', 'aktif')
                ->where('id_parent', $unit->id_unit)
                ->orderBy('nama_unit', 'asc')
                ->get();
            $catatanAlur = 'Tingkat '.ucfirst($level).': Disposisi unit ditujukan ke unit di bawah naungan langsung. Disposisi individu ditujukan ke staf/anggota internal unit.';
        }

        // ---- Daftar individu yang valid sebagai tujuan disposisi ----
        // Aturan hierarki jabatan: Disposisi hanya berlaku dari jabatan atas ke bawah.
        // Tidak diperkenankan disposisi dari bawahan ke atasan (misal Kaprodi ke Dekan).
        // 1. Rektorat/Admin Rektorat: bisa disposisi ke seluruh sivitas
        // 2. Fakultas: bisa disposisi ke staf/anggota internal fakultas dan sivitas di prodi bawahan
        // 3. Prodi: HANYA bisa disposisi ke individu internal prodi yang jabatannya di bawah pimpinan (staf/dosen/admin)
        $childUnitIds = $validUnits->pluck('id_unit')->toArray();

        $validUsersQuery = User::where('status', 'aktif')
            ->where('id_user', '!=', $user->id_user);

        if ($user->isAdminRektorat() || $level === 'rektorat') {
            // Rektorat dapat mendisposisikan ke staf/unit mana pun
            $validUsersQuery->where(function ($q) use ($user, $childUnitIds) {
                $q->where('id_unit', $user->id_unit);
                if (! empty($childUnitIds)) {
                    $q->orWhereIn('id_unit', $childUnitIds);
                }
            });
        } elseif ($level === 'fakultas') {
            // Fakultas: individu internal fakultas + unit prodi bawahan
            $validUsersQuery->where(function ($q) use ($user, $childUnitIds) {
                $q->where('id_unit', $user->id_unit);
                if (! empty($childUnitIds)) {
                    $q->orWhereIn('id_unit', $childUnitIds);
                }
            });
        } elseif ($level === 'prodi') {
            // Program Studi: HANYA individu internal Program Studi sendiri
            // TIDAK boleh ke atasan (Fakultas/Dekan)
            $validUsersQuery->where('id_unit', $user->id_unit);
        } else {
            // Lembaga/UPT/Pusat: internal unit + bawahan jika ada
            $validUsersQuery->where(function ($q) use ($user, $childUnitIds) {
                $q->where('id_unit', $user->id_unit);
                if (! empty($childUnitIds)) {
                    $q->orWhereIn('id_unit', $childUnitIds);
                }
            });
        }

        $validUsers = $validUsersQuery
            ->with(['unit', 'role'])
            ->orderBy('id_unit', 'asc')
            ->orderBy('nama', 'asc')
            ->get();

        return [
            'units' => $validUnits,
            'users' => $validUsers,
            'catatan_alur' => $catatanAlur,
            'level_pengirim' => $level,
        ];
    }

    /**
     * Perbarui semua nomor_surat yang cocok dengan FormatNomor yang diedit/diubah
     */
    public static function updateNomorSuratByFormat(FormatNomor $format): int
    {
        $query = NomorSurat::with(['unit', 'jenisSurat'])
            ->where('id_unit', $format->id_unit)
            ->where('id_jenis_surat', $format->id_jenis_surat);

        if ($format->kategori_id) {
            $query->where('kategori_id', $format->kategori_id);
        }

        $records = $query->orderBy('id_nomor', 'asc')->get();
        $updatedCount = 0;

        foreach ($records as $index => $item) {
            // Urutan nomor
            $urutan = (int) $format->nomor_terakhir + ($index + 1);

            // Jika nomor lama berawalan angka digit, kita bisa prioritaskan nomor urutan itu
            if (preg_match('/^(\d+)/', (string) $item->nomor_surat, $matches)) {
                $nomorUrutDigit = $matches[1];
            } else {
                $nomorUrutDigit = str_pad((string) $urutan, 3, '0', STR_PAD_LEFT);
            }

            $kodeUnit = $item->unit?->kode_unit ?? 'Un.30';
            $kodeJenis = $item->jenisSurat?->kode_jenis ?? 'SRT';
            $tahun = (string) ($item->tahun ?: date('Y'));

            // Ambil data surat keluar terkait untuk sifat, kategori, pejabat
            $surat = SuratKeluar::find($item->id_surat_keluar);
            $sifat = $surat ? trim((string) $surat->sifat) : 'biasa';
            $sifatRow = SifatSurat::where('nama_sifat', $sifat)->orWhere('kode_sifat', strtoupper($sifat))->first();
            $sifatKode = $sifatRow ? strtoupper($sifatRow->kode_sifat) : (match (strtolower($sifat)) {
                'sangat_rahasia', 'sr' => 'SR',
                'rahasia', 'r' => 'R',
                'terbatas', 't' => 'T',
                default => 'B',
            });

            $kategori = $item->kategori_id ? KategoriSurat::find($item->kategori_id) : ($surat?->kategori_id ? KategoriSurat::find($surat->kategori_id) : null);
            $kodeArsip = $kategori?->kode_kategori ?: ($kategori?->nama_kategori ? strtoupper(substr($kategori->nama_kategori, 0, 4)) : 'PP.04');

            // Kode Jabatan Pimpinan Unit
            $kodeJabatan = 'R';
            $lastAcc = AccSuratKeluar::where('id_surat_keluar', $item->id_surat_keluar)->where('status', 'disetujui')->latest('id_acc')->first();
            if ($lastAcc && $lastAcc->disetujui_oleh) {
                $pejabat = User::find($lastAcc->disetujui_oleh);
                if ($pejabat && $pejabat->kode_jabatan) {
                    $kodeJabatan = $pejabat->kode_jabatan;
                }
            } else {
                $pimpinan = User::where('id_unit', $item->id_unit)->where('id_role', 4)->first();
                if ($pimpinan && $pimpinan->kode_jabatan) {
                    $kodeJabatan = $pimpinan->kode_jabatan;
                }
            }

            $tglSurat = $surat?->tanggal_draft ? Carbon::parse($surat->tanggal_draft) : ($item->tanggal_nomor ? Carbon::parse($item->tanggal_nomor) : now());
            $bulan = str_pad((string) $tglSurat->month, 2, '0', STR_PAD_LEFT);
            $bulanRomawiList = ['', 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];
            $bulanRomawi = $bulanRomawiList[(int) $tglSurat->month] ?? 'I';

            $nomorEmpatDigit = str_pad((string) $urutan, 4, '0', STR_PAD_LEFT);

            $nomorBaru = str_replace(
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
                    $sifatKode,
                    $nomorEmpatDigit,
                    str_contains($format->format_nomor, '{sifat_kode}') ? $nomorEmpatDigit : $nomorUrutDigit,
                    $kodeJenis,
                    $kodeUnit,
                    $kodeJabatan,
                    $kodeArsip,
                    $bulan,
                    $bulanRomawi,
                    $tahun,
                ],
                $format->format_nomor
            );

            if ($item->nomor_surat !== $nomorBaru) {
                $item->nomor_surat = $nomorBaru;
                $item->save();
                $updatedCount++;
            }
        }

        return $updatedCount;
    }

    /**
     * Hitung notifikasi terpusat untuk sebuah user (dipakai oleh Sidebar, Header, & Polling API)
     *
     * @return array{surat_masuk: int, disposisi_masuk: int, surat_keluar: int, disposisi_keluar: int, total: int, items: array}
     */
    public static function hitungNotifikasi(?User $user): array
    {
        if (! $user) {
            return [
                'surat_masuk' => 0,
                'disposisi_masuk' => 0,
                'surat_keluar' => 0,
                'disposisi_keluar' => 0,
                'total' => 0,
                'items' => [],
            ];
        }

        $idUser = $user->id_user;
        $idUnit = $user->id_unit;
        $role = $user->role ? $user->role->nama_role : '';

        $unitPunyaStaffTu = $idUnit
            ? User::where('id_unit', $idUnit)->where('id_role', 3)->exists()
            : false;

        $items = [];

        // 1. SURAT MASUK
        // a. Surat masuk biasa milik unit yang belum selesai diproses
        // b. Surat masuk bertipe tembusan yang belum dibaca (dibaca_pada IS NULL)
        $smQuery = SuratMasuk::query();
        if ($role === 'admin_rektorat') {
            $smQuery->where(function ($q) {
                $q->where(function ($reg) {
                    $reg->where('is_tembusan', false)->where('status_arsip', 'belum_ditinjau');
                })->orWhere(function ($temb) {
                    $temb->where('is_tembusan', true)->whereNull('dibaca_pada');
                });
            });
        } elseif ($role === 'pimpinan') {
            $smQuery->where('id_unit', $idUnit)->where(function ($q) use ($idUser) {
                // Tembusan belum dibaca oleh pimpinan ini
                $q->where(function ($temb) use ($idUser) {
                    $temb->where('is_tembusan', true)
                        ->whereDoesntHave('riwayatBaca', function ($rb) use ($idUser) {
                            $rb->where('user_id', $idUser);
                        })
                        ->where(function ($p) use ($idUser) {
                            $p->whereNull('diteruskan_ke_user_id')
                                ->orWhere('diteruskan_ke_user_id', $idUser);
                        });
                })
                // Atau surat biasa belum ditinjau dan belum dibaca oleh pimpinan ini
                    ->orWhere(function ($reg) use ($idUser) {
                        $reg->where('is_tembusan', false)
                            ->whereNull('asal_disposisi_id')
                            ->where('status_arsip', 'belum_ditinjau')
                            ->whereDoesntHave('riwayatBaca', function ($rb) use ($idUser) {
                                $rb->where('user_id', $idUser);
                            })
                            ->where(function ($p) use ($idUser) {
                                $p->whereNull('diteruskan_ke_user_id')
                                    ->orWhere('diteruskan_ke_user_id', $idUser);
                            });
                    });
            });
        } elseif ($role === 'staff_tu') {
            $smQuery->where('id_unit', $idUnit)->where(function ($q) use ($idUser) {
                // Tembusan belum dibaca oleh user TU ini
                $q->where(function ($temb) use ($idUser) {
                    $temb->where('is_tembusan', true)
                        ->whereDoesntHave('riwayatBaca', function ($rb) use ($idUser) {
                            $rb->where('user_id', $idUser);
                        });
                })
                // Atau surat biasa belum ditinjau / belum dibaca TU
                    ->orWhere(function ($reg) use ($idUser) {
                        $reg->where('is_tembusan', false)
                            ->whereNull('asal_disposisi_id')
                            ->where('status_arsip', 'belum_ditinjau')
                            ->whereDoesntHave('riwayatBaca', function ($rb) use ($idUser) {
                                $rb->where('user_id', $idUser);
                            });
                    });
            });
        } else {
            $smQuery->whereRaw('0 = 1');
        }

        $listSm = $smQuery->latest('id_surat_masuk')->get();
        $cntSuratMasuk = $listSm->count();
        foreach ($listSm as $sm) {
            $label = $sm->is_tembusan ? 'Surat Tembusan (Belum Dibaca)' : 'Surat Masuk (Belum Ditindaklanjuti)';
            $items[] = [
                'kategori' => 'surat_masuk',
                'is_tembusan' => (bool) $sm->is_tembusan,
                'judul' => $label,
                'perihal' => $sm->perihal ?: $sm->no_surat_asal,
                'url' => route('surat-masuk.show', $sm->id_surat_masuk),
                'waktu' => $sm->tanggal_terima ? Carbon::parse($sm->tanggal_terima)->diffForHumans() : 'Baru saja',
            ];
        }

        // 2. DISPOSISI MASUK
        // Instruksi disposisi yang diterima user/unit dan belum diproses / belum ada laporan tindak lanjut
        $cntDispMasuk = 0;
        if (in_array($role, ['staff_tu', 'pimpinan', 'admin_rektorat'])) {
            $dispQuery = DisposisiTujuan::with(['disposisi.suratMasuk'])
                ->where(function ($q) use ($idUser, $idUnit, $role, $unitPunyaStaffTu) {
                    $q->where('ke_user_id', $idUser);

                    if ($idUnit) {
                        if ($role === 'staff_tu') {
                            $q->orWhere(function ($sub) use ($idUnit) {
                                $sub->where('tujuan_tipe', 'unit')
                                    ->where('ke_unit_id', $idUnit)
                                    ->whereHas('suratMasukUnit', function ($sm) use ($idUnit) {
                                        $sm->where('id_unit', $idUnit)
                                            ->where('sudah_diteruskan_ke_pimpinan', false);
                                    });
                            });
                        } elseif ($role === 'pimpinan' && $unitPunyaStaffTu) {
                            $q->orWhere(function ($sub) use ($idUser, $idUnit) {
                                $sub->where('tujuan_tipe', 'unit')
                                    ->where('ke_unit_id', $idUnit)
                                    ->whereHas('suratMasukUnit', function ($sm) use ($idUser, $idUnit) {
                                        $sm->where('id_unit', $idUnit)
                                            ->where('sudah_diteruskan_ke_pimpinan', true)
                                            ->where(function ($p) use ($idUser) {
                                                $p->whereNull('diteruskan_ke_user_id')
                                                    ->orWhere('diteruskan_ke_user_id', $idUser);
                                            })
                                            ->whereDoesntHave('disposisi', function ($disp) use ($idUser) {
                                                $disp->where('dari_user_id', $idUser);
                                            });
                                    });
                            });
                        } elseif ($role === 'pimpinan' && ! $unitPunyaStaffTu) {
                            $q->orWhere(function ($sub) use ($idUser, $idUnit) {
                                $sub->where('tujuan_tipe', 'unit')
                                    ->where('ke_unit_id', $idUnit)
                                    ->whereHas('suratMasukUnit', function ($sm) use ($idUser, $idUnit) {
                                        $sm->where('id_unit', $idUnit)
                                            ->whereDoesntHave('disposisi', function ($disp) use ($idUser) {
                                                $disp->where('dari_user_id', $idUser);
                                            });
                                    });
                            });
                        } else {
                            $q->orWhere(function ($sub) use ($idUnit) {
                                $sub->where('tujuan_tipe', 'unit')->where('ke_unit_id', $idUnit);
                            });
                        }
                    }
                })
                ->where('status', 'belum_diproses');

            $listDm = $dispQuery->latest('id_disposisi_tujuan')->get();
            $cntDispMasuk = $listDm->count();
            foreach ($listDm as $dm) {
                $smPerihal = $dm->disposisi?->suratMasuk?->perihal ?: 'Disposisi Masuk';
                $items[] = [
                    'kategori' => 'disposisi_masuk',
                    'judul' => 'Disposisi Masuk Belum Ditindaklanjuti',
                    'perihal' => $smPerihal,
                    'url' => route('disposisi.show', $dm->id_disposisi),
                    'waktu' => $dm->disposisi?->tanggal_kirim ? Carbon::parse($dm->disposisi->tanggal_kirim)->diffForHumans() : 'Baru saja',
                ];
            }
        }

        // 3. SURAT KELUAR
        // Surat keluar milik user/unit yang masih butuh tindakan (misal: perlu revisi bagi pembuat/unit, atau menunggu persetujuan bagi pimpinan)
        $cntSuratKeluar = 0;
        // Counter terpisah untuk pending ACC (masuk ke total lonceng, tapi tidak ke badge "Surat Keluar")
        $cntPersetujuanAcc = 0;
        if (in_array($role, ['pimpinan', 'admin_rektorat'])) {
            // Pimpinan: notifikasi untuk surat keluar yang menunggu persetujuannya
            $accQuery = AccSuratKeluar::with('suratKeluar')
                ->where('status', 'menunggu');

            if ($role !== 'admin_rektorat') {
                $accQuery->where(function ($q) use ($idUser, $idUnit) {
                    // Surat dengan paraf berjenjang (target eksplisit user_id_tujuan)
                    $q->where('user_id_tujuan', $idUser)
                        // Atau sistem alur lama / belum berjenjang:
                        ->orWhere(function ($old) use ($idUser, $idUnit) {
                            $old->whereNull('user_id_tujuan')
                                ->where(function ($sub) use ($idUser, $idUnit) {
                                    $sub->where('disetujui_oleh', $idUser)
                                        ->orWhere(function ($unitSub) use ($idUnit) {
                                            $unitSub->whereNull('disetujui_oleh')
                                                ->whereHas('suratKeluar', fn ($sk) => $sk->where('id_unit', $idUnit));
                                        });
                                });
                        });
                });
            }

            $rawListAcc = $accQuery->latest('id_acc')->get();
            $filteredAcc = collect();

            foreach ($rawListAcc as $acc) {
                // Filter ketat turn-based: Hanya yang gilirannya AKTIF saat ini
                if ($acc->user_id_tujuan) {
                    $sk = $acc->suratKeluar;
                    if ($sk && $sk->status_surat === 'menunggu_acc') {
                        // Cari tahap minimum yang masih menunggu
                        $minTahapKe = AccSuratKeluar::where('id_surat_keluar', $sk->id_surat_keluar)
                            ->where('status', 'menunggu')
                            ->min('tahap_ke');

                        if ((int) $acc->tahap_ke === (int) $minTahapKe) {
                            $filteredAcc->push($acc);
                        }
                    }
                } else {
                    $filteredAcc->push($acc);
                }
            }

            // Pending ACC items masuk ke lonceng dropdown dengan kategori 'persetujuan_acc',
            // BUKAN 'surat_keluar', agar badge sidebar "Surat Keluar" tidak ikut menyala.
            // Badge menu "Persetujuan ACC" sudah ditangani oleh $badge_acc di sidebar (terpisah).
            // $cntSuratKeluar tetap 0 untuk pimpinan — pimpinan tidak punya surat keluar butuh revisi.
            $cntPersetujuanAcc = $filteredAcc->count();
            foreach ($filteredAcc as $acc) {
                $items[] = [
                    'kategori' => 'persetujuan_acc',
                    'judul' => 'Surat Keluar Menunggu ACC / Paraf',
                    'perihal' => $acc->suratKeluar?->perihal ?: 'Surat Keluar',
                    'url' => route('persetujuan.show', $acc->id_acc),
                    'waktu' => $acc->tanggal ? Carbon::parse($acc->tanggal)->diffForHumans() : 'Baru saja',
                ];
            }
        } elseif (in_array($role, ['staff_tu'])) {
            // Staf: surat keluar unit/buatannya yang dikembalikan / perlu revisi
            $skQuery = SuratKeluar::where('status_surat', 'revisi')
                ->where(function ($q) use ($idUser, $idUnit) {
                    $q->where('dibuat_oleh', $idUser)
                        ->orWhere('id_unit', $idUnit);
                });

            $listSk = $skQuery->latest('id_surat_keluar')->get();
            $cntSuratKeluar = $listSk->count();
            foreach ($listSk as $sk) {
                $items[] = [
                    'kategori' => 'surat_keluar',
                    'judul' => 'Surat Keluar Butuh Revisi',
                    'perihal' => $sk->perihal,
                    'url' => route('surat-keluar.edit', $sk->id_surat_keluar),
                    'waktu' => $sk->created_at ? Carbon::parse($sk->created_at)->diffForHumans() : 'Baru saja',
                ];
            }
        }

        // 4. DISPOSISI KELUAR
        // Disposisi yang dikirimkan oleh user ini dan belum tuntas (masih ada tujuan yang belum_diproses / belum selesai)
        $cntDispKeluar = 0;
        if (in_array($role, ['staff_tu', 'pimpinan', 'admin_rektorat'])) {
            $dkQuery = Disposisi::with('suratMasuk')
                ->where('dari_user_id', $idUser)
                ->whereHas('tujuan', function ($t) {
                    $t->where('status', '!=', 'selesai');
                });

            $listDk = $dkQuery->latest('id_disposisi')->get();
            $cntDispKeluar = $listDk->count();
            foreach ($listDk as $dk) {
                $items[] = [
                    'kategori' => 'disposisi_keluar',
                    'judul' => 'Disposisi Keluar Menunggu Tindak Lanjut',
                    'perihal' => $dk->suratMasuk?->perihal ?: 'Disposisi Keluar',
                    'url' => route('disposisi.riwayat'),
                    'waktu' => $dk->tanggal_kirim ? Carbon::parse($dk->tanggal_kirim)->diffForHumans() : 'Baru saja',
                ];
            }
        }

        $total = $cntSuratMasuk + $cntDispMasuk + $cntSuratKeluar + $cntDispKeluar + $cntPersetujuanAcc;

        return [
            'surat_masuk' => $cntSuratMasuk,
            'disposisi_masuk' => $cntDispMasuk,
            'surat_keluar' => $cntSuratKeluar,
            'disposisi_keluar' => $cntDispKeluar,
            'persetujuan_acc' => $cntPersetujuanAcc,
            'total' => $total,
            'items' => $items,
        ];
    }

    /**
     * Menghasilkan keyword pencarian dan alias untuk unit (Rekomendasi Cerdas).
     */
    public static function getUnitSearchKeywords(Unit $unit): string
    {
        $keywords = [];
        $nama = $unit->nama_unit ?? '';
        $kode = $unit->kode_unit ?? '';
        $level = $unit->level ?? '';

        $keywords[] = $nama;
        $keywords[] = $kode;
        $keywords[] = $level;

        // Hilangkan tanda kurung, garis miring, strip untuk variasi pencarian
        $cleanNama = preg_replace('/[^\p{L}\p{N}\s]/u', ' ', $nama);
        $keywords[] = $cleanNama;

        // Pemetaan alias populer kampus
        $aliasMap = [
            'Informatika' => ['ti', 'it', 'if', 'informatika', 'teknik informatika', 'prodi ti', 'prodi if'],
            'Matematika' => ['mtk', 'mat', 'matematika', 'tadris mtk'],
            'Pendidikan Agama Islam' => ['pai', 'paj'],
            'Pendidikan Bahasa Arab' => ['pba'],
            'Pendidikan Guru Madrasah Ibtidaiyah' => ['pgmi'],
            'Pendidikan Islam Anak Usia Dini' => ['piaud'],
            'Manajemen Pendidikan Islam' => ['mpi'],
            'Hukum Ekonomi Syariah' => ['hes', 'muamalah'],
            'Hukum Keluarga' => ['hk', 'hki', 'akhwal syakhsiyah', 'as'],
            'Hukum Tatanegara Islam' => ['htn', 'htni'],
            'Ilmu Falak' => ['falak', 'astronomi islam'],
            'Bimbingan dan Konseling Islam' => ['bki'],
            'Komunikasi dan Penyiaran Islam' => ['kpi'],
            'Pengembangan Masyarakat Islam' => ['pmi'],
            'Sosiologi Agama' => ['sa'],
            'Aqidah dan Filsafat Islam' => ['afi'],
            'Bahasa dan Sastra Arab' => ['bsa'],
            'Ilmu Al-Qur\'an dan Tafsir' => ['iat', 'tafsir'],
            'Ilmu Hadis' => ['ilhad', 'hadis', 'hadits'],
            'Sejarah Peradaban Islam' => ['spi', 'sejarah'],
            'Tasawuf dan Psikoterapi' => ['tp'],
            'Akuntansi Syariah' => ['aks', 'akuntansi'],
            'Bioteknologi' => ['biotek', 'bio'],
            'Ekonomi Syariah' => ['eks', 'ekonomi'],
            'Pariwisata Syariah' => ['par', 'pariwisata'],
            'Perbankan Syariah' => ['pbs', 'perbankan'],
            'Tadris Bahasa Indonesia' => ['tbin', 'bahasa indonesia', 'bindo'],
            'Tadris Bahasa Inggris' => ['tbing', 'bahasa inggris', 'bing'],
            'Tadris Biologi' => ['tbio', 'biologi'],
            'Tadris Ilmu Pengetahuan Sosial' => ['tips', 'ips'],
            'Tadris Kimia' => ['tkim', 'kimia'],
            'Fakultas Ilmu Tarbiyah dan Keguruan' => ['fitk', 'tarbiyah', 'keguruan'],
            'Fakultas Ekonomi dan Bisnis Islam' => ['febi', 'ekonomi dan bisnis'],
            'Fakultas Syariah' => ['fasya', 'syariah'],
            'Fakultas Dakwah dan Komunikasi Islam' => ['fdk', 'fdki', 'dakwah'],
            'Fakultas Ushuluddin dan Adab' => ['fua', 'ushuluddin', 'adab'],
            'Lembaga Penjaminan Mutu' => ['lpm'],
            'Lembaga Penelitian dan Pengabdian kepada Masyarakat' => ['lp2m', 'lppm'],
            'Satuan Pengawas Internal' => ['spi'],
            'UPT Pusat Bahasa' => ['bahasa', 'pusat bahasa', 'lc'],
            'UPT Teknologi Informasi dan Komunikasi' => ['tik', 'upt tik', 'puskom', 'it'],
            'UPT Pengembangan Karir' => ['cdc', 'karir'],
            'UPT Perpustakaan' => ['perpus', 'perpustakaan', 'library'],
            'UPT Ma\'had Al-Jami\'ah' => ['mahad', 'pesantren kampus'],
            'Biro Akademik, Keuangan, dan Umum' => ['biro', 'baku', 'bau'],
            'Rektorat' => ['rektor', 'rektorat', 'pimpinan universitas'],
        ];

        foreach ($aliasMap as $key => $aliases) {
            if (mb_stripos($nama, $key) !== false) {
                foreach ($aliases as $al) {
                    $keywords[] = $al;
                }
            }
        }

        return mb_strtolower(implode(' ', array_unique($keywords)));
    }
}
