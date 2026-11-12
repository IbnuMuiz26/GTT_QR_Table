<?php
namespace App\Http\Controllers;
use App\Services\WhatsApp;
use App\Models\DayClosure;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use App\Support\QrisTools;
use Illuminate\Support\Facades\RateLimiter;
use App\Support\VoidCode;

class StaffController extends Controller {
    /** Cek QRIS yang sedang aktif ke Midtrans (dibatasi tiap 15 detik) supaya pesanan lunas tetap masuk antrean walau webhook belum terpasang. */
    private function reconcileQris(): void {
        if (!Cache::add('reconcile-qris', 1, 15)) return;
        $pay = app(PaymentController::class);
        Order::where('payment_status', 'unpaid')->where('payment_method', 'qris')
            ->whereNotNull('midtrans_order_id')->where('payment_expires_at', '>=', now()->subMinutes(5))
            ->limit(5)->get()
            ->each(fn ($o) => QrisTools::isSettled($o) && $pay->markQrisPaid($o));
    }
    /** Hapus pesanan belum bayar > 24 jam (dicek tiap 10 menit saat halaman kasir dibuka, tanpa cron). Yang ternyata sudah dibayar QRIS dilunasi, bukan dihapus. */
    private function purgeStaleUnpaid(): void {
        if (!Cache::add('purge-unpaid', 1, 600)) return;
        $pay = app(PaymentController::class);
        $stale = Order::where('payment_status', 'unpaid')->where('created_at', '<', now()->subHours(24))->limit(50)->get();
        $ids = [];
        foreach ($stale as $o) {
            if ($o->payment_method === 'qris' && $o->midtrans_order_id && QrisTools::isSettled($o)) {
                $pay->markQrisPaid($o);
                continue;
            }
            $ids[] = $o->id;
        }
        if ($ids) {
            OrderItem::whereIn('order_id', $ids)->delete();
            Order::whereIn('id', $ids)->delete();
        }
    }
    public function orders() {
        $this->reconcileQris();
        $this->purgeStaleUnpaid();
        $orders = Order::with('items', 'table')->queue()->oldest('paid_at')->get();
        $html = view('staff._orders_list', compact('orders'))->render();
        return view('staff.orders', [
            'html' => $html, 'sig' => md5($html),
            'queueCount' => $orders->count(),
            'unpaidCount' => Order::where('payment_status', 'unpaid')->where('status', 'pending')->count(),
        ]);
    }
    public function poll(Request $r) {
        $this->reconcileQris();
        $this->purgeStaleUnpaid();
        $data = [
            'latest' => (int) (Order::where('payment_status', 'paid')->latest('paid_at')->value('paid_at')?->timestamp ?? 0),
            'pending' => Order::queue()->count(),
            'unpaid' => Order::where('payment_status', 'unpaid')->where('status', 'pending')->count(),
        ];
        if ($r->boolean('html')) {
            $orders = Order::with('items', 'table')->queue()->oldest('paid_at')->get();
            $data['html'] = view('staff._orders_list', compact('orders'))->render();
            $data['sig'] = md5($data['html']);
        }
        return response()->json($data);
    }
    public function search(Request $r) {
        $this->reconcileQris();
        $tab = $r->query('tab') === 'unpaid' ? 'unpaid' : 'paid';
        $q = trim((string) $r->query('q', ''));
        $orders = collect();
        if ($tab === 'unpaid' || mb_strlen($q) >= 2) {
            $query = $tab === 'unpaid'
                ? Order::with('items', 'table')->where('payment_status', 'unpaid')->where('status', 'pending')->latest()
                : Order::with('items', 'table')->queue()->oldest('paid_at');
            if ($q !== '') {
                $like = '%' . mb_strtolower(addcslashes($q, '%_\\')) . '%';
                $query->where(fn ($w) => $w->whereRaw('LOWER(code) LIKE ?', [$like])->orWhereRaw('LOWER(customer_name) LIKE ?', [$like]));
            }
            $orders = $query->limit(30)->get();
        }
        return response()->json(['html' => view('staff._search_results', compact('orders', 'q', 'tab'))->render()]);
    }
    public function done() {
        $orders = Order::with('items', 'table')->where('status', 'done')->latest('done_at')->paginate(20);
        return view('staff.done', compact('orders'));
    }
    public function markDone(Request $r, Order $order) {
        if ($order->status === 'void') {
            return back()->withErrors(['done' => "Pesanan {$order->code} sudah di-void."]);
        }
        if ($order->status === 'done') {
            return back()->with('ok', "Pesanan {$order->code} sudah selesai");
        }
        if ($order->payment_status !== 'paid') {
            return back()->withErrors(['done' => "Pesanan {$order->code} belum dibayar, tidak bisa ditandai selesai."]);
        }
        $order->update(['status' => 'done', 'done_at' => now(), 'done_by' => $r->user()->id]);
        return back()->with('ok', "Pesanan {$order->code} selesai");
    }
    /**
     * Void: Admin (5) tanpa batas; Staff (4) langsung sampai batas nominal, di atasnya butuh kode dari Admin;
     * Kasir (3) selalu butuh kode dari Staff/Admin. Pemberi izin dicatat di pesanan (void_authorized_by).
     */
    public function voidOrder(Request $r, Order $order) {
        $user = $r->user();
        $grade = (int) $user->grade;
        $key = 'void:' . $user->id;
        $fail = fn (string $msg) => back()->withErrors(['void_code' => $msg], 'void')->withInput(['void_order' => $order->id]);

        if ($order->status === 'void') {
            return back()->with('ok', "Pesanan {$order->code} sudah di-void.");
        }
        // QRIS: uang masuk ke Midtrans, jadi pesanan yang sudah lunas tidak boleh di-void (refund lewat dashboard Midtrans).
        // QRIS belum lunas: QR dibatalkan supaya tidak bisa dibayar setelah pesanan di-void.
        if ($order->payment_method === 'qris') {
            $paidNow = $order->payment_status === 'paid';
            if (!$paidNow && $order->midtrans_order_id && QrisTools::isSettled($order)) {
                app(PaymentController::class)->markQrisPaid($order);
                $paidNow = true;
            }
            if ($paidNow) {
                return $fail('Pesanan QRIS yang sudah lunas tidak bisa di-void di aplikasi. Lakukan refund lewat dashboard Midtrans.');
            }
            if ($order->midtrans_order_id) QrisTools::cancel($order);
        }
        $limit = VoidCode::staffLimit();
        $total = (int) $order->total;

        if ($grade >= 5 || ($grade === 4 && $total <= $limit)) {
            $authorizer = $user; // wewenang sendiri
        } else {
            if (RateLimiter::tooManyAttempts($key, 5)) {
                return $fail('Terlalu banyak percobaan salah. Coba lagi ' . RateLimiter::availableIn($key) . ' detik lagi.');
            }
            $code = (string) preg_replace('/\D/', '', (string) $r->input('void_code'));
            if (strlen($code) !== 8) {
                return $fail('Kode void harus 8 digit angka.');
            }
            $authorizer = VoidCode::findIssuer($user->email, $order->code, now()->format('Y-m-d'), $code, User::where('grade', '>=', 4)->get());
            if (!$authorizer) {
                RateLimiter::hit($key, 300);
                return $fail('Kode void salah atau tidak berlaku (harus untuk NIK Anda, pesanan ini, dan tanggal hari ini).');
            }
            if ((int) $authorizer->grade < 5 && $total > $limit) {
                return $fail('Pesanan ini melebihi batas void Staff (Rp ' . number_format($limit, 0, ',', '.') . '). Minta kode dari Admin.');
            }
            RateLimiter::clear($key);
        }
        $order->update([
            'void_prev_payment' => $order->payment_status,
            'status' => 'void',
            'payment_status' => 'void',
            'voided_at' => now(),
            'voided_by' => $user->id,
            'void_authorized_by' => $authorizer->id,
        ]);
        return back()->with('ok', "Pesanan {$order->code} di-void.");
    }
    public function markPaidCash(Request $r, Order $order) {
        if ($order->payment_status === 'paid') {
            return back()->withErrors(['cash_received' => 'Pesanan ini sudah dibayar.']);
        }
        $data = $r->validate(['cash_received' => 'required|integer|min:0']);
        if ($data['cash_received'] < $order->total) {
            return back()->withErrors(['cash_received' => 'Uang diterima kurang dari total pesanan.']);
        }
        if ($order->status === 'void') {
            return back()->withErrors(['cash_received' => 'Pesanan ini sudah di-void.']);
        }
        if ($order->payment_method === 'qris' && $order->midtrans_order_id) {
            if (QrisTools::isSettled($order)) {
                $order->update(['payment_status' => 'paid', 'paid_at' => now(), 'shift_id' => Shift::current()?->id]);
                return back()->withErrors(['cash_received' => 'Pembayaran QRIS pesanan ini sudah masuk, tidak perlu cash.']);
            }
            QrisTools::cancel($order);
        }
        $change = $data['cash_received'] - $order->total;
        $shift = Shift::current();
        $order->update([
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'payment_qr_url' => null,
            'payment_expires_at' => null,
            'paid_at' => now(),
            'cashier_id' => $r->user()->id,
            'shift_id' => $shift?->id,
            'cash_received' => $data['cash_received'],
            'cash_change' => $change,
        ]);
        dispatch(fn () => WhatsApp::orderPaid($order->fresh()))->afterResponse();
        return back()->with('ok', "Pesanan {$order->code} lunas. Kembalian: Rp " . number_format($change, 0, ',', '.'));
    }
    public function reprint(Request $r) {
        if ($r->filled('code')) {
            $o = Order::where('code', strtoupper(trim($r->code)))->first();
            if ($o) return redirect()->route('staff.print', $o);
            return back()->withErrors(['code' => 'Kode pesanan tidak ditemukan']);
        }
        $codes = $r->user()->role === 'admin' ? Order::with('table')->latest()->limit(300)->get() : collect();
        return view('staff.reprint', compact('codes'));
    }
    public function print(Order $order) {
        $order->load('items', 'table', 'cashier');
        return view('staff.print', compact('order'));
    }

    public function shift(Request $r) {
        $shift = Shift::current();
        $unpaidCount = 0;
        if ($shift) {
            $unpaidCount = Order::where('created_at', '>=', $shift->opened_at)->where('payment_status', 'unpaid')->count();
        }
        $lastClosed = Shift::where('status', 'closed')->latest('closed_at')->first();
        return view('staff.shift', compact('shift', 'unpaidCount', 'lastClosed'));
    }
    public function openShift(Request $r) {
        if (Shift::current()) {
            return back()->withErrors(['shift' => 'Sudah ada shift yang terbuka.']);
        }
        Shift::create(['opened_by' => $r->user()->id, 'opened_at' => now(), 'status' => 'open']);
        return redirect()->route('staff.shift')->with('ok', 'Shift dibuka.');
    }

    // Clerek digabung: kasir tutup shift sendiri (butuh password) ATAU admin/staff (grade>=4) tutup shift kasir lain (tanpa password)
    public function closeShift(Request $r) {
        $data = $r->validate([
            'username' => 'required|string',
            'password' => 'nullable|string',
            'setoran' => 'required|integer|min:0',
            'notes' => 'nullable|string',
        ]);

        $shift = Shift::with('opener')->where('status', 'open')
            ->whereHas('opener', fn ($q) => $q->where('email', $data['username']))
            ->first();
        if (!$shift) {
            return back()->withErrors(['username' => 'Tidak ada shift terbuka untuk NIK tersebut.'])->withInput();
        }

        $isSelf = strcasecmp($data['username'], $r->user()->email) === 0;
        $isOverride = (int) $r->user()->grade >= 4 && !$isSelf;

        if ($isSelf) {
            if (empty($data['password']) || !Hash::check($data['password'], $shift->opener->password)) {
                return back()->withErrors(['username' => 'NIK atau password tidak sesuai.'])->withInput();
            }
        } elseif (!$isOverride) {
            return back()->withErrors(['username' => 'Anda tidak berwenang menutup shift NIK lain.'])->withInput();
        }

        $paid = Order::where('shift_id', $shift->id)->where('payment_status', 'paid')->get();
        $expectedCash = (int) $paid->where('payment_method', 'cash')->sum('total');
        $selisih = $data['setoran'] - $expectedCash;
        $shift->update([
            'status' => 'closed',
            'closed_by' => $r->user()->id,
            'closed_at' => now(),
            'notes' => $data['notes'] ?? null,
            'setoran' => $data['setoran'],
            'expected_cash' => $expectedCash,
            'selisih' => $selisih,
        ]);

        if ($isSelf) {
            $shiftId = $shift->id;
            Auth::logout();
            $r->session()->invalidate();
            $r->session()->regenerateToken();
            return redirect()->route('shift.closedPopup', $shiftId);
        }

        return redirect()->route('staff.shift.print', $shift)->with('ok', 'Shift kasir berhasil ditutup.');
    }
    public function shiftClosedPopup(Shift $shift) {
        abort_unless($shift->status === 'closed', 404);
        $orders = Order::where('shift_id', $shift->id)->where('payment_status', 'paid')->get();
        $summary = [
            'count' => $orders->count(),
            'cash' => $orders->where('payment_method', 'cash')->sum('total'),
            'qris' => $orders->where('payment_method', 'qris')->sum('total'),
            'total' => $orders->sum('total'),
        ];
        return view('staff.shift_closed_popup', compact('shift', 'summary'));
    }
    public function printShift(Shift $shift) {
        $orders = Order::where('shift_id', $shift->id)->where('payment_status', 'paid')->get();
        $summary = [
            'count' => $orders->count(),
            'cash' => $orders->where('payment_method', 'cash')->sum('total'),
            'qris' => $orders->where('payment_method', 'qris')->sum('total'),
            'total' => $orders->sum('total'),
        ];
        return view('staff.shift_print', compact('shift', 'summary'));
    }

    public function eod(Request $r) {
        $r->validate(['date' => 'nullable|date_format:Y-m-d']);
        $date = $r->input('date') ? Carbon::createFromFormat('Y-m-d', $r->input('date')) : now();
        $dateStr = $date->format('Y-m-d');
        $unpaidToday = Order::whereDate('created_at', $dateStr)->where('payment_status', 'unpaid')->count();
        $dayClosure = DayClosure::with('closer')->where('closed_date', $dateStr)->first();
        return view('staff.eod', compact('date', 'unpaidToday', 'dayClosure'));
    }
    public function closeDay(Request $r) {
        $r->validate(['date' => 'nullable|date_format:Y-m-d', 'notes' => 'nullable|string|max:1000']);
        $date = $r->input('date') ? Carbon::createFromFormat('Y-m-d', $r->input('date')) : now();
        $dateStr = $date->format('Y-m-d');
        $label = $date->format('d-m-Y');
        if (DayClosure::whereDate('closed_date', $dateStr)->exists()) {
            return back()->withErrors(['eod' => "Tidak boleh EOD lagi untuk tanggal {$label}"])->withInput();
        }
        $unpaid = Order::whereDate('created_at', $dateStr)->where('payment_status', 'unpaid')->count();
        if ($unpaid > 0) {
            return back()->withErrors(['eod' => "Tidak bisa tutup hari, masih ada {$unpaid} pesanan yang belum dibayar."])->withInput();
        }
        try {
            DayClosure::create([
                'closed_date' => $dateStr,
                'closed_by' => $r->user()->id,
                'closed_at' => now(),
                'notes' => $r->input('notes'),
            ]);
        } catch (\Illuminate\Database\QueryException $e) {
            return back()->withErrors(['eod' => "Tidak boleh EOD lagi untuk tanggal {$label}"])->withInput();
        }
        return redirect()->route('staff.eod', ['date' => $dateStr])->with('ok', 'Hari berhasil ditutup (EOD).');
    }
}
