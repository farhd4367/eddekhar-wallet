<?php

namespace App\Jobs;

use App\Models\PayrollEvent;
use App\Services\PayrollService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessPayrollEvent implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $backoff = 60;
    public int $timeout = 120;

    public function __construct(
        private readonly string $payrollEventId,
    ) {}

    public function handle(PayrollService $payrollService): void
    {
        $event = PayrollEvent::find($this->payrollEventId);

        if (!$event) {
            Log::warning('ProcessPayrollEvent: event not found', ['id' => $this->payrollEventId]);
            return;
        }

        if (!$event->canRetry()) {
            Log::error('ProcessPayrollEvent: max attempts reached', [
                'event_id' => $event->event_id,
                'attempts' => $event->attempts,
            ]);
            return;
        }

        $payrollService->processEvent($event->event_id);
    }

    public function failed(\Throwable $exception): void
    {
        Log::error('ProcessPayrollEvent job permanently failed', [
            'payroll_event_id' => $this->payrollEventId,
            'error'            => $exception->getMessage(),
        ]);
    }
}
