<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Setelan per toko disimpan dengan kunci "s{id}:{kunci}" tanpa cadangan ke kunci polos. Salin semua setelan
// yang ada (nama resto, tema, WA + token, QRIS, void, suara, dst.) ke toko GTT1 supaya tidak ada yang hilang.
return new class extends Migration {
    public function up(): void {
        $storeId = DB::table('stores')->where('code', 'GTT1')->value('id') ?: DB::table('stores')->orderBy('id')->value('id');
        if (!$storeId) return;
        foreach (DB::table('settings')->get() as $row) {
            if ($row->key === 'store_code' || preg_match('/^s\d+:/', $row->key)) continue;
            $own = "s{$storeId}:{$row->key}";
            if (!DB::table('settings')->where('key', $own)->exists()) {
                DB::table('settings')->insert(['key' => $own, 'value' => $row->value]);
            }
        }
    }

    public function down(): void {
        // Salinan dibiarkan; kunci polos asli tidak diubah.
    }
};
