<?php

namespace Tests\Unit;

use App\Support\Cutout;
use PHPUnit\Framework\TestCase;

/** Hapus latar foto produk: hasil bagus bila latar polos, dan tidak pernah merusak bila tidak. */
class CutoutTest extends TestCase
{
    /** Foto sintetis: latar berwarna (dengan sedikit bintik seperti foto sungguhan) + objek elips. */
    private function foto(array $latar, ?array $objek = [200, 40, 40], int $w = 500, int $h = 400, int $cx = 250, int $cy = 200, int $rx = 120, int $ry = 90): string
    {
        mt_srand(1);
        $im = imagecreatetruecolor($w, $h);
        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                $n = mt_rand(-4, 4);
                imagesetpixel($im, $x, $y, imagecolorallocate($im, max(0, min(255, $latar[0] + $n)), max(0, min(255, $latar[1] + $n)), max(0, min(255, $latar[2] + $n))));
            }
        }
        if ($objek) imagefilledellipse($im, $cx, $cy, $rx * 2, $ry * 2, imagecolorallocate($im, ...$objek));
        ob_start();
        imagejpeg($im, null, 88);
        return (string) ob_get_clean();
    }

    /** Alfa GD (0 = buram penuh, 127 = transparan) di titik (x, y). */
    private function alfa($im, int $x, int $y): int
    {
        return (imagecolorat($im, $x, $y) >> 24) & 127;
    }

    public function test_latar_polos_dihapus_dan_objek_tetap(): void
    {
        $png = Cutout::make($this->foto([60, 160, 90]));
        $this->assertNotNull($png);
        $im = imagecreatefromstring($png);
        $w = imagesx($im);
        $h = imagesy($im);

        // Dipotong rapat ke objek (asli 500x400, objek 240x180), dan format PNG bertransparansi.
        $this->assertLessThan(300, $w);
        $this->assertLessThan(230, $h);
        $this->assertSame("\x89PNG", substr($png, 0, 4));
        // Pojok transparan, tengah buram penuh.
        $this->assertSame(127, $this->alfa($im, 0, 0));
        $this->assertSame(127, $this->alfa($im, $w - 1, $h - 1));
        $this->assertSame(0, $this->alfa($im, intdiv($w, 2), intdiv($h, 2)));
    }

    public function test_tidak_ada_sisa_warna_latar_di_tepi(): void
    {
        $im = imagecreatefromstring(Cutout::make($this->foto([60, 160, 90])));
        $hijauBuram = 0;
        for ($y = 0; $y < imagesy($im); $y++) {
            for ($x = 0; $x < imagesx($im); $x++) {
                $c = imagecolorat($im, $x, $y);
                if ((($c >> 24) & 127) > 20) continue; // yang buram saja
                [$r, $g, $b] = [($c >> 16) & 255, ($c >> 8) & 255, $c & 255];
                if ($g > $r + 40 && $g > $b + 20) $hijauBuram++; // hijau latar yang masih buram
            }
        }
        $this->assertSame(0, $hijauBuram, 'Tepi objek tidak boleh menyisakan warna latar.');
    }

    public function test_objek_menyentuh_pinggir_foto_tetap_diproses(): void
    {
        // Objek terpotong di sisi kiri foto.
        $png = Cutout::make($this->foto([60, 160, 90], [200, 40, 40], 500, 400, 40, 200, 200, 120));
        $this->assertNotNull($png);
        $im = imagecreatefromstring($png);
        $this->assertSame(0, $this->alfa($im, 0, intdiv(imagesy($im), 2)), 'Bagian yang menyentuh pinggir tetap buram.');
    }

    public function test_latar_tidak_polos_ditolak(): void
    {
        mt_srand(2);
        $im = imagecreatetruecolor(400, 400);
        for ($y = 0; $y < 400; $y++) for ($x = 0; $x < 400; $x++) {
            imagesetpixel($im, $x, $y, imagecolorallocate($im, mt_rand(0, 255), mt_rand(0, 255), mt_rand(0, 255)));
        }
        ob_start(); imagejpeg($im, null, 90);
        $this->assertNull(Cutout::make((string) ob_get_clean()));
    }

    public function test_foto_polos_tanpa_objek_ditolak(): void
    {
        $this->assertNull(Cutout::make($this->foto([240, 240, 240], null)));
    }

    public function test_objek_memenuhi_bingkai_ditolak(): void
    {
        // Elips raksasa menutupi hampir seluruh foto: tidak ada latar yang bisa dibaca.
        $this->assertNull(Cutout::make($this->foto([60, 160, 90], [200, 40, 40], 500, 400, 250, 200, 400, 330)));
    }

    public function test_objek_warna_mirip_latar_tidak_dipotong_sembarangan(): void
    {
        // Objek abu-abu muda di latar putih: batasnya tidak bisa dipastikan, lebih baik ditolak daripada dipotong rusak.
        $this->assertNull(Cutout::make($this->foto([245, 245, 245], [228, 228, 230])));
    }

    public function test_data_rusak_dan_foto_terlalu_kecil_ditolak(): void
    {
        $this->assertNull(Cutout::make('ini bukan gambar'));
        $this->assertNull(Cutout::make(''));
        $kecil = imagecreatetruecolor(10, 10);
        ob_start(); imagepng($kecil);
        $this->assertNull(Cutout::make((string) ob_get_clean()));
    }

    public function test_info_mutu_terisi(): void
    {
        Cutout::make($this->foto([60, 160, 90]), $info);
        $this->assertArrayHasKey('tepiLemah', $info);
        $this->assertLessThanOrEqual(0.10, $info['tepiLemah']);
    }
}
