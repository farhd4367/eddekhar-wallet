<?php

namespace Tests\Feature;

use App\Enums\EmployeeStatus;
use App\Enums\WalletType;
use App\Models\Employee;
use App\Models\Wallet;
use App\Repositories\Contracts\WalletRepositoryInterface;
use App\Services\PayrollService;
use App\Services\WalletService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PayrollDepositTest extends TestCase
{
    use RefreshDatabase;

    public function test_payroll_salary_run_credits_employee_wallet(): void
    {
        $employee = Employee::factory()->create(['status' => EmployeeStatus::Active, 'currency' => 'SAR']);
        $wallet   = Wallet::factory()->create(['employee_id' => $employee->id, 'type' => WalletType::Salary, 'currency' => 'SAR', 'balance' => '0.00']);

        $service = app(PayrollService::class);

        $service->ingestEvent(new \App\DTOs\PayrollEventDTO(
            eventId:     'PAYROLL-001',
            eventType:   \App\Enums\PayrollEventType::SalaryRun,
            payload:     [
                'employee_id' => $employee->id,
                'amount'      => '10000.00',
                'currency'    => 'SAR',
                'period'      => '2024-01',
            ],
            scheduledAt: null,
        ));

        // Process synchronously for testing
        $service->processEvent('PAYROLL-001');

        $wallet->refresh();
        $this->assertEquals('10000.00', $wallet->balance);
    }

    public function test_duplicate_payroll_event_is_idempotent(): void
    {
        $employee = Employee::factory()->create(['status' => EmployeeStatus::Active, 'currency' => 'SAR']);
        Wallet::factory()->create(['employee_id' => $employee->id, 'type' => WalletType::Salary, 'currency' => 'SAR', 'balance' => '0.00']);

        $service = app(PayrollService::class);

        $dto = new \App\DTOs\PayrollEventDTO(
            eventId:     'PAYROLL-DUP-001',
            eventType:   \App\Enums\PayrollEventType::SalaryRun,
            payload:     [
                'employee_id' => $employee->id,
                'amount'      => '5000.00',
                'currency'    => 'SAR',
                'period'      => '2024-02',
            ],
            scheduledAt: null,
        );

        $service->ingestEvent($dto);
        $service->processEvent('PAYROLL-DUP-001');

        // Send the same event again
        $service->ingestEvent($dto);

        $wallet = Wallet::where('employee_id', $employee->id)->where('type', 'salary')->first();
        $this->assertEquals('5000.00', $wallet->balance);

        // Only one payroll event record should exist
        $this->assertDatabaseCount('payroll_events', 1);
    }

    public function test_payroll_deposit_skipped_for_inactive_employee(): void
    {
        $employee = Employee::factory()->create(['status' => EmployeeStatus::Inactive, 'currency' => 'SAR']);
        Wallet::factory()->create(['employee_id' => $employee->id, 'type' => WalletType::Salary, 'currency' => 'SAR', 'balance' => '0.00']);

        $service = app(PayrollService::class);

        $service->ingestEvent(new \App\DTOs\PayrollEventDTO(
            eventId:     'PAYROLL-INACTIVE-001',
            eventType:   \App\Enums\PayrollEventType::SalaryRun,
            payload:     [
                'employee_id' => $employee->id,
                'amount'      => '8000.00',
                'currency'    => 'SAR',
                'period'      => '2024-03',
            ],
            scheduledAt: null,
        ));

        $service->processEvent('PAYROLL-INACTIVE-001');

        $wallet = Wallet::where('employee_id', $employee->id)->where('type', 'salary')->first();
        $this->assertEquals('0.00', $wallet->balance);

        $this->assertDatabaseHas('payroll_events', [
            'event_id' => 'PAYROLL-INACTIVE-001',
            'status'   => 'skipped',
        ]);
    }
}
