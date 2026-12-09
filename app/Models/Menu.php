<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Menu extends Model {
    use \App\Models\Concerns\BelongsToStore;
    protected $guarded = [];
    protected $casts = ['sold_out_on' => 'date'];
    /** Habis hanya berlaku pada hari penandaan; besok otomatis tersedia lagi tanpa ada yang perlu ingat membukanya. */
    public function isSoldOut(): bool { return $this->sold_out_on && $this->sold_out_on->toDateString() === now()->toDateString(); }
    public function addonGroups() { return $this->hasMany(MenuAddonGroup::class)->orderBy('sort'); }
}
