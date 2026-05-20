<?php

namespace App\Exceptions;

use RuntimeException;

class WalletFrozenException extends RuntimeException
{
    public function __construct(string $walletId)
    {
        parent::__construct("Wallet [{$walletId}] is not in an operable state.");
    }
}
