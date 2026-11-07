<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        if (!Schema::hasColumn('orders', 'customer_phone')) {
            Schema::table('orders', function (Blueprint $t) {
                $t->string('customer_phone', 20)->nullable();
            });
        }
    }
    public function down(): void {
        if (Schema::hasColumn('orders', 'customer_phone')) {
            Schema::table('orders', fn (Blueprint $t) => $t->dropColumn('customer_phone'));
        }
    }
};
