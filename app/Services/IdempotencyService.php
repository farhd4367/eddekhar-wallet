<?php

namespace App\Services;

use App\Exceptions\DuplicateIdempotencyKeyException;
use App\Models\IdempotencyKey;
use App\Repositories\Contracts\IdempotencyKeyRepositoryInterface;
use Illuminate\Support\Facades\Log;

class IdempotencyService
{
    public function __construct(
        private readonly IdempotencyKeyRepositoryInterface $repository,
    ) {}

    /**
     * Check for an existing idempotency record.
     * Returns null if key is new (safe to proceed).
     * Returns the stored response if the operation already completed.
     * Throws if the operation is still in-flight.
     */
    public function check(string $key, string $resourceType, array $requestData): ?array
    {
        $existing = $this->repository->find($key);

        if (!$existing || $existing->isExpired()) {
            return null;
        }

        if ($existing->isProcessing()) {
            throw new DuplicateIdempotencyKeyException($key);
        }

        if ($existing->isCompleted() && $existing->response_payload !== null) {
            Log::info('Idempotency cache hit', [
                'key'           => $key,
                'resource_type' => $resourceType,
                'resource_id'   => $existing->resource_id,
            ]);

            return $existing->response_payload;
        }

        return null;
    }

    public function begin(string $key, string $resourceType, array $requestData): void
    {
        $existing = $this->repository->find($key);

        if ($existing && !$existing->isExpired()) {
            return;
        }

        $this->repository->create($key, $resourceType, [
            'hash' => hash('sha256', json_encode($requestData)),
        ]);
    }

    public function complete(string $key, string $resourceId, array $responsePayload): void
    {
        $this->repository->markCompleted($key, $resourceId, $responsePayload);
    }

    public function fail(string $key): void
    {
        $this->repository->markFailed($key);
    }
}
