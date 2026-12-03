<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginScreenshotUiTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_login_sesuai_desain_baru_dan_bebas_elemen_lama(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk()
            ->assertSee('Arsip Surat Instansi Terintegrasi Antarunit')
            ->assertSee('Masuk ke Akun Anda')
            ->assertSee('USERNAME')
            ->assertSee('Masukkan username Anda')
            ->assertSee('Masuk ke Sistem')
            ->assertSee('Kebijakan Privasi')
            ->assertSee('Panduan Pengguna')
            ->assertSee('Panduan Operasional')
            ->assertSee('pustikom@uinssc.ac.id')
            ->assertSee('UPT TIK')
            ->assertSee('logo.png')
            ->assertDontSee('Daftar Akun Uji Coba')
            ->assertDontSee('12 Fakultas')
            ->assertDontSee('PDTI')
            ->assertDontSee('Butuh bantuan akses')
            ->assertDontSee('TTE BSrE')
            ->assertDontSee('Temtegritas');
    }

    public function test_login_kredensial_valid_berhasil_dan_kredensial_salah_ditolak(): void
    {
        $role = Role::query()->forceCreate(['id_role' => 1, 'nama_role' => 'admin_rektorat', 'deskripsi' => 'Admin']);
        $unit = Unit::create(['nama_unit' => 'Rektorat', 'kode_unit' => 'REK', 'level' => 'rektorat', 'status' => 'aktif']);

        $user = User::create([
            'username' => 'admin_rektorat',
            'nama' => 'Admin Rektorat',
            'email' => 'admin@uinssc.ac.id',
            'password' => bcrypt('password123'),
            'id_role' => $role->id_role,
            'id_unit' => $unit->id_unit,
            'status' => 'aktif',
        ]);

        // Kredensial salah ditolak dengan pesan error
        $this->from(route('login'))
            ->followingRedirects()
            ->post(route('login'), [
                'username' => 'admin_rektorat',
                'password' => 'salah123',
            ])
            ->assertOk()
            ->assertSee('Username/password salah atau akun dinonaktifkan.');

        $this->assertGuest();

        // Kredensial valid berhasil login
        $this->post(route('login'), [
            'username' => 'admin_rektorat',
            'password' => 'password123',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }
}
