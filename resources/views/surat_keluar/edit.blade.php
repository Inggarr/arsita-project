@extends('layouts.app')
@section('title', 'Edit Surat Keluar')
@section('content')
<div style="max-width: 960px; margin: 0 auto;">
<div style="margin-bottom: 20px;">
    <a href="{{ route('surat-keluar.show', $surat->id_surat_keluar) }}" style="color: #64748b; text-decoration: none; font-size: 13px;">← Kembali ke Detail</a>
    <div style="display: flex; justify-content: space-between; align-items: flex-end; margin-top: 6px;">
        <div>
            <h1 style="font-size: 22px; font-weight: 700; color: #0f172a; margin: 0;">Edit Draft Surat Keluar</h1>
            <p style="font-size: 13px; color: #64748b; margin: 4px 0 0 0;">
                Unit Pembuat: <strong style="color: #1e3a8a;">{{ $surat->unit ? $surat->unit->nama_unit : 'Universitas' }}</strong> (Tercatat otomatis)
            </p>
        </div>
    </div>
</div>

<div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 28px; margin-bottom: 28px;">
<form action="{{ route('surat-keluar.update', $surat->id_surat_keluar) }}" method="POST" enctype="multipart/form-data">
@csrf @method('PUT')
@if($errors->any())
<div style="background: #fef2f2; border: 1px solid #fecaca; padding: 14px; border-radius: 8px; margin-bottom: 20px; font-size: 13px; color: #991b1b;">
    <ul style="margin: 0; padding-left: 18px;">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
</div>
@endif

@if($surat->status_surat === 'revisi')
    @php
        $catatanRevisi = $surat->catatan_revisi_terakhir;
        if (!$catatanRevisi && $surat->persetujuan->count()) {
            $lastTolak = $surat->persetujuan->where('status', 'ditolak')->last();
            $catatanRevisi = $lastTolak?->catatan_penolakan;
        }
    @endphp
    <div style="background: #fef2f2; border: 1.5px solid #fca5a5; border-radius: 10px; padding: 16px 20px; margin-bottom: 22px;">
        <div style="display: flex; align-items: flex-start; gap: 12px;">
            <div style="width: 32px; height: 32px; border-radius: 50%; background: #fee2e2; color: #dc2626; display: flex; align-items: center; justify-content: center; font-size: 16px; flex-shrink: 0; margin-top: 1px;">
                <i class="bi bi-arrow-counterclockwise"></i>
            </div>
            <div>
                <h4 style="margin: 0; font-size: 14px; font-weight: 700; color: #991b1b;">
                    Catatan Perbaikan dari Pimpinan:
                </h4>
                <div style="font-size: 13px; color: #7f1d1d; margin-top: 4px; line-height: 1.5; font-style: italic;">
                    "{{ $catatanRevisi ?: 'Perbaiki draf naskah dinas sebelum diajukan kembali.' }}"
                </div>
                <div style="font-size: 11.5px; color: #b91c1c; margin-top: 6px;">
                    <i class="bi bi-info-circle"></i> Setelah Anda menyimpan perubahan ini, status draf akan terbuka sehingga dapat diajukan kembali ke pimpinan.
                </div>
            </div>
        </div>
    </div>
@endif

@if(Auth::user()->isAdminRektorat())
<div style="margin-bottom: 18px; padding: 12px 16px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px;">
    <label style="display: block; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 6px;">Ubah Unit Pembuat (Khusus Hak Admin Rektorat)</label>
    <select name="id_unit" id="form_id_unit" style="width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px; box-sizing: border-box; background: #fff;">
        @foreach($unitList as $u)
            <option value="{{ $u->id_unit }}" data-nama="{{ $u->nama_unit }}" data-level="{{ $u->level }}" {{ old('id_unit', $surat->id_unit) == $u->id_unit ? 'selected' : '' }}>
                {{ $u->nama_unit }} (Kode: {{ $u->kode_unit }})
            </option>
        @endforeach
    </select>
</div>
@else
<input type="hidden" name="id_unit" id="form_id_unit" value="{{ $surat->id_unit }}">
@endif

<div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 18px;">
    <div>
        <label style="display: block; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 6px;">Jenis Surat *</label>
        <select name="jenis_surat_id" id="form_jenis_surat" required style="width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px; box-sizing: border-box; background: #fff;">
            @foreach($jenisList as $j)
                <option value="{{ $j->id_jenis_surat }}" data-nama="{{ $j->nama_jenis }}" {{ old('jenis_surat_id', $surat->jenis_surat_id) == $j->id_jenis_surat ? 'selected' : '' }}>{{ $j->nama_jenis }} ({{ $j->kode_jenis }})</option>
            @endforeach
        </select>
    </div>
    <div>
        <label style="display: block; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 6px;">Kategori</label>
        <select name="kategori_id" id="form_kategori_id" style="width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px; box-sizing: border-box; background: #fff;">
            <option value="">— Pilih —</option>
            @foreach($kategoriList as $k)
                <option value="{{ $k->id_kategori }}" {{ old('kategori_id', $surat->kategori_id) == $k->id_kategori ? 'selected' : '' }}>{{ $k->nama_kategori }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label style="display: block; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 6px;">Klasifikasi Keamanan / Sifat *</label>
        <select name="sifat" id="form_sifat" required style="width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px; box-sizing: border-box; background: #fff;">
            @if(isset($sifatList) && $sifatList->count())
                @foreach($sifatList as $sf)
                    <option value="{{ strtolower($sf->nama_sifat) }}" {{ old('sifat', strtolower((string) $surat->sifat)) === strtolower($sf->nama_sifat) ? 'selected' : '' }}>
                        {{ $sf->nama_sifat }} (Kode: {{ $sf->kode_sifat }})
                    </option>
                @endforeach
            @else
                <option value="biasa" {{ old('sifat', $surat->sifat) === 'biasa' ? 'selected' : '' }}>Biasa (Kode: B)</option>
                <option value="terbatas" {{ old('sifat', $surat->sifat) === 'terbatas' ? 'selected' : '' }}>Terbatas (Kode: T)</option>
                <option value="rahasia" {{ old('sifat', $surat->sifat) === 'rahasia' ? 'selected' : '' }}>Rahasia (Kode: R)</option>
                <option value="sangat_rahasia" {{ old('sifat', $surat->sifat) === 'sangat_rahasia' ? 'selected' : '' }}>Sangat Rahasia (Kode: SR)</option>
            @endif
        </select>
    </div>
    <div>
        <label style="display: block; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 6px;">Tanggal Surat *</label>
        @php
            $hariIniJakarta = \Carbon\Carbon::now('Asia/Jakarta')->toDateString();
            $hariIniIndo = \App\Services\ArsitaService::tglIndo($hariIniJakarta);
            $isTanggalOtomatis = \App\Models\PengaturanSurat::isTanggalSuratOtomatis($surat->id_unit);
            $defaultKota = $kop['kota'] ?? 'Cirebon';
        @endphp
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 14px;">
            <div>
                <label style="display: flex; align-items: center; gap: 6px; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 6px;">
                    <i class="bi bi-geo-alt-fill" style="color: #2563eb;"></i> Kota Surat
                </label>
                <input type="text" name="kota_surat" id="form_kota_surat" maxlength="100" value="{{ old('kota_surat', $surat->kota_surat ?: $defaultKota) }}" placeholder="Contoh: Cirebon" style="width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px; box-sizing: border-box;">
                @error('kota_surat') <span style="color: #dc2626; font-size: 12px;">{{ $message }}</span> @enderror
            </div>
            <div>
                <label style="display: flex; align-items: center; gap: 6px; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 6px;">
                    <i class="bi {{ $isTanggalOtomatis ? 'bi-lock-fill' : 'bi-calendar-event' }}" style="color: {{ $isTanggalOtomatis ? '#64748b' : '#2563eb' }};"></i> Tanggal Surat
                </label>
                @if($isTanggalOtomatis)
                    <div style="width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px; background: #f8fafc; color: #475569; box-sizing: border-box; display: flex; align-items: center; justify-content: space-between; user-select: none;">
                        <span>{{ $hariIniIndo }}</span>
                        <i class="bi bi-lock-fill" style="color: #94a3b8; font-size: 13px;"></i>
                    </div>
                    <small style="display: block; margin-top: 4px; color: #64748b; font-size: 11px;">Ditetapkan otomatis saat surat disetujui final</small>
                @else
                    <input type="date" name="tanggal_draft" id="form_tanggal_draft" min="{{ $hariIniJakarta }}" value="{{ old('tanggal_draft', $surat->tanggal_draft?->format('Y-m-d')) }}" required style="width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px; box-sizing: border-box;">
                    @error('tanggal_draft') <span style="color: #dc2626; font-size: 12px;">{{ $message }}</span> @enderror
                @endif
            </div>
        </div>
    </div>
</div>

<!-- Kotak Tujuan Surat dengan Fitur Rekomendasi Unit Pencarian ala Google -->
<div style="margin-top: 18px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 18px; position: relative;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
        <label style="font-size: 13px; font-weight: 700; color: #1e293b;">
            <i class="bi bi-geo-alt-fill" style="color: #2563eb;"></i> Kepada / Tujuan Surat *
        </label>
        <span style="font-size: 11px; background: #dbeafe; color: #1d4ed8; padding: 2px 8px; border-radius: 9999px; font-weight: 600;">
            <i class="bi bi-search"></i> Rekomendasi Unit Cerdas
        </span>
    </div>
    <p style="font-size: 12px; color: #64748b; margin: 0 0 10px 0;">
        Ketik nama instansi atau tujuan surat secara bebas. Jika Anda mengetik nama unit internal kampus, sistem otomatis menampilkan rekomendasi unit agar surat <strong>langsung terkirim otomatis</strong> saat disetujui.
    </p>

    <input type="hidden" name="tujuan_unit_id" id="tujuan_unit_id" value="{{ old('tujuan_unit_id', $surat->tujuan_unit_id) }}">

    <!-- Opsi Pilihan Tujuan: Single atau Multi-Unit Internal -->
    @php
        $isMultiTujuan = (is_array(old('multi_tujuan_unit_ids')) && count(old('multi_tujuan_unit_ids')) > 0)
            || (!empty($surat->multi_tujuan_unit_ids) && is_array($surat->multi_tujuan_unit_ids) && count($surat->multi_tujuan_unit_ids) > 1);
        $selectedMultiUnits = old('multi_tujuan_unit_ids', $surat->multi_tujuan_unit_ids ?? []);
        if (!is_array($selectedMultiUnits)) { $selectedMultiUnits = []; }
    @endphp
    <div style="margin-bottom: 12px; display: flex; gap: 14px; font-size: 13px;">
        <label style="display: flex; align-items: center; gap: 6px; cursor: pointer; color: #1e293b; font-weight: 600;">
            <input type="radio" name="tipe_tujuan_mode" id="mode_tujuan_single" value="single" {{ !$isMultiTujuan ? 'checked' : '' }} onchange="toggleTujuanMode()" style="accent-color: #2563eb;">
            Satu Tujuan (Teks Bebas / 1 Unit)
        </label>
        <label style="display: flex; align-items: center; gap: 6px; cursor: pointer; color: #1e293b; font-weight: 600;">
            <input type="radio" name="tipe_tujuan_mode" id="mode_tujuan_multi" value="multi" {{ $isMultiTujuan ? 'checked' : '' }} onchange="toggleTujuanMode()" style="accent-color: #2563eb;">
            Beberapa Unit Internal (Satu Surat per Unit)
        </label>
    </div>

    <!-- Container Input Tujuan Tunggal -->
    <div id="wrap_tujuan_single" style="{{ $isMultiTujuan ? 'display: none;' : '' }}">
        <div style="position: relative;">
            <input type="text" id="input_tujuan" name="tujuan" value="{{ old('tujuan', $surat->tujuan) }}" 
                   placeholder="Ketik tujuan surat... (cth: Yth. Dekan Fakultas Tarbiyah / Kepala Dinas...)" 
                   autocomplete="off" 
                   style="width: 100%; padding: 11px 14px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px; box-sizing: border-box; background: #fff;">
            
            <div id="unit_suggestions" style="display: none; position: absolute; top: 100%; left: 0; right: 0; background: #ffffff; border: 1px solid #cbd5e1; border-top: none; border-radius: 0 0 8px 8px; box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1); max-height: 220px; overflow-y: auto; z-index: 50;">
            </div>
        </div>

        <div id="selected_unit_badge" style="{{ $surat->tujuan_unit_id && $surat->tujuanUnit ? 'display: flex;' : 'display: none;' }} margin-top: 10px; font-size: 12px; background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; padding: 6px 12px; border-radius: 6px; align-items: center; justify-content: space-between;">
            <span><i class="bi bi-check-circle-fill"></i> Terhubung ke Unit Internal: <strong id="selected_unit_name">{{ $surat->tujuanUnit?->nama_unit }}</strong> (Surat akan terkirim otomatis ke Surat Masuk unit ini)</span>
            <button type="button" id="btn_clear_unit" style="background: none; border: none; color: #047857; cursor: pointer; font-size: 11px; text-decoration: underline;">Lepas Relasi</button>
        </div>

        <!-- Status teks netral saat mengetik tujuan bebas eksternal -->
        <div id="unmatched_unit_status" style="display: none; margin-top: 6px; font-size: 11.5px; color: #64748b; font-style: italic;">
            <i class="bi bi-info-circle"></i> Tidak ditemukan unit internal. Teks akan dipakai sebagai tujuan bebas dan tidak dikirim otomatis.
        </div>
    </div>

    <!-- Container Pilihan Beberapa Unit Internal -->
    <div id="wrap_tujuan_multi" style="{{ !$isMultiTujuan ? 'display: none;' : '' }}">
        <p style="font-size: 12px; color: #475569; margin: 0 0 8px 0;">
            Centang unit-unit tujuan di bawah. Setelah ACC, sistem akan <strong>otomatis menerbitkan 1 dokumen naskah dinas untuk masing-masing unit</strong> dengan nomor surat yang sama, dan "Yth." terisi pimpinan unit terkait:
        </p>
        <div style="max-height: 200px; overflow-y: auto; border: 1px solid #cbd5e1; border-radius: 8px; padding: 10px 14px; background: #fff; display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 8px;">
            @foreach($unitList as $u)
                <label style="display: flex; align-items: center; gap: 8px; font-size: 13px; color: #1e293b; cursor: pointer; margin: 0; padding: 4px 6px; border-radius: 4px;" onmouseover="this.style.background='#f8fafc'" onmouseout="this.style.background='transparent'">
                    <input type="checkbox" name="multi_tujuan_unit_ids[]" value="{{ $u->id_unit }}" data-nama="{{ $u->nama_unit }}" data-jabatan="{{ \App\Services\ArsitaService::getSebutanPimpinanUnit($u) }}" class="check-multi-unit" {{ in_array($u->id_unit, $selectedMultiUnits) ? 'checked' : '' }} style="cursor: pointer; accent-color: #2563eb;">
                    <span><strong>{{ $u->nama_unit }}</strong> <small style="color: #64748b;">(Yth. {{ \App\Services\ArsitaService::getSebutanPimpinanUnit($u) }})</small></span>
                </label>
            @endforeach
        </div>
    </div>
</div>

<div style="margin-top: 18px;">
    <label style="display: block; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 6px;">Perihal *</label>
    <input type="text" name="perihal" id="form_perihal" value="{{ old('perihal', $surat->perihal) }}" required style="width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px; box-sizing: border-box;">
</div>

<div style="margin-top: 18px;">
    <label style="display: block; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 6px;">Isi Surat *</label>
    <textarea name="isi_surat" id="form_isi_surat" rows="8" required style="width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px; box-sizing: border-box; resize: vertical; font-family: inherit;">{{ old('isi_surat', $surat->isi_surat) }}</textarea>
</div>

<div style="margin-top: 18px; background: #f0f9ff; border: 1.5px solid #bae6fd; border-radius: 10px; padding: 16px 18px;">
    <label style="display: block; font-size: 13.5px; font-weight: 700; color: #0369a1; margin-bottom: 4px;">
        <i class="bi bi-person-lines-fill"></i> Tembusan Surat ke Atasan (Pilih Jabatan)
    </label>
    <p style="font-size: 12px; color: #64748b; margin: 0 0 10px 0;">
        Sesuai tata persuratan dinas kampus, tembusan <strong>hanya ditujukan ke pimpinan di hierarki atas</strong> unit pengirim. Pilih jabatan pimpinan yang akan menerima tembusan surat ini:
    </p>
    @php
        $selectedTembusanJabatan = old('tembusan_jabatan_ids', $surat->tembusan_jabatan_ids ?? []);
        if (!is_array($selectedTembusanJabatan)) {
            $selectedTembusanJabatan = [];
        }
    @endphp
    <div style="max-height: 180px; overflow-y: auto; border: 1px solid #cbd5e1; border-radius: 6px; padding: 10px 14px; background: #fff; display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 8px;">
        @forelse($tembusanJabatanList as $tj)
            @if(!empty(trim((string) $tj->nama)) && $tj->nama_jabatan !== 'Rektorat')
            <label class="tembusan-jabatan-item" data-user-id="{{ $tj->id_user }}" data-is-wadek="{{ str_contains(strtolower((string) $tj->nama), 'wakil dekan') ? '1' : '0' }}" style="display: flex; align-items: center; gap: 8px; font-size: 13px; color: #1e293b; cursor: pointer; margin: 0; padding: 4px 6px; border-radius: 4px; transition: background 0.15s;" onmouseover="this.style.background='#f1f5f9'" onmouseout="this.style.background='transparent'">
                <input type="checkbox" name="tembusan_jabatan_ids[]" value="{{ $tj->id_user }}" data-jabatan="{{ $tj->nama_jabatan }}" class="check-tembusan-jabatan" {{ in_array($tj->id_user, $selectedTembusanJabatan) ? 'checked' : '' }} style="cursor: pointer; accent-color: #0284c7;">
                <span><strong>{{ $tj->nama_jabatan }}</strong> <small style="color: #64748b;">({{ $tj->unit?->nama_unit ?? 'Rektorat' }})</small></span>
            </label>
            @endif
        @empty
            <div style="grid-column: 1 / -1; font-size: 12.5px; color: #64748b; padding: 8px 0; text-align: center; font-style: italic;">
                Tidak ada pimpinan di hierarki atas untuk unit ini.
            </div>
        @endforelse
    </div>
</div>

{{-- ═══════════════════════════════════════════════════════════
     BLOK ALUR PARAF BERJENJANG (REKTORAT / MODULAR)
══════════════════════════════════════════════════════════════ --}}
@if($isParafAktif)
<div style="margin-top: 18px; background: linear-gradient(135deg, #f8fafc, #f1f5f9); border: 1.5px solid #cbd5e1; border-radius: 10px; padding: 20px;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px;">
        <label style="font-size: 14px; font-weight: 700; color: #0f172a; margin: 0; display: flex; align-items: center; gap: 8px;">
            <i class="bi bi-layers-half text-primary"></i> Alur Paraf Berjenjang Naskah Dinas Rektorat
        </label>
        <span class="badge" style="background: #dbeafe; color: #1e40af; font-size: 11px; padding: 4px 8px;">Paraf Berjenjang Aktif</span>
    </div>

    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
        {{-- 1. Penandatangan Akhir --}}
        <div>
            <label style="display: block; font-size: 12.5px; font-weight: 600; color: #334155; margin-bottom: 6px;">
                Penandatangan Akhir Surat *
            </label>
            <select name="penandatangan_user_id" id="form_penandatangan_id" required style="width: 100%; padding: 10px 12px; border: 1.5px solid #cbd5e1; border-radius: 8px; font-size: 13.5px; background: #fff;">
                @if($rektorUser)
                    <option value="{{ $rektorUser->id_user }}" data-tipe="rektor" {{ old('penandatangan_user_id', $surat->penandatangan_user_id) == $rektorUser->id_user ? 'selected' : '' }}>
                        {{ $rektorUser->nama }} (Rektor)
                    </option>
                @endif
                @foreach($wrList as $wr)
                    <option value="{{ $wr->id_user }}" data-tipe="wakil_rektor" {{ old('penandatangan_user_id', $surat->penandatangan_user_id) == $wr->id_user ? 'selected' : '' }}>
                        {{ $wr->nama }} (a.n. Rektor)
                    </option>
                @endforeach
            </select>
            <span style="font-size: 11px; color: #64748b; margin-top: 4px; display: block;">
                Jika ditandatangani Rektor, naskah diparaf oleh Kabiro lalu Wakil Rektor terkait. Jika ditandatangani Wakil Rektor (a.n.), naskah diparaf Kabiro lalu ditandatangani.
            </span>
        </div>

        {{-- 2. Wakil Rektor Bidang Terkait --}}
        <div id="wrap_wr_bidang">
            <label style="display: block; font-size: 12.5px; font-weight: 600; color: #334155; margin-bottom: 6px;">
                Wakil Rektor Bidang Terkait (Paraf) *
            </label>
            <select name="wakil_rektor_user_id" id="form_wr_bidang_id" style="width: 100%; padding: 10px 12px; border: 1.5px solid #cbd5e1; border-radius: 8px; font-size: 13.5px; background: #fff;">
                <option value="">— Pilih Wakil Rektor Bidang Terkait —</option>
                @foreach($wrList as $wr)
                    <option value="{{ $wr->id_user }}" {{ old('wakil_rektor_user_id', $surat->wakil_rektor_user_id) == $wr->id_user ? 'selected' : '' }}>
                        {{ $wr->nama }} ({{ $wr->kode_jabatan }})
                    </option>
                @endforeach
            </select>
            <span id="label_auto_wr" style="font-size: 11px; color: #059669; font-weight: 600; margin-top: 4px; display: block;">
                <i class="bi bi-magic"></i> Terisi otomatis berdasarkan pemetaan kategori/jenis surat.
            </span>
        </div>
    </div>
</div>
@endif

{{-- ═══════════════════════════════════════════════════════════
     BLOK BERKAS LAMPIRAN SURAT (MULTIPLE FILES)
══════════════════════════════════════════════════════════════ --}}
<div style="margin-top: 18px; background: #f8fafc; border: 1.5px dashed #cbd5e1; border-radius: 10px; padding: 18px;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
        <label style="display: block; font-size: 13px; font-weight: 700; color: #1e293b; margin: 0;">
            <i class="bi bi-paperclip text-primary"></i> Berkas Lampiran Surat (Multiple Files)
        </label>
        <span style="font-size: 11px; background: #e0f2fe; color: #0369a1; padding: 2px 8px; border-radius: 6px; font-weight: 600;">
            PDF, DOCX, XLSX, JPG (Maks. 10MB/file)
        </span>
    </div>

    {{-- Daftar Lampiran Yang Sudah Tersimpan --}}
    @if($surat->berkasLampiran && $surat->berkasLampiran->count() > 0)
        <div style="margin-bottom: 12px; background: #fff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 10px 14px;">
            <div style="font-size: 12px; font-weight: 600; color: #475569; margin-bottom: 6px;">Berkas Terlampir Saat Ini:</div>
            <div style="display: flex; flex-direction: column; gap: 6px;">
                @foreach($surat->berkasLampiran as $fileLamp)
                    <div style="display: flex; justify-content: space-between; align-items: center; font-size: 12.5px; padding: 4px 8px; background: #f8fafc; border-radius: 4px;">
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <i class="bi bi-file-earmark-check text-primary"></i>
                            <a href="{{ $fileLamp->file_url }}" target="_blank" style="color: #2563eb; text-decoration: none; font-weight: 500;">
                                {{ $fileLamp->nama_asli }}
                            </a>
                            <span style="font-size: 11px; color: #64748b;">({{ $fileLamp->formatted_ukuran }})</span>
                        </div>
                        <button type="button" onclick="hapusLampiranAjx('{{ route('surat-keluar.lampiran.destroy', [$surat->id_surat_keluar, $fileLamp->id_lampiran]) }}')" style="background: none; border: none; color: #dc2626; cursor: pointer; font-size: 12px;" title="Hapus berkas ini">
                            <i class="bi bi-trash"></i> Hapus
                        </button>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <p style="font-size: 12px; color: #64748b; margin: 0 0 10px 0;">
        Pilih berkas baru untuk menambah lampiran dokumen:
    </p>
    <input type="file" name="lampiran_files[]" id="form_lampiran_files" multiple accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png" style="width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px; box-sizing: border-box; background: #fff;">
    <div id="lampiran_preview_list" style="margin-top: 10px; display: none; font-size: 12px; color: #334155;"></div>
</div>

<div style="margin-top: 14px;">
    <label style="display: block; font-size: 12.5px; font-weight: 600; color: #64748b; margin-bottom: 4px;">File Naskah Lengkap / Draft Fisik Pemindai (opsional)</label>
    <input type="file" name="file_draft" accept=".pdf,.doc,.docx" style="width: 100%; padding: 8px 12px; border: 1px solid #e2e8f0; border-radius: 6px; font-size: 13px; box-sizing: border-box; background: #fff;">
</div>

{{-- Penandatangan Khusus Unit Fakultas (Dekan / Wakil Dekan) --}}
@if(isset($isFakultas) && $isFakultas)
    <div style="margin-top: 20px; margin-bottom: 20px; padding: 18px; background: #f8fafc; border: 1.5px solid #cbd5e1; border-radius: 10px;">
        <label style="display: block; font-size: 13px; font-weight: 700; color: #0f172a; margin-bottom: 6px;">
            Penandatangan *
        </label>
        <select name="penandatangan_user_id" required style="width: 100%; padding: 10px 12px; border: 1.5px solid #cbd5e1; border-radius: 8px; font-size: 13.5px; background: #fff;">
            <option value="">-- Pilih Penandatangan (Dekan / Wakil Dekan) --</option>
            @foreach($fakultasSigners as $signer)
                <option value="{{ $signer->id_user }}" data-is-wadek="{{ str_contains(strtolower((string) $signer->nama), 'wakil dekan') ? '1' : '0' }}" {{ old('penandatangan_user_id', $surat->penandatangan_user_id) == $signer->id_user ? 'selected' : '' }}>
                    {{ $signer->nama }} — {{ $signer->nama_jabatan }}
                </option>
            @endforeach
        </select>
        <span style="font-size: 11.5px; color: #64748b; margin-top: 4px; display: block;">
            Pilih Dekan atau Wakil Dekan yang akan menyetujui dan menandatangani surat keluar ini.
        </span>
    </div>
@endif

<!-- Live Preview Lembar Fisik Kertas A4 Word Real-time -->
<div style="margin-top: 30px; border-top: 2px dashed #cbd5e1; padding-top: 24px;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px;">
        <div style="font-size: 15px; font-weight: 700; color: #0f172a;">
            <i class="bi bi-file-earmark-text-fill" style="color: #2563eb;"></i> Pratinjau Kertas A4 Standar Word (Live Preview)
        </div>
        <span style="font-size: 12px; color: #64748b;">
            <i class="bi bi-eye-fill"></i> Teks menyesuaikan kertas fisik A4 (210 x 297 mm, Margin 2.54 cm)
        </span>
    </div>

    <div style="background: #e2e8f0; border-radius: 12px; padding: 24px 16px; display: flex; justify-content: center; overflow-x: auto;">
        <!-- Kertas Fisik A4 Word -->
        <!-- Kertas Fisik Sesuai Pengaturan Sistem -->
        <div style="width: {{ ($format['ukuran_kertas'] ?? 'A4') === 'F4' ? '215mm' : '210mm' }}; min-height: {{ ($format['ukuran_kertas'] ?? 'A4') === 'F4' ? '330mm' : '297mm' }}; padding-top: {{ $format['margin_atas'] ?? 25 }}mm; padding-right: {{ $format['margin_kanan'] ?? 25 }}mm; padding-bottom: {{ $format['margin_bawah'] ?? 25 }}mm; padding-left: {{ $format['margin_kiri'] ?? 25 }}mm; background: #ffffff; box-shadow: 0 10px 25px -5px rgba(0,0,0,0.15), 0 8px 10px -6px rgba(0,0,0,0.1); border-radius: 2px; font-family: {{ $format['jenis_font'] ?? "'Times New Roman', Times, serif" }}; color: #000000; font-size: {{ $format['ukuran_font'] ?? 12 }}pt; line-height: {{ $format['spasi_baris'] ?? 1.5 }}; box-sizing: border-box; flex-shrink: 0;">
            <!-- Kop Surat Resmi Dinamis -->
            @include('components.kop_surat', ['kop' => $kop, 'subUnit' => ($surat->unit ? $surat->unit->nama_unit : null)])

            <!-- Tabel Identitas Nomor, Sifat, Lampiran, Hal & Tanggal -->
            <table style="width: 100%; border-collapse: collapse; font-size: 12pt; margin-bottom: 20px;">
                <tr>
                    <td style="width: 80px; padding: 2px 0; vertical-align: top;">Nomor</td>
                    <td style="width: 15px; padding: 2px 0; vertical-align: top;">:</td>
                    <td style="padding: 2px 0; vertical-align: top;">
                        <span style="color: #dc2626; font-style: italic;">[Draft - Nomor resmi otomatis terbit setelah ACC]</span>
                    </td>
                    <td id="pv_tanggal" style="text-align: right; width: 40%; padding: 2px 0; vertical-align: top;">
                        {{ $kop['kota'] ?? 'Cirebon' }}, {{ \App\Services\ArsitaService::tglIndo($surat->tanggal_draft) }}
                    </td>
                </tr>
                <tr>
                    <td style="padding: 2px 0; vertical-align: top;">Sifat</td>
                    <td style="padding: 2px 0; vertical-align: top;">:</td>
                    <td id="pv_sifat" style="padding: 2px 0; vertical-align: top;">{{ ucfirst($surat->sifat) }}</td>
                    <td></td>
                </tr>
                <tr>
                    <td style="padding: 2px 0; vertical-align: top;">Lampiran</td>
                    <td style="padding: 2px 0; vertical-align: top;">:</td>
                    <td id="pv_lampiran" style="padding: 2px 0; vertical-align: top;">{{ $surat->lampiran ?: '-' }}</td>
                    <td></td>
                </tr>
                <tr>
                    <td style="padding: 2px 0; vertical-align: top;">Hal</td>
                    <td style="padding: 2px 0; vertical-align: top;">:</td>
                    <td style="padding: 2px 0; vertical-align: top;"><strong id="pv_perihal">{{ $surat->perihal }}</strong></td>
                    <td></td>
                </tr>
            </table>

            <!-- Penerima Tujuan -->
            <div style="margin-bottom: 24px; font-size: 12pt;">
                <div>Yth.</div>
                <div id="pv_tujuan" style="font-weight: bold;">{{ $surat->tujuan }}</div>
                <div>di</div>
                <div style="padding-left: 20px;">Tempat</div>
            </div>

            <!-- Isi Naskah Surat Sesuai Margin A4 Word -->
            <div id="pv_isi" style="font-size: 12pt; line-height: 1.6; text-align: justify; margin-bottom: 30px; white-space: pre-wrap;">{{ $surat->isi_surat }}</div>

            <!-- Tanda Tangan Resmi Pejabat -->
            <div style="display: flex; justify-content: flex-end; margin-top: 40px;">
                <div style="text-align: center; min-width: 240px; font-size: 12pt;">
                    <div id="pv_ttd_unit">{{ $surat->unit ? $surat->unit->nama_unit : 'UINSSC' }},</div>
                    <div id="pv_ttd_jabatan" style="font-weight: bold; margin-bottom: 65px;">
                        @if($surat->unit && $surat->unit->level === 'rektorat')
                            Rektor
                        @elseif($surat->unit && $surat->unit->level === 'fakultas')
                            Dekan
                        @elseif($surat->unit && $surat->unit->level === 'lembaga')
                            Ketua Lembaga / Kepala
                        @elseif($surat->unit && in_array($surat->unit->level, ['upt', 'pusat']))
                            Kepala {{ $surat->unit->nama_unit }}
                        @else
                            Ketua Program Studi
                        @endif
                    </div>
                    <div style="font-weight: bold; text-decoration: underline;">
                        {{ $surat->pembuat ? ($surat->pembuat->nama ?? $surat->pembuat->name) : 'Pejabat Berwenang' }}
                    </div>
                </div>
            </div>

            <!-- Tembusan -->
            <div id="pv_tembusan_wrap" style="{{ $surat->tembusan ? 'display: block;' : 'display: none;' }} margin-top: 30px; border-top: 1px dashed #cbd5e1; padding-top: 10px; font-size: 10pt; color: #334155;">
                <div style="font-weight: bold; margin-bottom: 4px;">Tembusan:</div>
                <div id="pv_tembusan" style="white-space: pre-wrap;">{{ $surat->tembusan }}</div>
            </div>
        </div>
    </div>
</div>

<div style="margin-top: 28px; display: flex; gap: 12px;">
    <button type="submit" style="padding: 12px 24px; background: #2563eb; color: #fff; border: none; border-radius: 8px; font-size: 14px; font-weight: 600; cursor: pointer;"><i class="bi bi-save-fill"></i> Simpan Perubahan</button>
    <a href="{{ route('surat-keluar.show', $surat->id_surat_keluar) }}" style="padding: 12px 20px; background: #f1f5f9; color: #475569; border-radius: 8px; font-size: 14px; font-weight: 600; text-decoration: none;">Batal</a>
</div>
</form>
</div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const unitDatabase = [
        @foreach($unitList as $u)
        {
            id: {{ $u->id_unit }},
            nama: @json($u->nama_unit),
            kode: @json($u->kode_unit),
            level: @json(ucfirst($u->level)),
            keywords: @json(\App\Services\ArsitaService::getUnitSearchKeywords($u))
        },
        @endforeach
    ];

    const inputTujuan = document.getElementById('input_tujuan');
    const tujuanUnitId = document.getElementById('tujuan_unit_id');
    const suggestionsBox = document.getElementById('unit_suggestions');
    const selectedBadge = document.getElementById('selected_unit_badge');
    const selectedNameSpan = document.getElementById('selected_unit_name');
    const btnClearUnit = document.getElementById('btn_clear_unit');
    const unmatchedUnitStatus = document.getElementById('unmatched_unit_status');

    const formPerihal = document.getElementById('form_perihal');
    const formIsi = document.getElementById('form_isi_surat');
    const formSifat = document.getElementById('form_sifat');
    const formTanggal = document.getElementById('form_tanggal_draft');
    const formIdUnit = document.getElementById('form_id_unit');
    const tembusanCheckboxes = document.querySelectorAll('.check-tembusan-jabatan, .check-tembusan-unit');

    const pvPerihal = document.getElementById('pv_perihal');
    const pvIsi = document.getElementById('pv_isi');
    const pvTujuan = document.getElementById('pv_tujuan');
    const pvSifat = document.getElementById('pv_sifat');
    const pvLampiran = document.getElementById('pv_lampiran');
    const pvTembusan = document.getElementById('pv_tembusan');
    const pvTembusanWrap = document.getElementById('pv_tembusan_wrap');
    const pvTanggal = document.getElementById('pv_tanggal');
    const pvUnit = document.getElementById('pv_unit');
    const pvTtdUnit = document.getElementById('pv_ttd_unit');
    const pvTtdJabatan = document.getElementById('pv_ttd_jabatan');

    // Toggle Mode Tujuan
    window.toggleTujuanMode = function() {
        const isMulti = document.getElementById('mode_tujuan_multi')?.checked;
        const wrapSingle = document.getElementById('wrap_tujuan_single');
        const wrapMulti = document.getElementById('wrap_tujuan_multi');
        const inputTujuan = document.getElementById('input_tujuan');

        if (isMulti) {
            if (wrapSingle) wrapSingle.style.display = 'none';
            if (wrapMulti) wrapMulti.style.display = 'block';
            if (inputTujuan) inputTujuan.removeAttribute('required');
        } else {
            if (wrapSingle) wrapSingle.style.display = 'block';
            if (wrapMulti) wrapMulti.style.display = 'none';
            if (inputTujuan) inputTujuan.setAttribute('required', 'required');
        }
        updateLivePreview();
    };

    function updateLivePreview() {
        const isMulti = document.getElementById('mode_tujuan_multi')?.checked;
        let tujuanText = inputTujuan.value.trim() || '[Tujuan Surat]';

        if (isMulti) {
            const checkedMulti = document.querySelectorAll('.check-multi-unit:checked');
            if (checkedMulti.length > 0) {
                const jabatans = [];
                checkedMulti.forEach(cb => {
                    const jab = cb.getAttribute('data-jabatan') || cb.getAttribute('data-nama');
                    if (jab) jabatans.push('Yth. ' + jab);
                });
                tujuanText = jabatans[0] + (jabatans.length > 1 ? ` (dan ${jabatans.length - 1} unit lainnya)` : '');
            } else {
                tujuanText = '[Pilih minimal satu unit tujuan pada daftar di atas]';
            }
        }

        if (pvPerihal) pvPerihal.textContent = formPerihal.value.trim() || 'Perihal Surat';
        if (pvIsi) pvIsi.textContent = formIsi.value.trim() || '[Tuliskan isi surat pada form di atas, teks akan langsung tampil di lembar kertas A4 ini...]';
        if (pvTujuan) pvTujuan.textContent = tujuanText;
        if (pvSifat) pvSifat.textContent = formSifat.value.charAt(0).toUpperCase() + formSifat.value.slice(1);
        if (pvLampiran) pvLampiran.textContent = hitungTeksLampiranOtomatis();

        // Update Tembusan dari Checkbox Jabatan yang Dipilih
        const selectedTembusanNames = [];
        tembusanCheckboxes.forEach(cb => {
            if (cb.checked) {
                const nama = cb.getAttribute('data-jabatan') || cb.getAttribute('data-nama');
                if (nama) selectedTembusanNames.push('Yth. ' + nama);
            }
        });

        if (selectedTembusanNames.length > 0) {
            pvTembusanWrap.style.display = 'block';
            let tembusanText = '';
            selectedTembusanNames.forEach((nama, idx) => {
                tembusanText += (idx + 1) + '. ' + nama + '\n';
            });
            pvTembusan.textContent = tembusanText.trim();
        } else {
            pvTembusanWrap.style.display = 'none';
            pvTembusan.textContent = '';
        }

        if (formTanggal && formTanggal.value) {
            const parts = formTanggal.value.split('-');
            if (parts.length === 3) {
                const bulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
                const kotaVal = (document.getElementById('form_kota_surat')?.value || '{{ $kop['kota'] ?? 'Cirebon' }}').trim() || '{{ $kop['kota'] ?? 'Cirebon' }}';
                pvTanggal.textContent = kotaVal + ', ' + parseInt(parts[2]) + ' ' + (bulan[parseInt(parts[1])] || '') + ' ' + parts[0];
            }
        }

        if (formIdUnit && formIdUnit.tagName === 'SELECT') {
            const opt = formIdUnit.options[formIdUnit.selectedIndex];
            if (opt) {
                const uName = opt.getAttribute('data-nama');
                const uLevel = opt.getAttribute('data-level');
                pvUnit.textContent = uName.toUpperCase();
                pvTtdUnit.textContent = uName + ',';
                let jab = 'Ketua Program Studi';
                if (uLevel === 'rektorat') { jab = 'Rektor'; }
                else if (uLevel === 'fakultas') { jab = 'Dekan'; }
                else if (uLevel === 'lembaga') { jab = 'Ketua Lembaga / Kepala'; }
                else if (uLevel === 'upt' || uLevel === 'pusat') { jab = 'Kepala ' + uName; }
                pvTtdJabatan.textContent = jab;
            }
        }
    }

    [formPerihal, formIsi, formSifat, formTanggal, inputTujuan].forEach(el => {
        if (el) {
            el.addEventListener('input', updateLivePreview);
            el.addEventListener('change', updateLivePreview);
        }
    });
    document.querySelectorAll('.check-multi-unit').forEach(cb => {
        cb.addEventListener('change', updateLivePreview);
    });
    tembusanCheckboxes.forEach(cb => {
        cb.addEventListener('change', updateLivePreview);
    });
    if (formIdUnit) {
        formIdUnit.addEventListener('change', updateLivePreview);
    }

    // Google-like Autocomplete Rekomendasi Unit dengan Debounce & Keyboard Nav
    let debounceTimer = null;
    let activeSuggestionIndex = -1;

    function renderSuggestions(matches) {
        activeSuggestionIndex = -1;
        if (matches.length === 0) {
            suggestionsBox.style.display = 'none';
            suggestionsBox.innerHTML = '';
            if (!tujuanUnitId.value && inputTujuan.value.trim().length >= 2) {
                if (unmatchedUnitStatus) unmatchedUnitStatus.style.display = 'block';
            }
            return;
        }

        if (unmatchedUnitStatus) unmatchedUnitStatus.style.display = 'none';

        let html = '';
        matches.forEach((u, idx) => {
            html += `
                <div class="unit-suggestion-item" data-index="${idx}" data-id="${u.id}" data-nama="${u.nama}" style="padding: 10px 14px; cursor: pointer; border-bottom: 1px solid #f1f5f9; display: flex; justify-content: space-between; align-items: center; transition: background 0.15s ease;">
                    <div>
                        <div style="font-weight: 600; color: #0f172a; font-size: 13.5px;">Yth. Pimpinan ${u.nama}</div>
                        <div style="font-size: 11px; color: #64748b;">Kode Unit: ${u.kode} · Level: ${u.level}</div>
                    </div>
                    <span style="font-size: 10px; background: #dbeafe; color: #1e40af; padding: 2px 6px; border-radius: 4px; font-weight: 600;">Internal</span>
                </div>
            `;
        });

        suggestionsBox.innerHTML = html;
        suggestionsBox.style.display = 'block';

        suggestionsBox.querySelectorAll('.unit-suggestion-item').forEach(item => {
            item.addEventListener('mouseenter', function() {
                removeSuggestionActive();
                this.style.background = '#f1f5f9';
                activeSuggestionIndex = parseInt(this.getAttribute('data-index'));
            });
            item.addEventListener('mouseleave', function() {
                this.style.background = '#ffffff';
            });
            item.addEventListener('click', function() {
                selectUnitItem(this);
            });
        });
    }

    function removeSuggestionActive() {
        const items = suggestionsBox.querySelectorAll('.unit-suggestion-item');
        items.forEach(el => {
            el.style.background = '#ffffff';
        });
    }

    function selectUnitItem(itemEl) {
        const uId = itemEl.getAttribute('data-id');
        const uNama = itemEl.getAttribute('data-nama');

        inputTujuan.value = 'Yth. Pimpinan ' + uNama;
        tujuanUnitId.value = uId;

        if (selectedNameSpan) selectedNameSpan.textContent = uNama;
        if (selectedBadge) selectedBadge.style.display = 'flex';
        if (unmatchedUnitStatus) unmatchedUnitStatus.style.display = 'none';
        suggestionsBox.style.display = 'none';
        suggestionsBox.innerHTML = '';

        updateLivePreview();
    }

    inputTujuan.addEventListener('input', function() {
        clearTimeout(debounceTimer);
        const rawValue = this.value;
        const query = rawValue.trim().toLowerCase();
        updateLivePreview();

        if (query.length < 2) {
            suggestionsBox.style.display = 'none';
            suggestionsBox.innerHTML = '';
            if (unmatchedUnitStatus) unmatchedUnitStatus.style.display = 'none';
            return;
        }

        debounceTimer = setTimeout(() => {
            const tokens = query.split(/\s+/).filter(t => t.length > 0 && !['yth', 'pimpinan', 'kepada', 'unit'].includes(t));
            const searchTarget = tokens.length > 0 ? tokens : [query];

            const matches = unitDatabase.filter(u => {
                const combined = (u.nama + ' ' + u.kode + ' ' + (u.keywords || '')).toLowerCase();
                return searchTarget.every(t => combined.includes(t));
            });

            renderSuggestions(matches);
        }, 200);
    });

    inputTujuan.addEventListener('keydown', function(e) {
        const items = suggestionsBox.querySelectorAll('.unit-suggestion-item');
        if (!items.length || suggestionsBox.style.display === 'none') return;

        if (e.key === 'ArrowDown') {
            e.preventDefault();
            activeSuggestionIndex++;
            if (activeSuggestionIndex >= items.length) activeSuggestionIndex = 0;
            removeSuggestionActive();
            items[activeSuggestionIndex].style.background = '#f1f5f9';
            items[activeSuggestionIndex].scrollIntoView({ block: 'nearest' });
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            activeSuggestionIndex--;
            if (activeSuggestionIndex < 0) activeSuggestionIndex = items.length - 1;
            removeSuggestionActive();
            items[activeSuggestionIndex].style.background = '#f1f5f9';
            items[activeSuggestionIndex].scrollIntoView({ block: 'nearest' });
        } else if (e.key === 'Enter') {
            if (activeSuggestionIndex >= 0 && items[activeSuggestionIndex]) {
                e.preventDefault();
                selectUnitItem(items[activeSuggestionIndex]);
            }
        } else if (e.key === 'Escape') {
            suggestionsBox.style.display = 'none';
        }
    });

    if (btnClearUnit) {
        btnClearUnit.addEventListener('click', function() {
            tujuanUnitId.value = '';
            selectedBadge.style.display = 'none';
            if (inputTujuan.value.trim().length >= 2 && unmatchedUnitStatus) {
                unmatchedUnitStatus.style.display = 'block';
            }
            updateLivePreview();
        });
    }

    document.addEventListener('click', function(e) {
        if (!inputTujuan.contains(e.target) && !suggestionsBox.contains(e.target)) {
            suggestionsBox.style.display = 'none';
        }
    });

    const editForm = inputTujuan.closest('form');
    if (editForm) {
        editForm.addEventListener('submit', function(e) {
            const isSingleMode = document.getElementById('mode_tujuan_single')?.checked;
            if (isSingleMode && !tujuanUnitId.value) {
                const text = inputTujuan.value.trim().toLowerCase();
                const matchedInternal = unitDatabase.find(u => {
                    return text.includes(u.nama.toLowerCase()) || (u.nama.toLowerCase().includes(text) && text.length >= 4);
                });

                if (matchedInternal) {
                    const confirmSend = confirm(
                        "Perhatian: Tujuan surat Anda ('" + inputTujuan.value + "') terdeteksi menyerupai unit internal kampus ('" + matchedInternal.nama + "'), tetapi belum Anda pilih dari daftar rekomendasi.\n\nSurat tidak akan terkirim otomatis ke menu Surat Masuk unit tersebut.\n\nApakah Anda ingin tetap melanjutkan menyimpan sebagai teks bebas eksternal?"
                    );
                    if (!confirmSend) {
                        e.preventDefault();
                        inputTujuan.focus();
                    }
                }
            }
        });
    }

    // 2. Logic Khusus Pemetaan Otomatis WR dan Interaksi Paraf Berjenjang
    const formKategori = document.getElementById('form_kategori_id');
    const formJenis = document.getElementById('form_jenis_surat');
    const formPenandatangan = document.getElementById('form_penandatangan_id');
    const formWrBidang = document.getElementById('form_wr_bidang_id');
    const wrapWrBidang = document.getElementById('wrap_wr_bidang');
    const wrapParafKoordinasi = document.getElementById('wrap_paraf_koordinasi');
    const labelAutoWr = document.getElementById('label_auto_wr');
    const pemetaanDatabase = @json($pemetaanWrList ?? []);

    function updatePemetaanWrOtomatis() {
        if (!formWrBidang || !pemetaanDatabase.length) return;

        const katId = formKategori ? parseInt(formKategori.value) : null;
        const jnsId = formJenis ? parseInt(formJenis.value) : null;

        let matchedWrId = null;

        // Prioritas 1: Kategori + Jenis
        if (katId && jnsId) {
            const m = pemetaanDatabase.find(p => p.id_kategori == katId && p.id_jenis_surat == jnsId);
            if (m) matchedWrId = m.user_id_wr;
        }
        // Prioritas 2: Jenis saja
        if (!matchedWrId && jnsId) {
            const m = pemetaanDatabase.find(p => p.id_jenis_surat == jnsId);
            if (m) matchedWrId = m.user_id_wr;
        }
        // Prioritas 3: Kategori saja
        if (!matchedWrId && katId) {
            const m = pemetaanDatabase.find(p => p.id_kategori == katId && !p.id_jenis_surat);
            if (m) matchedWrId = m.user_id_wr;
        }

        if (matchedWrId) {
            formWrBidang.value = matchedWrId;
            if (labelAutoWr) {
                labelAutoWr.innerHTML = '<i class="bi bi-check-circle-fill"></i> Terisi otomatis berdasarkan kategori/jenis surat.';
                labelAutoWr.style.color = '#059669';
            }
        } else {
            if (labelAutoWr) {
                labelAutoWr.innerHTML = '<i class="bi bi-exclamation-circle"></i> Kategori belum dipetakan, silakan pilih manual.';
                labelAutoWr.style.color = '#d97706';
            }
        }
        syncParafKoordinasiCheckboxes();
    }

    function handlePenandatanganChange() {
        if (!formPenandatangan) return;
        const selectedOpt = formPenandatangan.options[formPenandatangan.selectedIndex];
        const tipe = selectedOpt ? selectedOpt.getAttribute('data-tipe') : 'rektor';

        if (tipe === 'wakil_rektor') {
            if (wrapWrBidang) wrapWrBidang.style.display = 'none';
            if (formWrBidang) formWrBidang.removeAttribute('required');
        } else {
            if (wrapWrBidang) wrapWrBidang.style.display = 'block';
            if (formWrBidang) formWrBidang.setAttribute('required', 'required');
        }
    }

    if (formKategori) formKategori.addEventListener('change', updatePemetaanWrOtomatis);
    if (formJenis) formJenis.addEventListener('change', updatePemetaanWrOtomatis);
    if (formPenandatangan) formPenandatangan.addEventListener('change', handlePenandatanganChange);

    // Deteksi berkas lampiran diunggah & update otomatis teks lampiran
    const inputLampiranFiles = document.getElementById('form_lampiran_files');
    const lampiranPreviewList = document.getElementById('lampiran_preview_list');

    function hitungTeksLampiranOtomatis() {
        const files = Array.from(inputLampiranFiles?.files || []);
        const existingCount = {{ $surat->berkasLampiran ? $surat->berkasLampiran->count() : 0 }};
        const totalCount = existingCount + files.length;
        if (totalCount === 0) {
            return '{{ $surat->lampiran && $surat->lampiran !== "-" ? $surat->lampiran : "-" }}';
        }
        const terbilangMap = {
            1: 'Satu', 2: 'Dua', 3: 'Tiga', 4: 'Empat', 5: 'Lima',
            6: 'Enam', 7: 'Tujuh', 8: 'Delapan', 9: 'Sembilan', 10: 'Sepuluh'
        };
        const kata = terbilangMap[totalCount] || totalCount;
        return `${totalCount} (${kata}) Berkas`;
    }

    if (inputLampiranFiles) {
        inputLampiranFiles.addEventListener('change', function() {
            const files = Array.from(this.files || []);
            updateLivePreview();

            if (files.length === 0) {
                if (lampiranPreviewList) lampiranPreviewList.style.display = 'none';
                return;
            }

            if (lampiranPreviewList) {
                let listHtml = '<div style="font-weight: 600; margin-bottom: 4px;"><i class="bi bi-file-earmark-check text-success"></i> ' + files.length + ' file baru dipilih:</div><ul style="margin: 0; padding-left: 18px;">';
                files.forEach(f => {
                    const kb = (f.size / 1024).toFixed(1);
                    listHtml += `<li>${f.name} <span style="color: #64748b;">(${kb} KB)</span></li>`;
                });
                listHtml += '</ul>';
                lampiranPreviewList.innerHTML = listHtml;
                lampiranPreviewList.style.display = 'block';
            }
        });
    }

    @if(!$surat->wakil_rektor_user_id)
        updatePemetaanWrOtomatis();
    @endif
    handlePenandatanganChange();
    toggleTujuanMode();

    updateLivePreview();
});

function hapusLampiranAjx(url) {
    if (!confirm('Hapus berkas lampiran ini?')) return;
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = url;
    const csrf = document.createElement('input');
    csrf.type = 'hidden';
    csrf.name = '_token';
    csrf.value = '{{ csrf_token() }}';
    const method = document.createElement('input');
    method.type = 'hidden';
    method.name = '_method';
    method.value = 'DELETE';
    form.appendChild(csrf);
    form.appendChild(method);
    document.body.appendChild(form);
    form.submit();
}
</script>
<script>
    (function () {
        function syncTembusanWithSigner() {
            const signerEl = document.querySelector('select[name="penandatangan_user_id"]');
            const selectedId = signerEl ? String(signerEl.value || '') : '';
            const selectedOpt = signerEl && signerEl.selectedIndex >= 0 ? signerEl.options[signerEl.selectedIndex] : null;
            const isWadekSelected = selectedOpt ? selectedOpt.getAttribute('data-is-wadek') === '1' : false;

            document.querySelectorAll('.tembusan-jabatan-item').forEach(function (label) {
                const uid = String(label.getAttribute('data-user-id') || '');
                const itemIsWadek = label.getAttribute('data-is-wadek') === '1';
                const cb = label.querySelector('.check-tembusan-jabatan');
                const hideItem = (selectedId && uid === selectedId) || (isWadekSelected && itemIsWadek);
                if (hideItem) {
                    label.style.display = 'none';
                    if (cb && cb.checked) {
                        cb.checked = false;
                    }
                } else {
                    label.style.display = 'flex';
                }
            });
        }
        const signerSelect = document.querySelector('select[name="penandatangan_user_id"]');
        if (signerSelect) {
            signerSelect.addEventListener('change', syncTembusanWithSigner);
            syncTembusanWithSigner();
        }
    })();
</script>
@endsection
