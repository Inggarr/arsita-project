@extends('layouts.app')

@section('title', 'Rincian Unit - ' . $unit->nama_unit)

@section('content')
<div style="margin-bottom: 18px;">
    <a href="{{ route('pantau-unit.index') }}" style="font-size: 13px; color: #2563eb; text-decoration: none; font-weight: 600;">← Kembali ke Pantau per Unit</a>
    <h1 style="font-size: 22px; font-weight: 700; color: #0f172a; margin: 8px 0 4px 0;">{{ $unit->nama_unit }}</h1>
    <p style="font-size: 13px; color: #64748b; margin: 0;">Rincian persuratan unit kerja (hanya lihat).</p>
</div>

<div style="display: flex; gap: 10px; margin-bottom: 18px; border-bottom: 1px solid #e2e8f0; padding-bottom: 10px;">
    <a href="{{ route('pantau-unit.show', ['id' => $unit->id_unit, 'tab' => 'surat-masuk']) }}"
       style="padding: 8px 16px; border-radius: 8px; font-size: 13px; font-weight: 600; text-decoration: none; {{ $tab === 'surat-masuk' ? 'background: #0f172a; color: #fff;' : 'background: #f1f5f9; color: #475569;' }}">
        Surat Masuk ({{ $suratMasukList->count() }})
    </a>
    <a href="{{ route('pantau-unit.show', ['id' => $unit->id_unit, 'tab' => 'surat-keluar']) }}"
       style="padding: 8px 16px; border-radius: 8px; font-size: 13px; font-weight: 600; text-decoration: none; {{ $tab === 'surat-keluar' ? 'background: #0f172a; color: #fff;' : 'background: #f1f5f9; color: #475569;' }}">
        Surat Keluar ({{ $suratKeluarList->count() }})
    </a>
    <a href="{{ route('pantau-unit.show', ['id' => $unit->id_unit, 'tab' => 'disposisi']) }}"
       style="padding: 8px 16px; border-radius: 8px; font-size: 13px; font-weight: 600; text-decoration: none; {{ $tab === 'disposisi' ? 'background: #0f172a; color: #fff;' : 'background: #f1f5f9; color: #475569;' }}">
        Disposisi ({{ $disposisiList->count() }})
    </a>
</div>

<div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; overflow-x: auto;">
    @if($tab === 'surat-keluar')
        <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
            <thead>
                <tr style="background: #f8fafc; border-bottom: 1px solid #e2e8f0; text-align: left;">
                    <th style="padding: 12px 14px;">Nomor Surat</th>
                    <th style="padding: 12px 14px;">Perihal</th>
                    <th style="padding: 12px 14px;">Status</th>
                    <th style="padding: 12px 14px;">Detail</th>
                </tr>
            </thead>
            <tbody>
                @forelse($suratKeluarList as $sk)
                    <tr style="border-bottom: 1px solid #f1f5f9;">
                        <td style="padding: 12px 14px;">{{ $sk->nomorSurat->nomor_surat_lengkap ?? '-' }}</td>
                        <td style="padding: 12px 14px;">{{ $sk->perihal }}</td>
                        <td style="padding: 12px 14px;">{{ $sk->status_surat }}</td>
                        <td style="padding: 12px 14px;">
                            <a href="{{ route('surat-keluar.show', $sk->id_surat_keluar) }}" style="color: #2563eb; font-weight: 600; text-decoration: none;">Lihat</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" style="padding: 24px; text-align: center; color: #94a3b8;">Tidak ada surat keluar.</td></tr>
                @endforelse
            </tbody>
        </table>
    @elseif($tab === 'disposisi')
        <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
            <thead>
                <tr style="background: #f8fafc; border-bottom: 1px solid #e2e8f0; text-align: left;">
                    <th style="padding: 12px 14px;">Perihal Surat</th>
                    <th style="padding: 12px 14px;">Instruksi</th>
                    <th style="padding: 12px 14px;">Sifat</th>
                    <th style="padding: 12px 14px;">Detail</th>
                </tr>
            </thead>
            <tbody>
                @forelse($disposisiList as $d)
                    <tr style="border-bottom: 1px solid #f1f5f9;">
                        <td style="padding: 12px 14px;">{{ $d->suratMasuk->perihal ?? '-' }}</td>
                        <td style="padding: 12px 14px;">{{ $d->instruksi }}</td>
                        <td style="padding: 12px 14px;">{{ $d->sifat }}</td>
                        <td style="padding: 12px 14px;">
                            <a href="{{ route('disposisi.show', $d->id_disposisi) }}" style="color: #2563eb; font-weight: 600; text-decoration: none;">Lihat</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" style="padding: 24px; text-align: center; color: #94a3b8;">Tidak ada disposisi.</td></tr>
                @endforelse
            </tbody>
        </table>
    @else
        <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
            <thead>
                <tr style="background: #f8fafc; border-bottom: 1px solid #e2e8f0; text-align: left;">
                    <th style="padding: 12px 14px;">No. Surat Asal</th>
                    <th style="padding: 12px 14px;">Asal Surat</th>
                    <th style="padding: 12px 14px;">Perihal</th>
                    <th style="padding: 12px 14px;">Detail</th>
                </tr>
            </thead>
            <tbody>
                @forelse($suratMasukList as $sm)
                    <tr style="border-bottom: 1px solid #f1f5f9;">
                        <td style="padding: 12px 14px;">{{ $sm->no_surat_asal }}</td>
                        <td style="padding: 12px 14px;">{{ $sm->asal_surat }}</td>
                        <td style="padding: 12px 14px;">{{ $sm->perihal }}</td>
                        <td style="padding: 12px 14px;">
                            <a href="{{ route('surat-masuk.show', $sm->id_surat_masuk) }}" style="color: #2563eb; font-weight: 600; text-decoration: none;">Lihat</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" style="padding: 24px; text-align: center; color: #94a3b8;">Tidak ada surat masuk.</td></tr>
                @endforelse
            </tbody>
        </table>
    @endif
</div>
@endsection
