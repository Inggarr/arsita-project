<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <title>ARSITA — Portal Autentikasi Persuratan Terintegrasi</title>
    <!-- Google Fonts: Plus Jakarta Sans -->
    <link href="https://fonts.googleapis.com" rel="preconnect">
    <link crossorigin="" href="https://fonts.gstatic.com" rel="preconnect">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&amp;display=swap" rel="stylesheet">
    <!-- Tailwind CSS CDN with forms and container queries -->
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <script>
        tailwind.config = {
          theme: {
            extend: {
              fontFamily: {
                sans: ['"Plus Jakarta Sans"', 'sans-serif'],
              },
              colors: {
                brand: {
                  50: '#ecfdf5',
                  100: '#d1fae5',
                  200: '#a7f3d0',
                  300: '#6ee7b7',
                  400: '#34d399',
                  500: '#10b981',
                  600: '#059669',
                  700: '#047857',
                  800: '#065f46',
                  900: '#064e3b',
                  950: '#022c22',
                },
                warm: {
                  surface: '#FBF9F5',
                  border: '#E8E5DF',
                  subtle: '#F0ECE4',
                }
              }
            }
          }
        }
    </script>
    <style data-purpose="custom-enhancements">
        /* Subtle organic motion gradient imitating deep botanical copilot background */
        .nature-gradient-canvas {
          background: radial-gradient(circle at 20% 20%, #15803d 0%, #064e3b 45%, #022c22 90%),
                      radial-gradient(circle at 80% 80%, #047857 0%, transparent 60%),
                      radial-gradient(circle at 50% 50%, #059669 0%, transparent 70%);
          background-size: cover;
        }
        
        /* Soft pill drop shadow mimicking Copilot buttons */
        .btn-pill-shadow {
          box-shadow: 0 2px 10px -2px rgba(18, 43, 30, 0.06), 0 1px 3px rgba(0, 0, 0, 0.04);
        }
        .btn-pill-shadow:hover {
          box-shadow: 0 8px 20px -4px rgba(18, 43, 30, 0.12), 0 2px 6px rgba(0, 0, 0, 0.06);
        }

        /* Noise texture overlay for high-end tactile feel */
        .bg-noise {
          background-image: radial-gradient(rgba(255, 255, 255, 0.08) 1px, transparent 0);
          background-size: 24px 24px;
        }

        /* Scrollbar styling for demo accounts modal */
        .custom-scrollbar::-webkit-scrollbar {
          width: 6px;
        }
        .custom-scrollbar::-webkit-scrollbar-track {
          background: #f1f5f9;
          border-radius: 4px;
        }
        .custom-scrollbar::-webkit-scrollbar-thumb {
          background: #cbd5e1;
          border-radius: 4px;
        }
        .custom-scrollbar::-webkit-scrollbar-thumb:hover {
          background: #94a3b8;
        }
    </style>
</head>
<body class="font-sans antialiased text-stone-800 bg-[#E8E6E1] flex items-center justify-center min-h-screen p-4 sm:p-6 lg:p-8">
<!-- BEGIN: MainContainer -->
<!-- Outer Window Shell: ukuran lebih ramping/compact, proporsi tinggi (panjang kebawah) melebihi lebar -->
<main class="w-full max-w-[840px] min-h-[580px] md:min-h-[640px] bg-white rounded-2xl md:rounded-3xl shadow-[0_20px_50px_-10px_rgba(0,0,0,0.14),0_0_0_1px_rgba(0,0,0,0.05)] overflow-hidden flex flex-col md:flex-row relative border border-stone-200/80 my-auto" data-purpose="authentication-window">

<!-- BEGIN: LeftAuthenticationPortal -->
<!-- Left Column: Warm Light Surface Authentication Experience -->
<section class="hidden md:flex md:w-[48%] relative overflow-hidden flex-col justify-between p-6 lg:p-8 bg-[#F8FAF9] select-none border-r border-stone-200/80" data-purpose="ambient-brand-canvas">
  <!-- Glowing mint airy background with soft layered orbs -->
  <div class="absolute inset-0 bg-[#e8f7f0] pointer-events-none" style="background: radial-gradient(circle at 50% 45%, rgb(189, 243, 219) 0%, rgb(212, 248, 232) 35%, rgb(230, 251, 241) 60%, rgb(244, 253, 248) 85%, rgb(255, 255, 255) 100%);"></div>
  <div class="absolute top-1/4 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[620px] h-[520px] rounded-full blur-[80px] pointer-events-none" style="background: radial-gradient(circle, rgba(167, 243, 208, 0.85) 0%, rgba(198, 246, 225, 0.5) 50%, rgba(255, 255, 255, 0) 75%);"></div>
  <div class="absolute bottom-10 left-1/3 -translate-x-1/2 w-[480px] h-[480px] rounded-full blur-[100px] pointer-events-none" style="background: radial-gradient(circle, rgba(147, 240, 198, 0.6) 0%, rgba(209, 250, 229, 0.4) 50%, rgba(255, 255, 255, 0) 80%);"></div>

  <!-- Top Window Control Icons (translucent as in mockup) -->
  <div class="w-full flex items-center justify-end z-20 text-white/50 pr-1">
    <div class="flex items-center gap-3.5 text-xs select-none">
      <button type="button" class="text-white/60 hover:text-white transition-colors focus:outline-none" title="Pop out">
        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path></svg>
      </button>
      <button type="button" class="text-white/60 hover:text-white transition-colors focus:outline-none" title="Minimize">
        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 12H5"></path></svg>
      </button>
      <button type="button" class="text-white/60 hover:text-white transition-colors focus:outline-none" title="Maximize">
        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><rect width="18" height="18" x="3" y="3" rx="1" stroke-width="1.8"></rect></svg>
      </button>
      <button type="button" class="text-white/60 hover:text-white transition-colors focus:outline-none" title="Close">
        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M6 18L18 6M6 6l12 12"></path></svg>
      </button>
    </div>
  </div>

  <!-- Center Branding: ARSITA Title, Subtitle, and Pills -->
  <div class="my-auto z-10 w-full max-w-[320px] mx-auto flex flex-col items-center text-center py-4">
    <h1 class="text-6xl lg:text-7xl font-extrabold tracking-tight text-white select-none leading-none drop-shadow-[0_8px_16px_rgba(0,80,50,0.12)]" style="text-shadow: 0 4px 24px rgba(0, 100, 60, 0.14), 0 1px 2px rgba(255, 255, 255, 0.6);">ARSITA</h1>
    
    <div class="mt-4 flex flex-col items-center justify-center space-y-1">
      <p class="text-white/95 font-medium text-xs lg:text-[13px] tracking-wide drop-shadow-[0_1px_3px_rgba(0,60,40,0.15)] leading-snug">Sistem Tata Kelola Arsip &amp; Persuratan Instansi</p>
      <p class="text-white/95 font-medium text-xs lg:text-[13px] tracking-wide drop-shadow-[0_1px_3px_rgba(0,60,40,0.15)] leading-snug">Terintegrasi Antarunit</p>
    </div>
    
    <div class="mt-5 flex flex-col items-center justify-center gap-2 w-full max-w-[240px]">
      <div class="bg-white/35 backdrop-blur-md text-white text-[11px] px-3 py-1.5 rounded-full inline-flex items-center justify-center gap-1.5 border border-white/50 shadow-sm w-full">
        <span class="w-1.5 h-1.5 rounded-full bg-emerald-300 shadow-[0_0_8px_rgba(110,231,183,0.8)]"></span>
        <span class="font-medium tracking-wide drop-shadow-[0_1px_2px_rgba(0,0,0,0.06)]">12 Fakultas &amp; Lembaga</span>
      </div>
      <div class="bg-white/35 backdrop-blur-md text-white text-[11px] px-3 py-1.5 rounded-full inline-flex items-center justify-center border border-white/50 shadow-sm w-full">
        <span class="font-medium tracking-wide drop-shadow-[0_1px_2px_rgba(0,0,0,0.06)]">TTE BSrE Terverifikasi</span>
      </div>
    </div>

    <!-- Tombol Akun Uji Coba (Mempertahankan Akun Uji Coba untuk Pengujian) -->
    <div class="mt-6">
      <button type="button" onclick="toggleDemoModal(true)" class="bg-white/50 hover:bg-white/80 backdrop-blur-md text-emerald-950 text-xs px-4 py-2 rounded-full inline-flex items-center gap-2 border border-white/70 shadow-sm transition-all hover:scale-105 cursor-pointer font-semibold">
        <svg class="w-3.5 h-3.5 text-emerald-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
        <span>Buka Akun Uji Coba Cepat</span>
        <svg class="w-3 h-3 text-emerald-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
      </button>
    </div>
  </div>

  <!-- Bottom Footer Bar -->
  <div class="w-full flex items-center justify-between text-xs text-white/70 z-10 pt-6">
    <span class="font-normal tracking-wide drop-shadow-[0_1px_2px_rgba(0,0,0,0.05)]">Pusat Data dan Teknologi Informasi (PDTI) © 2025</span>
    <div class="flex items-center gap-2 font-normal">
      <a class="hover:text-white transition-colors drop-shadow-[0_1px_2px_rgba(0,0,0,0.05)]" href="#">Kebijakan Privasi</a>
      <span class="">•</span>
      <a class="hover:text-white transition-colors drop-shadow-[0_1px_2px_rgba(0,0,0,0.05)]" href="#">Panduan Operasional</a>
    </div>
  </div>
</section>
<!-- END: LeftAuthenticationPortal -->

<!-- BEGIN: RightAtmosphericShowcase -->
<!-- Right Column: Authentication Panel -->
<section class="w-full md:w-[52%] bg-[#FAF9F5] flex flex-col justify-between overflow-y-auto px-6 sm:px-8 md:px-9 lg:px-10 py-7 md:py-8 z-10 scrollbar-none" data-purpose="auth-interaction-panel">
  
  <header class="w-full flex items-center justify-between">
    <div class="flex items-center gap-3">
      <div class="w-10 h-10 rounded-xl bg-brand-900 text-white flex items-center justify-center shadow-sm shadow-brand-900/20">
        <svg class="w-5 h-5 text-emerald-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"></path>
        </svg>
      </div>
      <div>
        <span class="font-bold text-lg tracking-tight text-brand-950 block leading-tight">ARSITA</span>
        <p class="text-[11px] text-stone-500 font-medium tracking-tight">UIN Siber Syekh Nurjati Cirebon</p>
      </div>
    </div>
    <!-- Tombol Akun Uji Coba untuk Mobile/Tablet -->
    <div class="md:hidden">
      <button type="button" onclick="toggleDemoModal(true)" class="text-xs bg-emerald-100 text-emerald-800 font-medium px-3 py-1.5 rounded-lg border border-emerald-200">
        Akun Demo
      </button>
    </div>
  </header>

  <div class="my-auto py-8 max-w-[400px] w-full mx-auto">
    <div class="mb-8">
      <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-stone-900 mb-2">Masuk ke Akun Anda</h1>
      <p class="text-stone-600 text-sm leading-relaxed font-normal">Silakan masukkan NIP dan kata sandi Anda untuk melanjutkan.</p>
    </div>

    @if($errors->any())
      <div class="mb-4 p-3 bg-red-50 border border-red-200 rounded-xl text-red-700 text-xs flex items-center gap-2">
        <svg class="w-4 h-4 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path></svg>
        <span>{{ $errors->first() }}</span>
      </div>
    @endif

    @if(session('success'))
      <div class="mb-4 p-3 bg-emerald-50 border border-emerald-200 rounded-xl text-emerald-800 text-xs flex items-center gap-2">
        <svg class="w-4 h-4 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg>
        <span>{{ session('success') }}</span>
      </div>
    @endif

    <form method="POST" action="{{ route('login') }}" class="space-y-4" data-purpose="credential-form">
      @csrf
      <div>
        <label class="block text-xs font-semibold uppercase tracking-wider text-stone-700 mb-1.5" for="nip">NIP / Nomor Identitas Pegawai</label>
        <div class="relative">
          <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-stone-400">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"></path></svg>
          </div>
          <input 
            class="w-full pl-10 pr-4 py-2.5 bg-white border border-stone-200 rounded-xl text-stone-800 placeholder-stone-400 text-sm focus:outline-none focus:ring-2 focus:ring-brand-700/20 focus:border-brand-700 transition-all shadow-sm" 
            id="nip" 
            name="username" 
            value="{{ old('username', 'admin_rektorat') }}" 
            placeholder="Contoh: 197405102000031002" 
            type="text"
            required
            autofocus
          >
        </div>
      </div>

      <div>
        <div class="flex items-center justify-between mb-1.5">
          <label class="block text-xs font-semibold uppercase tracking-wider text-stone-700" for="password">Kata Sandi</label>
          <a class="text-xs font-medium text-brand-700 hover:text-brand-900 transition-colors" href="#" onclick="alert('Silakan hubungi Administrator atau Layanan TI untuk reset kata sandi.'); return false;">Lupa Kata Sandi?</a>
        </div>
        <div class="relative">
          <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-stone-400">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"></path></svg>
          </div>
          <input 
            class="w-full pl-10 pr-10 py-2.5 bg-white border border-stone-200 rounded-xl text-stone-800 placeholder-stone-400 text-sm focus:outline-none focus:ring-2 focus:ring-brand-700/20 focus:border-brand-700 transition-all shadow-sm" 
            id="password" 
            name="password" 
            value="password123" 
            placeholder="Masukkan kata sandi akun" 
            type="password"
            required
          >
          <button 
            type="button" 
            onclick="togglePassword()" 
            class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-stone-400 hover:text-stone-600 focus:outline-none cursor-pointer"
            aria-label="Tampilkan / Sembunyikan Kata Sandi"
          >
            <svg id="eyeIcon" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"></path>
              <path d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"></path>
            </svg>
          </button>
        </div>
      </div>

      <div class="flex items-center justify-between pt-1">
        <label class="flex items-center gap-2 cursor-pointer select-none">
          <input name="remember" class="w-4 h-4 rounded text-brand-800 border-stone-300 focus:ring-brand-700 focus:ring-offset-0 transition" type="checkbox">
          <span class="text-xs text-stone-600">Ingat sesi login saya</span>
        </label>
      </div>

      <button class="w-full mt-4 py-3 px-5 bg-brand-900 hover:bg-brand-950 text-white font-semibold rounded-xl flex items-center justify-center gap-2 shadow-lg shadow-brand-900/25 transition-all duration-200 hover:translate-y-[-1px] cursor-pointer" type="submit">
        <span>Masuk ke Sistem</span>
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M14 5l7 7m0 0l-7 7m7-7H3" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"></path></svg>
      </button>
    </form>
  </div>

  <footer class="pt-6 border-t border-stone-200/80 flex flex-col sm:flex-row items-center justify-between text-xs text-stone-500 gap-3">
    <div class="flex items-center gap-1.5 text-stone-500">
      <span>Butuh bantuan akses?</span>
      <a class="font-medium text-brand-700 hover:text-brand-900 hover:underline transition-colors" href="mailto:it-support@uinssc.ac.id">Hubungi Layanan TI</a>
    </div>
    <div class="flex items-center gap-3 text-stone-400">
      <a class="hover:text-stone-700 transition-colors" href="#">Panduan Pengguna</a>
      <span>•</span>
      <a class="hover:text-stone-700 transition-colors" href="#">Kebijakan Privasi</a>
    </div>
  </footer>
</section>
<!-- END: RightAtmosphericShowcase -->

</main>
<!-- END: MainContainer -->

<!-- MODAL AKUN UJI COBA (Demo Accounts Modal) -->
<div id="demoModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-sm hidden p-4">
  <div class="bg-white rounded-2xl shadow-2xl border border-stone-200 max-w-2xl w-full max-h-[85vh] flex flex-col overflow-hidden animate-in fade-in zoom-in-95 duration-150">
    <!-- Header -->
    <div class="px-6 py-4 border-b border-stone-100 flex items-center justify-between bg-stone-50/70">
      <div class="flex items-center gap-2">
        <div class="w-7 h-7 rounded-lg bg-emerald-100 text-emerald-800 flex items-center justify-center">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
        </div>
        <div>
          <h3 class="text-sm font-bold text-stone-900 leading-none">Pilih Akun Uji Coba Cepat</h3>
          <p class="text-[11px] text-stone-500 mt-1">Klik akun di bawah untuk otomatis mengisi NIP/Username & Password.</p>
        </div>
      </div>
      <button type="button" onclick="toggleDemoModal(false)" class="text-stone-400 hover:text-stone-700 p-1 rounded-lg hover:bg-stone-200/50 transition-colors">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
      </button>
    </div>

    <!-- Body Scrollable -->
    <div class="p-6 overflow-y-auto custom-scrollbar space-y-4 max-h-[calc(85vh-130px)] bg-stone-50/30">
      
      <!-- Unit Rektorat -->
      <div class="bg-white rounded-xl p-3.5 border border-stone-200/80 shadow-xs">
        <div class="text-[11px] font-bold uppercase tracking-wider text-emerald-800 mb-2 flex items-center gap-1.5">
          <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path></svg>
          Rektorat & Pimpinan Utama
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
          <button type="button" onclick="isi('admin_rektorat')" class="text-left text-xs px-2.5 py-1.5 rounded-lg border border-stone-200 hover:border-emerald-500 hover:bg-emerald-50 text-stone-700 hover:text-emerald-900 transition-colors truncate">Admin Rektorat</button>
          <button type="button" onclick="isi('staff_rektorat')" class="text-left text-xs px-2.5 py-1.5 rounded-lg border border-stone-200 hover:border-emerald-500 hover:bg-emerald-50 text-stone-700 hover:text-emerald-900 transition-colors truncate">Staff TU Rektorat</button>
          <button type="button" onclick="isi('rektor')" class="text-left text-xs px-2.5 py-1.5 rounded-lg border border-stone-200 hover:border-emerald-500 hover:bg-emerald-50 text-stone-700 hover:text-emerald-900 transition-colors truncate">Rektor (R)</button>
          <button type="button" onclick="isi('warek1')" class="text-left text-xs px-2.5 py-1.5 rounded-lg border border-stone-200 hover:border-emerald-500 hover:bg-emerald-50 text-stone-700 hover:text-emerald-900 transition-colors truncate">Warek I (R.I)</button>
          <button type="button" onclick="isi('warek2')" class="text-left text-xs px-2.5 py-1.5 rounded-lg border border-stone-200 hover:border-emerald-500 hover:bg-emerald-50 text-stone-700 hover:text-emerald-900 transition-colors truncate">Warek II (R.II)</button>
          <button type="button" onclick="isi('warek3')" class="text-left text-xs px-2.5 py-1.5 rounded-lg border border-stone-200 hover:border-emerald-500 hover:bg-emerald-50 text-stone-700 hover:text-emerald-900 transition-colors truncate">Warek III (R.III)</button>
          <button type="button" onclick="isi('kabag')" class="text-left text-xs px-2.5 py-1.5 rounded-lg border border-stone-200 hover:border-emerald-500 hover:bg-emerald-50 text-stone-700 hover:text-emerald-900 transition-colors truncate">Kabag</button>
          <button type="button" onclick="isi('kasubbag')" class="text-left text-xs px-2.5 py-1.5 rounded-lg border border-stone-200 hover:border-emerald-500 hover:bg-emerald-50 text-stone-700 hover:text-emerald-900 transition-colors truncate">Kasubbag TU</button>
        </div>
      </div>

      <!-- Biro AUAK, Senat & Dewan Penyantun -->
      <div class="bg-white rounded-xl p-3.5 border border-stone-200/80 shadow-xs">
        <div class="text-[11px] font-bold uppercase tracking-wider text-emerald-800 mb-2">Biro AUAK, Senat & Dewan</div>
        <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
          <button type="button" onclick="isi('kepala_biro')" class="text-left text-xs px-2.5 py-1.5 rounded-lg border border-stone-200 hover:border-emerald-500 hover:bg-emerald-50 text-stone-700 truncate">Kepala Biro (B)</button>
          <button type="button" onclick="isi('kabag_umum_akademik')" class="text-left text-xs px-2.5 py-1.5 rounded-lg border border-stone-200 hover:border-emerald-500 hover:bg-emerald-50 text-stone-700 truncate">Kabag Umum/Akademik</button>
          <button type="button" onclick="isi('tu_biro')" class="text-left text-xs px-2.5 py-1.5 rounded-lg border border-stone-200 hover:border-emerald-500 hover:bg-emerald-50 text-stone-700 truncate">TU Biro (JF.B)</button>
          <button type="button" onclick="isi('ketua_senat')" class="text-left text-xs px-2.5 py-1.5 rounded-lg border border-stone-200 hover:border-emerald-500 hover:bg-emerald-50 text-stone-700 truncate">Ketua Senat (S)</button>
          <button type="button" onclick="isi('staff_senat')" class="text-left text-xs px-2.5 py-1.5 rounded-lg border border-stone-200 hover:border-emerald-500 hover:bg-emerald-50 text-stone-700 truncate">Staff Senat</button>
          <button type="button" onclick="isi('ketua_dewan_penyantun')" class="text-left text-xs px-2.5 py-1.5 rounded-lg border border-stone-200 hover:border-emerald-500 hover:bg-emerald-50 text-stone-700 truncate">Ketua DP</button>
          <button type="button" onclick="isi('staff_dp')" class="text-left text-xs px-2.5 py-1.5 rounded-lg border border-stone-200 hover:border-emerald-500 hover:bg-emerald-50 text-stone-700 truncate">Staff DP</button>
        </div>
      </div>

      <!-- 1. FITK -->
      <div class="bg-white rounded-xl p-3.5 border border-stone-200/80 shadow-xs">
        <div class="text-[11px] font-bold uppercase tracking-wider text-emerald-800 mb-2">1. Fakultas FITK</div>
        <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
          <button type="button" onclick="isi('dekan')" class="text-left text-xs px-2.5 py-1.5 rounded-lg border border-stone-200 hover:border-emerald-500 hover:bg-emerald-50 text-stone-700 truncate">Dekan FITK (F.I)</button>
          <button type="button" onclick="isi('wadek1_fitk')" class="text-left text-xs px-2.5 py-1.5 rounded-lg border border-stone-200 hover:border-emerald-500 hover:bg-emerald-50 text-stone-700 truncate">Wadek I FITK</button>
          <button type="button" onclick="isi('staff_fakultas')" class="text-left text-xs px-2.5 py-1.5 rounded-lg border border-stone-200 hover:border-emerald-500 hover:bg-emerald-50 text-stone-700 truncate">Staff TU FITK</button>
          <button type="button" onclick="isi('kajur')" class="text-left text-xs px-2.5 py-1.5 rounded-lg border border-stone-200 hover:border-emerald-500 hover:bg-emerald-50 text-stone-700 truncate font-medium text-emerald-700">Kaprodi Informatika</button>
          <button type="button" onclick="isi('staff_prodi')" class="text-left text-xs px-2.5 py-1.5 rounded-lg border border-stone-200 hover:border-emerald-500 hover:bg-emerald-50 text-stone-700 truncate">TU Informatika</button>
          <button type="button" onclick="isi('kaprodi_mat')" class="text-left text-xs px-2.5 py-1.5 rounded-lg border border-stone-200 hover:border-emerald-500 hover:bg-emerald-50 text-stone-700 truncate font-medium text-emerald-700">Kaprodi Matematika</button>
          <button type="button" onclick="isi('tu_mat')" class="text-left text-xs px-2.5 py-1.5 rounded-lg border border-stone-200 hover:border-emerald-500 hover:bg-emerald-50 text-stone-700 truncate">TU Matematika</button>
          <button type="button" onclick="isi('kaprodi_mpi')" class="text-left text-xs px-2.5 py-1.5 rounded-lg border border-stone-200 hover:border-emerald-500 hover:bg-emerald-50 text-stone-700 truncate">Kaprodi MPI</button>
          <button type="button" onclick="isi('tu_mpi')" class="text-left text-xs px-2.5 py-1.5 rounded-lg border border-stone-200 hover:border-emerald-500 hover:bg-emerald-50 text-stone-700 truncate">TU MPI</button>
        </div>
      </div>

      <!-- 2. FEBI -->
      <div class="bg-white rounded-xl p-3.5 border border-stone-200/80 shadow-xs">
        <div class="text-[11px] font-bold uppercase tracking-wider text-emerald-800 mb-2">2. Fakultas FEBI</div>
        <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
          <button type="button" onclick="isi('dekan_febi')" class="text-left text-xs px-2.5 py-1.5 rounded-lg border border-stone-200 hover:border-emerald-500 hover:bg-emerald-50 text-stone-700 truncate">Dekan FEBI</button>
          <button type="button" onclick="isi('staff_febi')" class="text-left text-xs px-2.5 py-1.5 rounded-lg border border-stone-200 hover:border-emerald-500 hover:bg-emerald-50 text-stone-700 truncate">Staff TU FEBI</button>
          <button type="button" onclick="isi('kaprodi_aks')" class="text-left text-xs px-2.5 py-1.5 rounded-lg border border-stone-200 hover:border-emerald-500 hover:bg-emerald-50 text-stone-700 truncate">Kaprodi Akuntansi</button>
          <button type="button" onclick="isi('tu_aks')" class="text-left text-xs px-2.5 py-1.5 rounded-lg border border-stone-200 hover:border-emerald-500 hover:bg-emerald-50 text-stone-700 truncate">TU Akuntansi</button>
        </div>
      </div>

      <!-- 3. Syariah, FDKI, FUA & Unit Lain -->
      <div class="bg-white rounded-xl p-3.5 border border-stone-200/80 shadow-xs">
        <div class="text-[11px] font-bold uppercase tracking-wider text-emerald-800 mb-2">3. Fakultas Lain, Lembaga & UPT</div>
        <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
          <button type="button" onclick="isi('dekan_syariah')" class="text-left text-xs px-2.5 py-1.5 rounded-lg border border-stone-200 hover:border-emerald-500 hover:bg-emerald-50 text-stone-700 truncate">Dekan Syariah</button>
          <button type="button" onclick="isi('staff_syariah')" class="text-left text-xs px-2.5 py-1.5 rounded-lg border border-stone-200 hover:border-emerald-500 hover:bg-emerald-50 text-stone-700 truncate">Staff TU Syariah</button>
          <button type="button" onclick="isi('dekan_fdki')" class="text-left text-xs px-2.5 py-1.5 rounded-lg border border-stone-200 hover:border-emerald-500 hover:bg-emerald-50 text-stone-700 truncate">Dekan FDKI</button>
          <button type="button" onclick="isi('staff_fdki')" class="text-left text-xs px-2.5 py-1.5 rounded-lg border border-stone-200 hover:border-emerald-500 hover:bg-emerald-50 text-stone-700 truncate">Staff TU FDKI</button>
          <button type="button" onclick="isi('dekan_fua')" class="text-left text-xs px-2.5 py-1.5 rounded-lg border border-stone-200 hover:border-emerald-500 hover:bg-emerald-50 text-stone-700 truncate">Dekan FUA</button>
          <button type="button" onclick="isi('staff_fua')" class="text-left text-xs px-2.5 py-1.5 rounded-lg border border-stone-200 hover:border-emerald-500 hover:bg-emerald-50 text-stone-700 truncate">Staff TU FUA</button>
          <button type="button" onclick="isi('ketua_lpm')" class="text-left text-xs px-2.5 py-1.5 rounded-lg border border-stone-200 hover:border-emerald-500 hover:bg-emerald-50 text-stone-700 truncate">Ketua LPM</button>
          <button type="button" onclick="isi('ketua_lp2m')" class="text-left text-xs px-2.5 py-1.5 rounded-lg border border-stone-200 hover:border-emerald-500 hover:bg-emerald-50 text-stone-700 truncate">Ketua LP2M</button>
          <button type="button" onclick="isi('kepala_upt_tik')" class="text-left text-xs px-2.5 py-1.5 rounded-lg border border-stone-200 hover:border-emerald-500 hover:bg-emerald-50 text-stone-700 truncate">Kepala UPT TIK</button>
        </div>
      </div>

    </div>

    <!-- Footer Modal -->
    <div class="px-6 py-3 border-t border-stone-100 bg-stone-50 flex justify-end">
      <button type="button" onclick="toggleDemoModal(false)" class="text-xs px-4 py-2 bg-stone-200 hover:bg-stone-300 text-stone-700 rounded-lg font-medium transition-colors">
        Tutup
      </button>
    </div>
  </div>
</div>

<script>
    function toggleDemoModal(show) {
        const modal = document.getElementById('demoModal');
        if (show) {
            modal.classList.remove('hidden');
        } else {
            modal.classList.add('hidden');
        }
    }

    function isi(username) {
        document.getElementById('nip').value = username;
        document.getElementById('password').value = 'password123';
        toggleDemoModal(false);
        document.getElementById('nip').focus();
    }

    function togglePassword() {
        const passwordInput = document.getElementById('password');
        const eyeIcon = document.getElementById('eyeIcon');
        if (passwordInput.type === 'password') {
            passwordInput.type = 'text';
            eyeIcon.innerHTML = '<path d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"/>';
        } else {
            passwordInput.type = 'password';
            eyeIcon.innerHTML = '<path d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"></path><path d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"></path>';
        }
    }
</script>

</body>
</html>
