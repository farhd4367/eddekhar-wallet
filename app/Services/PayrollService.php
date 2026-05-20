<?php

namespace App\Services;

use App\DTOs\CreateEmployeeDTO;
use App\DTOs\PayrollEventDTO;
use App\DTOs\UpdateEmployeeStatusDTO;
use App\Enums\EmployeeStatus;
use App\Enums\PayrollEventType;
use App\Enums\TransactionType;
use App\Jobs\ProcessPayrollEvent;
use App\Models\PayrollEvent;
use App\Repositories\Contracts\EmployeeRepositoryInterface;
use App\Repositories\Contracts\PayrollEventRepositoryInterface;
use App\Repositories\Contracts\WalletRepositoryInterface;
use Illuminate\Support\Facades\Log;

class PayrollService
{
    public function __construct(
        private readonly PayrollEventRepositoryInterface $payrollEventRepository,
        private readonly EmployeeRepositoryInterface $employeeRepository,
        private readonly EmployeeService $employeeService,
        private readonly WalletService $walletService,
        private readonly WalletRepositoryInterface $walletRepository,
    ) {}

    public function ingestEvent(PayrollEventDTO $dto): PayrollEvent
    {
        $existing = $this->payrollEventRepository->findByEventId($dto->eventId);

        if ($existing) {
            Log::info('Duplicate payroll event received — skipping ingestion', [
                'event_id'   => $dto->eventId,
                'event_type' => $dto->eventType->value,
                'status'     => $existing->status->value,
            ]);

            return $existing;
        }

        $event = $this->payrollEventRepository->create($dto);

        ProcessPayrollEvent::dispatch($event->id)->onQueue('payroll');

        Log::info('Payroll event ingested', [
            'event_id'   => $dto->eventId,
            'event_type' => $dto->eventType->value,
        ]);

        return $event;
    }

    public function processEvent(string $eventId): void
    {
        $event = $this->payrollEventRepository->findByEventId($eventId);

        if (!$event || !in_array($event->status->value, ['pending', 'failed'])) {
            return;
        }

        $this->payrollEventRepository->markProcessing($event->id);
        $this->payrollEventRepository->incrementAttempts($event->id);

        $skipped = false;

        try {
            $skipped = match ($event->event_type) {
                PayrollEventType::EmployeeOnboarding   => $this->handleOnboarding($event),
                PayrollEventType::EmployeeStatusUpdate => $this->handleStatusUpdate($event),
                PayrollEventType::SalaryRun            => $this->handleSalaryRun($event),
            };

            if (!$skipped) {
                $this->payrollEventRepository->markProcessed($event->id);
            }

            Log::info('Payroll event handled', [
                'event_id'   => $event->event_id,
                'event_type' => $event->event_type->value,
                'skipped'    => $skipped,
            ]);
        } catch (\Throwable $e) {
            $this->payrollEventRepository->markFailed($event->id, $e->getMessage());

            Log::error('Payroll event processing failed', [
                'event_id' => $event->event_id,
                'error'    => $e->getMessage(),
                'attempts' => $event->attempts,
            ]);

            throw $e;
        }
    }

    private function handleOnboarding(PayrollEvent $event): bool
    {
        $payload = $event->payload;

        if (!empty($payload['employee_id'])) {
            $existing = $this->employeeRepository->findById($payload['employee_id']);

            if ($existing) {
                $this->payrollEventRepository->markSkipped($event->id, 'Employee already exists');
                return true;
            }
        }

        $dto = CreateEmployeeDTO::fromArray($payload);
        $this->employeeService->createEmployee($dto);

        return false;
    }

    private function handleStatusUpdate(PayrollEvent $event): bool
    {
        $payload    = $event->payload;
        $employeeId = $payload['employee_id'];

        $dto = UpdateEmployeeStatusDTO::fromArray($employeeId, $payload);
        $this->employeeService->updateStatus($dto);

        return false;
    }

    private function handleSalaryRun(PayrollEvent $event): bool
    {
        $payload    = $event->payload;
        $employeeId = $payload['employee_id'];
        $amount     = (string) $payload['amount'];
        $currency   = $payload['currency'] ?? 'SAR';

        $employee = $this->employeeRepository->findById($employeeId);

        if (!$employee) {
            $this->payrollEventRepository->markSkipped(
                $event->id,
                "Employee [{$employeeId}] not found"
            );
            return true;
        }

        if (!$employee->isActive()) {
            $this->payrollEventRepository->markSkipped(
                $event->id,
                "Employee [{$employeeId}] is not active — status: {$employee->status->value}"
            );
            return true;
        }

        $wallet = collect($this->walletRepository->findByEmployee($employeeId))
            ->first(fn ($w) => $w->type->value === 'salary' && $w->currency === $currency);

        if (!$wallet) {
            throw new \RuntimeException("No salary wallet found for employee [{$employeeId}] in currency [{$currency}].");
        }

        $this->walletService->credit(
            walletId:    $wallet->id,
            amount:      $amount,
            type:        TransactionType::PayrollDeposit,
            description: "Salary run — event {$event->event_id}",
            metadata:    [
                'payroll_event_id'   => $event->id,
                'payroll_event_type' => $event->event_type->value,
                'period'             => $payload['period'] ?? null,
            ],
            referenceId: 'PRL-' . $event->event_id,
        );

        return false;
    }
}
