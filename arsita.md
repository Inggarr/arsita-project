# DOKUMENTASI SISTEM ARSITA (Arsip Surat Instansi Terintegrasi antar Unit)
**Subjudul**: Digital Office & Disposisi  
**Instansi**: UIN Siber Syekh Nurjati Cirebon (*Cyber Islamic University*)  
**Dasar Regulasi**: Peraturan Menteri Agama Republik Indonesia Nomor 12 Tahun 2026 tentang Tata Naskah Dinas pada Kementerian Agama  
**Versi Dokumentasi**: 1.0.0 (Berdasarkan Basis Kode Sumber Resmi ARSITA)

---

## DAFTAR ISI
1. [IDENTITAS SISTEM](#1-identitas-sistem)
2. [TEKNOLOGI & LINGKUNGAN PENGEMBANGAN](#2-teknologi--lingkungan-pengembangan)
3. [STRUKTUR PROYEK & DIREKTORI](#3-struktur-proyek--direktori)
4. [STRUKTUR ORGANISASI & PERAN PENGGUNA](#4-struktur-organisasi--peran-pengguna)
5. [BASIS DATA, RELASI, SKEMA & ERD](#5-basis-data-relasi-skema--erd)
6. [DAFTAR HALAMAN & MENU NAVIGASI](#6-daftar-halaman--menu-navigasi)
7. [FITUR LENGKAP PER MENU APLIKASI](#7-fitur-lengkap-per-menu-aplikasi)
8. [FITUR UTAMA & LOGIKA KHUSUS SISTEM PERSURATAN](#8-fitur-utama--logika-khusus-sistem-persuratan)
9. [DIAGRAM ALUR KERJA SISTEM (MERMAID)](#9-diagram-alur-kerja-sistem-mermaid)
10. [USE CASE & SKENARIO OPERASIONAL](#10-use-case--skenario-operasional)
11. [STATUS & SIKLUS HIDUP DOKUMEN](#11-status--siklus-hidup-dokumen)
12. [KEAMANAN, OTORISASI & VALIDASI BACKEND](#12-keamanan-otorisasi--validasi-backend)
13. [ATURAN BISNIS & LOKASI PENEGAKANNYA](#13-aturan-bisnis--lokasi-penegakannya)
14. [SERVICE & LOGIKA INTI APLIKASI](#14-service--logika-inti-aplikasi)
15. [DAFTAR RUTE (ROUTE CATALOG)](#15-daftar-rute-route-catalog)
16. [KOMPONEN FRONTEND & SCRIPT REAKTIF](#16-komponen-frontend--script-reaktif)
17. [DATA AWAL (DATABASE SEEDERS)](#17-data-awal-database-seeders)
18. [SKENARIO PENGUJIAN](#18-skenario-pengujian)
19. [KETERBATASAN SISTEM & ROADMAP PENGEMBANGAN](#19-keterbatasan-sistem--roadmap-pengembangan)
20. [CATATAN & HAL YANG PERLU DIKONFIRMASI](#20-catatan--hal-yang-perlu-dikonfirmasi)
21. [LAMPIRAN](#21-lampiran)

---

## 1. IDENTITAS SISTEM

### 1.1 Nama dan Kepanjangan
- **Nama Aplikasi**: ARSITA
- **Kepanjangan Resmi**: **A**rsip **S**urat **I**nstansi **T**erintegrasi **a**ntar Unit
- **Subjudul / Tagline**: *Digital Office & Disposisi*
- **Institusi Naungan**: Universitas Islam Negeri Siber Syekh Nurjati Cirebon (UINSSC) — *Universitas Islam Negeri Siber Pertama di Indonesia (Cyber Islamic University)*.

### 1.2 Latar Belakang Masalah
Sebelum implementasi sistem ARSITA, tata kelola administrasi kedinasan di lingkungan kampus menghadapi berbagai kendala konvensional:
1. **Peredaran Fisik Naskah yang Rawan Tercecer**: Lembar surat dan disposisi berbasis kertas membutuhkan kurir antar-gedung/antar-lantai, berisiko hilang, terselip, atau rusak sebelum tiba di meja pejabat pemaraf.
2. **Lambatnya Rantai Paraf Berjenjang**: Pada naskah dinas tingkat Rektorat, surat memerlukan penelaahan berjenjang mulai dari Kepala Bagian, Kepala Biro (AUAK/AAKK), hingga Wakil Rektor terkait sebelum ditandatangani Rektor. Jalur manual menimbulkan *bottleneck* saat pejabat sedang berdinas luar.
3. **Risiko Penomoran Ganda (*Colliding Numbers*)**: Pencatatan nomor surat keluar secara manual pada buku agenda fisik rentan menghasilkan nomor ganda (duplikat) atau nomor lompat ketika beberapa unit mengajukan nomor secara bersamaan pada waktu sibuk.
4. **Kebuntuan Pelacakan Disposisi (*Blind-Spot Tracking*)**: Pengirim disposisi tidak dapat mengetahui apakah surat sudah dibaca, sedang ditindaklanjuti, atau terhenti di staf pelaksana tertentu, sehingga pengawasan pimpinan menjadi pasif.
5. **Pemborosan Biaya & Ruang Arsip**: Pencetakan draf berkali-kali untuk revisi minor naskah dinas menyebabkan inefisiensi anggaran kertas dan penumpukan map arsip fisik.

### 1.3 Tujuan Sistem
1. Mewujudkan ekosistem perkantoran digital (*Digital Office*) yang terpadu, aman, dan taat azas sesuai regulasi **Peraturan Menteri Agama (PMA) RI Nomor 12 Tahun 2026**.
2. Mempercepat siklus persetujuan dan paraf berjenjang surat dinas rektorat secara transparan.
3. Mengeliminasi kesalahan penomoran surat melalui penguncian otomatis pada baris database (*row-level locking*).
4. Menyediakan audit trail lengkap untuk setiap pergerakan surat masuk, surat keluar, dan lembar disposisi bertingkat.
5. Memisahkan hak akses dan status baca secara independen antar-pejabat dan staf pelaksana tanpa saling mengganggu.

### 1.4 Manfaat Sistem
- **Bagi Pimpinan (Rektor, Wakil Rektor, Dekan, Kabiro, Kaprodi, Kepala Lembaga/UPT)**: Penelaahan draf naskah, pembubuhan paraf, dan persetujuan (ACC) bertanda tangan digital dapat dilakukan dari mana saja; disposisi dapat diteruskan seketika dengan instruksi dan batas waktu yang jelas.
- **Bagi Staf Tata Usaha (TU)**: Otomasi rekomendasi unit tujuan, pembuatan draf tanpa mengetik nomor manual, pemecahan otomatis surat banyak tujuan (*multi-unit auto split*), serta pencarian arsip instan.
- **Bagi Organisasi Kampus**: Pengurangan penggunaan kertas (*paperless*), kecepatan koordinasi antar-fakultas/unit kerja, dan peningkatan akuntabilitas arsip universitas.

### 1.5 Ruang Lingkup dan Batasan
- **Ruang Lingkup**:
  - Manajemen persuratan dinas masuk dan keluar seluruh unit kerja UIN Siber Syekh Nurjati Cirebon.
  - Alur persetujuan naskah (ACC satu tahap untuk unit non-rektorat; alur paraf berjenjang untuk rektorat).
  - Alur disposisi instruktif bertingkat dua pintu (TU &rarr; Pimpinan &rarr; Unit Bawahan) hingga pelaporan hasil oleh penerima akhir.
  - Pengelolaan master data klasifikasi keamanan surat, kategori/kode arsip, jenis surat, unit kampus, dan format penomoran.
  - Konfigurasi kop surat dinamis dengan pewarisan otomatis (*inheritance*) serta standarisasi format dokumen kertas.
- **Batasan Sistem**:
  - ARSITA bukan sistem pengarsipan statis arsip nasional jangka panjang (bukan pengganti SRIKANDI ANRI), melainkan sistem dinamis operasional perkantoran harian kampus.
  - Naskah yang bertanda "Tembusan" hanya berstatus untuk diketahui (baca saja) dan secara sistem tidak dapat dibuatkan lembar disposisi maupun laporan tindak lanjut.
  - Disposisi hanya mengalir secara vertikal dari atas ke bawah (hirarkis), tidak diperkenankan membuat disposisi tembusan menyamping.

---

## 2. TEKNOLOGI & LINGKUNGAN PENGEMBANGAN

### 2.1 Spesifikasi Perangkat Lunak
- **Bahasa Pemrograman**: PHP 8.3 (ZTS Visual C++ 2019 x64)
- **Framework Utama**: Laravel Framework 11.x (`laravel/framework: ^13.17`)
- **Basis Data**: MySQL / MariaDB (Mendukung transaksi InnoDB, ACID, dan `SELECT ... FOR UPDATE` row locks)
- **Web Server Lokal**: Apache 2.4 (Laragon Full Environment)

### 2.2 Pustaka & Dependensi (Composer & NPM)
#### Dependensi Produksi PHP (`composer.json`):
- `php: ^8.3`: Versi bahasa PHP minimal.
- `laravel/framework: ^13.17`: Fondasi routing, ORM Eloquent, middleware, blade, and validation.
- `laravel/tinker: ^3.0`: REPL app context debugging.
- `maatwebsite/excel: ^4.0`: Ekspor data rekapitulasi surat dan laporan ke format Microsoft Excel (.xlsx).

#### Dependensi Pengembangan PHP (`require-dev`):
- `phpunit/phpunit: ^12.5.12`: Framework pengujian unit dan fitur.
- `laravel/pint: ^1.27`: Standarisasi gaya kode PHP otomatis.
- `nunomaduro/collision: ^8.6`: Pelaporan error interaktif pada CLI.
- `mockery/mockery: ^1.6`: Mocking objek untuk unit test.
- `laravel/pail: ^1.2.5` & `laravel/pao: ^1.0.6`: Logging dan observabilitas aplikasi.

#### Dependensi Frontend (`package.json`):
- `vite: ^8.0.0`: Build tool dan frontend bundler modern.
- `laravel-vite-plugin: ^3.1`: Integrasi Vite dengan ekosistem Laravel.
- `tailwindcss: ^4.0.0`: Utility-first CSS framework versi 4.
- `@tailwindcss/vite: ^4.0.0`: Plugin resmi Tailwind v4 untuk Vite.
- `concurrently: ^10.0.3`: Eksekutor script paralel (Vite + Artisan serve).
- **Aset Lokal**: Font *Plus Jakarta Sans* & *JetBrains Mono* via Google Fonts CDN, Bootstrap Icons SVG lokal (`public/assets/css/bootstrap-icons.min.css`).

### 2.3 Penyimpanan Berkas & Media
- **Direktori Berkas Publik**: `public/assets/` (CSS, JS, logo instansi di `public/assets/img/`).
- **Direktori Unggahan Pengguna**: `storage/app/public/` (tersambung via symlink `public/storage`).
  - `storage/app/public/lampiran/`: Berkas lampiran naskah dinas keluar (PDF, DOC, XLS, gambar).
  - `storage/app/public/surat_masuk/`: Berkas scan naskah dinas masuk.
  - `storage/app/public/tanda_tangan/`: Gambar tanda tangan digital transparan pejabat (PNG).
  - `storage/app/public/paraf/`: Gambar paraf digital transparan pejabat (PNG).
  - `storage/app/public/laporan_tindak_lanjut/`: Bukti dukung penyelesaian disposisi.
  - `storage/app/public/kop/`: Logo instansi kustom untuk kop surat unit kerja.

### 2.4 Konfigurasi Lingkungan (Environment Variables)
ARSITA dikonfigurasi melalui berkas `.env` dengan variabel-variabel kunci (nama variabel tanpa nilai rahasia):
- `APP_NAME`, `APP_ENV`, `APP_KEY`, `APP_DEBUG`, `APP_TIMEZONE` (WIB / `Asia/Jakarta`), `APP_URL`.
- `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`.
- `SESSION_DRIVER` (`file`), `SESSION_LIFETIME` (120 menit).
- `FILESYSTEM_DISK` (`public`).
- `CACHE_STORE` (`database` / `file`).

### 2.5 Panduan Instalasi dan Menjalankan Sistem
1. Pastikan server lokal (Laragon / XAMPP) menjalankan Apache dan MySQL dengan PHP minimal versi 8.3.
2. Tempatkan direktori proyek pada folder `c:\laragon\www\belajar-laravel`.
3. Buka terminal pada root proyek dan jalankan pemasangan dependensi PHP:
   ```bash
   composer install
   ```
4. Salin berkas konfigurasi lingkungan dan buat application key:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
5. Sesuaikan nama database pada `.env` (misal: `arsita_db`), lalu jalankan migrasi dan seeder data awal:
   ```bash
   php artisan migrate --force
   php artisan db:seed
   ```
6. Pasang dependensi JavaScript dan lakukan kompilasi aset:
   ```bash
   npm install
   npm run build
   ```
7. Buat symbolic link penyimpanan berkas publik:
   ```bash
   php artisan storage:link
   ```
8. Akses aplikasi melalui browser pada alamat virtual host Laragon (misal: `http://belajar-laravel.test`) atau jalankan server artisan:
   ```bash
   php artisan serve
   ```

---

## 3. STRUKTUR PROYEK & DIREKTORI

Berikut adalah pohon direktori utama aplikasi ARSITA beserta fungsi teknis dari setiap komponen penting:

```
c:\laragon\www\belajar-laravel\
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── ArsipLaporanController.php   # Kelola arsip naskah, pemulihan, hapus, dan ekspor laporan PDF/Excel
│   │   │   ├── AuthController.php           # Autentikasi login, sesi pengguna, dan logout aman
│   │   │   ├── DashboardController.php      # Ringkasan statistik dinamis berlingkup unit & pintasan cepat
│   │   │   ├── DisposisiController.php      # Alur disposisi masuk, disposisi keluar, pelacakan, dan tindak lanjut
│   │   │   ├── MasterDataController.php     # Kelola master data format nomor, unit, kategori, dan jenis
│   │   │   ├── NotifikasiController.php     # Endpoint JSON polling notifikasi realtime & penandaan baca
│   │   │   ├── PengaturanController.php     # 7 tab pengaturan sistem (format nomor, sifat, unit, kop, rantai paraf)
│   │   │   ├── PenggunaController.php       # Manajemen akun pengguna, peran, unit, dan reset sandi
│   │   │   ├── PersetujuanController.php    # Antarmuka ACC naskah keluar, telaah paraf, dan penolakan revisi
│   │   │   ├── ProfilController.php         # Kelola biodata pejabat, unggah TTD digital, dan unggah paraf
│   │   │   ├── SuratKeluarController.php    # Siklus naskah keluar, draf, rekomendasi cerdas, lampiran, dan cetak
│   │   │   └── SuratMasukController.php     # Registrasi naskah masuk, teruskan pimpinan, tembusan, dan arsip
│   │   └── Middleware/                      # Middleware otorisasi berbasis peran dan status sesi
│   ├── Models/                              # Model Eloquent pemetaan 21 tabel database ARSITA
│   ├── Policies/
│   │   ├── SuratKeluarPolicy.php            # Kebijakan hak akses naskah keluar (view, update, delete, cetak ACC)
│   │   └── SuratMasukPolicy.php             # Kebijakan hak akses naskah masuk (view, update, delete, disposisi)
│   └── Services/
│       ├── ArsitaService.php                # Engine kalkulasi notifikasi, parsing nomor dinas, row-lock, split unit
│       └── SignatureService.php             # Utilitas pemrosesan dan validasi gambar tanda tangan/paraf digital
├── bootstrap/
│   ├── app.php                              # Konfigurasi middleware aplikasi, exception handling, dan routing
│   └── providers.php                        # Registrasi Service Provider pihak ketiga
├── config/                                  # Berkas konfigurasi aplikasi (app, database, filesystems, auth, dll.)
├── database/
│   ├── factories/                           # Pabrik data tiruan untuk pengujian otomatis (Unit, User, Surat)
│   ├── migrations/                          # 23 berkas migrasi skema tabel basis data ARSITA
│   └── seeders/
│       ├── DatabaseSeeder.php               # Seeder induk inisialisasi peran, unit dasar, dan akun pengujian
│       ├── FakultasProdiSeeder.php          # Seeder master fakultas dan program studi se-UINSSC
│       ├── KodeJabatanAndUnitsSeeder.php    # Seeder kode jabatan naskah dinas resmi dan pemetaan pimpinan
│       └── LembagaUptPusatSeeder.php        # Seeder unit lembaga (LP2M, LPM), UPT, dan pusat studi
├── poster/
│   └── arsita-poster.html                   # Berkas mandiri poster promosi & edukasi arsitektur 4K ARSITA (9:16)
├── public/
│   ├── assets/
│   │   ├── css/
│   │   │   ├── bootstrap-icons.min.css      # Ikon SVG lokal Bootstrap Icons
│   │   │   ├── components.css               # Gaya komponen UI tombol, modal dialog, formulir, dan badge
│   │   │   ├── notifications.css            # Desain dropdown panel notifikasi dan toast alert
│   │   │   └── style.css                    # Tata letak utama sidebar, topbar, kartu data, dan responsivitas
│   │   ├── js/
│   │   │   └── app.js                       # Logika frontend sidebar collapse, mobile drawer, animasi indikator
│   │   └── img/
│   │       ├── logo.png                     # Logo resmi aplikasi ARSITA (letter-A envelope)
│   │       ├── uin_logo.jpg                 # Logo resmi UIN Siber Syekh Nurjati Cirebon
│   │       └── logo_aicis.png               # Logo konferensi internasional AICIS 2026
│   └── storage/                             # Symbolic link ke direktori file storage aplikasi
├── resources/
│   └── views/
│       ├── arsip/                           # Tampilan tabel arsip dokumen dan aksi pemulihan/hapus
│       ├── auth/                            # Halaman autentikasi login pengguna
│       ├── components/                      # Komponen Blade reusable (kop surat dinamis universitas/unit)
│       ├── dashboard/                       # Halaman ringkasan statistik dan metrik persuratan
│       ├── disposisi/                       # Formulir lembar disposisi, daftar riwayat, pelacakan, dan tindak lanjut
│       ├── emails/                          # Template notifikasi email pengingat tugas naskah dinas
│       ├── laporan/                         # Halaman rekapitulasi data dan template cetak PDF
│       ├── layouts/
│       │   └── app.blade.php                # Master template antarmuka utama (sidebar, topbar, modal global)
│       ├── master_data/                     # Panel antarmuka kelola master format nomor, jenis, dan kategori
│       ├── pengaturan/                      # Panel 7 tab konfigurasi sistem persuratan lengkap
│       ├── pengguna/                        # Antarmuka manajemen akun pengguna kampus
│       ├── persetujuan/                     # Antarmuka persetujuan (ACC), telaah naskah, dan paraf pejabat
│       ├── profil/                          # Antarmuka kelola akun, unggah tanda tangan, dan unggah paraf
│       ├── surat_keluar/                    # Formulir buat surat, daftar naskah keluar, live preview, dan cetak PDF
│       └── surat_masuk/                     # Formulir registrasi surat masuk, inbox naskah, dan detail surat
├── routes/
│   ├── web.php                              # Definisi seluruh rute HTTP web aplikasi ARSITA
│   └── console.php                          # Perintah artisan terjadwal dan utilitas CLI
├── storage/                                 # Penyimpanan internal cache, session, log, dan berkas unggahan pengguna
├── tests/
│   ├── Feature/                             # 26 berkas pengujian fitur lengkap mencakup seluruh skenario bisnis
│   └── TestCase.php                         # Basis konfigurasi pengujian otomatis Laravel
├── composer.json                            # Konfigurasi dependensi pustaka PHP
├── package.json                             # Konfigurasi dependensi pustaka JavaScript/CSS
└── vite.config.js                           # Konfigurasi bundler Vite untuk Tailwind CSS v4
```

---

## 4. STRUKTUR ORGANISASI & PERAN PENGGUNA

Sistem ARSITA dirancang dengan memetakan struktur tata kelola perguruan tinggi keagamaan Islam negeri secara presisi, memadukan hierarki satuan kerja, kode unit, dan kode penandatanganan naskah dinas.

### 4.1 Satuan Kerja (Unit Organisasi) & Hierarki
Tabel `units` merekam seluruh satuan kerja dengan kolom relasi `id_parent` untuk membentuk pohon hierarki organisasi:
1. **Tingkat Rektorat (`level = 'rektorat'`)**:
   - Unit pusat kepemimpinan universitas (`id_unit = 1`, `kode_unit = 'UN.14'`).
   - Merupakan unit induk utama (`id_parent = NULL`) bagi seluruh fakultas, lembaga, biro, dan UPT.
2. **Tingkat Biro & Lembaga (`level = 'lembaga'`)**:
   - **Biro AUAK** (Administrasi Umum, Perencanaan, dan Keuangan) & **Biro AAKK** (Administrasi Akademik, Kemahasiswaan, dan Kerjasama).
   - **LP2M** (Lembaga Penelitian dan Pengabdian kepada Masyarakat, `kode_unit = 'L.I'`).
   - **LPM** (Lembaga Penjaminan Mutu, `kode_unit = 'L.II'`).
   - **SPI** (Satuan Pengawasan Internal, `kode_unit = 'SPI'`).
3. **Tingkat Fakultas (`level = 'fakultas'`)**:
   - Satuan pelaksana akademik rumpun keilmuan, seperti Fakultas Ilmu Tarbiyah dan Keguruan (FITK, `kode_unit = 'Fak.01'`), Fakultas Syariah dan Ekonomi Islam (FSEI), Fakultas Ushuluddin Adab dan Dakwah (FUAD), dan Program Pascasarjana.
   - Fakultas berada di bawah naungan Rektorat (`id_parent = 1`).
4. **Tingkat Program Studi (`level = 'prodi'`)**:
   - Satuan pelaksana teknis perkuliahan di bawah naungan Fakultas terkait (`id_parent = id_unit_fakultas`).
   - Contoh: Prodi Tadris Matematika, Prodi PJJ PAI, Prodi Informatika (`Prodi.03`).
5. **Tingkat Unit Pelaksana Teknis (`level = 'upt'`)**:
   - Satuan penunjang teknis langsung di bawah Rektorat (`id_parent = 1`).
   - Contoh: PUSTIKOM / PTIPD (`UP.II`), UPT Perpustakaan (`UP.I`), UPT Bahasa (`UP.III`), UPT Pengembangan Karir (`UP.IV`), UPT Mahad Al-Jamiah (`UP.V`), UPT Pembelajaran Jarak Jauh / Cyber Campus (`UP.VI`).
6. **Tingkat Pusat Studi & Laboratorium (`level = 'pusat'`)**:
   - Pusat studi di bawah naungan Lembaga atau Laboratorium terpadu di bawah Fakultas.

#### Aturan Bisnis Pimpinan per Unit:
- **Unit Program Studi**: Memiliki aturan ketat **satu pimpinan aktif** (Ketua Jurusan / Kaprodi). Tidak diperkenankan memiliki multi-pimpinan aktif dalam waktu bersamaan untuk menghindari kebingungan rantai persetujuan akademik.
- **Unit Fakultas & Rektorat**: Diperkenankan memiliki **lebih dari satu pimpinan aktif** dalam satu unit kerja (misal: Rektor bersama para Wakil Rektor di unit Rektorat; Dekan bersama para Wakil Dekan di unit Fakultas). Pejabat dibedakan secara unik berdasarkan `kode_jabatan` masing-masing.

---

### 4.2 Peran Pengguna (Roles)
Sistem mendefinisikan 4 peran utama pada tabel `roles` (`id_role` 1 sampai 4) yang menentukan batasan kapabilitas sistem:

| ID Role | Nama Role | Deskripsi Tugas Pokok | Karakteristik Akses |
|:---:|:---|:---|:---|
| **1** | `admin_rektorat` | Administrator Utama Universitas | Mengelola master data kampus se-universitas, konfigurasi penomoran global, manajemen pengguna seluruh unit, dan memiliki hak observasi (*oversight*) naskah lintas-unit. |
| **2** | `admin_unit` | Administrator Lokal Satuan Kerja | Mengelola konfigurasi profil satuan kerja lokal, penyesuaian kop surat unit, konfigurasi format dokumen unit, dan memantau persuratan di unitnya. |
| **3** | `staff_tu` | Staf Tata Usaha / Sekretaris Unit | Registrasi fisik/digital surat masuk, penyusunan draf naskah keluar, penerusan surat masuk ke meja pimpinan, pengarsipan, dan pelacakan disposisi keluar. |
| **4** | `pimpinan` | Pejabat Struktural Berwenang | Menelaah naskah, membubuhkan paraf berjenjang, memberikan persetujuan akhir (ACC) bertanda tangan digital, menerbitkan lembar disposisi, dan mengevaluasi laporan bawahan. |

#### Diferensiasi Kode Jabatan Pejabat (`kode_jabatan`):
Dalam role `pimpinan`, kewenangan dibedakan berdasarkan atribut `kode_jabatan` yang bersesuaian dengan format naskah dinas resmi:
- **`R`**: Rektor Universitas (Penandatangan tertinggi tingkat universitas).
- **`R.I`**: Wakil Rektor Bidang Akademik dan Kelembagaan (Pemaraf / Penandatangan bidang akademik).
- **`R.II`**: Wakil Rektor Bidang Perencanaan, Keuangan, dan Umum (Pemaraf / Penandatangan bidang administrasi & aset).
- **`R.III`**: Wakil Rektor Bidang Kemahasiswaan, Alumni, dan Kerjasama (Pemaraf / Penandatangan bidang kemahasiswaan).
- **`B`**: Kepala Biro (Biro AUAK / Biro AAKK - Pemaraf naskah rektorat).
- **`B.I`**, **`B.II`**: Kepala Bagian pada Biro (Kabag Umum, Kabag Akademik, dll. - Pemaraf tahap I).
- **`F.I`** s.d. **`F.V`**: Dekan Fakultas (Penandatangan naskah dinas tingkat fakultas).
- **`F.I.1`**, **`F.I.2`**, **`F.I.3`**: Para Wakil Dekan (Wadek I, II, III).
- **`J.I.1`**, **`J.II.1`**, dll.: Ketua Jurusan / Ketua Program Studi (Kaprodi).
- **`L.I`**, **`L.II`**: Ketua Lembaga (Ketua LP2M, Ketua LPM).
- **`UP.I`** s.d. **`UP.VI`**: Kepala Unit Pelaksana Teknis (Kepala PUSTIKOM, Kepala Perpustakaan, dll.).

---

### 4.3 Matriks Hak Akses (Role Permission Matrix)
Tabel matriks berikut memetakan relasi antara peran pengguna, menu navigasi, dan aksi spesifik yang diizinkan oleh sistem:

| Menu / Modul | Aksi / Fitur | Admin Rektorat | Admin Unit | Staf TU | Pimpinan |
|:---|:---|:---:|:---:|:---:|:---:|
| **Dashboard** | Melihat ringkasan statistik & metrik dinamis | Seluruh Kampus | Unit Sendiri | Unit Sendiri | Unit Sendiri |
| **Surat Masuk** | Melihat daftar naskah dinas masuk | &check; (Semua) | &check; (Unit) | &check; (Unit) | &check; (Unit) |
| | Mencatat / Mendaftarkan naskah masuk baru | &check; | &check; | &check; | &cross; |
| | Mengubah / Mengedit data surat masuk | &check; | &check; (Unit) | &check; (Unit) | &cross; |
| | Menghapus naskah surat masuk | &check; | &cross; | &check; (Dibuat sendiri) | &cross; |
| | Meneruskan surat masuk ke meja pimpinan | &check; | &check; | &check; | &cross; |
| | Mengarsipkan naskah surat masuk | &check; | &check; | &check; | &check; |
| | Membaca naskah bertanda "Tembusan" | &check; | &check; | &check; | &check; |
| **Surat Keluar** | Melihat daftar naskah surat keluar | &check; (Semua) | &check; (Unit) | &check; (Unit) | &check; (Unit) |
| | Membuat draf naskah keluar baru | &check; | &check; | &check; | &cross; |
| | Mengedit draf / surat revisi | &check; | &check; (Unit) | &check; (Unit) | &cross; |
| | Menghapus draf surat keluar | &check; | &check; (Unit) | &check; (Unit) | &cross; |
| | Mengajukan draf ke alur persetujuan | &check; | &check; | &check; | &cross; |
| | Mengunggah / Hapus berkas lampiran | &check; | &check; | &check; | &cross; |
| | Mengunduh / Cetak naskah resmi (Wajib ACC) | &check; | &check; | &check; | &check; |
| **Persetujuan ACC** | Melihat antrean naskah perlu ditinjau | &check; | &cross; | &cross; | &check; |
| | Memberikan paraf berjenjang (Kabag/Kabiro/WR) | &cross; | &cross; | &cross; | &check; (Sesuai giliran) |
| | Memberikan persetujuan akhir (ACC) & TTD | &cross; | &cross; | &cross; | &check; (Penandatangan) |
| | Menolak naskah dinas (Wajib catatan revisi) | &cross; | &cross; | &cross; | &check; |
| **Disposisi Masuk** | Menerima instruksi lembar disposisi | &check; | &check; | &check; | &check; |
| | Mengisi laporan tindak lanjut & unggah bukti | &check; | &check; | &check; | &check; (Penerima akhir) |
| | Membuka pintasan berkas surat dinas asli | &check; | &check; | &check; | &check; |
| **Disposisi Keluar**| Membuat lembar disposisi baru dari surat masuk | &check; | &cross; | &cross; | &check; |
| | Meneruskan disposisi lanjutan ke unit bawahan | &check; | &cross; | &cross; | &check; |
| | Melihat riwayat terbitan disposisi (*read-only*) | &check; | &check; | &check; | &check; |
| | Melacak garis waktu (*timeline*) disposisi | &check; | &cross; | &check; (TU pengaju) | &check; (Pimpinan pengaju) |
| **Arsip & Laporan** | Melakukan pencarian global naskah & agenda | &check; | &check; | &check; | &check; |
| | Memulihkan (*restore*) dokumen dari arsip | &check; | &check; | &check; | &check; |
| | Menghapus permanen dokumen dari arsip | &check; | &cross; | &cross; | &cross; |
| | Mengekspor rekapitulasi data (PDF & Excel) | &check; | &check; | &check; | &check; |
| **Pengaturan** | Mengatur template & token penomoran dinas | &check; | &check; | &check; | &cross; |
| | Menyetel ulang counter nomor urut terakhir | &check; | &check; | &check; | &cross; |
| | Mengatur klasifikasi keamanan & sifat surat | &check; | &cross; | &cross; | &cross; |
| | Mengatur master kategori & jenis surat | &check; | &cross; | &cross; | &cross; |
| | Mengatur struktur master unit kampus | &check; | &cross; | &cross; | &cross; |
| | Mengatur kop surat & logo satuan kerja | &check; | &check; | &check; | &cross; |
| | Mengatur standarisasi format dokumen kertas | &check; | &check; | &check; | &cross; |
| | Mengatur konfigurasi rantai paraf rektorat | &check; | &cross; | &cross; | &cross; |
| **Kelola Pengguna**| CRUD akun pengguna, reset sandi, ubah peran | &check; | &cross; | &cross; | &cross; |
| **Profil Pribadi** | Mengubah biodata & kata sandi pribadi | &check; | &check; | &check; | &check; |
| | Mengunggah Tanda Tangan Digital resmi | &check; | &check; | &check; | &check; (Wajib pimpinan) |
| | Mengunggah Paraf Digital resmi | &check; | &cross; | &cross; | &check; (Pejabat pemaraf) |

---

## 5. BASIS DATA, RELASI, SKEMA & ERD

Sistem basis data ARSITA dirancang dengan arsitektur relasional menggunakan mesin penyimpanan **InnoDB** pada MySQL/MariaDB guna menjamin integritas referensial dan dukungan transaksi ACID.

### 5.1 Diagram Hubungan Entitas (ERD Mermaid)

```mermaid
erDiagram
    ROLES ||--o{ USERS : "memiliki"
    UNITS ||--o{ USERS : "mempekerjakan"
    UNITS ||--o{ UNITS : "induk / anak"
    UNITS ||--o{ SURAT_MASUK : "menerima"
    UNITS ||--o{ SURAT_KELUAR : "menerbitkan"
    UNITS ||--o{ FORMAT_NOMOR : "mengonfigurasi"
    UNITS ||--o{ PENGATURAN_SURAT : "memiliki_kop"

    USERS ||--o{ SURAT_KELUAR : "membuat"
    USERS ||--o{ SURAT_MASUK : "mencatat"
    USERS ||--o{ SURAT_MASUK_BACA : "membaca"
    USERS ||--o{ ACC_SURAT_KELUAR : "menyetujui_paraf"
    USERS ||--o{ DISPOSISI : "menerbitkan_disposisi"
    USERS ||--o{ DISPOSISI_TUJUAN : "menerima_tujuan"
    USERS ||--o{ TINDAK_LANJUT : "melaporkan_tugas"
    USERS ||--o{ NOTIFIKASI : "menerima_notif"
    USERS ||--o{ ARSIP_DISPOSISI : "mengarsipkan"

    KATEGORI_SURAT ||--o{ JENIS_SURAT : "mengelompokkan"
    KATEGORI_SURAT ||--o{ SURAT_KELUAR : "klasifikasi"
    KATEGORI_SURAT ||--o{ SURAT_MASUK : "klasifikasi"
    KATEGORI_SURAT ||--o{ FORMAT_NOMOR : "pola_nomor"
    KATEGORI_SURAT ||--o{ PEMETAAN_BIDANG_WR : "dipetakan_ke"

    JENIS_SURAT ||--o{ SURAT_KELUAR : "tipe_naskah"
    JENIS_SURAT ||--o{ SURAT_MASUK : "tipe_naskah"
    JENIS_SURAT ||--o{ FORMAT_NOMOR : "pola_nomor"

    SIFAT_SURATS ||--o{ SURAT_KELUAR : "tingkat_keamanan"
    SIFAT_SURATS ||--o{ SURAT_MASUK : "tingkat_keamanan"

    SURAT_KELUAR ||--o{ LAMPIRAN_SURAT_KELUAR : "memiliki_berkas"
    SURAT_KELUAR ||--o{ ACC_SURAT_KELUAR : "riwayat_acc"
    SURAT_KELUAR ||--o{ NOMOR_SURAT : "mencatat_nomor"

    SURAT_MASUK ||--o{ SURAT_MASUK_BACA : "status_baca"
    SURAT_MASUK ||--o{ DISPOSISI : "dibuatkan_disposisi"

    DISPOSISI ||--o{ DISPOSISI_TUJUAN : "memiliki_tujuan"
    DISPOSISI_TUJUAN ||--o{ TINDAK_LANJUT : "menghasilkan_laporan"
    DISPOSISI ||--o{ ARSIP_DISPOSISI : "diarsipkan_oleh"
```

---

### 5.2 Rincian Skema Tabel Basis Data (21 Tabel Utama)

#### 1. Tabel `roles`
Menyimpan daftar peran pengguna dalam aplikasi.
- `id_role` (BIGINT UNSIGNED, Primary Key, Auto Increment)
- `nama_role` (VARCHAR(50), NOT NULL, UNIQUE): `admin_rektorat`, `admin_unit`, `staff_tu`, `pimpinan`.
- `deskripsi` (TEXT, Nullable): Keterangan hak akses peran.
- `created_at`, `updated_at` (TIMESTAMP, Nullable)

#### 2. Tabel `units`
Menyimpan struktur organisasi satuan kerja kampus secara bertingkat.
- `id_unit` (BIGINT UNSIGNED, Primary Key, Auto Increment)
- `nama_unit` (VARCHAR(150), NOT NULL): Nama lengkap satuan kerja (misal: "Fakultas Ilmu Tarbiyah dan Keguruan").
- `kode_unit` (VARCHAR(30), NOT NULL, Index): Kode resmi satuan kerja (misal: "UN.14", "Fak.01", "Prodi.03", "UP.II").
- `level` (ENUM, NOT NULL): `'rektorat'`, `'fakultas'`, `'prodi'`, `'lembaga'`, `'upt'`, `'pusat'`.
- `id_parent` (BIGINT UNSIGNED, Nullable, Foreign Key &rarr; `units.id_unit`, ON DELETE SET NULL): Relasi hierarki satuan kerja induk.
- `status` (ENUM, NOT NULL, Default `'aktif'`): `'aktif'`, `'nonaktif'`.
- `created_at`, `updated_at` (TIMESTAMP, Nullable)

#### 3. Tabel `users`
Menyimpan data identitas akun, kredensial, relasi unit, jabatan, tanda tangan, dan paraf.
- `id_user` (BIGINT UNSIGNED, Primary Key, Auto Increment)
- `nama` (VARCHAR(150), NOT NULL): Nama lengkap pejabat / staf beserta gelar.
- `username` (VARCHAR(50), NOT NULL, UNIQUE): Identitas masuk sistem.
- `password` (VARCHAR(255), NOT NULL): Hash Bcrypt kata sandi.
- `email` (VARCHAR(100), NOT NULL, UNIQUE): Alamat surel kedinasan.
- `nip` (VARCHAR(30), Nullable): Nomor Induk Pegawai resmi Kemenag.
- `id_unit` (BIGINT UNSIGNED, Nullable, Foreign Key &rarr; `units.id_unit`, ON DELETE SET NULL): Penempatan satuan kerja.
- `id_role` (BIGINT UNSIGNED, NOT NULL, Foreign Key &rarr; `roles.id_role`): Peran pengguna.
- `kode_jabatan` (VARCHAR(30), Nullable): Kode hierarki naskah dinas (misal: `R`, `R.I`, `B`, `B.I`, `F.I`).
- `tanda_tangan` (VARCHAR(255), Nullable): Lokasi berkas gambar TTD digital transparan (PNG).
- `paraf` (VARCHAR(255), Nullable): Lokasi berkas gambar paraf digital transparan (PNG).
- `status` (ENUM, NOT NULL, Default `'aktif'`): `'aktif'`, `'nonaktif'`.
- `remember_token` (VARCHAR(100), Nullable)
- `created_at`, `updated_at` (TIMESTAMP, Nullable)

#### 4. Tabel `kategori_surat`
Menyimpan kategori pokok persuratan yang terintegrasi dengan kode klasifikasi arsip.
- `id_kategori` (BIGINT UNSIGNED, Primary Key, Auto Increment)
- `nama_kategori` (VARCHAR(100), NOT NULL): Misal: "Akademik", "Keuangan", "Kepegawaian", "Umum".
- `kode_kategori` (VARCHAR(20), Nullable): Kode klasifikasi arsip resmi Kemenag (misal: `PP.04`, `KU.03`, `KP.02`, `OT.01`).
- `deskripsi` (TEXT, Nullable)
- `created_at`, `updated_at` (TIMESTAMP, Nullable)

#### 5. Tabel `jenis_surat`
Menyimpan klasifikasi jenis dokumen naskah dinas resmi.
- `id_jenis_surat` (BIGINT UNSIGNED, Primary Key, Auto Increment)
- `kategori_id` (BIGINT UNSIGNED, Nullable, Foreign Key &rarr; `kategori_surat.id_kategori`, ON DELETE SET NULL)
- `nama_jenis` (VARCHAR(100), NOT NULL): Misal: "Surat Keputusan", "Surat Tugas", "Surat Edaran", "Surat Undangan".
- `kode_jenis` (VARCHAR(20), NOT NULL): Kode singkatan naskah (misal: `SK`, `ST`, `SE`, `SU`, `SP`, `SPB`).
- `izinkan_multi_tujuan` (BOOLEAN, NOT NULL, Default `FALSE`): Penentu apakah jenis surat ini dapat dikirim ke banyak unit sekaligus untuk dipecah (*split*).
- `keterangan` (TEXT, Nullable)
- `created_at`, `updated_at` (TIMESTAMP, Nullable)

#### 6. Tabel `sifat_surats`
Menyimpan klasifikasi keamanan naskah dinas sesuai regulasi kearsipan.
- `id` (BIGINT UNSIGNED, Primary Key, Auto Increment)
- `nama` (VARCHAR(50), NOT NULL): "Biasa", "Terbatas", "Rahasia", "Sangat Rahasia".
- `kode` (VARCHAR(10), NOT NULL, UNIQUE): `B`, `T`, `R`, `SR`.
- `warna_badge` (VARCHAR(20), NOT NULL, Default `'secondary'`): Kelas warna tema indikator UI (`secondary`, `info`, `warning`, `danger`).
- `keterangan` (TEXT, Nullable)
- `created_at`, `updated_at` (TIMESTAMP, Nullable)

#### 7. Tabel `surat_masuk`
Menyimpan rekaman naskah dinas masuk (baik kiriman internal sistem maupun eksternal luar kampus).
- `id_surat_masuk` (BIGINT UNSIGNED, Primary Key, Auto Increment)
- `id_unit` (BIGINT UNSIGNED, NOT NULL, Foreign Key &rarr; `units.id_unit`): Satuan kerja penerima surat.
- `id_kategori` (BIGINT UNSIGNED, Nullable, Foreign Key &rarr; `kategori_surat.id_kategori`)
- `id_jenis_surat` (BIGINT UNSIGNED, Nullable, Foreign Key &rarr; `jenis_surat.id_jenis_surat`)
- `sifat_id` (BIGINT UNSIGNED, Nullable, Foreign Key &rarr; `sifat_surats.id`)
- `nomor_surat` (VARCHAR(100), NOT NULL): Nomor resmi yang tertera pada naskah asal.
- `tanggal_surat` (DATE, NOT NULL): Tanggal yang tertera pada surat asal.
- `tanggal_terima` (DATE, NOT NULL): Tanggal naskah diterima/diregistrasi.
- `pengirim` (VARCHAR(255), NOT NULL): Nama instansi / pihak pengirim surat.
- `perihal` (VARCHAR(255), NOT NULL): Ringkasan inti surat.
- `isi_ringkas` (TEXT, Nullable): Uraian singkat substansi naskah.
- `file_surat` (VARCHAR(255), Nullable): Lokasi berkas digital pindaian surat (PDF/gambar).
- `sudah_diteruskan_ke_pimpinan` (BOOLEAN, NOT NULL, Default `FALSE`): Status apakah naskah telah diteruskan oleh Staf TU ke pimpinan unit.
- `diteruskan_ke_user_id` (BIGINT UNSIGNED, Nullable, Foreign Key &rarr; `users.id_user`): Pimpinan spesifik yang dituju saat penerusan.
- `asal_surat_keluar_id` (BIGINT UNSIGNED, Nullable, Foreign Key &rarr; `surat_keluar.id_surat_keluar`): Relasi otomatis jika surat berasal dari sistem surat keluar ARSITA unit lain.
- `asal_disposisi_id` (BIGINT UNSIGNED, Nullable): Relasi penanda jika naskah merupakan turunan alur disposisi.
- `is_tembusan` (BOOLEAN, NOT NULL, Default `FALSE`): Penanda apakah surat masuk berstatus tembusan (baca saja).
- `status_arsip` (ENUM, NOT NULL, Default `'belum_ditinjau'`): `'belum_ditinjau'`, `'diarsipkan'`.
- `dicatat_oleh` (BIGINT UNSIGNED, Nullable, Foreign Key &rarr; `users.id_user`)
- `created_at`, `updated_at` (TIMESTAMP, Nullable)

#### 8. Tabel `surat_masuk_baca`
Merekam jejak pembacaan naskah masuk secara independen per pengguna.
- `id` (BIGINT UNSIGNED, Primary Key, Auto Increment)
- `id_surat_masuk` (BIGINT UNSIGNED, NOT NULL, Foreign Key &rarr; `surat_masuk.id_surat_masuk`, ON DELETE CASCADE)
- `id_user` (BIGINT UNSIGNED, NOT NULL, Foreign Key &rarr; `users.id_user`, ON DELETE CASCADE)
- `dibaca_pada` (TIMESTAMP, NOT NULL): Waktu pertama kali naskah dibuka/dibaca.
- UNIQUE Index: `(`id_surat_masuk`, `id_user`)`.

#### 9. Tabel `surat_keluar`
Menyimpan draf dan rekaman naskah dinas keluar yang diproses satuan kerja.
- `id_surat_keluar` (BIGINT UNSIGNED, Primary Key, Auto Increment)
- `id_unit` (BIGINT UNSIGNED, NOT NULL, Foreign Key &rarr; `units.id_unit`): Satuan kerja pembuat naskah.
- `id_jenis_surat` (BIGINT UNSIGNED, NOT NULL, Foreign Key &rarr; `jenis_surat.id_jenis_surat`)
- `id_kategori` (BIGINT UNSIGNED, Nullable, Foreign Key &rarr; `kategori_surat.id_kategori`)
- `sifat_id` (BIGINT UNSIGNED, Nullable, Foreign Key &rarr; `sifat_surats.id`)
- `nomor_surat` (VARCHAR(100), Nullable, Index): Nomor agenda resmi dinas (diisi otomatis saat ACC).
- `tanggal_surat` (DATE, Nullable): Tanggal pengesahan naskah dinas.
- `tujuan` (TEXT, NOT NULL): Teks bebas tujuan surat (misal: "Yth. Dekan Fakultas Tarbiyah").
- `tujuan_unit_id` (BIGINT UNSIGNED, Nullable, Foreign Key &rarr; `units.id_unit`): ID unit internal jika dipilih melalui rekomendasi cerdas.
- `multi_tujuan_unit_ids` (JSON, Nullable): Daftar array ID unit tujuan jika dikirim ke banyak unit internal.
- `perihal` (VARCHAR(255), NOT NULL)
- `isi_surat` (LONGTEXT, NOT NULL): Konten naskah dinas dalam format HTML / WYSIWYG.
- `tembusan` (TEXT, Nullable): Teks catatan tembusan kelembagaan.
- `tembusan_jabatan_ids` (JSON, Nullable): Array `kode_jabatan` pimpinan atasan yang ditembusi.
- `lampiran_manual` (VARCHAR(255), Nullable): Keterangan lampiran lama (dipertahankan untuk kompatibilitas data lama, bersifat baca-saja).
- `jenis_ttd` (ENUM, NOT NULL, Default `'tempel'`): `'tempel'` (elektronik), `'basah'` (tanda tangan fisik).
- `status_surat` (ENUM, NOT NULL, Default `'draft'`): `'draft'`, `'diajukan'`, `'paraf_kabag'`, `'paraf_kabiro'`, `'paraf_warek'`, `'disetujui'`, `'revisi'`.
- `dibuat_oleh` (BIGINT UNSIGNED, NOT NULL, Foreign Key &rarr; `users.id_user`)
- `disetujui_oleh` (BIGINT UNSIGNED, Nullable, Foreign Key &rarr; `users.id_user`)
- `status_arsip` (ENUM, NOT NULL, Default `'belum_ditinjau'`): `'belum_ditinjau'`, `'diarsipkan'`.
- `created_at`, `updated_at` (TIMESTAMP, Nullable)

#### 10. Tabel `lampiran_surat_keluar`
Menyimpan daftar berkas lampiran digital yang menyertai naskah dinas keluar.
- `id` (BIGINT UNSIGNED, Primary Key, Auto Increment)
- `surat_keluar_id` (BIGINT UNSIGNED, NOT NULL, Foreign Key &rarr; `surat_keluar.id_surat_keluar`, ON DELETE CASCADE)
- `nama_file_asli` (VARCHAR(255), NOT NULL): Nama berkas saat diunggah staf.
- `path_file` (VARCHAR(255), NOT NULL): Lokasi penyimpanan berkas di disk storage.
- `mime_type` (VARCHAR(100), NOT NULL): Tipe MIME berkas (misal: `application/pdf`).
- `ukuran_file` (BIGINT UNSIGNED, NOT NULL): Ukuran berkas dalam satuan bytes.
- `urutan` (INT, NOT NULL, Default `1`)
- `created_at`, `updated_at` (TIMESTAMP, Nullable)

#### 11. Tabel `acc_surat_keluar`
Merekam jejak persetujuan, telaah paraf berjenjang, dan riwayat revisi naskah keluar.
- `id_acc` (BIGINT UNSIGNED, Primary Key, Auto Increment)
- `id_surat_keluar` (BIGINT UNSIGNED, NOT NULL, Foreign Key &rarr; `surat_keluar.id_surat_keluar`, ON DELETE CASCADE)
- `id_user` (BIGINT UNSIGNED, NOT NULL, Foreign Key &rarr; `users.id_user`): Pejabat yang mengeksekusi aksi.
- `status` (ENUM, NOT NULL): `'setuju'`, `'revisi'`.
- `tahap` (VARCHAR(50), NOT NULL): `'paraf_kabag'`, `'paraf_kabiro'`, `'paraf_warek'`, `'acc_final'`.
- `catatan` (TEXT, Nullable): Alasan penolakan revisi atau catatan arahan penelaahan.
- `created_at`, `updated_at` (TIMESTAMP, Nullable)

#### 12. Tabel `format_nomor`
Menyimpan pola template penomoran naskah dinas otomatis per satuan kerja dan jenis surat.
- `id_format` (BIGINT UNSIGNED, Primary Key, Auto Increment)
- `id_unit` (BIGINT UNSIGNED, Nullable, Foreign Key &rarr; `units.id_unit`, ON DELETE CASCADE)
- `id_jenis_surat` (BIGINT UNSIGNED, Nullable, Foreign Key &rarr; `jenis_surat.id_jenis_surat`, ON DELETE CASCADE)
- `kategori_id` (BIGINT UNSIGNED, Nullable, Foreign Key &rarr; `kategori_surat.id_kategori`, ON DELETE CASCADE)
- `format_nomor` (VARCHAR(150), NOT NULL): Pola string token penomoran (misal: `{sifat_kode}-{nomor4}/Un.14/{kode_jabatan}/{kode_arsip}/{bulan}/{tahun}`).
- `contoh` (VARCHAR(150), Nullable): Pratinjau hasil evaluasi token.
- `nomor_terakhir` (INT UNSIGNED, NOT NULL, Default `0`): Nilai counter urut surat saat ini.
- `aktif` (BOOLEAN, NOT NULL, Default `TRUE`)
- `created_at`, `updated_at` (TIMESTAMP, Nullable)

#### 13. Tabel `nomor_surat`
Menyimpan log nomor dinas resmi yang telah diterbitkan untuk mencegah duplikasi.
- `id_nomor` (BIGINT UNSIGNED, Primary Key, Auto Increment)
- `id_surat_keluar` (BIGINT UNSIGNED, NOT NULL, Foreign Key &rarr; `surat_keluar.id_surat_keluar`, ON DELETE CASCADE)
- `nomor_surat` (VARCHAR(100), NOT NULL, UNIQUE, Index): String nomor agenda resmi yang terkunci.
- `tanggal_dibuat` (DATE, NOT NULL)
- `created_at`, `updated_at` (TIMESTAMP, Nullable)

#### 14. Tabel `pengaturan_surat`
Menyimpan pengaturan kop surat dan standarisasi tata letak fisik dokumen per satuan kerja.
- `id` (BIGINT UNSIGNED, Primary Key, Auto Increment)
- `id_unit` (BIGINT UNSIGNED, Nullable, Foreign Key &rarr; `units.id_unit`, ON DELETE CASCADE)
- `nama_instansi` (VARCHAR(150), NOT NULL, Default `'KEMENTERIAN AGAMA REPUBLIK INDONESIA'`)
- `baris_1` (VARCHAR(200), Nullable): Teks header baris 1 kop (misal: "UNIVERSITAS ISLAM NEGERI").
- `baris_2` (VARCHAR(200), Nullable): Teks header baris 2 kop (misal: "SIBER SYEKH NURJATI CIREBON").
- `baris_3` (VARCHAR(200), Nullable): Teks nama fakultas / satuan kerja spesifik.
- `baris_4` (VARCHAR(200), Nullable): Alamat, nomor telepon, dan faksimili instansi.
- `baris_5` (VARCHAR(200), Nullable): Alamat situs web resmi dan surel kedinasan.
- `logo_path` (VARCHAR(255), Nullable): Lokasi berkas logo instansi kustom.
- `font_family` (VARCHAR(50), NOT NULL, Default `'Times New Roman'`): Pilihan font kop (`Times New Roman`, `Arial`, `Calibri`).
- `garis_pembatas` (BOOLEAN, NOT NULL, Default `TRUE`): Tampilan garis ganda pembatas kop surat.
- `ukuran_kertas` (ENUM, NOT NULL, Default `'A4'`): `'A4'`, `'F4'` (Folio).
- `orientasi` (ENUM, NOT NULL, Default `'portrait'`): `'portrait'`, `'landscape'`.
- `margin_atas` (DECIMAL(4,1), NOT NULL, Default `2.0`): Margin dalam satuan cm.
- `margin_bawah` (DECIMAL(4,1), NOT NULL, Default `2.0`)
- `margin_kiri` (DECIMAL(4,1), NOT NULL, Default `2.5`)
- `margin_kanan` (DECIMAL(4,1), NOT NULL, Default `2.0`)
- `font_dokumen` (VARCHAR(50), NOT NULL, Default `'Arial'`): Font isi dokumen naskah dinas.
- `ukuran_font_dokumen` (INT, NOT NULL, Default `11`): Ukuran font naskah dalam satuan pt.
- `spasi_baris` (DECIMAL(3,1), NOT NULL, Default `1.15`): Line spacing dokumen.
- `created_at`, `updated_at` (TIMESTAMP, Nullable)

#### 15. Tabel `disposisi`
Menyimpan lembar instruksi disposisi yang diterbitkan oleh pimpinan unit.
- `id_disposisi` (BIGINT UNSIGNED, Primary Key, Auto Increment)
- `id_surat_masuk` (BIGINT UNSIGNED, NOT NULL, Foreign Key &rarr; `surat_masuk.id_surat_masuk`, ON DELETE CASCADE)
- `id_pengirim` (BIGINT UNSIGNED, NOT NULL, Foreign Key &rarr; `users.id_user`): Pimpinan yang mendisposisikan.
- `sifat` (ENUM, NOT NULL, Default `'biasa'`): `'biasa'`, `'segera'`, `'sangat_segera'`, `'rahasia'`.
- `instruksi` (TEXT, NOT NULL): Arahan tindakan pimpinan (misal: "Tindak lanjuti", "Pelajari & beri pertimbangan").
- `catatan` (TEXT, Nullable): Catatan pengingat tambahan dari pimpinan.
- `tenggat_waktu` (DATE, Nullable): Batas akhir pelaksanaan tugas.
- `parent_disposisi_id` (BIGINT UNSIGNED, Nullable, Foreign Key &rarr; `disposisi.id_disposisi`, ON DELETE SET NULL): Relasi induk jika disposisi merupakan turunan berjenjang.
- `created_at`, `updated_at` (TIMESTAMP, Nullable)

#### 16. Tabel `disposisi_tujuan`
Menyimpan relasi penerima target instruksi pada lembar disposisi.
- `id_disposisi_tujuan` (BIGINT UNSIGNED, Primary Key, Auto Increment)
- `id_disposisi` (BIGINT UNSIGNED, NOT NULL, Foreign Key &rarr; `disposisi.id_disposisi`, ON DELETE CASCADE)
- `id_user_tujuan` (BIGINT UNSIGNED, Nullable, Foreign Key &rarr; `users.id_user`, ON DELETE CASCADE): Pejabat/staf spesifik yang ditugaskan.
- `id_unit_tujuan` (BIGINT UNSIGNED, Nullable, Foreign Key &rarr; `units.id_unit`, ON DELETE CASCADE): Satuan kerja tujuan instruksi.
- `status` (ENUM, NOT NULL, Default `'belum_diproses'`): `'belum_diproses'`, `'selesai'`.
- `created_at`, `updated_at` (TIMESTAMP, Nullable)

#### 17. Tabel `tindak_lanjut`
Menyimpan rekaman laporan pelaksanaan dan bukti penyelesaian tugas dari penerima disposisi akhir.
- `id_tindak_lanjut` (BIGINT UNSIGNED, Primary Key, Auto Increment)
- `id_disposisi_tujuan` (BIGINT UNSIGNED, NOT NULL, Foreign Key &rarr; `disposisi_tujuan.id_disposisi_tujuan`, ON DELETE CASCADE)
- `id_user` (BIGINT UNSIGNED, NOT NULL, Foreign Key &rarr; `users.id_user`): Staf pelaksana yang melaporkan.
- `keterangan` (TEXT, NOT NULL): Uraian hasil pelaksanaan tugas kedinasan.
- `file_bukti` (VARCHAR(255), Nullable): Lokasi berkas digital bukti dukung penyelesaian tugas.
- `tanggal_selesai` (DATE, NOT NULL): Tanggal laporan diserahkan.
- `created_at`, `updated_at` (TIMESTAMP, Nullable)

#### 18. Tabel `arsip_disposisi`
Merekam pengarsipan mandiri lembar disposisi per akun pengguna.
- `id` (BIGINT UNSIGNED, Primary Key, Auto Increment)
- `id_disposisi` (BIGINT UNSIGNED, NOT NULL, Foreign Key &rarr; `disposisi.id_disposisi`, ON DELETE CASCADE)
- `id_user` (BIGINT UNSIGNED, NOT NULL, Foreign Key &rarr; `users.id_user`, ON DELETE CASCADE)
- `diarsipkan_pada` (TIMESTAMP, NOT NULL)
- UNIQUE Index: `(`id_disposisi`, `id_user`)`.

#### 19. Tabel `notifikasi`
Menyimpan antrean lonceng notifikasi dinas bagi setiap pengguna sistem.
- `id_notifikasi` (BIGINT UNSIGNED, Primary Key, Auto Increment)
- `id_user` (BIGINT UNSIGNED, NOT NULL, Foreign Key &rarr; `users.id_user`, ON DELETE CASCADE): Target penerima notifikasi.
- `judul` (VARCHAR(150), NOT NULL): Judul singkat pemberitahuan.
- `pesan` (TEXT, NOT NULL): Rincian pesan notifikasi.
- `tipe` (VARCHAR(50), NOT NULL): Jenis aksi (`surat_masuk`, `disposisi_masuk`, `persetujuan_acc`, `revisi_surat`, `tindak_lanjut`).
- `link` (VARCHAR(255), Nullable): URL tujuan saat notifikasi diklik.
- `dibaca` (BOOLEAN, NOT NULL, Default `FALSE`): Status keterbacaan notifikasi.
- `created_at`, `updated_at` (TIMESTAMP, Nullable)

#### 20. Tabel `pengaturan_rantai_paraf`
Menyimpan urutan pejabat pemaraf pada alur paraf berjenjang rektorat.
- `id` (BIGINT UNSIGNED, Primary Key, Auto Increment)
- `urutan` (INT, NOT NULL): Nilai tahapan urutan (misal: 1 untuk Kabag, 2 untuk Kabiro/WR).
- `kode_jabatan` (VARCHAR(30), NOT NULL): Kode jabatan pemaraf berwenang.
- `keterangan` (VARCHAR(100), Nullable)
- `aktif` (BOOLEAN, NOT NULL, Default `TRUE`)
- `created_at`, `updated_at` (TIMESTAMP, Nullable)

#### 21. Tabel `pemetaan_bidang_wr`
Menyimpan konfigurasi pemetaan kategori surat dinas ke Wakil Rektor bidang terkait.
- `id` (BIGINT UNSIGNED, Primary Key, Auto Increment)
- `id_kategori` (BIGINT UNSIGNED, NOT NULL, Foreign Key &rarr; `kategori_surat.id_kategori`, ON DELETE CASCADE)
- `kode_jabatan_wr` (VARCHAR(30), NOT NULL): Kode jabatan tujuan pemaraf (`R.I`, `R.II`, atau `R.III`).
- `created_at`, `updated_at` (TIMESTAMP, Nullable)

---

## 6. DAFTAR HALAMAN & MENU NAVIGASI

Navigasi sistem ARSITA terbagi menjadi beberapa kelompok menu vertikal pada sidebar kiri dan panel utilitas pada topbar atas:

```mermaid
graph TD
    A[Pengguna Masuk Sistem] --> B{Sesi Autentikasi}
    B -- Belum Login --> C[Halaman Login: /login]
    B -- Terautentikasi --> D[Master Layout: layouts/app.blade.php]
    D --> E1[Menu Utama: Dashboard]
    D --> E2[Kelompok Persuratan: Surat Masuk & Surat Keluar]
    D --> E3[Kelompok Disposisi: Disposisi Masuk & Disposisi Keluar]
    D --> E4[Kelompok Persetujuan: Persetujuan ACC]
    D --> E5[Kelompok Arsip & Laporan: Arsip & Pencarian, Rekap & Laporan]
    D --> E6[Kelompok Pengaturan: 7 Tab Pengaturan Sistem]
    D --> E7[Kelompok Master Data: Unit, Kategori, Pengguna]
    D --> E8[Profil Pengguna & Kelola TTD/Paraf]
```

### 6.1 Rincian Seluruh Halaman Antarmuka Aplikasi

#### 1. Halaman Login
- **Rute**: `GET /login` & `POST /login` (`name: login`)
- **Controller & View**: `AuthController@showLogin`, `resources/views/auth/login.blade.php`
- **Akses**: Publik tamu (*guest only*). Pengguna yang telah login otomatis dialihkan ke Dashboard.
- **Isi Halaman**: Kartu masuk resmi ARSITA berlatar pastel kampus, logo ARSITA & logo UINSSC, formulir input username/email dan password, tombol *"Masuk ke Sistem"*, serta pengingat keamanan kredensial.
- **Validasi**: `username` (wajib, string), `password` (wajib, string). Menampilkan pesan error *"Kredensial yang diberikan tidak cocok dengan data kami"* bila gagal.

#### 2. Halaman Dashboard
- **Rute**: `GET /` (`name: dashboard`)
- **Controller & View**: `DashboardController@index`, `resources/views/dashboard/index.blade.php`
- **Akses**: Seluruh pengguna terautentikasi (`admin_rektorat`, `admin_unit`, `staff_tu`, `pimpinan`).
- **Isi Halaman**:
  - Banner sapaan resmi bersandi nama pengguna, jabatan, dan satuan kerja.
  - Kartu Metrik Statistik Utama:
    1. *Total Surat Masuk*: Menghitung naskah masuk di unit pengguna.
    2. *Surat Masuk Perlu Ditinjau*: Naskah masuk yang belum diarsipkan.
    3. *Total Surat Keluar*: Naskah dinas keluar yang diproses unit.
    4. *Disposisi Masuk Aktif*: Instruksi disposisi yang belum diselesaikan laporan tindak lanjutnya.
    5. *Disposisi Keluar*: Lembar disposisi yang telah diterbitkan pimpinan.
    6. *Persetujuan Tertunda*: Khusus pimpinan, menampilkan jumlah naskah yang menunggu telaah paraf atau persetujuan ACC.
  - Tabel Pintasan Cepat: Naskah masuk terbaru dan disposisi aktif yang memerlukan perhatian segera.

#### 3. Halaman Indeks Surat Masuk
- **Rute**: `GET /surat-masuk` (`name: surat-masuk.index`)
- **Controller & View**: `SuratMasukController@index`, `resources/views/surat_masuk/index.blade.php`
- **Akses**: Seluruh pengguna terautentikasi (disaring sesuai unit pengguna).
- **Isi Halaman**:
  - Bilah alat: Tombol *"Tambah Surat Masuk"* (khusus Staf TU / Admin), input pencarian teks, dropdown filter kategori surat, filter status arsip, dan filter status baca.
  - Tabel Data Naskah Masuk:
    - Kolom: Nomor Surat Asal, Tanggal Terima, Instansi Pengirim, Perihal Naskah, Kategori, Status Alur (Belum Diteruskan / Diteruskan ke Pimpinan / Terdisposisi), Status Baca (Baru / Dibaca), dan Kolom Aksi.
    - Penanda Khusus: Badge **"Tembusan"** berwarna ungu muda untuk surat yang hanya bersifat tembusan informasi.
  - Baris Tabel Interaktif (*Clickable Rows*): Mengklik area baris tabel langsung membuka halaman detail naskah dinas terkait.
  - Tampilan Kosong (*Empty State*): Ilustrasi dan pesan *"Belum ada data surat masuk"* bila pencarian/filter tidak menemukan hasil.

#### 4. Halaman Registrasi Surat Masuk (Create)
- **Rute**: `GET /surat-masuk/create` & `POST /surat-masuk` (`name: surat-masuk.create`, `surat-masuk.store`)
- **Controller & View**: `SuratMasukController@create`, `resources/views/surat_masuk/create.blade.php`
- **Akses**: `staff_tu`, `admin_unit`, `admin_rektorat`.
- **Isi Formulir**: Nomor surat asal, tanggal surat, tanggal terima, nama pengirim/instansi luar, perihal, isi ringkas naskah, pilihan kategori, pilihan sifat keamanan, dan unggah berkas pindaian naskah asli (PDF/JPG maksimal 10 MB).

#### 5. Halaman Detail Surat Masuk (Show)
- **Rute**: `GET /surat-masuk/{id}` (`name: surat-masuk.show`)
- **Controller & View**: `SuratMasukController@show`, `resources/views/surat_masuk/show.blade.php`
- **Akses**: Pengguna yang berhak sesuai `SuratMasukPolicy`.
- **Isi Halaman**: Rincian metadata naskah, pratinjau berkas pindaian, riwayat pembacaan naskah oleh pimpinan/staf, dan tombol aksi kondisional:
  - Tombol *"Teruskan ke Pimpinan"*: Khusus Staf TU bila surat belum diteruskan.
  - Tombol *"Disposisi Surat"*: Khusus Pimpinan unit penerima.
  - Tombol *"Arsipkan"*: Tombol tunggal untuk memindahkan status surat ke arsip.

#### 6. Halaman Indeks Surat Keluar
- **Rute**: `GET /surat-keluar` (`name: surat-keluar.index`)
- **Controller & View**: `SuratKeluarController@index`, `resources/views/surat_keluar/index.blade.php`
- **Akses**: Seluruh pengguna terautentikasi.
- **Isi Halaman**:
  - Bilah alat: Tombol *"+ Buat Surat Keluar"* (Staf TU / Admin), filter status naskah (Draft, Diajukan, Paraf, Disetujui, Revisi), dan kotak pencarian perihal/nomor dinas.
  - Tabel Naskah Keluar: Kolom Nomor Agenda Resmi, Tanggal Pengesahan, Perihal Naskah, Tujuan Naskah, Pejabat Penandatangan, Badge Status Tahapan Naskah, dan Menu Aksi Cepat.

#### 7. Halaman Pembuatan Surat Keluar (Create)
- **Rute**: `GET /surat-keluar/create` & `POST /surat-keluar` (`name: surat-keluar.create`, `surat-keluar.store`)
- **Controller & View**: `SuratKeluarController@create`, `resources/views/surat_keluar/create.blade.php`
- **Akses**: `staff_tu`, `admin_unit`, `admin_rektorat`.
- **Isi Formulir**:
  - Pilihan Jenis Surat & Kategori Naskah.
  - Pilihan Klasifikasi Sifat Keamanan Dokumen.
  - **Bilah Input Tujuan Naskah dengan Rekomendasi Cerdas**: Input teks bebas yang secara otomatis memunculkan dropdown autocomplete jika staf mengetik nama satuan kerja internal kampus.
  - Pilihan Mode Cetak Tanda Tangan: Tanda Tangan Tempel (Elektronik) atau Tanda Tangan Basah.
  - Pilihan Tembusan Berbasis Jabatan: Checklist pejabat atasan yang sah ditembusi.
  - Editor Konten Naskah Dinas (Perihal & Isi Surat).
  - Zona Unggah Berkas Lampiran Multi-File (PDF, DOCX, XLSX, gambar hingga 10 MB per berkas).
  - Tombol Simpan Draf dan Tombol Live Preview Naskah Ber-Kop Otomatis.

#### 8. Halaman Pratinjau & Detail Surat Keluar (Show)
- **Rute**: `GET /surat-keluar/{id}` (`name: surat-keluar.show`)
- **Controller & View**: `SuratKeluarController@show`, `resources/views/surat_keluar/show.blade.php`
- **Akses**: Pengguna yang berhak sesuai `SuratKeluarPolicy`.
- **Isi Halaman**: Pratinjau tata letak dokumen naskah dinas menyerupai kertas cetak asli, kop surat dinamis, nomor dinas resmi (bila sudah ACC), status posisi tahapan paraf, daftar lampiran berkas, log riwayat telaah/penolakan, tombol *"Ajukan Persetujuan"*, tombol *"Edit Draf"* (jika status draf/revisi), dan tombol *"Cetak Naskah Resmi"* (aktif hanya setelah ACC penuh).

#### 9. Halaman Antarmuka Persetujuan & Telaah Paraf (Persetujuan ACC)
- **Rute**: `GET /persetujuan` & `GET /persetujuan/{id}` (`name: persetujuan.index`, `persetujuan.show`)
- **Controller & View**: `PersetujuanController@index`, `PersetujuanController@show`, `resources/views/persetujuan/`
- **Akses**: Khusus pengguna role `pimpinan` dan `admin_rektorat`.
- **Isi Halaman**:
  - Daftar antrean naskah dinas yang memerlukan giliran paraf atau persetujuan akhir dari pejabat yang bersangkutan.
  - Panel Telaah Naskah: Lembar pratinjau surat utuh berdampingan dengan kotak aksi pejabat:
    - Tombol *"Setujui / Berikan Paraf (ACC)"*: Memvalidasi kelengkapan TTD/paraf digital pejabat di profil sebelum memproses.
    - Tombol *"Kembalikan untuk Revisi"*: Menampilkan modal dialog yang mewajibkan pengisian alasan penolakan secara terperinci.

#### 10. Halaman Disposisi Masuk
- **Rute**: `GET /disposisi` (`name: disposisi.index`)
- **Controller & View**: `DisposisiController@index`, `resources/views/disposisi/index.blade.php`
- **Akses**: Seluruh pengguna terautentikasi (menerima disposisi unit/jabatan).
- **Isi Halaman**: Daftar lembar instruksi disposisi yang dialamatkan kepada pengguna atau satuan kerjanya, menampilkan sifat kecepatan (Biasa, Segera, Sangat Segera, Rahasia), instruksi tindakan, batas tenggat waktu (*deadline*), status penyelesaian tugas, tombol pintas *"Lihat Surat Asli"*, dan tombol *"Tindak Lanjut"*.

#### 11. Halaman Disposisi Keluar & Lacak
- **Rute**: `GET /disposisi/riwayat` & `GET /disposisi/{id}/lacak` (`name: disposisi.riwayat`, `disposisi.lacak`)
- **Controller & View**: `DisposisiController@riwayat`, `DisposisiController@lacak`, `resources/views/disposisi/`
- **Akses**: `pimpinan`, `staff_tu`, `admin_rektorat`.
- **Isi Halaman**:
  - Riwayat seluruh lembar disposisi yang telah diterbitkan oleh pimpinan unit bersangkutan (bersifat *read-only* demi menjaga validitas instruksi dinas).
  - **Panel Lacak Garis Waktu (*Tracking Timeline*)**: Visualisasi diagram kronologis perjalanan disposisi dari pimpinan awal, penerusan pejabat struktural, penerima akhir teknis, hingga resume laporan tindak lanjut beserta berkas bukti dukungnya.

#### 12. Halaman Arsip & Pencarian Terpadu
- **Rute**: `GET /arsip` (`name: arsip.index`)
- **Controller & View**: `ArsipLaporanController@arsip`, `resources/views/arsip/index.blade.php`
- **Akses**: Seluruh pengguna terautentikasi (berlingkup unit).
- **Isi Halaman**: Tab navigasi arsip terpadu (Arsip Surat Masuk, Arsip Surat Keluar, Arsip Disposisi), bilah pencarian global naskah & agenda, filter tahun dan kode klasifikasi arsip, tombol aksi *"Pulihkan Dokumen (Restore)"*, dan tombol *"Hapus Permanen"* (khusus Admin Rektorat).

#### 13. Halaman Rekap & Laporan Eksekutif
- **Rute**: `GET /laporan`, `GET /laporan/pdf`, `GET /laporan/excel` (`name: laporan.index`, `laporan.pdf`, `laporan.excel`)
- **Controller & View**: `ArsipLaporanController@laporan`, `resources/views/laporan/index.blade.php`
- **Akses**: `pimpinan`, `staff_tu`, `admin_unit`, `admin_rektorat`.
- **Isi Halaman**: Rekapitulasi volume persuratan dinas berdasarkan rentang tanggal kalender, kategori surat, dan unit kerja; grafik statistik; tombol *"Cetak Laporan PDF"* ber-kop resmi; dan tombol *"Ekspor Data Excel (.xlsx)"*.

#### 14. Panel 7 Tab Pengaturan Sistem
- **Rute**: `GET /pengaturan` (`name: pengaturan.index`)
- **Controller & View**: `PengaturanController@index`, `resources/views/pengaturan/index.blade.php`
- **Akses**: `admin_rektorat`, `admin_unit`, `staff_tu` (dengan tab kondisional).
- **Isi 7 Tab Pengaturan**:
  1. *Tab Penomoran Surat*: Kelola template token penomoran, setel ulang counter nomor urut terakhir, simulasi pratinjau contoh nomor.
  2. *Tab Sifat & Keamanan*: Kelola klasifikasi Biasa, Terbatas, Rahasia, Sangat Rahasia, dan warna tema badge.
  3. *Tab Kategori & Jenis*: Kelola nama kategori, kode klasifikasi arsip, nama jenis surat, kode singkatan jenis, dan toggle izin multi-unit split.
  4. *Tab Unit Organisasi*: Kelola struktur master unit kampus, kode unit resmi, tingkat hierarki, dan unit induk (`id_parent`).
  5. *Tab Kop Surat*: Konfigurasi baris teks 1-5 kop, unggah logo instansi, pilihan jenis font, garis pembatas ganda, live preview, dan opsi pewarisan kop universitas.
  6. *Tab Format Dokumen*: Standarisasi ukuran kertas cetak (A4 & F4/Folio), orientasi, margin halaman fisik (cm), font dokumen, ukuran pt, dan spasi baris.
  7. *Tab Paraf Berjenjang*: Konfigurasi rantai pejabat pemaraf rektorat, pemetaan otomatis kategori naskah ke Wakil Rektor bidang terkait, dan toggle keaktifan alur paraf.

#### 15. Halaman Profil Pengguna & Tanda Tangan / Paraf Digital
- **Rute**: `GET /profil` & `PUT /profil` (`name: profil.index`, `profil.update`)
- **Controller & View**: `ProfilController@index`, `resources/views/profil/index.blade.php`
- **Akses**: Seluruh pengguna terautentikasi.
- **Isi Halaman**: Formulir pembaruan nama lengkap, surel, NIP, nomor kontak, ganti kata sandi akun, zona unggah gambar **Tanda Tangan Digital Transparan (PNG)**, dan zona unggah gambar **Paraf Digital Transparan (PNG)** dengan pratinjau instan.

#### 16. Halaman Manajemen Pengguna (User Management)
- **Rute**: `GET /pengguna`, `POST /pengguna`, `GET /pengguna/{id}/edit`, `PUT /pengguna/{id}`, `DELETE /pengguna/{id}` (`name: pengguna.*`)
- **Controller & View**: `PenggunaController`, `resources/views/pengguna/`
- **Akses**: Khusus `admin_rektorat`.
- **Isi Halaman**: Tabel seluruh akun pengguna kampus, filter peran & unit, formulir pendaftaran pengguna baru, pengubahan peran/unit/kode jabatan, reset kata sandi, dan penonaktifan status akun pengguna.

---

## 7. FITUR LENGKAP PER MENU APLIKASI

Berikut rincian mendalam mengenai cara kerja fungsional dari setiap modul menu pada bilah navigasi ARSITA:

### 7.1 Dashboard & Statistik Real-Time
1. **Penyaringan Berdasarkan Satuan Kerja (*Unit Scoping*)**:
   - Jika pengguna memiliki peran `admin_rektorat`, dashboard menampilkan angka agregat seluruh universitas.
   - Jika pengguna merupakan `admin_unit`, `staff_tu`, atau `pimpinan` satuan kerja tertentu, query database otomatis membatasi data hanya pada `id_unit` milik pengguna (`$query->where('id_unit', $user->id_unit)`).
2. **Penyaringan Khusus Meja Pimpinan**:
   - Untuk pengguna `pimpinan` pada unit yang memiliki staf TU, surat masuk yang dihitung dan ditampilkan di dashboard **hanya surat yang telah diteruskan oleh TU** (`sudah_diteruskan_ke_pimpinan = true`), baik yang ditujukan secara umum ke unitnya maupun yang secara spesifik dialamatkan ke `id_user` pimpinan tersebut.
3. **Pemisahan Disposisi dari Surat Masuk**:
   - Query surat masuk di dashboard secara tegas mengecualikan naskah yang berasal dari alur disposisi (`whereNull('asal_disposisi_id')`) guna mencegah penghitungan ganda antara surat masuk asli dan lembar disposisi.

---

### 7.2 Modul Surat Masuk
1. **Penerimaan Simultan Dua Pintu**:
   - Begitu sebuah naskah masuk diregistrasikan atau diinjeksi otomatis dari persetujuan surat keluar unit lain, surat tersebut langsung berstatus ada di inbox unit penerima.
   - Baik Staf TU maupun Pimpinan dapat melihat keberadaan naskah dinas tersebut pada daftar naskah masuk unitnya.
2. **Status Baca Independen (*Per-Recipient Read Tracking*)**:
   - Dibangun menggunakan tabel terpisah `surat_masuk_baca`.
   - Ketika Staf TU membuka dan membaca surat, sistem mencatat `id_user` staf tersebut pada tabel `surat_masuk_baca`. Status surat bagi Staf TU berubah menjadi "Dibaca".
   - Namun bagi Pimpinan, status surat tetap "Belum Dibaca" (ditandai dengan badge hijau tebal dan teks tebal) sampai Pimpinan tersebut secara mandiri membuka naskah dinas tersebut di akunnya. Pembacaan oleh TU tidak akan mengubah status baca Pimpinan, dan sebaliknya.
3. **Penanganan Khusus Naskah Bertanda "Tembusan"**:
   - Jika naskah masuk memiliki atribut `is_tembusan = true` (berasal dari pemilihan tembusan naskah keluar unit lain):
     - Diberi penanda visual berupa badge ungu khusus bertuliskan **"Tembusan"**.
     - Sifat naskah murni **untuk diketahui / arsip baca saja**.
     - Tombol *"Teruskan ke Pimpinan"* dan tombol *"Disposisi"* dinonaktifkan / disembunyikan secara otomatis pada halaman detail.
     - Begitu penerima tembusan membuka naskah tersebut, badge counter notifikasi sistem langsung padam secara otomatis.
4. **Penerusan Naskah oleh TU ke Pimpinan (*Forward to Leadership*)**:
   - Staf TU yang telah memverifikasi kelengkapan fisik/digital surat masuk mengeklik tombol *"Teruskan ke Pimpinan"*.
   - Staf dapat memilih pimpinan spesifik (misal: Dekan atau salah satu Wakil Dekan) atau meneruskan secara terbuka ke seluruh pimpinan unit.
   - Kolom `sudah_diteruskan_ke_pimpinan` diperbarui menjadi `true`, dan sistem secara otomatis menerbitkan notifikasi prioritas tinggi ke akun pimpinan yang dituju.
5. **Aksi Arsip Tunggal**:
   - Setiap naskah masuk memiliki satu tombol *"Arsipkan"* pada halaman detail dan baris aksi. Pengarsipan memindahkan status arsip menjadi `diarsipkan` tanpa menghapus data naskah dinas asli dari pangkalan data.

---

### 7.3 Modul Surat Keluar
1. **Rekomendasi Cerdas Unit Tujuan (*Smart Unit Autocomplete*)**:
   - Saat staf mengetik nama tujuan pada kolom input tujuan naskah, event listener JavaScript dengan mekanisme debounce (300 ms) memicu pencarian asinkron ke server.
   - Server mencocokkan input teks dengan nama unit, kode unit resmi, dan singkatan satuan kerja aktif se-universitas (misal: mengetik "Informatika" langsung memunculkan "Prodi Informatika - Fak.01").
   - Jika staf mengeklik salah satu rekomendasi unit internal kampus:
     - Sistem mencatat `tujuan_unit_id` (atau array pada `multi_tujuan_unit_ids`).
     - Muncul indikator hijau: *"Tujuan Internal Terverifikasi — Naskah dinas akan otomatis terkirim ke Surat Masuk unit penerima seketika saat disetujui (ACC)."*
   - Jika yang diketik bukan unit internal kampus (misal: instansi kementerian luar, pemerintah daerah, mitra swasta):
     - Teks tetap tersimpan sebagai tujuan bebas string biasa.
     - Sistem menandai bahwa tidak ada pengiriman digital otomatis internal kampus untuk tujuan eksternal tersebut.
2. **Pemecahan Otomatis Multi-Unit Tujuan (*Multi-Unit Auto Split*)**:
   - Berlaku untuk jenis naskah yang memiliki izin multi-tujuan (`izinkan_multi_tujuan = true`, seperti Surat Undangan, Surat Edaran, atau Pengumuman).
   - Staf dapat memilih beberapa unit internal sekaligus (misal: FITK, FSEI, FUAD, dan Pascasarjana).
   - Begitu naskah dinas mencapai status persetujuan akhir (ACC) oleh penandatangan:
     - `ArsitaService::prosesMultiUnitSuratKeluar()` berjalan secara transaksional.
     - Sistem membuat klona naskah masuk mandiri untuk setiap unit penerima.
     - Salam pembuka / sebutan tujuan pada naskah masuk masing-masing unit disesuaikan secara personal dan otomatis:
       - Untuk Fakultas Tarbiyah: *"Yth. Dekan Fakultas Ilmu Tarbiyah dan Keguruan"*.
       - Untuk Fakultas Syariah: *"Yth. Dekan Fakultas Syariah dan Ekonomi Islam"*.
       - Untuk Program Studi: *"Yth. Ketua Program Studi ..."*.
     - Dengan demikian, setiap unit penerima menerima naskah dinas resmi yang tertuju khusus kepada kepala satuan kerjanya masing-masing.
3. **Tembusan Berbasis Jabatan Hierarkis ke Atas**:
   - Input tembusan tidak lagi berupa teks bebas yang rawan salah ketik, melainkan berbentuk daftar centang jabatan resmi (`tembusan_jabatan_ids`).
   - Sesuai aturan tata naskah dinas kedinasan, tembusan naskah **hanya diperkenankan mengalir secara vertikal ke atas** (ke pejabat pimpinan atasan pembuat naskah).
   - Unit prodi hanya dapat menembuskan ke Dekan/Wadek; unit fakultas dapat menembuskan ke Rektor/Warek; unit internal dilarang membuat tembusan hierarkis ke bawah.
4. **Pilihan Cetak Ganda: Tanda Tangan Tempel vs Tanda Tangan Basah**:
   - Pengguna menentukan atribut `jenis_ttd`:
     - **`tempel` (Tanda Tangan Elektronik)**: Saat dicetak / diekspor ke PDF, sistem langsung menyematkan gambar tanda tangan digital pejabat penandatangan yang telah terverifikasi di profilnya.
     - **`basah` (Tanda Tangan Fisik Manual)**: Saat dicetak / diekspor ke PDF, sistem **menyembunyikan gambar tanda tangan** dan memberikan ruang kosong bertinggi proporsional agar pejabat dapat membubuhkan tanda tangan tinta pena dan stempel basah secara manual. Namun, **seluruh gambar paraf pejabat pemaraf berjenjang tetap tercetak secara sah** di samping baris nama jabatan.
5. **Kunci Mutlak Pengunduhan & Pencetakan Naskah**:
   - Ditopang oleh method `cetak()` pada `SuratKeluarPolicy`.
   - Naskah dinas keluar yang masih berstatus `draft`, `diajukan`, `paraf_kabag`, `paraf_kabiro`, atau `paraf_warek` **sama sekali tidak dapat diunduh atau dicetak PDF resmi**. Tombol cetak terkunci dan akses URL langsung `GET /surat-keluar/{id}/cetak` akan menghasilkan penolakan HTTP 403 Forbidden. Naskah dinas hanya sah dicetak setelah memperoleh status ACC final.

---

### 7.4 Modul Disposisi Masuk & Tindak Lanjut
1. **Lembar Instruksi Disposisi Resmi**:
   - Menampilkan nomor surat asal, tanggal terima, identitas pengirim naskah, perihal, dan berkas pindaian naskah dinas.
   - Memuat parameter instruksi pimpinan:
     - Sifat Disposisi: Biasa, Segera, Sangat Segera, Rahasia.
     - Instruksi Tindakan Resmi: Pilihan arahan tindakan baku (misal: "Tindak lanjuti segera", "Pelajari & beri telaah", "Hadiri / wakili", "Siapkan bahan rapat", "Arsipkan").
     - Catatan Khusus Pimpinan: Arahan naratif tambahan dari pejabat.
     - Batas Tenggat Waktu (*Deadline*): Tanggal target penyelesaian tugas.
2. **Pintasan Cepat Meninjau Naskah Asli (*View Original Letter*)**:
   - Pada setiap lembar disposisi, tersedia tombol pintasan *"Lihat Surat Asli"*.
   - Memberikan akses kepada pejabat/staf pelaksana teknis yang terlibat dalam rantai disposisi untuk membaca naskah dinas induk beserta seluruh berkas lampirannya secara transparan, meskipun naskah induk tersebut berada di tabel `surat_masuk`.
3. **Pelaporan Penyelesaian Tugas oleh Penerima Akhir (*Final Execution Report*)**:
   - Pengguna yang menjadi target akhir disposisi (`disposisi_tujuan`) memiliki tombol *"Isi Tindak Lanjut"*.
   - Formulir mewajibkan pengisian:
     - Tanggal penyelesaian tugas.
     - Uraian resume hasil pelaksanaan tugas kedinasan secara rinci.
     - Unggahan berkas digital bukti pelaksanaan tugas (PDF laporan, foto kegiatan, dokumen hasil, maksimal 10 MB).
   - Setelah laporan disimpan:
     - Status tujuan disposisi pada tabel `disposisi_tujuan` berubah menjadi `selesai`.
     - Counter notifikasi disposisi aktif pada akun pelaksana otomatis padam.
     - Seluruh riwayat laporan tindak lanjut langsung dapat dilihat oleh pejabat pengirim disposisi pada garis waktu pelacakan.

---

### 7.5 Modul Disposisi Keluar & Pelacakan Garis Waktu
1. **Sifat Baca-Saja Riwayat Terbitan**:
   - Halaman `disposisi.riwayat` menampilkan seluruh lembar disposisi yang telah diterbitkan oleh pimpinan unit.
   - Begitu lembar disposisi diterbitkan dan mengalir ke unit bawahan, instruksi dan catatan disposisi tersebut **terkunci permanen (*read-only*)** untuk menjamin integritas perintah kedinasan dan mencegah manipulasi instruksi di kemudian hari.
2. **Pelacakan Garis Waktu Disposisi (*Tracking Timeline*)**:
   - Rute `GET /disposisi/{id}/lacak` didesain khusus hanya untuk:
     - Pimpinan pembuat disposisi awal.
     - Staf TU dari unit kerja yang menerbitkan disposisi awal.
     - Administrator Rektorat.
   - Pihak di luar rantai pengaju dilarang mengakses halaman pelacakan ini demi menjaga kerahasiaan instruksi internal.
   - Halaman pelacakan memvisualisasikan:
     - Node 1: Pendaftaran naskah dinas masuk oleh Staf TU.
     - Node 2: Penerbitan disposisi pertama oleh pimpinan puncak unit.
     - Node 3: Penerusan disposisi lanjutan bertingkat oleh pejabat struktural bawahan.
     - Node 4: Status keterbacaan instruksi oleh staf pelaksana akhir.
     - Node 5: Ringkasan laporan hasil tindak lanjut beserta berkas bukti unduhan.

---

### 7.6 Modul Persetujuan (ACC) & Paraf Berjenjang
1. **Validasi Mutlak Unggah TTD & Paraf di Profil**:
   - Sistem secara tegas mencegah pejabat menyetujui naskah tanpa kelengkapan profil digital.
   - Pada `PersetujuanController@proses`:
     - Pejabat pemaraf berjenjang (Kabag, Kabiro, WR) **wajib telah mengunggah gambar paraf digital** di profilnya. Bila kolom `paraf` kosong, tombol aksi ditolak dan muncul pesan error: *"Anda belum mengunggah berkas paraf resmi pada menu Profil. Silakan unggah paraf terlebih dahulu."*
     - Pejabat penandatangan akhir (Rektor, Dekan, Direktur) **wajib telah mengunggah gambar tanda tangan digital** di profilnya. Bila kolom `tanda_tangan` kosong, tombol ACC ditolak dan muncul pesan error: *"Anda belum mengunggah berkas tanda tangan resmi pada menu Profil. Silakan unggah tanda tangan terlebih dahulu."*
2. **Rantai Paraf Berjenjang Rektorat (3 Tahapan Ketat)**:
   - Diterapkan pada naskah keluar unit Rektorat (`id_unit = 1` atau level rektorat):
     - **Tahap I (`paraf_kabag`)**: Naskah dinas ditelaah oleh Kepala Bagian terkait. Jika disetujui, paraf Kabag dibubuhkan dan status naskah naik menjadi `paraf_kabiro`.
     - **Tahap II (`paraf_kabiro`)**: Naskah dinas ditelaah oleh Kepala Biro (Biro AUAK / Biro AAKK). Jika disetujui, status naskah naik menjadi `paraf_warek`.
     - **Tahap III (`paraf_warek`)**: Naskah dinas ditelaah oleh Wakil Rektor bidang terkait (dipilih otomatis melalui `pemetaan_bidang_wr`). Jika disetujui, status naskah naik menjadi `diajukan` menuju meja Rektor.
     - **Tahap Akhir (ACC Final)**: Rektor menelaah naskah yang telah diparaf lengkap. Begitu Rektor mengeklik *"Setujui Naskah"*, sistem membubuhkan tanda tangan digital Rektor, mengunci nomor agenda dinas resmi, dan mengubah status naskah menjadi `disetujui`.
3. **Mekanisme Penolakan Naskah (Alasan Revisi Wajib)**:
   - Jika pada salah satu tahapan paraf (atau pada saat penandatanganan akhir) pejabat menemukan kekeliruan naskah:
     - Pejabat mengeklik tombol *"Kembalikan untuk Revisi"*.
     - Modal penolakan mewajibkan pengisian catatan telaah revisi (tidak boleh kosong).
     - Sistem mencatat catatan revisi pada tabel `acc_surat_keluar` dengan status `revisi`.
     - Status naskah pada `surat_keluar` seketika diturunkan kembali menjadi **`revisi`**.
     - Alur persetujuan terhenti dan naskah dikembalikan secara otomatis ke meja Staf TU pembuat draf.
     - Setelah Staf TU memperbaiki draf naskah pada form edit, naskah diajukan ulang dan alur paraf dimulai kembali secara tertib dari tahapan awal.

---

### 7.7 Modul Arsip & Pencarian Global
1. **Manajemen Arsip Per Akun / Satuan Kerja**:
   - Menampung seluruh naskah dinas masuk, naskah keluar, dan lembar disposisi yang telah diselesaikan dan dipindahkan statusnya ke arsip.
   - Dokumen di arsip berstatus *read-only* (hanya baca).
2. **Fitur Pemulihan (*Restore Document*)**:
   - Staf atau pejabat dapat membatalkan pengarsipan naskah jika dokumen tersebut sewaktu-waktu perlu dibuka kembali alur disposisinya.
   - Tombol *"Pulihkan dari Arsip"* mengembalikan status arsip naskah menjadi `belum_ditinjau`, sehingga dokumen kembali muncul pada daftar aktif di menu persuratan utama.
3. **Pencarian Cepat Header Topbar**:
   - Pada bagian atas master layout (`layouts/app.blade.php`), tersedia bilah input *"Cari naskah / agenda..."*.
   - Saat pengguna menekan tombol Enter, input teks langsung dialihkan ke rute pencarian global: `GET /arsip?q={teks_pencarian}`.
   - Sistem mencocokkan teks ke seluruh kolom: nomor surat, perihal, isi ringkas, nama pengirim, dan instansi tujuan secara menyeluruh.

---

### 7.8 Modul Rekap & Laporan
1. **Filter Rekapitulasi Multikriteria**:
   - Menghitung rekapitulasi naskah dinas masuk, naskah dinas keluar, lembar disposisi, dan persentase penyelesaian tugas.
   - Dapat disaring berdasarkan rentang tanggal kalender (tanggal awal hingga tanggal akhir), jenis naskah, kategori surat, dan unit pelaksana.
2. **Ekspor Laporan Cetak PDF**:
   - Memformat rekapitulasi data naskah dinas ke dalam lembar dokumen cetak resmi ber-kop universitas yang siap dipresentasikan pada rapat pimpinan.
3. **Ekspor Data Spreadsheet Excel (.xlsx)**:
   - Menggunakan pustaka resmi `maatwebsite/excel`.
   - Mengunduh seluruh atribut metadata persuratan ke dalam berkas Excel dengan header kolom rapi untuk keperluan audit tata kelola kearsipan universitas.

---

### 7.9 Panel 7 Tab Pengaturan Sistem
Panel konfigurasi sistem persuratan terbagi menjadi 7 tab komprehensif:

#### Tab 1: Penomoran Surat (`format-nomor`)
- Menentukan template format nomor naskah dinas keluar berdasarkan jenis surat dan satuan kerja.
- Mendukung evaluasi token dinamis:
  - `{sifat_kode}`: Kode klasifikasi keamanan (`B`, `T`, `R`, `SR`).
  - `{nomor}`: Nomor urut naskah dinas (misal: `1`, `2`, `142`).
  - `{nomor4}`: Nomor urut naskah 4 digit dengan angka nol di depan (misal: `0001`, `0014`, `1042`).
  - `{kode_jenis}`: Kode singkatan jenis surat (misal: `SK`, `ST`, `SE`, `SU`).
  - `{kode_unit}`: Kode resmi satuan kerja pengirim (misal: `UN.14`, `Fak.01`, `Prodi.03`).
  - `{kode_jabatan}`: Kode pejabat penandatangan resmi (misal: `R`, `R.I`, `B`, `F.I`).
  - `{kode_arsip}`: Kode klasifikasi urusan arsip dinas Kemenag (misal: `PP.04`, `KU.03`, `OT.01`).
  - `{bulan}`: Angka bulan 2 digit saat ini (misal: `01` s.d. `12`).
  - `{bulan_romawi}`: Angka bulan dalam bilangan romawi (misal: `I`, `II`, `XI`, `XII`).
  - `{tahun}`: Angka tahun 4 digit saat ini (misal: `2026`).
- **Template Standar Resmi UINSSC**:
  `{sifat_kode}-{nomor4}/Un.14/{kode_jabatan}/{kode_arsip}/{bulan}/{tahun}`  
  &rarr; Menghasilkan nomor dinas sah: **`B-0001/Un.14/R.I/PP.04/11/2026`**.
- **Fitur Setel Ulang Nomor Urut Terakhir (*Counter Reset*)**:
  - Khusus Staf TU dan Administrator (pimpinan hanya baca).
  - Digunakan saat pergantian tahun kalender untuk mereset counter kembali ke angka 0 atau menyinkronkan nomor buku register manual dengan sistem digital.

#### Tab 2: Sifat / Keamanan Surat (`klasifikasi-sifat`)
- Mengelola data master tabel `sifat_surats`.
- Menentukan klasifikasi keamanan naskah: Biasa (`B`), Terbatas (`T`), Rahasia (`R`), dan Sangat Rahasia (`SR`).
- Menetapkan kode sifat yang disuntikkan ke token `{sifat_kode}` dan warna badge tema pada antarmuka pengguna.

#### Tab 3: Kategori & Jenis Surat (`kategori-jenis`)
- Mengelola data master tabel `kategori_surat` dan `jenis_surat`.
- Menentukan `kode_kategori` yang secara otomatis menjadi rujukan token `{kode_arsip}` naskah dinas.
- Mengatur relasi jenis naskah ke kategori induk serta mengaktifkan toggle `izinkan_multi_tujuan`.

#### Tab 4: Unit Organisasi (`unit-organisasi`)
- Khusus diakses oleh `admin_rektorat`.
- Mengelola data master satuan kerja kampus: penambahan unit baru, pengubahan nama unit, penetapan kode unit naskah, tingkat hierarki (`rektorat`, `fakultas`, `prodi`, `lembaga`, `upt`, `pusat`), dan relasi unit induk (`id_parent`).

#### Tab 5: Kop Surat (`kop-surat`)
- Mengatur tata letak kop surat dinamis per satuan kerja.
- Pengaturan meliputi: Teks baris 1-5, logo instansi, pilihan font (`Times New Roman`, `Arial`, `Calibri`), dan garis pembatas ganda (*double horizontal line*).
- **Mekanisme Pewarisan (*Inheritance*)**: Jika sebuah satuan kerja tingkat program studi atau pusat belum mengunggah kop surat kustom, sistem secara cerdas mewarisi format kop standar universitas dari unit Rektorat, dengan baris 3 otomatis digantikan menjadi nama program studi bersangkutan.
- Dilengkapi fitur *Live Preview* kop surat instan sebelum disimpan.

#### Tab 6: Format Dokumen (`format-surat`)
- Mengatur standarisasi fisik lembar naskah dinas cetak:
  - Ukuran Kertas: A4 (`210 x 297 mm`) atau F4 / Folio (`215 x 330 mm`).
  - Orientasi Kertas: Potret (*Portrait*) atau Lanskap (*Landscape*).
  - Margin Kertas Fisik (cm): Atas (default 2.0 cm), Bawah (2.0 cm), Kiri (2.5 cm), Kanan (2.0 cm).
  - Tipografi Dokumen: Pilihan jenis font isi surat (`Arial`, `Times New Roman`, `Calibri`), ukuran font dalam satuan pt (default 11 pt), dan spasi baris naskah dinas (default 1.15).

#### Tab 7: Paraf Berjenjang (`paraf-berjenjang`)
- Khusus diakses oleh `admin_rektorat`.
- Mengatur tabel `pengaturan_rantai_paraf`: mengaktifkan/menonaktifkan alur paraf berjenjang dan menyusun urutan tingkat pejabat pemaraf.
- Mengatur tabel `pemetaan_bidang_wr`: memetakan kategori naskah dinas ke Wakil Rektor bidang terkait (misal: Kategori Akademik dipetakan ke `R.I`, Kategori Keuangan/Kepegawaian ke `R.II`, Kategori Kemahasiswaan/Kerjasama ke `R.III`).

---

### 7.10 Modul Profil & Manajemen Pengguna
1. **Pengelolaan Profil Mandiri (`profil.index`)**:
   - Seluruh pengguna dapat memperbarui biodata pribadi, alamat surel, dan kata sandi akun.
   - Pejabat pimpinan dapat mengunggah berkas **Tanda Tangan Digital Resmi** (format PNG transparan, maksimal 2 MB).
   - Pejabat pemaraf rektorat dapat mengunggah berkas **Paraf Digital Resmi** (format PNG transparan, maksimal 2 MB).
   - Dilengkapi fungsi pratinjau dan tombol hapus tanda tangan/paraf bila pejabat ingin memperbarui spesimen tanda tangannya.
2. **Manajemen Akun Pengguna (`pengguna.index`)**:
   - Dikelola terpusat oleh Admin Rektorat.
   - Menyediakan fitur pembuatan akun staf baru, pemetaan peran (`id_role`), penempatan satuan kerja (`id_unit`), penetapan `kode_jabatan`, fitur reset kata sandi default (`password123`), dan penonaktifan akses akun pegawai yang telah mutasi atau purna tugas.

---

## 8. FITUR UTAMA & LOGIKA KHUSUS SISTEM PERSURATAN

Bagian ini menguraikan logika inti, kondisi percabangan (*branching logic*), formula evaluasi, dan aturan ketat yang dieksekusi oleh mesin ARSITA:

---

### 8.1 Siklus Hidup & Aturan Khusus Naskah Surat Keluar
1. **Penyusunan Konsep (*Drafting*)**:
   - Diinisiasi oleh Staf TU atau Admin Satuan Kerja.
   - Sistem menetapkan status awal naskah sebagai **`draft`**.
   - Pada status ini, nomor surat masih bernilai `NULL` (belum dialokasikan).
2. **Evaluasi Tujuan Cerdas & Multi-Unit Split**:
   - Saat formulir dikirim, sistem memeriksa apakah input tujuan cocok dengan salah satu satuan kerja kampus:
     - Jika tujuan tunggal teridentifikasi internal: dicatat pada `tujuan_unit_id`.
     - Jika naskah berjenis multi-tujuan (misal: Surat Undangan Rapat Koordinasi): staf dapat mencentang beberapa unit kampus sekaligus yang disimpan dalam format JSON pada kolom `multi_tujuan_unit_ids`.
3. **Pengelolaan Lampiran Berkas Digital**:
   - Staf dapat mengunggah beberapa berkas lampiran sekaligus.
   - Format berkas yang didukung: PDF, DOCX, XLSX, JPG, JPEG, PNG dengan batasan ukuran maksimal **10.240 KB (10 MB)** per berkas.
   - Disimpan pada direktori `storage/app/public/lampiran/` dan dicatat ke tabel `lampiran_surat_keluar`.
   - Jumlah berkas lampiran otomatis dihitung untuk mengisi baris *"Lampiran: X Berkas"* pada blok kepala naskah dinas cetak.
4. **Pengajuan ke Alur Persetujuan**:
   - Staf menekan tombol *"Ajukan Persetujuan"*.
   - Sistem memvalidasi kelengkapan naskah (perihal, tujuan, isi naskah tidak boleh kosong).
   - Percabangan Alur Persetujuan:
     - **Satuan Kerja Rektorat**: Naskah dialihkan ke alur paraf berjenjang. Status naskah berubah menjadi `paraf_kabag`.
     - **Satuan Kerja Non-Rektorat (Fakultas / Lembaga / UPT)**: Naskah langsung dialihkan ke meja Pimpinan Unit (Dekan / Direktur / Kepala UPT). Status naskah berubah menjadi `diajukan`.

---

### 8.2 Logika Penomoran Otomatis & Pencegahan Nomor Ganda
Penomoran naskah dinas resmi di ARSITA dieksekusi secara otomatis **HANYA PADA SAAT PERSETUJUAN AKHIR (ACC)** oleh pejabat penandatangan. Sistem secara tegas melarang pembuatan nomor di awal draf untuk mencegah nomor hangus akibat revisi naskah.

```mermaid
sequenceDiagram
    autonumber
    actor P as Pimpinan Penandatangan
    participant C as PersetujuanController
    participant S as ArsitaService
    participant DB as Basis Data (InnoDB)

    P->>C: Klik "Setujui Naskah (ACC)"
    C->>S: Request Generate Nomor Resmi
    Note over S,DB: Memulai Transaksi Database (DB::beginTransaction)
    S->>DB: SELECT * FROM format_nomor WHERE ... FOR UPDATE
    Note over DB: Baris format_nomor TERKUNCI (Row Lock)
    S->>S: Hitung: nomor_baru = nomor_terakhir + 1
    S->>S: Evaluasi Token: {sifat_kode}, {nomor4}, {kode_unit}, dll.
    S->>DB: UPDATE format_nomor SET nomor_terakhir = nomor_baru
    S->>DB: INSERT INTO nomor_surat (nomor_surat, ...)
    S->>DB: UPDATE surat_keluar SET nomor_surat = nomor_terbentuk, status_surat = 'disetujui'
    Note over S,DB: Selesaikan Transaksi (DB::commit)
    Note over DB: Kunci Baris Dilepaskan
    C-->>P: Naskah Resmi Disahkan Ber-Nomor Sah
```

#### Mekanisme Pencegahan Nomor Ganda (*Concurrency Protection*):
1. **Penguncian Baris Database (*Row-Level Locking*)**:
   - Menggunakan klausa Eloquent `FormatNomor::where(...)->lockForUpdate()->first()`.
   - Jika dua staf atau pejabat mengeklik ACC pada milidetik yang sama untuk jenis surat yang sama, proses transaksi kedua akan menunggu (*wait queue*) hingga proses pertama selesai meng-commit penambahan counter.
2. **Kendala Keunikan (*Unique Constraint*)**:
   - Kolom `nomor_surat` pada tabel `nomor_surat` diproteksi indeks unik tingkat database (`UNIQUE KEY`). Jika terjadi anomali sistem yang menghasilkan nomor sama, database akan menolak penyimpanan secara otomatis dan memicu pengulangan transaksi (*retry*).

---

### 8.3 Tata Letak Tanda Tangan & Spesifikasi Paraf Berjenjang
Penempatan tanda tangan dan paraf pada lembar naskah dinas diatur secara presisi memenuhi kaidah tata naskah dinas kedinasan:

#### 1. Formasi Blok Tanda Tangan & Paraf
Di bawah paragraf penutup surat, terdapat blok tanda tangan pejabat:

```
                                            [Nama Satuan Kerja / Kota], [Tanggal Sah]
                                            [Nama Jabatan Penandatangan],
                  
                  [PARAF KABAG]                         [PARAF WAREK / KABIRO]
                  (Sebelah Kiri)                            (Sebelah Kanan)
                  
                                        [GAMBAR TTD DIGITAL]
                                     (Hanya Tampil Setelah ACC)
                  
                                            [Nama Lengkap Pejabat]
                                            NIP. [Nomor Induk Pegawai]
```

#### 2. Ketentuan Penempatan Posisi Paraf:
- **Sebelah KANAN Nama Jabatan**: Ditempati oleh paraf **Wakil Rektor** (untuk surat bertanda tangan Rektor) atau **Kepala Biro** (untuk surat bertanda tangan Wakil Rektor).
- **Sebelah KIRI Nama Jabatan**: Ditempati oleh paraf **Kepala Bagian** terkait.
- **Offset Vertikal**: Gambar paraf diturunkan secara halus sekitar **6 s.d. 10 piksel** sejajar dengan garis teks nama jabatan penandatangan, sehingga posisi paraf tidak menutupi nama jabatan, tidak menutupi tanda tangan, dan tidak menutupi nama pejabat.
- **Dimensi Gambar Paraf**: Tinggi dipatok antara **25 s.d. 35 piksel** dengan properti CSS `object-fit: contain` untuk menjaga rasio aspek spesimen paraf asli.
- **Kondisi Tampil Paraf**: Gambar paraf seorang pemaraf **hanya akan dirender jika pemaraf tersebut telah benar-benar memberikan persetujuan paraf**. Jika pemaraf belum memaraf, area tersebut dibiarkan kosong bersih.

#### 3. Ketentuan Render Tanda Tangan:
- **Sebelum Surat di-ACC**: Area tanda tangan tetap dialokasikan tingginya (tinggi wadah 70–90 px), namun **gambar tanda tangan sama sekali tidak ditampilkan** (kosong). Hal ini berlaku di pratinjau staf, detail naskah, maupun pratinjau telaah pimpinan.
- **Setelah Surat di-ACC**: Gambar tanda tangan digital pejabat penandatangan otomatis muncul mengisi ruang tanda tangan tersebut.

---

### 8.4 Alur Disposisi Dua Pintu & Pelaporan Bertingkat
Disposisi di ARSITA menerapkan mekanisme dua pintu (*two-gate flow*) yang mencerminkan etika birokrasi kampus:

```mermaid
flowchart TD
    A[Surat Masuk Tiba di Satuan Kerja] --> B[Pintu 1: Meja Staf TU Unit]
    B --> C{Pemeriksaan Kelengkapan}
    C -- Tidak Lengkap / Keliru --> D[Staf TU Kembalikan / Klarifikasi]
    C -- Lengkap & Sah --> E[Staf TU Klik 'Teruskan ke Pimpinan']
    E --> F[Pintu 2: Meja Pimpinan Unit]
    F --> G[Pimpinan Menerbitkan Lembar Disposisi]
    G --> H{Arah Disposisi}
    H -- Diteruskan ke Pejabat Struktural Bawahan --> I[Disposisi Lanjutan Bertingkat]
    I --> J[Pejabat Bawahan Meneruskan ke Pelaksana]
    H -- Langsung ke Staf Pelaksana Akhir --> J
    J --> K[Pelaksana Teknis Menjalankan Instruksi]
    K --> L[Pelaksana Mengunggah Laporan & Bukti Selesai]
    L --> M[Status Disposisi Berubah Menjadi 'Selesai']
    M --> N[Garis Waktu Pelacakan Pengaju Terupdate Tuntas]
```

#### Aturan Ketat Disposisi:
1. **Disposisi Murni Vertikal Tanpa Tembusan**: Lembar disposisi hanya mengalir dari atasan ke bawahan secara hirarkis. Tidak ada fitur tembusan menyamping pada lembar disposisi.
2. **Kewajiban Pelaporan Bukti**: Status lembar disposisi tidak dapat ditutup secara sepihak sebelum penerima akhir mengunggah laporan hasil kerja beserta bukti dukung digital.

---

### 8.5 Mesin Notifikasi Terpusat (`ArsitaService::hitungNotifikasi`)
ARSITA tidak mengandalkan perhitungan manual yang terfragmentasi pada setiap controller, melainkan menggunakan metode terpusat tunggal pada `ArsitaService::hitungNotifikasi(User $user)`.

#### Matriks Sumber Perhitungan Notifikasi per Menu:
1. **Surat Masuk (`badge_sm`)**:
   - Menghitung naskah masuk di unit pengguna yang berstatus `belum_ditinjau` (belum diarsipkan).
   - Untuk Pimpinan: Hanya menghitung surat yang telah diteruskan ke mejanya dan belum ia baca secara mandiri (`whereNotIn('id_surat_masuk', $bacaIds)`).
   - Untuk naskah tembusan: Otomatis padam dari hitungan begitu naskah dibuka.
2. **Surat Keluar (`badge_sk`)**:
   - Menghitung naskah keluar di unit pengguna yang berstatus `revisi` (perlu tindakan perbaikan draf segera oleh Staf TU).
3. **Disposisi Masuk (`badge_dm`)**:
   - Menghitung lembar disposisi yang dialamatkan kepada pengguna atau satuan kerjanya yang masih berstatus `belum_diproses`.
4. **Disposisi Keluar (`badge_dk`)**:
   - Menghitung lembar disposisi yang telah dikirim oleh pimpinan namun pelaksana akhirnya belum menyelesaikan laporan tindak lanjut.
5. **Persetujuan ACC (`badge_acc`)**:
   - Khusus Pimpinan Rektorat: Menghitung naskah keluar yang sedang menunggu giliran parafnya (berdasarkan urutan rantai paraf dan pemetaan WR) atau naskah siap ACC akhir oleh Rektor.
   - Khusus Pimpinan Non-Rektorat: Menghitung naskah keluar unitnya yang berstatus `diajukan`.
6. **Total Notifikasi Header (`total_notif`)**:
   - Penjumlahan matematis instan: `badge_sm + badge_sk + badge_dm + badge_dk + badge_acc`.
   - Mengontrol angka badge merah pada ikon lonceng header topbar. Jika total > 99, UI otomatis memformat angka menjadi `99+`.

#### Sinkronisasi Real-Time (Polling Asinkron):
Pada berkas `public/assets/js/app.js`, sistem menjalankan script polling ringan setiap 20 detik ke endpoint JSON `GET /notifikasi/list`. Begitu staf atau pimpinan menyelesaikan suatu tugas di tab browser lain, seluruh counter badge pada sidebar dan lonceng header di layar pengguna otomatis tersinkronisasi seketika tanpa perlu memuat ulang (*refresh*) halaman penuh.

---

## 9. DIAGRAM ALUR KERJA SISTEM (MERMAID)

Berikut kumpulan diagram alur kerja resmi yang menggambarkan interaksi antar-entitas dan tahapan proses naskah di sistem ARSITA:

### 9.1 Alur Naskah Surat Keluar Lengkap (End-to-End)

```mermaid
flowchart TD
    Start([Staf TU Buka Form Buat Surat Keluar]) --> Input[Input Data: Jenis, Kategori, Sifat, Perihal, Isi]
    Input --> Tujuan{Ketik Tujuan Naskah}
    Tujuan -- Ketik Nama Satuan Kerja Kampus --> Auto[Sistem Munculkan Rekomendasi Cerdas]
    Auto --> SelectInternal[Pilih Unit Internal Kampus]
    Tujuan -- Ketik Nama Instansi Luar --> FreeText[Tersimpan Sebagai Teks Bebas]
    
    SelectInternal --> Attach[Unggah Berkas Lampiran Multi-File]
    FreeText --> Attach
    Attach --> Draft[Simpan Sebagai Draf]
    Draft --> Preview[Pratinjau Naskah Ber-Kop Dinamis]
    Preview --> Submit[Klik 'Ajukan Persetujuan']
    
    Submit --> CheckUnit{Satuan Kerja Pengirim?}
    CheckUnit -- Unit Rektorat --> Paraf1[Tahap 1: Telaah Paraf Kabag]
    Paraf1 --> AccKabag{Keputusan Kabag}
    AccKabag -- Tolak --> Reject1[Catat Alasan Revisi -> Status 'revisi']
    Reject1 --> FormEdit[Staf TU Perbaiki Draf Naskah]
    FormEdit --> Submit
    
    AccKabag -- Setuju --> Paraf2[Tahap 2: Telaah Paraf Warek / Kabiro]
    Paraf2 --> AccWarek{Keputusan Warek/Kabiro}
    AccWarek -- Tolak --> Reject1
    AccWarek -- Setuju --> AccRektor[Tahap Akhir: Telaah ACC Rektor]
    
    CheckUnit -- Unit Non-Rektorat --> AccPimpinan[Persetujuan Dekan / Pimpinan Unit]
    
    AccRektor --> FinalACC{Persetujuan Akhir}
    AccPimpinan --> FinalACC
    
    FinalACC -- Tolak --> Reject1
    FinalACC -- Setujui --> RowLock[Kunci Baris DB Transaksional lockForUpdate]
    RowLock --> GenNo[Bentuk Nomor Dinas Resmi dari Template Token]
    GenNo --> SignTTD[Sematkan Tanda Tangan Digital Pejabat]
    SignTTD --> CommitDB[Commit Transaksi Database -> Status 'disetujui']
    
    CommitDB --> CheckMulti{Multi-Unit Internal?}
    CheckMulti -- Ya --> Split[Pecah Otomatis Jadi 1 Surat Masuk per Unit Ber-Yth Personal]
    CheckMulti -- Tidak --> SingleInject[Injeksi ke Surat Masuk Unit Tujuan]
    
    Split --> Selesai([Naskah Sah: Siap Cetak PDF Tempel/Basah & Diarsipkan])
    SingleInject --> Selesai
```

---

### 9.2 Alur Disposisi Berjenjang dari Pengaju Hingga Laporan

```mermaid
sequenceDiagram
    autonumber
    actor TU as Staf TU Unit
    actor P1 as Pimpinan Satuan Kerja
    actor P2 as Pejabat Struktural Bawahan
    actor ST as Staf Pelaksana Teknis
    participant S as Sistem ARSITA

    TU->>S: Catat Surat Masuk & Unggah Berkas
    TU->>S: Klik "Teruskan ke Pimpinan"
    S-->>P1: Notifikasi Surat Masuk Baru di Meja Pimpinan
    P1->>S: Buka Naskah & Klik "Buat Disposisi"
    P1->>S: Tentukan Sifat, Instruksi, Tenggat, dan Pejabat Bawahan
    S-->>P2: Notifikasi Lembar Disposisi Masuk
    P2->>S: Telaah Disposisi & Teruskan Lanjutan ke Pelaksana
    S-->>ST: Notifikasi Instruksi Disposisi Pelaksana
    ST->>S: Klik "Lihat Surat Asli" untuk Mempelajari Naskah Induk
    Note over ST: Menjalankan Tugas Kedinasan Lapangan / Teknis
    ST->>S: Klik "Tindak Lanjut": Isi Uraian & Unggah Berkas Bukti Selesai
    S->>S: Perbarui Status Tujuan Disposisi -> 'selesai'
    S-->>P1: Notifikasi: Laporan Tindak Lanjut Telah Diserahkan
    P1->>S: Buka Menu "Lacak Disposisi" -> Garis Waktu Lengkap Terverifikasi Tuntas
```

---

## 10. USE CASE & SKENARIO OPERASIONAL

### 10.1 Aktor Utama Sistem
1. **Aktor 1: Admin Rektorat**: Pengelola konfigurasi global universitas, master satuan kerja, format nomor, dan manajemen pengguna se-kampus.
2. **Aktor 2: Admin Satuan Kerja**: Pengelola profil unit lokal, kop surat unit kerja, dan format fisik dokumen lokal.
3. **Aktor 3: Staf Tata Usaha / Sekretaris**: Operator pencatatan naskah masuk, drafter naskah dinas keluar, pengarsip dokumen, dan pelacak alur.
4. **Aktor 4: Pimpinan Penandatangan (Rektor / Dekan / Direktur)**: Pejabat otoritas penandatanganan naskah resmi kedinasan dan penerbit disposisi utama.
5. **Aktor 5: Pimpinan Pemaraf (Wakil Rektor, Kepala Biro, Kepala Bagian)**: Pejabat penelaah substansi naskah dinas berjenjang rektorat.
6. **Aktor 6: Staf Pelaksana Akhir**: Pegawai penerima penugasan disposisi yang wajib mengeksekusi instruksi dan melaporkan bukti dukung hasil kerja.

---

### 10.2 Tabel Use Case Spesifikasi Fungsional

| Use Case ID | Nama Use Case | Aktor Terlibat | Prasyarat | Skenario Alur Utama | Skenario Alternatif / Pengecualian | Hasil Akhir |
|:---|:---|:---|:---|:---|:---|:---|
| **UC-01** | Otentikasi Masuk Sistem | Seluruh Pengguna | Akun berstatus `aktif` di database | 1. Input username & password<br>2. Sistem validasi Bcrypt<br>3. Redirect ke Dashboard | Kredensial salah: muncul alert error merah, sesi tetap guest | Pengguna masuk dashboard berlingkup unit |
| **UC-02** | Registrasi Naskah Masuk | Staf TU, Admin | Telah login | 1. Input metadata surat masuk<br>2. Unggah file scan PDF<br>3. Simpan naskah masuk | File bukan PDF/gambar atau > 10 MB: ditolak sistem | Surat tercatat di tabel `surat_masuk` |
| **UC-03** | Penerusan ke Meja Pimpinan | Staf TU | Surat masuk berstatus `belum_diteruskan` | 1. Klik 'Teruskan ke Pimpinan'<br>2. Pilih pimpinan target<br>3. Konfirmasi | Unit tidak memiliki pimpinan aktif: muncul peringatan | Surat muncul di meja pimpinan, notifikasi terbit |
| **UC-04** | Pembuatan Draf Surat Keluar | Staf TU, Admin | Telah login | 1. Pilih jenis & kategori surat<br>2. Ketik tujuan & pilih rekomendasi cerdas<br>3. Tulis perihal & isi naskah<br>4. Unggah lampiran<br>5. Simpan draf | Jenis surat multi-tujuan: staf dapat mencentang beberapa unit | Draf tersimpan di `surat_keluar`, status `draft` |
| **UC-05** | Pengajuan Alur Persetujuan | Staf TU | Surat keluar berstatus `draft` / `revisi` | 1. Buka detail naskah<br>2. Klik 'Ajukan Persetujuan' | Unit rektorat: status naik ke `paraf_kabag`<br>Unit non-rektorat: status naik ke `diajukan` | Naskah berpindah ke antrean menu Persetujuan ACC |
| **UC-06** | Pembubuhan Paraf Berjenjang | Pimpinan Pemaraf (Kabag/Kabiro/WR) | Berada pada giliran tahap paraf yang sah | 1. Buka naskah di menu Persetujuan<br>2. Telaah isi dokumen<br>3. Klik 'Setujui / Paraf' | Pemaraf belum unggah paraf di profil: sistem memblokir aksi dan meminta unggah paraf | Naskah naik ke tahapan paraf berikutnya / meja Rektor |
| **UC-07** | Pengesahan Akhir (ACC) & Penomoran | Rektor / Dekan / Pimpinan Unit | Naskah telah diparaf lengkap / siap ACC | 1. Buka naskah di Persetujuan<br>2. Klik 'Setujui Naskah (ACC)'<br>3. Sistem kunci row-lock DB<br>4. Sistem alokasikan nomor urut<br>5. Bubuhkan TTD digital | Pejabat belum unggah TTD di profil: aksi diblokir dengan peringatan wajib TTD | Surat sah, nomor terkunci, naskah terkirim ke tujuan |
| **UC-08** | Penolakan Naskah (Revisi) | Pejabat Pemaraf / Penandatangan | Naskah dalam antrean persetujuan | 1. Klik 'Kembalikan untuk Revisi'<br>2. Isi catatan telaah revisi wajib<br>3. Konfirmasi | Catatan revisi dikosongkan: sistem memvalidasi wajib isi | Status turun ke `revisi`, naskah kembali ke staf TU |
| **UC-09** | Penerbitan Lembar Disposisi | Pimpinan Unit | Surat masuk tersedia di unitnya | 1. Klik 'Disposisi'<br>2. Tentukan sifat, arahan, tenggat, tujuan<br>3. Terbitkan | Naskah bertanda Tembusan: tombol disposisi tidak tersedia | Lembar disposisi terbit, notifikasi terkirim |
| **UC-10** | Pelaporan Tindak Lanjut | Staf Pelaksana Akhir | Menjadi target tujuan disposisi | 1. Buka Disposisi Masuk<br>2. Klik 'Tindak Lanjut'<br>3. Isi resume kerja & unggah bukti<br>4. Simpan laporan | Berkas bukti > 10 MB: sistem menolak berkas | Disposisi tuntas, status `selesai`, timeline terupdate |
| **UC-11** | Pelacakan Garis Waktu | Pimpinan / TU Pengaju Asal | Disposisi telah diterbitkan | 1. Buka Disposisi Keluar<br>2. Klik tombol 'Lacak'<br>3. Tinjau alur kronologis | Diakses oleh unit non-pengaju: sistem tolak HTTP 403 | Grafik garis waktu perjalanan naskah tampil transparan |
| **UC-12** | Ekspor Rekapitulasi Data | Seluruh Pengguna Berwenang | Telah login | 1. Buka menu Laporan<br>2. Saring rentang tanggal<br>3. Klik 'Cetak PDF' atau 'Excel' | Tidak ada data di rentang waktu: laporan tercetak kosong | Berkas .pdf ber-kop atau .xlsx terunduh ke komputer |

---

## 11. STATUS & SIKLUS HIDUP DOKUMEN

### 11.1 Diagram State Naskah Surat Keluar

```mermaid
stateDiagram-v2
    [*] --> Draft : Staf TU Membuat Konsep Naskah
    Draft --> Draft : Edit Draf / Unggah Lampiran
    Draft --> Diajukan : Staf TU Ajukan (Unit Non-Rektorat)
    Draft --> ParafKabag : Staf TU Ajukan (Unit Rektorat)
    
    ParafKabag --> Revisi : Kabag Tolak (Wajib Catatan)
    ParafKabag --> ParafKabiro : Kabag Memaraf Naskah
    
    ParafKabiro --> Revisi : Kabiro Tolak (Wajib Catatan)
    ParafKabiro --> ParafWarek : Kabiro Memaraf Naskah
    
    ParafWarek --> Revisi : Warek Tolak (Wajib Catatan)
    ParafWarek --> Diajukan : Warek Memaraf Naskah (Meja Rektor)
    
    Diajukan --> Revisi : Rektor / Dekan Tolak
    Diajukan --> Disetujui : Rektor / Dekan Klik ACC
    
    Revisi --> Draft : Staf TU Memperbaiki Naskah
    
    Disetujui --> Diarsipkan : Staf / Pejabat Klik Arsipkan
    Diarsipkan --> Disetujui : Pulihkan dari Arsip (Restore)
    
    Disetujui --> [*]
```

### 11.2 Definisi Makna Seluruh Status Naskah
- **`draft`**: Konsep naskah dinas baru yang sedang disusun, nomor surat masih kosong, dapat diubah dan dihapus oleh staf pembuat.
- **`diajukan`**: Naskah dinas yang telah diserahkan ke meja pimpinan penandatangan akhir (Dekan pada fakultas atau Rektor pada rektorat setelah paraf lengkap).
- **`paraf_kabag`**: Tahap penelaahan naskah keluar rektorat oleh Kepala Bagian terkait.
- **`paraf_kabiro`**: Tahap penelaahan naskah keluar rektorat oleh Kepala Biro AUAK/AAKK.
- **`paraf_warek`**: Tahap penelaahan naskah keluar rektorat oleh Wakil Rektor bidang terkait.
- **`disetujui`**: Naskah dinas telah disahkan secara penuh (ACC) oleh penandatangan akhir, nomor agenda dinas telah dialokasikan secara permanen, tanda tangan digital disematkan, dan naskah sah dicetak/diunduh.
- **`revisi`**: Naskah dinas dikembalikan oleh pejabat penelaah kepada staf pembuat karena kekeliruan isi/format, disertai catatan telaah perbaikan yang wajib dibenahi.
- **`belum_ditinjau`**: Status naskah masuk baru yang masih aktif di inbox dan belum dipindahkan ke arsip.
- **`diarsipkan`**: Dokumen persuratan yang telah selesai diproses dan disimpan pada pangkalan arsip digital (bersifat baca-saja).
- **`belum_diproses`**: Lembar instruksi disposisi yang belum diselesaikan laporan tindak lanjutnya oleh staf penerima.
- **`selesai`**: Lembar disposisi yang telah ditindaklanjuti secara tuntas dibuktikan dengan unggahan berkas laporan penyelesaian tugas.

---

## 12. KEAMANAN, OTORISASI & VALIDASI BACKEND

ARSITA menerapkan prinsip keamanan berlapis (*defense-in-depth*) untuk melindungi kerahasiaan dan integritas dokumen kedinasan:

### 12.1 Autentikasi & Manajemen Sesi
- **Penyimpanan Kredensial**: Seluruh kata sandi dienkripsi menggunakan algoritma hashing **Bcrypt** standar industri via `Hash::make()`.
- **Proteksi Akses Guest & Auth**: Rute dilindungi middleware `auth` dan `guest` bawaan Laravel. Percobaan akses URL internal tanpa sesi aktif otomatis dialihkan ke `/login`.
- **Masa Kedaluwarsa Sesi (*Session Lifetime*)**: Sesi dibatasi maksimal 120 menit tidak aktif (`SESSION_LIFETIME = 120`) guna mencegah penyalahgunaan terminal komputer yang ditinggalkan staf di kantor.
- **Regenerasi ID Sesi**: Pada saat login berhasil, sistem memanggil `$request->session()->regenerate()` untuk mencegah serangan fiksasi sesi (*Session Fixation*).

---

### 12.2 Otorisasi Berlapis (Middleware & Policies)
1. **Middleware Peran (`role:{roles}`)**:
   - Mencegah eskalasi hak akses tingkat HTTP route.
   - Contoh: Rute manajemen pengguna `/pengguna` dikunci ketat dengan `middleware('role:admin_rektorat')`. Staf TU atau Dekan yang mencoba mengakses URL ini langsung dihadang error **HTTP 403 Forbidden**.
2. **Policy Naskah Keluar (`SuratKeluarPolicy`)**:
   - `view(User $user, SuratKeluar $suratKeluar)`: Membatasi hak baca hanya untuk unit pembuat surat, unit penerima surat, atau pembuat surat langsung.
   - `update(User $user, SuratKeluar $suratKeluar)`: Hanya diizinkan jika status naskah masih `draft` atau `revisi`, dan pengguna bertugas di unit pembuat.
   - `delete(User $user, SuratKeluar $suratKeluar)`: Hanya diizinkan jika naskah masih berstatus `draft`.
   - `cetak(User $user, SuratKeluar $suratKeluar)`: Menolak pengunduhan/pencetakan jika naskah belum berstatus ACC, bahkan untuk admin sekalipun.
3. **Policy Naskah Masuk (`SuratMasukPolicy`)**:
   - `view(User $user, SuratMasuk $suratMasuk)`: Mengizinkan akses hanya jika surat masuk ditujukan ke unit pengguna bersangkutan, ATAU jika pengguna merupakan salah satu mata rantai penerima lembar disposisi dari naskah tersebut.
   - `disposisi(User $user, SuratMasuk $suratMasuk)`: Mengizinkan pembuatan lembar disposisi hanya bagi pimpinan atau staf di unit penerima surat.

---

### 12.3 Validasi Backend & Aturan Input (Form Request Validation)
Setiap formulir masukan pengguna divalidasi secara ketat pada sisi controller:
- **Unggah Lampiran Naskah Keluar**:
  ```php
  'lampiran_files.*' => 'nullable|file|mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,png|max:10240'
  ```
  Menolak ekstensi yang berisiko bahaya (seperti `.exe`, `.php`, `.sh`, `.bat`) dan membatasi ukuran maksimal 10 MB per berkas.
- **Unggah Tanda Tangan & Paraf Digital Pejabat**:
  ```php
  'tanda_tangan' => 'required|image|mimes:png|max:2048',
  'paraf'        => 'required|image|mimes:png|max:2048'
  ```
  Mewajibkan format **PNG** (untuk mendukung transparansi latar) dan ukuran maksimal 2 MB.
- **Catatan Penolakan Revisi Naskah**:
  ```php
  'catatan' => 'required|string|min:5|max:1000'
  ```
  Mencegah penolakan tanpa arahan perbaikan yang jelas.
- **Proteksi CSRF (*Cross-Site Request Forgery*)**:
  Seluruh formulir mutasi data (`POST`, `PUT`, `DELETE`) wajib menyertakan token `@csrf` yang divalidasi oleh middleware Laravel.

---

### 12.4 Integritas Data & Proteksi Proses Ganda
- **Transaksi Database ACID**:
  Operasi kritis seperti persetujuan naskah, alokasi nomor resmi, pemecahan multi-unit, dan penerbitan disposisi dibungkus blok `DB::beginTransaction()` dan `DB::commit()`. Jika terjadi kegagalan jaringan atau server di tengah proses, seluruh perubahan dibatalkan (*rollback*) secara otomatis tanpa meninggalkan data parsial yang korup.
- **Pencegahan Klik Ganda (*Double-Submit Mitigation*)**:
  Pada komponen JavaScript frontend (`components.css` & `app.js`), tombol kirim formulir penting secara otomatis menambahkan atribut `disabled` dan menampilkan status pemrosesan spinner setelah diklik satu kali, mencegah duplikasi request HTTP yang tidak disengaja.

---

## 13. ATURAN BISNIS & LOKASI PENEGAKANNYA

Daftar bernomor berikut merangkum seluruh aturan bisnis baku yang ditegakkan di dalam kode sumber sistem ARSITA beserta berkas/fungsi penegakannya:

| No | Aturan Bisnis | Konteks & Dampak | Lokasi Penegakan Kode |
|:---:|:---|:---|:---|
| **1** | **Disposisi Murni Vertikal** | Disposisi hanya mengalir dari pimpinan atasan ke bawahan; dilarang membuat disposisi tembusan menyamping. | `app/Http/Controllers/DisposisiController.php@store` |
| **2** | **Tembusan Hanya ke Atas Berbasis Jabatan** | Pilihan tembusan naskah keluar dibatasi hanya kepada pimpinan atasan yang sah secara struktural. | `resources/views/surat_keluar/create.blade.php`, `SuratKeluarController.php` |
| **3** | **Cetak Naskah Sah Hanya Setelah ACC** | Naskah keluar tidak dapat dicetak atau diunduh PDF resminya sebelum mendapatkan persetujuan akhir (ACC). | `app/Policies/SuratKeluarPolicy.php@cetak`, `SuratKeluarController.php@cetak` |
| **4** | **Wajib Unggah TTD Sebelum ACC** | Pimpinan penandatangan akhir tidak dapat mengeklik tombol ACC bila belum mengunggah spesimen TTD di profil. | `app/Http/Controllers/PersetujuanController.php@proses` |
| **5** | **Wajib Unggah Paraf Sebelum Memaraf** | Pejabat pemaraf berjenjang tidak dapat menyetujui paraf bila belum mengunggah spesimen paraf di profil. | `app/Http/Controllers/PersetujuanController.php@proses` |
| **6** | **Paraf Khusus Naskah Keluar Rektorat** | Alur paraf berjenjang (Kabag, Kabiro, WR) hanya berlaku pada satuan kerja rektorat; unit fakultas/UPT persetujuan langsung Dekan. | `app/Services/ArsitaService.php`, `SuratKeluarController.php@ajukan` |
| **7** | **Tata Letak Paraf Presisi** | Posisi paraf Kabag di KIRI, posisi paraf Warek/Kabiro di KANAN; offset turun 6–10 px sejajar nama jabatan. | `resources/views/surat_keluar/cetak.blade.php`, `surat_keluar/show.blade.php` |
| **8** | **Paraf Tetap Dicetak pada Mode TTD Basah** | Pada pilihan cetak tanda tangan basah, gambar tanda tangan dikosongkan namun gambar paraf pemaraf tetap tercetak sah. | `resources/views/surat_keluar/cetak.blade.php` |
| **9** | **Prodi Satu Pimpinan Aktif** | Satuan kerja tingkat program studi dilarang memiliki lebih dari satu pimpinan aktif dalam satu waktu. | `app/Http/Controllers/PenggunaController.php@store`, `PengaturanController.php` |
| **10** | **Anti Nomor Ganda via DB Row Lock** | Alokasi nomor agenda dinas mengunci baris format nomor dengan `lockForUpdate()` dalam transaksi database. | `app/Services/ArsitaService.php::alokasikanNomorSurat()` |
| **11** | **Naskah Tembusan Bersifat Baca Saja** | Surat masuk yang berstatus tembusan tidak dapat dibuatkan lembar disposisi maupun laporan tindak lanjut. | `resources/views/surat_masuk/show.blade.php`, `SuratMasukPolicy.php` |
| **12** | **Penolakan Naskah Wajib Alasan Revisi** | Pejabat yang mengembalikan draf naskah wajib mengisi catatan revisi minimal 5 karakter. | `app/Http/Controllers/PersetujuanController.php@proses` |
| **13** | **Multi-Unit Split Ber-Yth Personal** | Naskah multi-unit internal dipecah otomatis menjadi naskah masuk mandiri ber-Yth pimpinan unit bersangkutan. | `app/Services/ArsitaService.php::prosesMultiUnitSuratKeluar()` |
| **14** | **Status Baca Independen Per Pengguna** | Pembacaan naskah masuk oleh Staf TU tidak memengaruhi status belum dibaca pada akun Pimpinan unit. | `app/Models/SuratMasukBaca.php`, `SuratMasukController.php@show` |
| **15** | **Pewarisan Kop Surat Otomatis** | Satuan kerja yang belum mengunggah kop kustom otomatis mewarisi kop resmi universitas dari Rektorat. | `resources/views/components/kop_surat.blade.php`, `PengaturanSurat.php` |

---

## 14. SERVICE & LOGIKA INTI APLIKASI

### 14.1 Kelas `App\Services\ArsitaService`
Merupakan pusat pengolahan logika bisnis persuratan dinas universitas. Metode-metode statis penting meliputi:

#### 1. `hitungNotifikasi(User $user): array`
- **Tujuan**: Menghitung jumlah tugas yang belum diselesaikan secara akurat untuk setiap menu navigasi.
- **Parameter**: Objek model `User` yang sedang login.
- **Return**: Array shape `['surat_masuk' => int, 'surat_keluar' => int, 'disposisi_masuk' => int, 'disposisi_keluar' => int, 'persetujuan_acc' => int, 'total' => int]`.

#### 2. `alokasikanNomorSurat(SuratKeluar $surat): string`
- **Tujuan**: Menghasilkan nomor dinas resmi secara atomik, aman dari tabrakan nomor (*race condition*).
- **Alur Proses**:
  1. Mulai transaksi database: `DB::beginTransaction()`.
  2. Cari template yang cocok di `FormatNomor` berdasarkan unit, jenis surat, dan kategori.
  3. Kunci baris data format nomor menggunakan `->lockForUpdate()`.
  4. Ambil nilai `nomor_terakhir`, tambahkan 1 menjadi `$nomorBaru`.
  5. Ganti seluruh token (`{sifat_kode}`, `{nomor4}`, `{kode_unit}`, `{kode_jabatan}`, `{kode_arsip}`, `{bulan}`, `{tahun}`) dengan nilai aktual.
  6. Perbarui counter `nomor_terakhir` pada tabel `format_nomor`.
  7. Simpan log nomor ke tabel `nomor_surat`.
  8. Commit transaksi database dan kembalikan string nomor resmi.

#### 3. `prosesMultiUnitSuratKeluar(SuratKeluar $surat): void`
- **Tujuan**: Memecah naskah dinas keluar berstatus ACC yang memiliki banyak unit tujuan menjadi naskah masuk di masing-masing unit.
- **Alur Proses**:
  1. Uraikan array JSON `multi_tujuan_unit_ids`.
  2. Lakukan iterasi untuk setiap ID unit penerima.
  3. Tentukan sebutan pimpinan unit penerima (misal: "Dekan Fakultas ...").
  4. Gandakan naskah ke tabel `surat_masuk` dengan `asal_surat_keluar_id = $surat->id_surat_keluar`.
  5. Salin relasi seluruh berkas lampiran fisik digital.
  6. Terbitkan notifikasi kedinasan ke unit penerima.

#### 4. `tglIndo(mixed $tanggal): string`
- **Tujuan**: Memformat tanggal internasional (`YYYY-MM-DD` atau objek Carbon) menjadi format tanggal resmi bahasa Indonesia (misal: "12 November 2026").

---

### 14.2 Kelas `App\Services\SignatureService`
Mengelola pemrosesan berkas spesimen tanda tangan dan paraf digital:
- `simpanTandaTangan(UploadedFile $file, User $user): string`: Menyimpan berkas PNG tanda tangan ke direktori `storage/app/public/tanda_tangan/` dengan penamaan hash aman dan menghapus berkas lama jika ada.
- `simpanParaf(UploadedFile $file, User $user): string`: Menyimpan berkas PNG paraf ke direktori `storage/app/public/paraf/`.
- `hapusTandaTangan(User $user): void` & `hapusParaf(User $user): void`: Menghapus berkas fisik dari storage dan mengosongkan kolom database.

---

## 15. DAFTAR RUTE (ROUTE CATALOG)

Tabel berikut memuat seluruh rute HTTP yang terdaftar pada sistem ARSITA beserta controller dan batas otorisasi perannya:

| HTTP Method | URI / Endpoint | Nama Rute | Controller & Method | Middleware & Peran |
|:---|:---|:---|:---|:---|
| **GET** | `/login` | `login` | `AuthController@showLogin` | `guest` |
| **POST** | `/login` | - | `AuthController@login` | `guest` |
| **GET/POST** | `/logout` | `logout` | `AuthController@logout` | `web` |
| **GET** | `/` | `dashboard` | `DashboardController@index` | `auth` |
| **GET** | `/surat-masuk` | `surat-masuk.index` | `SuratMasukController@index` | `auth` |
| **GET** | `/surat-masuk/create` | `surat-masuk.create` | `SuratMasukController@create` | `auth` |
| **POST** | `/surat-masuk` | `surat-masuk.store` | `SuratMasukController@store` | `auth` |
| **GET** | `/surat-masuk/{id}` | `surat-masuk.show` | `SuratMasukController@show` | `auth` |
| **GET** | `/surat-masuk/{id}/edit` | `surat-masuk.edit` | `SuratMasukController@edit` | `auth` |
| **PUT** | `/surat-masuk/{id}` | `surat-masuk.update` | `SuratMasukController@update` | `auth` |
| **DELETE** | `/surat-masuk/{id}` | `surat-masuk.destroy` | `SuratMasukController@destroy` | `auth` |
| **POST** | `/surat-masuk/{id}/teruskan-pimpinan` | `surat-masuk.teruskan-pimpinan` | `SuratMasukController@teruskanKePimpinan` | `auth` |
| **POST** | `/surat-masuk/{id}/arsipkan` | `surat-masuk.arsipkan` | `SuratMasukController@arsipkan` | `auth` |
| **GET** | `/surat-keluar` | `surat-keluar.index` | `SuratKeluarController@index` | `auth` |
| **GET** | `/surat-keluar/create` | `surat-keluar.create` | `SuratKeluarController@create` | `auth` |
| **POST** | `/surat-keluar` | `surat-keluar.store` | `SuratKeluarController@store` | `auth` |
| **GET** | `/surat-keluar/{id}` | `surat-keluar.show` | `SuratKeluarController@show` | `auth` |
| **GET** | `/surat-keluar/{id}/edit` | `surat-keluar.edit` | `SuratKeluarController@edit` | `auth` |
| **PUT** | `/surat-keluar/{id}` | `surat-keluar.update` | `SuratKeluarController@update` | `auth` |
| **DELETE** | `/surat-keluar/{id}` | `surat-keluar.destroy` | `SuratKeluarController@destroy` | `auth` |
| **POST** | `/surat-keluar/{id}/ajukan` | `surat-keluar.ajukan` | `SuratKeluarController@ajukan` | `auth` |
| **DELETE** | `/surat-keluar/{id}/lampiran/{id_lampiran}` | `surat-keluar.lampiran.destroy` | `SuratKeluarController@hapusLampiran` | `auth` |
| **POST** | `/surat-keluar/{id}/arsipkan` | `surat-keluar.arsipkan` | `SuratKeluarController@arsipkan` | `auth` |
| **GET** | `/surat-keluar/{id}/cetak` | `surat-keluar.cetak` | `SuratKeluarController@cetak` | `auth` (Wajib ACC) |
| **GET** | `/persetujuan` | `persetujuan.index` | `PersetujuanController@index` | `role:pimpinan,admin_rektorat` |
| **GET** | `/persetujuan/{id}` | `persetujuan.show` | `PersetujuanController@show` | `role:pimpinan,admin_rektorat` |
| **POST** | `/persetujuan/{id}/proses` | `persetujuan.proses` | `PersetujuanController@proses` | `role:pimpinan,admin_rektorat` |
| **GET** | `/disposisi` | `disposisi.index` | `DisposisiController@index` | `auth` |
| **GET** | `/disposisi/riwayat` | `disposisi.riwayat` | `DisposisiController@riwayat` | `auth` |
| **GET** | `/disposisi/buat/{surat_masuk_id}` | `disposisi.create` | `DisposisiController@create` | `auth` |
| **POST** | `/disposisi` | `disposisi.store` | `DisposisiController@store` | `auth` |
| **GET** | `/disposisi/{id}` | `disposisi.show` | `DisposisiController@show` | `auth` |
| **GET** | `/disposisi/{id}/surat` | `disposisi.surat` | `DisposisiController@lihatSurat` | `auth` |
| **GET** | `/disposisi/{id}/lacak` | `disposisi.lacak` | `DisposisiController@lacak` | `auth` |
| **POST** | `/disposisi/{id}/tindak-lanjut` | `disposisi.tindak-lanjut` | `DisposisiController@tindakLanjut` | `auth` |
| **POST** | `/disposisi/{id}/arsipkan` | `disposisi.arsipkan` | `DisposisiController@arsipkan` | `auth` |
| **POST** | `/disposisi/{id}/kembalikan-arsip` | `disposisi.kembalikan-arsip` | `DisposisiController@kembalikanArsip` | `auth` |
| **GET** | `/arsip` | `arsip.index` | `ArsipLaporanController@arsip` | `auth` |
| **DELETE** | `/arsip/disposisi/{id}` | `arsip.disposisi.hapus` | `ArsipLaporanController@hapusArsipDisposisi` | `auth` |
| **DELETE** | `/arsip/disposisi/bulk` | `arsip.disposisi.hapus-bulk` | `ArsipLaporanController@hapusArsipDisposisiBulk` | `auth` |
| **GET** | `/laporan` | `laporan.index` | `ArsipLaporanController@laporan` | `role:pimpinan,admin_rektorat,admin_unit,staff_tu` |
| **GET** | `/laporan/pdf` | `laporan.pdf` | `ArsipLaporanController@laporanPdf` | `role:pimpinan,admin_rektorat,admin_unit,staff_tu` |
| **GET** | `/laporan/excel` | `laporan.excel` | `ArsipLaporanController@laporanExcel` | `role:pimpinan,admin_rektorat,admin_unit,staff_tu` |
| **GET** | `/pengaturan` | `pengaturan.index` | `PengaturanController@index` | `role:admin_rektorat,admin_unit,staff_tu` |
| **POST** | `/pengaturan/format-nomor` | `pengaturan.format-nomor.store` | `PengaturanController@formatNomorStore` | `role:admin_rektorat,admin_unit,staff_tu` |
| **PUT** | `/pengaturan/format-nomor/{id}` | `pengaturan.format-nomor.update` | `PengaturanController@formatNomorUpdate` | `role:admin_rektorat,admin_unit,staff_tu` |
| **DELETE**| `/pengaturan/format-nomor/{id}` | `pengaturan.format-nomor.destroy` | `PengaturanController@formatNomorDestroy` | `role:admin_rektorat,admin_unit,staff_tu` |
| **PATCH**| `/pengaturan/format-nomor/{id}/setel-nomor` | `pengaturan.format-nomor.setel-nomor` | `PengaturanController@setelNomorTerakhir` | `role:admin_rektorat,admin_unit,staff_tu` |
| **PUT** | `/pengaturan/kop-surat` | `pengaturan.kop-surat.update` | `PengaturanController@updateKopSurat` | `role:admin_rektorat,admin_unit,staff_tu` |
| **PUT** | `/pengaturan/format-surat` | `pengaturan.format-surat.update` | `PengaturanController@updateFormatSurat` | `role:admin_rektorat,admin_unit,staff_tu` |
| **POST** | `/pengaturan/kategori` | `pengaturan.kategori.store` | `PengaturanController@kategoriStore` | `role:admin_rektorat` |
| **PUT** | `/pengaturan/kategori/{id}` | `pengaturan.kategori.update` | `PengaturanController@kategoriUpdate` | `role:admin_rektorat` |
| **DELETE**| `/pengaturan/kategori/{id}` | `pengaturan.kategori.destroy` | `PengaturanController@kategoriDestroy` | `role:admin_rektorat` |
| **POST** | `/pengaturan/jenis` | `pengaturan.jenis.store` | `PengaturanController@jenisStore` | `role:admin_rektorat` |
| **PUT** | `/pengaturan/jenis/{id}` | `pengaturan.jenis.update` | `PengaturanController@jenisUpdate` | `role:admin_rektorat` |
| **DELETE**| `/pengaturan/jenis/{id}` | `pengaturan.jenis.destroy` | `PengaturanController@jenisDestroy` | `role:admin_rektorat` |
| **POST** | `/pengaturan/unit` | `pengaturan.unit.store` | `PengaturanController@unitStore` | `role:admin_rektorat` |
| **PUT** | `/pengaturan/unit/{id}` | `pengaturan.unit.update` | `PengaturanController@unitUpdate` | `role:admin_rektorat` |
| **DELETE**| `/pengaturan/unit/{id}` | `pengaturan.unit.destroy` | `PengaturanController@unitDestroy` | `role:admin_rektorat` |
| **POST** | `/pengaturan/sifat` | `pengaturan.sifat.store` | `PengaturanController@sifatStore` | `role:admin_rektorat` |
| **PUT** | `/pengaturan/sifat/{id}` | `pengaturan.sifat.update` | `PengaturanController@sifatUpdate` | `role:admin_rektorat` |
| **DELETE**| `/pengaturan/sifat/{id}` | `pengaturan.sifat.destroy` | `PengaturanController@sifatDestroy` | `role:admin_rektorat` |
| **POST** | `/pengaturan/paraf-berjenjang/toggle` | `pengaturan.paraf-berjenjang.toggle` | `PengaturanController@parafBerjenjangToggle` | `role:admin_rektorat` |
| **POST** | `/pengaturan/paraf-berjenjang/rantai` | `pengaturan.paraf-berjenjang.rantai.store` | `PengaturanController@rantaiParafStore` | `role:admin_rektorat` |
| **PUT** | `/pengaturan/paraf-berjenjang/rantai/{id}` | `pengaturan.paraf-berjenjang.rantai.update` | `PengaturanController@rantaiParafUpdate` | `role:admin_rektorat` |
| **DELETE**| `/pengaturan/paraf-berjenjang/rantai/{id}` | `pengaturan.paraf-berjenjang.rantai.destroy` | `PengaturanController@rantaiParafDestroy` | `role:admin_rektorat` |
| **POST** | `/pengaturan/paraf-berjenjang/pemetaan` | `pengaturan.paraf-berjenjang.pemetaan.store` | `PengaturanController@pemetaanWrStore` | `role:admin_rektorat` |
| **PUT** | `/pengaturan/paraf-berjenjang/pemetaan/{id}` | `pengaturan.paraf-berjenjang.pemetaan.update` | `PengaturanController@pemetaanWrUpdate` | `role:admin_rektorat` |
| **DELETE**| `/pengaturan/paraf-berjenjang/pemetaan/{id}` | `pengaturan.paraf-berjenjang.pemetaan.destroy` | `PengaturanController@pemetaanWrDestroy` | `role:admin_rektorat` |
| **GET** | `/pengguna` | `pengguna.index` | `PenggunaController@index` | `role:admin_rektorat` |
| **POST** | `/pengguna` | `pengguna.store` | `PenggunaController@store` | `role:admin_rektorat` |
| **GET** | `/pengguna/{id}/edit` | `pengguna.edit` | `PenggunaController@edit` | `role:admin_rektorat` |
| **PUT** | `/pengguna/{id}` | `pengguna.update` | `PenggunaController@update` | `role:admin_rektorat` |
| **DELETE**| `/pengguna/{id}` | `pengguna.destroy` | `PenggunaController@destroy` | `role:admin_rektorat` |
| **GET** | `/profil` | `profil.index` | `ProfilController@index` | `auth` |
| **PUT** | `/profil` | `profil.update` | `ProfilController@updateProfil` | `auth` |
| **POST** | `/profil/tanda-tangan` | `profil.tanda-tangan.store` | `ProfilController@updateTandaTangan` | `auth` |
| **DELETE**| `/profil/tanda-tangan` | `profil.tanda-tangan.destroy` | `ProfilController@destroyTandaTangan` | `auth` |
| **POST** | `/profil/paraf` | `profil.paraf.store` | `ProfilController@updateParaf` | `auth` |
| **DELETE**| `/profil/paraf` | `profil.paraf.destroy` | `ProfilController@destroyParaf` | `auth` |
| **GET** | `/notifikasi/list` | `notifikasi.list` | `NotifikasiController@getNotifications` | `auth` |
| **GET** | `/notifikasi/{id}/baca` | `notifikasi.read` | `NotifikasiController@readAndRedirect` | `auth` |
| **POST** | `/notifikasi/tandai-semua-dibaca` | `notifikasi.mark-all` | `NotifikasiController@markAllAsRead` | `auth` |

---

## 16. KOMPONEN FRONTEND & SCRIPT REAKTIF

### 16.1 Modul JavaScript Utama (`public/assets/js/app.js`)
1. **Sidebar State Persistence**:
   - Status buka-tutup bilah sisi disimpan di penyimpanan peramban `localStorage.setItem('arsita_sidebar_collapsed', 'true/false')`.
   - Menggunakan inline script pada `<head>` untuk mencegah efek *flicker* (kedipan transisi) saat halaman pertama kali dibuka.
2. **Smooth Active Menu Indicator**:
   - Menggunakan `requestAnimationFrame` untuk menggerakkan indikator pill hijau secara halus mengikuti posisi menu yang sedang aktif.
3. **Pemberitahuan Flash Data (Toast & Modals)**:
   - Mendeteksi keberadaan elemen `#arsita-flash-data`.
   - Menampilkan notifikasi popup otomatis di pojok kanan atas untuk status sukses dan status kesalahan sistem.
4. **Klik Baris Global (*Clickable Table Rows*)**:
   - Seluruh baris tabel dengan atribut `data-href` memiliki pendengar klik otomatis.
   - Mengklik baris tabel langsung mengarahkan peramban ke halaman detail naskah, kecuali jika yang diklik adalah tombol aksi, tautan, atau checkbox di dalam baris tersebut.
5. **Autoscaler Kanvas Poster 9:16 (4K)**:
   - Mengontrol elemen `#poster-canvas` pada file `poster/arsita-poster.html`.
   - Menghitung rasio `window.innerWidth` dan secara otomatis menerapkan transformasi `scale()` CSS agar kanvas 2160x3840 px tertata pas di tengah layar monitor tanpa distorsi.

---

## 17. DATA AWAL (DATABASE SEEDERS)

Sistem ARSITA dilengkapi empat berkas seeder basis data yang membentuk struktur kampus secara komprehensif:

1. **`DatabaseSeeder`**:
   - Menginisialisasi 4 peran dasar (`admin_rektorat`, `admin_unit`, `staff_tu`, `pimpinan`).
   - Menginisialisasi unit induk awal (Rektorat `UN.14`, FITK `Fak.01`, Prodi Informatika `Prodi.03`).
   - Menginisialisasi 6 kategori naskah dasar dan 6 jenis surat kedinasan baku.
   - Menginisialisasi akun uji coba awal (Rektor, Dekan, Kajur, Kabag, Staf TU).
2. **`FakultasProdiSeeder`**:
   - Mendaftarkan seluruh fakultas di UINSSC beserta puluhan program studi rumpun keilmuan Tarbiyah, Syariah, Ushuluddin, Dakwah, Ekonomi Islam, dan Pascasarjana.
3. **`KodeJabatanAndUnitsSeeder`**:
   - Memetakan kode jabatan kedinasan resmi sesuai tata naskah Kemenag:
     - `R` (Rektor), `R.I`, `R.II`, `R.III` (Wakil Rektor).
     - `B` (Kepala Biro), `B.I` (Kabag Umum & Akademik).
     - `F.I` s.d. `F.V` (Para Dekan Fakultas).
     - `J.I.1` s.d. `J.V.7` (Para Ketua Program Studi).
     - `L.I`, `L.II` (Ketua Lembaga LP2M & LPM).
     - `UP.I` s.d. `UP.VI` (Para Kepala UPT Kampus).
4. **`LembagaUptPusatSeeder`**:
   - Mendaftarkan satuan kerja penunjang, pusat-pusat studi penelitian, dan laboratorium terpadu.

*Catatan Keamanan Data: Seluruh akun contoh yang dibentuk oleh seeder menggunakan kata sandi standar `password123` yang di-hash Bcrypt dan wajib diubah saat memasuki tahap produksi resmi.*

---

## 18. SKENARIO PENGUJIAN

Sistem ARSITA telah diverifikasi secara menyeluruh melalui rangkaian **26 Feature Test Suites** otomatis (menggunakan PHPUnit 12) dengan tingkat kelulusan 100%:

| Berkas Pengujian Fitur | Aspek Kritis yang Diverifikasi | Status Uji |
|:---|:---|:---:|
| `AccTandaTanganValidationTest.php` | Validasi mutlak pejabat wajib unggah TTD sebelum ACC | **PASS** |
| `AllFeaturesRoutesTest.php` | Pengujian akses HTTP 200/302 pada seluruh rute aplikasi | **PASS** |
| `ArsipSearchTest.php` | Fitur pencarian naskah, pemulihan arsip, dan penghapusan | **PASS** |
| `DisposisiIdempotenTest.php` | Pencegahan klik ganda & transaksi idempoten disposisi | **PASS** |
| `DisposisiTanpaTembusanTest.php` | Kepastian alur disposisi murni vertikal tanpa tembusan | **PASS** |
| `FormatNomorAccessTest.php` | Proteksi otorisasi tab penomoran hanya untuk TU & Admin | **PASS** |
| `FormatNomorDefaultTest.php` | Evaluasi token penomoran dinamis sesuai standar UINSSC | **PASS** |
| `LacakDisposisiTuTest.php` | Hak akses pelacakan garis waktu khusus pengaju awal | **PASS** |
| `LampiranFileTest.php` | Validasi tipe MIME lampiran, batas ukuran 10 MB, dan unduhan | **PASS** |
| `LaporanExportTest.php` | Integritas dokumen ekspor rekapitulasi PDF dan Excel | **PASS** |
| `MultiUnitSuratKeluarTest.php` | Logika pemecahan otomatis multi-unit internal ber-Yth personal | **PASS** |
| `NotifikasiSuratKeluarTest.php` | Penerbitan dan pemadaman notifikasi revisi / ACC naskah | **PASS** |
| `ParafBerjenjangTest.php` | Urutan 3 tahap paraf rektorat dan penolakan revisi wajib | **PASS** |
| `ParafPejabatNonRektoratTest.php` | Naskah unit non-rektorat langsung menuju Dekan tanpa paraf | **PASS** |
| `ParafValidationDanCetakTest.php` | Paraf tetap tercetak sah saat mode tanda tangan basah | **PASS** |
| `RekomendasiUnitTujuanTest.php` | Autocomplete tujuan unit internal dan injeksi surat otomatis | **PASS** |
| `StatusBacaPerPenerimaTest.php` | Kemandirian status baca antara TU dan Pimpinan | **PASS** |
| `SuratAsliAlurDisposisiTest.php` | Hak akses penerima disposisi membuka berkas surat asli | **PASS** |
| `SuratMasukLangsungTuDanPimpinanTest.php`| Penerimaan simultan naskah masuk di meja TU dan pimpinan | **PASS** |
| `TampilanCetakTandaTanganTest.php`| Gambar tanda tangan hanya muncul setelah berstatus ACC | **PASS** |
| `TembusanJabatanAtasanTest.php`| Pembatasan tembusan hierarkis hanya mengalir ke atas | **PASS** |
| `TeruskanSuratMasukTest.php` | Alur staf TU meneruskan surat masuk ke meja pimpinan | **PASS** |
| `TombolArsipSuratMasukTest.php` | Konsistensi tombol arsip tunggal di seluruh antarmuka | **PASS** |
| `TombolLacakDisembunyikanTest.php`| Penyembunyian tombol lacak bagi pihak di luar pengaju | **PASS** |

---

## 19. KETERBATASAN SISTEM & ROADMAP PENGEMBANGAN

### 19.1 Keterbatasan Sistem Saat Ini
1. **Sertifikat TTE Tersertifikasi (BSrE / Kominfo)**:
   - Tanda tangan digital saat ini menggunakan gambar spesimen transparan terverifikasi (*verified electronic signature*) internal ARSITA dan belum menyematkan sertifikat digital X.509 kriptografis berstandar BSrE BSSN.
2. **Ketergantungan Mesin Cetak PDF**:
   - Pembuatan naskah dinas PDF saat ini mengandalkan fungsi peramban `window.print()` dan format media cetak CSS, belum menggunakan library headless Chromium sisi server (seperti Browsershot / Puppeteer).

### 19.2 Saran Pengembangan Lanjutan (*Roadmap*)
- **Integrasi TTE BSrE BSSN**: Menghubungkan modul persetujuan naskah dengan API penandatanganan elektronik tersertifikasi Badan Siber dan Sandi Negara.
- **Integrasi SRIKANDI ANRI**: Penyediaan API penghubung untuk mengekspor naskah dinas inaktif ke sistem kearsipan nasional SRIKANDI.
- **Aplikasi Mobile Mandiri (Flutter / Android PWA)**: Mengembangkan aplikasi khusus pimpinan dengan notifikasi push FCM untuk mempercepat telaah naskah dinas darurat.

---

## 20. CATATAN & HAL YANG PERLU DIKONFIRMASI

Berikut daftar catatan teknis berdasarkan observasi basis kode sumber:

1. **Kompatibilitas Kolom `lampiran_manual`**:
   - Pada naskah-naskah lama di database, kolom `lampiran_manual` tetap dipertahankan dan ditampilkan secara kondisional jika terisi agar naskah historis tidak kehilangan informasi lampiran ketikan manual. Untuk pembuatan naskah baru, sistem murni menggunakan unggahan berkas digital tabel `lampiran_surat_keluar`.
2. **Konfigurasi Lingkungan Produksi**:
   - Saat aplikasi dideploy ke lingkungan produksi (seperti Laravel Cloud atau VPS Linux Ubuntu), symlink berkas `public/storage` wajib diperbarui dan izin folder `storage/` serta `bootstrap/cache/` wajib diatur ke `775` dengan kepemilikan `www-data`.
3. **Pemberitahuan Email**:
   - Template view email tersedia di `resources/views/emails/`, namun pengaturan pengiriman nyata memerlukan konfigurasi kredensial SMTP aktif pada file `.env` produksi (`MAIL_MAILER=smtp`).

---

## 21. LAMPIRAN

### 21.1 Glosarium Istilah Kedinasan
- **Naskah Dinas**: Informasi tertulis sebagai alat komunikasi kedinasan yang dibuat dan/atau dikeluarkan oleh pejabat yang berwenang di lingkungan UIN Siber Syekh Nurjati Cirebon.
- **Paraf**: Tanda tangan singkat sebagai bukti penelaahan dan persetujuan bertingkat sebelum suatu naskah dinas ditandatangani oleh pejabat yang berwenang.
- **Persetujuan (ACC)**: Persetujuan akhir dari pejabat tertinggi penandatangan naskah yang membubuhkan tanda tangan resmi dan menerbitkan nomor agenda dinas.
- **Disposisi**: Petunjuk tertulis mengenai tindak lanjut suatu naskah dinas dari atasan kepada bawahan.
- **Tembusan**: Penyampaian salinan naskah dinas kepada pejabat yang berwenang untuk diketahui dan dipergunakan sebagaimana mestinya.
- **PUSTIKOM**: Pusat Teknologi Informasi dan Komunikasi (pengembang teknis resmi sistem ARSITA).

### 21.2 Daftar Lengkap Token Template Penomoran Surat
- `{sifat_kode}`: Kode klasifikasi keamanan (`B` = Biasa, `T` = Terbatas, `R` = Rahasia, `SR` = Sangat Rahasia).
- `{nomor}`: Nomor urut naskah dinas tanpa awalan nol (misal: `1`, `42`).
- `{nomor4}`: Nomor urut naskah dinas dengan format 4 digit angka (misal: `0001`, `0042`, `1042`).
- `{kode_unit}`: Kode resmi satuan kerja pengirim surat (misal: `UN.14`, `Fak.01`, `Prodi.03`).
- `{kode_jabatan}`: Kode resmi pejabat penandatangan surat (misal: `R`, `R.I`, `B`, `F.I`).
- `{kode_arsip}`: Kode klasifikasi urusan kearsipan Kemenag (misal: `PP.04`, `KU.03`, `OT.01`).
- `{bulan}`: Angka bulan kalender 2 digit (`01` s.d. `12`).
- `{bulan_romawi}`: Angka bulan kalender dalam format bilangan romawi (`I` s.d. `XII`).
- `{tahun}`: Angka tahun kalender 4 digit (`2026`).

---
*Dokumentasi ini disusun secara otomatis berdasarkan audit komprehensif kode sumber aplikasi ARSITA UIN Siber Syekh Nurjati Cirebon.*
