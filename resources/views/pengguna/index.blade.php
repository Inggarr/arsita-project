@extends('layouts.app')
@section('title', 'Kelola Pengguna Sistem')

@section('content')
<div class="detail-grid">
    <!-- Daftar Pengguna -->
    <div class="card">
        <div class="card-header">
            <div>
                <div class="card-title">Daftar Akun Pengguna ARSITA</div>
                <div class="card-subtitle">
                    Hak akses role dan penempatan unit kerja pegawai
                </div>
            </div>
        </div>

        <div class="card-header" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
            <div>
                <div class="card-title">Daftar Akun Pengguna ARSITA</div>
                <div class="card-subtitle">
                    Hak akses role dan penempatan unit kerja pegawai (dikelompokkan per unit)
                </div>
            </div>
            <form method="GET" action="{{ route('pengguna.index') }}" style="display: flex; gap: 8px; align-items: center;">
                <input type="text" name="q" value="{{ $q ?? '' }}" placeholder="Cari unit, jabatan, kode jabatan, atau nama..." style="padding: 8px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 13px; min-width: 280px;">
                <button type="submit" class="btn btn-primary btn-sm">Cari</button>
                @if(!empty($q))
                    <a href="{{ route('pengguna.index') }}" class="btn btn-secondary btn-sm">Reset</a>
                @endif
            </form>
        </div>

        <div style="padding: 16px;">
            @forelse($groupedUsers as $idx => $group)
                <details {{ !empty($q) || $idx === 0 ? 'open' : '' }} style="border: 1px solid #e2e8f0; border-radius: 10px; margin-bottom: 12px; overflow: hidden; background: #fff;">
                    <summary style="padding: 12px 16px; background: #f8fafc; cursor: pointer; font-weight: 700; font-size: 13.5px; color: #0f172a; display: flex; justify-content: space-between; align-items: center;">
                        <span>{{ $group['label'] }} <span style="font-weight: 500; color: #64748b; font-size: 12px;">({{ $group['level'] }})</span></span>
                        <span style="background: #e0f2fe; color: #0369a1; padding: 2px 10px; border-radius: 999px; font-size: 12px; font-weight: 600;">{{ $group['users']->count() }} pengguna</span>
                    </summary>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>Nama &amp; Username</th>
                                    <th>Kode Jabatan</th>
                                    <th>Role Akses</th>
                                    <th>Status</th>
                                    <th width="100">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($group['users'] as $u)
                                    <tr style="{{ !empty($q) ? 'background: #fefce8;' : '' }}">
                                        <td>
                                            <b>{{ $u->nama }}</b><br>
                                            <small class="text-muted">@{{ $u->username }}</small>
                                        </td>
                                        <td>
                                            @if($u->kode_jabatan)
                                                <code style="background: #eff6ff; color: #1e40af; padding: 2px 7px; border-radius: 4px; font-weight: 700; border: 1px solid #bfdbfe;">{{ $u->kode_jabatan }}</code>
                                            @else
                                                <span class="text-muted" style="font-size: 12px;">—</span>
                                            @endif
                                        </td>
                                        <td>
                                            <span style="font-size: 11.5px; font-weight: 600; background: #f1f5f9; padding: 2px 8px; border-radius: 4px;">
                                                {{ $u->role?->nama_role ?? '—' }}
                                            </span>
                                        </td>
                                        <td>
                                            @if($u->status === 'aktif')
                                                <span style="color: var(--success); font-weight: 600; font-size: 12px;">Aktif</span>
                                            @else
                                                <span style="color: var(--danger); font-weight: 600; font-size: 12px;">Nonaktif</span>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="d-flex gap-2">
                                                <a href="{{ route('pengguna.edit', $u->id_user) }}" class="btn btn-secondary btn-sm" title="Edit Pengguna">
                                                    <i class="bi bi-pencil"></i>
                                                </a>
                                                <form action="{{ route('pengguna.destroy', $u->id_user) }}" method="POST" style="display: inline;" data-confirm="Hapus/Nonaktifkan pengguna ini?" data-confirm-title="Konfirmasi Hapus" data-confirm-type="danger">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm" style="background: #fee2e2; color: #b91c1c;" title="Hapus">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" style="text-align: center; color: #94a3b8; padding: 14px;">Belum ada pengguna di unit ini.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </details>
            @empty
                <div style="padding: 28px; text-align: center; color: #64748b; background: #f8fafc; border-radius: 10px; border: 1px dashed #cbd5e1;">
                    Tidak ada hasil yang cocok dengan pencarian "{{ $q }}".
                </div>
            @endforelse
        </div>
    </div>

    <!-- Tambah Pengguna Baru -->
    <div class="card">
        <div class="card-header">
            <div class="card-title">Tambah Pengguna Baru</div>
        </div>

        @if($errors->any())
            <div class="alert alert-danger">
                @foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach
            </div>
        @endif

        <form action="{{ route('pengguna.store') }}" method="POST">
            @csrf
            <div class="form-group">
                <label for="nama">Nama Lengkap &amp; Gelar *</label>
                <input type="text" name="nama" id="nama" value="{{ old('nama') }}" placeholder="Contoh: Dr. H. Ahmad, M.Ag." required>
            </div>

            <div class="form-group">
                <label for="kode_jabatan">Kode Jabatan Penandatangan (Opsional)</label>
                <input type="text" name="kode_jabatan" id="kode_jabatan" value="{{ old('kode_jabatan') }}" placeholder="Contoh: R, R.III, F.I, J.I.16">
                <small class="text-muted" style="font-size: 11px;">Digunakan untuk kode penandatangan surat (kode.md) bila user ini adalah pimpinan/pejabat penandatangan.</small>
            </div>

            <div class="form-group">
                <label for="username">Username Login *</label>
                <input type="text" name="username" id="username" value="{{ old('username') }}" placeholder="Contoh: ahmad_tu" required>
            </div>

            <div class="form-group">
                <label for="password">Password *</label>
                <input type="password" name="password" id="password" placeholder="Minimal 6 karakter" required>
            </div>

            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" name="email" id="email" value="{{ old('email') }}" placeholder="Contoh: ahmad@uinssc.ac.id">
            </div>

            <div class="form-group">
                <label for="id_unit">Unit Kampus *</label>
                <select name="id_unit" id="id_unit" required onchange="checkPimpinanProdi()">
                    <option value="">-- Pilih Unit --</option>
                    @foreach($units as $unit)
                        <option value="{{ $unit->id_unit }}" data-level="{{ $unit->level }}" {{ old('id_unit') == $unit->id_unit ? 'selected' : '' }}>
                            {{ $unit->nama_unit }} ({{ $unit->kode_unit }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="form-group">
                <label for="id_role">Role Pengguna *</label>
                <select name="id_role" id="id_role" required onchange="checkPimpinanProdi()">
                    <option value="">-- Pilih Role --</option>
                    @foreach($roles as $r)
                        <option value="{{ $r->id_role }}" {{ old('id_role') == $r->id_role ? 'selected' : '' }}>
                            {{ $r->nama_role }} ({{ $r->deskripsi ?? '-' }})
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Alert Informasi Pimpinan Prodi Aktif & Opsi Penggantian --}}
            <div id="box-pimpinan-prodi-warning" style="display: none; background: #fffbeb; border: 1.5px solid #fde68a; border-radius: 8px; padding: 12px; margin-bottom: 14px;">
                <div style="display: flex; gap: 8px; align-items: flex-start;">
                    <i class="bi bi-exclamation-triangle-fill" style="color: #d97706; font-size: 16px; margin-top: 1px;"></i>
                    <div style="font-size: 12.5px; color: #92400e;">
                        <div>Prodi ini sudah memiliki pimpinan aktif: <strong id="nama-pimpinan-lama">—</strong>.</div>
                        <div style="margin-top: 6px;">
                            <label style="display: flex; align-items: center; gap: 6px; font-weight: 600; cursor: pointer; color: #b45309;">
                                <input type="checkbox" name="ganti_pimpinan" value="1" style="accent-color: #d97706; width: 16px; height: 16px;">
                                Ganti Pimpinan Lama (Nonaktifkan pimpinan lama & jadikan user baru ini pimpinan aktif)
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 8px;">
                Daftarkan Pengguna
            </button>
        </form>
    </div>
</div>

@push('scripts')
<script>
    const pimpinanProdiMap = @json($pimpinanProdiMap);

    function checkPimpinanProdi() {
        const unitSelect = document.getElementById('id_unit');
        const roleSelect = document.getElementById('id_role');
        const warningBox = document.getElementById('box-pimpinan-prodi-warning');
        const namaLabel = document.getElementById('nama-pimpinan-lama');

        if (!unitSelect || !roleSelect || !warningBox) return;

        const selectedUnitId = unitSelect.value;
        const selectedRole = roleSelect.value;
        const selectedOption = unitSelect.options[unitSelect.selectedIndex];
        const level = selectedOption ? selectedOption.getAttribute('data-level') : '';

        // Role 4 = pimpinan, level = prodi
        if (selectedRole == '4' && level === 'prodi' && pimpinanProdiMap[selectedUnitId]) {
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
