<?php
namespace App\Support;

use App\Models\{DayClosure, Order, OrderItem, Shift};
use Illuminate\Support\Carbon;

/** Data laporan harian + status kesiapan EOD (dipakai halaman Laporan dan EOD). */
class DayReport {
    public static function date(?string $s): Carbon {
        return $s ? Carbon::createFromFormat('Y-m-d', $s)->startOfDay() : now()->startOfDay();
    }

    /** Syarat EOD. hard = menghalangi EOD, soft = peringatan. */
    public static function eod(Carbon $date): array {
        $d = $date->format('Y-m-d');
        $closure = DayClosure::with('closer')->where('closed_date', $d)->first();
        $openShifts = Shift::with('opener')->where('status', 'open')->where('opened_at', '<=', $date->copy()->endOfDay())->oldest('opened_at')->get();
        $unpaid = Order::whereDate('created_at', $d)->where('payment_status', 'unpaid')->count();
        $notDone = Order::where('payment_status', 'paid')->where('status', 'pending')->whereDate('paid_at', $d)->count();
        $future = $date->gt(now()->startOfDay());
        $hard = [];
        if ($future) $hard[] = 'Tanggal ini belum tiba, EOD belum bisa dilakukan.';
        foreach ($openShifts as $s) {
            $hard[] = 'Shift ' . ($s->opener?->name ?? '-') . ' (NIK ' . ($s->opener?->email ?? '-') . ') belum clerek, dibuka sejak ' . $s->opened_at->format('d/m H:i') . '.';
        }
        return [
            'closure' => $closure, 'openShifts' => $openShifts, 'unpaid' => $unpaid, 'notDone' => $notDone,
            'hard' => $hard, 'canClose' => !$closure && !$hard,
        ];
    }

    public static function build(Carbon $date): array {
        $d = $date->format('Y-m-d');
        $orders = Order::with('items', 'table')->where('payment_status', 'paid')->whereDate('paid_at', $d)->oldest('paid_at')->get();
        $voided = Order::with('items', 'table', 'voider')->where('status', 'void')->whereDate('voided_at', $d)->oldest('voided_at')->get();
        $total = (int) $orders->sum('total');
        $cash = (int) $orders->where('payment_method', 'cash')->sum('total');
        $qris = (int) $orders->where('payment_method', 'qris')->sum('total');
        $summary = [
            'count' => $orders->count(), 'total' => $total, 'cash' => $cash, 'qris' => $qris,
            'avg' => $orders->count() ? (int) round($total / $orders->count()) : 0,
            'qris_pct' => $total ? (int) round($qris / $total * 100) : 0,
            'void_count' => $voided->count(), 'void_total' => (int) $voided->sum('total'),
            'items' => (int) $orders->sum(fn ($o) => $o->items->sum('qty')),
        ];

        // Penjualan per jam
        $byHour = $orders->groupBy(fn ($o) => (int) $o->paid_at->format('G'))->map(fn ($g) => ['n' => $g->count(), 'total' => (int) $g->sum('total')]);
        $hourly = [];
        if ($byHour->isNotEmpty()) {
            for ($h = max(0, $byHour->keys()->min() - 0); $h <= $byHour->keys()->max(); $h++) {
                $hourly[] = ['h' => $h, 'n' => $byHour[$h]['n'] ?? 0, 'total' => $byHour[$h]['total'] ?? 0];
            }
        }

        // Menu terlaris (nama dasar tanpa add-on)
        $top = $orders->flatMap->items->groupBy(fn ($i) => trim(preg_replace('/\s*\(.*\)\s*$/', '', $i->name)))
            ->map(fn ($g, $name) => ['name' => $name, 'qty' => (int) $g->sum('qty'), 'total' => (int) $g->sum(fn ($i) => $i->price * $i->qty)])
            ->sortByDesc('qty')->values()->take(8);

        $shifts = Shift::with('opener', 'closer')
            ->where(fn ($q) => $q->whereDate('closed_at', $d)->orWhere(fn ($q2) => $q2->where('status', 'open')->where('opened_at', '<=', $date->copy()->endOfDay())))
            ->oldest('opened_at')->get();
        $closed = $shifts->where('status', 'closed');
        $cashCheck = [
            'expected' => (int) $closed->sum('expected_cash'), 'setoran' => (int) $closed->sum('setoran'), 'selisih' => (int) $closed->sum('selisih'),
        ];

        return compact('orders', 'voided', 'summary', 'hourly', 'top', 'shifts', 'cashCheck') + ['eod' => self::eod($date)];
    }
}
