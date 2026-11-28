@extends('layouts.app')

@section('title', 'Dashboard Monitoring Admin')

@section('content')
<div style="margin-bottom: 24px;">
    <h1 style="font-size: 22px; font-weight: 700; color: #0f172a; margin: 0 0 4px 0;">Dashboard Monitoring ARSITA</h1>
    <p style="font-size: 13.5px; color: #64748b; margin: 0;">Ringkasan unit kerja, pengguna, dan statistik persuratan seluruh instansi (read-only).</p>
</div>

<!-- Ringkasan Utama -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px; margin-bottom: 24px;">
    <div style="background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 18px;">
        <div style="font-size: 12px; font-weight: 600; color: #64748b;">Total Unit Kerja</div>
        <div style="font-size: 28px; font-weight: 700; color: #0f172a; margin: 6px 0;">{{ $totalUnit }}</div>
        <div style="font-size: 12px; color: #475569;">
            @foreach($unitPerLevel as $lvl => $cnt)
                <span style="display: inline-block; margin-right: 8px;">{{ ucfirst($lvl) }}: <strong>{{ $cnt }}</strong></span>
            @endforeach
        </div>
    </div>

    <div style="background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 18px;">
        <div style="font-size: 12px; font-weight: 600; color: #64748b;">Total Pengguna</div>
        <div style="font-size: 28px; font-weight: 700; color: #0f172a; margin: 6px 0;">{{ $totalPengguna }}</div>
        <div style="font-size: 12px; color: #475569;">
            Aktif: <strong style="color: #16a34a;">{{ $penggunaAktif }}</strong> &bull;
            Nonaktif: <strong style="color: #dc2626;">{{ $penggunaNonaktif }}</strong>
        </div>
        <div style="font-size: 11.5px; color: #64748b; margin-top: 6px;">
            @foreach($userPerRole as $rName => $rCnt)
                <span style="display: inline-block; margin-right: 8px;">{{ $rName }}: <strong>{{ $rCnt }}</strong></span>
            @endforeach
        </div>
    </div>

    <div style="background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 18px;">
        <div style="font-size: 12px; font-weight: 600; color: #64748b;">Total Surat Masuk</div>
        <div style="font-size: 28px; font-weight: 700; color: #0284c7; margin: 6px 0;">{{ $totalSuratMasuk }}</div>
        <div style="font-size: 11.5px; color: #475569;">
            @foreach($smPerStatus as $st => $cnt)
                <span style="display: inline-block; margin-right: 8px;">{{ $st }}: <strong>{{ $cnt }}</strong></span>
            @endforeach
        </div>
    </div>

    <div style="background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 18px;">
        <div style="font-size: 12px; font-weight: 600; color: #64748b;">Total Surat Keluar</div>
        <div style="font-size: 28px; font-weight: 700; color: #059669; margin: 6px 0;">{{ $totalSuratKeluar }}</div>
        <div style="font-size: 11.5px; color: #475569;">
            @foreach($skPerStatus as $st => $cnt)
                <span style="display: inline-block; margin-right: 8px;">{{ $st }}: <strong>{{ $cnt }}</strong></span>
            @endforeach
        </div>
    </div>

    <div style="background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 18px;">
        <div style="font-size: 12px; font-weight: 600; color: #64748b;">Total Disposisi (Tujuan)</div>
        <div style="font-size: 28px; font-weight: 700; color: #d97706; margin: 6px 0;">{{ $totalDisposisi }}</div>
        <div style="font-size: 11.5px; color: #475569;">
            @foreach($dispPerStatus as $st => $cnt)
                <span style="display: inline-block; margin-right: 8px;">{{ $st }}: <strong>{{ $cnt }}</strong></span>
            @endforeach
        </div>
    </div>
</div>

<!-- Tren Bulanan (Kiri) & Unit Tanpa Pimpinan Aktif (Kanan) -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(340px, 1fr)); gap: 20px; align-items: start;">
    <div style="background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 18px;">
        <h2 style="font-size: 15px; font-weight: 700; color: #0f172a; margin: 0 0 12px 0;">Tren Bulanan (12 Bulan Terakhir)</h2>
        <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
            <thead>
                <tr style="background: #f8fafc; border-bottom: 1px solid #e2e8f0; text-align: left;">
                    <th style="padding: 8px 10px;">Bulan</th>
                    <th style="padding: 8px 10px; text-align: center;">Surat Masuk</th>
                    <th style="padding: 8px 10px; text-align: center;">Surat Keluar</th>
                    <th style="padding: 8px 10px; text-align: center;">Disposisi</th>
                </tr>
            </thead>
            <tbody>
                @foreach($trenBulanan as $row)
                    <tr style="border-bottom: 1px solid #f1f5f9;">
                        <td style="padding: 8px 10px; font-weight: 600;">{{ $row['bulan'] }}</td>
                        <td style="padding: 8px 10px; text-align: center;">{{ $row['sm'] }}</td>
                        <td style="padding: 8px 10px; text-align: center;">{{ $row['sk'] }}</td>
                        <td style="padding: 8px 10px; text-align: center;">{{ $row['disp'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div style="background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 18px;">
        <h2 style="font-size: 15px; font-weight: 700; color: #0f172a; margin: 0 0 12px 0;">Unit Tanpa Pimpinan Aktif ({{ $unitTanpaPimpinan->count() }})</h2>
        @if($unitTanpaPimpinan->isEmpty())
            <p style="font-size: 13px; color: #16a34a; margin: 0;">Semua unit telah memiliki pimpinan aktif.</p>
        @else
            <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
                <thead>
                    <tr style="border-bottom: 1px solid #e2e8f0; text-align: left;">
                        <th style="padding: 8px 6px;">Nama Unit</th>
                        <th style="padding: 8px 6px;">Level</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($unitTanpaPimpinan as $u)
                        <tr style="border-bottom: 1px solid #f1f5f9;">
                            <td style="padding: 8px 6px;">{{ $u->nama_unit }}</td>
                            <td style="padding: 8px 6px;">{{ ucfirst($u->level) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
</div>
@endsection
