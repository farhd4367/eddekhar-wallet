<?php

namespace App\Http\Controllers\Api\V1\User;
use OpenApi\Annotations as OA;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @OA\Tag(name="User — Profile", description="Authenticated user profile")
 */
class ProfileController extends Controller
{
    /**
     * @OA\Get(
     *     path="/api/v1/user/profile",
     *     tags={"User — Profile"},
     *     security={{"bearerAuth":{}}},
     *     summary="Get own profile with linked employee",
     *     @OA\Response(response=200, description="User profile")
     * )
     */
    public function show(Request $request): JsonResponse
    {
        $user = $request->user()->load('employee.wallets');

        return response()->json([
            'data' => new UserResource($user),
        ]);
    }
}
