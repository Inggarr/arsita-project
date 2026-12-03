# Diagram UML ARSITA

Dokumentasi visual sistem **ARSITA** (Arsip Surat Instansi Terintegrasi Antarunit) — UIN Siber Syekh Nurjati Cirebon.

Semua diagram dibuat dari kode, skema database, dan route nyata (November 2026).  
Alat render: **@mermaid-js/mermaid-cli v12.2.0** + Chrome lokal via Puppeteer.  
Ukuran canvas: `--size 1800 -s 2 -b white` → PNG min ±1800 px lebar, latar putih.

---

## Struktur Folder

```
uml/
├── activity/        # Diagram aktivitas (swimlane)
├── arsitektur/      # Diagram arsitektur sistem
├── class/           # Diagram kelas (model & service)
├── erd/             # Entity-Relationship Diagram
├── flowchart/       # Diagram alur proses
├── sequence/        # Diagram urutan interaksi
├── state/           # Diagram state mesin
├── usecase/         # Diagram use case
├── _lama/           # Cadangan diagram lama (tidak dipakai)
├── _sumber/         # File sumber .mmd per jenis
│   ├── activity/
│   ├── arsitektur/
│   ├── class/
│   ├── erd/
│   ├── flowchart/
│   ├── sequence/
│   ├── state/
│   └── usecase/
└── README.md        # File ini
```

---

## Daftar Semua Diagram (40 file PNG)

### Use Case (4 diagram)

| No | Nama File | Deskripsi | Referensi |
|----|-----------|-----------|-----------|
| 1 | `usecase/01_usecase_gambaran_umum.png` | Gambaran umum semua aktor dan use case sistem | arsita.md §6 |
| 2 | `usecase/02_usecase_admin_rektorat.png` | Use case khusus role Admin Rektorat (9 UC) | arsita.md §6 UC-ADM |
| 3 | `usecase/03_usecase_staf_tu.png` | Use case khusus role Staf TU (11 UC) | arsita.md §6 UC-TU |
| 4 | `usecase/04_usecase_pimpinan.png` | Use case khusus role Pimpinan (9 UC) | arsita.md §6 UC-PIM |

### Flowchart (15 diagram)

| No | Nama File | Deskripsi | Referensi |
|----|-----------|-----------|-----------|
| 5 | `flowchart/01_flowchart_login_akses.png` | Alur login, autentikasi, dan kontrol akses per role | arsita.md §7.1 |
| 6 | `flowchart/02_flowchart_surat_masuk.png` | Alur registrasi (termasuk pilih pimpinan Fakultas/Rektorat), distribusi, dan disposisi surat masuk | arsita.md §7.2 |
| 7 | `flowchart/03_flowchart_sk_prodi.png` | Alur surat keluar unit Prodi (1 tahap ACC) | arsita.md §7.3 |
| 8 | `flowchart/04_flowchart_sk_fakultas.png` | Alur surat keluar unit Fakultas (paraf berjenjang + ACC) | arsita.md §7.3 |
| 9 | `flowchart/05_flowchart_sk_rektorat.png` | Alur surat keluar unit Rektorat (multi paraf + ACC) | arsita.md §7.3 |
| 10 | `flowchart/06_flowchart_penolakan_revisi.png` | Alur penolakan dan revisi surat keluar | arsita.md §7.3 |
| 11 | `flowchart/07_flowchart_penomoran_otomatis.png` | Alur penomoran otomatis per unit/jenis/tahun | arsita.md §7.4 |
| 12 | `flowchart/08_flowchart_tanggal_surat.png` | Logika penetapan tanggal surat (saat disetujui) | arsita.md §7.4 |
| 13 | `flowchart/09_flowchart_disposisi.png` | Alur buat, terima, dan selesaikan disposisi | arsita.md §7.5 |
| 14 | `flowchart/10_flowchart_tembusan.png` | Logika validasi dan pengiriman tembusan per unit | arsita.md §7.6 |
| 15 | `flowchart/11_flowchart_notifikasi.png` | Alur notifikasi in-app dan lonceng per event | arsita.md §7.7 |
| 16 | `flowchart/12_flowchart_manajemen_pengguna.png` | Alur CRUD pengguna dan penugasan jabatan | arsita.md §5.1 |
| 17 | `flowchart/13_flowchart_unit_organisasi.png` | Alur manajemen unit organisasi (Rektorat/Fak/Prodi) | arsita.md §5.1 |
| 18 | `flowchart/14_flowchart_laporan_ekspor.png` | Alur ekspor laporan PDF/Excel per role | arsita.md §5.6 |
| 19 | `flowchart/15_flowchart_pusat_arsip.png` | Alur penelusuran dan arsip surat lintas unit | arsita.md §5.5 |

### Activity (4 diagram)

| No | Nama File | Deskripsi | Referensi |
|----|-----------|-----------|-----------|
| 20 | `activity/01_activity_surat_masuk.png` | Diagram aktivitas surat masuk (swimlane multi-aktor) | arsita.md §7.2 |
| 21 | `activity/02_activity_surat_keluar_fakultas.png` | Diagram aktivitas surat keluar Fakultas (paraf + ACC) | arsita.md §7.3 |
| 22 | `activity/03_activity_surat_keluar_rektorat.png` | Diagram aktivitas surat keluar Rektorat (multi paraf) | arsita.md §7.3 |
| 23 | `activity/04_activity_disposisi.png` | Diagram aktivitas disposisi (swimlane Pimpinan–Staf) | arsita.md §7.5 |

### State (4 diagram)

| No | Nama File | Deskripsi | Referensi |
|----|-----------|-----------|-----------|
| 24 | `state/01_state_surat_masuk.png` | Mesin status surat masuk (draft→arsip) | arsita.md §8 |
| 25 | `state/02_state_surat_keluar.png` | Mesin status surat keluar (draft→selesai) | arsita.md §8 |
| 26 | `state/03_state_acc_surat_keluar.png` | Mesin status persetujuan ACC surat keluar | arsita.md §7.3 |
| 27 | `state/04_state_disposisi.png` | Mesin status disposisi (pending→selesai) | arsita.md §7.5 |

### Sequence (5 diagram)

| No | Nama File | Deskripsi | Referensi |
|----|-----------|-----------|-----------|
| 28 | `sequence/01_sequence_login.png` | Urutan login: browser→controller→Auth→session | arsita.md §9 |
| 29 | `sequence/02_sequence_sk_fakultas_wadek.png` | Urutan surat keluar Fakultas oleh Wakil Dekan | arsita.md §7.3 |
| 30 | `sequence/03_sequence_sk_rektorat_paraf.png` | Urutan surat keluar Rektorat dengan paraf berjenjang | arsita.md §7.3 |
| 31 | `sequence/04_sequence_surat_masuk_notifikasi.png` | Urutan surat masuk + trigger notifikasi | arsita.md §7.2 |
| 32 | `sequence/05_sequence_cetak_ekspor.png` | Urutan cetak PDF dan ekspor Excel | arsita.md §5.6 |

### ERD (5 diagram)

| No | Nama File | Deskripsi | Referensi |
|----|-----------|-----------|-----------|
| 33 | `erd/01_erd_lengkap.png` | ERD lengkap semua tabel inti (28 tabel, termasuk `surat_masuk_penerima`) | arsita.md §8 |
| 34 | `erd/02_erd_pengguna_unit.png` | ERD klaster pengguna, jabatan, unit organisasi | arsita.md §8.2 |
| 35 | `erd/03_erd_surat_masuk_disposisi.png` | ERD klaster surat masuk dan disposisi | arsita.md §8.2 |
| 36 | `erd/04_erd_surat_keluar_acc_lampiran.png` | ERD klaster surat keluar, ACC, lampiran | arsita.md §8.2 |
| 37 | `erd/05_erd_pengaturan_notifikasi.png` | ERD klaster pengaturan sistem dan notifikasi | arsita.md §8.2 |

### Class (1 diagram)

| No | Nama File | Deskripsi | Referensi |
|----|-----------|-----------|-----------|
| 38 | `class/01_class_model_service.png` | Diagram kelas model Eloquent & service utama | arsita.md §5 |

### Arsitektur (2 diagram)

| No | Nama File | Deskripsi | Referensi |
|----|-----------|-----------|-----------|
| 39 | `arsitektur/01_arsitektur_mvc.png` | Arsitektur MVC Laravel (request→middleware→controller→view) | arsita.md §3 |
| 40 | `arsitektur/02_arsitektur_lingkungan.png` | Arsitektur lingkungan deployment (server, DB, storage) | arsita.md §3 |

---

## Cakupan 29 Use Case

Tabel ini memetakan setiap use case ke diagram yang menggambarkannya.

| Kode | Nama Use Case | Role | Diagram Utama | Diagram Pendukung |
|------|---------------|------|---------------|-------------------|
| UC-ADM-01 | Kelola Pengguna | Admin Rektorat | usecase/02 | flowchart/12 |
| UC-ADM-02 | Kelola Unit Organisasi | Admin Rektorat | usecase/02 | flowchart/13 |
| UC-ADM-03 | Kelola Jenis Surat | Admin Rektorat | usecase/02 | — |
| UC-ADM-04 | Kelola Pengaturan Sistem | Admin Rektorat | usecase/02 | — |
| UC-ADM-05 | Kelola Nomor Surat | Admin Rektorat | usecase/02 | flowchart/07 |
| UC-ADM-06 | Pantau Semua Surat | Admin Rektorat | usecase/02 | flowchart/15 |
| UC-ADM-07 | Ekspor Laporan | Admin Rektorat | usecase/02 | flowchart/14, sequence/05 |
| UC-ADM-08 | Kelola Jabatan | Admin Rektorat | usecase/02 | flowchart/12 |
| UC-ADM-09 | Lihat Dashboard Admin | Admin Rektorat | usecase/02 | — |
| UC-TU-01 | Registrasi Surat Masuk | Staf TU | usecase/03 | flowchart/02, activity/01, sequence/04 |
| UC-TU-02 | Distribusi/Disposisi Surat Masuk | Staf TU | usecase/03 | flowchart/09, activity/04 |
| UC-TU-03 | Buat Surat Keluar Draft | Staf TU | usecase/03 | flowchart/03-05 |
| UC-TU-04 | Ajukan Surat Keluar | Staf TU | usecase/03 | flowchart/03-05, activity/02-03 |
| UC-TU-05 | Revisi Surat Keluar | Staf TU | usecase/03 | flowchart/06 |
| UC-TU-06 | Tambah Lampiran | Staf TU | usecase/03 | erd/04 |
| UC-TU-07 | Kirim Tembusan | Staf TU | usecase/03 | flowchart/10 |
| UC-TU-08 | Cetak Surat Keluar | Staf TU | usecase/03 | sequence/05 |
| UC-TU-09 | Lihat Dashboard TU | Staf TU | usecase/03 | — |
| UC-TU-10 | Penelusuran Arsip | Staf TU | usecase/03 | flowchart/15 |
| UC-TU-11 | Ekspor Laporan Unit | Staf TU | usecase/03 | flowchart/14, sequence/05 |
| UC-PIM-01 | Lihat Surat Masuk | Pimpinan | usecase/04 | flowchart/02, state/01 |
| UC-PIM-02 | Buat Disposisi | Pimpinan | usecase/04 | flowchart/09, activity/04, state/04 |
| UC-PIM-03 | ACC Surat Keluar | Pimpinan | usecase/04 | flowchart/03-05, state/03, sequence/02-03 |
| UC-PIM-04 | Tolak/Minta Revisi | Pimpinan | usecase/04 | flowchart/06, state/02 |
| UC-PIM-05 | Paraf Berjenjang | Pimpinan | usecase/04 | flowchart/05, sequence/03, activity/03 |
| UC-PIM-06 | Lihat Surat Keluar Unit | Pimpinan | usecase/04 | flowchart/03-05, state/02 |
| UC-PIM-07 | Lihat Tembusan Masuk | Pimpinan | usecase/04 | flowchart/10, erd/04 |
| UC-PIM-08 | Lihat Dashboard Pimpinan | Pimpinan | usecase/04 | — |
| UC-PIM-09 | Ekspor Laporan Pimpinan | Pimpinan | usecase/04 | flowchart/14, sequence/05 |

---

## Cakupan Modul vs Diagram

| Modul | Flowchart | Activity | State | Sequence | ERD | Use Case |
|-------|-----------|----------|-------|----------|-----|----------|
| Autentikasi & Akses | FC-01 | — | — | SQ-01 | — | UC-ADM-09 |
| Surat Masuk | FC-02 | ACT-01 | ST-01 | SQ-04 | ERD-03 | UC-TU-01-02, UC-PIM-01 |
| Surat Keluar Prodi | FC-03 | — | ST-02, ST-03 | — | ERD-04 | UC-TU-03-08 |
| Surat Keluar Fakultas | FC-04 | ACT-02 | ST-02, ST-03 | SQ-02 | ERD-04 | UC-TU-03-08, UC-PIM-03-05 |
| Surat Keluar Rektorat | FC-05 | ACT-03 | ST-02, ST-03 | SQ-03 | ERD-04 | UC-TU-03-08, UC-PIM-03-05 |
| Penolakan & Revisi | FC-06 | — | ST-02 | — | — | UC-PIM-04 |
| Penomoran Otomatis | FC-07 | — | — | — | — | UC-ADM-05 |
| Tanggal Surat | FC-08 | — | — | — | — | — |
| Disposisi | FC-09 | ACT-04 | ST-04 | — | ERD-03 | UC-TU-02, UC-PIM-02 |
| Tembusan | FC-10 | — | — | — | ERD-04 | UC-TU-07, UC-PIM-07 |
| Notifikasi | FC-11 | — | — | SQ-04 | ERD-05 | — |
| Manajemen Pengguna | FC-12 | — | — | — | ERD-02 | UC-ADM-01, UC-ADM-08 |
| Unit Organisasi | FC-13 | — | — | — | ERD-02 | UC-ADM-02 |
| Laporan & Ekspor | FC-14 | — | — | SQ-05 | — | UC-ADM-07, UC-TU-11, UC-PIM-09 |
| Pusat Arsip | FC-15 | — | — | — | — | UC-ADM-06, UC-TU-10 |
| Pengaturan Sistem | — | — | — | — | ERD-05 | UC-ADM-03-04 |

---

## Catatan Teknis

- **Relasi logis vs deklaratif:** Mermaid `erDiagram` tidak mendukung pembedaan gaya garis untuk relasi logis (non-FK) vs deklaratif (FK nyata di DB). Semua relasi di ERD digambarkan sebagai relasi logis sesuai arsita.md §8.2b.
- **Tabel framework dikecualikan dari ERD:** `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `migrations` tidak digambarkan karena bukan domain bisnis.
- **File sumber:** File `.mmd` ada di `_sumber/<jenis>/` — edit di sana lalu render ulang dengan perintah di bawah.
- **Render ulang satu diagram:**
  ```powershell
  & "C:\Users\Hype G12\AppData\Local\npm-cache\_npx\668c188756b835f3\node_modules\.bin\mmdc.cmd" `
    -p "scratch\puppeteer-config.json" `
    -i "uml\_sumber\<jenis>\<nama>.mmd" `
    -o "uml\<jenis>\<nama>.png" `
    --size 1800 -s 2 -b white
  ```

---

*Dibuat ulang: 30 November 2026*
