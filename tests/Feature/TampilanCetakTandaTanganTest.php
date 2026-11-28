<?php

namespace Tests\Feature;

use App\Models\AccSuratKeluar;
use App\Models\JenisSurat;
use App\Models\KategoriSurat;
use App\Models\SuratKeluar;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\KodeJabatanAndUnitsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class TampilanCetakTandaTanganTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->seed(KodeJabatanAndUnitsSeeder::class);

        $uploadDir = public_path('uploads/tanda_tangan');
        if (! File::isDirectory($uploadDir)) {
            File::makeDirectory($uploadDir, 0755, true);
        }
        $dummyTtd = 'test_ttd_cetak.png';
        File::put($uploadDir.'/'.$dummyTtd, 'dummy_png_content');
        User::where('id_role', 4)->update(['tanda_tangan' => $dummyTtd]);
    }

    /**
     * Uji bahwa tampilan cetak surat memuat variabel CSS ukuran tanda tangan dan wadah yang proporsional.
     */
    public function test_halaman_cetak_memuat_variabel_css_ukuran_tanda_tangan(): void
    {
        $tu = User::where('id_role', 3)->first();
        $pimpinan = User::where('id_role', 4)->where('id_unit', $tu->id_unit)->first();
        $jenis = JenisSurat::first();
        $kategori = KategoriSurat::first();

        $surat = SuratKeluar::create([
            'id_unit' => $tu->id_unit,
            'jenis_surat_id' => $jenis->id_jenis_surat,
            'kategori_id' => $kategori->id_kategori,
            'sifat' => 'biasa',
            'tujuan' => 'Yth. Rektor',
            'perihal' => 'Uji Ukuran Tanda Tangan Cetak',
            'isi_surat' => 'Isi surat naskah dinas resmi...',
            'tanggal_draft' => now()->toDateString(),
            'status_surat' => 'disetujui',
            'dibuat_oleh' => $tu->id_user,
        ]);

        AccSuratKeluar::create([
            'id_surat_keluar' => $surat->id_surat_keluar,
            'tahap_ke' => 1,
            'nama_tahap' => 'Tanda Tangan Pimpinan',
            'tipe_tahap' => 'tanda_tangan',
            'user_id_tujuan' => $pimpinan->id_user,
            'status' => 'disetujui',
            'disetujui_oleh' => $pimpinan->id_user,
            'tanggal' => now(),
        ]);

        $response = $this->actingAs($tu)->get(route('surat-keluar.cetak', $surat->id_surat_keluar));
        $response->assertStatus(200);

        // Memastikan variabel CSS tanda tangan terdefinisi di cetak.blade.php
        $response->assertSee('--ttd-ruang', false);
        $response->assertSee('--ttd-max-h', false);
        $response->assertSee('--ttd-max-w', false);
        $response->assertSee('object-fit: contain', false);
        $response->assertSee('page-break-inside: avoid', false);
    }

    /**
     * Mode Tempel (default):
     * Gambar tanda tangan muncul, radio tempel tersedia, body tidak memakai class mode-basah.
     */
    public function test_cetak_mode_tempel_default_menampilkan_gambar_ttd(): void
    {
        $tu = User::where('id_role', 3)->first();
        $pimpinan = User::where('id_role', 4)->where('id_unit', $tu->id_unit)->first();
        $jenis = JenisSurat::first();
        $kategori = KategoriSurat::first();

        $surat = SuratKeluar::create([
            'id_unit' => $tu->id_unit,
            'jenis_surat_id' => $jenis->id_jenis_surat,
            'kategori_id' => $kategori->id_kategori,
            'sifat' => 'biasa',
            'tujuan' => 'Yth. Dekan',
            'perihal' => 'Uji Mode Tempel',
            'isi_surat' => 'Isi surat naskah dinas resmi...',
            'tanggal_draft' => now()->toDateString(),
            'status_surat' => 'disetujui',
            'dibuat_oleh' => $tu->id_user,
        ]);

        AccSuratKeluar::create([
            'id_surat_keluar' => $surat->id_surat_keluar,
            'tahap_ke' => 1,
            'nama_tahap' => 'Tanda Tangan Pimpinan',
            'tipe_tahap' => 'tanda_tangan',
            'user_id_tujuan' => $pimpinan->id_user,
            'status' => 'disetujui',
            'disetujui_oleh' => $pimpinan->id_user,
            'tanggal' => now(),
        ]);

        $response = $this->actingAs($tu)->get(route('surat-keluar.cetak', [
            'id' => $surat->id_surat_keluar,
            'ttd' => 'tempel',
        ]));

        $response->assertStatus(200);
        $response->assertSee('class="ttd-img"', false);
        $response->assertSee($pimpinan->tanda_tangan, false);
        $response->assertSee('radio-tempel', false);
        $response->assertSee('radio-basah', false);
    }

    /**
     * Mode Basah:
     * Script/aturan CSS menyembunyikan gambar tanda tangan via visibility: hidden (body.mode-basah .ttd-img),
     * namun ruang ttd-ruang, teks jabatan, dan nama pimpinan tetap utuh dan tidak berubah posisi.
     */
    public function test_cetak_mode_basah_menyediakan_ruang_dan_tetap_menampilkan_jabatan_serta_nama(): void
    {
        $tu = User::where('id_role', 3)->first();
        $pimpinan = User::where('id_role', 4)->where('id_unit', $tu->id_unit)->first();
        $jenis = JenisSurat::first();
        $kategori = KategoriSurat::first();

        $surat = SuratKeluar::create([
            'id_unit' => $tu->id_unit,
            'jenis_surat_id' => $jenis->id_jenis_surat,
            'kategori_id' => $kategori->id_kategori,
            'sifat' => 'biasa',
            'tujuan' => 'Yth. Dekan',
            'perihal' => 'Uji Mode Basah',
            'isi_surat' => 'Isi surat dinas resmi...',
            'tanggal_draft' => now()->toDateString(),
            'status_surat' => 'disetujui',
            'dibuat_oleh' => $tu->id_user,
        ]);

        AccSuratKeluar::create([
            'id_surat_keluar' => $surat->id_surat_keluar,
            'tahap_ke' => 1,
            'nama_tahap' => 'Tanda Tangan Pimpinan',
            'tipe_tahap' => 'tanda_tangan',
            'user_id_tujuan' => $pimpinan->id_user,
            'status' => 'disetujui',
            'disetujui_oleh' => $pimpinan->id_user,
            'tanggal' => now(),
        ]);

        $response = $this->actingAs($tu)->get(route('surat-keluar.cetak', [
            'id' => $surat->id_surat_keluar,
            'ttd' => 'basah',
        ]));

        $response->assertStatus(200);

        // Aturan CSS mode basah ada
        $response->assertSee('body.mode-basah .ttd-img { visibility: hidden; }', false);

        // Jabatan dan nama tetap tercetak
        $response->assertSee('class="ttd-jabatan"', false);
        $response->assertSee('class="ttd-nama"', false);
        $response->assertSee($pimpinan->nama ?? $pimpinan->name, false);

        // Data database surat tidak mengalami perubahan apa pun
        $suratFresh = $surat->fresh();
        $this->assertEquals('disetujui', $suratFresh->status_surat);
    }

    /**
     * Surat yang belum di-ACC ditolak oleh backend (403) saat diakses untuk cetak/unduh PDF.
     */
    public function test_surat_belum_acc_ditolak_backend_saat_mencoba_cetak(): void
    {
        $tu = User::where('id_role', 3)->first();
        $jenis = JenisSurat::first();
        $kategori = KategoriSurat::first();

        $daftarStatusBelumAcc = ['draft', 'menunggu_acc', 'revisi'];

        foreach ($daftarStatusBelumAcc as $status) {
            $surat = SuratKeluar::create([
                'id_unit' => $tu->id_unit,
                'jenis_surat_id' => $jenis->id_jenis_surat,
                'kategori_id' => $kategori->id_kategori,
                'sifat' => 'biasa',
                'tujuan' => 'Yth. Dekan',
                'perihal' => 'Draft Belum ACC: '.$status,
                'isi_surat' => 'Isi draft...',
                'tanggal_draft' => now()->toDateString(),
                'status_surat' => $status,
                'dibuat_oleh' => $tu->id_user,
            ]);

            $response = $this->actingAs($tu)->get(route('surat-keluar.cetak', $surat->id_surat_keluar));
            $response->assertStatus(403);
            $response->assertSee('Surat belum disetujui, hanya surat yang sudah ditandatangani yang dapat dicetak.');
        }
    }

    /**
     * Admin Rektorat pun tidak boleh membypass syarat status ACC untuk mencetak surat.
     */
    public function test_admin_rektorat_tidak_bisa_mencetak_surat_yang_belum_acc(): void
    {
        $adminRektorat = User::where('id_role', 1)->first();
        $jenis = JenisSurat::first();
        $kategori = KategoriSurat::first();

        $suratDraft = SuratKeluar::create([
            'id_unit' => 1,
            'jenis_surat_id' => $jenis->id_jenis_surat,
            'kategori_id' => $kategori->id_kategori,
            'sifat' => 'biasa',
            'tujuan' => 'Yth. Pihak Luar',
            'perihal' => 'Draft Rektorat Belum ACC',
            'isi_surat' => 'Isi draft naskah dinas...',
            'tanggal_draft' => now()->toDateString(),
            'status_surat' => 'draft',
            'dibuat_oleh' => $adminRektorat->id_user,
        ]);

        $response = $this->actingAs($adminRektorat)->get(route('surat-keluar.cetak', $suratDraft->id_surat_keluar));
        $response->assertStatus(403);
    }

    /**
     * Pada halaman detail dan index, tombol cetak dinonaktifkan untuk surat yang belum di-ACC.
     */
    public function test_frontend_tombol_cetak_dinonaktifkan_jika_belum_acc(): void
    {
        $tu = User::where('id_role', 3)->first();
        $jenis = JenisSurat::first();
        $kategori = KategoriSurat::first();

        $suratDraft = SuratKeluar::create([
            'id_unit' => $tu->id_unit,
            'jenis_surat_id' => $jenis->id_jenis_surat,
            'kategori_id' => $kategori->id_kategori,
            'sifat' => 'biasa',
            'tujuan' => 'Yth. Dekan',
            'perihal' => 'Draft Belum ACC UI Test',
            'isi_surat' => 'Isi draft...',
            'tanggal_draft' => now()->toDateString(),
            'status_surat' => 'draft',
            'dibuat_oleh' => $tu->id_user,
        ]);

        // Cek halaman detail
        $resShow = $this->actingAs($tu)->get(route('surat-keluar.show', $suratDraft->id_surat_keluar));
        $resShow->assertStatus(200);
        $resShow->assertSee('Dapat dicetak setelah disetujui (ACC)');
        $resShow->assertSee('Cetak Dokumen / PDF (Menunggu ACC)');
        $resShow->assertDontSee('bukaModalCetakTtd(');

        // Cek halaman index
        $resIndex = $this->actingAs($tu)->get(route('surat-keluar.index'));
        $resIndex->assertStatus(200);
        $resIndex->assertSee('title="Dapat dicetak setelah disetujui (ACC)"', false);
    }

    /**
     * Hak akses: user tanpa hak akses tidak dapat mencetak surat.
     */
    public function test_user_tanpa_hak_akses_tidak_dapat_mencetak(): void
    {
        // Cari unit yang berbeda
        $unitA = Unit::first();
        $unitB = Unit::where('id_unit', '!=', $unitA->id_unit)->first();

        $tuUnitA = User::where('id_role', 3)->where('id_unit', $unitA->id_unit)->first();
        $tuUnitB = User::where('id_role', 3)->where('id_unit', $unitB->id_unit)->first();

        $jenis = JenisSurat::first();
        $kategori = KategoriSurat::first();

        $suratUnitA = SuratKeluar::create([
            'id_unit' => $unitA->id_unit,
            'jenis_surat_id' => $jenis->id_jenis_surat,
            'kategori_id' => $kategori->id_kategori,
            'sifat' => 'biasa',
            'tujuan' => 'Tujuan Unit A',
            'perihal' => 'Surat Rahasia Unit A',
            'isi_surat' => 'Isi surat...',
            'tanggal_draft' => now()->toDateString(),
            'status_surat' => 'disetujui',
            'dibuat_oleh' => $tuUnitA->id_user,
        ]);

        // User dari unit B tidak boleh bisa melihat/mencetak surat milik unit A
        $response = $this->actingAs($tuUnitB)->get(route('surat-keluar.cetak', $suratUnitA->id_surat_keluar));
        $this->assertTrue(in_array($response->status(), [403, 404]));
    }
}
