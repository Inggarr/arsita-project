@extends('layouts.app')

@section('title', 'Detail Unit - ' . $unit->nama_unit)

@section('content')
<div style="margin-bottom: 18px;">
    <a href="{{ route('unit-organisasi.index') }}" style="font-size: 13px; color: #2563eb; text-decoration: none; font-weight: 600;">← Kembali ke Unit Organisasi</a>
    <h1 style="font-size: 22px; font-weight: 700; color: #0f172a; margin: 8px 0 4px 0;">{{ $unit->nama_unit }}</h1>
</div>

<div class="card" style="padding: 20px; max-width: 720px;">
    <table style="width: 100%; border-collapse: collapse; font-size: 13.5px;">
        <tr><td style="padding: 8px 0; color: #64748b; width: 180px;">Kode Unit</td><td style="padding: 8px 0;"><code>{{ $unit->kode_unit }}</code></td></tr>
        <tr><td style="padding: 8px 0; color: #64748b;">Level</td><td style="padding: 8px 0;">{{ ucfirst($unit->level) }}</td></tr>
        <tr><td style="padding: 8px 0; color: #64748b;">Unit Induk</td><td style="padding: 8px 0;">{{ $unit->parent->nama_unit ?? '-' }}</td></tr>
        <tr><td style="padding: 8px 0; color: #64748b;">Status</td><td style="padding: 8px 0;">{{ ucfirst($unit->status) }}</td></tr>
        <tr><td style="padding: 8px 0; color: #64748b;">Jumlah Pengguna</td><td style="padding: 8px 0;">{{ $unit->users_count }}</td></tr>
        <tr><td style="padding: 8px 0; color: #64748b;">Jumlah Surat Masuk</td><td style="padding: 8px 0;">{{ $unit->surat_masuk_count }}</td></tr>
        <tr><td style="padding: 8px 0; color: #64748b;">Jumlah Surat Keluar</td><td style="padding: 8px 0;">{{ $unit->surat_keluar_count }}</td></tr>
    </table>
    <div style="margin-top: 18px; display: flex; gap: 10px;">
        <a href="{{ route('unit-organisasi.edit', $unit->id_unit) }}" class="btn btn-primary btn-sm">Edit Unit</a>
    </div>
</div>
@endsection
