<?php

namespace App\Http\Controllers\Api\V1\User;
use OpenApi\Annotations as OA;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ListTransactionsRequest;
use App\Http\Resources\Api\V1\WalletTransactionResource;
use App\Services\UserWalletService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @OA\Tag(name="User — Transactions", description="Authenticated user transaction history")
 */
class UserTransactionController extends Controller
{
    public function __construct(
        private readonly UserWalletService $userWalletService,
    ) {}

    /**
     * @OA\Get(
     *     path="/api/v1/user/wallets/{walletId}/transactions",
     *     tags={"User — Transactions"},
     *     security={{"bearerAuth":{}}},
     *     summary="Get transaction history for own wallet",
     *     @OA\Parameter(name="walletId", in="path", required=true, @OA\Schema(type="string", format="uuid")),
     *     @OA\Parameter(name="type", in="query", @OA\Schema(type="string")),
     *     @OA\Parameter(name="from_date", in="query", @OA\Schema(type="string", format="date")),
     *     @OA\Parameter(name="to_date", in="query", @OA\Schema(type="string", format="date")),
     *     @OA\Parameter(name="per_page", in="query", @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Transaction list")
     * )
     */
    public function index(ListTransactionsRequest $request, string $walletId): AnonymousResourceCollection
    {
        $transactions = $this->userWalletService->getTransactionHistory(
            user:    $request->user(),
            walletId: $walletId,
            filters:  $request->validated(),
            perPage:  (int) ($request->per_page ?? 20),
        );

        return WalletTransactionResource::collection($transactions);
    }
}
