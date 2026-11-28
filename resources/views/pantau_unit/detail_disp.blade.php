@extends('layouts.app')

@section('title', 'Disposisi - ' . $unit->nama_unit)

@section('content')
<div style="margin-bottom: 18px;">
    <a href="{{ route('admin.pantau.disposisi') }}" style="font-size: 13px; color: #2563eb; text-decoration: none; font-weight: 600;">← Kembali ke Daftar Unit</a>
    <h1 style="font-size: 22px; font-weight: 700; color: #0f172a; margin: 8px 0 4px 0;">Disposisi: {{ $unit->nama_unit }}</h1>
</div>

<div style="display: flex; gap: 10px; margin-bottom: 18px; border-bottom: 1px solid #e2e8f0; padding-bottom: 10px;">
    <a href="{{ route('admin.pantau.disposisi.unit', ['unit' => $unit->id_unit, 'tab' => 'diterbitkan']) }}"
       style="padding: 8px 16px; border-radius: 8px; font-size: 13px; font-weight: 600; text-decoration: none; {{ $tab === 'diterbitkan' ? 'background: #0f172a; color: #fff;' : 'background: #f1f5f9; color: #475569;' }}">
        Diterbitkan
    </a>
    <a href="{{ route('admin.pantau.disposisi.unit', ['unit' => $unit->id_unit, 'tab' => 'diterima']) }}"
       style="padding: 8px 16px; border-radius: 8px; font-size: 13px; font-weight: 600; text-decoration: none; {{ $tab === 'diterima' ? 'background: #0f172a; color: #fff;' : 'background: #f1f5f9; color: #475569;' }}">
        Diterima
    </a>
</div>

<div class="pantau-table-scroll" style="background: #fff; border: 1px solid #e2e8f0; border-radius: 12px;">
    @if($tab === 'diterima')
        <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
            <thead>
                <tr style="background: #f8fafc; border-bottom: 1px solid #e2e8f0; text-align: left;">
                    <th style="padding: 12px 14px;">Perihal Surat</th>
                    <th style="padding: 12px 14px;">Pengirim</th>
                    <th style="padding: 12px 14px;">Instruksi</th>
                    <th style="padding: 12px 14px;">Status</th>
                    <th style="padding: 12px 14px;">Detail</th>
                </tr>
            </thead>
            <tbody>
                @forelse($items as $dt)
                    <tr style="border-bottom: 1px solid #f1f5f9;">
                        <td style="padding: 12px 14px;">{{ $dt->disposisi->suratMasuk->perihal ?? '-' }}</td>
                        <td style="padding: 12px 14px;">{{ $dt->disposisi->pengirim->nama ?? '-' }}</td>
                        <td style="padding: 12px 14px;">{{ $dt->disposisi->instruksi ?? '-' }}</td>
                        <td style="padding: 12px 14px;">{{ $dt->status }}</td>
                        <td style="padding: 12px 14px;">
                            <a href="{{ route('disposisi.show', $dt->id_disposisi_tujuan) }}" style="color: #2563eb; font-weight: 600; text-decoration: none;">Lihat</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" style="padding: 24px; text-align: center; color: #94a3b8;">Tidak ada disposisi diterima.</td></tr>
                @endforelse
            </tbody>
        </table>
    @else
        <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
            <thead>
                <tr style="background: #f8fafc; border-bottom: 1px solid #e2e8f0; text-align: left;">
                    <th style="padding: 12px 14px;">Perihal Surat</th>
                    <th style="padding: 12px 14px;">Pimpinan Penerbit</th>
                    <th style="padding: 12px 14px;">Instruksi</th>
                    <th style="padding: 12px 14px;">Sifat</th>
                    <th style="padding: 12px 14px;">Detail</th>
                </tr>
            </thead>
            <tbody>
                @forelse($items as $d)
                    <tr style="border-bottom: 1px solid #f1f5f9;">
                        <td style="padding: 12px 14px;">{{ $d->suratMasuk->perihal ?? '-' }}</td>
                        <td style="padding: 12px 14px;">{{ $d->pengirim->nama ?? '-' }}</td>
                        <td style="padding: 12px 14px;">{{ $d->instruksi }}</td>
                        <td style="padding: 12px 14px;">{{ $d->sifat }}</td>
                        <td style="padding: 12px 14px;">
                            @if($d->tujuan->first())
                                <a href="{{ route('disposisi.show', $d->tujuan->first()->id_disposisi_tujuan) }}" style="color: #2563eb; font-weight: 600; text-decoration: none;">Lihat</a>
                            @else
                                -
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" style="padding: 24px; text-align: center; color: #94a3b8;">Tidak ada disposisi diterbitkan.</td></tr>
                @endforelse
            </tbody>
        </table>
    @endif
</div>

<div style="margin-top: 16px;">{{ $items->links() }}</div>
@endsection
