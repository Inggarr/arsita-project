<?php

namespace App\Http\Controllers;

use App\Mail\DisposisiMasukMail;
use App\Models\ArsipDisposisi;
use App\Models\Disposisi;
use App\Models\DisposisiTujuan;
use App\Models\Notifikasi;
use App\Models\PengaturanSurat;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Models\SuratMasukBaca;
use App\Models\TindakLanjut;
use App\Models\Unit;
use App\Models\User;
use App\Services\ArsitaService;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class DisposisiController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        if ($user->isAdminRektorat()) {
            return redirect()->route('admin.pantau.disposisi');
        }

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

        $archivedDtIds = ArsipDisposisi::where('id_user', $user->id_user)
            ->where('asal_arsip', 'disposisi_masuk')
            ->pluck('id_disposisi_tujuan')
            ->filter();

        $disposisiMasuk = DisposisiTujuan::with(['disposisi.suratMasuk', 'disposisi.pengirim', 'tindakLanjut', 'suratMasukUnit'])
            ->whereNotIn('id_disposisi_tujuan', $archivedDtIds)
            ->where('status', '!=', 'diarsipkan')
            ->where(function ($q) use ($user, $unitPunyaStaffTu) {
                // Disposisi individu langsung ke user
                $q->where('ke_user_id', $user->id_user);

                // Disposisi yang ditujukan ke UNIT user
                if ($user->id_unit) {
                    if ($user->isStaffTu()) {
                        // Staff TU: hanya melihat disposisi unit yang BELUM diteruskan ke pimpinan.
                        // Begitu diteruskan, surat berpindah ke Disposisi Keluar milik TU.
                        $q->orWhere(function ($sub) use ($user) {
                            $sub->where('tujuan_tipe', 'unit')
                                ->where('ke_unit_id', $user->id_unit)
                                ->whereHas('suratMasukUnit', function ($sm) use ($user) {
                                    $sm->where('id_unit', $user->id_unit)
                                        ->where('sudah_diteruskan_ke_pimpinan', false);
                                });
                        });
                    } elseif ($user->isPimpinan() && $unitPunyaStaffTu) {
                        // Pimpinan di unit ber-TU hanya melihat disposisi unit jika surat masuknya
                        // di unit ini SUDAH DITERUSKAN oleh staff TU kepada pimpinan ini,
                        // DAN belum didisposisikan lebih lanjut oleh pimpinan ini (jika sudah, pindah ke Disposisi Keluar).
                        $q->orWhere(function ($sub) use ($user) {
                            $sub->where('tujuan_tipe', 'unit')
                                ->where('ke_unit_id', $user->id_unit)
                                ->whereHas('suratMasukUnit', function ($sm) use ($user) {
                                    $sm->where('id_unit', $user->id_unit)
                                        ->where('sudah_diteruskan_ke_pimpinan', true)
                                        ->where(function ($filterPim) use ($user) {
                                            $filterPim->whereNull('diteruskan_ke_user_id')
                                                ->orWhere('diteruskan_ke_user_id', $user->id_user);
                                        })
                                        ->whereDoesntHave('disposisi', function ($disp) use ($user) {
                                            $disp->where('dari_user_id', $user->id_user);
                                        });
                                });
                        });
                    } elseif ($user->isPimpinan() && ! $unitPunyaStaffTu) {
                        // Pimpinan di unit tanpa TU: langsung melihatnya, kecuali sudah didisposisikan keluar
                        $q->orWhere(function ($sub) use ($user) {
                            $sub->where('tujuan_tipe', 'unit')
                                ->where('ke_unit_id', $user->id_unit)
                                ->whereHas('suratMasukUnit', function ($sm) use ($user) {
                                    $sm->where('id_unit', $user->id_unit)
                                        ->whereDoesntHave('disposisi', function ($disp) use ($user) {
                                            $disp->where('dari_user_id', $user->id_user);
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

        $archivedDispIds = ArsipDisposisi::where('id_user', $user->id_user)
            ->where('asal_arsip', 'disposisi_keluar')
            ->pluck('id_disposisi')
            ->filter();

        // Disposisi Keluar:
        // 1. Bagi Pimpinan: seluruh disposisi yang pernah diterbitkan oleh pimpinan ini
        // 2. Bagi Staff TU: disposisi unit yang pernah diterima dan SUDAH DITERUSKAN oleh TU ke pimpinan,
        //    serta disposisi yang dicatat/diterbitkan atas nama unitnya.
        if ($user->isStaffTu() && $user->id_unit) {
            // Ambil id disposisi asal dari surat masuk unit yang sudah diteruskan
            $asalDisposisiTujuanIds = SuratMasuk::where('id_unit', $user->id_unit)
                ->whereNotNull('asal_disposisi_id')
                ->where('sudah_diteruskan_ke_pimpinan', true)
                ->pluck('asal_disposisi_id')
                ->filter();

            $disposisiIdsDariTujuan = DisposisiTujuan::whereIn('id_disposisi_tujuan', $asalDisposisiTujuanIds)
                ->pluck('id_disposisi')
                ->filter();

            $riwayatKirim = Disposisi::with(['suratMasuk', 'tujuan.penerimaUser', 'tujuan.penerimaUnit'])
                ->whereNotIn('id_disposisi', $archivedDispIds)
                ->where(function ($q) use ($user, $disposisiIdsDariTujuan) {
                    $q->where('dari_user_id', $user->id_user)
                        ->orWhereIn('id_disposisi', $disposisiIdsDariTujuan);
                })
                ->latest('id_disposisi')
                ->paginate(10);
        } else {
            // Bagi Pimpinan atau role lainnya: disposisi yang diterbitkan oleh user ini
            $riwayatKirim = Disposisi::with(['suratMasuk', 'tujuan.penerimaUser', 'tujuan.penerimaUnit'])
                ->whereNotIn('id_disposisi', $archivedDispIds)
                ->where('dari_user_id', $user->id_user)
                ->latest('id_disposisi')
                ->paginate(10);
        }

        return view('disposisi.riwayat', compact('riwayatKirim'));
    }

    public function create($surat_masuk_id)
    {
        $user = Auth::user();
        if ($user->isAdminRektorat()) {
            abort(403, 'Akses ditolak.');
        }
        $surat = SuratMasuk::findOrFail($surat_masuk_id);
        $this->authorize('disposisi', $surat);

        // Validasi: Surat tembusan bersifat informasi dan tidak dapat didisposisikan
        if ($surat->is_tembusan) {
            abort(403, 'Surat tembusan hanya untuk diketahui dan tidak dapat didisposisikan.');
        }

        // Validasi idempoten: User tidak dapat mendisposisikan surat yang sudah pernah didisposisikannya
        $sudahDidisposisikan = Disposisi::where('id_surat_masuk', $surat->id_surat_masuk)
            ->where('dari_user_id', $user->id_user)
            ->exists();
        if ($sudahDidisposisikan) {
            return redirect()->route('disposisi.riwayat')
                ->with('info', 'Anda sudah mendisposisikan naskah surat ini sebelumnya.');
        }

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

        $allUnits = Unit::orderBy('nama_unit', 'asc')->get();

        return view('disposisi.create', compact('surat', 'unitList', 'userList', 'catatanAlur', 'levelPengirim', 'disposisiAsal', 'matchedUnitIds', 'allUnits'));
    }

    public function store(Request $request)
    {
        if (Auth::user()->isAdminRektorat()) {
            abort(403, 'Akses ditolak.');
        }

        // Aturan: Disposisi tidak boleh memiliki tembusan (tembusan hanya berlaku untuk surat keluar)
        if ($request->has('tembusan_unit_ids') || $request->has('tembusan')) {
            abort(403, 'Disposisi tidak boleh memiliki tembusan. Tembusan hanya berlaku untuk surat keluar.');
        }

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
        $this->authorize('disposisi', $suratAsal);

        // Validasi: Surat tembusan bersifat informasi dan tidak dapat didisposisikan
        if ($suratAsal->is_tembusan) {
            abort(403, 'Surat tembusan hanya untuk diketahui dan tidak dapat didisposisikan.');
        }

        $user = Auth::user();

        // Validasi idempoten backend: User tidak dapat mendisposisikan surat yang sudah pernah didisposisikannya
        $sudahDidisposisikan = Disposisi::where('id_surat_masuk', $suratAsal->id_surat_masuk)
            ->where('dari_user_id', $user->id_user)
            ->exists();
        if ($sudahDidisposisikan) {
            abort(403, 'Akses ditolak. Anda sudah mendisposisikan naskah surat ini sebelumnya.');
        }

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
            'tembusan_unit_ids' => null,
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
                        $r->whereIn('nama_role', ['staff_tu']);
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

        // Otorisasi: hanya penerima (user/unit), pengirim disposisi (termasuk staf TU unit pengirim), atau admin rektorat yang boleh melihat
        $isPenerimaIndividu = $disposisiTujuan->ke_user_id === $user->id_user;
        $isPenerimaUnit = $disposisiTujuan->ke_unit_id && $disposisiTujuan->ke_unit_id === $user->id_unit;
        $isPengirim = $disposisiTujuan->disposisi && (
            $disposisiTujuan->disposisi->dari_user_id === $user->id_user
            || ($user->id_unit && $disposisiTujuan->disposisi->pengirim && $user->id_unit === $disposisiTujuan->disposisi->pengirim->id_unit)
        );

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

    /**
     * Tampilan pratinjau surat asli dari alur disposisi (BACA SAJA)
     * Dapat diakses oleh seluruh pihak yang terlibat dalam rantai alur disposisi.
     */
    public function lihatSurat($id)
    {
        $user = Auth::user();

        // Parameter $id bisa berupa id_disposisi_tujuan atau id_disposisi
        $dt = DisposisiTujuan::with(['disposisi.suratMasuk'])->find($id);
        if ($dt) {
            $disposisi = $dt->disposisi;
        } else {
            $disposisi = Disposisi::with('suratMasuk')->findOrFail($id);
        }

        if (! $disposisi->canViewSuratAsliBy($user)) {
            abort(403, 'Akses ditolak. Anda tidak terlibat dalam rantai alur disposisi surat ini.');
        }

        $suratMasukUtama = $disposisi->getSuratMasukUtama();
        if (! $suratMasukUtama) {
            abort(404, 'Naskah surat asli tidak ditemukan.');
        }

        // Catat pembacaan secara independen untuk user ini sesuai aturan status baca per penerima
        SuratMasukBaca::firstOrCreate(
            [
                'surat_masuk_id' => $suratMasukUtama->id_surat_masuk,
                'user_id' => $user->id_user,
            ],
            [
                'dibaca_pada' => now(),
            ]
        );

        $surat = $suratMasukUtama->load(['unit', 'kategori', 'jenisSurat', 'pencatat']);

        // Data surat keluar asal jika surat ini merupakan surat pengiriman internal
        $skAsal = $surat->suratKeluarAsal;
        if (! $skAsal && $surat->no_surat_asal) {
            $skAsal = SuratKeluar::whereHas('nomorSurat', function ($q) use ($surat) {
                $q->where('nomor_surat', $surat->no_surat_asal);
            })->first();
        }

        $unitPengirim = $skAsal ? $skAsal->unit : null;
        $kop = PengaturanSurat::where('id_unit', $unitPengirim ? $unitPengirim->id_unit : 1)
            ->where('group', 'kop')
            ->pluck('value', 'key');

        return view('disposisi.lihat_surat', compact('surat', 'disposisi', 'dt', 'skAsal', 'unitPengirim', 'kop'));
    }

    public function tindakLanjut(Request $request, $id)
    {
        $user = Auth::user();
        if ($user->isAdminRektorat()) {
            abort(403, 'Akses ditolak.');
        }
        $disposisiTujuan = DisposisiTujuan::findOrFail($id);

        // Otorisasi: hanya penerima (user/unit) atau admin rektorat yang berhak mengisi tindak lanjut
        $isPenerimaIndividu = $disposisiTujuan->ke_user_id === $user->id_user;
        $isPenerimaUnit = $disposisiTujuan->ke_unit_id && $disposisiTujuan->ke_unit_id === $user->id_unit;

        if (! $user->isAdminRektorat() && ! $isPenerimaIndividu && ! $isPenerimaUnit) {
            abort(403, 'Akses ditolak. Anda tidak memiliki kewenangan untuk menindaklanjuti lembar disposisi ini.');
        }

        // Jika user adalah Staff TU di unit penerima disposisi, tugasnya hanya meneruskan ke pimpinan, bukan mengisi laporan tindak lanjut
        if ($user->isStaffTu() && $isPenerimaUnit) {
            return back()->with('error', 'Sebagai Staff TU / Sekretaris, tugas Anda adalah meneruskan disposisi ini ke Pimpinan. Pengisian laporan tindak lanjut dilakukan oleh Pimpinan tujuan akhir.');
        }

        // Jika user adalah Pimpinan perantara (memiliki bawahan/unit yang dapat didisposisikan lebih lanjut, level != prodi),
        // maka kewajibannya adalah mendisposisikan ke unit tujuan, BUKAN membuat laporan tindak lanjut.
        if ($user->isPimpinan() && $user->unit?->level !== 'prodi' && $disposisiTujuan->tujuan_tipe === 'unit') {
            return back()->with('error', 'Sebagai Pimpinan perantara, Anda bertugas mendisposisikan surat ini ke unit bawahan/tujuan terkait. Laporan tindak lanjut hanya dikirim oleh pimpinan unit tujuan akhir.');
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

        DB::transaction(function () use ($disposisiTujuan, $request, $fileName) {
            TindakLanjut::create([
                'id_disposisi_tujuan' => $disposisiTujuan->id_disposisi_tujuan,
                'catatan' => $request->catatan,
                'lampiran' => $fileName,
                'tanggal_update' => now(),
            ]);

            $disposisiTujuan->update(['status' => $request->status]);

            // Sinkronisasi status selesai ke seluruh rantai disposisi jika status laporan adalah 'selesai'
            if ($request->status === 'selesai') {
                // 1. Telusuri ke atas untuk mencari ROOT awal
                $curr = $disposisiTujuan->disposisi;
                while ($curr && $curr->suratMasuk && $curr->suratMasuk->asal_disposisi_id) {
                    $parentDt = DisposisiTujuan::find($curr->suratMasuk->asal_disposisi_id);
                    if ($parentDt && $parentDt->id_disposisi && $parentDt->id_disposisi != $curr->id_disposisi) {
                        $parentDisp = Disposisi::find($parentDt->id_disposisi);
                        if ($parentDisp) {
                            $curr = $parentDisp;
                        } else {
                            break;
                        }
                    } else {
                        break;
                    }
                }
                $rootDisp = $curr;

                // 2. Telusuri seluruh cabang rantai mulai dari rootDisp dan update semua DisposisiTujuan terkait menjadi 'selesai'
                if ($rootDisp) {
                    $allChainDispIds = [];
                    $qDisp = [$rootDisp];
                    while (! empty($qDisp)) {
                        $dItem = array_shift($qDisp);
                        if (in_array($dItem->id_disposisi, $allChainDispIds)) {
                            continue;
                        }
                        $allChainDispIds[] = $dItem->id_disposisi;

                        $dtChildren = DisposisiTujuan::where('id_disposisi', $dItem->id_disposisi)->get();
                        foreach ($dtChildren as $dtChild) {
                            $dtChildSm = SuratMasuk::where('asal_disposisi_id', $dtChild->id_disposisi_tujuan)->first();
                            if ($dtChildSm) {
                                $subDispList = Disposisi::where('id_surat_masuk', $dtChildSm->id_surat_masuk)->get();
                                foreach ($subDispList as $subD) {
                                    $qDisp[] = $subD;
                                }
                            }
                        }
                    }

                    DisposisiTujuan::whereIn('id_disposisi', $allChainDispIds)
                        ->where('status', '!=', 'diarsipkan')
                        ->update(['status' => 'selesai']);
                }
            }
        });

        // Kirim notifikasi laporan tindak lanjut kepada pengaju awal surat
        try {
            $curr = $disposisiTujuan->disposisi;
            while ($curr && $curr->suratMasuk && $curr->suratMasuk->asal_disposisi_id) {
                $parentDt = DisposisiTujuan::find($curr->suratMasuk->asal_disposisi_id);
                if ($parentDt && $parentDt->id_disposisi && $parentDt->id_disposisi != $curr->id_disposisi) {
                    $curr = Disposisi::find($parentDt->id_disposisi);
                } else {
                    break;
                }
            }
            if ($curr && $curr->dari_user_id) {
                $unitPelapor = $user->unit ? $user->unit->nama_unit : 'Unit Tujuan';
                Notifikasi::create([
                    'user_id' => $curr->dari_user_id,
                    'sender_id' => $user->id_user,
                    'judul' => 'Laporan Disposisi Diterima (Selesai)',
                    'pesan' => "Penerima akhir ({$user->name} - {$unitPelapor}) telah mengirimkan laporan tindak lanjut disposisi.",
                    'url' => route('disposisi.lacak', $curr->id_disposisi),
                    'tipe' => 'info',
                    'is_read' => false,
                ]);
            }
        } catch (\Throwable $e) {
            Log::error('Gagal mengirim notifikasi laporan tindak lanjut ke pengaju: '.$e->getMessage());
        }

        // Tandai notifikasi terkait disposisi ini sebagai sudah dibaca (karena sudah ditindaklanjuti)
        Notifikasi::where('url', 'like', '%disposisi/'.$disposisiTujuan->id_disposisi_tujuan.'%')
            ->where('is_read', false)
            ->update(['is_read' => true]);

        return back()->with('success', 'Laporan tindak lanjut disposisi berhasil disimpan.');
    }

    /**
     * Arsipkan tugas disposisi yang telah selesai (arsip per-user/unit)
     */
    public function arsipkan(Request $request, $id)
    {
        $user = Auth::user();
        if ($user->isAdminRektorat()) {
            abort(403, 'Akses ditolak.');
        }
        $asalArsip = $request->input('asal_arsip'); // 'disposisi_masuk' atau 'disposisi_keluar'

        // 1. Cek apakah ini berasal dari Disposisi Masuk (ID adalah id_disposisi_tujuan)
        $dt = DisposisiTujuan::find($id);
        if ($dt && ($asalArsip === 'disposisi_masuk' || ! $asalArsip)) {
            // Validasi hak akses penerima
            $isPenerimaIndividu = $dt->ke_user_id === $user->id_user;
            $isPenerimaUnit = $dt->ke_unit_id && $dt->ke_unit_id === $user->id_unit;
            if (! $user->isAdminRektorat() && ! $isPenerimaIndividu && ! $isPenerimaUnit) {
                abort(403, 'Akses ditolak.');
            }

            // Validasi: HANYA surat berstatus "Selesai" yang boleh diarsipkan!
            if ($dt->status !== 'selesai' && $dt->status !== 'diarsipkan') {
                return back()->with('error', 'Hanya disposisi yang telah berstatus "Selesai" yang dapat diarsipkan.');
            }

            // Simpan catatan arsip per user/unit
            ArsipDisposisi::firstOrCreate([
                'id_user' => $user->id_user,
                'id_disposisi_tujuan' => $dt->id_disposisi_tujuan,
                'asal_arsip' => 'disposisi_masuk',
            ], [
                'id_unit' => $user->id_unit,
                'tanggal_arsip' => now(),
            ]);

            return back()->with('success', 'Disposisi Masuk berhasil diarsipkan dan dipindahkan ke Pusat Arsip.');
        }

        // 2. Cek apakah ini berasal dari Disposisi Keluar (ID adalah id_disposisi)
        $disp = Disposisi::with('tujuan')->find($id);
        if ($disp && ($asalArsip === 'disposisi_keluar' || $disp->dari_user_id === $user->id_user)) {
            // Validasi hak akses pengirim atau TU unit terkait
            $isPengirim = $disp->dari_user_id === $user->id_user;
            $isTuTerkait = $user->isStaffTu() && $user->id_unit && (
                ($disp->pengirim && $disp->pengirim->id_unit === $user->id_unit) ||
                SuratMasuk::where('id_unit', $user->id_unit)->where('id_surat_masuk', $disp->id_surat_masuk)->exists()
            );

            if (! $user->isAdminRektorat() && ! $isPengirim && ! $isTuTerkait) {
                abort(403, 'Akses ditolak.');
            }

            // Validasi: Seluruh tujuan pada disposisi ini harus sudah berstatus "selesai"!
            $semuaTujuanSelesai = $disp->tujuan->every(function ($t) {
                return in_array($t->status, ['selesai', 'diarsipkan']);
            });

            if (! $semuaTujuanSelesai) {
                return back()->with('error', 'Disposisi Keluar belum dapat diarsipkan karena instruksi tindak lanjut belum selesai dituntaskan.');
            }

            // Simpan catatan arsip per user/unit
            ArsipDisposisi::firstOrCreate([
                'id_user' => $user->id_user,
                'id_disposisi' => $disp->id_disposisi,
                'asal_arsip' => 'disposisi_keluar',
            ], [
                'id_unit' => $user->id_unit,
                'tanggal_arsip' => now(),
            ]);

            return back()->with('success', 'Disposisi Keluar berhasil diarsipkan dan dipindahkan ke Pusat Arsip.');
        }

        return back()->with('error', 'Data disposisi tidak ditemukan.');
    }

    /**
     * Kembalikan disposisi dari Arsip ke lokasi asalnya
     */
    public function kembalikanArsip(Request $request, $id)
    {
        $user = Auth::user();
        if ($user->isAdminRektorat()) {
            abort(403, 'Akses ditolak.');
        }
        $asalArsip = $request->input('asal_arsip'); // 'disposisi_masuk' atau 'disposisi_keluar'

        $query = ArsipDisposisi::where('id_user', $user->id_user);

        if ($asalArsip === 'disposisi_masuk') {
            $query->where('id_disposisi_tujuan', $id)->where('asal_arsip', 'disposisi_masuk');
        } elseif ($asalArsip === 'disposisi_keluar') {
            $query->where('id_disposisi', $id)->where('asal_arsip', 'disposisi_keluar');
        } else {
            $query->where(function ($q) use ($id) {
                $q->where('id_disposisi_tujuan', $id)
                    ->orWhere('id_disposisi', $id)
                    ->orWhere('id_arsip_disposisi', $id);
            });
        }

        $arsip = $query->first();
        if ($arsip) {
            $lokasiAsal = $arsip->asal_arsip === 'disposisi_masuk' ? 'Disposisi Masuk' : 'Disposisi Keluar';
            $arsip->delete();

            return back()->with('success', "Disposisi berhasil dikembalikan ke {$lokasiAsal}.");
        }

        return back()->with('error', 'Data arsip disposisi tidak ditemukan.');
    }

    /**
     * Halaman Tracking / Pelacakan Alur Disposisi
     */
    public function lacak($id)
    {
        $user = Auth::user();

        // Parameter $id bisa berupa id_disposisi atau id_disposisi_tujuan
        $disposisi = Disposisi::with(['suratMasuk', 'pengirim.unit'])->find($id);
        if (! $disposisi) {
            $dt = DisposisiTujuan::with(['disposisi.suratMasuk', 'disposisi.pengirim.unit'])->findOrFail($id);
            $disposisi = $dt->disposisi;
        }

        // 1. Telusuri ke atas untuk mencari ROOT / asal awal surat pengajuan
        $curr = $disposisi;
        while ($curr->suratMasuk && $curr->suratMasuk->asal_disposisi_id) {
            $parentDt = DisposisiTujuan::find($curr->suratMasuk->asal_disposisi_id);
            if ($parentDt && $parentDt->id_disposisi && $parentDt->id_disposisi != $curr->id_disposisi) {
                $parentDisp = Disposisi::with(['suratMasuk', 'pengirim.unit'])->find($parentDt->id_disposisi);
                if ($parentDisp) {
                    $curr = $parentDisp;
                } else {
                    break;
                }
            } else {
                break;
            }
        }
        $rootDisposisi = $curr;
        $suratMasukUtama = $rootDisposisi->suratMasuk;

        // 2. Bangun urutan langkah (timeline) secara kronologis dari root
        $steps = [];
        $involvedUserIds = [];
        $involvedUnitIds = [];

        $queue = [$rootDisposisi];
        $visitedDispIds = [];

        while (! empty($queue)) {
            $disp = array_shift($queue);
            if (in_array($disp->id_disposisi, $visitedDispIds)) {
                continue;
            }
            $visitedDispIds[] = $disp->id_disposisi;

            $pengirim = $disp->pengirim;
            if ($pengirim) {
                $involvedUserIds[] = $pengirim->id_user;
                if ($pengirim->id_unit) {
                    $involvedUnitIds[] = $pengirim->id_unit;
                }
            }

            // Langkah: Pimpinan Pengirim Menerbitkan Disposisi
            $steps[] = [
                'type' => 'disposisi_keluar',
                'unit' => $pengirim?->unit?->nama_unit ?? 'Unit Pengirim',
                'role_title' => $pengirim ? ($pengirim->kode_jabatan ?: ($pengirim->role?->nama_role == 'pimpinan' ? 'Pimpinan' : 'Pengirim')) : 'Pimpinan',
                'actor_name' => $pengirim?->nama ?: ($pengirim?->name ?? 'Pimpinan'),
                'action' => 'Menerbitkan Lembar Disposisi',
                'status' => 'Didisposisikan',
                'time' => $disp->tanggal_kirim,
                'notes' => $disp->instruksi.($disp->catatan ? ' — Catatan: '.$disp->catatan : ''),
                'sifat' => $disp->sifat,
                'is_current' => false,
            ];

            // Telusuri tujuan pada disposisi ini
            $tujuans = DisposisiTujuan::with(['penerimaUnit', 'penerimaUser', 'tindakLanjut', 'suratMasukUnit.diteruskanKe', 'suratMasukUnit.pembaca'])
                ->where('id_disposisi', $disp->id_disposisi)
                ->get();

            foreach ($tujuans as $dt) {
                if ($dt->tujuan_tipe === 'individu') {
                    $userTarget = $dt->penerimaUser;
                    if ($userTarget) {
                        $involvedUserIds[] = $userTarget->id_user;
                        if ($userTarget->id_unit) {
                            $involvedUnitIds[] = $userTarget->id_unit;
                        }
                    }
                    $lastTl = $dt->tindakLanjut->first();
                    $statusIndividu = $dt->status === 'selesai' ? 'Selesai ditindaklanjuti' : 'Menunggu laporan';

                    $steps[] = [
                        'type' => 'tujuan_individu',
                        'unit' => $userTarget?->unit?->nama_unit ?? '-',
                        'role_title' => $userTarget ? ($userTarget->kode_jabatan ?: 'Pegawai') : 'Pegawai',
                        'actor_name' => $userTarget?->nama ?: ($userTarget?->name ?? '-'),
                        'action' => 'Penerima Disposisi Tugas Individu',
                        'status' => $statusIndividu,
                        'time' => $lastTl ? $lastTl->tanggal_update : $disp->tanggal_kirim,
                        'notes' => $lastTl ? $lastTl->catatan : 'Menunggu pelaksanaan dan laporan tindak lanjut pegawai yang ditugaskan.',
                        'laporan_detail' => $lastTl ? [
                            'catatan' => $lastTl->catatan,
                            'lampiran' => $lastTl->lampiran,
                            'tanggal' => $lastTl->tanggal_update,
                        ] : null,
                        'is_current' => ($dt->status !== 'selesai'),
                    ];
                } else {
                    // Tujuan UNIT
                    $unitTarget = $dt->penerimaUnit;
                    if ($unitTarget) {
                        $involvedUnitIds[] = $unitTarget->id_unit;
                    }

                    $smUnit = $dt->suratMasukUnit;

                    // Langkah TU Menerima
                    $tuSudahTeruskan = $smUnit ? $smUnit->sudah_diteruskan_ke_pimpinan : false;
                    $steps[] = [
                        'type' => 'tu_terima',
                        'unit' => $unitTarget?->nama_unit ?? '-',
                        'role_title' => 'Staff TU / Sekretaris',
                        'actor_name' => 'Staff TU '.($unitTarget?->nama_unit ?? ''),
                        'action' => 'Menerima Lembar Disposisi Masuk',
                        'status' => 'Diterima (Disposisi Masuk)',
                        'time' => $disp->tanggal_kirim,
                        'notes' => 'Naskah dinas disposisi diterima di garda depan unit.',
                        'is_current' => (! $tuSudahTeruskan && $dt->status !== 'selesai'),
                    ];

                    if ($smUnit && $smUnit->sudah_diteruskan_ke_pimpinan) {
                        $penerimaPim = $smUnit->diteruskanKe;
                        if ($penerimaPim) {
                            $involvedUserIds[] = $penerimaPim->id_user;
                        }

                        // Langkah TU Meneruskan ke Pimpinan
                        $steps[] = [
                            'type' => 'tu_teruskan',
                            'unit' => $unitTarget?->nama_unit ?? '-',
                            'role_title' => 'Staff TU / Sekretaris',
                            'actor_name' => 'Staff TU '.($unitTarget?->nama_unit ?? ''),
                            'action' => 'Meneruskan ke Pimpinan Unit',
                            'status' => 'Diteruskan',
                            'time' => $smUnit->diteruskan_pada ?: $disp->tanggal_kirim,
                            'notes' => 'Surat diteruskan kepada '.($penerimaPim ? ($penerimaPim->nama ?: $penerimaPim->name) : 'Pimpinan Unit'),
                            'is_current' => false,
                        ];

                        // Cek apakah pimpinan unit ini membuat sub-disposisi lanjutan
                        $subDisposisiList = Disposisi::with('suratMasuk')->where('id_surat_masuk', $smUnit->id_surat_masuk)->get();
                        if ($subDisposisiList->isNotEmpty()) {
                            foreach ($subDisposisiList as $sd) {
                                $queue[] = $sd;
                            }
                        } else {
                            // Belum didisposisikan lagi, berarti sedang di pimpinan unit ini (tujuan akhir atau menunggu disposisi)
                            $lastTl = $dt->tindakLanjut->first();
                            $statusPenerimaAkhir = $dt->status === 'selesai' ? 'Selesai ditindaklanjuti' : 'Menunggu laporan';

                            $steps[] = [
                                'type' => 'pimpinan_terima',
                                'unit' => $unitTarget?->nama_unit ?? '-',
                                'role_title' => $penerimaPim ? ($penerimaPim->kode_jabatan ?: 'Pimpinan Unit') : 'Pimpinan Unit',
                                'actor_name' => $penerimaPim ? ($penerimaPim->nama ?: $penerimaPim->name) : 'Pimpinan Unit',
                                'action' => $dt->status === 'selesai' ? 'Menyelesaikan Tindak Lanjut' : 'Menerima Disposisi & Menindaklanjuti',
                                'status' => $statusPenerimaAkhir,
                                'time' => $lastTl ? $lastTl->tanggal_update : ($smUnit->diteruskan_pada ?: $disp->tanggal_kirim),
                                'notes' => $lastTl ? $lastTl->catatan : 'Menunggu laporan hasil tindak lanjut dari pimpinan unit tujuan akhir.',
                                'laporan_detail' => $lastTl ? [
                                    'catatan' => $lastTl->catatan,
                                    'lampiran' => $lastTl->lampiran,
                                    'tanggal' => $lastTl->tanggal_update,
                                ] : null,
                                'is_current' => ($dt->status !== 'selesai'),
                            ];
                        }
                    }
                }
            }
        }

        // 3. Hak Akses Otorisasi Tracking:
        // Menggunakan method canBeTrackedBy terpusat
        if (! $disposisi->canBeTrackedBy($user)) {
            abort(403, 'Akses ditolak. Pelacakan alur disposisi hanya dapat diakses oleh pimpinan pengaju dan staf TU dari unit kerja pengaju awal.');
        }

        // 4. Hitung Posisi Terkini & Durasi
        // Cari langkah terakhir yang aktif (is_current = true), jika semua selesai ambil langkah terakhir
        $currentStep = collect($steps)->firstWhere('is_current', true) ?: end($steps);
        $waktuAwalPosisi = $currentStep ? Carbon::parse($currentStep['time']) : now();
        $durasiPosisi = $waktuAwalPosisi->diffForHumans(now(), [
            'parts' => 2,
            'syntax' => CarbonInterface::DIFF_ABSOLUTE,
        ]);

        $isChainCompleted = collect($steps)->every(function ($s) {
            return in_array($s['status'], ['Selesai ditindaklanjuti', 'Didisposisikan', 'Diteruskan']);
        }) && ($currentStep['status'] === 'Selesai ditindaklanjuti');

        return view('disposisi.lacak', compact(
            'disposisi',
            'rootDisposisi',
            'suratMasukUtama',
            'steps',
            'currentStep',
            'durasiPosisi',
            'isChainCompleted'
        ));
    }
}
