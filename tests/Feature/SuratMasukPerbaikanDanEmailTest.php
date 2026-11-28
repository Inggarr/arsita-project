<?php

namespace Tests\Feature;

use App\Mail\SuratMasukBaruMail;
use App\Models\Notifikasi;
use App\Models\SuratMasuk;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SuratMasukPerbaikanDanEmailTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_form_create_menyembunyikan_isian_teruskan_dan_filter_tanpa_ditinjau(): void
    {
        $staffTu = User::where('username', 'staff_fakultas')->firstOrFail();

        $resCreate = $this->actingAs($staffTu)->get(route('surat-masuk.create'));
        $resCreate->assertOk();
        $resCreate->assertSee('<input type="hidden" name="teruskan_langsung" value="1">', false);
        $resCreate->assertDontSee('Teruskan Langsung ke Pimpinan Unit Setelah Disimpan');
        $resCreate->assertDontSee('name="diteruskan_ke_user_id"', false);

        $resIndex = $this->actingAs($staffTu)->get(route('surat-masuk.index'));
        $resIndex->assertOk();
        $resIndex->assertDontSee('value="ditinjau"', false);
    }

    public function test_pimpinan_diblokir_403_pada_create_dan_store_surat_masuk(): void
    {
        $dekan = User::where('username', 'dekan')->firstOrFail();

        $this->actingAs($dekan)->get(route('surat-masuk.create'))->assertStatus(403);

        $this->actingAs($dekan)->post(route('surat-masuk.store'), [
            'no_surat_asal' => 'TEST/PIM/001',
            'tanggal_surat' => now()->toDateString(),
            'tanggal_terima' => now()->toDateString(),
            'asal_surat' => 'Instansi Luar',
            'perihal' => 'Uji Blokir Pimpinan',
        ])->assertStatus(403);
    }

    public function test_store_staff_tu_kirim_notif_in_app_dan_email_ke_pimpinan_beremail_saja(): void
    {
        Mail::fake();

        $staffTu = User::where('username', 'staff_fakultas')->firstOrFail();
        $dekan = User::where('username', 'dekan')->firstOrFail();
        $dekan->update(['email' => 'dekan.fitk@example.com']);

        // Pastikan ada pimpinan lain di unit yang sama tanpa email
        $wadekTanpaEmail = User::where('id_unit', $staffTu->id_unit)
            ->where('id_role', 4)
            ->where('id_user', '!=', $dekan->id_user)
            ->first();
        if ($wadekTanpaEmail) {
            $wadekTanpaEmail->update(['email' => null]);
        }

        $res = $this->actingAs($staffTu)->post(route('surat-masuk.store'), [
            'no_surat_asal' => 'TEST/TU/001',
            'tanggal_surat' => now()->toDateString(),
            'tanggal_terima' => now()->toDateString(),
            'asal_surat' => 'Kementerian Agama',
            'perihal' => 'Undangan Rapat Koordinasi',
            'teruskan_langsung' => '1',
        ]);

        $res->assertRedirect(route('surat-masuk.index'));

        $surat = SuratMasuk::latest('id_surat_masuk')->firstOrFail();
        $this->assertNull($surat->diteruskan_ke_user_id);

        // Notifikasi in-app tetap terkirim ke pimpinan
        $this->assertTrue(
            Notifikasi::where('user_id', $dekan->id_user)
                ->where('url', 'like', '%surat-masuk/'.$surat->id_surat_masuk.'%')
                ->exists()
        );

        // Email terkirim ke pimpinan yang memiliki email
        Mail::assertSent(SuratMasukBaruMail::class, function (SuratMasukBaruMail $mail) use ($dekan, $surat) {
            $rendered = $mail->render();

            return $mail->hasTo($dekan->email)
                && $mail->envelope()->subject === 'Surat Masuk Baru - '.$surat->perihal
                && str_contains($rendered, $surat->perihal)
                && str_contains($rendered, route('surat-masuk.show', $surat->id_surat_masuk));
        });

        // Pimpinan lain di unit yang sama tetap bisa melihat & mengarsipkan (tidak 403)
        if ($wadekTanpaEmail) {
            $this->actingAs($wadekTanpaEmail)->get(route('surat-masuk.show', $surat->id_surat_masuk))->assertOk();
            $this->actingAs($wadekTanpaEmail)->post(route('surat-masuk.arsipkan', $surat->id_surat_masuk))->assertRedirect();
        }
    }

    public function test_kegagalan_smtp_tidak_menggagalkan_simpan_surat_dan_notifikasi_in_app(): void
    {
        $staffTu = User::where('username', 'staff_fakultas')->firstOrFail();
        $dekan = User::where('username', 'dekan')->firstOrFail();
        $dekan->update(['email' => 'dekan.error@example.com']);

        Mail::shouldReceive('to')->andThrow(new \RuntimeException('SMTP connection failed'));

        $res = $this->actingAs($staffTu)->post(route('surat-masuk.store'), [
            'no_surat_asal' => 'TEST/ERR/001',
            'tanggal_surat' => now()->toDateString(),
            'tanggal_terima' => now()->toDateString(),
            'asal_surat' => 'Instansi Penguji',
            'perihal' => 'Uji Error SMTP',
            'teruskan_langsung' => '1',
        ]);

        $res->assertRedirect(route('surat-masuk.index'));

        $surat = SuratMasuk::where('no_surat_asal', 'TEST/ERR/001')->first();
        $this->assertNotNull($surat);
        $this->assertTrue(
            Notifikasi::where('user_id', $dekan->id_user)
                ->where('url', 'like', '%surat-masuk/'.$surat->id_surat_masuk.'%')
                ->exists()
        );
    }
}
