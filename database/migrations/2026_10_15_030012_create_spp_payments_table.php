<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('spp_payments', function (Blueprint $table) {
            $table->id();
            $table->string('receipt_number', 30)->unique();
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete()->cascadeOnUpdate();
            $table->unsignedInteger('total_amount');
            $table->enum('method', ['cash', 'transfer', 'qris'])->default('cash');
            $table->date('paid_at');
            $table->string('proof_path', 255)->nullable();
            $table->string('note', 500)->nullable();
            $table->foreignId('received_by')->constrained('users')->restrictOnDelete()->cascadeOnUpdate();
            $table->timestamp('voided_at')->nullable();
            $table->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete()->cascadeOnUpdate();
            $table->string('void_reason', 500)->nullable();
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->timestamp('updated_at')->nullable()->useCurrent()->useCurrentOnUpdate();

            $table->index(['paid_at', 'method']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('spp_payments');
    }
};
