<?php

namespace App\DTOs;

use App\Enums\WalletType;

final readonly class CreateWalletDTO
{
    public function __construct(
        public string $employeeId,
        public WalletType $type,
        public string $currency,
        public ?array $metadata,
    ) {}

    public static function fromArray(string $employeeId, array $data): self
    {
        return new self(
            employeeId: $employeeId,
            type:       WalletType::from($data['type']),
            currency:   strtoupper($data['currency'] ?? 'SAR'),
            metadata:   $data['metadata'] ?? null,
        );
    }
}
