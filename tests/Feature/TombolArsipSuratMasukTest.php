<?php

namespace Tests\Feature;

use App\Models\SuratMasuk;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TombolArsipSuratMasukTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_akun_tu_hanya_melihat_satu_tombol_arsipkan_di_detail_surat_masuk()
    {
        $tu = User::where('id_role', 3)->first(); // Staff TU

        $surat = SuratMasuk::create([
            'no_surat_asal' => 'TEST/ARSIP/001',
            'tanggal_surat' => now()->toDateString(),
            'tanggal_terima' => now()->toDateString(),
            'asal_surat' => 'Instansi Luar',
            'perihal' => 'Undangan Rapat Koordinasi',
            'id_unit' => $tu->id_unit,
            'status_arsip' => 'belum_ditinjau',
        ]);

        $response = $this->actingAs($tu)->get(route('surat-masuk.show', $surat->id_surat_masuk));
        $response->assertStatus(200);

        // Pastikan form action route surat-masuk.arsipkan hanya muncul tepat SATU kali di HTML
        $content = $response->getContent();
        $targetAction = route('surat-masuk.arsipkan', $surat->id_surat_masuk);
        $count = substr_count($content, $targetAction);

        $this->assertEquals(1, $count, "Tombol/form arsipkan muncul {$count} kali, seharusnya hanya 1 kali.");

        // Verifikasi tombol tersebut tetap berfungsi untuk mengarsipkan surat
        $postArsip = $this->actingAs($tu)->post(route('surat-masuk.arsipkan', $surat->id_surat_masuk));
        $postArsip->assertRedirect();
        $this->assertEquals('diarsipkan', $surat->fresh()->status_arsip);
    }
}
