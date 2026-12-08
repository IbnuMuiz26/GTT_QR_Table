<?php

namespace App\Http\Controllers;

use App\Models\{Menu, MenuImage, Setting, Store};
use Illuminate\Http\Request;

/** Halaman menu publik (hanya lihat, tanpa keranjang/checkout). Toko ditentukan dari kode toko di URL. */
class MenuBoardController extends Controller
{
    public function index()
    {
        $stores = Store::where('is_active', true)->orderBy('id')->get();
        if ($stores->count() === 1) {
            return redirect()->route('menuboard.show', $stores->first()->code);
        }
        return view('menuboard.index', compact('stores'));
    }

    public function show(string $kode)
    {
        $store = Store::byCode($kode);
        abort_unless($store && $store->is_active, 404);

        $hidden = json_decode((string) Setting::get('board_hidden', '[]'), true) ?: [];
        $items = Menu::where('is_available', true)->whereNotIn('id', $hidden)->orderBy('category')->orderBy('name')->get();
        // Foto PNG transparan (disimpan sebagai image/png) ditampilkan bergaya cutout.
        $png = MenuImage::whereIn('menu_id', $items->pluck('id'))->where('slot', 1)->where('mime', 'image/png')->pluck('menu_id')->flip();
        $menus = $items->map(fn ($m) => [
                'id' => $m->id,
                'name' => $m->name,
                'category' => $m->category ?: 'Umum',
                'price' => (int) $m->price,
                'promo' => ($m->promo_price && $m->promo_price < $m->price) ? (int) $m->promo_price : null,
                'image' => $m->image_url ?: null,
                'cutout' => $m->image_url && isset($png[$m->id]),
                'description' => $m->description ?: null,
            ])->values();

        // "Menu Spesial": menu yang sedang promo; kalau belum ada, tampilkan menu yang punya foto.
        $featured = $menus->filter(fn ($m) => $m['promo'])->pluck('id');
        if ($featured->isEmpty()) {
            $featured = $menus->filter(fn ($m) => $m['image'])->take(8)->pluck('id');
        }

        return view('menuboard.show', [
            'store' => $store,
            'payload' => [
                'store' => ['code' => $store->code, 'name' => $store->name],
                'menus' => $menus,
                'featured' => $featured->values(),
                'showPrice' => Setting::get('board_show_price', '0') === '1', // bawaan: harga disembunyikan
                'text' => (string) Setting::get('board_text', ''),
            ],
        ]);
    }

    /** Pengaturan tampilan menu publik (Staff/Admin): tampil/sembunyi harga, teks, dan menu mana yang ditampilkan. */
    public function form()
    {
        $hidden = json_decode((string) Setting::get('board_hidden', '[]'), true) ?: [];
        return view('admin.board', [
            'store' => \App\Support\CurrentStore::store(),
            'menus' => Menu::orderBy('category')->orderBy('name')->get(['id', 'name', 'category', 'price', 'is_available'])->groupBy(fn ($m) => $m->category ?: 'Umum'),
            'hidden' => array_map('intval', $hidden),
            'showPrice' => Setting::get('board_show_price', '0') === '1',
            'text' => (string) Setting::get('board_text', ''),
        ]);
    }

    public function update(Request $r)
    {
        $d = $r->validate([
            'board_text' => 'nullable|string|max:300',
            'visible' => 'nullable|array',
            'visible.*' => 'integer',
        ], ['board_text.max' => 'Teks maksimal 300 karakter']);
        $all = Menu::pluck('id')->map(fn ($i) => (int) $i)->all();
        $visible = array_map('intval', $d['visible'] ?? []);
        Setting::set('board_hidden', json_encode(array_values(array_diff($all, $visible))));
        Setting::set('board_show_price', $r->boolean('board_show_price') ? '1' : '0');
        Setting::set('board_text', trim((string) ($d['board_text'] ?? '')));
        return back()->with('ok', 'Tampilan menu disimpan');
    }
}
