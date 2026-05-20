<?php

namespace App\Http\Controllers\Api\V1\Admin;
use OpenApi\Annotations as OA;

use App\DTOs\RegisterUserDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\RegisterUserRequest;
use App\Http\Resources\Api\V1\UserResource;
use App\Models\User;
use App\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @OA\Tag(name="Admin — Users", description="Admin user management")
 */
class UserController extends Controller
{
    public function __construct(
        private readonly AuthService $authService,
    ) {}

    /**
     * @OA\Get(
     *     path="/api/v1/admin/users",
     *     tags={"Admin — Users"},
     *     security={{"bearerAuth":{}}},
     *     summary="List all users",
     *     @OA\Parameter(name="role", in="query", @OA\Schema(type="string", enum={"admin","user"})),
     *     @OA\Parameter(name="per_page", in="query", @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Paginated user list")
     * )
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = User::query();

        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', "%{$request->search}%")
                    ->orWhere('email', 'like', "%{$request->search}%");
            });
        }

        $users = $query->with('employee')
            ->orderByDesc('created_at')
            ->paginate((int) ($request->per_page ?? 20));

        return UserResource::collection($users);
    }

    /**
     * @OA\Post(
     *     path="/api/v1/admin/users",
     *     tags={"Admin — Users"},
     *     security={{"bearerAuth":{}}},
     *     summary="Create a new user account",
     *     @OA\RequestBody(required=true, @OA\JsonContent(
     *         required={"name","email","password","password_confirmation","role"},
     *         @OA\Property(property="name", type="string"),
     *         @OA\Property(property="email", type="string", format="email"),
     *         @OA\Property(property="password", type="string"),
     *         @OA\Property(property="password_confirmation", type="string"),
     *         @OA\Property(property="role", type="string", enum={"admin","user"}),
     *         @OA\Property(property="employee_id", type="string", format="uuid", description="Link to an employee profile")
     *     )),
     *     @OA\Response(response=201, description="User created")
     * )
     */
    public function store(RegisterUserRequest $request): JsonResponse
    {
        $user = $this->authService->register(
            RegisterUserDTO::fromArray($request->validated()),
            $request->user(),
        );

        return (new UserResource($user->load('employee')))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * @OA\Get(
     *     path="/api/v1/admin/users/{uuid}",
     *     tags={"Admin — Users"},
     *     security={{"bearerAuth":{}}},
     *     summary="Get a single user",
     *     @OA\Parameter(name="uuid", in="path", required=true, @OA\Schema(type="string")),
     *     @OA\Response(response=200, description="User details")
     * )
     */
    public function show(string $uuid): UserResource
    {
        $user = User::where('uuid', $uuid)->with('employee')->firstOrFail();

        return new UserResource($user);
    }

    /**
     * @OA\Patch(
     *     path="/api/v1/admin/users/{uuid}/deactivate",
     *     tags={"Admin — Users"},
     *     security={{"bearerAuth":{}}},
     *     summary="Deactivate a user account",
     *     @OA\Parameter(name="uuid", in="path", required=true, @OA\Schema(type="string")),
     *     @OA\Response(response=200, description="User deactivated")
     * )
     */
    public function deactivate(string $uuid): JsonResponse
    {
        $user = User::where('uuid', $uuid)->firstOrFail();
        $user->update(['is_active' => false]);
        $user->tokens()->delete();

        return response()->json([
            'message' => 'User deactivated and all sessions revoked.',
            'data'    => new UserResource($user),
        ]);
    }

    /**
     * @OA\Patch(
     *     path="/api/v1/admin/users/{uuid}/activate",
     *     tags={"Admin — Users"},
     *     security={{"bearerAuth":{}}},
     *     summary="Activate a user account",
     *     @OA\Parameter(name="uuid", in="path", required=true, @OA\Schema(type="string")),
     *     @OA\Response(response=200, description="User activated")
     * )
     */
    public function activate(string $uuid): JsonResponse
    {
        $user = User::where('uuid', $uuid)->firstOrFail();
        $user->update(['is_active' => true]);

        return response()->json([
            'message' => 'User activated.',
            'data'    => new UserResource($user),
        ]);
    }
}
