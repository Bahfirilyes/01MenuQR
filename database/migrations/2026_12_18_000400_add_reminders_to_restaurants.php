<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('restaurants', function (Blueprint $table) {
            // dernier rappel envoyé, sous la forme « 2026-12-21|7 » (échéance|jours restants) : évite les doublons
            $table->string('last_reminder', 20)->nullable()->after('expires_at');
            $table->index('expires_at');
        });
    }

    public function down(): void
    {
        Schema::table('restaurants', function (Blueprint $table) {
            $table->dropIndex(['expires_at']);
            $table->dropColumn('last_reminder');
        });
    }
};
