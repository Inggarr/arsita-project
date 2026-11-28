@extends('layouts.app')

@section('title', 'Pemantauan Surat Keluar per Unit')

@section('content')
<div style="margin-bottom: 20px;">
    <h1 style="font-size: 22px; font-weight: 700; color: #0f172a; margin: 0 0 4px 0;">Pemantauan Surat Keluar per Unit</h1>
    <p style="font-size: 13.5px; color: #64748b; margin: 0;">Pilih unit kerja untuk melihat daftar surat keluar (read-only).</p>
</div>

<form method="GET" action="{{ route('admin.pantau.surat-keluar') }}" style="display: flex; gap: 10px; flex-wrap: wrap; margin-bottom: 18px;">
    <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama unit..." style="padding: 8px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 13px; min-width: 220px;">
    <select name="level" style="padding: 8px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 13px;">
        <option value="">Semua Level</option>
        @foreach($levels as $lvl)
            <option value="{{ $lvl }}" {{ request('level') === $lvl ? 'selected' : '' }}>{{ ucfirst($lvl) }}</option>
        @endforeach
    </select>
    <button type="submit" class="btn btn-primary" style="padding: 8px 16px; font-size: 13px;">Filter</button>
    @if(request()->hasAny(['q', 'level']))
        <a href="{{ route('admin.pantau.surat-keluar') }}" class="btn btn-secondary" style="padding: 8px 16px; font-size: 13px;">Reset</a>
    @endif
</form>

<div class="pantau-table-scroll" style="background: #fff; border: 1px solid #e2e8f0; border-radius: 12px;">
    <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
        <thead>
            <tr style="background: #f8fafc; border-bottom: 1px solid #e2e8f0; text-align: left;">
                <th style="padding: 12px 14px;">Nama Unit</th>
                <th style="padding: 12px 10px;">Level</th>
                <th style="padding: 12px 10px;">Unit Induk</th>
                <th style="padding: 12px 8px; text-align: center;">Total</th>
                <th style="padding: 12px 8px; text-align: center;">Draft</th>
                <th style="padding: 12px 8px; text-align: center;">Menunggu ACC</th>
                <th style="padding: 12px 8px; text-align: center;">Revisi</th>
                <th style="padding: 12px 8px; text-align: center;">Disetujui</th>
                <th style="padding: 12px 8px; text-align: center;">Terkirim</th>
                <th style="padding: 12px 8px; text-align: center;">Diarsipkan</th>
                <th style="padding: 12px 14px; text-align: center;">Rincian</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $row)
                <tr style="border-bottom: 1px solid #f1f5f9;">
                    <td style="padding: 12px 14px; font-weight: 600;">{{ $row['unit']->nama_unit }}</td>
                    <td style="padding: 12px 10px;">{{ ucfirst($row['unit']->level) }}</td>
                    <td style="padding: 12px 10px;">{{ $row['unit']->parent->nama_unit ?? '-' }}</td>
                    <td style="padding: 12px 8px; text-align: center; font-weight: 700;">{{ $row['total'] }}</td>
                    <td style="padding: 12px 8px; text-align: center;">{{ $row['draft'] }}</td>
                    <td style="padding: 12px 8px; text-align: center;">{{ $row['menunggu_acc'] }}</td>
                    <td style="padding: 12px 8px; text-align: center;">{{ $row['revisi'] }}</td>
                    <td style="padding: 12px 8px; text-align: center;">{{ $row['disetujui'] }}</td>
                    <td style="padding: 12px 8px; text-align: center;">{{ $row['terkirim'] }}</td>
                    <td style="padding: 12px 8px; text-align: center;">{{ $row['diarsipkan'] }}</td>
                    <td style="padding: 12px 14px; text-align: center;">
                        <a href="{{ route('admin.pantau.surat-keluar.unit', $row['unit']->id_unit) }}" style="color: #2563eb; font-weight: 600; text-decoration: none;">Lihat</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="11" style="padding: 24px; text-align: center; color: #94a3b8;">Tidak ada unit ditemukan.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
