<?php

namespace App\DTOs;

final readonly class CreateApiKeyDTO
{
    public function __construct(
        public string $name,
        public ?string $description,
        public ?array $permissions,
        public ?string $expiresAt,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            name:        $data['name'],
            description: $data['description'] ?? null,
            permissions: $data['permissions'] ?? null,
            expiresAt:   $data['expires_at'] ?? null,
        );
    }
}
