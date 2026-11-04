<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ppdb_quotas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ppdb_wave_id')->constrained('ppdb_waves')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreignId('ppdb_track_id')->constrained('ppdb_tracks')->restrictOnDelete()->cascadeOnUpdate();
            $table->unsignedSmallInteger('quota')->default(0);
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->timestamp('updated_at')->nullable()->useCurrent()->useCurrentOnUpdate();

            $table->unique(['ppdb_wave_id', 'ppdb_track_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ppdb_quotas');
    }
};
