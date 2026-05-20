<?php

namespace App\Listeners;

use App\Events\EmployeeStatusUpdated;
use Illuminate\Support\Facades\Log;

class LogEmployeeStatusUpdated
{
    public function handle(EmployeeStatusUpdated $event): void
    {
        Log::channel('stack')->info('Employee status changed', [
            'employee_id' => $event->employee->id,
            'new_status'  => $event->newStatus->value,
            'reason'      => $event->reason,
        ]);
    }
}
