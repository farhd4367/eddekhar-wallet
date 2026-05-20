<?php

namespace App\Http\Controllers\Api\V1\User;
use OpenApi\Annotations as OA;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\WalletResource;
use App\Http\Resources\Api\V1\WalletSummaryResource;
use App\Services\UserWalletService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @OA\Tag(name="User — Wallets", description="Authenticated user wallet dashboard")
 */
class UserWalletController extends Controller
{
    public function __construct(
        private readonly UserWalletService $userWalletService,
    ) {}

    /**
     * @OA\Get(
     *     path="/api/v1/user/wallets",
     *     tags={"User — Wallets"},
     *     security={{"bearerAuth":{}}},
     *     summary="Get wallet summary — all balances across currencies",
     *     @OA\Response(response=200, description="Wallet summary with totals by currency")
     * )
     */
    public function summary(Request $request): JsonResponse
    {
        $summary = $this->userWalletService->getWalletSummary($request->user());

        return response()->json([
            'data' => new WalletSummaryResource($summary),
        ]);
    }

    /**
     * @OA\Get(
     *     path="/api/v1/user/wallets/{id}",
     *     tags={"User — Wallets"},
     *     security={{"bearerAuth":{}}},
     *     summary="Get a specific wallet — ownership verified",
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string", format="uuid")),
     *     @OA\Response(response=200, description="Wallet detail"),
     *     @OA\Response(response=403, description="Not your wallet")
     * )
     */
    public function show(Request $request, string $walletId): JsonResponse
    {
        $wallet = $this->userWalletService->getWallet($request->user(), $walletId);

        return response()->json([
            'data' => new WalletResource($wallet),
        ]);
    }
}
