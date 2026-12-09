<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Tombol Habis: menu ditandai habis untuk satu hari (otomatis tersedia lagi besok) dan tiap perubahan dicatat. */
return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasColumn('menus', 'sold_out_on')) {
            Schema::table('menus', fn (Blueprint $t) => $t->date('sold_out_on')->nullable());
        }
        Schema::create('menu_habis_logs', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('store_id')->nullable()->index();
            $t->unsignedBigInteger('menu_id')->nullable();
            $t->string('menu_name', 120);
            $t->string('action', 12); // habis | tersedia
            $t->unsignedBigInteger('user_id')->nullable();
            $t->string('user_name', 80)->nullable();
            $t->string('user_nik', 12)->nullable();
            $t->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menu_habis_logs');
        Schema::table('menus', fn (Blueprint $t) => $t->dropColumn('sold_out_on'));
    }
};
