<?php
namespace App\Http\Middleware;

use App\Models\Store;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Akun Staff/Kasir yang tokonya dinonaktifkan langsung dikeluarkan (bukan hanya diblokir saat login berikutnya). Admin tidak terikat toko. */
class ActiveStoreOnly
{
    public function handle(Request $r, Closure $next)
    {
        $u = Auth::user();
        if ($u && !$u->isOwner() && $u->store_id && !$r->routeIs('logout', 'login')) {
            $active = Store::whereKey($u->store_id)->value('is_active');
            if ($active !== null && !$active) {
                Auth::logout();
                $r->session()->invalidate();
                $r->session()->regenerateToken();
                return redirect()->route('login')->withErrors(['nik' => 'Toko ini sedang tidak aktif. Hubungi Admin.']);
            }
        }
        return $next($r);
    }
}
