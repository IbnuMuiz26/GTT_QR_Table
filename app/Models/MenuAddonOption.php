<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class MenuAddonOption extends Model {
    protected $guarded = [];
    public function group() { return $this->belongsTo(MenuAddonGroup::class, 'group_id'); }
}
