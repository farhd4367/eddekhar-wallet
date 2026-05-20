<?php

namespace App\Services;

use App\DTOs\CreateApiKeyDTO;
use App\Models\ApiKey;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ApiKeyService
{
    public function create(CreateApiKeyDTO $dto, User $createdBy): array
    {
        $rawSecret = Str::random(64);
        $keyId     = 'ek_' . Str::random(32);

        $apiKey = ApiKey::create([
            'name'        => $dto->name,
            'description' => $dto->description,
            'key_id'      => $keyId,
            'secret_hash' => Crypt::encryptString($rawSecret),
            'permissions' => $dto->permissions,
            'expires_at'  => $dto->expiresAt,
            'created_by'  => $createdBy->id,
            'is_active'   => true,
        ]);

        Log::info('API key created', [
            'api_key_id' => $apiKey->id,
            'name'       => $apiKey->name,
            'created_by' => $createdBy->id,
        ]);

        return [
            'api_key'    => $apiKey,
            'key_id'     => $keyId,
            'key_secret' => $rawSecret,
            'message'    => 'Store the key_secret safely — it will not be shown again.',
        ];
    }

    public function list(int $perPage = 20): LengthAwarePaginator
    {
        return ApiKey::orderByDesc('created_at')->paginate($perPage);
    }

    public function revoke(string $uuid): ApiKey
    {
        $apiKey = ApiKey::where('uuid', $uuid)->firstOrFail();
        $apiKey->update(['is_active' => false]);

        Log::info('API key revoked', ['api_key_id' => $apiKey->id]);

        return $apiKey;
    }

    public function rotate(string $uuid): array
    {
        $apiKey    = ApiKey::where('uuid', $uuid)->firstOrFail();
        $rawSecret = Str::random(64);

        $apiKey->update([
            'secret_hash' => Crypt::encryptString($rawSecret),
            'is_active'   => true,
        ]);

        Log::info('API key rotated', ['api_key_id' => $apiKey->id]);

        return [
            'api_key'    => $apiKey->fresh(),
            'key_id'     => $apiKey->key_id,
            'key_secret' => $rawSecret,
            'message'    => 'Store the new key_secret safely — it will not be shown again.',
        ];
    }
}
