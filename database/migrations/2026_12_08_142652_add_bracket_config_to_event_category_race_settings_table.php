<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pengaturan bagan per babak: mode normal/dilewati/langsung podium,
     * orang per heat, dan jumlah yang lolos ke babak berikutnya.
     */
    public function up(): void
    {
        Schema::table('event_category_race_settings', function (Blueprint $table) {
            $table->json('bracket_config')->nullable()->after('bracket_released_at');
        });
    }

    public function down(): void
    {
        Schema::table('event_category_race_settings', function (Blueprint $table) {
            $table->dropColumn('bracket_config');
        });
    }
};
