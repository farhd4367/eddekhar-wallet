<?php

namespace App\Services;

use App\DTOs\InitiateWithdrawalDTO;
use App\DTOs\TransferDTO;
use App\Enums\WalletType;
use App\Models\User;
use App\Models\Wallet;
use App\Repositories\Contracts\WalletRepositoryInterface;
use App\Repositories\Contracts\WalletTransactionRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class UserWalletService
{
    public function __construct(
        private readonly WalletRepositoryInterface $walletRepository,
        private readonly WalletTransactionRepositoryInterface $transactionRepository,
        private readonly TransferService $transferService,
        private readonly BankWithdrawalService $withdrawalService,
    ) {}

    public function getWalletSummary(User $user): array
    {
        $this->assertHasEmployee($user);

        $wallets = collect($this->walletRepository->findByEmployee($user->employee_id));

        $totalByCurrency = $wallets
            ->groupBy('currency')
            ->map(fn (Collection $group) => [
                'total_balance'     => $group->sum(fn ($w) => (float) $w->balance),
                'total_reserved'    => $group->sum(fn ($w) => (float) $w->reserved_balance),
                'total_available'   => $group->sum(fn ($w) => (float) $w->available_balance),
                'wallet_count'      => $group->count(),
            ]);

        return [
            'employee_id'       => $user->employee_id,
            'wallets'           => $wallets->values(),
            'summary_by_currency' => $totalByCurrency,
            'total_wallets'     => $wallets->count(),
        ];
    }

    public function getWallet(User $user, string $walletId): Wallet
    {
        $this->assertHasEmployee($user);

        $wallet = $this->walletRepository->findById($walletId);

        if (!$wallet || $wallet->employee_id !== $user->employee_id) {
            abort(403, 'You do not have access to this wallet.');
        }

        return $wallet;
    }

    public function getTransactionHistory(User $user, string $walletId, array $filters, int $perPage): LengthAwarePaginator
    {
        $this->getWallet($user, $walletId); // verifies ownership

        return $this->transactionRepository->paginateByWallet($walletId, $filters, $perPage);
    }

    public function transferBetweenOwnWallets(User $user, TransferDTO $dto): \App\Models\TransferRecord
    {
        $this->assertHasEmployee($user);

        $fromWallet = $this->walletRepository->findById($dto->fromWalletId);
        $toWallet   = $this->walletRepository->findById($dto->toWalletId);

        if (!$fromWallet || $fromWallet->employee_id !== $user->employee_id) {
            abort(403, 'Source wallet does not belong to you.');
        }

        if (!$toWallet || $toWallet->employee_id !== $user->employee_id) {
            abort(403, 'Destination wallet does not belong to you.');
        }

        return $this->transferService->transfer($dto);
    }

    public function initiateWithdrawal(User $user, InitiateWithdrawalDTO $dto): \App\Models\BankWithdrawal
    {
        $this->assertHasEmployee($user);

        $wallet = $this->walletRepository->findById($dto->walletId);

        if (!$wallet || $wallet->employee_id !== $user->employee_id) {
            abort(403, 'Wallet does not belong to you.');
        }

        return $this->withdrawalService->initiateWithdrawal($dto);
    }

    public function getWithdrawal(User $user, string $withdrawalId): \App\Models\BankWithdrawal
    {
        $withdrawal = $this->withdrawalService->getWithdrawal($withdrawalId);

        $wallet = $this->walletRepository->findById($withdrawal->wallet_id);

        if (!$wallet || $wallet->employee_id !== $user->employee_id) {
            abort(403, 'This withdrawal does not belong to you.');
        }

        return $withdrawal;
    }

    private function assertHasEmployee(User $user): void
    {
        if (!$user->hasEmployee()) {
            abort(403, 'Your account is not linked to an employee profile. Contact an administrator.');
        }
    }
}
