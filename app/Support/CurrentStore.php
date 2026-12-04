<?php
namespace App\Support;

use App\Models\Store;
use Illuminate\Support\Facades\Auth;

/**
 * Toko yang sedang aktif untuk request ini.
 * Urutan: (1) toko yang dipaksa lewat set()/using() (halaman pelanggan: dari meja/pesanan, webhook),
 * (2) toko milik akun yang login, (3) untuk pemilik (store_id NULL): toko yang dipilih di sesi.
 * Tanpa konteks (artisan, tamu tanpa meja) hasilnya null dan tidak ada filter toko.
 */
class CurrentStore {
    private static ?int $forced = null;
    private static array $codes = [];
    private static array $valid = [];

    public static function set(?int $id): void { self::$forced = $id; }

    public static function using(?int $id, callable $fn) {
        $prev = self::$forced; self::$forced = $id;
        try { return $fn(); } finally { self::$forced = $prev; }
    }

    public static function id(): ?int {
        if (self::$forced !== null) return self::$forced;
        // Konsol (migrasi, artisan) tidak punya sesi pengguna: jangan menyentuh Auth/DB sesi.
        if (app()->runningInConsole() && !app()->runningUnitTests()) return null;
        try {
            $u = Auth::user();
            if (!$u) return null;
            if ($u->store_id) return (int) $u->store_id;
            // Hanya Admin (grade 5) yang boleh memilih toko lewat sesi; akun lain tanpa toko jatuh ke toko pertama.
            $sid = $u->isOwner() ? (int) session('store_id', 0) : 0;
            if ($sid && (self::$valid[$sid] ??= Store::whereKey($sid)->where('is_active', true)->exists())) return $sid;
            return self::$valid['first'] ??= (int) (Store::where('is_active', true)->orderBy('id')->value('id') ?: 0) ?: null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    public static function codeFor(?int $id): ?string {
        if (!$id) return null;
        return self::$codes[$id] ??= Store::whereKey($id)->value('code');
    }

    public static function code(): ?string { return self::codeFor(self::id()); }

    public static function store(): ?Store { return ($id = self::id()) ? Store::find($id) : null; }
}
