<?php

namespace App\Repositories\Eloquent;

use App\Models\IdempotencyKey;
use App\Repositories\Contracts\IdempotencyKeyRepositoryInterface;
use Illuminate\Support\Facades\Config;

class IdempotencyKeyRepository implements IdempotencyKeyRepositoryInterface
{
    public function find(string $key): ?IdempotencyKey
    {
        return IdempotencyKey::where('key', $key)->first();
    }

    public function create(string $key, string $resourceType, array $requestHash): IdempotencyKey
    {
        $ttlHours = (int) Config::get('wallet.idempotency_key_ttl_hours', 24);

        return IdempotencyKey::create([
            'key'           => $key,
            'resource_type' => $resourceType,
            'request_hash'  => $requestHash,
            'status'        => 'processing',
            'expires_at'    => now()->addHours($ttlHours),
        ]);
    }

    public function markCompleted(string $key, string $resourceId, array $responsePayload): void
    {
        IdempotencyKey::where('key', $key)->update([
            'resource_id'      => $resourceId,
            'response_payload' => $responsePayload,
            'status'           => 'completed',
        ]);
    }

    public function markFailed(string $key): void
    {
        IdempotencyKey::where('key', $key)->update(['status' => 'failed']);
    }

    public function deleteExpired(): int
    {
        return IdempotencyKey::where('expires_at', '<', now())->delete();
    }
}
