@extends('layouts.app')
@section('title', 'Edit Data Pengguna')

@section('content')
<div class="card" style="max-width: 650px; margin: 0 auto;">
    <div class="card-header">
        <div>
            <div class="card-title">Edit Data Pengguna</div>
            <div class="card-subtitle">Perbarui hak akses, unit penempatan, atau reset password</div>
        </div>
        <a href="{{ route('pengguna.index') }}" class="btn btn-secondary btn-sm">Kembali</a>
    </div>

    @if($errors->any())
        <div class="alert alert-danger">
            @foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach
        </div>
    @endif

    <form action="{{ route('pengguna.update', $pengguna->id_user) }}" method="POST">
        @csrf
        @method('PUT')

        <div class="form-group">
            <label for="nama">Nama Lengkap &amp; Gelar *</label>
            <input type="text" name="nama" id="nama" value="{{ old('nama', $pengguna->nama) }}" required>
        </div>

        <div class="form-group">
            <label for="kode_jabatan">Kode Jabatan Penandatangan (Opsional)</label>
            <input type="text" name="kode_jabatan" id="kode_jabatan" value="{{ old('kode_jabatan', $pengguna->kode_jabatan) }}" placeholder="Contoh: R, R.III, F.I, J.I.16">
            <small class="text-muted" style="font-size: 11px;">Kode pejabat penandatangan surat berdasarkan pedoman dinas (kode.md).</small>
        </div>

        <div class="form-group">
            <label for="username">Username Login *</label>
            <input type="text" name="username" id="username" value="{{ old('username', $pengguna->username) }}" required>
        </div>

        <div class="form-group">
            <label for="password">Password Baru</label>
            <input type="password" name="password" id="password" placeholder="Biarkan kosong jika tidak ingin mengubah password">
        </div>

        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" name="email" id="email" value="{{ old('email', $pengguna->email) }}">
        </div>

        <div class="form-group">
            <label for="id_unit">Unit Kampus *</label>
            <select name="id_unit" id="id_unit" required onchange="checkPimpinanProdi()">
                @foreach($units as $unit)
                    <option value="{{ $unit->id_unit }}" data-level="{{ $unit->level }}" {{ old('id_unit', $pengguna->id_unit) == $unit->id_unit ? 'selected' : '' }}>
                        {{ $unit->nama_unit }} ({{ $unit->kode_unit }})
                    </option>
                @endforeach
            </select>
        </div>

        <div class="form-group">
            <label for="id_role">Role Akses *</label>
            <select name="id_role" id="id_role" required onchange="checkPimpinanProdi()">
                @foreach($roles as $r)
                    <option value="{{ $r->id_role }}" {{ old('id_role', $pengguna->id_role) == $r->id_role ? 'selected' : '' }}>
                        {{ $r->nama_role }} ({{ $r->deskripsi ?? '-' }})
                    </option>
                @endforeach
            </select>
        </div>

        <div class="form-group">
            <label for="status">Status Akun</label>
            <select name="status" id="status" onchange="checkPimpinanProdi()">
                <option value="aktif" {{ old('status', $pengguna->status) === 'aktif' ? 'selected' : '' }}>Aktif</option>
                <option value="nonaktif" {{ old('status', $pengguna->status) === 'nonaktif' ? 'selected' : '' }}>Nonaktif</option>
            </select>
        </div>

        {{-- Alert Informasi Pimpinan Prodi Aktif & Opsi Penggantian --}}
        <div id="box-pimpinan-prodi-warning" style="display: none; background: #fffbeb; border: 1.5px solid #fde68a; border-radius: 8px; padding: 12px; margin-bottom: 14px;">
            <div style="display: flex; gap: 8px; align-items: flex-start;">
                <i class="bi bi-exclamation-triangle-fill" style="color: #d97706; font-size: 16px; margin-top: 1px;"></i>
                <div style="font-size: 12.5px; color: #92400e;">
                    <div>Prodi ini sudah memiliki pimpinan aktif lain: <strong id="nama-pimpinan-lama">—</strong>.</div>
                    <div style="margin-top: 6px;">
                        <label style="display: flex; align-items: center; gap: 6px; font-weight: 600; cursor: pointer; color: #b45309;">
                            <input type="checkbox" name="ganti_pimpinan" value="1" style="accent-color: #d97706; width: 16px; height: 16px;">
                            Ganti Pimpinan Lama (Nonaktifkan pimpinan lama & jadikan pengguna ini pimpinan aktif prodi)
                        </label>
                    </div>
                </div>
            </div>
        </div>

        <div class="form-actions">
            <a href="{{ route('pengguna.index') }}" class="btn btn-secondary">Batal</a>
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-check2-circle"></i> Simpan Perubahan
            </button>
        </div>
    </form>
</div>

@push('scripts')
<script>
    const pimpinanProdiMap = @json($pimpinanProdiMap);

    function checkPimpinanProdi() {
        const unitSelect = document.getElementById('id_unit');
        const roleSelect = document.getElementById('id_role');
        const statusSelect = document.getElementById('status');
        const warningBox = document.getElementById('box-pimpinan-prodi-warning');
        const namaLabel = document.getElementById('nama-pimpinan-lama');

        if (!unitSelect || !roleSelect || !statusSelect || !warningBox) return;

        const selectedUnitId = unitSelect.value;
        const selectedRole = roleSelect.value;
        const selectedStatus = statusSelect.value;
        const selectedOption = unitSelect.options[unitSelect.selectedIndex];
        const level = selectedOption ? selectedOption.getAttribute('data-level') : '';

        // Role 4 = pimpinan, status aktif, level = prodi
        if (selectedRole == '4' && selectedStatus === 'aktif' && level === 'prodi' && pimpinanProdiMap[selectedUnitId]) {
            namaLabel.textContent = pimpinanProdiMap[selectedUnitId].nama;
            warningBox.style.display = 'block';
        } else {
            warningBox.style.display = 'none';
        }
    }

    document.addEventListener('DOMContentLoaded', checkPimpinanProdi);
</script>
@endpush
@endsection
