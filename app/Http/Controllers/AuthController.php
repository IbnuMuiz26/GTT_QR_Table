<?php
namespace App\Http\Controllers;
use App\Models\Shift;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
class AuthController extends Controller {
    public function form() { return view('login'); }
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

        if ($user->role === 'karyawan') {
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
        return redirect()->route($user->role === 'admin' ? 'admin.tables' : 'staff.orders');
    }
    public function lookup(Request $r) {
        $nik = (string) $r->query('nik');
        if (!preg_match('/^\d{8}$/', $nik)) return response()->json(['found' => false]);
        $u = \App\Models\User::where('email', $nik)->first();
        if (!$u) return response()->json(['found' => false]);
        return response()->json(['found' => true, 'name' => $u->name, 'grade' => (int) $u->grade]);
    }
    public function logout(Request $r) {
        Auth::logout(); $r->session()->invalidate(); $r->session()->regenerateToken();
        return redirect()->route('login');
    }
}
