<?php

namespace App\Support;

/**
 * Kode void tanpa database dan tanpa internet (HMAC-SHA256).
 * kode = HMAC(kunci_rahasia, NIK | KODE_PESANAN | TANGGAL) -> 8 digit.
 * Generator (admin) dan verifikasi (kasir) memakai rumus yang sama di server lokal.
 * Kunci diturunkan dari APP_KEY: jangan ganti APP_KEY kalau tidak perlu.
 */
class VoidCode
{
    private static function key(): string
    {
        return hash('sha256', 'void-code-v1|' . (string) config('app.key'), true);
    }

    public static function make(string $nik, string $orderCode, string $date): string
    {
        $msg = trim($nik) . '|' . strtoupper(trim($orderCode)) . '|' . trim($date);
        $mac = hash_hmac('sha256', $msg, self::key(), true);
        $n = hexdec(bin2hex(substr($mac, 0, 5)));
        return str_pad((string) ($n % 100000000), 8, '0', STR_PAD_LEFT);
    }

    public static function check(string $nik, string $orderCode, string $date, string $code): bool
    {
        $code = (string) preg_replace('/\D/', '', $code);
        return hash_equals(self::make($nik, $orderCode, $date), $code);
    }

    public static function format(string $code): string
    {
        return substr($code, 0, 4) . ' ' . substr($code, 4);
    }
}
