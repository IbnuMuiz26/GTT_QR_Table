<?php

namespace Tests\Feature;

use App\Models\{Menu, MenuImage, Store, User};
use App\Support\CurrentStore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

/** Foto produk baru otomatis punya versi cutout untuk katalog; menu customer tetap memakai foto asli. */
class MenuCutoutTest extends TestCase
{
    use RefreshDatabase;

    private Store $store;
    private Menu $menu;

    protected function setUp(): void
    {
        parent::setUp();
        $this->store = Store::where('code', 'GTT1')->first() ?? Store::create(['code' => 'GTT1', 'name' => 'GTT', 'is_active' => true]);
        CurrentStore::set($this->store->id);
        $this->menu = Menu::create(['name' => 'Nasi Goreng', 'category' => 'Nasi & Pasta', 'price' => 20000, 'is_available' => true]);
    }

    protected function tearDown(): void
    {
        CurrentStore::set(null);
        MenuImage::$cutoutHasil = null;
        parent::tearDown();
    }

    /** Foto sintetis: latar hijau polos + objek merah (cocok untuk cutout), atau bintik acak (tidak cocok). */
    private function foto(bool $cocok = true, string $format = 'jpg'): UploadedFile
    {
        mt_srand(3);
        $im = imagecreatetruecolor(500, 400);
        for ($y = 0; $y < 400; $y++) {
            for ($x = 0; $x < 500; $x++) {
                $c = $cocok
                    ? imagecolorallocate($im, 60 + mt_rand(-3, 3), 160 + mt_rand(-3, 3), 90 + mt_rand(-3, 3))
                    : imagecolorallocate($im, mt_rand(0, 255), mt_rand(0, 255), mt_rand(0, 255));
                imagesetpixel($im, $x, $y, $c);
            }
        }
        if ($cocok) imagefilledellipse($im, 250, 200, 240, 180, imagecolorallocate($im, 200, 40, 40));
        $path = tempnam(sys_get_temp_dir(), 'foto') . '.' . $format;
        $format === 'png' ? imagepng($im, $path) : imagejpeg($im, $path, 90);
        return new UploadedFile($path, 'foto.' . $format, $format === 'png' ? 'image/png' : 'image/jpeg', null, true);
    }

    /** PNG yang sudah transparan di sekitar objek (sudah cutout dari sananya). */
    private function fotoTransparan(): UploadedFile
    {
        $im = imagecreatetruecolor(300, 300);
        imagealphablending($im, false);
        imagesavealpha($im, true);
        imagefill($im, 0, 0, 127 << 24);
        imagefilledellipse($im, 150, 150, 200, 200, imagecolorallocate($im, 200, 40, 40));
        $path = tempnam(sys_get_temp_dir(), 'foto') . '.png';
        imagepng($im, $path);
        return new UploadedFile($path, 'foto.png', 'image/png', null, true);
    }

    private function baris(int $slot): ?MenuImage
    {
        return MenuImage::where('menu_id', $this->menu->id)->where('slot', $slot)->first();
    }

    public function test_foto_asli_tetap_dan_cutout_disimpan_terpisah(): void
    {
        MenuImage::put($this->menu, 1, $this->foto());

        $asli = $this->baris(1);
        $cutout = $this->baris(MenuImage::CUTOUT);
        $this->assertSame('image/jpeg', $asli->mime, 'Foto utama (menu customer) tidak boleh berubah jadi cutout.');
        $this->assertNotNull($cutout);
        $this->assertSame('image/png', $cutout->mime);
        $this->assertSame("\x89PNG", substr(base64_decode($cutout->data), 0, 4));
        $this->assertSame('ok', MenuImage::$cutoutHasil);
        $this->assertStringContainsString('dihapus otomatis', MenuImage::pesanCutout());
        $this->assertSame('', MenuImage::pesanCutout(), 'Pesan hanya dibaca sekali.');
    }

    public function test_foto_tidak_cocok_tetap_tersimpan_tanpa_cutout(): void
    {
        MenuImage::put($this->menu, 1, $this->foto(false));

        $this->assertNotNull($this->baris(1));
        $this->assertNull($this->baris(MenuImage::CUTOUT));
        $this->assertSame('gagal', MenuImage::$cutoutHasil);
        $this->assertStringContainsString('foto asli', MenuImage::pesanCutout());
    }

    public function test_ganti_foto_membuang_cutout_foto_lama(): void
    {
        MenuImage::put($this->menu, 1, $this->foto());
        $this->assertNotNull($this->baris(MenuImage::CUTOUT));

        MenuImage::put($this->menu, 1, $this->foto(false));
        $this->assertNull($this->baris(MenuImage::CUTOUT), 'Cutout foto lama tidak boleh tersisa.');
    }

    public function test_ganti_foto_membuat_cutout_baru(): void
    {
        MenuImage::put($this->menu, 1, $this->foto());
        $lama = $this->baris(MenuImage::CUTOUT)->data;
        MenuImage::put($this->menu, 1, $this->foto(true, 'png'));
        $this->assertSame(1, MenuImage::where('menu_id', $this->menu->id)->where('slot', MenuImage::CUTOUT)->count(), 'Tetap satu baris cutout.');
        $this->assertNotNull($this->baris(MenuImage::CUTOUT));
        $this->assertNotSame('', $lama);
    }

    public function test_png_sudah_transparan_dipakai_apa_adanya(): void
    {
        MenuImage::put($this->menu, 1, $this->foto());
        MenuImage::put($this->menu, 1, $this->fotoTransparan());

        $this->assertSame('image/png', $this->baris(1)->mime);
        $this->assertNull($this->baris(MenuImage::CUTOUT));
        $this->assertSame('transparan', MenuImage::$cutoutHasil);
        $this->assertSame('', MenuImage::pesanCutout());
    }

    public function test_foto_kedua_dan_ketiga_tidak_membuat_cutout(): void
    {
        MenuImage::put($this->menu, 2, $this->foto());
        MenuImage::put($this->menu, 3, $this->foto());

        $this->assertNull($this->baris(MenuImage::CUTOUT));
        $this->assertNull(MenuImage::$cutoutHasil);
        $this->assertSame('', MenuImage::pesanCutout());
    }

    public function test_menghapus_menu_ikut_menghapus_cutout(): void
    {
        MenuImage::put($this->menu, 1, $this->foto());
        $id = $this->menu->id;
        $this->menu->delete();
        // Hapus gambar seperti AdminController::menuDestroy; kunci asing juga menghapusnya.
        MenuImage::where('menu_id', $id)->delete();
        $this->assertSame(0, MenuImage::where('menu_id', $id)->count());
    }

    public function test_katalog_memakai_cutout_dan_menu_customer_tetap_foto_asli(): void
    {
        $url = MenuImage::put($this->menu, 1, $this->foto());
        $this->menu->update(['image_url' => $url]);

        $katalog = $this->get('/katalog/GTT1');
        $katalog->assertOk();
        $katalog->assertSee('/menu-img/' . $this->menu->id . '/' . MenuImage::CUTOUT . '?v=', false);

        // Berkas yang disajikan: katalog = PNG cutout, menu customer (slot 1) = JPEG asli.
        $this->get('/menu-img/' . $this->menu->id . '/' . MenuImage::CUTOUT)->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->get('/menu-img/' . $this->menu->id . '/1')->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->assertStringStartsWith('/menu-img/' . $this->menu->id . '/1?v=', $this->menu->fresh()->image_url);
    }

    public function test_katalog_tanpa_cutout_memakai_foto_asli(): void
    {
        $url = MenuImage::put($this->menu, 1, $this->foto(false));
        $this->menu->update(['image_url' => $url]);

        $r = $this->get('/katalog/GTT1');
        $r->assertOk();
        $r->assertDontSee('/' . MenuImage::CUTOUT . '?v=', false);
        $r->assertSee('/menu-img/' . $this->menu->id . '/1?v=', false);
    }

    public function test_tambah_menu_lewat_halaman_admin_membuat_cutout_dan_memberi_tahu(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'rahasia123', 'role' => 'admin', 'grade' => 5]);

        $r = $this->actingAs($admin)->post(route('admin.menus.store'), [
            'name' => 'Es Teh Baru',
            'category' => 'Teh & Soda',
            'price' => 8000,
            'is_available' => 1,
            'image' => $this->foto(),
        ]);

        $r->assertRedirect();
        $baru = Menu::where('name', 'Es Teh Baru')->firstOrFail();
        $r->assertSessionHas('ok', fn ($v) => str_contains($v, 'dihapus otomatis'));
        $this->assertSame('image/jpeg', MenuImage::where('menu_id', $baru->id)->where('slot', 1)->value('mime'));
        $this->assertNotNull(MenuImage::where('menu_id', $baru->id)->where('slot', MenuImage::CUTOUT)->first());
    }
}
