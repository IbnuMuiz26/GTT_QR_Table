<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

/** Toko/cabang. Data per toko (menu, meja, karyawan, pesanan, shift, setelan) dipisah lewat kolom store_id. */
class Store extends Model {
    protected $guarded = [];
    protected $casts = ['is_active' => 'boolean'];

    public static function byCode(?string $code): ?self {
        $c = strtoupper(trim((string) $code));
        return $c === '' ? null : static::where('code', $c)->first();
    }
}
