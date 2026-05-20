<?php

namespace App\Exceptions;

use RuntimeException;

class InsufficientBalanceException extends RuntimeException
{
    public function __construct(string $walletId, string $requested, string $available)
    {
        parent::__construct(
            "Insufficient balance in wallet [{$walletId}]. Requested: {$requested}, Available: {$available}"
        );
    }
}
