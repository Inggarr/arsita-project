<?php

namespace Tests\Feature;

use App\Models\JenisSurat;
use App\Models\Notifikasi;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Models\User;
use App\Services\ArsitaService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\KodeJabatanAndUnitsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class TembusanJabatanAtasanTest extends TestCase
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

    public function test_form_create_surat_keluar_hanya_menampilkan_pimpinan_atasan(): void
    {
        // Pengirim: Staff Fakultas FITK (Unit 2)
        // Atasan Unit 2 adalah Rektorat (Unit 1)
        $tuFitk = User::where('id_unit', 2)->where('username', 'staff_fakultas')->first();

        $response = $this->actingAs($tuFitk)->get(route('surat-keluar.create'));
        $response->assertOk();

        // Harus melihat Rektor (Atasan)
        $response->assertSee('Rektor');

        // Pastikan daftar pilihan tembusan hanya berisi atasan
        $validJabatanIds = ArsitaService::getTembusanJabatanAtasanValid(2)->pluck('id_user')->toArray();
        $kaprodi = User::where('id_unit', 3)->where('id_role', 4)->first();
        if ($kaprodi) {
            $this->assertNotContains($kaprodi->id_user, $validJabatanIds, 'Kaprodi tidak boleh termasuk dalam daftar tembusan atasan');
        }
    }

    public function test_tembusan_ke_bukan_atasan_ditolak_backend(): void
    {
        // Pengirim: Unit 1 (Rektorat)
        // Coba kirim tembusan ke Kaprodi (Unit 3 - bawahan), backend harus menolak
        $tuRektorat = User::where('id_unit', 1)->where('username', 'staff_rektorat')->first();
        $rektor = User::where('id_unit', 1)->where('username', 'rektor')->first();
        $kaprodi = User::where('id_unit', 3)->where('id_role', 4)->first();

        $jenis = JenisSurat::first();

        $response = $this->actingAs($tuRektorat)->post(route('surat-keluar.store'), [
            'id_unit' => 1,
            'jenis_surat_id' => $jenis->id_jenis_surat,
            'sifat' => 'biasa',
            'tujuan' => 'Yth. Dinas Pendidikan',
            'perihal' => 'Uji Coba Tembusan Ditolak',
            'isi_surat' => 'Isi surat...',
            'tanggal_draft' => now()->toDateString(),
            'submit_action' => 'draft',
            'penandatangan_user_id' => $rektor->id_user,
            'tembusan_jabatan_ids' => [$kaprodi->id_user], // Bukan atasan Rektorat
        ]);

        $response->assertSessionHas('error');
        $this->assertStringContainsString('Tembusan surat hanya diperbolehkan ke hierarki jabatan atasan', session('error'));
    }

    public function test_tembusan_jabatan_tercetak_pada_naskah_dan_masuk_ke_pimpinan_atasan(): void
    {
        // Pengirim: FITK (Unit 2)
        $tuFitk = User::where('id_unit', 2)->where('username', 'staff_fakultas')->first();
        $dekanFitk = User::where('id_unit', 2)->where('username', 'dekan')->first();

        // Atasan: Rektor (kode_jabatan = R) & Warek 1 (kode_jabatan = R.I)
        $rektor = User::where('id_unit', 1)->where('kode_jabatan', 'R')->first();
        $wr1 = User::where('id_unit', 1)->where('kode_jabatan', 'R.I')->first();

        $jenis = JenisSurat::first();

        // Buat surat keluar dari FITK ke FEBI dengan tembusan ke Rektor & Warek 1
        $respStore = $this->actingAs($tuFitk)->post(route('surat-keluar.store'), [
            'id_unit' => 2,
            'jenis_surat_id' => $jenis->id_jenis_surat,
            'sifat' => 'biasa',
            'tujuan_unit_id' => 19, // FEBI
            'tujuan' => 'Yth. Dekan FEBI',
            'perihal' => 'Undangan Rapat Bersama Antar Fakultas',
            'isi_surat' => 'Isi surat undangan...',
            'tanggal_draft' => now()->toDateString(),
            'submit_action' => 'ajukan',
            'penandatangan_user_id' => $dekanFitk->id_user,
            'tembusan_jabatan_ids' => [$rektor->id_user, $wr1->id_user],
        ]);
        if ($respStore->isRedirection() && session('error')) {
            $this->fail('Store failed with session error: '.session('error'));
        }

        $surat = SuratKeluar::latest('id_surat_keluar')->first();

        // Dekan menyetujui (ACC)
        $this->actingAs($dekanFitk)->post(route('persetujuan.proses', $surat->id_surat_keluar), [
            'aksi' => 'setuju',
        ]);

        $surat->refresh();
        $this->assertTrue($surat->sudahDiAcc());

        // 1. Verifikasi lembar cetak memuat teks tembusan berformat nomor + Yth. Jabatan
        $respCetak = $this->actingAs($tuFitk)->get(route('surat-keluar.cetak', $surat->id_surat_keluar));
        $respCetak->assertOk();
        $respCetak->assertSee('1. Yth. Rektor');
        $respCetak->assertSee('2. Yth. Wakil Rektor Bidang Akademik');

        // 2. Verifikasi surat masuk tembusan terdistribusi langsung ke pimpinan yang ditembuskan
        $smTembusanRektor = SuratMasuk::where('is_tembusan', true)
            ->where('diteruskan_ke_user_id', $rektor->id_user)
            ->latest('id_surat_masuk')
            ->first();
        $this->assertNotNull($smTembusanRektor);
        $this->assertEquals($surat->nomorSurat->nomor_surat, $smTembusanRektor->no_surat_asal);

        // 3. Verifikasi notifikasi terkirim ke pimpinan yang ditembuskan
        $notifRektor = Notifikasi::where('user_id', $rektor->id_user)
            ->where('url', 'like', '%surat-masuk/'.$smTembusanRektor->id_surat_masuk.'%')
            ->first();
        $this->assertNotNull($notifRektor);
    }
}
