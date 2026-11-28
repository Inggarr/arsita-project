<?php

namespace Tests\Feature;

use App\Models\Disposisi;
use App\Models\Role;
use App\Models\SuratMasuk;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DisposisiIdempotenTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_disposisi_yang_sudah_diproses_tidak_bisa_didisposisikan_lagi_dan_backend_menolak()
    {
        $rolePimpinan = Role::where('nama_role', 'pimpinan')->first();

        $unitFakultas = Unit::create(['nama_unit' => 'Fakultas Ushuluddin', 'kode_unit' => 'FU', 'level' => 'fakultas']);
        $unitProdi = Unit::create(['nama_unit' => 'Prodi Aqidah', 'kode_unit' => 'AFI', 'level' => 'prodi', 'id_parent' => $unitFakultas->id_unit]);

        $dekan = User::create([
            'nama' => 'Dekan FU',
            'username' => 'dekan_fu_user',
            'password' => bcrypt('password'),
            'id_role' => $rolePimpinan->id_role,
            'id_unit' => $unitFakultas->id_unit,
        ]);

        $suratMasuk = SuratMasuk::create([
            'no_surat_asal' => 'TEST/FU/DISP/001',
            'tanggal_surat' => now()->toDateString(),
            'tanggal_terima' => now()->toDateString(),
            'asal_surat' => 'Luar Kampus',
            'perihal' => 'Kerjasama Riset Ushuluddin',
            'id_unit' => $unitFakultas->id_unit,
            'status_arsip' => 'belum_ditinjau',
            'dibaca_pada' => now(),
            'dibaca_oleh' => $dekan->id_user,
        ]);

        // 1. Sebelum didisposisikan, create() dapat diakses
        $this->actingAs($dekan)->get(route('disposisi.create', $suratMasuk->id_surat_masuk))
            ->assertStatus(200);

        // Dekan mendisposisikan surat ke Prodi
        $storeResponse = $this->actingAs($dekan)->post(route('disposisi.store'), [
            'id_surat_masuk' => $suratMasuk->id_surat_masuk,
            'instruksi' => 'Tolong segera tindaklanjuti',
            'sifat' => 'biasa',
            'tujuan_tipe' => 'unit',
            'ke_unit_ids' => [$unitProdi->id_unit],
        ]);
        $storeResponse->assertRedirect();

        $disposisiDibuat = Disposisi::where('id_surat_masuk', $suratMasuk->id_surat_masuk)->first();
        $this->assertNotNull($disposisiDibuat);

        $dt = $disposisiDibuat->tujuan()->first();

        // 2. Dekan membuka detail disposisi (di Disposisi Keluar/riwayat)
        // Tombol "Teruskan Disposisi →" TIDAK BOLEH ADA lagi
        $responseShow = $this->actingAs($dekan)->get(route('disposisi.show', $dt->id_disposisi_tujuan));
        $responseShow->assertStatus(200);
        $responseShow->assertDontSee('Teruskan Disposisi →');

        // 3. Permintaan manual untuk membuka form disposisi lagi di-redirect dengan pesan info
        $responseCreateAgain = $this->actingAs($dekan)->get(route('disposisi.create', $suratMasuk->id_surat_masuk));
        $responseCreateAgain->assertRedirect(route('disposisi.riwayat'));
        $responseCreateAgain->assertSessionHas('info');

        // 4. Permintaan POST manual untuk mendisposisikan ulang ditolak 403 oleh backend
        $responseStoreAgain = $this->actingAs($dekan)->post(route('disposisi.store'), [
            'id_surat_masuk' => $suratMasuk->id_surat_masuk,
            'instruksi' => 'Disposisi ganda terlarang',
            'sifat' => 'biasa',
            'tujuan_tipe' => 'unit',
            'ke_unit_ids' => [$unitProdi->id_unit],
        ]);
        $responseStoreAgain->assertStatus(403);
        $responseStoreAgain->assertSee('Akses ditolak. Anda sudah mendisposisikan naskah surat ini sebelumnya.');
    }
}
