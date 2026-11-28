<?php

namespace Tests\Feature;

use App\Models\JenisSurat;
use App\Models\Notifikasi;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\KodeJabatanAndUnitsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class SuratMasukLangsungTuDanPimpinanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->seed(KodeJabatanAndUnitsSeeder::class);

        // Dummy tanda tangan & paraf
        $uploadDir = public_path('uploads/tanda_tangan');
        if (! File::isDirectory($uploadDir)) {
            File::makeDirectory($uploadDir, 0755, true);
        }
        $dummyTtd = 'seeder_dummy_ttd.png';
        File::put($uploadDir.'/'.$dummyTtd, 'dummy_png');

        $parafDir = public_path('uploads/paraf');
        if (! File::isDirectory($parafDir)) {
            File::makeDirectory($parafDir, 0755, true);
        }
        $dummyParaf = 'seeder_dummy_paraf.png';
        File::put($parafDir.'/'.$dummyParaf, 'dummy_paraf');

        User::where('id_role', 4)->update([
            'tanda_tangan' => $dummyTtd,
            'paraf' => $dummyParaf,
        ]);
    }

    public function test_surat_masuk_otomatis_dapat_diakses_langsung_oleh_tu_dan_pimpinan_unit_tujuan(): void
    {
        // Pengirim: FITK (Unit 2)
        $tuFitk = User::where('id_unit', 2)->where('username', 'staff_fakultas')->first();
        $dekanFitk = User::where('id_unit', 2)->where('username', 'dekan')->first();

        // Penerima: FEBI (Unit 19)
        $tuFebi = User::where('id_unit', 19)->where('username', 'staff_febi')->first();
        if (! $tuFebi) {
            $tuFebi = User::create([
                'username' => 'staff_febi_test',
                'nama' => 'Staff TU FEBI',
                'email' => 'tu_febi@uinssc.ac.id',
                'password' => bcrypt('password123'),
                'id_unit' => 19,
                'id_role' => 3,
                'status' => 'aktif',
            ]);
        }
        $dekanFebi = User::where('id_unit', 19)->where('id_role', 4)->first();

        $this->assertNotNull($tuFitk, 'Staff TU FITK harus ada');
        $this->assertNotNull($dekanFitk, 'Dekan FITK harus ada');
        $this->assertNotNull($tuFebi, 'Staff TU FEBI harus ada');
        $this->assertNotNull($dekanFebi, 'Dekan FEBI harus ada');

        $jenis = JenisSurat::first();

        // 1. Buat surat keluar dari FITK ke FEBI
        $this->actingAs($tuFitk)->post(route('surat-keluar.store'), [
            'id_unit' => 2,
            'jenis_surat_id' => $jenis->id_jenis_surat,
            'sifat' => 'biasa',
            'tujuan_unit_id' => 19,
            'tujuan' => 'Yth. Dekan FEBI',
            'perihal' => 'Pemberitahuan Workshop Kurikulum Antar Fakultas',
            'isi_surat' => 'Isi surat...',
            'tanggal_draft' => now()->toDateString(),
            'submit_action' => 'ajukan',
            'penandatangan_user_id' => $dekanFitk->id_user,
        ]);

        $suratKeluar = SuratKeluar::latest('id_surat_keluar')->first();

        // Cek tahap persetujuan yang terbuat
        $tahapList = $suratKeluar->persetujuan()->get();
        $this->assertNotEmpty($tahapList, 'Tahap persetujuan harus ada');
        $debugInfo = [];
        foreach ($tahapList as $t) {
            $resp = $this->actingAs($dekanFitk)->post(route('persetujuan.proses', $suratKeluar->id_surat_keluar), [
                'aksi' => 'setuju',
            ]);
            $debugInfo[] = [
                'status_http' => $resp->getStatusCode(),
                'location' => $resp->headers->get('Location'),
                'errors' => session('errors') ? session('errors')->all() : null,
                'session_err' => session('error'),
                'session_succ' => session('success'),
            ];
        }

        $suratKeluar->refresh();
        $this->assertTrue($suratKeluar->sudahDiAcc(), 'Status surat: '.$suratKeluar->status_surat.' | Debug: '.json_encode($debugInfo));

        // Ambil surat masuk yang terbuat otomatis di unit 19 (FEBI)
        $suratMasuk = SuratMasuk::where('id_unit', 19)->latest('id_surat_masuk')->first();
        $this->assertNotNull($suratMasuk);
        $this->assertEquals($suratKeluar->nomorSurat->nomor_surat, $suratMasuk->no_surat_asal);

        // 2. Verifikasi notifikasi masuk ke KEDUA belah pihak (TU dan Pimpinan)
        $notifTu = Notifikasi::where('user_id', $tuFebi->id_user)
            ->where('url', 'like', '%surat-masuk/'.$suratMasuk->id_surat_masuk.'%')
            ->first();
        $notifPim = Notifikasi::where('user_id', $dekanFebi->id_user)
            ->where('url', 'like', '%surat-masuk/'.$suratMasuk->id_surat_masuk.'%')
            ->first();

        $this->assertNotNull($notifTu, 'Notifikasi ke Staff TU harus terkirim');
        $this->assertNotNull($notifPim, 'Notifikasi ke Dekan (Pimpinan) harus terkirim');

        // 3. Verifikasi Pimpinan (Dekan) BISA langsung membuka dan membaca surat tanpa menunggu TU teruskan
        $respPim = $this->actingAs($dekanFebi)->get(route('surat-masuk.show', $suratMasuk->id_surat_masuk));
        $respPim->assertOk();
        $respPim->assertSee('Pemberitahuan Workshop Kurikulum Antar Fakultas');

        // Pimpinan tercatat sudah membaca surat masuk ini
        $this->assertTrue($suratMasuk->sudahDibacaOleh($dekanFebi));

        // Tetapi TU belum membuka -> TU belum tercatat membaca
        $this->assertFalse($suratMasuk->sudahDibacaOleh($tuFebi));

        // 4. Verifikasi Staff TU membuka surat
        $respTu = $this->actingAs($tuFebi)->get(route('surat-masuk.show', $suratMasuk->id_surat_masuk));
        $respTu->assertOk();

        // Sekarang TU juga tercatat membaca secara independen
        $this->assertTrue($suratMasuk->sudahDibacaOleh($tuFebi));
    }
}
