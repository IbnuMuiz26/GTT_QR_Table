<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
/** Batasi akses berdasarkan grade minimal: 3 Kasir, 4 Staff, 5 Admin. */
class GradeMiddleware {
    public function handle(Request $request, Closure $next, int $min) {
        abort_unless($request->user() && (int) $request->user()->grade >= $min, 403);
        return $next($request);
    }
}
