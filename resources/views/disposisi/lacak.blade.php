@extends('layouts.app')
@section('title', 'Lacak Alur Disposisi')

@section('content')
<div style="max-width: 960px; margin: 0 auto;">
    <div style="margin-bottom: 18px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
        <div>
            <a href="{{ url()->previous() ?: route('disposisi.index') }}" style="color: #64748b; text-decoration: none; font-size: 13px; display: inline-flex; align-items: center; gap: 6px;">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>
            <h1 style="font-size: 22px; font-weight: 700; color: #0f172a; margin: 6px 0 2px 0;">Pelacakan Alur Disposisi</h1>
            <p style="color: #64748b; font-size: 13.5px; margin: 0;">
                Surat: <strong>{{ $suratMasukUtama?->perihal ?? '—' }}</strong> (No: {{ $suratMasukUtama?->no_surat_asal ?? '-' }})
            </p>
        </div>
        <div style="display: flex; gap: 8px;">
            <a href="{{ route('disposisi.show', $disposisi->id_disposisi) }}" class="btn btn-secondary btn-sm" style="display: inline-flex; align-items: center; gap: 6px;">
                <i class="bi bi-file-earmark-text"></i> Lembar Disposisi
            </a>
        </div>
    </div>

    <!-- Banner Posisi Terkini Naskah -->
    <div style="background: {{ $isChainCompleted ? '#f0fdf4' : '#eff6ff' }}; border: 1.5px solid {{ $isChainCompleted ? '#86efac' : '#93c5fd' }}; border-radius: 12px; padding: 20px 24px; margin-bottom: 24px; box-shadow: 0 2px 8px rgba(0,0,0,0.03);">
        <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 16px;">
            <div style="display: flex; gap: 14px; align-items: center;">
                <div style="width: 46px; height: 46px; border-radius: 10px; background: {{ $isChainCompleted ? '#22c55e' : '#2563eb' }}; color: #ffffff; display: flex; align-items: center; justify-content: center; font-size: 22px; flex-shrink: 0;">
                    <i class="bi {{ $isChainCompleted ? 'bi-check2-all' : 'bi-compass-fill' }}"></i>
                </div>
                <div>
                    <div style="font-size: 11.5px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; color: {{ $isChainCompleted ? '#166534' : '#1e40af' }}; margin-bottom: 2px;">
                        {{ $isChainCompleted ? 'Status Rantai Disposisi: Selesai Tuntas' : 'Posisi Terkini Surat Saat Ini' }}
                    </div>
                    <div style="font-size: 17px; font-weight: 700; color: #0f172a;">
                        {{ $currentStep['unit'] }} &bull; <span style="color: #2563eb;">{{ $currentStep['role_title'] }}</span>
                    </div>
                    <div style="font-size: 13px; color: #475569; margin-top: 2px;">
                        Pejabat / Petugas: <strong>{{ $currentStep['actor_name'] }}</strong>
                    </div>
                </div>
            </div>

            <div style="text-align: right; min-width: 160px;">
                <div style="font-size: 11.5px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: #64748b; margin-bottom: 4px;">
                    Durasi di Posisi Ini
                </div>
                <div style="font-size: 15px; font-weight: 700; color: #0f172a; display: inline-flex; align-items: center; gap: 6px;">
                    <i class="bi bi-clock-history" style="color: #f59e0b;"></i> {{ $durasiPosisi }}
                </div>
                <div style="margin-top: 6px;">
                    @if($isChainCompleted)
                        <span style="display: inline-flex; align-items: center; gap: 5px; padding: 4px 10px; background: #22c55e; color: #ffffff; border-radius: 9999px; font-size: 11.5px; font-weight: 600;">
                            <i class="bi bi-check-circle-fill"></i> Tuntas
                        </span>
                    @else
                        <span style="display: inline-flex; align-items: center; gap: 5px; padding: 4px 10px; background: #dbeafe; color: #1e40af; border-radius: 9999px; font-size: 11.5px; font-weight: 600;">
                            <i class="bi bi-arrow-repeat"></i> {{ $currentStep['status'] }}
                        </span>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Timeline Perjalanan Disposisi -->
    <div class="card" style="padding: 28px 32px;">
        <div style="margin-bottom: 24px;">
            <div style="font-size: 17px; font-weight: 700; color: #0f172a;">Kronologi Rantai Disposisi</div>
            <div style="font-size: 13px; color: #64748b;">Rekam jejak setiap tahap pengiriman, penerusan, hingga tindak lanjut akhir</div>
        </div>

        <div style="position: relative; padding-left: 20px;">
            <!-- Garis Vertikal Timeline -->
            <div class="timeline-line-track" style="position: absolute; left: 34px; top: 16px; bottom: 24px; width: 3px; background: #e2e8f0; z-index: 1;"></div>

            @foreach($steps as $idx => $step)
                @php
                    $isLast = ($idx === count($steps) - 1);
                    $isStepCurrent = $step['is_current'] ?? false;
                    
                    // Warna badge & icon status
                    $iconClass = 'bi-check-lg';
                    $circleBg = '#22c55e';
                    $badgeStyle = 'background: #f0fdf4; color: #166534; border: 1px solid #bbf7d0;';

                    if ($step['status'] === 'Didisposisikan') {
                        $iconClass = 'bi-send-fill';
                        $circleBg = '#3b82f6';
                        $badgeStyle = 'background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe;';
                    } elseif ($step['status'] === 'Diteruskan') {
                        $iconClass = 'bi-arrow-right-circle-fill';
                        $circleBg = '#0284c7';
                        $badgeStyle = 'background: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd;';
                    } elseif ($step['status'] === 'Diterima (Disposisi Masuk)') {
                        $iconClass = 'bi-inbox-fill';
                        $circleBg = '#6366f1';
                        $badgeStyle = 'background: #eef2ff; color: #4338ca; border: 1px solid #c7d2fe;';
                    } elseif ($step['status'] === 'Sedang Diproses') {
                        $iconClass = 'bi-hourglass-split';
                        $circleBg = '#f59e0b';
                        $badgeStyle = 'background: #fffbeb; color: #b45309; border: 1px solid #fde68a;';
                    } elseif ($step['status'] === 'Selesai ditindaklanjuti') {
                        $iconClass = 'bi-check2-circle';
                        $circleBg = '#10b981';
                        $badgeStyle = 'background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0;';
                    }

                    if ($isStepCurrent) {
                        $circleBg = '#f59e0b';
                    }
                @endphp

                <div class="timeline-step-row" style="position: relative; display: flex; gap: 24px; margin-bottom: 28px; z-index: 2;">
                    <!-- Circle Icon Point -->
                    <div style="width: 32px; height: 32px; border-radius: 50%; background: {{ $circleBg }}; color: #ffffff; display: flex; align-items: center; justify-content: center; font-size: 14px; box-shadow: 0 0 0 5px #ffffff; flex-shrink: 0;">
                        <i class="bi {{ $iconClass }}"></i>
                    </div>

                    <!-- Step Content Card -->
                    <div style="flex: 1; background: {{ $isStepCurrent ? '#fefce8' : '#ffffff' }}; border: 1.5px solid {{ $isStepCurrent ? '#fef08a' : '#e2e8f0' }}; border-radius: 10px; padding: 18px 20px; box-shadow: 0 1px 3px rgba(0,0,0,0.02);">
                        <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 8px; margin-bottom: 8px;">
                            <div>
                                <span style="font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: #64748b;">
                                    Langkah #{{ $idx + 1 }} &bull; {{ $step['unit'] }}
                                </span>
                                <h3 style="font-size: 15.5px; font-weight: 700; color: #0f172a; margin: 3px 0 0 0;">
                                    {{ $step['action'] }}
                                </h3>
                                <div style="font-size: 13px; color: #475569; margin-top: 2px;">
                                    Oleh: <strong>{{ $step['actor_name'] }}</strong> ({{ $step['role_title'] }})
                                </div>
                            </div>

                            <div style="text-align: right;">
                                <span style="display: inline-block; padding: 4px 10px; border-radius: 6px; font-size: 12px; font-weight: 600; {{ $badgeStyle }}">
                                    {{ $step['status'] }}
                                </span>
                                <div style="font-size: 12px; color: #64748b; margin-top: 4px;">
                                    <i class="bi bi-clock"></i> {{ $step['time'] ? date('d/m/Y H:i', strtotime($step['time'])) : '-' }}
                                </div>
                            </div>
                        </div>

                        @if(!empty($step['notes']))
                            <div style="margin-top: 10px; padding: 10px 14px; background: #f8fafc; border-radius: 6px; border: 1px solid #f1f5f9; font-size: 13px; color: #334155;">
                                <strong>Catatan / Arahan:</strong> {{ $step['notes'] }}
                            </div>
                        @endif

                        @if(!empty($step['laporan_detail']))
                            <div style="margin-top: 12px; padding: 14px 16px; background: #f0fdf4; border-radius: 8px; border: 1.5px solid #bbf7d0;">
                                <div style="font-size: 11.5px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: #166534; margin-bottom: 6px; display: flex; align-items: center; gap: 6px;">
                                    <i class="bi bi-file-earmark-check-fill"></i> Laporan Hasil Tindak Lanjut Penerima Akhir
                                </div>
                                <div style="font-size: 13.5px; color: #1e293b; line-height: 1.5; white-space: pre-wrap;">{{ $step['laporan_detail']['catatan'] }}</div>
                                
                                @if(!empty($step['laporan_detail']['lampiran']))
                                    <div style="margin-top: 10px; padding-top: 8px; border-top: 1px solid #dcfce7; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px;">
                                        <div style="font-size: 12.5px; color: #166534; display: flex; align-items: center; gap: 6px;">
                                            <i class="bi bi-paperclip"></i> <span>Berkas Bukti / Lampiran: <strong>{{ $step['laporan_detail']['lampiran'] }}</strong></span>
                                        </div>
                                        <a href="{{ asset('uploads/tindak_lanjut/' . $step['laporan_detail']['lampiran']) }}" target="_blank" style="padding: 4px 12px; background: #16a34a; color: #ffffff; border-radius: 6px; font-size: 12px; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 5px;">
                                            <i class="bi bi-download"></i> Unduh Lampiran
                                        </a>
                                    </div>
                                @endif
                                
                                <div style="font-size: 11px; color: #15803d; margin-top: 8px; text-align: right;">
                                    Dilaporkan pada: {{ date('d/m/Y H:i', strtotime($step['laporan_detail']['tanggal'])) }} WIB
                                </div>
                            </div>
                        @endif

                        @if($isStepCurrent)
                            <div style="margin-top: 10px; display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; background: #fef08a; color: #854d0e; border-radius: 6px; font-size: 12px; font-weight: 700;">
                                <i class="bi bi-geo-alt-fill"></i> Posisi Surat Saat Ini (Sudah {{ $durasiPosisi }} di sini)
                            </div>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection

