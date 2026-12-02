<?php

namespace Tests\Feature;

use App\Mail\SuratMasukBaruMail;
use App\Models\Disposisi;
use App\Models\Notifikasi;
use App\Models\Role;
use App\Models\SuratMasuk;
use App\Models\Unit;
use App\Models\User;
use App\Services\ArsitaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SuratMasukPilihPimpinanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::query()->forceCreate(['id_role' => 1, 'nama_role' => 'admin_rektorat', 'deskripsi' => 'Admin Rektorat']);
        Role::query()->forceCreate(['id_role' => 3, 'nama_role' => 'staff_tu', 'deskripsi' => 'Staff TU']);
        Role::query()->forceCreate(['id_role' => 4, 'nama_role' => 'pimpinan', 'deskripsi' => 'Pimpinan']);

        $rek = Unit::create(['nama_unit' => 'Rektorat', 'kode_unit' => 'REK', 'level' => 'rektorat', 'status' => 'aktif']);
        $fak = Unit::create(['nama_unit' => 'FITK', 'kode_unit' => 'FITK', 'level' => 'fakultas', 'id_parent' => $rek->id_unit, 'status' => 'aktif']);
        Unit::create(['nama_unit' => 'Informatika', 'kode_unit' => 'IF', 'level' => 'prodi', 'id_parent' => $fak->id_unit, 'status' => 'aktif']);
    }

    private function makeUser(int $idUnit, int $idRole, string $nama, string $email): User
    {
        return User::create([
            'nama' => $nama,
            'email' => $email,
            'password' => bcrypt('password'),
            'id_role' => $idRole,
            'id_unit' => $idUnit,
            'status' => 'aktif',
        ]);
    }

    public function test_staf_tu_fakultas_dan_rektorat_wajib_memilih_pimpinan_dan_menolak_unit_lain(): void
    {
        Mail::fake();

        $fakultas = Unit::where('level', 'fakultas')->firstOrFail();
        $rektorat = Unit::where('level', 'rektorat')->firstOrFail();
        $prodi = Unit::where('level', 'prodi')->firstOrFail();

        $tuFak = $this->makeUser($fakultas->id_unit, 3, 'Staf TU Fakultas Test', 'tu.fak.test.'.uniqid().'@uinssc.ac.id');
        $dekan = $this->makeUser($fakultas->id_unit, 4, 'Dekan FITK Test', 'dekan.test.'.uniqid().'@uinssc.ac.id');
        $wadek = $this->makeUser($fakultas->id_unit, 4, 'Wakil Dekan I FITK Test', 'wadek.test.'.uniqid().'@uinssc.ac.id');

        $tuRek = $this->makeUser($rektorat->id_unit, 3, 'Staf TU Rektorat Test', 'tu.rek.test.'.uniqid().'@uinssc.ac.id');
        $rektor = $this->makeUser($rektorat->id_unit, 4, 'Rektor Test', 'rektor.test.'.uniqid().'@uinssc.ac.id');

        $pimProdi = $this->makeUser($prodi->id_unit, 4, 'Kaprodi Test', 'kaprodi.test.'.uniqid().'@uinssc.ac.id');

        // Form Fakultas menampilkan daftar pimpinan
        $this->actingAs($tuFak)->get(route('surat-masuk.create'))
            ->assertOk()
            ->assertSee('Teruskan ke Pimpinan')
            ->assertSee('Dekan FITK Test')
            ->assertSee('Wakil Dekan I FITK Test');

        // Form Rektorat menampilkan daftar pimpinan
        $this->actingAs($tuRek)->get(route('surat-masuk.create'))
            ->assertOk()
            ->assertSee('Teruskan ke Pimpinan')
            ->assertSee('Rektor Test');

        // Simpan tanpa memilih pimpinan -> ditolak
        $this->actingAs($tuFak)->post(route('surat-masuk.store'), [
            'no_surat_asal' => 'SM/TEST/001',
            'tanggal_surat' => '2026-12-01',
            'tanggal_terima' => '2026-12-01',
            'asal_surat' => 'Instansi Luar',
            'perihal' => 'Uji Tanpa Penerima',
        ])->assertSessionHasErrors('penerima_ids');

        // Simpan dengan pimpinan unit lain -> ditolak
        $this->actingAs($tuFak)->post(route('surat-masuk.store'), [
            'no_surat_asal' => 'SM/TEST/002',
            'tanggal_surat' => '2026-12-01',
            'tanggal_terima' => '2026-12-01',
            'asal_surat' => 'Instansi Luar',
            'perihal' => 'Uji Unit Lain',
            'penerima_ids' => [$pimProdi->id_user],
        ])->assertSessionHasErrors('penerima_ids');

        // Simpan dengan 1 penerima valid -> berhasil
        $this->actingAs($tuFak)->post(route('surat-masuk.store'), [
            'no_surat_asal' => 'SM/TEST/003',
            'tanggal_surat' => '2026-12-01',
            'tanggal_terima' => '2026-12-01',
            'asal_surat' => 'Instansi Luar',
            'perihal' => 'Uji Satu Penerima',
            'penerima_ids' => [$dekan->id_user],
        ])->assertRedirect(route('surat-masuk.index'));

        $sm = SuratMasuk::where('no_surat_asal', 'SM/TEST/003')->firstOrFail();
        $this->assertEquals([$dekan->id_user], $sm->penerima->pluck('id_user')->all());
    }

    public function test_visibilitas_notifikasi_email_hanya_untuk_pimpinan_terpilih(): void
    {
        Mail::fake();

        $fakultas = Unit::where('level', 'fakultas')->firstOrFail();
        $tuFak = $this->makeUser($fakultas->id_unit, 3, 'Staf TU Fak Vis', 'tu.vis.'.uniqid().'@uinssc.ac.id');
        $dekan = $this->makeUser($fakultas->id_unit, 4, 'Dekan Vis', 'dekan.vis.'.uniqid().'@uinssc.ac.id');
        $wadek = $this->makeUser($fakultas->id_unit, 4, 'Wadek Vis', 'wadek.vis.'.uniqid().'@uinssc.ac.id');

        $this->actingAs($tuFak)->post(route('surat-masuk.store'), [
            'no_surat_asal' => 'SM/VIS/001',
            'tanggal_surat' => '2026-12-01',
            'tanggal_terima' => '2026-12-01',
            'asal_surat' => 'Instansi Luar',
            'perihal' => 'Surat Khusus Dekan',
            'penerima_ids' => [$dekan->id_user],
        ])->assertRedirect(route('surat-masuk.index'));

        $sm = SuratMasuk::where('no_surat_asal', 'SM/VIS/001')->firstOrFail();

        // Email hanya dikirim ke Dekan, bukan Wadek
        Mail::assertSent(SuratMasukBaruMail::class, fn ($m) => $m->hasTo($dekan->email));
        Mail::assertNotSent(SuratMasukBaruMail::class, fn ($m) => $m->hasTo($wadek->email));

        // Notifikasi in-app hanya untuk Dekan
        $this->assertTrue(Notifikasi::where('user_id', $dekan->id_user)->where('url', 'like', '%surat-masuk/'.$sm->id_surat_masuk.'%')->exists());
        $this->assertFalse(Notifikasi::where('user_id', $wadek->id_user)->where('url', 'like', '%surat-masuk/'.$sm->id_surat_masuk.'%')->exists());

        // Dekan melihat di menu, dashboard, detail, arsip, laporan
        $this->actingAs($dekan)->get(route('surat-masuk.index'))->assertOk()->assertSee('Surat Khusus Dekan');
        $this->actingAs($dekan)->get(route('dashboard'))->assertOk()->assertSee('Surat Khusus Dekan');
        $this->actingAs($dekan)->get(route('surat-masuk.show', $sm->id_surat_masuk))->assertOk();
        $this->actingAs($dekan)->get(route('arsip.index', ['q' => 'SM/VIS/001']))->assertOk()->assertSee('Surat Khusus Dekan');
        $this->actingAs($dekan)->get(route('laporan.pdf', ['start_date' => '2026-12-01', 'end_date' => '2026-12-31']))->assertOk()->assertSee('SM/VIS/001');

        // Wadek TIDAK melihat di mana pun & 403 di URL langsung
        $this->actingAs($wadek)->get(route('surat-masuk.index'))->assertOk()->assertDontSee('Surat Khusus Dekan');
        $this->actingAs($wadek)->get(route('dashboard'))->assertOk()->assertDontSee('Surat Khusus Dekan');
        $this->actingAs($wadek)->get(route('surat-masuk.show', $sm->id_surat_masuk))->assertStatus(403);
        $this->actingAs($wadek)->get(route('arsip.index', ['q' => 'SM/VIS/001']))->assertOk()->assertDontSee('Surat Khusus Dekan');
        $this->actingAs($wadek)->get(route('laporan.pdf', ['start_date' => '2026-12-01', 'end_date' => '2026-12-31']))->assertOk()->assertDontSee('SM/VIS/001');

        // Staf TU tetap melihat semua + daftar penerima di detail
        $this->actingAs($tuFak)->get(route('surat-masuk.show', $sm->id_surat_masuk))
            ->assertOk()
            ->assertSee('Dekan Vis');
    }

    public function test_edit_penerima_dan_kunci_setelah_disposisi_atau_arsip(): void
    {
        Mail::fake();

        $fakultas = Unit::where('level', 'fakultas')->firstOrFail();
        $tuFak = $this->makeUser($fakultas->id_unit, 3, 'Staf TU Edit', 'tu.edit.'.uniqid().'@uinssc.ac.id');
        $dekan = $this->makeUser($fakultas->id_unit, 4, 'Dekan Edit', 'dekan.edit.'.uniqid().'@uinssc.ac.id');
        $wadek = $this->makeUser($fakultas->id_unit, 4, 'Wadek Edit', 'wadek.edit.'.uniqid().'@uinssc.ac.id');

        $this->actingAs($tuFak)->post(route('surat-masuk.store'), [
            'no_surat_asal' => 'SM/EDIT/001',
            'tanggal_surat' => '2026-12-01',
            'tanggal_terima' => '2026-12-01',
            'asal_surat' => 'Instansi Luar',
            'perihal' => 'Surat Edit Penerima',
            'penerima_ids' => [$dekan->id_user],
        ]);

        $sm = SuratMasuk::where('no_surat_asal', 'SM/EDIT/001')->firstOrFail();

        // Ubah penerima dari Dekan ke Wadek sebelum disposisi/arsip
        $this->actingAs($tuFak)->put(route('surat-masuk.update', $sm->id_surat_masuk), [
            'no_surat_asal' => 'SM/EDIT/001',
            'tanggal_surat' => '2026-12-01',
            'tanggal_terima' => '2026-12-01',
            'asal_surat' => 'Instansi Luar',
            'perihal' => 'Surat Edit Penerima',
            'id_unit' => $fakultas->id_unit,
            'penerima_ids' => [$wadek->id_user],
        ])->assertRedirect(route('surat-masuk.show', $sm->id_surat_masuk));

        // Dekan kehilangan akses dan notifikasi belum dibacanya dihapus
        $this->actingAs($dekan)->get(route('surat-masuk.show', $sm->id_surat_masuk))->assertStatus(403);
        $this->assertFalse(Notifikasi::where('user_id', $dekan->id_user)->where('url', 'like', '%surat-masuk/'.$sm->id_surat_masuk.'%')->where('is_read', false)->exists());

        // Wadek mendapat akses dan notifikasi baru
        $this->actingAs($wadek)->get(route('surat-masuk.show', $sm->id_surat_masuk))->assertOk();

        // Setelah didisposisikan, edit penerima ditolak (403)
        Disposisi::create([
            'id_surat_masuk' => $sm->id_surat_masuk,
            'dari_user_id' => $wadek->id_user,
            'instruksi' => 'Tindak lanjuti',
            'status_disposisi' => 'dikirim',
        ]);

        $this->actingAs($tuFak)->put(route('surat-masuk.update', $sm->id_surat_masuk), [
            'no_surat_asal' => 'SM/EDIT/001',
            'tanggal_surat' => '2026-12-01',
            'tanggal_terima' => '2026-12-01',
            'asal_surat' => 'Instansi Luar',
            'perihal' => 'Surat Edit Penerima',
            'id_unit' => $fakultas->id_unit,
            'penerima_ids' => [$dekan->id_user],
        ])->assertStatus(403);
    }

    public function test_dua_penerima_hanya_satu_bisa_disposisi_dan_regresi_prodi(): void
    {
        Mail::fake();

        $fakultas = Unit::where('level', 'fakultas')->firstOrFail();
        $tuFak = $this->makeUser($fakultas->id_unit, 3, 'Staf TU Disp', 'tu.disp.'.uniqid().'@uinssc.ac.id');
        $dekan = $this->makeUser($fakultas->id_unit, 4, 'Dekan Disp', 'dekan.disp.'.uniqid().'@uinssc.ac.id');
        $wadek = $this->makeUser($fakultas->id_unit, 4, 'Wadek Disp', 'wadek.disp.'.uniqid().'@uinssc.ac.id');

        $this->actingAs($tuFak)->post(route('surat-masuk.store'), [
            'no_surat_asal' => 'SM/DISP/001',
            'tanggal_surat' => '2026-12-01',
            'tanggal_terima' => '2026-12-01',
            'asal_surat' => 'Instansi Luar',
            'perihal' => 'Surat Dua Penerima',
            'penerima_ids' => [$dekan->id_user, $wadek->id_user],
        ]);

        $sm = SuratMasuk::where('no_surat_asal', 'SM/DISP/001')->firstOrFail();
        $sm->update(['dibaca_pada' => now(), 'dibaca_oleh' => $dekan->id_user]);

        // Dekan mendisposisikan
        Disposisi::create([
            'id_surat_masuk' => $sm->id_surat_masuk,
            'dari_user_id' => $dekan->id_user,
            'instruksi' => 'Segera proses',
            'status_disposisi' => 'dikirim',
        ]);

        // Wadek tidak bisa mendisposisikan lagi (403) dan melihat keterangan
        $this->actingAs($wadek)->get(route('disposisi.create', $sm->id_surat_masuk))->assertStatus(403);
        $this->actingAs($wadek)->get(route('surat-masuk.show', $sm->id_surat_masuk))
            ->assertOk()
            ->assertSee('Sudah didisposisikan oleh Dekan Disp')
            ->assertDontSee('Buat Disposisi');

        // Regresi Prodi: form tidak menampilkan Teruskan ke Pimpinan, dan Pimpinan tetap dilarang create (403)
        $prodi = Unit::where('level', 'prodi')->firstOrFail();
        $tuProdi = $this->makeUser($prodi->id_unit, 3, 'Staf TU Prodi Reg', 'tu.prodi.reg.'.uniqid().'@uinssc.ac.id');
        $kaprodi = $this->makeUser($prodi->id_unit, 4, 'Kaprodi Reg', 'kaprodi.reg.'.uniqid().'@uinssc.ac.id');

        $this->actingAs($tuProdi)->get(route('surat-masuk.create'))
            ->assertOk()
            ->assertDontSee('Teruskan ke Pimpinan');

        $this->actingAs($kaprodi)->get(route('surat-masuk.create'))->assertStatus(403);
    }
}
