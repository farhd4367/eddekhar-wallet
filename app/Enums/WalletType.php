<?php

namespace App\Enums;

enum WalletType: string
{
    case Salary  = 'salary';
    case Savings = 'savings';

    public function label(): string
    {
        return match($this) {
            self::Salary  => 'Salary Wallet',
            self::Savings => 'Savings Wallet',
        };
    }
}
