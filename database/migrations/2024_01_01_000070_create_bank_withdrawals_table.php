<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bank_withdrawals', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('wallet_id');
            $table->string('reference_id', 100)->unique();
            $table->string('bank_reference', 255)->nullable()->unique();
            $table->decimal('amount', 20, 2);
            $table->string('currency', 3)->default('SAR');
            $table->enum('status', [
                'pending',
                'reserved',
                'submitted',
                'completed',
                'failed',
                'cancelled',
            ])->default('pending');
            $table->json('bank_account_details');
            $table->json('callback_payload')->nullable();
            $table->string('failure_reason')->nullable();
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('reserved_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->timestamp('callback_received_at')->nullable();
            $table->timestamps();

            $table->foreign('wallet_id')
                ->references('id')
                ->on('wallets')
                ->onDelete('restrict');

            $table->index('wallet_id');
            $table->index('reference_id');
            $table->index('bank_reference');
            $table->index('status');
            $table->index(['wallet_id', 'status']);
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bank_withdrawals');
    }
};
