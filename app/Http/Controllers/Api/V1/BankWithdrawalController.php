<?php

namespace App\Http\Controllers\Api\V1;
use OpenApi\Annotations as OA;

use App\DTOs\InitiateWithdrawalDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\BankCallbackRequest;
use App\Http\Requests\Api\V1\InitiateWithdrawalRequest;
use App\Http\Resources\Api\V1\BankWithdrawalResource;
use App\Services\BankWithdrawalService;
use Illuminate\Http\JsonResponse;

/**
 * @OA\Tag(name="Bank Withdrawals", description="Bank withdrawal endpoints")
 */
class BankWithdrawalController extends Controller
{
    public function __construct(
        private readonly BankWithdrawalService $withdrawalService,
    ) {}

    /**
     * @OA\Post(
     *     path="/api/v1/wallets/{walletId}/withdrawals",
     *     tags={"Bank Withdrawals"},
     *     summary="Initiate a bank withdrawal",
     *     @OA\Parameter(name="walletId", in="path", required=true, @OA\Schema(type="string", format="uuid")),
     *     @OA\RequestBody(required=true, @OA\JsonContent(
     *         required={"amount","bank_account_details"},
     *         @OA\Property(property="amount", type="number", example=1000.00),
     *         @OA\Property(property="currency", type="string", example="SAR"),
     *         @OA\Property(property="bank_account_details", type="object",
     *             @OA\Property(property="iban", type="string"),
     *             @OA\Property(property="name", type="string"),
     *             @OA\Property(property="bank_code", type="string")
     *         ),
     *         @OA\Property(property="idempotency_key", type="string")
     *     )),
     *     @OA\Response(response=202, description="Withdrawal initiated — funds reserved"),
     *     @OA\Response(response=422, description="Insufficient balance")
     * )
     */
    public function store(InitiateWithdrawalRequest $request, string $walletId): JsonResponse
    {
        $withdrawal = $this->withdrawalService->initiateWithdrawal(
            InitiateWithdrawalDTO::fromArray($walletId, $request->validated())
        );

        return (new BankWithdrawalResource($withdrawal))
            ->response()
            ->setStatusCode(202);
    }

    /**
     * @OA\Get(
     *     path="/api/v1/withdrawals/{id}",
     *     tags={"Bank Withdrawals"},
     *     summary="Get withdrawal status",
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string", format="uuid")),
     *     @OA\Response(response=200, description="Withdrawal details"),
     *     @OA\Response(response=404, description="Not found")
     * )
     */
    public function show(string $id): BankWithdrawalResource
    {
        return new BankWithdrawalResource($this->withdrawalService->getWithdrawal($id));
    }

    /**
     * @OA\Post(
     *     path="/api/v1/bank/callback",
     *     tags={"Bank Withdrawals"},
     *     summary="Receive async callback from bank provider",
     *     @OA\RequestBody(required=true, @OA\JsonContent(
     *         required={"bank_reference","status"},
     *         @OA\Property(property="bank_reference", type="string"),
     *         @OA\Property(property="status", type="string", enum={"success","failure"}),
     *         @OA\Property(property="failure_reason", type="string")
     *     )),
     *     @OA\Response(response=200, description="Callback processed")
     * )
     */
    public function callback(BankCallbackRequest $request): JsonResponse
    {
        $this->withdrawalService->handleCallback(
            bankReference:   $request->bank_reference,
            status:          $request->status,
            callbackPayload: $request->validated(),
        );

        return response()->json(['message' => 'Callback processed.']);
    }
}
