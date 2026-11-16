<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class OrderItem extends Model {
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = ['addons' => 'array'];

    /** Pecah item jadi nama dasar, harga dasar, dan daftar add-on (harga per unit). */
    public static function split(string $name, $price, $addons): array {
        $addons = is_array($addons) ? array_values(array_filter($addons, 'is_array')) : [];
        if (!$addons) return ['name' => $name, 'price' => (int) $price, 'addons' => []];
        $sum = array_sum(array_map(fn ($a) => (int) ($a['price'] ?? 0), $addons));
        return [
            'name' => trim(preg_replace('/\s*\([^()]*\)\s*$/', '', $name)),
            'price' => max(0, (int) $price - $sum),
            'addons' => $addons,
        ];
    }

    public function getPartsAttribute(): array {
        return self::split($this->name, $this->price, $this->addons);
    }
}
