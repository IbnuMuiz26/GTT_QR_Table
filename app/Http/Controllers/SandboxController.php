<?php
namespace App\Http\Controllers;

use App\Models\Order;

/** Halaman terpisah (tanpa login/menu) untuk membayar QR sandbox lewat simulator. Hanya bisa dibuka lewat link rahasia. */
class SandboxController extends Controller {
    public function index(string $token) {
        $secret = (string) config('midtrans.sandbox_token');
        abort_if(config('midtrans.is_production') || $secret === '' || !hash_equals($secret, $token), 404);

        $rows = Order::where('payment_method', 'qris')->latest()->limit(100)->get()->map(function ($o) {
            $expired = $o->payment_expires_at && $o->payment_expires_at->isPast();
            $status = match (true) {
                $o->payment_status === 'paid' => 'Settlement',
                $o->payment_status === 'void' => 'Void',
                !$o->payment_qr_url => 'Gagal',
                $expired => 'Expired',
                default => 'Pending',
            };
            return ['o' => $o, 'status' => $status, 'payable' => $status === 'Pending'];
        });
        return response()->view('sandbox', compact('rows'))->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
