<?php

namespace App\Http\Controllers\Api\V1\Admin;
use OpenApi\Annotations as OA;

use App\DTOs\CreateApiKeyDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\CreateApiKeyRequest;
use App\Http\Resources\Api\V1\ApiKeyResource;
use App\Services\ApiKeyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @OA\Tag(name="Admin — API Keys", description="HMAC API key management for external integrations")
 */
class ApiKeyController extends Controller
{
    public function __construct(
        private readonly ApiKeyService $apiKeyService,
    ) {}

    /**
     * @OA\Get(
     *     path="/api/v1/admin/api-keys",
     *     tags={"Admin — API Keys"},
     *     security={{"bearerAuth":{}}},
     *     summary="List all API keys",
     *     @OA\Response(response=200, description="API key list")
     * )
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $keys = $this->apiKeyService->list((int) ($request->per_page ?? 20));

        return ApiKeyResource::collection($keys);
    }

    /**
     * @OA\Post(
     *     path="/api/v1/admin/api-keys",
     *     tags={"Admin — API Keys"},
     *     security={{"bearerAuth":{}}},
     *     summary="Create a new API key (HMAC secret returned once)",
     *     @OA\RequestBody(required=true, @OA\JsonContent(
     *         required={"name"},
     *         @OA\Property(property="name", type="string", example="Payroll Provider Integration"),
     *         @OA\Property(property="description", type="string"),
     *         @OA\Property(property="permissions", type="array", @OA\Items(type="string"), example={"payroll:write","bank:callback"}),
     *         @OA\Property(property="expires_at", type="string", format="date-time")
     *     )),
     *     @OA\Response(response=201, description="API key created — save the key_secret immediately")
     * )
     */
    public function store(CreateApiKeyRequest $request): JsonResponse
    {
        $result = $this->apiKeyService->create(
            CreateApiKeyDTO::fromArray($request->validated()),
            $request->user(),
        );

        return response()->json([
            'message'    => $result['message'],
            'key_id'     => $result['key_id'],
            'key_secret' => $result['key_secret'],
            'data'       => new ApiKeyResource($result['api_key']),
        ], 201);
    }

    /**
     * @OA\Post(
     *     path="/api/v1/admin/api-keys/{uuid}/revoke",
     *     tags={"Admin — API Keys"},
     *     security={{"bearerAuth":{}}},
     *     summary="Revoke an API key",
     *     @OA\Parameter(name="uuid", in="path", required=true, @OA\Schema(type="string")),
     *     @OA\Response(response=200, description="Key revoked")
     * )
     */
    public function revoke(string $uuid): JsonResponse
    {
        $apiKey = $this->apiKeyService->revoke($uuid);

        return response()->json([
            'message' => 'API key revoked.',
            'data'    => new ApiKeyResource($apiKey),
        ]);
    }

    /**
     * @OA\Post(
     *     path="/api/v1/admin/api-keys/{uuid}/rotate",
     *     tags={"Admin — API Keys"},
     *     security={{"bearerAuth":{}}},
     *     summary="Rotate API key secret — new secret returned once",
     *     @OA\Parameter(name="uuid", in="path", required=true, @OA\Schema(type="string")),
     *     @OA\Response(response=200, description="New secret issued")
     * )
     */
    public function rotate(string $uuid): JsonResponse
    {
        $result = $this->apiKeyService->rotate($uuid);

        return response()->json([
            'message'    => $result['message'],
            'key_id'     => $result['key_id'],
            'key_secret' => $result['key_secret'],
            'data'       => new ApiKeyResource($result['api_key']),
        ]);
    }
}
