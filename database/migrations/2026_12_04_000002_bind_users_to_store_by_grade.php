<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Aturan akses toko: Admin (grade 5) mengakses semua toko (store_id NULL); Staff (grade 4) dan Kasir (grade 3)
// selalu terikat satu toko. Akun grade < 5 yang belum punya toko diikat ke GTT1 (atau toko pertama).
return new class extends Migration {
    public function up(): void {
        $storeId = DB::table('stores')->where('code', 'GTT1')->value('id') ?: DB::table('stores')->orderBy('id')->value('id');
        if ($storeId) {
            DB::table('users')->where('grade', '<', 5)->whereNull('store_id')->update(['store_id' => $storeId]);
        }
        DB::table('users')->where('grade', '>=', 5)->update(['store_id' => null]);
    }

    public function down(): void {
        // Tidak ada yang perlu dikembalikan (data keanggotaan toko tetap valid).
    }
};
