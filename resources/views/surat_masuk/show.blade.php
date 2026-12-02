@extends('layouts.app')
@section('title', 'Detail Surat Masuk')
@section('content')
<div style="max-width: 900px;">
<div style="margin-bottom: 16px;">
    @if(Auth::user()->isAdminRektorat())
        <a href="{{ $surat->id_unit ? route('admin.pantau.surat-masuk.unit', $surat->id_unit) : route('admin.pantau.surat-masuk') }}" style="color: #64748b; text-decoration: none; font-size: 13px;">← Kembali ke Pemantauan Surat Masuk</a>
    @else
        <a href="{{ route('surat-masuk.index') }}" style="color: #64748b; text-decoration: none; font-size: 13px;">← Kembali ke Daftar Surat Masuk</a>
    @endif
</div>

<div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 28px; margin-bottom: 20px;">
    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 20px;">
        <div>
            <h1 style="font-size: 20px; font-weight: 700; color: #0f172a; margin: 0 0 6px 0;">{{ $surat->perihal }}</h1>
            <p style="color: #64748b; font-size: 13px; margin: 0;">No. Surat Asal: <strong>{{ $surat->no_surat_asal }}</strong></p>
        </div>
        <div style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
            @if($surat->is_tembusan)
                <span style="display: inline-flex; align-items: center; gap: 6px; padding: 4px 12px; font-size: 12px; font-weight: 700; border-radius: 9999px; background: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd;">
                    <i class="bi bi-info-circle-fill"></i> TEMBUSAN (Hanya Informasi)
                </span>
            @endif
            @if($surat->dibaca_pada)
                <span style="display: inline-flex; align-items: center; gap: 6px; padding: 4px 12px; font-size: 12px; font-weight: 600; border-radius: 9999px; background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0;" title="Dibaca pada {{ $surat->dibaca_pada->format('d/m/Y H:i') }}">
                    <i class="bi bi-eye-fill"></i> Sudah Dibaca ({{ $surat->dibaca_pada->format('d/m/Y H:i') }})
                </span>
            @endif
            {!! \App\Services\ArsitaService::badgeStatus($surat->status_arsip) !!}
        </div>
    </div>

    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0; border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden;">
        @php
            $rows = [
                ['Pengirim / Asal', $surat->asal_surat ?? '—'],
                ['Perihal', $surat->perihal ?? '—'],
                ['Tanggal Surat', \App\Services\ArsitaService::tglIndo($surat->tanggal_surat)],
                ['Tanggal Diterima', \App\Services\ArsitaService::tglIndo($surat->tanggal_terima)],
                ['Unit Tujuan', $surat->unit ? $surat->unit->nama_unit : '—'],
                ['Kategori', $surat->kategori ? $surat->kategori->nama_kategori : '—'],
                ['Jenis Surat', $surat->jenisSurat ? $surat->jenisSurat->nama_jenis : '—'],
                ['Dicatat Oleh', $surat->pencatat ? $surat->pencatat->name : '—'],
                ...(auth()->user()?->isStaffTu() && $surat->penerima->isNotEmpty()
                    ? [['Pimpinan Penerima', $surat->penerima->pluck('nama')->implode(', ')]]
                    : []),
            ];

            if ($surat->dibaca_pada) {
                $rows[] = ['Status Baca', 'Telah dibuka oleh ' . ($surat->pembaca?->name ?? 'Penerima Unit') . ' pada ' . $surat->dibaca_pada->format('d/m/Y H:i')];
            }
        @endphp
        @foreach($rows as $i => $row)
        <div style="padding: 12px 16px; {{ $i % 2 == 0 ? 'background: #f8fafc;' : '' }} border-bottom: 1px solid #f1f5f9;">
            <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: #94a3b8; margin-bottom: 4px;">{{ $row[0] }}</div>
            <div style="font-size: 14px; color: #0f172a; font-weight: 500;">{{ $row[1] }}</div>
        </div>
        @endforeach
    </div>

    @if($surat->keterangan)
    <div style="margin-top: 16px; padding: 14px 16px; background: #f8fafc; border-radius: 8px; border: 1px solid #e2e8f0;">
        <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: #94a3b8; margin-bottom: 6px;">Keterangan</div>
        <p style="font-size: 14px; color: #334155; margin: 0;">{{ $surat->keterangan }}</p>
    </div>
    @endif

    @if($surat->file_surat)
    <div style="margin-top: 16px; padding: 14px 16px; background: #eff6ff; border-radius: 8px; border: 1px solid #bfdbfe;">
        <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: #3b82f6; margin-bottom: 6px;">Berkas Lampiran / File Dokumen</div>
        <a href="{{ asset('uploads/surat_masuk/' . $surat->file_surat) }}" target="_blank" style="color: #2563eb; font-size: 14px; font-weight: 600; text-decoration: none;">
            <i class="bi bi-file-earmark-arrow-down-fill"></i> Buka / Unduh Berkas Terlampir ({{ $surat->file_surat }})
        </a>
    </div>
    @endif

    @php
        // Ambil data surat keluar jika surat masuk berasal dari pengiriman otomatis internal kampus
        $skAsal = $surat->suratKeluarAsal;
        if (!$skAsal && $surat->no_surat_asal) {
            $skAsal = \App\Models\SuratKeluar::with(['unit', 'nomorSurat', 'pembuat'])->whereHas('nomorSurat', function($q) use ($surat) {
                $q->where('nomor_surat', $surat->no_surat_asal);
            })->first();
        }

        // Teks naskah isi surat
        $isiNaskah = $skAsal ? $skAsal->isi_surat : null;
        if (!$isiNaskah && $surat->keterangan) {
            // Jika ada format "Isi: ..." di keterangan
            if (str_contains($surat->keterangan, 'Isi:')) {
                $parts = explode('Isi:', $surat->keterangan, 2);
                $isiNaskah = trim($parts[1] ?? '');
            } else {
                $isiNaskah = $surat->keterangan;
            }
        }
        $unitPengirim = $skAsal ? $skAsal->unit : null;
        $pejabatPenandatangan = $skAsal ? $skAsal->pejabat_penandatangan : null;
        $pejabatTtd = $pejabatPenandatangan ? ($pejabatPenandatangan->nama ?? $pejabatPenandatangan->name) : ($skAsal && $skAsal->pembuat ? ($skAsal->pembuat->nama ?? $skAsal->pembuat->name) : 'Pejabat Pengirim');
        $tembusanTeks = $skAsal ? $skAsal->tembusan_formatted : null;
        $sifatSurat = $skAsal ? $skAsal->sifat : 'biasa';
        $lampiranSurat = $skAsal ? $skAsal->lampiran : '-';
    @endphp

    @php
        $fileExt = $surat->file_surat ? strtolower(pathinfo($surat->file_surat, PATHINFO_EXTENSION)) : null;
        $isPdf = in_array($fileExt, ['pdf']);
        $isImage = in_array($fileExt, ['jpg', 'jpeg', 'png', 'webp', 'gif']);
    @endphp

    <!-- Pratinjau Dokumen / Berkas Surat Masuk -->
    <div style="margin-top: 24px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; flex-wrap: wrap; gap: 8px;">
            <div style="font-size: 14px; font-weight: 700; color: #0f172a; display: flex; align-items: center; gap: 8px;">
                <i class="bi bi-file-earmark-text-fill" style="color: #2563eb;"></i>
                @if($surat->file_surat)
                    Pratinjau Berkas Scan Surat Masuk
                @else
                    Pratinjau Dokumen Surat Masuk
                @endif
            </div>
            @if($surat->file_surat)
            <div style="display: flex; gap: 8px; align-items: center;">
                <a href="{{ asset('uploads/surat_masuk/' . $surat->file_surat) }}" target="_blank" style="font-size: 12.5px; color: #2563eb; text-decoration: none; font-weight: 600; display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 6px;">
                    <i class="bi bi-box-arrow-up-right"></i> Buka di Tab Baru / Fullscreen
                </a>
            </div>
            @elseif($skAsal)
            <a href="{{ route('surat-keluar.cetak', $skAsal->id_surat_keluar) }}" target="_blank" style="font-size: 12px; color: #2563eb; text-decoration: none; font-weight: 600;">
                <i class="bi bi-arrows-fullscreen"></i> Tampilan Cetak / PDF Fullscreen →
            </a>
            @endif
        </div>

        @if($surat->file_surat)
            {{-- Tampilan untuk berkas scan yang diupload (PDF / Gambar) --}}
            <div style="background: #334155; border-radius: 12px; padding: 16px; border: 1px solid #cbd5e1; box-shadow: inset 0 2px 4px 0 rgba(0, 0, 0, 0.06);">
                @if($isPdf)
                    <div style="width: 100%; border-radius: 8px; overflow: hidden; background: #fff;">
                        <iframe 
                            src="{{ asset('uploads/surat_masuk/' . $surat->file_surat) }}#toolbar=1&navpanes=0&scrollbar=1" 
                            style="width: 100%; height: 750px; border: none; display: block;" 
                            title="Pratinjau Scan Surat PDF">
                        </iframe>
                    </div>
                @elseif($isImage)
                    <div style="text-align: center; background: #0f172a; padding: 16px; border-radius: 8px; overflow-x: auto;">
                        <img 
                            src="{{ asset('uploads/surat_masuk/' . $surat->file_surat) }}" 
                            alt="Scan Surat Masuk" 
                            style="max-width: 100%; height: auto; border-radius: 4px; box-shadow: 0 10px 25px -5px rgba(0,0,0,0.4); display: inline-block;">
                    </div>
                @else
                    <div style="background: #ffffff; padding: 24px; border-radius: 8px; text-align: center;">
                        <i class="bi bi-file-earmark-arrow-down" style="font-size: 48px; color: #64748b; display: block; margin-bottom: 12px;"></i>
                        <p style="font-size: 14px; color: #334155; margin: 0 0 12px 0;">Format berkas (<strong>.{{ $fileExt }}</strong>) tidak mendukung pratinjau langsung di peramban.</p>
                        <a href="{{ asset('uploads/surat_masuk/' . $surat->file_surat) }}" target="_blank" style="display: inline-flex; align-items: center; gap: 8px; padding: 8px 16px; background: #2563eb; color: #fff; border-radius: 6px; font-size: 13px; font-weight: 600; text-decoration: none;">
                            <i class="bi bi-download"></i> Unduh Berkas
                        </a>
                    </div>
                @endif
            </div>
        @elseif($skAsal)
            {{-- Surat dari pengiriman otomatis internal tanpa scan fisik --}}
            <div style="background: #e2e8f0; border-radius: 12px; padding: 24px 16px; display: flex; justify-content: center; overflow-x: auto;">
                <div style="width: 210mm; min-height: 297mm; padding: 25.4mm; background: #ffffff; box-shadow: 0 10px 25px -5px rgba(0,0,0,0.15), 0 8px 10px -6px rgba(0,0,0,0.1); border-radius: 2px; font-family: 'Times New Roman', Times, serif; color: #000000; font-size: 12pt; line-height: 1.5; box-sizing: border-box; flex-shrink: 0;">
                    @include('components.kop_surat', ['kop' => $kop, 'subUnit' => ($unitPengirim ? $unitPengirim->nama_unit : ($surat->asal_surat ?: null))])

                    <table style="width: 100%; border-collapse: collapse; font-size: 12pt; margin-bottom: 20px;">
                        <tr>
                            <td style="width: 80px; padding: 2px 0; vertical-align: top;">Nomor</td>
                            <td style="width: 15px; padding: 2px 0; vertical-align: top;">:</td>
                            <td style="padding: 2px 0; vertical-align: top;">
                                <strong>{{ $surat->no_surat_asal ?: '___________' }}</strong>
                            </td>
                            <td style="text-align: right; width: 40%; padding: 2px 0; vertical-align: top;">
                                Serang, {{ \App\Services\ArsitaService::tglIndo($surat->tanggal_surat) }}
                            </td>
                        </tr>
                        <tr>
                            <td style="padding: 2px 0; vertical-align: top;">Sifat</td>
                            <td style="padding: 2px 0; vertical-align: top;">:</td>
                            <td style="padding: 2px 0; vertical-align: top;">{{ ucfirst($sifatSurat) }}</td>
                            <td></td>
                        </tr>
                        <tr>
                            <td style="padding: 2px 0; vertical-align: top;">Lampiran</td>
                            <td style="padding: 2px 0; vertical-align: top;">:</td>
                            <td style="padding: 2px 0; vertical-align: top;">{{ $lampiranSurat }}</td>
                            <td></td>
                        </tr>
                        <tr>
                            <td style="padding: 2px 0; vertical-align: top;">Hal</td>
                            <td style="padding: 2px 0; vertical-align: top;">:</td>
                            <td style="padding: 2px 0; vertical-align: top;"><strong>{{ $surat->perihal }}</strong></td>
                            <td></td>
                        </tr>
                    </table>

                    <div style="margin-bottom: 24px; font-size: 12pt;">
                        <div>Yth.</div>
                        <div style="font-weight: bold;">
                            Pimpinan {{ $surat->unit ? $surat->unit->nama_unit : 'Unit Penerima' }}
                        </div>
                        <div>di</div>
                        <div style="padding-left: 20px;">Tempat</div>
                    </div>

                    <div style="font-size: 12pt; line-height: 1.6; text-align: justify; margin-bottom: 30px; white-space: pre-wrap;">{{ $isiNaskah ?: 'Surat dinas telah diterima dan tercatat di sistem ARSITA.' }}</div>

                    <div style="display: flex; justify-content: flex-end; margin-top: 40px;">
                        <div style="text-align: center; min-width: 240px; font-size: 12pt;">
                            <div>{{ $unitPengirim ? $unitPengirim->nama_unit : ($surat->asal_surat ?: 'Pengirim') }},</div>
                            <div style="font-weight: bold; margin-bottom: 0;">
                                @if($unitPengirim && $unitPengirim->level === 'rektorat')
                                    Rektor
                                @elseif($unitPengirim && $unitPengirim->level === 'fakultas')
                                    Dekan
                                @elseif($unitPengirim && $unitPengirim->level === 'lembaga')
                                    Ketua Lembaga / Kepala
                                @elseif($unitPengirim && in_array($unitPengirim->level, ['upt', 'pusat']))
                                    Kepala {{ $unitPengirim->nama_unit }}
                                @elseif($unitPengirim && $unitPengirim->level === 'prodi')
                                    Ketua Program Studi
                                @else
                                    Pimpinan Pengirim
                                @endif
                            </div>

                            {{-- Ruang TTD Digital Resmi Pejabat Pengirim (Tinggi ruang 2.5cm, max-h 2.2cm, max-w 5.5cm) --}}
                            <div style="height: 2.5cm; display: flex; align-items: center; justify-content: center; margin: 0; padding: 0;">
                                @if($pejabatPenandatangan && $pejabatPenandatangan->tanda_tangan && file_exists(public_path('uploads/tanda_tangan/' . $pejabatPenandatangan->tanda_tangan)))
                                    <img src="{{ asset('uploads/tanda_tangan/' . $pejabatPenandatangan->tanda_tangan) }}" alt="Tanda Tangan Digital" style="max-height: 2.2cm; max-width: 5.5cm; object-fit: contain; display: block;">
                                @endif
                            </div>

                            <div style="font-weight: bold; text-decoration: underline; margin-top: 2px;">
                                {{ $pejabatTtd }}
                            </div>
                        </div>
                    </div>

                    @if($tembusanTeks)
                    <div style="margin-top: 30px; border-top: 1px dashed #cbd5e1; padding-top: 10px; font-size: 10pt; color: #334155;">
                        <div style="font-weight: bold; margin-bottom: 4px;">Tembusan:</div>
                        <div style="white-space: pre-wrap;">{{ $tembusanTeks }}</div>
                    </div>
                    @endif
                </div>
            </div>
        @else
            <div style="background: #f8fafc; border: 1.5px dashed #cbd5e1; border-radius: 12px; padding: 36px 20px; text-align: center;">
                <i class="bi bi-file-earmark-x" style="font-size: 42px; color: #94a3b8; display: block; margin-bottom: 10px;"></i>
                <div style="font-size: 14px; font-weight: 600; color: #475569; margin-bottom: 4px;">Berkas Scan Belum Diunggah</div>
                <div style="font-size: 13px; color: #64748b;">Surat masuk ini dicatat tanpa mengunggah lampiran dokumen scan (PDF / JPG / PNG).</div>
            </div>
        @endif

        {{-- Berkas Lampiran Pendukung Jika Surat Berasal dari Surat Keluar Internal (Item 8) --}}
        @if($skAsal && $skAsal->berkasLampiran && $skAsal->berkasLampiran->count() > 0)
            <div style="margin-top: 18px; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 16px;">
                <div style="font-size: 14px; font-weight: 700; color: #0f172a; margin-bottom: 10px; display: flex; align-items: center; gap: 8px;">
                    <i class="bi bi-paperclip text-primary"></i> Berkas Lampiran Terkait ({{ $skAsal->berkasLampiran->count() }} Berkas)
                </div>
                <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 10px;">
                    @foreach($skAsal->berkasLampiran as $lampSk)
                        <div style="display: flex; align-items: center; justify-content: space-between; padding: 8px 12px; border: 1px solid #e2e8f0; border-radius: 6px; background: #f8fafc;">
                            <div style="min-width: 0; flex: 1; margin-right: 8px;">
                                <div style="font-size: 12.5px; font-weight: 600; color: #1e293b; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="{{ $lampSk->nama_asli }}">
                                    {{ $lampSk->nama_asli }}
                                </div>
                                <div style="font-size: 11px; color: #64748b;">{{ $lampSk->formatted_ukuran }}</div>
                            </div>
                            <a href="{{ $lampSk->file_url }}" target="_blank" download="{{ $lampSk->nama_asli }}" style="padding: 4px 8px; background: #2563eb; color: #fff; border-radius: 4px; font-size: 11.5px; text-decoration: none; font-weight: 600; flex-shrink: 0;">
                                <i class="bi bi-download"></i> Unduh
                            </a>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>

    <!-- Action Buttons -->
    <div style="margin-top: 24px; display: flex; gap: 12px; flex-wrap: wrap; align-items: center;">
        @if($surat->is_tembusan)
            <div style="width: 100%; margin-bottom: 8px; padding: 14px 18px; background: #e0f2fe; border: 1.5px solid #7dd3fc; border-radius: 8px; color: #0369a1; font-size: 13.5px; font-weight: 500;">
                <div style="display: flex; align-items: center; gap: 8px; font-weight: 700; font-size: 14px; margin-bottom: 4px;">
                    <i class="bi bi-info-circle-fill" style="font-size: 16px;"></i> Surat Tembusan (Hanya untuk Diketahui)
                </div>
                <div>Surat ini adalah tembusan, hanya untuk diketahui dan tidak dapat didisposisikan. Tidak ada kewajiban tindak lanjut atau pembuatan laporan.</div>
            </div>
        @endif

        @if($surat->canBeEditedBy(Auth::user()))
            <a href="{{ route('surat-masuk.edit', $surat->id_surat_masuk) }}" style="display: inline-flex; align-items: center; gap: 8px; padding: 10px 18px; background: #059669; color: #fff; border-radius: 8px; font-size: 13px; font-weight: 600; text-decoration: none;">
                <i class="bi bi-pencil-fill"></i> Edit Data
            </a>
            <form action="{{ route('surat-masuk.destroy', $surat->id_surat_masuk) }}" method="POST" style="display: inline;" data-confirm="Yakin hapus surat ini?" data-confirm-title="Hapus Surat" data-confirm-type="danger">
                @csrf @method('DELETE')
                <button type="submit" style="display: inline-flex; align-items: center; gap: 8px; padding: 10px 18px; background: #dc2626; color: #fff; border: none; border-radius: 8px; font-size: 13px; font-weight: 600; cursor: pointer;">
                    <i class="bi bi-trash-fill"></i> Hapus
                </button>
            </form>
        @elseif($surat->isDariUnitLain())
            <span style="display: inline-flex; align-items: center; gap: 6px; padding: 8px 14px; background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 12.5px; font-weight: 600;">
                <i class="bi bi-shield-lock-fill" style="color: #64748b;"></i> Naskah Resmi dari Unit Pengirim (Terkunci dari Edit / Hapus)
            </span>
        @endif

        {{-- Tombol aksi pimpinan: Buat Disposisi / Status Disposisi --}}
        @if(!$surat->is_tembusan && Auth::user()->isPimpinan() && $surat->status_arsip !== 'diarsipkan')
            @php
                $isProdiMenerimaDisposisi = $surat->asal_disposisi_id && Auth::user()->unit?->level === 'prodi';
                $sudahPernahDisposisi = $surat->disposisi->where('dari_user_id', Auth::id())->isNotEmpty() || $surat->status_arsip === 'didisposisikan';
            @endphp
            @if($isProdiMenerimaDisposisi)
                <span style="display: inline-flex; align-items: center; gap: 8px; padding: 10px 18px; background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; border-radius: 8px; font-size: 13px; font-weight: 600;">
                    <i class="bi bi-check2-circle" style="font-size: 16px;"></i> Instruksi Disposisi Diterima untuk Ditindaklanjuti
                </span>
            @elseif($sudahPernahDisposisi)
                <span style="display: inline-flex; align-items: center; gap: 8px; padding: 10px 18px; background: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd; border-radius: 8px; font-size: 13px; font-weight: 600;">
                    <i class="bi bi-check-circle-fill" style="color: #0284c7;"></i>
                    @if($surat->penerima->isNotEmpty())
                        Sudah didisposisikan oleh {{ $surat->getPembuatDisposisiPertama()?->nama ?? 'Pimpinan' }}
                    @else
                        Disposisi Sudah Dibuat
                    @endif
                </span>
            @else
                <a href="{{ route('disposisi.create', $surat->id_surat_masuk) }}" style="display: inline-flex; align-items: center; gap: 8px; padding: 10px 18px; background: #047857; color: #fff; border-radius: 8px; font-size: 13px; font-weight: 600; text-decoration: none;">
                    <i class="bi bi-send-fill"></i> Buat Disposisi
                </a>
            @endif
        @elseif($surat->penerima->isNotEmpty() && $surat->disposisi->isNotEmpty())
            <span style="display: inline-flex; align-items: center; gap: 8px; padding: 10px 18px; background: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd; border-radius: 8px; font-size: 13px; font-weight: 600;">
                <i class="bi bi-check-circle-fill" style="color: #0284c7;"></i>
                Sudah didisposisikan oleh {{ $surat->getPembuatDisposisiPertama()?->nama ?? 'Pimpinan' }}
            </span>
        @endif

        @php
            // Validasi kelayakan arsip untuk surat masuk:
            // 1. Jika surat masuk adalah hasil disposisi atau memiliki disposisi keluar,
            //    hanya boleh diarsipkan jika semua tindak lanjut sudah berstatus 'selesai'.
            // 2. Jika surat masuk biasa tanpa disposisi, boleh langsung diarsipkan setelah ditelaah.
            $disposisiKeluar = $surat->disposisi->flatMap->tujuan;
            $adaDisposisiKeluar = $disposisiKeluar->isNotEmpty();
            $semuaDisposisiKeluarSelesai = $adaDisposisiKeluar && $disposisiKeluar->every(fn($t) => in_array($t->status, ['selesai', 'diarsipkan']));

            $asalDisposisiTujuan = $surat->asal_disposisi_id ? \App\Models\DisposisiTujuan::find($surat->asal_disposisi_id) : null;
            $asalDisposisiSelesai = $asalDisposisiTujuan ? in_array($asalDisposisiTujuan->status, ['selesai', 'diarsipkan']) : true;

            $bisaDiarsipkan = false;
            if ($surat->status_arsip !== 'diarsipkan') {
                if ($adaDisposisiKeluar) {
                    $bisaDiarsipkan = $semuaDisposisiKeluarSelesai;
                } elseif ($surat->asal_disposisi_id) {
                    $bisaDiarsipkan = $asalDisposisiSelesai;
                } else {
                    $bisaDiarsipkan = true; // Surat masuk biasa tanpa alur disposisi
                }
            }
        @endphp

        @if($surat->status_arsip !== 'diarsipkan' && !Auth::user()->isAdminRektorat())
            @if($bisaDiarsipkan)
                <form action="{{ route('surat-masuk.arsipkan', $surat->id_surat_masuk) }}" method="POST" style="display: inline;">
                    @csrf
                    <button type="submit" 
                        data-confirm="Arsipkan surat masuk ini? Surat akan dipindahkan ke Pusat Arsip."
                        data-confirm-title="Arsipkan Surat Masuk"
                        data-confirm-type="info"
                        data-confirm-btn="Ya, Arsipkan"
                        style="display: inline-flex; align-items: center; gap: 8px; padding: 10px 18px; background: #334155; color: #fff; border: none; border-radius: 8px; font-size: 13px; font-weight: 600; cursor: pointer;">
                        <i class="bi bi-archive-fill"></i> Arsipkan
                    </button>
                </form>
            @else
                <button type="button" disabled title="Surat ini memiliki disposisi aktif yang belum selesai ditindaklanjuti oleh penerima." style="display: inline-flex; align-items: center; gap: 8px; padding: 10px 18px; background: #94a3b8; color: #fff; border: none; border-radius: 8px; font-size: 13px; font-weight: 600; cursor: not-allowed; opacity: 0.7;">
                    <i class="bi bi-hourglass-split"></i> Belum Selesai Ditindaklanjuti
                </button>
            @endif
        @endif
    </div>
</div>

<!-- Riwayat Disposisi -->
@if($surat->disposisi->count())
<div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 24px;">
    <h2 style="font-size: 16px; font-weight: 700; color: #0f172a; margin: 0 0 16px 0;">Riwayat Disposisi</h2>
    @foreach($surat->disposisi as $d)
    <div style="border: 1px solid #e2e8f0; border-radius: 10px; padding: 16px; margin-bottom: 12px; background: #f8fafc;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
            <div>
                <span style="font-size: 13px; font-weight: 700; color: #0f172a;">Dari: {{ $d->pengirim ? $d->pengirim->name : '—' }}</span>
                <span style="font-size: 12px; color: #64748b; margin-left: 8px;">{{ \App\Services\ArsitaService::tglIndo($d->tanggal_kirim) }}</span>
            </div>
            {!! \App\Services\ArsitaService::badgeStatus($d->sifat) !!}
        </div>
        <p style="font-size: 13px; color: #334155; margin: 0 0 10px 0;"><strong>Instruksi:</strong> {{ $d->instruksi }}</p>
        @if($d->tenggat_waktu)
        <p style="font-size: 12px; color: #dc2626; margin: 0 0 10px 0;"><i class="bi bi-calendar-x-fill"></i> Tenggat: {{ \App\Services\ArsitaService::tglIndo($d->tenggat_waktu) }}</p>
        @endif
        @foreach($d->tujuan as $t)
        <div style="padding: 10px; background: #fff; border-radius: 6px; border: 1px solid #f1f5f9; margin-top: 6px; display: flex; justify-content: space-between; align-items: center;">
            <div style="font-size: 13px; color: #334155;">
                <i class="bi bi-person-fill"></i>
                @if($t->tujuan_tipe === 'individu')
                    {{ $t->penerimaUser ? $t->penerimaUser->name : '—' }}
                @else
                    {{ $t->penerimaUnit ? $t->penerimaUnit->nama_unit : '—' }} (Unit)
                @endif
            </div>
            <div style="display: flex; align-items: center; gap: 10px;">
                {!! \App\Services\ArsitaService::badgeStatus($t->status) !!}
                <a href="{{ route('disposisi.show', $t->id_disposisi_tujuan) }}" style="font-size: 12px; color: #2563eb; text-decoration: none; font-weight: 600;">Detail →</a>
            </div>
        </div>
        @endforeach
    </div>
    @endforeach
</div>
@endif

</div>
@endsection
