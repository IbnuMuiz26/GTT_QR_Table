<?php
namespace App\Support;

/**
 * Hapus latar foto produk (tanpa AI, hanya GD) untuk tampilan katalog.
 *
 * Cara kerja: warna latar diambil dari pinggir foto, lalu semua area yang bersambung dari pinggir dan
 * warnanya mirip dibuat transparan. Sisa bintik dibuang, tepi dihaluskan, hasil dipotong rapat.
 *
 * Prinsipnya: lebih baik TIDAK membuat cutout daripada membuat cutout yang rusak. Bila latar tidak
 * polos, objek ikut terhapus, atau apa pun terasa janggal, make() mengembalikan null dan katalog
 * memakai foto asli.
 */
class Cutout
{
    /** Sisi terpanjang bahan olahan (px). Foto sudah dikecilkan 800px saat diunggah. */
    public const MAKS = 640;
    /** Batas waktu pengolahan (detik); lewat dari ini dibatalkan supaya unggah tidak menggantung. */
    private const BATAS_DETIK = 10;
    /** Jumlah lapis piksel terluar yang dibersihkan dari warna latar. */
    private const LAPIS = 4;
    /** Bagian tepi "lemah" (lihat pemeriksaan mutu) maksimal. Lebih dari ini: tidak dibuat cutout. */
    private const TEPI_LEMAH_MAKS = 0.10;
    /** Hasil PNG lebih besar dari ini dianggap tidak wajar. */
    private const BATAS_BYTE = 3_000_000;

    /**
     * @param array|null $info Diisi ukuran hasil olahan (untuk uji dan pencarian masalah).
     * @return string|null Data PNG transparan, atau null bila foto tidak cocok / gagal.
     */
    public static function make(string $raw, ?array &$info = null): ?string
    {
        $info = [];
        if (!function_exists('imagecreatefromstring') || !function_exists('imagepng')) return null;
        $t0 = microtime(true);
        try {
            return self::proses($raw, $t0, $info);
        } catch (\Throwable $e) {
            if (function_exists('report')) report($e);
            return null;
        }
    }

    private static function proses(string $raw, float $t0, array &$info): ?string
    {
        $src = @imagecreatefromstring($raw);
        if (!$src) return null;
        imagepalettetotruecolor($src);
        $sw = imagesx($src);
        $sh = imagesy($src);
        if ($sw < 40 || $sh < 40) return null;

        // Kecilkan, dan ratakan ke latar putih (foto yang masuk ke sini tidak transparan).
        $r = min(1, self::MAKS / max($sw, $sh));
        $w = max(1, (int) round($sw * $r));
        $h = max(1, (int) round($sh * $r));
        $im = imagecreatetruecolor($w, $h);
        imagefill($im, 0, 0, imagecolorallocate($im, 255, 255, 255));
        imagecopyresampled($im, $src, 0, 0, 0, 0, $w, $h, $sw, $sh);
        unset($src);

        $n = $w * $h;
        $px = [];
        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) $px[] = imagecolorat($im, $x, $y) & 0xFFFFFF;
        }

        // 1. Warna latar dari cincin pinggir foto (median per kanal).
        $tebal = 3;
        $pinggir = [];
        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                if ($x < $tebal || $y < $tebal || $x >= $w - $tebal || $y >= $h - $tebal) $pinggir[] = $y * $w + $x;
            }
        }
        $rs = $gs = $bs = [];
        foreach ($pinggir as $i) {
            $c = $px[$i];
            $rs[] = $c >> 16;
            $gs[] = ($c >> 8) & 255;
            $bs[] = $c & 255;
        }
        sort($rs); sort($gs); sort($bs);
        $mid = intdiv(count($pinggir), 2);
        $bgR = $rs[$mid]; $bgG = $gs[$mid]; $bgB = $bs[$mid];

        $jarak = static function (int $c) use ($bgR, $bgG, $bgB): float {
            $dr = ($c >> 16) - $bgR;
            $dg = (($c >> 8) & 255) - $bgG;
            $db = ($c & 255) - $bgB;
            return sqrt($dr * $dr + $dg * $dg + $db * $db);
        };

        $dp = [];
        foreach ($pinggir as $i) $dp[] = $jarak($px[$i]);
        sort($dp);
        $p90 = $dp[(int) floor((count($dp) - 1) * 0.9)];
        // Toleransi mengikuti sebaran warna latar (bintik/vinyet), dibatasi supaya objek tidak ikut terhapus.
        $T = max(34.0, min(60.0, $p90 + 10.0));
        $T2 = $T * $T;
        $cocok = 0;
        foreach ($dp as $d) if ($d <= $T) $cocok++;
        if ($cocok / count($dp) < 0.6) return null; // latar tidak polos

        // 2. Isi banjir dari pinggir: piksel mirip latar yang bersambung ke pinggir menjadi transparan.
        $d2 = static function (int $c) use ($bgR, $bgG, $bgB): int {
            $dr = ($c >> 16) - $bgR;
            $dg = (($c >> 8) & 255) - $bgG;
            $db = ($c & 255) - $bgB;
            return $dr * $dr + $dg * $dg + $db * $db;
        };
        $gone = array_fill(0, $n, false);
        $q = [];
        foreach ($pinggir as $i) {
            if (!$gone[$i] && $d2($px[$i]) <= $T2) { $gone[$i] = true; $q[] = $i; }
        }
        for ($head = 0; $head < count($q); $head++) {
            if (($head & 0x3FFF) === 0 && microtime(true) - $t0 > self::BATAS_DETIK) return null;
            $i = $q[$head];
            $x = $i % $w;
            if ($x > 0 && !$gone[$i - 1] && $d2($px[$i - 1]) <= $T2) { $gone[$i - 1] = true; $q[] = $i - 1; }
            if ($x < $w - 1 && !$gone[$i + 1] && $d2($px[$i + 1]) <= $T2) { $gone[$i + 1] = true; $q[] = $i + 1; }
            if ($i >= $w && !$gone[$i - $w] && $d2($px[$i - $w]) <= $T2) { $gone[$i - $w] = true; $q[] = $i - $w; }
            if ($i < $n - $w && !$gone[$i + $w] && $d2($px[$i + $w]) <= $T2) { $gone[$i + $w] = true; $q[] = $i + $w; }
        }
        $hapus = count($q);
        unset($q);
        // Hampir tidak ada yang terhapus = latar tidak terbaca; hampir semua terhapus = objek ikut hilang.
        if ($hapus / $n < 0.06 || $hapus / $n > 0.90) return null;

        // 3. Bagian yang tersisa dipisah per gumpalan. Buang bintik kecil dan sisa latar di pojok.
        $lab = array_fill(0, $n, 0);
        $komp = []; // id => [luas, menyentuhPinggir, jumlahJarak, daftarPiksel]
        $id = 0;
        for ($s = 0; $s < $n; $s++) {
            if ($gone[$s] || $lab[$s]) continue;
            if (microtime(true) - $t0 > self::BATAS_DETIK) return null;
            $id++;
            $lab[$s] = $id;
            $list = [$s];
            $luas = 0; $sentuh = false; $sumD = 0.0;
            for ($k = 0; $k < count($list); $k++) {
                $i = $list[$k];
                $x = $i % $w; $y = intdiv($i, $w);
                $luas++;
                $sumD += $jarak($px[$i]);
                if ($x === 0 || $y === 0 || $x === $w - 1 || $y === $h - 1) $sentuh = true;
                for ($dy = -1; $dy <= 1; $dy++) {
                    $ny = $y + $dy;
                    if ($ny < 0 || $ny >= $h) continue;
                    for ($dx = -1; $dx <= 1; $dx++) {
                        $nx = $x + $dx;
                        if (($dx === 0 && $dy === 0) || $nx < 0 || $nx >= $w) continue;
                        $j = $ny * $w + $nx;
                        if (!$gone[$j] && !$lab[$j]) { $lab[$j] = $id; $list[] = $j; }
                    }
                }
            }
            $komp[$id] = [$luas, $sentuh, $sumD / $luas, $list];
        }
        if (!$komp) return null;
        $terbesar = 0; $luasMaks = 0;
        foreach ($komp as $kid => $k) if ($k[0] > $luasMaks) { $luasMaks = $k[0]; $terbesar = $kid; }
        foreach ($komp as $kid => $k) {
            if ($kid === $terbesar) continue;
            $kecil = $k[0] < $luasMaks * 0.04;
            $sisaLatar = $k[1] && $k[2] < $T * 1.6;
            if ($kecil || $sisaLatar) foreach ($k[3] as $i) $gone[$i] = true;
        }
        unset($lab, $komp);

        // 4. Kotak batas objek (+ jarak tepi) dan pemeriksaan akhir.
        $minX = $w; $minY = $h; $maxX = -1; $maxY = -1; $sisa = 0;
        for ($i = 0; $i < $n; $i++) {
            if ($gone[$i]) continue;
            $sisa++;
            $x = $i % $w; $y = intdiv($i, $w);
            if ($x < $minX) $minX = $x;
            if ($x > $maxX) $maxX = $x;
            if ($y < $minY) $minY = $y;
            if ($y > $maxY) $maxY = $y;
        }
        if ($sisa / $n < 0.03 || $maxX < 0) return null;
        $pad = max(4, (int) round(max($maxX - $minX, $maxY - $minY) * 0.03));
        $x0 = max(0, $minX - $pad); $y0 = max(0, $minY - $pad);
        $x1 = min($w - 1, $maxX + $pad); $y1 = min($h - 1, $maxY + $pad);
        $ow = $x1 - $x0 + 1; $oh = $y1 - $y0 + 1;
        if ($ow < 24 || $oh < 24) return null;

        // Piksel yang bersebelahan (4 arah) dengan area terhapus.
        $tepi = static function (int $i) use ($gone, $w, $n): bool {
            $x = $i % $w;
            return ($x > 0 && $gone[$i - 1]) || ($x < $w - 1 && $gone[$i + 1])
                || ($i >= $w && $gone[$i - $w]) || ($i < $n - $w && $gone[$i + $w]);
        };

        if (microtime(true) - $t0 > self::BATAS_DETIK) return null;

        // Pemeriksaan mutu: tepi sungguhan punya warna yang jelas beda dari latar dalam 3 piksel ke dalam.
        // Bila banyak tepi yang tidak begitu (objek berwarna mirip latar, bayangan, latar bermotif), batas
        // objek tidak bisa dipastikan dan hasilnya compang-camping. Lebih aman memakai foto asli.
        // Batas 0,10 dipilih dari uji 27 foto x 8 jenis latar: yang lolos rata-rata 95% mirip bentuk aslinya.
        $tepiTotal = $tepiLemah = 0;
        $dcache = [];
        for ($y = $y0; $y <= $y1; $y++) {
            for ($x = $x0; $x <= $x1; $x++) {
                $i = $y * $w + $x;
                if ($gone[$i] || !$tepi($i)) continue;
                $tepiTotal++;
                $maks = $dcache[$i] ??= $jarak($px[$i]);
                for ($ny = max(0, $y - 3); $ny <= min($h - 1, $y + 3); $ny++) {
                    for ($nx = max(0, $x - 3); $nx <= min($w - 1, $x + 3); $nx++) {
                        $j = $ny * $w + $nx;
                        if ($gone[$j]) continue;
                        $dj = $dcache[$j] ??= $jarak($px[$j]);
                        if ($dj > $maks) $maks = $dj;
                    }
                }
                if ($maks < $T * 1.7) $tepiLemah++;
            }
        }
        $info = [
            'T' => round($T, 1), 'hapus' => round($hapus / $n, 3), 'sisa' => round($sisa / $n, 3),
            'tepiLemah' => $tepiTotal ? round($tepiLemah / $tepiTotal, 3) : 1,
        ];
        if ($tepiTotal < 30 || $tepiLemah / $tepiTotal > self::TEPI_LEMAH_MAKS) return null;

        // 5. Gambar hasil. Beberapa lapis piksel terluar tercemar warna latar (anti-alias dan blur kompresi JPEG
        //    merembes sekitar 4 piksel). Warnanya diganti warna objek bersih terdekat; transparansi lapis 1
        //    (bersebelahan dengan area terhapus) dihitung dari seberapa besar campuran latarnya.
        $lapis = []; // indeks piksel => 1..LAPIS (jarak ke area terhapus); yang tidak ada = bagian dalam yang bersih
        $depan = [];
        for ($y = $y0; $y <= $y1; $y++) {
            for ($x = $x0; $x <= $x1; $x++) {
                $i = $y * $w + $x;
                if (!$gone[$i] && $tepi($i)) { $lapis[$i] = 1; $depan[] = $i; }
            }
        }
        for ($tingkat = 2; $tingkat <= self::LAPIS; $tingkat++) {
            $berikut = [];
            foreach ($depan as $i) {
                $x = $i % $w; $y = intdiv($i, $w);
                for ($dy = -1; $dy <= 1; $dy++) {
                    for ($dx = -1; $dx <= 1; $dx++) {
                        $nx = $x + $dx; $ny = $y + $dy;
                        if ($nx < 0 || $nx >= $w || $ny < 0 || $ny >= $h) continue;
                        $j = $ny * $w + $nx;
                        if (!$gone[$j] && !isset($lapis[$j])) { $lapis[$j] = $tingkat; $berikut[] = $j; }
                    }
                }
            }
            $depan = $berikut;
        }

        if (microtime(true) - $t0 > self::BATAS_DETIK) return null;

        $out = imagecreatetruecolor($ow, $oh);
        imagealphablending($out, false);
        imagesavealpha($out, true);
        imagefill($out, 0, 0, 127 << 24);

        $radius = self::LAPIS + 4;
        for ($y = $y0; $y <= $y1; $y++) {
            for ($x = $x0; $x <= $x1; $x++) {
                $i = $y * $w + $x;
                if ($gone[$i]) continue;
                $c = $px[$i];
                $lv = $lapis[$i] ?? 0;
                if ($lv === 0) { imagesetpixel($out, $x - $x0, $y - $y0, $c); continue; }

                // Warna objek bersih terdekat (piksel bagian dalam) dalam radius; seri jarak dirata-ratakan.
                $best = PHP_INT_MAX; $fr = $fg = $fb = $fn = 0;
                for ($ny = max(0, $y - $radius); $ny <= min($h - 1, $y + $radius); $ny++) {
                    for ($nx = max(0, $x - $radius); $nx <= min($w - 1, $x + $radius); $nx++) {
                        $j = $ny * $w + $nx;
                        if ($gone[$j] || isset($lapis[$j])) continue;
                        $dj = ($nx - $x) * ($nx - $x) + ($ny - $y) * ($ny - $y);
                        if ($dj > $best) continue;
                        if ($dj < $best) { $best = $dj; $fr = $fg = $fb = $fn = 0; }
                        $fc = $px[$j];
                        $fr += $fc >> 16; $fg += ($fc >> 8) & 255; $fb += $fc & 255; $fn++;
                    }
                }
                $alpha = 1.0; $warna = $c;
                if ($fn > 0) {
                    $fr /= $fn; $fg /= $fn; $fb /= $fn;
                    $vr = $fr - $bgR; $vg = $fg - $bgG; $vb = $fb - $bgB;
                    $vv = $vr * $vr + $vg * $vg + $vb * $vb;
                    if ($vv > 400) { // objek cukup beda dari latar (selisih > 20), campuran bisa dihitung
                        $pr = ($c >> 16) - $bgR; $pg = (($c >> 8) & 255) - $bgG; $pb = ($c & 255) - $bgB;
                        $est = max(0.0, min(1.0, ($pr * $vr + $pg * $vg + $pb * $vb) / $vv)); // porsi objek di piksel ini
                        $bersih = ((int) round($fr) << 16) | ((int) round($fg) << 8) | (int) round($fb);
                        if ($lv === 1) {
                            $alpha = $est >= 0.92 ? 1.0 : $est;
                            $warna = $bersih;
                        } elseif ($est < 0.97) {
                            $warna = $bersih;
                        }
                    }
                }
                if ($alpha < 0.12) continue; // hampir seluruhnya latar
                imagesetpixel($out, $x - $x0, $y - $y0, ((127 - (int) round($alpha * 127)) << 24) | $warna);
            }
        }

        ob_start();
        imagepng($out, null, 6);
        $png = (string) ob_get_clean();
        if ($png === '' || strlen($png) > self::BATAS_BYTE) return null;
        return $png;
    }
}
