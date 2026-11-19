<?php
namespace App\Http\Controllers;

use App\Models\{DiningTable, Order, OrderItem, Setting};
use App\Services\WhatsApp;
use Illuminate\Http\Request;

class WaController extends Controller
{
    public function form()
    {
        return view('admin.wa', [
            'enabled'   => Setting::get('wa_enabled', '0') === '1',
            'hasToken'  => (bool) Setting::get('wa_token'),
            'onOrder'   => Setting::get('wa_on_order', '1') === '1',
            'onPaid'    => Setting::get('wa_on_paid', '1') === '1',
            'publicUrl' => Setting::get('wa_public_url', ''),
            'tplOrder'  => Setting::get('wa_tpl_order', WhatsApp::TPL_ORDER),
            'tplCash'   => Setting::get('wa_tpl_cash', WhatsApp::TPL_CASH . WhatsApp::TPL_CASH_QRIS),
            'tplPaid'   => Setting::get('wa_tpl_paid', WhatsApp::TPL_PAID),
            'last'      => Setting::get('wa_last', ''),
            'hasGd'     => function_exists('imagecreatetruecolor'),
        ]);
    }

    public function update(Request $r)
    {
        $d = $r->validate([
            'wa_token'      => 'nullable|string|max:200',
            'wa_public_url' => 'nullable|url|max:200',
            'wa_tpl_order'  => 'nullable|string|max:1000',
            'wa_tpl_paid'   => 'nullable|string|max:1000',
            'wa_tpl_cash'   => 'nullable|string|max:1000',
        ]);
        if (!empty($d['wa_token'])) Setting::set('wa_token', trim($d['wa_token']));
        Setting::set('wa_enabled', $r->boolean('wa_enabled') ? '1' : '0');
        Setting::set('wa_on_order', $r->boolean('wa_on_order') ? '1' : '0');
        Setting::set('wa_on_paid', $r->boolean('wa_on_paid') ? '1' : '0');
        Setting::set('wa_public_url', rtrim((string) ($d['wa_public_url'] ?? ''), '/'));
        Setting::set('wa_tpl_order', $d['wa_tpl_order'] ?? '');
        Setting::set('wa_tpl_cash', $d['wa_tpl_cash'] ?? '');
        Setting::set('wa_tpl_paid', $d['wa_tpl_paid'] ?? '');
        return back()->with('ok', 'Pengaturan WhatsApp disimpan');
    }

    public function test(Request $r)
    {
        $r->validate(['phone' => 'required|string|max:25']);
        $phone = WhatsApp::normalize($r->input('phone'));
        if (!$phone) return back()->withErrors(['phone' => 'Nomor WA tidak valid. Contoh: 08123456789']);
        if (!Setting::get('wa_token')) return back()->withErrors(['phone' => 'Isi token dulu lalu simpan.']);

        $o = (new Order)->forceFill([
            'code' => 'TEST001', 'customer_name' => 'Tes', 'total' => 38000,
            'payment_method' => 'cash', 'cash_received' => 50000, 'cash_change' => 12000,
            'customer_phone' => $phone,
        ]);
        $o->created_at = now();
        $o->setRelation('table', (new DiningTable)->forceFill(['name' => 'Meja 1']));
        $o->setRelation('cashier', null);
        $o->setRelation('items', collect([
            (new OrderItem)->forceFill(['name' => 'Nasi Goreng', 'price' => 20000, 'original_price' => 20000, 'qty' => 1]),
            (new OrderItem)->forceFill(['name' => 'Es Teh', 'price' => 9000, 'original_price' => 9000, 'qty' => 2]),
        ]));

        $lines = WhatsApp::receiptLines($o);
        $png = WhatsApp::linesToPng($lines);
        $fence = "\x60\x60\x60";
        [$ok, $info] = $png
            ? WhatsApp::send($phone, 'Tes WhatsApp dari ' . Setting::get('restaurant_name', 'kasir') . ' (struk contoh terlampir)', $png)
            : WhatsApp::send($phone, "Tes WhatsApp (GD tidak aktif, struk dikirim sebagai teks)\n\n" . $fence . implode("\n", $lines) . $fence);
        Setting::set('wa_last', now()->format('d/m H:i') . ' | TES | ' . ($ok ? 'Terkirim' : 'GAGAL: ' . $info));
        return $ok
            ? back()->with('ok', 'Pesan tes terkirim ke ' . $phone)
            : back()->withErrors(['phone' => 'Gagal kirim: ' . $info]);
    }
}
