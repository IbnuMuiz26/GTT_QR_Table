<?php

namespace App\Http\Controllers;

use App\Models\{Menu, Store};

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

        $menus = Menu::where('is_available', true)->orderBy('category')->orderBy('name')->get()
            ->map(fn ($m) => [
                'id' => $m->id,
                'name' => $m->name,
                'category' => $m->category ?: 'Umum',
                'price' => (int) $m->price,
                'promo' => ($m->promo_price && $m->promo_price < $m->price) ? (int) $m->promo_price : null,
                'image' => $m->image_url ?: null,
                'description' => $m->description ?: null,
            ])->values();

        // "Menu Spesial": menu yang sedang promo; kalau belum ada, tampilkan menu yang punya foto.
        $featured = $menus->filter(fn ($m) => $m['promo'])->pluck('id');
        if ($featured->isEmpty()) {
            $featured = $menus->filter(fn ($m) => $m['image'])->take(8)->pluck('id');
        }

        return view('menuboard.show', [
            'store' => $store,
            'payload' => ['store' => ['code' => $store->code, 'name' => $store->name], 'menus' => $menus, 'featured' => $featured->values()],
        ]);
    }
}
