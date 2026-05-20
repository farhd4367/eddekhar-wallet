<?php

namespace App\Http\Controllers\Api\V1;
use OpenApi\Annotations as OA;

use App\DTOs\TransferDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\TransferRequest;
use App\Http\Resources\Api\V1\TransferResource;
use App\Services\TransferService;
use Illuminate\Http\JsonResponse;

/**
 * @OA\Tag(name="Transfers", description="Wallet transfer endpoints")
 */
class TransferController extends Controller
{
    public function __construct(
        private readonly TransferService $transferService,
    ) {}

    /**
     * @OA\Post(
     *     path="/api/v1/transfers",
     *     tags={"Transfers"},
     *     summary="Transfer funds between wallets",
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
     *     @OA\Response(response=422, description="Insufficient balance or currency mismatch")
     * )
     */
    public function store(TransferRequest $request): JsonResponse
    {
        $transfer = $this->transferService->transfer(
            TransferDTO::fromArray($request->validated())
        );

        return (new TransferResource($transfer))
            ->response()
            ->setStatusCode(201);
    }
}
