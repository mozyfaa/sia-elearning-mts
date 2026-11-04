<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ppdb_registrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->restrictOnDelete()->cascadeOnUpdate();
            $table->string('registration_number', 30)->unique();
            $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreignId('ppdb_wave_id')->constrained('ppdb_waves')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreignId('ppdb_track_id')->constrained('ppdb_tracks')->restrictOnDelete()->cascadeOnUpdate();

            // Biodata
            $table->string('full_name', 150);
            $table->char('nisn', 10)->unique();
            $table->char('nik', 16);
            $table->char('family_card_number', 16);
            $table->enum('gender', ['L', 'P']);
            $table->string('birth_place', 100);
            $table->date('birth_date');
            $table->text('address');
            $table->string('phone', 25);

            // Asal Sekolah
            $table->string('previous_school', 150);
            $table->year('graduation_year');
            $table->decimal('report_average', 5, 2)->nullable();

            // Orang Tua / Wali
            $table->string('father_name', 150);
            $table->string('father_job', 100);
            $table->string('mother_name', 150);
            $table->string('mother_job', 100);
            $table->string('guardian_name', 150)->nullable();
            $table->string('guardian_phone', 25);

            // Status & Proses Verifikasi
            $table->enum('status', [
                'pending_documents',
                'waiting_verification',
                'revision',
                'accepted',
                'rejected',
            ])->default('pending_documents');
            $table->text('admin_note')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete()->cascadeOnUpdate();
            $table->timestamp('decided_at')->nullable();
            $table->foreignId('classroom_id')->nullable()->constrained('classrooms')->nullOnDelete()->cascadeOnUpdate();
            $table->timestamp('submitted_at')->nullable();

            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->timestamp('updated_at')->nullable()->useCurrent()->useCurrentOnUpdate();

            $table->index(['academic_year_id', 'ppdb_wave_id', 'ppdb_track_id', 'status'], 'idx_ppdb_reg_filter');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ppdb_registrations');
    }
};
