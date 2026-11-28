<?php

namespace Tests\Feature;

use App\Models\Disposisi;
use App\Models\DisposisiTujuan;
use App\Models\SuratMasuk;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TeruskanSuratMasukTest extends TestCase
{
    use RefreshDatabase;

    public function test_tombol_teruskan_dihapus_pada_surat_masuk_reguler_dan_backend_menolak_403(): void
    {
        $this->seed(DatabaseSeeder::class);

        $unit = Unit::first();
        $staffTu = User::where('id_unit', $unit->id_unit)->where('id_role', 3)->first();
        $pimpinan = User::where('id_unit', $unit->id_unit)->where('id_role', 4)->first();

        $suratMasuk = SuratMasuk::create([
            'no_surat_asal' => 'TEST/REGULER/'.uniqid(),
            'tanggal_surat' => now(),
            'tanggal_terima' => now(),
            'asal_surat' => 'Instansi Luar Test',
            'perihal' => 'Perihal Surat Masuk Reguler',
            'id_unit' => $unit->id_unit,
            'status_arsip' => 'belum_ditinjau',
            'dibaca_pada' => now(),
            'dibaca_oleh' => $staffTu->id_user,
            'sudah_diteruskan_ke_pimpinan' => false,
        ]);

        // 1. Verifikasi TU membuka daftar surat masuk: TIDAK ADA tombol atau tulisan Teruskan
        $responseIndex = $this->actingAs($staffTu)->get(route('surat-masuk.index'));
        $responseIndex->assertOk();
        $responseIndex->assertDontSee('Teruskan');

        // 2. Verifikasi TU membuka detail surat masuk: TIDAK ADA form / tombol Teruskan
        $responseShow = $this->actingAs($staffTu)->get(route('surat-masuk.show', $suratMasuk->id_surat_masuk));
        $responseShow->assertOk();
        $responseShow->assertDontSee('Teruskan ke Pimpinan');

        // 3. Verifikasi backend menolak permintaan teruskan manual dengan 403 Forbidden
        $responseTeruskan = $this->actingAs($staffTu)->post(route('surat-masuk.teruskan-pimpinan', $suratMasuk->id_surat_masuk), [
            'diteruskan_ke_user_ids' => [$pimpinan->id_user],
        ]);
        $responseTeruskan->assertStatus(403);
    }

    public function test_penerusan_pada_alur_disposisi_masuk_tetap_berfungsi_bagi_staf_tu(): void
    {
        $this->seed(DatabaseSeeder::class);

        // Unit 1 (Rektorat) mendisposisikan surat ke Unit 2 (FITK)
        $rektor = User::where('id_unit', 1)->where('username', 'rektor')->first();
        $tuFitk = User::where('id_unit', 2)->where('username', 'staff_fakultas')->first();
        $dekanFitk = User::where('id_unit', 2)->where('username', 'dekan')->first();

        $smAwal = SuratMasuk::create([
            'no_surat_asal' => 'TEST/DISP/'.uniqid(),
            'tanggal_surat' => now(),
            'tanggal_terima' => now(),
            'asal_surat' => 'Kementerian Agama RI',
            'perihal' => 'Undangan Rapat Koordinasi',
            'id_unit' => 1,
            'status_arsip' => 'belum_ditinjau',
        ]);

        $disp = Disposisi::create([
            'id_surat_masuk' => $smAwal->id_surat_masuk,
            'dari_user_id' => $rektor->id_user,
            'instruksi' => 'Mohon hadir mewakili dan laporkan hasilnya.',
            'sifat' => 'biasa',
            'tanggal_kirim' => now(),
        ]);

        $dt = DisposisiTujuan::create([
            'id_disposisi' => $disp->id_disposisi,
            'tujuan_tipe' => 'unit',
            'ke_unit_id' => 2,
            'status' => 'belum_diproses',
        ]);

        // Surat Masuk turunan di unit 2 yang terkait dengan lembar disposisi ini
        $smTujuan = SuratMasuk::create([
            'no_surat_asal' => $smAwal->no_surat_asal,
            'tanggal_surat' => $smAwal->tanggal_surat,
            'tanggal_terima' => now(),
            'asal_surat' => 'Rektorat',
            'perihal' => $smAwal->perihal,
            'id_unit' => 2,
            'asal_disposisi_id' => $dt->id_disposisi_tujuan,
            'status_arsip' => 'belum_ditinjau',
            'sudah_diteruskan_ke_pimpinan' => false,
        ]);

        // Verifikasi staf TU FITK melihat tombol teruskan pada halaman Disposisi Masuk
        $responseDispShow = $this->actingAs($tuFitk)->get(route('disposisi.show', $dt->id_disposisi_tujuan));
        $responseDispShow->assertOk();
        $responseDispShow->assertSee('Teruskan ke Pimpinan');

        // Eksekusi penerusan lembar disposisi oleh staf TU ke Dekan FITK
        $responseTeruskan = $this->actingAs($tuFitk)->post(route('surat-masuk.teruskan-pimpinan', $smTujuan->id_surat_masuk), [
            'diteruskan_ke_user_id' => $dekanFitk->id_user,
        ]);
        $responseTeruskan->assertRedirect();

        $smTujuan->refresh();
        $this->assertTrue((bool) $smTujuan->sudah_diteruskan_ke_pimpinan);
        $this->assertEquals($dekanFitk->id_user, $smTujuan->diteruskan_ke_user_id);
    }
}
