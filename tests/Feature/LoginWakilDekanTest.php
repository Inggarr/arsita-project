<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginWakilDekanTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_login_menampilkan_semua_akun_wakil_dekan_termasuk_fdki_dan_fua(): void
    {
        $response = $this->get(route('login'));

        $response->assertStatus(200);
        $response->assertSee("isi('wadek1_fitk')", false);
        $response->assertSee("isi('wadek1_fdki')", false);
        $response->assertSee("isi('wadek2_fdki')", false);
        $response->assertSee("isi('wadek1_fua')", false);
        $response->assertSee("isi('wadek2_fua')", false);
    }

    public function test_akun_wakil_dekan_fdki_dan_fua_dapat_login(): void
    {
        $rolePim = Role::firstOrCreate(['id_role' => 4], ['nama_role' => 'pimpinan']);
        $fdki = Unit::create(['nama_unit' => 'Fakultas Dakwah dan Komunikasi Islam', 'kode_unit' => 'Fak.04.', 'level' => 'fakultas', 'status' => 'aktif']);
        $fua = Unit::create(['nama_unit' => 'Fakultas Ushuluddin dan Adab', 'kode_unit' => 'Fak.05', 'level' => 'fakultas', 'status' => 'aktif']);

        foreach ([
            ['username' => 'wadek1_fdki', 'kode' => 'F.III.1', 'unit' => $fdki->id_unit],
            ['username' => 'wadek2_fdki', 'kode' => 'F.III.2', 'unit' => $fdki->id_unit],
            ['username' => 'wadek1_fua', 'kode' => 'F.V.1', 'unit' => $fua->id_unit],
            ['username' => 'wadek2_fua', 'kode' => 'F.V.2', 'unit' => $fua->id_unit],
        ] as $item) {
            User::create([
                'nama' => 'Wakil Dekan ' . $item['username'],
                'kode_jabatan' => $item['kode'],
                'username' => $item['username'],
                'password' => bcrypt('password'),
                'id_role' => $rolePim->id_role,
                'id_unit' => $item['unit'],
                'status' => 'aktif',
            ]);

            $this->post('/login', [
                'username' => $item['username'],
                'password' => 'password',
            ])->assertRedirect('/');

            $this->post('/logout');
        }
    }
}
