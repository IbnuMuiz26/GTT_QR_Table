<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('settings', function (Blueprint $t) {
            $t->string('key')->primary();
            $t->text('value')->nullable();
        });
        Schema::table('menus', function (Blueprint $t) {
            $t->unsignedInteger('promo_price')->nullable();
        });
        Schema::table('order_items', function (Blueprint $t) {
            $t->unsignedInteger('original_price')->nullable();
        });
        Schema::table('orders', function (Blueprint $t) {
            $t->unsignedInteger('cash_received')->nullable();
            $t->integer('cash_change')->nullable();
        });
    }
    public function down(): void {
        Schema::table('orders', fn (Blueprint $t) => $t->dropColumn(['cash_received', 'cash_change']));
        Schema::table('order_items', fn (Blueprint $t) => $t->dropColumn('original_price'));
        Schema::table('menus', fn (Blueprint $t) => $t->dropColumn('promo_price'));
        Schema::dropIfExists('settings');
    }
};
