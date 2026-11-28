@extends('layouts.app')
@section('title', 'Pusat Arsip Surat Digital Terpadu')

@section('content')
<div class="card">
    <div class="card-header" style="align-items: flex-start; flex-wrap: wrap; gap: 16px;">
        <div>
            <div class="card-title">Pusat Arsip Surat Digital Terpadu</div>
            <div class="card-subtitle">
                Telusuri seluruh riwayat arsip naskah dinas masuk dan keluar secara cepat dan akurat
            </div>
        </div>

        <!-- Tab Skat Pemisah Tipe Surat -->
        <div style="display: inline-flex; background: #f1f5f9; padding: 4px; border-radius: 10px; gap: 4px; border: 1px solid #e2e8f0; flex-wrap: wrap;">
            <a href="{{ route('arsip.index', array_merge(request()->except('tipe'), ['tipe' => 'semua'])) }}" 
               style="padding: 7px 16px; border-radius: 7px; font-size: 13px; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; transition: all 0.2s; {{ $tipe === 'semua' ? 'background: #ffffff; color: var(--color-primary); box-shadow: 0 1px 3px rgba(0,0,0,0.08);' : 'color: #64748b;' }}">
                <i class="bi bi-collection-fill"></i> Semua Arsip
            </a>
            <a href="{{ route('arsip.index', array_merge(request()->except('tipe'), ['tipe' => 'masuk'])) }}" 
               style="padding: 7px 16px; border-radius: 7px; font-size: 13px; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; transition: all 0.2s; {{ $tipe === 'masuk' ? 'background: #2563eb; color: #ffffff; box-shadow: 0 1px 3px rgba(37,99,235,0.3);' : 'color: #64748b;' }}">
                <i class="bi bi-inbox-fill"></i> Surat Masuk
            </a>
            <a href="{{ route('arsip.index', array_merge(request()->except('tipe'), ['tipe' => 'keluar'])) }}" 
               style="padding: 7px 16px; border-radius: 7px; font-size: 13px; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; transition: all 0.2s; {{ $tipe === 'keluar' ? 'background: #10b981; color: #ffffff; box-shadow: 0 1px 3px rgba(16,185,129,0.3);' : 'color: #64748b;' }}">
                <i class="bi bi-send-fill"></i> Surat Keluar
            </a>
            <a href="{{ route('arsip.index', array_merge(request()->except('tipe'), ['tipe' => 'disposisi'])) }}" 
               style="padding: 7px 16px; border-radius: 7px; font-size: 13px; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; transition: all 0.2s; {{ $tipe === 'disposisi' ? 'background: #7c3aed; color: #ffffff; box-shadow: 0 1px 3px rgba(124,58,237,0.3);' : 'color: #64748b;' }}">
                <i class="bi bi-arrow-left-right"></i> Disposisi
            </a>
        </div>
    </div>

    <!-- Filter Pencarian Lengkap (Responsive Grid Tanpa Overflow) -->
    <form method="GET" action="{{ route('arsip.index') }}" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 12px; margin-bottom: 24px;">
        <input type="hidden" name="tipe" value="{{ $tipe }}">

        <div class="form-group" style="margin-bottom: 0;">
            <label style="font-size: 12px; font-weight: 600; margin-bottom: 6px; display: block; color: var(--text-dark);">Kata Kunci Pencarian</label>
            <input type="text" name="q" placeholder="Nomor, perihal, pihak..." value="{{ $q }}">
        </div>

        <div class="form-group" style="margin-bottom: 0;">
            <label style="font-size: 12px; font-weight: 600; margin-bottom: 6px; display: block; color: var(--text-dark);">Kategori Bidang</label>
            <select name="kategori">
                <option value="">Semua Kategori</option>
                @foreach($kategoriList as $k)
                    <option value="{{ $k->id_kategori }}" {{ $kategori_id == $k->id_kategori ? 'selected' : '' }}>
                        {{ $k->nama_kategori }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="form-group" style="margin-bottom: 0;">
            <label style="font-size: 12px; font-weight: 600; margin-bottom: 6px; display: block; color: var(--text-dark);">Rentang Tanggal Mulai</label>
            <input type="date" name="tgl_mulai" value="{{ $tgl_mulai }}">
        </div>

        <div class="form-group" style="margin-bottom: 0;">
            <label style="font-size: 12px; font-weight: 600; margin-bottom: 6px; display: block; color: var(--text-dark);">Rentang Tanggal Sampai</label>
            <input type="date" name="tgl_selesai" value="{{ $tgl_selesai }}">
        </div>

        <div style="display: flex; align-items: flex-end; gap: 8px;">
            <button type="submit" class="btn btn-primary" style="flex: 1;"><i class="bi bi-search"></i> Cari</button>
            <a href="{{ route('arsip.index', ['tipe' => $tipe]) }}" class="btn btn-secondary">Reset</a>
        </div>
    </form>

    <!-- Bulk Delete Form (hanya untuk disposisi) -->
    @php $adaDisposisi = collect($results)->where('tipe_surat', 'disposisi')->count() > 0; @endphp
    @if($adaDisposisi)
    <form id="formBulkHapus" action="{{ route('arsip.disposisi.hapus-bulk') }}" method="POST" style="margin-bottom: 12px;">
        @csrf
        @method('DELETE')
        <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
            <label style="display: flex; align-items: center; gap: 6px; font-size: 13px; font-weight: 600; cursor: pointer; color: var(--text-dark);">
                <input type="checkbox" id="checkAllArsip" style="width: 15px; height: 15px; cursor: pointer;">
                Pilih Semua Disposisi
            </label>
            <button type="button" id="btnBulkHapus"
                class="btn btn-sm"
                style="padding: 5px 14px; font-size: 12.5px; background: #fee2e2; color: #b91c1c; border: 1px solid #fca5a5; display: none;"
                data-confirm="Surat disposisi yang dipilih akan dihapus permanen dari arsip Anda. Lanjutkan?"
                data-confirm-title="Hapus Arsip Terpilih"
                data-confirm-type="danger"
                data-confirm-btn="Ya, Hapus Permanen">
                <i class="bi bi-trash3-fill"></i> Hapus Terpilih (<span id="jumlahPilih">0</span>)
            </button>
        </div>
    </form>
    @endif

    <!-- Tabel Arsip Terpadu Dikelompokkan Per Tahun & Bulan -->
    <div style="width: 100%; display: flex; flex-direction: column; gap: 12px;">
        @forelse($groupedResults as $yearIdx => $yearGroup)
            <details {{ ($hasFilter || $yearIdx === 0) ? 'open' : '' }} style="border: 1px solid #e2e8f0; border-radius: 10px; background: #ffffff; overflow: hidden;">
                <summary style="padding: 12px 16px; background: #f8fafc; cursor: pointer; font-weight: 700; font-size: 14px; color: #0f172a; display: flex; align-items: center; justify-content: space-between; user-select: none; border-bottom: 1px solid #e2e8f0;">
                    <span style="display: inline-flex; align-items: center; gap: 8px;">
                        <i class="bi bi-calendar-event" style="color: #2563eb;"></i>
                        {{ $yearGroup['label'] }} ({{ $yearGroup['count'] }} surat)
                    </span>
                </summary>
                <div style="padding: 12px; display: flex; flex-direction: column; gap: 10px;">
                    @foreach($yearGroup['months'] as $monthIdx => $monthGroup)
                        @if($yearGroup['is_tanpa_tanggal'])
                            <div style="overflow-x: auto;">
                                <table style="width: 100%; table-layout: fixed; border-collapse: collapse;">
                                    <thead>
                                        <tr>
                                            @if($adaDisposisi)
                                            <th style="width: 36px; text-align: center;"></th>
                                            @endif
                                            <th style="width: 42px; text-align: center;">No</th>
                                            <th style="width: 95px;">Tipe</th>
                                            <th style="width: 22%;">Nomor & Tanggal</th>
                                            <th>Perihal & Pihak Terkait</th>
                                            <th style="width: 14%;">Kategori</th>
                                            <th style="width: 130px;">Status</th>
                                            <th style="width: {{ $adaDisposisi ? '160px' : '130px' }}; text-align: center;">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($monthGroup['items'] as $index => $r)
                                            @php
                                                if ($r['tipe_surat'] === 'masuk') {
                                                    $targetUrl = route('surat-masuk.show', $r['id_ref']);
                                                } elseif ($r['tipe_surat'] === 'keluar') {
                                                    $targetUrl = route('surat-keluar.show', $r['id_ref']);
                                                } else {
                                                    if (($r['asal_arsip'] ?? '') === 'disposisi_keluar') {
                                                        $targetUrl = route('disposisi.riwayat');
                                                    } else {
                                                        $targetUrl = route('disposisi.show', $r['id_ref']);
                                                    }
                                                }
                                            @endphp
                                            <tr data-href="{{ $targetUrl }}" title="Klik untuk membuka detail">
                                                @if($adaDisposisi)
                                                <td style="text-align: center;">
                                                    @if($r['tipe_surat'] === 'disposisi' && isset($r['id_arsip']))
                                                        <input type="checkbox" name="ids[]" value="{{ $r['id_arsip'] }}" class="checkbox-arsip-disposisi" form="formBulkHapus" style="width: 15px; height: 15px; cursor: pointer;">
                                                    @endif
                                                </td>
                                                @endif
                                                <td style="text-align: center; color: var(--text-light); font-weight: 600;">{{ $index + 1 }}</td>
                                                <td>
                                                    @if($r['tipe_surat'] === 'masuk')
                                                        <span style="background: #dbeafe; color: #1e40af; font-size: 10.5px; font-weight: 700; padding: 3px 8px; border-radius: 4px; display: inline-flex; align-items: center; gap: 4px;"><i class="bi bi-inbox-fill"></i> MASUK</span>
                                                    @elseif($r['tipe_surat'] === 'keluar')
                                                        <span style="background: #dcfce7; color: #15803d; font-size: 10.5px; font-weight: 700; padding: 3px 8px; border-radius: 4px; display: inline-flex; align-items: center; gap: 4px;"><i class="bi bi-send-fill"></i> KELUAR</span>
                                                    @else
                                                        <span style="background: #ede9fe; color: #6d28d9; font-size: 10.5px; font-weight: 700; padding: 3px 8px; border-radius: 4px; display: inline-flex; align-items: center; gap: 4px;"><i class="bi bi-arrow-left-right"></i> {{ ($r['asal_arsip'] ?? '') === 'disposisi_keluar' ? 'DISPOSISI KELUAR' : 'DISPOSISI MASUK' }}</span>
                                                    @endif
                                                </td>
                                                <td style="word-break: break-word;">
                                                    <a href="{{ $targetUrl }}" style="color: #2563eb; text-decoration: none; font-weight: 700; display: block; line-height: 1.35; margin-bottom: 2px;">{{ $r['nomor_tampil'] }}</a>
                                                    <small style="color: var(--text-light); font-size: 11.5px; display: flex; align-items: center; gap: 4px;"><i class="bi bi-calendar3"></i> {{ \App\Services\ArsitaService::tglIndo($r['tanggal_dokumen']) }}</small>
                                                </td>
                                                <td style="word-break: break-word;">
                                                    <a href="{{ $targetUrl }}" style="color: var(--text-dark); text-decoration: none; font-weight: 600; display: block; line-height: 1.35; margin-bottom: 3px;">{{ $r['perihal'] }}</a>
                                                    <div style="font-size: 12px; color: var(--text-medium); display: flex; align-items: center; gap: 5px;"><i class="bi {{ $r['tipe_surat'] === 'masuk' ? 'bi-geo-alt' : 'bi-send' }}" style="font-size: 11px; color: var(--text-light);"></i><span>{{ $r['pihak_terkait'] ?: '-' }}</span></div>
                                                </td>
                                                <td style="word-break: break-word; font-size: 12.5px; color: var(--text-medium);">{{ $r['nama_kategori'] ?: 'Umum' }}@if(isset($r['asal_arsip']))<br><small class="text-muted" style="font-size: 11px;">(Asal: {{ $r['asal_arsip'] === 'disposisi_keluar' ? 'Disposisi Keluar' : 'Disposisi Masuk' }})</small>@endif</td>
                                                <td>{!! \App\Services\ArsitaService::badgeStatus($r['status_tampil']) !!}</td>
                                                <td style="text-align: center;">
                                                    <div style="display: flex; gap: 4px; justify-content: center; align-items: center; flex-wrap: wrap;" onclick="event.stopPropagation();">
                                                        <a href="{{ $targetUrl }}" class="btn btn-secondary btn-sm" style="padding: 4px 8px; font-size: 11.5px;" title="Buka Detail"><i class="bi bi-eye"></i> Buka</a>
                                                        @if($r['tipe_surat'] === 'disposisi' && !Auth::user()->isAdminRektorat())
                                                            <form action="{{ route('disposisi.kembalikan-arsip', $r['id_ref']) }}" method="POST" style="display: inline;">@csrf<input type="hidden" name="asal_arsip" value="{{ $r['asal_arsip'] ?? '' }}"><button type="submit" class="btn btn-secondary btn-sm" style="padding: 4px 8px; font-size: 11.5px; color: #b45309; background: #fffbeb; border-color: #fde68a;" data-confirm="Kembalikan surat disposisi ini dari Arsip ke lokasi asalnya ({{ ($r['asal_arsip'] ?? '') === 'disposisi_keluar' ? 'Disposisi Keluar' : 'Disposisi Masuk' }})?" data-confirm-title="Kembalikan dari Arsip" data-confirm-type="warning" data-confirm-btn="Ya, Kembalikan" title="Kembalikan dari Arsip"><i class="bi bi-arrow-counterclockwise"></i> Pulihkan</button></form>
                                                            @if(isset($r['id_arsip']))
                                                            <form action="{{ route('arsip.disposisi.hapus', $r['id_arsip']) }}" method="POST" style="display: inline;">@csrf @method('DELETE')<button type="submit" class="btn btn-sm" style="padding: 4px 8px; font-size: 11.5px; color: #b91c1c; background: #fee2e2; border: 1px solid #fca5a5;" data-confirm="Surat disposisi ini akan dihapus permanen dari arsip Anda. Tindakan ini tidak dapat dibatalkan. Lanjutkan?" data-confirm-title="Hapus dari Arsip" data-confirm-type="danger" data-confirm-btn="Ya, Hapus Permanen" title="Hapus dari Arsip"><i class="bi bi-trash3-fill"></i> Hapus</button></form>
                                                            @endif
                                                        @endif
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <details {{ ($hasFilter || ($yearIdx === 0 && $monthIdx === 0)) ? 'open' : '' }} style="border: 1px solid #e2e8f0; border-radius: 8px; background: #ffffff; overflow: hidden;">
                                <summary style="padding: 10px 14px; background: #f1f5f9; cursor: pointer; font-weight: 600; font-size: 13px; color: #1e293b; display: flex; align-items: center; justify-content: space-between; user-select: none;">
                                    <span>{{ $monthGroup['label'] }} ({{ $monthGroup['count'] }} surat)</span>
                                </summary>
                                <div style="overflow-x: auto;">
                                    <table style="width: 100%; table-layout: fixed; border-collapse: collapse;">
                                        <thead>
                                            <tr>
                                                @if($adaDisposisi)
                                                <th style="width: 36px; text-align: center;"></th>
                                                @endif
                                                <th style="width: 42px; text-align: center;">No</th>
                                                <th style="width: 95px;">Tipe</th>
                                                <th style="width: 22%;">Nomor & Tanggal</th>
                                                <th>Perihal & Pihak Terkait</th>
                                                <th style="width: 14%;">Kategori</th>
                                                <th style="width: 130px;">Status</th>
                                                <th style="width: {{ $adaDisposisi ? '160px' : '130px' }}; text-align: center;">Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($monthGroup['items'] as $index => $r)
                                                @php
                                                    if ($r['tipe_surat'] === 'masuk') {
                                                        $targetUrl = route('surat-masuk.show', $r['id_ref']);
                                                    } elseif ($r['tipe_surat'] === 'keluar') {
                                                        $targetUrl = route('surat-keluar.show', $r['id_ref']);
                                                    } else {
                                                        if (($r['asal_arsip'] ?? '') === 'disposisi_keluar') {
                                                            $targetUrl = route('disposisi.riwayat');
                                                        } else {
                                                            $targetUrl = route('disposisi.show', $r['id_ref']);
                                                        }
                                                    }
                                                @endphp
                                                <tr data-href="{{ $targetUrl }}" title="Klik untuk membuka detail">
                                                    @if($adaDisposisi)
                                                    <td style="text-align: center;">
                                                        @if($r['tipe_surat'] === 'disposisi' && isset($r['id_arsip']))
                                                            <input type="checkbox" name="ids[]" value="{{ $r['id_arsip'] }}" class="checkbox-arsip-disposisi" form="formBulkHapus" style="width: 15px; height: 15px; cursor: pointer;">
                                                        @endif
                                                    </td>
                                                    @endif
                                                    <td style="text-align: center; color: var(--text-light); font-weight: 600;">{{ $index + 1 }}</td>
                                                    <td>
                                                        @if($r['tipe_surat'] === 'masuk')
                                                            <span style="background: #dbeafe; color: #1e40af; font-size: 10.5px; font-weight: 700; padding: 3px 8px; border-radius: 4px; display: inline-flex; align-items: center; gap: 4px;"><i class="bi bi-inbox-fill"></i> MASUK</span>
                                                        @elseif($r['tipe_surat'] === 'keluar')
                                                            <span style="background: #dcfce7; color: #15803d; font-size: 10.5px; font-weight: 700; padding: 3px 8px; border-radius: 4px; display: inline-flex; align-items: center; gap: 4px;"><i class="bi bi-send-fill"></i> KELUAR</span>
                                                        @else
                                                            <span style="background: #ede9fe; color: #6d28d9; font-size: 10.5px; font-weight: 700; padding: 3px 8px; border-radius: 4px; display: inline-flex; align-items: center; gap: 4px;"><i class="bi bi-arrow-left-right"></i> {{ ($r['asal_arsip'] ?? '') === 'disposisi_keluar' ? 'DISPOSISI KELUAR' : 'DISPOSISI MASUK' }}</span>
                                                        @endif
                                                    </td>
                                                    <td style="word-break: break-word;">
                                                        <a href="{{ $targetUrl }}" style="color: #2563eb; text-decoration: none; font-weight: 700; display: block; line-height: 1.35; margin-bottom: 2px;">{{ $r['nomor_tampil'] }}</a>
                                                        <small style="color: var(--text-light); font-size: 11.5px; display: flex; align-items: center; gap: 4px;"><i class="bi bi-calendar3"></i> {{ \App\Services\ArsitaService::tglIndo($r['tanggal_dokumen']) }}</small>
                                                    </td>
                                                    <td style="word-break: break-word;">
                                                        <a href="{{ $targetUrl }}" style="color: var(--text-dark); text-decoration: none; font-weight: 600; display: block; line-height: 1.35; margin-bottom: 3px;">{{ $r['perihal'] }}</a>
                                                        <div style="font-size: 12px; color: var(--text-medium); display: flex; align-items: center; gap: 5px;"><i class="bi {{ $r['tipe_surat'] === 'masuk' ? 'bi-geo-alt' : 'bi-send' }}" style="font-size: 11px; color: var(--text-light);"></i><span>{{ $r['pihak_terkait'] ?: '-' }}</span></div>
                                                    </td>
                                                    <td style="word-break: break-word; font-size: 12.5px; color: var(--text-medium);">{{ $r['nama_kategori'] ?: 'Umum' }}@if(isset($r['asal_arsip']))<br><small class="text-muted" style="font-size: 11px;">(Asal: {{ $r['asal_arsip'] === 'disposisi_keluar' ? 'Disposisi Keluar' : 'Disposisi Masuk' }})</small>@endif</td>
                                                    <td>{!! \App\Services\ArsitaService::badgeStatus($r['status_tampil']) !!}</td>
                                                    <td style="text-align: center;">
                                                        <div style="display: flex; gap: 4px; justify-content: center; align-items: center; flex-wrap: wrap;" onclick="event.stopPropagation();">
                                                            <a href="{{ $targetUrl }}" class="btn btn-secondary btn-sm" style="padding: 4px 8px; font-size: 11.5px;" title="Buka Detail"><i class="bi bi-eye"></i> Buka</a>
                                                            @if($r['tipe_surat'] === 'disposisi' && !Auth::user()->isAdminRektorat())
                                                                <form action="{{ route('disposisi.kembalikan-arsip', $r['id_ref']) }}" method="POST" style="display: inline;">@csrf<input type="hidden" name="asal_arsip" value="{{ $r['asal_arsip'] ?? '' }}"><button type="submit" class="btn btn-secondary btn-sm" style="padding: 4px 8px; font-size: 11.5px; color: #b45309; background: #fffbeb; border-color: #fde68a;" data-confirm="Kembalikan surat disposisi ini dari Arsip ke lokasi asalnya ({{ ($r['asal_arsip'] ?? '') === 'disposisi_keluar' ? 'Disposisi Keluar' : 'Disposisi Masuk' }})?" data-confirm-title="Kembalikan dari Arsip" data-confirm-type="warning" data-confirm-btn="Ya, Kembalikan" title="Kembalikan dari Arsip"><i class="bi bi-arrow-counterclockwise"></i> Pulihkan</button></form>
                                                                @if(isset($r['id_arsip']))
                                                                <form action="{{ route('arsip.disposisi.hapus', $r['id_arsip']) }}" method="POST" style="display: inline;">@csrf @method('DELETE')<button type="submit" class="btn btn-sm" style="padding: 4px 8px; font-size: 11.5px; color: #b91c1c; background: #fee2e2; border: 1px solid #fca5a5;" data-confirm="Surat disposisi ini akan dihapus permanen dari arsip Anda. Tindakan ini tidak dapat dibatalkan. Lanjutkan?" data-confirm-title="Hapus dari Arsip" data-confirm-type="danger" data-confirm-btn="Ya, Hapus Permanen" title="Hapus dari Arsip"><i class="bi bi-trash3-fill"></i> Hapus</button></form>
                                                                @endif
                                                            @endif
                                                        </div>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </details>
                        @endif
                    @endforeach
                </div>
            </details>
        @empty
            <div class="text-center text-muted" style="padding: 40px 16px; border: 1px solid #e2e8f0; border-radius: 10px;">
                <i class="bi bi-search" style="font-size: 32px; display: block; margin-bottom: 10px; color: var(--text-light);"></i>
                Tidak ditemukan arsip surat yang sesuai kriteria pencarian Anda.
            </div>
        @endforelse
    </div>
</div>

@push('scripts')
<script>
(function () {
    const checkAll = document.getElementById('checkAllArsip');
    const btnBulk = document.getElementById('btnBulkHapus');
    const jumlahEl = document.getElementById('jumlahPilih');

    function updateBulkBtn() {
        const checked = document.querySelectorAll('.checkbox-arsip-disposisi:checked');
        const count = checked.length;
        if (jumlahEl) { jumlahEl.textContent = count; }
        if (btnBulk) { btnBulk.style.display = count > 0 ? 'inline-flex' : 'none'; }
    }

    if (checkAll) {
        checkAll.addEventListener('change', function () {
            document.querySelectorAll('.checkbox-arsip-disposisi').forEach(function (cb) {
                cb.checked = checkAll.checked;
            });
            updateBulkBtn();
        });
    }

    document.querySelectorAll('.checkbox-arsip-disposisi').forEach(function (cb) {
        cb.addEventListener('change', function () {
            updateBulkBtn();
            const all = document.querySelectorAll('.checkbox-arsip-disposisi');
            const checked = document.querySelectorAll('.checkbox-arsip-disposisi:checked');
            if (checkAll) { checkAll.indeterminate = checked.length > 0 && checked.length < all.length; checkAll.checked = checked.length === all.length; }
        });
    });

    if (btnBulk) {
        btnBulk.addEventListener('click', function () {
            const checked = document.querySelectorAll('.checkbox-arsip-disposisi:checked');
            if (checked.length === 0) { return; }
            document.getElementById('formBulkHapus').submit();
        });
    }
})();
</script>
@endpush
@endsection
