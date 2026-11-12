<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Kode void tanpa database dan tanpa internet (HMAC-SHA256).
 * kode = HMAC(kunci_rahasia, NIK_PEMVOID | KODE_PESANAN | TANGGAL | NIK_PENERBIT) -> 8 digit.
 * NIK penerbit (Staff/Admin yang memberi izin) ikut dalam rumus, jadi saat void bisa diketahui siapa penerbitnya
 * dan dicatat di pesanan. Kunci diturunkan dari APP_KEY: jangan ganti APP_KEY kalau tidak perlu.
 */
class VoidCode
{
    private static function key(): string
    {
        return hash('sha256', 'void-code-v1|' . (string) config('app.key'), true);
    }

    /** Batas nominal pesanan yang boleh di-void/diberi izin void oleh Staff (grade 4). Admin tanpa batas. */
    public static function staffLimit(): int
    {
        return max(0, (int) Setting::get('void_limit_staff', '100000'));
    }

    public static function make(string $nik, string $orderCode, string $date, string $issuerNik): string
    {
        $msg = trim($nik) . '|' . strtoupper(trim($orderCode)) . '|' . trim($date) . '|' . trim($issuerNik);
        $mac = hash_hmac('sha256', $msg, self::key(), true);
        $n = hexdec(bin2hex(substr($mac, 0, 5)));
        return str_pad((string) ($n % 100000000), 8, '0', STR_PAD_LEFT);
    }

    /** Cari penerbit kode di antara kandidat (user grade >= 4). Null kalau kode tidak cocok dengan siapa pun. */
    public static function findIssuer(string $nik, string $orderCode, string $date, string $code, iterable $issuers)
    {
        $code = (string) preg_replace('/\D/', '', $code);
        foreach ($issuers as $u) {
            if (hash_equals(self::make($nik, $orderCode, $date, (string) $u->email), $code)) return $u;
        }
        return null;
    }

    public static function format(string $code): string
    {
        return substr($code, 0, 4) . ' ' . substr($code, 4);
    }
}
