<?php
namespace App\Http\Controllers;

use Illuminate\Support\Facades\Storage;
use App\Models\{DiningTable, Menu, Order, Shift, User, MenuAddonGroup, MenuAddonOption, MenuImage, Setting};
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use App\Support\Katalog;
class AdminController extends Controller {
    public function tables() { return view('admin.tables', ['tables' => DiningTable::orderBy('name')->get()]); }
    public function tableStore(Request $r) {
        $d = $r->validate(['name' => 'required|max:50']);
        DiningTable::create($d + ['token' => Str::random(24)]);
        return back()->with('ok', 'Meja/QR ditambahkan');
    }
    public function tableUpdate(Request $r, DiningTable $table) {
        $d = $r->validate(['name' => 'required|max:50']);
        $table->update($d + ['is_active' => $r->boolean('is_active')]);
        if ($r->boolean('regen')) $table->update(['token' => Str::random(24)]);
        return back()->with('ok', 'Meja diupdate');
    }
    public function tableDestroy(DiningTable $table) {
        try { $table->delete(); } catch (\Throwable $e) { return back()->withErrors(['name' => 'Meja sudah punya pesanan, nonaktifkan saja.']); }
        return back()->with('ok', 'Meja dihapus');
    }
    public function qrPrint(Request $r) {
        $q = DiningTable::where('is_active', true)->orderBy('name');
        if ($r->filled('ids')) {
            $ids = array_filter(array_map('intval', explode(',', (string) $r->query('ids'))));
            $q->whereIn('id', $ids);
        }
        return view('admin.qr_print', ['tables' => $q->get()]);
    }

    public function menus() {
        // Tab "Header & Link" (dulu menu Halaman Menu) ada di halaman ini juga.
        if (request('tab') === 'tampilan') return app(KatalogController::class)->form();
        $sections = Katalog::sections();
        $menus = Menu::with('addonGroups.options')->orderBy('category')->orderBy('name')->get();
        // Dikelompokkan per section, urutannya sama dengan halaman publik; produk tanpa section ("Lainnya") paling akhir.
        $groups = $menus->groupBy(fn ($m) => Katalog::sectionOf($m, $sections))
            ->sortBy(fn ($list, $nama) => ($i = array_search($nama, $sections, true)) === false ? count($sections) : $i);
        return view('admin.menus', ['menus' => $menus, 'groups' => $groups, 'sections' => $sections, 'jumlah' => $groups->map->count()]);
    }

    /** Pindahkan beberapa produk sekaligus ke satu section. */
    public function menuMove(Request $r) {
        $d = $r->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer',
            'category' => ['required', Rule::in(Katalog::pilihan())],
        ], [
            'ids.required' => 'Pilih minimal satu produk.',
            'ids.min' => 'Pilih minimal satu produk.',
            'category.required' => 'Pilih section tujuan.',
            'category.in' => 'Section tujuan tidak ada di daftar.',
        ]);
        $n = Menu::whereIn('id', $d['ids'])->update(['category' => $d['category']]);
        return back()->with('ok', $n . ' produk dipindah ke ' . $d['category'] . '.');
    }

    /** Slot foto produk (maksimal 3): slot => [nama isian, kolom]. */
    private const FOTO = [1 => ['image', 'image_url'], 2 => ['image_2', 'image_url_2'], 3 => ['image_3', 'image_url_3']];

    private function menuData(Request $r, ?Menu $menu = null) {
        // Section harus dari daftar (atau Lainnya). Saat edit, kategori lama produk tetap boleh dipertahankan.
        $boleh = array_values(array_filter([...Katalog::pilihan(), $menu?->category], fn ($v) => $v !== null && $v !== ''));
        $d = $r->validate([
            'name' => 'required|max:80',
            'category' => ['required', 'max:40', Rule::in($boleh)],
            'price' => 'required|integer|min:0',
            'promo_price' => 'nullable|integer|min:0',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'image_2' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'image_3' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'description' => 'nullable|string|max:300',
        ], ['category.in' => 'Section tidak ada di daftar. Tambahkan dulu lewat "+ Section baru" atau tab Section.']);

        unset($d['image'], $d['image_2'], $d['image_3']);

        $d['is_available'] = $r->boolean('is_available');

        return $d;
    }

    public function menuStore(Request $r) {
        $d = $this->menuData($r);
        $menu = Menu::create($d);

        foreach (self::FOTO as $slot => [$field, $column]) {
            if ($r->hasFile($field)) {
                $menu->update([$column => MenuImage::put($menu, $slot, $r->file($field))]);
            }
        }

        return back()->with('ok', 'Menu ditambahkan');
    }

    public function menuUpdate(Request $r, Menu $menu) {
        $d = $this->menuData($r, $menu);

        // Upload hanya jika file baru dipilih; jika kosong, gambar lama tetap.
        foreach (self::FOTO as $slot => [$field, $column]) {
            if ($r->hasFile($field)) {
                $d[$column] = MenuImage::put($menu, $slot, $r->file($field));
            } elseif ($slot > 1 && $r->boolean('remove_' . $field)) {
                MenuImage::where('menu_id', $menu->id)->where('slot', $slot)->delete();
                $d[$column] = null;
            }
        }

        $r->validate([
            'addon_groups' => 'nullable|array',
            'addon_groups.*.id' => 'nullable|integer',
            'addon_groups.*.name' => 'required|string|max:60',
            'addon_groups.*.type' => 'required|in:single,multiple',
            'addon_groups.*.is_required' => 'nullable|boolean',
            'addon_groups.*.options' => 'nullable|array',
            'addon_groups.*.options.*.id' => 'nullable|integer',
            'addon_groups.*.options.*.name' => 'required|string|max:60',
            'addon_groups.*.options.*.price' => 'required|integer|min:0',
            'addon_groups.*.options.*.is_default' => 'nullable|boolean',
        ]);

        DB::transaction(function () use ($r, $menu, $d) {
            $menu->update($d);

            $incomingGroups = $r->input('addon_groups', []);

            // Sinkronkan penghapusan: item yang dihapus dari editor ikut dihapus dari DB.
            $keepGroupIds = collect($incomingGroups)
                ->pluck('id')
                ->filter()
                ->map(fn ($id) => (int) $id);

            $menu->addonGroups()
                ->whereNotIn('id', $keepGroupIds->all())
                ->delete();

            foreach ($incomingGroups as $groupData) {
                $groupId = !empty($groupData['id']) ? (int) $groupData['id'] : null;

                if ($groupId) {
                    $group = $menu->addonGroups()->whereKey($groupId)->first();
                    if (!$group) continue;

                    $group->update([
                        'name' => $groupData['name'],
                        'type' => $groupData['type'],
                        'is_required' => !empty($groupData['is_required']),
                    ]);
                } else {
                    $group = $menu->addonGroups()->create([
                        'name' => $groupData['name'],
                        'type' => $groupData['type'],
                        'is_required' => !empty($groupData['is_required']),
                    ]);
                }

                $incomingOptions = $groupData['options'] ?? [];
                $keepOptionIds = collect($incomingOptions)
                    ->pluck('id')
                    ->filter()
                    ->map(fn ($id) => (int) $id);

                $group->options()
                    ->whereNotIn('id', $keepOptionIds->all())
                    ->delete();

                foreach ($incomingOptions as $optionData) {
                    $optionId = !empty($optionData['id']) ? (int) $optionData['id'] : null;

                    if ($optionId) {
                        $option = $group->options()->whereKey($optionId)->first();
                        if (!$option) continue;

                        $option->update([
                            'name' => $optionData['name'],
                            'price' => (int) $optionData['price'],
                            'is_default' => !empty($optionData['is_default']),
                        ]);
                    } else {
                        $group->options()->create([
                            'name' => $optionData['name'],
                            'price' => (int) $optionData['price'],
                            'is_default' => !empty($optionData['is_default']),
                        ]);
                    }
                }
            }
        });

        return back()->with('ok', 'Menu dan tambahan berhasil disimpan');
    }
    public function menuDestroy(Menu $menu) {
        foreach ([$menu->image_url, $menu->image_url_2, $menu->image_url_3] as $url) {
            if ($url && str_starts_with($url, '/storage/')) {
                Storage::disk('public')->delete(substr($url, strlen('/storage/')));
            }
        }
        MenuImage::where('menu_id', $menu->id)->delete();
        $menu->delete();
        return back()->with('ok', 'Menu dihapus');
    }

    public function addonGroupStore(Request $r, Menu $menu) {
        $d = $r->validate(['name' => 'required|max:60', 'type' => 'required|in:single,multiple']);
        $menu->addonGroups()->create($d + ['is_required' => $r->boolean('is_required')]);
        return back()->with('ok', 'Grup tambahan ditambahkan');
    }
    public function addonGroupDestroy(MenuAddonGroup $group) {
        $group->delete();
        return back()->with('ok', 'Grup tambahan dihapus');
    }
    public function addonOptionStore(Request $r, MenuAddonGroup $group) {
        $d = $r->validate(['name' => 'required|max:60', 'price' => 'required|integer|min:0']);
        $group->options()->create($d + ['is_default' => $r->boolean('is_default')]);
        return back()->with('ok', 'Opsi ditambahkan');
    }
    public function addonOptionDestroy(MenuAddonOption $option) {
        $option->delete();
        return back()->with('ok', 'Opsi dihapus');
    }

    public function laporan(Request $r) {
        $r->validate(['date' => 'nullable|date_format:Y-m-d']);
        $date = \App\Support\DayReport::date($r->input('date'));
        return view('admin.laporan', ['date' => $date] + \App\Support\DayReport::build($date));
    }

    public function laporanCetak(Request $r) {
        $r->validate(['date' => 'nullable|date_format:Y-m-d', 'size' => 'nullable|in:kecil,besar']);
        $date = \App\Support\DayReport::date($r->input('date'));
        $size = $r->input('size', 'kecil');
        return view($size === 'besar' ? 'admin.laporan_print_besar' : 'admin.laporan_print_kecil', ['date' => $date] + \App\Support\DayReport::build($date));
    }

    public function voidCodeForm() {
        return view('admin.kode_void', ['result' => null]);
    }
    public function voidCodeGenerate(Request $r) {
        $data = $r->validate([
            'nik' => 'required|digits:8',
            'order_code' => 'required|string|max:40',
            'date' => 'required|date_format:Y-m-d',
        ], [
            'nik.digits' => 'NIK harus 8 digit angka',
            'date.date_format' => 'Tanggal tidak valid',
        ]);
        $user = User::where('email', $data['nik'])->where(fn ($q) => $q->whereNull('store_id')->orWhere('store_id', \App\Support\CurrentStore::id()))->first();
        if (!$user) {
            return back()->withErrors(['nik' => 'NIK tidak terdaftar.'])->withInput();
        }
        $order = Order::with('table')->where('code', strtoupper(trim($data['order_code'])))->first();
        if (!$order) {
            return back()->withErrors(['order_code' => 'Kode pesanan tidak ditemukan.'])->withInput();
        }
        if ($order->status === 'void') {
            return back()->withErrors(['order_code' => 'Pesanan ini sudah di-void.'])->withInput();
        }
        if ($order->payment_method === 'qris') {
            return back()->withErrors(['order_code' => 'Pesanan QRIS tidak bisa di-void di aplikasi. Koordinasikan dengan Admin (refund lewat dashboard Midtrans).'])->withInput();
        }
        $issuer = $r->user();
        $limit = \App\Support\VoidCode::staffLimit();
        if ((int) $issuer->grade < 5 && (int) $order->total > $limit) {
            return back()->withErrors(['order_code' => 'Pesanan ini melebihi batas void Staff (Rp ' . number_format($limit, 0, ',', '.') . '). Kode hanya bisa diterbitkan Admin.'])->withInput();
        }
        $code = \App\Support\VoidCode::format(\App\Support\VoidCode::make($user->email, $order->code, $data['date'], $issuer->email));
        return view('admin.kode_void', ['result' => [
            'code' => $code, 'user' => $user, 'order' => $order, 'date' => $data['date'],
        ]]);
    }

    public function histori(Request $r) {
        $r->validate([
            'start' => 'nullable|date_format:Y-m-d',
            'end' => 'nullable|date_format:Y-m-d',
        ]);
        $start = $r->input('start') ? Carbon::createFromFormat('Y-m-d', $r->input('start'))->startOfDay() : now()->startOfDay();
        $end = $r->input('end') ? Carbon::createFromFormat('Y-m-d', $r->input('end'))->endOfDay() : $start->copy()->endOfDay();
        if ($end->lt($start)) { [$start, $end] = [$end->copy()->startOfDay(), $start->copy()->endOfDay()]; }
        $orders = Order::with('table', 'items', 'voider', 'voidAuthorizer')->whereBetween('created_at', [$start, $end])->latest()->get();
        return view('admin.histori', compact('orders', 'start', 'end'));
    }

    /** Admin (grade 5) mengelola semua akun. Staff (grade 4) hanya akun Kasir di tokonya sendiri, dan dirinya sendiri. */
    private function canManageUser(User $u): bool {
        $me = auth()->user();
        if ($me->isOwner()) return true;
        if ($u->id === $me->id) return true;
        return $u->store_id !== null && (int) $u->store_id === (int) $me->store_id && (int) $u->grade <= 3;
    }
    /** Grade yang boleh diberikan: Staff hanya 3-4, Admin 3-5. */
    private function gradeRule(): string { return auth()->user()->isOwner() ? 'required|in:3,4,5' : 'required|in:3,4'; }
    public function karyawan() {
        $me = auth()->user();
        $users = User::with('store')->orderByDesc('id')
            ->when(!$me->isOwner(), fn ($q) => $q->where('store_id', $me->store_id))
            ->when($me->isOwner(), fn ($q) => $q->where(fn ($w) => $w->whereNull('store_id')->orWhere('store_id', \App\Support\CurrentStore::id())))
            ->get();
        $manageIds = $users->filter(fn ($u) => $this->canManageUser($u))->pluck('id')->all();
        return view('admin.karyawan', compact('users', 'manageIds'));
    }
    public function karyawanStore(Request $r) {
        $data = $r->validate([
            'name' => 'required|max:80', 'nik' => 'required|digits:8|unique:users,email',
            'password' => 'required|digits:6', 'grade' => $this->gradeRule(),
        ], $this->karyawanMessages());
        User::forceCreate([
            'name' => $data['name'], 'email' => $data['nik'], 'password' => bcrypt($data['password']),
            'role' => $data['grade'] == 3 ? 'karyawan' : 'admin', 'grade' => $data['grade'],
            'store_id' => (int) $data['grade'] >= 5 ? null : \App\Support\CurrentStore::id(), // Admin = semua toko; lainnya terikat toko aktif
        ]);
        return back()->with('ok', 'Akun baru ditambahkan');
    }
    public function karyawanUpdate(Request $r, User $karyawan) {
        abort_unless($this->canManageUser($karyawan), 403);
        $data = $r->validate([
            'name' => 'required|max:80', 'nik' => 'required|digits:8|unique:users,email,' . $karyawan->id,
            'password' => 'nullable|digits:6', 'grade' => $this->gradeRule(),
        ], $this->karyawanMessages());
        if ($err = $this->lastHolderError($karyawan, (int) $data['grade'])) return back()->withErrors(['karyawan' => $err])->withInput();
        $update = [
            'name' => $data['name'], 'email' => $data['nik'], 'grade' => $data['grade'],
            'role' => $data['grade'] == 3 ? 'karyawan' : 'admin',
        ];
        if (!empty($data['password'])) $update['password'] = bcrypt($data['password']);
        // Admin = semua toko; diturunkan jadi Staff/Kasir -> ikat ke toko aktif; dinaikkan jadi Admin -> semua toko.
        if ((int) $data['grade'] >= 5) $update['store_id'] = null;
        elseif ($karyawan->store_id === null) $update['store_id'] = \App\Support\CurrentStore::id();
        $karyawan->update($update);
        return back()->with('ok', 'Data akun diupdate');
    }
    private function karyawanMessages(): array {
        return [
            'nik.required' => 'NIK wajib diisi',
            'nik.digits' => 'NIK harus 8 digit angka',
            'nik.unique' => 'NIK sudah terdaftar',
            'password.required' => 'Password wajib diisi',
            'password.digits' => 'Password harus 6 digit angka',
        ];
    }
    /**
     * Cegah akun kunci: tiap toko wajib punya minimal 1 Staff (grade 4) dan harus ada minimal 1 Admin (grade 5).
     * $newGrade = grade baru bila diubah, null bila akun dihapus.
     */
    private function lastHolderError(User $u, ?int $newGrade): ?string {
        $g = (int) $u->grade;
        if ($newGrade === $g) return null;
        if ($g === 4 && User::where('grade', 4)->where('store_id', $u->store_id)->where('id', '!=', $u->id)->doesntExist()) {
            return 'Toko harus punya minimal 1 Staff (Grade 4). Tambahkan Staff lain dulu.';
        }
        if ($g >= 5 && User::where('grade', '>=', 5)->where('id', '!=', $u->id)->doesntExist()) {
            return 'Harus ada minimal 1 Admin (Grade 5). Tambahkan Admin lain dulu.';
        }
        return null;
    }
    public function karyawanDestroy(User $karyawan) {
        abort_unless($this->canManageUser($karyawan), 403);
        if ($err = $this->lastHolderError($karyawan, null)) return back()->withErrors(['karyawan' => $err]);
        if ($karyawan->id === auth()->id()) {
            return back()->withErrors(['karyawan' => 'Tidak bisa menghapus akun sendiri yang sedang login.']);
        }
        $karyawan->delete();
        return back()->with('ok', 'Akun dihapus');
    }

    public function pengaturanForm() {
        return view('admin.pengaturan', [
            'store' => \App\Support\CurrentStore::store(),
            'restaurant_name' => Setting::get('restaurant_name', "Gerobak TITIKTEMU"),
            'restaurant_address' => Setting::get('restaurant_address', ''),
            'contact_phone' => Setting::get('contact_phone', ''),
            'tax_percent' => Setting::get('tax_percent', '0'),
            'mode' => Setting::get('theme_mode', 'default'),
            'color1' => Setting::get('theme_color1', '#0f172a'),
            'color2' => Setting::get('theme_color2', '#0f172a'),
            'gradient' => Setting::get('theme_gradient', '0') === '1',
            'qr_expiry' => Setting::get('qr_expiry_minutes', '15'),
            'void_limit' => Setting::get('void_limit_staff', '100000'),
            'sound_mode' => Setting::get('order_sound_mode', 'tts'),
            'sound_text' => Setting::get('order_sound_text', 'Ada pesanan masuk, cek aplikasi sekarang'),
            'sound_file' => Setting::get('order_sound_file', ''),
        ]);
    }
    public function pengaturanUpdate(Request $r) {
        $d = $r->validate([
            'restaurant_name' => 'nullable|string|max:100',
            'restaurant_address' => 'nullable|string|max:200',
            'contact_phone' => 'nullable|string|max:50',
            'tax_percent' => 'nullable|numeric|min:0|max:100',
            'theme_mode' => 'required|in:default,orange,clean,custom',
            'theme_color1' => 'nullable|string|max:20',
            'theme_color2' => 'nullable|string|max:20',
        ]);
        Setting::set('restaurant_name', $d['restaurant_name'] ?? '');
        Setting::set('restaurant_address', $d['restaurant_address'] ?? '');
        Setting::set('contact_phone', $d['contact_phone'] ?? '');
        Setting::set('tax_percent', $d['tax_percent'] ?? '0');
        // Nama/alamat/telepon juga dicatat di data toko (daftar di menu Toko)
        if ($sid = \App\Support\CurrentStore::id()) {
            $upd = ['address' => $d['restaurant_address'] ?? null, 'phone' => $d['contact_phone'] ?? null];
            if (!empty($d['restaurant_name'])) $upd['name'] = $d['restaurant_name'];
            \App\Models\Store::whereKey($sid)->update($upd);
        }
        Setting::set('theme_mode', $d['theme_mode']);
        if (!empty($d['theme_color1'])) Setting::set('theme_color1', $d['theme_color1']);
        if (!empty($d['theme_color2'])) Setting::set('theme_color2', $d['theme_color2']);
        Setting::set('theme_gradient', $r->boolean('theme_gradient') ? '1' : '0');
        $x = $r->validate([
            'qr_expiry_minutes' => 'nullable|integer|min:1|max:120',
            'void_limit_staff' => 'nullable|integer|min:0|max:100000000',
            'sound_mode' => 'nullable|in:tts,file',
            'sound_text' => 'nullable|string|max:160',
            'sound_file' => 'nullable|file|max:1024',
        ], ['qr_expiry_minutes.*' => 'Durasi QR harus 1-120 menit', 'sound_file.max' => 'File suara maksimal 1 MB']);
        if (!empty($x['qr_expiry_minutes'])) Setting::set('qr_expiry_minutes', (string) $x['qr_expiry_minutes']);
        if (isset($x['void_limit_staff']) && $r->user()->isOwner()) Setting::set('void_limit_staff', (string) $x['void_limit_staff']);
        $oldSound = (string) Setting::get('order_sound_file', '');
        $dropOld = function () use ($oldSound) {
            if ($oldSound) Storage::disk('public')->delete(ltrim(preg_replace('#^/storage/#', '', $oldSound), '/'));
        };
        if ($r->hasFile('sound_file')) {
            $f = $r->file('sound_file');
            $ext = strtolower($f->getClientOriginalExtension());
            $mime = (string) $f->getMimeType();
            $okMime = str_starts_with($mime, 'audio/') || in_array($mime, ['video/mp4', 'video/webm', 'application/ogg'], true);
            if (!in_array($ext, ['mp3', 'wav', 'ogg', 'oga', 'm4a', 'aac', 'webm'], true) || !$okMime) {
                return back()->withErrors(['sound_file' => 'File suara ditolak: format harus mp3, wav, ogg, m4a, aac, atau webm.'])->withInput();
            }
            $path = $f->storeAs('sounds', 'order-' . time() . '.' . $ext, 'public');
            Setting::set('order_sound_file', '/storage/' . $path);
            $dropOld();
        } elseif ($r->boolean('sound_remove')) {
            Setting::set('order_sound_file', '');
            $dropOld();
        }
        $mode = $x['sound_mode'] ?? 'tts';
        $warn = '';
        if ($mode === 'file' && !Setting::get('order_sound_file')) {
            $mode = 'tts';
            $warn = ' (mode file diganti ke teks karena belum ada file suara)';
        }
        Setting::set('order_sound_mode', $mode);
        Setting::set('order_sound_text', trim((string) ($x['sound_text'] ?? '')) ?: 'Ada pesanan masuk, cek aplikasi sekarang');
        return back()->with('ok', 'Pengaturan disimpan' . $warn);
    }
}
