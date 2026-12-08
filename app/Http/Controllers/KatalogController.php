<?php
namespace App\Http\Controllers;

use App\Models\{Menu, MenuImage, Setting, Store};
use App\Support\CurrentStore;
use Illuminate\Http\Request;

/** Halaman menu publik (tanpa keranjang/checkout) dan pengaturannya untuk Staff. */
class KatalogController extends Controller
{
    private const URUTAN = ['Nasi & Pasta', 'Camilan', 'Kopi', 'Teh & Soda', 'Creamy & Smoothie'];

    /** Pembagian menu per id (mengikuti foto di public/img/katalog), dipakai bila kategori menu belum salah satu dari URUTAN. */
    private const PETA = [
        'Nasi & Pasta' => [18, 19, 20, 29],
        'Camilan' => [10, 11, 12, 13, 14, 15, 16, 17],
        'Kopi' => [6, 25, 26, 28, 30, 31],
        'Teh & Soda' => [5, 7, 8, 9, 27],
        'Creamy & Smoothie' => [21, 22, 23, 24],
    ];

    private function kategori(Menu $m): string
    {
        if (in_array($m->category, self::URUTAN, true)) return $m->category;
        foreach (self::PETA as $nama => $ids) if (in_array($m->id, $ids)) return $nama;
        return 'Lainnya';
    }

    private const KEYS = ['katalog_judul', 'katalog_tagline', 'katalog_jam', 'katalog_maps', 'katalog_ig', 'katalog_email', 'katalog_hashtag', 'katalog_info'];

    /** Data halaman menu untuk toko aktif (dipakai halaman publik dan pratinjau). */
    private function data(): array
    {
        $store = CurrentStore::store();
        $andalan = array_filter(array_map('intval', explode(',', (string) Setting::get('katalog_andalan', ''))));
        $menus = Menu::where('is_available', true)->orderBy('category')->get()
            ->sortBy(fn ($m) => [$m->category, in_array($m->id, $andalan) ? 0 : 1, $m->name])->values();
        // Foto PNG transparan yang diunggah lewat halaman Menu (disimpan sebagai image/png) juga tampil cutout.
        $png = MenuImage::whereIn('menu_id', $menus->pluck('id'))->where('slot', 1)->where('mime', 'image/png')->pluck('menu_id')->flip();
        return [
            'png' => $png,
            'store' => $store,
            'judul' => Setting::get('katalog_judul', 'Gerobak Titik Temu'),
            'tagline' => Setting::get('katalog_tagline', 'Coffee shop'),
            'jam' => Setting::get('katalog_jam', '09.00 - 24.00 WIB'),
            'maps' => Setting::get('katalog_maps', 'https://maps.app.goo.gl/q5fVFgdDW3EvwNnr9'),
            'ig' => ltrim((string) Setting::get('katalog_ig', 'gerobaktitiktemu'), '@'),
            'email' => Setting::get('katalog_email', 'gttclubs@gmail.com'),
            'hashtag' => Setting::get('katalog_hashtag', '#BeBetterThanCommonPlace'),
            'info' => Setting::get('katalog_info', ''),
            'harga' => Setting::get('katalog_harga', '0') === '1',
            'andalan' => $andalan,
            // Urutan tab tetap; kategori lain menyusul di belakang.
            'groups' => $menus->groupBy(fn ($m) => $this->kategori($m))->sortBy(fn ($list, $cat) => ($i = array_search($cat, self::URUTAN, true)) === false ? count(self::URUTAN) : $i),
            'count' => $menus->count(),
            'min' => $menus->min('price'),
        ];
    }

    public function show($code = null)
    {
        $store = $code
            ? Store::where('code', strtoupper($code))->where('is_active', true)->firstOrFail()
            : Store::where('is_active', true)->orderBy('id')->firstOrFail();
        CurrentStore::set((int) $store->id);
        abort_if(Setting::get('katalog_on', '1') === '0', 404);
        return view('katalog', $this->data());
    }

    public function form()
    {
        $d = $this->data();
        $d['on'] = Setting::get('katalog_on', '1') !== '0';
        $d['menusAll'] = Menu::where('is_available', true)->orderBy('category')->orderBy('name')->get();
        $d['url'] = route('katalog', ['code' => CurrentStore::code()]);
        return view('admin.katalog', $d);
    }

    /** Sakelar 1 klik: tampil/sembunyikan semua harga (bawaan: disembunyikan). */
    public function toggleHarga()
    {
        $on = Setting::get('katalog_harga', '0') === '1';
        Setting::set('katalog_harga', $on ? '0' : '1');
        return back()->with('ok', $on ? 'Harga disembunyikan.' : 'Harga ditampilkan.');
    }

    public function update(Request $r)
    {
        $d = $r->validate([
            'katalog_judul' => 'nullable|string|max:80',
            'katalog_tagline' => 'nullable|string|max:200',
            'katalog_jam' => 'nullable|string|max:80',
            'katalog_maps' => 'nullable|url|max:300',
            'katalog_ig' => ['nullable', 'regex:/^@?[A-Za-z0-9._]{1,30}$/'],
            'katalog_email' => 'nullable|email|max:120',
            'katalog_hashtag' => 'nullable|string|max:60',
            'katalog_info' => 'nullable|string|max:120',
            'andalan' => 'nullable|array',
            'andalan.*' => 'integer',
        ]);
        foreach (self::KEYS as $k) Setting::set($k, trim((string) ($d[$k] ?? '')));
        Setting::set('katalog_on', $r->boolean('katalog_on') ? '1' : '0');
        $ids = Menu::whereIn('id', $d['andalan'] ?? [])->pluck('id')->all();
        Setting::set('katalog_andalan', implode(',', $ids));
        return back()->with('ok', 'Halaman menu disimpan.');
    }
}
