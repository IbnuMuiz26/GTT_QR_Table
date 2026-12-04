<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Shift extends Model {
    use \App\Models\Concerns\BelongsToStore;
    protected $guarded = [];
    protected static function booted(): void {
        static::creating(function (Shift $s) { if (empty($s->store_code)) $s->store_code = \App\Support\CurrentStore::codeFor($s->store_id) ?: \App\Support\StoreCode::code(); });
    }
    protected $casts = ['opened_at' => 'datetime', 'closed_at' => 'datetime'];
    public function opener() { return $this->belongsTo(User::class, 'opened_by'); }
    public function closer() { return $this->belongsTo(User::class, 'closed_by'); }
    public function orders() { return $this->hasMany(Order::class); }
    public static function current() { return static::where('status', 'open')->latest('opened_at')->first(); }
}
