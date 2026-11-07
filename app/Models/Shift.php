<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Shift extends Model {
    protected $guarded = [];
    protected $casts = ['opened_at' => 'datetime', 'closed_at' => 'datetime'];
    public function opener() { return $this->belongsTo(User::class, 'opened_by'); }
    public function closer() { return $this->belongsTo(User::class, 'closed_by'); }
    public function orders() { return $this->hasMany(Order::class); }
    public static function current() { return static::where('status', 'open')->latest('opened_at')->first(); }
}
