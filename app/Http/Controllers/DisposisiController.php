<?php

namespace App\Http\Controllers;

use App\Mail\DisposisiMasukMail;
use App\Models\Disposisi;
use App\Models\DisposisiTujuan;
use App\Models\Notifikasi;
use App\Models\SuratMasuk;
use App\Models\TindakLanjut;
use App\Models\Unit;
use App\Models\User;
use App\Services\ArsitaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class DisposisiController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();

        // Disposisi masuk:
        // 1. Disposisi individu (ke_user_id = user ini)
        // 2. Disposisi unit (ke_unit_id = unit user):
        //    - Jika user adalah staff_tu: menerima disposisi unit sebagai garda depan
        //    - Jika user adalah pimpinan:
        //      * Jika unit punya staff_tu, pimpinan hanya melihat disposisi unit setelah
        //        surat masuk terkait diteruskan oleh staff_tu kepadanya
        //      * Jika unit tidak punya staff_tu, pimpinan langsung melihatnya
        $unitPunyaStaffTu = $user->id_unit
            ? User::where('id_unit', $user->id_unit)->where('id_role', 3)->exists()
            : false;

        $disposisiMasuk = DisposisiTujuan::with(['disposisi.suratMasuk', 'disposisi.pengirim', 'tindakLanjut', 'suratMasukUnit'])
            ->where('status', '!=', 'diarsipkan')
            ->where(function ($q) use ($user, $unitPunyaStaffTu) {
                // Disposisi individu langsung ke user
                $q->where('ke_user_id', $user->id_user);

                // Disposisi yang ditujukan ke UNIT user
                if ($user->id_unit) {
                    if ($user->isStaffTu() || ! $unitPunyaStaffTu) {
                        // Staff TU (atau pimpinan di unit tanpa TU) langsung melihat disposisi unit
                        $q->orWhere(function ($sub) use ($user) {
                            $sub->where('tujuan_tipe', 'unit')->where('ke_unit_id', $user->id_unit);
                        });
                    } elseif ($user->isPimpinan() && $unitPunyaStaffTu) {
                        // Pimpinan di unit ber-TU hanya melihat disposisi unit jika surat masuknya
                        // di unit ini SUDAH DITERUSKAN oleh staff TU kepada pimpinan ini
                        $q->orWhere(function ($sub) use ($user) {
                            $sub->where('tujuan_tipe', 'unit')
                                ->where('ke_unit_id', $user->id_unit)
                                ->whereHas('suratMasukUnit', function ($sm) use ($user) {
                                    $sm->where('id_unit', $user->id_unit)
                                        ->where('sudah_diteruskan_ke_pimpinan', true)
                                        ->where(function ($filterPim) use ($user) {
                                            $filterPim->whereNull('diteruskan_ke_user_id')
                                                ->orWhere('diteruskan_ke_user_id', $user->id_user);
                                        });
                                });
                        });
                    } else {
                        // Admin atau role lainnya
                        $q->orWhere(function ($sub) use ($user) {
                            $sub->where('tujuan_tipe', 'unit')->where('ke_unit_id', $user->id_unit);
                        });
                    }
                }
            })
            ->latest('id_disposisi_tujuan')
            ->paginate(10);

        return view('disposisi.index', compact('disposisiMasuk'));
    }

    public function riwayat()
    {
        $user = Auth::user();

        // Riwayat disposisi yang dikirimkan oleh user
        $riwayatKirim = Disposisi::with(['suratMasuk', 'tujuan.penerimaUser', 'tujuan.penerimaUnit'])
            ->where('dari_user_id', $user->id_user)
            ->latest('id_disposisi')
            ->paginate(10);

        return view('disposisi.riwayat', compact('riwayatKirim'));
    }

    public function create($surat_masuk_id)
    {
        $surat = SuratMasuk::findOrFail($surat_masuk_id);
        $user = Auth::user();

        // Validasi: Surat masuk harus dibaca terlebih dahulu sebelum didisposisikan
        if ($surat->asal_disposisi_id && ! $surat->dibaca_pada) {
            $surat->update([
                'dibaca_pada' => now(),
                'dibaca_oleh' => $user->id_user,
            ]);
        } elseif (! $surat->dibaca_pada) {
            return redirect()->route('surat-masuk.show', $surat->id_surat_masuk)
                ->with('warning', 'Harap buka dan baca naskah surat masuk terlebih dahulu sebelum membuat lembar disposisi.');
        }

        // Jika surat masuk merupakan hasil disposisi unit lain ke tingkat Program Studi (level unit prodi),
        // surat tersebut merupakan ujung alur tugas (final destination) yang harus ditindaklanjuti,
        // dan tidak dapat didisposisikan lagi ke unit lain.
        if ($surat->asal_disposisi_id && $user->unit?->level === 'prodi') {
            return redirect()->route('disposisi.index')
                ->with('info', 'Surat masuk ini merupakan instruksi disposisi dari atasan ke Program Studi. Surat ini untuk ditindaklanjuti langsung dan tidak dapat didisposisikan ke unit lain.');
        }

        // Ambil tujuan valid sesuai prinsip hierarki jabatan & unit
        $tujuanData = ArsitaService::getTujuanDisposisiValid($user);
        $unitList = $tujuanData['units'];
        $userList = $tujuanData['users'];
        $catatanAlur = $tujuanData['catatan_alur'];
        $levelPengirim = $tujuanData['level_pengirim'];

        // Jika surat masuk berasal dari disposisi/pengajuan unit sebelumnya (misal prodi mengajukan ke fakultas untuk disposisi ke prodi lain)
        $disposisiAsal = null;
        $matchedUnitIds = [];
        if ($surat->asal_disposisi_id) {
            $dtAsal = DisposisiTujuan::with(['disposisi.pengirim.unit'])->find($surat->asal_disposisi_id);
            if ($dtAsal && $dtAsal->disposisi) {
                $disposisiAsal = $dtAsal->disposisi;

                // Deteksi otomatis unit tujuan jika nama prodi/unit tertulis di instruksi atau catatan
                $teksPencarian = strtolower(($disposisiAsal->instruksi ?? '').' '.($disposisiAsal->catatan ?? ''));
                foreach ($unitList as $u) {
                    $namaClean = strtolower(str_replace(['prodi', 'program studi', '(s1)', '(s2)', '(s3)', 'fakultas', 'bagian', 'unit'], '', $u->nama_unit));
                    $keywords = array_filter(array_map('trim', explode(' ', $namaClean)));
                    foreach ($keywords as $kw) {
                        if (strlen($kw) >= 4 && str_contains($teksPencarian, $kw)) {
                            $matchedUnitIds[] = $u->id_unit;
                            break;
                        }
                    }
                }
                $matchedUnitIds = array_unique($matchedUnitIds);
            }
        }

        return view('disposisi.create', compact('surat', 'unitList', 'userList', 'catatanAlur', 'levelPengirim', 'disposisiAsal', 'matchedUnitIds'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'id_surat_masuk' => 'required|exists:surat_masuk,id_surat_masuk',
            'instruksi' => 'required|string',
            'sifat' => 'required|in:biasa,segera,sangat_segera',
            'tenggat_waktu' => 'nullable|date',
            'catatan' => 'nullable|string',
            'tujuan_tipe' => 'required|in:individu,unit',
            'ke_user_ids' => 'nullable|required_if:tujuan_tipe,individu|array|min:1',
            'ke_user_ids.*' => 'exists:users,id_user',
            'ke_user_id' => 'nullable|exists:users,id_user',
            'ke_unit_ids' => 'nullable|required_if:tujuan_tipe,unit|array|min:1',
            'ke_unit_ids.*' => 'exists:units,id_unit',
            'ke_unit_id' => 'nullable|exists:units,id_unit',
        ]);

        $suratAsal = SuratMasuk::findOrFail($request->id_surat_masuk);
        if (! $suratAsal->dibaca_pada) {
            return redirect()->route('surat-masuk.show', $suratAsal->id_surat_masuk)
                ->with('error', 'Surat masuk belum dibaca. Silakan telaah isi surat terlebih dahulu sebelum mendisposisikan.');
        }

        $user = Auth::user();
        $tujuanData = ArsitaService::getTujuanDisposisiValid($user);

        // Kumpulkan unit target (bisa array ke_unit_ids atau fallback ke_unit_id)
        $targetUnitIds = [];
        if ($request->tujuan_tipe === 'unit') {
            if ($request->has('ke_unit_ids') && is_array($request->ke_unit_ids)) {
                $targetUnitIds = array_map('intval', $request->ke_unit_ids);
            } elseif ($request->filled('ke_unit_id')) {
                $targetUnitIds = [(int) $request->ke_unit_id];
            }

            if (empty($targetUnitIds)) {
                return back()->withInput()->with('error', 'Pilih minimal satu unit tujuan disposisi.');
            }

            // Validasi Hierarki Struktural untuk tiap unit tujuan
            $allowedUnitIds = $tujuanData['units']->pluck('id_unit')->toArray();

            foreach ($targetUnitIds as $targetUnitId) {
                if (! in_array($targetUnitId, $allowedUnitIds, true)) {
                    $targetUnit = Unit::find($targetUnitId);
                    $targetName = $targetUnit ? $targetUnit->nama_unit : 'Unit yang dipilih';

                    return back()->withInput()->with('error', "Unit {$targetName} tidak berada dalam cakupan kewenangan disposisi Anda.");
                }
            }
        }

        // 2. Kumpulkan & validasi user target jika tujuan INDIVIDU
        $targetUserIds = [];
        if ($request->tujuan_tipe === 'individu') {
            if ($request->has('ke_user_ids') && is_array($request->ke_user_ids)) {
                $targetUserIds = array_map('intval', $request->ke_user_ids);
            } elseif ($request->filled('ke_user_id')) {
                $targetUserIds = [(int) $request->ke_user_id];
            }

            if (empty($targetUserIds)) {
                return back()->withInput()->with('error', 'Pilih minimal satu pegawai tujuan disposisi.');
            }

            $allowedUserIds = $tujuanData['users']->pluck('id_user')->toArray();
            foreach ($targetUserIds as $targetUserId) {
                if (! in_array($targetUserId, $allowedUserIds, true)) {
                    return back()->withInput()->with('error', 'Satu atau lebih pegawai yang dipilih berada di luar hierarki kewenangan disposisi unit Anda.');
                }
            }
        }

        $disposisi = Disposisi::create([
            'id_surat_masuk' => $request->id_surat_masuk,
            'dari_user_id' => $user->id_user,
            'instruksi' => $request->instruksi,
            'sifat' => $request->sifat,
            'tenggat_waktu' => $request->tenggat_waktu,
            'catatan' => $request->catatan,
            'tanggal_kirim' => now(),
        ]);

        // Update status surat masuk asal menjadi didisposisikan
        $suratAsal = SuratMasuk::with('unit')->findOrFail($request->id_surat_masuk);
        $suratAsal->update([
            'status_arsip' => 'didisposisikan',
        ]);

        // Jika tujuan INDIVIDU (bisa satu atau lebih pegawai)
        if ($request->tujuan_tipe === 'individu' && ! empty($targetUserIds)) {
            foreach ($targetUserIds as $targetUserId) {
                $disposisiTujuan = DisposisiTujuan::create([
                    'id_disposisi' => $disposisi->id_disposisi,
                    'tujuan_tipe' => 'individu',
                    'ke_user_id' => $targetUserId,
                    'ke_unit_id' => null,
                    'status' => 'belum_diproses',
                ]);

                Notifikasi::create([
                    'user_id' => $targetUserId,
                    'sender_id' => $user->id_user,
                    'judul' => 'Disposisi Surat Masuk Baru',
                    'pesan' => "Anda menerima disposisi baru untuk surat '{$suratAsal->perihal}'. Instruksi: {$request->instruksi}",
                    'url' => route('disposisi.show', $disposisiTujuan->id_disposisi_tujuan),
                    'tipe' => 'info',
                    'is_read' => false,
                ]);

                // Kirim email ke penerima individu
                $penerimaUser = User::find($targetUserId);
                if ($penerimaUser && $penerimaUser->email) {
                    try {
                        Mail::to($penerimaUser->email)->send(new DisposisiMasukMail($suratAsal, $disposisi, $penerimaUser, $disposisiTujuan));
                    } catch (\Throwable $e) {
                        Log::error('Gagal mengirim email disposisi individu: '.$e->getMessage());
                    }
                }
            }
        }

        // Jika tujuan UNIT (bisa satu atau lebih dari satu unit)
        if ($request->tujuan_tipe === 'unit' && ! empty($targetUnitIds)) {
            $unitAsalNama = $suratAsal->unit ? $suratAsal->unit->nama_unit : 'Unit Pengirim';

            foreach ($targetUnitIds as $targetUnitId) {
                $disposisiTujuan = DisposisiTujuan::create([
                    'id_disposisi' => $disposisi->id_disposisi,
                    'tujuan_tipe' => 'unit',
                    'ke_user_id' => null,
                    'ke_unit_id' => $targetUnitId,
                    'status' => 'belum_diproses',
                ]);

                // Buat record surat masuk otomatis di setiap unit tujuan
                $suratMasukUnit = SuratMasuk::create([
                    'no_surat_asal' => $suratAsal->no_surat_asal,
                    'tanggal_surat' => $suratAsal->tanggal_surat,
                    'tanggal_terima' => now()->toDateString(),
                    'asal_surat' => $suratAsal->asal_surat.' (via '.$unitAsalNama.')',
                    'perihal' => $suratAsal->perihal,
                    'kategori_id' => $suratAsal->kategori_id,
                    'jenis_surat_id' => $suratAsal->jenis_surat_id,
                    'id_unit' => $targetUnitId,
                    'file_surat' => $suratAsal->file_surat,
                    'keterangan' => 'Disposisi dari '.$unitAsalNama.'. Instruksi: '.$request->instruksi,
                    'asal_disposisi_id' => $disposisiTujuan->id_disposisi_tujuan,
                    'status_arsip' => 'belum_ditinjau',
                    'dicatat_oleh' => $user->id_user,
                ]);

                // Kirim notifikasi real-time ke garda depan penerima (Staff TU / Admin Unit)
                // Jika unit tidak memiliki Staff TU, kirim langsung ke pimpinan unit
                $penerimaAwal = User::where('id_unit', $targetUnitId)
                    ->where('status', 'aktif')
                    ->whereHas('role', function ($r) {
                        $r->whereIn('nama_role', ['staff_tu', 'admin_unit']);
                    })->get();

                if ($penerimaAwal->isEmpty()) {
                    $penerimaAwal = User::where('id_unit', $targetUnitId)
                        ->where('status', 'aktif')
                        ->whereHas('role', function ($r) {
                            $r->where('nama_role', 'pimpinan');
                        })->get();
                }

                foreach ($penerimaAwal as $pegawai) {
                    $isPimpinanPenerima = $pegawai->isPimpinan();
                    Notifikasi::create([
                        'user_id' => $pegawai->id_user,
                        'sender_id' => $user->id_user,
                        'judul' => 'Disposisi Masuk via '.$unitAsalNama,
                        'pesan' => $isPimpinanPenerima
                            ? "Unit Anda menerima lembar disposisi dari {$unitAsalNama}: '{$suratAsal->perihal}'."
                            : "Unit Anda menerima lembar disposisi dari {$unitAsalNama}: '{$suratAsal->perihal}'. Silakan periksa dan teruskan ke pimpinan.",
                        'url' => route('disposisi.show', $disposisiTujuan->id_disposisi_tujuan),
                        'tipe' => 'info',
                        'is_read' => false,
                    ]);
                }

                // Kirim email hanya ke pimpinan unit tujuan (role 4)
                $pimpinanUnit = User::where('id_unit', $targetUnitId)
                    ->where('id_role', 4)
                    ->first();

                if ($pimpinanUnit && $pimpinanUnit->email) {
                    try {
                        Mail::to($pimpinanUnit->email)->send(new DisposisiMasukMail($suratAsal, $disposisi, $pimpinanUnit, $disposisiTujuan));
                    } catch (\Throwable $e) {
                        Log::error('Gagal mengirim email disposisi unit: '.$e->getMessage());
                    }
                }
            }
        }

        $jumlahUnit = count($targetUnitIds);
        $jumlahUser = count($targetUserIds);
        $pesanSukses = $request->tujuan_tipe === 'unit'
            ? "Disposisi elektronik berhasil dikirim ke {$jumlahUnit} unit tujuan."
            : "Disposisi elektronik berhasil dikirim ke {$jumlahUser} pegawai tujuan.";

        // Jika surat masuk berasal dari disposisi sebelumnya, arahkan kembali ke Disposisi Masuk
        if ($suratAsal->asal_disposisi_id) {
            $dtAsal = DisposisiTujuan::find($suratAsal->asal_disposisi_id);
            if ($dtAsal && $dtAsal->status !== 'selesai') {
                $dtAsal->update(['status' => 'diproses']);
            }

            return redirect()->route('disposisi.index')->with('success', $pesanSukses);
        }

        // Jika surat masuk asal unitnya sama dengan user pengirim, kembali ke detail surat masuk asal
        if ($user->id_unit == $suratAsal->id_unit) {
            return redirect()->route('surat-masuk.show', $request->id_surat_masuk)->with('success', $pesanSukses);
        }

        // Jika disposisi diteruskan dari unit lain (misal fakultas menindaklanjuti disposisi dari prodi),
        // arahkan ke Surat Masuk unit user sendiri atau Disposisi Masuk
        $suratMasukUnitUser = SuratMasuk::where('id_unit', $user->id_unit)
            ->where('no_surat_asal', $suratAsal->no_surat_asal)
            ->first();

        if ($suratMasukUnitUser) {
            return redirect()->route('surat-masuk.show', $suratMasukUnitUser->id_surat_masuk)->with('success', $pesanSukses);
        }

        return redirect()->route('disposisi.index')->with('success', $pesanSukses);
    }

    public function show($id)
    {
        $disposisiTujuan = DisposisiTujuan::with([
            'disposisi.suratMasuk.unit',
            'disposisi.pengirim',
            'tindakLanjut',
            'penerimaUser',
            'penerimaUnit',
        ])->findOrFail($id);

        $user = Auth::user();

        // Otorisasi: hanya penerima (user/unit), pengirim disposisi, atau admin rektorat yang boleh melihat
        $isPenerimaIndividu = $disposisiTujuan->ke_user_id === $user->id_user;
        $isPenerimaUnit = $disposisiTujuan->ke_unit_id && $disposisiTujuan->ke_unit_id === $user->id_unit;
        $isPengirim = $disposisiTujuan->disposisi && $disposisiTujuan->disposisi->dari_user_id === $user->id_user;

        if (! $user->isAdminRektorat() && ! $isPenerimaIndividu && ! $isPenerimaUnit && ! $isPengirim) {
            abort(403, 'Akses ditolak. Lembar disposisi ini bukan ditujukan untuk akun atau unit kerja Anda.');
        }

        // Tandai surat masuk unit ini sebagai sudah dibaca jika dibuka di lembar disposisi
        if ($user->id_unit) {
            $suratMasukUnit = SuratMasuk::where('asal_disposisi_id', $disposisiTujuan->id_disposisi_tujuan)
                ->where('id_unit', $user->id_unit)
                ->first();

            if ($suratMasukUnit && ! $suratMasukUnit->dibaca_pada) {
                $suratMasukUnit->update([
                    'dibaca_pada' => now(),
                    'dibaca_oleh' => $user->id_user,
                ]);
            }
        }

        // Bersihkan notifikasi terkait disposisi ini untuk user yang sedang login
        Notifikasi::where('user_id', $user->id_user)
            ->where('url', 'like', '%disposisi/'.$disposisiTujuan->id_disposisi_tujuan.'%')
            ->where('is_read', false)
            ->update(['is_read' => true]);

        // Ambil daftar pimpinan unit jika user adalah staff TU di unit penerima disposisi ini
        $pimpinanUnit = collect();
        if ($user->isStaffTu() && $isPenerimaUnit) {
            $pimpinanUnit = User::where('id_unit', $user->id_unit)
                ->where('id_role', 4)
                ->where('status', 'aktif')
                ->orderBy('nama', 'asc')
                ->get();
        }

        return view('disposisi.show', compact('disposisiTujuan', 'pimpinanUnit'));
    }

    public function tindakLanjut(Request $request, $id)
    {
        $disposisiTujuan = DisposisiTujuan::findOrFail($id);
        $user = Auth::user();

        // Otorisasi: hanya penerima (user/unit) atau admin rektorat yang berhak mengisi tindak lanjut
        $isPenerimaIndividu = $disposisiTujuan->ke_user_id === $user->id_user;
        $isPenerimaUnit = $disposisiTujuan->ke_unit_id && $disposisiTujuan->ke_unit_id === $user->id_unit;

        if (! $user->isAdminRektorat() && ! $isPenerimaIndividu && ! $isPenerimaUnit) {
            abort(403, 'Akses ditolak. Anda tidak memiliki kewenangan untuk menindaklanjuti lembar disposisi ini.');
        }

        // Jika user adalah Staff TU di unit penerima disposisi, harus teruskan ke pimpinan terlebih dahulu
        if ($user->isStaffTu() && $isPenerimaUnit) {
            $suratMasukUnit = SuratMasuk::where('asal_disposisi_id', $disposisiTujuan->id_disposisi_tujuan)
                ->where('id_unit', $user->id_unit)
                ->first();

            if ($suratMasukUnit && ! $suratMasukUnit->sudah_diteruskan_ke_pimpinan) {
                return back()->with('error', 'Sebagai Staff TU, Anda harus meneruskan surat disposisi ini ke Pimpinan terlebih dahulu sebelum dapat mengirimkan laporan tindak lanjut.');
            }
        }

        $request->validate([
            'catatan' => 'required|string',
            'lampiran' => 'nullable|file|mimes:pdf,jpg,jpeg,png,doc,docx|max:5120',
            'status' => 'required|in:diproses,selesai',
        ]);

        $fileName = null;
        if ($request->hasFile('lampiran')) {
            $file = $request->file('lampiran');
            $extension = $file->extension() ?: 'pdf';
            $fileName = time().'_'.uniqid().'.'.$extension;
            $file->move(public_path('uploads/tindak_lanjut'), $fileName);
        }

        TindakLanjut::create([
            'id_disposisi_tujuan' => $disposisiTujuan->id_disposisi_tujuan,
            'catatan' => $request->catatan,
            'lampiran' => $fileName,
            'tanggal_update' => now(),
        ]);

        $disposisiTujuan->update(['status' => $request->status]);

        // Tandai notifikasi terkait disposisi ini sebagai sudah dibaca (karena sudah ditindaklanjuti)
        Notifikasi::where('url', 'like', '%disposisi/'.$disposisiTujuan->id_disposisi_tujuan.'%')
            ->where('is_read', false)
            ->update(['is_read' => true]);

        return back()->with('success', 'Laporan tindak lanjut disposisi berhasil disimpan.');
    }

    /**
     * Arsipkan tugas disposisi yang telah selesai
     */
    public function arsipkan($id)
    {
        $user = Auth::user();
        $disposisiTujuan = DisposisiTujuan::findOrFail($id);

        $isPenerimaIndividu = $disposisiTujuan->ke_user_id === $user->id_user;
        $isPenerimaUnit = $disposisiTujuan->ke_unit_id && $disposisiTujuan->ke_unit_id === $user->id_unit;

        if (! $user->isAdminRektorat() && ! $isPenerimaIndividu && ! $isPenerimaUnit) {
            abort(403, 'Akses ditolak.');
        }

        $disposisiTujuan->update(['status' => 'diarsipkan']);

        // Jika ada surat masuk di unit penerima dari disposisi ini, ubah juga statusnya menjadi diarsipkan
        SuratMasuk::where('asal_disposisi_id', $disposisiTujuan->id_disposisi_tujuan)
            ->where('id_unit', $user->id_unit)
            ->update(['status_arsip' => 'diarsipkan']);

        Notifikasi::where('url', 'like', '%disposisi/'.$disposisiTujuan->id_disposisi_tujuan.'%')
            ->where('is_read', false)
            ->update(['is_read' => true]);

        return back()->with('success', 'Disposisi berhasil diarsipkan dan dipindahkan ke Pusat Arsip.');
    }
}
