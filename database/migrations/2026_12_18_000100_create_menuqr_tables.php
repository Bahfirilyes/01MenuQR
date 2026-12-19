<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('restaurants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->json('tagline')->nullable();          // {fr, ar, en}
            $table->string('phone', 30)->nullable();
            $table->string('whatsapp', 20)->nullable();   // format international sans +
            $table->string('address')->nullable();
            $table->string('wilaya', 60)->nullable();
            $table->string('opening_hours')->nullable();
            $table->string('logo_path')->nullable();
            $table->string('cover_path')->nullable();
            $table->string('color', 7)->default('#a8401f');
            $table->json('locales');                      // langues activées, ex. ["fr","ar"]
            $table->string('default_locale', 2)->default('fr');
            $table->boolean('ordering_enabled')->default(true);
            $table->boolean('is_active')->default(true);
            $table->string('plan', 20)->default('essentiel');
            $table->date('expires_at')->nullable();
            $table->timestamps();
        });

        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $table->json('name');
            $table->unsignedInteger('position')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['restaurant_id', 'position']);
        });

        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->json('name');
            $table->json('description')->nullable();
            $table->unsignedInteger('price');             // en dinars
            $table->string('image_path')->nullable();
            $table->boolean('is_available')->default(true);
            $table->boolean('is_featured')->default(false); // plat du jour / recommandé
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
            $table->index(['category_id', 'position']);
        });

        Schema::create('dining_tables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $table->string('label', 40);
            $table->string('code', 12)->unique();
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('dining_table_id')->nullable()->constrained()->nullOnDelete();
            $table->json('lines');                        // [{item_id, name, qty, price}]
            $table->unsignedInteger('total');
            $table->string('note', 500)->nullable();
            $table->string('locale', 2);
            $table->timestamp('created_at')->useCurrent();
            $table->index(['restaurant_id', 'created_at']);
        });

        Schema::create('menu_views', function (Blueprint $table) {
            $table->id();
            $table->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $table->date('day');
            $table->unsignedInteger('views')->default(0);
            $table->unique(['restaurant_id', 'day']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menu_views');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('dining_tables');
        Schema::dropIfExists('items');
        Schema::dropIfExists('categories');
        Schema::dropIfExists('restaurants');
    }
};
