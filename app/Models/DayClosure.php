<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class DayClosure extends Model {
    protected $guarded = [];
    protected $casts = ['closed_date' => 'date', 'closed_at' => 'datetime'];
    public function closer() { return $this->belongsTo(User::class, 'closed_by'); }
}
