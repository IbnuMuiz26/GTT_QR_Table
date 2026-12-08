<?php
namespace App\Support;

use App\Models\{Menu, Setting};

/** Section dan link header halaman menu (/katalog), disimpan per toko di tabel settings. */
class Katalog
{
    public const BAWAAN = ['Nasi & Pasta', 'Camilan', 'Kopi', 'Teh & Soda', 'Creamy & Smoothie'];
    public const LAINNYA = 'Lainnya';

    /** Pembagian awal per id menu (mengikuti foto di public/img/katalog) untuk menu yang masih "Makanan"/"Minuman". */
    private const PETA = [
        'Nasi & Pasta' => [18, 19, 20, 29],
        'Camilan' => [10, 11, 12, 13, 14, 15, 16, 17],
        'Kopi' => [6, 25, 26, 28, 30, 31],
        'Teh & Soda' => [5, 7, 8, 9, 27],
        'Creamy & Smoothie' => [21, 22, 23, 24],
    ];

    public static function sections(): array
    {
        $s = json_decode((string) Setting::get('katalog_sections', ''), true);
        return is_array($s) ? array_values($s) : self::BAWAAN;
    }

    public static function sectionOf(Menu $m, array $sections): string
    {
        if (in_array($m->category, $sections, true)) return $m->category;
        if (in_array($m->category, [null, '', 'Makanan', 'Minuman'], true)) {
            foreach (self::PETA as $nama => $ids) {
                if (in_array($m->id, $ids) && in_array($nama, $sections, true)) return $nama;
            }
        }
        return self::LAINNYA;
    }

    /**
     * Simpan daftar section (urutan = urutan tampil). Tiap baris: ['lama' => nama sebelumnya|null, 'nama' => nama baru].
     * Ganti nama ikut memindahkan produknya.
     */
    public static function saveSections(array $rows): void
    {
        $old = self::sections();
        $rename = [];
        foreach ($rows as $row) {
            if (in_array($row['lama'] ?? null, $old, true)) $rename[$row['lama']] = $row['nama'];
        }
        // Kumpulkan dulu semua perubahan supaya tukar nama (A<->B) tidak saling menimpa.
        $changes = [];
        foreach (Menu::all() as $m) {
            $now = self::sectionOf($m, $old);
            if ($now === self::LAINNYA) continue;
            $new = $rename[$now] ?? $now; // section yang dihapus: nama lama tetap, tampil di "Lainnya"
            if ($new !== $m->category) $changes[$new][] = $m->id;
        }
        foreach ($changes as $nama => $ids) Menu::whereIn('id', $ids)->update(['category' => $nama]);
        Setting::set('katalog_sections', json_encode(array_column($rows, 'nama'), JSON_UNESCAPED_UNICODE));
    }

    /** Nama section yang boleh dipakai produk: semua section ditambah "Lainnya". */
    public static function pilihan(): array
    {
        return [...self::sections(), self::LAINNYA];
    }

    /** Link tombol di header: [['label' => ..., 'url' => ...]]. Belum pernah diatur: dari Maps, Instagram, dan email. */
    public static function links(): array
    {
        $saved = json_decode((string) Setting::get('katalog_links', ''), true);
        if (is_array($saved)) return $saved;
        $maps = Setting::get('katalog_maps', 'https://maps.app.goo.gl/q5fVFgdDW3EvwNnr9');
        $ig = ltrim((string) Setting::get('katalog_ig', 'gerobaktitiktemu'), '@');
        $email = Setting::get('katalog_email', 'gttclubs@gmail.com');
        return array_values(array_filter([
            $maps ? ['label' => 'Lihat lokasi', 'url' => $maps] : null,
            $ig ? ['label' => '@' . $ig, 'url' => "https://www.instagram.com/{$ig}/"] : null,
            $email ? ['label' => $email, 'url' => 'mailto:' . $email] : null,
        ]));
    }

    /** Rapikan isian link; hanya http(s), mailto, dan tel yang diterima. Null bila tidak valid. */
    public static function cleanUrl(string $url): ?string
    {
        $url = trim($url);
        if ($url === '' || preg_match('/\s/', $url)) return null;
        if (filter_var($url, FILTER_VALIDATE_EMAIL)) return 'mailto:' . $url;
        if (preg_match('~^(https?://[^/]+|mailto:.+@.+|tel:\+?[0-9-]+$)~i', $url)) return $url;
        if (preg_match('~^[a-z0-9-]+(\.[a-z0-9-]+)+(/.*)?$~i', $url)) return 'https://' . $url;
        return null;
    }

    /** Jam buka dan tutup ("HH:MM") dari teks seperti "09.00 - 24.00 WIB". */
    public static function hours(string $jam): array
    {
        if (!preg_match('/(\d{1,2})[.:](\d{2})\s*[-–]\s*(\d{1,2})[.:](\d{2})/u', $jam, $m)) return ['', ''];
        return [sprintf('%02d:%02d', $m[1] % 24, $m[2]), sprintf('%02d:%02d', $m[3] % 24, $m[4])];
    }
}
