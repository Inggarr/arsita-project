@extends('layouts.app')

@section('title', 'Unit Organisasi')

@section('content')
<div style="margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
    <div>
        <h1 style="font-size: 22px; font-weight: 700; color: #0f172a; margin: 0 0 4px 0;">Unit Organisasi</h1>
        <p style="font-size: 13.5px; color: #64748b; margin: 0;">Kelola daftar unit kerja, kode penomoran unit, dan hierarki induk.</p>
    </div>
    <a href="#form-tambah-unit" class="btn btn-primary btn-sm"><i class="bi bi-plus-circle"></i> Tambah Unit</a>
</div>

<div class="detail-grid">
    <div class="card">
        <div class="card-header">
            <div class="card-title">Daftar Unit Kerja (Dikelompokkan per Induk)</div>
        </div>
        <div style="padding: 16px;">
            @forelse($groupedUnits as $idx => $group)
                <details {{ $idx === 0 ? 'open' : '' }} style="border: 1px solid #e2e8f0; border-radius: 10px; margin-bottom: 12px; overflow: hidden;">
                    <summary style="padding: 12px 16px; background: #f8fafc; cursor: pointer; font-weight: 700; font-size: 13.5px; color: #0f172a; display: flex; justify-content: space-between; align-items: center;">
                        <span>{{ $group['title'] }} <span style="font-weight: 500; color: #64748b; font-size: 12px;">({{ $group['level'] }})</span></span>
                        <span style="background: #e0f2fe; color: #0369a1; padding: 2px 10px; border-radius: 999px; font-size: 12px; font-weight: 600;">{{ $group['items']->count() }} unit</span>
                    </summary>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>Nama Unit</th>
                                    <th>Kode Unit</th>
                                    <th>Level</th>
                                    <th>Induk</th>
                                    <th>Status</th>
                                    <th width="90">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($group['items'] as $u)
                                    <tr>
                                        <td><strong>{{ $u->nama_unit }}</strong></td>
                                        <td><code>{{ $u->kode_unit }}</code></td>
                                        <td>{{ ucfirst($u->level) }}</td>
                                        <td>{{ $u->parent->nama_unit ?? '-' }}</td>
                                        <td>{{ ucfirst($u->status) }}</td>
                                        <td>
                                            <div class="d-flex gap-2">
                                                <a href="{{ route('unit-organisasi.show', $u->id_unit) }}" class="btn btn-secondary btn-sm" title="Detail Unit"><i class="bi bi-eye"></i></a>
                                                <a href="{{ route('unit-organisasi.edit', $u->id_unit) }}" class="btn btn-secondary btn-sm" title="Edit Unit"><i class="bi bi-pencil"></i></a>
                                                <form action="{{ route('pengaturan.unit.destroy', $u->id_unit) }}" method="POST" style="display: inline;" data-confirm="Hapus unit {{ $u->nama_unit }}?" data-confirm-title="Hapus Unit" data-confirm-type="danger">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm" style="background: #fee2e2; color: #b91c1c;" title="Hapus">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </details>
            @empty
                <div style="text-align: center; color: #94a3b8; padding: 20px;">Belum ada unit.</div>
            @endforelse
        </div>
    </div>

    <div class="card" id="form-tambah-unit">
        <div class="card-header">
            <div class="card-title">Tambah Unit Baru</div>
        </div>
        <form action="{{ route('pengaturan.unit.store') }}" method="POST" style="padding: 18px;">
            @csrf
            <input type="hidden" name="status" value="aktif">
            <div style="margin-bottom: 12px;">
                <label style="display: block; font-size: 12.5px; font-weight: 600; margin-bottom: 4px;">Nama Unit</label>
                <input type="text" name="nama_unit" required class="form-control" style="width: 100%; padding: 8px 10px; border: 1px solid #cbd5e1; border-radius: 6px;">
            </div>
            <div style="margin-bottom: 12px;">
                <label style="display: block; font-size: 12.5px; font-weight: 600; margin-bottom: 4px;">Kode Unit</label>
                <input type="text" name="kode_unit" required class="form-control" style="width: 100%; padding: 8px 10px; border: 1px solid #cbd5e1; border-radius: 6px;">
            </div>
            <div style="margin-bottom: 12px;">
                <label style="display: block; font-size: 12.5px; font-weight: 600; margin-bottom: 4px;">Level</label>
                <select name="level" required style="width: 100%; padding: 8px 10px; border: 1px solid #cbd5e1; border-radius: 6px;">
                    @foreach(['rektorat', 'fakultas', 'prodi', 'lembaga', 'upt', 'pusat'] as $lvl)
                        <option value="{{ $lvl }}">{{ ucfirst($lvl) }}</option>
                    @endforeach
                </select>
            </div>
            <div style="margin-bottom: 16px;">
                <label style="display: block; font-size: 12.5px; font-weight: 600; margin-bottom: 4px;">Unit Induk (Opsional)</label>
                <select name="id_parent" style="width: 100%; padding: 8px 10px; border: 1px solid #cbd5e1; border-radius: 6px;">
                    <option value="">-- Tidak Ada --</option>
                    @foreach($units as $p)
                        <option value="{{ $p->id_unit }}">{{ $p->nama_unit }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn btn-primary" style="width: 100%;">Simpan Unit</button>
        </form>
    </div>
</div>
@endsection
