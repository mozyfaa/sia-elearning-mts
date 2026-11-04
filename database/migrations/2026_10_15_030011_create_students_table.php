<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreignId('ppdb_registration_id')->nullable()->unique()->constrained('ppdb_registrations')->nullOnDelete()->cascadeOnUpdate();
            $table->string('nis', 20)->unique();
            $table->char('nisn', 10)->unique();
            $table->char('nik', 16)->nullable();
            $table->string('full_name', 150);
            $table->enum('gender', ['L', 'P']);
            $table->string('birth_place', 100);
            $table->date('birth_date');
            $table->text('address');
            $table->string('phone', 25);
            $table->string('father_name', 150);
            $table->string('mother_name', 150);
            $table->string('guardian_name', 150)->nullable();
            $table->string('guardian_phone', 25);
            $table->foreignId('classroom_id')->constrained('classrooms')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreignId('entry_academic_year_id')->constrained('academic_years')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreignId('ppdb_wave_id')->nullable()->constrained('ppdb_waves')->nullOnDelete()->cascadeOnUpdate();
            $table->foreignId('ppdb_track_id')->nullable()->constrained('ppdb_tracks')->nullOnDelete()->cascadeOnUpdate();
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->timestamp('updated_at')->nullable()->useCurrent()->useCurrentOnUpdate();

            $table->index(['classroom_id', 'status']);
            $table->index(['ppdb_wave_id', 'ppdb_track_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('students');
    }
};
