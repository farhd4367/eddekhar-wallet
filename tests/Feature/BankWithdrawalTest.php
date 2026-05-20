<?php

namespace Tests\Feature;

use App\DTOs\InitiateWithdrawalDTO;
use App\Enums\BankWithdrawalStatus;
use App\Enums\WalletType;
use App\Models\Employee;
use App\Models\Wallet;
use App\Services\BankWithdrawalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class BankWithdrawalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();
    }

    public function test_withdrawal_reserves_funds_and_creates_record(): void
    {
        $employee = Employee::factory()->create(['currency' => 'SAR']);
        $wallet   = Wallet::factory()->create(['employee_id' => $employee->id, 'balance' => '5000.00', 'currency' => 'SAR']);

        $service    = app(BankWithdrawalService::class);
        $withdrawal = $service->initiateWithdrawal(new InitiateWithdrawalDTO(
            walletId:           $wallet->id,
            amount:             '2000.00',
            currency:           'SAR',
            bankAccountDetails: [
                'iban'      => 'SA0380000000608010167519',
                'name'      => 'Ahmed Al-Rashid',
                'bank_code' => 'RIBL',
            ],
            idempotencyKey: null,
            metadata:       null,
        ));

        $wallet->refresh();

        $this->assertEquals(BankWithdrawalStatus::Reserved, $withdrawal->status);
        $this->assertEquals('5000.00', $wallet->balance);
        $this->assertEquals('2000.00', $wallet->reserved_balance);
        $this->assertEquals('3000.00', $wallet->available_balance);
    }

    public function test_withdrawal_fails_on_insufficient_funds(): void
    {
        $employee = Employee::factory()->create(['currency' => 'SAR']);
        $wallet   = Wallet::factory()->create(['employee_id' => $employee->id, 'balance' => '100.00', 'currency' => 'SAR']);

        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);

        app(BankWithdrawalService::class)->initiateWithdrawal(new InitiateWithdrawalDTO(
            walletId:           $wallet->id,
            amount:             '5000.00',
            currency:           'SAR',
            bankAccountDetails: ['iban' => 'SA0380000000608010167519', 'name' => 'Test', 'bank_code' => 'RIBL'],
            idempotencyKey:     null,
            metadata:           null,
        ));
    }

    public function test_successful_bank_callback_completes_withdrawal(): void
    {
        $employee = Employee::factory()->create(['currency' => 'SAR']);
        $wallet   = Wallet::factory()->create(['employee_id' => $employee->id, 'balance' => '5000.00', 'currency' => 'SAR']);

        $service    = app(BankWithdrawalService::class);
        $withdrawal = $service->initiateWithdrawal(new InitiateWithdrawalDTO(
            walletId:           $wallet->id,
            amount:             '1000.00',
            currency:           'SAR',
            bankAccountDetails: ['iban' => 'SA0380000000608010167519', 'name' => 'Test', 'bank_code' => 'RIBL'],
            idempotencyKey:     null,
            metadata:           null,
        ));

        // Simulate bank submitting the reference
        $bankReference = 'BANK-TEST-REF-001';
        app(\App\Repositories\Contracts\BankWithdrawalRepositoryInterface::class)
            ->markSubmitted($withdrawal->id, $bankReference);

        // Simulate successful callback
        $service->handleCallback($bankReference, 'success', ['bank_reference' => $bankReference]);

        $wallet->refresh();
        $withdrawal = $service->getWithdrawal($withdrawal->id);

        $this->assertEquals(BankWithdrawalStatus::Completed, $withdrawal->status);
        $this->assertEquals('4000.00', $wallet->balance);
        $this->assertEquals('0.00', $wallet->reserved_balance);
    }

    public function test_failed_bank_callback_releases_reserved_funds(): void
    {
        $employee = Employee::factory()->create(['currency' => 'SAR']);
        $wallet   = Wallet::factory()->create(['employee_id' => $employee->id, 'balance' => '5000.00', 'currency' => 'SAR']);

        $service    = app(BankWithdrawalService::class);
        $withdrawal = $service->initiateWithdrawal(new InitiateWithdrawalDTO(
            walletId:           $wallet->id,
            amount:             '1500.00',
            currency:           'SAR',
            bankAccountDetails: ['iban' => 'SA0380000000608010167519', 'name' => 'Test', 'bank_code' => 'RIBL'],
            idempotencyKey:     null,
            metadata:           null,
        ));

        $bankReference = 'BANK-FAIL-REF-001';
        app(\App\Repositories\Contracts\BankWithdrawalRepositoryInterface::class)
            ->markSubmitted($withdrawal->id, $bankReference);

        $service->handleCallback($bankReference, 'failure', [
            'bank_reference' => $bankReference,
            'failure_reason' => 'Account not found',
        ]);

        $wallet->refresh();
        $withdrawal = $service->getWithdrawal($withdrawal->id);

        $this->assertEquals(BankWithdrawalStatus::Failed, $withdrawal->status);
        $this->assertEquals('5000.00', $wallet->balance);
        $this->assertEquals('0.00', $wallet->reserved_balance); // funds released
    }

    public function test_duplicate_callback_is_idempotent(): void
    {
        $employee = Employee::factory()->create(['currency' => 'SAR']);
        $wallet   = Wallet::factory()->create(['employee_id' => $employee->id, 'balance' => '5000.00', 'currency' => 'SAR']);

        $service    = app(BankWithdrawalService::class);
        $withdrawal = $service->initiateWithdrawal(new InitiateWithdrawalDTO(
            walletId:           $wallet->id,
            amount:             '500.00',
            currency:           'SAR',
            bankAccountDetails: ['iban' => 'SA0380000000608010167519', 'name' => 'Test', 'bank_code' => 'RIBL'],
            idempotencyKey:     null,
            metadata:           null,
        ));

        $bankReference = 'BANK-DUP-REF-001';
        app(\App\Repositories\Contracts\BankWithdrawalRepositoryInterface::class)
            ->markSubmitted($withdrawal->id, $bankReference);

        $service->handleCallback($bankReference, 'success', ['bank_reference' => $bankReference]);
        $service->handleCallback($bankReference, 'success', ['bank_reference' => $bankReference]); // duplicate

        $wallet->refresh();
        $this->assertEquals('4500.00', $wallet->balance); // only debited once
    }
}
