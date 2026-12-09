<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Pesanan tetap ada saat meja dihapus: simpan nama meja di pesanan dan izinkan dining_table_id kosong. */
return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasColumn('orders', 'table_name')) {
            Schema::table('orders', fn (Blueprint $t) => $t->string('table_name', 50)->nullable());
        }
        DB::statement('UPDATE orders SET table_name = (SELECT name FROM dining_tables WHERE dining_tables.id = orders.dining_table_id) WHERE table_name IS NULL');

        Schema::table('orders', fn (Blueprint $t) => $t->dropForeign(['dining_table_id']));
        Schema::table('orders', fn (Blueprint $t) => $t->unsignedBigInteger('dining_table_id')->nullable()->change());
        Schema::table('orders', fn (Blueprint $t) => $t->foreign('dining_table_id')->references('id')->on('dining_tables')->nullOnDelete());
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $t) => $t->dropForeign(['dining_table_id']));
        Schema::table('orders', fn (Blueprint $t) => $t->foreign('dining_table_id')->references('id')->on('dining_tables'));
        // Kolom table_name dan sifat nullable dibiarkan agar data tidak hilang.
    }
};
