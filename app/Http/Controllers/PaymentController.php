<?php
namespace App\Http\Controllers;
use App\Services\WhatsApp;
use App\Models\Order;
use App\Models\Setting;
use App\Models\Shift;
use App\Support\QrisTools;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Midtrans\Config;
use Midtrans\CoreApi;

class PaymentController extends Controller {
    private function closed(Order $order): bool {
        return in_array($order->payment_status, ['paid', 'void'], true);
    }

    private function createQris(Order $order): bool {
        try {
            if (!config('midtrans.server_key')) {
                Log::channel('stderr')->error('QRIS: MIDTRANS_SERVER_KEY belum diset di environment', ['order' => $order->code]);
                return false;
            }
            QrisTools::setup();
            $minutes = max(1, min(120, (int) Setting::get('qr_expiry_minutes', 15)));
            $midtransId = $order->code . '-' . time();
            $params = [
                'payment_type' => 'qris',
                'transaction_details' => ['order_id' => $midtransId, 'gross_amount' => $order->total],
            ];
            try {
                $charge = CoreApi::charge($params + ['custom_expiry' => ['expiry_duration' => $minutes, 'unit' => 'minute']]);
            } catch (\Throwable $e) {
                $charge = CoreApi::charge($params); // durasi khusus ditolak -> bawaan Midtrans
                $minutes = 15;
            }
            $qrUrl = collect($charge->actions ?? [])->firstWhere('name', 'generate-qr-code')->url ?? null;
            $order->update([
                'midtrans_order_id' => $midtransId,
                'payment_qr_url' => $qrUrl,
                'payment_method' => 'qris',
                'payment_expires_at' => $qrUrl ? now()->addMinutes($minutes) : null,
            ]);
            if (!$qrUrl) {
                Log::channel('stderr')->error('QRIS: respons Midtrans tanpa generate-qr-code', ['order' => $order->code, 'response' => json_encode($charge)]);
            }
            return (bool) $qrUrl;
        } catch (\Throwable $e) {
            Log::channel('stderr')->error('QRIS: charge Midtrans gagal: ' . $e->getMessage(), ['order' => $order->code, 'key' => substr((string) config('midtrans.server_key'), 0, 10) . '… len=' . strlen((string) config('midtrans.server_key')), 'prod' => var_export(config('midtrans.is_production'), true)]);
            report($e);
            return false;
        }
    }

    public function show(Order $order) {
        if ($this->closed($order)) {
            return redirect()->route('order.success', $order->code);
        }
        $needNew = !$order->payment_qr_url || !$order->payment_expires_at || $order->payment_expires_at->isPast();
        if ($needNew) {
            if ($order->payment_qr_url) {
                if (QrisTools::isSettled($order)) {
                    $this->markQrisPaid($order);
                    return redirect()->route('order.success', $order->code);
                }
                QrisTools::cancel($order);
            }
            $this->createQris($order);
            $order->refresh();
        }
        $remaining = $order->payment_expires_at ? max(0, $order->payment_expires_at->timestamp - now()->timestamp) : 0;
        return view('order.pay', compact('order', 'remaining'));
    }

    public function cash(Order $order) {
        if (!$this->closed($order)) {
            if ($order->payment_method !== 'cash' && $order->device_id
                && ($open = Order::where('device_id', $order->device_id)->where('id', '!=', $order->id)->openCash()->latest()->first())) {
                return redirect()->route('order.success', $open->code)->with('info', \App\Http\Controllers\PublicOrderController::LIMIT_MSG);
            }
            if ($order->payment_method === 'qris' && $order->midtrans_order_id) {
                if (QrisTools::isSettled($order)) {
                    $this->markQrisPaid($order);
                    return redirect()->route('order.success', $order->code);
                }
                QrisTools::cancel($order);
            }
            $wasCash = $order->payment_method === 'cash';
            $order->update(['payment_method' => 'cash', 'payment_qr_url' => null, 'payment_expires_at' => null]);
            if (!$wasCash) {
                dispatch(fn () => WhatsApp::cashPending($order->fresh()))->afterResponse();
            }
        }
        return redirect()->route('order.success', $order->code)->with('ok', 'Silakan tunjukkan kode pesanan ke kasir untuk membayar.');
    }

    /** Pelanggan membatalkan pesanan yang belum lunas. */
    public function cancel(Order $order) {
        if ($this->closed($order)) {
            return redirect()->route('order.success', $order->code);
        }
        if ($order->payment_method === 'qris' && $order->midtrans_order_id) {
            if (QrisTools::isSettled($order)) {
                $this->markQrisPaid($order);
                return redirect()->route('order.success', $order->code);
            }
            QrisTools::cancel($order);
        }
        $token = $order->table?->token;
        $order->items()->delete();
        $order->delete();
        return $token
            ? redirect()->route('order.menu', $token)->with('info', 'Pesanan dibatalkan.')
            : redirect('/');
    }

    public function status(Order $order) {
        if (!$this->closed($order) && $order->payment_method === 'qris' && $order->midtrans_order_id) {
            if (QrisTools::isSettled($order)) {
                $this->markQrisPaid($order);
            }
            $order->refresh();
        }
        return response()->json([
            'paid' => $order->payment_status === 'paid',
            'expired' => !$this->closed($order) && $order->payment_expires_at && $order->payment_expires_at->isPast(),
        ]);
    }

    /** Demo: tandai pesanan QRIS lunas tanpa pembayaran sungguhan (hanya bila DEMO_PAY aktif dan masih sandbox). */
    public function demo(Order $order) {
        abort_unless(config('midtrans.demo_pay') && !config('midtrans.is_production'), 404);
        if ($order->payment_method === 'qris' && $order->payment_status === 'unpaid') $this->markQrisPaid($order);
        return redirect()->route('order.success', $order->code);
    }

    public function markQrisPaid(Order $order): void {
        if ($this->closed($order)) return;

        $shift = Shift::current();
        $order->update([
            'payment_status' => 'paid',
            'payment_method' => 'qris',
            'paid_at' => now(),
            'shift_id' => $shift?->id,
        ]);
        dispatch(fn () => WhatsApp::orderPaid($order->fresh()))->afterResponse();
    }

    public function notification(Request $r) {
        QrisTools::setup();

        $orderId = (string) $r->input('order_id', '');
        $statusCode = (string) $r->input('status_code', '');
        $grossAmount = (string) $r->input('gross_amount', '');
        $signature = (string) $r->input('signature_key', '');
        $serverKey = (string) config('midtrans.server_key');

        if ($orderId === '' || $statusCode === '' || $grossAmount === '' || $signature === '' || $serverKey === '') {
            return response()->json(['ok' => false, 'message' => 'Invalid notification'], 400);
        }

        $expectedSignature = hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);
        if (!hash_equals($expectedSignature, $signature)) {
            return response()->json(['ok' => false, 'message' => 'Invalid signature'], 403);
        }

        $code = explode('-', $orderId)[0];
        $order = Order::where('code', $code)->first();
        if (!$order) return response()->json(['ok' => true]);

        // Midtrans bisa mengirim ulang notifikasi yang sama; jangan timpa pesanan yang sudah lunas/void.
        if ($this->closed($order)) {
            return response()->json(['ok' => true]);
        }

        $status = (string) $r->input('transaction_status', '');
        $fraud = (string) $r->input('fraud_status', '');
        $amount = (int) round((float) $grossAmount);

        if ($amount !== (int) $order->total) {
            return response()->json(['ok' => false, 'message' => 'Amount mismatch'], 422);
        }

        if ($status === 'settlement' || ($status === 'capture' && $fraud === 'accept')) {
            $this->markQrisPaid($order);
        }

        return response()->json(['ok' => true]);
    }
}
