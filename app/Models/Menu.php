<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Menu extends Model {
    use \App\Models\Concerns\BelongsToStore;
    protected $guarded = [];
    public function addonGroups() { return $this->hasMany(MenuAddonGroup::class)->orderBy('sort'); }
}
