<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (!$user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $allowedRoles = array_map(fn (string $r) => UserRole::from($r), $roles);

        if (!in_array($user->role, $allowedRoles, true)) {
            return response()->json([
                'message' => 'You do not have permission to perform this action.',
                'error'   => 'FORBIDDEN',
            ], 403);
        }

        return $next($request);
    }
}
