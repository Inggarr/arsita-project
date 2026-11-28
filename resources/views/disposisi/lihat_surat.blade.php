@extends('layouts.app')
@section('title', 'Detail Surat Asli — ' . ($surat->perihal ?: $surat->no_surat_asal))
@section('content')
<div style="max-width: 900px; margin: 0 auto;">
    <div style="margin-bottom: 16px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
        <a href="{{ $dt ? route('disposisi.show', $dt->id_disposisi_tujuan) : route('disposisi.riwayat') }}" style="color: #64748b; text-decoration: none; font-size: 13px; font-weight: 600;">
            ← Kembali ke Lembar Disposisi
        </a>
        <span style="display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; background: #eff6ff; color: #1e40af; border: 1px solid #bfdbfe; border-radius: 6px; font-size: 12px; font-weight: 600;">
            <i class="bi bi-info-circle-fill"></i> Naskah Asli Alur Disposisi (Mode Baca Saja)
        </span>
    </div>

    {{-- Kartu Ringkasan Informasi Surat --}}
    <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 24px; margin-bottom: 24px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 16px;">
            <div>
                <h1 style="font-size: 20px; font-weight: 700; color: #0f172a; margin: 0 0 6px 0;">{{ $surat->perihal ?: 'Detail Naskah Surat' }}</h1>
                <p style="color: #64748b; font-size: 13px; margin: 0;">Nomor Surat: <strong>{{ $surat->no_surat_asal ?: '—' }}</strong></p>
            </div>
            {!! \App\Services\ArsitaService::badgeStatus($surat->status_arsip) !!}
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 12px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 14px; font-size: 13px;">
            <div>
                <span style="color: #64748b; font-size: 11.5px; text-transform: uppercase; font-weight: 700;">Asal / Pengirim:</span>
                <div style="font-weight: 600; color: #0f172a; margin-top: 2px;">{{ $surat->asal_surat ?: ($unitPengirim ? $unitPengirim->nama_unit : '—') }}</div>
            </div>
            <div>
                <span style="color: #64748b; font-size: 11.5px; text-transform: uppercase; font-weight: 700;">Tanggal Surat:</span>
                <div style="font-weight: 600; color: #0f172a; margin-top: 2px;">{{ \App\Services\ArsitaService::tglIndo($surat->tanggal_surat) }}</div>
            </div>
            <div>
                <span style="color: #64748b; font-size: 11.5px; text-transform: uppercase; font-weight: 700;">Kategori &amp; Sifat:</span>
                <div style="font-weight: 600; color: #0f172a; margin-top: 2px;">{{ $surat->kategori?->nama_kategori ?? 'Umum' }} &bull; {{ ucfirst($disposisi->sifat) }}</div>
            </div>
        </div>
    </div>

    {{-- Tampilan Naskah Surat / Pratinjau Berkas --}}
    @if($surat->file_surat)
        @php
            $fileExt = strtolower(pathinfo($surat->file_surat, PATHINFO_EXTENSION));
            $isPdf = $fileExt === 'pdf';
            $isImage = in_array($fileExt, ['jpg', 'jpeg', 'png', 'webp']);
        @endphp

        <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 24px; margin-bottom: 24px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
                <h2 style="font-size: 15px; font-weight: 700; color: #0f172a; margin: 0;">
                    <i class="bi bi-file-earmark-text-fill" style="color: #2563eb;"></i> Berkas Fisik Surat
                </h2>
                <a href="{{ asset('uploads/surat_masuk/' . $surat->file_surat) }}" target="_blank" style="display: inline-flex; align-items: center; gap: 6px; padding: 6px 14px; background: #2563eb; color: #ffffff; border-radius: 6px; font-size: 12.5px; font-weight: 600; text-decoration: none;">
                    <i class="bi bi-download"></i> Unduh Berkas
                </a>
            </div>

            @if($isPdf)
                <div style="border-radius: 8px; overflow: hidden; border: 1px solid #cbd5e1; height: 750px; background: #525659;">
                    <iframe src="{{ asset('uploads/surat_masuk/' . $surat->file_surat) }}" width="100%" height="100%" style="border: none;"></iframe>
                </div>
            @elseif($isImage)
                <div style="text-align: center; background: #f8fafc; padding: 16px; border-radius: 8px; border: 1px solid #e2e8f0;">
                    <img src="{{ asset('uploads/surat_masuk/' . $surat->file_surat) }}" alt="Pratinjau Surat" style="max-width: 100%; height: auto; border-radius: 4px; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
                </div>
            @else
                <div style="background: #f8fafc; padding: 20px; border-radius: 8px; text-align: center;">
                    <p style="font-size: 13.5px; color: #475569; margin-bottom: 12px;">Format berkas (.{{ $fileExt }}) dapat diunduh untuk dibuka pada perangkat Anda.</p>
                    <a href="{{ asset('uploads/surat_masuk/' . $surat->file_surat) }}" target="_blank" class="btn btn-primary btn-sm">Unduh Dokumen</a>
                </div>
            @endif
        </div>
    @elseif($skAsal)
        {{-- Tampilan Naskah Cetak Surat Keluar Asal --}}
        <div style="background: #e2e8f0; border-radius: 12px; padding: 24px 16px; display: flex; justify-content: center; overflow-x: auto; margin-bottom: 24px;">
            <div style="width: 210mm; min-height: 297mm; padding: 25.4mm; background: #ffffff; box-shadow: 0 10px 25px -5px rgba(0,0,0,0.15); border-radius: 2px; font-family: 'Times New Roman', Times, serif; color: #000000; font-size: 12pt; line-height: 1.5; box-sizing: border-box; flex-shrink: 0;">
                @include('components.kop_surat', ['kop' => $kop, 'subUnit' => ($unitPengirim ? $unitPengirim->nama_unit : ($surat->asal_surat ?: null))])

                <table style="width: 100%; border-collapse: collapse; font-size: 12pt; margin-bottom: 20px;">
                    <tr>
                        <td style="width: 80px; padding: 2px 0; vertical-align: top;">Nomor</td>
                        <td style="width: 15px; padding: 2px 0; vertical-align: top;">:</td>
                        <td style="padding: 2px 0; vertical-align: top;">{{ $surat->no_surat_asal ?: '-' }}</td>
                        <td style="width: 200px; padding: 2px 0; text-align: right; vertical-align: top;">
                            Serang, {{ \App\Services\ArsitaService::tglIndo($surat->tanggal_surat) }}
                        </td>
                    </tr>
                    <tr>
                        <td style="padding: 2px 0; vertical-align: top;">Sifat</td>
                        <td style="padding: 2px 0; vertical-align: top;">:</td>
                        <td colspan="2" style="padding: 2px 0; vertical-align: top;">{{ ucfirst($skAsal->sifat ?? 'Biasa') }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 2px 0; vertical-align: top;">Lampiran</td>
                        <td style="padding: 2px 0; vertical-align: top;">:</td>
                        <td colspan="2" style="padding: 2px 0; vertical-align: top;">{{ $skAsal->lampiran ?: '-' }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 2px 0; vertical-align: top;">Hal</td>
                        <td style="padding: 2px 0; vertical-align: top;">:</td>
                        <td colspan="2" style="padding: 2px 0; vertical-align: top;"><strong>{{ $surat->perihal }}</strong></td>
                    </tr>
                </table>

                <div style="margin-bottom: 24px;">
                    <div>Kepada Yth.</div>
                    <div style="font-weight: bold;">{{ $skAsal->tujuan ?: 'Penerima Disposisi' }}</div>
                    <div>di Tempat</div>
                </div>

                <div style="text-align: justify; margin-bottom: 40px; min-height: 200px;">
                    {!! nl2br(e($skAsal->isi_surat)) !!}
                </div>

                {{-- Tanda Tangan Pejabat Asal --}}
                <div style="float: right; width: 260px; text-align: left;">
                    <div>{{ $unitPengirim ? $unitPengirim->nama_unit : 'Pimpinan' }},</div>
                    <div style="margin-top: 4px; font-weight: bold;">{{ $skAsal->pejabat_penandatangan?->nama ?? 'Pejabat Berwenang' }}</div>
                </div>
                <div style="clear: both;"></div>
            </div>
        </div>
    @endif

    {{-- Lampiran Berkas Tambahan (Jika Ada) --}}
    @if($skAsal && $skAsal->berkasLampiran->count())
        <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 24px; margin-bottom: 24px;">
            <h2 style="font-size: 15px; font-weight: 700; color: #0f172a; margin: 0 0 14px 0;">
                <i class="bi bi-paperclip" style="color: #2563eb;"></i> Berkas Lampiran Surat ({{ $skAsal->berkasLampiran->count() }})
            </h2>
            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 12px;">
                @foreach($skAsal->berkasLampiran as $fl)
                    <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px; display: flex; align-items: center; justify-content: space-between;">
                        <div style="overflow: hidden; text-overflow: ellipsis; white-space: nowrap; margin-right: 8px;">
                            <div style="font-size: 12.5px; font-weight: 600; color: #1e293b; overflow: hidden; text-overflow: ellipsis;" title="{{ $fl->nama_asli }}">{{ $fl->nama_asli }}</div>
                            <small style="color: #64748b; font-size: 11px;">{{ number_format($fl->ukuran_file / 1024, 1) }} KB</small>
                        </div>
                        <a href="{{ asset('uploads/lampiran_surat_keluar/' . $fl->nama_file) }}" target="_blank" class="btn btn-secondary btn-sm" style="flex-shrink: 0;" title="Unduh berkas">
                            <i class="bi bi-download"></i>
                        </a>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>
@endsection

