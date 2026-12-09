<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

/** Catatan perubahan Habis/Tersedia. Hanya ditambah, tidak ada fitur ubah atau hapus. */
class MenuStockLog extends Model {
    use \App\Models\Concerns\BelongsToStore;
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = ['created_at' => 'datetime'];
}
