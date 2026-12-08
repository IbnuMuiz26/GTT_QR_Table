<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;

/** Gambar menu disimpan di database supaya tidak hilang saat server Render deploy/restart. */
class MenuImage extends Model {
    protected $guarded = [];

    /** Simpan (ganti) gambar slot 1-3 dan kembalikan URL-nya. Gambar dikecilkan max 800px. PNG/WebP transparan tetap PNG (untuk tampilan cutout). */
    public static function put(Menu $menu, int $slot, UploadedFile $file): string {
        [$raw, $mime] = static::encode(file_get_contents($file->getRealPath()), $file->getMimeType() ?: 'image/jpeg');
        static::updateOrCreate(['menu_id' => $menu->id, 'slot' => $slot], ['mime' => $mime, 'data' => base64_encode($raw)]);
        return '/menu-img/' . $menu->id . '/' . $slot . '?v=' . time();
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
