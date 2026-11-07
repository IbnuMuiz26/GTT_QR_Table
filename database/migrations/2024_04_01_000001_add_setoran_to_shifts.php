<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('shifts', function (Blueprint $t) {
            $t->bigInteger('setoran')->nullable();
            $t->bigInteger('expected_cash')->nullable();
            $t->bigInteger('selisih')->nullable();
        });
    }
    public function down(): void {
        Schema::table('shifts', fn (Blueprint $t) => $t->dropColumn(['setoran','expected_cash','selisih']));
    }
};
