/**
 * ARSITA — Main Application JS
 * Sidebar toggle, smooth menu transitions, page transition
 */

/* ═══════════════════════════════════════════
   1. SIDEBAR TOGGLE — smooth collapse/expand
   ═══════════════════════════════════════════ */
(function () {
    var STORAGE_KEY = 'arsita_sidebar_collapsed';
    var sidebarToggleBtn = document.getElementById('sidebar-toggle-btn');
    if (!sidebarToggleBtn) return;

    // Sinkronkan class dari html (yang sudah diset before-render)
    if (document.documentElement.classList.contains('sidebar-collapsed')) {
        document.body.classList.add('sidebar-collapsed');
    }

    sidebarToggleBtn.addEventListener('click', function () {
        var isNowCollapsed = !document.body.classList.contains('sidebar-collapsed');

        // Tambahkan class transitioning agar sidebar tidak flicker
        document.body.classList.add('sidebar-transitioning');
        document.documentElement.classList.add('sidebar-transitioning');

        if (isNowCollapsed) {
            document.body.classList.add('sidebar-collapsed');
            document.documentElement.classList.add('sidebar-collapsed');
            localStorage.setItem(STORAGE_KEY, 'true');
        } else {
            document.body.classList.remove('sidebar-collapsed');
            document.documentElement.classList.remove('sidebar-collapsed');
            localStorage.setItem(STORAGE_KEY, 'false');
        }

        // Hapus class transitioning setelah animasi selesai
        setTimeout(function () {
            document.body.classList.remove('sidebar-transitioning');
            document.documentElement.classList.remove('sidebar-transitioning');
        }, 300);
    });
})();


/* ═══════════════════════════════════════════
   2. PAGE TRANSITION — smooth fade saat ganti menu
   ═══════════════════════════════════════════ */
(function () {
    // Tambahkan class page-enter saat konten pertama dimuat
    var contentArea = document.querySelector('.content-area');
    if (contentArea) {
        contentArea.classList.add('page-enter');
        // Trigger reflow
        void contentArea.offsetWidth;
        contentArea.classList.add('page-enter-active');

        // Bersihkan class setelah animasi
        setTimeout(function () {
            contentArea.classList.remove('page-enter', 'page-enter-active');
        }, 400);
    }

    // Intercept klik menu sidebar untuk smooth exit transition
    var menuItems = document.querySelectorAll('.menu-item');
    menuItems.forEach(function (item) {
        item.addEventListener('click', function (e) {
            var href = item.getAttribute('href');
            // Hanya untuk link navigasi biasa (bukan js:void, # dll)
            if (!href || href === '#' || href.startsWith('javascript') || item.getAttribute('target') === '_blank') {
                return;
            }

            e.preventDefault();

            // Aktifkan exit animation pada content
            if (contentArea) {
                contentArea.style.transition = 'opacity 0.18s ease, transform 0.18s ease';
                contentArea.style.opacity = '0';
                contentArea.style.transform = 'translateY(6px)';
            }

            // Navigasi ke halaman baru setelah animasi
            setTimeout(function () {
                window.location.href = href;
            }, 180);
        });
    });
})();


/* ═══════════════════════════════════════════
   3. ACTIVE MENU HIGHLIGHT — smooth indicator
   ═══════════════════════════════════════════ */
(function () {
    var currentPath = window.location.pathname;
    var menuItems = document.querySelectorAll('.menu-item');

    menuItems.forEach(function (item) {
        var href = item.getAttribute('href');
        if (!href) return;

        try {
            var itemPath = new URL(href, window.location.origin).pathname;

            // Active jika path sama persis atau dimulai dengan path item (untuk sub-halaman)
            if (currentPath === itemPath || (itemPath !== '/' && currentPath.startsWith(itemPath))) {
                // Jangan tambahkan duplikat — server-side sudah set via Blade
                if (!item.classList.contains('active')) {
                    item.classList.add('active');
                }
            }
        } catch (e) {
            // ignore invalid URL
        }
    });
})();


/* ═══════════════════════════════════════════
   4. STAT CARDS — ripple effect on click
   ═══════════════════════════════════════════ */
(function () {
    var statCards = document.querySelectorAll('.stat-card-modern');
    statCards.forEach(function (card) {
        card.addEventListener('click', function (e) {
            // Jika ada link di dalam card, biarkan link yang handle
            var link = card.querySelector('a.stat-card-link');
            if (link) {
                window.location.href = link.getAttribute('href');
            }
        });

        // Hover sound cue dengan scale
        card.style.cursor = 'pointer';
    });
})();


/* ═══════════════════════════════════════════
   5. ALERT AUTO-DISMISS
   ═══════════════════════════════════════════ */
(function () {
    var alerts = document.querySelectorAll('.alert[data-auto-dismiss]');
    alerts.forEach(function (alert) {
        var delay = parseInt(alert.getAttribute('data-auto-dismiss')) || 5000;
        setTimeout(function () {
            alert.style.transition = 'opacity 0.4s ease, transform 0.4s ease';
            alert.style.opacity = '0';
            alert.style.transform = 'translateY(-6px)';
            setTimeout(function () {
                alert.remove();
            }, 400);
        }, delay);
    });

    // Manual close button
    document.querySelectorAll('.alert-close-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var alert = btn.closest('.alert');
            if (alert) {
                alert.style.transition = 'opacity 0.3s ease';
                alert.style.opacity = '0';
                setTimeout(function () { alert.remove(); }, 300);
            }
        });
    });
})();

