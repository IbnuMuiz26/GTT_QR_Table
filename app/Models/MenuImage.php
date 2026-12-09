<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use App\Support\Cutout;

/** Gambar menu disimpan di database supaya tidak hilang saat server Render deploy/restart. */
class MenuImage extends Model {
    protected $guarded = [];

    /** Slot khusus untuk versi cutout (latar dihapus) dari foto utama, dipakai halaman menu publik (katalog). */
    public const CUTOUT = 11;

    /** Hasil pembuatan cutout pada put() terakhir untuk slot 1: 'ok', 'gagal', 'transparan', atau null. */
    public static ?string $cutoutHasil = null;

    /** Simpan (ganti) gambar slot 1-3 dan kembalikan URL-nya. Gambar dikecilkan max 800px. PNG/WebP transparan tetap PNG (untuk tampilan cutout). */
    public static function put(Menu $menu, int $slot, UploadedFile $file, bool $cutout = true): string {
        [$raw, $mime] = static::encode(file_get_contents($file->getRealPath()), $file->getMimeType() ?: 'image/jpeg');
        static::updateOrCreate(['menu_id' => $menu->id, 'slot' => $slot], ['mime' => $mime, 'data' => base64_encode($raw)]);
        // Foto utama berganti: cutout-nya dibuat ulang (atau dihapus bila tidak bisa), jangan sampai cutout foto lama tersisa.
        if ($slot === 1) static::$cutoutHasil = $cutout ? static::perbaruiCutout($menu, $raw, $mime) : static::hapusCutout($menu);
        return '/menu-img/' . $menu->id . '/' . $slot . '?v=' . time();
    }

    /**
     * Buat versi cutout dari foto utama yang baru disimpan. Menu customer tetap memakai foto asli; hanya katalog
     * memakai cutout. Tidak pernah melempar error: kegagalan cutout tidak boleh menggagalkan simpan menu.
     * @return string 'ok' | 'gagal' | 'transparan' (sudah transparan, dipakai apa adanya)
     */
    private static function perbaruiCutout(Menu $menu, string $raw, string $mime): string {
        $hapus = fn () => static::where('menu_id', $menu->id)->where('slot', self::CUTOUT)->delete();
        try {
            if ($mime === 'image/png' && function_exists('imagecreatefromstring')) { $hapus(); return 'transparan'; }
            $png = Cutout::make($raw);
            if ($png === null) { $hapus(); return 'gagal'; }
            static::updateOrCreate(['menu_id' => $menu->id, 'slot' => self::CUTOUT], ['mime' => 'image/png', 'data' => base64_encode($png)]);
            return 'ok';
        } catch (\Throwable $e) {
            report($e);
            try { $hapus(); } catch (\Throwable $e2) { report($e2); }
            return 'gagal';
        }
    }

    private static function hapusCutout(Menu $menu): ?string {
        static::where('menu_id', $menu->id)->where('slot', self::CUTOUT)->delete();
        return null;
    }

    /** Centang diubah tanpa ganti foto: buat cutout dari foto utama yang ada (bila belum ada) atau hapus. */
    public static function aturCutout(Menu $menu, bool $on): void {
        if (!$on) { static::hapusCutout($menu); return; }
        if (static::where('menu_id', $menu->id)->where('slot', self::CUTOUT)->exists()) return;
        if (!$img = static::where('menu_id', $menu->id)->where('slot', 1)->first()) return;
        static::$cutoutHasil = static::perbaruiCutout($menu, base64_decode($img->data), $img->mime);
    }

    /** Kalimat tambahan untuk pesan sukses simpan menu; kosong bila foto utama tidak diganti. Membaca sekali lalu mengosongkan. */
    public static function pesanCutout(): string {
        $h = static::$cutoutHasil;
        static::$cutoutHasil = null;
        return match ($h) {
            'ok' => ' Latar foto dihapus.',
            'gagal' => ' Latar foto tidak bisa dihapus, memakai foto asli pada Beranda.',
            default => '',
        };
    }

    /** @return array{0:string,1:string} [data biner, mime] */
    public static function encode(string $raw, string $fallbackMime = 'image/jpeg'): array {
        if (!function_exists('imagecreatefromstring') || !($im = @imagecreatefromstring($raw))) return [$raw, $fallbackMime];
        imagepalettetotruecolor($im);
        $w = imagesx($im); $h = imagesy($im); $max = 800;
        $alpha = static::hasAlpha($im, $w, $h);
        $nw = $w; $nh = $h;
        if (max($w, $h) > $max) { $r = $max / max($w, $h); $nw = (int) round($w * $r); $nh = (int) round($h * $r); }
        $out = imagecreatetruecolor($nw, $nh);
        if ($alpha) {
            imagealphablending($out, false); imagesavealpha($out, true);
            imagefill($out, 0, 0, imagecolorallocatealpha($out, 0, 0, 0, 127));
        } else {
            imagefill($out, 0, 0, imagecolorallocate($out, 255, 255, 255));
        }
        imagecopyresampled($out, $im, 0, 0, 0, 0, $nw, $nh, $w, $h);
        ob_start();
        if ($alpha) imagepng($out, null, 7); else imagejpeg($out, null, 82);
        return [ob_get_clean(), $alpha ? 'image/png' : 'image/jpeg'];
    }

    /** Ada piksel yang (sebagian) transparan? Cuplik jaringan 32x32 supaya cepat. */
    private static function hasAlpha($im, int $w, int $h): bool {
        $sx = max(1, intdiv($w, 32)); $sy = max(1, intdiv($h, 32));
        for ($y = 0; $y < $h; $y += $sy) for ($x = 0; $x < $w; $x += $sx) {
            if (((imagecolorat($im, $x, $y) >> 24) & 0x7F) > 8) return true;
        }
        return false;
    }
}
