<?php

namespace Tests\Feature;

use App\DTOs\TransferDTO;
use App\Enums\WalletType;
use App\Exceptions\CurrencyMismatchException;
use App\Exceptions\InsufficientBalanceException;
use App\Models\Employee;
use App\Models\Wallet;
use App\Services\TransferService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransferTest extends TestCase
{
    use RefreshDatabase;

    public function test_transfer_between_wallets_succeeds(): void
    {
        $employee1 = Employee::factory()->create(['currency' => 'SAR']);
        $employee2 = Employee::factory()->create(['currency' => 'SAR']);

        $from = Wallet::factory()->create(['employee_id' => $employee1->id, 'balance' => '5000.00', 'currency' => 'SAR']);
        $to   = Wallet::factory()->create(['employee_id' => $employee2->id, 'balance' => '1000.00', 'currency' => 'SAR']);

        $service = app(TransferService::class);
        $service->transfer(new TransferDTO(
            fromWalletId:   $from->id,
            toWalletId:     $to->id,
            amount:         '2000.00',
            currency:       'SAR',
            description:    'Test transfer',
            idempotencyKey: null,
            metadata:       null,
        ));

        $from->refresh();
        $to->refresh();

        $this->assertEquals('3000.00', $from->balance);
        $this->assertEquals('3000.00', $to->balance);
    }

    public function test_transfer_fails_on_insufficient_balance(): void
    {
        $employee1 = Employee::factory()->create(['currency' => 'SAR']);
        $employee2 = Employee::factory()->create(['currency' => 'SAR']);

        $from = Wallet::factory()->create(['employee_id' => $employee1->id, 'balance' => '100.00', 'currency' => 'SAR']);
        $to   = Wallet::factory()->create(['employee_id' => $employee2->id, 'balance' => '0.00', 'currency' => 'SAR']);

        $this->expectException(InsufficientBalanceException::class);

        app(TransferService::class)->transfer(new TransferDTO(
            fromWalletId:   $from->id,
            toWalletId:     $to->id,
            amount:         '500.00',
            currency:       'SAR',
            description:    null,
            idempotencyKey: null,
            metadata:       null,
        ));
    }

    public function test_transfer_fails_on_currency_mismatch(): void
    {
        $employee1 = Employee::factory()->create(['currency' => 'SAR']);
        $employee2 = Employee::factory()->create(['currency' => 'USD']);

        $from = Wallet::factory()->create(['employee_id' => $employee1->id, 'balance' => '5000.00', 'currency' => 'SAR']);
        $to   = Wallet::factory()->create(['employee_id' => $employee2->id, 'balance' => '0.00', 'currency' => 'USD']);

        $this->expectException(CurrencyMismatchException::class);

        app(TransferService::class)->transfer(new TransferDTO(
            fromWalletId:   $from->id,
            toWalletId:     $to->id,
            amount:         '100.00',
            currency:       'SAR',
            description:    null,
            idempotencyKey: null,
            metadata:       null,
        ));
    }

    public function test_transfer_is_idempotent_with_same_key(): void
    {
        $employee1 = Employee::factory()->create(['currency' => 'SAR']);
        $employee2 = Employee::factory()->create(['currency' => 'SAR']);

        $from = Wallet::factory()->create(['employee_id' => $employee1->id, 'balance' => '5000.00', 'currency' => 'SAR']);
        $to   = Wallet::factory()->create(['employee_id' => $employee2->id, 'balance' => '0.00', 'currency' => 'SAR']);

        $service = app(TransferService::class);
        $dto = new TransferDTO(
            fromWalletId:   $from->id,
            toWalletId:     $to->id,
            amount:         '1000.00',
            currency:       'SAR',
            description:    null,
            idempotencyKey: 'unique-transfer-key-xyz',
            metadata:       null,
        );

        $service->transfer($dto);
        $service->transfer($dto); // second call should be a no-op

        $from->refresh();
        $this->assertEquals('4000.00', $from->balance); // only debited once
    }

    public function test_transfer_creates_ledger_entries(): void
    {
        $employee1 = Employee::factory()->create(['currency' => 'SAR']);
        $employee2 = Employee::factory()->create(['currency' => 'SAR']);

        $from = Wallet::factory()->create(['employee_id' => $employee1->id, 'balance' => '3000.00', 'currency' => 'SAR']);
        $to   = Wallet::factory()->create(['employee_id' => $employee2->id, 'balance' => '0.00', 'currency' => 'SAR']);

        app(TransferService::class)->transfer(new TransferDTO(
            fromWalletId:   $from->id,
            toWalletId:     $to->id,
            amount:         '500.00',
            currency:       'SAR',
            description:    null,
            idempotencyKey: null,
            metadata:       null,
        ));

        $this->assertDatabaseHas('wallet_transactions', [
            'wallet_id' => $from->id,
            'type'      => 'transfer_out',
            'amount'    => '500.00',
        ]);

        $this->assertDatabaseHas('wallet_transactions', [
            'wallet_id' => $to->id,
            'type'      => 'transfer_in',
            'amount'    => '500.00',
        ]);
    }
}
