<?php

namespace App\Enums;

enum BankWithdrawalStatus: string
{
    case Pending   = 'pending';
    case Reserved  = 'reserved';
    case Submitted = 'submitted';
    case Completed = 'completed';
    case Failed    = 'failed';
    case Cancelled = 'cancelled';
}
