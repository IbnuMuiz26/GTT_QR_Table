<?php
namespace App\Http\Controllers;

use App\Models\{Setting, Store};
use App\Support\CurrentStore;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Menu Toko (khusus pemilik): daftar toko, tambah toko, ubah data/kode, dan pilih toko yang sedang dikelola. */
class StoreController extends Controller {
    private function owner(): void { abort_unless(auth()->user()?->isOwner(), 403, 'Hanya pemilik (Admin semua toko) yang bisa mengelola toko.'); }

    private function rules(?Store $store = null): array {
        return [
            'code' => ['required', 'regex:/^[A-Z0-9]{2,6}$/', Rule::unique('stores', 'code')->ignore($store?->id)],
            'name' => 'required|string|max:100',
            'address' => 'nullable|string|max:200',
            'phone' => 'nullable|string|max:50',
        ];
    }
    private const MSG = [
        'code.required' => 'Kode toko wajib diisi', 'code.regex' => 'Kode toko 2-6 karakter huruf/angka tanpa spasi (mis. GTT2)',
        'code.unique' => 'Kode toko sudah dipakai', 'name.required' => 'Nama toko wajib diisi',
    ];

    public function index() {
        $this->owner();
        $stores = Store::orderBy('id')->get();
        $counts = [
            'users' => DB::table('users')->selectRaw('store_id, count(*) c')->groupBy('store_id')->pluck('c', 'store_id'),
            'tables' => DB::table('dining_tables')->selectRaw('store_id, count(*) c')->groupBy('store_id')->pluck('c', 'store_id'),
            'menus' => DB::table('menus')->selectRaw('store_id, count(*) c')->groupBy('store_id')->pluck('c', 'store_id'),
        ];
        return view('admin.toko', ['stores' => $stores, 'counts' => $counts, 'currentId' => CurrentStore::id()]);
    }

    public function store(Request $r) {
        $this->owner();
        $r->merge(['code' => strtoupper(trim((string) $r->input('code')))]);
        $d = $r->validate($this->rules(), self::MSG);
        $store = DB::transaction(function () use ($d) {
            $s = Store::create($d + ['is_active' => true]);
            // Setelan awal toko baru (nama, alamat, telepon); sisanya mengikuti bawaan sampai diubah di Pengaturan
            CurrentStore::using($s->id, function () use ($d) {
                Setting::set('restaurant_name', $d['name']);
                Setting::set('restaurant_address', $d['address'] ?? '');
                Setting::set('contact_phone', $d['phone'] ?? '');
            });
            return $s;
        });
        return back()->with('ok', "Toko {$store->code} dibuat. Klik \"Kelola\" untuk mengisi menu, meja, dan karyawannya.");
    }

    public function update(Request $r, Store $store) {
        $this->owner();
        $r->merge(['code' => strtoupper(trim((string) $r->input('code')))]);
        $d = $r->validate($this->rules($store), self::MSG);
        $active = $r->boolean('is_active');
        if (!$active && $store->is_active && Store::where('is_active', true)->count() <= 1) {
            return back()->withErrors(['is_active' => 'Minimal harus ada satu toko aktif.']);
        }
        $codeChanged = $d['code'] !== $store->code;
        $store->update($d + ['is_active' => $active]);
        CurrentStore::using($store->id, function () use ($d) {
            Setting::set('restaurant_name', $d['name']);
            Setting::set('restaurant_address', $d['address'] ?? '');
            Setting::set('contact_phone', $d['phone'] ?? '');
        });
        $msg = "Toko {$store->code} disimpan.";
        if ($codeChanged) $msg .= ' Kode berubah: atur ulang kode toko di tiap perangkat lewat tombol pengaturan di halaman login. Pesanan lama tetap memakai kode lama.';
        return back()->with('ok', $msg);
    }

    /** Pilih toko yang sedang dikelola (menu, meja, karyawan, laporan, pengaturan ikut toko ini). */
    public function enter(Store $store) {
        $this->owner();
        if (!$store->is_active) return back()->withErrors(['is_active' => 'Toko nonaktif tidak bisa dikelola. Aktifkan dulu.']);
        session(['store_id' => $store->id]);
        return redirect()->route('admin.tables')->with('ok', "Sekarang mengelola toko {$store->code} - {$store->name}.");
    }
}
