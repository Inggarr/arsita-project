@extends('layouts.app')
@section('title', 'Tinjau Persetujuan Surat Keluar (ACC)')

@section('content')
<div style="max-width: 900px;">
    <div style="margin-bottom: 16px;">
        <a href="{{ route('persetujuan.index') }}" style="color: #64748b; text-decoration: none; font-size: 13px;">← Kembali ke Antrean Persetujuan</a>
    </div>

    @if(session('error'))
        <div style="background: #fef2f2; border: 1px solid #fecaca; padding: 14px 18px; border-radius: 8px; margin-bottom: 20px; font-size: 13px; color: #991b1b;">
            {{ session('error') }}
        </div>
    @endif

    @php
        $surat = $acc->suratKeluar;
    @endphp

    <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 28px; margin-bottom: 20px;">
        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 20px;">
            <div>
                <div style="display: inline-block; background: #fef3c7; color: #b45309; padding: 4px 10px; border-radius: 6px; font-weight: 700; font-size: 12px; margin-bottom: 8px;">
                    {{ $acc->nama_tahap ?: 'Tahap Persetujuan ke-' . $acc->tahap_ke }}
                    @if($acc->is_paralel)
                        <span style="background: #e0e7ff; color: #3730a3; padding: 1px 6px; border-radius: 4px; font-size: 11px; margin-left: 4px;">Paralel</span>
                    @endif
                </div>
                <h1 style="font-size: 20px; font-weight: 700; color: #0f172a; margin: 0 0 6px 0;">{{ $surat?->perihal }}</h1>
                <p style="color: #64748b; font-size: 13px; margin: 0;">
                    Draft diajukan oleh: <strong>{{ $surat?->pembuat?->nama ?? $surat?->pembuat?->name ?? 'Staf' }}</strong> ({{ $surat?->unit?->nama_unit ?? '-' }})
                </p>
            </div>
            <div style="display: flex; gap: 10px; align-items: center;">
                {!! \App\Services\ArsitaService::badgeStatus($surat?->status_surat ?? 'draft') !!}
                {!! \App\Services\ArsitaService::badgeStatus($surat?->sifat ?? 'biasa') !!}
            </div>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0; border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden; margin-bottom: 20px;">
            @php
                $rows = [
                    ['Kepada (Tujuan)', $surat?->tujuan ?? '—'],
                    ['Unit Tujuan Internal', $surat?->tujuanUnit ? $surat->tujuanUnit->nama_unit . ' (Kirim Otomatis)' : 'Eksternal / Non-Unit'],
                    ['Unit Pembuat', $surat?->unit ? $surat->unit->nama_unit : '—'],
                    ['Jenis Surat', $surat?->jenisSurat ? $surat->jenisSurat->nama_jenis . ' (' . $surat->jenisSurat->kode_jenis . ')' : '—'],
                    ['Kategori', $surat?->kategori ? $surat->kategori->nama_kategori : '—'],
                    ['Lampiran', $surat?->lampiran ?? '—'],
                    ['Tanggal Surat', \App\Services\ArsitaService::tglIndo($surat?->tanggal_draft)],
                    ['File Draft', $surat?->file_draft ? '<a href="' . asset('uploads/surat_keluar/' . $surat->file_draft) . '" target="_blank" style="color: #2563eb; text-decoration: underline;"><i class="bi bi-file-earmark-arrow-down"></i> Unduh / Lihat Berkas</a>' : 'Tidak ada berkas terlampir'],
                ];
            @endphp
            @foreach($rows as $i => $row)
            <div style="padding: 12px 16px; {{ $i % 2 == 0 ? 'background: #f8fafc;' : '' }} border-bottom: 1px solid #f1f5f9;">
                <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: #94a3b8; margin-bottom: 4px;">{{ $row[0] }}</div>
                <div style="font-size: 14px; color: #0f172a; font-weight: 500;">{!! $row[1] !!}</div>
            </div>
            @endforeach
        </div>

        <!-- Preview Lembar Naskah Dinas Resmi (Kop, Format Dinas, TTD) -->
        <div style="margin-bottom: 24px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
                <div style="font-size: 14px; font-weight: 700; color: #0f172a;">
                    <i class="bi bi-file-earmark-text-fill" style="color: #2563eb;"></i> Pratinjau Naskah Dinas Lengkap
                </div>
                @if($surat->sudahDiAcc())
                    <a href="{{ route('surat-keluar.cetak', $surat->id_surat_keluar) }}" target="_blank" style="font-size: 12px; color: #2563eb; text-decoration: none; font-weight: 600;">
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
                @include('components.kop_surat', ['kop' => $kop, 'subUnit' => ($surat?->unit?->nama_unit ?? null)])

                <!-- Tabel Identitas Nomor, Sifat, Lampiran, Hal & Tanggal -->
                <table style="width: 100%; border-collapse: collapse; font-size: 12pt; margin-bottom: 20px;">
                    <tr>
                        <td style="width: 80px; padding: 2px 0; vertical-align: top;">Nomor</td>
                        <td style="width: 15px; padding: 2px 0; vertical-align: top;">:</td>
                        <td style="padding: 2px 0; vertical-align: top;">
                            @if($surat?->nomorSurat)
                                <strong>{{ $surat->nomorSurat->nomor_surat }}</strong>
                            @else
                                <span style="color: #dc2626; font-style: italic;">[Draft - Nomor terbit otomatis setelah ACC]</span>
                            @endif
                        </td>
                        <td style="text-align: right; width: 40%; padding: 2px 0; vertical-align: top;">
                            Serang, {{ \App\Services\ArsitaService::tglIndo($surat?->tanggal_draft) }}
                        </td>
                    </tr>
                    <tr>
                        <td style="padding: 2px 0; vertical-align: top;">Sifat</td>
                        <td style="padding: 2px 0; vertical-align: top;">:</td>
                        <td style="padding: 2px 0; vertical-align: top;">{{ ucfirst($surat?->sifat ?? 'biasa') }}</td>
                        <td></td>
                    </tr>
                    <tr>
                        <td style="padding: 2px 0; vertical-align: top;">Lampiran</td>
                        <td style="padding: 2px 0; vertical-align: top;">:</td>
                        <td style="padding: 2px 0; vertical-align: top;">{{ $surat?->lampiran ?: '-' }}</td>
                        <td></td>
                    </tr>
                    <tr>
                        <td style="padding: 2px 0; vertical-align: top;">Hal</td>
                        <td style="padding: 2px 0; vertical-align: top;">:</td>
                        <td style="padding: 2px 0; vertical-align: top;"><strong>{{ $surat?->perihal }}</strong></td>
                        <td></td>
                    </tr>
                </table>

                <!-- Penerima Tujuan -->
                <div style="margin-bottom: 24px; font-size: 12pt;">
                    <div>Yth.</div>
                    <div style="font-weight: bold;">{{ $surat?->tujuan }}</div>
                    <div>di</div>
                    <div style="padding-left: 20px;">Tempat</div>
                </div>

                <!-- Isi Naskah Surat Sesuai Margin A4 Word -->
                <div style="font-size: 12pt; line-height: 1.6; text-align: justify; margin-bottom: 30px; white-space: pre-wrap;">{{ $surat?->isi_surat }}</div>

                <!-- Tanda Tangan Resmi Pejabat -->
                @php
                    $pejabatTtd = $surat?->pejabat_penandatangan;
                    $sudahAcc = $surat?->sudahDiAcc();

                    $unitSurat = $surat?->unit;
                    $isParafRektoratAktif = ($unitSurat && ($unitSurat->level === 'rektorat' || $unitSurat->id_unit === 1))
                        && $surat && \App\Services\ArsitaService::isParafBerjenjangAktif($surat->id_unit);

                    $parafStages = ($isParafRektoratAktif && $surat)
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
                <div style="display: flex; justify-content: flex-end; margin-top: 40px;">
                    <div style="text-align: center; min-width: 240px; font-size: 12pt;">
                        <div>{{ $surat?->unit ? $surat->unit->nama_unit : 'UINSSC' }},</div>
                        <div style="display: inline-flex; align-items: center; justify-content: center; position: relative; width: 100%;">
                            {{-- Paraf Wakil Rektor (di sebelah kiri jabatan Rektor jika ada) --}}
                            @if($wrParaf)
                                <div style="display: inline-flex; align-items: center; justify-content: center; position: absolute; top: calc(50% + 8px); transform: translateY(-50%); right: calc(100% + 10px);" title="Paraf {{ $wrParaf->nama }}">
                                    <img src="{{ asset('uploads/paraf/' . $wrParaf->paraf) }}" alt="Paraf WR" style="height: 30px; max-width: 70px; object-fit: contain; display: block;">
                                </div>
                            @endif

                            <div style="font-weight: bold; margin-bottom: 0; display: inline-block;">
                                @if($surat?->unit && $surat->unit->level === 'rektorat')
                                    @if($pejabatTtd && (stripos($pejabatTtd->nama, 'Wakil Rektor') !== false || (str_starts_with((string)$pejabatTtd->kode_jabatan, 'R.') && $pejabatTtd->kode_jabatan !== 'R')))
                                        Wakil Rektor
                                    @else
                                        Rektor
                                    @endif
                                @elseif($surat?->unit && $surat->unit->level === 'fakultas')
                                    Dekan
                                @elseif($surat?->unit && $surat->unit->level === 'lembaga')
                                    Ketua Lembaga / Kepala
                                @elseif($surat?->unit && in_array($surat->unit->level, ['upt', 'pusat']))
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
                                <img src="{{ asset('uploads/tanda_tangan/' . $pejabatTtd->tanda_tangan) }}" alt="Tanda Tangan Digital" style="max-height: 2.2cm; max-width: 5.5cm; object-fit: contain; display: block;">
                            @else
                                <div style="display: flex; align-items: center; justify-content: center;">
                                    <span style="font-size: 11px; color: #94a3b8; font-style: italic; border: 1px dashed #cbd5e1; padding: 4px 10px; border-radius: 6px;">[Scan TTD otomatis muncul saat ACC]</span>
                                </div>
                            @endif
                        </div>

                        <div style="font-weight: bold; text-decoration: underline; margin-top: 2px;">
                            {{ $pejabatTtd ? ($pejabatTtd->nama ?? $pejabatTtd->name) : ($surat?->pembuat ? ($surat->pembuat->nama ?? $surat->pembuat->name) : 'Pejabat Berwenang') }}
                        </div>
                    </div>
                </div>

                <!-- Tembusan -->
                @if($surat?->tembusan)
                <div style="margin-top: 30px; border-top: 1px dashed #cbd5e1; padding-top: 10px; font-size: 10pt; color: #334155;">
                    <div style="font-weight: bold; margin-bottom: 4px;">Tembusan:</div>
                    <div style="white-space: pre-wrap;">{{ $surat->tembusan }}</div>
                </div>
                @endif
            </div>
        </div>
        </div>

        <!-- Form Keputusan Persetujuan -->
        @if(isset($isMyTurn) && !$isMyTurn)
            @if($acc->status !== 'menunggu' || $surat->status_surat !== 'menunggu_acc')
                <div style="margin-top: 28px; padding: 18px 20px; background: #f8fafc; border: 1.5px solid #e2e8f0; border-radius: 10px; color: #334155; font-size: 13.5px; display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;">
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <i class="bi bi-info-circle-fill" style="font-size: 22px; color: #64748b;"></i>
                        <div>
                            <strong>Surat ini tidak sedang menunggu persetujuan Anda.</strong>
                        </div>
                    </div>
                    <div>{!! \App\Services\ArsitaService::badgeStatus($surat->status_surat) !!}</div>
                </div>
            @else
                <div style="margin-top: 28px; padding: 18px 20px; background: #fefce8; border: 1.5px solid #fef08a; border-radius: 10px; color: #854d0e; font-size: 13.5px; display: flex; align-items: center; gap: 12px;">
                    <i class="bi bi-hourglass-split" style="font-size: 24px; color: #ca8a04;"></i>
                    <div>
                        <strong>Belum Giliran Anda:</strong> Tahap ini ({{ $acc->nama_tahap ?: 'Tahap ' . $acc->tahap_ke }}) sedang menunggu penyelesaian tahap sebelumnya dalam alur paraf berjenjang. Anda hanya dapat memaraf setelah naskah diparaf oleh pejabat pada tahap sebelum Anda.
                    </div>
                </div>
            @endif
        @else
        @if(!Auth::user()->isAdminRektorat())
        <div style="margin-top: 28px; padding-top: 24px; border-top: 1px solid #e2e8f0;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; flex-wrap: wrap; gap: 10px;">
                <div>
                    <h3 style="font-size: 16px; font-weight: 700; color: #0f172a; margin: 0 0 4px 0;">Keputusan Pemeriksa / Pimpinan</h3>
                    <p style="font-size: 13px; color: #64748b; margin: 0;">
                        @if($acc->tipe_tahap === 'tanda_tangan')
                            Pilih setujui untuk menandatangani naskah, menerbitkan nomor dinas resmi, dan mendistribusikan surat.
                        @else
                            Pilih setujui untuk membubuhkan paraf pertanggungjawaban dan meneruskan naskah ke tahap berikutnya.
                        @endif
                    </p>
                </div>
            </div>

            <div style="display: flex; gap: 14px; flex-wrap: wrap;">
                <!-- Tombol Setuju dengan Modal Konfirmasi Profesional -->
                <form id="form-acc-setuju" action="{{ route('persetujuan.proses', $surat->id_surat_keluar) }}" method="POST" style="margin: 0;">
                    @csrf
                    <input type="hidden" name="aksi" value="setuju">
                    <button type="button" id="btn-trigger-acc-setuju" style="display: inline-flex; align-items: center; gap: 10px; padding: 12px 26px; background: linear-gradient(135deg, #16a34a, #15803d); color: #fff; border: none; border-radius: 8px; font-size: 14px; font-weight: 600; cursor: pointer; box-shadow: 0 4px 12px rgba(22, 163, 74, 0.25); transition: all 0.2s ease;">
                        <i class="bi bi-patch-check-fill" style="font-size: 18px;"></i>
                        {{ $acc->tipe_tahap === 'tanda_tangan' ? 'Tandatangani Surat (ACC Akhir)' : 'Paraf & Teruskan (ACC)' }}
                    </button>
                </form>

                <!-- Tombol Tolak / Minta Revisi -->
                <button type="button" onclick="bukaModalTolak()" style="display: inline-flex; align-items: center; gap: 10px; padding: 12px 22px; background: #fff; color: #dc2626; border: 1.5px solid #fecaca; border-radius: 8px; font-size: 14px; font-weight: 600; cursor: pointer; transition: all 0.2s ease;">
                    <i class="bi bi-x-circle-fill" style="font-size: 17px; color: #dc2626;"></i> Tolak / Kembalikan ke TU
                </button>
            </div>
        </div>
        @endif
    </div>
</div>

<!-- Modal Catatan Tolak / Revisi Profesional -->
<div id="modal-tolak" class="arsita-modal-overlay" style="display: none;">
    <div class="arsita-modal-card" style="max-width: 500px; text-align: left; padding: 28px;">
        <div style="display: flex; align-items: center; gap: 14px; margin-bottom: 16px;">
            <div style="width: 48px; height: 48px; border-radius: 50%; background: #fee2e2; color: #dc2626; display: flex; align-items: center; justify-content: center; font-size: 24px; flex-shrink: 0;">
                <i class="bi bi-arrow-counterclockwise"></i>
            </div>
            <div>
                <h3 style="font-size: 17px; font-weight: 700; margin: 0; color: #0f172a;">Kembalikan Draft untuk Revisi</h3>
                <p style="font-size: 12.5px; color: #64748b; margin: 2px 0 0 0;">Staf pembuat akan menerima notifikasi beserta catatan Anda.</p>
            </div>
        </div>

        <form action="{{ route('persetujuan.proses', $surat->id_surat_keluar) }}" method="POST">
            @csrf
            <input type="hidden" name="aksi" value="tolak">
            <div style="margin-bottom: 18px;">
                <label style="display: block; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 6px;">Catatan Perbaikan / Alasan Penolakan <span style="color: #dc2626;">*</span></label>
                <textarea name="catatan_penolakan" rows="4" required placeholder="Contoh: Perbaiki bagian format nomor, tanggal pelaksanaan, atau lampiran pendukung..." style="width: 100%; padding: 12px; border: 1.5px solid #cbd5e1; border-radius: 8px; font-size: 13.5px; font-family: inherit; box-sizing: border-box; resize: vertical; line-height: 1.5;"></textarea>
            </div>
            <div style="display: flex; justify-content: flex-end; gap: 10px;">
                <button type="button" onclick="tutupModalTolak()" class="btn btn-secondary" style="padding: 10px 18px;">Batal</button>
                <button type="submit" class="btn btn-danger" style="padding: 10px 20px; font-weight: 600;">
                    <i class="bi bi-send-fill"></i> Kirim Catatan Penolakan
                </button>
            </div>
        </form>
    </div>
</div>
@endif

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    var btnSetuju = document.getElementById('btn-trigger-acc-setuju');
    var isTtdTahap = {{ ($acc->tipe_tahap === 'tanda_tangan' || empty($acc->tipe_tahap)) ? 'true' : 'false' }};
    var adaTtd = {{ ($user->tanda_tangan && file_exists(public_path('uploads/tanda_tangan/' . $user->tanda_tangan))) ? 'true' : 'false' }};

    function submitAccForm() {
        if (btnSetuju) {
            btnSetuju.disabled = true;
            btnSetuju.style.opacity = '0.65';
            btnSetuju.style.cursor = 'not-allowed';
            btnSetuju.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Memproses Persetujuan...';
        }
        document.getElementById('form-acc-setuju').submit();
    }

    if (btnSetuju) {
        btnSetuju.addEventListener('click', function(e) {
            e.preventDefault();

            // Jika tahap tanda tangan dan belum ada TTD digital valid
            if (isTtdTahap && !adaTtd) {
                if (typeof arsitaConfirm === 'function') {
                    arsitaConfirm({
                        title: 'Tanda Tangan Belum Diunggah',
                        message: 'Anda belum mengunggah spesimen tanda tangan digital pada profil akun Anda. Sesuai aturan, Anda wajib mengunggah tanda tangan terlebih dahulu sebelum dapat menandatangani / meng-ACC surat ini.',
                        type: 'danger',
                        confirmText: 'Unggah Tanda Tangan Sekarang',
                        cancelText: 'Tutup / Batal',
                        confirmClass: 'btn-danger',
                        onConfirm: function() {
                            window.location.href = "{{ route('profil.index') }}";
                        },
                        onCancel: function() {
                            // Tutup dialog tanpa melakukan aksi/submit apa pun
                        }
                    });
                } else {
                    if (confirm('Anda belum mengunggah tanda tangan digital. Anda wajib mengunggahnya terlebih dahulu di profil. Buka menu profil sekarang?')) {
                        window.location.href = "{{ route('profil.index') }}";
                    }
                }
                return;
            }

            if (typeof arsitaConfirm === 'function') {
                arsitaConfirm({
                    title: 'Konfirmasi Persetujuan Surat',
                    message: 'Apakah Anda yakin menyetujui surat keluar ini? Sistem akan langsung menyematkan tanda tangan Anda, menerbitkan nomor surat resmi, dan meneruskan dokumen ke unit tujuan.',
                    type: 'success',
                    confirmText: 'Ya, Setujui Sekarang (ACC)',
                    cancelText: 'Periksa Kembali',
                    confirmClass: 'btn-success',
                    onConfirm: function() {
                        submitAccForm();
                    }
                });
            } else {
                if (confirm('Apakah Anda yakin menyetujui surat ini?')) {
                    submitAccForm();
                }
            }
        });
    }
});

function bukaModalTolak() {
    var modal = document.getElementById('modal-tolak');
    if (modal) {
        modal.style.display = 'flex';
        requestAnimationFrame(function() {
            modal.classList.add('modal-visible');
            var ta = modal.querySelector('textarea');
            if (ta) ta.focus();
        });
    }
}

function tutupModalTolak() {
    var modal = document.getElementById('modal-tolak');
    if (modal) {
        modal.classList.remove('modal-visible');
        modal.classList.add('modal-closing');
        setTimeout(function() {
            modal.style.display = 'none';
            modal.classList.remove('modal-closing');
        }, 250);
    }
}

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        tutupModalTolak();
    }
});
</script>
@endpush
@endsection
