<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('event_registrations', function (Blueprint $table): void {
            $table->string('bib_number', 4)->nullable()->after('status');
            $table->timestamp('bib_assigned_at')->nullable()->after('bib_number');
            $table->unique(['event_id', 'bib_number'], 'event_registrations_event_bib_unique');
        });
    }

    public function down(): void
    {
        Schema::table('event_registrations', function (Blueprint $table): void {
            $table->dropUnique('event_registrations_event_bib_unique');
            $table->dropColumn(['bib_number', 'bib_assigned_at']);
        });
    }
};
