<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="ARSITA - Sistem Informasi Persuratan dan Disposisi UINSSC">
    <title>@yield('title', 'Dashboard') — ARSITA</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/img/logo.png') }}">
    <!-- Prevent Sidebar Transition Flash on Page Load -->
    <script>
        (function() {
            try {
                if (localStorage.getItem('arsita_sidebar_collapsed') === 'true') {
                    document.documentElement.classList.add('sidebar-collapsed');
                }
            } catch (e) {}
        })();
    </script>
    <!-- Bootstrap Icons (Lokal) -->
    <link rel="stylesheet" href="{{ asset('assets/css/bootstrap-icons.min.css') }}">
    <!-- ARSITA Design System -->
    <link rel="stylesheet" href="{{ asset('assets/css/style.css') }}">
    <!-- Toast & Modal Notifications -->
    <link rel="stylesheet" href="{{ asset('assets/css/notifications.css') }}">
    @stack('styles')
</head>
<body>

@php
    $user = Auth::user();
    $role = $user->role ? $user->role->nama_role : '';
    $id_user = $user->id_user;
    $id_unit = $user->id_unit;
    $user_unit = $user->unit ? $user->unit->nama_unit : 'UINSSC';
    $kode_unit = $user->unit ? $user->unit->kode_unit : '-';
    $user_name = $user->nama ?: $user->name;

    // Hitung notifikasi terpusat untuk SEMUA menu via ArsitaService
    $notifSummary = \App\Services\ArsitaService::hitungNotifikasi($user);
    $badge_sm  = $notifSummary['surat_masuk'];
    $badge_sk  = $notifSummary['surat_keluar'];
    $badge_dm  = $notifSummary['disposisi_masuk'];
    $badge_dk  = $notifSummary['disposisi_keluar'];
    $badge_acc = $notifSummary['persetujuan_acc'];
    $total_notif = $notifSummary['total'];
@endphp

<!-- Sidebar Identik Asli Native -->
<aside class="sidebar">
    <div class="sidebar-brand">
        <div style="display: flex; align-items: center; gap: 10px; overflow: hidden; min-width: 0; flex: 1;">
            <div class="sidebar-logo" style="background: transparent; padding: 0;">
                <img src="{{ asset('assets/img/logo.png') }}" alt="Logo ARSITA" style="width: 32px; height: 32px; object-fit: contain;">
            </div>
            <div class="sidebar-brand-text">
                <div class="sidebar-title">
                    ARSITA <span class="sidebar-badge">v2.4</span>
                </div>
                <div class="sidebar-sub">Digital Office &amp; Disposisi</div>
            </div>
        </div>
        <button type="button" class="sidebar-toggle-btn" id="sidebar-toggle-btn" title="Buka / Tutup Sidebar" aria-label="Toggle Sidebar">
            <i class="bi bi-list"></i>
        </button>
    </div>

    <!-- Info Box Identitas Unit Pengguna (Persis Card Hijau di Gambar) -->
    <div class="sidebar-unit-card">
        <div class="sidebar-unit-icon">
            <i class="bi bi-bank2"></i>
        </div>
        <div style="min-width: 0; flex: 1;">
            <div class="sidebar-unit-name" title="{{ $user_name }} ({{ ucwords(str_replace('_', ' ', $role)) }})">
                {{ ucwords(str_replace('_', ' ', $role)) }} {{ $kode_unit !== '-' ? $kode_unit : '' }}
            </div>
            <div class="sidebar-unit-desc" title="{{ $user_unit }}">
                {{ $user_unit }}
            </div>
            @if($role === 'admin_rektorat')
                <div style="font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: #38bdf8; margin-top: 2px;">Administrator</div>
            @endif
        </div>
    </div>

    <div class="sidebar-menu">
        @if($role === 'admin_rektorat')
            <div class="menu-category">Utama</div>
            <a href="{{ route('dashboard') }}" class="menu-item {{ request()->routeIs('dashboard') ? 'active' : '' }}" data-tooltip="Dashboard" title="Dashboard">
                <i class="bi bi-grid-1x2-fill"></i>
                <span class="menu-label">Dashboard</span>
            </a>

            <div class="menu-category">PEMANTAUAN</div>
            <a href="{{ route('admin.pantau.surat-masuk') }}" class="menu-item {{ request()->routeIs('admin.pantau.surat-masuk*') || request()->routeIs('surat-masuk.show') ? 'active' : '' }}" data-tooltip="Surat Masuk" title="Surat Masuk">
                <i class="bi bi-inbox-fill"></i>
                <span class="menu-label">Surat Masuk</span>
            </a>
            <a href="{{ route('admin.pantau.surat-keluar') }}" class="menu-item {{ request()->routeIs('admin.pantau.surat-keluar*') || request()->routeIs('surat-keluar.show') ? 'active' : '' }}" data-tooltip="Surat Keluar" title="Surat Keluar">
                <i class="bi bi-send-fill"></i>
                <span class="menu-label">Surat Keluar</span>
            </a>
            <a href="{{ route('admin.pantau.disposisi') }}" class="menu-item {{ request()->routeIs('admin.pantau.disposisi*') || request()->routeIs('disposisi.show') ? 'active' : '' }}" data-tooltip="Disposisi" title="Disposisi">
                <i class="bi bi-arrow-left-right"></i>
                <span class="menu-label">Disposisi</span>
            </a>
            <a href="{{ route('laporan.index') }}" class="menu-item {{ request()->routeIs('laporan.*') ? 'active' : '' }}" data-tooltip="Laporan" title="Laporan">
                <i class="bi bi-file-earmark-bar-graph-fill"></i>
                <span class="menu-label">Laporan</span>
            </a>

            <div class="menu-category">PENGELOLAAN</div>
            <a href="{{ route('pengguna.index') }}" class="menu-item {{ request()->routeIs('pengguna.*') ? 'active' : '' }}" data-tooltip="Pengguna" title="Pengguna">
                <i class="bi bi-people-fill"></i>
                <span class="menu-label">Pengguna</span>
            </a>
            <a href="{{ route('unit-organisasi.index') }}" class="menu-item {{ request()->routeIs('unit-organisasi.*') ? 'active' : '' }}" data-tooltip="Unit Organisasi" title="Unit Organisasi">
                <i class="bi bi-diagram-3-fill"></i>
                <span class="menu-label">Unit Organisasi</span>
            </a>
            <a href="{{ route('pengaturan.index') }}" class="menu-item {{ request()->routeIs('pengaturan.*') ? 'active' : '' }}" data-tooltip="Pengaturan" title="Pengaturan">
                <i class="bi bi-gear-fill"></i>
                <span class="menu-label">Pengaturan</span>
            </a>
            <a href="{{ route('profil.index') }}" class="menu-item {{ request()->routeIs('profil.*') ? 'active' : '' }}" data-tooltip="Profil" title="Profil">
                <i class="bi bi-person-circle"></i>
                <span class="menu-label">Profil</span>
            </a>
        @else
        <!-- Menu Utama -->
        <div class="menu-category">Utama</div>
        <a href="{{ route('dashboard') }}" class="menu-item {{ request()->routeIs('dashboard') ? 'active' : '' }}" data-tooltip="Dashboard" title="Dashboard">
            <i class="bi bi-grid-1x2-fill"></i>
            <span class="menu-label">Dashboard</span>
        </a>

        <!-- Persuratan (Surat Masuk & Keluar) -->
        @if(in_array($role, ['staff_tu', 'pimpinan']))
            <div class="menu-category">Persuratan</div>
            <a href="{{ route('surat-masuk.index') }}" class="menu-item {{ request()->routeIs('surat-masuk.*') ? 'active' : '' }}" data-tooltip="Surat Masuk" title="Surat Masuk">
                <i class="bi bi-inbox-fill"></i>
                <span class="menu-label">Surat Masuk</span>
                <span class="menu-badge badge-nav-sm" style="{{ $badge_sm > 0 ? '' : 'display: none;' }}" title="{{ $badge_sm }} belum ditindaklanjuti">{{ $badge_sm }}</span>
            </a>
            <a href="{{ route('surat-keluar.index') }}" class="menu-item {{ request()->routeIs('surat-keluar.*') ? 'active' : '' }}" data-tooltip="Surat Keluar" title="Surat Keluar">
                <i class="bi bi-send-fill"></i>
                <span class="menu-label">Surat Keluar</span>
                <span class="menu-badge badge-nav-sk" style="{{ $badge_sk > 0 ? '' : 'display: none;' }}" title="{{ $badge_sk }} belum ditindaklanjuti">{{ $badge_sk }}</span>
            </a>
        @endif

        <!-- Disposisi -->
        @php 
            $can_see_disp_masuk = in_array($role, ['staff_tu', 'pimpinan']);
            $can_see_disp_keluar = in_array($role, ['staff_tu', 'pimpinan']);
        @endphp
        @if($can_see_disp_masuk || $can_see_disp_keluar)
            <div class="menu-category">Disposisi</div>
            @if($can_see_disp_masuk)
                <a href="{{ route('disposisi.index') }}" class="menu-item {{ request()->routeIs('disposisi.index') || request()->routeIs('disposisi.tindak-lanjut') ? 'active' : '' }}" data-tooltip="Disposisi Masuk" title="Disposisi Masuk">
                    <i class="bi bi-inbox-fill"></i>
                    <span class="menu-label">Disposisi Masuk</span>
                    <span class="menu-badge badge-nav-dm" style="{{ $badge_dm > 0 ? '' : 'display: none;' }}" title="{{ $badge_dm }} belum diproses">{{ $badge_dm }}</span>
                </a>
            @endif
            @if($can_see_disp_keluar)
                <a href="{{ route('disposisi.riwayat') }}" class="menu-item {{ request()->routeIs('disposisi.riwayat') || request()->routeIs('disposisi.create') ? 'active' : '' }}" data-tooltip="Disposisi Keluar" title="Disposisi Keluar">
                    <i class="bi bi-send-check-fill"></i>
                    <span class="menu-label">Disposisi Keluar</span>
                    <span class="menu-badge badge-nav-dk" style="{{ $badge_dk > 0 ? '' : 'display: none;' }}" title="{{ $badge_dk }} menunggu tindak lanjut">{{ $badge_dk }}</span>
                </a>
            @endif
        @endif

        <!-- Persetujuan ACC -->
        @if(in_array($role, ['pimpinan', 'admin_rektorat']))
            <div class="menu-category">Persetujuan</div>
            <a href="{{ route('persetujuan.index') }}" class="menu-item {{ request()->routeIs('persetujuan.*') ? 'active' : '' }}" data-tooltip="Persetujuan Surat (ACC)" title="Persetujuan Surat (ACC)">
                <i class="bi bi-patch-check-fill"></i>
                <span class="menu-label">Persetujuan ACC</span>
                <span class="menu-badge badge-nav-acc" style="{{ $badge_acc > 0 ? '' : 'display: none;' }}" title="{{ $badge_acc }} menunggu ACC">{{ $badge_acc }}</span>
            </a>
        @endif

        <!-- Arsip & Laporan -->
        <div class="menu-category">Arsip &amp; Laporan</div>
        <a href="{{ route('arsip.index') }}" class="menu-item {{ request()->routeIs('arsip.*') ? 'active' : '' }}" data-tooltip="Arsip &amp; Pencarian" title="Arsip &amp; Pencarian">
            <i class="bi bi-archive-fill"></i>
            <span class="menu-label">Arsip &amp; Pencarian</span>
        </a>
        <a href="{{ route('laporan.index') }}" class="menu-item {{ request()->routeIs('laporan.*') ? 'active' : '' }}" data-tooltip="Rekap &amp; Laporan" title="Rekap &amp; Laporan">
            <i class="bi bi-file-earmark-bar-graph-fill"></i>
            <span class="menu-label">Rekap &amp; Laporan</span>
        </a>
        <!-- Pengaturan Sistem (Staff TU) -->
        @if(in_array($role, ['staff_tu']))
            <div class="menu-category">Pengaturan</div>
            <a href="{{ route('pengaturan.index') }}" class="menu-item {{ request()->routeIs('pengaturan.*') ? 'active' : '' }}" data-tooltip="Pengaturan Sistem" title="Pengaturan Sistem">
                <i class="bi bi-gear-fill"></i>
                <span class="menu-label">Pengaturan Sistem</span>
            </a>
        @endif
        @endif
    </div>

    <!-- Sidebar Footer -->
    <div class="sidebar-footer">
        <a href="{{ route('profil.index') }}" class="user-badge" style="text-decoration: none; cursor: pointer; transition: background 0.15s ease;" title="Kelola Profil & Tanda Tangan">
            <div class="user-avatar" style="position: relative;">
                <i class="bi bi-person-fill"></i>
                @if($user->isPimpinan() || $user->isAdminRektorat())
                    @if($user->tanda_tangan)
                        <span style="position: absolute; bottom: -2px; right: -2px; width: 10px; height: 10px; border-radius: 50%; background: #16a34a; border: 2px solid #1e293b;" title="TTD Aktif"></span>
                    @else
                        <span style="position: absolute; bottom: -2px; right: -2px; width: 10px; height: 10px; border-radius: 50%; background: #dc2626; border: 2px solid #1e293b;" title="TTD Belum Diisi"></span>
                    @endif
                @endif
            </div>
            <div class="user-info">
                <div class="user-name" title="{{ $user_name }}">{{ $user_name }}</div>
                <div class="user-role" style="display: flex; align-items: center; gap: 4px;">
                    <span>{{ ucwords(str_replace('_', ' ', $role)) }}</span>
                    <i class="bi bi-gear-fill" style="font-size: 10px; opacity: 0.7;"></i>
                </div>
            </div>
        </a>
    </div>
</aside>

<!-- Backdrop overlay untuk Drawer Sidebar di Mobile -->
<div class="sidebar-backdrop" id="sidebar-backdrop"></div>

<div class="main-wrapper">
    <header class="topbar">
        <div class="topbar-left">
            <!-- Tombol Hamburger Menu Khusus Layar Mobile / Tablet Kecil -->
            <button type="button" class="mobile-nav-toggle" id="mobile-nav-toggle" aria-label="Buka Menu Navigasi" title="Menu Navigasi">
                <i class="bi bi-list"></i>
            </button>

            <div class="topbar-breadcrumb">
                <span>UINSSC</span>
                <span>/</span>
                <span>{{ $user_unit }}</span>
                <span>/</span>
                <span class="current">@yield('title', 'Dashboard')</span>
            </div>

            <div class="topbar-search">
                <i class="bi bi-search"></i>
                <input type="text" placeholder="Cari naskah / agenda..." onkeydown="if(event.key === 'Enter') { window.location = '{{ route('arsip.index') }}?q=' + encodeURIComponent(this.value); }">
            </div>

            <div class="server-status-pill">
                <span class="dot"></span>
                <span>Server Terhubung</span>
            </div>
        </div>

        <div class="topbar-right">
            <!-- Notifikasi Lonceng Dropdown -->
            <div class="notif-bell-wrapper" id="notif-wrapper" style="position: relative; display: inline-flex; align-items: center;">
                <button type="button" class="notif-bell-btn" id="notif-toggle-btn" title="Notifikasi Sistem" aria-label="Notifikasi" style="position: relative; width: 38px; height: 38px; border-radius: 50%; background: #f3f4f6; border: 1px solid #e5e7eb; color: #4b5563; display: inline-flex; align-items: center; justify-content: center; font-size: 16px; cursor: pointer; transition: all 0.2s ease; outline: none; padding: 0;">
                    <i class="bi bi-bell-fill"></i>
                    <span class="notif-badge-count" id="notif-badge" style="{{ $total_notif > 0 ? 'display: inline-flex;' : 'display: none;' }} position: absolute; top: -3px; right: -3px; background: #dc2626; color: #ffffff; font-size: 10px; font-weight: 700; min-width: 17px; height: 17px; padding: 0 4px; border-radius: 9999px; align-items: center; justify-content: center; border: 2px solid #ffffff; line-height: 1; box-shadow: 0 2px 6px rgba(220, 38, 38, 0.4); z-index: 2;">{{ $total_notif > 99 ? '99+' : $total_notif }}</span>
                </button>

                <!-- Panel Dropdown Notifikasi -->
                <div class="notif-dropdown" id="notif-dropdown" style="display: none; position: absolute; top: calc(100% + 10px); right: 0; width: 380px; max-width: calc(100vw - 32px); background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px; box-shadow: 0 20px 35px -5px rgba(15, 23, 42, 0.16), 0 8px 16px -6px rgba(15, 23, 42, 0.08); z-index: 9999; flex-direction: column; overflow: hidden;">
                    <!-- Header -->
                    <div class="notif-header" style="display: flex; align-items: center; justify-content: space-between; padding: 13px 18px; background: linear-gradient(135deg, #eff6ff 0%, #f8fafc 100%); border-bottom: 1px solid #e2e8f0;">
                        <div class="notif-header-title" style="font-size: 13.5px; font-weight: 700; color: #0f172a; display: flex; align-items: center; gap: 8px;">
                            <i class="bi bi-bell" style="font-size: 16px; color: #047857;"></i> Notifikasi
                        </div>
                        <span style="font-size: 11px; color: #64748b; background: #fff; border: 1px solid #cbd5e1; border-radius: 6px; padding: 3px 8px; font-weight: 600;">
                            Hilang saat ditindaklanjuti
                        </span>
                    </div>

                    <!-- List Notifikasi -->
                    <div class="notif-list" id="notif-items-list" style="max-height: 390px; overflow-y: auto; display: flex; flex-direction: column; background: #ffffff;">
                        <div class="notif-empty" style="padding: 36px 20px; text-align: center; color: #94a3b8; font-size: 13px; display: flex; flex-direction: column; align-items: center; gap: 8px;">
                            <div style="width: 48px; height: 48px; border-radius: 50%; background: #f8fafc; border: 2px dashed #cbd5e1; display: flex; align-items: center; justify-content: center; font-size: 22px; color: #cbd5e1; margin-bottom: 4px;">
                                <i class="bi bi-bell-slash"></i>
                            </div>
                            <div style="font-weight: 600; color: #64748b;">Tidak ada notifikasi baru</div>
                            <div style="font-size: 11.5px; color: #94a3b8;">Notifikasi revisi atau update naskah dinas akan muncul di sini</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Profile User Pill persis gambar referensi -->
            <a href="{{ route('profil.index') }}" class="user-profile-btn" title="Kelola Profil & Tanda Tangan">
                <div class="avatar">
                    {{ strtoupper(substr($user_name, 0, 2)) }}
                </div>
                <div class="info">
                    <div class="name">{{ Str::limit($user_name, 18) }}</div>
                    <div class="role">{{ ucwords(str_replace('_', ' ', $role)) }}</div>
                </div>
            </a>

            <!-- Tombol Logout -->
            <form action="{{ route('logout') }}" method="POST" id="form-logout" style="display:inline; margin:0;">
                @csrf
                <button type="submit" class="btn btn-secondary btn-sm"
                   data-confirm="Anda akan keluar dari sistem ARSITA. Pastikan semua pekerjaan sudah tersimpan."
                   data-confirm-title="Keluar dari Sistem?"
                   data-confirm-type="logout"
                   data-confirm-btn="Ya, Keluar" style="cursor: pointer; border-radius: var(--radius-full); padding: 7px 12px;" title="Keluar">
                    <i class="bi bi-box-arrow-right"></i>
                </button>
            </form>
        </div>
    </header>

    <main class="content-area">
        @if(session('success'))
            <div id="arsita-flash-data" data-type="success" data-message="{{ session('success') }}" style="display:none;"></div>
            <div class="alert alert-success" style="margin-bottom: 20px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <i class="bi bi-check-circle-fill" style="font-size: 18px; color: #16a34a;"></i>
                    <span style="font-weight: 500;">{{ session('success') }}</span>
                </div>
                <button type="button" class="alert-close-btn" onclick="this.parentElement.remove()" aria-label="Tutup">&times;</button>
            </div>
        @endif
        @if(session('error'))
            <div id="arsita-flash-data" data-type="error" data-message="{{ session('error') }}" style="display:none;"></div>
            <div class="alert alert-danger" style="margin-bottom: 20px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <i class="bi bi-exclamation-triangle-fill" style="font-size: 18px; color: #dc2626;"></i>
                    <span style="font-weight: 500;">{{ session('error') }}</span>
                </div>
                <button type="button" class="alert-close-btn" onclick="this.parentElement.remove()" aria-label="Tutup">&times;</button>
            </div>
        @endif

        @yield('content')
    </main>
</div>

<!-- ARSITA Notification System -->
<script src="{{ asset('assets/js/notifications.js') }}"></script>
<script>
// Proses flash message dari session → toast
(function() {
    var flashEl = document.getElementById('arsita-flash-data');
    if (flashEl) {
        var type = flashEl.getAttribute('data-type');
        var msg  = flashEl.getAttribute('data-message');
        if (type && msg) {
            setTimeout(function() { 
                if (typeof arsitaToast === 'function') {
                    arsitaToast(type, msg);
                }
            }, 300);
        }
    }
})();

// Menjaga posisi scroll sidebar
(function() {
    var sidebar = document.querySelector('.sidebar-menu');
    if (!sidebar) return;
    var savedPos = sessionStorage.getItem('arsita_sidebar_scroll_pos');
    if (savedPos !== null) {
        sidebar.scrollTop = parseInt(savedPos, 10);
    }
    sidebar.addEventListener('scroll', function() {
        sessionStorage.setItem('arsita_sidebar_scroll_pos', sidebar.scrollTop);
    });
})();

// Real-time Notifikasi Polling & Dropdown Toggle
(function() {
    var toggleBtn = document.getElementById('notif-toggle-btn');
    var dropdown = document.getElementById('notif-dropdown');
    var badge = document.getElementById('notif-badge');
    var itemsList = document.getElementById('notif-items-list');
    var markAllBtn = document.getElementById('notif-mark-all-btn');

    if (!toggleBtn || !dropdown) return;

    var previousUnreadCount = 0;
    var isFirstLoad = true;

    // Toggle dropdown
    toggleBtn.addEventListener('click', function(e) {
        e.stopPropagation();
        var isOpen = dropdown.style.display === 'flex' || dropdown.classList.contains('show');
        if (isOpen) {
            dropdown.style.display = 'none';
            dropdown.classList.remove('show');
        } else {
            dropdown.style.display = 'flex';
            dropdown.classList.add('show');
        }
    });

    document.addEventListener('click', function(e) {
        if (!dropdown.contains(e.target) && !toggleBtn.contains(e.target)) {
            dropdown.style.display = 'none';
            dropdown.classList.remove('show');
        }
    });

    // Mark all as read
    if (markAllBtn) {
        markAllBtn.addEventListener('click', function(e) {
            e.preventDefault();
            fetch("{{ route('notifikasi.mark-all') }}", {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                }
            }).then(function(res) { return res.json(); })
              .then(function() {
                  loadNotifications();
              }).catch(function(err) { console.error(err); });
        });
    }

    // Function to render notification items
    function renderNotifications(data, unreadCount, counts) {
        if (unreadCount > 0) {
            badge.textContent = unreadCount > 99 ? '99+' : unreadCount;
            badge.style.display = 'inline-flex';
        } else {
            badge.style.display = 'none';
        }

        // Sinkronkan badge di sidebar untuk semua menu
        if (counts) {
            updateSidebarBadge('.badge-nav-sm', counts.surat_masuk);
            updateSidebarBadge('.badge-nav-sk', counts.surat_keluar);
            updateSidebarBadge('.badge-nav-dm', counts.disposisi_masuk);
            updateSidebarBadge('.badge-nav-dk', counts.disposisi_keluar);
            updateSidebarBadge('.badge-nav-acc', counts.persetujuan_acc);
        }

        if (!data || data.length === 0) {
            itemsList.innerHTML = '<div class="notif-empty"><i class="bi bi-bell-slash"></i>Tidak ada item yang perlu ditindaklanjuti</div>';
            return;
        }

        var html = '';
        data.forEach(function(item) {
            var iconClass = 'icon-info';
            var iconBi = 'bi-inbox-fill';

            if (item.kategori === 'persetujuan_acc') {
                iconClass = 'icon-warning';
                iconBi = 'bi-patch-check-fill';
            } else if (item.kategori === 'surat_keluar') {
                iconClass = 'icon-revisi';
                iconBi = 'bi-send-fill';
            } else if (item.kategori === 'disposisi_masuk') {
                iconClass = 'icon-info';
                iconBi = 'bi-arrow-down-left-circle-fill';
            } else if (item.kategori === 'disposisi_keluar') {
                iconClass = 'icon-success';
                iconBi = 'bi-arrow-up-right-circle-fill';
            }

            var hintLabel = item.is_tembusan
                ? '<span style="font-size: 10px; color: #0284c7; background: #e0f2fe; padding: 1px 6px; border-radius: 4px; font-weight: 600; margin-left: 6px;">Hilang saat dibuka</span>'
                : '<span style="font-size: 10px; color: #64748b; background: #f1f5f9; padding: 1px 6px; border-radius: 4px; font-weight: 500; margin-left: 6px;">Hilang saat ditindaklanjuti</span>';

            html += '<a href="' + (item.url || '#') + '" class="notif-item unread">';
            html += '  <div class="notif-item-icon ' + iconClass + '"><i class="bi ' + iconBi + '"></i></div>';
            html += '  <div class="notif-item-content">';
            html += '    <div class="notif-item-title">' + escapeHtml(item.judul) + hintLabel + '</div>';
            html += '    <div class="notif-item-msg">' + escapeHtml(item.perihal) + '</div>';
            html += '    <small class="notif-item-time"><i class="bi bi-clock"></i> ' + item.waktu + '</small>';
            html += '  </div>';
            html += '</a>';
        });

        itemsList.innerHTML = html;
    }

    function updateSidebarBadge(selector, count) {
        var el = document.querySelector(selector);
        if (!el) return;
        if (count > 0) {
            el.textContent = count > 99 ? '99+' : count;
            el.style.display = 'inline-flex';
        } else {
            el.style.display = 'none';
        }
    }

    function escapeHtml(text) {
        if (!text) return '';
        var map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
        return text.replace(/[&<>"']/g, function(m) { return map[m]; });
    }

    function loadNotifications() {
        fetch("{{ route('notifikasi.list') }}", {
            headers: { 'Accept': 'application/json' }
        })
        .then(function(res) { return res.json(); })
        .then(function(result) {
            var unreadCount = result.unread_count || 0;
            renderNotifications(result.data, unreadCount, result.counts);
            previousUnreadCount = unreadCount;
            isFirstLoad = false;
        })
        .catch(function(err) {
            console.error('Gagal mengambil notifikasi:', err);
        });
    }

    // Load pertama kali
    loadNotifications();

    // Polling setiap 30 detik agar selalu sinkron otomatis tanpa refresh manual
    setInterval(loadNotifications, 30000);
})();

// Sidebar Toggle dipindahkan ke app.js
</script>

<script src="{{ asset('assets/js/app.js') }}" defer></script>

@stack('scripts')
</body>
</html>
