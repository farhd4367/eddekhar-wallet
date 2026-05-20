<?php

namespace App\Http\Controllers\Api\V1;
use OpenApi\Annotations as OA;

use App\DTOs\PayrollEventDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\PayrollWebhookRequest;
use App\Http\Resources\Api\V1\PayrollEventResource;
use App\Services\PayrollService;
use Illuminate\Http\JsonResponse;

/**
 * @OA\Tag(name="Payroll", description="Payroll webhook ingestion endpoints")
 */
class PayrollController extends Controller
{
    public function __construct(
        private readonly PayrollService $payrollService,
    ) {}

    /**
     * @OA\Post(
     *     path="/api/v1/payroll/webhook",
     *     tags={"Payroll"},
     *     summary="Ingest a payroll provider event",
     *     description="Idempotent. Duplicate event_id values are safely ignored.",
     *     @OA\RequestBody(required=true, @OA\JsonContent(
     *         required={"event_id","event_type","payload"},
     *         @OA\Property(property="event_id", type="string"),
     *         @OA\Property(property="event_type", type="string", enum={"employee_onboarding","employee_status_update","salary_run"}),
     *         @OA\Property(property="payload", type="object")
     *     )),
     *     @OA\Response(response=202, description="Event accepted for processing"),
     *     @OA\Response(response=200, description="Duplicate event — already processed")
     * )
     */
    public function webhook(PayrollWebhookRequest $request): JsonResponse
    {
        $dto   = PayrollEventDTO::fromArray($request->validated());
        $event = $this->payrollService->ingestEvent($dto);

        $statusCode = in_array($event->status->value, ['processed', 'skipped']) ? 200 : 202;

        return response()->json([
            'message' => 'Event received.',
            'data'    => new PayrollEventResource($event),
        ], $statusCode);
    }
}
