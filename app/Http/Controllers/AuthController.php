<?php
namespace App\Http\Controllers;
use App\Models\Shift;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
class AuthController extends Controller {
    public function form() {
        // Tanda bahwa sesi ini memang memuat halaman login (dipakai lookup() di bawah).
        session(['login_gate' => time()]);
        return view('login');
    }
    public function login(Request $r) {
        $data = $r->validate(
            ['nik' => 'required|digits:8', 'password' => 'required'],
            ['nik.required' => 'NIK wajib diisi', 'nik.digits' => 'NIK harus 8 digit angka']
        );
        // NIK disimpan di kolom `email` (kolom login bawaan Laravel)
        $cred = ['email' => $data['nik'], 'password' => $data['password']];
        if (!Auth::attempt($cred, $r->boolean('remember'))) {
            return back()->withErrors(['nik' => 'NIK atau password salah'])->onlyInput('nik');
        }
        $user = Auth::user();

        // Pembatasan shift hanya untuk Kasir (grade 3). Staff/Admin bebas login dan berwenang clerek kasir lain.
        if ($user->role === 'karyawan' && (int) $user->grade < 4) {
            $openShift = Shift::current();

            if ($openShift && (int) $openShift->opened_by !== (int) $user->id) {
                Auth::logout();
                $o = $openShift->opener;
                return back()->withErrors(['nik' => 'Masih ada karyawan lain yang sedang bertugas: ' . ($o?->name ?? '-') . ' (NIK ' . ($o?->email ?? '-') . ') sejak ' . $openShift->opened_at->format('d/m H:i') . '. Shift belum ditutup / clerek.'])->onlyInput('nik');
            }

            if (!$openShift) {
                $closedToday = Shift::where('opened_by', $user->id)
                    ->where('status', 'closed')
                    ->whereDate('closed_at', now()->format('Y-m-d'))
                    ->exists();
                if ($closedToday) {
                    Auth::logout();
                    return back()->withErrors(['nik' => 'Anda sudah tutup shift (clerek) hari ini.'])->onlyInput('nik');
                }
                Shift::create(['opened_by' => $user->id, 'opened_at' => now(), 'status' => 'open']);
            }
        }

        $r->session()->regenerate();
        if ((int) $user->grade >= 4) session(['shift_prompt' => true]); // popup shift kasir lupa clerek
        return redirect()->route((int) $user->grade >= 5 ? 'admin.tables' : 'staff.orders');
    }
    /**
     * Isi otomatis nama+grade saat NIK diketik. Hanya untuk browser yang baru memuat halaman login:
     * tanpa sesi dari form() (mis. Postman/curl langsung) ditolak 403, tanpa data apa pun.
     * Dibatasi juga per IP (limiter 'login-lookup'). Frontend tidak berubah: 403/429 membuat kolom nama kosong.
     */
    public function lookup(Request $r) {
        $headers = ['Cache-Control' => 'no-store'];
        $gate = (int) session('login_gate', 0);
        if ($gate === 0 || time() - $gate > 6 * 3600) {
            return response()->json(['found' => false], 403, $headers);
        }
        $nik = (string) $r->query('nik');
        if (!preg_match('/^\d{8}$/', $nik)) return response()->json(['found' => false], 200, $headers);
        $u = \App\Models\User::where('email', $nik)->first();
        if (!$u) return response()->json(['found' => false], 200, $headers);
        return response()->json(['found' => true, 'name' => $u->name, 'grade' => (int) $u->grade], 200, $headers);
    }
    public function logout(Request $r) {
        Auth::logout(); $r->session()->invalidate(); $r->session()->regenerateToken();
        return redirect()->route('login');
    }
}
