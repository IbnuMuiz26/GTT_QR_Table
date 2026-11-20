<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;

/**
 * Kode toko/cabang. Diatur sekali (env STORE_CODE saat instalasi/update), lalu dikunci di tabel settings.
 * Dipakai sebagai awalan kode pesanan dan dicap di kolom orders.store_code / shifts.store_code,
 * sehingga data beberapa cabang bisa dibedakan dan digabung tanpa bentrok.
 */
class StoreCode
{
    public const KEY = 'store_code';
    private static ?string $cached = null;

    /** Huruf besar, hanya A-Z/0-9, 2-6 karakter. Lempar exception kalau tidak valid. */
    public static function normalize(?string $value): string
    {
        $v = strtoupper(trim((string) $value));
        if (!preg_match('/^[A-Z0-9]{2,6}$/', $v)) {
            throw new InvalidArgumentException('Kode toko harus 2-6 karakter huruf/angka tanpa spasi (contoh: GTT, GTT02).');
        }
        return $v;
    }

    /** Kode toko yang berlaku. Pertama kali dipanggil: ambil dari env lalu kunci ke settings. */
    public static function code(): string
    {
        if (self::$cached !== null) return self::$cached;

        $locked = Setting::get(self::KEY);
        $env = self::normalize((string) config('store.code', 'GTT'));

        if ($locked) {
            if ($locked !== $env) {
                Log::warning("STORE_CODE env ($env) berbeda dari kode terkunci ($locked); memakai $locked. Ubah dengan: php artisan store:code $env --force");
            }
            return self::$cached = $locked;
        }

        Setting::set(self::KEY, $env);
        return self::$cached = $env;
    }

    /** Kode terkunci tanpa menulis apa pun (null kalau belum pernah diatur). */
    public static function locked(): ?string
    {
        return Setting::get(self::KEY);
    }

    /** Ganti kode terkunci. Pesanan/shift lama tetap membawa kode lamanya. */
    public static function set(string $value): string
    {
        $v = self::normalize($value);
        Setting::set(self::KEY, $v);
        return self::$cached = $v;
    }

    public static function forget(): void
    {
        self::$cached = null;
    }
}
