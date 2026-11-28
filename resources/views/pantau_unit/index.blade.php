@extends('layouts.app')

@section('title', 'Pantau per Unit')

@section('content')
<div class="page-header" style="margin-bottom: 20px;">
    <h1 style="font-size: 22px; font-weight: 700; color: #0f172a; margin: 0 0 6px 0;">Pantau per Unit</h1>
    <p style="font-size: 13.5px; color: #64748b; margin: 0;">Ringkasan jumlah surat masuk, surat keluar per status, dan disposisi per status tujuan pada setiap unit kerja.</p>
</div>

<div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 18px; margin-bottom: 20px;">
    <form method="GET" action="{{ route('pantau-unit.index') }}" style="display: flex; gap: 12px; flex-wrap: wrap; align-items: end;">
        <div>
            <label style="display: block; font-size: 12px; font-weight: 600; color: #475569; margin-bottom: 4px;">Dari Tanggal</label>
            <input type="date" name="tanggal_dari" value="{{ $tanggalDari }}" style="padding: 8px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 13px;">
        </div>
        <div>
            <label style="display: block; font-size: 12px; font-weight: 600; color: #475569; margin-bottom: 4px;">Sampai Tanggal</label>
            <input type="date" name="tanggal_sampai" value="{{ $tanggalSampai }}" style="padding: 8px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 13px;">
        </div>
        <button type="submit" class="btn btn-primary" style="padding: 8px 16px; font-size: 13px;">Filter</button>
        @if($tanggalDari || $tanggalSampai)
            <a href="{{ route('pantau-unit.index') }}" class="btn btn-secondary" style="padding: 8px 16px; font-size: 13px;">Reset</a>
        @endif
    </form>
</div>

<div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; overflow-x: auto;">
    <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
        <thead>
            <tr style="background: #f8fafc; border-bottom: 1px solid #e2e8f0; text-align: left;">
                <th style="padding: 12px 14px;">Unit Kerja</th>
                <th style="padding: 12px 10px; text-align: center;">Surat Masuk</th>
                <th style="padding: 12px 10px; text-align: center;">SK Draft</th>
                <th style="padding: 12px 10px; text-align: center;">SK Menunggu ACC</th>
                <th style="padding: 12px 10px; text-align: center;">SK Revisi</th>
                <th style="padding: 12px 10px; text-align: center;">SK Disetujui</th>
                <th style="padding: 12px 10px; text-align: center;">SK Terkirim</th>
                <th style="padding: 12px 10px; text-align: center;">SK Diarsipkan</th>
                <th style="padding: 12px 10px; text-align: center;">Disp. Belum</th>
                <th style="padding: 12px 10px; text-align: center;">Disp. Diproses</th>
                <th style="padding: 12px 10px; text-align: center;">Disp. Selesai</th>
                <th style="padding: 12px 14px; text-align: center;">Rincian</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rekap as $row)
                <tr style="border-bottom: 1px solid #f1f5f9;">
                    <td style="padding: 12px 14px; font-weight: 600; color: #0f172a;">{{ $row['unit']->nama_unit }}</td>
                    <td style="padding: 12px 10px; text-align: center;">{{ $row['surat_masuk'] }}</td>
                    <td style="padding: 12px 10px; text-align: center;">{{ $row['sk_draft'] }}</td>
                    <td style="padding: 12px 10px; text-align: center;">{{ $row['sk_menunggu_acc'] }}</td>
                    <td style="padding: 12px 10px; text-align: center;">{{ $row['sk_revisi'] }}</td>
                    <td style="padding: 12px 10px; text-align: center;">{{ $row['sk_disetujui'] }}</td>
                    <td style="padding: 12px 10px; text-align: center;">{{ $row['sk_terkirim'] }}</td>
                    <td style="padding: 12px 10px; text-align: center;">{{ $row['sk_diarsipkan'] }}</td>
                    <td style="padding: 12px 10px; text-align: center;">{{ $row['disp_belum_diproses'] }}</td>
                    <td style="padding: 12px 10px; text-align: center;">{{ $row['disp_diproses'] }}</td>
                    <td style="padding: 12px 10px; text-align: center;">{{ $row['disp_selesai'] }}</td>
                    <td style="padding: 12px 14px; text-align: center;">
                        <a href="{{ route('pantau-unit.show', $row['unit']->id_unit) }}" style="color: #2563eb; font-weight: 600; text-decoration: none;">Lihat</a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="12" style="padding: 24px; text-align: center; color: #94a3b8;">Belum ada data unit.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
