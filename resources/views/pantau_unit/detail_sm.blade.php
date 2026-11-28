@extends('layouts.app')

@section('title', 'Surat Masuk - ' . $unit->nama_unit)

@section('content')
<div style="margin-bottom: 18px;">
    <a href="{{ route('admin.pantau.surat-masuk') }}" style="font-size: 13px; color: #2563eb; text-decoration: none; font-weight: 600;">← Kembali ke Daftar Unit</a>
    <h1 style="font-size: 22px; font-weight: 700; color: #0f172a; margin: 8px 0 4px 0;">Surat Masuk: {{ $unit->nama_unit }}</h1>
</div>

<form method="GET" action="{{ route('admin.pantau.surat-masuk.unit', $unit->id_unit) }}" style="display: flex; gap: 10px; margin-bottom: 16px;">
    <select name="status" style="padding: 8px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 13px;">
        <option value="">Semua Status</option>
        <option value="belum_ditinjau" {{ request('status') === 'belum_ditinjau' ? 'selected' : '' }}>Belum Ditinjau</option>
        <option value="diarsipkan" {{ request('status') === 'diarsipkan' ? 'selected' : '' }}>Diarsipkan</option>
    </select>
    <button type="submit" class="btn btn-primary" style="padding: 8px 16px; font-size: 13px;">Filter</button>
</form>

<div class="pantau-table-scroll" style="background: #fff; border: 1px solid #e2e8f0; border-radius: 12px;">
    <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
        <thead>
            <tr style="background: #f8fafc; border-bottom: 1px solid #e2e8f0; text-align: left;">
                <th style="padding: 12px 14px;">Nomor Surat</th>
                <th style="padding: 12px 14px;">Asal Surat</th>
                <th style="padding: 12px 14px;">Perihal</th>
                <th style="padding: 12px 14px;">Tanggal</th>
                <th style="padding: 12px 14px;">Status</th>
                <th style="padding: 12px 14px;">Detail</th>
            </tr>
        </thead>
        <tbody>
            @forelse($items as $sm)
                <tr style="border-bottom: 1px solid #f1f5f9;">
                    <td style="padding: 12px 14px;">{{ $sm->no_surat_asal }}</td>
                    <td style="padding: 12px 14px;">{{ $sm->asal_surat }}</td>
                    <td style="padding: 12px 14px;">{{ $sm->perihal }}</td>
                    <td style="padding: 12px 14px;">{{ $sm->tanggal_terima?->format('d/m/Y') ?? '-' }}</td>
                    <td style="padding: 12px 14px;">{{ $sm->status_arsip }}</td>
                    <td style="padding: 12px 14px;">
                        <a href="{{ route('surat-masuk.show', $sm->id_surat_masuk) }}" style="color: #2563eb; font-weight: 600; text-decoration: none;">Lihat</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" style="padding: 24px; text-align: center; color: #94a3b8;">Tidak ada surat masuk.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div style="margin-top: 16px;">{{ $items->links() }}</div>
@endsection
