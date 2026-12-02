<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Surat — {{ $surat->nomorSurat?->nomor_surat ?? 'Draft' }}</title>
    @php
        /*
         * Mode cetak tanda tangan:
         *   'tempel' (default) → gambar TTD ikut tercetak
         *   'basah'            → ruang TTD dikosongkan, gambar tidak tercetak
         * Diatur lewat ?ttd=basah di URL atau via tombol pilihan di toolbar.
         */
        $modeTtd    = request('ttd', 'tempel');
        $pejabatTtd = $surat->pejabat_penandatangan;
        $sudahAcc   = $surat->sudahDiAcc();
        $adaTtd     = $sudahAcc
                      && $pejabatTtd
                      && $pejabatTtd->tanda_tangan
                      && file_exists(public_path('uploads/tanda_tangan/' . $pejabatTtd->tanda_tangan));

        /*
         * Ambil paraf berjenjang yang telah disetujui (khusus alur paraf berjenjang Rektorat):
         * - Hanya aktif dan ditampilkan bila unit pengirim adalah Rektorat dan fitur paraf berjenjang aktif
         * - Jika penandatangan adalah Rektor (2 pemaraf): WR di kiri, Kabiro di kanan.
         * - Jika penandatangan adalah WR (1 pemaraf): Kabiro di kanan.
         */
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
    <style>
        /*
         * ══════════════════════════════════════════════════════════════════════
         * VARIABEL UKURAN TANDA TANGAN & PARAF — UBAH DI SINI JIKA PENYESUAIAN
         * ══════════════════════════════════════════════════════════════════════
         *
         *  --ttd-ruang  Tinggi ruang yang SELALU disisakan di mode tempel maupun
         *               basah. Pastikan cukup untuk gambar TTD + margin napas.
         *               (~2,5 cm ≈ satu baris tangan wajar di kertas)
         *
         *  --ttd-max-h  Tinggi maksimum gambar TTD. Gambar lebih kecil dari ini
         *               tidak dibesarkan (object-fit: contain).
         *
         *  --ttd-max-w  Lebar maksimum gambar TTD.
         *
         *  --paraf-h    Tinggi spesimen paraf (25px - 35px ≈ 30px / 0.8cm)
         *  --paraf-offset-top Offset vertikal ke bawah dari garis tengah teks jabatan (+8px)
         */
        :root {
            --ttd-ruang : 2.9cm;
            --ttd-max-h : 2.6cm;
            --ttd-max-w : 5.0cm;
            --paraf-h   : 30px;
            --paraf-max-w: 70px;
            --paraf-offset-top: 8px;
        }

        @page {
            size: {{ ($format['ukuran_kertas'] ?? 'A4') === 'F4' ? '215mm 330mm' : 'A4' }} portrait;
            margin: 0;
        }
        * { box-sizing: border-box; }
        body {
            font-family: 'Times New Roman', Times, serif;
            margin: 0;
            padding: 20px 0;
            background: #525659;
            color: #000;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .page-wrapper { display: flex; flex-direction: column; align-items: center; }

        /* Toolbar layar — tersembunyi saat cetak */
        .toolbar {
            width: {{ ($format['ukuran_kertas'] ?? 'A4') === 'F4' ? '215mm' : '210mm' }};
            max-width: 100%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 16px;
            padding: 8px 16px;
            background: #323639;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.3);
            color: #fff;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            font-size: 13px;
            gap: 12px;
            flex-wrap: wrap;
        }

        /* Lembar kertas */
        .a4-page {
            width: {{ ($format['ukuran_kertas'] ?? 'A4') === 'F4' ? '215mm' : '210mm' }};
            min-height: {{ ($format['ukuran_kertas'] ?? 'A4') === 'F4' ? '330mm' : '297mm' }};
            padding-top:    {{ $format['margin_atas']   ?? 25 }}mm;
            padding-right:  {{ $format['margin_kanan']  ?? 25 }}mm;
            padding-bottom: {{ $format['margin_bawah']  ?? 25 }}mm;
            padding-left:   {{ $format['margin_kiri']   ?? 25 }}mm;
            background: #ffffff;
            box-shadow: 0 8px 16px rgba(0,0,0,0.35);
            position: relative;
            font-family: {{ $format['jenis_font'] ?? "'Times New Roman', Times, serif" }};
            font-size: {{ $format['ukuran_font'] ?? 12 }}pt;
            line-height: {{ $format['spasi_baris'] ?? 1.5 }};
            color: #000000;
        }

        /* Kop surat */
        .kop-surat    { display: flex; align-items: center; border-bottom: 3px double #000; padding-bottom: 12px; margin-bottom: 20px; gap: 16px; }
        .kop-logo     { width: 75px; height: 75px; object-fit: contain; flex-shrink: 0; }
        .kop-body     { flex: 1; text-align: center; }
        .kop-instansi { font-size: 13pt; font-weight: bold; text-transform: uppercase; letter-spacing: 0.5px; }
        .kop-univ     { font-size: 15pt; font-weight: bold; text-transform: uppercase; color: #1e3a8a; margin: 2px 0; }
        .kop-unit     { font-size: 12pt; font-weight: bold; text-transform: uppercase; }
        .kop-alamat   { font-size: 9pt; color: #334155; margin-top: 4px; font-style: italic; font-weight: normal; }

        /* Identitas & isi surat */
        .surat-header-table     { width: 100%; border-collapse: collapse; font-size: 12pt; margin-bottom: 20px; }
        .surat-header-table td  { vertical-align: top; padding: 2px 0; }
        .isi-surat              { font-size: 12pt; line-height: 1.6; text-align: justify; white-space: pre-wrap; margin-bottom: 30px; }

        /* ── Blok Tanda Tangan ─────────────────────────────────────────────── */
        .ttd-section { display: flex; justify-content: flex-end; margin-top: 40px; page-break-inside: avoid; }
        .ttd-box     { text-align: center; min-width: 240px; font-size: 12pt; }
        .ttd-jabatan-wrapper {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            position: relative;
            width: 100%;
        }
        .ttd-jabatan { font-weight: bold; margin-bottom: 0; display: inline-block; }
        .paraf-slot-kiri, .paraf-slot-kanan {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            position: absolute;
            top: calc(50% + var(--paraf-offset-top));
            transform: translateY(-50%);
        }
        .paraf-slot-kiri {
            right: calc(100% + 10px);
        }
        .paraf-slot-kanan {
            left: calc(100% + 10px);
        }
        .paraf-img {
            height: var(--paraf-h);
            max-width: var(--paraf-max-w);
            object-fit: contain;
            display: block;
        }

        /*
         * .ttd-ruang — kotak ruang tanda tangan dengan tinggi tetap.
         * Tinggi SAMA di mode tempel maupun basah sehingga nama tidak bergeser.
         */
        .ttd-ruang {
            height: var(--ttd-ruang);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0;
            padding: 0;
        }

        /* Gambar tanda tangan — tidak dibesarkan jika lebih kecil dari batas */
        .ttd-img {
            max-height: var(--ttd-max-h);
            max-width:  var(--ttd-max-w);
            object-fit: contain;
            display: block;
        }

        /*
         * Mode basah: gambar tidak terlihat (visibility: hidden = ruang tetap ada).
         * Jangan pakai display:none karena akan menghilangkan ruang dan
         * menggeser nama pejabat ke atas.
         */
        body.mode-basah .ttd-img { visibility: hidden; }

        .ttd-nama { font-weight: bold; text-decoration: underline; margin-top: 2px; }

        .tembusan-section {
            margin-top: 30px;
            border-top: 1px dashed #cbd5e1;
            padding-top: 10px;
            font-size: 10pt;
            color: #334155;
            page-break-inside: avoid;
        }

        /* ── Aturan Cetak ──────────────────────────────────────────────────── */
        @media print {
            /* Variabel TTD harus didefinisikan ulang di @media print
               agar browser yang tidak mewarisi :root tetap konsisten */
            :root {
                --ttd-ruang : 2.9cm;
                --ttd-max-h : 2.6cm;
                --ttd-max-w : 5.0cm;
                --paraf-h   : 30px;
                --paraf-max-w: 70px;
                --paraf-offset-top: 8px;
            }
            body           { background: none; padding: 0; margin: 0; }
            .toolbar       { display: none !important; }
            .page-wrapper  { margin: 0; padding: 0; }
            .a4-page {
                box-shadow: none;
                border: none;
                margin: 0;
                padding-top:    {{ $format['margin_atas']   ?? 25 }}mm;
                padding-right:  {{ $format['margin_kanan']  ?? 25 }}mm;
                padding-bottom: {{ $format['margin_bawah']  ?? 25 }}mm;
                padding-left:   {{ $format['margin_kiri']   ?? 25 }}mm;
                width:      {{ ($format['ukuran_kertas'] ?? 'A4') === 'F4' ? '215mm' : '210mm' }};
                min-height: {{ ($format['ukuran_kertas'] ?? 'A4') === 'F4' ? '330mm' : '297mm' }};
                page-break-after: auto;
            }
        }
    </style>
</head>
<body id="cetak-body">
<div class="page-wrapper">

    {{-- ── Toolbar (tersembunyi saat cetak) ── --}}
    <div class="toolbar">
        <div style="flex-shrink: 0;">
            <strong>Ukuran Kertas:</strong> {{ $format['ukuran_kertas'] ?? 'A4' }} &bull;
            Margin: {{ $format['margin_atas'] ?? 25 }}mm/{{ $format['margin_kanan'] ?? 25 }}mm/{{ $format['margin_bawah'] ?? 25 }}mm/{{ $format['margin_kiri'] ?? 25 }}mm
        </div>

        @if($sudahAcc)
        {{-- Pemilih Mode Tanda Tangan — hanya tampil untuk surat yang sudah ACC --}}
        <div style="display: flex; align-items: center; gap: 10px; background: #1e293b; border-radius: 6px; padding: 6px 14px; flex-shrink: 0;">
            <span style="color: #94a3b8; font-weight: 700; font-size: 11px; white-space: nowrap; letter-spacing: 0.04em; text-transform: uppercase;">
                Mode TTD:
            </span>
            <label style="display: flex; align-items: center; gap: 5px; cursor: pointer; white-space: nowrap; color: #fff; padding: 3px 8px; border-radius: 4px;"
                   title="Gambar tanda tangan ikut tercetak (pilihan default)">
                <input type="radio" name="ttd_mode" id="radio-tempel" value="tempel"
                       onchange="setModeTtd('tempel')" style="accent-color: #3b82f6; cursor: pointer;">
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="currentColor" viewBox="0 0 16 16" style="vertical-align: -2px;" aria-hidden="true"><path d="M6.002 5.5a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0"/><path d="M2.002 1a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V3a2 2 0 0 0-2-2zm12 1a1 1 0 0 1 1 1v6.5l-3.777-1.947a.5.5 0 0 0-.577.093l-3.71 3.71-2.66-1.772a.5.5 0 0 0-.63.062L1.002 12V3a1 1 0 0 1 1-1z"/></svg>
                Tempel
            </label>
            <label style="display: flex; align-items: center; gap: 5px; cursor: pointer; white-space: nowrap; color: #d1fae5; padding: 3px 8px; border-radius: 4px;"
                   title="Ruang tanda tangan dikosongkan untuk ditandatangani langsung di kertas">
                <input type="radio" name="ttd_mode" id="radio-basah" value="basah"
                       onchange="setModeTtd('basah')" style="accent-color: #10b981; cursor: pointer;">
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="currentColor" viewBox="0 0 16 16" style="vertical-align: -2px;" aria-hidden="true"><path d="M12.146.146a.5.5 0 0 1 .708 0l3 3a.5.5 0 0 1 0 .708l-10 10a.5.5 0 0 1-.168.11l-5 2a.5.5 0 0 1-.65-.65l2-5a.5.5 0 0 1 .11-.168zM11.207 2.5 13.5 4.793 14.793 3.5 12.5 1.207zm1.586 3L10.5 3.207 4 9.707V10h.5a.5.5 0 0 1 .5.5v.5h.5a.5.5 0 0 1 .5.5v.5h.293z"/></svg>
                Basah
            </label>
        </div>
        @endif

        <div style="display: flex; gap: 8px; flex-shrink: 0;">
            <button onclick="window.print()"
                    style="padding: 7px 16px; background: #2563eb; color: #fff; border: none; border-radius: 6px; font-size: 13px; font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; gap: 6px;">
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true"><path d="M2.5 8a.5.5 0 1 0 0-1 .5.5 0 0 0 0 1"/><path d="M5 1a2 2 0 0 0-2 2v2H2a2 2 0 0 0-2 2v3a2 2 0 0 0 2 2h1v1a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2v-1h1a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-1V3a2 2 0 0 0-2-2zM4 3a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2H4zm1 5a2 2 0 0 0-2 2v1H2a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h12a1 1 0 0 1 1 1v3a1 1 0 0 1-1 1h-1v-1a2 2 0 0 0-2-2zm7 2v3a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1v-3a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1"/></svg>
                Cetak / Simpan PDF
            </button>
            <a href="{{ route('surat-keluar.show', $surat->id_surat_keluar) }}"
               style="padding: 7px 14px; background: #4b5563; color: #fff; border-radius: 6px; font-size: 13px; text-decoration: none; font-weight: 500;">
                ← Kembali
            </a>
        </div>
    </div>

    {{-- ── Lembar Fisik Kertas Sesuai Pengaturan ── --}}
    <div class="a4-page">

        {{-- Kop Surat Resmi Dinamis --}}
        @include('components.kop_surat', ['kop' => $kop, 'subUnit' => $surat->unit?->nama_unit])

        {{-- Tabel Identitas Surat & Tanggal --}}
        <table class="surat-header-table">
            <tr>
                <td style="width: 75px;">Nomor</td>
                <td style="width: 15px;">:</td>
                <td>
                    @if($surat->nomorSurat)
                        <strong>{{ $surat->nomorSurat->nomor_surat }}</strong>
                    @else
                        <span style="color: #dc2626; font-style: italic;">[Draft - Nomor terbit otomatis setelah ACC]</span>
                    @endif
                </td>
                <td style="text-align: right; width: 40%;">
                    {{ $surat->kota_surat ?: ($kop['kota'] ?? 'Cirebon') }}, {{ \App\Services\ArsitaService::tglIndo($surat->tanggal_surat ?? $surat->tanggal_draft) }}
                </td>
            </tr>
            <tr>
                <td>Sifat</td>
                <td>:</td>
                <td>{{ ucfirst($surat->sifat) }}</td>
                <td></td>
            </tr>
            <tr>
                <td>Lampiran</td>
                <td>:</td>
                <td>{{ $surat->lampiran ?: '-' }}</td>
                <td></td>
            </tr>
            <tr>
                <td>Hal</td>
                <td>:</td>
                <td><strong>{{ $surat->perihal }}</strong></td>
                <td></td>
            </tr>
        </table>

        {{-- Tujuan Surat --}}
        <div style="margin-bottom: 24px; font-size: 12pt;">
            <div>Yth.</div>
            <div style="font-weight: bold;">{{ $surat->tujuan }}</div>
            <div>di</div>
            <div style="padding-left: 20px;">Tempat</div>
        </div>

        {{-- Isi Naskah Surat --}}
        <div class="isi-surat">{{ $surat->isi_surat }}</div>

        {{-- Tanda Tangan Resmi Pejabat --}}
        <div class="ttd-section">
            <div class="ttd-box">
                <div>{{ $surat->unit ? $surat->unit->nama_unit : 'UINSSC' }},</div>
                <div class="ttd-jabatan-wrapper">
                    {{-- Paraf Wakil Rektor (di sebelah kiri jabatan Rektor jika ada) --}}
                    @if($wrParaf)
                        <div class="paraf-slot-kiri" title="Paraf {{ $wrParaf->nama }}">
                            <img src="{{ asset('uploads/paraf/' . $wrParaf->paraf) }}" alt="Paraf WR" class="paraf-img">
                        </div>
                    @endif

                    <div class="ttd-jabatan">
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
                        <div class="paraf-slot-kanan" title="Paraf {{ $kabiroParaf->nama }}">
                            <img src="{{ asset('uploads/paraf/' . $kabiroParaf->paraf) }}" alt="Paraf Kabiro" class="paraf-img">
                        </div>
                    @endif
                </div>

                {{--
                    .ttd-ruang: kotak dengan tinggi tetap (--ttd-ruang).
                    Mode tempel : gambar tampil di dalam kotak ini.
                    Mode basah  : gambar disembunyikan via CSS (visibility:hidden),
                                  kotak tetap ada → jabatan & nama tidak bergeser.
                --}}
                <div class="ttd-ruang">
                    @if($adaTtd)
                        <img src="{{ asset('uploads/tanda_tangan/' . $pejabatTtd->tanda_tangan) }}"
                             alt="Tanda Tangan" class="ttd-img">
                    @endif
                </div>

                <div class="ttd-nama">
                    {{ $pejabatTtd
                        ? ($pejabatTtd->nama ?? $pejabatTtd->name)
                        : ($surat->pembuat ? ($surat->pembuat->nama ?? $surat->pembuat->name) : 'Pejabat Berwenang') }}
                </div>
            </div>
        </div>

        {{-- Tembusan --}}
        @php $tembusanTampil = $surat->tembusan_formatted; @endphp
        @if($tembusanTampil)
        <div class="tembusan-section">
            <div style="font-weight: bold; margin-bottom: 4px;">Tembusan:</div>
            <div style="white-space: pre-wrap;">{{ $tembusanTampil }}</div>
        </div>
        @endif

    </div>{{-- /.a4-page --}}
</div>{{-- /.page-wrapper --}}

<script>
    /**
     * Ganti mode cetak tanda tangan tanpa reload halaman.
     * @param {'tempel'|'basah'} mode
     */
    function setModeTtd(mode) {
        var body = document.getElementById('cetak-body');
        if (mode === 'basah') {
            body.classList.add('mode-basah');
        } else {
            body.classList.remove('mode-basah');
        }
    }

    /*
     * Terapkan mode dari parameter URL (?ttd=basah) saat halaman pertama dimuat.
     * Ini memungkinkan show.blade.php membuka halaman langsung dengan mode yang dipilih.
     */
    (function () {
        var params = new URLSearchParams(window.location.search);
        var mode   = params.get('ttd');
        if (mode === 'basah') {
            document.getElementById('cetak-body').classList.add('mode-basah');
            var radioBasah = document.getElementById('radio-basah');
            if (radioBasah) { radioBasah.checked = true; }
        }
    }());
</script>
</body>
</html>
