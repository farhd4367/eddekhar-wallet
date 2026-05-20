<?php

namespace App\Exceptions;

use RuntimeException;

class CurrencyMismatchException extends RuntimeException
{
    public function __construct(string $from, string $to)
    {
        parent::__construct("Currency mismatch: cannot transfer from [{$from}] to [{$to}].");
    }
}
