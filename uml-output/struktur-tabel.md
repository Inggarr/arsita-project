# Kamus Data & Struktur Tabel Basis Data ARSITA

Dokumentasi detail seluruh tabel buatan proyek ARSITA berdasarkan file migrasi (`database/migrations/`).  
Total tabel kustom proyek: **20 tabel** (atau **21 tabel** jika menghitung tabel `users` yang telah dimodifikasi secara luas).

---

## 1. Tabel `roles`
*Menyimpan daftar peran otorisasi pengguna dalam sistem.*  
*Migrasi: `2026_10_15_102019_create_arsita_tables.php`*

| Nama Kolom | Tipe Data | PK/FK | Nullable | Default | Keterangan |
|---|---|---|---|---|---|
| `id_role` | `int` (unsigned) | **PK** | No | Auto Increment | ID unik role |
| `nama_role` | `varchar(30)` | - | No | - | Nama role unik (`admin_rektorat`, `admin_unit`, `staff_tu`, `pimpinan`) |
| `deskripsi` | `varchar(255)` | - | Yes | `NULL` | Deskripsi wewenang role |
| `created_at` | `timestamp` | - | Yes | `NULL` | Waktu pembuatan data |
| `updated_at` | `timestamp` | - | Yes | `NULL` | Waktu pembaruan data |

---

## 2. Tabel `units`
*Menyimpan struktur organisasi hierarkis universitas (rektorat, fakultas, prodi, dll).*  
*Migrasi: `2026_10_15_102019`, `2026_10_28_030710`, `2026_10_28_030746`*

| Nama Kolom | Tipe Data | PK/FK | Nullable | Default | Keterangan |
|---|---|---|---|---|---|
| `id_unit` | `int` (unsigned) | **PK** | No | Auto Increment | ID unik unit kerja |
| `nama_unit` | `varchar(100)` | - | No | - | Nama lengkap unit dinas kampus |
| `kode_unit` | `varchar(50)` | - | No | - | Kode unit unik untuk token nomor dinas (misal: `Un.04/FITK`) |
| `level` | `enum` | - | No | - | Tingkatan: `rektorat`, `fakultas`, `prodi`, `lembaga`, `upt`, `pusat` |
| `parent_id` | `int` (unsigned) | **FK** | Yes | `NULL` | Mengacu ke `units(id_unit)` untuk relasi atasan (misal prodi ke fakultas) |
| `status` | `enum` | - | No | `aktif` | Status operasional: `aktif`, `nonaktif` |
| `created_at` | `timestamp` | - | Yes | `NULL` | Waktu pembuatan |
| `updated_at` | `timestamp` | - | Yes | `NULL` | Waktu pembaruan |

---

## 3. Tabel `users` (Dimodifikasi)
*Menyimpan akun pengguna, jabatan struktural, tanda tangan digital, dan paraf.*  
*Migrasi: `0001_01_01_000000`, `2026_10_15_102019`, `2026_11_02_060109`, `2026_11_04_052446`, `2026_11_09_070152`*

| Nama Kolom | Tipe Data | PK/FK | Nullable | Default | Keterangan |
|---|---|---|---|---|---|
| `id_user` | `int` (unsigned) | **PK** | No | Auto Increment | ID unik pengguna |
| `nama` | `varchar(100)` | - | No | - | Nama lengkap beserta gelar akademik |
| `kode_jabatan` | `varchar(50)` | - | Yes | `NULL` | Kode singkatan jabatan (contoh: `R`, `WR1`, `D.FITK`, `KABIRO_AUAK`) |
| `tanda_tangan` | `varchar(255)` | - | Yes | `NULL` | Nama file gambar TTD transparan di `public/uploads/tanda_tangan/` |
| `paraf` | `varchar(255)` | - | Yes | `NULL` | Nama file gambar paraf transparan di `public/uploads/paraf/` |
| `username` | `varchar(50)` | - | No | - | Username login unik |
| `email` | `varchar(100)` | - | Yes | `NULL` | Alamat email resmi pengguna |
| `password` | `varchar(255)` | - | No | - | Hash sandi Bcrypt |
| `id_unit` | `int` (unsigned) | **FK** | Yes | `NULL` | Mengacu ke `units(id_unit)` |
| `id_role` | `int` (unsigned) | **FK** | No | - | Mengacu ke `roles(id_role)` |
| `status` | `enum` | - | No | `aktif` | Status akun: `aktif`, `nonaktif` |
| `created_at` | `timestamp` | - | Yes | `NULL` | Waktu pembuatan |
| `updated_at` | `timestamp` | - | Yes | `NULL` | Waktu pembaruan |

---

## 4. Tabel `kategori_surat`
*Menyimpan kode pokok klasifikasi kearsipan (misal: PP.00.9).*  
*Migrasi: `2026_10_15_102019`, `2026_11_02_060109`*

| Nama Kolom | Tipe Data | PK/FK | Nullable | Default | Keterangan |
|---|---|---|---|---|---|
| `id_kategori` | `bigint` (unsigned) | **PK** | No | Auto Increment | ID kategori surat |
| `nama_kategori` | `varchar(100)` | - | No | - | Nama perihal kategori (contoh: Pendidikan dan Pengajaran) |
| `kode_kategori` | `varchar(30)` | - | Yes | `NULL` | Kode klasifikasi arsip (token `{kode_arsip}`, misal: `PP.00.9`) |
| `deskripsi` | `text` | - | Yes | `NULL` | Uraian penjelasan kategori |
| `created_at` | `timestamp` | - | Yes | `NULL` | Waktu pembuatan |
| `updated_at` | `timestamp` | - | Yes | `NULL` | Waktu pembaruan |

---

## 5. Tabel `jenis_surat`
*Menyimpan jenis naskah dinas (Surat Tugas, Undangan, Keputusan, dll).*  
*Migrasi: `2026_10_15_102019`, `2026_11_02_060109`*

| Nama Kolom | Tipe Data | PK/FK | Nullable | Default | Keterangan |
|---|---|---|---|---|---|
| `id_jenis_surat`| `bigint` (unsigned) | **PK** | No | Auto Increment | ID jenis surat |
| `kategori_id` | `int` (unsigned) | **FK** | Yes | `NULL` | Mengacu ke `kategori_surat(id_kategori)` |
| `nama_jenis` | `varchar(100)` | - | No | - | Nama jenis naskah (contoh: Surat Undangan) |
| `kode_jenis` | `varchar(20)` | - | No | - | Kode token jenis (token `{kode_jenis}`, misal: `Und`, `B`, `SK`) |
| `template_format`| `text` | - | Yes | `NULL` | Template default penomoran jika ada |
| `created_at` | `timestamp` | - | Yes | `NULL` | Waktu pembuatan |
| `updated_at` | `timestamp` | - | Yes | `NULL` | Waktu pembaruan |

---

## 6. Tabel `format_nomor`
*Menyimpan template token penomoran dinas otomatis per unit dan per jenis surat.*  
*Migrasi: `2026_10_15_102019`*

| Nama Kolom | Tipe Data | PK/FK | Nullable | Default | Keterangan |
|---|---|---|---|---|---|
| `id_format` | `bigint` (unsigned) | **PK** | No | Auto Increment | ID format nomor |
| `id_unit` | `bigint` (unsigned) | **FK** | No | - | Mengacu ke `units(id_unit)` |
| `id_jenis_surat`| `bigint` (unsigned) | **FK** | No | - | Mengacu ke `jenis_surat(id_jenis_surat)` |
| `kategori_id` | `bigint` (unsigned) | **FK** | Yes | `NULL` | Mengacu ke `kategori_surat(id_kategori)` |
| `format_nomor` | `varchar(100)` | - | No | - | Template pola token (contoh: `{nomor4}/Un.04/{kode_unit}/...`) |
| `nomor_terakhir`| `int` | - | No | `0` | Angka dasar nomor urut terakhir yang diterbitkan |
| `created_at` | `timestamp` | - | Yes | `NULL` | Waktu pembuatan |
| `updated_at` | `timestamp` | - | Yes | `NULL` | Waktu pembaruan |

---

## 7. Tabel `surat_masuk`
*Menyimpan naskah dinas masuk (baik pencatatan manual eksternal maupun penerimaan otomatis internal).*  
*Migrasi: `2026_10_15_102019`, `2026_10_27_053718`, `2026_11_05_073932`, `2026_11_05_083413`, `2026_11_06_110910`*

| Nama Kolom | Tipe Data | PK/FK | Nullable | Default | Keterangan |
|---|---|---|---|---|---|
| `id_surat_masuk`| `bigint` (unsigned) | **PK** | No | Auto Increment | ID surat masuk |
| `nomor_surat` | `varchar(100)` | - | No | - | Nomor naskah surat asli |
| `pengirim` | `varchar(150)` | - | No | - | Instansi / pejabat pengirim surat |
| `tanggal_surat`| `date` | - | No | - | Tanggal yang tertera pada naskah |
| `tanggal_terima`| `date` | - | No | - | Tanggal fisik naskah diterima TU |
| `perihal` | `varchar(255)` | - | No | - | Perihal pokok surat |
| `isi_ringkas` | `text` | - | Yes | `NULL` | Abstrak / ringkasan isi surat |
| `sifat` | `varchar(50)` | - | No | `biasa` | Sifat klasifikasi keamanan surat |
| `file_surat` | `varchar(255)` | - | Yes | `NULL` | Nama file scan PDF di `public/uploads/surat_masuk/` |
| `status_arsip` | `tinyint(1)` | - | No | `0` | Flag arsip (true jika sudah diarsipkan) |
| `dibaca_pada` | `timestamp` | - | Yes | `NULL` | Waktu pertama naskah dibaca |
| `dibaca_oleh` | `int` (unsigned) | **FK** | Yes | `NULL` | Mengacu ke `users(id_user)` |
| `asal_disposisi_id`| `bigint` (unsigned) | **FK** | Yes | `NULL` | Mengacu ke `disposisi_tujuan` jika surat masuk hasil disposisi |
| `sudah_diteruskan_ke_pimpinan`| `tinyint(1)`| - | No | `0` | Flag apakah TU sudah meneruskan surat ke pimpinan |
| `diteruskan_oleh`| `int` (unsigned) | **FK** | Yes | `NULL` | ID staf TU yang meneruskan ke pimpinan |
| `diteruskan_ke_user_id`| `int` (unsigned) | **FK**| Yes | `NULL` | ID spesifik pimpinan tujuan penerusan |
| `diteruskan_pada`| `timestamp` | - | Yes | `NULL` | Timestamp saat naskah diteruskan ke pimpinan |
| `is_tembusan` | `tinyint(1)` | - | No | `0` | Flag apakah surat berstatus tembusan (read-only) |
| `surat_keluar_id`| `int` (unsigned) | **FK** | Yes | `NULL` | Mengacu ke `surat_keluar` jika hasil distribusi internal |
| `id_unit` | `bigint` (unsigned) | **FK** | No | - | Unit pemilik inbox surat masuk |
| `kategori_id` | `bigint` (unsigned) | **FK** | Yes | `NULL` | Mengacu ke `kategori_surat(id_kategori)` |
| `dicatat_oleh` | `int` (unsigned) | **FK** | Yes | `NULL` | Staf TU yang menginput naskah |
| `created_at` | `timestamp` | - | Yes | `NULL` | Waktu pembuatan |
| `updated_at` | `timestamp` | - | Yes | `NULL` | Waktu pembaruan |

---

## 8. Tabel `surat_keluar`
*Menyimpan draft, proses persetujuan, dan naskah dinas keluar yang diterbitkan.*  
*Migrasi: `2026_10_15_102019`, `2026_10_21_045051`, `2026_10_23_104321`, `2026_10_27_053718`, `2026_11_02_060109`, `2026_11_03_034953`, `2026_11_07_031257`, `2026_11_07_073355`, `2026_11_09_072725`, `2026_11_09_073653`*

| Nama Kolom | Tipe Data | PK/FK | Nullable | Default | Keterangan |
|---|---|---|---|---|---|
| `id_surat_keluar`| `bigint` (unsigned)| **PK** | No | Auto Increment | ID unik surat keluar |
| `perihal` | `varchar(255)` | - | No | - | Pokok hal surat keluar |
| `isi_ringkas` | `text` | - | Yes | `NULL` | Isi batang tubuh naskah dinas |
| `tanggal_surat`| `date` | - | No | - | Tanggal permohonan / naskah |
| `sifat` | `varchar(50)` | - | No | `biasa` | Klasifikasi: `biasa`, `terbatas`, `rahasia`, `sangat_rahasia` |
| `tujuan_unit_id`| `int` (unsigned) | **FK** | Yes | `NULL` | Unit penerima internal utama |
| `multi_tujuan_unit_ids`| `text` (JSON)| - | Yes | `NULL` | Array JSON ID unit internal tujuan majemuk |
| `parent_surat_keluar_id`| `int` (unsigned)| - | Yes | `NULL` | Relasi naskah induk jika ada split distribusi |
| `tujuan_eksternal`| `varchar(255)`| - | Yes | `NULL` | Nama instansi/pihak luar kampus |
| `tembusan` | `text` | - | Yes | `NULL` | Teks tembusan manual lama |
| `tembusan_unit_ids`| `text` (JSON) | - | Yes | `NULL` | Array JSON ID unit tembusan internal |
| `tembusan_jabatan_ids`| `text` (JSON)| - | Yes | `NULL` | Array JSON ID pejabat atasan tembusan |
| `file_surat` | `varchar(255)` | - | Yes | `NULL` | Berkas naskah utama di `public/uploads/surat_keluar/` |
| `status_surat` | `enum` | - | No | `draft` | Status: `draft`, `menunggu_acc`, `disetujui`, `revisi`, `terkirim`, `diarsipkan` |
| `status_penerimaan`| `varchar(30)` | - | Yes | `NULL` | Tracking penerimaan di unit target |
| `diterima_pada`| `timestamp` | - | Yes | `NULL` | Waktu diterima unit tujuan |
| `diterima_oleh`| `int` (unsigned) | **FK** | Yes | `NULL` | User penerima di unit target |
| `sudah_direvisi`| `tinyint(1)` | - | No | `0` | Flag validasi staf telah mengedit perbaikan |
| `catatan_revisi_terakhir`| `text` | - | Yes | `NULL` | Catatan koreksi terakhir dari pimpinan pemeriksa |
| `revisi_ke` | `int` | - | No | `0` | Counter siklus revisi yang telah dilalui |
| `id_unit` | `bigint` (unsigned) | **FK** | No | - | Unit asal penerbit naskah dinas |
| `kategori_id` | `bigint` (unsigned) | **FK** | Yes | `NULL` | Mengacu ke `kategori_surat` |
| `id_jenis_surat`| `bigint` (unsigned)| **FK** | No | - | Mengacu ke `jenis_surat` |
| `dibuat_oleh` | `int` (unsigned) | **FK** | No | - | User pembuat draft (Staf TU / Admin) |
| `penandatangan_user_id`| `int` (unsigned)| **FK**| Yes | `NULL` | Pejabat penandatangan akhir (Rektor/WR/Dekan) |
| `wakil_rektor_user_id`| `int` (unsigned)| **FK**| Yes | `NULL` | Pejabat WR bidang yang memaraf |
| `paraf_koordinasi_ids`| `text` (JSON) | - | Yes | `NULL` | Array JSON ID pemaraf koordinasi tambahan |
| `created_at` | `timestamp` | - | Yes | `NULL` | Waktu pembuatan |
| `updated_at` | `timestamp` | - | Yes | `NULL` | Waktu pembaruan |

---

## 9. Tabel `acc_surat_keluar`
*Menyimpan log persetujuan naskah dinas per tahap (paraf koordinasi atau tanda tangan final).*  
*Migrasi: `2026_10_15_102019`, `2026_11_07_073355`*

| Nama Kolom | Tipe Data | PK/FK | Nullable | Default | Keterangan |
|---|---|---|---|---|---|
| `id_acc` | `bigint` (unsigned) | **PK** | No | Auto Increment | ID persetujuan |
| `id_surat_keluar`| `bigint` (unsigned)| **FK** | No | - | Mengacu ke `surat_keluar(id_surat_keluar)` |
| `tahap_ke` | `int` | - | No | `1` | Nomor urut tahapan (1, 2, 3, dst.) |
| `disetujui_oleh`| `int` (unsigned) | **FK** | Yes | `NULL` | ID pimpinan yang mengeksekusi ACC |
| `user_id_tujuan`| `int` (unsigned) | **FK** | Yes | `NULL` | ID spesifik pejabat yang ditugaskan memaraf |
| `nama_tahap` | `varchar(100)` | - | Yes | `NULL` | Nama tahapan (contoh: Paraf Kabiro AUAK) |
| `tipe_tahap` | `varchar(50)` | - | Yes | `NULL` | Tipe: `paraf`, `paraf_koordinasi`, `tanda_tangan` |
| `is_paralel` | `tinyint` | - | No | `0` | Flag tahapan paralel (1) atau sekuensial (0) |
| `grup_tahap` | `int` | - | Yes | `NULL` | ID grup tahap untuk paraf paralel |
| `revisi_ke` | `int` | - | No | `0` | Siklus revisi saat record ini dibuat |
| `status` | `enum` | - | No | `menunggu` | Status: `menunggu`, `disetujui`, `ditolak` |
| `catatan` | `text` | - | Yes | `NULL` | Catatan koreksi jika ditolak |
| `tanggal_acc` | `timestamp` | - | Yes | `NULL` | Waktu persetujuan dieksekusi |
| `created_at` | `timestamp` | - | Yes | `NULL` | Waktu pembuatan |
| `updated_at` | `timestamp` | - | Yes | `NULL` | Waktu pembaruan |

---

## 10. Tabel `nomor_surat`
*Menyimpan nomor dinas resmi yang telah diterbitkan pada saat ACC final.*  
*Migrasi: `2026_10_15_102019`*

| Nama Kolom | Tipe Data | PK/FK | Nullable | Default | Keterangan |
|---|---|---|---|---|---|
| `id_nomor` | `bigint` (unsigned) | **PK** | No | Auto Increment | ID nomor surat |
| `id_surat_keluar`| `bigint` (unsigned)| **FK** | No | - | Mengacu ke `surat_keluar(id_surat_keluar)` (Cascade delete) |
| `nomor_surat` | `varchar(100)` | - | No | - | Teks nomor dinas resmi utuh |
| `tanggal_nomor`| `date` | - | Yes | `NULL` | Tanggal penerbitan nomor |
| `tahun` | `int` | - | Yes | `NULL` | Tahun penerbitan nomor |
| `id_unit` | `bigint` (unsigned) | **FK** | Yes | `NULL` | Mengacu ke `units(id_unit)` |
| `id_jenis_surat`| `bigint` (unsigned)| **FK** | Yes | `NULL` | Mengacu ke `jenis_surat(id_jenis_surat)` |
| `kategori_id` | `bigint` (unsigned) | **FK** | Yes | `NULL` | Mengacu ke `kategori_surat(id_kategori)` |
| `created_at` | `timestamp` | - | Yes | `NULL` | Waktu pembuatan |
| `updated_at` | `timestamp` | - | Yes | `NULL` | Waktu pembaruan |

---

## 11. Tabel `lampiran_surat_keluar`
*Menyimpan berkas lampiran tambahan pada surat keluar.*  
*Migrasi: `2026_11_09_111012_create_lampiran_surat_keluar_table.php`*

| Nama Kolom | Tipe Data | PK/FK | Nullable | Default | Keterangan |
|---|---|---|---|---|---|
| `id_lampiran` | `bigint` (unsigned) | **PK** | No | Auto Increment | ID lampiran |
| `id_surat_keluar`| `int` (unsigned) | **FK** | No | - | Mengacu ke `surat_keluar(id_surat_keluar)` |
| `nama_file` | `varchar(255)` | - | No | - | Nama unik file tersimpan di server |
| `nama_asli` | `varchar(255)` | - | No | - | Nama asli file saat diunggah |
| `mime_type` | `varchar(100)` | - | Yes | `NULL` | Tipe MIME berkas (misal `application/pdf`) |
| `ukuran_file` | `bigint` (unsigned) | - | No | `0` | Ukuran berkas dalam satuan bytes |
| `created_at` | `timestamp` | - | No | `current_timestamp` | Waktu pengunggahan |

---

## 12. Tabel `disposisi`
*Menyimpan lembar instruksi disposisi pokok yang dibuat oleh pimpinan.*  
*Migrasi: `2026_10_15_102019`, `2026_11_07_031257`*

| Nama Kolom | Tipe Data | PK/FK | Nullable | Default | Keterangan |
|---|---|---|---|---|---|
| `id_disposisi` | `bigint` (unsigned) | **PK** | No | Auto Increment | ID disposisi |
| `id_surat_masuk`| `bigint` (unsigned)| **FK** | No | - | Mengacu ke `surat_masuk(id_surat_masuk)` |
| `dari_user_id` | `bigint` (unsigned) | **FK** | Yes | `NULL` | Mengacu ke `users(id_user)` pimpinan pengirim |
| `instruksi` | `text` | - | Yes | `NULL` | Teks instruksi arahan |
| `sifat` | `varchar(20)` | - | No | `biasa` | Sifat penanganan (`biasa`, `segera`, `rahasia`) |
| `tenggat_waktu`| `date` | - | Yes | `NULL` | Batas akhir pelaksanaan disposisi |
| `catatan` | `text` | - | Yes | `NULL` | Catatan tambahan |
| `tembusan_unit_ids`| `text` (JSON) | - | Yes | `NULL` | Array JSON unit tembusan disposisi |
| `tanggal_kirim`| `timestamp` | - | No | `current_timestamp` | Waktu pengiriman disposisi |

---

## 13. Tabel `disposisi_tujuan`
*Menyimpan cabang tujuan lembar disposisi (baik ke unit maupun ke individu).*  
*Migrasi: `2026_10_15_102019`*

| Nama Kolom | Tipe Data | PK/FK | Nullable | Default | Keterangan |
|---|---|---|---|---|---|
| `id_disposisi_tujuan`| `bigint` (unsigned)| **PK** | No | Auto Increment | ID cabang target disposisi |
| `id_disposisi` | `bigint` (unsigned) | **FK** | No | - | Mengacu ke `disposisi(id_disposisi)` |
| `tujuan_tipe` | `varchar(20)` | - | No | - | Nilai: `individu` atau `unit` |
| `ke_user_id` | `bigint` (unsigned) | **FK** | Yes | `NULL` | Mengacu ke `users(id_user)` jika individu |
| `ke_unit_id` | `bigint` (unsigned) | **FK** | Yes | `NULL` | Mengacu ke `units(id_unit)` jika unit |
| `status` | `varchar(30)` | - | No | `belum_diproses` | Nilai: `belum_diproses`, `diproses`, `selesai` |

---

## 14. Tabel `tindak_lanjut`
*Menyimpan laporan progres pelaksanaan tugas disposisi beserta bukti berkas.*  
*Migrasi: `2026_10_15_102019`*

| Nama Kolom | Tipe Data | PK/FK | Nullable | Default | Keterangan |
|---|---|---|---|---|---|
| `id_tindak_lanjut`| `bigint` (unsigned)| **PK** | No | Auto Increment | ID tindak lanjut |
| `id_disposisi_tujuan`| `bigint` (unsigned)| **FK**| No | - | Mengacu ke `disposisi_tujuan` |
| `catatan` | `text` | - | Yes | `NULL` | Uraian laporan hasil pekerjaan |
| `lampiran` | `varchar(255)` | - | Yes | `NULL` | Berkas bukti di `public/uploads/tindak_lanjut/` |
| `tanggal_update`| `timestamp` | - | No | `current_timestamp` | Waktu pelaporan |

---

## 15. Tabel `arsip_disposisi`
*Menyimpan catatan pengarsipan disposisi per-pengguna.*  
*Migrasi: `2026_11_06_074205_create_arsip_disposisi_table.php`*

| Nama Kolom | Tipe Data | PK/FK | Nullable | Default | Keterangan |
|---|---|---|---|---|---|
| `id_arsip_disposisi`| `bigint` (unsigned)| **PK**| No | Auto Increment | ID arsip disposisi |
| `id_user` | `bigint` (unsigned) | **FK** | No | - | Pengguna yang mengarsipkan |
| `id_unit` | `bigint` (unsigned) | **FK** | Yes | `NULL` | Unit kerja pengguna |
| `id_disposisi` | `bigint` (unsigned) | **FK** | Yes | `NULL` | Untuk arsip disposisi keluar |
| `id_disposisi_tujuan`| `bigint` (unsigned)| **FK**| Yes | `NULL` | Untuk arsip disposisi masuk |
| `asal_arsip` | `varchar(30)` | - | No | - | Tipe: `disposisi_masuk` atau `disposisi_keluar` |
| `tanggal_arsip`| `timestamp` | - | No | `current_timestamp` | Waktu pengarsipan |
| `created_at` | `timestamp` | - | Yes | `NULL` | Waktu pembuatan |
| `updated_at` | `timestamp` | - | Yes | `NULL` | Waktu pembaruan |

---

## 16. Tabel `surat_masuk_baca`
*Mencatat riwayat audit trail siapa saja pengguna yang telah membuka naskah masuk.*  
*Migrasi: `2026_11_09_071358_create_surat_masuk_baca_table.php`*

| Nama Kolom | Tipe Data | PK/FK | Nullable | Default | Keterangan |
|---|---|---|---|---|---|
| `id` | `bigint` (unsigned) | **PK** | No | Auto Increment | ID log baca |
| `surat_masuk_id`| `int` (unsigned) | **FK** | No | - | Mengacu ke `surat_masuk(id_surat_masuk)` |
| `user_id` | `int` (unsigned) | **FK** | No | - | Mengacu ke `users(id_user)` |
| `dibaca_pada` | `timestamp` | - | No | `current_timestamp` | Waktu pembacaan |

---

## 17. Tabel `sifat_surat`
*Menyimpan referensi klasifikasi keamanan surat dinas (Biasa, Terbatas, Rahasia, Sangat Rahasia).*  
*Migrasi: `2026_11_03_034953_create_sifat_surats_table.php`*

| Nama Kolom | Tipe Data | PK/FK | Nullable | Default | Keterangan |
|---|---|---|---|---|---|
| `id_sifat` | `int` (unsigned) | **PK** | No | Auto Increment | ID sifat surat |
| `kode_sifat` | `varchar(10)` | - | No | - | Kode unik (`B`, `T`, `R`, `SR`) |
| `nama_sifat` | `varchar(50)` | - | No | - | Nama sifat (Biasa, Terbatas, Rahasia, Sangat Rahasia) |
| `warna_tinta` | `varchar(30)` | - | No | `hitam` | Standar warna cetak: `hitam` atau `merah` |
| `badge_bg` | `varchar(20)` | - | No | `#f1f5f9` | Kode warna latar badge UI |
| `badge_text` | `varchar(20)` | - | No | `#475569` | Kode warna teks badge UI |
| `keterangan` | `varchar(255)` | - | Yes | `NULL` | Keterangan penggunaan |
| `aktif` | `tinyint(1)` | - | No | `1` | Status aktif/nonaktif |
| `created_at` | `timestamp` | - | Yes | `NULL` | Waktu pembuatan |
| `updated_at` | `timestamp` | - | Yes | `NULL` | Waktu pembaruan |

---

## 18. Tabel `pengaturan_surat`
*Menyimpan key-value konfigurasi kop surat dan format naskah per unit.*  
*Migrasi: `2026_10_24_000001`, `2026_11_06_090930`*

| Nama Kolom | Tipe Data | PK/FK | Nullable | Default | Keterangan |
|---|---|---|---|---|---|
| `id` | `bigint` (unsigned) | **PK** | No | Auto Increment | ID pengaturan |
| `id_unit` | `int` (unsigned) | **FK** | Yes | `NULL` | Mengacu ke `units(id_unit)`. Unik bersama key |
| `key` | `varchar(100)` | - | No | - | Kunci konfigurasi (misal `kop_nama_instansi`) |
| `value` | `text` | - | Yes | `NULL` | Nilai isi konfigurasi |
| `group` | `varchar(50)` | - | No | `umum` | Kelompok: `kop_surat`, `format_surat`, `umum` |
| `created_at` | `timestamp` | - | Yes | `NULL` | Waktu pembuatan |
| `updated_at` | `timestamp` | - | Yes | `NULL` | Waktu pembaruan |

---

## 19. Tabel `pengaturan_rantai_paraf`
*Menyimpan urutan dan peran tahapan paraf berjenjang di tingkat Rektorat.*  
*Migrasi: `2026_11_07_073355_create_paraf_berjenjang_tables.php`*

| Nama Kolom | Tipe Data | PK/FK | Nullable | Default | Keterangan |
|---|---|---|---|---|---|
| `id` | `bigint` (unsigned) | **PK** | No | Auto Increment | ID konfigurasi rantai |
| `id_unit` | `int` (unsigned) | **FK** | No | `1` | Mengacu ke `units(id_unit)` (Rektorat = 1) |
| `penandatangan_tipe`| `varchar(50)`| - | No | `rektor` | Tipe penandatangan (`rektor`, `wakil_rektor`) |
| `urutan` | `int` | - | No | `1` | Urutan langkah eksekusi (1, 2, 3) |
| `nama_tahap` | `varchar(100)` | - | No | - | Label tahapan (contoh: Paraf Kabiro AUAK) |
| `peran_tahap` | `varchar(50)` | - | No | - | Kode peran: `kabag`, `wakil_rektor_bidang`, `penandatangan` |
| `target_user_id`| `int` (unsigned) | **FK** | Yes | `NULL` | Spesifik user pejabat jika di-assign manual |
| `created_at` | `timestamp` | - | Yes | `NULL` | Waktu pembuatan |
| `updated_at` | `timestamp` | - | Yes | `NULL` | Waktu pembaruan |

---

## 20. Tabel `pemetaan_bidang_wr`
*Menghubungkan kategori dan jenis naskah dengan Wakil Rektor bidang terkait untuk paraf otomatis.*  
*Migrasi: `2026_11_07_073355_create_paraf_berjenjang_tables.php`*

| Nama Kolom | Tipe Data | PK/FK | Nullable | Default | Keterangan |
|---|---|---|---|---|---|
| `id` | `bigint` (unsigned) | **PK** | No | Auto Increment | ID pemetaan |
| `id_unit` | `int` (unsigned) | **FK** | No | `1` | Mengacu ke `units(id_unit)` |
| `id_jenis_surat`| `int` (unsigned) | **FK** | Yes | `NULL` | Mengacu ke `jenis_surat(id_jenis_surat)` |
| `id_kategori` | `int` (unsigned) | **FK** | Yes | `NULL` | Mengacu ke `kategori_surat(id_kategori)` |
| `user_id_wr` | `int` (unsigned) | **FK** | No | - | Mengacu ke `users(id_user)` WR bersangkutan |
| `created_at` | `timestamp` | - | Yes | `NULL` | Waktu pembuatan |
| `updated_at` | `timestamp` | - | Yes | `NULL` | Waktu pembaruan |

---

## 21. Tabel `notifikasi`
*Menyimpan pesan pemberitahuan in-app bagi pengguna sistem.*  
*Migrasi: `2026_10_23_090702_create_notifikasi_table.php`*

| Nama Kolom | Tipe Data | PK/FK | Nullable | Default | Keterangan |
|---|---|---|---|---|---|
| `id_notifikasi`| `bigint` (unsigned) | **PK** | No | Auto Increment | ID notifikasi |
| `user_id` | `int` (unsigned) | **FK** | No | - | Penerima notifikasi, mengacu ke `users(id_user)` |
| `sender_id` | `int` (unsigned) | **FK** | Yes | `NULL` | Pengirim / pemicu notifikasi |
| `judul` | `varchar(150)` | - | No | - | Judul pemberitahuan |
| `pesan` | `text` | - | No | - | Rincian pesan pemberitahuan |
| `url` | `varchar(255)` | - | Yes | `NULL` | Tautan URL tujuan saat diklik |
| `tipe` | `varchar(30)` | - | No | `info` | Kategori tipe: `info`, `revisi`, `warning`, `success` |
| `is_read` | `tinyint(1)` | - | No | `0` | Status baca (0 = belum dibaca, 1 = dibaca) |
| `created_at` | `timestamp` | - | Yes | `NULL` | Waktu pengiriman notifikasi |
| `updated_at` | `timestamp` | - | Yes | `NULL` | Waktu pembaruan |
