@extends('layouts.app')
@section('title', 'Daftar Surat Masuk')

@section('content')
@php
    $user = Auth::user();
    $role = $user->role ? $user->role->nama_role : '';
    $unit_nama = $user->unit ? $user->unit->nama_unit : '';
@endphp

<div class="card">
    <div class="card-header">
        <div>
            <div class="card-title">Data Surat Masuk {{ $unit_nama }}</div>
            <div class="card-subtitle">Kelola dan catat seluruh surat dinas yang diterima unit</div>
        </div>
        @if(in_array($role, ['admin_rektorat', 'staff_tu', 'admin_unit']))
            <a href="{{ route('surat-masuk.create') }}" class="btn btn-primary">
                <i class="bi bi-file-earmark-plus"></i> Catat Surat Masuk
            </a>
        @endif
    </div>

    <!-- Form Filter Identik Arsita Asli -->
    <form method="GET" action="{{ route('surat-masuk.index') }}" class="d-flex gap-3 flex-wrap mb-4">
        <input type="text" name="q" placeholder="Cari nomor, pengirim, atau perihal..." value="{{ request('q') }}" class="flex-1" style="min-width:200px">
        
        <select name="kategori" style="flex:1;min-width:150px">
            <option value="">Semua Kategori</option>
            @foreach($kategoriList as $k)
                <option value="{{ $k->id_kategori }}" {{ (request('kategori') == $k->id_kategori || request('kategori_id') == $k->id_kategori) ? 'selected' : '' }}>
                    {{ $k->nama_kategori }}
                </option>
            @endforeach
        </select>

        <select name="status" style="flex:1;min-width:150px">
            <option value="">Semua Status</option>
            <option value="belum_ditinjau" {{ (request('status') == 'belum_ditinjau' || request('status_arsip') == 'belum_ditinjau') ? 'selected' : '' }}>Belum Ditinjau</option>
            <option value="ditinjau" {{ (request('status') == 'ditinjau' || request('status_arsip') == 'ditinjau') ? 'selected' : '' }}>Ditinjau</option>
            <option value="didisposisikan" {{ (request('status') == 'didisposisikan' || request('status_arsip') == 'didisposisikan') ? 'selected' : '' }}>Didisposisikan</option>
            <option value="diarsipkan" {{ (request('status') == 'diarsipkan' || request('status_arsip') == 'diarsipkan') ? 'selected' : '' }}>Diarsipkan</option>
        </select>

        <button type="submit" class="btn btn-secondary">Filter</button>
        @if(request('q') || request('kategori') || request('kategori_id') || request('status') || request('status_arsip'))
            <a href="{{ route('surat-masuk.index') }}" class="btn btn-secondary">Reset</a>
        @endif
    </form>

    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th width="40">No</th>
                    <th>No. Surat Asal</th>
                    <th>Tgl Terima</th>
                    <th>Pengirim / Asal</th>
                    <th>Perihal</th>
                    <th>Kategori</th>
                    <th>Status</th>
                    <th width="160">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($suratMasuk as $sm)
                    <tr>
                        <td>{{ $loop->iteration + ($suratMasuk->currentPage() - 1) * $suratMasuk->perPage() }}</td>
                        <td>
                            <b>{{ $sm->no_surat_asal ?: '-' }}</b>
                            @if($sm->asal_disposisi_id)
                                <br><span class="badge badge-purple">Disposisi Atasan</span>
                            @endif
                        </td>
                        <td>{{ \App\Services\ArsitaService::tglIndo($sm->tanggal_terima) }}</td>
                        <td>{{ $sm->asal_surat ?: '-' }}</td>
                        <td>
                            <b>{{ $sm->perihal }}</b>
                        </td>
                        <td>{{ $sm->kategori->nama_kategori ?? 'Umum' }}</td>
                        <td>
                            {!! \App\Services\ArsitaService::badgeStatus($sm->status_arsip) !!}
                            @if($sm->dibaca_pada)
                                <br><small style="color: #059669; font-size: 11px; font-weight: 600;"><i class="bi bi-eye"></i> Sudah Dibaca</small>
                            @else
                                <br><small style="color: #64748b; font-size: 11px; font-style: italic;"><i class="bi bi-eye-slash"></i> Belum Dibaca</small>
                            @endif
                        </td>
                        <td>
                            <div class="d-flex gap-2">
                                <a href="{{ route('surat-masuk.show', $sm->id_surat_masuk) }}" class="btn btn-secondary btn-sm" title="Lihat Detail">
                                    Detail
                                </a>
                                @if($sm->canBeEditedBy(Auth::user()) && $sm->status_arsip !== 'diarsipkan')
                                    <a href="{{ route('surat-masuk.edit', $sm->id_surat_masuk) }}" class="btn btn-secondary btn-sm" title="Edit Surat">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <form action="{{ route('surat-masuk.destroy', $sm->id_surat_masuk) }}" method="POST" style="display:inline;" onsubmit="return confirm('Surat masuk ini akan dihapus secara permanen?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-secondary btn-sm" style="color: var(--danger);" title="Hapus Surat">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                @endif
                                @if(in_array($role, ['pimpinan', 'staff_tu', 'admin_rektorat', 'admin_unit']) && $sm->status_arsip !== 'diarsipkan')
                                    @if($role === 'staff_tu')
                                        @if($sm->sudah_diteruskan_ke_pimpinan)
                                            <span class="badge" style="background: #e0f2fe; color: #0284c7; font-size: 11px; padding: 5px 8px; border-radius: 6px; display: inline-flex; align-items: center; gap: 4px;" title="Surat sudah diteruskan ke pimpinan">
                                                <i class="bi bi-check-circle-fill"></i> Diteruskan
                                            </span>
                                        @elseif($sm->dibaca_pada)
                                            @if(isset($pimpinanUnit) && $pimpinanUnit->count() > 1)
                                                <a href="{{ route('surat-masuk.show', $sm->id_surat_masuk) }}" class="btn btn-primary btn-sm" title="Buka detail untuk memilih pimpinan tujuan teruskan">
                                                    <i class="bi bi-send"></i> Teruskan
                                                </a>
                                            @else
                                                <form action="{{ route('surat-masuk.teruskan-pimpinan', $sm->id_surat_masuk) }}" method="POST" style="display:inline;">
                                                    @csrf
                                                    <button type="submit" class="btn btn-primary btn-sm"
                                                        data-confirm="Teruskan surat masuk '{{ Str::limit($sm->perihal, 35) }}' langsung ke Pimpinan?"
                                                        data-confirm-title="Teruskan ke Pimpinan"
                                                        data-confirm-type="info"
                                                        data-confirm-btn="Ya, Teruskan"
                                                        title="Teruskan langsung ke pimpinan unit">
                                                        <i class="bi bi-send"></i> Teruskan
                                                    </button>
                                                </form>
                                            @endif
                                        @else
                                            <a href="{{ route('surat-masuk.show', $sm->id_surat_masuk) }}" class="btn btn-secondary btn-sm" style="color: #64748b; border-style: dashed;" title="Buka dan baca surat terlebih dahulu sebelum meneruskannya">
                                                <i class="bi bi-eye"></i> Baca Dulu
                                            </a>
                                        @endif
                                    @else
                                        @php
                                            $isProdiMenerimaDisposisi = $sm->asal_disposisi_id && Auth::user()->unit?->level === 'prodi';
                                            $sudahPernahDisposisi = $sm->disposisi->where('dari_user_id', Auth::id())->isNotEmpty() || $sm->status_arsip === 'didisposisikan';
                                            $disposisiKeluar = $sm->disposisi->flatMap->tujuan;
                                            $adaDisposisiKeluar = $disposisiKeluar->isNotEmpty();
                                            $semuaDisposisiKeluarSelesai = $adaDisposisiKeluar && $disposisiKeluar->every(fn($t) => in_array($t->status, ['selesai', 'diarsipkan']));
                                            $asalDisposisiTujuan = $sm->asal_disposisi_id ? \App\Models\DisposisiTujuan::find($sm->asal_disposisi_id) : null;
                                            $asalDisposisiSelesai = $asalDisposisiTujuan ? in_array($asalDisposisiTujuan->status, ['selesai', 'diarsipkan']) : true;

                                            $bisaDiarsipkan = false;
                                            if ($adaDisposisiKeluar) {
                                                $bisaDiarsipkan = $semuaDisposisiKeluarSelesai;
                                            } elseif ($sm->asal_disposisi_id) {
                                                $bisaDiarsipkan = $asalDisposisiSelesai;
                                            } else {
                                                $bisaDiarsipkan = true;
                                            }
                                        @endphp
                                        @if($sudahPernahDisposisi || $isProdiMenerimaDisposisi)
                                            @if($bisaDiarsipkan)
                                                <form action="{{ route('surat-masuk.arsipkan', $sm->id_surat_masuk) }}" method="POST" style="display:inline;">
                                                    @csrf
                                                    <button type="submit" class="btn btn-secondary btn-sm" style="color: #475569;"
                                                        data-confirm="Arsipkan surat masuk ini? Surat akan dipindahkan ke menu Pusat Arsip."
                                                        data-confirm-title="Arsipkan Surat Masuk"
                                                        data-confirm-type="info"
                                                        data-confirm-btn="Ya, Arsipkan"
                                                        title="Arsipkan surat masuk ini karena telah selesai ditindaklanjuti">
                                                        <i class="bi bi-archive"></i> Arsipkan
                                                    </button>
                                                </form>
                                            @else
                                                <span class="badge" style="background: #fef3c7; color: #92400e; font-size: 11px; padding: 5px 8px; border-radius: 6px; display: inline-flex; align-items: center; gap: 4px;" title="Disposisi sedang ditindaklanjuti oleh penerima, belum bisa diarsipkan">
                                                    <i class="bi bi-hourglass-split"></i> Diproses
                                                </span>
                                            @endif
                                        @elseif($sm->dibaca_pada)
                                            <a href="{{ route('disposisi.create', $sm->id_surat_masuk) }}" class="btn btn-primary btn-sm" title="Buat Lembar Disposisi">
                                                Disposisi
                                            </a>
                                        @else
                                            <a href="{{ route('surat-masuk.show', $sm->id_surat_masuk) }}" class="btn btn-secondary btn-sm" style="color: #64748b; border-style: dashed;" title="Buka dan baca surat terlebih dahulu sebelum mendisposisikan">
                                                <i class="bi bi-eye"></i> Baca Dulu
                                            </a>
                                        @endif
                                    @endif
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted" style="padding:32px">
                            Tidak ada surat masuk yang cocok dengan kriteria pencarian.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($suratMasuk->hasPages())
        <div style="margin-top: 20px; display: flex; justify-content: center;">
            {{ $suratMasuk->links() }}
        </div>
    @endif
</div>
@endsection
