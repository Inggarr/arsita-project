@extends('layouts.app')
@section('title', 'Daftar Surat Keluar')

@section('content')
@php
    $user = Auth::user();
    $role = $user->role ? $user->role->nama_role : '';
    $unit_nama = $user->unit ? $user->unit->nama_unit : '';
@endphp

<div class="card">
    <div class="card-header">
        <div>
            <div class="card-title">Daftar Surat Keluar {{ $unit_nama }}</div>
            <div class="card-subtitle">Pengelolaan draft, persetujuan (ACC), penomoran otomatis, dan cetak dokumen resmi</div>
        </div>
        @if(in_array($role, ['staff_tu']))
            <a href="{{ route('surat-keluar.create') }}" class="btn btn-primary">
                <i class="bi bi-pencil-square"></i> Buat Surat Keluar Baru
            </a>
        @endif
    </div>

    <!-- Filter Form Identik Asli -->
    <form method="GET" action="{{ route('surat-keluar.index') }}" class="d-flex gap-3 flex-wrap mb-4">
        <input type="text" name="q" placeholder="Cari perihal, tujuan, nomor..." value="{{ request('q') }}" class="flex-1" style="min-width:200px">
        <select name="jenis" style="flex:1;min-width:150px">
            <option value="">Semua Jenis Surat</option>
            @foreach($jenisList as $j)
                <option value="{{ $j->id_jenis_surat }}" {{ request('jenis') == $j->id_jenis_surat ? 'selected' : '' }}>
                    {{ $j->nama_jenis }} ({{ $j->kode_jenis }})
                </option>
            @endforeach
        </select>
        <select name="status" style="flex:1;min-width:150px">
            <option value="">Semua Status</option>
            <option value="draft" {{ request('status') == 'draft' ? 'selected' : '' }}>Draft</option>
            <option value="menunggu_acc" {{ request('status') == 'menunggu_acc' ? 'selected' : '' }}>Menunggu ACC</option>
            <option value="revisi" {{ request('status') == 'revisi' ? 'selected' : '' }}>Revisi Diperlukan</option>
            <option value="disetujui" {{ request('status') == 'disetujui' ? 'selected' : '' }}>Disetujui &amp; Bernomor</option>
            <option value="diarsipkan" {{ request('status') == 'diarsipkan' ? 'selected' : '' }}>Diarsipkan</option>
        </select>
        <button type="submit" class="btn btn-secondary">Filter</button>
        @if(request('q') || request('status') || request('jenis'))
            <a href="{{ route('surat-keluar.index') }}" class="btn btn-secondary">Reset</a>
        @endif
    </form>

    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th width="40">No</th>
                    <th>Nomor Surat Resmi</th>
                    <th>Jenis &amp; Kategori</th>
                    <th>Tujuan</th>
                    <th>Perihal</th>
                    <th>Sifat</th>
                    <th>Status</th>
                    <th width="160">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($suratKeluar as $sk)
                    <tr data-href="{{ route('surat-keluar.show', $sk->id_surat_keluar) }}" title="Klik untuk membuka detail surat keluar">
                        <td>{{ $loop->iteration + ($suratKeluar->currentPage() - 1) * $suratKeluar->perPage() }}</td>
                        <td>
                            @if($sk->nomorSurat && $sk->nomorSurat->nomor_surat)
                                <b class="text-brand">{{ $sk->nomorSurat->nomor_surat }}</b>
                            @else
                                <span class="text-muted text-xs" style="font-style:italic">(Belum digenerate - ACC)</span>
                            @endif
                            <br><small class="text-muted">{{ \App\Services\ArsitaService::tglIndo($sk->tanggal_draft ?? $sk->created_at) }}</small>
                        </td>
                        <td>
                            <b>{{ $sk->jenisSurat->nama_jenis ?? '-' }}</b><br>
                            <small class="text-muted">{{ $sk->kategori->nama_kategori ?? 'Umum' }}</small>
                        </td>
                        <td>{{ $sk->tujuan ?: '-' }}</td>
                        <td>
                            <b>{{ $sk->perihal }}</b><br>
                            <small class="text-muted">Pembuat: {{ $sk->pembuat->nama ?? $sk->pembuat->name ?? '-' }}</small>
                        </td>
                        <td>{!! \App\Services\ArsitaService::badgeStatus($sk->sifat ?? 'biasa') !!}</td>
                        <td>
                            @if($sk->status_surat === 'terkirim')
                                @if($sk->status_penerimaan === 'sudah_dibaca')
                                    <span class="badge" style="background: #dcfce7; color: #15803d; border: 1px solid #bbf7d0;" title="Dibaca {{ $sk->diterima_pada?->format('d/m/Y H:i') }}">
                                        <i class="bi bi-check2-all"></i> Dibaca Penerima
                                    </span>
                                @else
                                    <span class="badge" style="background: #e0e7ff; color: #4338ca; border: 1px solid #c7d2fe;" title="Surat telah masuk ke unit tujuan">
                                        <i class="bi bi-check2"></i> Terkirim
                                    </span>
                                @endif
                            @else
                                {!! \App\Services\ArsitaService::badgeStatus($sk->status_surat) !!}
                            @endif
                        </td>
                        <td>
                            <div class="d-flex gap-2 flex-wrap">
                                <a href="{{ route('surat-keluar.show', $sk->id_surat_keluar) }}" class="btn btn-secondary btn-sm">Detail</a>
                                @if($sk->sudahDiAcc())
                                    <button type="button" onclick="bukaModalCetakTtdIndex('{{ route('surat-keluar.cetak', $sk->id_surat_keluar) }}')" class="btn btn-secondary btn-sm" title="Cetak Surat">
                                        <i class="bi bi-printer"></i>
                                    </button>
                                @else
                                    <button type="button" disabled class="btn btn-secondary btn-sm" style="opacity: 0.55; cursor: not-allowed;" title="Dapat dicetak setelah disetujui (ACC)">
                                        <i class="bi bi-lock-fill"></i>
                                    </button>
                                @endif
                                @if(in_array($sk->status_surat, ['draft', 'revisi']) && $sk->dibuat_oleh == $user->id_user && $role !== 'admin_rektorat')
                                    @if($sk->status_surat === 'draft' || ($sk->status_surat === 'revisi' && $sk->sudah_direvisi))
                                        <form action="{{ route('surat-keluar.ajukan', $sk->id_surat_keluar) }}" method="POST" style="display: inline;">
                                            @csrf
                                            <button type="submit" class="btn btn-warning btn-sm" style="background: #d97706; color: #fff; border: none;" title="{{ $sk->status_surat === 'revisi' ? 'Ajukan Kembali ke Pimpinan' : 'Ajukan ACC ke Pimpinan' }}"
                                                data-confirm="Ajukan draft surat keluar ini ke pimpinan untuk proses persetujuan (ACC)? Setelah diajukan, draf akan diperiksa sebelum nomor resmi terbit."
                                                data-confirm-title="Ajukan Persetujuan (ACC)"
                                                data-confirm-type="info"
                                                data-confirm-btn="Ya, Ajukan Surat"
                                                data-confirm-class="btn-primary">
                                                <i class="bi bi-send"></i> {{ $sk->status_surat === 'revisi' ? 'Ajukan Lagi' : 'Ajukan' }}
                                            </button>
                                        </form>
                                    @elseif($sk->status_surat === 'revisi' && !$sk->sudah_direvisi)
                                        <button type="button" class="btn btn-secondary btn-sm" style="background: #94a3b8; color: #fff; border: none; cursor: not-allowed;" title="Wajib diedit terlebih dahulu sebelum diajukan kembali"
                                            onclick="arsitaToast ? arsitaToast('warning', 'Perbaiki/edit draft surat ini terlebih dahulu sebelum diajukan kembali.') : alert('Perbaiki draft surat terlebih dahulu.');">
                                            <i class="bi bi-lock-fill"></i> Ajukan
                                        </button>
                                    @endif
                                    <a href="{{ route('surat-keluar.edit', $sk->id_surat_keluar) }}" class="btn btn-primary btn-sm">Edit</a>
                                @endif
                                @if(in_array($sk->status_surat, ['disetujui', 'terkirim', 'sudah_dibaca']))
                                    <form action="{{ route('surat-keluar.arsipkan', $sk->id_surat_keluar) }}" method="POST" style="display: inline;">
                                        @csrf
                                        <button type="submit" class="btn btn-secondary btn-sm" style="color: #475569;"
                                            data-confirm="Arsipkan surat keluar ini? Surat yang diarsipkan akan dipindahkan ke menu Pusat Arsip."
                                            data-confirm-title="Arsipkan Surat Keluar"
                                            data-confirm-type="info"
                                            data-confirm-btn="Ya, Arsipkan"
                                            title="Pindahkan ke Pusat Arsip">
                                            <i class="bi bi-archive"></i> Arsipkan
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted" style="padding:32px">
                            Tidak ada surat keluar yang sesuai kriteria pencarian.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($suratKeluar->hasPages())
        <div style="margin-top: 20px; display: flex; justify-content: center;">
            {{ $suratKeluar->links() }}
        </div>
    @endif
</div>

{{-- Modal Dialog Pilihan Jenis Tanda Tangan Cetak --}}
<div id="modal-pilihan-ttd-index" class="arsita-modal-overlay" style="pointer-events: none;">
    <div class="arsita-modal-card" style="max-width: 480px; text-align: left; padding: 24px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; padding-bottom: 12px; border-bottom: 1px solid #e2e8f0;">
            <div style="font-size: 16px; font-weight: 700; color: #0f172a; display: flex; align-items: center; gap: 8px;">
                <i class="bi bi-printer-fill" style="color: #7c3aed;"></i> Pilihan Tanda Tangan Cetak
            </div>
            <button type="button" onclick="tutupModalCetakTtdIndex()" style="background: none; border: none; font-size: 20px; color: #94a3b8; cursor: pointer; padding: 0; line-height: 1;">&times;</button>
        </div>

        <p style="font-size: 13px; color: #64748b; margin: 0 0 16px 0;">
            Pilih bagaimana tanda tangan pimpinan ditampilkan pada lembar cetak / file PDF:
        </p>

        <div style="display: flex; flex-direction: column; gap: 10px; margin-bottom: 20px;">
            <label style="display: flex; align-items: flex-start; gap: 12px; padding: 12px 14px; border: 1.5px solid #3b82f6; background: #eff6ff; border-radius: 10px; cursor: pointer;" id="label-opsi-tempel-idx">
                <input type="radio" name="pilihan_ttd_mode_idx" value="tempel" checked onchange="updateOpsiTtdStyleIndex()" style="margin-top: 3px; accent-color: #2563eb;">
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

            <label style="display: flex; align-items: flex-start; gap: 12px; padding: 12px 14px; border: 1.5px solid #e2e8f0; background: #ffffff; border-radius: 10px; cursor: pointer;" id="label-opsi-basah-idx">
                <input type="radio" name="pilihan_ttd_mode_idx" value="basah" onchange="updateOpsiTtdStyleIndex()" style="margin-top: 3px; accent-color: #059669;">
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
            <button type="button" onclick="tutupModalCetakTtdIndex()" style="padding: 8px 16px; background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 13px; font-weight: 600; cursor: pointer;">
                Batal
            </button>
            <button type="button" onclick="eksekusiCetakTtdIndex()" style="padding: 8px 20px; background: #7c3aed; color: #fff; border: none; border-radius: 8px; font-size: 13px; font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; gap: 6px;">
                <i class="bi bi-printer"></i> Buka Cetak / PDF
            </button>
        </div>
    </div>
</div>

<script>
    var urlTargetCetakIndex = '';

    function bukaModalCetakTtdIndex(url) {
        urlTargetCetakIndex = url;
        var modal = document.getElementById('modal-pilihan-ttd-index');
        if (modal) {
            modal.style.pointerEvents = 'all';
            modal.classList.add('modal-visible');
        }
    }

    function tutupModalCetakTtdIndex() {
        var modal = document.getElementById('modal-pilihan-ttd-index');
        if (modal) {
            modal.classList.remove('modal-visible');
            modal.style.pointerEvents = 'none';
        }
    }

    function updateOpsiTtdStyleIndex() {
        var mode = document.querySelector('input[name="pilihan_ttd_mode_idx"]:checked').value;
        var labelTempel = document.getElementById('label-opsi-tempel-idx');
        var labelBasah = document.getElementById('label-opsi-basah-idx');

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

    function eksekusiCetakTtdIndex() {
        var mode = document.querySelector('input[name="pilihan_ttd_mode_idx"]:checked').value;
        var urlFinal = urlTargetCetakIndex + (urlTargetCetakIndex.indexOf('?') >= 0 ? '&' : '?') + 'ttd=' + mode;
        window.open(urlFinal, '_blank');
        tutupModalCetakTtdIndex();
    }

    document.addEventListener('DOMContentLoaded', function () {
        var modal = document.getElementById('modal-pilihan-ttd-index');
        if (modal) {
            modal.addEventListener('click', function (e) {
                if (e.target === modal) {
                    tutupModalCetakTtdIndex();
                }
            });
        }
    });
</script>
@endsection
