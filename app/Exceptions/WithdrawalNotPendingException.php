<?php

namespace App\Exceptions;

use RuntimeException;

class WithdrawalNotPendingException extends RuntimeException
{
    public function __construct(string $withdrawalId, string $currentStatus)
    {
        parent::__construct(
            "Withdrawal [{$withdrawalId}] cannot be processed — current status is [{$currentStatus}]."
        );
    }
}
