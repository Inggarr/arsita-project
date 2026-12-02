<?php

namespace App\Http\Controllers;

use App\Exports\LaporanExport;
use App\Models\ArsipDisposisi;
use App\Models\Disposisi;
use App\Models\KategoriSurat;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Models\TindakLanjut;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

class ArsipLaporanController extends Controller
{
    public function arsip(Request $request)
    {
        $user = Auth::user();
        if ($user->isAdminRektorat()) {
            abort(403, 'Akses ditolak.');
        }
        $q = trim((string) $request->get('q', ''));
        $tipe = $request->get('tipe', 'semua') ?: 'semua'; // 'semua', 'masuk', 'keluar'
        $kategori_id = $request->get('kategori');
        $tgl_mulai = $request->get('tgl_mulai');
        $tgl_selesai = $request->get('tgl_selesai');

        $results = [];

        // 1. Cari Surat Masuk
        if ($tipe === 'semua' || $tipe === 'masuk') {
            $querySM = SuratMasuk::with(['kategori', 'unit']);

            if (! $user->isAdminRektorat() && $user->id_unit) {
                $querySM->where('id_unit', $user->id_unit);
            }
            if ($user->isPimpinan() && ! $user->isAdminRektorat()) {
                $querySM->visibleToPimpinan($user);
            }

            if (! empty($q)) {
                $querySM->where(function ($w) use ($q) {
                    $w->where('no_surat_asal', 'like', "%{$q}%")
                        ->orWhere('perihal', 'like', "%{$q}%")
                        ->orWhere('asal_surat', 'like', "%{$q}%");
                });
            }

            if (! empty($kategori_id)) {
                $querySM->where('kategori_id', $kategori_id);
            }

            if (! empty($tgl_mulai)) {
                $querySM->where('tanggal_terima', '>=', $tgl_mulai);
            }

            if (! empty($tgl_selesai)) {
                $querySM->where('tanggal_terima', '<=', $tgl_selesai);
            }

            $listSM = $querySM->get();
            foreach ($listSM as $sm) {
                $results[] = [
                    'tipe_surat' => 'masuk',
                    'id_ref' => $sm->id_surat_masuk,
                    'nomor_tampil' => $sm->no_surat_asal,
                    'perihal' => $sm->perihal,
                    'pihak_terkait' => $sm->asal_surat,
                    'tanggal_dokumen' => $sm->tanggal_terima,
                    'tanggal_kelompok' => $sm->tanggal_surat ? date('Y-m-d', strtotime((string) $sm->tanggal_surat)) : null,
                    'nama_kategori' => $sm->kategori?->nama_kategori ?? 'Umum',
                    'status_tampil' => $sm->status_arsip,
                    'nama_unit' => $sm->unit?->nama_unit ?? '-',
                    'file_surat' => $sm->file_surat,
                ];
            }
        }

        // 2. Cari Surat Keluar
        if ($tipe === 'semua' || $tipe === 'keluar') {
            $querySK = SuratKeluar::with(['kategori', 'unit', 'nomorSurat']);

            if (! $user->isAdminRektorat() && $user->id_unit) {
                $querySK->where('id_unit', $user->id_unit);
            }

            if (! empty($q)) {
                $querySK->where(function ($w) use ($q) {
                    $w->where('perihal', 'like', "%{$q}%")
                        ->orWhere('tujuan', 'like', "%{$q}%")
                        ->orWhereHas('nomorSurat', function ($nq) use ($q) {
                            $nq->where('nomor_surat', 'like', "%{$q}%");
                        });
                });
            }

            if (! empty($kategori_id)) {
                $querySK->where('kategori_id', $kategori_id);
            }

            if (! empty($tgl_mulai)) {
                $querySK->where('tanggal_draft', '>=', $tgl_mulai);
            }

            if (! empty($tgl_selesai)) {
                $querySK->where('tanggal_draft', '<=', $tgl_selesai);
            }

            $listSK = $querySK->get();
            foreach ($listSK as $sk) {
                $results[] = [
                    'tipe_surat' => 'keluar',
                    'id_ref' => $sk->id_surat_keluar,
                    'nomor_tampil' => $sk->nomorSurat?->nomor_surat ?? '[Draft / Menunggu ACC]',
                    'perihal' => $sk->perihal,
                    'pihak_terkait' => $sk->tujuan,
                    'tanggal_dokumen' => $sk->tanggal_draft,
                    'tanggal_kelompok' => ($sk->tanggal_surat ?? $sk->tanggal_draft) ? date('Y-m-d', strtotime((string) ($sk->tanggal_surat ?? $sk->tanggal_draft))) : null,
                    'nama_kategori' => $sk->kategori?->nama_kategori ?? 'Umum',
                    'status_tampil' => $sk->status_surat,
                    'nama_unit' => $sk->unit?->nama_unit ?? '-',
                    'file_surat' => null,
                ];
            }
        }

        // 3. Cari Disposisi yang Diarsipkan oleh User / Unit ini
        if ($tipe === 'semua' || $tipe === 'disposisi') {
            $arsipDispList = ArsipDisposisi::with([
                'disposisi.suratMasuk.kategori',
                'disposisi.suratMasuk.unit',
                'disposisi.pengirim.unit',
                'disposisi.tujuan.penerimaUser',
                'disposisi.tujuan.penerimaUnit',
                'disposisiTujuan.disposisi.suratMasuk.kategori',
                'disposisiTujuan.disposisi.suratMasuk.unit',
                'disposisiTujuan.disposisi.pengirim.unit',
                'disposisiTujuan.penerimaUser',
                'disposisiTujuan.penerimaUnit',
            ])
                ->where('id_user', $user->id_user)
                ->get();

            foreach ($arsipDispList as $ad) {
                if ($ad->asal_arsip === 'disposisi_keluar' && $ad->disposisi) {
                    $d = $ad->disposisi;
                    $sm = $d->suratMasuk;
                    $pengirimNama = $d->pengirim?->nama ?: $d->pengirim?->name ?? 'Pimpinan';
                    $targetDesc = $d->tujuan->map(function ($t) {
                        return $t->tujuan_tipe === 'unit' ? ($t->penerimaUnit?->nama_unit ?? 'Unit') : ($t->penerimaUser?->nama ?: $t->penerimaUser?->name ?? 'Pegawai');
                    })->implode(', ');

                    // Filter pencarian kata kunci
                    if (! empty($q)) {
                        $matchQ = str_contains(strtolower($d->instruksi ?? ''), strtolower($q))
                            || str_contains(strtolower($d->catatan ?? ''), strtolower($q))
                            || str_contains(strtolower($sm?->perihal ?? ''), strtolower($q))
                            || str_contains(strtolower($sm?->no_surat_asal ?? ''), strtolower($q))
                            || str_contains(strtolower($targetDesc), strtolower($q));
                        if (! $matchQ) {
                            continue;
                        }
                    }

                    if (! empty($kategori_id) && $sm?->kategori_id != $kategori_id) {
                        continue;
                    }

                    $tglDok = $d->tanggal_kirim ? date('Y-m-d', strtotime($d->tanggal_kirim)) : date('Y-m-d');
                    if (! empty($tgl_mulai) && $tglDok < $tgl_mulai) {
                        continue;
                    }
                    if (! empty($tgl_selesai) && $tglDok > $tgl_selesai) {
                        continue;
                    }

                    $results[] = [
                        'tipe_surat' => 'disposisi',
                        'id_ref' => $d->id_disposisi,
                        'asal_arsip' => 'disposisi_keluar',
                        'nomor_tampil' => $sm?->no_surat_asal ?? ('DISP-K-'.str_pad($d->id_disposisi, 5, '0', STR_PAD_LEFT)),
                        'perihal' => ($sm?->perihal ? $sm->perihal.' — ' : '').'Instruksi: '.$d->instruksi,
                        'pihak_terkait' => 'Tujuan: '.$targetDesc,
                        'tanggal_dokumen' => $tglDok,
                        'tanggal_kelompok' => ($d && $d->tanggal_kirim) ? date('Y-m-d', strtotime($d->tanggal_kirim)) : null,
                        'tanggal_kelompok' => $d->tanggal_kirim ? date('Y-m-d', strtotime($d->tanggal_kirim)) : null,
                        'nama_kategori' => $sm?->kategori?->nama_kategori ?? 'Disposisi Keluar',
                        'status_tampil' => 'Selesai (Diarsipkan)',
                        'nama_unit' => $sm?->unit?->nama_unit ?? ($user->unit?->nama_unit ?? '-'),
                        'file_surat' => $sm?->file_surat,
                        'id_arsip' => $ad->id_arsip_disposisi,
                    ];
                } elseif ($ad->asal_arsip === 'disposisi_masuk' && $ad->disposisiTujuan) {
                    $dt = $ad->disposisiTujuan;
                    $d = $dt->disposisi;
                    $sm = $d?->suratMasuk;
                    $pengirimNama = $d?->pengirim?->nama ?: $d?->pengirim?->name ?? 'Pimpinan';

                    // Filter pencarian kata kunci
                    if (! empty($q)) {
                        $matchQ = str_contains(strtolower($d?->instruksi ?? ''), strtolower($q))
                            || str_contains(strtolower($d?->catatan ?? ''), strtolower($q))
                            || str_contains(strtolower($sm?->perihal ?? ''), strtolower($q))
                            || str_contains(strtolower($sm?->no_surat_asal ?? ''), strtolower($q))
                            || str_contains(strtolower($pengirimNama), strtolower($q));
                        if (! $matchQ) {
                            continue;
                        }
                    }

                    if (! empty($kategori_id) && $sm?->kategori_id != $kategori_id) {
                        continue;
                    }

                    $tglDok = $d?->tanggal_kirim ? date('Y-m-d', strtotime($d->tanggal_kirim)) : date('Y-m-d');
                    if (! empty($tgl_mulai) && $tglDok < $tgl_mulai) {
                        continue;
                    }
                    if (! empty($tgl_selesai) && $tglDok > $tgl_selesai) {
                        continue;
                    }

                    $results[] = [
                        'tipe_surat' => 'disposisi',
                        'id_ref' => $dt->id_disposisi_tujuan,
                        'asal_arsip' => 'disposisi_masuk',
                        'nomor_tampil' => $sm?->no_surat_asal ?? ('DISP-M-'.str_pad($dt->id_disposisi_tujuan, 5, '0', STR_PAD_LEFT)),
                        'perihal' => ($sm?->perihal ? $sm->perihal.' — ' : '').'Instruksi: '.$d?->instruksi,
                        'pihak_terkait' => 'Dari: '.$pengirimNama,
                        'tanggal_dokumen' => $tglDok,
                        'tanggal_kelompok' => ($d && $d->tanggal_kirim) ? date('Y-m-d', strtotime($d->tanggal_kirim)) : null,
                        'tanggal_kelompok' => $d->tanggal_kirim ? date('Y-m-d', strtotime($d->tanggal_kirim)) : null,
                        'nama_kategori' => $sm?->kategori?->nama_kategori ?? 'Disposisi Masuk',
                        'status_tampil' => 'Selesai (Diarsipkan)',
                        'nama_unit' => $sm?->unit?->nama_unit ?? ($user->unit?->nama_unit ?? '-'),
                        'file_surat' => $sm?->file_surat,
                        'id_arsip' => $ad->id_arsip_disposisi,
                    ];
                }
            }
        }

        // Urutkan gabungan berdasarkan tanggal_kelompok terbaru ke terlama (tanpa tanggal di paling bawah)
        usort($results, function ($a, $b) {
            $ta = ! empty($a['tanggal_kelompok']) ? strtotime($a['tanggal_kelompok']) : PHP_INT_MIN;
            $tb = ! empty($b['tanggal_kelompok']) ? strtotime($b['tanggal_kelompok']) : PHP_INT_MIN;

            return $tb <=> $ta;
        });

        // Kelompokkan per Tahun -> Bulan (Bahasa Indonesia), Tanpa Tanggal di paling bawah
        $namaBulan = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        $tahunGroups = [];
        $tanpaTanggal = [];

        foreach ($results as $item) {
            if (empty($item['tanggal_kelompok'])) {
                $tanpaTanggal[] = $item;
                continue;
            }
            $ts = strtotime($item['tanggal_kelompok']);
            $tahun = (int) date('Y', $ts);
            $bulan = (int) date('n', $ts);
            $tahunGroups[$tahun][$bulan][] = $item;
        }

        krsort($tahunGroups);
        $groupedResults = [];
        foreach ($tahunGroups as $tahun => $bulanMap) {
            krsort($bulanMap);
            $months = [];
            $yearTotal = 0;
            foreach ($bulanMap as $bulan => $items) {
                $count = count($items);
                $yearTotal += $count;
                $months[] = [
                    'bulan_num' => $bulan,
                    'label' => $namaBulan[$bulan] ?? (string) $bulan,
                    'count' => $count,
                    'items' => $items,
                ];
            }
            $groupedResults[] = [
                'key' => (string) $tahun,
                'label' => (string) $tahun,
                'count' => $yearTotal,
                'is_tanpa_tanggal' => false,
                'months' => $months,
            ];
        }

        if (! empty($tanpaTanggal)) {
            $groupedResults[] = [
                'key' => 'tanpa_tanggal',
                'label' => 'Tanpa Tanggal',
                'count' => count($tanpaTanggal),
                'is_tanpa_tanggal' => true,
                'months' => [
                    [
                        'bulan_num' => 0,
                        'label' => 'Tanpa Tanggal',
                        'count' => count($tanpaTanggal),
                        'items' => $tanpaTanggal,
                    ],
                ],
            ];
        }

        $hasFilter = ! empty($q) || ! empty($kategori_id) || ! empty($tgl_mulai) || ! empty($tgl_selesai);
        $kategoriList = KategoriSurat::orderBy('nama_kategori', 'asc')->get();

        return view('arsip.index', compact('results', 'groupedResults', 'hasFilter', 'kategoriList', 'q', 'tipe', 'kategori_id', 'tgl_mulai', 'tgl_selesai'));
    }

    public function laporan(Request $request)
    {
        $user = Auth::user();
        $startDate = $request->get('start_date', date('Y-01-01'));
        $endDate = $request->get('end_date', date('Y-m-d'));

        $queryM = SuratMasuk::with(['unit', 'kategori'])
            ->whereBetween('tanggal_terima', [$startDate, $endDate]);

        $queryK = SuratKeluar::with(['unit', 'kategori', 'nomorSurat'])
            ->whereBetween('tanggal_draft', [$startDate, $endDate]);

        if (! $user->isAdminRektorat() && $user->id_unit) {
            $queryM->where('id_unit', $user->id_unit);
            $queryK->where('id_unit', $user->id_unit);
        }
        if ($user->isPimpinan() && ! $user->isAdminRektorat()) {
            $queryM->visibleToPimpinan($user);
        }

        $listMasuk = $queryM->get();
        $listKeluar = $queryK->get();

        if ($user->isAdminRektorat()) {
            $jenis = $request->get('jenis', 'semua');
            $listDisposisi = \App\Models\Disposisi::with(['suratMasuk.unit', 'pengirim.unit', 'tujuan'])
                ->whereBetween('tanggal_kirim', [$startDate, $endDate])
                ->get();

            $listGabungan = collect();
            if ($jenis === 'semua') {
                foreach ($listMasuk as $sm) {
                    $listGabungan->push([
                        'jenis' => 'Surat Masuk',
                        'nomor_perihal' => ($sm->no_surat_asal ?: '-') . ' — ' . $sm->perihal,
                        'unit' => $sm->unit?->nama_unit ?? '-',
                        'tanggal' => $sm->tanggal_terima?->format('Y-m-d') ?? '-',
                        'status' => $sm->status_arsip,
                    ]);
                }
                foreach ($listKeluar as $sk) {
                    $listGabungan->push([
                        'jenis' => 'Surat Keluar',
                        'nomor_perihal' => ($sk->nomorSurat?->nomor_surat_lengkap ?? '-') . ' — ' . $sk->perihal,
                        'unit' => $sk->unit?->nama_unit ?? '-',
                        'tanggal' => $sk->tanggal_draft?->format('Y-m-d') ?? '-',
                        'status' => $sk->status_surat,
                    ]);
                }
                foreach ($listDisposisi as $d) {
                    $listGabungan->push([
                        'jenis' => 'Disposisi',
                        'nomor_perihal' => ($d->suratMasuk?->no_surat_asal ?? '-') . ' — ' . $d->instruksi,
                        'unit' => $d->pengirim?->unit?->nama_unit ?? ($d->suratMasuk?->unit?->nama_unit ?? '-'),
                        'tanggal' => $d->tanggal_kirim?->format('Y-m-d') ?? '-',
                        'status' => $d->tujuan->pluck('status')->implode(', ') ?: '-',
                    ]);
                }
                $listGabungan = $listGabungan->sortByDesc('tanggal')->values();
            }

            return view('laporan.index', compact('listMasuk', 'listKeluar', 'listDisposisi', 'listGabungan', 'jenis', 'startDate', 'endDate'));
        }

        return view('laporan.index', compact('listMasuk', 'listKeluar', 'startDate', 'endDate'));
    }

    public function laporanPdf(Request $request)
    {
        $user = Auth::user();
        $startDate = $request->get('start_date', date('Y-01-01'));
        $endDate = $request->get('end_date', date('Y-m-d'));

        $queryM = SuratMasuk::with(['unit', 'kategori'])
            ->whereBetween('tanggal_terima', [$startDate, $endDate]);

        $queryK = SuratKeluar::with(['unit', 'kategori', 'nomorSurat'])
            ->whereBetween('tanggal_draft', [$startDate, $endDate]);

        if (! $user->isAdminRektorat() && $user->id_unit) {
            $queryM->where('id_unit', $user->id_unit);
            $queryK->where('id_unit', $user->id_unit);
        }
        if ($user->isPimpinan() && ! $user->isAdminRektorat()) {
            $queryM->visibleToPimpinan($user);
        }

        $listMasuk = $queryM->get();
        $listKeluar = $queryK->get();

        $orientasi = in_array($request->get('orientasi'), ['portrait', 'landscape'], true)
            ? $request->get('orientasi')
            : 'landscape';

        return view('laporan.pdf', compact('listMasuk', 'listKeluar', 'startDate', 'endDate', 'orientasi'));
    }

    public function laporanExcel(Request $request)
    {
        $user = Auth::user();
        $startDate = $request->get('start_date', date('Y-01-01'));
        $endDate = $request->get('end_date', date('Y-m-d'));

        $queryM = SuratMasuk::with(['unit', 'kategori'])
            ->whereBetween('tanggal_terima', [$startDate, $endDate]);

        $queryK = SuratKeluar::with(['unit', 'kategori', 'nomorSurat'])
            ->whereBetween('tanggal_draft', [$startDate, $endDate]);

        if (! $user->isAdminRektorat() && $user->id_unit) {
            $queryM->where('id_unit', $user->id_unit);
            $queryK->where('id_unit', $user->id_unit);
        }
        if ($user->isPimpinan() && ! $user->isAdminRektorat()) {
            $queryM->visibleToPimpinan($user);
        }

        $listMasuk = $queryM->get();
        $listKeluar = $queryK->get();

        $filename = 'laporan-surat_'.$startDate.'_sd_'.$endDate.'.xlsx';

        return Excel::download(
            new LaporanExport($listMasuk, $listKeluar, $startDate, $endDate),
            $filename
        );
    }

    /**
     * Hapus satu entri arsip disposisi milik user yang sedang login.
     * Hanya menghapus catatan arsip user ini. File fisik dihapus hanya jika
     * tidak ada user lain yang masih mengarsipkan disposisi yang sama.
     */
    public function hapusArsipDisposisi(int $id)
    {
        $user = Auth::user();
        if ($user->isAdminRektorat()) {
            abort(403, 'Akses ditolak.');
        }

        /** @var ArsipDisposisi|null $arsip */
        $arsip = ArsipDisposisi::where('id_arsip_disposisi', $id)
            ->where('id_user', $user->id_user)
            ->first();

        if (! $arsip) {
            return back()->with('error', 'Data arsip tidak ditemukan atau Anda tidak memiliki akses.');
        }

        DB::transaction(function () use ($arsip) {
            $idDisposisi = $arsip->id_disposisi;
            $idDisposisiTujuan = $arsip->id_disposisi_tujuan;

            // Hapus record arsip milik user ini
            $arsip->delete();

            // Periksa apakah masih ada user lain yang punya arsip untuk disposisi yang sama
            $masihDiarsipkanLain = ArsipDisposisi::where(function ($q) use ($idDisposisi, $idDisposisiTujuan) {
                if ($idDisposisi) {
                    $q->orWhere('id_disposisi', $idDisposisi);
                }
                if ($idDisposisiTujuan) {
                    $q->orWhere('id_disposisi_tujuan', $idDisposisiTujuan);
                }
            })->exists();

            // Jika tidak ada lagi yang mengarsipkan, hapus file fisik tindak lanjut
            if (! $masihDiarsipkanLain) {
                $tindakLanjutList = TindakLanjut::where(function ($q) use ($idDisposisiTujuan) {
                    if ($idDisposisiTujuan) {
                        $q->where('id_disposisi_tujuan', $idDisposisiTujuan);
                    }
                })->get();

                foreach ($tindakLanjutList as $tl) {
                    if ($tl->lampiran && file_exists(public_path('uploads/tindak_lanjut/'.$tl->lampiran))) {
                        @unlink(public_path('uploads/tindak_lanjut/'.$tl->lampiran));
                    }
                }
            }
        });

        return back()->with('success', 'Surat berhasil dihapus dari arsip Anda.');
    }

    /**
     * Hapus banyak entri arsip disposisi sekaligus (bulk delete).
     */
    public function hapusArsipDisposisiBulk(Request $request)
    {
        $user = Auth::user();
        if ($user->isAdminRektorat()) {
            abort(403, 'Akses ditolak.');
        }
        $ids = $request->input('ids', []);

        if (empty($ids) || ! is_array($ids)) {
            return back()->with('error', 'Pilih minimal satu surat untuk dihapus.');
        }

        // Pastikan semua ID adalah milik user ini
        $arsipList = ArsipDisposisi::whereIn('id_arsip_disposisi', $ids)
            ->where('id_user', $user->id_user)
            ->get();

        if ($arsipList->isEmpty()) {
            return back()->with('error', 'Data arsip tidak ditemukan atau Anda tidak memiliki akses.');
        }

        $jumlah = $arsipList->count();

        DB::transaction(function () use ($arsipList) {
            foreach ($arsipList as $arsip) {
                $idDisposisi = $arsip->id_disposisi;
                $idDisposisiTujuan = $arsip->id_disposisi_tujuan;

                $arsip->delete();

                $masihDiarsipkanLain = ArsipDisposisi::where(function ($q) use ($idDisposisi, $idDisposisiTujuan) {
                    if ($idDisposisi) {
                        $q->orWhere('id_disposisi', $idDisposisi);
                    }
                    if ($idDisposisiTujuan) {
                        $q->orWhere('id_disposisi_tujuan', $idDisposisiTujuan);
                    }
                })->exists();

                if (! $masihDiarsipkanLain) {
                    $tindakLanjutList = TindakLanjut::where(function ($q) use ($idDisposisiTujuan) {
                        if ($idDisposisiTujuan) {
                            $q->where('id_disposisi_tujuan', $idDisposisiTujuan);
                        }
                    })->get();

                    foreach ($tindakLanjutList as $tl) {
                        if ($tl->lampiran && file_exists(public_path('uploads/tindak_lanjut/'.$tl->lampiran))) {
                            @unlink(public_path('uploads/tindak_lanjut/'.$tl->lampiran));
                        }
                    }
                }
            }
        });

        return back()->with('success', $jumlah.' surat berhasil dihapus dari arsip Anda.');
    }
}
