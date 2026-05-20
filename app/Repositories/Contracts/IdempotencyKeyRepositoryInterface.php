<?php

namespace App\Repositories\Contracts;

use App\Models\IdempotencyKey;

interface IdempotencyKeyRepositoryInterface
{
    public function find(string $key): ?IdempotencyKey;

    public function create(string $key, string $resourceType, array $requestHash): IdempotencyKey;

    public function markCompleted(string $key, string $resourceId, array $responsePayload): void;

    public function markFailed(string $key): void;

    public function deleteExpired(): int;
}
