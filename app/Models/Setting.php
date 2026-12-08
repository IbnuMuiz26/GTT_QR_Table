<?php
namespace App\Models;
use App\Support\CurrentStore;
use Illuminate\Database\Eloquent\Model;
class Setting extends Model {
    protected $primaryKey = 'key';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $guarded = [];
    public $timestamps = false;

    /** Kunci yang berlaku untuk semua toko (tidak diberi awalan toko). */
    private const GLOBAL_KEYS = ['store_code'];

    /** Setelan per toko disimpan dengan kunci "s{id}:{kunci}". Kunci polos dipakai bila tidak ada toko aktif (login, konsol). */
    private static function storeKey($key): string {
        $sid = CurrentStore::id();
        return ($sid && !in_array($key, self::GLOBAL_KEYS, true)) ? "s{$sid}:{$key}" : (string) $key;
    }

    public static function get($key, $default = null) {
        // Ada toko aktif: hanya baca setelan toko itu (toko baru mulai dari bawaan, token WA tidak terbagi antar toko).
        // Tanpa toko (halaman login, konsol): kunci polos.
        $row = static::find(static::storeKey($key));
        return $row && $row->value !== null && $row->value !== '' ? $row->value : $default;
    }
    /** Seperti get(), tetapi isian yang sengaja dikosongkan tetap kosong (bawaan hanya bila belum pernah disimpan). */
    public static function raw($key, $default = '') {
        $row = static::find(static::storeKey($key));
        return $row ? (string) $row->value : $default;
    }
    public static function set($key, $value) {
        static::updateOrCreate(['key' => static::storeKey($key)], ['value' => $value]);
    }
}
