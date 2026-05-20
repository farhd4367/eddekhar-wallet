<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payroll_events', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('event_id', 255)->unique();
            $table->enum('event_type', [
                'employee_onboarding',
                'employee_status_update',
                'salary_run',
            ]);
            $table->uuid('employee_id')->nullable();
            $table->json('payload');
            $table->enum('status', ['pending', 'processing', 'processed', 'failed', 'skipped'])->default('pending');
            $table->text('failure_reason')->nullable();
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->unsignedTinyInteger('max_attempts')->default(3);
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            $table->index('event_id');
            $table->index('event_type');
            $table->index('status');
            $table->index('employee_id');
            $table->index(['status', 'scheduled_at']);
            $table->index(['event_type', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_events');
    }
};
