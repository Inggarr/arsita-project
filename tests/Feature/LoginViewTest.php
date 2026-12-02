<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LoginViewTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_login_menampilkan_elemen_yang_benar_dan_menghapus_teks_lama(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
        $response->assertSee('Arsip Surat Instansi Terintegrasi Antarunit', false);
        $response->assertSee('assets/img/logo.png', false);
        $response->assertSee('12 Fakultas &amp; Lembaga', false);
        $response->assertSee('Daftar Akun Uji Coba', false);
        $response->assertSee('Kebijakan Privasi', false);
        $response->assertSee('Panduan Operasional', false);

        $response->assertDontSee('Sistem Tata Kelola Arsip &amp; Persuratan', false);
        $response->assertDontSee('Sistem Tata Kelola Arsip & Persuratan', false);
        $response->assertDontSee('Butuh bantuan akses', false);
        $response->assertDontSee('it-support@uinssc.ac.id', false);
        $response->assertDontSee('PDTI', false);
        $response->assertDontSee('TTE BSrE', false);
    }

    public function test_login_kredensial_valid_berhasil_dan_kredensial_salah_ditolak(): void
    {
        $role = Role::firstOrCreate(['id_role' => 1], ['nama_role' => 'admin_rektorat']);
        $unit = Unit::firstOrCreate(['kode_unit' => 'REK'], ['nama_unit' => 'Rektorat', 'level' => 'rektorat']);

        $user = User::factory()->create([
            'username' => 'admintest',
            'email' => 'admin.test@uinssc.ac.id',
            'password' => Hash::make('password123'),
            'id_role' => $role->id_role,
            'id_unit' => $unit->id_unit,
            'status' => 'aktif',
        ]);

        // Kredensial salah ditolak
        $failResponse = $this->post('/login', [
            'username' => 'admintest',
            'password' => 'salah123',
        ]);
        $failResponse->assertSessionHasErrors();
        $this->assertGuest();

        // Kredensial valid berhasil masuk
        $okResponse = $this->post('/login', [
            'username' => 'admintest',
            'password' => 'password123',
        ]);
        $okResponse->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }
}
