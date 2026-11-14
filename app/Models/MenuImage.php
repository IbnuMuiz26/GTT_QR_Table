<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;

/** Gambar menu disimpan di database supaya tidak hilang saat server Render deploy/restart. */
class MenuImage extends Model {
    protected $guarded = [];

    /** Simpan (ganti) gambar slot 1/2 dan kembalikan URL-nya. Gambar dikecilkan max 800px. */
    public static function put(Menu $menu, int $slot, UploadedFile $file): string {
        $raw = file_get_contents($file->getRealPath());
        $mime = 'image/jpeg';
        if (function_exists('imagecreatefromstring') && ($im = @imagecreatefromstring($raw))) {
            $w = imagesx($im); $h = imagesy($im); $max = 800;
            if (max($w, $h) > $max) {
                $r = $max / max($w, $h);
                $im2 = imagecreatetruecolor((int) round($w * $r), (int) round($h * $r));
                imagefill($im2, 0, 0, imagecolorallocate($im2, 255, 255, 255));
                imagecopyresampled($im2, $im, 0, 0, 0, 0, imagesx($im2), imagesy($im2), $w, $h);
                $im = $im2;
            } else {
                $flat = imagecreatetruecolor($w, $h);
                imagefill($flat, 0, 0, imagecolorallocate($flat, 255, 255, 255));
                imagecopy($flat, $im, 0, 0, 0, 0, $w, $h);
                $im = $flat;
            }
            ob_start(); imagejpeg($im, null, 82); $raw = ob_get_clean();
        } else {
            $mime = $file->getMimeType() ?: 'image/jpeg';
        }
        static::updateOrCreate(['menu_id' => $menu->id, 'slot' => $slot], ['mime' => $mime, 'data' => base64_encode($raw)]);
        return '/menu-img/' . $menu->id . '/' . $slot . '?v=' . time();
    }
}
