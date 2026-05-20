<?php

namespace App\Jobs;

use App\Models\BankWithdrawal;
use App\Repositories\Contracts\BankWithdrawalRepositoryInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class SubmitWithdrawalToBank implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $backoff = 30;
    public int $timeout = 60;

    public function __construct(
        private readonly string $withdrawalId,
    ) {}

    public function handle(BankWithdrawalRepositoryInterface $repository): void
    {
        $withdrawal = $repository->findById($this->withdrawalId);

        if (!$withdrawal) {
            Log::warning('SubmitWithdrawalToBank: withdrawal not found', ['id' => $this->withdrawalId]);
            return;
        }

        if (!in_array($withdrawal->status->value, ['reserved', 'pending'])) {
            Log::info('SubmitWithdrawalToBank: skipping — not in submittable state', [
                'withdrawal_id' => $this->withdrawalId,
                'status'        => $withdrawal->status->value,
            ]);
            return;
        }

        try {
            // Simulate bank API call — in production, replace with actual HTTP client
            $bankReference = $this->simulateBankSubmission($withdrawal);

            $repository->markSubmitted($withdrawal->id, $bankReference);

            Log::info('Withdrawal submitted to bank', [
                'withdrawal_id'  => $withdrawal->id,
                'bank_reference' => $bankReference,
            ]);
        } catch (\Throwable $e) {
            Log::error('Failed to submit withdrawal to bank', [
                'withdrawal_id' => $withdrawal->id,
                'error'         => $e->getMessage(),
                'attempt'       => $this->attempts(),
            ]);

            throw $e;
        }
    }

    private function simulateBankSubmission(BankWithdrawal $withdrawal): string
    {
        // Simulated bank API response with a unique bank reference
        return 'BANK-' . strtoupper(Str::random(12));
    }

    public function failed(\Throwable $exception): void
    {
        Log::error('SubmitWithdrawalToBank job permanently failed', [
            'withdrawal_id' => $this->withdrawalId,
            'error'         => $exception->getMessage(),
        ]);

        $repository = app(BankWithdrawalRepositoryInterface::class);
        $repository->markFailed($this->withdrawalId, $exception->getMessage(), []);
    }
}
