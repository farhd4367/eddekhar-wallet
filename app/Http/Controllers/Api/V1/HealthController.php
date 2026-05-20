<?php

namespace App\Http\Controllers\Api\V1;
use OpenApi\Annotations as OA;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;

/**
 * @OA\Tag(name="Health", description="Service health check")
 */
class HealthController extends Controller
{
    /**
     * @OA\Get(
     *     path="/api/v1/health",
     *     tags={"Health"},
     *     summary="Service health check",
     *     @OA\Response(response=200, description="Service is healthy"),
     *     @OA\Response(response=503, description="Service degraded")
     * )
     */
    public function __invoke(): JsonResponse
    {
        $checks = [
            'database' => $this->checkDatabase(),
            'cache'    => $this->checkCache(),
        ];

        $healthy    = !in_array(false, $checks, true);
        $statusCode = $healthy ? 200 : 503;

        return response()->json([
            'status'    => $healthy ? 'healthy' : 'degraded',
            'timestamp' => now()->toISOString(),
            'service'   => config('app.name'),
            'version'   => config('app.version', '1.0.0'),
            'checks'    => $checks,
        ], $statusCode);
    }

    private function checkDatabase(): bool
    {
        try {
            DB::connection()->getPdo();
            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    private function checkCache(): bool
    {
        try {
            $key = 'health-check-' . now()->timestamp;
            Cache::put($key, true, 5);
            $result = Cache::get($key);
            Cache::forget($key);
            return $result === true;
        } catch (\Throwable) {
            return false;
        }
    }
}
