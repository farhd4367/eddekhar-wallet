<?php

namespace App\Enums;

enum PayrollEventType: string
{
    case EmployeeOnboarding   = 'employee_onboarding';
    case EmployeeStatusUpdate = 'employee_status_update';
    case SalaryRun            = 'salary_run';
}
