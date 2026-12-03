<!--
╔══════════════════════════════════════════════════════════════╗
║           ATURAN UNTUK AGEN — BACA SEBELUM MENGUBAH          ║
╠══════════════════════════════════════════════════════════════╣
║  Dokumen ini adalah induk tunggal dokumentasi sistem ARSITA. ║
║  Semua isi harus bersumber dari KODE NYATA, bukan asumsi.    ║
║                                                              ║
║  ATURAN PEMELIHARAAN:                                        ║
║  1. Sebelum mengubah dokumen ini, baca kode terkini dari:    ║
║     migration, model, controller, service, route, view, dan  ║
║     seeder. Kode adalah sumber kebenaran utama.              ║
║  2. Jika ada perubahan fitur/skema, perbarui SEMUA bagian    ║
║     terdampak (Bagian 5, 7, 8, 9) secara bersamaan.         ║
║  3. Jangan tulis password produksi. Password demo seeder     ║
║     (password123) boleh ditulis.                             ║
║  4. Jika sesuatu belum bisa diverifikasi dari kode, tulis    ║
║     "[belum diverifikasi: <alasan>]".                        ║
║  5. Simpan cadangan sebelum tulis ulang:                     ║
║     arsita_cadangan_<tanggal>.md                             ║
║  6. Perintah baca saja yang boleh dijalankan saat audit:     ║
║     php artisan route:list, migrate:status, SELECT/DESCRIBE, ║
║     git log, dan membaca file.                               ║
╚══════════════════════════════════════════════════════════════╝
-->

# ARSITA — Dokumentasi Sistem Lengkap

> **Versi Dokumen**: 2.0 · **Terakhir Diperbarui**: 28 November 2026  
> **Penulis Dokumen**: Agen AI (berdasarkan kode terbaru)  
> **Cadangan Versi Lama**: `arsita_cadangan_2026-11-28.md`

---

## Daftar Isi

1. [Identitas & Ringkasan](#1-identitas--ringkasan)
2. [Peta Struktur Folder](#2-peta-struktur-folder)
3. [Arsitektur Sistem](#3-arsitektur-sistem)
4. [Role & Hak Akses](#4-role--hak-akses)
5. [Modul dan Fitur](#5-modul-dan-fitur)
6. [Use Case per Role](#6-use-case-per-role)
7. [Alur Proses](#7-alur-proses)
8. [Database](#8-database)
9. [Routes](#9-routes)
10. [Views dan Komponen UI](#10-views-dan-komponen-ui)
11. [Dependensi dan Konfigurasi](#11-dependensi-dan-konfigurasi)
12. [Pengujian](#12-pengujian)
13. [Keterbatasan dan Legacy](#13-keterbatasan-dan-legacy)
14. [Riwayat Perubahan](#14-riwayat-perubahan)

---

## 1. Identitas & Ringkasan

| Atribut | Nilai |
|---|---|
| **Nama Sistem** | ARSITA (Arsip Surat Instansi Terintegrasi Antarunit) |
| **Versi Sidebar** | v2.4 |
| **Instansi** | UIN Siber Syekh Nurjati Cirebon (UINSSC) |
| **Framework** | Laravel 13.17 |
| **PHP** | ^8.3 |
| **Database** | MySQL, nama DB: `arsita_laravel` |
| **Frontend** | TailwindCSS v4 + Vite 8, Bootstrap Icons (bi-*), custom CSS |
| **Halaman Login** | ARSITA — Portal Autentikasi Persuratan Terintegrasi |

**Deskripsi Singkat:**  
ARSITA adalah sistem manajemen persuratan dan arsip berbasis web untuk UINSSC. Sistem ini mencakup pembuatan surat keluar, penerimaan surat masuk, disposisi, persetujuan (ACC) berjenjang, arsip, laporan, dan pengaturan kop surat per unit organisasi. Sistem mendukung **12 Fakultas & Lembaga** dengan hierarki unit: Rektorat → Fakultas/Lembaga/UPT/Pusat → Prodi.

---

## 2. Peta Struktur Folder

```
belajar-laravel/
├── app/
│   ├── Exports/
│   │   ├── LaporanExport.php          # Export Excel multi-sheet
│   │   ├── SuratKeluarSheet.php       # Sheet surat keluar
│   │   └── SuratMasukSheet.php        # Sheet surat masuk
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── ArsipLaporanController.php   # Arsip & laporan
│   │   │   ├── AuthController.php           # Login/logout
│   │   │   ├── DashboardController.php      # Dashboard
│   │   │   ├── DisposisiController.php      # Disposisi & tindak lanjut
│   │   │   ├── MasterDataController.php     # Format nomor, jenis, kategori, unit
│   │   │   ├── NotifikasiController.php     # Notifikasi
│   │   │   ├── PantauUnitController.php     # Monitoring admin_rektorat
│   │   │   ├── PengaturanController.php     # Pengaturan kop & format surat
│   │   │   ├── PenggunaController.php       # CRUD pengguna (admin_rektorat)
│   │   │   ├── PersetujuanController.php    # ACC surat keluar & penomoran
│   │   │   ├── ProfilController.php         # Profil, TTD, paraf
│   │   │   ├── SuratKeluarController.php    # CRUD surat keluar
│   │   │   └── SuratMasukController.php     # CRUD surat masuk
│   │   └── Middleware/
│   │       └── EnsureUserRole.php           # Guard role-based
│   ├── Mail/
│   │   ├── DisposisiMasukMail.php
│   │   ├── PermohonanAccSuratMail.php
│   │   └── SuratMasukBaruMail.php
│   ├── Policies/
│   │   ├── SuratKeluarPolicy.php
│   │   └── SuratMasukPolicy.php
│   ├── Providers/
│   │   └── AppServiceProvider.php
│   ├── Models/
│   │   ├── AccSuratKeluar.php
│   │   ├── ArsipDisposisi.php
│   │   ├── Disposisi.php
│   │   ├── DisposisiTujuan.php
│   │   ├── FormatNomor.php
│   │   ├── JenisSurat.php
│   │   ├── KategoriSurat.php
│   │   ├── LampiranSuratKeluar.php
│   │   ├── Notifikasi.php
│   │   ├── NomorSurat.php
│   │   ├── PemetaanBidangWr.php
│   │   ├── PengaturanRantaiParaf.php
│   │   ├── PengaturanSurat.php
│   │   ├── Role.php
│   │   ├── SifatSurat.php
│   │   ├── SuratKeluar.php
│   │   ├── SuratMasuk.php
│   │   ├── SuratMasukBaca.php
│   │   ├── TindakLanjut.php
│   │   ├── Unit.php
│   │   └── User.php
│   └── Services/
│       ├── ArsitaService.php          # Logika bisnis utama
│       └── SignatureService.php       # Layanan tanda tangan digital
├── database/
│   ├── migrations/                    # 28 file migration (lihat Bagian 8)
│   └── seeders/
│       ├── DatabaseSeeder.php
│       ├── FakultasProdiSeeder.php
│       └── LembagaUptPusatSeeder.php
├── resources/views/
│   ├── auth/login.blade.php
│   ├── layouts/app.blade.php          # Layout utama + sidebar
│   ├── components/
│   │   └── kop_surat.blade.php        # Komponen kop surat
│   ├── dashboard/
│   │   ├── admin.blade.php
│   │   └── index.blade.php
│   ├── surat_keluar/
│   │   ├── index.blade.php, create.blade.php, edit.blade.php
│   │   ├── show.blade.php, cetak.blade.php
│   ├── surat_masuk/
│   │   ├── index.blade.php, create.blade.php, edit.blade.php, show.blade.php
│   ├── disposisi/
│   │   ├── index.blade.php, create.blade.php, show.blade.php, riwayat.blade.php
│   │   └── tindak-lanjut.blade.php
│   ├── persetujuan/
│   │   └── index.blade.php
│   ├── pengaturan/
│   │   └── index.blade.php
│   ├── pengguna/
│   │   ├── index.blade.php, create.blade.php, edit.blade.php
│   ├── master/
│   │   ├── format_nomor/, jenis_surat/, kategori_surat/, unit/
│   ├── arsip/ dan laporan/
│   ├── emails/                        # Template email (surat masuk, disposisi, ACC)
│   ├── master_data/                   # Format nomor, jenis, kategori, unit
│   ├── pantau_unit/                   # Monitoring read-only admin_rektorat
│   ├── unit_organisasi/               # CRUD unit organisasi (admin_rektorat)
│   └── profil/
├── public/
│   ├── assets/
│   │   ├── css/ (style.css, notifications.css, bootstrap-icons.min.css)
│   │   └── img/ (logo.png)
│   └── uploads/                       # File upload (surat_masuk, surat_keluar, lampiran_surat_keluar, tanda_tangan, paraf, pengaturan)
├── tests/
│   ├── Feature/                       # 33 file feature test
│   └── Unit/                          # 1 file unit test (ExampleTest.php)
├── scratch/                           # Catatan/ekspor sementara (routes, migrate_status, git_log)
├── uml/                               # Diagram UML sistem (40 PNG, dibuat ulang Nov 2026)
│   ├── activity/                      # Diagram aktivitas swimlane (4 diagram)
│   ├── arsitektur/                    # Diagram arsitektur sistem (2 diagram)
│   ├── class/                         # Diagram kelas model & service (1 diagram)
│   ├── erd/                           # Entity-Relationship Diagram (5 diagram)
│   ├── flowchart/                     # Diagram alur proses (15 diagram)
│   ├── sequence/                      # Diagram urutan interaksi (5 diagram)
│   ├── state/                         # Diagram state mesin (4 diagram)
│   ├── usecase/                       # Diagram use case per role (4 diagram)
│   ├── _lama/                         # Cadangan diagram lama (tidak dipakai)
│   ├── _sumber/                       # File sumber .mmd per jenis (40 file)
│   └── README.md                      # Indeks & cakupan 29 use case
├── routes/web.php
├── config/ (app.php, auth.php, mail.php, dsb.)
├── arsita.md                          # Dokumen ini
├── arsita_cadangan_*.md               # Salinan cadangan arsita.md sebelum pembaruan
└── kode.md                            # Referensi kode jabatan & akun uji coba
```

---

## 3. Arsitektur Sistem

### 3.1 Pola MVC

| Lapisan | Implementasi |
|---|---|
| **Model** | Eloquent ORM, PK kustom (`id_user`, `id_unit`, dll.) |
| **View** | Blade templates, layout tunggal `layouts/app.blade.php` |
| **Controller** | 13 controller + 1 base `Controller.php` |
| **Service** | `ArsitaService` (logika bisnis utama), `SignatureService` (TTD) |

### 3.2 Service Layer

#### `ArsitaService` (`app/Services/ArsitaService.php`)
Fungsi-fungsi utama:

| Metode | Tujuan |
|---|---|
| `tglIndo($tanggal)` | Format tanggal ke Bahasa Indonesia (mis. "5 November 2026") |
| `badgeStatus($status)` | HTML badge berwarna berdasarkan status surat/disposisi |
| `generateNomorSurat(...)` | Penomoran otomatis dengan lockForUpdate, unik per unit/jenis/tahun |
| `hitungTahapAcc(Unit, SuratKeluar)` | Hitung total tahap ACC (1 untuk non-rektorat, 3 untuk rektorat) |
| `isParafBerjenjangAktif($idUnit)` | Cek apakah fitur paraf berjenjang aktif untuk unit tertentu |
| `buatRencanaTahapParaf(SuratKeluar)` | Rancang urutan paraf: Kabiro → WR Bidang → Penandatangan |
| `cariWrBidangTerkait(...)` | Temukan WR berdasarkan jenis+kategori surat (dari pemetaan_bidang_wr) |
| `getTujuanDisposisiValid(User)` | Daftar tujuan disposisi yang sah sesuai hierarki |
| `getTembusanJabatanAtasanValid(int)` | Daftar pimpinan atasan untuk tembusan |
| `getSebutanPimpinanUnit(?Unit)` | Sebutan jabatan formal (Rektor, Dekan FITK, dsb.) |
| `formatTeksLampiran(int)` | Format teks lampiran (mis. "1 (Satu) Berkas") |
| `updateNomorSuratByFormat(FormatNomor)` | Update massal nomor surat saat format berubah |
| `hitungNotifikasi(User)` | Hitung badge notifikasi terpusat (surat masuk, keluar, disposisi) |

#### `SignatureService` (`app/Services/SignatureService.php`)
Menangani embed tanda tangan digital/paraf pada dokumen cetak.

### 3.3 Policy, Mail, Provider & Middleware

| Komponen | Lokasi / Alias | Fungsi |
|---|---|---|
| **Middleware** | `EnsureUserRole` (`role`) | Cek `roles.nama_role`; abort 403 jika tidak sesuai (dipakai pada `admin/pantau/*`, `unit-organisasi/*`, `pengguna/*`, `persetujuan/*`, `laporan/*`, `master/*`) |
| **Policy** | `SuratMasukPolicy`, `SuratKeluarPolicy` | Pembatasan akses tingkat model (`view`, `update`, `delete`, `disposisi`); pembatasan akses `surat-masuk.*` dan `surat-keluar.*` dilakukan di Controller + Policy (bukan middleware `role:` di route) |
| **Mail** | `SuratMasukBaruMail`, `DisposisiMasukMail`, `PermohonanAccSuratMail` | Mailable notifikasi email |
| **Provider** | `AppServiceProvider` | Konfigurasi boot aplikasi |

### 3.4 Autentikasi

- Driver: Session (`auth.php` → guard `web` → provider `users`)
- Login menggunakan kolom `username` (bukan email)
- Field form login: `username` dan `password`
- Default value form login: `admin_rektorat`
- Logout via POST ke `/logout`

### 3.5 Hierarki Unit Organisasi

```
Rektorat (level: rektorat)
├── Fakultas (level: fakultas)
│   └── Program Studi (level: prodi)
├── Lembaga (level: lembaga)
├── UPT (level: upt)
└── Pusat (level: pusat)
```

---

## 4. Role & Hak Akses

### 4.1 Daftar Role

| ID | Nama Role | Deskripsi |
|---|---|---|
| 1 | `admin_rektorat` | Administrator sistem, monitoring global |
| 3 | `staff_tu` | Staf Tata Usaha, operator persuratan |
| 4 | `pimpinan` | Pimpinan unit, ACC surat, disposisi |

> **Catatan**: Role `admin_unit` sudah dihapus dari sistem dan tidak ada di kode maupun data.

### 4.2 Metode Pemeriksaan Role (Model User)

```php
$user->isAdminRektorat(); // nama_role === 'admin_rektorat'
$user->isStaffTu();       // nama_role === 'staff_tu'
$user->isPimpinan();      // nama_role === 'pimpinan'
$user->isPemarafRektorat(); // pejabat pemaraf dalam rantai paraf rektorat
```

### 4.3 Matriks Hak Akses per Fitur

| Fitur | admin_rektorat | staff_tu | pimpinan |
|---|:---:|:---:|:---:|
| Dashboard | ✅ (admin) | ✅ | ✅ |
| Surat Masuk (daftar/lihat) | ✅ (pantau per unit, read-only) | ✅ (unit sendiri) | ✅ (unit sendiri) |
| Surat Masuk (buat/catat) | ❌ (403) | ✅ | ❌ (403) |
| Surat Masuk (ubah/hapus) | ❌ (403) | ✅ (jika pencatat & bukan dari unit lain) | ❌ (ditolak controller) |
| Surat Masuk (arsip) | ❌ (403) | ✅ (jika disposisi selesai / tanpa disposisi) | ✅ (jika disposisi selesai / tanpa disposisi) |
| Surat Masuk (teruskan ke pimpinan) | ❌ (403) | ⚠️ (hanya untuk disposisi masuk; 403 untuk reguler/tembusan) | ❌ |
| Surat Keluar (buat draft) | ❌ | ✅ | ❌ |
| Surat Keluar (lihat/cetak) | ✅ (pantau) | ✅ | ✅ |
| ACC Surat Keluar | ❌ | ❌ | ✅ |
| Disposisi (buat) | ❌ | ✅ (teruskan ke pimpinan) | ✅ |
| Disposisi (tindak lanjut) | ❌ | ✅ | ✅ |
| Arsip & Pencarian (Pusat Arsip) | ❌ (403) | ✅ | ✅ |
| Laporan & Export Excel | ✅ | ✅ | ✅ |
| Pengguna (CRUD) | ✅ | ❌ | ❌ |
| Unit Organisasi (CRUD) | ✅ | ❌ | ❌ |
| Format Nomor (CRUD) | ✅ | ✅ | ❌ |
| Kategori & Jenis Surat | ✅ | ✅ | ❌ |
| Pengaturan Kop Surat | ✅ | ✅ (unit sendiri) | ❌ |
| Pengaturan Tanggal Surat | ✅ | ❌ | ❌ |
| Pantau Semua Unit | ✅ | ❌ | ❌ |
| Profil & TTD | ✅ | ✅ | ✅ |

### 4.4 Sidebar per Role

**Admin Rektorat:**
- Utama: Dashboard
- Pemantauan: Surat Masuk, Surat Keluar, Disposisi, Laporan
- Pengelolaan: Pengguna, Unit Organisasi, Pengaturan
- Profil

**Staff TU & Pimpinan:**
- Utama: Dashboard
- Persuratan: Surat Masuk, Surat Keluar *(badge notifikasi)*
- Disposisi: Disposisi Masuk *(badge)*, Disposisi Keluar *(badge)*
- Persetujuan: Persetujuan ACC *(badge, hanya pimpinan)*
- Arsip & Laporan: Arsip & Pencarian, Rekap & Laporan
- Pengaturan Sistem *(hanya staff_tu)*
- Profil

### 4.5 Dashboard per Role

- **Admin Rektorat** (`dashboard/admin.blade.php`): ringkasan monitoring global: jumlah unit per level, pengguna (total, aktif, nonaktif, per role), unit tanpa pimpinan aktif, total surat masuk/keluar/disposisi per status, serta tren 12 bulan.
- **Staff TU & Pimpinan** (`dashboard/index.blade.php`): statistik unit sendiri, inbox surat terbaru, disposisi pending

---

## 5. Modul dan Fitur

### 5.1 Modul Surat Keluar

**Alur Status:** `draft` → `menunggu_acc` → (`revisi` ↔ `menunggu_acc`) → `disetujui` → `terkirim` → `sudah_dibaca` → `diarsipkan`

**Fitur utama:**
- Buat draft surat keluar (staff_tu) dengan form lengkap: perihal, tujuan, isi surat (rich text), jenis, kategori, sifat, lampiran file, kota surat, tanggal surat
- **Kota surat**: diisi manual per surat, default "Cirebon"
- **Tanggal surat**: mode otomatis (ditetapkan saat nomor terbit) atau manual (tidak boleh mundur dari hari ini), dikonfigurasi global/per-unit oleh admin
- Sifat surat: Biasa (B), Terbatas (T), Rahasia (R), Sangat Rahasia (SR) — dari tabel `sifat_surat`
- Multi-tujuan: satu draft bisa dikirim ke beberapa unit sekaligus (`multi_tujuan_unit_ids`)
- Tembusan: ke jabatan atasan (`tembusan_jabatan_ids`) atau unit (`tembusan_unit_ids`)
- Lampiran file: unggah dokumen terkait surat (`lampiran_surat_keluar`)
- Pengajuan ke pimpinan untuk ACC
- **Paraf berjenjang** (khusus Rektorat, jika diaktifkan): Kabiro → Wakil Rektor Bidang → Rektor/Penandatangan
- **Pilihan Penandatangan Khusus Fakultas**: Staf TU Fakultas wajib memilih penandatangan (`Dekan` atau `Wakil Dekan` aktif di Fakultas tersebut) pada form buat/edit (`penandatangan_user_id`). Jika Wakil Dekan dipilih, hanya Wakil Dekan tersebut yang dapat menyetujui dan menandatangani (Dekan dan Wakil Dekan lain ditolak `403`), lalu nomor terbit langsung lewat mekanisme yang sudah ada.
- Cetak surat (browser print) dengan kop surat, TTD, dan paraf
- Arsip surat yang sudah terkirim

**Kolom surat_keluar (lengkap setelah semua migration):**

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id_surat_keluar` | bigint PK | |
| `id_unit` | bigint FK→units | Unit pembuat |
| `kategori_id` | bigint FK→kategori_surat | nullable |
| `jenis_surat_id` | bigint FK→jenis_surat | nullable |
| `sifat` | varchar(50) | 'biasa','terbatas','rahasia','sangat_rahasia' |
| `tujuan_unit_id` | int FK→units | Unit tujuan utama, nullable |
| `tujuan` | varchar(255) | Teks tujuan surat, nullable |
| `lampiran` | varchar(100) | Deskripsi lampiran, nullable |
| `perihal` | varchar(255) | nullable |
| `isi_surat` | text | nullable |
| `tembusan` | text | Teks tembusan, nullable |
| `tembusan_unit_ids` | text | JSON IDs unit tembusan, nullable |
| `tembusan_jabatan_ids` | text | JSON IDs jabatan tembusan, nullable |
| `tanggal_draft` | date | nullable |
| `kota_surat` | varchar(100) | Kota tempat surat, nullable (default 'Cirebon') |
| `tanggal_surat` | date | Tanggal resmi surat, nullable |
| `file_draft` | varchar(255) | nullable |
| `file_final` | varchar(255) | nullable |
| `status_surat` | varchar(30) | default 'draft' |
| `sudah_direvisi` | boolean | default false |
| `catatan_revisi_terakhir` | text | nullable |
| `status_penerimaan` | varchar(30) | nullable |
| `diterima_pada` | timestamp | nullable |
| `diterima_oleh` | int FK→users | nullable |
| `dibuat_oleh` | bigint FK→users | nullable |
| `penandatangan_user_id` | int FK→users | nullable |
| `wakil_rektor_user_id` | int FK→users | nullable |
| `paraf_koordinasi_ids` | text | JSON IDs paraf koordinasi, nullable |
| `revisi_ke` | int | default 0 |
| `multi_tujuan_unit_ids` | text | JSON IDs multi unit tujuan, nullable |
| `parent_surat_keluar_id` | int | nullable (untuk multi-unit) |
| `created_at`, `updated_at` | timestamp | |

### 5.2 Modul Surat Masuk

**Alur Status (`status_arsip`):** `belum_ditinjau` → `didisposisikan` → `diarsipkan` (atau `belum_ditinjau` → `diarsipkan` untuk surat tembusan / tanpa disposisi).  
> **Catatan Kode:** Status `ditinjau` masih tersedia di opsi filter view (`index.blade.php`) dan mapping badge (`ArsitaService::badgeStatus`), tetapi tidak pernah di-set oleh `SuratMasukController` maupun `DisposisiController`.

**Fitur & Aturan Bisnis:**
- **Catat surat masuk**: Hanya Staff TU (`create()` & `store()` menolak `admin_rektorat` dan `pimpinan` dengan `403`). Isian form: nomor surat asal, pengirim, tanggal surat, tanggal terima, perihal, kategori, jenis, file scan (`public/uploads/surat_masuk/`). Opsi `teruskan_langsung` disembunyikan sebagai input tersembunyi bernilai `1` (default aktif), dan `diteruskan_ke_user_id` tidak ditampilkan agar tidak membatasi pimpinan tertentu.
- **Filter status**: Dropdown filter di `index.blade.php` hanya menampilkan `belum_ditinjau`, `didisposisikan`, dan `diarsipkan` (opsi `ditinjau` telah dihapus).
- **Notifikasi langsung (In-App & Email)**: Saat surat masuk dicatat atau diterima dari surat keluar unit lain, Staff TU dan Pimpinan unit langsung menerima notifikasi in-app, serta email (`SuratMasukBaruMail`) dikirim ke Pimpinan aktif unit penerima yang memiliki `users.email` (dibungkus `try/catch`, error dicatat ke log). Badge dihitung via `ArsitaService::hitungNotifikasi()` berdasarkan `status_arsip = 'belum_ditinjau'` (reguler) atau `is_tembusan = true` yang belum ada di `surat_masuk_baca`.
- **Pengarsipan (`arsipkan`)**: Dapat dilakukan oleh Staff TU maupun Pimpinan (`!isAdminRektorat()`). Pengarsipan **ditolak** jika masih ada `disposisi_tujuan` turunan yang belum berstatus `selesai`/`diarsipkan`, atau jika `asal_disposisi_id` belum selesai.
- **Disposisi dari surat masuk**: Pimpinan dapat membuat disposisi (`disposisi.create`) pada surat masuk non-tembusan yang belum diarsipkan. Staff TU memiliki izin di `SuratMasukPolicy::disposisi()`, namun tombol buat disposisi di view `show.blade.php` hanya tampil untuk Pimpinan.
- **Surat tembusan (`is_tembusan`)**: Surat masuk yang berasal dari tembusan surat keluar unit lain. Tidak dapat didisposisikan dan dapat langsung diarsipkan.
- **Pelacakan status baca (`surat_masuk_baca`)**: Setiap kali user membuka `surat-masuk.show`, sistem mencatat pembacaan per user di `surat_masuk_baca` secara independen (TU maupun Pimpinan), serta mengisi `dibaca_pada` / `dibaca_oleh` global jika masih kosong.
- **Sisa alur "teruskan"**: Route `surat-masuk.teruskan-pimpinan` dan method `teruskanKePimpinan` **masih ada**, tetapi menolak surat masuk reguler/tembusan dengan HTTP `403` dan **hanya aktif untuk alur Disposisi Masuk** (`asal_disposisi_id` tidak kosong).

**Kolom surat_masuk (lengkap):**

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id_surat_masuk` | bigint PK | |
| `no_surat_asal` | varchar(100) | nullable |
| `tanggal_surat` | date | nullable |
| `tanggal_terima` | date | nullable |
| `asal_surat` | varchar(150) | nullable |
| `perihal` | varchar(255) | nullable |
| `kategori_id` | bigint FK→kategori_surat | nullable |
| `jenis_surat_id` | bigint FK→jenis_surat | nullable |
| `id_unit` | bigint FK→units | |
| `file_surat` | varchar(255) | nullable |
| `keterangan` | text | nullable |
| `asal_disposisi_id` | bigint | nullable (penanda surat dari disposisi unit lain) |
| `is_tembusan` | boolean | default false |
| `surat_keluar_id` | int | nullable |
| `sudah_diteruskan_ke_pimpinan` | boolean | default false *(sisa alur lama / khusus disposisi masuk)* |
| `diteruskan_oleh` | int FK→users | nullable *(sisa alur lama / khusus disposisi masuk)* |
| `diteruskan_ke_user_id` | int FK→users | nullable *(sisa alur lama / khusus disposisi masuk)* |
| `diteruskan_pada` | timestamp | nullable *(sisa alur lama / khusus disposisi masuk)* |
| `status_arsip` | varchar(30) | default 'belum_ditinjau' (`belum_ditinjau`, `didisposisikan`, `diarsipkan`) |
| `dibaca_pada` | timestamp | nullable |
| `dibaca_oleh` | int FK→users | nullable |
| `dicatat_oleh` | bigint FK→users | nullable |
| `created_at`, `updated_at` | timestamp | |

### 5.3 Modul Disposisi

- **Status (`disposisi_tujuan.status`)**: `belum_diproses` → `diproses` → `selesai`.
- **Sifat**: `biasa`, `segera`, `sangat_segera`, `rahasia` (default `biasa`).
- **Tujuan (`tujuan_tipe`)**: `individu` (`ke_user_id`) atau `unit` (`ke_unit_id`).
- **Eskalasi / Hierarki**: Rektorat → Fakultas/Lembaga/UPT/Pusat → Prodi; Prodi hanya bisa disposisi unit ke Fakultas induk atau individu internal Prodi (tidak boleh ke atasan).
- **Tembusan**: `tembusan_unit_ids` (JSON IDs unit tembusan).
- **Tindak lanjut**: Catatan + file lampiran disimpan ke `tindak_lanjut`.
- **Arsip**: Disposisi masuk/keluar dapat diarsipkan per user ke `arsip_disposisi` (`asal_arsip`: `disposisi_masuk` / `disposisi_keluar`) serta dipulihkan atau dihapus permanen dari Pusat Arsip.
- **Hak akses**: Pimpinan membuat disposisi dari surat masuk non-tembusan (`disposisi.create`); Staff TU meneruskan lembar disposisi masuk ke Pimpinan unit (`surat-masuk.teruskan-pimpinan`). Admin Rektorat hanya memantau (`admin.pantau.disposisi`).

### 5.4 Modul ACC (Persetujuan Surat Keluar)

- Staff TU mengajukan surat ke pimpinan
- Pimpinan: setujui atau tolak (dengan catatan penolakan)
- **Paraf Berjenjang** (Rektorat): ACC dibagi tahap per pejabat
  - Tahap 1: Kepala Biro (Kabiro, kode jabatan `B`)
  - Tahap 2: Wakil Rektor Bidang Terkait (kode `R.I`, `R.II`, `R.III`)
  - Tahap 3: Rektor/Penandatangan (kode `R`) — **terbit nomor surat di sini**
- Non-Rektorat: ACC 1 tahap (pimpinan unit langsung)
- Nomor surat diterbitkan oleh `ArsitaService::generateNomorSurat()` saat tahap terakhir disetujui

**Format Token Nomor Surat:**

| Token | Nilai |
|---|---|
| `{sifat_kode}` | B, T, R, SR |
| `{nomor}` | Urutan 3 digit |
| `{nomor4}` | Urutan 4 digit |
| `{kode_jenis}` | SK, ST, SE, dll. |
| `{kode_unit}` | Kode unit (mis. UN.14, Fak.01) |
| `{kode_jabatan}` | Kode jabatan penandatangan |
| `{kode_arsip}` | Kode kategori (mis. PP.04) |
| `{bulan}` | 01-12 |
| `{bulan_romawi}` | I-XII |
| `{tahun}` | 4 digit tahun |

### 5.5 Modul Kop Surat

- Data kop disimpan di `pengaturan_surat` (key-value per unit)
- Komponen: `resources/views/components/kop_surat.blade.php`
- Fungsi pengambil: `PengaturanSurat::getKop($idUnit)`
- Logo: diunggah ke `public/uploads/pengaturan/`; saat unggah, background dihapus (transparan via PHP GD) dan ukuran otomatis disesuaikan
- Key kop global: `kop_nama_instansi`, `kop_singkatan`, `kop_alamat`, `kop_kota`, `kop_kode_pos`, `kop_telepon`, `kop_email`, `kop_website`, `kop_logo`
- Key kop per unit: diindeks dengan `id_unit` di kolom `pengaturan_surat.id_unit`

### 5.6 Modul Pengaturan

Diakses oleh `admin_rektorat` (global & semua unit) dan `staff_tu` (hanya Kop Surat & Format Nomor unit sendiri).

**Tab / Bagian Pengaturan:**
- **Kop Surat**: nama instansi, singkatan, alamat, kota, kode pos, telepon, email, website, logo (per unit via `id_unit`). Saat logo diunggah, background otomatis dihapus (transparan via PHP GD) dan ukuran disesuaikan.
- **Format Surat**: ukuran kertas, orientasi, font, ukuran font, margin, spasi (global).
- **Format Nomor**: template nomor per unit+jenis+kategori dengan token (`{sifat_kode}`, `{nomor}`, `{nomor4}`, `{kode_jenis}`, `{kode_unit}`, `{kode_jabatan}`, `{kode_arsip}`, `{bulan}`, `{bulan_romawi}`, `{tahun}`), `lockForUpdate()`, `nomor_terakhir + 1`, dan rollback transaksi. *Keterbatasan:* nomor yang sama dapat muncul antar jenis surat bila template tidak memuat `{kode_jenis}` dan tidak ada unique index pada `nomor_surat.nomor_surat`.
- **Tanggal Surat** *(khusus `admin_rektorat`)*: pengaturan global (`tanggal_surat_otomatis`) dan per unit (`tanggal_surat_mode`: *Ikut global* / *Selalu otomatis* / *Selalu manual*), dilengkapi pencarian unit dan pengelompokan unit. Tanggal manual tidak boleh mundur dari hari ini (`Carbon::now('Asia/Jakarta')`).
- **Paraf Berjenjang & Pemetaan WR** *(khusus `admin_rektorat`)*: saklar `paraf_berjenjang_aktif`, urutan rantai paraf (`pengaturan_rantai_paraf`), dan pemetaan bidang Wakil Rektor (`pemetaan_bidang_wr`).

### 5.7 Modul Pengguna, Unit Organisasi & Pantau Admin

- **Pengguna (`admin_rektorat`)**: CRUD pengguna (`nama`, `kode_jabatan`, `username`, `email` nullable saat tambah / required & unique saat edit, `password`, `id_unit`, `id_role`, `status`), dikelompokkan per unit dalam accordion `<details>` dengan pencarian real-time. Aturan: maksimal satu pimpinan aktif per unit pada level `prodi`.
- **Unit Organisasi (`admin_rektorat`)**: CRUD lengkap (`unit-organisasi.*`), dikelompokkan per induk (`id_parent`), dengan validasi hapus (tidak dapat menghapus unit yang masih memiliki sub-unit atau pengguna aktif).
- **Pantau Admin (`admin.pantau.*`)**: Monitoring read-only seluruh unit untuk Surat Masuk, Surat Keluar, dan Disposisi.

### 5.8 Modul Arsip & Laporan

- **Arsip**: pencarian terpadu surat masuk, surat keluar, disposisi (tab `semua`, `masuk`, `keluar`, `disposisi`). Hasil dikelompokkan per **Tahun** → **Bulan** (Bahasa Indonesia, terbaru ke terlama) dalam panel accordion `<details>` dengan jumlah surat per periode; data tanpa tanggal masuk kelompok `Tanpa Tanggal` di paling bawah. Dasar tanggal: `tanggal_surat` (surat masuk), `tanggal_surat ?? tanggal_draft` (surat keluar), `tanggal_kirim` (disposisi). Tombol Reset membersihkan seluruh parameter filter (`q`, `kategori`, `tgl_mulai`, `tgl_selesai`) sambil mempertahankan tab aktif (`tipe`).
- **Arsip Disposisi**: personal per user, dibedakan `disposisi_masuk` / `disposisi_keluar`
- **Laporan**: rekap statistik per periode dengan jenis laporan (`Semua`, `Surat Masuk`, `Surat Keluar`, `Disposisi` untuk admin), filter tanggal & kategori, cetak PDF A4 (`laporan/pdf.blade.php`) dengan pilihan orientasi **Portrait / Landscape**, serta ekspor Excel (`maatwebsite/excel` v4) dalam 2 sheet (`SuratMasukSheet`, `SuratKeluarSheet`; *keterbatasan:* disposisi belum memiliki sheet terpisah di ekspor Excel).

### 5.9 Modul Notifikasi

- **In-app notification**: tabel `notifikasi` (tipe: `revisi`, `info`, `warning`, `success`), badge real-time di sidebar dan topbar via `ArsitaService::hitungNotifikasi(User)` + polling endpoint.
- **Email notification**: `SuratMasukBaruMail` (SMTP Gmail), `DisposisiMasukMail`, dan `PermohonanAccSuratMail`.
- **Notifikasi aksi UI**: Toast notification dan modal konfirmasi (`assets/css/notifications.css`) untuk aksi hapus, arsip, kirim, dan persetujuan.

### 5.10 Modul Profil

- Edit `nama`, `email` (nullable, validasi email & unique), dan `kode_jabatan`
- Unggah/hapus tanda tangan (TTD) digital: `users.tanda_tangan`
- Unggah/hapus paraf digital: `users.paraf`
- Indikator dot merah/hijau di sidebar: TTD aktif atau belum

---

## 6. Use Case per Role

Total: **29 Use Case** (Admin Rektorat: 9, Staff TU: 11, Pimpinan: 9).

### 6.1 Admin Rektorat (9 Use Case)

| Kode | Nama Use Case | Deskripsi Singkat | Route Terkait |
|---|---|---|---|
| `UC-ADM-01` | Dashboard Monitoring | Melihat statistik global unit, pengguna, tren 12 bulan | `dashboard` |
| `UC-ADM-02` | Pantau Surat Masuk | Monitoring read-only surat masuk per unit | `admin.pantau.surat-masuk`, `admin.pantau.surat-masuk.unit` |
| `UC-ADM-03` | Pantau Surat Keluar | Monitoring read-only surat keluar per unit | `admin.pantau.surat-keluar`, `admin.pantau.surat-keluar.unit` |
| `UC-ADM-04` | Pantau Disposisi | Monitoring read-only disposisi per unit | `admin.pantau.disposisi`, `admin.pantau.disposisi.unit` |
| `UC-ADM-05` | Kelola Pengguna | CRUD pengguna + aturan 1 pimpinan aktif per prodi | `pengguna.*` |
| `UC-ADM-06` | Kelola Unit Organisasi | CRUD unit organisasi (dikelompokkan per induk) | `unit-organisasi.*` |
| `UC-ADM-07` | Kelola Pengaturan Sistem | Kop surat, format surat, tanggal surat, paraf berjenjang | `pengaturan.*` |
| `UC-ADM-08` | Kelola Master Data | Format nomor, jenis surat, kategori surat | `format-nomor.*`, `jenis-surat.*`, `kategori-surat.*` |
| `UC-ADM-09` | Laporan & Ekspor | Rekap laporan semua jenis & ekspor Excel/PDF | `laporan.index`, `laporan.export`, `laporan.admin` |

### 6.2 Staff TU (11 Use Case)

| Kode | Nama Use Case | Deskripsi Singkat | Route Terkait |
|---|---|---|---|
| `UC-TU-01` | Dashboard Unit | Melihat ringkasan surat masuk, keluar, disposisi unit | `dashboard` |
| `UC-TU-02` | Catat Surat Masuk | Input surat masuk baru (notifikasi langsung ke TU & Pimpinan) | `surat-masuk.create`, `surat-masuk.store` |
| `UC-TU-03` | Kelola Surat Masuk | Lihat, edit, hapus, arsipkan surat masuk unit | `surat-masuk.index`, `show`, `edit`, `update`, `destroy`, `arsipkan` |
| `UC-TU-04` | Buat & Ajukan Surat Keluar | Buat draft, lampiran, kota, tanggal, lalu ajukan ACC | `surat-keluar.create`, `store`, `edit`, `update`, `ajukan` |
| `UC-TU-05` | Kirim, Cetak & Arsip Surat Keluar | Kirim surat disetujui, cetak browser print, arsipkan | `surat-keluar.kirim`, `cetak`, `arsip` |
| `UC-TU-06` | Teruskan Disposisi Masuk | Meneruskan lembar disposisi masuk ke Pimpinan unit | `surat-masuk.teruskan-pimpinan` |
| `UC-TU-07` | Tindak Lanjut & Arsip Disposisi | Memproses disposisi masuk & mengarsipkan disposisi | `disposisi.index`, `tindak-lanjut`, `arsip.disposisi` |
| `UC-TU-08` | Pusat Arsip | Pencarian arsip terpadu (tahun/bulan) & Reset filter | `arsip.index` |
| `UC-TU-09` | Laporan Unit | Rekap laporan & ekspor Excel/PDF unit sendiri | `laporan.index`, `laporan.export` |
| `UC-TU-10` | Pengaturan Kop & Nomor Unit | Kelola kop surat & format nomor unit sendiri | `pengaturan.index`, `pengaturan.kop.update` |
| `UC-TU-11` | Kelola Profil | Edit nama, email, dan password profil | `profil.index`, `profil.update` |

### 6.3 Pimpinan (9 Use Case)

| Kode | Nama Use Case | Deskripsi Singkat | Route Terkait |
|---|---|---|---|
| `UC-PIM-01` | Dashboard Pimpinan | Melihat ringkasan surat & antrean persetujuan/disposisi | `dashboard` |
| `UC-PIM-02` | Lihat & Arsip Surat Masuk | Melihat surat masuk langsung & mengarsipkan (bila selesai) | `surat-masuk.index`, `show`, `arsipkan` |
| `UC-PIM-03` | Buat Disposisi | Mendisposisikan surat masuk non-tembusan ke bawahan/unit | `disposisi.create`, `disposisi.store` |
| `UC-PIM-04` | Tindak Lanjut & Riwayat Disposisi | Memproses disposisi masuk & memantau disposisi keluar | `disposisi.index`, `riwayat`, `tindak-lanjut` |
| `UC-PIM-05` | Persetujuan (ACC) Surat Keluar | Menyetujui/menolak (revisi) draft surat keluar & paraf berjenjang | `persetujuan.index`, `setujui`, `tolak` |
| `UC-PIM-06` | Pusat Arsip | Pencarian arsip terpadu (tahun/bulan) & Reset filter | `arsip.index` |
| `UC-PIM-07` | Arsip Disposisi | Mengarsipkan, memulihkan, atau menghapus arsip disposisi | `arsip.disposisi`, `disposisi.kembalikan-arsip` |
| `UC-PIM-08` | Laporan Unit | Rekap laporan & ekspor Excel/PDF unit sendiri | `laporan.index`, `laporan.export` |
| `UC-PIM-09` | Kelola Profil, TTD & Paraf | Edit profil, email, unggah TTD & paraf digital | `profil.index`, `profil.ttd.*`, `profil.paraf.*` |

---

## 7. Alur Proses

### 7.1 Alur Surat Keluar

```mermaid
flowchart TD
    A([Staff TU Buat Draft]) --> B[Simpan status: draft]
    B --> C[Ajukan ke Pimpinan]
    C --> D{Unit Level?}
    D -->|Rektorat + Paraf Aktif| E[Kabiro Memaraf]
    E --> F{Setuju?}
    F -->|Tolak| G[Status: revisi\nNotifikasi ke Staff TU]
    G --> C
    F -->|Setuju| H[WR Bidang Memaraf]
    H --> I{Setuju?}
    I -->|Tolak| G
    I -->|Setuju| J[Rektor/Penandatangan TTD]
    J --> K{Setuju?}
    K -->|Tolak| G
    K -->|Setuju| L[Terbit Nomor Surat]
    D -->|Non-Rektorat / Paraf Nonaktif| M[Pimpinan Unit ACC]
    M --> N{Setuju?}
    N -->|Tolak| G
    N -->|Setuju| L
    L --> O[Status: disetujui]
    O --> P[Staff TU Kirim Surat]
    P --> Q[Status: terkirim]
    Q --> R[Penerima Buka → sudah_dibaca]
    R --> S[Arsip → diarsipkan]
```

### 7.2 Alur Surat Masuk

```mermaid
flowchart TD
    A([Surat Masuk Dicatat TU / Diterima Unit]) --> B[Status: belum_ditinjau\nNotifikasi langsung ke TU & Pimpinan]
    B --> C{Tipe & Aksi?}
    C -->|Tembusan / Tanpa Disposisi| D[TU atau Pimpinan Arsipkan]
    D --> E[Status: diarsipkan]
    C -->|Non-Tembusan: Pimpinan Disposisi| F[Buat Disposisi ke Bawahan/Unit]
    F --> G[Status: didisposisikan]
    G --> H{Semua Disposisi Selesai?}
    H -->|Belum| I[Arsip Ditolak]
    H -->|Ya| D
```

### 7.3 Alur Disposisi

```mermaid
flowchart TD
    A([Pimpinan/Staff TU Buat Disposisi]) --> B[Pilih Tujuan: Individu/Unit]
    B --> C[Kirim Disposisi]
    C --> D[Status disposisi_tujuan: belum_diproses]
    D --> E[Penerima Menerima Notifikasi]
    E --> F{Penerima Tindak Lanjut}
    F -->|Isi Catatan+Lampiran| G[Status: diproses]
    G --> H[Status: selesai]
    F -->|Teruskan/Arsip| I[Arsip ke arsip_disposisi]
```

### 7.4 State Diagram Surat Keluar

```mermaid
stateDiagram-v2
    [*] --> draft : Staff TU buat
    draft --> menunggu_acc : Ajukan ke pimpinan
    menunggu_acc --> revisi : Pimpinan tolak
    revisi --> menunggu_acc : Staff TU revisi & ajukan ulang
    menunggu_acc --> disetujui : Tahap ACC terakhir disetujui\n+ Nomor diterbitkan
    disetujui --> terkirim : Staff TU kirim
    terkirim --> sudah_dibaca : Penerima buka surat
    sudah_dibaca --> diarsipkan : Diarsipkan
    disetujui --> diarsipkan : Diarsipkan langsung
```

### 7.5 State Diagram Surat Masuk

```mermaid
stateDiagram-v2
    [*] --> belum_ditinjau : TU catat / unit terima
    belum_ditinjau --> didisposisikan : Pimpinan buat disposisi
    belum_ditinjau --> diarsipkan : TU/Pimpinan arsip langsung
    didisposisikan --> diarsipkan : Semua disposisi selesai
```

### 7.6 State Diagram Disposisi

```mermaid
stateDiagram-v2
    [*] --> belum_diproses : Disposisi dikirim ke tujuan
    belum_diproses --> diproses : Penerima isi tindak lanjut
    diproses --> selesai : Tindak lanjut diselesaikan
    selesai --> diarsipkan : Diarsipkan ke arsip_disposisi
```

### 7.7 Alur Penomoran Otomatis

```mermaid
flowchart TD
    A([ACC Tahap Terakhir Disetujui]) --> B[DB Transaction + lockForUpdate]
    B --> C{Sudah Ada Nomor?}
    C -->|Ya| D[Kembalikan Nomor Eksisting]
    C -->|Tidak| E[Cari FormatNomor: Unit+Jenis+Kategori]
    E --> F[Hitung urutan = nomor_terakhir + count + 1]
    F --> G[Ganti Token Template]
    G --> H[Simpan ke tabel nomor_surat]
    H --> I[Commit / Rollback jika gagal]
```

### 7.8 Alur Penentuan Mode Tanggal Surat Efektif

```mermaid
flowchart TD
    A([Form / Proses Surat Keluar]) --> B{Cek tanggal_surat_mode Unit}
    B -->|otomatis| C[Mode Otomatis: ditetapkan saat nomor terbit]
    B -->|manual| D[Mode Manual: input >= hari ini Asia/Jakarta]
    B -->|ikut_global / kosong| E{Cek Global tanggal_surat_otomatis}
    E -->|1 / aktif| C
    E -->|0 / nonaktif| D
```

### 7.9 Alur Manajemen Pengguna (Aturan Pimpinan Prodi)

```mermaid
flowchart TD
    A([Admin Tambah/Edit User]) --> B{Role = pimpinan & Level Unit = prodi?}
    B -->|Tidak| C[Simpan User]
    B -->|Ya, Status = aktif| D{Sudah ada pimpinan aktif di prodi ini?}
    D -->|Ya| E[Tolak dengan Pesan Validasi]
    D -->|Tidak| C
```

---

## 8. Database

### 8.1 Daftar Tabel

| # | Tabel | Deskripsi |
|---|---|---|
| 1 | `roles` | Role pengguna |
| 2 | `units` | Hierarki unit organisasi |
| 3 | `users` | Pengguna sistem |
| 4 | `password_reset_tokens` | Reset password |
| 5 | `sessions` | Session aktif |
| 6 | `kategori_surat` | Kategori surat |
| 7 | `jenis_surat` | Jenis surat |
| 8 | `format_nomor` | Template format nomor per unit+jenis |
| 9 | `nomor_surat` | Nomor surat yang sudah terbit |
| 10 | `surat_masuk` | Surat masuk |
| 11 | `surat_keluar` | Surat keluar |
| 12 | `acc_surat_keluar` | Record ACC per tahap |
| 13 | `disposisi` | Header disposisi |
| 14 | `disposisi_tujuan` | Tujuan disposisi per individu/unit |
| 15 | `tindak_lanjut` | Tindak lanjut disposisi |
| 16 | `notifikasi` | Notifikasi in-app |
| 17 | `pengaturan_surat` | Pengaturan kop/format/tanggal surat per unit |
| 18 | `sifat_surat` | Master sifat surat (B, T, R, SR) |
| 19 | `arsip_disposisi` | Arsip disposisi personal |
| 20 | `pengaturan_rantai_paraf` | Konfigurasi rantai paraf per unit |
| 21 | `pemetaan_bidang_wr` | Mapping jenis/kategori → WR bidang |
| 22 | `surat_masuk_baca` | Tracking baca surat masuk per user |
| 23 | `lampiran_surat_keluar` | File lampiran surat keluar |
| 24 | `cache` | Laravel cache |
| 25 | `cache_locks` | Laravel atomic cache locks |
| 26 | `jobs` | Laravel jobs queue |
| 27 | `migrations` | Riwayat eksekusi migration Laravel |

### 8.2 Skema Kolom Tabel Utama

#### Tabel `roles`
| Kolom | Tipe | Keterangan |
|---|---|---|
| `id_role` | bigint PK auto | |
| `nama_role` | varchar(50) | 'admin_rektorat', 'staff_tu', 'pimpinan' |
| `deskripsi` | varchar(255) | nullable |

#### Tabel `units`
| Kolom | Tipe | Keterangan |
|---|---|---|
| `id_unit` | bigint PK auto | |
| `nama_unit` | varchar(100) | |
| `kode_unit` | varchar(20) | Mis. UN.14, Fak.01 |
| `level` | varchar(20) | 'rektorat','fakultas','prodi','lembaga','upt','pusat' |
| `id_parent` | bigint FK→units | nullable |
| `status` | varchar(20) | default 'aktif' |

#### Tabel `users`
| Kolom | Tipe | Keterangan |
|---|---|---|
| `id_user` | bigint PK auto | |
| `nama` | varchar(100) | nullable |
| `name` | varchar | nullable (alias) |
| `username` | varchar(50) | unique, digunakan untuk login |
| `email` | varchar | nullable |
| `email_verified_at` | timestamp | nullable |
| `password` | varchar | bcrypt |
| `kode_jabatan` | varchar(50) | nullable (R, R.I, R.II, B, Fak.01, dsb.) |
| `tanda_tangan` | varchar(255) | path file TTD, nullable |
| `paraf` | varchar(255) | path file paraf, nullable |
| `id_unit` | bigint FK→units | nullable |
| `id_role` | bigint FK→roles | nullable |
| `status` | varchar(20) | default 'aktif' |
| `remember_token` | varchar | nullable |
| `created_at`, `updated_at` | timestamp | (`timestamps = false` di model) |

#### Tabel `kategori_surat`
| Kolom | Tipe | Keterangan |
|---|---|---|
| `id_kategori` | bigint PK auto | |
| `nama_kategori` | varchar(100) | Akademik, Kemahasiswaan, dll. |
| `kode_kategori` | varchar(30) | nullable (kode arsip, mis. PP.04) |
| `deskripsi` | varchar(255) | nullable |

#### Tabel `jenis_surat`
| Kolom | Tipe | Keterangan |
|---|---|---|
| `id_jenis_surat` | bigint PK auto | |
| `nama_jenis` | varchar(100) | SK, ST, SE, SU, SP, SPB |
| `kode_jenis` | varchar(20) | nullable |
| `kategori_id` | int | nullable |
| `keterangan` | varchar(255) | nullable |

#### Tabel `format_nomor`
| Kolom | Tipe | Keterangan |
|---|---|---|
| `id_format` | bigint PK auto | |
| `id_unit` | bigint FK→units | |
| `id_jenis_surat` | bigint FK→jenis_surat | |
| `kategori_id` | bigint FK→kategori_surat | nullable |
| `format_nomor` | varchar(150) | Template dengan token |
| `contoh` | varchar(150) | nullable |
| `nomor_terakhir` | int | default 0 |
| `aktif` | boolean | default true |

#### Tabel `nomor_surat`
| Kolom | Tipe | Keterangan |
|---|---|---|
| `id_nomor` | bigint PK auto | |
| `id_surat_keluar` | bigint FK→surat_keluar | |
| `nomor_surat` | varchar(100) | |
| `tanggal_nomor` | date | nullable |
| `tahun` | int | nullable |
| `id_unit` | bigint FK→units | nullable |
| `id_jenis_surat` | bigint FK→jenis_surat | nullable |
| `kategori_id` | bigint FK→kategori_surat | nullable |
| `created_at`, `updated_at` | timestamp | |

#### Tabel `acc_surat_keluar`
| Kolom | Tipe | Keterangan |
|---|---|---|
| `id_acc` | bigint PK auto | |
| `id_surat_keluar` | bigint FK→surat_keluar | |
| `tahap_ke` | int | Urutan tahap ACC |
| `disetujui_oleh` | bigint FK→users | nullable |
| `user_id_tujuan` | int | Target pejabat tahap ini, nullable |
| `nama_tahap` | varchar(100) | nullable |
| `tipe_tahap` | varchar(50) | 'paraf','paraf_koordinasi','tanda_tangan', nullable |
| `is_paralel` | tinyint | default 0 |
| `grup_tahap` | int | nullable |
| `revisi_ke` | int | default 0 |
| `status` | varchar(20) | default 'menunggu' |
| `catatan_penolakan` | text | nullable |
| `tanggal` | timestamp | nullable |

#### Tabel `disposisi`
| Kolom | Tipe | Keterangan |
|---|---|---|
| `id_disposisi` | bigint PK auto | |
| `id_surat_masuk` | bigint FK→surat_masuk | |
| `dari_user_id` | bigint FK→users | nullable |
| `instruksi` | text | nullable |
| `sifat` | varchar(20) | default 'biasa' |
| `tenggat_waktu` | date | nullable |
| `catatan` | text | nullable |
| `tembusan_unit_ids` | text | nullable |
| `tanggal_kirim` | timestamp | useCurrent |

#### Tabel `disposisi_tujuan`
| Kolom | Tipe | Keterangan |
|---|---|---|
| `id_disposisi_tujuan` | bigint PK auto | |
| `id_disposisi` | bigint FK→disposisi | |
| `tujuan_tipe` | varchar(20) | 'individu' atau 'unit' |
| `ke_user_id` | bigint FK→users | nullable |
| `ke_unit_id` | bigint FK→units | nullable |
| `status` | varchar(30) | default 'belum_diproses' |

#### Tabel `pengaturan_surat`
| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint PK auto | |
| `id_unit` | int | nullable (NULL = global) |
| `key` | varchar(100) | Unique per id_unit |
| `value` | text | nullable |
| `group` | varchar(50) | 'kop_surat','format_surat','umum' |
| `created_at`, `updated_at` | timestamp | |

#### Tabel `sifat_surat`
| Kolom | Tipe | Keterangan |
|---|---|---|
| `id_sifat` | int PK auto | |
| `kode_sifat` | varchar(10) | unique: B, T, R, SR |
| `nama_sifat` | varchar(50) | |
| `warna_tinta` | varchar(30) | 'hitam' atau 'merah' |
| `badge_bg` | varchar(20) | Warna background badge |
| `badge_text` | varchar(20) | Warna teks badge |
| `keterangan` | varchar(255) | nullable |
| `aktif` | boolean | default true |
| `created_at`, `updated_at` | timestamp | |

#### Tabel `arsip_disposisi`
| Kolom | Tipe | Keterangan |
|---|---|---|
| `id_arsip_disposisi` | bigint PK auto | |
| `id_user` | bigint | |
| `id_unit` | bigint | nullable |
| `id_disposisi` | bigint | nullable (disposisi keluar) |
| `id_disposisi_tujuan` | bigint | nullable (disposisi masuk) |
| `asal_arsip` | varchar(30) | 'disposisi_masuk' atau 'disposisi_keluar' |
| `tanggal_arsip` | timestamp | useCurrent |
| `created_at`, `updated_at` | timestamp | |

#### Tabel `pengaturan_rantai_paraf`
| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint PK auto | |
| `id_unit` | int | default 1 |
| `penandatangan_tipe` | varchar(50) | 'rektor' atau 'wakil_rektor' |
| `urutan` | int | default 1 |
| `nama_tahap` | varchar(100) | |
| `peran_tahap` | varchar(50) | 'kabiro','wakil_rektor_bidang','penandatangan' |
| `target_user_id` | int | nullable |
| `created_at`, `updated_at` | timestamp | |

#### Tabel `pemetaan_bidang_wr`
| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint PK auto | |
| `id_unit` | int | default 1 |
| `id_jenis_surat` | int | nullable |
| `id_kategori` | int | nullable |
| `user_id_wr` | int | ID Wakil Rektor |
| `created_at`, `updated_at` | timestamp | |

#### Tabel `surat_masuk_baca`
| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint PK auto | |
| `surat_masuk_id` | int | Unique per user |
| `user_id` | int | Unique per surat |
| `dibaca_pada` | timestamp | useCurrent |

#### Tabel `lampiran_surat_keluar`
| Kolom | Tipe | Keterangan |
|---|---|---|
| `id_lampiran` | bigint PK auto | |
| `id_surat_keluar` | int FK→surat_keluar cascade | |
| `nama_file` | varchar(255) | Nama file di storage |
| `nama_asli` | varchar(255) | Nama file asli |
| `mime_type` | varchar(100) | nullable |
| `ukuran_file` | bigint | Ukuran bytes, default 0 |
| `created_at` | timestamp | useCurrent |

#### Tabel `tindak_lanjut`
| Kolom | Tipe | Keterangan |
|---|---|---|
| `id_tindak_lanjut` | bigint PK auto | |
| `id_disposisi_tujuan` | bigint FK→disposisi_tujuan | |
| `catatan` | text | nullable |
| `lampiran` | varchar(255) | nullable |
| `tanggal_update` | timestamp | useCurrent |

#### Tabel `notifikasi`
| Kolom | Tipe | Keterangan |
|---|---|---|
| `id_notifikasi` | bigint PK auto | |
| `user_id` | int FK→users | Penerima notifikasi (index `[user_id, is_read]`) |
| `sender_id` | int FK→users | Pengirim, nullable |
| `judul` | varchar(150) | |
| `pesan` | text | |
| `url` | varchar(255) | nullable |
| `tipe` | varchar(30) | default 'info' |
| `is_read` | boolean | default false |
| `created_at`, `updated_at` | timestamp | |

#### Tabel Sistem Laravel (`sessions`, `cache`, `cache_locks`, `password_reset_tokens`, `jobs`, `migrations`)
- **`sessions`**: `id` (varchar PK), `user_id` (bigint nullable index), `ip_address` (varchar 45 nullable), `user_agent` (text nullable), `payload` (longtext), `last_activity` (int index).
- **`cache`**: `key` (varchar PK), `value` (mediumtext), `expiration` (int).
- **`cache_locks`**: `key` (varchar PK), `owner` (varchar), `expiration` (int).
- **`password_reset_tokens`**: `email` (varchar PK), `token` (varchar), `created_at` (timestamp nullable).
- **`jobs`**: `id` (bigint PK), `queue` (varchar index), `payload` (longtext), `attempts` (tinyint), `reserved_at` (int nullable), `available_at` (int), `created_at` (int).
- **`migrations`**: `id` (int PK), `migration` (varchar), `batch` (int).

### 8.2b Relasi Deklaratif vs Relasi Logis

1. **Foreign Key Deklaratif (memiliki constraint di database)**:
   - `units.id_parent` → `units.id_unit` (`NULL ON DELETE`)
   - `users.id_unit` → `units.id_unit` (`NULL ON DELETE`), `users.id_role` → `roles.id_role` (`NULL ON DELETE`)
   - `format_nomor.id_unit` → `units.id_unit`, `format_nomor.id_jenis_surat` → `jenis_surat.id_jenis_surat`, `format_nomor.kategori_id` → `kategori_surat.id_kategori`
   - `surat_masuk.id_unit` → `units.id_unit`, `surat_masuk.kategori_id` → `kategori_surat.id_kategori`, `surat_masuk.jenis_surat_id` → `jenis_surat.id_jenis_surat`, `surat_masuk.dicatat_oleh` → `users.id_user`, `surat_masuk.dibaca_oleh` → `users.id_user`
   - `surat_keluar.id_unit` → `units.id_unit`, `surat_keluar.kategori_id` → `kategori_surat.id_kategori`, `surat_keluar.jenis_surat_id` → `jenis_surat.id_jenis_surat`, `surat_keluar.tujuan_unit_id` → `units.id_unit`, `surat_keluar.dibuat_oleh` → `users.id_user`, `surat_keluar.diterima_oleh` → `users.id_user`
   - `acc_surat_keluar.id_surat_keluar` → `surat_keluar.id_surat_keluar`, `acc_surat_keluar.disetujui_oleh` → `users.id_user`
   - `nomor_surat.id_surat_keluar` → `surat_keluar.id_surat_keluar`, `nomor_surat.id_unit` → `units.id_unit`, `nomor_surat.id_jenis_surat` → `jenis_surat.id_jenis_surat`, `nomor_surat.kategori_id` → `kategori_surat.id_kategori`
   - `disposisi.id_surat_masuk` → `surat_masuk.id_surat_masuk`, `disposisi.dari_user_id` → `users.id_user`
   - `disposisi_tujuan.id_disposisi` → `disposisi.id_disposisi`, `disposisi_tujuan.ke_user_id` → `users.id_user`, `disposisi_tujuan.ke_unit_id` → `units.id_unit`
   - `tindak_lanjut.id_disposisi_tujuan` → `disposisi_tujuan.id_disposisi_tujuan`
   - `notifikasi.user_id` → `users.id_user`, `notifikasi.sender_id` → `users.id_user`
   - `lampiran_surat_keluar.id_surat_keluar` → `surat_keluar.id_surat_keluar` (`CASCADE`)
2. **Relasi Logis (hanya di kode Eloquent/Service, tanpa FK constraint di DB)**:
   - `surat_masuk.asal_disposisi_id` → `disposisi_tujuan.id_disposisi_tujuan`
   - `surat_masuk.surat_keluar_id` → `surat_keluar.id_surat_keluar`
   - `surat_masuk.diteruskan_oleh` / `diteruskan_ke_user_id` → `users.id_user`
   - `surat_keluar.penandatangan_user_id` / `wakil_rektor_user_id` → `users.id_user`
   - `surat_keluar.parent_surat_keluar_id` → `surat_keluar.id_surat_keluar`
   - `arsip_disposisi.id_user`, `id_unit`, `id_disposisi`, `id_disposisi_tujuan`
   - `pengaturan_rantai_paraf.target_user_id`, `pemetaan_bidang_wr.user_id_wr`
   - `surat_masuk_baca.surat_masuk_id`, `user_id`

### 8.3 ERD (Entity-Relationship Diagram)

```mermaid
erDiagram
    roles {
        bigint id_role PK
        varchar nama_role
    }
    units {
        bigint id_unit PK
        varchar nama_unit
        varchar kode_unit
        varchar level
        bigint id_parent FK
        varchar status
    }
    users {
        bigint id_user PK
        varchar nama
        varchar username
        varchar password
        varchar kode_jabatan
        varchar tanda_tangan
        varchar paraf
        bigint id_unit FK
        bigint id_role FK
        varchar status
    }
    surat_masuk {
        bigint id_surat_masuk PK
        varchar no_surat_asal
        bigint id_unit FK
        bigint dicatat_oleh FK
        varchar status_arsip
        boolean is_tembusan
    }
    surat_keluar {
        bigint id_surat_keluar PK
        bigint id_unit FK
        bigint dibuat_oleh FK
        varchar status_surat
        varchar kota_surat
        date tanggal_surat
    }
    acc_surat_keluar {
        bigint id_acc PK
        bigint id_surat_keluar FK
        int tahap_ke
        bigint disetujui_oleh FK
        varchar status
    }
    nomor_surat {
        bigint id_nomor PK
        bigint id_surat_keluar FK
        varchar nomor_surat
        int tahun
    }
    disposisi {
        bigint id_disposisi PK
        bigint id_surat_masuk FK
        bigint dari_user_id FK
    }
    disposisi_tujuan {
        bigint id_disposisi_tujuan PK
        bigint id_disposisi FK
        varchar tujuan_tipe
        bigint ke_user_id FK
        bigint ke_unit_id FK
        varchar status
    }
    notifikasi {
        bigint id_notifikasi PK
        int user_id FK
        varchar judul
        varchar tipe
        boolean is_read
    }

    roles ||--o{ users : "id_role"
    units ||--o{ users : "id_unit"
    units ||--o{ units : "id_parent"
    users ||--o{ surat_masuk : "dicatat_oleh"
    users ||--o{ surat_keluar : "dibuat_oleh"
    units ||--o{ surat_masuk : "id_unit"
    units ||--o{ surat_keluar : "id_unit"
    surat_keluar ||--o{ acc_surat_keluar : "id_surat_keluar"
    surat_keluar ||--|| nomor_surat : "id_surat_keluar"
    surat_masuk ||--o{ disposisi : "id_surat_masuk"
    disposisi ||--o{ disposisi_tujuan : "id_disposisi"
    users ||--o{ notifikasi : "user_id"
```

### 8.4 Daftar Migration (Urutan Eksekusi)

| # | File Migration | Deskripsi |
|---|---|---|
| 1 | `0001_01_01_000000_create_users_table` | Tabel users, password_reset_tokens, sessions |
| 2 | `0001_01_01_000001_create_cache_table` | Cache Laravel |
| 3 | `0001_01_01_000002_create_jobs_table` | Queue jobs |
| 4 | `2026_10_15_102019_create_arsita_tables` | Tabel inti: roles, units, users(alter), kategori_surat, jenis_surat, format_nomor, surat_masuk, surat_keluar, acc_surat_keluar, nomor_surat, disposisi, disposisi_tujuan, tindak_lanjut |
| 5 | `2026_10_21_045051_add_tujuan_unit_id_to_surat_keluar_table` | Kolom `tujuan_unit_id` di surat_keluar |
| 6 | `2026_10_23_090702_create_notifikasi_table` | Tabel notifikasi |
| 7 | `2026_10_23_104321_add_status_revisi_fields_to_surat_keluar_table` | Kolom `sudah_direvisi`, `catatan_revisi_terakhir` |
| 8 | `2026_10_24_000001_create_pengaturan_surat_table` | Tabel pengaturan_surat + seed default kop & format |
| 9 | `2026_10_27_053718_add_tracking_penerimaan_to_surat_keluar_and_masuk` | Kolom tracking penerimaan/baca |
| 10 | `2026_10_28_030710_update_level_column_in_units_table` | Update level unit |
| 11 | `2026_10_28_030746_modify_kode_unit_length_in_units_table` | Perlebar kode_unit |
| 12 | `2026_11_02_060109_add_kode_columns_and_relationship` | Kolom `kode_kategori`, `kategori_id` di jenis_surat, `kode_jabatan` di users |
| 13 | `2026_11_03_034953_create_sifat_surats_table` | Tabel sifat_surat + seed B/T/R/SR |
| 14 | `2026_11_04_052446_add_tanda_tangan_to_users_table` | Kolom `tanda_tangan` di users |
| 15 | `2026_11_05_035658_fix_cache_table_columns` | Perbaikan cache |
| 16 | `2026_11_05_073932_add_sudah_diteruskan_to_surat_masuk` | Kolom terusan ke pimpinan di surat_masuk |
| 17 | `2026_11_05_083413_add_diteruskan_ke_user_id_to_surat_masuk` | Kolom `diteruskan_ke_user_id` |
| 18 | `2026_11_06_074205_create_arsip_disposisi_table` | Tabel arsip_disposisi |
| 19 | `2026_11_06_090930_add_id_unit_to_pengaturan_surat_table` | Kolom `id_unit` di pengaturan_surat |
| 20 | `2026_11_06_110910_add_tembusan_to_surat_masuk_table` | Kolom `is_tembusan`, `surat_keluar_id` di surat_masuk |
| 21 | `2026_11_07_031257_add_tembusan_unit_ids_to_disposisi_and_surat_keluar` | Kolom `tembusan_unit_ids` |
| 22 | `2026_11_07_073355_create_paraf_berjenjang_tables` | Tabel pengaturan_rantai_paraf, pemetaan_bidang_wr + kolom paraf di surat_keluar & acc |
| 23 | `2026_11_09_070152_add_paraf_to_users_table` | Kolom `paraf` di users |
| 24 | `2026_11_09_071358_create_surat_masuk_baca_table` | Tabel surat_masuk_baca |
| 25 | `2026_11_09_072725_add_tembusan_jabatan_ids_to_surat_keluar_table` | Kolom `tembusan_jabatan_ids` |
| 26 | `2026_11_09_073653_add_multi_tujuan_unit_ids_to_surat_keluar_table` | Kolom `multi_tujuan_unit_ids`, `parent_surat_keluar_id` |
| 27 | `2026_11_09_111012_create_lampiran_surat_keluar_table` | Tabel lampiran_surat_keluar |
| 28 | `2026_11_28_000001_add_kota_and_tanggal_surat_to_surat_keluar_table` | Kolom `kota_surat`, `tanggal_surat` di surat_keluar |

### 8.5 Data Awal Seeder

**DatabaseSeeder.php** menjalankan:
- Seed roles: `admin_rektorat` (id=1), `staff_tu` (id=3), `pimpinan` (id=4)
- Seed unit Rektorat: kode `UN.14`, level `rektorat`
- Seed unit contoh: FITK (Fak.01, fakultas), Informatika (Prodi.03, prodi)
- Seed kategori: Akademik, Kemahasiswaan, Kepegawaian, Keuangan, Kerjasama, Umum
- Seed jenis surat: SK, ST, SE, SU, SP, SPB
- Memanggil `FakultasProdiSeeder` dan `LembagaUptPusatSeeder`

**Password demo semua akun uji coba**: `password123`

---

## 9. Routes

Sumber: `routes/web.php` (`php artisan route:list --json`). Total **110 routes** aktif (termasuk route sistem Laravel/Boost bila ada).

### 9.1 Autentikasi

| Method | URI | Controller@Action | Middleware | Nama |
|---|---|---|---|---|
| GET | `/login` | `AuthController@showLogin` | `guest` | `login` |
| POST | `/login` | `AuthController@login` | `guest` | — |
| POST | `/logout` | `AuthController@logout` | `auth` | `logout` |

### 9.2 Dashboard

| Method | URI | Controller@Action | Middleware | Nama |
|---|---|---|---|---|
| GET | `/` | `DashboardController@index` | `auth` | `dashboard` |

### 9.3 Surat Masuk

| Method | URI | Controller@Action | Middleware | Nama |
|---|---|---|---|---|
| GET\|HEAD | `/surat-masuk` | `SuratMasukController@index` | `web, auth` | `surat-masuk.index` |
| GET\|HEAD | `/surat-masuk/create` | `SuratMasukController@create` | `web, auth` | `surat-masuk.create` |
| POST | `/surat-masuk` | `SuratMasukController@store` | `web, auth` | `surat-masuk.store` |
| GET\|HEAD | `/surat-masuk/{id}` | `SuratMasukController@show` | `web, auth` | `surat-masuk.show` |
| GET\|HEAD | `/surat-masuk/{id}/edit` | `SuratMasukController@edit` | `web, auth` | `surat-masuk.edit` |
| PUT | `/surat-masuk/{id}` | `SuratMasukController@update` | `web, auth` | `surat-masuk.update` |
| DELETE | `/surat-masuk/{id}` | `SuratMasukController@destroy` | `web, auth` | `surat-masuk.destroy` |
| POST | `/surat-masuk/{id}/arsipkan` | `SuratMasukController@arsipkan` | `web, auth` | `surat-masuk.arsipkan` |
| POST | `/surat-masuk/{id}/teruskan-pimpinan` | `SuratMasukController@teruskanKePimpinan` | `web, auth` | `surat-masuk.teruskan-pimpinan` |

*Catatan: Pembatasan role dilakukan di `SuratMasukController` dan `SuratMasukPolicy` (bukan middleware `role:` di route).*

### 9.4 Surat Keluar

| Method | URI | Controller@Action | Nama |
|---|---|---|---|
| GET | `/surat-keluar` | `index` | `surat-keluar.index` |
| GET | `/surat-keluar/create` | `create` | `surat-keluar.create` |
| POST | `/surat-keluar` | `store` | `surat-keluar.store` |
| GET | `/surat-keluar/{id}` | `show` | `surat-keluar.show` |
| GET | `/surat-keluar/{id}/edit` | `edit` | `surat-keluar.edit` |
| PUT | `/surat-keluar/{id}` | `update` | `surat-keluar.update` |
| DELETE | `/surat-keluar/{id}` | `destroy` | `surat-keluar.destroy` |
| GET | `/surat-keluar/{id}/cetak` | `cetak` | `surat-keluar.cetak` |
| POST | `/surat-keluar/{id}/ajukan` | `ajukan` | `surat-keluar.ajukan` |
| POST | `/surat-keluar/{id}/kirim` | `kirim` | `surat-keluar.kirim` |
| POST | `/surat-keluar/{id}/arsip` | `arsip` | `surat-keluar.arsip` |
| GET | `/surat-keluar/{id}/download-lampiran/{lampiran}` | `downloadLampiran` | — |

### 9.5 Persetujuan (ACC)

| Method | URI | Controller@Action | Nama |
|---|---|---|---|
| GET | `/persetujuan` | `PersetujuanController@index` | `persetujuan.index` |
| POST | `/persetujuan/{id}/setujui` | `setujui` | `persetujuan.setujui` |
| POST | `/persetujuan/{id}/tolak` | `tolak` | `persetujuan.tolak` |

*Middleware: `role:pimpinan`*

### 9.6 Disposisi

| Method | URI | Controller@Action | Nama |
|---|---|---|---|
| GET | `/disposisi` | `index` | `disposisi.index` |
| GET | `/disposisi/create/{surat_masuk_id}` | `create` | `disposisi.create` |
| POST | `/disposisi` | `store` | `disposisi.store` |
| GET | `/disposisi/{id}` | `show` | `disposisi.show` |
| POST | `/disposisi/{id}/tindak-lanjut` | `tindakLanjut` | `disposisi.tindak-lanjut` |
| GET | `/disposisi/riwayat` | `riwayat` | `disposisi.riwayat` |
| POST | `/disposisi/{id}/arsip-keluar` | `arsipKeluar` | — |
| POST | `/disposisi-tujuan/{id}/arsip-masuk` | `arsipMasuk` | — |
| GET | `/arsip/disposisi` | `ArsipLaporanController@disposisi` | `arsip.disposisi` |
| DELETE | `/arsip/disposisi/{id}` | `hapusArsipDisposisi` | — |

### 9.7 Arsip & Laporan

| Method | URI | Controller@Action | Nama |
|---|---|---|---|
| GET | `/arsip` | `ArsipLaporanController@index` | `arsip.index` |
| GET | `/laporan` | `index` | `laporan.index` |
| GET | `/laporan/export` | `export` | `laporan.export` |
| GET | `/laporan/admin` | `admin` | `laporan.admin` |

### 9.8 Admin Pantau (admin_rektorat)

| Method | URI | Nama |
|---|---|---|
| GET\|HEAD | `/admin/pantau/surat-masuk` | `PantauUnitController@suratMasukUnits` | `admin.pantau.surat-masuk` |
| GET\|HEAD | `/admin/pantau/surat-masuk/{unit}` | `PantauUnitController@suratMasukDetail` | `admin.pantau.surat-masuk.unit` |
| GET | `/admin/pantau/surat-keluar` | `admin.pantau.surat-keluar` |
| GET | `/admin/pantau/disposisi` | `admin.pantau.disposisi` |
| GET | `/admin/pantau/users` | `admin.pantau.users` |
| GET | `/admin/pantau/unit` | `admin.pantau.unit` |
| GET | `/admin/pantau/format-nomor` | `admin.pantau.format-nomor` |

*Middleware: `role:admin_rektorat`*

### 9.9 Master Data

| Method | URI | Nama |
|---|---|---|
| GET/POST/PUT/DELETE | `/master/format-nomor/*` | `format-nomor.*` |
| GET/POST/PUT/DELETE | `/master/jenis-surat/*` | `jenis-surat.*` |
| GET/POST/PUT/DELETE | `/master/kategori-surat/*` | `kategori-surat.*` |

### 9.10 Unit Organisasi (admin_rektorat)

| Method | URI | Nama |
|---|---|---|
| GET | `/unit-organisasi` | `unit-organisasi.index` |
| POST | `/unit-organisasi` | `unit-organisasi.store` |
| PUT | `/unit-organisasi/{id}` | `unit-organisasi.update` |

### 9.11 Pengguna (admin_rektorat)

| Method | URI | Nama |
|---|---|---|
| GET | `/pengguna` | `pengguna.index` |
| GET | `/pengguna/create` | `pengguna.create` |
| POST | `/pengguna` | `pengguna.store` |
| GET | `/pengguna/{id}/edit` | `pengguna.edit` |
| PUT | `/pengguna/{id}` | `pengguna.update` |

### 9.12 Pengaturan

| Method | URI | Nama |
|---|---|---|
| GET | `/pengaturan` | `pengaturan.index` |
| POST | `/pengaturan/kop` | `pengaturan.kop.update` |
| POST | `/pengaturan/format` | `pengaturan.format.update` |
| POST | `/pengaturan/logo` | `pengaturan.logo.upload` |
| DELETE | `/pengaturan/logo` | `pengaturan.logo.hapus` |
| POST | `/pengaturan/tanggal-surat` | `pengaturan.tanggal-surat.update` |
| POST | `/pengaturan/paraf-berjenjang` | `pengaturan.paraf-berjenjang.update` |
| POST | `/pengaturan/rantai-paraf` | `pengaturan.rantai-paraf.update` |
| POST | `/pengaturan/pemetaan-wr` | `pengaturan.pemetaan-wr.update` |

### 9.13 Profil

| Method | URI | Nama |
|---|---|---|
| GET | `/profil` | `profil.index` |
| PUT | `/profil` | `profil.update` |
| POST | `/profil/ttd` | `profil.ttd.upload` |
| DELETE | `/profil/ttd` | `profil.ttd.hapus` |
| POST | `/profil/paraf` | `profil.paraf.upload` |
| DELETE | `/profil/paraf` | `profil.paraf.hapus` |

### 9.14 Notifikasi

| Method | URI | Nama |
|---|---|---|
| GET | `/notifikasi` | `notifikasi.index` |
| POST | `/notifikasi/{id}/baca` | `notifikasi.baca` |
| POST | `/notifikasi/baca-semua` | `notifikasi.baca-semua` |

---

## 10. Views dan Komponen UI

### 10.1 Layout Utama (`layouts/app.blade.php`)

- Sidebar kiri: Bootstrap Icons, menu per role (via `$role`)
- Topbar: breadcrumb, search global, notifikasi bell dropdown, user pill
- Notifikasi badge: hitung via `ArsitaService::hitungNotifikasi($user)`
- Assets: `assets/css/style.css`, `notifications.css`, `bootstrap-icons.min.css`
- JS: polling notifikasi via API; sidebar toggle dengan `localStorage`

### 10.2 Halaman Login (`auth/login.blade.php`)

- Layout dua kolom (desktop): kiri = daftar akun uji coba, kanan = form login
- Daftar akun uji coba dikelompokkan: Rektorat, Biro AUAK & Senat, FITK, FEBI, FASYA, FDKI & FUA, Lembaga & UPT, Pusat & Unit Khusus
- Filter live search akun (`filterDemoAccounts()`)
- Klik akun → auto-isi username di form
- Password semua akun: `password123`
- Form: field `username` (autofocus) dan `password`
- Tailwind CSS via CDN (login page standalone, tidak pakai Vite)
- Font: Plus Jakarta Sans (Google Fonts)

### 10.3 Komponen Kop Surat (`components/kop_surat.blade.php`)

- Data dari `PengaturanSurat::getKop($idUnit)`
- Menampilkan: logo (transparan), nama instansi, alamat, telepon, website, garis pembatas

### 10.4 Daftar Lengkap File View (45 File)

| Folder | File Blade |
|---|---|
| `arsip/` | `index.blade.php` |
| `auth/` | `login.blade.php` |
| `components/` | `kop_surat.blade.php` |
| `dashboard/` | `admin.blade.php`, `index.blade.php` |
| `disposisi/` | `create.blade.php`, `index.blade.php`, `lacak.blade.php`, `lihat_surat.blade.php`, `riwayat.blade.php`, `show.blade.php` |
| `emails/` | `disposisi_masuk.blade.php`, `permohonan_acc.blade.php`, `surat_masuk_baru.blade.php` |
| `laporan/` | `index.blade.php`, `pdf.blade.php` |
| `layouts/` | `app.blade.php` |
| `master_data/` | `index.blade.php` |
| `pantau_unit/` | `detail_disp.blade.php`, `detail_sk.blade.php`, `detail_sm.blade.php`, `index.blade.php`, `show.blade.php`, `units_disp.blade.php`, `units_sk.blade.php`, `units_sm.blade.php` |
| `pengaturan/` | `_form_format_nomor.blade.php`, `index.blade.php` |
| `pengguna/` | `edit.blade.php`, `index.blade.php` |
| `persetujuan/` | `index.blade.php`, `show.blade.php` |
| `profil/` | `index.blade.php` |
| `surat_keluar/` | `cetak.blade.php`, `create.blade.php`, `edit.blade.php`, `index.blade.php`, `show.blade.php` |
| `surat_masuk/` | `create.blade.php`, `edit.blade.php`, `index.blade.php`, `show.blade.php` |
| `unit_organisasi/` | `edit.blade.php`, `index.blade.php`, `show.blade.php` |
| *(root)* | `welcome.blade.php` |

### 10.5 Desain UI

- **Framework CSS**: TailwindCSS v4 (via Vite untuk app utama)
- **Login**: TailwindCSS via CDN, warna brand hijau emerald
- **App utama**: Custom CSS (`assets/css/style.css`) + Bootstrap Icons
- **Warna brand**: Emerald green (#047857, #059669)
- **Komponen**: badge status berwarna (via `ArsitaService::badgeStatus()`), modal, toast notifikasi, sidebar collapsible

---

## 11. Dependensi dan Konfigurasi

### 11.1 Dependensi PHP (`composer.json`)

| Package | Versi | Fungsi |
|---|---|---|
| `laravel/framework` | ^13.17 | Framework utama |
| `maatwebsite/excel` | ^4.0 | Export Excel |
| `phpunit/phpunit` | ^12.5.12 | Unit testing |

### 11.2 Dependensi JavaScript (`package.json`)

| Package | Versi | Fungsi |
|---|---|---|
| `vite` | ^8 | Bundler frontend |
| `laravel-vite-plugin` | ^3.1 | Integrasi Vite-Laravel |
| `tailwindcss` | ^4 | CSS framework |

### 11.3 Ekstensi PHP yang Dibutuhkan

- **PHP GD** (`ext-gd`): untuk proses hapus background logo kop surat
- **PDO MySQL**: koneksi database

### 11.4 Konfigurasi Penting

| Config Key | Lokasi | Nilai Default |
|---|---|---|
| `APP_NAME` | `.env` | ARSITA |
| `DB_DATABASE` | `.env` | `arsita_laravel` |
| `DB_CONNECTION` | `.env` | `mysql` |
| `app.timezone` | `config/app.php` | `UTC` |
| Auth guard | `config/auth.php` | `web` → provider `users` |
| Auth username field | `AuthController` | `username` |
| Session driver | `.env` | `database` |
| `MAIL_MAILER` | `.env` | `log` (ubah ke `smtp` untuk Gmail) |
| `MAIL_HOST` | `.env` | `127.0.0.1` (`smtp.gmail.com` untuk Gmail) |
| `MAIL_PORT` | `.env` | `2525` (`587` untuk Gmail TLS) |
| `MAIL_ENCRYPTION` / `MAIL_SCHEME` | `.env` | `tls` |
| `MAIL_USERNAME` | `.env` | Alamat email pengirim |
| `MAIL_PASSWORD` | `.env` | App Password Gmail |
| `MAIL_FROM_ADDRESS` | `.env` | Alamat email pengirim |
| `MAIL_FROM_NAME` | `.env` | `${APP_NAME}` |

> **Langkah Konfigurasi Email (SMTP Gmail)**: Isi key `MAIL_*` di `.env` (dengan App Password Gmail), lalu jalankan `php artisan config:clear`.

> **Catatan Timezone**: Config app `UTC`, tapi kode baru eksplisit `Carbon::now('Asia/Jakarta')` untuk waktu display. Ini perlu distandarisasi di versi mendatang.

### 11.5 Storage

- **Logo kop surat**: `public/uploads/pengaturan/`
- **File scan surat masuk**: `public/uploads/surat_masuk/`
- **File draft/final surat keluar**: `public/uploads/surat_keluar/`
- **TTD & Paraf**: `public/uploads/tanda_tangan/` dan `public/uploads/paraf/`
- **Lampiran surat keluar**: `public/uploads/lampiran_surat_keluar/`

### 11.6 Build Frontend

```bash
npm run build        # Build produksi
npm run dev          # Dev server (HMR)
composer run dev     # Alias: npm run dev
```

Jika ada error "Unable to locate file in Vite manifest": jalankan `npm run build`.

---

## 12. Pengujian

### 12.1 Daftar File Test (33 Feature Test + 1 Unit Test)

| # | File | Deskripsi |
|---|---|---|
| 1 | `AccTandaTanganValidationTest.php` | Validasi TTD pada proses ACC |
| 2 | `AdminRektoratMonitoringTest.php` | Hak akses monitoring admin |
| 3 | `AllFeaturesRoutesTest.php` | Smoke test semua routes |
| 4 | `ArsipGroupingDanResetTest.php` | Pengelompokan arsip tahun/bulan & tombol Reset |
| 5 | `ArsipSearchTest.php` | Fungsi pencarian arsip |
| 6 | `DisposisiIdempotenTest.php` | Idempoten pembuatan disposisi |
| 7 | `DisposisiTanpaTembusanTest.php` | Disposisi tanpa tembusan |
| 9 | `ExampleTest.php` | Contoh test bawaan (Feature & Unit) |
| 10 | `FakultasPenandatanganSuratKeluarTest.php` | Pilihan penandatangan Dekan/Wakil Dekan khusus unit Fakultas |
| 9 | `FormatNomorAccessTest.php` | Hak akses format nomor |
| 10 | `FormatNomorDefaultTest.php` | Format nomor default |
| 11 | `KopSuratLogoTest.php` | Upload & proses logo kop surat |
| 12 | `KotaDanTanggalSuratTest.php` | Kota dan tanggal surat |
| 13 | `LacakDisposisiTuTest.php` | Lacak disposisi oleh TU |
| 14 | `LampiranFileTest.php` | Upload lampiran surat keluar |
| 15 | `LaporanExportTest.php` | Export laporan Excel |
| 16 | `LoginWakilDekanTest.php` | Login akun Wakil Dekan |
| 17 | `LogoutTest.php` | Proses logout |
| 18 | `MultiUnitSuratKeluarTest.php` | Surat keluar multi-unit tujuan |
| 19 | `NotifikasiSuratKeluarTest.php` | Notifikasi surat keluar |
| 20 | `ParafBerjenjangTest.php` | Alur paraf berjenjang rektorat |
| 21 | `ParafPejabatNonRektoratTest.php` | Paraf pejabat non-rektorat |
| 22 | `ParafValidationDanCetakTest.php` | Validasi paraf dan cetak |
| 23 | `RekomendasiUnitTujuanTest.php` | Rekomendasi tujuan disposisi |
| 24 | `StatusBacaPerPenerimaTest.php` | Status baca per penerima |
| 25 | `SuratAsliAlurDisposisiTest.php` | Alur disposisi surat asli |
| 26 | `SuratKeluarKotaDanTtdTest.php` | Kota dan TTD surat keluar |
| 27 | `SuratMasukLangsungTuDanPimpinanTest.php` | Alur surat masuk TU-Pimpinan |
| 28 | `SuratMasukPerbaikanDanEmailTest.php` | Blokir pimpinan create/store, sembunyikan teruskan, filter tanpa ditinjau, dan email SMTP |
| 29 | `TampilanCetakTandaTanganTest.php` | Tampilan TTD pada cetak |
| 30 | `TembusanJabatanAtasanTest.php` | Tembusan ke jabatan atasan |
| 31 | `TeruskanSuratMasukTest.php` | Teruskan surat masuk ke pimpinan |
| 32 | `TombolArsipSuratMasukTest.php` | Tombol arsip surat masuk |
| 33 | `TombolLacakDisembunyikanTest.php` | Visibilitas tombol lacak |

### 12.2 Cara Menjalankan Test

```bash
# Jalankan semua test (compact output)
php artisan test --compact

# Jalankan satu file test
php artisan test tests/Feature/LoginWakilDekanTest.php --compact

# Filter berdasarkan nama
php artisan test --filter=testLoginWakilDekan --compact

# Langsung via phpunit
vendor/bin/phpunit
```

### 12.3 Hasil Test Terakhir

Dijalankan pada **28 November 2026** menggunakan `php artisan test --compact`:
- **Total**: 81 tests (488 assertions, durasi ~37,42 detik)
- **Lulus**: 76 tests
- **Gagal**: 5 tests (test lama yang usang terhadap perubahan akses/validasi terbaru):
  - `AccTandaTanganValidationTest::test_acc_ditolak_jika_pimpinan_belum_unggah_tanda_tangan`
  - `AccTandaTanganValidationTest::test_acc_ditolak_jika_file_fisik_tanda_tangan_tidak_ditemukan`
  - `AccTandaTanganValidationTest::test_acc_berhasil_jika_tanda_tangan_valid`
  - `AllFeaturesRoutesTest::test_all_menus_and_features_return_ok_for_admin` (menerima `302` karena daftar surat admin dialihkan ke `admin.pantau.*`)
  - `ArsipSearchTest::test_arsip_search_with_empty_date_filters_does_not_throw_exception` (menerima `403` karena Pusat Arsip kini tertutup untuk `admin_rektorat`)

### 12.4 Framework Test

- **PHPUnit** v12.5.12
- Semua test di `tests/Feature/` (feature test)
- Gunakan `php artisan make:test --phpunit {Nama}` untuk test baru
- Gunakan factories dan seeder untuk data uji

---

## 13. Keterbatasan dan Legacy

### 13.1 Keterbatasan Teknis

1. **Render PDF**: Menggunakan browser print, bukan library PDF (seperti dompdf). Kualitas cetak bergantung pada browser pengguna.
2. **Timezone tidak konsisten**: `config/app.php` timezone `UTC`, tapi kode baru memakai `Carbon::now('Asia/Jakarta')` secara eksplisit. Belum distandarisasi.
3. **Multi-unit**: Fitur surat keluar multi-tujuan unit (`multi_tujuan_unit_ids`) menggunakan JSON string, bukan relasi tabel terpisah.
4. **Tembusan**: Disimpan sebagai JSON string (`tembusan_jabatan_ids`, `tembusan_unit_ids`) bukan relasi terpisah.
5. **Paraf koordinasi**: Fitur paraf koordinasi paralel dinonaktifkan; hanya satu WR bidang yang memaraf.
7. **Penomoran antar jenis surat**: Nomor yang sama bisa muncul antar jenis surat bila template `format_nomor` tidak memuat token `{kode_jenis}` dan tidak ada unique index pada `nomor_surat.nomor_surat`.
8. **Relasi logis tanpa FK**: Beberapa tabel (`arsip_disposisi`, `pengaturan_rantai_paraf`, `pemetaan_bidang_wr`, `surat_masuk_baca`) hanya memakai relasi logis di Eloquent tanpa constraint FK di database.
9. **Status `ditinjau` tidak terpakai**: Nilai `ditinjau` masih ada di `ArsitaService::badgeStatus()` tetapi tidak pernah di-set oleh controller dan sudah dihapus dari filter `surat_masuk/index.blade.php`.

### 13.2 Keputusan Desain

1. **Username sebagai login** (bukan email): disesuaikan dengan konteks instansi pemerintah yang menggunakan NIP.
2. **Hierarki disposisi ketat**: Disposisi tidak boleh naik ke atasan; hanya dari atas ke bawah.
3. **Nomor surat dengan lockForUpdate**: Mencegah race condition nomor dobel di lingkungan concurrent.
4. **pengaturan_surat key-value**: Desain fleksibel untuk pengaturan dinamis, dengan constraint `UNIQUE(id_unit, key)`.

### 13.3 Legacy / Hal yang Sudah Dihapus

1. **Role `admin_unit`**: Pernah ada di kode awal, sudah dihapus sepenuhnya dari DB dan kode.
2. **Sifat surat 'penting'**: Migration `2026_11_03` mengubah nilai lama `'penting'` menjadi `'biasa'`.
3. **Sisa alur "teruskan" pada Surat Masuk**:
   - Kolom `sudah_diteruskan_ke_pimpinan`, `diteruskan_oleh`, `diteruskan_ke_user_id`, dan `diteruskan_pada` masih ada di tabel `surat_masuk` dan model `SuratMasuk`.
   - Route `surat-masuk.teruskan-pimpinan` (`POST /surat-masuk/{id}/teruskan-pimpinan`) dan method `SuratMasukController@teruskanKePimpinan` **masih aktif** khusus untuk alur **Disposisi Masuk** (`asal_disposisi_id` tidak kosong), tetapi menolak surat masuk reguler dan tembusan dengan HTTP `403`.
   - `ArsitaService::hitungNotifikasi()` dan `SuratMasukController` (`index`, `create`, `store`, `show`) masih memiliki percabangan yang membaca/menulis kolom `diteruskan_ke_user_id` dan `sudah_diteruskan_ke_pimpinan`.
   - Test `TeruskanSuratMasukTest` memverifikasi bahwa tombol teruskan tidak tampil di surat masuk reguler (ditolak 403), namun tetap berfungsi pada alur disposisi masuk.

---

## 14. Riwayat Perubahan

Sumber: `git log --date=short` (`scratch/git_log_full.txt`).

| Tanggal Commit | Deskripsi Perubahan |
|---|---|
| `2026-12-03` *(kerja lokal)* | Perbaikan bug hapus draft surat keluar (`resources/views/surat_keluar/show.blade.php`: memindahkan `data-confirm*` dari `<form>` ke `<button type="submit">` agar `notifications.js` men-submit form setelah konfirmasi) serta audit notifikasi email (seluruh 3 Mailable `SuratMasukBaruMail`, `PermohonanAccSuratMail`, `DisposisiMasukMail` terkirim sinkron via `Mail::to()->send()` dalam `try/catch`); penambahan `HapusDraftSuratKeluarTest` dan `EmailNotifikasiTest` |
| `2026-12-02` *(kerja lokal)* | Penyelarasan teks form login menjadi `username` (termasuk popup), pengecilan ukuran `ARSITA` (`clamp(2.6rem, 18cqw, 9rem)`), animasi halus 4 popup modal, serta pembaruan UML (`erd/01_erd_lengkap.png`, `erd/03_erd_surat_masuk_disposisi.png`, `class/01_class_model_service.png`, `flowchart/02_flowchart_surat_masuk.png`, `activity/01_activity_surat_masuk.png`, `sequence/04_sequence_surat_masuk_notifikasi.png`) |
| `2026-12-01` *(kerja lokal)* | Fitur pemilihan Pimpinan penerima pada surat masuk manual unit Fakultas dan Rektorat (`surat_masuk_penerima`, `SuratMasuk::scopeVisibleToPimpinan()`, pembatasan disposisi bersama, notifikasi & email terarah, `SuratMasukPilihPimpinanTest`) |
| `2026-11-30` *(kerja lokal)* | Pembuatan ulang semua diagram UML ARSITA: 40 PNG (use case, flowchart, activity, state, sequence, ERD, class, arsitektur) di `uml/`, file sumber `.mmd` di `uml/_sumber/`, dan `uml/README.md` dengan indeks 40 diagram serta cakupan 29 use case |
| `2026-11-30` *(kerja lokal)* | Pembaruan tampilan halaman login (`resources/views/auth/login.blade.php`): subjudul tunggal `Arsip Surat Instansi Terintegrasi Antarunit`, hapus chip `TTE BSrE`, hapus `PDTI © 2025`, hapus `Butuh bantuan akses? Hubungi TI`, dan ganti ikon amplop header dengan logo `assets/img/logo.png` |
| `2026-11-29` *(kerja lokal)* | Sinkronisasi dashboard (`DashboardController::index()`) dengan menu Surat Masuk (`status_arsip != 'diarsipkan'`, tanpa syarat `sudah_diteruskan_ke_pimpinan`), pembersihan UI (`v2.4`, `Digital Office & Disposisi`, `Server Terhubung`, `Sistem Aktif & Terverifikasi BSrE`), perbaikan padding input pencarian header, dan penggantian seluruh emoji dengan SVG inline |
| 2026-11-29 *(kerja lokal)* | Perbaikan validasi tembusan Fakultas di `store()` & `update()` agar Dekan/Kabiro diterima saat Wakil Dekan menjadi penandatangan |
| 2026-11-29 *(kerja lokal)* | Khusus Fakultas: daftar tembusan memuat pejabat Rektorat (termasuk Kabiro) + Dekan/Wadek sesuai penandatangan terpilih, serta pemindahan blok Penandatangan di atas Pratinjau |
| 2026-11-29 *(kerja lokal)* | Perbaikan idempoten `AccSuratKeluar` & deduplikasi daftar Persetujuan; pejabat peserta rantai paraf/ACC dapat melihat & mencetak surat keluar yang sudah selesai (read-only) |
| 2026-11-29 *(kerja lokal)* | Sembunyikan tombol aksi persetujuan (ACC/Tolak) di `persetujuan/show` saat bukan giliran user atau surat tidak berstatus `menunggu_acc` |
| 2026-11-29 *(kerja lokal)* | Perbaikan regresi `$user` di `SuratKeluarController::update()`, sinkronisasi angka Persetujuan Dashboard dengan `ArsitaService::hitungNotifikasi()`, validasi penandatangan tidak boleh menjadi tembusan |
| 2026-11-29 *(kerja lokal)* | Alur surat keluar khusus unit Fakultas: Staf TU memilih penandatangan (Dekan / Wakil Dekan), hanya pejabat terpilih yang dapat ACC (`403` untuk lainnya) |
| 2026-11-28 *(kerja lokal belum di-commit)* | Pusat Arsip: pengelompokan hasil per tahun dan bulan dalam panel accordion, serta perbaikan tombol Reset mempertahankan tab aktif |
| 2026-11-28 *(kerja lokal belum di-commit)* | Sembunyikan isian teruskan di form surat masuk, hapus opsi `ditinjau` dari filter, blokir `pimpinan` di `create`/`store` surat masuk (403), aktifkan notifikasi email SMTP Gmail (`SuratMasukBaruMail`) |
| 2026-11-28 | `252ba59`: Kop surat logo transparan otomatis (GD), kota & tanggal surat otomatis/manual per unit, TTD proporsional, pengaturan admin |
| 2026-11-06 | `cb12839`, `f2a3be1`, `a5b6afe`, `cfb0eee`, `0106db1`, `64ec08d`, `944e288`, `51b7af1`: Layout mobile-friendly, kop & format per unit, setel nomor terakhir, hapus arsip disposisi, tracking timeline disposisi, daftar akun demo lengkap di login |
| 2026-11-05 | `89d9fcd`, `a1ade6f`, `ae5cf21`, `e70aac0`, `6bbb5e2`: Integrasi arsip, filter disposisi masuk, opsi teruskan langsung ke pimpinan |

---

*Dokumen ini ditulis ulang secara menyeluruh pada 28 November 2026 berdasarkan kode terbaru. Untuk perubahan berikutnya, ikuti ATURAN UNTUK AGEN di bagian paling atas.*
