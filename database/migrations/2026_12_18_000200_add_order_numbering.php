<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('restaurants', function (Blueprint $table) {
            $table->string('order_prefix', 10)->default('')->after('ordering_enabled');
            $table->unsignedInteger('order_start')->default(1)->after('order_prefix');
            $table->unsignedTinyInteger('order_digits')->default(3)->after('order_start');
            $table->string('order_reset', 10)->default('daily')->after('order_digits'); // daily | never
            $table->unsignedTinyInteger('day_starts_at')->default(0)->after('order_reset'); // heure 0–12
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->date('business_date')->nullable()->after('dining_table_id');
            $table->unsignedInteger('number')->default(0)->after('business_date');
            $table->string('reference', 30)->default('')->after('number');
            $table->index(['restaurant_id', 'business_date', 'number']);
        });

        // numérote les commandes existantes : 1, 2, 3… par restaurant et par jour
        $counters = [];
        foreach (DB::table('orders')->orderBy('created_at')->orderBy('id')->get() as $o) {
            $day = substr($o->created_at, 0, 10);
            $key = $o->restaurant_id.'|'.$day;
            $counters[$key] = ($counters[$key] ?? 0) + 1;
            DB::table('orders')->where('id', $o->id)->update([
                'business_date' => $day,
                'number' => $counters[$key],
                'reference' => str_pad((string) $counters[$key], 3, '0', STR_PAD_LEFT),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['restaurant_id', 'business_date', 'number']);
            $table->dropColumn(['business_date', 'number', 'reference']);
        });
        Schema::table('restaurants', function (Blueprint $table) {
            $table->dropColumn(['order_prefix', 'order_start', 'order_digits', 'order_reset', 'day_starts_at']);
        });
    }
};
