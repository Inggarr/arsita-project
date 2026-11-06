@extends('layouts.app')
@section('title', 'Detail Disposisi')
@section('content')
<div style="max-width: 860px;">
<div style="margin-bottom: 16px;">
    <a href="{{ route('disposisi.index') }}" style="color: #64748b; text-decoration: none; font-size: 13px;">← Kembali ke Disposisi Masuk</a>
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
    @endphp

    <div style="display: flex; gap: 12px; align-items: center; flex-wrap: wrap;">
        @if($targetSuratMasukId)
        <a href="{{ route('surat-masuk.show', $targetSuratMasukId) }}" style="font-size: 13px; color: #2563eb; text-decoration: none; font-weight: 600;">
            <i class="bi bi-file-earmark-text-fill"></i> Lihat Detail Surat Masuk →
        </a>
        @endif

        @if($isStaffTuUnitPenerima && $suratMasukUnitIni)
            @if($sudahDiteruskanKePimpinan)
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
                        <i class="bi bi-send-fill"></i> Teruskan ke Pimpinan
                    </button>
                </form>
            @endif
        @elseif((Auth::user()->isPimpinan() || Auth::user()->isAdminRektorat() || Auth::user()->isAdminUnit()) && $targetSuratMasukId)
            <a href="{{ route('disposisi.create', $targetSuratMasukId) }}" style="display: inline-flex; align-items: center; gap: 6px; padding: 7px 14px; background: #047857; color: #fff; border-radius: 6px; font-size: 12.5px; font-weight: 600; text-decoration: none; margin-left: auto;">
                <i class="bi bi-arrow-left-right"></i> Teruskan Disposisi →
            </a>
        @endif

        @if($dt->status === 'selesai')
            <form action="{{ route('disposisi.arsipkan', $dt->id_disposisi_tujuan) }}" method="POST" style="display:inline; margin-left: auto;">
                @csrf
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

<!-- Form Tindak Lanjut Baru -->
@if($dt->status !== 'selesai')
    @php
        // Cek apakah ada syarat staff TU harus meneruskan ke pimpinan terlebih dahulu
        $perluDiteruskanDulu = $isStaffTuUnitPenerima && $suratMasukUnitIni && !$sudahDiteruskanKePimpinan;
    @endphp

    @if($perluDiteruskanDulu)
        <div style="background: #fffbeb; border: 1px solid #fef3c7; border-radius: 12px; padding: 20px; text-align: center;">
            <i class="bi bi-exclamation-triangle-fill" style="font-size: 28px; color: #d97706; display: block; margin-bottom: 8px;"></i>
            <h3 style="font-size: 15px; font-weight: 700; color: #92400e; margin: 0 0 6px 0;">Teruskan ke Pimpinan Terlebih Dahulu</h3>
            <p style="font-size: 13px; color: #78350f; margin: 0 0 14px 0;">
                Sebagai Staff TU / Sekretaris unit, Anda harus meneruskan surat disposisi ini kepada Pimpinan terlebih dahulu sebelum dapat mengirimkan laporan tindak lanjut.
            </p>
            <form action="{{ route('surat-masuk.teruskan-pimpinan', $suratMasukUnitIni->id_surat_masuk) }}" method="POST" style="display: inline-flex; align-items: center; gap: 8px;">
                @csrf
                @if(isset($pimpinanUnit) && $pimpinanUnit->count() > 1)
                    <select name="diteruskan_ke_user_id" required style="padding: 8px 12px; border: 1.5px solid #0284c7; border-radius: 6px; font-size: 13px; font-weight: 600; color: #0f172a; background: #ffffff;">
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
                    style="display: inline-flex; align-items: center; gap: 6px; padding: 8px 16px; background: #0284c7; color: #fff; border: none; border-radius: 6px; font-size: 13px; font-weight: 600; cursor: pointer;">
                    <i class="bi bi-send-fill"></i> Teruskan ke Pimpinan Sekarang
                </button>
            </form>
        </div>
    @else
        <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 24px;">
            <h2 style="font-size: 16px; font-weight: 700; color: #0f172a; margin: 0 0 16px 0;">Tambah Laporan Tindak Lanjut</h2>
            <form action="{{ route('disposisi.tindak-lanjut', $dt->id_disposisi_tujuan) }}" method="POST" enctype="multipart/form-data">
                @csrf
                @if($errors->any())
                <div style="background: #fef2f2; border: 1px solid #fecaca; padding: 12px; border-radius: 8px; margin-bottom: 16px; font-size: 13px; color: #991b1b;">
                    @foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach
                </div>
                @endif
                <div style="margin-bottom: 16px;">
                    <label style="display: block; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 6px;">Catatan / Laporan *</label>
                    <textarea name="catatan" rows="4" required style="width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px; box-sizing: border-box; resize: vertical;">{{ old('catatan') }}</textarea>
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 16px;">
                    <div>
                        <label style="display: block; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 6px;">Lampiran (opsional)</label>
                        <input type="file" name="lampiran" style="width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px; box-sizing: border-box; background: #fff;">
                    </div>
                    <div>
                        <label style="display: block; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 6px;">Update Status *</label>
                        <select name="status" required style="width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px; box-sizing: border-box; background: #fff;">
                            <option value="diproses" {{ $dt->status === 'diproses' ? 'selected' : '' }}>Sedang Diproses</option>
                            <option value="selesai">Selesai / Ditindaklanjuti</option>
                        </select>
                    </div>
                </div>
                <button type="submit" style="padding: 11px 24px; background: #2563eb; color: #fff; border: none; border-radius: 8px; font-size: 14px; font-weight: 600; cursor: pointer;"><i class="bi bi-save-fill"></i> Simpan Laporan</button>
            </form>
        </div>
    @endif
@endif

</div>
@endsection
