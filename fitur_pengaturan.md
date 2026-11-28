# Dokumentasi Lengkap Fitur Pengaturan ARSITA (Digital Office & Disposisi)

Dokumen ini menjelaskan secara menyeluruh arsitektur, hak akses, fungsionalitas, struktur database, format template, dan mekanisme teknis dari seluruh modul pada menu **Pengaturan Sistem** di aplikasi **ARSITA**.

---

## 1. Ikhtisar & Matriks Hak Akses (Role-Based Access Control)

Menu Pengaturan dirancang secara berjenjang (*multi-tenant aware* per unit kerja kampus), di mana akses dibatasi sesuai dengan level wewenang:

| Tab Pengaturan | Admin Rektorat (`admin_rektorat`) | Admin Unit (`admin_unit`) | Staff TU / Sekretaris (`staff_tu`) | Pimpinan (`pimpinan`) |
| :--- | :---: | :---: | :---: | :---: |
| **Penomoran Surat** (`format-nomor`) | Semua Unit Kampus | Unit Sendiri | Unit Sendiri | ❌ |
| **Sifat / Keamanan Surat** (`klasifikasi-sifat`) | ✅ Kelola Global | ❌ (Hanya Lihat) | ❌ (Hanya Lihat) | ❌ |
| **Kategori & Jenis Surat** (`kategori-jenis`) | ✅ Kelola Global | ❌ (Hanya Lihat) | ❌ (Hanya Lihat) | ❌ |
| **Unit Organisasi Kampus** (`unit-organisasi`) | ✅ Kelola Hirarki Kampus | ❌ | ❌ | ❌ |
| **Kop Surat Resmi** (`kop-surat`) | Semua Unit & Default Global | Unit Sendiri | Unit Sendiri | ❌ |
| **Format Dokumen & Margin** (`format-surat`) | Semua Unit & Default Global | Unit Sendiri | Unit Sendiri | ❌ |
| **Paraf Berjenjang** (`paraf-berjenjang`) | ✅ Kelola Rantai & Pemetaan | ❌ | ❌ | ❌ |

> **Catatan Keamanan Backend:**
> Pengontrol utama [`PengaturanController`](file:///c:/laragon/www/belajar-laravel/app/Http/Controllers/PengaturanController.php) secara otomatis memverifikasi `id_unit` saat penyimpanan (`store`, `update`, `destroy`). Jika user bukan `admin_rektorat` dan mencoba mengubah unit di luar kewenangannya, sistem akan langsung melempar respon `403 Forbidden`.

---

## 2. Bedah Detail Tab Pengaturan

---

### Tab 1: Penomoran Surat Otomatis (`format-nomor`)

Modul ini mengelola formula dinamis untuk menerbitkan nomor dinas resmi saat surat keluar disetujui penuh oleh pimpinan / penandatangan akhir.

#### A. Token / Variabel Format Penomoran
Sistem mengenali token format berikut yang dapat digabungkan dalam template penomoran:
- `{nomor}`: Nomor urut dinas reguler (otomatis 3 digit `001` atau 4 digit `0001` jika format memuat sifat surat).
- `{nomor4}`: Nomor urut dinas pasti 4 digit format angka (contoh: `0001`, `0015`).
- `{sifat_kode}`: Kode klasifikasi keamanan dinas (`B` untuk Biasa, `T` untuk Terbatas, `R` untuk Rahasia, `SR` untuk Sangat Rahasia).
- `{kode_jenis}`: Kode singkatan jenis surat dinas (contoh: `B` untuk Surat Dinas Biasa, `SK` untuk Surat Keputusan, `ST` untuk Surat Tugas, `SE` untuk Surat Edaran, `SU` untuk Undangan).
- `{kode_unit}`: Kode registrasi unit penerbit naskah dinas (contoh: `UN.14`, `Fak.01`, `Prodi.03`, `B`).
- `{kode_jabatan}`: Kode pejabat penandatangan akhir yang mengesahkan surat (contoh: `R` untuk Rektor, `R.I` untuk Warek I, `R.II` untuk Warek II, `R.III` untuk Warek III).
- `{kode_arsip}`: Kode klasifikasi urusan kearsipan dinas (contoh: `PP.04` untuk Akademik, `KM.01` untuk Kemahasiswaan, `KP.02` untuk Kepegawaian, `KU.03` untuk Keuangan, `KS.05` untuk Kerjasama, `OT.01` untuk Organisasi/Umum).
- `{bulan}`: Angka bulan 2 digit (contoh: `01` s.d. `12`).
- `{bulan_romawi}`: Angka bulan dalam romawi (contoh: `I`, `II`, `III`, ..., `XII`).
- `{tahun}`: Tahun 4 digit (contoh: `2026`).

#### B. Fitur Unggulan
1. **Setel Nomor Terakhir (*Manual Counter Reset / Fast-Forward*)**:
   - Memungkinkan admin atau staf TU memasukkan nomor urut awal (misalnya jika sistem diimplementasikan di pertengahan tahun berjalan dan instansi sudah mengeluarkan 120 surat manual).
   - Fitur update massal: admin dapat memilih untuk menerapkan pembaruan nomor terakhir ke nomor surat yang sudah ada di database atau hanya berlaku untuk surat baru selanjutnya.
2. **Pola Standar Surat Dinas Kemenag / Universitas**:
   - Pola format: `{sifat_kode}-{nomor4}/{kode_unit}/{kode_jabatan}/{kode_arsip}/{bulan}/{tahun}`
   - Contoh hasil terbit: `B-0001/UN.14/R/PP.04/05/2026`
3. **Pencegahan Nomor Ganda / Balapan (*Concurrency & Collision Prevention*)**:
   - Menggunakan transaksi database (`DB::transaction`) dengan penguncian baris eksklusif (`lockForUpdate()`) di [`ArsitaService::generateNomorSurat`](file:///c:/laragon/www/belajar-laravel/app/Services/ArsitaService.php).

---

### Tab 2: Sifat / Keamanan Naskah Dinas (`klasifikasi-sifat`)

Modul untuk mengelola derajat klasifikasi kerahasiaan dan keamanan surat sesuai kaidah tata naskah dinas kementerian.

#### A. Parameter Kolom
- **Kode Sifat**: Singkatan kapital resmi (`B`, `T`, `R`, `SR`).
- **Nama Sifat**: `Biasa`, `Terbatas`, `Rahasia`, `Sangat Rahasia`.
- **Warna Tinta Kop / Stempel**:
  - `hitam`: Sifat Biasa / Terbatas.
  - `merah`: Sifat Rahasia / Sangat Rahasia (wajib tinta merah pada stempel dan klasifikasi dinas).
- **Badge Styling**: Pengaturan warna latar (`badge_bg`) dan warna teks (`badge_text`) untuk label status di antarmuka surat masuk/keluar.
- **Status Keaktifan**: Toggle aktif / non-aktif untuk menentukan apakah sifat ini tampil di dropdown form pembuatan surat.

---

### Tab 3: Kategori & Jenis Surat (`kategori-jenis`)

Modul master data pengelompokan substansi surat dan klasifikasi arsip.

#### A. Kategori Surat (Klasifikasi Arsip)
- Mewakili pokok urusan tata naskah dinas (contoh: *Akademik*, *Kemahasiswaan*, *Kepegawaian*, *Keuangan*, *Kerjasama*, *Umum*).
- Menyimpan kolom `kode_kategori` yang otomatis menjadi nilai token `{kode_arsip}` pada format penomoran.

#### B. Jenis Surat
- Mewakili bentuk naskah dinas (contoh: *Surat Dinas Biasa*, *Surat Keputusan*, *Surat Tugas*, *Surat Edaran*, *Surat Undangan*, *Surat Keterangan*).
- Setiap Jenis Surat berelasi dengan Kategori Surat dan memiliki atribut `kode_jenis` yang menggantikan token `{kode_jenis}` pada nomor surat.

---

### Tab 4: Unit Organisasi Kampus (`unit-organisasi`)

Modul struktur hierarki organisasi universitas (khusus Admin Rektorat).

#### A. Hirarki & Level Unit
1. **Rektorat (`rektorat`)**: Unit pusat universitas.
2. **Fakultas (`fakultas`)**: Fakultas penaung program studi.
3. **Program Studi (`prodi`)**: Unit jurusan akademik di bawah naungan fakultas (`id_parent` mengarah ke fakultas terkait).
4. **Lembaga (`lembaga`)**: Lembaga penelitian, pengabdian masyarakat, atau biro umum (LP2M, LPM, Biro AUAK).
5. **Unit Pelaksana Teknis (`upt`)**: Perpustakaan, TIPD/Puskom, Ma'had Al-Jami'ah.
6. **Pusat (`pusat`)**: Pusat Karir, Pusat Bahasa, dll.

#### B. Pengaruh Terhadap Alur Surat & Disposisi
- **Validasi Disposisi**: Membatasi arah disposisi sehingga staf/pimpinan hanya dapat mendisposisikan ke unit kerja yang sah di bawah hierarkinya.
- **Rekomendasi Cerdas Ala Google**: Menghubungkan naskah dinas ke unit tujuan otomatis sehingga surat keluar langsung terdistribusi ke menu **Surat Masuk** unit penerima tanpa entri ulang manual.

---

### Tab 5: Pengaturan Kop Surat Resmi (`kop-surat`)

Modul penataan identitas visual kepala naskah dinas secara visual dan dinamis (*wysiwyg live preview*).

#### A. Struktur Elemen Kop
1. **Logo Instansi**:
   - Dukungan upload file gambar logo resmi (`.png`, `.jpg`, `.svg`). Disimpan di folder publik `uploads/logo/`.
2. **Hierarki Baris Teks**:
   - Baris 1: Nama Kementerian (`kop_kementerian`), contoh: *KEMENTERIAN AGAMA REPUBLIK INDONESIA*.
   - Baris 2: Nama Instansi Induk (`kop_nama_instansi`), contoh: *UNIVERSITAS ISLAM NEGERI SIBER SYEKH NURJATI CIREBON*.
   - Baris 3: Sub-Unit Khusus (`kop_sub_unit`), opsional diisi nama fakultas, biro, atau lembaga jika disetel per unit.
   - Baris 4: Informasi Kontak & Alamat Lengkap (`kop_alamat`, `kop_kota`, `kop_kode_pos`, `kop_telepon`, `kop_email`, `kop_website`).
3. **Tipografi & Desain Kop**:
   - Pemilihan Font (Arial, Times New Roman, Calibri, dsb.).
   - Ukuran font, ketebalan (*bold*), dan warna spesifik per baris naskah.
4. **Garis Pembatas Kop Surat**:
   - Pilihan tipe garis: Garis Ganda (*double border* standar dinas), Garis Tunggal Tebal (*solid*), atau Tanpa Garis.
   - Ketebalan garis (`kop_garis_ketebalan`) dan warna garis (`kop_garis_warna`).

#### B. Pewarisan Nilai Kop (*Inheritance Hierarchy*)
Sistem menggunakan konsep pewarisan cerdas di database:
1. Jika unit kerja mengatur kop suratnya sendiri, nilai unit tersebut yang digunakan.
2. Jika unit kerja belum mengisi pengaturan kop, sistem secara otomatis mengambil kop default tingkat universitas (Rektorat / Global).

---

### Tab 6: Format Dokumen & Margin Cetak (`format-surat`)

Modul ini mengontrol tata letak fisik lembar kertas A4/F4 agar pratinjau editor web presisi 1:1 dengan hasil cetak printer dan PDF.

#### A. Parameter Tata Letak
- **Ukuran Kertas**:
  - `A4` (Standar internasional: 210 x 297 mm).
  - `F4` / Folio (Standar naskah dinas Indonesia: 215 x 330 mm).
- **Orientasi Halaman**:
  - `potrait` (Tegak - default naskah dinas).
  - `landscape` (Mendatar - tabel/lampiran laporan).
- **Tipografi Isi Dokumen**:
  - Jenis Huruf: *Times New Roman*, *Arial*, *Calibri*, *Garamond*, *Book Antiqua*.
  - Ukuran Huruf: 10 pt, 11 pt, 12 pt (standar naskah), 14 pt.
  - Spasi Antar Baris: *Single* (1.0), 1.15, *One and a half* (1.5 - standar dinas), *Double* (2.0).
- **Margin Kertas (dalam Centimeter)**:
  - Margin Atas (`format_margin_atas`): Standar 3 cm / 2.54 cm.
  - Margin Bawah (`format_margin_bawah`): Standar 3 cm / 2.54 cm.
  - Margin Kiri (`format_margin_kiri`): Standar 4 cm (ruang arsip & jilid naskah).
  - Margin Kanan (`format_margin_kanan`): Standar 3 cm / 2.54 cm.

---

### Tab 7: Paraf Berjenjang Surat Keluar (`paraf-berjenjang`)

Fitur khusus untuk memastikan akuntabilitas penyusunan naskah dinas tingkat Rektorat sebelum ditandatangani oleh pimpinan tertinggi.

#### A. Mekanisme & Logika Alur Kerja
Alur berjenjang bergerak dari bawah ke atas (*bottom-up*):
```
[Staff TU: Buat Konsep] 
       ↓
[Tahap 1: Paraf Kabag] 
       ↓
[Tahap 2: Paraf Wakil Rektor Bidang Terkait] (+ Opsional: Paraf Koordinasi Paralel)
       ↓
[Tahap 3: Tanda Tangan Penandatangan Akhir (Rektor / Warek a.n.)]
       ↓
[Nomor Surat Otomatis Diterbitkan & Dokumen Terkirim]
```

#### B. Komponen Pengaturan Modular
1. **Toggle Status Aktif Per Unit**:
   - Diaktifkan untuk unit Rektorat. Unit lain (Fakultas, Prodi, Lembaga) tetap memakai persetujuan reguler 1-tahap tanpa gangguan.
2. **Konfigurasi Rantai Tahap Paraf**:
   - Admin mengatur tahapan berurutan per tipe penandatangan (`rektor` atau `wakil_rektor`).
   - Peran tahap:
     - `kabag`: Paraf pengawasan redaksi dan administrasi.
     - `wakil_rektor_bidang`: Paraf telaah substantif bidang.
     - `penandatangan`: Pengesahan akhir dan penandatanganan naskah resmi.
3. **Pemetaan Kategori ke Wakil Rektor**:
   - Memetakan secara otomatis kategori dinas ke Wakil Rektor yang membidangi:
     - *Kategori Akademik (PP.04)* &rarr; Wakil Rektor I Bidang Akademik.
     - *Kategori Keuangan (KU.03) & Kepegawaian (KP.02)* &rarr; Wakil Rektor II Bidang Umum, Perencanaan & Keuangan.
     - *Kategori Kemahasiswaan (KM.01) & Kerjasama (KS.05)* &rarr; Wakil Rektor III Bidang Kemahasiswaan & Kerjasama.
   - Dengan pemetaan ini, saat TU memilih kategori surat, dropdown Wakil Rektor terkait terisi otomatis.

#### C. Aturan Penolakan & Revisi
- Jika salah satu pejabat menolak:
  - Surat berstatus `revisi` dan dikembalikan ke TU pembuat beserta catatan penolakan wajib.
  - Setelah diperbaiki oleh staf TU, naskah diajukan ulang dan **wajib mulai kembali dari tahap paling awal (Kabag)**.
  - Counter `revisi_ke` bertambah dan seluruh riwayat putaran sebelumnya tetap tersimpan utuh.

---

## 3. Struktur Tabel Database Terkait Pengaturan

| Nama Tabel | Peruntukan & Relasi |
| :--- | :--- |
| [`pengaturan_surat`](file:///c:/laragon/www/belajar-laravel/database/migrations/2026_10_24_000001_create_pengaturan_surat_table.php) | Menyimpan pasangan `key-value` per `id_unit` (kop surat, format dokumen, toggle paraf). |
| [`format_nomor`](file:///c:/laragon/www/belajar-laravel/database/migrations/2026_10_15_102019_create_arsita_tables.php) | Template nomor dinas per unit, jenis surat, dan kategori arsip. |
| [`sifat_surat`](file:///c:/laragon/www/belajar-laravel/database/migrations/2026_11_03_034953_create_sifat_surats_table.php) | Klasifikasi keamanan dinas (kode, nama sifat, warna tinta, styling). |
| [`kategori_surat`](file:///c:/laragon/www/belajar-laravel/database/migrations/2026_10_15_102019_create_arsita_tables.php) | Klasifikasi urusan kearsipan (`kode_kategori`). |
| [`jenis_surat`](file:///c:/laragon/www/belajar-laravel/database/migrations/2026_10_15_102019_create_arsita_tables.php) | Bentuk fisik naskah dinas (`kode_jenis`). |
| [`units`](file:///c:/laragon/www/belajar-laravel/database/migrations/2026_10_15_102019_create_arsita_tables.php) | Master data unit kampus, kode unit (`kode_unit`), hirarki, dan level. |
| [`pengaturan_rantai_paraf`](file:///c:/laragon/www/belajar-laravel/database/migrations/2026_11_07_073355_create_paraf_berjenjang_tables.php) | Konfigurasi urutan rantai verifikasi paraf naskah dinas. |
| [`pemetaan_bidang_wr`](file:///c:/laragon/www/belajar-laravel/database/migrations/2026_11_07_073355_create_paraf_berjenjang_tables.php) | Aturan pemetaan otomatis kategori dinas ke pejabat Wakil Rektor. |

---

## 4. Alur Interaksi Data (Arsitektur Controller & Service)

```mermaid
flowchart TD
    Admin[Admin Rektorat / Admin Unit / Staff TU] -->|Akses Tab| PengaturanCtrl[PengaturanController@index]
    
    PengaturanCtrl -->|Load Template & Counter| FormatNomor[Model: FormatNomor]
    PengaturanCtrl -->|Load Kop Surat & Format Dokumen| PengaturanSurat[Model: PengaturanSurat]
    PengaturanCtrl -->|Load Klasifikasi Keamanan| SifatSurat[Model: SifatSurat]
    PengaturanCtrl -->|Load Rantai & Pemetaan WR| ParafBerjenjang[Model: PengaturanRantaiParaf & PemetaanBidangWr]
    
    SuratKeluar[Form Pengajuan Surat Keluar] -->|Baca Pengaturan Kop & Margin| PengaturanSurat
    SuratKeluar -->|Auto-detect WR Bidang| ArsitaService[ArsitaService::cariWrBidangTerkait]
    
    PersetujuanPimpinan[Persetujuan Akhir Surat Keluar] -->|Hitung Nomor Resmi| ArsitaService2[ArsitaService::generateNomorSurat]
    ArsitaService2 -->|Ambil Token & Lock Database| FormatNomor
```

---

## 5. Panduan Penggunaan & Pemecahan Masalah (Troubleshooting)

1. **Bagaimana jika nomor urut surat meloncat atau perlu disesuaikan dengan buku register lama?**
   - Buka tab **Penomoran Surat** &rarr; cari unit dan jenis surat terkait &rarr; klik tombol **Setel Nomor** &rarr; masukkan angka nomor terakhir yang pernah dikeluarkan secara manual.
2. **Kop surat tidak berubah di unit fakultas setelah disetel di rektorat?**
   - Hal ini karena fakultas memiliki rekor kop surat spesifik sendiri di database. Pastikan pengeditan dilakukan dengan memilih unit fakultas tersebut di dropdown pemilih unit.
3. **Pengajuan surat keluar rektorat ditolak sistem dengan pesan jabatan kosong?**
   - Periksa tab **Paraf Berjenjang** &rarr; pastikan seluruh pejabat yang masuk dalam rantai (Kabag, Wakil Rektor terkait, dan Penandatangan) akunnya terdaftar aktif di tabel `users`.

