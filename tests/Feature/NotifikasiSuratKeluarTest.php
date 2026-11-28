<?php

namespace Tests\Feature;

use App\Models\AccSuratKeluar;
use App\Models\JenisSurat;
use App\Models\KategoriSurat;
use App\Models\SuratKeluar;
use App\Models\User;
use App\Services\ArsitaService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\KodeJabatanAndUnitsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * Test notifikasi surat keluar yang menunggu persetujuan.
 *
 * Aturan yang diuji:
 * - Pimpinan hanya mendapat notifikasi di "Persetujuan ACC" saat surat menunggu ACC.
 * - Badge "Surat Keluar" (surat_keluar) TIDAK bertambah selama surat masih menunggu ACC.
 * - Setelah surat di-ACC, badge "Persetujuan ACC" hilang (tidak ada lagi surat menunggu).
 * - Satu surat tidak boleh dihitung di dua kategori sekaligus untuk user yang sama.
 */
class NotifikasiSuratKeluarTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->seed(KodeJabatanAndUnitsSeeder::class);

        // Dummy TTD agar validasi ACC terpenuhi
        $uploadDir = public_path('uploads/tanda_tangan');
        if (! File::isDirectory($uploadDir)) {
            File::makeDirectory($uploadDir, 0755, true);
        }
        $dummyTtd = 'notif_test_ttd.png';
        File::put($uploadDir.'/'.$dummyTtd, 'dummy_png');
        User::where('id_role', 4)->update(['tanda_tangan' => $dummyTtd]);
    }

    /**
     * Saat surat menunggu ACC:
     * - counts.surat_keluar = 0 untuk pimpinan
     * - Lonceng dropdown berisi item dengan kategori 'persetujuan_acc', bukan 'surat_keluar'
     * - counts.total >= 1
     */
    public function test_surat_menunggu_acc_tidak_menyala_di_badge_surat_keluar(): void
    {
        $pimpinan = User::where('id_role', 4)->where('id_unit', '!=', null)->first();
        $this->assertNotNull($pimpinan, 'Harus ada user pimpinan di database seeder');

        // Buat acc_surat_keluar dengan status menunggu yang ditujukan ke pimpinan
        $jenis = JenisSurat::first();
        $kategori = KategoriSurat::first();

        $surat = SuratKeluar::create([
            'id_unit' => $pimpinan->id_unit,
            'jenis_surat_id' => $jenis->id_jenis_surat,
            'kategori_id' => $kategori->id_kategori,
            'sifat' => 'biasa',
            'tujuan' => 'Yth. Pihak Terkait',
            'perihal' => 'Surat Test Notifikasi',
            'isi_surat' => 'Isi surat test.',
            'tanggal_draft' => now()->toDateString(),
            'status_surat' => 'menunggu_acc',
            'dibuat_oleh' => $pimpinan->id_user,
        ]);

        AccSuratKeluar::create([
            'id_surat_keluar' => $surat->id_surat_keluar,
            'tahap_ke' => 1,
            'nama_tahap' => 'Tanda Tangan Pimpinan',
            'tipe_tahap' => 'tanda_tangan',
            'user_id_tujuan' => $pimpinan->id_user,
            'status' => 'menunggu',
            'tanggal' => now(),
        ]);

        $summary = ArsitaService::hitungNotifikasi($pimpinan);

        // Badge "Surat Keluar" harus 0 — pending ACC tidak boleh masuk sini
        $this->assertSame(0, $summary['surat_keluar'],
            'counts.surat_keluar harus 0 selama surat menunggu ACC; pending ACC bukan "Surat Keluar"'
        );

        // Total harus >= 1 (item masih muncul di lonceng dropdown)
        $this->assertGreaterThanOrEqual(1, $summary['total'],
            'Total notifikasi harus >= 1 karena ada ACC yang menunggu'
        );

        // Semua item pending ACC harus berkategori 'persetujuan_acc', bukan 'surat_keluar'
        $accItems = collect($summary['items'])->filter(
            fn ($item) => str_contains($item['url'] ?? '', 'persetujuan')
        );
        foreach ($accItems as $item) {
            $this->assertSame('persetujuan_acc', $item['kategori'],
                "Item pending ACC harus berkategori 'persetujuan_acc', bukan '{$item['kategori']}'"
            );
        }

        // Tidak boleh ada item berkategori 'surat_keluar' untuk pimpinan (pimpinan bukan staf TU)
        $skItems = collect($summary['items'])->where('kategori', 'surat_keluar');
        $this->assertCount(0, $skItems,
            'Pimpinan tidak boleh memiliki item kategori surat_keluar di notifikasi (itu hak staf TU)'
        );
    }

    /**
     * Staf TU yang mengirim surat keluar tidak mendapat notifikasi ganda.
     * Staf hanya dapat notifikasi surat_keluar jika statusnya 'revisi', bukan 'menunggu_acc'.
     */
    public function test_surat_menunggu_acc_tidak_muncul_di_notifikasi_staff_tu(): void
    {
        $staffTu = User::where('id_role', 3)->first();
        $this->assertNotNull($staffTu, 'Harus ada user staff_tu di database seeder');

        $jenis = JenisSurat::first();
        $kategori = KategoriSurat::first();

        // Buat surat dengan status menunggu_acc
        SuratKeluar::create([
            'id_unit' => $staffTu->id_unit,
            'jenis_surat_id' => $jenis->id_jenis_surat,
            'kategori_id' => $kategori->id_kategori,
            'sifat' => 'biasa',
            'tujuan' => 'Yth. Pimpinan',
            'perihal' => 'Surat Test TU menunggu ACC',
            'isi_surat' => 'Isi surat test.',
            'tanggal_draft' => now()->toDateString(),
            'status_surat' => 'menunggu_acc',
            'dibuat_oleh' => $staffTu->id_user,
        ]);

        $summary = ArsitaService::hitungNotifikasi($staffTu);

        // Staff TU tidak mendapat notifikasi surat_keluar untuk status menunggu_acc
        // (hanya untuk status 'revisi')
        $skItems = collect($summary['items'])->where('kategori', 'surat_keluar');
        foreach ($skItems as $item) {
            $this->assertStringContainsString('Revisi', $item['judul'],
                'Staf TU hanya mendapat notifikasi surat_keluar jika statusnya revisi'
            );
        }
    }

    /**
     * Setelah surat di-ACC (status disetujui), tidak ada lagi item pending ACC
     * sehingga counts.surat_keluar dan counts.total untuk pimpinan tidak terhitung ACC itu.
     */
    public function test_setelah_acc_disetujui_tidak_ada_notifikasi_menunggu(): void
    {
        $pimpinan = User::where('id_role', 4)->where('id_unit', '!=', null)->first();
        $this->assertNotNull($pimpinan);

        $jenis = JenisSurat::first();
        $kategori = KategoriSurat::first();

        $surat = SuratKeluar::create([
            'id_unit' => $pimpinan->id_unit,
            'jenis_surat_id' => $jenis->id_jenis_surat,
            'kategori_id' => $kategori->id_kategori,
            'sifat' => 'biasa',
            'tujuan' => 'Yth. Pihak Terkait',
            'perihal' => 'Surat Test Setelah ACC',
            'isi_surat' => 'Isi surat test.',
            'tanggal_draft' => now()->toDateString(),
            'status_surat' => 'disetujui', // Sudah ACC
            'dibuat_oleh' => $pimpinan->id_user,
        ]);

        // ACC record status disetujui (sudah selesai)
        AccSuratKeluar::create([
            'id_surat_keluar' => $surat->id_surat_keluar,
            'tahap_ke' => 1,
            'nama_tahap' => 'Tanda Tangan Pimpinan',
            'tipe_tahap' => 'tanda_tangan',
            'user_id_tujuan' => $pimpinan->id_user,
            'status' => 'disetujui', // Sudah disetujui
            'disetujui_oleh' => $pimpinan->id_user,
            'tanggal' => now(),
        ]);

        $summary = ArsitaService::hitungNotifikasi($pimpinan);

        // Tidak ada item dari surat yang sudah ACC ini
        $accItems = collect($summary['items'])->filter(
            fn ($item) => isset($item['perihal']) && $item['perihal'] === 'Surat Test Setelah ACC'
        );
        $this->assertCount(0, $accItems,
            'Surat yang sudah di-ACC (status disetujui) tidak boleh muncul lagi di notifikasi'
        );
    }

    /**
     * Alur paraf berjenjang: hanya pejabat yang gilirannya aktif yang mendapat notifikasi,
     * pejabat lain di rantai tidak mendapat notifikasi untuk surat yang belum sampai gilirannya.
     */
    public function test_alur_berjenjang_hanya_giliran_aktif_yang_mendapat_notifikasi(): void
    {
        $pimpinanList = User::where('id_role', 4)->where('id_unit', 1)->get();
        if ($pimpinanList->count() < 2) {
            $this->markTestSkipped('Butuh minimal 2 pimpinan di unit 1 untuk tes ini');
        }

        $pimpinan1 = $pimpinanList->get(0);
        $pimpinan2 = $pimpinanList->get(1);

        $jenis = JenisSurat::first();
        $kategori = KategoriSurat::first();

        $surat = SuratKeluar::create([
            'id_unit' => 1,
            'jenis_surat_id' => $jenis->id_jenis_surat,
            'kategori_id' => $kategori->id_kategori,
            'sifat' => 'biasa',
            'tujuan' => 'Yth. Pihak Terkait',
            'perihal' => 'Surat Paraf Berjenjang Test',
            'isi_surat' => 'Isi surat test.',
            'tanggal_draft' => now()->toDateString(),
            'status_surat' => 'menunggu_acc',
            'dibuat_oleh' => $pimpinan1->id_user,
        ]);

        // Tahap 1 (giliran aktif) → pimpinan1
        AccSuratKeluar::create([
            'id_surat_keluar' => $surat->id_surat_keluar,
            'tahap_ke' => 1,
            'nama_tahap' => 'Paraf Tahap 1',
            'tipe_tahap' => 'paraf',
            'user_id_tujuan' => $pimpinan1->id_user,
            'status' => 'menunggu',
            'tanggal' => now(),
        ]);

        // Tahap 2 (belum giliran) → pimpinan2
        AccSuratKeluar::create([
            'id_surat_keluar' => $surat->id_surat_keluar,
            'tahap_ke' => 2,
            'nama_tahap' => 'Tanda Tangan Tahap 2',
            'tipe_tahap' => 'tanda_tangan',
            'user_id_tujuan' => $pimpinan2->id_user,
            'status' => 'menunggu',
            'tanggal' => now(),
        ]);

        // pimpinan1 (giliran aktif tahap_ke=1) harus mendapat notifikasi
        $summary1 = ArsitaService::hitungNotifikasi($pimpinan1);
        $accItems1 = collect($summary1['items'])->where('kategori', 'persetujuan_acc');
        $this->assertGreaterThanOrEqual(1, $accItems1->count(),
            'Pimpinan1 (giliran aktif) harus mendapat notifikasi persetujuan_acc'
        );
        $this->assertSame(0, $summary1['surat_keluar'],
            'surat_keluar harus tetap 0 untuk pimpinan'
        );

        // pimpinan2 (belum giliran, tahap_ke=2 > min menunggu=1) tidak mendapat notifikasi ACC ini
        $summary2 = ArsitaService::hitungNotifikasi($pimpinan2);
        $accItems2 = collect($summary2['items'])->filter(
            fn ($item) => $item['kategori'] === 'persetujuan_acc'
                && isset($item['perihal'])
                && $item['perihal'] === 'Surat Paraf Berjenjang Test'
        );
        $this->assertCount(0, $accItems2,
            'Pimpinan2 (belum giliran) tidak boleh mendapat notifikasi untuk surat ini'
        );
    }
}
