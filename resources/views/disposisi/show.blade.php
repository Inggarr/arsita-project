@extends('layouts.app')
@section('title', 'Detail Disposisi')
@section('content')
<div style="max-width: 860px;">
<div style="margin-bottom: 16px;">
    @if(Auth::user()->isAdminRektorat())
        @php
            $dtObj = $disposisiTujuan ?? ($dt ?? null);
            $pantauUnitId = $dtObj?->ke_unit_id ?: ($dtObj?->disposisi?->suratMasuk?->id_unit ?? null);
        @endphp
        <a href="{{ $pantauUnitId ? route('admin.pantau.disposisi.unit', $pantauUnitId) : route('admin.pantau.disposisi') }}" style="color: #64748b; text-decoration: none; font-size: 13px;">← Kembali ke Pemantauan Disposisi</a>
    @else
        <a href="{{ route('disposisi.index') }}" style="color: #64748b; text-decoration: none; font-size: 13px;">← Kembali ke Disposisi Masuk</a>
    @endif
</div>

@php
    $dt = $disposisiTujuan;
    $d  = $dt->disposisi;
    $sm = $d->suratMasuk;
@endphp

<div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 28px; margin-bottom: 20px;">
    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 18px;">
        <div>
            <h1 style="font-size: 19px; font-weight: 700; color: #0f172a; margin: 0 0 6px 0;">Detail Disposisi</h1>
            <p style="color: #64748b; font-size: 13px; margin: 0;">Surat: <strong>{{ $sm?->perihal ?? '—' }}</strong> ({{ $sm?->no_surat_asal }})</p>
        </div>
        {!! \App\Services\ArsitaService::badgeStatus($dt->status) !!}
    </div>

    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0; border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden; margin-bottom: 16px;">
        @php
            $rows = [
                ['Instruksi', $d->instruksi ?? '—'],
                ['Sifat Disposisi', ucfirst(str_replace('_',' ',$d->sifat))],
                ['Dari Pimpinan', $d->pengirim?->name ?? '—'],
                ['Tenggat Waktu', $d->tenggat_waktu ? \App\Services\ArsitaService::tglIndo($d->tenggat_waktu) : '—'],
                ['Tanggal Dikirim', \App\Services\ArsitaService::tglIndo($d->tanggal_kirim)],
                ['Catatan Tambahan', $d->catatan ?? '—'],
            ];
        @endphp
        @foreach($rows as $i => $row)
        <div style="padding: 12px 16px; {{ $i % 2 == 0 ? 'background: #f8fafc;' : '' }} border-bottom: 1px solid #f1f5f9;">
            <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: #94a3b8; margin-bottom: 4px;">{{ $row[0] }}</div>
            <div style="font-size: 14px; color: #0f172a; font-weight: 500;">{{ $row[1] }}</div>
        </div>
        @endforeach
    </div>

    @if($sm?->file_surat)
    <div style="margin-top: 16px; padding: 14px 16px; background: #eff6ff; border-radius: 8px; border: 1px solid #bfdbfe; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
        <div>
            <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: #3b82f6; margin-bottom: 4px;">Berkas Lampiran / Naskah Surat</div>
            <div style="font-size: 13px; color: #1e40af; font-weight: 600;">{{ $sm->file_surat }}</div>
        </div>
        <a href="{{ asset('uploads/surat_masuk/' . $sm->file_surat) }}" target="_blank" style="display: inline-flex; align-items: center; gap: 6px; padding: 6px 14px; background: #2563eb; color: #ffffff; border-radius: 6px; font-size: 12.5px; font-weight: 600; text-decoration: none;">
            <i class="bi bi-file-earmark-pdf-fill"></i> Buka Naskah Surat
        </a>
    </div>
    @endif

    @php
        // Cek apakah ada surat masuk di unit user ini yang berasal dari disposisi ini
        $suratMasukUnitIni = \App\Models\SuratMasuk::where('asal_disposisi_id', $dt->id_disposisi_tujuan)
            ->where('id_unit', Auth::user()->id_unit)
            ->first();
        $targetSuratMasukId = $suratMasukUnitIni ? $suratMasukUnitIni->id_surat_masuk : $sm?->id_surat_masuk;

        // Cek apakah user adalah staff TU di unit yang menerima disposisi
        $isStaffTuUnitPenerima = Auth::user()->isStaffTu() && $dt->ke_unit_id && $dt->ke_unit_id === Auth::user()->id_unit;
        // Cek apakah surat masuk unit sudah diteruskan ke pimpinan
        $sudahDiteruskanKePimpinan = $suratMasukUnitIni ? $suratMasukUnitIni->sudah_diteruskan_ke_pimpinan : false;
        // Jika DT sudah selesai, TU boleh teruskan ulang ke pimpinan (re-aktivasi)
        $dtSelesai = $dt->status === 'selesai';
        $bolehDiteruskanUlang = $isStaffTuUnitPenerima && $suratMasukUnitIni && $sudahDiteruskanKePimpinan && $dtSelesai;
        // Cek apakah user adalah pimpinan yang berwenang mendisposisikan lebih lanjut (bukan prodi yang merupakan tujuan akhir)
        // Sesuai Aturan 4: Jika user pimpinan SUDAH pernah mendisposisikan surat ini, tampilan BACA SAJA (tidak ada tombol disposisi lagi)
        $userSudahDisposisi = \App\Models\Disposisi::where('id_surat_masuk', $targetSuratMasukId)
            ->where('dari_user_id', Auth::id())
            ->exists();

        $canDisposisiLanjut = Auth::user()->isPimpinan()
            && $targetSuratMasukId
            && ! $userSudahDisposisi
            && (Auth::user()->unit?->level !== 'prodi' || ! $suratMasukUnitIni?->asal_disposisi_id);

        // Cari tahu apakah user ini adalah pengaju awal dari rantai surat disposisi ini
        $currDisp = $d;
        while ($currDisp && $currDisp->suratMasuk && $currDisp->suratMasuk->asal_disposisi_id) {
            $pDt = \App\Models\DisposisiTujuan::find($currDisp->suratMasuk->asal_disposisi_id);
            if ($pDt && $pDt->id_disposisi && $pDt->id_disposisi != $currDisp->id_disposisi) {
                $currDisp = \App\Models\Disposisi::find($pDt->id_disposisi);
            } else {
                break;
            }
        }
        $isPengajuAwal = (Auth::id() === $currDisp?->dari_user_id)
            || (Auth::user()->id_unit && $currDisp?->pengirim && Auth::user()->id_unit === $currDisp->pengirim->id_unit)
            || Auth::user()->isAdminRektorat();

        // Apakah user saat ini adalah penerima akhir yang wajib mengisi laporan tindak lanjut?
        // Hanya penerima akhir:
        // 1. Individu penerima tugas langsung ($dt->tujuan_tipe === 'individu' && $dt->ke_user_id === Auth::id())
        // 2. ATAU Pimpinan unit tujuan akhir (tingkat prodi yang menerima disposisi unit)
        $isPenerimaAkhir = ($dt->tujuan_tipe === 'individu' && $dt->ke_user_id === Auth::id())
            || (Auth::user()->isPimpinan() && Auth::user()->unit?->level === 'prodi' && $dt->ke_unit_id === Auth::user()->id_unit);
    @endphp

    <div style="display: flex; gap: 12px; align-items: center; flex-wrap: wrap; margin-top: 16px;">
        @if($d->canBeTrackedBy(Auth::user()))
        <a href="{{ route('disposisi.lacak', $dt->id_disposisi_tujuan) }}" style="display: inline-flex; align-items: center; gap: 6px; padding: 7px 14px; background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; border-radius: 6px; font-size: 12.5px; font-weight: 600; text-decoration: none;">
            <i class="bi bi-geo-alt-fill"></i> Lacak Alur Disposisi
        </a>
        @endif

        <a href="{{ route('disposisi.surat', $dt->id_disposisi_tujuan) }}" style="display: inline-flex; align-items: center; gap: 6px; padding: 7px 14px; background: #f0fdf4; color: #166534; border: 1px solid #bbf7d0; border-radius: 6px; font-size: 12.5px; font-weight: 600; text-decoration: none;">
            <i class="bi bi-file-earmark-text-fill"></i> Lihat Detail Surat →
        </a>

        @if($isStaffTuUnitPenerima && $suratMasukUnitIni)
            @if($sudahDiteruskanKePimpinan && !$bolehDiteruskanUlang)
                <span style="display: inline-flex; align-items: center; gap: 6px; padding: 7px 14px; background: #e0f2fe; color: #0284c7; border: 1px solid #bae6fd; border-radius: 6px; font-size: 12.5px; font-weight: 600; margin-left: auto;">
                    <i class="bi bi-check-circle-fill"></i> Sudah Diteruskan ke Pimpinan
                </span>
            @else
                <form action="{{ route('surat-masuk.teruskan-pimpinan', $suratMasukUnitIni->id_surat_masuk) }}" method="POST" style="display: inline-flex; align-items: center; gap: 8px; margin-left: auto;">
                    @csrf
                    @if(isset($pimpinanUnit) && $pimpinanUnit->count() > 1)
                        <select name="diteruskan_ke_user_id" required style="padding: 7px 12px; border: 1.5px solid #0284c7; border-radius: 6px; font-size: 12.5px; font-weight: 600; color: #0f172a; background: #ffffff;">
                            <option value="">-- Pilih Pimpinan Tujuan --</option>
                            @foreach($pimpinanUnit as $pim)
                                <option value="{{ $pim->id_user }}">{{ $pim->nama ?: $pim->name }}</option>
                            @endforeach
                        </select>
                    @endif
                    <button type="submit" class="btn btn-primary"
                        data-confirm="Teruskan surat disposisi ini langsung ke Pimpinan?"
                        data-confirm-title="Teruskan ke Pimpinan"
                        data-confirm-type="info"
                        data-confirm-btn="Ya, Teruskan"
                        style="display: inline-flex; align-items: center; gap: 6px; padding: 7px 14px; background: #0284c7; color: #fff; border: none; border-radius: 6px; font-size: 12.5px; font-weight: 600; cursor: pointer;">
                        <i class="bi bi-send-fill"></i> {{ $bolehDiteruskanUlang ? 'Teruskan Ulang ke Pimpinan' : 'Teruskan ke Pimpinan' }}
                    </button>
                </form>
            @endif
        @elseif($canDisposisiLanjut)
            <a href="{{ route('disposisi.create', $targetSuratMasukId) }}" style="display: inline-flex; align-items: center; gap: 6px; padding: 7px 14px; background: #047857; color: #fff; border-radius: 6px; font-size: 12.5px; font-weight: 600; text-decoration: none; margin-left: auto;">
                <i class="bi bi-arrow-left-right"></i> Teruskan Disposisi →
            </a>
        @endif

        @if($dt->status === 'selesai' && !Auth::user()->isAdminRektorat())
            <form action="{{ route('disposisi.arsipkan', $dt->id_disposisi_tujuan) }}" method="POST" style="display:inline; margin-left: auto;">
                @csrf
                <input type="hidden" name="asal_arsip" value="disposisi_masuk">
                <button type="submit" style="display: inline-flex; align-items: center; gap: 6px; padding: 7px 14px; background: #334155; color: #fff; border: none; border-radius: 6px; font-size: 12.5px; font-weight: 600; cursor: pointer;">
                    <i class="bi bi-archive-fill"></i> Arsipkan Disposisi Ini
                </button>
            </form>
        @endif
    </div>
</div>

<!-- Riwayat Tindak Lanjut -->
<div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 24px; margin-bottom: 20px;">
    <h2 style="font-size: 16px; font-weight: 700; color: #0f172a; margin: 0 0 16px 0;">Riwayat Tindak Lanjut</h2>
    @forelse($dt->tindakLanjut as $tl)
    <div style="padding: 14px 16px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; margin-bottom: 10px;">
        <div style="font-size: 12px; color: #64748b; margin-bottom: 6px;">{{ \App\Services\ArsitaService::tglIndo($tl->tanggal_update) }}</div>
        <p style="font-size: 13px; color: #334155; margin: 0 0 8px 0;">{{ $tl->catatan }}</p>
        @if($tl->lampiran)
        <a href="{{ asset('uploads/tindak_lanjut/' . $tl->lampiran) }}" target="_blank" style="font-size: 12px; color: #2563eb; text-decoration: none; font-weight: 600;"><i class="bi bi-paperclip"></i> Lihat Lampiran</a>
        @endif
    </div>
    @empty
    <p style="color: #94a3b8; font-size: 13px; text-align: center; padding: 20px 0;">Belum ada laporan tindak lanjut.</p>
    @endforelse
</div>

<!-- Form Tindak Lanjut Baru (HANYA untuk Penerima Akhir: Pimpinan Unit Tujuan Akhir / Pegawai yang ditugaskan langsung) -->
@if($dt->status !== 'selesai' && $isPenerimaAkhir && !Auth::user()->isAdminRektorat())
<div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 24px;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
        <h2 style="font-size: 16px; font-weight: 700; color: #0f172a; margin: 0;">Kirim Laporan Hasil Tindak Lanjut</h2>
        <a href="{{ route('disposisi.surat', $dt->id_disposisi_tujuan) }}" target="_blank" style="font-size: 12.5px; color: #2563eb; text-decoration: none; font-weight: 600;">
            <i class="bi bi-file-earmark-text"></i> Buka Surat Asli di Tab Baru ↗
        </a>
    </div>
    <p style="font-size: 13px; color: #64748b; margin-top: -10px; margin-bottom: 16px;">
        Sebagai penerima akhir tugas disposisi ini, silakan sampaikan uraian hasil tindak lanjut beserta berkas lampiran. Pengiriman laporan ini akan menyelesaikan rantai disposisi dan terkirim otomatis ke pengaju surat.
    </p>
    <form action="{{ route('disposisi.tindak-lanjut', $dt->id_disposisi_tujuan) }}" method="POST" enctype="multipart/form-data">
        @csrf
        @if($errors->any())
        <div style="background: #fef2f2; border: 1px solid #fecaca; padding: 12px; border-radius: 8px; margin-bottom: 16px; font-size: 13px; color: #991b1b;">
            @foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach
        </div>
        @endif
        <div style="margin-bottom: 16px;">
            <label style="display: block; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 6px;">Uraian Tindak Lanjut / Catatan *</label>
            <textarea name="catatan" rows="4" required placeholder="Jelaskan tindakan yang telah diambil..." style="width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px; box-sizing: border-box; resize: vertical;">{{ old('catatan') }}</textarea>
        </div>
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 16px;">
            <div>
                <label style="display: block; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 6px;">Berkas Lampiran Laporan (opsional)</label>
                <input type="file" name="lampiran" style="width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px; box-sizing: border-box; background: #fff;">
                <small style="color: #64748b; font-size: 11.5px;">Format PDF, Gambar, atau Dokumen Word (maks 5MB)</small>
            </div>
            <div>
                <label style="display: block; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 6px;">Status Penyelesaian *</label>
                <select name="status" required style="width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px; box-sizing: border-box; background: #fff;">
                    <option value="selesai" selected>Selesai Ditindaklanjuti (Kirim Laporan)</option>
                    <option value="diproses" {{ $dt->status === 'diproses' ? 'selected' : '' }}>Masih Dalam Proses</option>
                </select>
            </div>
        </div>
        <button type="submit" style="padding: 11px 24px; background: #2563eb; color: #fff; border: none; border-radius: 8px; font-size: 14px; font-weight: 600; cursor: pointer;">
            <i class="bi bi-send-check-fill"></i> Kirim Laporan Tindak Lanjut
        </button>
    </form>
</div>
@endif

</div>
@endsection
