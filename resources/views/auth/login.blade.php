<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk — ARSITA UIN Siber Syekh Nurjati Cirebon</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/img/logo.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Plus Jakarta Sans', 'sans-serif'],
                    },
                    colors: {
                        brand: {
                            800: '#064e3b',
                            900: '#053e2f',
                        }
                    }
                }
            }
        }
    </script>
    <style>
        body.login-page {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #eceef0;
        }
        .login-left-panel {
            container-type: inline-size;
            overflow: hidden;
            padding-left: 5%;
            padding-right: 5%;
            background: radial-gradient(ellipse 95% 75% at 50% 35%, #78a99a 0%, #a3d1c2 45%, #e3f2ec 76%, #f4faf7 100%);
        }
        .login-arsita-title {
            font-size: clamp(2.6rem, 5.7vw, 5.3rem);
            font-size: clamp(2.6rem, 18cqw, 9rem);
            font-weight: 800;
            letter-spacing: -0.03em;
            line-height: 0.95;
            white-space: nowrap;
            text-shadow: 0 4px 28px rgba(255, 255, 255, 0.45), 0 2px 12px rgba(15, 23, 42, 0.08);
        }
        .login-arsita-subtitle {
            font-size: clamp(0.85rem, 1.3vw, 1.25rem);
            font-size: clamp(0.85rem, 2.8cqw, 1.35rem);
        }
        .login-right-panel {
            background-color: #fafaf6;
        }
        .login-modal {
            opacity: 0;
            transition: opacity 200ms ease;
        }
        .login-modal.is-open {
            opacity: 1;
        }
        .login-modal-card {
            opacity: 0;
            transform: translateY(12px) scale(0.96);
            transition: opacity 250ms cubic-bezier(0.16, 1, 0.3, 1), transform 250ms cubic-bezier(0.16, 1, 0.3, 1);
        }
        .login-modal.is-open .login-modal-card {
            opacity: 1;
            transform: translateY(0) scale(1);
        }
        .login-modal.is-closing {
            opacity: 0;
            transition: opacity 180ms ease;
        }
        .login-modal.is-closing .login-modal-card {
            opacity: 0;
            transform: translateY(12px) scale(0.96);
            transition: opacity 180ms ease, transform 180ms ease;
        }
        @media (prefers-reduced-motion: reduce) {
            .login-modal,
            .login-modal-card,
            .login-modal.is-closing,
            .login-modal.is-closing .login-modal-card {
                transition: none !important;
                transform: none !important;
            }
        }
    </style>
</head>
<body class="login-page min-h-screen flex items-center justify-center p-4 sm:p-6 md:p-10 antialiased text-slate-800">

    <main class="w-full max-w-[1100px] min-h-[640px] rounded-[24px] overflow-hidden shadow-[0_24px_60px_-15px_rgba(15,23,42,0.14)] grid grid-cols-1 md:grid-cols-2 bg-white">

        {{-- Panel Kiri --}}
        <section class="login-left-panel hidden md:flex flex-col justify-between p-10 lg:p-14 text-white relative">
            <div></div>

            <div class="my-auto text-center">
                <h1 class="login-arsita-title text-white">
                    ARSITA
                </h1>
                <p class="login-arsita-subtitle mt-3 font-semibold text-white/95 tracking-wide md:whitespace-nowrap">
                    Arsip Surat Instansi Terintegrasi Antarunit
                </p>
            </div>

            <div class="flex items-center gap-6 text-xs font-semibold text-[#0b4f3f]">
                <a href="#kebijakan-privasi" data-modal-target="modal-kebijakan-privasi" class="hover:underline transition-colors">Kebijakan Privasi</a>
                <a href="#panduan-operasional" data-modal-target="modal-panduan-operasional" class="hover:underline transition-colors">Panduan Operasional</a>
            </div>
        </section>

        {{-- Panel Kanan --}}
        <section class="login-right-panel flex flex-col justify-between p-8 sm:p-12 lg:p-14">

            {{-- Header Brand --}}
            <div class="flex items-center gap-3.5">
                <div class="w-11 h-11 rounded-xl bg-white border border-slate-200/80 shadow-sm flex items-center justify-center p-1.5 shrink-0">
                    <img src="{{ asset('assets/img/logo.png') }}" alt="Logo ARSITA" class="w-full h-full object-contain">
                </div>
                <div>
                    <div class="text-base font-extrabold tracking-tight text-slate-900 leading-tight">ARSITA</div>
                    <div class="text-xs text-slate-500 font-medium">UIN Siber Syekh Nurjati Cirebon</div>
                </div>
            </div>

            {{-- Form Login --}}
            <div class="my-auto py-8 max-w-md w-full mx-auto">
                <h2 class="text-2xl sm:text-[26px] font-extrabold text-slate-900 tracking-tight">
                    Masuk ke Akun Anda
                </h2>
                <p class="mt-1.5 text-sm text-slate-500 leading-relaxed">
                    Silakan masukkan username dan kata sandi Anda untuk melanjutkan.
                </p>

                @if (session('status'))
                    <div class="mt-5 rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800">
                        {{ session('status') }}
                    </div>
                @endif

                @if (session('success'))
                    <div class="mt-5 rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800">
                        {{ session('success') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div class="mt-5 rounded-xl bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-700">
                        <ul class="list-disc list-inside space-y-1">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('login') }}" class="mt-7 space-y-4">
                    @csrf

                    <div>
                        <label for="username" class="block text-[11px] font-bold tracking-wider uppercase text-slate-600 mb-1.5">
                            USERNAME
                        </label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z"/>
                                </svg>
                            </span>
                            <input
                                id="username"
                                type="text"
                                name="username"
                                value="{{ old('username') }}"
                                required
                                autofocus
                                autocomplete="username"
                                placeholder="Masukkan username Anda"
                                class="w-full pl-10 pr-4 py-2.5 text-sm bg-white border border-slate-200 rounded-xl text-slate-800 placeholder-slate-400 focus:border-brand-800 focus:ring-2 focus:ring-brand-800/15 transition"
                            >
                        </div>
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label for="password" class="block text-[11px] font-bold tracking-wider uppercase text-slate-600">
                                KATA SANDI
                            </label>
                            <a href="#lupa-kata-sandi" data-modal-target="modal-lupa-sandi" class="text-xs font-semibold text-teal-700 hover:text-teal-800 transition-colors">
                                Lupa Kata Sandi?
                            </a>
                        </div>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z"/>
                                </svg>
                            </span>
                            <input
                                id="password"
                                type="password"
                                name="password"
                                required
                                autocomplete="current-password"
                                placeholder="Masukkan kata sandi akun"
                                class="w-full pl-10 pr-10 py-2.5 text-sm bg-white border border-slate-200 rounded-xl text-slate-800 placeholder-slate-400 focus:border-brand-800 focus:ring-2 focus:ring-brand-800/15 transition"
                            >
                            <button
                                type="button"
                                id="toggle-password-btn"
                                aria-label="Tampilkan atau sembunyikan kata sandi"
                                class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 hover:text-slate-600 transition-colors"
                            >
                                <svg id="eye-icon" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <div class="flex items-center pt-0.5">
                        <label class="inline-flex items-center gap-2 text-xs text-slate-600 cursor-pointer select-none">
                            <input type="checkbox" name="remember" class="w-3.5 h-3.5 rounded text-brand-800 border-slate-300 focus:ring-brand-800/30">
                            <span>Ingat sesi login saya</span>
                        </label>
                    </div>

                    <button
                        type="submit"
                        class="w-full py-3 px-4 rounded-xl bg-brand-800 hover:bg-brand-900 text-white text-sm font-semibold shadow-md shadow-emerald-950/15 flex items-center justify-center gap-2 transition-colors"
                    >
                        <span>Masuk ke Sistem</span>
                        <span aria-hidden="true">→</span>
                    </button>
                </form>
            </div>

            {{-- Footer Panel Kanan --}}
            <div class="pt-5 border-t border-slate-200/80 flex items-center gap-2.5 text-xs text-slate-500">
                <a href="#panduan-pengguna" data-modal-target="modal-panduan-pengguna" class="hover:text-slate-700 transition-colors">Panduan Pengguna</a>
                <span aria-hidden="true">•</span>
                <a href="#kebijakan-privasi" data-modal-target="modal-kebijakan-privasi" class="hover:text-slate-700 transition-colors">Kebijakan Privasi</a>
            </div>
        </section>

    </main>

    {{-- Modal 1: Lupa Kata Sandi? --}}
    <div id="modal-lupa-sandi" class="login-modal fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-[2px] p-4" role="dialog" aria-modal="true" aria-labelledby="modal-lupa-sandi-title">
        <div class="login-modal-card bg-white rounded-2xl shadow-2xl max-w-lg w-full overflow-hidden border border-slate-200/80">
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100">
                <h3 id="modal-lupa-sandi-title" class="text-base font-bold text-slate-900">Lupa Kata Sandi?</h3>
                <button type="button" data-modal-close class="w-8 h-8 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 flex items-center justify-center transition-colors" aria-label="Tutup">✕</button>
            </div>
            <div class="px-6 py-5 max-h-[75vh] overflow-y-auto text-sm text-slate-600 leading-relaxed">
                <p>Silakan hubungi UPT TIK / PUSTIKOM UIN Siber Syekh Nurjati Cirebon melalui email pustikom@uinssc.ac.id untuk mengatur ulang kata sandi Anda. Pengaturan ulang dilakukan secara manual oleh administrator.</p>
            </div>
            <div class="px-6 py-3.5 bg-slate-50 border-t border-slate-100 flex justify-end">
                <button type="button" data-modal-close class="px-4 py-2 rounded-xl bg-brand-800 hover:bg-brand-900 text-white text-xs font-semibold transition-colors">Tutup</button>
            </div>
        </div>
    </div>

    {{-- Modal 2: Kebijakan Privasi --}}
    <div id="modal-kebijakan-privasi" class="login-modal fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-[2px] p-4" role="dialog" aria-modal="true" aria-labelledby="modal-kebijakan-privasi-title">
        <div class="login-modal-card bg-white rounded-2xl shadow-2xl max-w-lg w-full overflow-hidden border border-slate-200/80">
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100">
                <h3 id="modal-kebijakan-privasi-title" class="text-base font-bold text-slate-900">Kebijakan Privasi</h3>
                <button type="button" data-modal-close class="w-8 h-8 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 flex items-center justify-center transition-colors" aria-label="Tutup">✕</button>
            </div>
            <div class="px-6 py-5 max-h-[75vh] overflow-y-auto text-sm text-slate-600 leading-relaxed">
                <ol class="list-decimal list-outside pl-5 space-y-2.5">
                    <li><strong>Data yang dikelola.</strong> ARSITA menyimpan data akun pegawai (username, nama jabatan, unit) serta data surat dan arsip kedinasan.</li>
                    <li><strong>Tujuan penggunaan.</strong> Data hanya digunakan untuk kegiatan persuratan di lingkungan UIN Siber Syekh Nurjati Cirebon, yaitu surat masuk, surat keluar, persetujuan, disposisi, dan pengarsipan.</li>
                    <li><strong>Pembatasan akses.</strong> Setiap pengguna hanya dapat melihat dan mengelola data sesuai peran, unit, dan kewenangannya.</li>
                    <li><strong>Keamanan.</strong> Kata sandi disimpan dalam bentuk terenkripsi dan tidak dapat dilihat oleh siapa pun, termasuk administrator.</li>
                    <li><strong>Tanggung jawab pengguna.</strong> Jaga kerahasiaan kata sandi, jangan berbagi akun, dan keluar dari sistem setelah selesai, terutama di perangkat bersama.</li>
                    <li><strong>Pembagian data.</strong> Data tidak dibagikan kepada pihak di luar lingkungan kampus kecuali untuk kepentingan kedinasan yang sah.</li>
                    <li><strong>Pertanyaan.</strong> Hubungi UPT TIK / PUSTIKOM melalui pustikom@uinssc.ac.id.</li>
                </ol>
            </div>
            <div class="px-6 py-3.5 bg-slate-50 border-t border-slate-100 flex justify-end">
                <button type="button" data-modal-close class="px-4 py-2 rounded-xl bg-brand-800 hover:bg-brand-900 text-white text-xs font-semibold transition-colors">Tutup</button>
            </div>
        </div>
    </div>

    {{-- Modal 3: Panduan Pengguna --}}
    <div id="modal-panduan-pengguna" class="login-modal fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-[2px] p-4" role="dialog" aria-modal="true" aria-labelledby="modal-panduan-pengguna-title">
        <div class="login-modal-card bg-white rounded-2xl shadow-2xl max-w-lg w-full overflow-hidden border border-slate-200/80">
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100">
                <h3 id="modal-panduan-pengguna-title" class="text-base font-bold text-slate-900">Panduan Pengguna</h3>
                <button type="button" data-modal-close class="w-8 h-8 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 flex items-center justify-center transition-colors" aria-label="Tutup">✕</button>
            </div>
            <div class="px-6 py-5 max-h-[75vh] overflow-y-auto text-sm text-slate-600 leading-relaxed">
                <ol class="list-decimal list-outside pl-5 space-y-2.5">
                    <li><strong>Masuk.</strong> Isi username dan kata sandi Anda, lalu klik "Masuk ke Sistem". Centang "Ingat sesi login saya" hanya di perangkat pribadi.</li>
                    <li><strong>Dashboard.</strong> Setelah masuk, ringkasan pekerjaan Anda tampil di dashboard. Menu di sisi kiri menyesuaikan peran.</li>
                    <li><strong>Staf TU.</strong> Mengelola surat masuk, membuat surat keluar, mencetak, dan mengarsipkan.</li>
                    <li><strong>Pimpinan.</strong> Memeriksa surat yang menunggu persetujuan, memberi paraf atau persetujuan, dan memberi disposisi.</li>
                    <li><strong>Administrator.</strong> Memantau seluruh aktivitas serta mengelola pengguna, unit organisasi, pengaturan, dan laporan.</li>
                    <li><strong>Notifikasi.</strong> Ikon notifikasi menampilkan surat atau tindakan yang menunggu Anda.</li>
                    <li><strong>Lupa kata sandi.</strong> Klik "Lupa Kata Sandi?" lalu hubungi UPT TIK.</li>
                    <li><strong>Keluar.</strong> Gunakan menu logout setelah selesai.</li>
                </ol>
            </div>
            <div class="px-6 py-3.5 bg-slate-50 border-t border-slate-100 flex justify-end">
                <button type="button" data-modal-close class="px-4 py-2 rounded-xl bg-brand-800 hover:bg-brand-900 text-white text-xs font-semibold transition-colors">Tutup</button>
            </div>
        </div>
    </div>

    {{-- Modal 4: Panduan Operasional --}}
    <div id="modal-panduan-operasional" class="login-modal fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-[2px] p-4" role="dialog" aria-modal="true" aria-labelledby="modal-panduan-operasional-title">
        <div class="login-modal-card bg-white rounded-2xl shadow-2xl max-w-lg w-full overflow-hidden border border-slate-200/80">
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100">
                <h3 id="modal-panduan-operasional-title" class="text-base font-bold text-slate-900">Panduan Operasional</h3>
                <button type="button" data-modal-close class="w-8 h-8 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 flex items-center justify-center transition-colors" aria-label="Tutup">✕</button>
            </div>
            <div class="px-6 py-5 max-h-[75vh] overflow-y-auto text-sm text-slate-600 leading-relaxed">
                <ol class="list-decimal list-outside pl-5 space-y-2.5">
                    <li><strong>Surat keluar.</strong> Staf TU membuat surat, lalu surat diproses sesuai unit: Prodi satu tahap persetujuan; Fakultas, Staf TU memilih penandatangan (Dekan atau Wakil Dekan); Rektorat, paraf berjenjang sesuai urutan jabatan. Jika ditolak, surat diperbaiki dan diajukan ulang.</li>
                    <li><strong>Penomoran.</strong> Nomor surat dibuat otomatis oleh sistem setelah surat disetujui dan tidak dapat diubah manual.</li>
                    <li><strong>Surat masuk.</strong> Staf TU Fakultas atau Rektorat menginput surat masuk dan memilih pimpinan penerima. Hanya pimpinan terpilih yang dapat melihat dan memberi disposisi.</li>
                    <li><strong>Disposisi.</strong> Setelah didisposisikan, surat tidak dapat didisposisikan lagi dan tercatat siapa yang telah memberi disposisi.</li>
                    <li><strong>Arsip.</strong> Surat yang sudah selesai tersimpan di arsip dan dapat dicari kembali.</li>
                    <li><strong>Administrator.</strong> Hanya memantau dan mengelola data master, tidak ikut memproses surat.</li>
                </ol>
            </div>
            <div class="px-6 py-3.5 bg-slate-50 border-t border-slate-100 flex justify-end">
                <button type="button" data-modal-close class="px-4 py-2 rounded-xl bg-brand-800 hover:bg-brand-900 text-white text-xs font-semibold transition-colors">Tutup</button>
            </div>
        </div>
    </div>

    <script>
        (function () {
            var toggleBtn = document.getElementById('toggle-password-btn');
            var passwordInput = document.getElementById('password');
            if (toggleBtn && passwordInput) {
                toggleBtn.addEventListener('click', function () {
                    var isPassword = passwordInput.getAttribute('type') === 'password';
                    passwordInput.setAttribute('type', isPassword ? 'text' : 'password');
                });
            }

            var activeModal = null;
            var lastTrigger = null;
            var closeTimer = null;
            var prefersReducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            function finishClose(modal) {
                modal.classList.add('hidden');
                modal.classList.remove('flex', 'is-open', 'is-closing');
                if (activeModal === modal) {
                    activeModal = null;
                }
                if (lastTrigger && typeof lastTrigger.focus === 'function') {
                    lastTrigger.focus();
                    lastTrigger = null;
                }
            }

            function closeAllModals(immediate) {
                if (closeTimer) {
                    clearTimeout(closeTimer);
                    closeTimer = null;
                }
                document.querySelectorAll('.login-modal').forEach(function (modal) {
                    if (modal.classList.contains('hidden')) {
                        return;
                    }
                    if (immediate || prefersReducedMotion) {
                        finishClose(modal);
                    } else {
                        modal.classList.remove('is-open');
                        modal.classList.add('is-closing');
                        closeTimer = setTimeout(function () {
                            finishClose(modal);
                            closeTimer = null;
                        }, 180);
                    }
                });
            }

            document.querySelectorAll('[data-modal-target]').forEach(function (trigger) {
                trigger.addEventListener('click', function (e) {
                    e.preventDefault();
                    var targetId = trigger.getAttribute('data-modal-target');
                    var modal = document.getElementById(targetId);
                    if (!modal) {
                        return;
                    }
                    closeAllModals(true);
                    lastTrigger = trigger;
                    activeModal = modal;
                    modal.classList.remove('hidden', 'is-closing');
                    modal.classList.add('flex');
                    if (prefersReducedMotion) {
                        modal.classList.add('is-open');
                    } else {
                        requestAnimationFrame(function () {
                            requestAnimationFrame(function () {
                                modal.classList.add('is-open');
                            });
                        });
                    }
                    var closeBtn = modal.querySelector('[data-modal-close]');
                    if (closeBtn) {
                        closeBtn.focus();
                    }
                });
            });

            document.querySelectorAll('[data-modal-close]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    closeAllModals(false);
                });
            });

            document.querySelectorAll('.login-modal').forEach(function (modal) {
                modal.addEventListener('click', function (e) {
                    if (e.target === modal) {
                        closeAllModals(false);
                    }
                });
            });

            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && activeModal) {
                    closeAllModals(false);
                }
            });
        })();
    </script>
</body>
</html>
