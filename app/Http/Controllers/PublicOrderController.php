<?php
namespace App\Http\Controllers;
use App\Services\WhatsApp;
use App\Models\{DiningTable, Menu, Order, Setting};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Cache, Cookie, DB};
use Illuminate\Support\Str;
class PublicOrderController extends Controller {
    const LIMIT_MSG = 'Kamu masih punya pesanan yang belum dibayar di kasir. Selesaikan pembayaran atau batalkan dulu sebelum memesan lagi.';

    private function table($token) { return DiningTable::where('token', $token)->where('is_active', true)->firstOrFail(); }

    /** ID perangkat anonim (cookie 1 tahun) untuk membatasi pesanan bayar-di-kasir. */
    private function deviceId(Request $r): string {
        $id = (string) $r->cookie('gtt_device', '');
        if (!preg_match('/^[a-f0-9]{32}$/', $id)) $id = bin2hex(random_bytes(16));
        Cookie::queue('gtt_device', $id, 60 * 24 * 365);
        return $id;
    }

    private function itemRules(): array {
        return [
            'items' => 'required|array|min:1',
            'items.*.id' => 'required|integer',
            'items.*.qty' => 'required|integer|min:1|max:50',
            'items.*.options' => 'nullable|array',
            'items.*.options.*' => 'integer',
        ];
    }

    /** Hitung baris pesanan dan total dari data server (harga tidak dipercaya dari browser). */
    private function priceItems(array $items): array {
        $menus = Menu::where('is_available', true)->with('addonGroups.options')
            ->whereIn('id', collect($items)->pluck('id'))->get()->keyBy('id');
        $total = 0; $rows = [];
        foreach ($items as $i) {
            if (!$m = $menus->get($i['id'])) continue;
            if ($m->isSoldOut()) abort(422, "{$m->name} sedang habis. Hapus dari keranjang lalu coba lagi.");
            $selectedIds = collect($i['options'] ?? []);
            $usePromo = $m->promo_price && $m->promo_price > 0 && $m->promo_price < $m->price;
            $price = $usePromo ? $m->promo_price : $m->price;
            $originalPrice = $m->price;
            $labels = []; $addonDetail = [];
            foreach ($m->addonGroups as $g) {
                $chosen = $g->options->whereIn('id', $selectedIds);
                if ($g->is_required && $chosen->isEmpty()) {
                    abort(422, "Pilihan \"{$g->name}\" wajib dipilih untuk {$m->name}");
                }
                if ($g->type === 'single' && $chosen->count() > 1) {
                    $chosen = $chosen->take(1);
                }
                foreach ($chosen as $opt) {
                    $price += $opt->price; $originalPrice += $opt->price;
                    $labels[] = $opt->name;
                    $addonDetail[] = ['name' => $opt->name, 'price' => $opt->price];
                }
            }
            $name = $m->name . (count($labels) ? ' (' . implode(', ', $labels) . ')' : '');
            $rows[] = ['name' => $name, 'price' => $price, 'original_price' => $originalPrice, 'qty' => $i['qty'], 'addons' => $addonDetail ?: null];
            $total += $price * $i['qty'];
        }
        abort_if(!$rows, 422, 'Menu tidak valid');
        return [$rows, $total];
    }

    /** Sajikan gambar menu dari database (versi ?v= membuat cache browser ikut berganti saat diganti). */
    public function menuImage($menu, $slot) {
        $img = \App\Models\MenuImage::where('menu_id', $menu)->where('slot', $slot)->firstOrFail();
        return response(base64_decode($img->data), 200, ['Content-Type' => $img->mime, 'Cache-Control' => 'public, max-age=31536000, immutable']);
    }

    public function menu($token) {
        $table = $this->table($token);
        $menus = Menu::where('is_available', true)->with('addonGroups.options')->orderBy('category')->orderBy('name')->get();
        // Kategori mengikuti section yang diatur staff (urutan sama; tanpa section di paling akhir).
        $sections = \App\Support\Katalog::sections();
        $menus = $menus->each(fn ($m) => $m->category = \App\Support\Katalog::sectionOf($m, $sections))
            ->sortBy(fn ($m) => ($i = array_search($m->category, $sections, true)) === false ? count($sections) : $i)
            ->values();
        return view('order.menu', compact('table', 'menus'));
    }

    /** Langkah 1: simpan isi keranjang ke sesi, lalu tampilkan ringkasan (belum ada pesanan dibuat). */
    public function checkout(Request $r, $token) {
        $this->table($token);
        if ($open = Order::where('device_id', $this->deviceId($r))->openCash()->latest()->first()) {
            return redirect()->route('order.success', $open->code)->with('info', self::LIMIT_MSG);
        }
        $data = $r->validate($this->itemRules());
        $this->priceItems($data['items']);
        session(['checkout.' . $token => ['items' => array_values($data['items']), 'token' => Str::random(24)]]);
        return redirect()->route('order.summary', $token);
    }

    public function summary(Request $r, $token) {
        $table = $this->table($token);
        if ($open = Order::where('device_id', $this->deviceId($r))->openCash()->latest()->first()) {
            return redirect()->route('order.success', $open->code)->with('info', self::LIMIT_MSG);
        }
        $cart = session('checkout.' . $token);
        if (!$cart) return redirect()->route('order.menu', $token);
        [$rows, $total] = $this->priceItems($cart['items']);
        return view('order.checkout', ['table' => $table, 'rows' => $rows, 'total' => $total, 'items' => $cart['items'], 'submitToken' => $cart['token']]);
    }

    /** Langkah 2: klik Bayar. Pesanan baru dibuat di sini. */
    public function store(Request $r, $token) {
        $table = $this->table($token);
        $data = $r->validate([
            'customer_name' => 'required|string|max:60', 'note' => 'nullable|string|max:300',
            'customer_phone' => [
                Setting::get('wa_enabled', '0') === '1' ? 'required' : 'nullable', 'string', 'max:25',
                function ($attr, $v, $fail) { if (!WhatsApp::normalize($v)) $fail('Nomor WhatsApp tidak valid. Contoh: 081234567890'); },
            ],
            'payment_method' => 'required|in:qris,cash',
            'submit_token' => 'required|string|max:64',
        ] + $this->itemRules(), ['customer_name.required' => 'Nama wajib diisi.', 'customer_phone.required' => 'Nomor WhatsApp wajib diisi.', 'payment_method.required' => 'Pilih metode pembayaran.']);

        // Klik ganda / kirim ulang: arahkan ke pesanan yang sudah dibuat
        $tokenKey = 'order-token:' . $data['submit_token'];
        if ($code = Cache::get($tokenKey)) return redirect()->route('order.success', $code);

        $device = $this->deviceId($r);
        if ($data['payment_method'] === 'cash' && ($open = Order::where('device_id', $device)->openCash()->latest()->first())) {
            return redirect()->route('order.success', $open->code)->with('info', self::LIMIT_MSG);
        }

        [$rows, $total] = $this->priceItems($data['items']);
        $order = DB::transaction(function () use ($data, $rows, $total, $table, $device) {
            $o = Order::create([
                'code' => (\App\Support\CurrentStore::code() ?: \App\Support\StoreCode::code()) . now()->format('ymd') . strtoupper(Str::random(4)),
                'dining_table_id' => $table->id, 'table_name' => $table->name, 'customer_name' => $data['customer_name'],
                'customer_phone' => WhatsApp::normalize($data['customer_phone'] ?? null),
                'note' => $data['note'] ?? null, 'total' => $total,
                'payment_method' => $data['payment_method'], 'device_id' => $device,
            ]);
            $o->items()->createMany($rows);
            return $o;
        });
        Cache::put($tokenKey, $order->code, 900);
        session()->forget('checkout.' . $token);

        // Kirim WA setelah respons terkirim dan di luar transaksi pesanan: kalau WA gagal/eror,
        // pesanan yang sudah tersimpan tidak terpengaruh (sama seperti cashPending/orderPaid).
        if ($order->payment_method === 'cash') {
            dispatch(function () use ($order) {
                if ($o = $order->fresh()) WhatsApp::cashPending($o);
            })->afterResponse();
            return redirect()->route('order.success', $order->code)->with('cart_done', $token);
        }
        // QRIS (belum bayar): kirim link pesanan lewat WA "Saat pesanan dibuat"
        dispatch(function () use ($order) {
            if ($o = $order->fresh()) WhatsApp::orderCreated($o);
        })->afterResponse();
        return redirect()->route('payment.show', $order->code)->with('cart_done', $token);
    }

    public function success($code) {
        $order = Order::with('items', 'table')->where('code', $code)->firstOrFail();
        return view('order.success', compact('order'));
    }
}
