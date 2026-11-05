@extends('layouts.app')
@section('title', 'Input Surat Masuk')
@section('content')
<div style="max-width: 800px;">
<div style="margin-bottom: 20px;">
    <a href="{{ route('surat-masuk.index') }}" style="color: #64748b; text-decoration: none; font-size: 13px;">← Kembali ke Daftar Surat Masuk</a>
    <h1 style="font-size: 22px; font-weight: 700; color: #0f172a; margin: 8px 0 0 0;">Input Surat Masuk Baru</h1>
</div>

<div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 28px;">
<form action="{{ route('surat-masuk.store') }}" method="POST" enctype="multipart/form-data">
@csrf

@if($errors->any())
<div style="background: #fef2f2; border: 1px solid #fecaca; padding: 14px; border-radius: 8px; margin-bottom: 20px; font-size: 13px; color: #991b1b;">
    <ul style="margin: 0; padding-left: 18px;">
        @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
    </ul>
</div>
@endif

<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 18px;">
    <div>
        <label style="display: block; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 6px;">No. Surat Asal <span style="color: #dc2626;">*</span></label>
        <input type="text" name="no_surat_asal" value="{{ old('no_surat_asal') }}" required style="width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px; box-sizing: border-box;">
    </div>
    <div>
        <label style="display: block; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 6px;">Pengirim / Asal Instansi <span style="color: #dc2626;">*</span></label>
        <input type="text" name="asal_surat" value="{{ old('asal_surat') }}" required style="width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px; box-sizing: border-box;">
    </div>
    <div>
        <label style="display: block; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 6px;">Tanggal Surat <span style="color: #dc2626;">*</span></label>
        <input type="date" name="tanggal_surat" value="{{ old('tanggal_surat') }}" required style="width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px; box-sizing: border-box;">
    </div>
    <div>
        <label style="display: block; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 6px;">Tanggal Diterima <span style="color: #dc2626;">*</span></label>
        <input type="date" name="tanggal_terima" value="{{ old('tanggal_terima', date('Y-m-d')) }}" required style="width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px; box-sizing: border-box;">
    </div>
</div>

<div style="margin-top: 18px;">
    <label style="display: block; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 6px;">Perihal Surat <span style="color: #dc2626;">*</span></label>
    <input type="text" name="perihal" value="{{ old('perihal') }}" required style="width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px; box-sizing: border-box;">
</div>

<div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 18px; margin-top: 18px;">
    <div>
        <label style="display: block; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 6px;">Kategori Surat</label>
        <select name="kategori_id" style="width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px; box-sizing: border-box; background: #fff;">
            <option value="">— Pilih Kategori —</option>
            @foreach($kategoriList as $k)
                <option value="{{ $k->id_kategori }}" {{ old('kategori_id') == $k->id_kategori ? 'selected' : '' }}>{{ $k->nama_kategori }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label style="display: block; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 6px;">Jenis Surat</label>
        <select name="jenis_surat_id" style="width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px; box-sizing: border-box; background: #fff;">
            <option value="">— Pilih Jenis —</option>
            @foreach($jenisList as $j)
                <option value="{{ $j->id_jenis_surat }}" {{ old('jenis_surat_id') == $j->id_jenis_surat ? 'selected' : '' }}>{{ $j->nama_jenis }} ({{ $j->kode_jenis }})</option>
            @endforeach
        </select>
    </div>
    <div>
        <label style="display: block; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 6px;">Unit Tujuan <span style="color: #dc2626;">*</span></label>
        @if($isAdminRektorat)
            {{-- Admin rektorat: bisa pilih unit tujuan secara bebas --}}
            <select name="id_unit" required style="width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px; box-sizing: border-box; background: #fff;">
                <option value="">— Pilih Unit Tujuan —</option>
                @foreach($unitList as $u)
                    <option value="{{ $u->id_unit }}" {{ old('id_unit') == $u->id_unit ? 'selected' : '' }}>{{ $u->nama_unit }}</option>
                @endforeach
            </select>
            <small style="color: #64748b; font-size: 11.5px; margin-top: 4px; display: block;">
                <i class="bi bi-info-circle"></i> Sebagai Admin Rektorat, Anda dapat mencatat surat ke unit mana saja.
            </small>
        @else
            {{-- User biasa: unit tujuan otomatis = unit sendiri --}}
            <input type="hidden" name="id_unit" value="{{ Auth::user()->id_unit }}">
            <div style="padding: 10px 14px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; font-size: 14px; color: #334155; display: flex; align-items: center; gap: 8px;">
                <i class="bi bi-building-fill" style="color: #2563eb;"></i>
                <span style="font-weight: 600;">{{ Auth::user()->unit?->nama_unit ?? '—' }}</span>
                <span style="font-size: 11px; color: #94a3b8; margin-left: 4px;">(unit Anda)</span>
            </div>
            <small style="color: #64748b; font-size: 11.5px; margin-top: 4px; display: block;">
                <i class="bi bi-lock-fill"></i> Surat masuk otomatis dicatat ke unit Anda.
            </small>
        @endif
    </div>
</div>

<div style="margin-top: 18px;">
    <label style="display: block; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 6px;">File Surat (hasil scan) <span style="color: #94a3b8; font-weight: 400;">PDF, JPG, PNG — maks 5MB</span></label>
    <input type="file" name="file_surat" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" style="width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px; box-sizing: border-box; background: #fff;">
</div>

<div style="margin-top: 18px;">
    <label style="display: block; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 6px;">Keterangan Tambahan</label>
    <textarea name="keterangan" rows="3" style="width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px; box-sizing: border-box; resize: vertical;">{{ old('keterangan') }}</textarea>
</div>

@if(isset($pimpinanList) && $pimpinanList->isNotEmpty())
    <div style="margin-top: 20px; padding: 16px; background: #f0fdf4; border: 1.5px solid #bbf7d0; border-radius: 8px;">
        <label style="display: flex; align-items: center; gap: 8px; font-size: 13.5px; font-weight: 700; color: #166534; cursor: pointer; margin-bottom: 8px;">
            <input type="checkbox" name="teruskan_langsung" value="1" checked style="width: 16px; height: 16px; accent-color: #16a34a;">
            Teruskan Langsung ke Pimpinan Unit Setelah Disimpan
        </label>
        @if($pimpinanList->count() > 1)
            <div style="margin-top: 10px; margin-left: 24px;">
                <label style="display: block; font-size: 12.5px; font-weight: 600; color: #374151; margin-bottom: 4px;">Pilih Pimpinan Tujuan:</label>
                <select name="diteruskan_ke_user_id" style="width: 100%; max-width: 380px; padding: 8px 12px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 13px; background: #fff;">
                    <option value="">Semua Pimpinan Unit</option>
                    @foreach($pimpinanList as $pim)
                        <option value="{{ $pim->id_user }}" {{ old('diteruskan_ke_user_id') == $pim->id_user ? 'selected' : '' }}>{{ $pim->nama ?: $pim->name }}</option>
                    @endforeach
                </select>
                <small style="color: #64748b; font-size: 11.5px; display: block; margin-top: 3px;">Pilih salah satu pimpinan (misal Dekan / Wadek) atau biarkan kosong untuk semua pimpinan unit.</small>
            </div>
        @else
            <small style="color: #64748b; font-size: 11.5px; display: block; margin-left: 24px;">
                Surat masuk akan otomatis diteruskan ke <strong>{{ $pimpinanList->first()->nama ?: $pimpinanList->first()->name }}</strong>.
            </small>
        @endif
    </div>
@endif

<div style="margin-top: 24px; display: flex; gap: 12px;">
    <button type="submit" style="padding: 11px 24px; background: #2563eb; color: #fff; border: none; border-radius: 8px; font-size: 14px; font-weight: 600; cursor: pointer;">
        <i class="bi bi-save-fill"></i> Simpan Surat Masuk
    </button>
    <a href="{{ route('surat-masuk.index') }}" style="padding: 11px 20px; background: #f1f5f9; color: #475569; border-radius: 8px; font-size: 14px; font-weight: 600; text-decoration: none;">Batal</a>
</div>
</form>
</div>
</div>
@endsection
