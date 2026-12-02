<?php

namespace App\Http\Controllers;

use App\Mail\SuratMasukBaruMail;
use App\Models\DisposisiTujuan;
use App\Models\JenisSurat;
use App\Models\KategoriSurat;
use App\Models\Notifikasi;
use App\Models\PengaturanSurat;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Models\SuratMasukBaca;
use App\Models\TindakLanjut;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SuratMasukController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        if ($user->isAdminRektorat()) {
            return redirect()->route('admin.pantau.surat-masuk');
        }
        $query = SuratMasuk::with(['unit', 'kategori', 'jenisSurat', 'pencatat', 'disposisi.pengirim', 'riwayatBaca', 'penerima']);

        // Scope filter unit jika bukan admin_rektorat
        if (! $user->isAdminRektorat() && $user->id_unit) {
            $query->where('id_unit', $user->id_unit);
        }

        // Semua surat masuk yang merupakan hasil disposisi antar-unit dikelola di menu Disposisi Masuk,
        // BUKAN di menu Surat Masuk (berlaku untuk seluruh pihak, baik Staff TU maupun Pimpinan).
        $query->whereNull('asal_disposisi_id');

        // Pimpinan dapat langsung melihat semua surat masuk di unitnya.
        // Jika surat diteruskan secara spesifik ke pimpinan tertentu, pimpinan lain tetap dapat melihat
        // atau melihat yang ditujukan ke unitnya/dirinya.
        if ($user->isPimpinan() && ! $user->isAdminRektorat()) {
            $query->visibleToPimpinan($user);
        }

        if ($request->filled('q')) {
            $q = $request->q;
            $query->where(function ($w) use ($q) {
                $w->where('no_surat_asal', 'like', "%{$q}%")
                    ->orWhere('perihal', 'like', "%{$q}%")
                    ->orWhere('asal_surat', 'like', "%{$q}%");
            });
        }

        if ($request->filled('kategori')) {
            $query->where('kategori_id', $request->kategori);
        } elseif ($request->filled('kategori_id')) {
            $query->where('kategori_id', $request->kategori_id);
        }

        if ($request->filled('status')) {
            $query->where('status_arsip', $request->status);
        } elseif ($request->filled('status_arsip')) {
            $query->where('status_arsip', $request->status_arsip);
        } else {
            // Default: sembunyikan surat yang sudah diarsipkan agar berpindah ke Pusat Arsip
            $query->where('status_arsip', '!=', 'diarsipkan');
        }

        if ($request->filled('tipe')) {
            if ($request->tipe === 'tembusan') {
                $query->where('is_tembusan', true);
            } elseif ($request->tipe === 'biasa') {
                $query->where(function ($q) {
                    $q->where('is_tembusan', false)->orWhereNull('is_tembusan');
                });
            }
        }

        $suratMasuk = $query->latest('id_surat_masuk')->paginate(10)->withQueryString();
        $kategoriList = KategoriSurat::orderBy('nama_kategori', 'asc')->get();

        // Daftar pimpinan di unit user (untuk opsi pilihan teruskan jika unit punya banyak pimpinan)
        $pimpinanUnit = collect();
        if ($user->isStaffTu()) {
            $pimpinanUnit = User::where('id_unit', $user->id_unit)
                ->where('id_role', 4)
                ->where('status', 'aktif')
                ->orderBy('nama', 'asc')
                ->get();
        }

        return view('surat_masuk.index', compact('suratMasuk', 'kategoriList', 'pimpinanUnit'));
    }

    public function create()
    {
        $user = Auth::user();
        if ($user->isAdminRektorat() || $user->isPimpinan()) {
            abort(403, 'Akses ditolak.');
        }
        $kategoriList = KategoriSurat::all();
        $jenisList = JenisSurat::all();
        // Hanya admin rektorat yang perlu melihat daftar semua unit
        $unitList = $user->isAdminRektorat() ? Unit::orderBy('nama_unit')->get() : collect();
        $isAdminRektorat = $user->isAdminRektorat();

        // Ambil daftar pimpinan unit untuk opsi langsung teruskan saat input
        $idUnitTarget = $user->isAdminRektorat() ? null : $user->id_unit;
        $pimpinanList = $idUnitTarget
            ? User::where('id_unit', $idUnitTarget)->where('id_role', 4)->where('status', 'aktif')->orderBy('nama', 'asc')->get()
            : collect();

        $showPilihPimpinan = $user->isStaffTu() && $user->unit && in_array($user->unit->level, ['fakultas', 'rektorat'], true);

        return view('surat_masuk.create', compact('kategoriList', 'jenisList', 'unitList', 'isAdminRektorat', 'pimpinanList', 'showPilihPimpinan'));
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        if ($user->isAdminRektorat() || $user->isPimpinan()) {
            abort(403, 'Akses ditolak.');
        }

        // Tentukan id_unit: admin rektorat pilih manual, user lain pakai unit sendiri
        $idUnit = $user->isAdminRektorat()
            ? $request->id_unit
            : $user->id_unit;

        $isFakultasAtauRektorat = $user->isStaffTu() && $user->unit && in_array($user->unit->level, ['fakultas', 'rektorat'], true);

        $rules = [
            'no_surat_asal' => 'required|string|max:100',
            'tanggal_surat' => 'required|date',
            'tanggal_terima' => 'required|date',
            'asal_surat' => 'required|string|max:150',
            'perihal' => 'required|string|max:255',
            'kategori_id' => 'nullable|exists:kategori_surat,id_kategori',
            'jenis_surat_id' => 'nullable|exists:jenis_surat,id_jenis_surat',
            'id_unit' => $user->isAdminRektorat() ? 'required|exists:units,id_unit' : 'nullable',
            'file_surat' => 'nullable|file|mimes:pdf,jpg,jpeg,png,doc,docx|max:5120',
            'keterangan' => 'nullable|string',
            'diteruskan_ke_user_id' => 'nullable|exists:users,id_user',
        ];

        $messages = [];
        if ($isFakultasAtauRektorat) {
            $rules['penerima_ids'] = 'required|array|min:1';
            $rules['penerima_ids.*'] = 'required|integer|distinct';
            $messages['penerima_ids.required'] = 'Pilih minimal satu Pimpinan penerima surat masuk.';
            $messages['penerima_ids.min'] = 'Pilih minimal satu Pimpinan penerima surat masuk.';
        }

        $request->validate($rules, $messages);

        // Pastikan user non-admin punya unit
        if (! $user->isAdminRektorat() && ! $idUnit) {
            return back()->withErrors(['id_unit' => 'Akun Anda belum terhubung ke unit manapun. Hubungi Admin.'])->withInput();
        }

        $penerimaIds = [];
        if ($isFakultasAtauRektorat) {
            $penerimaIds = array_values(array_unique(array_map('intval', $request->input('penerima_ids', []))));
            $validPimpinanCount = User::whereIn('id_user', $penerimaIds)
                ->where('id_unit', $idUnit)
                ->where('id_role', 4)
                ->where('status', 'aktif')
                ->count();

            if ($validPimpinanCount !== count($penerimaIds)) {
                return back()->withErrors(['penerima_ids' => 'Pilihan pimpinan penerima tidak valid atau bukan pimpinan aktif di unit Anda.'])->withInput();
            }
        }

        $fileName = null;
        if ($request->hasFile('file_surat')) {
            $file = $request->file('file_surat');
            $extension = $file->extension() ?: 'pdf';
            $fileName = time().'_'.uniqid().'.'.$extension;
            $file->move(public_path('uploads/surat_masuk'), $fileName);
        }

        // Cek opsi teruskan langsung ke pimpinan saat input manual
        $langsungTeruskan = $request->boolean('teruskan_langsung', true); // default true: staff input surat untuk diteruskan ke pimpinan
        $targetPimpinanId = $request->filled('diteruskan_ke_user_id') ? (int) $request->diteruskan_ke_user_id : null;

        $suratMasuk = SuratMasuk::create([
            'no_surat_asal' => $request->no_surat_asal,
            'tanggal_surat' => $request->tanggal_surat,
            'tanggal_terima' => $request->tanggal_terima,
            'asal_surat' => $request->asal_surat,
            'perihal' => $request->perihal,
            'kategori_id' => $request->kategori_id,
            'jenis_surat_id' => $request->jenis_surat_id,
            'id_unit' => $idUnit,
            'file_surat' => $fileName,
            'keterangan' => $request->keterangan,
            'status_arsip' => 'belum_ditinjau',
            'dicatat_oleh' => $user->id_user,
            'dibaca_pada' => null, // Surat baru belum dibaca oleh pimpinan/penerima
            'dibaca_oleh' => null,
            'sudah_diteruskan_ke_pimpinan' => $langsungTeruskan,
            'diteruskan_oleh' => $langsungTeruskan ? $user->id_user : null,
            'diteruskan_ke_user_id' => $langsungTeruskan ? $targetPimpinanId : null,
            'diteruskan_pada' => $langsungTeruskan ? now() : null,
        ]);

        if ($isFakultasAtauRektorat && ! empty($penerimaIds)) {
            $suratMasuk->penerima()->sync($penerimaIds);
        }

        $targetPimpinanUntukEmail = null;
        if ($langsungTeruskan) {
            // Kirim notifikasi ke pimpinan unit
            $pimpinanQuery = User::where('id_unit', $idUnit)
                ->where('id_role', 4) // pimpinan
                ->where('status', 'aktif');

            if ($isFakultasAtauRektorat && ! empty($penerimaIds)) {
                $pimpinanQuery->whereIn('id_user', $penerimaIds);
            } elseif ($targetPimpinanId) {
                $pimpinanQuery->where('id_user', $targetPimpinanId);
            }

            $targetPimpinan = $pimpinanQuery->get();
            $targetPimpinanUntukEmail = ($isFakultasAtauRektorat && ! empty($penerimaIds)) ? $targetPimpinan : null;

            foreach ($targetPimpinan as $pim) {
                Notifikasi::create([
                    'user_id' => $pim->id_user,
                    'sender_id' => $user->id_user,
                    'judul' => 'Surat Masuk Baru Diteruskan',
                    'pesan' => "Staff TU ({$user->name}) telah menginput dan meneruskan surat masuk: '{$suratMasuk->perihal}' kepada Anda.",
                    'tipe' => 'info',
                    'url' => route('surat-masuk.show', $suratMasuk->id_surat_masuk),
                    'is_read' => false,
                ]);
            }
        }

        // Kirim notifikasi email ke pimpinan unit terkait
        $this->kirimEmailSuratMasukBaru($suratMasuk->load('unit'), $targetPimpinanUntukEmail);

        $pesanSukses = $langsungTeruskan
            ? 'Surat masuk berhasil diinput dan langsung diteruskan ke Pimpinan.'
            : 'Surat masuk berhasil dicatat ke sistem.';

        return redirect()->route('surat-masuk.index')->with('success', $pesanSukses);
    }

    public function show($id)
    {
        $user = Auth::user();
        $surat = SuratMasuk::with(['unit', 'kategori', 'jenisSurat', 'pencatat', 'pembaca', 'riwayatBaca', 'penerima', 'disposisi.tujuan.penerimaUser', 'disposisi.tujuan.penerimaUnit', 'disposisi.pengirim'])->findOrFail($id);
        $this->authorize('view', $surat);

        // Jika pimpinan membuka surat masuk unitnya, verifikasi akses spesifik jika diteruskan ke pimpinan tertentu (aturan lama)
        if ($user->isPimpinan() && ! $user->isAdminRektorat() && $user->id_unit == $surat->id_unit) {
            if (! $surat->penerima()->exists() && $surat->diteruskan_ke_user_id && $surat->diteruskan_ke_user_id !== $user->id_user) {
                abort(403, 'Surat masuk ini telah diteruskan secara khusus kepada pimpinan lain di unit Anda.');
            }
        }

        // Catat pembacaan secara independen untuk setiap user (TU maupun Pimpinan)
        if ($user) {
            SuratMasukBaca::firstOrCreate(
                [
                    'surat_masuk_id' => $surat->id_surat_masuk,
                    'user_id' => $user->id_user,
                ],
                [
                    'dibaca_pada' => now(),
                ]
            );

            // Jika belum ada dibaca_pada global, simpan pembaca pertama
            if (! $surat->dibaca_pada) {
                $surat->update([
                    'dibaca_pada' => now(),
                    'dibaca_oleh' => $user->id_user,
                ]);

                // Update juga status pada surat keluar asal jika ada
                $skAsal = $surat->suratKeluarAsal;
                if (! $skAsal && $surat->no_surat_asal) {
                    $skAsal = SuratKeluar::whereHas('nomorSurat', function ($q) use ($surat) {
                        $q->where('nomor_surat', $surat->no_surat_asal);
                    })->first();
                }

                if ($skAsal && in_array($skAsal->status_penerimaan, ['terkirim', null])) {
                    $skAsal->update([
                        'status_penerimaan' => 'sudah_dibaca',
                        'diterima_pada' => now(),
                        'diterima_oleh' => $user->id_user,
                    ]);
                }
            }

            // Tandai notifikasi terkait surat masuk ini yang ditujukan ke user ini sebagai sudah dibaca
            Notifikasi::where('user_id', $user->id_user)
                ->where('url', 'like', '%surat-masuk/'.$surat->id_surat_masuk.'%')
                ->where('is_read', false)
                ->update(['is_read' => true]);
        }

        $usersUnit = User::where('status', 'aktif')->get();
        $unitList = Unit::where('status', 'aktif')->get();
        $kop = PengaturanSurat::getKop($surat->id_unit ?? $user->id_unit);
        $format = PengaturanSurat::getFormat($surat->id_unit ?? $user->id_unit);

        // Daftar pimpinan di unit ini (jika TU ingin meneruskan spesifik ke pimpinan tertentu)
        $pimpinanUnit = collect();
        if ($user && $user->isStaffTu()) {
            $pimpinanUnit = User::where('id_unit', $user->id_unit)
                ->where('id_role', 4)
                ->where('status', 'aktif')
                ->orderBy('nama', 'asc')
                ->get();
        }

        return view('surat_masuk.show', compact('surat', 'usersUnit', 'unitList', 'kop', 'format', 'pimpinanUnit'));
    }

    public function edit($id)
    {
        $user = Auth::user();

        if (! $user->isAdminRektorat() && ! $user->isStaffTu()) {
            return back()->with('error', 'Anda tidak memiliki izin untuk mengedit surat masuk.');
        }

        $surat = SuratMasuk::with(['unit', 'penerima'])->findOrFail($id);
        $this->authorize('update', $surat);

        if (! $surat->canBeEditedBy($user)) {
            return back()->with('error', 'Surat masuk ini berasal dari unit lain/disposisi resmi sehingga pihak penerima tidak dapat mengubah data surat.');
        }

        $kategoriList = KategoriSurat::all();
        $jenisList = JenisSurat::all();
        $unitList = Unit::all();

        $showPilihPimpinan = $user->isStaffTu() && $surat->unit && in_array($surat->unit->level, ['fakultas', 'rektorat'], true) && ! $surat->isDariUnitLain();
        $pimpinanList = $showPilihPimpinan
            ? User::where('id_unit', $surat->id_unit)->where('id_role', 4)->where('status', 'aktif')->orderBy('nama', 'asc')->get()
            : collect();
        $selectedPenerimaIds = $surat->penerima->pluck('id_user')->map(fn ($v) => (int) $v)->all();
        $penerimaTerkunci = $surat->disposisi()->exists() || $surat->status_arsip === 'diarsipkan';

        return view('surat_masuk.edit', compact('surat', 'kategoriList', 'jenisList', 'unitList', 'showPilihPimpinan', 'pimpinanList', 'selectedPenerimaIds', 'penerimaTerkunci'));
    }

    public function update(Request $request, $id)
    {
        $user = Auth::user();

        if (! $user->isAdminRektorat() && ! $user->isStaffTu()) {
            return back()->with('error', 'Anda tidak memiliki izin untuk mengedit surat masuk.');
        }

        $surat = SuratMasuk::with(['unit', 'penerima'])->findOrFail($id);
        $this->authorize('update', $surat);

        if (! $surat->canBeEditedBy($user)) {
            return back()->with('error', 'Surat masuk ini berasal dari unit lain/disposisi resmi sehingga pihak penerima tidak dapat mengubah data surat.');
        }

        $showPilihPimpinan = $user->isStaffTu() && $surat->unit && in_array($surat->unit->level, ['fakultas', 'rektorat'], true) && ! $surat->isDariUnitLain();
        $penerimaTerkunci = $surat->disposisi()->exists() || $surat->status_arsip === 'diarsipkan';
        $oldPenerimaIds = $surat->penerima->pluck('id_user')->map(fn ($v) => (int) $v)->all();
        sort($oldPenerimaIds);

        if ($showPilihPimpinan && $penerimaTerkunci && $request->has('penerima_ids')) {
            $reqIds = array_values(array_unique(array_map('intval', $request->input('penerima_ids', []))));
            sort($reqIds);
            if ($reqIds !== $oldPenerimaIds) {
                abort(403, 'Pilihan pimpinan penerima tidak dapat diubah setelah surat didisposisikan atau diarsipkan.');
            }
        }

        $rules = [
            'no_surat_asal' => 'required|string|max:100',
            'tanggal_surat' => 'required|date',
            'tanggal_terima' => 'required|date',
            'asal_surat' => 'required|string|max:150',
            'perihal' => 'required|string|max:255',
            'kategori_id' => 'nullable|exists:kategori_surat,id_kategori',
            'jenis_surat_id' => 'nullable|exists:jenis_surat,id_jenis_surat',
            'id_unit' => 'required|exists:units,id_unit',
            'file_surat' => 'nullable|file|mimes:pdf,jpg,jpeg,png,doc,docx|max:5120',
            'keterangan' => 'nullable|string',
        ];

        $messages = [];
        if ($showPilihPimpinan && ! $penerimaTerkunci) {
            $rules['penerima_ids'] = 'required|array|min:1';
            $rules['penerima_ids.*'] = 'required|integer|distinct';
            $messages['penerima_ids.required'] = 'Pilih minimal satu Pimpinan penerima surat masuk.';
            $messages['penerima_ids.min'] = 'Pilih minimal satu Pimpinan penerima surat masuk.';
        }

        $request->validate($rules, $messages);

        $newPenerimaIds = $oldPenerimaIds;
        if ($showPilihPimpinan && ! $penerimaTerkunci) {
            $newPenerimaIds = array_values(array_unique(array_map('intval', $request->input('penerima_ids', []))));
            $validCount = User::whereIn('id_user', $newPenerimaIds)
                ->where('id_unit', $surat->id_unit)
                ->where('id_role', 4)
                ->where('status', 'aktif')
                ->count();

            if ($validCount !== count($newPenerimaIds)) {
                return back()->withErrors(['penerima_ids' => 'Pilihan pimpinan penerima tidak valid atau bukan pimpinan aktif di unit Anda.'])->withInput();
            }
        }

        $data = $request->only([
            'no_surat_asal', 'tanggal_surat', 'tanggal_terima', 'asal_surat',
            'perihal', 'kategori_id', 'jenis_surat_id', 'id_unit', 'keterangan',
        ]);

        if ($request->hasFile('file_surat')) {
            $file = $request->file('file_surat');
            $extension = $file->extension() ?: 'pdf';
            $fileName = time().'_'.uniqid().'.'.$extension;
            $file->move(public_path('uploads/surat_masuk'), $fileName);
            $data['file_surat'] = $fileName;
        }

        $surat->update($data);

        if ($showPilihPimpinan && ! $penerimaTerkunci) {
            $addedIds = array_values(array_diff($newPenerimaIds, $oldPenerimaIds));
            $removedIds = array_values(array_diff($oldPenerimaIds, $newPenerimaIds));

            $surat->penerima()->sync($newPenerimaIds);

            if (! empty($removedIds)) {
                Notifikasi::whereIn('user_id', $removedIds)
                    ->where('url', 'like', '%surat-masuk/'.$surat->id_surat_masuk.'%')
                    ->where('is_read', false)
                    ->delete();
            }

            if (! empty($addedIds)) {
                $addedUsers = User::whereIn('id_user', $addedIds)->get();
                foreach ($addedUsers as $pim) {
                    Notifikasi::create([
                        'user_id' => $pim->id_user,
                        'sender_id' => $user->id_user,
                        'judul' => 'Surat Masuk Baru Diteruskan',
                        'pesan' => "Staff TU ({$user->name}) telah menginput dan meneruskan surat masuk: '{$surat->perihal}' kepada Anda.",
                        'tipe' => 'info',
                        'url' => route('surat-masuk.show', $surat->id_surat_masuk),
                        'is_read' => false,
                    ]);
                }
                $this->kirimEmailSuratMasukBaru($surat->load('unit'), $addedUsers);
            }
        }

        return redirect()->route('surat-masuk.show', $surat->id_surat_masuk)->with('success', 'Data surat masuk berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $user = Auth::user();

        if (! $user->isAdminRektorat() && ! $user->isStaffTu()) {
            return back()->with('error', 'Anda tidak memiliki izin untuk menghapus surat masuk.');
        }

        $surat = SuratMasuk::findOrFail($id);
        $this->authorize('delete', $surat);

        // Surat hasil disposisi atau surat dari unit lain tidak boleh dihapus penerima
        if (! $surat->canBeEditedBy($user)) {
            return back()->with('error', 'Surat masuk ini berasal dari unit lain/disposisi resmi sehingga pihak penerima tidak dapat menghapusnya.');
        }

        $surat->delete();

        return redirect()->route('surat-masuk.index')->with('success', 'Surat masuk berhasil dihapus.');
    }

    public function arsipkan($id)
    {
        if (Auth::user()->isAdminRektorat()) {
            abort(403, 'Akses ditolak.');
        }

        $surat = SuratMasuk::findOrFail($id);

        // Validasi: Jika surat memiliki disposisi keluar, pastikan semua disposisi sudah selesai ditindaklanjuti
        $disposisiKeluar = $surat->disposisi->flatMap->tujuan;
        if ($disposisiKeluar->isNotEmpty()) {
            $semuaSelesai = $disposisiKeluar->every(fn ($t) => in_array($t->status, ['selesai', 'diarsipkan']));
            if (! $semuaSelesai) {
                return back()->with('error', 'Surat masuk belum dapat diarsipkan karena lembar disposisi belum selesai ditindaklanjuti oleh penerima.');
            }
        }

        // Jika surat masuk berasal dari disposisi unit lain, pastikan lembar disposisi asal sudah berstatus selesai
        if ($surat->asal_disposisi_id) {
            $asalDt = DisposisiTujuan::find($surat->asal_disposisi_id);
            if ($asalDt && ! in_array($asalDt->status, ['selesai', 'diarsipkan'])) {
                return back()->with('error', 'Surat masuk ini berasal dari disposisi atasan yang belum selesai ditindaklanjuti.');
            }
        }

        $surat->update(['status_arsip' => 'diarsipkan']);

        // Jika surat diarsipkan, berarti urusan telah selesai/ditindaklanjuti.
        // Hapus status belum dibaca pada semua notifikasi yang mengarah ke surat masuk ini.
        Notifikasi::where('url', 'like', '%surat-masuk/'.$surat->id_surat_masuk.'%')
            ->where('is_read', false)
            ->update(['is_read' => true]);

        return back()->with('success', 'Surat berhasil diarsipkan.');
    }

    /**
     * Teruskan surat masuk langsung ke pimpinan unit (HANYA untuk alur Disposisi Masuk).
     * Sesuai BUG 1: Surat masuk reguler & tembusan langsung terkirim otomatis ke pimpinan dan TU,
     * sehingga aksi meneruskan pada surat masuk reguler ditolak dengan 403.
     */
    public function teruskanKePimpinan(Request $request, $id)
    {
        $user = Auth::user();
        if ($user->isAdminRektorat()) {
            abort(403, 'Akses ditolak.');
        }

        if (! $user->isStaffTu()) {
            return back()->with('error', 'Hanya Staff TU / Sekretaris yang dapat meneruskan surat ke pimpinan.');
        }

        $surat = SuratMasuk::findOrFail($id);

        // Validasi BUG 1: Tolak permintaan teruskan untuk surat masuk biasa atau tembusan
        if (empty($surat->asal_disposisi_id)) {
            abort(403, 'Akses ditolak. Surat masuk reguler dan tembusan langsung diterima bersamaan oleh TU dan Pimpinan sehingga tidak memerlukan aksi penerusan.');
        }

        if (! $user->isAdminRektorat() && $user->id_unit !== $surat->id_unit) {
            return back()->with('error', 'Anda tidak memiliki hak akses terhadap surat masuk unit ini.');
        }

        if (! $surat->dibaca_pada) {
            $surat->update([
                'dibaca_pada' => now(),
                'dibaca_oleh' => $user->id_user,
            ]);
        }

        // Jika surat berasal dari disposisi, periksa apakah DT-nya sudah selesai (re-aktivasi diizinkan)
        $isDisposisiSurat = ! empty($surat->asal_disposisi_id);
        $dtAsal = $isDisposisiSurat ? DisposisiTujuan::find($surat->asal_disposisi_id) : null;
        $dtSudahSelesai = $dtAsal && $dtAsal->status === 'selesai';

        // Jika sudah diteruskan sebelumnya DAN bukan kondisi re-aktivasi disposisi yang selesai, tolak
        if ($surat->sudah_diteruskan_ke_pimpinan && ! $dtSudahSelesai) {
            return back()->with('info', 'Surat masuk ini sudah diteruskan ke pimpinan sebelumnya.');
        }

        // Jika sudah diteruskan sebelumnya tapi DT sudah selesai, izinkan re-aktivasi:
        // reset forward flag agar bisa diteruskan ulang ke pimpinan
        if ($surat->sudah_diteruskan_ke_pimpinan && $dtSudahSelesai) {
            $surat->update(['sudah_diteruskan_ke_pimpinan' => false]);
        }

        // Ambil ID pimpinan tujuan (bisa array diteruskan_ke_user_ids[] atau fallback single diteruskan_ke_user_id)
        $targetUserIds = [];
        if ($request->has('diteruskan_ke_user_ids') && is_array($request->diteruskan_ke_user_ids)) {
            $targetUserIds = array_map('intval', $request->diteruskan_ke_user_ids);
        } elseif ($request->filled('diteruskan_ke_user_id')) {
            $targetUserIds = [(int) $request->diteruskan_ke_user_id];
        }

        // Validasi backend: seluruh target tujuan harus merupakan pimpinan aktif di unit TU yang bersangkutan
        $validPimpinanList = User::where('id_unit', $surat->id_unit)
            ->where('id_role', 4) // pimpinan
            ->where('status', 'aktif')
            ->get();

        if ($validPimpinanList->isEmpty()) {
            return back()->with('error', 'Unit Anda tidak memiliki pimpinan aktif yang terdaftar.');
        }

        if (empty($targetUserIds)) {
            if ($validPimpinanList->count() === 1) {
                $targetUserIds = [$validPimpinanList->first()->id_user];
            } else {
                return back()->with('error', 'Pilih minimal satu pimpinan tujuan.');
            }
        }

        $validIds = $validPimpinanList->pluck('id_user')->toArray();
        foreach ($targetUserIds as $tid) {
            if (! in_array($tid, $validIds, true)) {
                return back()->with('error', 'Tujuan penerusan tidak valid (bukan pimpinan aktif di unit Anda).');
            }
        }

        $isDisposisi = ! empty($surat->asal_disposisi_id);

        return DB::transaction(function () use ($surat, $user, $targetUserIds, $validPimpinanList, $isDisposisi) {
            $judulNotif = $surat->is_tembusan
                ? 'Surat Tembusan Baru Diteruskan'
                : ($isDisposisi ? 'Disposisi Masuk Baru Diteruskan' : 'Surat Masuk Baru Diteruskan');

            $pesanNotif = $surat->is_tembusan
                ? "Staff TU ({$user->name}) telah meneruskan surat tembusan: '{$surat->perihal}' kepada Anda (hanya informasi)."
                : ($isDisposisi
                    ? "Staff TU ({$user->name}) telah meneruskan disposisi masuk: '{$surat->perihal}' kepada Anda."
                    : "Staff TU ({$user->name}) telah meneruskan surat masuk: '{$surat->perihal}' kepada Anda.");

            if ($surat->is_tembusan) {
                // Khusus surat TEMBUSAN:
                // Setiap pimpinan yang dipilih mendapatkan salinan mandiri dengan dibaca_pada = null,
                // sehingga pimpinan A membaca surat tidak memengaruhi notifikasi pimpinan B.
                $firstPimpinanId = array_shift($targetUserIds);

                // Pimpinan pertama menggunakan record surat yang ada, namun dibaca_pada di-reset ke null
                // agar status baca milik TU tidak terbawa ke akun pimpinan
                $surat->update([
                    'sudah_diteruskan_ke_pimpinan' => true,
                    'diteruskan_oleh' => $user->id_user,
                    'diteruskan_ke_user_id' => $firstPimpinanId,
                    'diteruskan_pada' => now(),
                    'dibaca_pada' => null,
                    'dibaca_oleh' => null,
                    'status_arsip' => 'belum_ditinjau',
                ]);

                Notifikasi::create([
                    'user_id' => $firstPimpinanId,
                    'sender_id' => $user->id_user,
                    'judul' => $judulNotif,
                    'pesan' => $pesanNotif,
                    'tipe' => 'info',
                    'url' => route('surat-masuk.show', $surat->id_surat_masuk),
                    'is_read' => false,
                ]);

                // Pimpinan berikutnya mendapatkan salinan (clone) surat tembusan mandiri
                if (! empty($targetUserIds)) {
                    foreach ($targetUserIds as $extraPimId) {
                        $salinanTembusan = SuratMasuk::create([
                            'no_surat_asal' => $surat->no_surat_asal,
                            'tanggal_surat' => $surat->tanggal_surat,
                            'tanggal_terima' => $surat->tanggal_terima,
                            'asal_surat' => $surat->asal_surat,
                            'perihal' => $surat->perihal,
                            'kategori_id' => $surat->kategori_id,
                            'jenis_surat_id' => $surat->jenis_surat_id,
                            'id_unit' => $surat->id_unit,
                            'file_surat' => $surat->file_surat,
                            'keterangan' => $surat->keterangan,
                            'is_tembusan' => true,
                            'surat_keluar_id' => $surat->surat_keluar_id,
                            'sudah_diteruskan_ke_pimpinan' => true,
                            'diteruskan_oleh' => $user->id_user,
                            'diteruskan_ke_user_id' => $extraPimId,
                            'diteruskan_pada' => now(),
                            'dibaca_pada' => null,
                            'dibaca_oleh' => null,
                            'status_arsip' => 'belum_ditinjau',
                            'dicatat_oleh' => $surat->dicatat_oleh ?: $user->id_user,
                        ]);

                        Notifikasi::create([
                            'user_id' => $extraPimId,
                            'sender_id' => $user->id_user,
                            'judul' => $judulNotif,
                            'pesan' => $pesanNotif,
                            'tipe' => 'info',
                            'url' => route('surat-masuk.show', $salinanTembusan->id_surat_masuk),
                            'is_read' => false,
                        ]);
                    }
                }

                $semuaTargetUserIds = array_merge([$firstPimpinanId], $targetUserIds);
                $targetPimpinan = $validPimpinanList->whereIn('id_user', $semuaTargetUserIds);
                $namaPenerima = $targetPimpinan->pluck('name')->implode(', ');

                return redirect()->route('surat-masuk.index')->with('success', "Surat tembusan berhasil diteruskan langsung ke Surat Masuk {$namaPenerima}.");
            }

            // Untuk surat masuk BIASA / DISPOSISI:
            $diteruskanKeUserId = count($targetUserIds) === 1 ? $targetUserIds[0] : null;

            $surat->update([
                'sudah_diteruskan_ke_pimpinan' => true,
                'diteruskan_oleh' => $user->id_user,
                'diteruskan_ke_user_id' => $diteruskanKeUserId,
                'diteruskan_pada' => now(),
                'status_arsip' => 'belum_ditinjau',
            ]);

            // Jika surat masuk ini berasal dari disposisi, reset status DisposisiTujuan-nya ke belum_diproses
            if ($isDisposisi) {
                $dtTarget = DisposisiTujuan::find($surat->asal_disposisi_id);
                if ($dtTarget) {
                    TindakLanjut::where('id_disposisi_tujuan', $dtTarget->id_disposisi_tujuan)->delete();
                    $dtTarget->update(['status' => 'belum_diproses']);
                }
            }

            $targetPimpinan = $validPimpinanList->whereIn('id_user', $targetUserIds);
            foreach ($targetPimpinan as $pim) {
                Notifikasi::create([
                    'user_id' => $pim->id_user,
                    'sender_id' => $user->id_user,
                    'judul' => $judulNotif,
                    'pesan' => $pesanNotif,
                    'tipe' => 'info',
                    'url' => $isDisposisi ? route('disposisi.show', $surat->asal_disposisi_id) : route('surat-masuk.show', $surat->id_surat_masuk),
                    'is_read' => false,
                ]);
            }

            $namaPenerima = $targetPimpinan->pluck('name')->implode(', ');
            $pesanSukses = $isDisposisi
                ? "Disposisi berhasil diteruskan langsung ke Disposisi Masuk {$namaPenerima}."
                : "Surat masuk berhasil diteruskan langsung ke Surat Masuk {$namaPenerima}.";

            return back()->with('success', $pesanSukses);
        });
    }

    /**
     * Kirim notifikasi email ke pimpinan unit saat ada surat masuk baru.
     */
    private function kirimEmailSuratMasukBaru(SuratMasuk $suratMasuk, ?\Illuminate\Support\Collection $targetUsers = null): void
    {
        try {
            if (! $suratMasuk->id_unit) {
                return;
            }

            if ($targetUsers !== null) {
                $pimpinanList = $targetUsers->filter(fn ($u) => ! empty($u->email));
            } elseif ($suratMasuk->penerima()->exists()) {
                $pimpinanList = $suratMasuk->penerima()
                    ->whereNotNull('email')
                    ->where('email', '!=', '')
                    ->get();
            } else {
                // Cari semua pimpinan aktif di unit penerima yang memiliki alamat email
                $pimpinanList = User::where('id_unit', $suratMasuk->id_unit)
                    ->where('id_role', 4)
                    ->where('status', 'aktif')
                    ->whereNotNull('email')
                    ->where('email', '!=', '')
                    ->get();
            }

            foreach ($pimpinanList as $pimpinan) {
                try {
                    Mail::to($pimpinan->email)->send(new SuratMasukBaruMail($suratMasuk, $pimpinan));
                } catch (\Throwable $e) {
                    Log::error('Gagal mengirim email surat masuk baru ke '.$pimpinan->email.': '.$e->getMessage());
                }
            }
        } catch (\Throwable $e) {
            Log::error('Gagal memproses pengiriman email surat masuk baru: '.$e->getMessage());
        }
    }
}
