<?php
namespace App\Http\Controllers;
use App\Models\Shift;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
class AuthController extends Controller {
    public function form() {
        // Aplikasi terpasang (PWA) selalu dibuka di /login: pengguna yang masih login langsung masuk ke halamannya.
        if ($u = Auth::user()) {
            return redirect()->route((int) $u->grade >= 5 ? 'admin.tables' : 'staff.orders');
        }
        return view('login');
    }
    public function login(Request $r) {
        $data = $r->validate(
            ['kode_toko' => 'required|string|max:12', 'nik' => 'required|digits:8', 'password' => 'required'],
            ['kode_toko.required' => 'Kode toko wajib diisi', 'nik.required' => 'NIK wajib diisi', 'nik.digits' => 'NIK harus 8 digit angka']
        );
        // Kode toko harus milik toko yang terdaftar dan aktif; tanpa itu tidak bisa login.
        $store = \App\Models\Store::byCode($data['kode_toko']);
        if (!$store || !$store->is_active) {
            return back()->withErrors(['nik' => 'Kode toko tidak sesuai. Periksa kembali kode toko.'])->onlyInput('nik', 'kode_toko');
        }
        // NIK disimpan di kolom `email` (kolom login bawaan Laravel)
        $cred = ['email' => $data['nik'], 'password' => $data['password']];
        if (!Auth::attempt($cred, $r->boolean('remember'))) {
            return back()->withErrors(['nik' => 'NIK atau password salah'])->onlyInput('nik');
        }
        $user = Auth::user();

        // Akun terikat satu toko hanya boleh masuk lewat kode tokonya. Admin (grade 5) boleh ke toko mana pun.
        if (!$user->isOwner() && (int) $user->store_id !== (int) $store->id) {
            Auth::logout();
            return back()->withErrors(['nik' => 'Akun ini tidak terdaftar di toko ' . $store->code . '.'])->onlyInput('nik', 'kode_toko');
        }
        $r->session()->put('store_id', $store->id);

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
        if ((int) $user->grade >= 4) session(['shift_prompt' => true, 'shift_ask' => true]); // popup shift kasir lupa clerek dan tanya buka shift
        return redirect()->route((int) $user->grade >= 5 ? 'admin.tables' : 'staff.orders');
    }
    /**
     * Isi otomatis nama+grade saat NIK diketik. POST (NIK tidak ada di URL/log) + token CSRF sesi halaman login,
     * jadi panggilan langsung tanpa memuat /login ditolak (419). Dibatasi per IP (limiter 'login-lookup').
     * Tampilan tidak berubah: 419/429 membuat kolom nama kosong.
     */
    public function lookup(Request $r) {
        $headers = ['Cache-Control' => 'no-store'];
        $nik = (string) $r->input('nik');
        if (!preg_match('/^\d{8}$/', $nik)) return response()->json(['found' => false], 200, $headers);
        // Hanya akun toko yang kodenya valid (atau Admin semua toko) yang ditemukan; akun toko lain tidak dibuka.
        $store = \App\Models\Store::byCode($r->input('kode'));
        if (!$store || !$store->is_active) return response()->json(['found' => false], 200, $headers);
        $u = \App\Models\User::where('email', $nik)->first();
        if (!$u || (!$u->isOwner() && (int) $u->store_id !== (int) $store->id)) return response()->json(['found' => false], 200, $headers);
        return response()->json(['found' => true, 'name' => $u->name, 'grade' => (int) $u->grade], 200, $headers);
    }
    /** Cek kode toko saat diketik di halaman login (hanya valid/tidak + nama toko). */
    public function toko(Request $r) {
        $headers = ['Cache-Control' => 'no-store'];
        $code = strtoupper(trim((string) $r->input('kode')));
        $store = $code !== '' ? \App\Models\Store::byCode($code) : null;
        $valid = $store && $store->is_active;
        $name = $valid ? trim(\App\Support\CurrentStore::using($store->id, fn () => \App\Models\Setting::get('restaurant_name', $store->name))) : null;
        return response()->json(['valid' => (bool) $valid, 'name' => $name], 200, $headers);
    }
    public function logout(Request $r) {
        Auth::logout(); $r->session()->invalidate(); $r->session()->regenerateToken();
        return redirect()->route('login');
    }
}
