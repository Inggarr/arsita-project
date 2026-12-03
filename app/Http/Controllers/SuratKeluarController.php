<?php

namespace App\Http\Controllers;

use App\Mail\PermohonanAccSuratMail;
use App\Models\AccSuratKeluar;
use App\Models\FormatNomor;
use App\Models\JenisSurat;
use App\Models\KategoriSurat;
use App\Models\LampiranSuratKeluar;
use App\Models\Notifikasi;
use App\Models\PemetaanBidangWr;
use App\Models\PengaturanSurat;
use App\Models\SifatSurat;
use App\Models\SuratKeluar;
use App\Models\Unit;
use App\Models\User;
use App\Services\ArsitaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

class SuratKeluarController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        if ($user->isAdminRektorat()) {
            return redirect()->route('admin.pantau.surat-keluar');
        }
        $query = SuratKeluar::with(['unit', 'kategori', 'jenisSurat', 'pembuat', 'nomorSurat', 'persetujuan']);

        if (! $user->isAdminRektorat()) {
            $query->where(function ($scope) use ($user) {
                if ($user->id_unit) {
                    $scope->where('id_unit', $user->id_unit);
                }
                $scope->orWhere(function ($chain) use ($user) {
                    $chain->whereIn('status_surat', ['disetujui', 'terkirim', 'sudah_dibaca', 'diarsipkan'])
                        ->whereHas('nomorSurat')
                        ->where(function ($p) use ($user) {
                            $p->where('penandatangan_user_id', $user->id_user)
                                ->orWhereHas('persetujuan', function ($acc) use ($user) {
                                    $acc->where('status', 'disetujui')
                                        ->where(function ($u) use ($user) {
                                            $u->where('disetujui_oleh', $user->id_user)
                                                ->orWhere('user_id_tujuan', $user->id_user);
                                        });
                                });
                        });
                });
            });
        }

        if ($request->filled('q')) {
            $q = $request->q;
            $query->where(function ($w) use ($q) {
                $w->where('perihal', 'like', "%{$q}%")
                    ->orWhere('tujuan', 'like', "%{$q}%")
                    ->orWhereHas('nomorSurat', function ($nq) use ($q) {
                        $nq->where('nomor_surat', 'like', "%{$q}%");
                    });
            });
        }

        if ($request->filled('status')) {
            $query->where('status_surat', $request->status);
        } elseif ($request->filled('status_surat')) {
            $query->where('status_surat', $request->status_surat);
        } else {
            // Default: sembunyikan surat keluar yang sudah diarsipkan agar berpindah ke Pusat Arsip
            $query->where('status_surat', '!=', 'diarsipkan');
        }

        if ($request->filled('jenis')) {
            $query->where('jenis_surat_id', $request->jenis);
        }

        if ($request->filled('kategori_id')) {
            $query->where('kategori_id', $request->kategori_id);
        }

        $suratKeluar = $query->latest('id_surat_keluar')->paginate(10)->withQueryString();
        $kategoriList = KategoriSurat::all();
        $jenisList = JenisSurat::orderBy('nama_jenis', 'asc')->get();

        return view('surat_keluar.index', compact('suratKeluar', 'kategoriList', 'jenisList'));
    }

    public function create()
    {
        $user = Auth::user();
        if ($user->isAdminRektorat()) {
            abort(403, 'Akses ditolak.');
        }
        $kategoriList = KategoriSurat::all();
        $jenisList = JenisSurat::all();
        $unitList = Unit::where('status', 'aktif')->orderBy('nama_unit')->get();
        $sifatList = SifatSurat::where('aktif', true)->get();
        $kop = PengaturanSurat::getKop($user->id_unit);
        $format = PengaturanSurat::getFormat($user->id_unit);

        // Data khusus Paraf Berjenjang (Rektorat)
        $idUnitKerja = $user->id_unit ?: 1;
        $isParafAktif = ArsitaService::isParafBerjenjangAktif($idUnitKerja);
        $rektoratLeaders = User::where('id_unit', 1)->where('id_role', 4)->where('status', 'aktif')->orderBy('id_user')->get();
        $wrList = User::where('id_unit', 1)->where('id_role', 4)->where('kode_jabatan', 'like', 'R.%')->where('status', 'aktif')->orderBy('kode_jabatan')->get();
        $rektorUser = User::where('id_unit', 1)->where('kode_jabatan', 'R')->where('status', 'aktif')->first();
        $pemetaanWrList = PemetaanBidangWr::with(['wakilRektor'])->where('id_unit', 1)->get();
        $isFakultas = $user->unit?->level === 'fakultas';
        $fakultasSigners = $isFakultas ? $this->getFakultasSigners($idUnitKerja) : collect();
        $tembusanJabatanList = $isFakultas
            ? $this->getTembusanFakultasValid($idUnitKerja)
            : ArsitaService::getTembusanJabatanAtasanValid($idUnitKerja);

        return view('surat_keluar.create', compact(
            'kategoriList', 'jenisList', 'unitList', 'sifatList', 'user', 'kop', 'format',
            'isParafAktif', 'rektoratLeaders', 'wrList', 'rektorUser', 'pemetaanWrList', 'tembusanJabatanList',
            'isFakultas', 'fakultasSigners'
        ));
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        if ($user->isAdminRektorat()) {
            abort(403, 'Akses ditolak.');
        }
        $defaultUnitId = $user->id_unit ?: 1;

        $request->validate([
            'id_unit' => ['nullable', Rule::exists('units', 'id_unit')->where('status', 'aktif')],
            'tujuan_unit_id' => ['nullable', Rule::exists('units', 'id_unit')->where('status', 'aktif')],
            'multi_tujuan_unit_ids' => 'nullable|array',
            'multi_tujuan_unit_ids.*' => [Rule::exists('units', 'id_unit')->where('status', 'aktif')],
            'tembusan_unit_ids' => 'nullable|array',
            'tembusan_unit_ids.*' => [Rule::exists('units', 'id_unit')->where('status', 'aktif')],
            'tembusan_jabatan_ids' => 'nullable|array',
            'tembusan_jabatan_ids.*' => 'exists:users,id_user',
            'kategori_id' => 'nullable|exists:kategori_surat,id_kategori',
            'jenis_surat_id' => 'required|exists:jenis_surat,id_jenis_surat',
            'sifat' => 'required|string|max:50',
            'tujuan' => 'nullable|string|max:255',
            'perihal' => 'required|string|max:255',
            'isi_surat' => 'required|string',
            'kota_surat' => 'nullable|string|max:100',
            'tanggal_draft' => PengaturanSurat::isTanggalSuratOtomatis(Auth::user()->isAdminRektorat() && $request->filled('id_unit') ? (int) $request->id_unit : Auth::user()->id_unit)
                ? 'nullable|date'
                : 'required|date|after_or_equal:'.\Carbon\Carbon::now('Asia/Jakarta')->toDateString(),
            'file_draft' => 'nullable|file|mimes:pdf,doc,docx|max:10240',
            'lampiran_files' => 'nullable|array',
            'lampiran_files.*' => 'file|mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,png|max:10240',
            'penandatangan_user_id' => 'nullable|exists:users,id_user',
            'wakil_rektor_user_id' => 'nullable|exists:users,id_user',
            'paraf_koordinasi_ids' => 'nullable|array',
            'paraf_koordinasi_ids.*' => 'exists:users,id_user',
        ]);

        $fileName = null;
        if ($request->hasFile('file_draft')) {
            $file = $request->file('file_draft');
            $extension = $file->extension() ?: 'pdf';
            $fileName = time().'_'.uniqid().'.'.$extension;
            $file->move(public_path('uploads/surat_keluar'), $fileName);
        }

        $statusAwal = $request->submit_action === 'ajukan' ? 'menunggu_acc' : 'draft';
        $unitId = $user->isAdminRektorat() && $request->filled('id_unit') ? $request->id_unit : $defaultUnitId;

        // Validasi: Matikan fitur paraf koordinasi (tidak boleh multi-WR koordinasi)
        if ($request->filled('paraf_koordinasi_ids')) {
            return back()->withInput()->with('error', 'Fitur paraf koordinasi paralel dinonaktifkan. Surat keluar hanya melibatkan satu Wakil Rektor bidang terkait.');
        }

        // Validasi: Unit tujuan tidak boleh sama dengan unit pengirim atau unit tembusan
        $allTujuanUnitIds = [];
        if ($request->filled('tujuan_unit_id')) {
            $allTujuanUnitIds[] = (int) $request->tujuan_unit_id;
        }
        if ($request->filled('multi_tujuan_unit_ids') && is_array($request->multi_tujuan_unit_ids)) {
            foreach ($request->multi_tujuan_unit_ids as $muId) {
                $allTujuanUnitIds[] = (int) $muId;
            }
        }
        $allTujuanUnitIds = array_unique($allTujuanUnitIds);

        if (in_array((int) $unitId, $allTujuanUnitIds, true)) {
            return back()->withInput()->with('error', 'Unit tujuan tidak boleh sama dengan unit pengirim surat.');
        }

        if ($request->filled('tembusan_unit_ids') && is_array($request->tembusan_unit_ids)) {
            $tembusanUnitIds = array_map('intval', $request->tembusan_unit_ids);
            if (! empty(array_intersect($allTujuanUnitIds, $tembusanUnitIds))) {
                return back()->withInput()->with('error', 'Unit tujuan surat tidak boleh dirangkap sebagai tembusan surat.');
            }
        }

        $penandatanganId = $request->penandatangan_user_id ?: null;
        $targetUnitId = (int) (Auth::user()->isAdminRektorat() && $request->filled('id_unit') ? $request->id_unit : Auth::user()->id_unit);
        $unitPembuat = Unit::find($targetUnitId);
        if ($unitPembuat && $unitPembuat->level === 'fakultas') {
            $request->validate([
                'penandatangan_user_id' => 'required|exists:users,id_user',
            ]);
            $validSigner = User::where('id_user', $penandatanganId)
                ->where('id_unit', $targetUnitId)
                ->where('id_role', 4)
                ->where('status', 'aktif')
                ->first();
            if (! $validSigner) {
                return back()->withErrors(['penandatangan_user_id' => 'Penandatangan harus pimpinan aktif dari Fakultas yang sama.'])->withInput();
            }
        }
        if ($request->filled('tembusan_jabatan_ids') && is_array($request->tembusan_jabatan_ids) && $penandatanganId) {
            $tembusanJabIds = array_map('intval', $request->tembusan_jabatan_ids);
            if (in_array((int) $penandatanganId, $tembusanJabIds, true)) {
                return back()->withErrors(['tembusan_jabatan_ids' => 'Penandatangan akhir surat tidak boleh dipilih sebagai tembusan.'])->withInput();
            }
            if (($unitPembuat ?? $surat->unit)?->level === 'fakultas') {
                $allowedTembusanIds = $this->getAllowedTembusanIdsForFakultas((int) ($unitPembuat->id_unit ?? $surat->id_unit), (int) $penandatanganId);
                if (! empty(array_diff($tembusanJabIds, $allowedTembusanIds))) {
                    return back()->withErrors(['tembusan_jabatan_ids' => 'Pilihan tembusan tidak valid untuk penandatangan yang dipilih.'])->withInput();
                }
            }
        }
        $wrBidangId = $request->wakil_rektor_user_id ?: null;

        // Validasi backend: Jika penandatangan adalah Wakil Rektor, maka WR tersebut otomatis menjadi WR bidang surat
        if ($penandatanganId) {
            $penandatanganUser = User::find($penandatanganId);
            if ($penandatanganUser && (str_starts_with((string) $penandatanganUser->kode_jabatan, 'R.') || str_contains(strtolower($penandatanganUser->nama), 'wakil rektor'))) {
                $wrBidangId = $penandatanganUser->id_user;
            }
        }

        // Validasi: Tembusan hanya boleh ke pimpinan atasan (hierarki ke atas)
        if ($request->filled('tembusan_jabatan_ids')) {
            $unitTembusan = Unit::find($unitId);
            $validPejabatIds = ($unitTembusan && $unitTembusan->level === 'fakultas' && $penandatanganId)
                ? $this->getAllowedTembusanIdsForFakultas((int) $unitId, (int) $penandatanganId)
                : ArsitaService::getTembusanJabatanAtasanValid($unitId)->pluck('id_user')->map(fn ($id) => (int) $id)->toArray();
            foreach ($request->tembusan_jabatan_ids as $tjId) {
                if (! in_array((int) $tjId, $validPejabatIds, true)) {
                    return back()->withInput()->with('error', 'Pilihan tembusan tidak valid. Tembusan surat hanya diperbolehkan ke hierarki jabatan atasan.');
                }
            }
        }

        $multiTujuanIds = null;
        if ($request->filled('multi_tujuan_unit_ids') && is_array($request->multi_tujuan_unit_ids)) {
            $multiTujuanIds = array_values(array_unique(array_filter($request->multi_tujuan_unit_ids)));
        }

        $tujuanTeks = $request->tujuan;
        if (empty($tujuanTeks) && ! empty($multiTujuanIds)) {
            $firstUnit = Unit::find($multiTujuanIds[0]);
            $tujuanTeks = 'Yth. '.ArsitaService::getSebutanPimpinanUnit($firstUnit);
        }

        $isTanggalOtomatis = PengaturanSurat::isTanggalSuratOtomatis($unitId);
        $hariIniJakarta = \Carbon\Carbon::now('Asia/Jakarta')->toDateString();

        $surat = SuratKeluar::create([
            'id_unit' => $unitId,
            'tujuan_unit_id' => $request->tujuan_unit_id ?: (! empty($multiTujuanIds) ? $multiTujuanIds[0] : null),
            'multi_tujuan_unit_ids' => $multiTujuanIds,
            'tembusan_unit_ids' => $request->tembusan_unit_ids ?: null,
            'tembusan_jabatan_ids' => $request->tembusan_jabatan_ids ?: null,
            'kategori_id' => $request->kategori_id,
            'jenis_surat_id' => $request->jenis_surat_id,
            'sifat' => $request->sifat,
            'tujuan' => $tujuanTeks ?: '-',
            'lampiran' => '-',
            'perihal' => $request->perihal,
            'isi_surat' => $request->isi_surat,
            'kota_surat' => $request->filled('kota_surat') ? trim((string) $request->kota_surat) : null,
            'tanggal_draft' => $isTanggalOtomatis ? $hariIniJakarta : $request->tanggal_draft,
            'tanggal_surat' => $isTanggalOtomatis ? null : $request->tanggal_draft,
            'file_draft' => $fileName,
            'status_surat' => $statusAwal,
            'dibuat_oleh' => $user->id_user,
            'penandatangan_user_id' => $penandatanganId,
            'wakil_rektor_user_id' => $wrBidangId,
            'paraf_koordinasi_ids' => null,
        ]);

        // Tangani penyimpanan berkas lampiran (Item 8: multiple attachment)
        $lampiranUploadedCount = 0;
        if ($request->hasFile('lampiran_files')) {
            $lampiranDir = public_path('uploads/lampiran_surat_keluar');
            if (! File::isDirectory($lampiranDir)) {
                File::makeDirectory($lampiranDir, 0755, true);
            }
            foreach ($request->file('lampiran_files') as $fileLampiran) {
                if ($fileLampiran->isValid()) {
                    $origName = $fileLampiran->getClientOriginalName();
                    $ext = $fileLampiran->extension() ?: 'bin';
                    $safeName = time().'_'.uniqid().'.'.$ext;
                    $mime = $fileLampiran->getClientMimeType();
                    $size = $fileLampiran->getSize();
                    $fileLampiran->move($lampiranDir, $safeName);

                    LampiranSuratKeluar::create([
                        'id_surat_keluar' => $surat->id_surat_keluar,
                        'nama_file' => $safeName,
                        'nama_asli' => $origName,
                        'mime_type' => $mime,
                        'ukuran_file' => $size,
                        'created_at' => now(),
                    ]);
                    $lampiranUploadedCount++;
                }
            }
        }

        // Teks lampiran otomatis dihitung dari jumlah berkas file lampiran yang diunggah
        if ($lampiranUploadedCount > 0) {
            $surat->update([
                'lampiran' => ArsitaService::formatTeksLampiran($lampiranUploadedCount),
            ]);
        }

        if ($request->submit_action === 'ajukan') {
            try {
                $isParafAktif = ArsitaService::isParafBerjenjangAktif($surat->id_unit);
                if ($isParafAktif) {
                    $rencanaTahap = ArsitaService::buatRencanaTahapParaf($surat);
                    foreach ($rencanaTahap as $rt) {
                        AccSuratKeluar::create([
                            'id_surat_keluar' => $surat->id_surat_keluar,
                            'tahap_ke' => $rt['urutan'],
                            'user_id_tujuan' => $rt['user_id_tujuan'],
                            'nama_tahap' => $rt['nama_tahap'],
                            'tipe_tahap' => $rt['tipe_tahap'],
                            'is_paralel' => $rt['is_paralel'],
                            'grup_tahap' => $rt['grup_tahap'],
                            'status' => 'menunggu',
                            'revisi_ke' => 0,
                        ]);
                    }
                    $totalTahap = count($rencanaTahap);

                    // Berikan notifikasi in-app HANYA ke pejabat tahap 1 (Kabag)
                    $firstAccList = AccSuratKeluar::where('id_surat_keluar', $surat->id_surat_keluar)
                        ->where('tahap_ke', 1)
                        ->get();
                    foreach ($firstAccList as $fa) {
                        if ($fa->user_id_tujuan) {
                            Notifikasi::create([
                                'user_id' => $fa->user_id_tujuan,
                                'sender_id' => $user->id_user,
                                'judul' => 'Permohonan Paraf Surat Keluar',
                                'pesan' => "Draft surat keluar '{$surat->perihal}' menunggu paraf dari Anda pada tahap {$fa->nama_tahap}.",
                                'url' => route('persetujuan.show', $fa->id_acc),
                                'tipe' => 'info',
                                'is_read' => false,
                            ]);
                        }
                    }
                } else {
                    $totalTahap = ArsitaService::hitungTahapAcc($surat->unit, $surat);
                    $isFakultasWithSigner = $surat->unit?->level === 'fakultas' && $surat->penandatangan_user_id;
                    for ($i = 1; $i <= $totalTahap; $i++) {
                        $accCreated = AccSuratKeluar::firstOrCreate(
                            [
                                'id_surat_keluar' => $surat->id_surat_keluar,
                                'tahap_ke' => $i,
                                'revisi_ke' => 0,
                            ],
                            [
                                'user_id_tujuan' => $isFakultasWithSigner ? $surat->penandatangan_user_id : null,
                                'nama_tahap' => $isFakultasWithSigner ? 'Persetujuan & Tanda Tangan' : null,
                                'tipe_tahap' => $isFakultasWithSigner ? 'tanda_tangan' : null,
                                'status' => 'menunggu',
                            ]
                        );

                        if ($isFakultasWithSigner && $i === 1) {
                            Notifikasi::create([
                                'user_id' => $surat->penandatangan_user_id,
                                'sender_id' => $user->id_user,
                                'judul' => 'Permohonan ACC Surat Keluar',
                                'pesan' => "Draft surat keluar '{$surat->perihal}' menunggu persetujuan dan tanda tangan Anda.",
                                'url' => route('persetujuan.show', $accCreated->id_acc),
                                'tipe' => 'info',
                                'is_read' => false,
                            ]);
                        }
                    }
                }

                // Kirim notifikasi email ke pimpinan tahap pertama
                $this->kirimEmailPermohonanAcc($surat);

                return redirect()->route('surat-keluar.show', $surat->id_surat_keluar)->with('success', "Draft surat keluar berhasil dibuat dan langsung diajukan ke pimpinan untuk ACC ({$totalTahap} tahap).");
            } catch (\Exception $e) {
                // Rollback status ke draft jika konfigurasi pejabat tidak lengkap
                $surat->update(['status_surat' => 'draft']);

                return redirect()->route('surat-keluar.edit', $surat->id_surat_keluar)->with('error', 'Gagal mengajukan surat: '.$e->getMessage());
            }
        }

        return redirect()->route('surat-keluar.show', $surat->id_surat_keluar)->with('success', 'Draft surat keluar berhasil dibuat.');
    }

    public function show(Request $request, $id)
    {
        $surat = SuratKeluar::with(['unit', 'tujuanUnit', 'kategori', 'jenisSurat', 'pembuat', 'nomorSurat', 'persetujuan.pemeriksa', 'suratTurunan.tujuanUnit', 'suratInduk.tujuanUnit', 'berkasLampiran'])->findOrFail($id);
        $this->authorize('view', $surat);

        $user = Auth::user();

        // Kumpulkan daftar unit tujuan (jika multi-tujuan)
        $daftarUnitTujuan = collect();
        if (! empty($surat->multi_tujuan_unit_ids) && is_array($surat->multi_tujuan_unit_ids)) {
            $daftarUnitTujuan = Unit::whereIn('id_unit', $surat->multi_tujuan_unit_ids)->get();
        }

        // Tentukan preview surat yang aktif (apakah sedang melihat varian unit tujuan tertentu)
        $previewTujuanText = $surat->tujuan;
        $selectedPreviewUnitId = (int) $request->get('preview_unit', 0);
        if ($selectedPreviewUnitId && $daftarUnitTujuan->contains('id_unit', $selectedPreviewUnitId)) {
            $targetUnitModel = $daftarUnitTujuan->firstWhere('id_unit', $selectedPreviewUnitId);
            $previewTujuanText = 'Yth. '.ArsitaService::getSebutanPimpinanUnit($targetUnitModel);
        }

        // Cek format nomor preview
        $formatNomor = FormatNomor::where('id_unit', $surat->id_unit)
            ->where('id_jenis_surat', $surat->jenis_surat_id)
            ->first();

        $kop = PengaturanSurat::getKop($surat->id_unit);
        $format = PengaturanSurat::getFormat($surat->id_unit);

        return view('surat_keluar.show', compact('surat', 'user', 'formatNomor', 'kop', 'format', 'daftarUnitTujuan', 'previewTujuanText', 'selectedPreviewUnitId'));
    }

    public function edit($id)
    {
        $surat = SuratKeluar::findOrFail($id);
        $this->authorize('update', $surat);

        if (! in_array($surat->status_surat, ['draft', 'revisi'])) {
            return back()->with('error', 'Surat yang sudah diajukan atau disetujui tidak dapat diedit langsung.');
        }

        $kategoriList = KategoriSurat::all();
        $jenisList = JenisSurat::all();
        $unitList = Unit::where('status', 'aktif')->orderBy('nama_unit')->get();
        $sifatList = SifatSurat::where('aktif', true)->get();
        $kop = PengaturanSurat::getKop($surat->id_unit);
        $format = PengaturanSurat::getFormat($surat->id_unit);

        // Data khusus Paraf Berjenjang (Rektorat)
        $isParafAktif = ArsitaService::isParafBerjenjangAktif($surat->id_unit);
        $rektoratLeaders = User::where('id_unit', 1)->where('id_role', 4)->where('status', 'aktif')->orderBy('id_user')->get();
        $wrList = User::where('id_unit', 1)->where('id_role', 4)->where('kode_jabatan', 'like', 'R.%')->where('status', 'aktif')->orderBy('kode_jabatan')->get();
        $rektorUser = User::where('id_unit', 1)->where('kode_jabatan', 'R')->where('status', 'aktif')->first();
        $pemetaanWrList = PemetaanBidangWr::with(['wakilRektor'])->where('id_unit', 1)->get();
        $isFakultas = $surat->unit?->level === 'fakultas';
        $fakultasSigners = $isFakultas ? $this->getFakultasSigners($surat->id_unit) : collect();
        $tembusanJabatanList = $isFakultas
            ? $this->getTembusanFakultasValid($surat->id_unit)
            : ArsitaService::getTembusanJabatanAtasanValid($surat->id_unit ?: 1);

        return view('surat_keluar.edit', compact(
            'surat', 'kategoriList', 'jenisList', 'unitList', 'sifatList', 'kop', 'format',
            'isParafAktif', 'rektoratLeaders', 'wrList', 'rektorUser', 'pemetaanWrList', 'tembusanJabatanList',
            'isFakultas', 'fakultasSigners'
        ));
    }

    public function update(Request $request, $id)
    {
        $surat = SuratKeluar::findOrFail($id);
        $this->authorize('update', $surat);

        $request->validate([
            'id_unit' => ['nullable', Rule::exists('units', 'id_unit')->where('status', 'aktif')],
            'tujuan_unit_id' => ['nullable', Rule::exists('units', 'id_unit')->where('status', 'aktif')],
            'multi_tujuan_unit_ids' => 'nullable|array',
            'multi_tujuan_unit_ids.*' => [Rule::exists('units', 'id_unit')->where('status', 'aktif')],
            'tembusan_unit_ids' => 'nullable|array',
            'tembusan_unit_ids.*' => [Rule::exists('units', 'id_unit')->where('status', 'aktif')],
            'tembusan_jabatan_ids' => 'nullable|array',
            'tembusan_jabatan_ids.*' => 'exists:users,id_user',
            'kategori_id' => 'nullable|exists:kategori_surat,id_kategori',
            'jenis_surat_id' => 'required|exists:jenis_surat,id_jenis_surat',
            'sifat' => 'required|string|max:50',
            'tujuan' => 'nullable|string|max:255',
            'perihal' => 'required|string|max:255',
            'isi_surat' => 'required|string',
            'kota_surat' => 'nullable|string|max:100',
            'tanggal_draft' => PengaturanSurat::isTanggalSuratOtomatis(Auth::user()->isAdminRektorat() && $request->filled('id_unit') ? (int) $request->id_unit : Auth::user()->id_unit)
                ? 'nullable|date'
                : 'required|date|after_or_equal:'.\Carbon\Carbon::now('Asia/Jakarta')->toDateString(),
            'file_draft' => 'nullable|file|mimes:pdf,doc,docx|max:10240',
            'lampiran_files' => 'nullable|array',
            'lampiran_files.*' => 'file|mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,png|max:10240',
            'penandatangan_user_id' => 'nullable|exists:users,id_user',
            'wakil_rektor_user_id' => 'nullable|exists:users,id_user',
            'paraf_koordinasi_ids' => 'nullable|array',
            'paraf_koordinasi_ids.*' => 'exists:users,id_user',
        ]);

        $unitId = Auth::user()->isAdminRektorat() && $request->filled('id_unit') ? $request->id_unit : $surat->id_unit;

        // Validasi: Matikan fitur paraf koordinasi
        if ($request->filled('paraf_koordinasi_ids')) {
            return back()->withInput()->with('error', 'Fitur paraf koordinasi paralel dinonaktifkan. Surat keluar hanya melibatkan satu Wakil Rektor bidang terkait.');
        }

        // Validasi: Unit tujuan tidak boleh sama dengan unit pengirim atau unit tembusan
        $allTujuanUnitIds = [];
        if ($request->filled('tujuan_unit_id')) {
            $allTujuanUnitIds[] = (int) $request->tujuan_unit_id;
        }
        if ($request->filled('multi_tujuan_unit_ids') && is_array($request->multi_tujuan_unit_ids)) {
            foreach ($request->multi_tujuan_unit_ids as $muId) {
                $allTujuanUnitIds[] = (int) $muId;
            }
        }
        $allTujuanUnitIds = array_unique($allTujuanUnitIds);

        if (in_array((int) $unitId, $allTujuanUnitIds, true)) {
            return back()->withInput()->with('error', 'Unit tujuan tidak boleh sama dengan unit pengirim surat.');
        }

        if ($request->filled('tembusan_unit_ids') && is_array($request->tembusan_unit_ids)) {
            $tembusanUnitIds = array_map('intval', $request->tembusan_unit_ids);
            if (! empty(array_intersect($allTujuanUnitIds, $tembusanUnitIds))) {
                return back()->withInput()->with('error', 'Unit tujuan surat tidak boleh dirangkap sebagai tembusan surat.');
            }
        }

        $penandatanganId = $request->penandatangan_user_id ?: null;
        $targetUnitId = (int) (Auth::user()->isAdminRektorat() && $request->filled('id_unit') ? $request->id_unit : Auth::user()->id_unit);
        $unitPembuat = Unit::find($targetUnitId);
        if ($unitPembuat && $unitPembuat->level === 'fakultas') {
            $request->validate([
                'penandatangan_user_id' => 'required|exists:users,id_user',
            ]);
            $validSigner = User::where('id_user', $penandatanganId)
                ->where('id_unit', $targetUnitId)
                ->where('id_role', 4)
                ->where('status', 'aktif')
                ->first();
            if (! $validSigner) {
                return back()->withErrors(['penandatangan_user_id' => 'Penandatangan harus pimpinan aktif dari Fakultas yang sama.'])->withInput();
            }
        }
        if ($request->filled('tembusan_jabatan_ids') && is_array($request->tembusan_jabatan_ids) && $penandatanganId) {
            $tembusanJabIds = array_map('intval', $request->tembusan_jabatan_ids);
            if (in_array((int) $penandatanganId, $tembusanJabIds, true)) {
                return back()->withErrors(['tembusan_jabatan_ids' => 'Penandatangan akhir surat tidak boleh dipilih sebagai tembusan.'])->withInput();
            }
            if (($unitPembuat ?? $surat->unit)?->level === 'fakultas') {
                $allowedTembusanIds = $this->getAllowedTembusanIdsForFakultas((int) ($unitPembuat->id_unit ?? $surat->id_unit), (int) $penandatanganId);
                if (! empty(array_diff($tembusanJabIds, $allowedTembusanIds))) {
                    return back()->withErrors(['tembusan_jabatan_ids' => 'Pilihan tembusan tidak valid untuk penandatangan yang dipilih.'])->withInput();
                }
            }
        }
        $wrBidangId = $request->wakil_rektor_user_id ?: null;

        // Validasi backend: Jika penandatangan adalah Wakil Rektor, maka WR tersebut otomatis menjadi WR bidang surat
        if ($penandatanganId) {
            $penandatanganUser = User::find($penandatanganId);
            if ($penandatanganUser && (str_starts_with((string) $penandatanganUser->kode_jabatan, 'R.') || str_contains(strtolower($penandatanganUser->nama), 'wakil rektor'))) {
                $wrBidangId = $penandatanganUser->id_user;
            }
        }

        $unitId = Auth::user()->isAdminRektorat() && $request->filled('id_unit') ? $request->id_unit : $surat->id_unit;

        // Validasi: Tembusan hanya boleh ke pimpinan atasan (hierarki ke atas)
        if ($request->filled('tembusan_jabatan_ids')) {
            $unitTembusan = Unit::find($unitId);
            $validPejabatIds = ($unitTembusan && $unitTembusan->level === 'fakultas' && $penandatanganId)
                ? $this->getAllowedTembusanIdsForFakultas((int) $unitId, (int) $penandatanganId)
                : ArsitaService::getTembusanJabatanAtasanValid($unitId)->pluck('id_user')->map(fn ($id) => (int) $id)->toArray();
            foreach ($request->tembusan_jabatan_ids as $tjId) {
                if (! in_array((int) $tjId, $validPejabatIds, true)) {
                    return back()->withInput()->with('error', 'Pilihan tembusan tidak valid. Tembusan surat hanya diperbolehkan ke hierarki jabatan atasan.');
                }
            }
        }

        $isTanggalOtomatis = PengaturanSurat::isTanggalSuratOtomatis($unitId);
        $hariIniJakarta = \Carbon\Carbon::now('Asia/Jakarta')->toDateString();

        $data = $request->only([
            'tujuan_unit_id', 'multi_tujuan_unit_ids', 'tembusan_unit_ids', 'tembusan_jabatan_ids', 'kategori_id', 'jenis_surat_id', 'sifat', 'tujuan',
            'perihal', 'isi_surat',
        ]);
        $data['kota_surat'] = $request->filled('kota_surat') ? trim((string) $request->kota_surat) : null;
        if ($isTanggalOtomatis) {
            $data['tanggal_draft'] = $hariIniJakarta;
        } else {
            $data['tanggal_draft'] = $request->tanggal_draft;
            $data['tanggal_surat'] = $request->tanggal_draft;
        }
        $data['penandatangan_user_id'] = $penandatanganId;
        $data['wakil_rektor_user_id'] = $wrBidangId;
        $data['paraf_koordinasi_ids'] = null;

        if ($request->filled('multi_tujuan_unit_ids') && is_array($request->multi_tujuan_unit_ids)) {
            $data['multi_tujuan_unit_ids'] = array_values(array_unique(array_filter($request->multi_tujuan_unit_ids)));
            if (! $request->filled('tujuan_unit_id') && ! empty($data['multi_tujuan_unit_ids'])) {
                $data['tujuan_unit_id'] = $data['multi_tujuan_unit_ids'][0];
            }
        } else {
            $data['multi_tujuan_unit_ids'] = null;
        }

        if (! $request->has('tembusan_unit_ids')) {
            $data['tembusan_unit_ids'] = null;
        }
        if (! $request->has('tembusan_jabatan_ids')) {
            $data['tembusan_jabatan_ids'] = null;
        }

        if (Auth::user()->isAdminRektorat() && $request->filled('id_unit')) {
            $data['id_unit'] = $request->id_unit;
        }

        if ($request->hasFile('file_draft')) {
            $file = $request->file('file_draft');
            $extension = $file->extension() ?: 'pdf';
            $fileName = time().'_'.uniqid().'.'.$extension;
            $file->move(public_path('uploads/surat_keluar'), $fileName);
            $data['file_draft'] = $fileName;
        }

        // Tangani unggahan lampiran tambahan pada update
        if ($request->hasFile('lampiran_files')) {
            $lampiranDir = public_path('uploads/lampiran_surat_keluar');
            if (! File::isDirectory($lampiranDir)) {
                File::makeDirectory($lampiranDir, 0755, true);
            }
            foreach ($request->file('lampiran_files') as $fileLampiran) {
                if ($fileLampiran->isValid()) {
                    $origName = $fileLampiran->getClientOriginalName();
                    $ext = $fileLampiran->extension() ?: 'bin';
                    $safeName = time().'_'.uniqid().'.'.$ext;
                    $mime = $fileLampiran->getClientMimeType();
                    $size = $fileLampiran->getSize();
                    $fileLampiran->move($lampiranDir, $safeName);

                    LampiranSuratKeluar::create([
                        'id_surat_keluar' => $surat->id_surat_keluar,
                        'nama_file' => $safeName,
                        'nama_asli' => $origName,
                        'mime_type' => $mime,
                        'ukuran_file' => $size,
                        'created_at' => now(),
                    ]);
                }
            }
        }

        // Sinkronkan teks lampiran otomatis dari total berkas file lampiran saat ini
        $totalBerkasSaatIni = $surat->berkasLampiran()->count();
        $data['lampiran'] = ArsitaService::formatTeksLampiran($totalBerkasSaatIni);

        // Jika surat sedang dalam status revisi, tandai bahwa surat sudah melalui proses pengeditan
        if ($surat->status_surat === 'revisi') {
            $data['sudah_direvisi'] = true;
        }

        $surat->update($data);

        return redirect()->route('surat-keluar.show', $surat->id_surat_keluar)->with('success', 'Draft surat berhasil diperbarui. Silakan ajukan kembali untuk persetujuan (ACC).');
    }

    public function hapusLampiran($id, $id_lampiran)
    {
        $surat = SuratKeluar::findOrFail($id);
        $this->authorize('update', $surat);

        if (! in_array($surat->status_surat, ['draft', 'revisi'])) {
            return back()->with('error', 'Lampiran tidak dapat dihapus pada surat yang sedang dalam proses atau sudah disetujui.');
        }

        $lampiran = LampiranSuratKeluar::where('id_surat_keluar', $surat->id_surat_keluar)
            ->where('id_lampiran', $id_lampiran)
            ->firstOrFail();

        $filePath = public_path('uploads/lampiran_surat_keluar/'.$lampiran->nama_file);
        if (File::exists($filePath)) {
            File::delete($filePath);
        }

        $lampiran->delete();

        // Update teks jumlah berkas jika perlu
        $sisa = $surat->berkasLampiran()->count();
        $surat->update([
            'lampiran' => ArsitaService::formatTeksLampiran($sisa),
        ]);

        return back()->with('success', 'Berkas lampiran berhasil dihapus.');
    }

    public function destroy($id)
    {
        $surat = SuratKeluar::findOrFail($id);
        $this->authorize('delete', $surat);

        $surat->delete();

        return redirect()->route('surat-keluar.index')->with('success', 'Surat keluar berhasil dihapus.');
    }

    public function ajukan($id)
    {
        $surat = SuratKeluar::with('unit')->findOrFail($id);
        $this->authorize('ajukan', $surat);

        // Jika surat berstatus 'revisi', pastikan staff sudah melakukan pengeditan terlebih dahulu
        if ($surat->status_surat === 'revisi' && ! $surat->sudah_direvisi) {
            return back()->with('error', 'Surat belum dapat diajukan! Anda harus melakukan pengeditan/perbaikan draft surat terlebih dahulu sesuai catatan dari pimpinan.');
        }

        try {
            $isParafAktif = ArsitaService::isParafBerjenjangAktif($surat->id_unit);
            $nextRevisiKe = ((int) $surat->revisi_ke) + ($surat->status_surat === 'revisi' ? 1 : 0);

            if ($surat->status_surat === 'revisi') {
                AccSuratKeluar::where('id_surat_keluar', $surat->id_surat_keluar)
                    ->where('status', 'menunggu')
                    ->update([
                        'status' => 'ditolak',
                    ]);
            }

            if ($isParafAktif) {
                $rencanaTahap = ArsitaService::buatRencanaTahapParaf($surat);

                // Buat record ACC untuk tiap tahap (alur baru berjenjang mulai dari tahap 1 / Kabag)
                foreach ($rencanaTahap as $rt) {
                    AccSuratKeluar::create([
                        'id_surat_keluar' => $surat->id_surat_keluar,
                        'tahap_ke' => $rt['urutan'],
                        'user_id_tujuan' => $rt['user_id_tujuan'],
                        'nama_tahap' => $rt['nama_tahap'],
                        'tipe_tahap' => $rt['tipe_tahap'],
                        'is_paralel' => $rt['is_paralel'],
                        'grup_tahap' => $rt['grup_tahap'],
                        'status' => 'menunggu',
                        'revisi_ke' => $nextRevisiKe,
                    ]);
                }
                $totalTahap = count($rencanaTahap);

                // Berikan notifikasi in-app HANYA ke pejabat tahap 1 (Kabag)
                $firstAccList = AccSuratKeluar::where('id_surat_keluar', $surat->id_surat_keluar)
                    ->where('tahap_ke', 1)
                    ->where('status', 'menunggu')
                    ->get();
                foreach ($firstAccList as $fa) {
                    if ($fa->user_id_tujuan) {
                        Notifikasi::create([
                            'user_id' => $fa->user_id_tujuan,
                            'sender_id' => Auth::id(),
                            'judul' => 'Permohonan Paraf Surat Keluar',
                            'pesan' => "Draft surat keluar '{$surat->perihal}' menunggu paraf dari Anda pada tahap {$fa->nama_tahap}.",
                            'url' => route('persetujuan.show', $fa->id_acc),
                            'tipe' => 'info',
                            'is_read' => false,
                        ]);
                    }
                }
            } else {
                $totalTahap = ArsitaService::hitungTahapAcc($surat->unit, $surat);
                $isFakultasWithSigner = $surat->unit?->level === 'fakultas' && $surat->penandatangan_user_id;
                for ($i = 1; $i <= $totalTahap; $i++) {
                    $accCreated = AccSuratKeluar::firstOrCreate(
                        [
                            'id_surat_keluar' => $surat->id_surat_keluar,
                            'tahap_ke' => $i,
                            'revisi_ke' => $nextRevisiKe,
                        ],
                        [
                            'user_id_tujuan' => $isFakultasWithSigner ? $surat->penandatangan_user_id : null,
                            'nama_tahap' => $isFakultasWithSigner ? 'Persetujuan & Tanda Tangan' : null,
                            'tipe_tahap' => $isFakultasWithSigner ? 'tanda_tangan' : null,
                            'status' => 'menunggu',
                        ]
                    );

                    if ($isFakultasWithSigner && $i === 1) {
                        Notifikasi::create([
                            'user_id' => $surat->penandatangan_user_id,
                            'sender_id' => Auth::id(),
                            'judul' => 'Permohonan ACC Surat Keluar',
                            'pesan' => "Draft surat keluar '{$surat->perihal}' menunggu persetujuan dan tanda tangan Anda.",
                            'url' => route('persetujuan.show', $accCreated->id_acc),
                            'tipe' => 'info',
                            'is_read' => false,
                        ]);
                    }
                }
            }

            $surat->update([
                'status_surat' => 'menunggu_acc',
                'sudah_direvisi' => false, // Reset flag revisi untuk siklus berikutnya jika ada penolakan lagi
                'revisi_ke' => $nextRevisiKe,
            ]);

            // Tandai notifikasi revisi terkait surat keluar ini sebagai selesai/read
            Notifikasi::where('url', 'like', '%surat-keluar/'.$surat->id_surat_keluar.'%')
                ->where('tipe', 'revisi')
                ->where('is_read', false)
                ->update(['is_read' => true]);

            // Kirim notifikasi email ke pimpinan tahap pertama
            $this->kirimEmailPermohonanAcc($surat);

            return back()->with('success', "Surat keluar berhasil diajukan untuk proses persetujuan ({$totalTahap} tahap).");
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal mengajukan surat: '.$e->getMessage());
        }
    }

    public function cetak($id)
    {
        if (Auth::user()->isAdminRektorat()) {
            abort(403, 'Akses ditolak.');
        }

        $surat = SuratKeluar::with(['unit', 'kategori', 'jenisSurat', 'nomorSurat', 'pembuat'])->findOrFail($id);
        $this->authorize('view', $surat);

        if (! $surat->sudahDiAcc()) {
            abort(403, 'Surat belum disetujui, hanya surat yang sudah ditandatangani yang dapat dicetak.');
        }

        $kop = PengaturanSurat::getKop($surat->id_unit);
        $format = PengaturanSurat::getFormat($surat->id_unit);

        return view('surat_keluar.cetak', compact('surat', 'kop', 'format'));
    }

    /**
     * Kirim notifikasi email permohonan ACC ke pimpinan pada tahap pertama yang menunggu.
     */
    private function kirimEmailPermohonanAcc(SuratKeluar $surat): void
    {
        try {
            $surat->load('unit');

            // Ambil tahap pertama yang masih menunggu
            $firstAcc = $surat->persetujuan()
                ->where('status', 'menunggu')
                ->orderBy('tahap_ke', 'asc')
                ->first();

            if (! $firstAcc) {
                return;
            }

            // Tentukan pimpinan yang harus menerima email
            $pimpinan = null;

            if ($firstAcc->user_id_tujuan) {
                $pimpinan = User::find($firstAcc->user_id_tujuan);
            } elseif ($firstAcc->disetujui_oleh) {
                $pimpinan = User::find($firstAcc->disetujui_oleh);
            }

            if (! $pimpinan && $surat->id_unit) {
                // Cari pimpinan di unit yang sama (role pimpinan = id_role 4)
                $pimpinan = User::where('id_unit', $surat->id_unit)
                    ->where('id_role', 4)
                    ->first();
            }

            if (! $pimpinan || ! $pimpinan->email) {
                return;
            }

            Mail::to($pimpinan->email)->send(new PermohonanAccSuratMail($surat, $pimpinan, $firstAcc));
        } catch (\Throwable $e) {
            Log::error('Gagal mengirim email permohonan ACC: '.$e->getMessage());
        }
    }

    /**
     * Ambil daftar pimpinan aktif Fakultas (Dekan & Wakil Dekan) sebagai opsi penandatangan.
     */
    private function getFakultasSigners(int $idUnit)
    {
        return User::where('id_unit', $idUnit)
            ->where('id_role', 4)
            ->where('status', 'aktif')
            ->where(function ($q) {
                $q->where('nama', 'like', '%Dekan%')
                    ->orWhere('kode_jabatan', 'like', 'F.%');
            })
            ->orderBy('id_user', 'asc')
            ->get();
    }

    /**
     * Ambil daftar jabatan tembusan yang valid untuk unit Fakultas:
     * semua pejabat Rektorat (termasuk Biro di bawah Rektorat) + pimpinan Fakultas itu sendiri.
     */
    private function getTembusanFakultasValid(int $idUnitFakultas)
    {
        $biroUnitIds = Unit::where('status', 'aktif')
            ->where('id_parent', 1)
            ->where('nama_unit', 'like', '%Biro%')
            ->pluck('id_unit')
            ->toArray();

        $unitIds = array_unique(array_merge([1, $idUnitFakultas], $biroUnitIds));

        return User::whereIn('id_unit', $unitIds)
            ->where('id_role', 4)
            ->where('status', 'aktif')
            ->with('unit')
            ->orderBy('id_unit', 'asc')
            ->orderBy('id_user', 'asc')
            ->get();
    }

    /**
     * Daftar ID user tembusan yang sah untuk unit Fakultas berdasarkan penandatangan terpilih.
     *
     * @return array<int>
     */
    private function getAllowedTembusanIdsForFakultas(int $idUnitFakultas, int $penandatanganId): array
    {
        $penandatangan = User::find($penandatanganId);
        $isWadek = $penandatangan && str_contains(strtolower((string) $penandatangan->nama), 'wakil dekan');

        return $this->getTembusanFakultasValid($idUnitFakultas)
            ->filter(function (User $u) use ($penandatanganId, $isWadek, $idUnitFakultas) {
                if ((int) $u->id_user === $penandatanganId) {
                    return false;
                }
                if ($isWadek && (int) $u->id_unit === $idUnitFakultas && str_contains(strtolower((string) $u->nama), 'wakil dekan')) {
                    return false;
                }

                return true;
            })
            ->pluck('id_user')
            ->map(fn ($id) => (int) $id)
            ->toArray();
    }

    /**
     * Arsipkan surat keluar yang sudah terbit / selesai
     */
    public function arsipkan($id)
    {
        $user = Auth::user();
        if ($user->isAdminRektorat()) {
            abort(403, 'Akses ditolak.');
        }
        $surat = SuratKeluar::findOrFail($id);

        if (! $user->isAdminRektorat() && $user->id_unit !== $surat->id_unit) {
            return back()->with('error', 'Anda tidak memiliki hak akses terhadap surat keluar unit ini.');
        }

        $surat->update(['status_surat' => 'diarsipkan']);

        // Tutup notifikasi terkait
        Notifikasi::where('url', 'like', '%surat-keluar/'.$surat->id_surat_keluar.'%')
            ->where('is_read', false)
            ->update(['is_read' => true]);

        return back()->with('success', 'Surat keluar berhasil diarsipkan dan dipindahkan ke Pusat Arsip.');
    }
}
