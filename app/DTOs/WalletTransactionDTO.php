<?php

namespace App\DTOs;

use App\Enums\TransactionType;

final readonly class WalletTransactionDTO
{
    public function __construct(
        public string $walletId,
        public TransactionType $type,
        public string $amount,
        public string $referenceId,
        public string $currency,
        public ?string $description,
        public ?array $metadata,
        public ?string $relatedTransactionId,
    ) {}
}
