<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('menus', function (Blueprint $t) {
            $t->string('image_url')->nullable();
            $t->text('description')->nullable();
        });
        Schema::create('menu_addon_groups', function (Blueprint $t) {
            $t->id();
            $t->foreignId('menu_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->string('type')->default('single'); // single | multiple
            $t->boolean('is_required')->default(false);
            $t->unsignedInteger('sort')->default(0);
            $t->timestamps();
        });
        Schema::create('menu_addon_options', function (Blueprint $t) {
            $t->id();
            $t->foreignId('group_id')->constrained('menu_addon_groups')->cascadeOnDelete();
            $t->string('name');
            $t->unsignedInteger('price')->default(0);
            $t->boolean('is_default')->default(false);
            $t->unsignedInteger('sort')->default(0);
            $t->timestamps();
        });
        Schema::table('order_items', function (Blueprint $t) {
            $t->json('addons')->nullable();
        });
    }
    public function down(): void {
        Schema::table('order_items', fn (Blueprint $t) => $t->dropColumn('addons'));
        Schema::dropIfExists('menu_addon_options');
        Schema::dropIfExists('menu_addon_groups');
        Schema::table('menus', fn (Blueprint $t) => $t->dropColumn(['image_url', 'description']));
    }
};
