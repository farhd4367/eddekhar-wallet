<?php

namespace App\DTOs;

final readonly class InitiateWithdrawalDTO
{
    public function __construct(
        public string $walletId,
        public string $amount,
        public string $currency,
        public array $bankAccountDetails,
        public ?string $idempotencyKey,
        public ?array $metadata,
    ) {}

    public static function fromArray(string $walletId, array $data): self
    {
        return new self(
            walletId:           $walletId,
            amount:             (string) $data['amount'],
            currency:           strtoupper($data['currency'] ?? 'SAR'),
            bankAccountDetails: $data['bank_account_details'],
            idempotencyKey:     $data['idempotency_key'] ?? null,
            metadata:           $data['metadata'] ?? null,
        );
    }
}
