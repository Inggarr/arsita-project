<?php

namespace App\Http\Controllers;

use App\Mail\PermohonanAccSuratMail;
use App\Models\AccSuratKeluar;
use App\Models\FormatNomor;
use App\Models\JenisSurat;
use App\Models\KategoriSurat;
use App\Models\Notifikasi;
use App\Models\PengaturanSurat;
use App\Models\SifatSurat;
use App\Models\SuratKeluar;
use App\Models\Unit;
use App\Models\User;
use App\Services\ArsitaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SuratKeluarController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $query = SuratKeluar::with(['unit', 'kategori', 'jenisSurat', 'pembuat', 'nomorSurat', 'persetujuan']);

        if (! $user->isAdminRektorat() && $user->id_unit) {
            $query->where('id_unit', $user->id_unit);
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
        $kategoriList = KategoriSurat::all();
        $jenisList = JenisSurat::all();
        $unitList = Unit::all();
        $sifatList = SifatSurat::where('aktif', true)->get();
        $kop = PengaturanSurat::getKop($user->id_unit);
        $format = PengaturanSurat::getFormat($user->id_unit);

        return view('surat_keluar.create', compact('kategoriList', 'jenisList', 'unitList', 'sifatList', 'user', 'kop', 'format'));
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        $defaultUnitId = $user->id_unit ?: 1;

        $request->validate([
            'id_unit' => 'nullable|exists:units,id_unit',
            'tujuan_unit_id' => 'nullable|exists:units,id_unit',
            'kategori_id' => 'nullable|exists:kategori_surat,id_kategori',
            'jenis_surat_id' => 'required|exists:jenis_surat,id_jenis_surat',
            'sifat' => 'required|string|max:50',
            'tujuan' => 'required|string|max:255',
            'lampiran' => 'nullable|string|max:100',
            'perihal' => 'required|string|max:255',
            'isi_surat' => 'required|string',
            'tembusan' => 'nullable|string',
            'tanggal_draft' => 'required|date',
            'file_draft' => 'nullable|file|mimes:pdf,doc,docx|max:5120',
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

        $surat = SuratKeluar::create([
            'id_unit' => $unitId,
            'tujuan_unit_id' => $request->tujuan_unit_id,
            'kategori_id' => $request->kategori_id,
            'jenis_surat_id' => $request->jenis_surat_id,
            'sifat' => $request->sifat,
            'tujuan' => $request->tujuan,
            'lampiran' => $request->lampiran ?: '-',
            'perihal' => $request->perihal,
            'isi_surat' => $request->isi_surat,
            'tembusan' => $request->tembusan,
            'tanggal_draft' => $request->tanggal_draft,
            'file_draft' => $fileName,
            'status_surat' => $statusAwal,
            'dibuat_oleh' => $user->id_user,
        ]);

        if ($request->submit_action === 'ajukan') {
            $totalTahap = ArsitaService::hitungTahapAcc($surat->unit);
            for ($i = 1; $i <= $totalTahap; $i++) {
                AccSuratKeluar::create([
                    'id_surat_keluar' => $surat->id_surat_keluar,
                    'tahap_ke' => $i,
                    'status' => 'menunggu',
                ]);
            }

            // Kirim notifikasi email ke pimpinan tahap pertama
            $this->kirimEmailPermohonanAcc($surat);

            return redirect()->route('surat-keluar.show', $surat->id_surat_keluar)->with('success', "Draft surat keluar berhasil dibuat dan langsung diajukan ke pimpinan untuk ACC ({$totalTahap} tahap ACC).");
        }

        return redirect()->route('surat-keluar.show', $surat->id_surat_keluar)->with('success', 'Draft surat keluar berhasil dibuat.');
    }

    public function show($id)
    {
        $surat = SuratKeluar::with(['unit', 'tujuanUnit', 'kategori', 'jenisSurat', 'pembuat', 'nomorSurat', 'persetujuan.pemeriksa'])->findOrFail($id);
        $this->authorize('view', $surat);

        $user = Auth::user();

        // Cek format nomor preview
        $formatNomor = FormatNomor::where('id_unit', $surat->id_unit)
            ->where('id_jenis_surat', $surat->jenis_surat_id)
            ->first();

        $kop = PengaturanSurat::getKop($surat->id_unit);
        $format = PengaturanSurat::getFormat($surat->id_unit);

        return view('surat_keluar.show', compact('surat', 'user', 'formatNomor', 'kop', 'format'));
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
        $unitList = Unit::all();
        $sifatList = SifatSurat::where('aktif', true)->get();
        $kop = PengaturanSurat::getKop($surat->id_unit);
        $format = PengaturanSurat::getFormat($surat->id_unit);

        return view('surat_keluar.edit', compact('surat', 'kategoriList', 'jenisList', 'unitList', 'sifatList', 'kop', 'format'));
    }

    public function update(Request $request, $id)
    {
        $surat = SuratKeluar::findOrFail($id);
        $this->authorize('update', $surat);

        $request->validate([
            'id_unit' => 'nullable|exists:units,id_unit',
            'tujuan_unit_id' => 'nullable|exists:units,id_unit',
            'kategori_id' => 'nullable|exists:kategori_surat,id_kategori',
            'jenis_surat_id' => 'required|exists:jenis_surat,id_jenis_surat',
            'sifat' => 'required|string|max:50',
            'tujuan' => 'required|string|max:255',
            'lampiran' => 'nullable|string|max:100',
            'perihal' => 'required|string|max:255',
            'isi_surat' => 'required|string',
            'tembusan' => 'nullable|string',
            'tanggal_draft' => 'required|date',
            'file_draft' => 'nullable|file|mimes:pdf,doc,docx|max:5120',
        ]);

        $data = $request->only([
            'tujuan_unit_id', 'kategori_id', 'jenis_surat_id', 'sifat', 'tujuan',
            'lampiran', 'perihal', 'isi_surat', 'tembusan', 'tanggal_draft',
        ]);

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

        // Jika surat sedang dalam status revisi, tandai bahwa surat sudah melalui proses pengeditan
        if ($surat->status_surat === 'revisi') {
            $data['sudah_direvisi'] = true;
        }

        $surat->update($data);

        return redirect()->route('surat-keluar.show', $surat->id_surat_keluar)->with('success', 'Draft surat berhasil diperbarui. Silakan ajukan kembali untuk persetujuan (ACC).');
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

        $totalTahap = ArsitaService::hitungTahapAcc($surat->unit);

        // Bersihkan data acc lama jika sebelumnya ada revisi
        $surat->persetujuan()->delete();

        // Buat record ACC untuk tiap tahap
        for ($i = 1; $i <= $totalTahap; $i++) {
            AccSuratKeluar::create([
                'id_surat_keluar' => $surat->id_surat_keluar,
                'tahap_ke' => $i,
                'status' => 'menunggu',
            ]);
        }

        $surat->update([
            'status_surat' => 'menunggu_acc',
            'sudah_direvisi' => false, // Reset flag revisi untuk siklus berikutnya jika ada penolakan lagi
        ]);

        // Tandai notifikasi revisi terkait surat keluar ini sebagai selesai/read
        Notifikasi::where('url', 'like', '%surat-keluar/'.$surat->id_surat_keluar.'%')
            ->where('tipe', 'revisi')
            ->where('is_read', false)
            ->update(['is_read' => true]);

        // Kirim notifikasi email ke pimpinan tahap pertama
        $this->kirimEmailPermohonanAcc($surat);

        return back()->with('success', "Surat keluar berhasil diajukan untuk proses persetujuan ({$totalTahap} tahap ACC).");
    }

    public function cetak($id)
    {
        $surat = SuratKeluar::with(['unit', 'kategori', 'jenisSurat', 'nomorSurat', 'pembuat'])->findOrFail($id);
        $this->authorize('view', $surat);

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

            if ($firstAcc->disetujui_oleh) {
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
     * Arsipkan surat keluar yang sudah terbit / selesai
     */
    public function arsipkan($id)
    {
        $user = Auth::user();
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
