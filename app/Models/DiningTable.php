<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class DiningTable extends Model {
    use \App\Models\Concerns\BelongsToStore;
    protected $guarded = [];
    public function orders() { return $this->hasMany(Order::class, 'dining_table_id'); }
}
