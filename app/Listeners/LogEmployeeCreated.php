<?php

namespace App\Listeners;

use App\Events\EmployeeCreated;
use Illuminate\Support\Facades\Log;

class LogEmployeeCreated
{
    public function handle(EmployeeCreated $event): void
    {
        Log::channel('stack')->info('Employee provisioning complete', [
            'employee_id'   => $event->employee->id,
            'employee_code' => $event->employee->employee_code,
            'full_name'     => $event->employee->full_name,
            'email'         => $event->employee->email,
        ]);
    }
}
