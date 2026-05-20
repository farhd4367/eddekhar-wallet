<?php

namespace App\Http\Controllers\Api\V1\User;
use OpenApi\Annotations as OA;

use App\DTOs\TransferDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\TransferRequest;
use App\Http\Resources\Api\V1\TransferResource;
use App\Services\UserWalletService;
use Illuminate\Http\JsonResponse;

/**
 * @OA\Tag(name="User — Transfers", description="Transfer between own wallets")
 */
class UserTransferController extends Controller
{
    public function __construct(
        private readonly UserWalletService $userWalletService,
    ) {}

    /**
     * @OA\Post(
     *     path="/api/v1/user/transfers",
     *     tags={"User — Transfers"},
     *     security={{"bearerAuth":{}}},
     *     summary="Transfer funds between your own wallets",
     *     description="Both wallets must belong to the authenticated user's employee profile.",
     *     @OA\RequestBody(required=true, @OA\JsonContent(
     *         required={"from_wallet_id","to_wallet_id","amount"},
     *         @OA\Property(property="from_wallet_id", type="string", format="uuid"),
     *         @OA\Property(property="to_wallet_id", type="string", format="uuid"),
     *         @OA\Property(property="amount", type="number", example=500.00),
     *         @OA\Property(property="currency", type="string", example="SAR"),
     *         @OA\Property(property="description", type="string"),
     *         @OA\Property(property="idempotency_key", type="string")
     *     )),
     *     @OA\Response(response=201, description="Transfer completed"),
     *     @OA\Response(response=403, description="Wallets not owned by you")
     * )
     */
    public function store(TransferRequest $request): JsonResponse
    {
        $transfer = $this->userWalletService->transferBetweenOwnWallets(
            user: $request->user(),
            dto:  TransferDTO::fromArray($request->validated()),
        );

        return (new TransferResource($transfer))
            ->response()
            ->setStatusCode(201);
    }
}
