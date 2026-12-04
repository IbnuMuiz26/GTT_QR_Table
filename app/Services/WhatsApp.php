<?php
namespace App\Services;

use App\Models\{Order, Setting};
use Illuminate\Support\Facades\{Http, Log};
use Illuminate\Support\Str;

class WhatsApp
{
    const COLS = 44;
    const TPL_ORDER = "Halo {nama}! \u{1F44B}\nPesanan kamu di {resto} sudah kami terima.\n\nKode: {kode}\nMeja: {meja}\nTotal: Rp {total}\n\nLihat pesanan: {link}\n\nTerima kasih!";
    const TPL_CASH = "Halo {nama}! \u{1F44B}\nPesanan {kode} di {resto} sudah dicatat.\n\nTotal: Rp {total}\n\nBayar di kasir ya: sebutkan nama atau kode {kode}. Pesanan mulai dibuat setelah pembayaran.";
    const TPL_CASH_QRIS = "\n\nMau bayar QRIS saja? Klik: {link_bayar}";
    const TPL_PAID = "Terima kasih {nama}! \u{2705}\nPembayaran pesanan {kode} di {resto} sudah lunas. Struk terlampir.\n\n{link}";

    public static function enabled(): bool
    {
        return Setting::get('wa_enabled', '0') === '1' && (bool) Setting::get('wa_token');
    }

    /** 08xx / 8xx / +62xx -> 62xx, atau null kalau tidak valid */
    public static function normalize(?string $raw): ?string
    {
        $d = preg_replace('/\D+/', '', (string) $raw);
        if ($d === '') return null;
        if (str_starts_with($d, '0')) $d = '62' . substr($d, 1);
        elseif (str_starts_with($d, '8')) $d = '62' . $d;
        if (!str_starts_with($d, '62') || strlen($d) < 10 || strlen($d) > 15) return null;
        return $d;
    }

    private static function baseUrl(): ?string
    {
        $base = trim((string) Setting::get('wa_public_url', ''));
        if ($base === '') {
            $host = request()->getHost();
            $local = in_array($host, ['localhost', '127.0.0.1', '0.0.0.0', '::1'], true)
                || preg_match('/^(10\.|192\.168\.|172\.(1[6-9]|2\d|3[01])\.)/', $host);
            if ($local) return null;
            $base = request()->getSchemeAndHttpHost();
        }
        return rtrim($base, '/');
    }

    public static function link(Order $o): ?string
    {
        $b = self::baseUrl();
        return $b === null ? null : $b . '/o/' . $o->code;
    }

    /** Link halaman bayar QRIS (otomatis membuat QR baru kalau belum ada) */
    public static function linkBayar(Order $o): ?string
    {
        $b = self::baseUrl();
        return $b === null ? null : $b . '/bayar/' . $o->code;
    }

    private static function vars(Order $o): array
    {
        $o->loadMissing('items', 'table', 'cashier');
        return [
            'nama'  => $o->customer_name ?: 'Kak',
            'resto' => Setting::get('restaurant_name', 'Gerobak TITIKTEMU'),
            'kode'  => $o->code,
            'meja'  => $o->table->name ?? '-',
            'total' => number_format($o->total, 0, ',', '.'),
            'link'  => self::link($o) ?? '',
        ];
    }

    private static function render(string $tpl, array $v): string
    {
        $keys = array_map(fn ($k) => '{' . $k . '}', array_keys($v));
        $out = str_replace($keys, array_values($v), $tpl);
        $out = preg_replace("/\n{3,}/", "\n\n", $out);
        return trim($out);
    }

    private static function log(bool $ok, string $info, string $code): void
    {
        Setting::set('wa_last', now()->format('d/m H:i') . ' | ' . $code . ' | ' . ($ok ? 'Terkirim' : 'GAGAL: ' . $info));
    }

    /** @return array{0:bool,1:string} */
    public static function send(string $phone, ?string $message, ?string $png = null): array
    {
        $token = Setting::get('wa_token');
        if (!$token) return [false, 'Token belum diisi'];
        try {
            $req = Http::timeout(25)->withHeaders(['Authorization' => $token]);
            $fields = ['target' => $phone, 'countryCode' => '62'];
            if ($message !== null && $message !== '') $fields['message'] = $message;
            if ($png) $req = $req->attach('file', $png, 'struk.png');
            $res = $req->post('https://api.fonnte.com/send', $fields);
            $j = $res->json();
            if ($res->successful() && is_array($j) && !empty($j['status'])) return [true, 'Terkirim'];
            return [false, is_array($j) && !empty($j['reason']) ? (string) $j['reason'] : 'HTTP ' . $res->status()];
        } catch (\Throwable $e) {
            Log::warning('WA send: ' . $e->getMessage());
            return [false, $e->getMessage()];
        }
    }

    public static function orderCreated(Order $o): void
    {
        try {
            if (!$o->customer_phone || !self::enabled() || Setting::get('wa_on_order', '1') !== '1') return;
            $msg = self::render(Setting::get('wa_tpl_order', self::TPL_ORDER), self::vars($o));
            [$ok, $info] = self::send($o->customer_phone, $msg);
            self::log($ok, $info, $o->code);
        } catch (\Throwable $e) {
            Log::warning('WA orderCreated: ' . $e->getMessage());
        }
    }

    /** Dikirim saat pelanggan memilih bayar di kasir: info cara bayar + link kalau mau ganti ke QRIS */
    public static function cashPending(Order $o): void
    {
        try {
            if (!$o->customer_phone || !self::enabled() || Setting::get('wa_on_order', '1') !== '1') return;
            $v = self::vars($o);
            $v['link_bayar'] = self::linkBayar($o) ?? '';
            $tpl = Setting::get('wa_tpl_cash', self::TPL_CASH . self::TPL_CASH_QRIS);
            if ($v['link_bayar'] === '') $tpl = implode("\n", array_filter(explode("\n", $tpl), fn ($l) => !str_contains($l, '{link_bayar}')));
            [$ok, $info] = self::send($o->customer_phone, self::render($tpl, $v));
            self::log($ok, $info, $o->code);
        } catch (\Throwable $e) {
            Log::warning('WA cashPending: ' . $e->getMessage());
        }
    }

    public static function orderPaid(Order $o): void
    {
        try {
            if (!$o->customer_phone || !self::enabled() || Setting::get('wa_on_paid', '1') !== '1') return;
            $caption = self::render(Setting::get('wa_tpl_paid', self::TPL_PAID), self::vars($o));
            $png = self::linesToPng(self::receiptLines($o));
            if ($png) {
                [$ok, $info] = self::send($o->customer_phone, $caption, $png);
            } else {
                // GD tidak ada -> kirim struk sebagai teks monospace
                $fence = "\x60\x60\x60";
                [$ok, $info] = self::send($o->customer_phone, $caption . "\n\n" . $fence . implode("\n", self::receiptLines($o)) . $fence);
            }
            self::log($ok, $info, $o->code);
        } catch (\Throwable $e) {
            Log::warning('WA orderPaid: ' . $e->getMessage());
        }
    }

    /** Baris struk (lebar COLS karakter, atau $width untuk printer termal 58mm=32 / 80mm=48), sama isinya dengan staff/print */
    public static function receiptLines(Order $o, ?int $width = null): array
    {
        $o->loadMissing('items', 'table', 'cashier');
        $W = $width ?: self::COLS;
        $a = fn ($s) => Str::ascii((string) $s);
        $rp = fn ($n) => number_format((float) $n, 0, ',', '.');
        $center = fn ($s) => array_map(fn ($l) => str_pad($l, $W, ' ', STR_PAD_BOTH), explode("\n", wordwrap($a($s), $W, "\n", true)));
        $wrap = fn ($s) => explode("\n", wordwrap($a($s), $W, "\n", true));
        $row = function ($l, $r) use ($W, $a) {
            $l = $a($l); $r = $a($r);
            $l = substr($l, 0, max(1, $W - strlen($r) - 1));
            return $l . str_repeat(' ', max(1, $W - strlen($l) - strlen($r))) . $r;
        };
        $hr = str_repeat('-', $W);

        $name = Setting::get('restaurant_name', 'Gerobak TITIKTEMU');
        $addr = Setting::get('restaurant_address', '');
        $contact = Setting::get('contact_phone', '');
        $tax = (float) Setting::get('tax_percent', 0);
        $qty = $o->items->sum('qty');
        $orig = $o->items->sum(fn ($i) => ($i->original_price ?? $i->price) * $i->qty);
        $final = $o->items->sum(fn ($i) => $i->price * $i->qty);
        $promo = max(0, $orig - $final);
        $ppn = round($o->total * $tax / 100);
        $when = $o->created_at ?: now();

        $L = [];
        foreach ($center($name) as $l) $L[] = $l;
        if ($addr) foreach ($center($addr) as $l) $L[] = $l;
        $L[] = $hr;
        $L[] = 'Kode   : ' . $o->code;
        $L[] = 'Meja   : ' . $a($o->table->name ?? '-');
        $L[] = 'Tanggal: ' . $when->format('d/m/Y') . '  Jam: ' . $when->format('H:i');
        $L[] = 'Kasir  : ' . $a($o->cashier->name ?? '-');
        if ($o->customer_name) $L[] = 'Nama   : ' . $a($o->customer_name);
        $L[] = $hr;
        foreach ($o->items as $i) {
            $p = $i->parts;
            foreach ($wrap($p['name'] . ' x' . $i->qty) as $l) $L[] = $l;
            foreach ($p['addons'] as $ad) foreach ($wrap('- ' . ($ad['name'] ?? '') . ' (' . number_format((int) ($ad['price'] ?? 0), 0, ',', '.') . ')') as $l) $L[] = $l;
            $L[] = $row($rp($i->original_price ?? $i->price), $rp($i->price));
        }
        $L[] = $hr;
        $L[] = $row('Total Item', (string) $qty);
        $L[] = $row('Total Harga', $rp($final));
        if ($promo > 0) $L[] = $row('Promo', '-' . $rp($promo));
        if ($tax > 0) $L[] = $row('PPN (' . rtrim(rtrim(number_format($tax, 1), '0'), '.') . '%)', $rp($ppn));
        $L[] = $row('TOTAL', $rp($o->total));
        $L[] = $row('Metode Bayar', strtoupper($o->payment_method ?? '-'));
        if ($o->payment_method === 'cash' && $o->cash_received) {
            $L[] = $row('Uang Diterima', $rp($o->cash_received));
            $L[] = $row('Kembalian', $rp($o->cash_change));
        }
        if ($o->note) { $L[] = $hr; foreach ($wrap('Catatan: ' . $o->note) as $l) $L[] = $l; }
        $L[] = $hr;
        $L[] = str_pad('Kritik & Saran hubungi:', $W, ' ', STR_PAD_BOTH);
        $L[] = str_pad('SMS/WA: ' . ($contact ?: '-'), $W, ' ', STR_PAD_BOTH);
        $L[] = str_pad('Terima kasih atas kunjungan Anda!', $W, ' ', STR_PAD_BOTH);
        return $L;
    }

    /** Render baris struk jadi PNG (butuh ekstensi GD). null kalau GD tidak ada. */
    public static function linesToPng(array $lines): ?string
    {
        if (!function_exists('imagecreatetruecolor')) return null;
        $font = 5;
        $cw = imagefontwidth($font); $ch = imagefontheight($font);
        $pad = 16; $lh = $ch + 5;
        $w = self::COLS * $cw + $pad * 2;
        $h = count($lines) * $lh + $pad * 2;
        $im = imagecreatetruecolor($w, $h);
        $white = imagecolorallocate($im, 255, 255, 255);
        $black = imagecolorallocate($im, 20, 20, 20);
        imagefill($im, 0, 0, $white);
        foreach ($lines as $i => $t) imagestring($im, $font, $pad, $pad + $i * $lh, $t, $black);
        ob_start();
        imagepng($im);
        $png = ob_get_clean();
        return $png ?: null;
    }
}
