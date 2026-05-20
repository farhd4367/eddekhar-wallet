<?php

use App\Exceptions\CurrencyMismatchException;
use App\Exceptions\DuplicateIdempotencyKeyException;
use App\Exceptions\InsufficientBalanceException;
use App\Exceptions\WalletFrozenException;
use App\Exceptions\WithdrawalNotPendingException;
use App\Http\Middleware\EnsureUserRole;
use App\Http\Middleware\ValidateApiKeySignature;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role'    => EnsureUserRole::class,
            'api.key' => ValidateApiKeySignature::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (ValidationException $e, $request): ?JsonResponse {
            if (!$request->expectsJson()) {
                return null;
            }

            return response()->json([
                'message' => 'Validation failed.',
                'errors'  => $e->errors(),
            ], 422);
        });

        $exceptions->render(function (InsufficientBalanceException $e, $request): ?JsonResponse {
            if (!$request->expectsJson()) {
                return null;
            }

            return response()->json([
                'message' => $e->getMessage(),
                'error'   => 'INSUFFICIENT_BALANCE',
            ], 422);
        });

        $exceptions->render(function (WalletFrozenException $e, $request): ?JsonResponse {
            if (!$request->expectsJson()) {
                return null;
            }

            return response()->json([
                'message' => $e->getMessage(),
                'error'   => 'WALLET_NOT_OPERABLE',
            ], 422);
        });

        $exceptions->render(function (CurrencyMismatchException $e, $request): ?JsonResponse {
            if (!$request->expectsJson()) {
                return null;
            }

            return response()->json([
                'message' => $e->getMessage(),
                'error'   => 'CURRENCY_MISMATCH',
            ], 422);
        });

        $exceptions->render(function (DuplicateIdempotencyKeyException $e, $request): ?JsonResponse {
            if (!$request->expectsJson()) {
                return null;
            }

            return response()->json([
                'message' => $e->getMessage(),
                'error'   => 'IDEMPOTENCY_CONFLICT',
            ], 409);
        });

        $exceptions->render(function (WithdrawalNotPendingException $e, $request): ?JsonResponse {
            if (!$request->expectsJson()) {
                return null;
            }

            return response()->json([
                'message' => $e->getMessage(),
                'error'   => 'WITHDRAWAL_STATE_CONFLICT',
            ], 409);
        });

        $exceptions->render(function (HttpException $e, $request): ?JsonResponse {
            if (!$request->expectsJson()) {
                return null;
            }

            return response()->json([
                'message' => $e->getMessage() ?: 'An error occurred.',
            ], $e->getStatusCode());
        });
    })->create();
