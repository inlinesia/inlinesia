<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Rilis bagan dipisahkan dari rilis urutan lomba: panitia boleh
     * memperlihatkan bagan turnamen lebih dulu atau sesudahnya.
     */
    public function up(): void
    {
        Schema::table('event_category_race_settings', function (Blueprint $table) {
            $table->timestamp('bracket_released_at')->nullable()->after('released_at');
        });
    }

    public function down(): void
    {
        Schema::table('event_category_race_settings', function (Blueprint $table) {
            $table->dropColumn('bracket_released_at');
        });
    }
};
