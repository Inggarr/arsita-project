<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\SuratMasuk;
use App\Models\SuratMasukBaca;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class StatusSuratMasukPerPimpinanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::query()->forceCreate(['id_role' => 3, 'nama_role' => 'staff_tu', 'deskripsi' => 'Staff TU']);
        Role::query()->forceCreate(['id_role' => 4, 'nama_role' => 'pimpinan', 'deskripsi' => 'Pimpinan']);
    }

    private function makeUser(int $idUnit, int $idRole, string $nama): User
    {
        return User::create([
            'username' => 'u_'.uniqid(),
            'nama' => $nama,
            'email' => uniqid().'@uinssc.ac.id',
            'password' => bcrypt('password'),
            'id_role' => $idRole,
            'id_unit' => $idUnit,
            'status' => 'aktif',
        ]);
    }

    public function test_staf_tu_buka_detail_tidak_mencatat_baca_dan_status_baca_per_pimpinan_fakultas(): void
    {
        Mail::fake();

        $fak = Unit::create(['nama_unit' => 'FITK', 'kode_unit' => 'FITK', 'level' => 'fakultas', 'status' => 'aktif']);
        $tu = $this->makeUser($fak->id_unit, 3, 'TU FITK');
        $dekan = $this->makeUser($fak->id_unit, 4, 'Dekan FITK');
        $wadek = $this->makeUser($fak->id_unit, 4, 'Wakil Dekan FITK');

        $this->actingAs($tu)->post(route('surat-masuk.store'), [
            'no_surat_asal' => 'SM/STAT/001',
            'tanggal_surat' => '2026-12-03',
            'tanggal_terima' => '2026-12-03',
            'asal_surat' => 'Instansi Luar',
            'perihal' => 'Uji Status Baca',
            'penerima_ids' => [$dekan->id_user, $wadek->id_user],
        ])->assertRedirect(route('surat-masuk.index'));

        $sm = SuratMasuk::where('no_surat_asal', 'SM/STAT/001')->firstOrFail();

        // a) Staf TU membuka detail -> tidak ada catatan baca baru dan dibaca_pada tetap null
        $this->actingAs($tu)->get(route('surat-masuk.show', $sm->id_surat_masuk))->assertOk();
        $this->assertEquals(0, SuratMasukBaca::where('surat_masuk_id', $sm->id_surat_masuk)->count());
        $this->assertNull($sm->fresh()->dibaca_pada);

        // b) Dekan membuka detail -> hanya Dekan tercatat dibaca, Wadek tetap belum dibaca
        $this->actingAs($dekan)->get(route('surat-masuk.show', $sm->id_surat_masuk))->assertOk();
        $this->assertTrue(SuratMasukBaca::where('surat_masuk_id', $sm->id_surat_masuk)->where('user_id', $dekan->id_user)->exists());
        $this->assertFalse(SuratMasukBaca::where('surat_masuk_id', $sm->id_surat_masuk)->where('user_id', $wadek->id_user)->exists());

        // Detail & daftar Staf TU menampilkan status per pimpinan & "Dibaca 1 dari 2"
        $this->actingAs($tu)->get(route('surat-masuk.show', $sm->id_surat_masuk))
            ->assertOk()
            ->assertSee('Dekan FITK: sudah dibaca')
            ->assertSee('Wakil Dekan FITK: belum dibaca');

        $this->actingAs($tu)->get(route('surat-masuk.index'))
            ->assertOk()
            ->assertSee('Dibaca 1 dari 2');
    }

    public function test_jalur_prodi_dan_hapus_surat_masuk_ditolak_di_semua_unit(): void
    {
        Mail::fake();

        $prodi = Unit::create(['nama_unit' => 'Informatika', 'kode_unit' => 'IF', 'level' => 'prodi', 'status' => 'aktif']);
        $fak = Unit::create(['nama_unit' => 'FITK', 'kode_unit' => 'FITK', 'level' => 'fakultas', 'status' => 'aktif']);
        $rek = Unit::create(['nama_unit' => 'Rektorat', 'kode_unit' => 'REK', 'level' => 'rektorat', 'status' => 'aktif']);

        $tuProdi = $this->makeUser($prodi->id_unit, 3, 'TU IF');
        $kaprodi = $this->makeUser($prodi->id_unit, 4, 'Kaprodi IF');
        $tuFak = $this->makeUser($fak->id_unit, 3, 'TU FITK');
        $tuRek = $this->makeUser($rek->id_unit, 3, 'TU REK');

        $this->actingAs($tuProdi)->post(route('surat-masuk.store'), [
            'no_surat_asal' => 'SM/PRODI/001',
            'tanggal_surat' => '2026-12-03',
            'tanggal_terima' => '2026-12-03',
            'asal_surat' => 'Instansi Luar',
            'perihal' => 'Surat Prodi',
        ])->assertRedirect(route('surat-masuk.index'));

        $smProdi = SuratMasuk::where('no_surat_asal', 'SM/PRODI/001')->firstOrFail();

        // TU Prodi buka detail -> tidak mencatat baca
        $this->actingAs($tuProdi)->get(route('surat-masuk.show', $smProdi->id_surat_masuk))
            ->assertOk()
            ->assertDontSee('Hapus Surat');
        $this->assertEquals(0, SuratMasukBaca::where('surat_masuk_id', $smProdi->id_surat_masuk)->count());

        // Daftar TU tidak ada tombol Hapus Surat
        $this->actingAs($tuProdi)->get(route('surat-masuk.index'))
            ->assertOk()
            ->assertDontSee('Hapus Surat');

        // Kaprodi buka detail -> mencatat baca untuk Kaprodi
        $this->actingAs($kaprodi)->get(route('surat-masuk.show', $smProdi->id_surat_masuk))->assertOk();
        $this->assertTrue(SuratMasukBaca::where('surat_masuk_id', $smProdi->id_surat_masuk)->where('user_id', $kaprodi->id_user)->exists());

        // DELETE ditolak (403) untuk semua unit (Prodi, Fakultas, Rektorat) dan data tetap ada
        $this->actingAs($tuProdi)->delete(route('surat-masuk.destroy', $smProdi->id_surat_masuk))->assertStatus(403);
        $this->actingAs($tuFak)->delete(route('surat-masuk.destroy', $smProdi->id_surat_masuk))->assertStatus(403);
        $this->actingAs($tuRek)->delete(route('surat-masuk.destroy', $smProdi->id_surat_masuk))->assertStatus(403);
        $this->assertDatabaseHas('surat_masuk', ['id_surat_masuk' => $smProdi->id_surat_masuk]);
    }
}
