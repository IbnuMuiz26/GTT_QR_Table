<?php

namespace App\Support;

use App\Models\Order;
use Midtrans\Config;
use Midtrans\Transaction;

class QrisTools
{
    public static function setup(): void
    {
        Config::$serverKey = config('midtrans.server_key');
        Config::$isProduction = config('midtrans.is_production');
        Config::$isSanitized = true;
        Config::$is3ds = true;
    }

    // Apakah QR terakhir pesanan ini sudah dibayar di Midtrans?
    public static function isSettled(Order $o): bool
    {
        if (!$o->midtrans_order_id) return false;
        try {
            self::setup();
            $s = Transaction::status($o->midtrans_order_id);
            $t = $s->transaction_status ?? null;
            $f = $s->fraud_status ?? null;
            $g = isset($s->gross_amount) ? (int) round((float) $s->gross_amount) : null;
            return $g === (int) $o->total && ($t === 'settlement' || ($t === 'capture' && $f === 'accept'));
        } catch (\Throwable $e) {
            return false;
        }
    }

    // Batalkan QR lama (best effort) supaya tidak bisa dibayar setelah ganti metode.
    public static function cancel(Order $o): void
    {
        if (!$o->midtrans_order_id) return;
        try {
            self::setup();
            Transaction::cancel($o->midtrans_order_id);
        } catch (\Throwable $e) {
        }
    }
}
