<?php

use App\Http\Controllers\ArsipLaporanController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DisposisiController;
use App\Http\Controllers\MasterDataController;
use App\Http\Controllers\NotifikasiController;
use App\Http\Controllers\PantauUnitController;
use App\Http\Controllers\PengaturanController;
use App\Http\Controllers\PenggunaController;
use App\Http\Controllers\PersetujuanController;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\SuratKeluarController;
use App\Http\Controllers\SuratMasukController;
use Illuminate\Support\Facades\Route;

// Guest Authentication
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

Route::match(['get', 'post'], '/logout', [AuthController::class, 'logout'])->name('logout');

// Authenticated Application
Route::middleware('auth')->group(function () {

    // Dashboard
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Surat Masuk
    Route::prefix('surat-masuk')->name('surat-masuk.')->group(function () {
        Route::get('/', [SuratMasukController::class, 'index'])->name('index');
        Route::get('/create', [SuratMasukController::class, 'create'])->name('create');
        Route::post('/', [SuratMasukController::class, 'store'])->name('store');
        Route::get('/{id}', [SuratMasukController::class, 'show'])->name('show');
        Route::get('/{id}/edit', [SuratMasukController::class, 'edit'])->name('edit');
        Route::put('/{id}', [SuratMasukController::class, 'update'])->name('update');
        Route::delete('/{id}', [SuratMasukController::class, 'destroy'])->name('destroy');
        Route::post('/{id}/teruskan-pimpinan', [SuratMasukController::class, 'teruskanKePimpinan'])->name('teruskan-pimpinan');
        Route::post('/{id}/arsipkan', [SuratMasukController::class, 'arsipkan'])->name('arsipkan');
    });

    // Surat Keluar
    Route::prefix('surat-keluar')->name('surat-keluar.')->group(function () {
        Route::get('/', [SuratKeluarController::class, 'index'])->name('index');
        Route::get('/create', [SuratKeluarController::class, 'create'])->name('create');
        Route::post('/', [SuratKeluarController::class, 'store'])->name('store');
        Route::get('/{id}', [SuratKeluarController::class, 'show'])->name('show');
        Route::get('/{id}/edit', [SuratKeluarController::class, 'edit'])->name('edit');
        Route::put('/{id}', [SuratKeluarController::class, 'update'])->name('update');
        Route::delete('/{id}', [SuratKeluarController::class, 'destroy'])->name('destroy');
        Route::post('/{id}/ajukan', [SuratKeluarController::class, 'ajukan'])->name('ajukan');
        Route::delete('/{id}/lampiran/{id_lampiran}', [SuratKeluarController::class, 'hapusLampiran'])->name('lampiran.destroy');
        Route::post('/{id}/arsipkan', [SuratKeluarController::class, 'arsipkan'])->name('arsipkan');
        Route::get('/{id}/cetak', [SuratKeluarController::class, 'cetak'])->name('cetak');
    });

    // Persetujuan / ACC Surat Keluar (Hanya Pimpinan)
    Route::prefix('persetujuan')->name('persetujuan.')->middleware('role:pimpinan')->group(function () {
        Route::get('/', [PersetujuanController::class, 'index'])->name('index');
        Route::get('/{id}', [PersetujuanController::class, 'show'])->name('show');
        Route::post('/{id}/proses', [PersetujuanController::class, 'proses'])->name('proses');
    });

    // Notifikasi Sistem & Realtime
    Route::prefix('notifikasi')->name('notifikasi.')->group(function () {
        Route::get('/list', [NotifikasiController::class, 'getNotifications'])->name('list');
        Route::get('/{id}/baca', [NotifikasiController::class, 'readAndRedirect'])->name('read');
        Route::post('/tandai-semua-dibaca', [NotifikasiController::class, 'markAllAsRead'])->name('mark-all');
    });

    // Disposisi
    Route::prefix('disposisi')->name('disposisi.')->group(function () {
        Route::get('/', [DisposisiController::class, 'index'])->name('index');
        Route::get('/riwayat', [DisposisiController::class, 'riwayat'])->name('riwayat');
        Route::get('/buat/{surat_masuk_id}', [DisposisiController::class, 'create'])->name('create');
        Route::post('/', [DisposisiController::class, 'store'])->name('store');
        Route::get('/{id}', [DisposisiController::class, 'show'])->name('show');
        Route::get('/{id}/surat', [DisposisiController::class, 'lihatSurat'])->name('surat');
        Route::get('/{id}/lacak', [DisposisiController::class, 'lacak'])->name('lacak');
        Route::post('/{id}/tindak-lanjut', [DisposisiController::class, 'tindakLanjut'])->name('tindak-lanjut');
        Route::post('/{id}/arsipkan', [DisposisiController::class, 'arsipkan'])->name('arsipkan');
        Route::post('/{id}/kembalikan-arsip', [DisposisiController::class, 'kembalikanArsip'])->name('kembalikan-arsip');
    });

    // Master Data Format Nomor (Staff TU & Admin Rektorat)
    Route::prefix('master')->name('master.')->group(function () {
        Route::middleware('role:staff_tu,admin_rektorat')->group(function () {
            Route::get('/format-nomor', [MasterDataController::class, 'formatNomorIndex'])->name('format-nomor');
            Route::post('/format-nomor', [MasterDataController::class, 'formatNomorStore'])->name('format-nomor.store');
            Route::put('/format-nomor/{id}', [MasterDataController::class, 'formatNomorUpdate'])->name('format-nomor.update');
            Route::delete('/format-nomor/{id}', [MasterDataController::class, 'formatNomorDestroy'])->name('format-nomor.destroy');
        });

        Route::middleware('role:admin_rektorat')->group(function () {
            Route::get('/unit', [MasterDataController::class, 'unitIndex'])->name('unit');
            Route::post('/unit', [MasterDataController::class, 'unitStore'])->name('unit.store');
            Route::delete('/unit/{id}', [MasterDataController::class, 'unitDestroy'])->name('unit.destroy');
            Route::get('/kategori', [MasterDataController::class, 'kategoriIndex'])->name('kategori');
            Route::post('/kategori', [MasterDataController::class, 'kategoriStore'])->name('kategori.store');
            Route::delete('/kategori/{id}', [MasterDataController::class, 'kategoriDestroy'])->name('kategori.destroy');
            Route::get('/jenis', [MasterDataController::class, 'jenisIndex'])->name('jenis');
            Route::post('/jenis', [MasterDataController::class, 'jenisStore'])->name('jenis.store');
            Route::delete('/jenis/{id}', [MasterDataController::class, 'jenisDestroy'])->name('jenis.destroy');
        });
    });

    // Manajemen Pengguna (Hanya Admin Rektorat)
    Route::prefix('pengguna')->name('pengguna.')->middleware('role:admin_rektorat')->group(function () {
        Route::get('/', [PenggunaController::class, 'index'])->name('index');
        Route::post('/', [PenggunaController::class, 'store'])->name('store');
        Route::get('/{id}/edit', [PenggunaController::class, 'edit'])->name('edit');
        Route::put('/{id}', [PenggunaController::class, 'update'])->name('update');
        Route::delete('/{id}', [PenggunaController::class, 'destroy'])->name('destroy');
    });

    // Pemantauan per Unit (Hanya Admin Rektorat, Read-Only)
    Route::prefix('admin/pantau')->name('admin.pantau.')->middleware('role:admin_rektorat')->group(function () {
        Route::get('/surat-masuk', [PantauUnitController::class, 'suratMasukUnits'])->name('surat-masuk');
        Route::get('/surat-masuk/{unit}', [PantauUnitController::class, 'suratMasukDetail'])->name('surat-masuk.unit');
        Route::get('/surat-keluar', [PantauUnitController::class, 'suratKeluarUnits'])->name('surat-keluar');
        Route::get('/surat-keluar/{unit}', [PantauUnitController::class, 'suratKeluarDetail'])->name('surat-keluar.unit');
        Route::get('/disposisi', [PantauUnitController::class, 'disposisiUnits'])->name('disposisi');
        Route::get('/disposisi/{unit}', [PantauUnitController::class, 'disposisiDetail'])->name('disposisi.unit');
    });

    // Arsip (Bisa dibuka oleh seluruh staf yang terautentikasi sesuai unitnya)
    Route::get('/arsip', [ArsipLaporanController::class, 'arsip'])->name('arsip.index');
    Route::delete('/arsip/disposisi/bulk', [ArsipLaporanController::class, 'hapusArsipDisposisiBulk'])->name('arsip.disposisi.hapus-bulk');
    Route::delete('/arsip/disposisi/{id}', [ArsipLaporanController::class, 'hapusArsipDisposisi'])->name('arsip.disposisi.hapus');

    // Laporan & Rekap Ekspor (Pimpinan, Staff TU, & Administrator)
    Route::middleware('role:pimpinan,admin_rektorat,staff_tu')->group(function () {
        Route::get('/laporan', [ArsipLaporanController::class, 'laporan'])->name('laporan.index');
        Route::get('/laporan/pdf', [ArsipLaporanController::class, 'laporanPdf'])->name('laporan.pdf');
        Route::get('/laporan/excel', [ArsipLaporanController::class, 'laporanExcel'])->name('laporan.excel');
    });

    // Unit Organisasi (Hanya Admin Rektorat)
    Route::middleware('role:admin_rektorat')->group(function () {
        Route::get('/unit-organisasi', [PengaturanController::class, 'unitOrganisasiIndex'])->name('unit-organisasi.index');
        Route::get('/unit-organisasi/{id}', [PengaturanController::class, 'unitOrganisasiShow'])->name('unit-organisasi.show');
        Route::get('/unit-organisasi/{id}/edit', [PengaturanController::class, 'unitOrganisasiEdit'])->name('unit-organisasi.edit');
        Route::post('/pengaturan/unit', [PengaturanController::class, 'unitStore'])->name('pengaturan.unit.store');
        Route::put('/pengaturan/unit/{id}', [PengaturanController::class, 'unitUpdate'])->name('pengaturan.unit.update');
        Route::delete('/pengaturan/unit/{id}', [PengaturanController::class, 'unitDestroy'])->name('pengaturan.unit.destroy');
    });

    // Pengaturan Sistem (Admin Rektorat & Staff TU / Sekretaris)
    Route::prefix('pengaturan')->name('pengaturan.')->middleware('role:admin_rektorat,staff_tu')->group(function () {
        Route::get('/', [PengaturanController::class, 'index'])->name('index');
        Route::post('/format-nomor', [PengaturanController::class, 'formatNomorStore'])->name('format-nomor.store');
        Route::put('/format-nomor/{id}', [PengaturanController::class, 'formatNomorUpdate'])->name('format-nomor.update');
        Route::delete('/format-nomor/{id}', [PengaturanController::class, 'formatNomorDestroy'])->name('format-nomor.destroy');
        Route::patch('/format-nomor/{id}/setel-nomor', [PengaturanController::class, 'setelNomorTerakhir'])->name('format-nomor.setel-nomor');
        Route::put('/kop-surat', [PengaturanController::class, 'updateKopSurat'])->name('kop-surat.update');
        Route::put('/format-surat', [PengaturanController::class, 'updateFormatSurat'])->name('format-surat.update');
        Route::put('/tanggal-surat', [PengaturanController::class, 'updateTanggalSurat'])->name('tanggal-surat.update');

        // Kategori & Jenis Surat CRUD
        Route::post('/kategori', [PengaturanController::class, 'kategoriStore'])->name('kategori.store');
        Route::put('/kategori/{id}', [PengaturanController::class, 'kategoriUpdate'])->name('kategori.update');
        Route::delete('/kategori/{id}', [PengaturanController::class, 'kategoriDestroy'])->name('kategori.destroy');

        Route::post('/jenis', [PengaturanController::class, 'jenisStore'])->name('jenis.store');
        Route::put('/jenis/{id}', [PengaturanController::class, 'jenisUpdate'])->name('jenis.update');
        Route::delete('/jenis/{id}', [PengaturanController::class, 'jenisDestroy'])->name('jenis.destroy');

        // Unit Organisasi CRUD dipindahkan ke grup role:admin_rektorat di atas

        // Klasifikasi / Sifat Surat CRUD
        Route::post('/sifat', [PengaturanController::class, 'sifatStore'])->name('sifat.store');
        Route::put('/sifat/{id}', [PengaturanController::class, 'sifatUpdate'])->name('sifat.update');
        Route::delete('/sifat/{id}', [PengaturanController::class, 'sifatDestroy'])->name('sifat.destroy');

        // Paraf Berjenjang Pengaturan CRUD
        Route::post('/paraf-berjenjang/toggle', [PengaturanController::class, 'parafBerjenjangToggle'])->name('paraf-berjenjang.toggle');
        Route::post('/paraf-berjenjang/rantai', [PengaturanController::class, 'rantaiParafStore'])->name('paraf-berjenjang.rantai.store');
        Route::put('/paraf-berjenjang/rantai/{id}', [PengaturanController::class, 'rantaiParafUpdate'])->name('paraf-berjenjang.rantai.update');
        Route::delete('/paraf-berjenjang/rantai/{id}', [PengaturanController::class, 'rantaiParafDestroy'])->name('paraf-berjenjang.rantai.destroy');
        Route::post('/paraf-berjenjang/pemetaan', [PengaturanController::class, 'pemetaanWrStore'])->name('paraf-berjenjang.pemetaan.store');
        Route::put('/paraf-berjenjang/pemetaan/{id}', [PengaturanController::class, 'pemetaanWrUpdate'])->name('paraf-berjenjang.pemetaan.update');
        Route::delete('/paraf-berjenjang/pemetaan/{id}', [PengaturanController::class, 'pemetaanWrDestroy'])->name('paraf-berjenjang.pemetaan.destroy');
    });

    // Profil & Tanda Tangan / Paraf Digital Pimpinan
    Route::get('/profil', [ProfilController::class, 'index'])->name('profil.index');
    Route::put('/profil', [ProfilController::class, 'updateProfil'])->name('profil.update');
    Route::post('/profil/tanda-tangan', [ProfilController::class, 'updateTandaTangan'])->name('profil.tanda-tangan.store');
    Route::delete('/profil/tanda-tangan', [ProfilController::class, 'destroyTandaTangan'])->name('profil.tanda-tangan.destroy');
    Route::post('/profil/paraf', [ProfilController::class, 'updateParaf'])->name('profil.paraf.store');
    Route::delete('/profil/paraf', [ProfilController::class, 'destroyParaf'])->name('profil.paraf.destroy');
});
