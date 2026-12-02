@extends('layouts.app')
@section('title', 'Detail Surat Keluar')
@section('content')
<div style="max-width: 900px;">
<div style="margin-bottom: 16px;">
    @if(Auth::user()->isAdminRektorat())
        <a href="{{ $surat->id_unit ? route('admin.pantau.surat-keluar.unit', $surat->id_unit) : route('admin.pantau.surat-keluar') }}" style="color: #64748b; text-decoration: none; font-size: 13px;">← Kembali ke Pemantauan Surat Keluar</a>
    @else
        <a href="{{ route('surat-keluar.index') }}" style="color: #64748b; text-decoration: none; font-size: 13px;">← Kembali ke Daftar Surat Keluar</a>
    @endif
</div>

<div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 28px; margin-bottom: 20px;">
    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 20px;">
        <div>
            <h1 style="font-size: 20px; font-weight: 700; color: #0f172a; margin: 0 0 6px 0;">{{ $surat->perihal }}</h1>
            <p style="color: #64748b; font-size: 13px; margin: 0;">
                @if($surat->nomorSurat)
                    Nomor: <strong style="color: #2563eb;">{{ $surat->nomorSurat->nomor_surat }}</strong>
                @else
                    Draft #{{ $surat->id_surat_keluar }} — <em>Nomor belum diterbitkan</em>
                @endif
            </p>
        </div>
        <div style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
            @if($surat->status_surat === 'terkirim')
                @if($surat->status_penerimaan === 'sudah_dibaca')
                    <span style="display: inline-flex; align-items: center; gap: 6px; padding: 4px 12px; font-size: 12px; font-weight: 600; border-radius: 9999px; background: #dcfce7; color: #15803d; border: 1px solid #bbf7d0;" title="Dibaca oleh {{ $surat->penerima?->name ?? 'Penerima' }} pada {{ $surat->diterima_pada?->format('d/m/Y H:i') }}">
                        <i class="bi bi-check2-all" style="font-size: 14px;"></i> Sudah Dibaca Penerima
                    </span>
                @else
                    <span style="display: inline-flex; align-items: center; gap: 6px; padding: 4px 12px; font-size: 12px; font-weight: 600; border-radius: 9999px; background: #e0e7ff; color: #4338ca; border: 1px solid #c7d2fe;" title="Surat telah masuk ke unit tujuan dan menunggu dibuka">
                        <i class="bi bi-check2" style="font-size: 14px;"></i> Terkirim (Menunggu Dibaca)
                    </span>
                @endif
            @else
                {!! \App\Services\ArsitaService::badgeStatus($surat->status_surat) !!}
            @endif
            {!! \App\Services\ArsitaService::badgeStatus($surat->sifat) !!}
        </div>
    </div>

    @if($surat->status_surat === 'revisi')
        @php
            $catatanRevisi = $surat->catatan_revisi_terakhir;
            if (!$catatanRevisi && $surat->persetujuan->count()) {
                $lastTolak = $surat->persetujuan->where('status', 'ditolak')->last();
                $catatanRevisi = $lastTolak?->catatan_penolakan;
            }
        @endphp
        <div style="background: #fef2f2; border: 1.5px solid #fecaca; border-radius: 10px; padding: 18px 20px; margin-bottom: 22px;">
            <div style="display: flex; align-items: flex-start; gap: 14px;">
                <div style="width: 38px; height: 38px; border-radius: 50%; background: #fee2e2; color: #dc2626; display: flex; align-items: center; justify-content: center; font-size: 20px; flex-shrink: 0; margin-top: 2px;">
                    <i class="bi bi-exclamation-octagon-fill"></i>
                </div>
                <div style="flex: 1;">
                    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px;">
                        <h4 style="margin: 0; font-size: 14.5px; font-weight: 700; color: #991b1b;">
                            Catatan Revisi dari Pimpinan
                        </h4>
                        @if($surat->sudah_direvisi)
                            <span style="display: inline-flex; align-items: center; gap: 6px; background: #dcfce7; color: #15803d; border: 1px solid #bbf7d0; font-size: 11.5px; font-weight: 700; padding: 3px 10px; border-radius: 9999px;">
                                <i class="bi bi-check-circle-fill"></i> Naskah Sudah Diedit / Siap Diajukan Kembali
                            </span>
                        @else
                            <span style="display: inline-flex; align-items: center; gap: 6px; background: #fee2e2; color: #b91c1c; border: 1px solid #fca5a5; font-size: 11.5px; font-weight: 700; padding: 3px 10px; border-radius: 9999px;">
                                <i class="bi bi-pencil-fill"></i> Wajib Diedit Sebelum Diajukan Kembali
                            </span>
                        @endif
                    </div>
                    <div style="font-size: 13.5px; color: #7f1d1d; margin-top: 8px; line-height: 1.5; background: #ffffff; padding: 12px 14px; border-radius: 8px; border: 1px solid #fee2e2; font-style: italic;">
                        "{{ $catatanRevisi ?: 'Silakan perbaiki data draft surat sesuai arahan pimpinan.' }}"
                    </div>
                    @if(!$surat->sudah_direvisi)
                        <div style="font-size: 12px; color: #991b1b; margin-top: 8px;">
                            <i class="bi bi-info-circle-fill"></i> Tombol <strong>Ajukan untuk ACC</strong> terkunci sampai Anda membuka menu <strong>Edit Draft</strong> dan menyimpan revisinya.
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @endif

    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0; border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden;">
        @php
            $rows = [
                ['Tujuan', $surat->tujuan ?? '—'],
                ['Unit Tujuan Internal', $surat->tujuanUnit ? $surat->tujuanUnit->nama_unit . ' (Otomatis Masuk saat Disetujui)' : 'Eksternal / Non-Unit'],
                ['Unit Pembuat', $surat->unit ? $surat->unit->nama_unit : '—'],
                ['Jenis Surat', $surat->jenisSurat ? $surat->jenisSurat->nama_jenis . ' (' . $surat->jenisSurat->kode_jenis . ')' : '—'],
                ['Kategori', $surat->kategori ? $surat->kategori->nama_kategori : '—'],
                ['Lampiran', $surat->lampiran ?? '—'],
                ['Tanggal Draft', \App\Services\ArsitaService::tglIndo($surat->tanggal_draft)],
                ['Dibuat Oleh', $surat->pembuat ? $surat->pembuat->name : '—'],
            ];

            if ($surat->status_surat === 'terkirim') {
                $statusPenerimaanTeks = $surat->status_penerimaan === 'sudah_dibaca'
                    ? 'Sudah Dibuka & Dibaca' . ($surat->diterima_pada ? ' (' . $surat->diterima_pada->format('d/m/Y H:i') . ')' : '') . ($surat->penerima ? ' oleh ' . $surat->penerima->name : '')
                    : 'Terkirim ke Surat Masuk Tujuan (Belum Dibuka)';
                $rows[] = ['Status Penerima', $statusPenerimaanTeks];
            }
        @endphp
        @foreach($rows as $i => $row)
        <div style="padding: 12px 16px; {{ $i % 2 == 0 ? 'background: #f8fafc;' : '' }} border-bottom: 1px solid #f1f5f9;">
            <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: #94a3b8; margin-bottom: 4px;">{{ $row[0] }}</div>
            <div style="font-size: 14px; color: #0f172a; font-weight: 500;">{{ $row[1] }}</div>
        </div>
        @endforeach
    </div>

    <!-- Preview Naskah Dokumen Surat Resmi (Kop, Format Dinas, TTD) -->
    <div style="margin-top: 24px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; flex-wrap: wrap; gap: 10px;">
            <div style="font-size: 14px; font-weight: 700; color: #0f172a; display: flex; align-items: center; gap: 8px;">
                <i class="bi bi-file-earmark-text-fill" style="color: #2563eb;"></i> Pratinjau Lembar Surat Resmi
            </div>

            @if(isset($daftarUnitTujuan) && $daftarUnitTujuan->count() > 1)
                <div style="display: flex; align-items: center; gap: 8px; background: #eff6ff; border: 1px solid #bfdbfe; padding: 4px 10px; border-radius: 8px; font-size: 12.5px;">
                    <label for="select_preview_unit" style="font-weight: 600; color: #1e40af; margin: 0;">Lihat untuk:</label>
                    <select id="select_preview_unit" onchange="window.location.href='{{ route('surat-keluar.show', $surat->id_surat_keluar) }}?preview_unit=' + this.value" style="padding: 4px 8px; border: 1px solid #93c5fd; border-radius: 6px; font-size: 12px; background: #fff; color: #1e3a8a; font-weight: 600; cursor: pointer;">
                        @foreach($daftarUnitTujuan as $ut)
                            <option value="{{ $ut->id_unit }}" {{ ($selectedPreviewUnitId ?: ($daftarUnitTujuan->first()->id_unit ?? 0)) == $ut->id_unit ? 'selected' : '' }}>
                                {{ $ut->nama_unit }} (Yth. {{ \App\Services\ArsitaService::getSebutanPimpinanUnit($ut) }})
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif

            @if($surat->sudahDiAcc())
                <a href="javascript:void(0)" onclick="bukaModalCetakTtd('{{ route('surat-keluar.cetak', $surat->id_surat_keluar) }}')" style="font-size: 12px; color: #2563eb; text-decoration: none; font-weight: 600;">
                    <i class="bi bi-arrows-fullscreen"></i> Buka Tampilan Cetak / PDF Fullscreen →
                </a>
            @else
                <span style="font-size: 12px; color: #94a3b8; font-weight: 500; display: inline-flex; align-items: center; gap: 4px;" title="Naskah cetak dan unduh PDF hanya tersedia setelah surat disetujui (ACC).">
                    <i class="bi bi-lock-fill"></i> Cetak/PDF tersedia setelah disetujui
                </span>
            @endif
        </div>

        <div style="background: #e2e8f0; border-radius: 12px; padding: 24px 16px; display: flex; justify-content: center; overflow-x: auto;">
            <!-- Lembar Fisik Kertas Sesuai Pengaturan Sistem -->
            <div style="width: {{ ($format['ukuran_kertas'] ?? 'A4') === 'F4' ? '215mm' : '210mm' }}; min-height: {{ ($format['ukuran_kertas'] ?? 'A4') === 'F4' ? '330mm' : '297mm' }}; padding-top: {{ $format['margin_atas'] ?? 25 }}mm; padding-right: {{ $format['margin_kanan'] ?? 25 }}mm; padding-bottom: {{ $format['margin_bawah'] ?? 25 }}mm; padding-left: {{ $format['margin_kiri'] ?? 25 }}mm; background: #ffffff; box-shadow: 0 10px 25px -5px rgba(0,0,0,0.15), 0 8px 10px -6px rgba(0,0,0,0.1); border-radius: 2px; font-family: {{ $format['jenis_font'] ?? "'Times New Roman', Times, serif" }}; color: #000000; font-size: {{ $format['ukuran_font'] ?? 12 }}pt; line-height: {{ $format['spasi_baris'] ?? 1.5 }}; box-sizing: border-box; flex-shrink: 0;">
                <!-- Kop Surat Resmi Dinamis -->
                @include('components.kop_surat', ['kop' => $kop, 'subUnit' => $surat->unit?->nama_unit])

                <!-- Tabel Identitas Nomor, Sifat, Lampiran, Hal & Tanggal -->
                <table style="width: 100%; border-collapse: collapse; font-size: 12pt; margin-bottom: 20px;">
                    <tr>
                        <td style="width: 80px; padding: 2px 0; vertical-align: top;">Nomor</td>
                        <td style="width: 15px; padding: 2px 0; vertical-align: top;">:</td>
                        <td style="padding: 2px 0; vertical-align: top;">
                            @if($surat->nomorSurat)
                                <strong>{{ $surat->nomorSurat->nomor_surat }}</strong>
                            @else
                                <span style="color: #dc2626; font-style: italic;">[Draft - Nomor terbit otomatis setelah ACC]</span>
                            @endif
                        </td>
                        <td style="text-align: right; width: 40%; padding: 2px 0; vertical-align: top;">
                            {{ $surat->kota_surat ?: ($kop['kota'] ?? 'Cirebon') }}, {{ \App\Services\ArsitaService::tglIndo($surat->tanggal_surat ?? $surat->tanggal_draft) }}
                        </td>
                    </tr>
                    <tr>
                        <td style="padding: 2px 0; vertical-align: top;">Sifat</td>
                        <td style="padding: 2px 0; vertical-align: top;">:</td>
                        <td style="padding: 2px 0; vertical-align: top;">{{ ucfirst($surat->sifat) }}</td>
                        <td></td>
                    </tr>
                    <tr>
                        <td style="padding: 2px 0; vertical-align: top;">Lampiran</td>
                        <td style="padding: 2px 0; vertical-align: top;">:</td>
                        <td style="padding: 2px 0; vertical-align: top;">{{ $surat->lampiran ?: '-' }}</td>
                        <td></td>
                    </tr>
                    <tr>
                        <td style="padding: 2px 0; vertical-align: top;">Hal</td>
                        <td style="padding: 2px 0; vertical-align: top;">:</td>
                        <td style="padding: 2px 0; vertical-align: top;"><strong>{{ $surat->perihal }}</strong></td>
                        <td></td>
                    </tr>
                </table>

                <!-- Penerima Tujuan -->
                <div style="margin-bottom: 24px; font-size: 12pt;">
                    <div>Yth.</div>
                    <div style="font-weight: bold;">{{ $previewTujuanText ?? $surat->tujuan }}</div>
                    <div>di</div>
                    <div style="padding-left: 20px;">Tempat</div>
                </div>

                <!-- Isi Naskah Surat Sesuai Margin A4 Word -->
                <div style="font-size: 12pt; line-height: 1.6; text-align: justify; margin-bottom: 30px; white-space: pre-wrap;">{{ $surat->isi_surat }}</div>

                <!-- Tanda Tangan Resmi (Posisi Kanan Bawah Standar Word) -->
                @php
                    $pejabatTtd = $surat->pejabat_penandatangan;
                    $sudahAcc = $surat->sudahDiAcc();

                    $unitSurat = $surat->unit;
                    $isParafRektoratAktif = ($unitSurat && ($unitSurat->level === 'rektorat' || $unitSurat->id_unit === 1))
                        && \App\Services\ArsitaService::isParafBerjenjangAktif($surat->id_unit);

                    $parafStages = $isParafRektoratAktif
                        ? $surat->persetujuan
                            ->where('tipe_tahap', 'paraf')
                            ->where('status', 'disetujui')
                            ->sortBy('tahap_ke')
                            ->values()
                        : collect();

                    $wrParaf = null;
                    $kabiroParaf = null;

                    foreach ($parafStages as $pStage) {
                        $pemaraf = $pStage->pemeriksa ?: \App\Models\User::find($pStage->disetujui_oleh);
                        if ($pemaraf && $pemaraf->paraf && file_exists(public_path('uploads/paraf/' . $pemaraf->paraf))) {
                            $isWr = (stripos($pStage->nama_tahap, 'wakil rektor') !== false)
                                || (str_starts_with((string) $pemaraf->kode_jabatan, 'R.') && $pemaraf->kode_jabatan !== 'R')
                                || (stripos((string) $pemaraf->nama, 'Wakil Rektor') !== false);

                            if ($isWr) {
                                $wrParaf = $pemaraf;
                            } else {
                                $kabiroParaf = $pemaraf;
                            }
                        }
                    }
                @endphp
                <div style="display: flex; justify-content: flex-end; margin-top: 40px; page-break-inside: avoid;">
                    <div style="text-align: center; min-width: 240px; font-size: 12pt;">
                        <div>{{ $surat->unit ? $surat->unit->nama_unit : 'UINSSC' }},</div>
                        <div style="display: inline-flex; align-items: center; justify-content: center; position: relative; width: 100%;">
                            {{-- Paraf Wakil Rektor (di sebelah kiri jabatan Rektor jika ada) --}}
                            @if($wrParaf)
                                <div style="display: inline-flex; align-items: center; justify-content: center; position: absolute; top: calc(50% + 8px); transform: translateY(-50%); right: calc(100% + 10px);" title="Paraf {{ $wrParaf->nama }}">
                                    <img src="{{ asset('uploads/paraf/' . $wrParaf->paraf) }}" alt="Paraf WR" style="height: 30px; max-width: 70px; object-fit: contain; display: block;">
                                </div>
                            @endif

                            <div style="font-weight: bold; margin-bottom: 0; display: inline-block;">
                                @if($surat->unit && $surat->unit->level === 'rektorat')
                                    @if($pejabatTtd && (stripos($pejabatTtd->nama, 'Wakil Rektor') !== false || (str_starts_with((string)$pejabatTtd->kode_jabatan, 'R.') && $pejabatTtd->kode_jabatan !== 'R')))
                                        Wakil Rektor
                                    @else
                                        Rektor
                                    @endif
                                @elseif($surat->unit && $surat->unit->level === 'fakultas')
                                    Dekan
                                @elseif($surat->unit && $surat->unit->level === 'lembaga')
                                    Ketua Lembaga / Kepala
                                @elseif($surat->unit && in_array($surat->unit->level, ['upt', 'pusat']))
                                    Kepala {{ $surat->unit->nama_unit }}
                                @else
                                    Ketua Program Studi
                                @endif
                            </div>

                            {{-- Paraf Kabiro (di sebelah kanan jabatan Rektor / Wakil Rektor jika ada) --}}
                            @if($kabiroParaf)
                                <div style="display: inline-flex; align-items: center; justify-content: center; position: absolute; top: calc(50% + 8px); transform: translateY(-50%); left: calc(100% + 10px);" title="Paraf {{ $kabiroParaf->nama }}">
                                    <img src="{{ asset('uploads/paraf/' . $kabiroParaf->paraf) }}" alt="Paraf Kabiro" style="height: 30px; max-width: 70px; object-fit: contain; display: block;">
                                </div>
                            @endif
                        </div>

                        {{-- Ruang TTD Digital Transparan (Tinggi ruang 2.5cm, max-h 2.2cm, max-w 5.5cm) --}}
                        <div style="height: 2.5cm; display: flex; align-items: center; justify-content: center; margin: 0; padding: 0;">
                            @if($sudahAcc && $pejabatTtd && $pejabatTtd->tanda_tangan && file_exists(public_path('uploads/tanda_tangan/' . $pejabatTtd->tanda_tangan)))
                                <img src="{{ asset('uploads/tanda_tangan/' . $pejabatTtd->tanda_tangan) }}" alt="Tanda Tangan Digital" style="max-height: 2.6cm; max-width: 5.0cm; width: auto; height: auto; object-fit: contain; display: block; margin: 0 auto;">
                            @endif
                        </div>

                        <div style="font-weight: bold; text-decoration: underline; margin-top: 2px;">
                            {{ $pejabatTtd ? ($pejabatTtd->nama ?? $pejabatTtd->name) : ($surat->pembuat ? ($surat->pembuat->nama ?? $surat->pembuat->name) : 'Pejabat Berwenang') }}
                        </div>
                    </div>
                </div>

                <!-- Tembusan -->
                @php
                    $tembusanTampil = $surat->tembusan_formatted;
                @endphp
                @if($tembusanTampil)
                <div style="margin-top: 30px; border-top: 1px dashed #cbd5e1; padding-top: 10px; font-size: 10pt; color: #334155; page-break-inside: avoid;">
                    <div style="font-weight: bold; margin-bottom: 4px;">Tembusan:</div>
                    <div style="white-space: pre-wrap;">{{ $tembusanTampil }}</div>
                </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Aksi -->
    @if(!Auth::user()->isAdminRektorat())
    <div style="margin-top: 24px; display: flex; gap: 12px; flex-wrap: wrap;">
        @if(in_array($surat->status_surat, ['draft','revisi']))
        <a href="{{ route('surat-keluar.edit', $surat->id_surat_keluar) }}" style="display: inline-flex; align-items: center; gap: 8px; padding: 10px 18px; background: #059669; color: #fff; border-radius: 8px; font-size: 13px; font-weight: 600; text-decoration: none;"><i class="bi bi-pencil-fill"></i> Edit Draft</a>
        @if($surat->status_surat === 'draft' || ($surat->status_surat === 'revisi' && $surat->sudah_direvisi))
            <form action="{{ route('surat-keluar.ajukan', $surat->id_surat_keluar) }}" method="POST" style="display: inline;">
                @csrf
                <button type="submit" style="display: inline-flex; align-items: center; gap: 8px; padding: 10px 18px; background: #d97706; color: #fff; border: none; border-radius: 8px; font-size: 13px; font-weight: 600; cursor: pointer;"
                    data-confirm="Ajukan draft surat keluar ini ke pimpinan untuk proses persetujuan (ACC)? Setelah disetujui, nomor surat resmi akan terbit otomatis."
                    data-confirm-title="Ajukan Persetujuan (ACC)"
                    data-confirm-type="info"
                    data-confirm-btn="Ya, Ajukan Surat"
                    data-confirm-class="btn-primary">
                    <i class="bi bi-send-fill"></i> {{ $surat->status_surat === 'revisi' ? 'Ajukan Kembali untuk ACC' : 'Ajukan untuk ACC' }}
                </button>
            </form>
        @elseif($surat->status_surat === 'revisi' && !$surat->sudah_direvisi)
            <button type="button" onclick="arsitaToast ? arsitaToast('warning', 'Harap lakukan pengeditan/perbaikan draft surat terlebih dahulu sebelum diajukan kembali ke pimpinan.') : alert('Harap lakukan pengeditan draft terlebih dahulu.');" style="display: inline-flex; align-items: center; gap: 8px; padding: 10px 18px; background: #94a3b8; color: #fff; border: none; border-radius: 8px; font-size: 13px; font-weight: 600; cursor: not-allowed;" title="Wajib diedit terlebih dahulu">
                <i class="bi bi-lock-fill"></i> Ajukan Kembali (Terkunci)
            </button>
        @endif
        @endif

        @if($surat->sudahDiAcc())
            <button type="button" onclick="bukaModalCetakTtd('{{ route('surat-keluar.cetak', $surat->id_surat_keluar) }}')" style="display: inline-flex; align-items: center; gap: 8px; padding: 10px 18px; background: #7c3aed; color: #fff; border: none; border-radius: 8px; font-size: 13px; font-weight: 600; cursor: pointer;">
                <i class="bi bi-printer-fill"></i> Cetak Dokumen / PDF
            </button>
        @else
            <button type="button" disabled style="display: inline-flex; align-items: center; gap: 8px; padding: 10px 18px; background: #cbd5e1; color: #64748b; border: 1px solid #94a3b8; border-radius: 8px; font-size: 13px; font-weight: 600; cursor: not-allowed;" title="Dapat dicetak setelah disetujui (ACC)">
                <i class="bi bi-lock-fill"></i> Cetak Dokumen / PDF (Menunggu ACC)
            </button>
        @endif

        @if(in_array($surat->status_surat, ['disetujui', 'terkirim', 'sudah_dibaca']))
        <form action="{{ route('surat-keluar.arsipkan', $surat->id_surat_keluar) }}" method="POST" style="display: inline;">
            @csrf
            <button type="submit" style="display: inline-flex; align-items: center; gap: 8px; padding: 10px 18px; background: #334155; color: #fff; border: none; border-radius: 8px; font-size: 13px; font-weight: 600; cursor: pointer;">
                <i class="bi bi-archive-fill"></i> Arsipkan Surat
            </button>
        </form>
        @endif

        @if(in_array($surat->status_surat, ['draft','revisi']))
        <form action="{{ route('surat-keluar.destroy', $surat->id_surat_keluar) }}" method="POST" style="display: inline;" data-confirm="Hapus draft surat ini?" data-confirm-title="Hapus Draft" data-confirm-type="danger">
            @csrf @method('DELETE')
            <button type="submit" style="display: inline-flex; align-items: center; gap: 8px; padding: 10px 18px; background: #dc2626; color: #fff; border: none; border-radius: 8px; font-size: 13px; font-weight: 600; cursor: pointer;"><i class="bi bi-trash-fill"></i> Hapus Draft</button>
        </form>
        @endif
    </div>
    @endif
</div>

<!-- Card Berkas Lampiran Dokumen (Item 8) -->
<div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 20px; margin-top: 24px; box-shadow: 0 1px 3px rgba(0,0,0,0.04);">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px;">
        <div style="font-size: 15px; font-weight: 700; color: #0f172a; display: flex; align-items: center; gap: 8px;">
            <i class="bi bi-paperclip" style="color: #2563eb; font-size: 18px;"></i> Berkas Lampiran Surat
            <span style="font-size: 12px; background: #e0f2fe; color: #0284c7; padding: 2px 8px; border-radius: 6px; font-weight: 600;">
                {{ $surat->berkasLampiran ? $surat->berkasLampiran->count() : 0 }} Berkas
            </span>
        </div>
        @if(in_array($surat->status_surat, ['draft', 'revisi']))
            <a href="{{ route('surat-keluar.edit', $surat->id_surat_keluar) }}" style="font-size: 12px; color: #2563eb; text-decoration: none; font-weight: 600;">
                <i class="bi bi-plus-circle"></i> Tambah / Kelola Lampiran
            </a>
        @endif
    </div>

    @if($surat->berkasLampiran && $surat->berkasLampiran->count() > 0)
        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 12px;">
            @foreach($surat->berkasLampiran as $lamp)
                <div style="display: flex; align-items: center; justify-content: space-between; padding: 10px 14px; border: 1px solid #e2e8f0; border-radius: 8px; background: #f8fafc; transition: all 0.15s ease;" onmouseover="this.style.borderColor='#3b82f6'; this.style.background='#f0fdf4';" onmouseout="this.style.borderColor='#e2e8f0'; this.style.background='#f8fafc';">
                    <div style="display: flex; align-items: center; gap: 10px; min-width: 0; flex: 1;">
                        <div style="width: 32px; height: 32px; border-radius: 6px; background: #dbeafe; color: #1d4ed8; display: flex; align-items: center; justify-content: center; font-size: 16px; flex-shrink: 0;">
                            @if(str_contains($lamp->mime_type ?? '', 'pdf'))
                                <i class="bi bi-file-earmark-pdf-fill" style="color: #dc2626;"></i>
                            @elseif(str_contains($lamp->mime_type ?? '', 'image'))
                                <i class="bi bi-file-earmark-image-fill" style="color: #059669;"></i>
                            @elseif(str_contains($lamp->mime_type ?? '', 'spreadsheet') || str_contains($lamp->nama_file, 'xls'))
                                <i class="bi bi-file-earmark-excel-fill" style="color: #16a34a;"></i>
                            @else
                                <i class="bi bi-file-earmark-word-fill" style="color: #2563eb;"></i>
                            @endif
                        </div>
                        <div style="min-width: 0; flex: 1;">
                            <div style="font-size: 13px; font-weight: 600; color: #0f172a; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="{{ $lamp->nama_asli }}">
                                {{ $lamp->nama_asli }}
                            </div>
                            <div style="font-size: 11px; color: #64748b;">
                                {{ $lamp->formatted_ukuran }}
                            </div>
                        </div>
                    </div>
                    <a href="{{ $lamp->file_url }}" target="_blank" download="{{ $lamp->nama_asli }}" style="padding: 5px 10px; background: #2563eb; color: #fff; border-radius: 6px; font-size: 12px; text-decoration: none; font-weight: 600; margin-left: 8px; flex-shrink: 0;" title="Unduh berkas">
                        <i class="bi bi-download"></i> Unduh
                    </a>
                </div>
            @endforeach
        </div>
    @else
        <div style="font-size: 13px; color: #94a3b8; font-style: italic; padding: 6px 0;">
            Tidak ada berkas lampiran yang diunggah untuk naskah surat ini.
        </div>
    @endif
</div>

<!-- Riwayat Persetujuan -->
@if($surat->persetujuan->count())
<div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 24px;">
    <h2 style="font-size: 16px; font-weight: 700; color: #0f172a; margin: 0 0 16px 0;">
        <i class="bi bi-check-circle-fill" style="color: #2563eb;"></i> Riwayat ACC / Persetujuan
    </h2>
    <div style="display: flex; flex-direction: column; gap: 10px;">
        @foreach($surat->persetujuan as $acc)
        <div style="display: flex; align-items: center; gap: 16px; padding: 14px 16px; border: 1px solid #e2e8f0; border-radius: 8px; {{ $acc->status === 'disetujui' ? 'background: #f0fdf4; border-color: #bbf7d0;' : ($acc->status === 'ditolak' ? 'background: #fef2f2; border-color: #fecaca;' : 'background: #fffbeb; border-color: #fde68a;') }}">
            <div style="width: 36px; height: 36px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 18px; {{ $acc->status === 'disetujui' ? 'background: #dcfce7; color: #059669;' : ($acc->status === 'ditolak' ? 'background: #fee2e2; color: #dc2626;' : 'background: #fef3c7; color: #d97706;') }}">
                <i class="bi bi-{{ $acc->status === 'disetujui' ? 'check-lg' : ($acc->status === 'ditolak' ? 'x-lg' : 'clock') }}"></i>
            </div>
            <div style="flex: 1;">
                <div style="font-size: 14px; font-weight: 600; color: #0f172a;">
                    {{ $acc->nama_tahap ?: 'Tahap ' . $acc->tahap_ke }}
                    @if($acc->revisi_ke > 0)
                        <span style="font-size: 11px; background: #fee2e2; color: #991b1b; padding: 1px 6px; border-radius: 4px; font-weight: 600; margin-left: 6px;">Putaran {{ $acc->revisi_ke }}</span>
                    @endif
                    @if($acc->is_paralel)
                        <span style="font-size: 11px; background: #e0e7ff; color: #3730a3; padding: 1px 6px; border-radius: 4px; font-weight: 600; margin-left: 4px;">Paralel</span>
                    @endif
                </div>
                <div style="font-size: 12px; color: #64748b;">
                    @if($acc->pemeriksa) Oleh: {{ $acc->pemeriksa->nama ?? $acc->pemeriksa->name }} @elseif($acc->userTujuan) Ditugaskan kepada: {{ $acc->userTujuan->nama }} @endif
                    @if($acc->tanggal) · {{ \App\Services\ArsitaService::tglIndo($acc->tanggal) }} @endif
                </div>
                @if($acc->catatan_penolakan)
                <div style="font-size: 12px; color: #dc2626; margin-top: 4px;"><i class="bi bi-chat-fill"></i> {{ $acc->catatan_penolakan }}</div>
                @endif
            </div>
            {!! \App\Services\ArsitaService::badgeStatus($acc->status) !!}
        </div>
        @endforeach
    </div>
</div>
@endif

</div>

@if($surat->sudahDiAcc())
{{-- Modal Dialog Pilihan Jenis Tanda Tangan Cetak --}}
<div id="modal-pilihan-ttd" class="arsita-modal-overlay" style="pointer-events: none;">
    <div class="arsita-modal-card" style="max-width: 480px; text-align: left; padding: 24px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; padding-bottom: 12px; border-bottom: 1px solid #e2e8f0;">
            <div style="font-size: 16px; font-weight: 700; color: #0f172a; display: flex; align-items: center; gap: 8px;">
                <i class="bi bi-printer-fill" style="color: #7c3aed;"></i> Pilihan Tanda Tangan Cetak
            </div>
            <button type="button" onclick="tutupModalCetakTtd()" style="background: none; border: none; font-size: 20px; color: #94a3b8; cursor: pointer; padding: 0; line-height: 1;">&times;</button>
        </div>

        <p style="font-size: 13px; color: #64748b; margin: 0 0 16px 0;">
            Pilih bagaimana tanda tangan pimpinan ditampilkan pada lembar cetak / file PDF:
        </p>

        <div style="display: flex; flex-direction: column; gap: 10px; margin-bottom: 20px;">
            <label style="display: flex; align-items: flex-start; gap: 12px; padding: 12px 14px; border: 1.5px solid #3b82f6; background: #eff6ff; border-radius: 10px; cursor: pointer;" id="label-opsi-tempel">
                <input type="radio" name="pilihan_ttd_mode" value="tempel" checked onchange="updateOpsiTtdStyle()" style="margin-top: 3px; accent-color: #2563eb;">
                <div>
                    <div style="font-size: 13.5px; font-weight: 700; color: #1e3a8a;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="currentColor" viewBox="0 0 16 16" style="vertical-align: -2px; margin-right: 4px;" aria-hidden="true"><path d="M6.002 5.5a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0"/><path d="M2.002 1a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V3a2 2 0 0 0-2-2zm12 1a1 1 0 0 1 1 1v6.5l-3.777-1.947a.5.5 0 0 0-.577.093l-3.71 3.71-2.66-1.772a.5.5 0 0 0-.63.062L1.002 12V3a1 1 0 0 1 1-1z"/></svg>
                        Tanda Tangan Tempel (Foto Digital) <span style="font-size: 11px; background: #dbeafe; color: #1d4ed8; padding: 1px 6px; border-radius: 4px; margin-left: 4px;">Default</span>
                    </div>
                    <div style="font-size: 12px; color: #3b82f6; margin-top: 2px;">
                        Gambar tanda tangan pimpinan ikut dicetak otomatis pada dokumen.
                    </div>
                </div>
            </label>

            <label style="display: flex; align-items: flex-start; gap: 12px; padding: 12px 14px; border: 1.5px solid #e2e8f0; background: #ffffff; border-radius: 10px; cursor: pointer;" id="label-opsi-basah">
                <input type="radio" name="pilihan_ttd_mode" value="basah" onchange="updateOpsiTtdStyle()" style="margin-top: 3px; accent-color: #059669;">
                <div>
                    <div style="font-size: 13.5px; font-weight: 700; color: #0f172a;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="currentColor" viewBox="0 0 16 16" style="vertical-align: -2px; margin-right: 4px;" aria-hidden="true"><path d="M12.146.146a.5.5 0 0 1 .708 0l3 3a.5.5 0 0 1 0 .708l-10 10a.5.5 0 0 1-.168.11l-5 2a.5.5 0 0 1-.65-.65l2-5a.5.5 0 0 1 .11-.168zM11.207 2.5 13.5 4.793 14.793 3.5 12.5 1.207zm1.586 3L10.5 3.207 4 9.707V10h.5a.5.5 0 0 1 .5.5v.5h.5a.5.5 0 0 1 .5.5v.5h.293z"/></svg>
                        Tanda Tangan Basah (Kertas Kosong)
                    </div>
                    <div style="font-size: 12px; color: #64748b; margin-top: 2px;">
                        Ruang tanda tangan dikosongkan agar pimpinan menandatangani langsung dengan pena di atas kertas.
                    </div>
                </div>
            </label>
        </div>

        <div style="display: flex; justify-content: flex-end; gap: 10px;">
            <button type="button" onclick="tutupModalCetakTtd()" style="padding: 8px 16px; background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 13px; font-weight: 600; cursor: pointer;">
                Batal
            </button>
            <button type="button" onclick="eksekusiCetakTtd()" style="padding: 8px 20px; background: #7c3aed; color: #fff; border: none; border-radius: 8px; font-size: 13px; font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; gap: 6px;">
                <i class="bi bi-printer"></i> Buka Cetak / PDF
            </button>
        </div>
    </div>
</div>

<script>
    var urlTargetCetak = '';

    function bukaModalCetakTtd(url) {
        urlTargetCetak = url;
        var modal = document.getElementById('modal-pilihan-ttd');
        if (modal) {
            modal.style.pointerEvents = 'all';
            modal.classList.add('modal-visible');
        }
    }

    function tutupModalCetakTtd() {
        var modal = document.getElementById('modal-pilihan-ttd');
        if (modal) {
            modal.classList.remove('modal-visible');
            modal.style.pointerEvents = 'none';
        }
    }

    function updateOpsiTtdStyle() {
        var mode = document.querySelector('input[name="pilihan_ttd_mode"]:checked').value;
        var labelTempel = document.getElementById('label-opsi-tempel');
        var labelBasah = document.getElementById('label-opsi-basah');

        if (mode === 'tempel') {
            labelTempel.style.borderColor = '#3b82f6';
            labelTempel.style.background = '#eff6ff';
            labelBasah.style.borderColor = '#e2e8f0';
            labelBasah.style.background = '#ffffff';
        } else {
            labelBasah.style.borderColor = '#059669';
            labelBasah.style.background = '#f0fdf4';
            labelTempel.style.borderColor = '#e2e8f0';
            labelTempel.style.background = '#ffffff';
        }
    }

    function eksekusiCetakTtd() {
        var mode = document.querySelector('input[name="pilihan_ttd_mode"]:checked').value;
        var urlFinal = urlTargetCetak + (urlTargetCetak.indexOf('?') >= 0 ? '&' : '?') + 'ttd=' + mode;
        window.open(urlFinal, '_blank');
        tutupModalCetakTtd();
    }

    // Tutup saat klik di luar kartu dialog
    document.addEventListener('DOMContentLoaded', function () {
        var modal = document.getElementById('modal-pilihan-ttd');
        if (modal) {
            modal.addEventListener('click', function (e) {
                if (e.target === modal) {
                    tutupModalCetakTtd();
                }
            });
        }
    });
</script>
@endif
@endsection
