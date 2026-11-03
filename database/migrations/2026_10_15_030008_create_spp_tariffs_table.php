<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('spp_tariffs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreignId('ppdb_wave_id')->constrained('ppdb_waves')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreignId('ppdb_track_id')->constrained('ppdb_tracks')->restrictOnDelete()->cascadeOnUpdate();
            $table->unsignedInteger('amount_per_month');
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->timestamp('updated_at')->nullable()->useCurrent()->useCurrentOnUpdate();

            $table->unique(['academic_year_id', 'ppdb_wave_id', 'ppdb_track_id'], 'uk_spp_tariffs_year_wave_track');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('spp_tariffs');
    }
};
