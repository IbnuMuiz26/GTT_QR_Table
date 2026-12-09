<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Centang "Hapus latar di Beranda" per menu. null/true = tampil cutout bila ada, false = selalu foto asli. */
return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasColumn('menus', 'hapus_latar')) {
            Schema::table('menus', fn (Blueprint $t) => $t->boolean('hapus_latar')->nullable());
        }
    }

    public function down(): void
    {
        Schema::table('menus', fn (Blueprint $t) => $t->dropColumn('hapus_latar'));
    }
};
