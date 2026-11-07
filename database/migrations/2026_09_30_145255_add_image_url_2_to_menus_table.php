<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('menus', 'image_url_2')) {
            Schema::table('menus', function (Blueprint $table) {
                $table->string('image_url_2')
                    ->nullable()
                    ->after('image_url');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('menus', 'image_url_2')) {
            Schema::table('menus', function (Blueprint $table) {
                $table->dropColumn('image_url_2');
            });
        }
    }
};
