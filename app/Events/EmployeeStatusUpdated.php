<?php

namespace App\Events;

use App\Enums\EmployeeStatus;
use App\Models\Employee;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class EmployeeStatusUpdated
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly Employee $employee,
        public readonly EmployeeStatus $newStatus,
        public readonly ?string $reason,
    ) {}
}
