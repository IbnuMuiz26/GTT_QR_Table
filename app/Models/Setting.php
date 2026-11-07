<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Setting extends Model {
    protected $primaryKey = 'key';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $guarded = [];
    public $timestamps = false;

    public static function get($key, $default = null) {
        $row = static::find($key);
        return $row && $row->value !== null && $row->value !== '' ? $row->value : $default;
    }
    public static function set($key, $value) {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
    }
}
