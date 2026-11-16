<?php
namespace App\Http\Middleware;
use App\Models\Shift;
use Closure;
use Illuminate\Http\Request;
/**
 * Kasir (grade < 4) yang tidak punya shift terbuka (sudah clerek, atau shift-nya ditutup Staff/Admin)
 * hanya boleh membuka halaman shift dan EOD. Staff/Admin (grade >= 4) tidak dibatasi.
 */
class ShiftOpenMiddleware {
    const ALLOWED = ['staff.shift', 'staff.shift.print', 'staff.eod.check', 'staff.eod.close'];

    public static function noShift($user): bool {
        return $user && (int) $user->grade < 4
            && !Shift::where('status', 'open')->where('opened_by', $user->id)->exists();
    }

    public function handle(Request $request, Closure $next) {
        if (self::noShift($request->user()) && !$request->routeIs(...self::ALLOWED)) {
            $msg = 'Shift Anda sudah ditutup. Hanya EOD yang bisa dilakukan sampai shift berikutnya.';
            return $request->expectsJson()
                ? response()->json(['ok' => false, 'message' => $msg], 403)
                : redirect()->route('staff.shift')->with('info', $msg);
        }
        return $next($request);
    }
}
