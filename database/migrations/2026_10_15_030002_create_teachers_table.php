<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('teachers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->restrictOnDelete()->cascadeOnUpdate();
            $table->string('nip', 30)->nullable()->unique();
            $table->string('subject', 100)->nullable();
            $table->string('phone', 25)->nullable();
            $table->string('photo', 255)->nullable();
            $table->string('position', 100)->nullable();
            $table->boolean('show_on_profile')->default(true)->index();
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->timestamp('updated_at')->nullable()->useCurrent()->useCurrentOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('teachers');
    }
};
