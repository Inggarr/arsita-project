<?php

namespace Tests\Feature;

use Tests\TestCase;

class SuratKeluarKotaDanTtdTest extends TestCase
{
    public function test_tidak_ada_teks_serang_di_view_surat_keluar(): void
    {
        $files = glob(resource_path('views/surat_keluar/*.blade.php'));
        $this->assertNotEmpty($files);

        foreach ($files as $file) {
            $content = file_get_contents($file);
            $this->assertStringNotContainsString(
                'Serang',
                $content,
                'Masih ditemukan teks "Serang" pada '.basename($file)
            );
        }
    }

    public function test_css_ttd_di_cetak_dan_show_sudah_diperbesar_dan_proporsional(): void
    {
        $cetak = file_get_contents(resource_path('views/surat_keluar/cetak.blade.php'));
        $this->assertStringContainsString('--ttd-ruang : 2.9cm;', $cetak);
        $this->assertStringContainsString('--ttd-max-h : 2.6cm;', $cetak);
        $this->assertStringContainsString('--ttd-max-w : 5.0cm;', $cetak);

        $show = file_get_contents(resource_path('views/surat_keluar/show.blade.php'));
        $this->assertStringContainsString('max-height: 2.6cm; max-width: 5.0cm;', $show);
    }
}
