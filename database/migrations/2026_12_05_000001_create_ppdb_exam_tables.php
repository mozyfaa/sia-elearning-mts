<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ppdb_exam_packages', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('ppdb_exam_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('package_id')->constrained('ppdb_exam_packages')->restrictOnDelete();
            $table->unsignedInteger('version_number');
            $table->enum('status', ['draft', 'published', 'archived'])->default('draft');
            $table->unsignedInteger('duration_minutes');
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->unique(['package_id', 'version_number'], 'ppdb_exam_version_number_unique');
        });

        Schema::create('ppdb_exam_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_version_id')->constrained('ppdb_exam_versions')->restrictOnDelete();
            $table->text('question_text');
            $table->unsignedInteger('position');
            $table->timestamps();
            $table->unique(['exam_version_id', 'position'], 'ppdb_exam_question_position_unique');
        });

        Schema::create('ppdb_exam_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('question_id')->constrained('ppdb_exam_questions')->restrictOnDelete();
            $table->enum('option_code', ['A', 'B', 'C', 'D']);
            $table->text('option_text');
            $table->boolean('is_correct')->default(false);
            $table->timestamps();
            $table->unique(['question_id', 'option_code'], 'ppdb_exam_option_code_unique');
            $table->unique(['id', 'question_id'], 'ppdb_exam_option_id_question_unique');
        });

        Schema::create('ppdb_exam_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ppdb_registration_id')->constrained('ppdb_registrations')->restrictOnDelete();
            $table->foreignId('exam_version_id')->constrained('ppdb_exam_versions')->restrictOnDelete();
            $table->timestamp('assigned_at');
            $table->foreignId('assigned_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['ppdb_registration_id', 'exam_version_id'], 'ppdb_exam_assignment_unique');
        });

        Schema::create('ppdb_exam_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assignment_id')->unique()->constrained('ppdb_exam_assignments')->restrictOnDelete();
            $table->timestamp('started_at');
            $table->timestamp('expires_at');
            $table->timestamp('submitted_at')->nullable();
            $table->enum('status', ['in_progress', 'submitted', 'expired'])->default('in_progress');
            $table->decimal('score', 5, 2)->nullable();
            $table->timestamps();
        });

        Schema::create('ppdb_exam_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attempt_id')->constrained('ppdb_exam_attempts')->restrictOnDelete();
            $table->foreignId('question_id')->constrained('ppdb_exam_questions')->restrictOnDelete();
            $table->foreignId('selected_option_id');
            $table->timestamps();
            $table->unique(['attempt_id', 'question_id'], 'ppdb_exam_answer_unique');
            $table->foreign(['selected_option_id', 'question_id'], 'ppdb_exam_answer_option_question_fk')
                ->references(['id', 'question_id'])->on('ppdb_exam_options')->restrictOnDelete();
        });

        Schema::create('ppdb_exam_requirements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete();
            $table->foreignId('exam_version_id')->constrained('ppdb_exam_versions')->restrictOnDelete();
            $table->foreignId('ppdb_wave_id')->nullable()->constrained('ppdb_waves')->restrictOnDelete();
            $table->foreignId('ppdb_track_id')->nullable()->constrained('ppdb_tracks')->restrictOnDelete();
            $table->date('effective_from');
            $table->boolean('is_enabled')->default(false);
            $table->timestamps();
            $table->index(['academic_year_id', 'is_enabled', 'effective_from'], 'ppdb_exam_requirement_scope_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ppdb_exam_requirements');
        Schema::dropIfExists('ppdb_exam_answers');
        Schema::dropIfExists('ppdb_exam_attempts');
        Schema::dropIfExists('ppdb_exam_assignments');
        Schema::dropIfExists('ppdb_exam_options');
        Schema::dropIfExists('ppdb_exam_questions');
        Schema::dropIfExists('ppdb_exam_versions');
        Schema::dropIfExists('ppdb_exam_packages');
    }
};
