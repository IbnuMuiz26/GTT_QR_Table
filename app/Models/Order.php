<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Order extends Model {
    protected $guarded = [];
    protected $casts = ['done_at' => 'datetime', 'paid_at' => 'datetime', 'payment_expires_at' => 'datetime', 'voided_at' => 'datetime'];
    /** Antrean kasir/dapur: hanya pesanan yang sudah lunas dan belum selesai. */
    public function scopeQueue($q) { return $q->where('status', 'pending')->where('payment_status', 'paid'); }
    public function items() { return $this->hasMany(OrderItem::class); }
    public function table() { return $this->belongsTo(DiningTable::class, 'dining_table_id'); }
    public function shift() { return $this->belongsTo(Shift::class); }
    public function cashier() { return $this->belongsTo(User::class, 'cashier_id'); }
}
