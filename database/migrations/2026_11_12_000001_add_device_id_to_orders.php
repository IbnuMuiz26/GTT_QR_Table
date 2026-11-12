<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('orders', fn (Blueprint $t) => $t->string('device_id', 32)->nullable()->index());
    }
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $t) {
            $t->dropIndex(['device_id']);
            $t->dropColumn('device_id');
        });
    }
};
