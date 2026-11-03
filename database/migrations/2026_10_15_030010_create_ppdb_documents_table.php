<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('ppdb_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ppdb_registration_id')->constrained('ppdb_registrations')->cascadeOnDelete()->cascadeOnUpdate();
            $table->enum('type', [
                'birth_certificate',
                'family_card',
                'diploma',
                'photo',
                'kip',
                'report_card',
            ]);
            $table->string('file_path', 255);
            $table->string('original_name', 255);
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending')->index();
            $table->string('note', 500)->nullable();
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->timestamp('updated_at')->nullable()->useCurrent()->useCurrentOnUpdate();

            $table->unique(['ppdb_registration_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ppdb_documents');
    }
};
