<?php

namespace App\DTOs;

final readonly class TransferDTO
{
    public function __construct(
        public string $fromWalletId,
        public string $toWalletId,
        public string $amount,
        public string $currency,
        public ?string $description,
        public ?string $idempotencyKey,
        public ?array $metadata,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            fromWalletId:   $data['from_wallet_id'],
            toWalletId:     $data['to_wallet_id'],
            amount:         (string) $data['amount'],
            currency:       strtoupper($data['currency'] ?? 'SAR'),
            description:    $data['description'] ?? null,
            idempotencyKey: $data['idempotency_key'] ?? null,
            metadata:       $data['metadata'] ?? null,
        );
    }
}
