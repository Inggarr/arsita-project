<?php

namespace App\Http\Controllers;

use App\Mail\PermohonanAccSuratMail;
use App\Models\AccSuratKeluar;
use App\Models\LampiranSuratKeluar;
use App\Models\NomorSurat;
use App\Models\Notifikasi;
use App\Models\PengaturanSurat;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Models\Unit;
use App\Models\User;
use App\Services\ArsitaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class PersetujuanController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $role = $user->role ? $user->role->nama_role : '';

        // Antrean surat yang menunggu ACC oleh user ini
        $query = AccSuratKeluar::with(['suratKeluar.unit', 'suratKeluar.jenisSurat', 'suratKeluar.pembuat', 'suratKeluar.nomorSurat'])
            ->where('status', 'menunggu');

        $query->where(function ($q) use ($user) {
            // Surat yang ditugaskan khusus ke user ini melalui alur berjenjang
            $q->where('user_id_tujuan', $user->id_user)
                // Atau surat yang ditugaskan melalui disetujui_oleh
                ->orWhere('disetujui_oleh', $user->id_user)
                // Atau alur lama unit tanpa penetapan user (jika pimpinan unit tersebut)
                ->orWhere(function ($sub) use ($user) {
                    $sub->whereNull('user_id_tujuan')
                        ->whereNull('disetujui_oleh')
                        ->whereHas('suratKeluar', function ($sk) use ($user) {
                            $sk->where('id_unit', $user->id_unit);
                        });
                });
        });

        $rawAcc = $query->orderBy('id_acc', 'asc')->get();

        // Filter ketat: Hanya tampilkan jika giliran user ini AKTIF
        $daftarAcc = $rawAcc->filter(function ($acc) {
            $sk = $acc->suratKeluar;
            if (! $sk || $sk->status_surat !== 'menunggu_acc') {
                return false;
            }
            if ($acc->user_id_tujuan) {
                // Cek tahap minimum yang masih menunggu
                $minTahap = AccSuratKeluar::where('id_surat_keluar', $sk->id_surat_keluar)
                    ->where('status', 'menunggu')
                    ->min('tahap_ke');

                return (int) $acc->tahap_ke === (int) $minTahap;
            }

            return true;
        })->unique(fn ($acc) => $acc->id_surat_keluar.'-'.$acc->tahap_ke)->values();

        // Riwayat persetujuan terakhir
        $riwayatQuery = AccSuratKeluar::with(['suratKeluar.nomorSurat', 'suratKeluar.unit'])
            ->where('status', '!=', 'menunggu');

        $riwayatQuery->where(function ($q) use ($user) {
            $q->where('disetujui_oleh', $user->id_user)
                ->orWhere('user_id_tujuan', $user->id_user);
        });

        $riwayatAcc = $riwayatQuery->latest('tanggal')
            ->limit(10)
            ->get();

        return view('persetujuan.index', compact('daftarAcc', 'riwayatAcc'));
    }

    public function show($id)
    {
        $acc = AccSuratKeluar::with(['suratKeluar.unit', 'suratKeluar.jenisSurat', 'suratKeluar.pembuat', 'suratKeluar.nomorSurat', 'suratKeluar.persetujuan'])
            ->findOrFail($id);
        $user = Auth::user();

        // Validasi hak akses melihat & persetujuan
        if (! $user->isAdminRektorat()) {
            if ($acc->user_id_tujuan && (int) $acc->user_id_tujuan !== (int) $user->id_user) {
                abort(403, 'Anda bukan pejabat yang ditugaskan pada tahap ini.');
            }
            if (! $acc->user_id_tujuan && (int) $acc->suratKeluar?->id_unit !== (int) $user->id_unit) {
                abort(403, 'Akses ditolak.');
            }
        }

        // Cek apakah surat benar-benar sedang menunggu giliran user yang login
        $isMyTurn = false;
        if ($acc->status === 'menunggu' && $acc->suratKeluar && $acc->suratKeluar->status_surat === 'menunggu_acc') {
            if ($acc->user_id_tujuan) {
                $minTahap = AccSuratKeluar::where('id_surat_keluar', $acc->id_surat_keluar)
                    ->where('status', 'menunggu')
                    ->min('tahap_ke');
                $isMyTurn = ((int) $acc->user_id_tujuan === (int) $user->id_user)
                    && ((int) $acc->tahap_ke === (int) $minTahap);
            } else {
                $isMyTurn = ! $acc->disetujui_oleh || (int) $acc->disetujui_oleh === (int) $user->id_user;
            }
        }

        $kop = PengaturanSurat::getKop($acc->suratKeluar?->id_unit);
        $format = PengaturanSurat::getFormat($acc->suratKeluar?->id_unit);

        return view('persetujuan.show', compact('acc', 'user', 'kop', 'format', 'isMyTurn'));
    }

    public function proses(Request $request, $id)
    {
        if (Auth::user()->isAdminRektorat()) {
            abort(403, 'Akses ditolak.');
        }

        $request->validate([
            'aksi' => 'required|in:setuju,tolak',
            'catatan_penolakan' => 'nullable|string',
        ]);

        $surat = SuratKeluar::with(['unit', 'persetujuan'])->findOrFail($id);
        $user = Auth::user();

        // Cek tahap minimum yang sedang menunggu
        $minTahapKe = $surat->persetujuan()->where('status', 'menunggu')->min('tahap_ke');
        if (! $minTahapKe) {
            return back()->with('error', 'Tidak ada tahap persetujuan yang sedang aktif untuk surat ini.');
        }

        // Ambil tahap yang sesuai dengan user ini pada tahap aktif saat ini
        $tahapAktifQuery = $surat->persetujuan()
            ->where('status', 'menunggu')
            ->where('tahap_ke', $minTahapKe);

        if (! $user->isAdminRektorat()) {
            $tahapAktifQuery->where(function ($q) use ($user) {
                $q->where('user_id_tujuan', $user->id_user)
                    ->orWhere(function ($sub) use ($user) {
                        $sub->whereNull('user_id_tujuan')
                            ->where('disetujui_oleh', $user->id_user);
                    })
                    ->orWhere(function ($sub) {
                        $sub->whereNull('user_id_tujuan')->whereNull('disetujui_oleh');
                    });
            });
        }

        $tahapAktif = $tahapAktifQuery->first();

        if (! $tahapAktif) {
            $hasOtherAssignedUser = $surat->persetujuan()
                ->where('status', 'menunggu')
                ->where('tahap_ke', $minTahapKe)
                ->whereNotNull('user_id_tujuan')
                ->where('user_id_tujuan', '!=', $user->id_user)
                ->exists();

            if ($hasOtherAssignedUser) {
                abort(403, 'Anda bukan pejabat yang ditugaskan untuk menyetujui surat ini.');
            }

            return back()->with('error', 'Belum giliran Anda atau Anda tidak memiliki wewenang untuk tahap persetujuan ini.');
        }

        // Cek idempoten: jika tahap ini sudah tidak berstatus menunggu (misal akibat double click cepat)
        if ($tahapAktif->status !== 'menunggu') {
            return redirect()->route('persetujuan.index')->with('info', 'Persetujuan untuk tahap ini sudah pernah diproses sebelumnya.');
        }

        // Validasi ketat tanda tangan / paraf untuk aksi setuju (ACC)
        if ($request->aksi === 'setuju') {
            $isTtdPhase = ($tahapAktif->tipe_tahap === 'tanda_tangan' || empty($tahapAktif->tipe_tahap));
            if ($isTtdPhase) {
                $hasValidTtd = ! empty($user->tanda_tangan) && File::exists(public_path('uploads/tanda_tangan/'.$user->tanda_tangan));
                if (! $hasValidTtd) {
                    return back()->with('error', 'Unggah tanda tangan terlebih dahulu pada profil Anda sebelum menyetujui surat.');
                }
            } elseif ($tahapAktif->tipe_tahap === 'paraf') {
                $hasValidParaf = ! empty($user->paraf) && File::exists(public_path('uploads/paraf/'.$user->paraf));
                if (! $hasValidParaf) {
                    return back()->with('error', 'Unggah spesimen paraf terlebih dahulu pada profil Anda sebelum memberikan paraf persetujuan.');
                }
            }
        }

        if ($request->aksi === 'tolak') {
            return DB::transaction(function () use ($request, $surat, $user, $tahapAktif) {
                $catatan = $request->catatan_penolakan ?: 'Revisi diperlukan dari pejabat pemeriksa.';
                $tahapAktif->update([
                    'status' => 'ditolak',
                    'disetujui_oleh' => $user->id_user,
                    'catatan_penolakan' => $catatan,
                    'tanggal' => now(),
                ]);

                $surat->update([
                    'status_surat' => 'revisi',
                    'sudah_direvisi' => false,
                    'catatan_revisi_terakhir' => $catatan,
                ]);

                // Bersihkan notifikasi antrean paraf pimpinan untuk surat ini karena dikembalikan ke TU
                Notifikasi::where('url', 'like', '%persetujuan%')
                    ->where('pesan', 'like', "%{$surat->perihal}%")
                    ->where('is_read', false)
                    ->update(['is_read' => true]);

                // Berikan notifikasi langsung ke staf TU pembuat surat
                if ($surat->dibuat_oleh) {
                    $pimpinanNama = $user->nama ?: $user->name ?: 'Pejabat Pemeriksa';
                    Notifikasi::create([
                        'user_id' => $surat->dibuat_oleh,
                        'sender_id' => $user->id_user,
                        'judul' => 'Surat Keluar Dikembalikan ke TU (Perlu Revisi)',
                        'pesan' => "Draft surat '{$surat->perihal}' ditolak oleh {$pimpinanNama}. Catatan: {$catatan}",
                        'url' => route('surat-keluar.edit', $surat->id_surat_keluar),
                        'tipe' => 'revisi',
                        'is_read' => false,
                    ]);
                }

                return redirect()->route('persetujuan.index')->with('success', 'Surat ditolak dan dikembalikan ke TU dengan catatan revisi.');
            });
        }

        // Jika disetujui (ACC / Paraf): Dibungkus dalam satu DB::transaction penuh
        return DB::transaction(function () use ($surat, $user, $tahapAktif) {
            $tahapAktif->update([
                'status' => 'disetujui',
                'disetujui_oleh' => $user->id_user,
                'tanggal' => now(),
            ]);

            // Cek apakah di tahap aktif (atau grup paralel) ini masih ada yang menunggu
            $sisaDiTahapIni = AccSuratKeluar::where('id_surat_keluar', $surat->id_surat_keluar)
                ->where('status', 'menunggu')
                ->where('tahap_ke', $tahapAktif->tahap_ke)
                ->count();

            // Cek total seluruh sisa tahap surat ini
            $sisaTahapTotal = AccSuratKeluar::where('id_surat_keluar', $surat->id_surat_keluar)
                ->where('status', 'menunggu')
                ->count();

            if ($sisaTahapTotal === 0) {
                // Semua tahap ACC selesai! Penandatangan akhir telah menyetujui.
                // Generate nomor surat otomatis di dalam DB transaction dengan row-locking
                $nomorSurat = ArsitaService::generateNomorSurat(
                    $surat->id_surat_keluar,
                    $surat->id_unit,
                    $surat->jenis_surat_id,
                    (int) date('Y'),
                    $surat->kategori_id
                );

                // Tetapkan tanggal resmi surat otomatis jika mode unit otomatis
                if (\App\Models\PengaturanSurat::isTanggalSuratOtomatis($surat->id_unit)) {
                    $surat->update([
                        'tanggal_surat' => \Carbon\Carbon::now('Asia/Jakarta')->toDateString(),
                    ]);
                }

                // Berikan notifikasi sukses ke pembuat surat bahwa surat telah disetujui & nomor resmi terbit
                if ($surat->dibuat_oleh) {
                    Notifikasi::create([
                        'user_id' => $surat->dibuat_oleh,
                        'sender_id' => $user->id_user,
                        'judul' => 'Surat Keluar Disetujui (ACC)',
                        'pesan' => "Surat '{$surat->perihal}' telah disetujui penuh. Nomor surat resmi: {$nomorSurat}.",
                        'url' => route('surat-keluar.show', $surat->id_surat_keluar),
                        'tipe' => 'success',
                        'is_read' => false,
                    ]);
                }

                // Cek apakah surat keluar ini ditujukan ke unit internal (single atau multi-unit)
                $targetUnitIds = [];
                if (! empty($surat->multi_tujuan_unit_ids) && is_array($surat->multi_tujuan_unit_ids)) {
                    $targetUnitIds = array_values(array_unique(array_filter($surat->multi_tujuan_unit_ids)));
                } elseif ($surat->tujuan_unit_id) {
                    $targetUnitIds = [(int) $surat->tujuan_unit_id];
                }

                if (! empty($targetUnitIds)) {
                    $fileMasuk = null;
                    $sourceFile = $surat->file_final ?: $surat->file_draft;

                    if ($sourceFile && File::exists(public_path('uploads/surat_keluar/'.$sourceFile))) {
                        $ext = pathinfo($sourceFile, PATHINFO_EXTENSION);
                        $fileMasuk = 'sm_'.time().'_'.uniqid().'.'.$ext;
                        if (! File::isDirectory(public_path('uploads/surat_masuk'))) {
                            File::makeDirectory(public_path('uploads/surat_masuk'), 0755, true);
                        }
                        File::copy(public_path('uploads/surat_keluar/'.$sourceFile), public_path('uploads/surat_masuk/'.$fileMasuk));
                    }

                    $asalUnitNama = $surat->unit ? $surat->unit->nama_unit : 'Internal UINSSC';

                    // Buat satu dokumen Surat Keluar terpisah per masing-masing unit tujuan jika multi-unit
                    $firstUnitId = $targetUnitIds[0];
                    $firstUnitModel = Unit::find($firstUnitId);
                    $firstUnitJabatan = ArsitaService::getSebutanPimpinanUnit($firstUnitModel);

                    // Update surat induk untuk unit pertama
                    $surat->update([
                        'tujuan_unit_id' => $firstUnitId,
                        'tujuan' => 'Yth. '.$firstUnitJabatan,
                        'status_surat' => 'terkirim',
                        'status_penerimaan' => 'terkirim',
                    ]);

                    // Surat Masuk unit pertama
                    $suratMasukPertama = SuratMasuk::create([
                        'no_surat_asal' => $nomorSurat,
                        'tanggal_surat' => $surat->tanggal_draft ?: now()->toDateString(),
                        'tanggal_terima' => now()->toDateString(),
                        'asal_surat' => $asalUnitNama,
                        'perihal' => $surat->perihal,
                        'kategori_id' => $surat->kategori_id,
                        'jenis_surat_id' => $surat->jenis_surat_id,
                        'id_unit' => $firstUnitId,
                        'file_surat' => $fileMasuk,
                        'keterangan' => 'Surat masuk otomatis dari Surat Keluar: '.$nomorSurat."\nIsi: ".$surat->isi_surat,
                        'status_arsip' => 'belum_ditinjau',
                        'dicatat_oleh' => $user->id_user,
                    ]);

                    // Notifikasi unit pertama (Staff TU dan Pimpinan)
                    $penerimaUnitPertama = User::where('id_unit', $firstUnitId)
                        ->where('status', 'aktif')
                        ->whereHas('role', function ($r) {
                            $r->whereIn('nama_role', ['staff_tu', 'pimpinan']);
                        })
                        ->get();
                    foreach ($penerimaUnitPertama as $pup) {
                        Notifikasi::create([
                            'user_id' => $pup->id_user,
                            'sender_id' => $user->id_user,
                            'judul' => 'Surat Masuk Baru',
                            'pesan' => "Surat dinas baru diterima dari {$asalUnitNama}: '{$surat->perihal}'.",
                            'url' => route('surat-masuk.show', $suratMasukPertama->id_surat_masuk),
                            'tipe' => 'info',
                            'is_read' => false,
                        ]);
                    }

                    // Jika ada lebih dari satu unit tujuan: Buat SATU SURAT KELUAR per masing-masing unit sisa
                    // dengan nomor surat yang SAMA!
                    for ($k = 1; $k < count($targetUnitIds); $k++) {
                        $subUnitId = $targetUnitIds[$k];
                        $subUnitModel = Unit::find($subUnitId);
                        $subUnitJabatan = ArsitaService::getSebutanPimpinanUnit($subUnitModel);

                        // Buat salinan SuratKeluar mandiri per unit tujuan
                        $suratTurunan = SuratKeluar::create([
                            'id_unit' => $surat->id_unit,
                            'kategori_id' => $surat->kategori_id,
                            'jenis_surat_id' => $surat->jenis_surat_id,
                            'sifat' => $surat->sifat,
                            'tujuan_unit_id' => $subUnitId,
                            'tujuan' => 'Yth. '.$subUnitJabatan,
                            'lampiran' => $surat->lampiran,
                            'perihal' => $surat->perihal,
                            'isi_surat' => $surat->isi_surat,
                            'tembusan' => $surat->tembusan,
                            'tembusan_unit_ids' => $surat->tembusan_unit_ids,
                            'tembusan_jabatan_ids' => $surat->tembusan_jabatan_ids,
                            'tanggal_draft' => $surat->tanggal_draft,
                            'file_draft' => $surat->file_draft,
                            'file_final' => $surat->file_final,
                            'status_surat' => 'terkirim',
                            'status_penerimaan' => 'terkirim',
                            'dibuat_oleh' => $surat->dibuat_oleh,
                            'penandatangan_user_id' => $surat->penandatangan_user_id,
                            'wakil_rektor_user_id' => $surat->wakil_rektor_user_id,
                            'parent_surat_keluar_id' => $surat->id_surat_keluar,
                        ]);

                        // Kaitkan dengan nomor_surat yang sama
                        NomorSurat::create([
                            'id_surat_keluar' => $suratTurunan->id_surat_keluar,
                            'nomor_surat' => $nomorSurat,
                            'tanggal_nomor' => now()->toDateString(),
                            'tahun' => (int) date('Y'),
                            'id_unit' => $surat->id_unit,
                            'id_jenis_surat' => $surat->jenis_surat_id,
                            'kategori_id' => $surat->kategori_id,
                        ]);

                        // Duplikasi riwayat persetujuan agar jejak tanda tangan & paraf identik
                        foreach ($surat->persetujuan as $pInduk) {
                            AccSuratKeluar::create([
                                'id_surat_keluar' => $suratTurunan->id_surat_keluar,
                                'tahap_ke' => $pInduk->tahap_ke,
                                'disetujui_oleh' => $pInduk->disetujui_oleh,
                                'user_id_tujuan' => $pInduk->user_id_tujuan,
                                'nama_tahap' => $pInduk->nama_tahap,
                                'tipe_tahap' => $pInduk->tipe_tahap,
                                'is_paralel' => $pInduk->is_paralel,
                                'grup_tahap' => $pInduk->grup_tahap,
                                'revisi_ke' => $pInduk->revisi_ke,
                                'status' => 'disetujui',
                                'tanggal' => $pInduk->tanggal ?: now(),
                            ]);
                        }

                        // Duplikasi berkas lampiran ke surat turunan
                        foreach ($surat->berkasLampiran as $bL) {
                            LampiranSuratKeluar::create([
                                'id_surat_keluar' => $suratTurunan->id_surat_keluar,
                                'nama_file' => $bL->nama_file,
                                'nama_asli' => $bL->nama_asli,
                                'mime_type' => $bL->mime_type,
                                'ukuran_file' => $bL->ukuran_file,
                                'created_at' => now(),
                            ]);
                        }

                        // Buat SuratMasuk di unit penerima ini
                        $subSuratMasuk = SuratMasuk::create([
                            'no_surat_asal' => $nomorSurat,
                            'tanggal_surat' => $surat->tanggal_draft ?: now()->toDateString(),
                            'tanggal_terima' => now()->toDateString(),
                            'asal_surat' => $asalUnitNama,
                            'perihal' => $surat->perihal,
                            'kategori_id' => $surat->kategori_id,
                            'jenis_surat_id' => $surat->jenis_surat_id,
                            'id_unit' => $subUnitId,
                            'file_surat' => $fileMasuk,
                            'keterangan' => 'Surat masuk otomatis dari Surat Keluar: '.$nomorSurat."\nIsi: ".$surat->isi_surat,
                            'status_arsip' => 'belum_ditinjau',
                            'dicatat_oleh' => $user->id_user,
                        ]);

                        // Notifikasi ke staf TU dan pimpinan unit ini
                        $subPenerima = User::where('id_unit', $subUnitId)
                            ->where('status', 'aktif')
                            ->whereHas('role', function ($r) {
                                $r->whereIn('nama_role', ['staff_tu', 'pimpinan']);
                            })
                            ->get();
                        foreach ($subPenerima as $sp) {
                            Notifikasi::create([
                                'user_id' => $sp->id_user,
                                'sender_id' => $user->id_user,
                                'judul' => 'Surat Masuk Baru',
                                'pesan' => "Surat dinas baru diterima dari {$asalUnitNama}: '{$surat->perihal}'.",
                                'url' => route('surat-masuk.show', $subSuratMasuk->id_surat_masuk),
                                'tipe' => 'info',
                                'is_read' => false,
                            ]);
                        }
                    }

                    // Kirim Tembusan ke pimpinan jabatan atasan yang dipilih jika ada tembusan_jabatan_ids
                    if (! empty($surat->tembusan_jabatan_ids) && is_array($surat->tembusan_jabatan_ids)) {
                        $targetPejabat = User::whereIn('id_user', $surat->tembusan_jabatan_ids)
                            ->where('status', 'aktif')
                            ->get();

                        foreach ($targetPejabat as $pejabat) {
                            $suratTembusan = SuratMasuk::create([
                                'no_surat_asal' => $nomorSurat,
                                'tanggal_surat' => $surat->tanggal_draft ?: now()->toDateString(),
                                'tanggal_terima' => now()->toDateString(),
                                'asal_surat' => $asalUnitNama,
                                'perihal' => '[Tembusan] '.$surat->perihal,
                                'kategori_id' => $surat->kategori_id,
                                'jenis_surat_id' => $surat->jenis_surat_id,
                                'id_unit' => $pejabat->id_unit ?: 1,
                                'file_surat' => $fileMasuk,
                                'is_tembusan' => true,
                                'surat_keluar_id' => $surat->id_surat_keluar,
                                'sudah_diteruskan_ke_pimpinan' => true,
                                'diteruskan_ke_user_id' => $pejabat->id_user,
                                'diteruskan_oleh' => $user->id_user,
                                'diteruskan_pada' => now(),
                                'keterangan' => 'Tembusan surat keluar untuk Yth. '.$pejabat->nama_jabatan.': '.$nomorSurat."\n(Bersifat informasi, tidak memerlukan tindak lanjut)",
                                'status_arsip' => 'belum_ditinjau',
                                'dicatat_oleh' => $user->id_user,
                            ]);

                            // Notifikasi langsung ke pejabat pimpinan yang menerima tembusan
                            Notifikasi::create([
                                'user_id' => $pejabat->id_user,
                                'sender_id' => $user->id_user,
                                'judul' => 'Surat Tembusan Masuk',
                                'pesan' => "Tembusan surat dinas diterima dari {$asalUnitNama}: '{$surat->perihal}' (hanya informasi).",
                                'url' => route('surat-masuk.show', $suratTembusan->id_surat_masuk),
                                'tipe' => 'info',
                                'is_read' => false,
                            ]);

                            // Berikan juga notifikasi ke staf TU unit pejabat tersebut agar terarsip
                            $tuPejabat = User::where('id_unit', $pejabat->id_unit)
                                ->where('status', 'aktif')
                                ->whereHas('role', function ($r) {
                                    $r->whereIn('nama_role', ['staff_tu']);
                                })
                                ->get();
                            foreach ($tuPejabat as $tuP) {
                                Notifikasi::create([
                                    'user_id' => $tuP->id_user,
                                    'sender_id' => $user->id_user,
                                    'judul' => 'Surat Tembusan Masuk',
                                    'pesan' => "Tembusan surat dinas untuk {$pejabat->nama_jabatan} diterima dari {$asalUnitNama}: '{$surat->perihal}'.",
                                    'url' => route('surat-masuk.show', $suratTembusan->id_surat_masuk),
                                    'tipe' => 'info',
                                    'is_read' => false,
                                ]);
                            }
                        }
                    } elseif (! empty($surat->tembusan_unit_ids) && is_array($surat->tembusan_unit_ids)) {
                        // Fallback jika surat lama memakai tembusan_unit_ids
                        foreach ($surat->tembusan_unit_ids as $tmbUnitId) {
                            // Jangan kirim duplikat jika unit tujuan utama sama dengan unit tembusan
                            if ((int) $tmbUnitId === (int) $surat->tujuan_unit_id) {
                                continue;
                            }

                            $suratTembusan = SuratMasuk::create([
                                'no_surat_asal' => $nomorSurat,
                                'tanggal_surat' => $surat->tanggal_draft ?: now()->toDateString(),
                                'tanggal_terima' => now()->toDateString(),
                                'asal_surat' => $asalUnitNama,
                                'perihal' => '[Tembusan] '.$surat->perihal,
                                'kategori_id' => $surat->kategori_id,
                                'jenis_surat_id' => $surat->jenis_surat_id,
                                'id_unit' => $tmbUnitId,
                                'file_surat' => $fileMasuk,
                                'is_tembusan' => true,
                                'surat_keluar_id' => $surat->id_surat_keluar,
                                'keterangan' => 'Tembusan surat keluar: '.$nomorSurat."\n(Bersifat informasi, tidak memerlukan tindak lanjut)",
                                'status_arsip' => 'belum_ditinjau',
                                'dicatat_oleh' => $user->id_user,
                            ]);

                            $penerimaTembusan = User::where('id_unit', $tmbUnitId)
                                ->where('status', 'aktif')
                                ->whereHas('role', function ($r) {
                                    $r->whereIn('nama_role', ['staff_tu', 'pimpinan']);
                                })
                                ->get();

                            foreach ($penerimaTembusan as $pt) {
                                Notifikasi::create([
                                    'user_id' => $pt->id_user,
                                    'sender_id' => $user->id_user,
                                    'judul' => 'Surat Tembusan Masuk',
                                    'pesan' => "Tembusan surat dinas diterima dari {$asalUnitNama}: '{$surat->perihal}' (hanya informasi).",
                                    'url' => route('surat-masuk.show', $suratTembusan->id_surat_masuk),
                                    'tipe' => 'info',
                                    'is_read' => false,
                                ]);
                            }
                        }
                    }

                    $surat->update([
                        'status_surat' => 'terkirim',
                        'status_penerimaan' => 'terkirim',
                    ]);

                    return redirect()->route('persetujuan.index')->with('success', "Surat telah disetujui penuh! Nomor surat diterbitkan: {$nomorSurat}, dan surat telah otomatis masuk ke Surat Masuk unit tujuan.");
                }

                $surat->update([
                    'status_surat' => 'disetujui',
                ]);

                return redirect()->route('persetujuan.index')->with('success', "Surat telah disetujui penuh pada tahap final! Nomor surat otomatis diterbitkan: {$nomorSurat}");
            }

            // Masih ada tahap yang menunggu
            // Jika tahap paralel di tahap ini masih ada yang belum paraf, tunggu yang lain
            if ($sisaDiTahapIni > 0) {
                return redirect()->route('persetujuan.index')->with('success', 'Paraf Anda berhasil dicatat. Menunggu paraf koordinasi lainnya pada tahap ini sebelum diteruskan ke penandatangan.');
            }

            // Jika tahap saat ini sudah selesai seluruhnya, tahap berikutnya sekarang aktif!
            // Berikan notifikasi in-app dan kirim email ke pejabat di tahap berikutnya
            $nextTahapKe = $surat->persetujuan()->where('status', 'menunggu')->min('tahap_ke');
            if ($nextTahapKe) {
                $nextTahapList = $surat->persetujuan()->where('status', 'menunggu')->where('tahap_ke', $nextTahapKe)->get();
                foreach ($nextTahapList as $nt) {
                    if ($nt->user_id_tujuan) {
                        $pejabatTujuan = User::find($nt->user_id_tujuan);
                        if ($pejabatTujuan) {
                            Notifikasi::create([
                                'user_id' => $pejabatTujuan->id_user,
                                'sender_id' => $user->id_user,
                                'judul' => 'Permohonan '.($nt->tipe_tahap === 'tanda_tangan' ? 'Tanda Tangan' : 'Paraf').' Surat Keluar',
                                'pesan' => "Surat keluar '{$surat->perihal}' menunggu giliran {$nt->nama_tahap} dari Anda.",
                                'url' => route('persetujuan.show', $nt->id_acc),
                                'tipe' => 'info',
                                'is_read' => false,
                            ]);
                        }
                    }
                }
            }

            // Kirim email ke pimpinan tahap selanjutnya
            $this->kirimEmailTahapBerikutnya($surat->fresh(['persetujuan', 'unit']));

            return redirect()->route('persetujuan.index')->with('success', "Tahap ke-{$tahapAktif->tahap_ke} ({$tahapAktif->nama_tahap}) berhasil disetujui. Surat diteruskan ke tahap berikutnya.");
        });
    }

    /**
     * Kirim notifikasi email permohonan ACC ke pimpinan pada tahap berikutnya yang menunggu.
     */
    private function kirimEmailTahapBerikutnya(SuratKeluar $surat): void
    {
        try {
            $minTahapKe = $surat->persetujuan()
                ->where('status', 'menunggu')
                ->min('tahap_ke');

            if (! $minTahapKe) {
                return;
            }

            $nextAccList = $surat->persetujuan()
                ->where('status', 'menunggu')
                ->where('tahap_ke', $minTahapKe)
                ->get();

            foreach ($nextAccList as $nextAcc) {
                $pimpinan = null;
                if ($nextAcc->user_id_tujuan) {
                    $pimpinan = User::find($nextAcc->user_id_tujuan);
                } elseif ($nextAcc->disetujui_oleh) {
                    $pimpinan = User::find($nextAcc->disetujui_oleh);
                }

                if (! $pimpinan && $surat->id_unit) {
                    $pimpinan = User::where('id_unit', $surat->id_unit)
                        ->where('id_role', 4)
                        ->first();
                }

                if ($pimpinan && $pimpinan->email) {
                    Mail::to($pimpinan->email)->send(new PermohonanAccSuratMail($surat, $pimpinan, $nextAcc));
                }
            }
        } catch (\Throwable $e) {
            Log::error('Gagal mengirim email permohonan ACC tahap berikutnya: '.$e->getMessage());
        }
    }
}
