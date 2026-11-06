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
use App\Models\TindakLanjut;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SuratMasukController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $query = SuratMasuk::with(['unit', 'kategori', 'jenisSurat', 'pencatat', 'disposisi']);

        // Scope filter unit jika bukan admin_rektorat
        if (! $user->isAdminRektorat() && $user->id_unit) {
            $query->where('id_unit', $user->id_unit);
        }

        // Semua surat masuk yang merupakan hasil disposisi antar-unit dikelola di menu Disposisi Masuk,
        // BUKAN di menu Surat Masuk (berlaku untuk seluruh pihak, baik Staff TU maupun Pimpinan).
        $query->whereNull('asal_disposisi_id');

        // Pimpinan hanya boleh melihat surat masuk jika:
        // 1. Unit tidak memiliki staff TU (pimpinan langsung menerima semua surat masuk unitnya)
        // 2. Unit memiliki staff TU, dan surat SUDAH diteruskan ke pimpinan (sudah_diteruskan_ke_pimpinan = true)
        //    serta (diteruskan_ke_user_id IS NULL atau diteruskan_ke_user_id = user ini)
        if ($user->isPimpinan()) {
            $unitPunyaStaffTu = User::where('id_unit', $user->id_unit)
                ->where('id_role', 3) // staff_tu
                ->exists();

            if ($unitPunyaStaffTu) {
                $query->where('sudah_diteruskan_ke_pimpinan', true)
                    ->where(function ($q) use ($user) {
                        $q->whereNull('diteruskan_ke_user_id')
                            ->orWhere('diteruskan_ke_user_id', $user->id_user);
                    });
            }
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

        $suratMasuk = $query->latest('id_surat_masuk')->paginate(10)->withQueryString();
        $kategoriList = KategoriSurat::orderBy('nama_kategori', 'asc')->get();

        // Daftar pimpinan di unit user (untuk opsi pilihan teruskan jika unit punya banyak pimpinan)
        $pimpinanUnit = collect();
        if ($user->isStaffTu() || $user->isAdminUnit()) {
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

        return view('surat_masuk.create', compact('kategoriList', 'jenisList', 'unitList', 'isAdminRektorat', 'pimpinanList'));
    }

    public function store(Request $request)
    {
        $user = Auth::user();

        // Tentukan id_unit: admin rektorat pilih manual, user lain pakai unit sendiri
        $idUnit = $user->isAdminRektorat()
            ? $request->id_unit
            : $user->id_unit;

        $request->validate([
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
        ]);

        // Pastikan user non-admin punya unit
        if (! $user->isAdminRektorat() && ! $idUnit) {
            return back()->withErrors(['id_unit' => 'Akun Anda belum terhubung ke unit manapun. Hubungi Admin.'])->withInput();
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

        if ($langsungTeruskan) {
            // Kirim notifikasi ke pimpinan unit
            $pimpinanQuery = User::where('id_unit', $idUnit)
                ->where('id_role', 4) // pimpinan
                ->where('status', 'aktif');

            if ($targetPimpinanId) {
                $pimpinanQuery->where('id_user', $targetPimpinanId);
            }

            $targetPimpinan = $pimpinanQuery->get();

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
        $this->kirimEmailSuratMasukBaru($suratMasuk->load('unit'));

        $pesanSukses = $langsungTeruskan
            ? 'Surat masuk berhasil diinput dan langsung diteruskan ke Pimpinan.'
            : 'Surat masuk berhasil dicatat ke sistem.';

        return redirect()->route('surat-masuk.index')->with('success', $pesanSukses);
    }

    public function show($id)
    {
        $user = Auth::user();
        $surat = SuratMasuk::with(['unit', 'kategori', 'jenisSurat', 'pencatat', 'pembaca', 'disposisi.tujuan.penerimaUser', 'disposisi.tujuan.penerimaUnit', 'disposisi.pengirim'])->findOrFail($id);
        $this->authorize('view', $surat);

        // Jika pimpinan mencoba membuka surat masuk unitnya yang belum diteruskan oleh staff TU
        if ($user->isPimpinan() && ! $user->isAdminRektorat() && $user->id_unit == $surat->id_unit) {
            $unitPunyaStaffTu = User::where('id_unit', $user->id_unit)->where('id_role', 3)->exists();
            if ($unitPunyaStaffTu && (! $surat->sudah_diteruskan_ke_pimpinan || ($surat->diteruskan_ke_user_id && $surat->diteruskan_ke_user_id !== $user->id_user))) {
                abort(403, 'Surat masuk ini belum diteruskan oleh Staff TU / Sekretaris unit Anda kepada Anda.');
            }
        }

        // Jika user adalah anggota unit penerima dan surat belum ditandai dibaca
        if ($user && ($user->isAdminRektorat() || ($user->id_unit && $user->id_unit == $surat->id_unit))) {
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
        if ($user && ($user->isStaffTu() || $user->isAdminUnit())) {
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

        if (! $user->isAdminRektorat() && ! $user->isStaffTu() && ! $user->isAdminUnit()) {
            return back()->with('error', 'Anda tidak memiliki izin untuk mengedit surat masuk.');
        }

        $surat = SuratMasuk::findOrFail($id);
        $this->authorize('update', $surat);

        if (! $surat->canBeEditedBy($user)) {
            return back()->with('error', 'Surat masuk ini berasal dari unit lain/disposisi resmi sehingga pihak penerima tidak dapat mengubah data surat.');
        }

        $kategoriList = KategoriSurat::all();
        $jenisList = JenisSurat::all();
        $unitList = Unit::all();

        return view('surat_masuk.edit', compact('surat', 'kategoriList', 'jenisList', 'unitList'));
    }

    public function update(Request $request, $id)
    {
        $user = Auth::user();

        if (! $user->isAdminRektorat() && ! $user->isStaffTu() && ! $user->isAdminUnit()) {
            return back()->with('error', 'Anda tidak memiliki izin untuk mengedit surat masuk.');
        }

        $surat = SuratMasuk::findOrFail($id);
        $this->authorize('update', $surat);

        if (! $surat->canBeEditedBy($user)) {
            return back()->with('error', 'Surat masuk ini berasal dari unit lain/disposisi resmi sehingga pihak penerima tidak dapat mengubah data surat.');
        }

        $request->validate([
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
        ]);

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

        return redirect()->route('surat-masuk.show', $surat->id_surat_masuk)->with('success', 'Data surat masuk berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $user = Auth::user();

        if (! $user->isAdminRektorat() && ! $user->isStaffTu() && ! $user->isAdminUnit()) {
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
     * Teruskan surat masuk langsung ke pimpinan unit tanpa melalui lembar disposisi.
     */
    public function teruskanKePimpinan(Request $request, $id)
    {
        $user = Auth::user();

        if (! $user->isStaffTu() && ! $user->isAdminUnit() && ! $user->isAdminRektorat()) {
            return back()->with('error', 'Hanya Staff TU / Sekretaris yang dapat meneruskan surat ke pimpinan.');
        }

        $surat = SuratMasuk::findOrFail($id);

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

        $diteruskanKeUserId = $request->filled('diteruskan_ke_user_id') ? (int) $request->diteruskan_ke_user_id : null;

        $surat->update([
            'sudah_diteruskan_ke_pimpinan' => true,
            'diteruskan_oleh' => $user->id_user,
            'diteruskan_ke_user_id' => $diteruskanKeUserId,
            'diteruskan_pada' => now(),
            'status_arsip' => 'belum_ditinjau',
        ]);

        // Kirim notifikasi ke pimpinan yang dituju (atau seluruh pimpinan jika tidak dipilih spesifik)
        $pimpinanQuery = User::where('id_unit', $surat->id_unit)
            ->where('id_role', 4) // pimpinan
            ->where('status', 'aktif');

        if ($diteruskanKeUserId) {
            $pimpinanQuery->where('id_user', $diteruskanKeUserId);
        }

        $targetPimpinan = $pimpinanQuery->get();

        $isDisposisi = ! empty($surat->asal_disposisi_id);

        // Jika surat masuk ini berasal dari disposisi, reset status DisposisiTujuan-nya ke belum_diproses
        // dan hapus semua laporan tindak lanjut lama agar pimpinan bisa menindaklanjuti dari awal
        if ($isDisposisi) {
            $dtTarget = DisposisiTujuan::find($surat->asal_disposisi_id);
            if ($dtTarget) {
                // Hapus tindak lanjut lama agar tidak menampilkan laporan session sebelumnya
                TindakLanjut::where('id_disposisi_tujuan', $dtTarget->id_disposisi_tujuan)->delete();
                // Reset status ke belum_diproses supaya pimpinan melihatnya sebagai tugas baru
                $dtTarget->update(['status' => 'belum_diproses']);
            }
        }

        foreach ($targetPimpinan as $pim) {
            Notifikasi::create([
                'user_id' => $pim->id_user,
                'judul' => $isDisposisi ? 'Disposisi Masuk Baru Diteruskan' : 'Surat Masuk Baru Diteruskan',
                'pesan' => $isDisposisi
                    ? "Staff TU ({$user->name}) telah meneruskan disposisi masuk: '{$surat->perihal}' kepada Anda."
                    : "Staff TU ({$user->name}) telah meneruskan surat masuk: '{$surat->perihal}' kepada Anda.",
                'tipe' => 'info',
                'url' => $isDisposisi ? route('disposisi.show', $surat->asal_disposisi_id) : route('surat-masuk.show', $surat->id_surat_masuk),
                'is_read' => false,
            ]);
        }

        $namaPenerima = $diteruskanKeUserId && $targetPimpinan->first() ? $targetPimpinan->first()->name : 'Pimpinan';

        $pesanSukses = $isDisposisi
            ? "Disposisi berhasil diteruskan langsung ke Disposisi Masuk {$namaPenerima}."
            : "Surat masuk berhasil diteruskan langsung ke Surat Masuk {$namaPenerima}.";

        return back()->with('success', $pesanSukses);
    }

    /**
     * Kirim notifikasi email ke pimpinan unit saat ada surat masuk baru.
     */
    private function kirimEmailSuratMasukBaru(SuratMasuk $suratMasuk): void
    {
        try {
            if (! $suratMasuk->id_unit) {
                return;
            }

            // Cari pimpinan unit (role id 4 = pimpinan)
            $pimpinan = User::where('id_unit', $suratMasuk->id_unit)
                ->where('id_role', 4)
                ->first();

            if (! $pimpinan || ! $pimpinan->email) {
                return;
            }

            Mail::to($pimpinan->email)->send(new SuratMasukBaruMail($suratMasuk, $pimpinan));
        } catch (\Throwable $e) {
            Log::error('Gagal mengirim email surat masuk baru: '.$e->getMessage());
        }
    }
}
