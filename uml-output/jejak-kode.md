# Matriks Ketertelusuran Kode Sumber (Code Traceability Matrix)

Dokumentasi pemetaan setiap elemen diagram (Aktor, Use Case, Langkah Proses Flowchart, Aktivitas, Entitas ERD, dan Status State Machine) ke file kode sumber dan nomor baris acuan riil dalam proyek ARSITA.

---

## 1. Use Case Diagram (`use-case.puml` & `use-case.md`)

| Kode Elemen | Nama Elemen / Aksi | Sumber File Acuan | Nomor Baris |
|---|---|---|---|
| **Aktor** | `admin_rektorat`, `admin_unit`, `staff_tu`, `pimpinan` | `database/seeders/DatabaseSeeder.php`<br>`app/Models/Role.php`<br>`app/Models/User.php` | Baris 17–22<br>Baris 1–30<br>Baris 52–78 |
| **UC-01** | Autentikasi Login & Logout | `routes/web.php`<br>`app/Http/Controllers/AuthController.php` | Baris 18–23<br>Baris 15–50 |
| **UC-02** | Kelola Profil & Kata Sandi | `routes/web.php`<br>`app/Http/Controllers/ProfilController.php` | Baris 170–171<br>Baris 14–46 |
| **UC-03** | Unggah Paraf & TTD Digital | `routes/web.php`<br>`app/Http/Controllers/ProfilController.php`<br>`app/Services/SignatureService.php` | Baris 172–175<br>Baris 48–120<br>Baris 1–109 |
| **UC-04** | Catat Surat Masuk Eksternal | `routes/web.php`<br>`app/Http/Controllers/SuratMasukController.php` | Baris 35<br>Baris 117–175 |
| **UC-05** | Terima Surat Masuk Otomatis Internal | `app/Http/Controllers/PersetujuanController.php`<br>`app/Http/Controllers/DisposisiController.php` | Baris 294, 546<br>Baris 300–340 |
| **UC-06** | Teruskan Surat Masuk ke Pimpinan | `routes/web.php`<br>`app/Http/Controllers/SuratMasukController.php` | Baris 40<br>Baris 360–395 |
| **UC-07** | Lihat & Tandai Status Baca Surat | `routes/web.php`<br>`app/Http/Controllers/SuratMasukController.php` | Baris 36<br>Baris 180–240 |
| **UC-08** | Arsipkan Surat Masuk | `routes/web.php`<br>`app/Http/Controllers/SuratMasukController.php` | Baris 41<br>Baris 400–420 |
| **UC-09** | Buat Draft Surat Keluar & Lampiran | `routes/web.php`<br>`app/Http/Controllers/SuratKeluarController.php` | Baris 48<br>Baris 97–150 |
| **UC-10** | Edit / Perbaiki Draft Surat Keluar | `routes/web.php`<br>`app/Http/Controllers/SuratKeluarController.php` | Baris 51<br>Baris 440–520 |
| **UC-11** | Ajukan Persetujuan Naskah Dinas | `routes/web.php`<br>`app/Http/Controllers/SuratKeluarController.php` | Baris 53<br>Baris 581–663 |
| **UC-12** | Cetak Naskah Dinas (Tempel / Basah) | `routes/web.php`<br>`app/Http/Controllers/SuratKeluarController.php`<br>`resources/views/surat_keluar/cetak.blade.php` | Baris 56<br>Baris 665–678<br>Baris 8–57 |
| **UC-13** | Arsipkan Surat Keluar | `routes/web.php`<br>`app/Http/Controllers/SuratKeluarController.php` | Baris 55<br>Baris 727–744 |
| **UC-14** | Periksa Draft Permohonan ACC | `routes/web.php`<br>`app/Http/Controllers/PersetujuanController.php` | Baris 62<br>Baris 45–80 |
| **UC-15** | Berikan Catatan Penolakan / Revisi | `routes/web.php`<br>`app/Http/Controllers/PersetujuanController.php` | Baris 63<br>Baris 180–220 |
| **UC-16** | Bubuhkan Paraf Berjenjang | `routes/web.php`<br>`app/Http/Controllers/PersetujuanController.php` | Baris 63<br>Baris 240–270 |
| **UC-17** | Bubuhkan TTD Digital & Terbitkan Nomor | `app/Http/Controllers/PersetujuanController.php`<br>`app/Services/ArsitaService.php` | Baris 280–360, 520–560<br>Baris 104–252 |
| **UC-18** | Terbitkan Lembar Disposisi | `routes/web.php`<br>`app/Http/Controllers/DisposisiController.php` | Baris 78<br>Baris 233–410 |
| **UC-19** | Ajukan Disposisi ke Atas (Prodi -> Fak) | `app/Services/ArsitaService.php`<br>`app/Http/Controllers/DisposisiController.php` | Baris 630–650<br>Baris 240–280 |
| **UC-20** | Laporkan Bukti & Catatan Tindak Lanjut | `routes/web.php`<br>`app/Http/Controllers/DisposisiController.php` | Baris 82<br>Baris 598–728 |
| **UC-21** | Lacak Alur & Riwayat Pohon Disposisi | `routes/web.php`<br>`app/Http/Controllers/DisposisiController.php` | Baris 81<br>Baris 841–980 |
| **UC-22** | Arsipkan & Kembalikan Arsip Disposisi | `routes/web.php`<br>`app/Http/Controllers/DisposisiController.php` | Baris 83–84<br>Baris 733–836 |
| **UC-23** | Kelola Pengguna & Penetapan Pejabat | `routes/web.php`<br>`app/Http/Controllers/PenggunaController.php` | Baris 110–116<br>Baris 13–176 |
| **UC-24** | Atur Format Penomoran Surat | `routes/web.php`<br>`app/Http/Controllers/PengaturanController.php` | Baris 133–136<br>Baris 86–180 |
| **UC-25** | Atur Rantai Paraf Berjenjang & WR | `routes/web.php`<br>`app/Http/Controllers/PengaturanController.php` | Baris 160–167<br>Baris 600–800 |
| **UC-26** | Kelola Master Unit, Kategori, Jenis & Sifat | `routes/web.php`<br>`app/Http/Controllers/PengaturanController.php`<br>`app/Http/Controllers/MasterDataController.php` | Baris 140–158<br>Baris 380–600<br>Baris 1–180 |
| **UC-27** | Atur Kop Surat & Format Dokumen | `routes/web.php`<br>`app/Http/Controllers/PengaturanController.php` | Baris 137–138<br>Baris 290–380 |
| **UC-28** | Pantau Statistik Dashboard | `routes/web.php`<br>`app/Http/Controllers/DashboardController.php` | Baris 29<br>Baris 19–75 |
| **UC-29** | Unduh Laporan Rekapitulasi | `routes/web.php`<br>`app/Http/Controllers/ArsipLaporanController.php` | Baris 124–128<br>Baris 40–120 |
| **UC-30** | Terima & Pantau Notifikasi Polling | `resources/views/layouts/app.blade.php`<br>`app/Http/Controllers/NotifikasiController.php` | Baris 491<br>Baris 15–60 |

---

## 2. Flowchart Diagram (`flowchart-*.mmd`)

### A. Surat Keluar Unit Non-Rektorat (`flowchart-sk-non-rektorat.mmd`)
- `FKN-01` s.d. `FKN-03`: `app/Http/Controllers/SuratKeluarController.php:97-150` (penyusunan naskah draft).
- `FKN-04` s.d. `FKN-07`: `app/Http/Controllers/SuratKeluarController.php:581-590` (pengecekan flag `sudah_direvisi`).
- `FKN-08` s.d. `FKN-09`: `app/Services/ArsitaService.php:445-470` dan `SuratKeluarController.php:633-642` (pembuatan 1 record ACC).
- `FKN-10` s.d. `FKN-13`: `app/Http/Controllers/PersetujuanController.php:180-220` (penolakan pimpinan dan catatan revisi).
- `FKN-14` s.d. `FKN-16`: `app/Http/Controllers/PersetujuanController.php:280-360, 520-560` dan `app/Services/ArsitaService.php:104-252` (eksekusi TTD digital dan penomoran otomatis).
- `FKN-17` s.d. `FKN-21`: `app/Http/Controllers/PersetujuanController.php:294, 546` dan `SuratKeluarController.php:665-678` (distribusi internal dan pencetakan).

### B. Surat Keluar Rektorat (`flowchart-sk-rektorat.mmd`)
- `FKR-01` s.d. `FKR-03`: `app/Http/Controllers/SuratKeluarController.php:97-150, 581-585`.
- `FKR-04` s.d. `FKR-05`: `app/Services/ArsitaService.php:325-440` (pembentukan rencana tahapan paraf berjenjang).
- `FKR-06` s.d. `FKR-09`: `app/Http/Controllers/PersetujuanController.php:240-270` (pemeriksaan dan pembubuhan paraf Kabiro AUAK).
- `FKR-10` s.d. `FKR-13`: `app/Services/ArsitaService.php:375-380` dan `PersetujuanController.php:240-270` (pengecekan redundansi penandatangan WR dan paraf WR Bidang).
- `FKR-14` s.d. `FKR-16`: `app/Http/Controllers/PersetujuanController.php:280-360` (pemeriksaan dan tanda tangan digital Rektor).
- `FKR-17` s.d. `FKR-22`: `app/Services/ArsitaService.php:104-252` dan `resources/views/surat_keluar/cetak.blade.php:8-57` (penomoran otomatis dan cetak dengan blok paraf ganda).

### C. Surat Masuk (`flowchart-sm.mmd`)
- `FSM-01` s.d. `FSM-05`: `app/Http/Controllers/SuratMasukController.php:117-175` (pencatatan manual naskah eksternal).
- `FSM-06` s.d. `FSM-09`: `app/Http/Controllers/PersetujuanController.php:294, 546` dan `app/Http/Controllers/DisposisiController.php:300-340` (pembuatan naskah masuk internal otomatis).
- `FSM-10` s.d. `FSM-12`: `app/Http/Controllers/SuratMasukController.php:180-240` dan migrasi `surat_masuk_baca` (pencatatan status baca).
- `FSM-13` s.d. `FSM-16`: `app/Http/Controllers/SuratMasukController.php:360-395` (fitur teruskan ke pimpinan unit).
- `FSM-17` s.d. `FSM-21`: `resources/views/surat_masuk/show.blade.php:125-140` dan `SuratMasukPolicy.php:65-75` (pengecekan flag `is_tembusan` dan pengarsipan).

### D. Disposisi (`flowchart-disposisi.mmd`)
- `FDP-01` s.d. `FDP-04`: `app/Services/ArsitaService.php:574-680` (validasi hierarki target: eskalasi prodi ke fakultas vs top-down).
- `FDP-05` s.d. `FDP-07`: `app/Http/Controllers/DisposisiController.php:233-410` (perekaman lembar disposisi dan cabang multi-tujuan).
- `FDP-08` s.d. `FDP-11`: `app/Http/Controllers/DisposisiController.php:300-340` (otomatisasi surat masuk di unit tujuan).
- `FDP-12` s.d. `FDP-17`: `app/Http/Controllers/DisposisiController.php:598-728` (laporan tindak lanjut dan penuntasan tugas).
- `FDP-18` s.d. `FDP-20`: `app/Http/Controllers/DisposisiController.php:700-725` (cascade status selesai ke seluruh rantai disposisi induk).
- `FDP-21` s.d. `FDP-23`: `app/Http/Controllers/DisposisiController.php:841-980, 733-803` (timeline tracking dan pengarsipan disposisi selesai).

### E. Penomoran Otomatis (`flowchart-penomoran.mmd`)
- `FPN-01` s.d. `FPN-03`: `app/Http/Controllers/PersetujuanController.php:520-560`.
- `FPN-04` s.d. `FPN-08`: `app/Services/ArsitaService.php:110-140` (pencarian template format kustom vs default).
- `FPN-09` s.d. `FPN-10`: `app/Services/ArsitaService.php:145-170` (pesimistik lock baris database dan kalkulasi counter).
- `FPN-11` s.d. `FPN-12`: `app/Services/ArsitaService.php:175-230` (substitusi token variabel penomoran).
- `FPN-13` s.d. `FPN-16`: `app/Services/ArsitaService.php:235-252` (insert tabel `nomor_surat` dan commit transaksi).

---

## 3. Activity Diagram (`activity-*.puml`)
Setiap action code pada Activity Diagram memetakan interaksi antar-swimlane sebagai berikut:
- **`AKN-01` s.d. `AKN-25`**: `SuratKeluarController.php:97-150, 581-663`, `PersetujuanController.php:85-360, 520-560`, `ArsitaService.php:104-252`.
- **`AKR-01` s.d. `AKR-23`**: `SuratKeluarController.php:581-663`, `ArsitaService.php:270-440`, `PersetujuanController.php:85-360`, `cetak.blade.php:8-57`.
- **`ASM-01` s.d. `ASM-17`**: `SuratMasukController.php:117-175, 180-240, 360-395, 400-420`, `PersetujuanController.php:294`, `DisposisiController.php:300-340`.
- **`ADP-01` s.d. `ADP-19`**: `DisposisiController.php:125-410, 598-728, 733-836, 841-980`, `ArsitaService.php:574-680`.
- **`APN-01` s.d. `APN-15`**: `PersetujuanController.php:520-560`, `ArsitaService.php:104-252`.

---

## 4. Entity Relationship Diagram & Tabel Basis Data

| Nama Tabel | File Migrasi Pembuat & Pengubah | Nomor Baris Definisi Utama |
|---|---|---|
| `roles` | `database/migrations/2026_10_15_102019_create_arsita_tables.php` | Baris 14–22 |
| `units` | `database/migrations/2026_10_15_102019_create_arsita_tables.php`<br>`2026_10_28_030710_update_level_column_in_units_table.php` | Baris 25–38<br>Baris 12–15 |
| `users` | `0001_01_01_000000_create_users_table.php`<br>`2026_10_15_102019_create_arsita_tables.php`<br>`2026_11_02_060109_add_kode_columns_and_relationship.php`<br>`2026_11_04_052446_add_tanda_tangan_to_users_table.php`<br>`2026_11_09_070152_add_paraf_to_users_table.php` | Baris 13–24<br>Baris 40–55<br>Baris 29–35<br>Baris 14–19<br>Baris 12–17 |
| `kategori_surat` | `2026_10_15_102019_create_arsita_tables.php`<br>`2026_11_02_060109_add_kode_columns_and_relationship.php` | Baris 57–66<br>Baris 15–20 |
| `jenis_surat` | `2026_10_15_102019_create_arsita_tables.php`<br>`2026_11_02_060109_add_kode_columns_and_relationship.php` | Baris 68–78<br>Baris 22–27 |
| `format_nomor` | `2026_10_15_102019_create_arsita_tables.php` | Baris 80–97 |
| `surat_masuk` | `2026_10_15_102019_create_arsita_tables.php`<br>`2026_10_27_053718_add_tracking_penerimaan_to_surat_keluar_and_masuk.php`<br>`2026_11_05_073932_add_sudah_diteruskan_to_surat_masuk.php`<br>`2026_11_05_083413_add_diteruskan_ke_user_id_to_surat_masuk.php`<br>`2026_11_06_110910_add_tembusan_to_surat_masuk_table.php` | Baris 99–122<br>Baris 27–36<br>Baris 11–18<br>Baris 11–16<br>Baris 14–18 |
| `surat_keluar` | `2026_10_15_102019_create_arsita_tables.php`<br>`2026_10_21_045051_add_tujuan_unit_id_to_surat_keluar_table.php`<br>`2026_10_23_104321_add_status_revisi_fields_to_surat_keluar_table.php`<br>`2026_10_27_053718_add_tracking_penerimaan_to_surat_keluar_and_masuk.php`<br>`2026_11_03_034953_create_sifat_surats_table.php`<br>`2026_11_07_031257_add_tembusan_unit_ids_to_disposisi_and_surat_keluar.php`<br>`2026_11_07_073355_create_paraf_berjenjang_tables.php`<br>`2026_11_09_072725_add_tembusan_jabatan_ids_to_surat_keluar_table.php`<br>`2026_11_09_073653_add_multi_tujuan_unit_ids_to_surat_keluar_table.php` | Baris 124–137<br>Baris 14–18<br>Baris 14–18<br>Baris 14–26<br>Baris 75–83<br>Baris 14–17<br>Baris 38–44<br>Baris 14–18<br>Baris 14–19 |
| `acc_surat_keluar` | `2026_10_15_102019_create_arsita_tables.php`<br>`2026_11_07_073355_create_paraf_berjenjang_tables.php` | Baris 139–147<br>Baris 45–53 |
| `nomor_surat` | `2026_10_15_102019_create_arsita_tables.php` | Baris 149–163 |
| `disposisi` | `2026_10_15_102019_create_arsita_tables.php`<br>`2026_11_07_031257_add_tembusan_unit_ids_to_disposisi_and_surat_keluar.php` | Baris 165–178<br>Baris 18–21 |
| `disposisi_tujuan` | `2026_10_15_102019_create_arsita_tables.php` | Baris 180–192 |
| `tindak_lanjut` | `2026_10_15_102019_create_arsita_tables.php` | Baris 194–203 |
| `notifikasi` | `2026_10_23_090702_create_notifikasi_table.php` | Baris 14–29 |
| `pengaturan_surat` | `2026_10_24_000001_create_pengaturan_surat_table.php`<br>`2026_11_06_090930_add_id_unit_to_pengaturan_surat_table.php` | Baris 12–19<br>Baris 14–19 |
| `sifat_surat` | `2026_11_03_034953_create_sifat_surats_table.php` | Baris 14–26 |
| `arsip_disposisi` | `2026_11_06_074205_create_arsip_disposisi_table.php` | Baris 16–33 |
| `pengaturan_rantai_paraf` | `2026_11_07_073355_create_paraf_berjenjang_tables.php` | Baris 14–25 |
| `pemetaan_bidang_wr` | `2026_11_07_073355_create_paraf_berjenjang_tables.php` | Baris 27–36 |
| `surat_masuk_baca` | `2026_11_09_071358_create_surat_masuk_baca_table.php` | Baris 14–24 |
| `lampiran_surat_keluar` | `2026_11_09_111012_create_lampiran_surat_keluar_table.php` | Baris 14–28 |

---

## 5. State Machine Diagram (`state-*.mmd`)

### A. Status Surat Keluar (`state-surat-keluar.mmd`)
- State `draft`: `app/Models/SuratKeluar.php:230`, `SuratKeluarController.php:120`.
- Transition `draft -> menunggu_acc`: `app/Http/Controllers/SuratKeluarController.php:645`.
- Transition `menunggu_acc -> revisi`: `app/Http/Controllers/PersetujuanController.php:190-200`.
- Transition `revisi -> menunggu_acc`: `app/Http/Controllers/SuratKeluarController.php:586-590, 645`.
- Transition `menunggu_acc -> disetujui`: `app/Http/Controllers/PersetujuanController.php:554`.
- Transition `menunggu_acc -> terkirim`: `app/Http/Controllers/PersetujuanController.php:294, 357, 546`.
- Transition `disetujui / terkirim -> diarsipkan`: `app/Http/Controllers/SuratKeluarController.php:736`.

### B. Status Disposisi (`state-disposisi.mmd`)
- State `belum_diproses`: `2026_10_15_102019_create_arsita_tables.php:187`, `DisposisiController.php:275`.
- Transition `belum_diproses -> diproses`: `app/Http/Controllers/DisposisiController.php:625-630`.
- Transition `diproses -> selesai`: `app/Http/Controllers/DisposisiController.php:660-680`.
- Transition `selesai -> diarsipkan`: `app/Http/Controllers/DisposisiController.php:748-765`.
- Transition `diarsipkan -> selesai` (kembalikan): `app/Http/Controllers/DisposisiController.php:808-836`.
