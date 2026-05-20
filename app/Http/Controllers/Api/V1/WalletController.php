<?php

namespace App\Http\Controllers\Api\V1;
use OpenApi\Annotations as OA;

use App\DTOs\CreateWalletDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\CreateWalletRequest;
use App\Http\Resources\Api\V1\WalletResource;
use App\Services\EmployeeService;
use App\Services\WalletService;
use Illuminate\Http\JsonResponse;

/**
 * @OA\Tag(name="Wallets", description="Wallet management endpoints")
 */
class WalletController extends Controller
{
    public function __construct(
        private readonly WalletService $walletService,
        private readonly EmployeeService $employeeService,
    ) {}

    /**
     * @OA\Get(
     *     path="/api/v1/employees/{employeeId}/wallets",
     *     tags={"Wallets"},
     *     summary="List all wallets for an employee",
     *     @OA\Parameter(name="employeeId", in="path", required=true, @OA\Schema(type="string", format="uuid")),
     *     @OA\Response(response=200, description="List of wallets")
     * )
     */
    public function index(string $employeeId): JsonResponse
    {
        $this->employeeService->getEmployee($employeeId);

        $wallets = $this->walletService->getEmployeeWallets($employeeId);

        return response()->json([
            'data' => WalletResource::collection(collect($wallets)),
        ]);
    }

    /**
     * @OA\Post(
     *     path="/api/v1/employees/{employeeId}/wallets",
     *     tags={"Wallets"},
     *     summary="Create a new wallet for an employee",
     *     @OA\Parameter(name="employeeId", in="path", required=true, @OA\Schema(type="string", format="uuid")),
     *     @OA\RequestBody(required=true, @OA\JsonContent(
     *         required={"type","currency"},
     *         @OA\Property(property="type", type="string", enum={"salary","savings"}),
     *         @OA\Property(property="currency", type="string", example="SAR")
     *     )),
     *     @OA\Response(response=201, description="Wallet created")
     * )
     */
    public function store(CreateWalletRequest $request, string $employeeId): JsonResponse
    {
        $this->employeeService->getEmployee($employeeId);

        $wallet = $this->walletService->createWallet(
            CreateWalletDTO::fromArray($employeeId, $request->validated())
        );

        return (new WalletResource($wallet))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * @OA\Get(
     *     path="/api/v1/wallets/{id}",
     *     tags={"Wallets"},
     *     summary="Get a specific wallet",
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string", format="uuid")),
     *     @OA\Response(response=200, description="Wallet details"),
     *     @OA\Response(response=404, description="Not found")
     * )
     */
    public function show(string $id): WalletResource
    {
        $wallet = $this->walletService->getWallet($id);

        return new WalletResource($wallet);
    }
}
