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

    /** Setelan per toko disimpan dengan kunci "s{id}:{kunci}". Kunci polos = nilai bawaan bersama (cadangan). */
    private static function storeKey($key): string {
        $sid = CurrentStore::id();
        return ($sid && !in_array($key, self::GLOBAL_KEYS, true)) ? "s{$sid}:{$key}" : (string) $key;
    }

    public static function get($key, $default = null) {
        $own = static::storeKey($key);
        if ($own !== $key) {
            $row = static::find($own);
            if ($row) return $row->value !== null && $row->value !== '' ? $row->value : $default;
        }
        $row = static::find($key);
        return $row && $row->value !== null && $row->value !== '' ? $row->value : $default;
    }
    public static function set($key, $value) {
        static::updateOrCreate(['key' => static::storeKey($key)], ['value' => $value]);
    }
}
