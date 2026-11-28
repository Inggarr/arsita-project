<?php

namespace Tests\Feature;

use App\Models\PengaturanSurat;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class KopSuratLogoTest extends TestCase
{
    use RefreshDatabase;

    private array $createdFiles = [];

    protected function tearDown(): void
    {
        foreach ($this->createdFiles as $path) {
            if (file_exists($path)) {
                @unlink($path);
            }
        }
        parent::tearDown();
    }

    private function adminUser(): User
    {
        $role = Role::firstOrCreate(
            ['nama_role' => 'admin_rektorat'],
            ['deskripsi' => 'Admin Rektorat']
        );

        return User::factory()->create([
            'id_role' => $role->id_role,
        ]);
    }

    private function baseKopPayload(): array
    {
        return [
            'kop_kementerian' => 'KEMENTERIAN AGAMA RI',
            'kop_nama_instansi' => 'UIN SIBER SYEKH NURJATI CIREBON',
            'kop_singkatan' => 'UINSSC',
            'kop_alamat' => 'Jl. Perjuangan By Pass',
            'kop_kota' => 'Cirebon',
        ];
    }

    public function test_upload_png_putih_menghapus_background_menjadi_transparan(): void
    {
        $tmpPath = sys_get_temp_dir().'/test_logo_white_'.uniqid().'.png';
        $img = imagecreatetruecolor(60, 60);
        $white = imagecolorallocate($img, 255, 255, 255);
        $red = imagecolorallocate($img, 200, 30, 30);
        imagefill($img, 0, 0, $white);
        imagefilledrectangle($img, 20, 20, 40, 40, $red);
        imagepng($img, $tmpPath);
        imagedestroy($img);

        $upload = new UploadedFile($tmpPath, 'logo.png', 'image/png', null, true);

        $response = $this->actingAs($this->adminUser())
            ->put(route('pengaturan.kop-surat.update'), array_merge($this->baseKopPayload(), [
                'kop_logo' => $upload,
            ]));

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $response->assertSessionMissing('warning');

        $savedName = PengaturanSurat::get('kop_logo');
        $this->assertNotNull($savedName);
        $this->assertStringEndsWith('.png', $savedName);
        $this->assertStringNotContainsString('_original', $savedName);

        $processedPath = public_path('uploads/pengaturan/'.$savedName);
        $originalPath = public_path('uploads/pengaturan/'.str_replace('.png', '_original.png', $savedName));
        $this->createdFiles[] = $processedPath;
        $this->createdFiles[] = $originalPath;

        $this->assertFileExists($processedPath);
        $this->assertFileExists($originalPath);

        // Pastikan hasil ter-trim ke ukuran kotak merah (~21x21) dan tidak ada background putih
        $out = imagecreatefrompng($processedPath);
        $this->assertLessThan(60, imagesx($out));
        $center = imagecolorsforindex($out, imagecolorat($out, (int) (imagesx($out) / 2), (int) (imagesy($out) / 2)));
        $this->assertSame(0, $center['alpha']);
        imagedestroy($out);
        @unlink($tmpPath);
    }

    public function test_upload_png_sudah_transparan_tidak_diubah(): void
    {
        $tmpPath = sys_get_temp_dir().'/test_logo_trans_'.uniqid().'.png';
        $img = imagecreatetruecolor(40, 40);
        imagealphablending($img, false);
        imagesavealpha($img, true);
        $trans = imagecolorallocatealpha($img, 0, 0, 0, 127);
        $blue = imagecolorallocatealpha($img, 0, 0, 200, 0);
        imagefill($img, 0, 0, $trans);
        imagefilledrectangle($img, 10, 10, 30, 30, $blue);
        imagepng($img, $tmpPath);
        imagedestroy($img);

        $upload = new UploadedFile($tmpPath, 'logo_trans.png', 'image/png', null, true);

        $response = $this->actingAs($this->adminUser())
            ->put(route('pengaturan.kop-surat.update'), array_merge($this->baseKopPayload(), [
                'kop_logo' => $upload,
            ]));

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $response->assertSessionMissing('warning');

        $savedName = PengaturanSurat::get('kop_logo');
        $this->assertStringContainsString('_original.png', $savedName);

        $this->createdFiles[] = public_path('uploads/pengaturan/'.$savedName);
        @unlink($tmpPath);
    }

    public function test_upload_background_tidak_seragam_menampilkan_warning_tanpa_error_500(): void
    {
        $tmpPath = sys_get_temp_dir().'/test_logo_complex_'.uniqid().'.png';
        $img = imagecreatetruecolor(40, 40);
        imagesetpixel($img, 0, 0, imagecolorallocate($img, 255, 0, 0));
        imagesetpixel($img, 39, 0, imagecolorallocate($img, 0, 255, 0));
        imagesetpixel($img, 0, 39, imagecolorallocate($img, 0, 0, 255));
        imagesetpixel($img, 39, 39, imagecolorallocate($img, 255, 255, 0));
        imagepng($img, $tmpPath);
        imagedestroy($img);

        $upload = new UploadedFile($tmpPath, 'logo_complex.png', 'image/png', null, true);

        $response = $this->actingAs($this->adminUser())
            ->put(route('pengaturan.kop-surat.update'), array_merge($this->baseKopPayload(), [
                'kop_logo' => $upload,
            ]));

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $response->assertSessionHas('warning');

        $savedName = PengaturanSurat::get('kop_logo');
        $this->assertStringContainsString('_original.png', $savedName);

        $this->createdFiles[] = public_path('uploads/pengaturan/'.$savedName);
        @unlink($tmpPath);
    }

    public function test_komponen_kop_surat_merender_css_logo_proporsional(): void
    {
        $html = view('components.kop_surat', [
            'kop' => ['logo_instansi' => 'dummy_logo.png'],
            'subUnit' => 'FAKULTAS ILMU TARBIYAH DAN KEGURUAN',
        ])->render();

        $this->assertStringContainsString('max-height: 95px', $html);
        $this->assertStringContainsString('max-width: 100%', $html);
        $this->assertStringContainsString('width: auto; height: auto', $html);
    }
}
