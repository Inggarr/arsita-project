<?php

namespace Tests\Feature;

use App\Models\SuratMasuk;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TeruskanSuratMasukTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_tu_dapat_meneruskan_surat_masuk_ke_pimpinan(): void
    {
        $this->seed(DatabaseSeeder::class);

        $unit = Unit::first();

        $staffTu = User::where('id_unit', $unit->id_unit)->where('id_role', 3)->first();
        $pimpinan = User::where('id_unit', $unit->id_unit)->where('id_role', 4)->first();

        $suratMasuk = SuratMasuk::create([
            'no_surat_asal' => 'TEST/'.uniqid(),
            'tanggal_surat' => now(),
            'tanggal_terima' => now(),
            'asal_surat' => 'Instansi Luar Test',
            'perihal' => 'Perihal Test Meneruskan',
            'id_unit' => $unit->id_unit,
            'status_arsip' => 'belum_ditinjau',
            'dibaca_pada' => now(),
            'dibaca_oleh' => $staffTu->id_user,
            'sudah_diteruskan_ke_pimpinan' => false,
        ]);

        // Cek bahwa pimpinan belum bisa melihat surat masuk ini
        $responsePimpinanSebelum = $this->actingAs($pimpinan)->get(route('surat-masuk.index'));
        $responsePimpinanSebelum->assertStatus(200);
        $responsePimpinanSebelum->assertDontSee($suratMasuk->perihal);

        // Staff TU melakukan teruskan ke pimpinan
        $responseTeruskan = $this->actingAs($staffTu)
            ->from(route('surat-masuk.show', $suratMasuk->id_surat_masuk))
            ->post(route('surat-masuk.teruskan-pimpinan', $suratMasuk->id_surat_masuk));

        $responseTeruskan->assertRedirect(route('surat-masuk.show', $suratMasuk->id_surat_masuk));
        $responseTeruskan->assertSessionHas('success');

        $suratMasuk->refresh();
        $this->assertTrue((bool) $suratMasuk->sudah_diteruskan_ke_pimpinan);
        $this->assertEquals($staffTu->id_user, $suratMasuk->diteruskan_oleh);
        $this->assertNotNull($suratMasuk->diteruskan_pada);

        // Sekarang surat masuk harus langsung muncul di Surat Masuk pimpinan
        $responsePimpinanSesudah = $this->actingAs($pimpinan)->get(route('surat-masuk.index'));
        $responsePimpinanSesudah->assertStatus(200);
        $responsePimpinanSesudah->assertSee($suratMasuk->perihal);

        // Pimpinan dapat membuka detail surat masuk
        $responseDetailPimpinan = $this->actingAs($pimpinan)->get(route('surat-masuk.show', $suratMasuk->id_surat_masuk));
        $responseDetailPimpinan->assertStatus(200);
    }
}
