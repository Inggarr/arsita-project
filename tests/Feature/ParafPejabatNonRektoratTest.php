<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ParafPejabatNonRektoratTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_pejabat_non_rektorat_tidak_bisa_unggah_paraf_dan_form_disembunyikan()
    {
        $rolePimpinan = Role::where('nama_role', 'pimpinan')->first();

        // Buat unit Fakultas
        $fakultas = Unit::create([
            'nama_unit' => 'Fakultas Syariah',
            'kode_unit' => 'FS',
            'level' => 'fakultas',
        ]);

        $dekan = User::create([
            'nama' => 'Dr. Dekan Syariah',
            'username' => 'dekan_fs',
            'password' => bcrypt('password'),
            'id_role' => $rolePimpinan->id_role,
            'id_unit' => $fakultas->id_unit,
        ]);

        // 1. Cek view profil Dekan: form upload paraf TIDAK ADA
        $responseProfil = $this->actingAs($dekan)->get(route('profil.index'));
        $responseProfil->assertStatus(200);
        $responseProfil->assertDontSee('Spesimen Paraf Digital');

        // 2. Request backend manual ditolak 403
        $dummyImage = UploadedFile::fake()->image('paraf_ilegal.png', 100, 100);
        $responseUpload = $this->actingAs($dekan)->post(route('profil.paraf.store'), [
            'paraf' => $dummyImage,
        ]);
        $responseUpload->assertStatus(403);
        $responseUpload->assertSee('Akses ditolak. Fitur spesimen paraf hanya tersedia untuk pejabat pemaraf pada alur paraf berjenjang Rektorat.');

        // 3. Request delete manual juga ditolak 403
        $responseDestroy = $this->actingAs($dekan)->delete(route('profil.paraf.destroy'));
        $responseDestroy->assertStatus(403);
    }
}
