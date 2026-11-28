# Laporan Temuan Analisis Kode Sumber Sistem ARSITA
**Dokumentasi Analisis Arsitektur, Logika Bisnis, dan Basis Data Berdasarkan Kode Sumber Riil**  
*Tanggal Analisis: 19 November 2026*  
*Basis Kode: Laravel 11.x (PHP 8.3), MySQL*  

---

## 1. Analisis Pokok (Poin a - h)

### a. Daftar Role / Peran Riil dalam Sistem
Berdasarkan pemeriksaan file `database/seeders/DatabaseSeeder.php` (baris 17-22), model `app/Models/Role.php`, model `app/Models/User.php` (baris 52-78), dan middleware `app/Http/Middleware/EnsureUserRole.php`:
Terdapat **4 role resmi** yang tersimpan di tabel `roles` dan digunakan oleh autentikasi sistem:
1. **`admin_rektorat`** (`id_role = 1`): Administrator tingkat universitas/rektorat. Memiliki hak akses tertinggi (bypass kebijakan/policy), manajemen seluruh data master, manajemen user lintas unit, serta pengaturan sistem dan rantai paraf.
2. **`admin_unit`** (`id_role = 2`): Administrator tingkat unit kerja/fakultas/prodi/lembaga. Mengelola surat masuk, draft surat keluar, arsip, dan pengaturan kop/format surat unitnya sendiri.
3. **`staff_tu`** (`id_role = 3`): Staf Tata Usaha / Sekretariat unit. Bertugas mencatat surat masuk fisik/eksternal, membuat draft surat keluar, meneruskan surat masuk ke pimpinan unit, mengunggah lampiran, serta mengajukan persetujuan draft.
4. **`pimpinan`** (`id_role = 4`): Pejabat struktural pemegang wewenang persetujuan (Rektor, Wakil Rektor, Kepala Biro, Dekan, Wakil Dekan, Ketua Program Studi, Kepala Lembaga/UPT). Memiliki wewenang memeriksa, memberikan paraf koordinasi/persetujuan, menandatangani surat keluar, membuat lembar disposisi, dan memeriksa laporan tindak lanjut.

*Catatan Khusus Pejabat Rektorat*:  
Meskipun rolenya tetap `pimpinan` (`id_role = 4`), sistem membedakan peran pejabat melalui kolom `users.kode_jabatan` (contoh: `R` = Rektor, `WR1` = Wakil Rektor I, `WR2` = Wakil Rektor II, `WR3` = Wakil Rektor III, `KABIRO_AUAK` = Kepala Biro) serta relasi pada tabel `pengaturan_rantai_paraf` dan `pemetaan_bidang_wr` (`app/Models/User.php:73` method `isPemarafRektorat()`).

---

### b. Matriks Akses Rute (`routes/web.php`)
Berikut adalah pemetaan hak akses untuk setiap kelompok rute yang terdaftar pada `routes/web.php`:

| Prefix / Rute | Name Rute | Middleware / Pengecekan | Role yang Diizinkan | Sumber Kode |
|---|---|---|---|---|
| `GET /login`, `POST /login` | `login` | `guest` | Tamu (Belum login) | `routes/web.php:18-21` |
| `GET/POST /logout` | `logout` | `auth` | Semua Role | `routes/web.php:23` |
| `GET /` | `dashboard` | `auth` | Semua Role (Data disaring per unit) | `routes/web.php:29`, `DashboardController:19-75` |
| **Surat Masuk** | | | | |
| `GET /surat-masuk` | `surat-masuk.index` | `auth` | Semua Role (Pimpinan hanya baca; TU/Admin kelola) | `routes/web.php:33`, `SuratMasukController:26-51` |
| `GET /surat-masuk/create` | `surat-masuk.create` | `auth` + Policy/Guard | `admin_rektorat`, `admin_unit`, `staff_tu` (Pimpinan dilarang) | `routes/web.php:34`, `SuratMasukController:56-62` |
| `POST /surat-masuk` | `surat-masuk.store` | `auth` | `admin_rektorat`, `admin_unit`, `staff_tu` | `routes/web.php:35`, `SuratMasukController:120-130` |
| `GET /surat-masuk/{id}` | `surat-masuk.show` | `auth` | Semua Role (Unit terkait atau Admin Rektorat) | `routes/web.php:36`, `SuratMasukController:180-210` |
| `GET /surat-masuk/{id}/edit` | `surat-masuk.edit` | `auth` + Policy `update` | `admin_rektorat`, atau pencatat asli (`staff_tu`/`admin_unit` pemilik) | `routes/web.php:37`, `SuratMasukPolicy:31-41` |
| `PUT /surat-masuk/{id}` | `surat-masuk.update` | `auth` + Policy `update` | `admin_rektorat`, pencatat asli (surat unit lain/disposisi dilarang) | `routes/web.php:38`, `SuratMasukController:280-320` |
| `DELETE /surat-masuk/{id}` | `surat-masuk.destroy` | `auth` + Policy `delete` | `admin_rektorat`, pencatat asli (`staff_tu`/`admin_unit`) | `routes/web.php:39`, `SuratMasukPolicy:43-53` |
| `POST /surat-masuk/{id}/teruskan-pimpinan` | `surat-masuk.teruskan-pimpinan` | `auth` | `staff_tu`, `admin_unit`, `admin_rektorat` | `routes/web.php:40`, `SuratMasukController:360-390` |
| `POST /surat-masuk/{id}/arsipkan` | `surat-masuk.arsipkan` | `auth` | Semua role unit terkait & `admin_rektorat` | `routes/web.php:41`, `SuratMasukController:400-415` |
| **Surat Keluar** | | | | |
| `GET /surat-keluar` | `surat-keluar.index` | `auth` | Semua Role (Disaring unit) | `routes/web.php:46`, `SuratKeluarController:35-80` |
| `GET /surat-keluar/create` | `surat-keluar.create` | `auth` | `admin_rektorat`, `admin_unit`, `staff_tu` | `routes/web.php:47`, `SuratKeluarController:85-95` |
| `POST /surat-keluar` | `surat-keluar.store` | `auth` | `admin_rektorat`, `admin_unit`, `staff_tu` | `routes/web.php:48`, `SuratKeluarController:97-150` |
| `GET /surat-keluar/{id}` | `surat-keluar.show` | `auth` + Policy `view` | Semua Role unit terkait / penandatangan / pemeriksa | `routes/web.php:49`, `SuratKeluarPolicy:18-29` |
| `GET /surat-keluar/{id}/edit` | `surat-keluar.edit` | `auth` + Policy `update` | Pembuat asli / TU unit / `admin_rektorat` (hanya status draft/revisi) | `routes/web.php:50`, `SuratKeluarPolicy:42-53` |
| `PUT /surat-keluar/{id}` | `surat-keluar.update` | `auth` + Policy `update` | Pembuat asli / TU unit / `admin_rektorat` | `routes/web.php:51`, `SuratKeluarController:440-520` |
| `DELETE /surat-keluar/{id}` | `surat-keluar.destroy` | `auth` + Policy `delete` | Pembuat asli / `admin_rektorat` (hanya status draft) | `routes/web.php:52`, `SuratKeluarPolicy:55-66` |
| `POST /surat-keluar/{id}/ajukan` | `surat-keluar.ajukan` | `auth` + Policy `ajukan` | `staff_tu`, `admin_unit`, `admin_rektorat` | `routes/web.php:53`, `SuratKeluarController:581-663` |
| `DELETE /surat-keluar/{id}/lampiran/{id_lampiran}` | `surat-keluar.lampiran.destroy`| `auth` | Pembuat asli / `admin_rektorat` | `routes/web.php:54`, `SuratKeluarController:560-575` |
| `POST /surat-keluar/{id}/arsipkan` | `surat-keluar.arsipkan` | `auth` | Pemilik unit / `admin_rektorat` | `routes/web.php:55`, `SuratKeluarController:727-744` |
| `GET /surat-keluar/{id}/cetak` | `surat-keluar.cetak` | `auth` + `sudahDiAcc()` | Semua Role unit terkait / pemeriksa (wajib status disetujui/terkirim) | `routes/web.php:56`, `SuratKeluarController:665-678` |
| **Persetujuan / ACC** | | | | |
| `GET /persetujuan` | `persetujuan.index` | `role:pimpinan,admin_rektorat`| `pimpinan`, `admin_rektorat` | `routes/web.php:60-61` |
| `GET /persetujuan/{id}` | `persetujuan.show` | `role:pimpinan,admin_rektorat`| `pimpinan`, `admin_rektorat` | `routes/web.php:62` |
| `POST /persetujuan/{id}/proses` | `persetujuan.proses` | `role:pimpinan,admin_rektorat`| `pimpinan`, `admin_rektorat` (Eksekusi paraf/tanda tangan/tolak) | `routes/web.php:63`, `PersetujuanController:85-360` |
| **Disposisi** | | | | |
| `GET /disposisi` | `disposisi.index` | `auth` | Semua Role (Menampilkan disposisi masuk & keluar) | `routes/web.php:75`, `DisposisiController:40-95` |
| `GET /disposisi/riwayat` | `disposisi.riwayat` | `auth` | Semua Role (Arsip disposisi) | `routes/web.php:76`, `DisposisiController:100-120` |
| `GET /disposisi/buat/{id}` | `disposisi.create` | `auth` | `pimpinan`, `admin_rektorat`, `staff_tu` (khusus teruskan internal) | `routes/web.php:77`, `DisposisiController:125-180` |
| `POST /disposisi` | `disposisi.store` | `auth` | `pimpinan`, `admin_rektorat`, `staff_tu` | `routes/web.php:78`, `DisposisiController:233-410` |
| `GET /disposisi/{id}` | `disposisi.show` | `auth` | Pengirim, Penerima, TU unit terkait, `admin_rektorat` | `routes/web.php:79`, `DisposisiController:420-470` |
| `GET /disposisi/{id}/surat` | `disposisi.surat` | `auth` | Pihak terkait dalam rantai disposisi | `routes/web.php:80`, `DisposisiController:480-510` |
| `GET /disposisi/{id}/lacak` | `disposisi.lacak` | `auth` | Pengirim asli, penerima, TU unit pengaju, `admin_rektorat` | `routes/web.php:81`, `DisposisiController:841-980` |
| `POST /disposisi/{id}/tindak-lanjut` | `disposisi.tindak-lanjut` | `auth` | Penerima disposisi (individu / pimpinan unit tujuan) | `routes/web.php:82`, `DisposisiController:598-728` |
| `POST /disposisi/{id}/arsipkan` | `disposisi.arsipkan` | `auth` | Pihak disposisi terkait (hanya status `selesai`) | `routes/web.php:83`, `DisposisiController:733-803` |
| `POST /disposisi/{id}/kembalikan-arsip` | `disposisi.kembalikan-arsip` | `auth` | Pemilik catatan arsip | `routes/web.php:84`, `DisposisiController:808-836` |
| **Master Data** | | | | |
| `GET|POST|PUT|DELETE /master/format-nomor` | `master.format-nomor.*` | `role:staff_tu,admin_rektorat` | `staff_tu` (unit sendiri), `admin_rektorat` (semua unit) | `routes/web.php:89-94` |
| `CRUD /master/unit, kategori, jenis` | `master.unit.*`, dll. | `role:admin_rektorat` | Hanya `admin_rektorat` | `routes/web.php:96-106` |
| **Manajemen Pengguna** | | | | |
| `CRUD /pengguna` | `pengguna.*` | `role:admin_rektorat` | Hanya `admin_rektorat` | `routes/web.php:110-116`, `PenggunaController:13-176` |
| **Arsip & Laporan** | | | | |
| `GET /arsip`, `DELETE /arsip/disposisi` | `arsip.*` | `auth` | Semua Role (Disaring unit) | `routes/web.php:119-122` |
| `GET /laporan`, `/laporan/pdf`, `/excel` | `laporan.*` | `role:pimpinan,admin_rektorat,admin_unit,staff_tu` | Semua Role terdaftar (Disaring unit) | `routes/web.php:124-128` |
| **Pengaturan Sistem (7 Tab)** | | | | |
| `GET /pengaturan` | `pengaturan.index` | `role:admin_rektorat,admin_unit,staff_tu` | `admin_rektorat`, `admin_unit`, `staff_tu` (Tab dibatasi sesuai role) | `routes/web.php:131-167`, `PengaturanController:21-82` |
| Sub-aksi Tab Unit & Paraf Berjenjang | `pengaturan.unit.*`, `pengaturan.paraf-berjenjang.*` | Didalam Controller | Hanya `admin_rektorat` | `PengaturanController:505, 683, 760` |
| Sub-aksi Kop & Format Dokumen | `pengaturan.kop-surat.update`, dll. | Didalam Controller | `admin_unit`, `staff_tu` (unit sendiri), `admin_rektorat` | `PengaturanController:290-380` |
| **Profil & Tanda Tangan** | | | | |
| `GET /profil`, `PUT /profil` | `profil.*` | `auth` | Semua Role | `routes/web.php:170-171` |
| `POST|DELETE /profil/tanda-tangan`, `/paraf` | `profil.tanda-tangan.*`, `profil.paraf.*`| `auth` | Semua Role (UI dikhususkan untuk `pimpinan` & pemaraf) | `routes/web.php:172-175`, `ProfilController:48-120` |

---

### c. Alur Status Surat Keluar & Kondisi Rektorat vs Non-Rektorat
Status surat keluar disimpan pada kolom `surat_keluar.status_surat` dengan nilai enum/string: `draft`, `menunggu_acc`, `disetujui`, `revisi`, `terkirim`, `diarsipkan`.

1. **Inisiasi (`draft`)**:
   - Dibuat oleh `staff_tu`, `admin_unit`, atau `admin_rektorat` (`SuratKeluarController:97-150`).
   - Masih dapat diubah/dihapus kapan saja oleh pembuat.
2. **Pengajuan (`menunggu_acc`)**:
   - Dipicu melalui tombol "Ajukan Persetujuan" (`SuratKeluarController:581-663`).
   - Validasi: Jika surat sebelumnya berstatus `revisi`, staf wajib mengedit draft terlebih dahulu (`sudah_direvisi = true`), jika belum maka ditolak sistem (`SuratKeluarController:587-589`).
   - **Kondisi Unit Non-Rektorat (Fakultas / Prodi / Lembaga / UPT)**:
     - `ArsitaService::isParafBerjenjangAktif($id_unit)` bernilai `false`.
     - Jumlah tahap dihitung lewat `hitungTahapAcc()` (`ArsitaService:445-470`), standarnya **1 tahap**: persetujuan langsung oleh Pimpinan Unit terkait (Dekan, Kaprodi, atau Kepala Lembaga).
     - Record dibuat pada tabel `acc_surat_keluar` dengan `tahap_ke = 1`, `status = 'menunggu'`.
   - **Kondisi Unit Rektorat (Universitas)**:
     - `ArsitaService::isParafBerjenjangAktif($id_unit)` bernilai `true` (jika diaktifkan di tab pengaturan).
     - Rencana tahap dibuat lewat `ArsitaService::buatRencanaTahapParaf($surat)` (`ArsitaService:325-440`).
     - Alur berjenjang terdiri dari beberapa tahap:
       - **Tahap 1 (Paraf Koordinasi / Kabiro)**: Dilakukan oleh Kepala Biro (`peran_tahap = 'kabag'` / `KABIRO_AUAK`).
       - **Tahap 2 (Paraf Wakil Rektor Bidang)**: Ditentukan otomatis melalui pemetaan kategori & jenis surat di tabel `pemetaan_bidang_wr` (`ArsitaService:287-306`). Jika penandatangan akhir adalah WR yang sama, tahap ini otomatis dilewati/skip (`ArsitaService:375-380`).
       - **Tahap Akhir (Tanda Tangan Pejabat Akhir)**: Dilakukan oleh Rektor (`kode_jabatan = 'R'`) atau Wakil Rektor bersangkutan.
3. **Pemeriksaan & Tindakan Pimpinan**:
   - Dilakukan pada menu Persetujuan (`PersetujuanController:85-360`).
   - **Jika Ditolak (`revisi`)**: Pimpinan wajib mengisi catatan penolakan. Status surat menjadi `revisi`, flag `sudah_direvisi` disetel `false`, dan notifikasi dikirimkan ke pembuat surat (`PersetujuanController:180-220`).
   - **Jika Disetujui Tahap Antara (`paraf`)**: Record `acc_surat_keluar` tahap tersebut berubah menjadi `disetujui`, dan tahap berikutnya diaktifkan menjadi `menunggu` serta mengirim notifikasi ke pejabat tahap berikutnya (`PersetujuanController:240-270`).
   - **Jika Disetujui Tahap Akhir (`tanda_tangan`)**:
     - Sistem secara otomatis men-generate **Nomor Surat Resmi** via `ArsitaService::generateNomorSurat()` (`PersetujuanController:520-535`).
     - Jika surat memiliki tujuan unit internal (`tujuan_unit_id` atau `multi_tujuan_unit_ids`), sistem secara otomatis membuat record **Surat Masuk** pada unit-unit tujuan tersebut, dan status surat keluar menjadi **`terkirim`** (`PersetujuanController:294, 357, 546`).
     - Jika surat ditujukan murni ke instansi eksternal (tidak ada target unit internal), status surat keluar menjadi **`disetujui`** (`PersetujuanController:554`).
4. **Pengarsipan (`diarsipkan`)**:
   - Surat yang sudah selesai/terbit dapat dipindahkan ke Pusat Arsip melalui `SuratKeluarController:727-744`.

---

### d. Aturan Penomoran Otomatis
Berdasarkan `app/Services/ArsitaService.php` (baris 104-252) dan controller `PersetujuanController.php` (baris 520-540):
1. **Waktu Penomoran**: Nomor surat **TIDAK** dibuat saat draft disimpan, melainkan **DITERBITKAN SECARA OTOMATIS SAAT TAHAP ACC / TANDA TANGAN TERAKHIR DISETUJUI** oleh pimpinan penandatangan (`PersetujuanController:520`).
2. **Pola Template Token**:
   Template token diambil dari konfigurasi `format_nomor` berdasarkan `id_unit`, `id_jenis_surat`, dan opsional `kategori_id`. Token yang didukung:
   - `{sifat_kode}`: Kode klasifikasi sifat keamanan surat (`B`, `T`, `R`, `SR`) dari tabel `sifat_surat`.
   - `{nomor4}`: Nomor urut berformat 4 digit dengan leading zero (contoh: `0001`, `0042`).
   - `{nomor}`: Nomor urut asli tanpa format leading zero (contoh: `1`, `42`).
   - `{kode_jenis}`: Kode singkatan jenis surat (contoh: `B`, `ND`, `SK`, `Und`).
   - `{kode_unit}`: Kode hierarki unit organisasi (contoh: `Un.04/FITK`, `Un.04/R`).
   - `{kode_jabatan}`: Kode singkatan jabatan penandatangan (contoh: `R`, `WR1`, `D.FITK`).
   - `{kode_arsip}`: Kode klasifikasi pokok arsip/kategori (contoh: `PP.00.9`, `HM.01`).
   - `{bulan}`: Nomor urut bulan 2 digit (`01` - `12`).
   - `{bulan_romawi}`: Angka bulan dalam romawi (`I` - `XII`).
   - `{tahun}`: Tahun 4 digit (contoh: `2026`).
3. **Mekanisme Penguncian (Locking)**:
   Penomoran dijalankan di dalam blok transaksi basis data dengan pemanggilan pesimistik lock:
   `DB::transaction(function () { ... ->lockForUpdate()->first(); })` (`ArsitaService:135-155`).
   Counter dihitung berdasarkan kombinasi `nomor_terakhir` dari `format_nomor` ditambah jumlah record `nomor_surat` yang sudah diterbitkan pada unit, jenis, dan tahun yang sama.
4. **Constraint Unik**:
   - Pada migrasi `format_nomor`: Terdapat index unik kombinasi `unique(['id_unit', 'id_jenis_surat', 'kategori_id'])`.
   - Pada migrasi `nomor_surat`: Kolom `nomor_surat` bertipe `string(100)` **tidak memiliki constraint UNIQUE tingkat database**. Pencegahan duplikasi ditangani secara transaksional di level aplikasi melalui `DB::transaction` dan `lockForUpdate()`.

---

### e. Aturan Disposisi Secara Rinci
Berdasarkan `app/Http/Controllers/DisposisiController.php` (baris 125-410, 598-728, 841-980) dan `app/Services/ArsitaService.php` (baris 574-680):
1. **Hak Membuat Disposisi**:
   - `pimpinan` dan `admin_rektorat` dapat membuat lembar disposisi instruksi ke unit bawahan atau pegawai individu.
   - `staff_tu` **hanya diizinkan** melakukan pengalihan/penerusan surat masuk ke pimpinan unitnya sendiri di unit yang sama (bukan disposisi tugas ke bawahan).
   - Surat berstatus tembusan (`is_tembusan = true`) **dilarang keras** untuk didisposisikan (`DisposisiController:142-146`, `SuratMasukPolicy:65-75`).
2. **Target Disposisi (Multi-Tujuan)**:
   - Disposisi mendukung **multi-tujuan** sekaligus (kombinasi beberapa unit dan beberapa individu) dalam satu instruksi (`DisposisiController:270-340`).
   - Disimpan pada tabel `disposisi_tujuan` dengan tipe `tujuan_tipe = 'unit'` atau `'individu'`.
3. **Aturan Hierarki Disposisi & Pengajuan Unit Bawah ke Unit Atas**:
   - **Rektorat**: Bebas mendisposisikan ke seluruh Fakultas, Lembaga, UPT, Pusat, dan individu pegawai kampus.
   - **Fakultas**: Boleh mendisposisikan ke unit Prodi di bawah naungannya, serta individu pegawai di fakultas & prodi tersebut.
   - **Prodi (Pengajuan ke Atas / Eskalasi)**:
     Berdasarkan `ArsitaService:630-650`, unit Prodi **diberikan hak khusus untuk mengajukan disposisi ke Fakultas induknya** (`ke_unit_id = $unit->parent_id`). Ini mengakomodasi alur kerja pengajuan nota/masalah dari prodi ke dekanat.
   - Unit tingkat Prodi adalah ujung terbawah hierarki: jika surat sudah masuk ke Prodi, prodi tidak boleh meneruskan ke unit lain lagi selain melaporkan tindak lanjut (`DisposisiController:190-195`).
4. **Alur Teruskan & Pembuatan Surat Masuk Otomatis**:
   - Ketika pimpinan mendisposisikan ke sebuah UNIT bawahan (`tujuan_tipe = 'unit'`), sistem secara otomatis membuat record **`surat_masuk` baru** di unit tujuan dengan referensi `asal_disposisi_id = id_disposisi_tujuan` (`DisposisiController:300-340`).
   - Staf TU di unit penerima akan menerima notifikasi, melihat surat di inbox surat masuk, lalu meneruskannya ke pimpinannya (`teruskanKePimpinan`).
5. **Laporan Tindak Lanjut & Penutupan (Cascade Selesai)**:
   - Penerima akhir (pegawai individu atau pimpinan unit pelaksana) mengisi laporan pada `POST /disposisi/{id}/tindak-lanjut` dengan catatan dan file bukti lampiran (`DisposisiController:598-728`).
   - Jika status tindak lanjut dipilih **`selesai`**, sistem secara otomatis:
     - Mengubah status `disposisi_tujuan` menjadi `selesai`.
     - Melakukan pengecekan berantai ke atas (parent chain): jika seluruh cabang tujuan pada lembar disposisi terkait telah selesai, status di tingkat atas ikut ter-update selesai.
     - Mengirim notifikasi informasi penyelesaian ke pembuat disposisi asli (`DisposisiController:705-720`).
6. **Pengarsipan Disposisi**:
   - HANYA lembar disposisi yang telah berstatus `selesai` yang dapat diarsipkan ke tabel `arsip_disposisi` (`DisposisiController:748-752`).

---

### f. Aturan Penandatangan & Rantai Paraf Berjenjang
Berdasarkan `app/Services/ArsitaService.php` (baris 270-440), `PengaturanController.php` (baris 600-800), dan `PersetujuanController.php`:
1. **Pejabat Penandatangan Rektorat**:
   - Penandatangan akhir di tingkat Rektorat ditentukan saat pembuatan surat keluar (`penandatangan_user_id`), yaitu **Rektor** (`kode_jabatan = 'R'`) atau salah satu **Wakil Rektor** (`WR1`, `WR2`, `WR3`, dll.).
2. **Penentuan Rantai Paraf Berjenjang**:
   - Konfigurasi disimpan di tabel `pengaturan_rantai_paraf` (terkait `id_unit = 1`) yang diurutkan berdasarkan kolom `urutan`.
   - **Tahap 1**: Kepala Biro AUAK (`peran_tahap = 'kabag'`).
   - **Tahap 2**: Wakil Rektor Bidang terkait (`peran_tahap = 'wakil_rektor_bidang'`). WR yang ditugaskan dicari otomatis dari tabel `pemetaan_bidang_wr` berdasarkan `id_jenis_surat` dan `id_kategori`.
     - Aturan eliminasi redundansi: Jika penandatangan akhir surat adalah Wakil Rektor yang sama dengan WR bidang tersebut, maka tahap paraf WR dilewati dan langsung menuju tahap penandatanganan (`ArsitaService:375-380`).
   - **Tahap 3**: Pejabat Penandatangan Akhir (Rektor/WR).
3. **Keterubahan Lewat Pengaturan**:
   - Fitur dapat diaktifkan/dinonaktifkan sewaktu-waktu oleh `admin_rektorat` melalui toggle switch pada Tab Pengaturan Paraf Berjenjang (`PengaturanController:640-670`, key `paraf_berjenjang_aktif` di `pengaturan_surat`).
   - Urutan, peran, nama tahap, dan target pejabat dapat ditambah, diubah, atau dihapus secara dinamis melalui UI pengaturan tanpa perlu hardcode.

---

### g. Aturan Tanda Tangan, Tembusan, Arsip, dan Notifikasi
1. **Tanda Tangan Tempel vs Basah**:
   - Berdasarkan `resources/views/surat_keluar/cetak.blade.php` (baris 8-57) dan `SuratKeluarController:665-678`:
   - Mode Cetak **Tempel (Default)**: Tanda tangan digital pejabat dan paraf berjenjang langsung dirender ke dalam dokumen naskah cetak menggunakan gambar transparan PNG dari `public/uploads/tanda_tangan/` dan `public/uploads/paraf/`.
   - Mode Cetak **Basah**: Diaktifkan melalui parameter `?ttd=basah`. Sistem menyembunyikan gambar tanda tangan digital melalui CSS (`visibility: hidden; display: none;`), menyisakan ruang kosong bertanda nama & NIP pejabat untuk dibubuhi tanda tangan tinta basah dan stempel basah secara manual.
2. **Aturan Tembusan**:
   - Disimpan dalam dua bentuk: `tembusan_jabatan_ids` (ID user pejabat atasan) dan `tembusan_unit_ids` (ID unit internal) (`SuratKeluar.php:170-213`).
   - Saat surat disetujui akhir, sistem otomatis mendistribusikan copy surat masuk bertanda khusus (`is_tembusan = true`) ke unit-unit tembusan tersebut (`PersetujuanController:300-350`).
   - Surat tembusan berstatus read-only dan dilarang untuk didisposisikan lebih lanjut.
3. **Pengarsipan & Restore**:
   - Surat keluar dan surat masuk dapat diarsipkan (`status_arsip = true` atau `status_surat = 'diarsipkan'`).
   - Disposisi masuk dan disposisi keluar diarsipkan secara per-user ke tabel `arsip_disposisi`. Tersedia fitur **Kembalikan Arsip** (`DisposisiController:808-836`) untuk memulihkan lembar disposisi ke status aktif.
4. **Notifikasi & Polling Interval**:
   - Sistem **TIDAK menggunakan WebSocket** (Pusher/Reverb tidak aktif/tidak ada koneksi socket).
   - Notifikasi berbasis **AJAX Polling** yang berjalan di background setiap **30 detik** (`setInterval(loadNotifications, 30000)` pada `resources/views/layouts/app.blade.php:491`).
   - File `public/assets/js/app.js` murni menangani UI interaktif (sidebar toggle, dismiss alert, clickable row, konfirmasi modal), bukan polling.
5. **Status Baca**:
   - Surat Masuk: Dicatat per-pengguna pada tabel `surat_masuk_baca` (`surat_masuk_id`, `user_id`, `dibaca_pada`) serta flag ringkas `dibaca_pada` dan `dibaca_oleh` pada tabel `surat_masuk`.
   - Notifikasi: Kolom boolean `is_read` pada tabel `notifikasi`.

---

### h. Pembatasan Data Menurut Unit (Data Scoping)
Sistem menerapkan isolasi data multi-unit yang ketat:
1. **Admin Rektorat**: Memiliki wewenang super-admin untuk melihat seluruh surat masuk, surat keluar, disposisi, dan pengaturan lintas unit di seluruh universitas (`SuratKeluarPolicy:12-16`, `SuratMasukPolicy:12-16`).
2. **Staff TU, Admin Unit, dan Pimpinan Unit**:
   - Seluruh query daftar surat masuk (`SuratMasukController:30-45`) dan surat keluar (`SuratKeluarController:40-65`) secara otomatis disaring dengan klausa `WHERE id_unit = Auth::user()->id_unit`.
   - Pengaturan format penomoran, kop surat, dan format dokumen di tab pengaturan hanya dapat diubah untuk unit kerja tempat pengguna tersebut bertugas (`PengaturanController:91-95`).
   - Pengguna tidak diizinkan membuka atau mengedit naskah dinas unit lain tanpa hak akses relasi (kecuali surat tersebut memang ditujukan ke unitnya sebagai surat masuk internal atau tembusan).

---

## 2. Daftar Diskrepansi (Perbedaan Kode vs Dokumen / Logbook)

| No | Topik | Yang Tertulis di Dokumen / Asumsi Awal | Realitas Riil Berdasarkan Kode Sumber | Bukti Kode Sumber |
|---|---|---|---|---|
| 1 | **Role Sistem** | Ada pembicaraan/asumsi role `admin_unit` disatukan atau dihapus | Role `admin_unit` (`id_role = 2`) **tetap ada dan aktif** di kode, seeder, dan middleware. Total ada 4 role. | `DatabaseSeeder.php:17-22`, `Role.php`, `EnsureUserRole.php` |
| 2 | **Polling Notifikasi** | Kadang diasumsikan polling ada di `app.js` atau 10 detik | Polling berada di `resources/views/layouts/app.blade.php:491` dengan interval **30 detik** (`30000` ms). `public/assets/js/app.js` tidak ada polling. | `app.blade.php:491`, `app.js:1-285` |
| 3 | **Alur Disposisi Prodi** | Asumsi disposisi hanya mengalir dari atas ke bawah (Top-down) | Unit Prodi **diizinkan mengajukan/mendisposisikan surat ke atas** ke Fakultas induknya (`parent_id`). | `ArsitaService.php:630-650` |
| 4 | **Penerbitan Nomor Surat** | Asumsi nomor surat di-booking saat staf membuat draft | Nomor surat **baru diterbitkan saat persetujuan/ACC pimpinan tahap terakhir**. Draft tidak memegang nomor resmi. | `PersetujuanController.php:520-535`, `ArsitaService.php:104-252` |
| 5 | **Fitur QR Code & Enkripsi** | Asumsi ada verifikasi QR code dan hash keabsahan naskah | **TIDAK ADA**. Sistem murni menggunakan tanda tangan gambar transparan PNG via pustaka GD PHP (`SignatureService.php`). | `composer.json`, `SignatureService.php:1-109` |
| 6 | **Penyimpanan Berkas** | Asumsi memakai disk private Laravel Storage (`storage/app/`) | Berkas lampiran, surat masuk, tanda tangan, dan paraf disimpan langsung ke direktori publik: `public/uploads/...` menggunakan `$file->move()`. | `SuratMasukController:150`, `SuratKeluarController:132`, `DisposisiController:633` |
| 7 | **Constraint Unik Nomor** | Asumsi kolom nomor surat memiliki index UNIQUE di DB | Kolom `nomor_surat` di tabel `nomor_surat` **tidak memiliki unique constraint** di skema database; keunikan dicegah via transaksi aplikasi. | `2026_10_15_102019_create_arsita_tables.php:151` |

---

## 3. Hal-Hal yang Dinyatakan "TIDAK PASTI"

1. **Sinkronisasi Counter Nomor jika Terjadi Kegagalan Eksternal**:
   Meskipun menggunakan `lockForUpdate()`, penentuan nomor terakhir mengambil `MAX(nomor_surat)` dikombinasikan dengan counter `format_nomor.nomor_terakhir`. Jika terdapat intervensi reset counter manual di tengah transaksi bersamaan, perilaku konsistensi nomor terakhir memerlukan pengujian beban concurrency tinggi (*TIDAK PASTI tanpa stress testing*).
2. **Keterbatasan Hak Edit Surat Masuk Terusan Pimpinan**:
   Pada `SuratMasukController.php`, setelah surat diteruskan ke pimpinan (`sudah_diteruskan_ke_pimpinan = true`), tombol edit disembunyikan di antarmuka Blade, namun route `PUT /surat-masuk/{id}` pada policy `SuratMasukPolicy.php` tidak secara eksplisit memblokir request jika flag `sudah_diteruskan_ke_pimpinan` aktif (*TIDAK PASTI apakah ini kesengajaan toleransi admin atau celah pengawasan hak akses*).
