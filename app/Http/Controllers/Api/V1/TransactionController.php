<?php

namespace App\Http\Controllers\Api\V1;
use OpenApi\Annotations as OA;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ListTransactionsRequest;
use App\Http\Resources\Api\V1\WalletTransactionResource;
use App\Repositories\Contracts\WalletTransactionRepositoryInterface;
use App\Services\WalletService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @OA\Tag(name="Transactions", description="Transaction history endpoints")
 */
class TransactionController extends Controller
{
    public function __construct(
        private readonly WalletService $walletService,
        private readonly WalletTransactionRepositoryInterface $transactionRepository,
    ) {}

    /**
     * @OA\Get(
     *     path="/api/v1/wallets/{walletId}/transactions",
     *     tags={"Transactions"},
     *     summary="Get paginated transaction history for a wallet",
     *     @OA\Parameter(name="walletId", in="path", required=true, @OA\Schema(type="string", format="uuid")),
     *     @OA\Parameter(name="type", in="query", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="status", in="query", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="from_date", in="query", required=false, @OA\Schema(type="string", format="date")),
     *     @OA\Parameter(name="to_date", in="query", required=false, @OA\Schema(type="string", format="date")),
     *     @OA\Parameter(name="per_page", in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Paginated transaction list")
     * )
     */
    public function index(ListTransactionsRequest $request, string $walletId): AnonymousResourceCollection
    {
        $this->walletService->getWallet($walletId);

        $transactions = $this->transactionRepository->paginateByWallet(
            walletId: $walletId,
            filters:  $request->validated(),
            perPage:  (int) ($request->per_page ?? 20),
        );

        return WalletTransactionResource::collection($transactions);
    }
}
