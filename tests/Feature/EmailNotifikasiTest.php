<?php

namespace Tests\Feature;

use App\Mail\SuratMasukBaruMail;
use App\Models\Notifikasi;
use App\Models\Role;
use App\Models\SuratMasuk;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class EmailNotifikasiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::query()->forceCreate(['id_role' => 3, 'nama_role' => 'staff_tu', 'deskripsi' => 'Staff TU']);
        Role::query()->forceCreate(['id_role' => 4, 'nama_role' => 'pimpinan', 'deskripsi' => 'Pimpinan']);
    }

    public function test_email_surat_masuk_fakultas_hanya_terkirim_ke_pimpinan_terpilih_dan_beremail(): void
    {
        Mail::fake();

        $fakultas = Unit::create(['nama_unit' => 'FITK', 'kode_unit' => 'FITK', 'level' => 'fakultas', 'status' => 'aktif']);

        $tu = User::create([
            'username' => 'tu_fitk_email',
            'nama' => 'Staf TU FITK',
            'email' => 'tu.fitk@uinssc.ac.id',
            'password' => bcrypt('password'),
            'id_role' => 3,
            'id_unit' => $fakultas->id_unit,
            'status' => 'aktif',
        ]);

        $dekan = User::create([
            'username' => 'dekan_fitk_email',
            'nama' => 'Dekan FITK',
            'email' => 'dekan.fitk@uinssc.ac.id',
            'password' => bcrypt('password'),
            'id_role' => 4,
            'id_unit' => $fakultas->id_unit,
            'status' => 'aktif',
        ]);

        $wadek = User::create([
            'username' => 'wadek_fitk_email',
            'nama' => 'Wakil Dekan FITK',
            'email' => 'wadek.fitk@uinssc.ac.id',
            'password' => bcrypt('password'),
            'id_role' => 4,
            'id_unit' => $fakultas->id_unit,
            'status' => 'aktif',
        ]);

        $pimTanpaEmail = User::create([
            'username' => 'pim_noemail',
            'nama' => 'Pimpinan Tanpa Email',
            'email' => null,
            'password' => bcrypt('password'),
            'id_role' => 4,
            'id_unit' => $fakultas->id_unit,
            'status' => 'aktif',
        ]);

        $this->actingAs($tu)->post(route('surat-masuk.store'), [
            'no_surat_asal' => 'SM/EMAIL/001',
            'tanggal_surat' => '2026-12-03',
            'tanggal_terima' => '2026-12-03',
            'asal_surat' => 'Instansi Luar',
            'perihal' => 'Uji Email Terarah',
            'penerima_ids' => [$dekan->id_user, $pimTanpaEmail->id_user],
        ])->assertRedirect(route('surat-masuk.index'));

        Mail::assertSent(SuratMasukBaruMail::class, fn ($mail) => $mail->hasTo($dekan->email));
        Mail::assertNotSent(SuratMasukBaruMail::class, fn ($mail) => $mail->hasTo($wadek->email));
        Mail::assertSent(SuratMasukBaruMail::class, 1);
    }

    public function test_kegagalan_kirim_email_tidak_menggagalkan_simpan_surat_dan_notifikasi_in_app(): void
    {
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('SMTP simulated failure'));

        $fakultas = Unit::create(['nama_unit' => 'FITK', 'kode_unit' => 'FITK', 'level' => 'fakultas', 'status' => 'aktif']);

        $tu = User::create([
            'username' => 'tu_fitk_fail',
            'nama' => 'Staf TU FITK',
            'email' => 'tu.fail@uinssc.ac.id',
            'password' => bcrypt('password'),
            'id_role' => 3,
            'id_unit' => $fakultas->id_unit,
            'status' => 'aktif',
        ]);

        $dekan = User::create([
            'username' => 'dekan_fitk_fail',
            'nama' => 'Dekan FITK',
            'email' => 'dekan.fail@uinssc.ac.id',
            'password' => bcrypt('password'),
            'id_role' => 4,
            'id_unit' => $fakultas->id_unit,
            'status' => 'aktif',
        ]);

        $this->actingAs($tu)->post(route('surat-masuk.store'), [
            'no_surat_asal' => 'SM/EMAIL/FAIL',
            'tanggal_surat' => '2026-12-03',
            'tanggal_terima' => '2026-12-03',
            'asal_surat' => 'Instansi Luar',
            'perihal' => 'Uji SMTP Error',
            'penerima_ids' => [$dekan->id_user],
        ])->assertRedirect(route('surat-masuk.index'));

        $sm = SuratMasuk::where('no_surat_asal', 'SM/EMAIL/FAIL')->first();
        $this->assertNotNull($sm);
        $this->assertTrue(Notifikasi::where('user_id', $dekan->id_user)->where('url', 'like', '%surat-masuk/'.$sm->id_surat_masuk.'%')->exists());
    }
}
