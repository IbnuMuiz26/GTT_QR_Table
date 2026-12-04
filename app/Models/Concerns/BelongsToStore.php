<?php
namespace App\Models\Concerns;

use App\Support\CurrentStore;
use Illuminate\Database\Eloquent\Builder;

/** Data dipisah per toko: query otomatis difilter ke toko aktif, data baru otomatis dicap store_id toko aktif. */
trait BelongsToStore {
    protected static function bootBelongsToStore(): void {
        static::addGlobalScope('store', function (Builder $q) {
            if ($id = CurrentStore::id()) $q->where($q->getModel()->getTable() . '.store_id', $id);
        });
        static::creating(function ($m) {
            if (empty($m->store_id)) $m->store_id = CurrentStore::id();
        });
    }
}
