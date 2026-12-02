@extends('layouts.app')
@section('title', 'Persetujuan Surat Keluar (ACC)')

@section('content')
@php
    $user = Auth::user();
    $role = $user->role ? $user->role->nama_role : '';
@endphp

<!-- Antrean Menunggu ACC -->
<div class="card">
    <div class="card-header">
        <div>
            <div class="card-title">Antrean Persetujuan Surat Keluar</div>
            <div class="card-subtitle">
                Tinjau naskah surat dinas yang diajukan staf sebelum diterbitkan nomor surat otomatis
            </div>
        </div>
    </div>

    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th width="40">No</th>
                    <th>Tahap ACC</th>
                    <th>Perihal &amp; Jenis Surat</th>
                    <th>Tujuan Penerima</th>
                    <th>Pembuat Draft &amp; Unit</th>
                    <th>Sifat</th>
                    <th>Tgl Pengajuan</th>
                    <th width="140">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($daftarAcc as $acc)
                    @php $sk = $acc->suratKeluar; @endphp
                    <tr data-href="{{ route('persetujuan.show', $acc->id_acc) }}" title="Klik untuk meninjau surat persetujuan">
                        <td>{{ $loop->iteration }}</td>
                        <td>
                            <span style="background: #fef3c7; color: #b45309; padding: 3px 8px; border-radius: 4px; font-weight: 700; font-size: 11px;">
                                {{ $acc->nama_tahap ?: 'Tahap ' . $acc->tahap_ke }}
                            </span>
                            @if($acc->is_paralel)
                                <span class="badge" style="background: #e0e7ff; color: #3730a3; font-size: 10px; padding: 2px 5px; margin-top: 3px; display: inline-block;">
                                    Paralel
                                </span>
                            @endif
                        </td>
                        <td>
                            <b>{{ $sk?->perihal ?? '-' }}</b><br>
                            <small class="text-muted">{{ $sk?->jenisSurat?->nama_jenis ?? '-' }}</small>
                        </td>
                        <td>{{ $sk?->tujuan ?? '-' }}</td>
                        <td>
                            <b>{{ $sk?->pembuat?->nama ?? $sk?->pembuat?->name ?? '-' }}</b><br>
                            <small class="text-muted">{{ $sk?->unit?->nama_unit ?? '-' }}</small>
                        </td>
                        <td>{!! \App\Services\ArsitaService::badgeStatus($sk?->sifat ?? 'biasa') !!}</td>
                        <td>{{ \App\Services\ArsitaService::tglIndo($sk?->tanggal_draft) }}</td>
                        <td>
                            <a href="{{ route('persetujuan.show', $acc->id_acc) }}" class="btn btn-primary btn-sm">
                                Tinjau Surat
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted" style="padding:32px">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16" style="vertical-align: -2px; margin-right: 4px;" aria-hidden="true"><path d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0m-3.97-3.03a.75.75 0 0 0-1.08.022L7.477 9.417 5.384 7.323a.75.75 0 0 0-1.06 1.06L6.97 11.03a.75.75 0 0 0 1.079-.02l3.992-4.99a.75.75 0 0 0-.01-1.05z"/></svg>
                            Tidak ada antrean surat keluar yang membutuhkan persetujuan Anda saat ini.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Riwayat Persetujuan Terakhir -->
<div class="card">
    <div class="card-header">
        <div class="card-title">Riwayat Persetujuan Terakhir Anda</div>
    </div>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Tgl Keputusan</th>
                    <th>Perihal Surat</th>
                    <th>Keputusan Anda</th>
                    <th>Nomor / Status Surat</th>
                </tr>
            </thead>
            <tbody>
                @forelse($riwayatAcc as $r)
                    @php $sk = $r->suratKeluar; @endphp
                    <tr data-href="{{ route('persetujuan.show', $r->id_acc) }}" title="Klik untuk melihat detail persetujuan">
                        <td>{{ $r->tanggal ? date('d/m/Y H:i', strtotime($r->tanggal)) : '-' }}</td>
                        <td><b>{{ $sk?->perihal ?? '-' }}</b></td>
                        <td>{!! \App\Services\ArsitaService::badgeStatus($r->status) !!}</td>
                        <td>
                            @if($sk?->nomorSurat?->nomor_surat)
                                <b>{{ $sk->nomorSurat->nomor_surat }}</b>
                            @else
                                {!! \App\Services\ArsitaService::badgeStatus($sk?->status_surat ?? 'draft') !!}
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="text-center text-muted" style="padding:24px">Belum ada riwayat persetujuan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
