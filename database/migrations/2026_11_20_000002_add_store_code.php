<?php
use App\Support\StoreCode;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Kode toko: diatur sekali lewat env STORE_CODE (default GTT), dikunci di settings,
// lalu dicap ke pesanan dan shift. Data lama diberi kode toko yang sama (backfill).
return new class extends Migration {
    public function up(): void {
        $code = StoreCode::code(); // validasi + kunci ke settings; gagal jelas kalau STORE_CODE tidak valid

        foreach (['orders', 'shifts'] as $table) {
            if (!Schema::hasColumn($table, 'store_code')) {
                Schema::table($table, function (Blueprint $t) {
                    $t->string('store_code', 6)->nullable()->index();
                });
            }
            DB::table($table)->whereNull('store_code')->update(['store_code' => $code]);
        }
    }

    public function down(): void {
        foreach (['orders', 'shifts'] as $table) {
            if (Schema::hasColumn($table, 'store_code')) {
                Schema::table($table, function (Blueprint $t) {
                    $t->dropIndex(['store_code']);
                    $t->dropColumn('store_code');
                });
            }
        }
        DB::table('settings')->where('key', StoreCode::KEY)->delete();
    }
};
