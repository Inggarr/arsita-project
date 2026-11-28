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
        /* Custom scrollbar styling */
        .custom-scrollbar::-webkit-scrollbar {
          width: 5px;
        }
        .custom-scrollbar::-webkit-scrollbar-track {
          background: rgba(255, 255, 255, 0.3);
          border-radius: 4px;
        }
        .custom-scrollbar::-webkit-scrollbar-thumb {
          background: rgba(6, 78, 59, 0.25);
          border-radius: 4px;
        }
        .custom-scrollbar::-webkit-scrollbar-thumb:hover {
          background: rgba(6, 78, 59, 0.5);
        }
    </style>
</head>
<body class="font-sans antialiased text-stone-800 bg-[#E5E3DE] flex items-center justify-center min-h-screen p-3 sm:p-5 lg:p-6">
<!-- BEGIN: MainContainer -->
<!-- Outer Window Shell: ukuran proporsional, ramping, dan tinggi (vertikal) melebihi lebar -->
<main class="w-full max-w-[840px] min-h-[620px] bg-white rounded-2xl md:rounded-3xl shadow-[0_20px_50px_-10px_rgba(0,0,0,0.13),0_0_0_1px_rgba(0,0,0,0.05)] overflow-hidden flex flex-col md:flex-row relative border border-stone-200/80 my-auto" data-purpose="authentication-window">

<!-- BEGIN: LeftAuthenticationPortal -->
<!-- Left Column: Branding & Langsung Menampilkan Seluruh Akun Uji Coba Lengkap -->
<section class="hidden md:flex md:w-[48%] relative overflow-hidden flex-col justify-between p-5 lg:p-6 bg-[#F8FAF9] select-none border-r border-stone-200/80" data-purpose="ambient-brand-canvas">
  <!-- Glowing mint airy background with soft layered orbs -->
  <div class="absolute inset-0 bg-[#e8f7f0] pointer-events-none" style="background: radial-gradient(circle at 50% 30%, rgb(189, 243, 219) 0%, rgb(212, 248, 232) 35%, rgb(230, 251, 241) 60%, rgb(244, 253, 248) 85%, rgb(255, 255, 255) 100%);"></div>
  <div class="absolute top-1/4 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[380px] h-[340px] rounded-full blur-[70px] pointer-events-none" style="background: radial-gradient(circle, rgba(167, 243, 208, 0.8) 0%, rgba(198, 246, 225, 0.45) 50%, rgba(255, 255, 255, 0) 75%);"></div>

  <!-- Header Panel Kiri: Window Controls -->
  <div class="w-full flex items-center justify-between z-10 text-emerald-950/60 pb-1.5">
    <span class="text-[10px] font-bold tracking-wider uppercase text-emerald-900/70">Portal Autentikasi</span>
    <div class="flex items-center gap-2 text-xs select-none">
      <button type="button" class="text-emerald-900/40 hover:text-emerald-900 transition-colors focus:outline-none" title="Pop out">
        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path></svg>
      </button>
      <button type="button" class="text-emerald-900/40 hover:text-emerald-900 transition-colors focus:outline-none" title="Minimize">
        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 12H5"></path></svg>
      </button>
      <button type="button" class="text-emerald-900/40 hover:text-emerald-900 transition-colors focus:outline-none" title="Close">
        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M6 18L18 6M6 6l12 12"></path></svg>
      </button>
    </div>
  </div>

  <!-- Branding Bagian Atas -->
  <div class="z-10 w-full flex flex-col items-center text-center mt-0.5 mb-2.5">
    <h1 class="text-4xl lg:text-[42px] font-extrabold tracking-tight text-white select-none leading-none drop-shadow-[0_4px_10px_rgba(0,80,50,0.12)]" style="text-shadow: 0 3px 16px rgba(0, 100, 60, 0.16), 0 1px 2px rgba(255, 255, 255, 0.6);">ARSITA</h1>
    
    <div class="mt-2 space-y-0.5">
      <p class="text-emerald-950/85 font-semibold text-[11.5px] tracking-wide leading-tight">Sistem Tata Kelola Arsip &amp; Persuratan</p>
      <p class="text-emerald-900/75 font-normal text-[10.5px] tracking-wide">Terintegrasi Antarunit</p>
    </div>
    
    <div class="mt-2.5 flex items-center justify-center gap-1.5 w-full">
      <div class="bg-white/50 backdrop-blur-md text-emerald-950 text-[9.5px] px-2.5 py-0.5 rounded-full inline-flex items-center gap-1 border border-white/70 shadow-2xs">
        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 shadow-[0_0_6px_rgba(16,185,129,0.8)]"></span>
        <span class="font-semibold tracking-tight">12 Fakultas &amp; Lembaga</span>
      </div>
      <div class="bg-white/50 backdrop-blur-md text-emerald-950 text-[9.5px] px-2 py-0.5 rounded-full inline-flex items-center border border-white/70 shadow-2xs">
        <span class="font-semibold tracking-tight">TTE BSrE</span>
      </div>
    </div>
  </div>

  <!-- Box Akun Uji Coba: Menampilkan SELURUH Akun Lengkap dengan Tab/Filter Cepat & Scroll Rapi -->
  <div class="z-10 w-full flex-1 flex flex-col min-h-0 bg-white/75 backdrop-blur-md rounded-xl p-3 border border-white/80 shadow-xs">
    <div class="flex items-center justify-between mb-2 pb-1.5 border-b border-emerald-900/10">
      <div class="flex items-center gap-1.5">
        <svg class="w-3.5 h-3.5 text-emerald-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
        <span class="text-[11px] font-bold text-emerald-950">Daftar Akun Uji Coba</span>
      </div>
      <span class="text-[9px] text-emerald-800 font-semibold bg-emerald-100/90 px-1.5 py-0.5 rounded">pass: password123</span>
    </div>

    <!-- Live Search / Filter Akun Cepat -->
    <div class="mb-2 relative">
      <input 
        type="text" 
        id="demoSearch" 
        onkeyup="filterDemoAccounts()" 
        placeholder="Cari akun uji coba (misal: dekan, fitk, informatika)..." 
        class="w-full text-[10px] pl-6 pr-2 py-1 bg-white border border-stone-200/90 rounded-md text-stone-800 placeholder-stone-400 focus:outline-none focus:border-brand-700"
      >
      <svg class="w-3 h-3 absolute left-1.5 top-1.5 text-stone-400 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
      </svg>
    </div>

    <!-- Scrollable Box Berisi SELURUH AKUN LENGKAP -->
    <div id="demoAccountsContainer" class="flex-1 overflow-y-auto custom-scrollbar space-y-2.5 pr-1 max-h-[260px]">
      
      <!-- 1. Rektorat & Pimpinan Utama -->
      <div class="demo-cat-section">
        <div class="text-[9.5px] font-bold uppercase tracking-wider text-emerald-900/80 mb-1 flex items-center gap-1">
          <span class="w-1 h-2.5 bg-emerald-600 rounded-full inline-block"></span>
          Rektorat &amp; Pimpinan Utama
        </div>
        <div class="grid grid-cols-2 gap-1 text-[10px]">
          <button type="button" onclick="isi('admin_rektorat')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">Admin Rektorat</button>
          <button type="button" onclick="isi('staff_rektorat')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">Staff TU Rektorat</button>
          <button type="button" onclick="isi('rektor')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">Rektor (R)</button>
          <button type="button" onclick="isi('warek1')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">Warek I (R.I)</button>
          <button type="button" onclick="isi('warek2')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">Warek II (R.II)</button>
          <button type="button" onclick="isi('warek3')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">Warek III (R.III)</button>
          <button type="button" onclick="isi('kabag')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">Kabag (Pimpinan)</button>
        </div>
      </div>

      <!-- 2. Biro AUAK, Senat & Dewan Penyantun -->
      <div class="demo-cat-section">
        <div class="text-[9.5px] font-bold uppercase tracking-wider text-emerald-900/80 mb-1 flex items-center gap-1">
          <span class="w-1 h-2.5 bg-emerald-600 rounded-full inline-block"></span>
          Biro AUAK, Senat &amp; Dewan
        </div>
        <div class="grid grid-cols-2 gap-1 text-[10px]">
          <button type="button" onclick="isi('kepala_biro')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">Kepala Biro (B)</button>
          <button type="button" onclick="isi('kabag_umum_akademik')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">Kabag Umum/Akademik</button>
          <button type="button" onclick="isi('tu_biro')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">TU Biro (JF.B)</button>
          <button type="button" onclick="isi('ketua_senat')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">Ketua Senat (S)</button>
          <button type="button" onclick="isi('staff_senat')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">Staff Senat</button>
          <button type="button" onclick="isi('ketua_dewan_penyantun')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">Ketua DP</button>
          <button type="button" onclick="isi('staff_dp')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">Staff DP</button>
        </div>
      </div>

      <!-- 3. Fakultas FITK (16 Prodi & Dekanat) -->
      <div class="demo-cat-section">
        <div class="text-[9.5px] font-bold uppercase tracking-wider text-emerald-900/80 mb-1 flex items-center gap-1">
          <span class="w-1 h-2.5 bg-emerald-600 rounded-full inline-block"></span>
          1. Fakultas FITK (16 Prodi &amp; Dekanat)
        </div>
        <div class="grid grid-cols-2 gap-1 text-[10px]">
          <button type="button" onclick="isi('dekan')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">Dekan FITK (F.I)</button>
          <button type="button" onclick="isi('wadek1_fitk')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">Wadek I FITK</button>
          <button type="button" onclick="isi('wadek2_fitk')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">Wadek II FITK</button>
          <button type="button" onclick="isi('wadek3_fitk')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">Wadek III FITK</button>
          <button type="button" onclick="isi('staff_fakultas')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">Staff TU FITK</button>
          <button type="button" onclick="isi('kajur')" class="account-btn text-left px-2 py-1 bg-emerald-50 hover:bg-emerald-100 border border-emerald-300 rounded text-emerald-900 font-bold transition truncate shadow-2xs">Kaprodi Informatika</button>
          <button type="button" onclick="isi('staff_prodi')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">TU Informatika</button>
          <button type="button" onclick="isi('kaprodi_mat')" class="account-btn text-left px-2 py-1 bg-emerald-50 hover:bg-emerald-100 border border-emerald-300 rounded text-emerald-900 font-bold transition truncate shadow-2xs">Kaprodi Matematika</button>
          <button type="button" onclick="isi('tu_mat')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">TU Matematika</button>
          <button type="button" onclick="isi('kaprodi_mpi')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">Kaprodi MPI</button>
          <button type="button" onclick="isi('tu_mpi')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">TU MPI</button>
          <button type="button" onclick="isi('kaprodi_pai')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">Kaprodi PAI</button>
          <button type="button" onclick="isi('tu_pai')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">TU PAI</button>
          <button type="button" onclick="isi('kaprodi_pba')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">Kaprodi PBA</button>
          <button type="button" onclick="isi('tu_pba')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">TU PBA</button>
          <button type="button" onclick="isi('kaprodi_pgmi')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">Kaprodi PGMI</button>
          <button type="button" onclick="isi('tu_pgmi')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">TU PGMI</button>
          <button type="button" onclick="isi('kaprodi_piaud')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">Kaprodi PIAUD</button>
          <button type="button" onclick="isi('tu_piaud')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">TU PIAUD</button>
          <button type="button" onclick="isi('kalab_mipa')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">Lab MIPA</button>
          <button type="button" onclick="isi('kalab_ibadah')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">Lab Ibadah</button>
          <button type="button" onclick="isi('kaprodi_tbin')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">Kaprodi Tadris B. Indo</button>
          <button type="button" onclick="isi('kaprodi_tbing')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">Kaprodi Tadris B. Ing</button>
          <button type="button" onclick="isi('kaprodi_tbio')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">Kaprodi Tadris Biologi</button>
          <button type="button" onclick="isi('kaprodi_tips')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">Kaprodi Tadris IPS</button>
          <button type="button" onclick="isi('kaprodi_tkim')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">Kaprodi Tadris Kimia</button>
          <button type="button" onclick="isi('kaprodi_tmat')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">Kaprodi Tadris Mat</button>
          <button type="button" onclick="isi('kaprodi_pjj_pai')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">Kaprodi PJJ PAI</button>
        </div>
      </div>

      <!-- 4. Fakultas FEBI (5 Prodi & Wadek) -->
      <div class="demo-cat-section">
        <div class="text-[9.5px] font-bold uppercase tracking-wider text-emerald-900/80 mb-1 flex items-center gap-1">
          <span class="w-1 h-2.5 bg-emerald-600 rounded-full inline-block"></span>
          2. FEBI (5 Prodi &amp; Dekanat)
        </div>
        <div class="grid grid-cols-2 gap-1 text-[10px]">
          <button type="button" onclick="isi('dekan_febi')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">Dekan FEBI (F.II)</button>
          <button type="button" onclick="isi('wadek1_febi')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">Wadek I FEBI</button>
          <button type="button" onclick="isi('wadek2_febi')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">Wadek II FEBI</button>
          <button type="button" onclick="isi('staff_febi')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">Staff TU FEBI</button>
          <button type="button" onclick="isi('kaprodi_aks')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">Kaprodi Akuntansi</button>
          <button type="button" onclick="isi('tu_aks')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">TU Akuntansi</button>
          <button type="button" onclick="isi('kaprodi_bio')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">Kaprodi Bioteknologi</button>
          <button type="button" onclick="isi('kaprodi_eks')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">Kaprodi Ekonomi Syariah</button>
          <button type="button" onclick="isi('kaprodi_par')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">Kaprodi Pariwisata</button>
          <button type="button" onclick="isi('kaprodi_pbs')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">Kaprodi Perbankan</button>
        </div>
      </div>

      <!-- 5. Fakultas Syariah (5 Prodi & Wadek) -->
      <div class="demo-cat-section">
        <div class="text-[9.5px] font-bold uppercase tracking-wider text-emerald-900/80 mb-1 flex items-center gap-1">
          <span class="w-1 h-2.5 bg-emerald-600 rounded-full inline-block"></span>
          3. Fakultas Syariah (FASYA)
        </div>
        <div class="grid grid-cols-2 gap-1 text-[10px]">
          <button type="button" onclick="isi('dekan_syariah')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">Dekan Syariah (F.IV)</button>
          <button type="button" onclick="isi('wadek1_fasya')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">Wadek I FASYA</button>
          <button type="button" onclick="isi('wadek2_fasya')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">Wadek II FASYA</button>
          <button type="button" onclick="isi('staff_syariah')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">Staff TU Syariah</button>
          <button type="button" onclick="isi('kaprodi_hes')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">Kaprodi HES</button>
          <button type="button" onclick="isi('tu_hes')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">TU HES</button>
          <button type="button" onclick="isi('kaprodi_hk')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">Kaprodi H. Keluarga</button>
          <button type="button" onclick="isi('kaprodi_htn')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">Kaprodi HTN</button>
          <button type="button" onclick="isi('kaprodi_falak')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">Kaprodi Ilmu Falak</button>
        </div>
      </div>

      <!-- 6. Fakultas FDKI & FUA -->
      <div class="demo-cat-section">
        <div class="text-[9.5px] font-bold uppercase tracking-wider text-emerald-900/80 mb-1 flex items-center gap-1">
          <span class="w-1 h-2.5 bg-emerald-600 rounded-full inline-block"></span>
          4. FDKI &amp; FUA
        </div>
        <div class="grid grid-cols-2 gap-1 text-[10px]">
          <button type="button" onclick="isi('dekan_fdki')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">Dekan FDKI (F.III)</button>
          <button type="button" onclick="isi('wadek1_fdki')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">Wadek I FDKI</button>
          <button type="button" onclick="isi('wadek2_fdki')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">Wadek II FDKI</button>
          <button type="button" onclick="isi('staff_fdki')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">Staff TU FDKI</button>
          <button type="button" onclick="isi('kaprodi_bki')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">Kaprodi BKI</button>
          <button type="button" onclick="isi('kaprodi_kpi')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">Kaprodi KPI</button>
          <button type="button" onclick="isi('dekan_fua')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">Dekan FUA (F.V)</button>
          <button type="button" onclick="isi('wadek1_fua')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">Wadek I FUA</button>
          <button type="button" onclick="isi('wadek2_fua')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">Wadek II FUA</button>
          <button type="button" onclick="isi('staff_fua')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">Staff TU FUA</button>
          <button type="button" onclick="isi('kaprodi_afi')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">Kaprodi AFI</button>
          <button type="button" onclick="isi('kaprodi_iat')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">Kaprodi IAT</button>
        </div>
      </div>

      <!-- 7. Lembaga & UPT -->
      <div class="demo-cat-section">
        <div class="text-[9.5px] font-bold uppercase tracking-wider text-emerald-900/80 mb-1 flex items-center gap-1">
          <span class="w-1 h-2.5 bg-emerald-600 rounded-full inline-block"></span>
          5. Lembaga &amp; UPT
        </div>
        <div class="grid grid-cols-2 gap-1 text-[10px]">
          <button type="button" onclick="isi('ketua_lpm')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">Ketua LPM</button>
          <button type="button" onclick="isi('sekretaris_lpm')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">Sekretaris LPM</button>
          <button type="button" onclick="isi('ketua_lp2m')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">Ketua LP2M</button>
          <button type="button" onclick="isi('sekretaris_lp2m')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">Sekretaris LP2M</button>
          <button type="button" onclick="isi('kepala_spi')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">Kepala SPI</button>
          <button type="button" onclick="isi('kepala_upt_tik')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">Kepala UPT TIK</button>
          <button type="button" onclick="isi('sekretaris_upt_tik')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">Sekretaris UPT TIK</button>
          <button type="button" onclick="isi('kepala_upt_perpus')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">Kepala UPT Perpus</button>
          <button type="button" onclick="isi('kepala_upt_bahasa')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">Kepala UPT Bahasa</button>
          <button type="button" onclick="isi('kepala_upt_mahad')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">Kepala UPT Ma'had</button>
        </div>
      </div>

      <!-- 8. Pusat & Unit Khusus -->
      <div class="demo-cat-section">
        <div class="text-[9.5px] font-bold uppercase tracking-wider text-emerald-900/80 mb-1 flex items-center gap-1">
          <span class="w-1 h-2.5 bg-emerald-600 rounded-full inline-block"></span>
          6. Pusat &amp; Unit Khusus
        </div>
        <div class="grid grid-cols-2 gap-1 text-[10px]">
          <button type="button" onclick="isi('ketua_lsp')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">Ketua LSP</button>
          <button type="button" onclick="isi('kepala_admisi')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">Kepala Admisi</button>
          <button type="button" onclick="isi('kepala_plt')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">Kepala PLT</button>
          <button type="button" onclick="isi('kepala_sdgs')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">Kepala SDG's</button>
          <button type="button" onclick="isi('kepala_industri')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">Kepala Industri</button>
          <button type="button" onclick="isi('kepala_psga')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">Kepala PSGA</button>
          <button type="button" onclick="isi('kepala_iop')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">Kepala IOP</button>
          <button type="button" onclick="isi('ketua_lph')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">Ketua LPH</button>
          <button type="button" onclick="isi('kepala_pkbh')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">Kepala PKBH</button>
          <button type="button" onclick="isi('kepala_publikasi')" class="account-btn text-left px-2 py-1 bg-white/90 hover:bg-emerald-50 hover:border-emerald-400 border border-emerald-900/10 rounded text-stone-700 hover:text-emerald-950 font-medium transition truncate shadow-2xs">Kepala Publikasi</button>
        </div>
      </div>

    </div>
  </div>

  <!-- Bottom Footer Bar -->
  <div class="w-full flex items-center justify-between text-[9.5px] text-emerald-950/60 z-10 pt-2.5">
    <span class="font-medium tracking-tight">PDTI © 2025</span>
    <div class="flex items-center gap-2 font-normal">
      <a class="hover:text-emerald-950 transition-colors" href="#">Kebijakan Privasi</a>
      <span>•</span>
      <a class="hover:text-emerald-950 transition-colors" href="#">Panduan Operasional</a>
    </div>
  </div>
</section>
<!-- END: LeftAuthenticationPortal -->

<!-- BEGIN: RightAtmosphericShowcase -->
<!-- Right Column: Authentication Panel -->
<section class="w-full md:w-[52%] bg-[#FAF9F5] flex flex-col justify-between overflow-y-auto px-6 sm:px-8 md:px-8 lg:px-9 py-6 md:py-7 z-10 scrollbar-none" data-purpose="auth-interaction-panel">
  
  <header class="w-full flex items-center justify-between">
    <div class="flex items-center gap-2.5">
      <div class="w-8 h-8 rounded-lg bg-brand-900 text-white flex items-center justify-center shadow-xs">
        <svg class="w-4 h-4 text-emerald-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"></path>
        </svg>
      </div>
      <div>
        <span class="font-bold text-sm tracking-tight text-brand-950 block leading-tight">ARSITA</span>
        <p class="text-[10px] text-stone-500 font-medium tracking-tight">UIN Siber Syekh Nurjati Cirebon</p>
      </div>
    </div>
    <!-- Tombol Akun Uji Coba untuk Layar Mobile -->
    <div class="md:hidden">
      <button type="button" onclick="toggleDemoModal(true)" class="text-[11px] bg-emerald-50 text-emerald-800 font-semibold px-2.5 py-1 rounded-md border border-emerald-200">
        Akun Demo
      </button>
    </div>
  </header>

  <div class="my-auto py-3 max-w-[340px] w-full mx-auto">
    <div class="mb-4">
      <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-stone-900 mb-1">Masuk ke Akun Anda</h1>
      <p class="text-stone-500 text-xs leading-relaxed font-normal">Silakan masukkan NIP dan kata sandi Anda untuk melanjutkan.</p>
    </div>

    @if($errors->any())
      <div class="mb-3 p-2.5 bg-red-50 border border-red-200 rounded-lg text-red-700 text-xs flex items-center gap-2">
        <svg class="w-3.5 h-3.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path></svg>
        <span>{{ $errors->first() }}</span>
      </div>
    @endif

    @if(session('success'))
      <div class="mb-3 p-2.5 bg-emerald-50 border border-emerald-200 rounded-lg text-emerald-800 text-xs flex items-center gap-2">
        <svg class="w-3.5 h-3.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg>
        <span>{{ session('success') }}</span>
      </div>
    @endif

    <form method="POST" action="{{ route('login') }}" class="space-y-3.5" data-purpose="credential-form">
      @csrf
      <div>
        <label class="block text-[11px] font-semibold uppercase tracking-wider text-stone-700 mb-1" for="nip">NIP / Nomor Identitas Pegawai</label>
        <div class="relative">
          <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-stone-400">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"></path></svg>
          </div>
          <input 
            class="w-full pl-9 pr-3.5 py-2 bg-white border border-stone-200 rounded-lg text-stone-800 placeholder-stone-400 text-xs focus:outline-none focus:ring-2 focus:ring-brand-700/20 focus:border-brand-700 transition-all shadow-2xs" 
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
        <div class="flex items-center justify-between mb-1">
          <label class="block text-[11px] font-semibold uppercase tracking-wider text-stone-700" for="password">Kata Sandi</label>
          <a class="text-[11px] font-medium text-brand-700 hover:text-brand-900 transition-colors" href="#" onclick="alert('Silakan hubungi Administrator atau Layanan TI untuk reset kata sandi.'); return false;">Lupa Kata Sandi?</a>
        </div>
        <div class="relative">
          <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-stone-400">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"></path></svg>
          </div>
          <input 
            class="w-full pl-9 pr-9 py-2 bg-white border border-stone-200 rounded-lg text-stone-800 placeholder-stone-400 text-xs focus:outline-none focus:ring-2 focus:ring-brand-700/20 focus:border-brand-700 transition-all shadow-2xs" 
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
            class="absolute inset-y-0 right-0 pr-3 flex items-center text-stone-400 hover:text-stone-600 focus:outline-none cursor-pointer"
            aria-label="Tampilkan / Sembunyikan Kata Sandi"
          >
            <svg id="eyeIcon" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"></path>
              <path d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"></path>
            </svg>
          </button>
        </div>
      </div>

      <div class="flex items-center justify-between pt-0.5">
        <label class="flex items-center gap-2 cursor-pointer select-none">
          <input name="remember" class="w-3.5 h-3.5 rounded text-brand-800 border-stone-300 focus:ring-brand-700 focus:ring-offset-0 transition" type="checkbox">
          <span class="text-[11.5px] text-stone-600">Ingat sesi login saya</span>
        </label>
      </div>

      <button class="w-full mt-3 py-2.5 px-4 bg-brand-900 hover:bg-brand-950 text-white font-semibold text-xs rounded-lg flex items-center justify-center gap-2 shadow-md shadow-brand-900/20 transition-all duration-200 hover:translate-y-[-1px] cursor-pointer" type="submit">
        <span>Masuk ke Sistem</span>
        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M14 5l7 7m0 0l-7 7m7-7H3" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"></path></svg>
      </button>
    </form>
  </div>

  <footer class="pt-3 border-t border-stone-200/80 flex flex-col sm:flex-row items-center justify-between text-[10.5px] text-stone-500 gap-1.5">
    <div class="flex items-center gap-1.5 text-stone-500">
      <span>Butuh bantuan akses?</span>
      <a class="font-medium text-brand-700 hover:text-brand-900 hover:underline transition-colors" href="mailto:it-support@uinssc.ac.id">Hubungi TI</a>
    </div>
    <div class="flex items-center gap-2 text-stone-400">
      <a class="hover:text-stone-700 transition-colors" href="#">Panduan</a>
      <span>•</span>
      <a class="hover:text-stone-700 transition-colors" href="#">Privasi</a>
    </div>
  </footer>
</section>
<!-- END: RightAtmosphericShowcase -->

</main>
<!-- END: MainContainer -->

<script>
    function isi(username) {
        document.getElementById('nip').value = username;
        document.getElementById('password').value = 'password123';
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

    function filterDemoAccounts() {
        const query = document.getElementById('demoSearch').value.toLowerCase();
        const buttons = document.querySelectorAll('.account-btn');
        const sections = document.querySelectorAll('.demo-cat-section');

        buttons.forEach(btn => {
            const text = btn.textContent.toLowerCase();
            if (text.includes(query)) {
                btn.style.display = '';
            } else {
                btn.style.display = 'none';
            }
        });

        // Hide section headers if all child buttons are hidden
        sections.forEach(sec => {
            const visibleBtns = sec.querySelectorAll('.account-btn:not([style*="display: none"])');
            if (visibleBtns.length === 0) {
                sec.style.display = 'none';
            } else {
                sec.style.display = '';
            }
        });
    }
</script>

</body>
</html>
