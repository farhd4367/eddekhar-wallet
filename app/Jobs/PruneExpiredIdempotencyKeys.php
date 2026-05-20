<?php

namespace App\Jobs;

use App\Repositories\Contracts\IdempotencyKeyRepositoryInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class PruneExpiredIdempotencyKeys implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(IdempotencyKeyRepositoryInterface $repository): void
    {
        $deleted = $repository->deleteExpired();

        Log::info('Pruned expired idempotency keys', ['count' => $deleted]);
    }
}
