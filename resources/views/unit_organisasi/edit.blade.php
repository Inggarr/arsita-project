@extends('layouts.app')

@section('title', 'Edit Unit - ' . $unit->nama_unit)

@section('content')
<div style="margin-bottom: 18px;">
    <a href="{{ route('unit-organisasi.index') }}" style="font-size: 13px; color: #2563eb; text-decoration: none; font-weight: 600;">← Kembali ke Unit Organisasi</a>
    <h1 style="font-size: 22px; font-weight: 700; color: #0f172a; margin: 8px 0 4px 0;">Edit Unit: {{ $unit->nama_unit }}</h1>
</div>

<div class="card" style="padding: 20px; max-width: 600px;">
    <form action="{{ route('pengaturan.unit.update', $unit->id_unit) }}" method="POST">
        @csrf
        @method('PUT')
        <div style="margin-bottom: 12px;">
            <label style="display: block; font-size: 12.5px; font-weight: 600; margin-bottom: 4px;">Nama Unit</label>
            <input type="text" name="nama_unit" value="{{ old('nama_unit', $unit->nama_unit) }}" required style="width: 100%; padding: 8px 10px; border: 1px solid #cbd5e1; border-radius: 6px;">
        </div>
        <div style="margin-bottom: 12px;">
            <label style="display: block; font-size: 12.5px; font-weight: 600; margin-bottom: 4px;">Kode Unit</label>
            <input type="text" name="kode_unit" value="{{ old('kode_unit', $unit->kode_unit) }}" required style="width: 100%; padding: 8px 10px; border: 1px solid #cbd5e1; border-radius: 6px;">
        </div>
        <div style="margin-bottom: 12px;">
            <label style="display: block; font-size: 12.5px; font-weight: 600; margin-bottom: 4px;">Level</label>
            <select name="level" required style="width: 100%; padding: 8px 10px; border: 1px solid #cbd5e1; border-radius: 6px;">
                @foreach(['rektorat', 'fakultas', 'prodi', 'lembaga', 'upt', 'pusat'] as $lvl)
                    <option value="{{ $lvl }}" {{ old('level', $unit->level) === $lvl ? 'selected' : '' }}>{{ ucfirst($lvl) }}</option>
                @endforeach
            </select>
        </div>
        <div style="margin-bottom: 12px;">
            <label style="display: block; font-size: 12.5px; font-weight: 600; margin-bottom: 4px;">Unit Induk (Opsional)</label>
            <select name="id_parent" style="width: 100%; padding: 8px 10px; border: 1px solid #cbd5e1; border-radius: 6px;">
                <option value="">-- Tidak Ada --</option>
                @foreach($units as $p)
                    <option value="{{ $p->id_unit }}" {{ (string) old('id_parent', $unit->id_parent) === (string) $p->id_unit ? 'selected' : '' }}>{{ $p->nama_unit }}</option>
                @endforeach
            </select>
        </div>
        <div style="margin-bottom: 16px;">
            <label style="display: block; font-size: 12.5px; font-weight: 600; margin-bottom: 4px;">Status</label>
            <select name="status" required style="width: 100%; padding: 8px 10px; border: 1px solid #cbd5e1; border-radius: 6px;">
                <option value="aktif" {{ old('status', $unit->status) === 'aktif' ? 'selected' : '' }}>Aktif</option>
                <option value="nonaktif" {{ old('status', $unit->status) === 'nonaktif' ? 'selected' : '' }}>Nonaktif</option>
            </select>
        </div>
        <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
    </form>
</div>
@endsection
