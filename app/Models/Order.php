<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Order extends Model {
    protected $guarded = [];
    protected static function booted(): void {
        static::creating(function (Order $o) { if (empty($o->store_code)) $o->store_code = \App\Support\StoreCode::code(); });
    }
    protected $casts = ['done_at' => 'datetime', 'paid_at' => 'datetime', 'payment_expires_at' => 'datetime', 'voided_at' => 'datetime'];
    /** Antrean kasir/dapur: hanya pesanan yang sudah lunas dan belum selesai. */
    public function scopeQueue($q) { return $q->where('status', 'pending')->where('payment_status', 'paid'); }
    /** Pesanan bayar-di-kasir yang belum lunas (batas 1 per device). */
    public function scopeOpenCash($q) { return $q->where('payment_method', 'cash')->where('payment_status', 'unpaid')->where('status', 'pending')->where('created_at', '>=', now()->subHours(24)); }
    /** Belum bayar yang masih ditampilkan di kasir: bayar-di-kasir disembunyikan setelah 15 menit (masih bisa dicari, dihapus setelah 24 jam). */
    public function scopeUnpaidVisible($q) {
        return $q->where('payment_status', 'unpaid')->where('status', 'pending')
            ->where(fn ($w) => $w->where('payment_method', '!=', 'cash')->orWhereNull('payment_method')->orWhere('created_at', '>=', now()->subMinutes(15)));
    }
    public function items() { return $this->hasMany(OrderItem::class); }
    public function table() { return $this->belongsTo(DiningTable::class, 'dining_table_id'); }
    public function shift() { return $this->belongsTo(Shift::class); }
    public function voider() { return $this->belongsTo(User::class, 'voided_by'); }
    public function voidAuthorizer() { return $this->belongsTo(User::class, 'void_authorized_by'); }
    public function cashier() { return $this->belongsTo(User::class, 'cashier_id'); }
}
