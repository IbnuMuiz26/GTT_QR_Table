<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class MenuAddonGroup extends Model {
    protected $guarded = [];
    public function menu() { return $this->belongsTo(Menu::class); }
    public function options() { return $this->hasMany(MenuAddonOption::class, 'group_id')->orderBy('sort'); }
}
