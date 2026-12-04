<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('certificate_backgrounds', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('image_path');
            $table->string('orientation', 10)->default('landscape');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('certificate_backgrounds');
    }
};
