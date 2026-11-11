<?php
namespace App\Http\Controllers;
use App\Services\WhatsApp;
use App\Models\{DiningTable, Menu, Order, Setting};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
class PublicOrderController extends Controller {
    private function table($token) { return DiningTable::where('token', $token)->where('is_active', true)->firstOrFail(); }
    public function menu($token) {
        $table = $this->table($token);
        $menus = Menu::where('is_available', true)->with('addonGroups.options')->orderBy('category')->orderBy('name')->get();
        return view('order.menu', compact('table', 'menus'));
    }
    public function store(Request $r, $token) {
        $table = $this->table($token);
        $data = $r->validate([
            'customer_name' => 'required|string|max:60', 'note' => 'nullable|string|max:300',
            'customer_phone' => [
                Setting::get('wa_enabled', '0') === '1' ? 'required' : 'nullable', 'string', 'max:25',
                function ($attr, $v, $fail) { if (!WhatsApp::normalize($v)) $fail('Nomor WhatsApp tidak valid. Contoh: 081234567890'); },
            ],
            'items' => 'required|array|min:1',
            'items.*.id' => 'required|integer',
            'items.*.qty' => 'required|integer|min:1|max:50',
            'items.*.options' => 'nullable|array',
            'items.*.options.*' => 'integer',
        ], ['customer_name.required' => 'Nama wajib diisi.', 'customer_phone.required' => 'Nomor WhatsApp wajib diisi.']);
        $menus = Menu::where('is_available', true)->with('addonGroups.options')
            ->whereIn('id', collect($data['items'])->pluck('id'))->get()->keyBy('id');

        $order = DB::transaction(function () use ($data, $menus, $table) {
            $total = 0; $rows = [];
            foreach ($data['items'] as $i) {
                if (!$m = $menus->get($i['id'])) continue;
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
            $o = Order::create([
                'code' => 'ORD' . now()->format('ymd') . strtoupper(Str::random(4)),
                'dining_table_id' => $table->id, 'customer_name' => $data['customer_name'] ?? null,
                'customer_phone' => WhatsApp::normalize($data['customer_phone'] ?? null),
                'note' => $data['note'] ?? null, 'total' => $total,
            ]);
            $o->items()->createMany($rows);
            return $o;
        });
        return redirect()->route('order.success', $order->code);
    }
    public function success($code) {
        $order = Order::with('items', 'table')->where('code', $code)->firstOrFail();
        return view('order.success', compact('order'));
    }
}
