<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->string('title', 255);
            $table->string('slug', 255)->unique();
            $table->string('excerpt', 500);
            $table->longText('content');
            $table->string('image', 255)->nullable();
            $table->enum('category', ['berita', 'pengumuman'])->default('berita');
            $table->boolean('is_important')->default(false);
            $table->boolean('is_published')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->foreignId('author_id')->constrained('users')->restrictOnDelete()->cascadeOnUpdate();
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->timestamp('updated_at')->nullable()->useCurrent()->useCurrentOnUpdate();

            $table->index(['is_published', 'category', 'is_important', 'published_at'], 'idx_announcements_pub_cat');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('announcements');
    }
};
