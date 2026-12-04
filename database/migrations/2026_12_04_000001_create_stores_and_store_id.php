<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Multi-toko: tabel stores + kolom store_id di data per toko. Semua data yang ada masuk ke toko GTT1,
// pesanan/shift lama dicap ulang ke kode GTT1. Admin (grade 5) menjadi pemilik (store_id NULL = semua toko);
// Staff/Kasir terikat ke GTT1.
return new class extends Migration {
    private array $tables = ['users', 'menus', 'dining_tables', 'orders', 'shifts', 'notifications_app'];

    public function up(): void {
        if (!Schema::hasTable('stores')) {
            Schema::create('stores', function (Blueprint $t) {
                $t->id();
                $t->string('code', 6)->unique();
                $t->string('name', 100);
                $t->string('address', 200)->nullable();
                $t->string('phone', 50)->nullable();
                $t->boolean('is_active')->default(true);
                $t->timestamps();
            });
        }

        $get = fn (string $k, $d = null) => DB::table('settings')->where('key', $k)->value('value') ?: $d;
        $storeId = DB::table('stores')->where('code', 'GTT1')->value('id');
        if (!$storeId) {
            $storeId = DB::table('stores')->insertGetId([
                'code' => 'GTT1',
                'name' => $get('restaurant_name', 'Gerobak TITIKTEMU'),
                'address' => $get('restaurant_address'),
                'phone' => $get('contact_phone'),
                'is_active' => true,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        foreach ($this->tables as $table) {
            if (Schema::hasTable($table) && !Schema::hasColumn($table, 'store_id')) {
                Schema::table($table, fn (Blueprint $t) => $t->unsignedBigInteger('store_id')->nullable()->index());
            }
            if (Schema::hasTable($table)) {
                DB::table($table)->whereNull('store_id')->update(['store_id' => $storeId]);
            }
        }
        // Pemilik (Admin grade 5) tidak terikat satu toko
        DB::table('users')->where('grade', '>=', 5)->update(['store_id' => null]);

        // Semua data lama dicap ulang ke GTT1
        foreach (['orders', 'shifts'] as $table) {
            if (Schema::hasColumn($table, 'store_code')) DB::table($table)->update(['store_code' => 'GTT1']);
        }
        DB::table('settings')->where('key', 'store_code')->update(['value' => 'GTT1']);
    }

    public function down(): void {
        foreach ($this->tables as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'store_id')) {
                Schema::table($table, function (Blueprint $t) { $t->dropIndex(['store_id']); $t->dropColumn('store_id'); });
            }
        }
        Schema::dropIfExists('stores');
    }
};
