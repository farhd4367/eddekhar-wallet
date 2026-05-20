<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transfer_records', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('reference_id', 100)->unique();
            $table->uuid('from_wallet_id');
            $table->uuid('to_wallet_id');
            $table->decimal('amount', 20, 2);
            $table->string('currency', 3)->default('SAR');
            $table->enum('status', ['pending', 'completed', 'failed', 'reversed'])->default('pending');
            $table->string('description')->nullable();
            $table->json('metadata')->nullable();
            $table->uuid('from_transaction_id')->nullable();
            $table->uuid('to_transaction_id')->nullable();
            $table->timestamps();

            $table->foreign('from_wallet_id')
                ->references('id')
                ->on('wallets')
                ->onDelete('restrict');

            $table->foreign('to_wallet_id')
                ->references('id')
                ->on('wallets')
                ->onDelete('restrict');

            $table->index('reference_id');
            $table->index('from_wallet_id');
            $table->index('to_wallet_id');
            $table->index('status');
            $table->index(['from_wallet_id', 'status']);
            $table->index(['to_wallet_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transfer_records');
    }
};
