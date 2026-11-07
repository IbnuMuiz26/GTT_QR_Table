<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('users', fn (Blueprint $t) => $t->string('role')->default('karyawan'));
        Schema::create('dining_tables', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->string('token')->unique();
            $t->boolean('is_active')->default(true); $t->timestamps();
        });
        Schema::create('menus', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->string('category')->default('Umum');
            $t->unsignedInteger('price'); $t->boolean('is_available')->default(true); $t->timestamps();
        });
        Schema::create('orders', function (Blueprint $t) {
            $t->id(); $t->string('code')->unique();
            $t->foreignId('dining_table_id')->constrained();
            $t->string('customer_name')->nullable(); $t->text('note')->nullable();
            $t->unsignedInteger('total'); $t->string('status')->default('pending'); // pending|done
            $t->timestamp('done_at')->nullable(); $t->foreignId('done_by')->nullable();
            $t->timestamps();
        });
        Schema::create('order_items', function (Blueprint $t) {
            $t->id(); $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->string('name'); $t->unsignedInteger('price'); $t->unsignedInteger('qty');
        });
    }
    public function down(): void {
        Schema::dropIfExists('order_items'); Schema::dropIfExists('orders');
        Schema::dropIfExists('menus'); Schema::dropIfExists('dining_tables');
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('role'));
    }
};
