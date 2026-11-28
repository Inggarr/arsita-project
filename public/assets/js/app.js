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
    var mobileNavToggle = document.getElementById('mobile-nav-toggle');
    var sidebarBackdrop = document.getElementById('sidebar-backdrop');

    // Sinkronkan class dari html (yang sudah diset before-render)
    if (document.documentElement.classList.contains('sidebar-collapsed')) {
        document.body.classList.add('sidebar-collapsed');
    }

    // Toggle Desktop Sidebar Collapse
    if (sidebarToggleBtn) {
        sidebarToggleBtn.addEventListener('click', function () {
            // Jika di mobile screen, tombol toggle di dalam sidebar menutup drawer
            if (window.innerWidth < 768) {
                document.body.classList.remove('mobile-nav-open');
                return;
            }

            var isNowCollapsed = !document.body.classList.contains('sidebar-collapsed');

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

            setTimeout(function () {
                document.body.classList.remove('sidebar-transitioning');
                document.documentElement.classList.remove('sidebar-transitioning');
            }, 300);
        });
    }

    // Toggle Mobile Drawer Sidebar
    if (mobileNavToggle) {
        mobileNavToggle.addEventListener('click', function (e) {
            e.stopPropagation();
            document.body.classList.toggle('mobile-nav-open');
        });
    }

    // Klik Backdrop Menutup Mobile Drawer
    if (sidebarBackdrop) {
        sidebarBackdrop.addEventListener('click', function () {
            document.body.classList.remove('mobile-nav-open');
        });
    }

    // Menutup drawer saat klik menu link di mobile
    var sidebarLinks = document.querySelectorAll('.sidebar-menu a');
    sidebarLinks.forEach(function (link) {
        link.addEventListener('click', function () {
            if (window.innerWidth < 768) {
                document.body.classList.remove('mobile-nav-open');
            }
        });
    });

    // Menutup drawer dengan tombol Esc
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && document.body.classList.contains('mobile-nav-open')) {
            document.body.classList.remove('mobile-nav-open');
        }
    });
})();


/* ═══════════════════════════════════════════
   2. INSTANT PAGE TRANSITION (Snappy & Ringan)
   ═══════════════════════════════════════════ */
// Dibiarkan navigasi native browser tanpa setTimeout/delay buatan agar instan dan responsif.


/* ═══════════════════════════════════════════
   3. ACTIVE MENU & ULTRA-FAST SMOOTH INDICATOR
   ═══════════════════════════════════════════ */
(function () {
    var sidebarMenu = document.querySelector('.sidebar-menu');
    if (!sidebarMenu) return;

    var menuItems = sidebarMenu.querySelectorAll('.menu-item');
    var activeItem = sidebarMenu.querySelector('.menu-item.active');

    var indicator = document.createElement('div');
    indicator.className = 'sidebar-active-indicator';
    sidebarMenu.appendChild(indicator);

    var rafId = null;

    function updateIndicator(target, animate) {
        if (!target) {
            indicator.style.opacity = '0';
            return;
        }

        if (rafId) cancelAnimationFrame(rafId);
        rafId = requestAnimationFrame(function () {
            var menuRect = sidebarMenu.getBoundingClientRect();
            var targetRect = target.getBoundingClientRect();
            var topPos = targetRect.top - menuRect.top + sidebarMenu.scrollTop;

            if (animate) {
                indicator.style.transition = 'transform 0.16s cubic-bezier(0.2, 0, 0, 1), height 0.16s ease, opacity 0.12s ease';
            } else {
                indicator.style.transition = 'none';
            }

            indicator.style.transform = 'translate3d(0, ' + topPos + 'px, 0)';
            indicator.style.height = targetRect.height + 'px';
            indicator.style.opacity = '1';
        });
    }

    if (activeItem) {
        requestAnimationFrame(function () {
            updateIndicator(activeItem, false);
        });
    }

    menuItems.forEach(function (item) {
        item.addEventListener('mouseenter', function () {
            updateIndicator(item, true);
        });
    });

    sidebarMenu.addEventListener('mouseleave', function () {
        var currentActive = sidebarMenu.querySelector('.menu-item.active');
        updateIndicator(currentActive, true);
    });

    window.addEventListener('resize', function () {
        var currentActive = sidebarMenu.querySelector('.menu-item.active');
        if (currentActive) {
            updateIndicator(currentActive, false);
        }
    }, { passive: true });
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


/* ═══════════════════════════════════════════
   6. GLOBAL CLICKABLE ROWS & CARDS
   Klik baris tabel atau kartu mobile langsung membuka detail
   ═══════════════════════════════════════════ */
(function () {
    function initClickableElements() {
        var clickableRows = document.querySelectorAll('tr[data-href], .clickable-row[data-href], .clickable-card[data-href]');

        clickableRows.forEach(function (row) {
            // Hindari inisialisasi ganda
            if (row.dataset.clickableBound) return;
            row.dataset.clickableBound = 'true';

            // Berikan tabindex jika belum ada agar bisa diakses keyboard
            if (!row.hasAttribute('tabindex')) {
                row.setAttribute('tabindex', '0');
            }

            // Keyboard navigation (Enter)
            row.addEventListener('keydown', function (e) {
                if (e.key === 'Enter') {
                    // Cek jika fokus bukan pada child interaktif
                    var interactive = e.target.closest('a, button, input, select, textarea, label, [role="button"]');
                    if (interactive && interactive !== row) {
                        return;
                    }
                    var url = row.getAttribute('data-href');
                    if (url) {
                        e.preventDefault();
                        window.location.href = url;
                    }
                }
            });

            // Click navigation
            row.addEventListener('click', function (e) {
                // Cek jika klik berasal dari elemen interaktif (tombol, tautan, form, dropdown, dsb.)
                var interactive = e.target.closest('a, button, input, select, textarea, label, [role="button"], [onclick], .btn, .dropdown, form');
                if (interactive && interactive !== row) {
                    return;
                }

                var url = row.getAttribute('data-href');
                if (!url) return;

                // Dukung Ctrl-Click, Cmd-Click, Shift-Click atau middle click untuk tab baru
                if (e.ctrlKey || e.metaKey || e.button === 1) {
                    window.open(url, '_blank');
                } else if (e.button === 0) {
                    window.location.href = url;
                }
            });

            // Dukung middle click (auxclick)
            row.addEventListener('auxclick', function (e) {
                if (e.button === 1) {
                    var interactive = e.target.closest('a, button, input, select, textarea, label, [role="button"], [onclick], .btn, .dropdown, form');
                    if (interactive && interactive !== row) {
                        return;
                    }
                    var url = row.getAttribute('data-href');
                    if (url) {
                        e.preventDefault();
                        window.open(url, '_blank');
                    }
                }
            });
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initClickableElements);
    } else {
        initClickableElements();
    }
})();


