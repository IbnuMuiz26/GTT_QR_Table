<?php
namespace App\Http\Middleware;

use App\Models\{DiningTable, Order, Store};
use App\Support\CurrentStore;
use Closure;
use Illuminate\Http\Request;

/** Halaman pelanggan: toko ditentukan dari meja (QR) atau pesanan yang diakses, bukan dari login. */
class StoreFromRoute
{
    public function handle(Request $r, Closure $next)
    {
        $sid = null;
        if ($o = $r->route('order')) {
            $sid = $o instanceof Order ? $o->store_id : Order::withoutGlobalScopes()->where('code', $o)->value('store_id');
        } elseif ($t = $r->route('token')) {
            $sid = DiningTable::withoutGlobalScopes()->where('token', $t)->value('store_id');
        } elseif ($k = $r->route('kode')) {
            $sid = Store::where('code', strtoupper((string) $k))->value('id');
            abort_unless($sid, 404);
        } elseif ($c = $r->route('code')) {
            $sid = Order::withoutGlobalScopes()->where('code', $c)->value('store_id');
        }
        if ($sid) {
            abort_unless(Store::whereKey($sid)->where('is_active', true)->exists(), 403, 'Toko ini sedang tidak aktif.');
            CurrentStore::set((int) $sid);
        }
        return $next($r);
    }
}
