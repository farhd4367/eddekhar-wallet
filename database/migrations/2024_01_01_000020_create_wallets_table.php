<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wallets', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('employee_id');
            $table->enum('type', ['salary', 'savings'])->default('salary');
            $table->string('currency', 3)->default('SAR');
            $table->decimal('balance', 20, 2)->default(0.00);
            $table->decimal('reserved_balance', 20, 2)->default(0.00);
            $table->enum('status', ['active', 'frozen', 'closed'])->default('active');
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->foreign('employee_id')
                ->references('id')
                ->on('employees')
                ->onDelete('cascade');

            $table->unique(['employee_id', 'type', 'currency']);
            $table->index('employee_id');
            $table->index('status');
            $table->index(['employee_id', 'type']);
            $table->index(['employee_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wallets');
    }
};
