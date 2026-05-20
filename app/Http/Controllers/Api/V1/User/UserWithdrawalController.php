<?php

namespace App\Http\Controllers\Api\V1\User;
use OpenApi\Annotations as OA;

use App\DTOs\InitiateWithdrawalDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\InitiateWithdrawalRequest;
use App\Http\Resources\Api\V1\BankWithdrawalResource;
use App\Services\UserWalletService;
use Illuminate\Http\JsonResponse;

/**
 * @OA\Tag(name="User — Withdrawals", description="Initiate and track own withdrawals")
 */
class UserWithdrawalController extends Controller
{
    public function __construct(
        private readonly UserWalletService $userWalletService,
    ) {}

    /**
     * @OA\Post(
     *     path="/api/v1/user/wallets/{walletId}/withdrawals",
     *     tags={"User — Withdrawals"},
     *     security={{"bearerAuth":{}}},
     *     summary="Initiate a withdrawal from your wallet to your bank",
     *     @OA\Parameter(name="walletId", in="path", required=true, @OA\Schema(type="string", format="uuid")),
     *     @OA\RequestBody(required=true, @OA\JsonContent(
     *         required={"amount","bank_account_details"},
     *         @OA\Property(property="amount", type="number"),
     *         @OA\Property(property="currency", type="string"),
     *         @OA\Property(property="bank_account_details", type="object",
     *             @OA\Property(property="iban", type="string"),
     *             @OA\Property(property="name", type="string"),
     *             @OA\Property(property="bank_code", type="string")
     *         ),
     *         @OA\Property(property="idempotency_key", type="string")
     *     )),
     *     @OA\Response(response=202, description="Withdrawal initiated"),
     *     @OA\Response(response=403, description="Wallet not owned by you")
     * )
     */
    public function store(InitiateWithdrawalRequest $request, string $walletId): JsonResponse
    {
        $withdrawal = $this->userWalletService->initiateWithdrawal(
            user: $request->user(),
            dto:  InitiateWithdrawalDTO::fromArray($walletId, $request->validated()),
        );

        return (new BankWithdrawalResource($withdrawal))
            ->response()
            ->setStatusCode(202);
    }

    /**
     * @OA\Get(
     *     path="/api/v1/user/withdrawals/{id}",
     *     tags={"User — Withdrawals"},
     *     security={{"bearerAuth":{}}},
     *     summary="Get withdrawal status (ownership verified)",
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string", format="uuid")),
     *     @OA\Response(response=200, description="Withdrawal details")
     * )
     */
    public function show(string $withdrawalId, \Illuminate\Http\Request $request): BankWithdrawalResource
    {
        $withdrawal = $this->userWalletService->getWithdrawal($request->user(), $withdrawalId);

        return new BankWithdrawalResource($withdrawal);
    }
}
